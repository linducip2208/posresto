<?php

namespace App\Services;

use App\Models\GiftCard;
use App\Models\GiftCardUsage;
use App\Models\KitchenTicket;
use App\Models\KitchenTicketItem;
use App\Models\MenuChannelPrice;
use App\Models\MenuItemModifierGroup;
use App\Models\ModifierOption;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderItemModifier;
use App\Models\OrderStatusEvent;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\SerialNumber;
use App\Models\StockMovement;
use App\Models\SystemSetting;
use App\Models\TableSession;
use App\Scopes\OutletScope;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CheckoutService
{
    /**
     * Payload ternormalisasi:
     * [
     *   'outlet_id' => int (required),
     *   'items' => [['product_id'=>int,'product_variant_id'=>?int,'quantity'=>int,'discount_percent'=>float,
     *                'item_notes'=>?string,
     *                'modifiers'=>[['modifier_option_id'=>int,'quantity'=>int]]]],
     *   'payments' => [['payment_method_id'=>int,'amount'=>float]],
     *   'customer_id'=>?int,'employee_id'=>?int,
     *   'discount_approved_by'=>?int (wajib bila diskon item melebihi batas peran)
     *   'order_type'=>?string,'order_channel'=>?string (dine_in/takeaway/pickup/delivery/qr/counter/waiter/online/walk_in),
     *   'dining_table_id'=>?int,'table_session_id'=>?int,'guest_count'=>?int,
     *   'delivery_address'=>?string (wajib bila delivery),'recipient_name'=>?string,'recipient_phone'=>?string,
     *   'service_charge_percent'=>?float (0-100, default setting service_charge_percent),
     *   'tip_amount'=>?float,
     *   'order_notes'=>?string,'notes'=>?string,
     *   'voucher_code'=>?string,'use_tax'=>bool,'deposit_amount'=>float,
     *   'is_installment'=>bool,'installment_period'=>?string,'installment_count'=>int,
     *   'serial_numbers'=> [product_id => [sn,...]] (opsional, atau per-item 'serial_numbers'=>[]),
     * ]
     */
    /**
     * Batas diskon (%) per peran. Owner tidak dibatasi (null).
     * Diubah via SystemSetting: discount_limit_{role} (default di bawah).
     */
    protected function maxDiscountFor(string $role): ?float
    {
        if ($role === 'owner') {
            return null;
        }
        $defaults = ['manager' => 50, 'admin' => 20, 'gudang' => 0, 'kasir' => 10];

        return (float) SystemSetting::getValue('discount_limit_' . $role, $defaults[$role] ?? 10);
    }

    /**
     * Validasi pemberi persetujuan (owner/manager aktif, satu outlet,
     * bukan diri sendiri). Dipakai untuk diskon over-limit & void.
     */
    protected function resolveApprover(mixed $approvedBy, int $outletId, int $actorId, string $field = 'discount_approved_by'): \App\Models\User
    {
        $approver = \App\Models\User::whereKey((int) $approvedBy)->where('active', true)->first();
        if (! $approver || ! in_array(strtolower((string) $approver->role), ['owner', 'manager'], true)) {
            throw ValidationException::withMessages([$field => 'Persetujuan harus dari owner/manager yang aktif.']);
        }
        if ((int) $approver->id === $actorId) {
            throw ValidationException::withMessages([$field => 'Tidak bisa menyetujui diri sendiri.']);
        }
        if (strtolower((string) $approver->role) !== 'owner' && ! $approver->outlets()->whereKey($outletId)->exists()) {
            throw ValidationException::withMessages([$field => 'Pemberi persetujuan tidak terdaftar di outlet ini.']);
        }

        return $approver;
    }

    /**
     * Kurangi stok produk/varian secara atomik (guard >= qty).
     * Scope outlet dilepas seperti pemuatan produk (otorisasi sudah
     * divalidasi eksplisit oleh pemanggil terhadap outlet order).
     * Kembalikan true bila berhasil, false bila stok tidak cukup.
     */
    protected function decrementStock(int $productId, ?int $variantId, float $qty): bool
    {
        if ($variantId) {
            $affected = ProductVariant::withoutGlobalScope(OutletScope::class)
                ->whereKey($variantId)->where('current_stock', '>=', $qty)->decrement('current_stock', $qty);
            if (! $affected) {
                return false;
            }
        }

        return (bool) Product::withoutGlobalScope(OutletScope::class)
            ->whereKey($productId)->where('current_stock', '>=', $qty)->decrement('current_stock', $qty);
    }

    public function checkout(array $payload, int $userId): Order
    {
        return DB::transaction(function () use ($payload, $userId) {
            $outletId = (int) ($payload['outlet_id'] ?? 0);
            if ($outletId <= 0) {
                throw ValidationException::withMessages(['outlet_id' => 'Outlet wajib diisi.']);
            }
            if (empty($payload['items']) || ! is_array($payload['items'])) {
                throw ValidationException::withMessages(['items' => 'Keranjang masih kosong.']);
            }
            // payments boleh kosong → order pending. Jika diisi harus array.
            $paymentsInput = $payload['payments'] ?? [];
            if (! is_array($paymentsInput)) {
                throw ValidationException::withMessages(['payments' => 'Pembayaran tidak valid.']);
            }

            // Harga (pajak/service charge) ditentukan server. Hanya user dengan
            // izin edit-sistem (owner/manager) yang boleh menimpanya dari payload.
            $actor = \App\Models\User::find($userId);
            $canOverridePricing = $actor
                && ($actor->hasPermission('*') || $actor->hasPermission('edit-sistem'));
            $useTax = $canOverridePricing ? (bool) ($payload['use_tax'] ?? true) : true;
            $taxPercent = $useTax ? (float) SystemSetting::getValue('tax_percent', '0') : 0.0;

            // Resto: validasi meja/sesi (aturan: sesi open + outlet sama).
            $tableSession = null;
            $diningTableId = isset($payload['dining_table_id']) ? (int) $payload['dining_table_id'] : null;
            if (! empty($payload['table_session_id'])) {
                $tableSession = TableSession::where('id', (int) $payload['table_session_id'])
                    ->where('outlet_id', $outletId)
                    ->lockForUpdate()->first();
                if (! $tableSession || $tableSession->status !== 'open') {
                    throw ValidationException::withMessages(['table_session_id' => 'Sesi meja tidak valid atau sudah ditutup.']);
                }
                $diningTableId = $diningTableId ?: (int) $tableSession->dining_table_id;
                if ($diningTableId !== (int) $tableSession->dining_table_id) {
                    throw ValidationException::withMessages(['dining_table_id' => 'Meja tidak cocok dengan sesi aktif.']);
                }
            } elseif ($diningTableId) {
                // Meja tanpa sesi (mis. reservasi walk-in): pastikan milik outlet yang sama.
                $tableOutlet = \App\Models\DiningTable::where('id', $diningTableId)->value('outlet_id');
                if (! $tableOutlet || (int) $tableOutlet !== $outletId) {
                    throw ValidationException::withMessages(['dining_table_id' => 'Meja tidak tersedia di outlet ini.']);
                }
            }

            $orderChannel = strtolower((string) ($payload['order_channel'] ?? 'walk_in'));
            $validChannels = ['walk_in', 'dine_in', 'takeaway', 'pickup', 'delivery', 'qr', 'counter', 'waiter', 'online'];
            if (! in_array($orderChannel, $validChannels, true)) {
                throw ValidationException::withMessages(['order_channel' => 'Channel order tidak dikenal.']);
            }

            // Delivery: alamat wajib + ongkir (zona dipilih > flat setting).
            $deliveryFee = 0.0;
            $deliveryZone = null;
            $deliveryAddress = trim((string) ($payload['delivery_address'] ?? ''));
            if ($orderChannel === 'delivery') {
                if ($deliveryAddress === '') {
                    throw ValidationException::withMessages(['delivery_address' => 'Alamat antar wajib diisi.']);
                }
                if (! empty($payload['delivery_zone_id'])) {
                    $deliveryZone = \App\Models\DeliveryZone::where('id', (int) $payload['delivery_zone_id'])
                        ->where('outlet_id', $outletId)->where('active', true)->first();
                    if (! $deliveryZone) {
                        throw ValidationException::withMessages(['delivery_zone_id' => 'Zona antar tidak valid.']);
                    }
                }
                $deliveryFee = $deliveryZone
                    ? round((float) $deliveryZone->fee, 2)
                    : round(max(0, (float) SystemSetting::getValue('delivery_flat_fee', '0')), 2);
            }

            $serviceChargePercent = ($canOverridePricing && array_key_exists('service_charge_percent', $payload))
                ? (float) $payload['service_charge_percent']
                : (float) SystemSetting::getValue('service_charge_percent', '0');
            if ($serviceChargePercent < 0 || $serviceChargePercent > 100) {
                throw ValidationException::withMessages(['service_charge_percent' => 'Service charge 0-100%.']);
            }
            $tipAmount = round((float) ($payload['tip_amount'] ?? 0), 2);
            if ($tipAmount < 0) {
                throw ValidationException::withMessages(['tip_amount' => 'Tip tidak boleh negatif.']);
            }

            // 1. Kunci + validasi stok + ambil harga server
            $lines = [];
            $subtotal = 0.0;
            $discountTotal = 0.0;
            $approvalNotes = [];

            // Preload sekali (anti N+1): grup modifier per produk, opsi modifier, harga channel.
            $payloadProductIds = collect($payload['items'])->map(fn ($r) => (int) ($r['product_id'] ?? 0))->filter()->unique()->values()->all();
            $payloadOptionIds = collect($payload['items'])->flatMap(fn ($r) => collect($r['modifiers'] ?? [])->map(fn ($m) => (int) ($m['modifier_option_id'] ?? 0)))->filter()->unique()->values()->all();
            $groupMap = MenuItemModifierGroup::whereIn('product_id', $payloadProductIds)->get()->groupBy('product_id');
            $optionMap = $payloadOptionIds ? ModifierOption::with('group')->whereIn('id', $payloadOptionIds)->get()->keyBy('id') : collect();
            $groupDetailMap = \App\Models\ModifierGroup::whereIn('id', $groupMap->flatten()->pluck('modifier_group_id')->unique()->values()->all())->get()->keyBy('id');
            $channelPriceMap = $orderChannel !== 'walk_in'
                ? MenuChannelPrice::whereIn('product_id', $payloadProductIds)->where('channel', $orderChannel)->where('active', true)->get()->keyBy(fn ($r) => $r->product_id.'|'.($r->product_variant_id ?? 0))
                : collect();

            foreach ($payload['items'] as $idx => $raw) {
                $productId = (int) ($raw['product_id'] ?? 0);
                $variantId = isset($raw['product_variant_id']) && $raw['product_variant_id'] ? (int) $raw['product_variant_id'] : null;
                $qty = (int) ($raw['quantity'] ?? 0);
                $discPct = (float) ($raw['discount_percent'] ?? 0);

                if ($productId <= 0 || $qty < 1) {
                    throw ValidationException::withMessages(["items.$idx.quantity" => 'Item tidak valid.']);
                }
                if ($discPct < 0 || $discPct > 100) {
                    throw ValidationException::withMessages(["items.$idx.discount_percent" => 'Diskon 0-100%.']);
                }

                // Batas diskon per peran: over-limit wajib persetujuan owner/manager.
                $actorRole = strtolower((string) ($actor?->role ?? 'kasir'));
                $discLimit = $this->maxDiscountFor($actorRole);
                if ($discLimit !== null && $discPct > $discLimit) {
                    $approver = $this->resolveApprover($payload['discount_approved_by'] ?? null, $outletId, $userId);
                    $approvalNotes[] = "Diskon {$discPct}% disetujui {$approver->name}.";
                }

                /** @var Product $product */
                // Produk harus milik outlet ini atau produk pusat (outlet_id null).
                // Global OutletScope dilepas: service memvalidasi outlet secara
                // eksplisit per payload dan tidak boleh tergantung sisa auth
                // ambient (guard cache / Octane / queue) yang bisa salah filter.
                $product = Product::withoutGlobalScope(OutletScope::class)
                    ->where('id', $productId)
                    ->where(function ($q) use ($outletId) {
                        $q->whereNull('outlet_id')->orWhere('outlet_id', $outletId);
                    })
                    ->lockForUpdate()->first();
                if (! $product || ! $product->active) {
                    throw ValidationException::withMessages(["items.$idx.product_id" => 'Produk tidak tersedia di outlet ini.']);
                }

                // Resto: menu habis / di luar jadwal tidak bisa dipesan.
                if ($product->is_menu_item) {
                    if ($product->is_sold_out) {
                        throw ValidationException::withMessages(["items.$idx.product_id" => "Menu \"{$product->name}\" sedang habis."]);
                    }
                    if (\App\Models\MenuAvailability::blocksNow($product->id, $outletId)) {
                        throw ValidationException::withMessages(["items.$idx.product_id" => "Menu \"{$product->name}\" tidak tersedia saat ini."]);
                    }
                }

                $variant = null;
                if ($variantId) {
                    $variant = ProductVariant::withoutGlobalScope(OutletScope::class)
                        ->where('id', $variantId)
                        ->where('product_id', $productId)
                        ->lockForUpdate()->first();
                    if (! $variant) {
                        throw ValidationException::withMessages(["items.$idx.product_variant_id" => 'Varian tidak valid.']);
                    }
                    if ((int) $variant->current_stock < $qty) {
                        throw ValidationException::withMessages(["items.$idx.quantity" => "Stok varian \"{$product->name} ({$variant->name})\" kurang (sisa {$variant->current_stock})."]);
                    }
                }

                // Stok induk selalu dicek (konsisten dengan PosController)
                $product->refresh();
                if ((int) $product->current_stock < $qty) {
                    throw ValidationException::withMessages(["items.$idx.quantity" => "Stok \"{$product->name}\" kurang (sisa {$product->current_stock})."]);
                }

                // Harga server — abaikan harga dari client (anti price-tampering).
                // Channel resto (dine_in/delivery/...) boleh punya harga khusus.
                $unitPrice = $variant && (float) $variant->selling_price > 0
                    ? (float) $variant->selling_price
                    : (float) $product->selling_price;
                if ($orderChannel !== 'walk_in') {
                    $channelPrice = $channelPriceMap->get($productId.'|'.($variantId ?? 0))?->price;
                    if ($channelPrice !== null && (float) $channelPrice > 0) {
                        $unitPrice = (float) $channelPrice;
                    }
                }

                $lineSubtotal = $unitPrice * $qty;
                $lineDisc = round($lineSubtotal * $discPct / 100, 2);

                // Modifier resto: validasi opsi milik grup yang terpasang di produk.
                $modifierTotal = 0.0;
                $modifierLines = [];
                $rawModifiers = $raw['modifiers'] ?? [];
                if (! is_array($rawModifiers)) {
                    throw ValidationException::withMessages(["items.$idx.modifiers" => 'Format modifier tidak valid.']);
                }
                $allowedGroupIds = isset($groupMap[$productId]) ? $groupMap[$productId]->pluck('modifier_group_id')->all() : [];
                $groupCounts = [];
                foreach ($rawModifiers as $mIdx => $mRaw) {
                    $optionId = (int) ($mRaw['modifier_option_id'] ?? 0);
                    $mQty = (float) ($mRaw['quantity'] ?? 1);
                    if ($optionId <= 0 || $mQty <= 0) {
                        throw ValidationException::withMessages(["items.$idx.modifiers.$mIdx" => 'Modifier tidak valid.']);
                    }
                    $option = $optionMap->get($optionId);
                    if (! $option || ! $option->active || ! $option->group || ! $option->group->active) {
                        throw ValidationException::withMessages(["items.$idx.modifiers.$mIdx" => 'Opsi modifier tidak tersedia.']);
                    }
                    if (! in_array($option->modifier_group_id, $allowedGroupIds, true)) {
                        throw ValidationException::withMessages(["items.$idx.modifiers.$mIdx" => 'Modifier tidak berlaku untuk menu ini.']);
                    }
                    if ($option->group->outlet_id && (int) $option->group->outlet_id !== $outletId) {
                        throw ValidationException::withMessages(["items.$idx.modifiers.$mIdx" => 'Modifier beda outlet.']);
                    }
                    $groupCounts[$option->modifier_group_id] = ($groupCounts[$option->modifier_group_id] ?? 0) + $mQty;
                    $delta = round((float) $option->price_delta * $mQty, 2);
                    $modifierTotal += $delta;
                    $modifierLines[] = ['option' => $option, 'quantity' => $mQty, 'delta' => $delta];
                }
                // Grup wajib + batas pilihan.
                foreach ($allowedGroupIds as $gid) {
                    $group = $groupDetailMap->get($gid);
                    if (! $group) {
                        continue;
                    }
                    $count = $groupCounts[$gid] ?? 0;
                    if ($group->required && $count < max(1, (int) $group->min_select)) {
                        throw ValidationException::withMessages(["items.$idx.modifiers" => 'Pilih '.$group->name.' (wajib).']);
                    }
                    if ((int) $group->max_select > 0 && $count > (int) $group->max_select) {
                        throw ValidationException::withMessages(["items.$idx.modifiers" => $group->name.' maksimal '.$group->max_select.' pilihan.']);
                    }
                }

                $subtotal += $lineSubtotal + $modifierTotal;
                $discountTotal += $lineDisc;

                // Validasi serial/IMEI
                $serials = $raw['serial_numbers'] ?? [];
                $this->assertSerials($product, $qty, is_array($serials) ? $serials : []);

                $lines[] = [
                    'product' => $product,
                    'variant' => $variant,
                    'product_id' => $productId,
                    'product_variant_id' => $variantId,
                    'quantity' => $qty,
                    'unit_price' => $unitPrice,
                    'discount_percent' => $discPct,
                    'discount_amount' => $lineDisc,
                    'subtotal' => $lineSubtotal - $lineDisc + $modifierTotal,
                    'modifier_total' => $modifierTotal,
                    'modifier_lines' => $modifierLines,
                    'item_notes' => isset($raw['item_notes']) ? (string) $raw['item_notes'] : null,
                    'serial_numbers' => is_array($serials) ? array_values($serials) : [],
                ];
            }

            // 2. Promo otomatis (TERBAIK, tidak di-stack) + voucher (stack, cap subtotal)
            $promoLines = array_map(fn ($l) => [
                'product_id' => $l['product_id'],
                'quantity' => $l['quantity'],
                'unit_price' => $l['unit_price'],
                'subtotal' => $l['subtotal'],
            ], $lines);
            $promoDiscount = 0.0;
            $promoName = null;
            if (! ($payload['skip_promo'] ?? false)) {
                $best = (new PromoService)->bestDiscount($outletId, $subtotal - $discountTotal, $promoLines);
                $promoDiscount = (float) $best['discount'];
                $promoName = $best['promo']?->name;
            }

            $voucherDiscount = 0.0;
            $voucher = null;
            if (! empty($payload['voucher_code'])) {
                $resolved = $this->resolveVoucher((string) $payload['voucher_code'], $subtotal - $discountTotal - $promoDiscount);
                $voucher = $resolved['giftCard'];
                $voucherDiscount = $resolved['discount'];
            }

            $totalDiscount = min($subtotal, $discountTotal + $promoDiscount + $voucherDiscount);
            $taxable = max(0, $subtotal - $totalDiscount);
            $taxAmount = round($taxable * $taxPercent / 100, 2);
            $serviceChargeAmount = round($taxable * $serviceChargePercent / 100, 2);
            // Tip ditagih ke tamu (masuk total) — dicatat terpisah sebagai titipan, bukan pendapatan.
            $totalAmount = round($taxable + $taxAmount + $serviceChargeAmount + $deliveryFee + $tipAmount, 2);

            $payments = collect($paymentsInput)->map(fn ($p) => [
                'payment_method_id' => (int) ($p['payment_method_id'] ?? 0),
                'amount' => (float) ($p['amount'] ?? 0),
            ])->values();
            // Metode bayar wajib ada & aktif (anti ID metode ngawur/nonaktif).
            if ($payments->isNotEmpty()) {
                $methodIds = $payments->pluck('payment_method_id')->unique()->values()->all();
                $validMethods = \App\Models\PaymentMethod::whereIn('id', $methodIds)->where('active', true)->pluck('id')->all();
                foreach ($methodIds as $mid) {
                    if (! in_array($mid, $validMethods, true)) {
                        throw ValidationException::withMessages(['payments' => 'Metode pembayaran tidak valid atau nonaktif.']);
                    }
                }
            }
            foreach ($payments as $p) {
                if ($p['payment_method_id'] <= 0 || $p['amount'] < 0) {
                    throw ValidationException::withMessages(['payments' => 'Pembayaran tidak valid.']);
                }
            }
            $totalPaid = (float) $payments->sum('amount');
            $deposit = (float) ($payload['deposit_amount'] ?? 0);
            if ($deposit < 0) {
                throw ValidationException::withMessages(['deposit_amount' => 'Deposit tidak boleh negatif.']);
            }
            if ($deposit > $totalAmount) {
                throw ValidationException::withMessages(['deposit_amount' => 'Deposit melebihi total tagihan.']);
            }
            $isPending = $payments->isEmpty() && $deposit <= 0; // QR self-order tanpa bayar
            $isPaid = ($totalPaid + $deposit) >= $totalAmount;
            if (($payload['require_full_payment'] ?? false) && ! $isPaid) {
                throw ValidationException::withMessages([
                    'paid_amount' => 'Pembayaran kurang dari total tagihan (Rp '.number_format($totalAmount - $totalPaid - $deposit, 0, ',', '.').').',
                ]);
            }
            // Order hanya boleh selesai bila pembayaran + deposit menutup total.
            // Kurang bayar tetap pending agar meja/antrean & piutang tidak ditutup.
            $initialStatus = $isPending
                ? ($payload['order_status'] ?? 'pending')
                : ($isPaid ? 'completed' : 'pending');

            // 3. Nomor antrian aman dalam transaksi (lock baris hari ini).
            // Scope global dilepas: filter outlet eksplisit di bawah.
            $todayCount = Order::withoutGlobalScope(OutletScope::class)
                ->where('outlet_id', $outletId)
                ->whereDate('created_at', today())
                ->lockForUpdate()
                ->count();
            $queueNumber = str_pad($todayCount + 1, 3, '0', STR_PAD_LEFT);

            // 4. Nomor order unik (retry anti-collision)
            $orderNumber = $this->uniqueOrderNumber();

            $order = Order::create([
                'order_number' => $orderNumber,
                'client_uuid' => $payload['client_uuid'] ?? null,
                'customer_id' => $payload['customer_id'] ?? null,
                'outlet_id' => $outletId,
                'user_id' => $userId,
                'employee_id' => $payload['employee_id'] ?? null,
                'order_type' => $payload['order_type'] ?? SystemSetting::getDefaultOrderType(),
                'order_channel' => $orderChannel,
                'dining_table_id' => $diningTableId,
                'table_session_id' => $tableSession?->id,
                'guest_count' => max(1, (int) ($payload['guest_count'] ?? $tableSession->guest_count ?? 1)),
                'queue_number' => $queueNumber,
                'subtotal' => $subtotal,
                'discount_amount' => $totalDiscount,
                'tax_amount' => $taxAmount,
                'service_charge_amount' => $serviceChargeAmount,
                'tip_amount' => $tipAmount,
                'delivery_fee' => $deliveryFee,
                'total_amount' => $totalAmount,
                'deposit_amount' => $deposit,
                'remaining_amount' => max(0, $totalAmount - $totalPaid - $deposit),
                'is_installment' => (bool) ($payload['is_installment'] ?? false),
                'installment_period' => $payload['installment_period'] ?? null,
                'installment_count' => (int) ($payload['installment_count'] ?? 1),
                'payment_status' => $isPending ? 'pending' : ($isPaid ? 'paid' : 'partial'),
                'order_status' => $initialStatus,
                'order_notes' => $payload['order_notes'] ?? null,
                'notes' => trim(($promoName ? "[promo:$promoName] " : '').($approvalNotes ? '['.implode(' ', $approvalNotes).'] ' : '').($payload['notes'] ?? '')),
            ]);

            // 5. Tulis item + kurangi stok + movement
            foreach ($lines as $line) {
                /** @var Product $product */
                $product = $line['product'];
                $variant = $line['variant'];

                $orderItem = OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $line['product_id'],
                    'product_variant_id' => $line['product_variant_id'],
                    'quantity' => $line['quantity'],
                    'unit_price' => $line['unit_price'],
                    'discount_percent' => $line['discount_percent'],
                    'discount_amount' => $line['discount_amount'],
                    'subtotal' => $line['subtotal'],
                    // Snapshot HPP saat jual — jurnal historis tetap benar walau resep berubah.
                    'unit_cost' => round((float) \App\Services\JournalService::resolveUnitCost($product), 2),
                    'serial_number' => implode(',', $line['serial_numbers']),
                    'item_notes' => $line['item_notes'],
                    'production_status' => 'new',
                    'product_name_snapshot' => $product->name,
                    'unit_price_snapshot' => $line['unit_price'],
                    'tax_snapshot' => 0,
                    'discount_snapshot' => $line['discount_amount'],
                ]);

                foreach ($line['modifier_lines'] as $ml) {
                    $opt = $ml['option'];
                    OrderItemModifier::create([
                        'order_item_id' => $orderItem->id,
                        'modifier_group_id' => $opt->modifier_group_id,
                        'modifier_option_id' => $opt->id,
                        'group_name_snapshot' => $opt->group->name,
                        'option_name_snapshot' => $opt->name,
                        'price_delta_snapshot' => $opt->price_delta,
                        'quantity' => $ml['quantity'],
                    ]);
                }

                // Tandai serial terjual — kondisional atomik: bila sudah
                // diambil transaksi paralel, affected < count → tolak.
                $warrantyMonths = (int) ($product->warranty_months ?? 0);
                $marked = 0;
                foreach ($line['serial_numbers'] as $sn) {
                    $marked += (int) SerialNumber::where('product_id', $line['product_id'])
                        ->where('serial_number', $sn)
                        ->where('status', 'in_stock')
                        ->lockForUpdate()
                        ->update([
                            'status' => 'sold',
                            'order_item_id' => $orderItem->id,
                            'outlet_id' => $outletId,
                            'warranty_expires_at' => $warrantyMonths > 0
                                ? now()->addMonths($warrantyMonths)->toDateString()
                                : null,
                        ]);
                }
                if ($marked < count($line['serial_numbers'])) {
                    throw ValidationException::withMessages(['items' => "IMEI \"{$product->name}\" sudah terpakai transaksi lain, ulangi."]);
                }

                // Kurangi varian (jika ada) DAN induk — konsisten, anti inflasi/deflasi.
                // Guard atomik: bila stok berubah di tengah jalan, tolak (anti race).
                if (! $this->decrementStock($line['product_id'], $line['product_variant_id'], $line['quantity'])) {
                    throw ValidationException::withMessages(['items' => "Stok \"{$product->name}\" tidak mencukupi."]);
                }

                StockMovement::create([
                    'product_id' => $line['product_id'],
                    'product_variant_id' => $line['product_variant_id'],
                    'outlet_id' => $outletId,
                    'type' => 'out',
                    'quantity' => $line['quantity'],
                    'reference_type' => 'order',
                    'reference_id' => $order->id,
                    'notes' => 'Penjualan #'.$order->order_number,
                ]);
            }

            // 6. Voucher usage
            if ($voucher) {
                GiftCardUsage::create([
                    'gift_card_id' => $voucher->id,
                    'order_id' => $order->id,
                    'amount_used' => $voucherDiscount,
                ]);
                if ($voucher->type === 'nominal') {
                    $voucher->decrement('remaining_balance', $voucherDiscount);
                }
                $voucher->increment('used_count');
                if ($voucher->used_count >= $voucher->max_usage) {
                    $voucher->update(['status' => 'used']);
                }
            }

            // 7. Payments — kembalian dihitung DULU agar jurnal kas langsung neto.
            $offlineIds = \App\Models\PaymentMethod::whereIn('id', collect($payments)->pluck('payment_method_id')->unique()->values()->all())
                ->where('type', 'offline')->pluck('id')->all();
            $offlinePaid = 0.0;
            foreach ($payments as $p) {
                if (in_array((int) $p['payment_method_id'], $offlineIds, true)) {
                    $offlinePaid += (float) $p['amount'];
                }
            }
            $totalPaidGross = (float) collect($payments)->sum('amount');
            $cashNeeded = max(0, round($totalAmount - ($totalPaidGross - $offlinePaid) - $deposit, 2));
            $changeLeft = max(0, round($offlinePaid - $cashNeeded, 2));

            $paymentIds = [];
            $reversed = array_reverse($payments->all(), true);
            $changeByIdx = [];
            foreach ($reversed as $idx => $p) {
                $give = 0.0;
                if ($changeLeft > 0 && in_array((int) $p['payment_method_id'], $offlineIds, true)) {
                    $give = min($changeLeft, (float) $p['amount']);
                    $changeLeft = round($changeLeft - $give, 2);
                }
                $changeByIdx[$idx] = $give;
            }
            foreach ($payments as $idx => $p) {
                $pay = Payment::create([
                    'order_id' => $order->id,
                    'payment_method_id' => $p['payment_method_id'],
                    'amount' => $p['amount'],
                    'change_amount' => $changeByIdx[$idx] ?? 0,
                    'split_index' => $idx,
                    'status' => 'success',
                    'paid_at' => now(),
                ]);
                $paymentIds[] = $pay->id;
            }

            // 7b. Deposit: wajib ada customer + saldo cukup; langsung didebet.
            if ($deposit > 0) {
                if (empty($order->customer_id)) {
                    throw ValidationException::withMessages(['deposit_amount' => 'Deposit butuh data pelanggan.']);
                }
                $customer = \App\Models\Customer::whereKey($order->customer_id)->lockForUpdate()->firstOrFail();
                if ((float) $customer->deposit_balance < $deposit) {
                    throw ValidationException::withMessages(['deposit_amount' => 'Saldo deposit kurang (sisa Rp '.number_format((float) $customer->deposit_balance, 0, ',', '.').').']);
                }
                $customer->decrement('deposit_balance', $deposit);
                $depLog = \App\Models\CustomerDeposit::create([
                    'customer_id' => $customer->id,
                    'outlet_id' => $outletId,
                    'user_id' => $userId,
                    // ENUM kolom: topup|deduct|refund — 'deduct' = pakai deposit.
                    // Jurnalnya ikut postOrderRevenue (satu paket, idempoten).
                    'type' => 'deduct',
                    'amount' => $deposit,
                    'balance_after' => (float) $customer->fresh()->deposit_balance,
                    'reference' => 'order:'.$order->id,
                    'notes' => 'Pakai deposit untuk order #'.$order->order_number,
                ]);
            }

            // 8. Resto: audit status awal + routing dapur + konsumsi resep.
            OrderStatusEvent::create([
                'order_id' => $order->id,
                'user_id' => $userId,
                'from_status' => null,
                'to_status' => $order->order_status,
                'notes' => 'Order dibuat via '.($orderChannel === 'walk_in' ? ($order->order_type ?? 'walk_in') : $orderChannel).($diningTableId ? ' — meja #'.$diningTableId : ''),
            ]);

            // Delivery: buat pengiriman (kurir di-assign dari halaman delivery).
            if ($orderChannel === 'delivery') {
                \App\Models\Delivery::create([
                    'delivery_number' => 'DLV-'.$order->outlet_id.'-'.now()->format('Ymd').'-'.strtoupper(substr(uniqid(), -4)),
                    'order_id' => $order->id,
                    'outlet_id' => $outletId,
                    'status' => 'pending',
                    'shipping_address' => $deliveryAddress,
                    'recipient_name' => $payload['recipient_name'] ?? $payload['customer_name'] ?? null,
                    'recipient_phone' => $payload['recipient_phone'] ?? null,
                    'delivery_notes' => 'Ongkir Rp '.number_format($deliveryFee, 0, ',', '.').($deliveryZone ? ' ('.$deliveryZone->name.')' : ''),
                ]);
                \App\Models\OrderFulfillment::create([
                    'order_id' => $order->id,
                    'fulfillment_type' => 'delivery',
                    'status' => 'pending',
                    'delivery_fee' => $deliveryFee,
                    'delivery_address' => $deliveryAddress,
                ]);
            } elseif (in_array($orderChannel, ['pickup', 'takeaway'], true)) {
                \App\Models\OrderFulfillment::create([
                    'order_id' => $order->id,
                    'fulfillment_type' => 'pickup',
                    'status' => 'pending',
                ]);
            }

            $fresh = $order->fresh();
            KitchenService::routeOrder($fresh);
            if ($fresh->order_status === 'completed') {
                // Konsumsi resep dulu agar snapshot unit_cost memakai biaya FIFO/FEFO aktual.
                RecipeService::consumeForOrder($fresh);
                $fresh = $fresh->fresh(['orderItems.product']);
                // Jurnal pendapatan: item sudah lengkap di titik ini (HPP benar).
                JournalService::postOrderRevenue($fresh->loadMissing('orderItems.product'));
                // Order besar wajib persetujuan manager (→ pending_approval).
                try {
                    if (app(\App\Services\ApprovalService::class)->needsApproval($fresh)) {
                        app(\App\Services\ApprovalService::class)->flagForApproval($fresh);
                    }
                } catch (\Throwable $e) {
                    \Log::warning('Gagal flag approval order #'.$fresh->order_number.': '.$e->getMessage());
                }
            }

            return $fresh->fresh();
        });
    }

    /**
     * Split order: pindahkan sebagian item ke order baru (split bill).
     * $moves = [['order_item_id'=>int,'quantity'=>int], ...]
     *
     * Induk DIKURANGI (item + total) agar laporan tidak double-count;
     * anak mendapat porsi pro-rata diskon header + pajak. Jurnal:
     * anak auto-post via event, porsi pindah dibalik dari induk via
     * postOrderSplit — total ledger tidak berubah.
     */
    /**
     * Batalkan satu item order (hanya order aktif non-completed).
     * Stok produk dikembalikan + ledger; item tiket dapur terbuka dibatalkan.
     */
    public function cancelOrderItem(OrderItem $orderItem, int $userId, ?string $reason = null, ?int $approvedBy = null): Order
    {
        return DB::transaction(function () use ($orderItem, $userId, $reason, $approvedBy) {
            $order = Order::whereKey($orderItem->order_id)->lockForUpdate()->firstOrFail();
            if (in_array($order->order_status, ['completed', 'cancelled', 'refunded', 'void'], true)) {
                throw ValidationException::withMessages(['order_item_id' => 'Item order yang sudah selesai hanya bisa via retur.']);
            }

            // Void butuh persetujuan owner/manager untuk peran kasir/gudang.
            $actorRole = strtolower((string) (\App\Models\User::find($userId)?->role ?? 'kasir'));
            if (in_array($actorRole, ['kasir', 'gudang'], true)) {
                $approver = $this->resolveApprover($approvedBy, (int) $order->outlet_id, $userId, 'approved_by');
                $reason = trim(($reason ? $reason.' ' : '')."[Disetujui {$approver->name}]");
            }

            $item = OrderItem::whereKey($orderItem->id)->lockForUpdate()->firstOrFail();
            if ((int) $item->order_id !== (int) $order->id) {
                throw ValidationException::withMessages(['order_item_id' => 'Item tidak valid.']);
            }

            // Simpan komponen total SEBELUM item dihapus agar diskon header
            // (promo/voucher) dan tarif pajak/service tetap konsisten.
            [$headerDiscount, $taxPercent, $servicePercent] = static::totalComponents($order);

            // Kembalikan stok produk + ledger.
            if ($item->product_variant_id) {
                ProductVariant::find($item->product_variant_id)?->increment('current_stock', $item->quantity);
            }
            Product::find($item->product_id)?->increment('current_stock', $item->quantity);
            StockMovement::create([
                'product_id' => $item->product_id,
                'product_variant_id' => $item->product_variant_id,
                'outlet_id' => $order->outlet_id,
                'type' => 'in',
                'quantity' => $item->quantity,
                'reference_type' => 'order_item_cancel',
                'reference_id' => $order->id,
                'notes' => 'Batal item '.($item->product_name_snapshot ?? '').' — order #'.$order->order_number.($reason ? ' ('.$reason.')' : ''),
            ]);

            // Batalkan item tiket dapur yang belum final.
            KitchenTicketItem::where('order_item_id', $item->id)
                ->whereNotIn('status', ['served', 'cancelled'])
                ->update(['status' => 'cancelled']);

            $item->delete();

            static::recalculateOrderTotals($order, $headerDiscount, $taxPercent, $servicePercent);
            static::settleOrder($order->fresh());

            OrderStatusEvent::create([
                'order_id' => $order->id,
                'user_id' => $userId,
                'to_status' => $order->order_status,
                'notes' => 'Item dibatalkan: '.($item->product_name_snapshot ?? '').($reason ? ' — '.$reason : ''),
            ]);

            return $order->fresh();
        });
    }

    /**
     * Ubah qty item order aktif (pending/processing). Stok disesuaikan delta.
     */
    public function updateOrderItemQty(OrderItem $orderItem, int $newQty, int $userId, ?string $reason = null): Order
    {
        return DB::transaction(function () use ($orderItem, $newQty, $userId, $reason) {
            $order = Order::whereKey($orderItem->order_id)->lockForUpdate()->firstOrFail();
            if (in_array($order->order_status, ['completed', 'cancelled', 'refunded', 'void'], true)) {
                throw ValidationException::withMessages(['order_item_id' => 'Item order selesai hanya bisa via retur.']);
            }
            if ($newQty < 1 || $newQty > 1000) {
                throw ValidationException::withMessages(['quantity' => 'Qty 1–1000.']);
            }

            $item = OrderItem::whereKey($orderItem->id)->lockForUpdate()->firstOrFail();
            $delta = $newQty - (int) $item->quantity;
            if ($delta === 0) {
                return $order->fresh();
            }

            [$headerDiscount, $taxPercent, $servicePercent] = static::totalComponents($order);

            if ($delta > 0) {
                $available = (int) ($item->productVariant?->current_stock ?? $item->product?->current_stock ?? 0);
                if ($available < $delta) {
                    throw ValidationException::withMessages(['quantity' => 'Stok tidak cukup (sisa '.$available.').']);
                }
                if (! $this->decrementStock((int) $item->product_id, $item->product_variant_id ? (int) $item->product_variant_id : null, $delta)) {
                    throw ValidationException::withMessages(['quantity' => 'Stok berubah saat diproses, coba lagi.']);
                }
            } else {
                if ($item->product_variant_id) {
                    ProductVariant::find($item->product_variant_id)?->increment('current_stock', -$delta);
                }
                Product::find($item->product_id)?->increment('current_stock', -$delta);
            }
            StockMovement::create([
                'product_id' => $item->product_id,
                'product_variant_id' => $item->product_variant_id,
                'outlet_id' => $order->outlet_id,
                'type' => $delta > 0 ? 'out' : 'in',
                'quantity' => abs($delta),
                'reference_type' => 'order_item_qty',
                'reference_id' => $order->id,
                'notes' => 'Ubah qty '.$item->quantity.'→'.$newQty.' — order #'.$order->order_number.($reason ? ' ('.$reason.')' : ''),
            ]);

            $unitPrice = (float) $item->unit_price;
            $lineGross = round($unitPrice * $newQty, 2);
            $lineDisc = round($lineGross * (float) $item->discount_percent / 100, 2);
            $item->update([
                'quantity' => $newQty,
                'discount_amount' => $lineDisc,
                'subtotal' => round($lineGross - $lineDisc, 2),
            ]);

            // Samakan qty tiket dapur yang belum final.
            KitchenTicketItem::where('order_item_id', $item->id)
                ->whereNotIn('status', ['served', 'cancelled'])
                ->update(['quantity' => $newQty]);

            static::recalculateOrderTotals($order, $headerDiscount, $taxPercent, $servicePercent);
            static::settleOrder($order->fresh());

            OrderStatusEvent::create([
                'order_id' => $order->id,
                'user_id' => $userId,
                'to_status' => $order->order_status,
                'notes' => 'Qty item diubah: '.($item->product_name_snapshot ?? '').' → '.$newQty.($reason ? ' — '.$reason : ''),
            ]);

            return $order->fresh();
        });
    }

    /**
     * Rekonsiliasi pembayaran order: hitung ulang sisa + status, dan
     * naikkan pending → completed saat lunas (hook updated memposting
     * jurnal + konsumsi resep + referral tepat sekali).
     * Wajib dipanggil setiap ada perubahan pembayaran di luar checkout.
     */
    public static function settleOrder(Order $order): Order
    {
        return DB::transaction(function () use ($order) {
            $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            $paid = (float) \App\Models\Payment::where('order_id', $order->id)
                ->whereIn('status', ['success', 'confirmed', 'completed'])
                ->whereNull('deleted_at')->sum('amount');
            $remaining = max(0, round((float) $order->total_amount - $paid - (float) ($order->deposit_amount ?? 0), 2));
            $order->update([
                'payment_status' => $remaining <= 0 ? 'paid' : ($paid > 0 ? 'partial' : 'pending'),
                'remaining_amount' => $remaining,
            ]);
            if ($remaining <= 0 && $order->order_status === 'pending') {
                $order->update(['order_status' => 'completed']);
            }

            return $order->fresh();
        });
    }

    /**
     * Ambil komponen total order sebelum item diubah/dihapus:
     * diskon header (promo/voucher di luar diskon baris) + tarif efektif
     * pajak/service yang dipakai saat checkout.
     *
     * @return array{0: float, 1: float, 2: float}
     */
    protected static function totalComponents(Order $order): array
    {
        $itemDiscount = (float) $order->orderItems()->sum('discount_amount');
        $headerDiscount = max(0, round((float) $order->discount_amount - $itemDiscount, 2));

        $taxable = max(0, (float) $order->subtotal - (float) $order->discount_amount);
        $taxPercent = $taxable > 0 ? ((float) $order->tax_amount / $taxable) * 100 : 0.0;
        $servicePercent = $taxable > 0 ? ((float) $order->service_charge_amount / $taxable) * 100 : 0.0;

        return [$headerDiscount, $taxPercent, $servicePercent];
    }

    /**
     * Hitung ulang total dari item terkini (cancel item / ubah qty).
     * Subtotal = gross (subtotal item + diskon baris); diskon header tetap,
     * diskon baris dihitung ulang, lalu pajak & service dihitung ulang.
     */
    public static function recalculateOrderTotals(
        Order $order,
        float $headerDiscount,
        float $taxPercent,
        float $servicePercent
    ): Order {
        $subtotal = 0.0;
        $itemDiscount = 0.0;
        foreach ($order->orderItems()->get() as $item) {
            // item.subtotal adalah NET (sudah dikurangi diskon baris).
            $subtotal += (float) $item->subtotal + (float) $item->discount_amount;
            $itemDiscount += (float) $item->discount_amount;
        }
        $subtotal = round($subtotal, 2);
        $discount = min($subtotal, round($itemDiscount + max(0, $headerDiscount), 2));
        $taxable = max(0, round($subtotal - $discount, 2));
        $tax = round($taxable * $taxPercent / 100, 2);
        $service = round($taxable * $servicePercent / 100, 2);
        $total = round(
            $taxable + $tax + $service
            + (float) ($order->delivery_fee ?? 0)
            + (float) ($order->tip_amount ?? 0),
            2
        );

        $order->update([
            'subtotal' => $subtotal,
            'discount_amount' => $discount,
            'tax_amount' => $tax,
            'service_charge_amount' => $service,
            'total_amount' => $total,
        ]);

        return $order->fresh();
    }

    /**
     * Hitung ulang sisa + status bayar dari total terkini (void/ubah qty).
     */
    protected static function recomputePayment(Order $order): Order
    {
        return DB::transaction(function () use ($order) {
            $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            $paid = (float) \App\Models\Payment::where('order_id', $order->id)
                ->whereIn('status', ['success', 'confirmed', 'completed'])->sum('amount');
            $remaining = max(0, round((float) $order->total_amount - $paid - (float) ($order->deposit_amount ?? 0), 2));
            $order->update([
                'payment_status' => $remaining <= 0 ? 'paid' : ($paid > 0 ? 'partial' : 'pending'),
                'remaining_amount' => $remaining,
            ]);

            return $order->fresh();
        });
    }

    public function splitBill(Order $order, array $moves, int $userId, array $payments = []): Order
    {        return DB::transaction(function () use ($order, $moves, $userId, $payments) {
            // Kunci baris induk (anti-race antar split paralel) + baca ulang.
            $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            $order->loadMissing('orderItems');
            $moveMap = collect($moves)->keyBy('order_item_id');

            if ($moveMap->isEmpty()) {
                throw ValidationException::withMessages(['splits' => 'Item split wajib diisi.']);
            }

            // Hanya order aktif/pending yang bisa di-split. Order completed
            // boleh dipecah untuk alokasi laporan, TANPA pembayaran baru.
            if (in_array($order->order_status, ['cancelled', 'refunded', 'void'], true)) {
                throw ValidationException::withMessages(['splits' => 'Order ini sudah tidak aktif.']);
            }
            $parentCompleted = $order->order_status === 'completed';
            if ($parentCompleted && ! empty($payments)) {
                throw ValidationException::withMessages(['payments' => 'Order sudah lunas; split tidak menerima pembayaran baru.']);
            }

            // Otorisasi outlet di level service (tidak hanya mengandalkan caller).
            $user = \App\Models\User::find($userId);
            if ($user && ! in_array((int) $order->outlet_id, $user->getAccessibleOutletIds(), true)) {
                throw ValidationException::withMessages(['splits' => 'Anda tidak memiliki akses ke outlet ini.']);
            }

            // Semua item harus milik order ini (anti IDOR lintas order).
            $foreign = $moveMap->keys()->diff($order->orderItems->pluck('id'));
            if ($foreign->isNotEmpty()) {
                throw ValidationException::withMessages(['splits' => 'Item split tidak valid untuk order ini.']);
            }

            $parentSubtotal = (float) $order->subtotal;
            if ($parentSubtotal <= 0) {
                throw ValidationException::withMessages(['splits' => 'Order tidak bisa di-split.']);
            }

            // Porsi pindah per item: subtotal baris bersifat NET (unit×qty−diskon
            // baris), pola yang sama dipakai checkout. Diskon header di luar
            // diskon baris (promo/voucher) dibagi pro-rata nilai bruto.
            $itemDiscountTotal = (float) $order->orderItems->sum('discount_amount');
            $headerExtra = max(0, (float) ($order->discount_amount ?? 0) - $itemDiscountTotal);
            $childLines = [];
            $childGross = 0.0;
            $childItemDiscount = 0.0;
            foreach ($order->orderItems as $item) {
                $move = $moveMap->get($item->id);
                if (! $move) {
                    continue;
                }
                $qty = (int) ($move['quantity'] ?? 0);
                if ($qty < 1 || $qty > $item->quantity) {
                    throw ValidationException::withMessages(['splits' => "Qty split item #{$item->id} tidak valid."]);
                }
                $ratio = $qty / $item->quantity;
                $movedGross = round((float) $item->unit_price * $qty, 2);
                $movedDiscount = round((float) $item->discount_amount * $ratio, 2);
                $movedSubtotal = round($movedGross - $movedDiscount, 2);
                $childGross += $movedGross;
                $childItemDiscount += $movedDiscount;
                $childLines[] = [
                    'item' => $item,
                    'quantity' => $qty,
                    'discount_amount' => $movedDiscount,
                    'subtotal' => $movedSubtotal,
                    'parent_fully_moved' => $qty >= $item->quantity,
                ];
            }

            if ($childGross <= 0) {
                throw ValidationException::withMessages(['splits' => 'Total split harus > 0.']);
            }

            // Porsi header (diskon promo/voucher + pajak + service) pro-rata bruto.
            $headerRatio = min(1, $childGross / $parentSubtotal);
            $childDiscount = round($childItemDiscount + $headerExtra * $headerRatio, 2);
            $childTax = round((float) ($order->tax_amount ?? 0) * $headerRatio, 2);
            $childServiceCharge = round((float) ($order->service_charge_amount ?? 0) * $headerRatio, 2);
            $childSubtotal = round($childGross - $childItemDiscount, 2);
            $childTotal = round($childGross - $childDiscount + $childTax + $childServiceCharge, 2);

            // Validasi pembayaran anak: metode aktif + nominal wajar.
            $childPaid = 0.0;
            $methodIds = collect($payments)->map(fn ($p) => (int) ($p['payment_method_id'] ?? 0))->unique()->values();
            if ($methodIds->isNotEmpty()) {
                $validMethods = \App\Models\PaymentMethod::whereIn('id', $methodIds)->where('active', true)
                    ->pluck('id')->map(fn ($v) => (int) $v)->all();
                foreach ($methodIds as $mid) {
                    if (! in_array($mid, $validMethods, true)) {
                        throw ValidationException::withMessages(['payments' => 'Metode pembayaran split tidak valid/nonaktif.']);
                    }
                }
            }
            foreach ($payments as $p) {
                $amount = (float) ($p['amount'] ?? 0);
                if ($amount <= 0) {
                    throw ValidationException::withMessages(['payments' => 'Nominal pembayaran split harus > 0.']);
                }
                $childPaid += $amount;
            }
            if ($childPaid > $childTotal + 0.009) {
                throw ValidationException::withMessages(['payments' => 'Pembayaran split melebihi total anak.']);
            }

            // Pembayaran induk tidak boleh melebihi total induk setelah split.
            $paidStatuses = ['success', 'confirmed', 'completed'];
            $paidSoFar = (float) $order->payments()->whereIn('status', $paidStatuses)->sum('amount')
                + (float) ($order->deposit_amount ?? 0);
            $parentTotal = round((float) $order->total_amount - $childTotal, 2);
            if (! $parentCompleted && $paidSoFar > $parentTotal + 0.009) {
                throw ValidationException::withMessages(['splits' => 'Pembayaran induk melebihi sisa tagihan setelah split. Selesaikan refund dulu.']);
            }

            $child = Order::create([
                'order_number' => $this->uniqueOrderNumber(),
                'parent_order_id' => $order->id,
                'customer_id' => $order->customer_id,
                'outlet_id' => $order->outlet_id,
                'user_id' => $userId,
                'order_type' => $order->order_type,
                'order_channel' => $order->order_channel,
                'dining_table_id' => $order->dining_table_id,
                'table_session_id' => $order->table_session_id,
                'guest_count' => $order->guest_count,
                'queue_number' => $order->queue_number.'-S',
                'subtotal' => $childGross,
                'discount_amount' => $childDiscount,
                'tax_amount' => $childTax,
                'service_charge_amount' => $childServiceCharge,
                'tip_amount' => 0,
                'total_amount' => $childTotal,
                'deposit_amount' => 0,
                // Order induk yang sudah lunas: anak ikut lunas (alokasi).
                // Order aktif: anak pending sampai dibayar sendiri.
                'remaining_amount' => $parentCompleted ? 0 : $childTotal,
                'payment_status' => $parentCompleted ? 'paid' : 'pending',
                'order_status' => $parentCompleted ? 'completed' : 'pending',
                'notes' => 'Split dari #'.$order->order_number,
            ]);

            foreach ($childLines as $line) {
                /** @var \App\Models\OrderItem $item */
                $item = $line['item'];
                OrderItem::create([
                    'order_id' => $child->id,
                    'product_id' => $item->product_id,
                    'product_variant_id' => $item->product_variant_id,
                    'quantity' => $line['quantity'],
                    'unit_price' => $item->unit_price,
                    'discount_percent' => $item->discount_percent,
                    'discount_amount' => $line['discount_amount'],
                    'subtotal' => $line['subtotal'],
                    // Snapshot HPP ikut pindah agar jurnal anak tepat.
                    'unit_cost' => $item->unit_cost ?? \App\Services\JournalService::resolveUnitCost($item->product),
                    'item_notes' => $item->item_notes,
                    'production_status' => $item->production_status ?? 'new',
                    'product_name_snapshot' => $item->product_name_snapshot ?? $item->product?->name,
                    'unit_price_snapshot' => $item->unit_price_snapshot ?? $item->unit_price,
                    'tax_snapshot' => $item->tax_snapshot ?? 0,
                    'discount_snapshot' => $item->discount_snapshot ?? $line['discount_amount'],
                ]);

                // Kurangi induk; hapus baris yang pindah seluruhnya.
                $restQty = $item->quantity - $line['quantity'];
                if ($restQty <= 0) {
                    $item->delete();
                } else {
                    $item->update([
                        'quantity' => $restQty,
                        'discount_amount' => round((float) $item->discount_amount - $line['discount_amount'], 2),
                        'subtotal' => round((float) $item->subtotal - $line['subtotal'], 2),
                    ]);
                }
            }

            // Total induk = total lama − porsi anak (eksak, tanpa drift).
            $order->update([
                'subtotal' => round($parentSubtotal - $childGross, 2),
                'discount_amount' => round((float) ($order->discount_amount ?? 0) - $childDiscount, 2),
                'tax_amount' => round((float) ($order->tax_amount ?? 0) - $childTax, 2),
                'service_charge_amount' => round((float) ($order->service_charge_amount ?? 0) - $childServiceCharge, 2),
                'total_amount' => $parentTotal,
                'remaining_amount' => max(0, round($parentTotal - $paidSoFar, 2)),
                'payment_status' => $paidSoFar >= $parentTotal ? 'paid' : ($paidSoFar > 0 ? 'partial' : $order->payment_status),
            ]);
            // Bila sisa induk kini lunas, naikkan ke completed (posting revenue
            // untuk item yang tersisa). Bila belum, tetap pending.
            static::settleOrder($order->fresh());

            if ($parentCompleted) {
                // Induk sudah diakui pendapatannya: pindahkan porsi anak
                // (posting anak + kontra dari induk) agar ledger tetap netral.
                JournalService::postOrderRevenue($child->fresh('orderItems.product'));
                JournalService::postOrderSplit($child->fresh('orderItems.product'));
            }
            // Order aktif: pendapatan belum diakui. Anak tetap pending dan
            // settleOrder() akan memposting revenue saat anak lunas.

            // Dapur: anak dapat tiket sendiri. Baris induk yang pindah PENUH
            // dan belum dimasak dibatalkan agar tidak dimasak ganda;
            // pindah sebagian: qty tiket induk disesuaikan.
            $fullyMovedParentIds = [];
            foreach ($childLines as $line) {
                if (! empty($line['parent_fully_moved'])) {
                    $fullyMovedParentIds[] = (int) $line['item']->id;
                }
            }
            if ($fullyMovedParentIds) {
                \App\Models\KitchenTicketItem::whereIn('order_item_id', $fullyMovedParentIds)
                    ->whereNotIn('status', ['served', 'cancelled'])
                    ->update(['status' => 'cancelled', 'notes' => 'Pindah split bill']);
            }
            foreach ($order->orderItems()->whereNotIn('id', $fullyMovedParentIds)->get() as $remaining) {
                $movedQty = 0;
                foreach ($childLines as $line) {
                    if ((int) $line['item']->id === (int) $remaining->id) {
                        $movedQty += (int) $line['quantity'];
                    }
                }
                if ($movedQty <= 0) {
                    continue;
                }
                foreach (\App\Models\KitchenTicketItem::where('order_item_id', $remaining->id)->whereNotIn('status', ['served', 'cancelled'])->get() as $ti) {
                    $take = min((int) $ti->quantity, $movedQty);
                    if ($take <= 0) {
                        continue;
                    }
                    $newQty = (int) $ti->quantity - $take;
                    if ($newQty <= 0) {
                        $ti->update(['status' => 'cancelled', 'notes' => 'Pindah split bill']);
                    } else {
                        $ti->update(['quantity' => $newQty]);
                    }
                    $movedQty -= $take;
                    if ($movedQty <= 0) {
                        break;
                    }
                }
            }
            KitchenService::routeOrder($child->fresh());

            foreach ($payments as $idx => $p) {
                Payment::create([
                    'order_id' => $child->id,
                    'payment_method_id' => (int) $p['payment_method_id'],
                    'amount' => (float) $p['amount'],
                    'split_index' => $idx,
                    'status' => 'success',
                    'paid_at' => now(),
                ]);
            }

            // Order aktif: lunas → completed (hook posting revenue + resep),
            // belum lunas tetap pending agar bisa ditagih kemudian.
            if (! $parentCompleted) {
                $child = static::settleOrder($child->fresh());
            }

            return $child->fresh();
        });
    }

    protected function uniqueOrderNumber(): string
    {
        do {
            $number = 'ORD-'.date('Ymd-His').'-'.strtoupper(Str::random(4));
        } while (Order::where('order_number', $number)->exists());

        return $number;
    }

    protected function assertSerials(Product $product, int $qty, array $serials): void
    {
        $tracking = $product->serial_tracking ?? 'none';
        if ($tracking === 'none') {
            return;
        }
        if ($tracking === 'required' && count($serials) !== $qty) {
            throw ValidationException::withMessages([
                'items' => "IMEI wajib lengkap untuk \"{$product->name}\" (jumlah {$qty}).",
            ]);
        }
        if ($tracking === 'optional' && count($serials) > 0 && count($serials) !== $qty) {
            throw ValidationException::withMessages([
                'items' => "Jumlah IMEI \"{$product->name}\" harus sama dengan qty ({$qty}).",
            ]);
        }
        foreach ($serials as $sn) {
            $exists = SerialNumber::where('product_id', $product->id)
                ->where('serial_number', $sn)
                ->where('status', 'in_stock')
                ->exists();
            if (! $exists) {
                throw ValidationException::withMessages([
                    'items' => "IMEI \"{$sn}\" tidak tersedia.",
                ]);
            }
        }
    }

    protected function resolveVoucher(string $code, float $subtotal): array
    {
        // Kunci baris voucher selama checkout (anti redeem ganda paralel).
        $giftCard = GiftCard::where('code', trim($code))->lockForUpdate()->first();
        if (! $giftCard || ! $giftCard->isValid()) {
            throw ValidationException::withMessages(['voucher_code' => 'Voucher tidak valid/kadaluarsa.']);
        }
        if ($subtotal < (float) $giftCard->min_purchase) {
            throw ValidationException::withMessages(['voucher_code' => 'Minimal pembelian Rp '.number_format((float) $giftCard->min_purchase, 0, ',', '.')]);
        }
        $discount = $giftCard->type === 'discount_percent'
            ? round($subtotal * (float) $giftCard->value / 100, 2)
            : min((float) $giftCard->remaining_balance, $subtotal);

        return ['giftCard' => $giftCard, 'discount' => $discount];
    }
}
