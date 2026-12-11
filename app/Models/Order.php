<?php

namespace App\Models;

use App\Events\OrderCreated;
use App\Services\EmailService;
use App\Services\JournalService;
use App\Services\ReferralService;
use App\Services\WhatsAppService;
use App\Traits\Auditable;
use App\Traits\HasOutletScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

class Order extends Model
{
    use Auditable, HasFactory, HasOutletScope, SoftDeletes;

    protected static function booted(): void
    {
        static::saving(function (Order $order) {
            if ($order->isDirty('order_status') && $order->order_status === 'completed') {
                $user = $order->user;
                if ($user && $user->commission_percent > 0) {
                    $order->commission_amount = $order->total_amount * $user->commission_percent / 100;
                }
            }

            if ($order->isDirty('order_status') && $order->order_status === 'cancelled') {
                $order->commission_amount = 0;
            }
        });

        static::created(function (Order $order) {
            OrderCreated::dispatch($order);

            // Referral hanya butuh total/customer — aman di sini.
            // Jurnal TIDAK diposting di sini: orderItems belum ada saat event
            // created menyala (dibuat setelah Order::create), sehingga HPP=0.
            // Posting dilakukan eksplisit setelah item lengkap:
            // CheckoutService (completed), splitBill (anak), updated→completed.
            if ($order->order_status === 'completed') {
                ReferralService::awardIfEligible($order);
            }
        });

        static::updated(function (Order $order) {
            if ($order->wasChanged('order_status') && $order->order_status === 'completed') {
                // Pakai fresh: instance pemanggil bisa membawa relasi basi.
                $fresh = $order->fresh() ?? $order;
                JournalService::postOrderRevenue($fresh->loadMissing('orderItems.product'));
                ReferralService::awardIfEligible($order);
                // QR/waiter pending → bayar belakangan: konsumsi resep saat lunas.
                // Pakai fresh: instance pemanggil bisa membawa relasi basi
                // (mis. orderItems ter-load kosong saat OrderCreated dispatch).
                // Idempotent; stok kurang dicatat tanpa menggagalkan pembayaran.
                try {
                    $fresh = $order->fresh();
                    if ($fresh) {
                        \App\Services\RecipeService::consumeForOrder($fresh);
                    }
                } catch (\Throwable $e) {
                    \Log::warning('Konsumsi resep tertunda untuk order #'.$order->order_number.': '.$e->getMessage());
                }
            }

            if ($order->wasChanged('order_status') && $order->order_status === 'cancelled') {
                static::reverseOrderCancel($order);
            }
        });
    }

    protected static function reverseOrderCancel(Order $order): void
    {
        // Fresh dulu: instance pemanggil bisa membawa relasi basi.
        $order = $order->fresh() ?? $order;

        // Idempotency: pembatalan ganda tidak mengulang efek.
        if ($order->payment_status === 'refunded' && $order->remaining_amount == 0) {
            $already = \App\Models\OrderCancellation::where('order_id', $order->id)->exists();
            if ($already) {
                return;
            }
        }

        \Illuminate\Support\Facades\DB::transaction(function () use ($order) {
            // Kunci baris order selama pembatalan (anti double-cancel paralel).
            $locked = Order::whereKey($order->id)->lockForUpdate()->first();
            if (! $locked || $locked->payment_status === 'refunded') {
                if ($locked && \App\Models\OrderCancellation::where('order_id', $order->id)->exists()) {
                    return;
                }
            }
            $order = $locked ?? $order;
            $order->loadMissing('orderItems.product', 'orderItems.productVariant', 'payments', 'installments.schedules', 'taxInvoices', 'giftCardUsages.giftCard', 'loyaltyPoints.customer', 'paymentProofs', 'kitchenTickets.items');

        // Batalkan tiket dapur yang belum final agar KDS tidak memproses order batal.
        foreach ($order->kitchenTickets as $ticket) {
            if (in_array($ticket->status, ['new', 'accepted', 'preparing', 'ready'], true)) {
                $from = $ticket->status;
                $ticket->update(['status' => 'cancelled', 'completed_at' => now()]);
                $ticket->items()->whereNotIn('status', ['served', 'cancelled'])->update(['status' => 'cancelled']);
                \App\Models\KitchenTicketEvent::create([
                    'kitchen_ticket_id' => $ticket->id,
                    'from_status' => $from,
                    'to_status' => 'cancelled',
                    'notes' => 'Otomatis — order #'.$order->order_number.' dibatalkan',
                ]);
            }
        }

        foreach ($order->orderItems as $item) {
            if ($item->product_variant_id) {
                ProductVariant::find($item->product_variant_id)?->increment('current_stock', $item->quantity);
            }
            Product::find($item->product_id)?->increment('current_stock', $item->quantity);

            StockMovement::create([
                'product_id' => $item->product_id,
                'product_variant_id' => $item->product_variant_id ?? null,
                'outlet_id' => $order->outlet_id,
                'type' => 'in',
                'quantity' => $item->quantity,
                'reference_type' => 'order_cancel',
                'reference_id' => $order->id,
                'notes' => 'Pembatalan order #'.$order->order_number,
            ]);
        }

        foreach ($order->loyaltyPoints as $point) {
            if ($point->customer) {
                $point->customer->decrement('total_points', $point->points_earned);
            }
            $point->update([
                'description' => ($point->description ?? '').' [DIBATALKAN — order #'.$order->order_number.']',
            ]);
        }

        foreach ($order->payments as $payment) {
            if (in_array($payment->status, ['success', 'confirmed', 'completed'])) {
                JournalService::reversePaymentReceived($payment);
                $payment->update(['status' => 'refunded']);

                // Hanya uang tunai yang benar-benar keluar dari laci. Refund
                // QRIS/kartu/transfer diselesaikan lewat jurnal akun masing-masing.
                if ($payment->isCash()) {
                    $activeShift = Shift::where('outlet_id', $order->outlet_id)
                        ->where('status', 'open')
                        ->latest('started_at')
                        ->first();

                    CashDrawerTransaction::create([
                        'shift_id' => $activeShift?->id,
                        'order_id' => $order->id,
                        'type' => 'cash_out',
                        // Neto: uang yang benar-benar diterima, bukan nilai bruto.
                        'amount' => max(0, round((float) $payment->amount - (float) ($payment->change_amount ?? 0), 2)),
                        'payment_method' => $payment->payment_method_id,
                        'notes' => 'Refund tunai pembatalan order #'.$order->order_number,
                    ]);
                }
            }
        }

        foreach ($order->installments as $installment) {
            $installment->update(['status' => 'cancelled']);
            $installment->schedules()->update(['status' => 'cancelled']);
        }

        foreach ($order->taxInvoices as $taxInvoice) {
            $taxInvoice->update(['status' => 'voided']);
        }

        $order->paymentProofs()->where('status', 'pending')->update([
            'status' => 'rejected',
            'notes' => static::appendColumnSql('notes', " | Otomatis ditolak — order #{$order->order_number} dibatalkan"),
        ]);

        Delivery::where('order_id', $order->id)
            ->whereIn('status', ['pending', 'packed', 'shipped'])
            ->update([
                'status' => 'cancelled',
                'delivery_notes' => static::appendColumnSql('delivery_notes', " | Otomatis dibatalkan — order #{$order->order_number} dicancel"),
            ]);

        MarketplaceOrder::where('order_id', $order->id)
            ->where('status', '!=', 'cancelled')
            ->update(['status' => 'cancelled']);

        foreach ($order->giftCardUsages as $usage) {
            $giftCard = $usage->giftCard;
            if ($giftCard) {
                $giftCard->increment('remaining_balance', $usage->amount_used);
                if ($giftCard->used_count > 0) {
                    $giftCard->decrement('used_count');
                }
                // Saldo kembali → kartu yang tadi hangus karena max_usage
                // harus bisa dipakai lagi.
                if ($giftCard->status === 'used' && (float) $giftCard->remaining_balance > 0) {
                    $giftCard->update(['status' => 'active']);
                }
            }
        }

        if ($order->deposit_amount > 0 && $order->customer_id) {
            $newBalance = (Customer::find($order->customer_id)?->deposit_balance ?? 0) + $order->deposit_amount;

            CustomerDeposit::create([
                'customer_id' => $order->customer_id,
                'outlet_id' => $order->outlet_id,
                'user_id' => $order->user_id,
                'type' => 'refund',
                'amount' => $order->deposit_amount,
                'balance_after' => $newBalance,
                'reference' => 'order_cancel',
                'notes' => 'Refund deposit — pembatalan order #'.$order->order_number,
            ]);

            Customer::where('id', $order->customer_id)->increment('deposit_balance', $order->deposit_amount);
        }

        JournalService::reverseOrderRevenue($order);

        $order->updateQuietly(['payment_status' => 'refunded', 'remaining_amount' => 0]);

        // Jejak pembatalan untuk idempotency + audit.
        $anyServed = $order->kitchenTickets->contains(fn ($t) => $t->status === 'served');
        $anyStarted = $order->kitchenTickets->contains(fn ($t) => in_array($t->status, ['accepted', 'preparing', 'ready'], true));
        \App\Models\OrderCancellation::create([
            'order_id' => $order->id,
            'stage' => $anyServed ? 'after_served' : ($anyStarted ? 'in_production' : 'before_production'),
            'reason' => 'order dibatalkan',
            'stock_restored' => true,
            'notes' => 'Stok produk dikembalikan; bahan matang tidak.',
        ]);
        }); // end DB::transaction

        // Notifikasi di luar transaksi agar kegagalan kirim tak memutarbalikkan pembatalan.
        try {
            $whatsapp = new WhatsAppService;
            $whatsapp->sendOrderStatus($order);
        } catch (\Exception $e) {
            \Log::warning('WhatsApp notification failed on cancel: '.$e->getMessage());
        }

        try {
            if ($order->customer?->email) {
                $email = new EmailService;
                $email->sendOrderStatus($order, $order->customer->email);
            }
        } catch (\Exception $e) {
            \Log::warning('Email notification failed on cancel: '.$e->getMessage());
        }
    }

    /**
     * Concat aman lintas driver: MySQL memakai CONCAT(), SQLite memakai ||.
     * (Di MySQL, || adalah logika OR — bukan concat.)
     */
    protected static function appendColumnSql(string $column, string $suffix)
    {
        $quoted = DB::connection()->getPdo()->quote($suffix);

        if (DB::connection()->getDriverName() === 'sqlite') {
            return DB::raw("COALESCE({$column}, '') || {$quoted}");
        }

        return DB::raw("CONCAT(COALESCE({$column}, ''), {$quoted})");
    }

    public function scopeCompleted($query)
    {
        return $query->where('order_status', 'completed');
    }

    public function scopeExcludeCancelled($query)
    {
        return $query->where('order_status', '!=', 'cancelled');
    }

    public function scopeActive($query)
    {
        return $query->whereIn('order_status', ['pending', 'processing', 'completed']);
    }

    protected $fillable = [
        'order_number', 'client_uuid', 'parent_order_id', 'customer_id', 'outlet_id', 'user_id',
        'subtotal', 'discount_amount', 'tax_amount', 'service_charge_amount', 'tip_amount', 'total_amount',
        'commission_amount', 'currency', 'exchange_rate', 'payment_status', 'order_status', 'notes',
        'order_type', 'order_channel', 'queue_number', 'guest_count', 'deposit_amount', 'remaining_amount',
        'is_installment', 'installment_period', 'installment_count',
        'employee_id', 'order_notes', 'dining_table_id', 'table_session_id',
    ];

    protected function casts(): array
    {
        return [
            'parent_order_id' => 'integer',
            'customer_id' => 'integer',
            'outlet_id' => 'integer',
            'user_id' => 'integer',
            'employee_id' => 'integer',
            'dining_table_id' => 'integer',
            'table_session_id' => 'integer',
            'guest_count' => 'integer',
            'is_installment' => 'boolean',
            'installment_count' => 'integer',
            'deposit_amount' => 'decimal:2',
            'remaining_amount' => 'decimal:2',
            'commission_amount' => 'decimal:2',
            'subtotal' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'service_charge_amount' => 'decimal:2',
            'tip_amount' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'exchange_rate' => 'decimal:4',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function outlet(): BelongsTo
    {
        return $this->belongsTo(Outlet::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function loyaltyPoints(): HasMany
    {
        return $this->hasMany(LoyaltyPoint::class);
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'employee_id');
    }

    public function installments(): HasMany
    {
        return $this->hasMany(Installment::class);
    }

    public function paymentProofs(): HasMany
    {
        return $this->hasMany(PaymentProof::class);
    }

    public function taxInvoices(): HasMany
    {
        return $this->hasMany(TaxInvoice::class);
    }

    public function giftCardUsages(): HasMany
    {
        return $this->hasMany(GiftCardUsage::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'parent_order_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(Order::class, 'parent_order_id');
    }

    public function diningTable(): BelongsTo
    {
        return $this->belongsTo(DiningTable::class, 'dining_table_id');
    }

    public function tableSession(): BelongsTo
    {
        return $this->belongsTo(TableSession::class, 'table_session_id');
    }

    public function statusEvents(): HasMany
    {
        return $this->hasMany(OrderStatusEvent::class);
    }

    public function fulfillments(): HasMany
    {
        return $this->hasMany(OrderFulfillment::class);
    }

    public function cancellations(): HasMany
    {
        return $this->hasMany(OrderCancellation::class);
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(OrderRefund::class);
    }

    public function adjustments(): HasMany
    {
        return $this->hasMany(OrderAdjustment::class);
    }

    public function kitchenTickets(): HasMany
    {
        return $this->hasMany(KitchenTicket::class);
    }
}
