<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\JournalEntry;
use App\Models\Order;
use App\Models\Outlet;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\User;
use App\Services\CheckoutService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Integritas finansial: jurnal seimbang, tidak ada AR negatif,
 * tip/deposit/kembalian tercatat benar, retur & cancel konsisten.
 */
class FinancialCoreTest extends TestCase
{
    use RefreshDatabase;

    private function ctx(): array
    {
        $outlet = Outlet::create(['name' => 'Resto', 'code' => 'FIN', 'active' => true]);
        $owner = User::create(['name' => 'Owner', 'email' => 'o@fin.test', 'password' => 'password', 'role' => 'owner', 'active' => true]);
        $owner->outlets()->attach($outlet->id);
        $pm = PaymentMethod::create(['name' => 'Tunai', 'code' => 'CASH', 'active' => true, 'type' => 'offline']);
        $product = Product::create([
            'name' => 'Nasi', 'slug' => 'nasi-' . uniqid(), 'sku' => 'SKU' . uniqid(),
            'barcode' => '8' . random_int(1000000000, 9999999999),
            'cost_price' => 4000, 'selling_price' => 10000,
            'current_stock' => 100, 'active' => true,
            'outlet_id' => $outlet->id, 'is_menu_item' => true,
        ]);

        return compact('outlet', 'owner', 'pm', 'product');
    }

    private function balanced(int $orderId, string $ref = 'order'): void
    {
        $jes = JournalEntry::where('reference_type', $ref)->where('reference_id', $orderId)->get();
        $this->assertNotEmpty($jes, "Jurnal {$ref} order {$orderId} harus ada");
        foreach ($jes as $je) {
            $d = (float) $je->items()->sum('debit');
            $c = (float) $je->items()->sum('credit');
            $this->assertEqualsWithDelta($d, $c, 0.01, "Jurnal {$je->id} harus seimbang");
            foreach ($je->items as $it) {
                $this->assertGreaterThanOrEqual(0, (float) $it->debit, 'Debit negatif dilarang');
                $this->assertGreaterThanOrEqual(0, (float) $it->credit, 'Kredit negatif dilarang');
            }
        }
    }

    private function accountSum(string $code, int $orderId, ?string $ref = null): float
    {
        // Kas masuk lewat jurnal 'payment' (per payment), sisanya 'order'.
        // BEP & laporan memakai neto debit−kredit; akun normal-kredit
        // (pendapatan/kewajiban) bernilai negatif di sini.
        $q = \App\Models\JournalEntryItem::whereHas('account', fn ($aq) => $aq->where('code', $code));
        if ($ref !== null) {
            $q->whereHas('journalEntry', fn ($jq) => $jq->where('reference_type', $ref)->where('reference_id', $orderId));
        } else {
            $q->whereHas('journalEntry', function ($jq) use ($orderId) {
                $jq->where(function ($w) use ($orderId) {
                    $w->where(function ($x) use ($orderId) {
                        $x->where('reference_type', 'order')->where('reference_id', $orderId);
                    })->orWhere(function ($x) use ($orderId) {
                        $x->where('reference_type', 'payment')
                            ->whereIn('reference_id', \App\Models\Payment::where('order_id', $orderId)->select('id'));
                    });
                });
            });
        }

        return (float) $q->selectRaw('COALESCE(SUM(debit),0) - COALESCE(SUM(credit),0) as net')->value('net');
    }

    public function test_diskon_100_persen_tanpa_ar_negatif(): void
    {
        ['outlet' => $outlet, 'owner' => $owner, 'pm' => $pm, 'product' => $product] = $this->ctx();

        $order = app(CheckoutService::class)->checkout([
            'outlet_id' => $outlet->id,
            'items' => [['product_id' => $product->id, 'product_variant_id' => null, 'quantity' => 2, 'discount_percent' => 100]],
            'payments' => [['payment_method_id' => $pm->id, 'amount' => 0]],
            'use_tax' => false,
        ], $owner->id);

        $this->assertSame(0.0, (float) $order->total_amount);
        $this->balanced($order->id);
        // HPP tetap ada (4000 x 2), AR nol, bukan negatif.
        $this->assertSame(8000.0, $this->accountSum('5-1000', $order->id));
        $this->assertSame(0.0, $this->accountSum('4-1000', $order->id));
    }

    public function test_tip_masuk_total_dan_bukan_pendapatan(): void
    {
        ['outlet' => $outlet, 'owner' => $owner, 'pm' => $pm, 'product' => $product] = $this->ctx();

        $order = app(CheckoutService::class)->checkout([
            'outlet_id' => $outlet->id,
            'items' => [['product_id' => $product->id, 'product_variant_id' => null, 'quantity' => 1, 'discount_percent' => 0]],
            'payments' => [['payment_method_id' => $pm->id, 'amount' => 12000]],
            'use_tax' => false,
            'tip_amount' => 2000,
        ], $owner->id);

        $this->assertSame(12000.0, (float) $order->fresh()->total_amount);
        $this->balanced($order->id);
        // Neto debit−kredit: pendapatan kredit 10000, titipan kredit 2000.
        $this->assertSame(-10000.0, $this->accountSum('4-1000', $order->id));
        $this->assertSame(-2000.0, $this->accountSum('2-5000', $order->id));
    }

    public function test_deposit_divalidasi_didebet_dan_dijurnal(): void
    {
        ['outlet' => $outlet, 'owner' => $owner, 'pm' => $pm, 'product' => $product] = $this->ctx();
        $customer = Customer::create(['name' => 'Tamu', 'phone' => '0811' . random_int(10000000, 99999999)]);
        $customer->forceFill(['deposit_balance' => 5000])->save();

        // Tanpa customer → 422.
        try {
            app(CheckoutService::class)->checkout([
                'outlet_id' => $outlet->id,
                'items' => [['product_id' => $product->id, 'product_variant_id' => null, 'quantity' => 1]],
                'payments' => [],
                'deposit_amount' => 3000,
                'use_tax' => false,
            ], $owner->id);
            $this->fail('Harus ditolak tanpa customer.');
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->assertArrayHasKey('deposit_amount', $e->errors());
        }

        // Saldo kurang → 422.
        try {
            app(CheckoutService::class)->checkout([
                'outlet_id' => $outlet->id, 'customer_id' => $customer->id,
                'items' => [['product_id' => $product->id, 'product_variant_id' => null, 'quantity' => 1]],
                'payments' => [],
                'deposit_amount' => 99999,
                'use_tax' => false,
            ], $owner->id);
            $this->fail('Harus ditolak saat saldo kurang.');
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->assertArrayHasKey('deposit_amount', $e->errors());
        }

        $order = app(CheckoutService::class)->checkout([
            'outlet_id' => $outlet->id, 'customer_id' => $customer->id,
            'items' => [['product_id' => $product->id, 'product_variant_id' => null, 'quantity' => 1]],
            'payments' => [['payment_method_id' => $pm->id, 'amount' => 7000]],
            'deposit_amount' => 3000,
            'use_tax' => false,
        ], $owner->id);

        $this->assertSame(2000.0, (float) $customer->fresh()->deposit_balance);
        $this->assertTrue(\App\Models\CustomerDeposit::where('reference', 'order:' . $order->id)->where('type', 'deduct')->exists());
        $this->balanced($order->id);
        // Deposit dipakai = debit (mengurangi titipan).
        $this->assertSame(3000.0, $this->accountSum('2-4000', $order->id));
    }

    public function test_kembalian_dicatat_dan_tidak_masuk_kas(): void
    {
        ['outlet' => $outlet, 'owner' => $owner, 'pm' => $pm, 'product' => $product] = $this->ctx();

        $order = app(CheckoutService::class)->checkout([
            'outlet_id' => $outlet->id,
            'items' => [['product_id' => $product->id, 'product_variant_id' => null, 'quantity' => 1]],
            'payments' => [['payment_method_id' => $pm->id, 'amount' => 15000]],
            'use_tax' => false,
        ], $owner->id);

        $pay = \App\Models\Payment::where('order_id', $order->id)->firstOrFail();
        $this->assertSame(5000.0, (float) $pay->change_amount);
        // Kas yang dijurnal = neto 10000, bukan 15000.
        $this->assertSame(10000.0, $this->accountSum('1-1000', $order->id));
        $this->assertSame('paid', $order->fresh()->payment_status);
    }

    public function test_cancel_tanpa_jurnal_tidak_menimbulkan_hantu(): void
    {
        ['outlet' => $outlet, 'owner' => $owner, 'pm' => $pm, 'product' => $product] = $this->ctx();

        // Order pending (tanpa bayar) tidak memposting jurnal.
        $order = app(CheckoutService::class)->checkout([
            'outlet_id' => $outlet->id,
            'items' => [['product_id' => $product->id, 'product_variant_id' => null, 'quantity' => 1]],
            'payments' => [],
            'use_tax' => false,
        ], $owner->id);
        $this->assertSame('pending', $order->order_status);
        $this->assertSame(0, JournalEntry::where('reference_type', 'order')->where('reference_id', $order->id)->count());

        $order->update(['order_status' => 'cancelled']);

        $this->assertSame(0, JournalEntry::where('reference_type', 'order_cancel')->where('reference_id', $order->id)->count());
    }

    public function test_approve_tidak_double_posting(): void
    {
        ['outlet' => $outlet, 'owner' => $owner, 'pm' => $pm, 'product' => $product] = $this->ctx();

        $order = app(CheckoutService::class)->checkout([
            'outlet_id' => $outlet->id,
            'items' => [['product_id' => $product->id, 'product_variant_id' => null, 'quantity' => 3, 'discount_percent' => 0]],
            'payments' => [['payment_method_id' => $pm->id, 'amount' => 30000]],
            'use_tax' => false,
        ], $owner->id);
        $this->assertSame(1, JournalEntry::where('reference_type', 'order')->where('reference_id', $order->id)->count());

        app(\App\Services\ApprovalService::class)->flagForApproval($order->fresh());
        $this->assertSame('pending_approval', $order->fresh()->order_status);
        app(\App\Services\ApprovalService::class)->approve($order->fresh(), $owner->id);

        $this->assertSame('completed', $order->fresh()->order_status);
        $this->assertSame(1, JournalEntry::where('reference_type', 'order')->where('reference_id', $order->id)->count());
        // HPP tepat 1x.
        $this->assertSame(12000.0, $this->accountSum('5-1000', $order->id));
    }

    public function test_retur_parsial_konsisten(): void
    {
        ['outlet' => $outlet, 'owner' => $owner, 'pm' => $pm, 'product' => $product] = $this->ctx();

        $order = app(CheckoutService::class)->checkout([
            'outlet_id' => $outlet->id,
            'items' => [['product_id' => $product->id, 'product_variant_id' => null, 'quantity' => 2, 'discount_percent' => 10]],
            'payments' => [['payment_method_id' => $pm->id, 'amount' => 18000]],
            'use_tax' => false,
        ], $owner->id);

        $item = $order->orderItems()->first();
        $retur = \App\Models\Retur::create([
            'order_id' => $order->id, 'outlet_id' => $outlet->id, 'user_id' => $owner->id,
            'type' => 'customer_return', 'total_amount' => 0, 'status' => 'pending',
        ]);
        \App\Models\ReturnItem::create([
            'return_id' => $retur->id, 'product_id' => $product->id,
            'quantity' => 1, 'unit_price' => 9000,
        ]);
        $retur->update(['status' => 'completed']);

        // Jurnal retur: revenue debit 9000, HPP balik 4000 (snapshot), seimbang.
        $this->balanced($retur->id, 'return');
        $jes = JournalEntry::where('reference_type', 'return')->where('reference_id', $retur->id)->get();
        $rev = 0;
        foreach ($jes as $je) {
            foreach ($je->items as $it) {
                if ($it->account && $it->account->code === '4-1000') {
                    $rev += (float) $it->debit - (float) $it->credit;
                }
            }
        }
        $this->assertSame(9000.0, $rev);
    }

    public function test_split_bill_konsisten_dan_dapur_tersambung(): void
    {
        ['outlet' => $outlet, 'owner' => $owner, 'pm' => $pm, 'product' => $product] = $this->ctx();

        // Stasiun dapur agar tiket terbentuk.
        $station = \App\Models\KitchenStation::create(['outlet_id' => $outlet->id, 'name' => 'Dapur', 'code' => 'DPR', 'active' => true, 'sort_order' => 1]);
        \App\Models\MenuItemStation::create(['product_id' => $product->id, 'kitchen_station_id' => $station->id]);

        $order = app(CheckoutService::class)->checkout([
            'outlet_id' => $outlet->id,
            'items' => [['product_id' => $product->id, 'product_variant_id' => null, 'quantity' => 4, 'discount_percent' => 0]],
            'payments' => [['payment_method_id' => $pm->id, 'amount' => 40000]],
            'use_tax' => false,
        ], $owner->id);
        $item = $order->orderItems()->first();

        $child = app(CheckoutService::class)->splitBill($order->fresh(), [
            ['order_item_id' => $item->id, 'quantity' => 1],
        ], $owner->id, []);

        // Ledger: induk (30000) + anak (10000) = 40000 = semula.
        // (Saldo debit−kredit: pendapatan normal di sisi kredit.)
        $indRev = $this->accountSum('4-1000', $order->id) + $this->splitOut('4-1000', $child->id);
        $childRev = $this->accountSum('4-1000', $child->id);
        $this->assertEqualsWithDelta(-30000.0, $indRev, 0.01);
        $this->assertEqualsWithDelta(-10000.0, $childRev, 0.01);

        // Dapur: pindah SEBAGIAN — tiket induk berkurang jadi 3, anak dapat tiket sendiri.
        $this->assertTrue(\App\Models\KitchenTicket::where('order_id', $child->id)->exists());
        $this->assertEqualsWithDelta(3, \App\Models\KitchenTicketItem::where('order_item_id', $item->id)->whereNotIn('status', ['cancelled'])->sum('quantity'), 0.01);

        // Pindah PENUH sisa 3 — baris induk dibatalkan, tidak dimasak ganda.
        $child2 = app(CheckoutService::class)->splitBill($order->fresh(), [
            ['order_item_id' => $item->id, 'quantity' => 3],
        ], $owner->id, []);
        $this->assertSame(0, \App\Models\KitchenTicketItem::where('order_item_id', $item->id)->whereNotIn('status', ['served', 'cancelled'])->count());
        $this->assertSame(1, \App\Models\KitchenTicketItem::where('order_item_id', $item->id)->where('status', 'cancelled')->count());
        $this->assertTrue(\App\Models\KitchenTicket::where('order_id', $child2->id)->exists());
    }

    private function splitOut(string $code, int $childId): float
    {
        return (float) \App\Models\JournalEntryItem::whereHas('journalEntry', fn ($q) => $q
                ->where('reference_type', 'order_split')->where('reference_id', $childId))
            ->whereHas('account', fn ($q) => $q->where('code', $code))
            ->selectRaw('COALESCE(SUM(debit),0) - COALESCE(SUM(credit),0) as net')->value('net');
    }

    public function test_pay_endpoint_melunasi_pending(): void
    {
        ['outlet' => $outlet, 'owner' => $owner, 'pm' => $pm, 'product' => $product] = $this->ctx();

        $order = app(CheckoutService::class)->checkout([
            'outlet_id' => $outlet->id,
            'items' => [['product_id' => $product->id, 'product_variant_id' => null, 'quantity' => 1]],
            'payments' => [],
            'use_tax' => false,
        ], $owner->id);
        $this->assertSame('pending', $order->order_status);

        $resp = $this->actingAs($owner, 'api')->postJson("/api/v1/orders/{$order->id}/pay", [
            'amount' => 10000, 'payment_method_id' => $pm->id,
        ]);
        $resp->assertOk()->assertJsonPath('data.payment_status', 'paid');

        $order = $order->fresh();
        $this->assertSame('completed', $order->order_status);
        $this->assertSame(1, JournalEntry::where('reference_type', 'order')->where('reference_id', $order->id)->count());
        $this->balanced($order->id);
    }
}
