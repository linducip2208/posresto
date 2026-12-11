<?php

namespace App\Models;

use App\Services\JournalService;
use App\Traits\Auditable;
use App\Traits\HasOutletScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class Retur extends Model
{
    use Auditable, HasFactory, HasOutletScope;

    protected $table = 'returns';

    protected static function booted(): void
    {
        static::creating(function (Retur $retur) {
            if (blank($retur->return_number)) {
                $retur->return_number = static::generateNumber();
            }

            if (blank($retur->type)) {
                $retur->type = 'customer_return';
            }
        });

        static::updated(function (Retur $retur) {
            if ($retur->wasChanged('status') && $retur->status === 'completed') {
                $retur->applyReturn();
            }
        });
    }

    /**
     * Nilai refund untuk sejumlah qty dari satu baris order.
     * Basis = total yang benar-benar dibayar (tanpa ongkir/tip), dialokasikan
     * proporsional menurut subtotal net tiap baris. Dengan begitu diskon
     * header, pajak, dan service charge ikut terproporsi — bukan harga bruto.
     */
    public static function refundableAmount(Order $order, OrderItem $item, int $qty): float
    {
        $qty = max(1, $qty);
        $lineQty = max(1, (int) $item->quantity);
        $allNet = (float) $order->orderItems()->sum('subtotal');
        if ($allNet <= 0) {
            return 0.0;
        }

        $base = max(
            0,
            (float) $order->total_amount
            - (float) ($order->delivery_fee ?? 0)
            - (float) ($order->tip_amount ?? 0)
        );
        $lineShare = $base * ((float) $item->subtotal / $allNet);

        return round($lineShare * min($qty, $lineQty) / $lineQty, 2);
    }

    public static function generateNumber(): string
    {
        $prefix = 'RT-'.now()->format('Ymd').'-';
        $last = static::where('return_number', 'like', $prefix.'%')
            ->orderBy('return_number', 'desc')
            ->first();
        $next = $last ? (int) substr($last->return_number, -4) + 1 : 1;

        return $prefix.str_pad($next, 4, '0', STR_PAD_LEFT);
    }

    protected $fillable = [
        'return_number', 'order_id', 'outlet_id', 'user_id',
        'type', 'total_amount', 'reason', 'status', 'notes', 'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'total_amount' => 'decimal:2',
            'completed_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function outlet(): BelongsTo
    {
        return $this->belongsTo(Outlet::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function returnItems(): HasMany
    {
        return $this->hasMany(ReturnItem::class, 'return_id');
    }

    /**
     * Validasi kumulatif: total yang pernah di-refund (retur completed)
     * + yang diminta tidak boleh melebihi qty yang dibeli.
     * Mencegah refund ganda melebihi pembelian (mis. beli 10, refund 6 + 5).
     *
     * @param  array<int, array{product_id:int, quantity:int}>  $rows
     */
    public static function assertCumulativeQty(Order $order, array $rows, ?int $ignoreReturId = null): void
    {
        $purchased = OrderItem::where('order_id', $order->id)
            ->selectRaw('product_id, SUM(quantity) as qty')
            ->groupBy('product_id')
            ->pluck('qty', 'product_id');

        $refunded = ReturnItem::whereHas('retur', function ($q) use ($order, $ignoreReturId) {
            $q->where('order_id', $order->id)->where('status', 'completed');
            if ($ignoreReturId) {
                $q->where('id', '!=', $ignoreReturId);
            }
        })
            ->selectRaw('product_id, SUM(quantity) as qty')
            ->groupBy('product_id')
            ->pluck('qty', 'product_id');

        $requested = [];
        foreach ($rows as $row) {
            $pid = (int) $row['product_id'];
            $requested[$pid] = ($requested[$pid] ?? 0) + (int) $row['quantity'];
        }

        foreach ($requested as $pid => $qty) {
            $max = (int) ($purchased[$pid] ?? 0);
            $done = (int) ($refunded[$pid] ?? 0);
            if ($qty < 1 || $done + $qty > $max) {
                throw ValidationException::withMessages([
                    'items' => "Qty refund melebihi sisa yang bisa di-refund (dibeli {$max}, sudah refund {$done}).",
                ]);
            }
        }
    }

    /**
     * Terapkan efek retur: stok kembali, stock movement, serial kembali, jurnal balik.
     * Idempotent — hanya jalan sekali (dicek via completed_at).
     */
    public function applyReturn(): void
    {
        if ($this->completed_at !== null) {
            return;
        }

        DB::transaction(function () {
            // Refresh: total_amount dihitung ulang oleh ReturnItem::saved
            // via query builder, instance ini masih basi.
            $this->refresh();
            // Backstop: validasi kumulatif juga saat retur dari admin panel.
            if ($this->order_id) {
                $order = Order::where('id', $this->order_id)->lockForUpdate()->first();
                if ($order) {
                    static::assertCumulativeQty($order, $this->returnItems->map(fn ($i) => [
                        'product_id' => $i->product_id,
                        'quantity' => $i->quantity,
                    ])->toArray(), $this->id);
                }
            }

            $this->loadMissing('returnItems.product');

            foreach ($this->returnItems as $item) {
                $product = $item->product;
                $variantId = $item->product_variant_id;

                if ($variantId) {
                    $variant = \App\Models\ProductVariant::whereKey($variantId)->lockForUpdate()->first();
                    if ($variant) {
                        $variant->increment('current_stock', $item->quantity);
                    }
                } elseif ($product) {
                    $product->increment('current_stock', $item->quantity);
                }

                if ($product || $variantId) {
                    StockMovement::create([
                        'product_id' => $item->product_id,
                        'product_variant_id' => $variantId,
                        'outlet_id' => $this->outlet_id,
                        'type' => 'in',
                        'quantity' => $item->quantity,
                        'reference_type' => 'return',
                        'reference_id' => $this->id,
                        'notes' => 'Retur penjualan #'.$this->return_number,
                    ]);
                }

                if ($product && $product->tracksSerial() && $this->order_id) {
                    $orderItemIds = $item->order_item_id
                        ? [$item->order_item_id]
                        : OrderItem::where('order_id', $this->order_id)
                            ->where('product_id', $item->product_id)
                            ->pluck('id')->all();

                    SerialNumber::where('product_id', $item->product_id)
                        ->whereIn('order_item_id', $orderItemIds)
                        ->where('status', 'sold')
                        ->orderBy('id')
                        ->limit($item->quantity)
                        ->update([
                            'status' => 'in_stock',
                            'order_item_id' => null,
                            'notes' => 'Kembali via retur #'.$this->return_number,
                        ]);
                }
            }

            JournalService::postSalesReturn($this);

            if ($this->order_id) {
                $refunded = (float) static::where('order_id', $this->order_id)
                    ->where('status', 'completed')->sum('total_amount');
                $order = Order::whereKey($this->order_id)->lockForUpdate()->first();

                if ($order) {
                    $isFullRefund = $refunded >= (float) $order->total_amount && (float) $order->total_amount > 0;
                    $payments = $order->payments()
                        ->whereIn('status', ['success', 'confirmed', 'completed'])
                        ->with('paymentMethod.account')
                        ->lockForUpdate()
                        ->get();

                    // Refund parsial dari order yang sudah dibayar: pindahkan
                    // kredit AR dari jurnal retur ke akun metode bayar asli
                    // (Kas/Bank/QRIS). Refund penuh sudah ditangani reversal.
                    if (! $isFullRefund && $payments->isNotEmpty()) {
                        JournalService::postReturnSettlement($this, $payments->first());
                    }

                    // Uang tunai benar-benar keluar dari laci. Sekali per retur.
                    $cashPayment = $payments->first(fn (Payment $p) => $p->isCash());
                    if ($cashPayment && (float) $this->total_amount > 0) {
                        $already = CashDrawerTransaction::where('order_id', $this->order_id)
                            ->where('type', 'cash_out')
                            ->where('notes', 'like', '%'.$this->return_number.'%')
                            ->exists();
                        if (! $already) {
                            $activeShift = Shift::where('outlet_id', $this->outlet_id)
                                ->where('status', 'open')->latest('started_at')->first();
                            CashDrawerTransaction::create([
                                'shift_id' => $activeShift?->id,
                                'order_id' => $this->order_id,
                                'type' => 'cash_out',
                                'amount' => (float) $this->total_amount,
                                'payment_method' => $cashPayment->payment_method_id,
                                'notes' => 'Refund tunai retur '.$this->return_number,
                            ]);
                        }
                    }

                    // Bila refund penuh: order + pembayaran ikut selesai agar
                    // laporan & kas tidak double-count.
                    if ($isFullRefund) {
                        foreach ($payments as $payment) {
                            JournalService::reversePaymentReceived($payment);
                            $payment->update(['status' => 'refunded']);
                        }
                        $order->update(['payment_status' => 'refunded', 'remaining_amount' => 0, 'order_status' => 'refunded']);
                    }
                }
            }

            $this->updateQuietly(['completed_at' => now()]);
        });
    }
}
