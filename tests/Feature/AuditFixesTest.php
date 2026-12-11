<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\JournalEntry;
use App\Models\Outlet;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\Retur;
use App\Models\ReturnItem;
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\CheckoutService;
use App\Services\JournalService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/**
 * Regresi temuan audit: kurang bayar, rekalkulasi total, akun metode bayar,
 * split pending, dan refund tunai parsial.
 */
class AuditFixesTest extends TestCase
{
    use RefreshDatabase;

    private function ctx(): array
    {
        $outlet = Outlet::create(['name' => 'Resto', 'code' => 'AUD', 'active' => true]);
        $owner = User::create([
            'name' => 'Owner', 'email' => 'owner@audit.test', 'password' => 'password',
            'role' => 'owner', 'active' => true,
        ]);
        $owner->outlets()->attach($outlet->id);
        $pm = PaymentMethod::create(['name' => 'Tunai', 'code' => 'CASH', 'active' => true, 'type' => 'offline']);
        $product = Product::create([
            'name' => 'Nasi', 'slug' => 'nasi-'.uniqid(), 'sku' => 'SKU'.uniqid(),
            'barcode' => '8'.random_int(1000000000, 9999999999),
            'cost_price' => 4000, 'selling_price' => 10000,
            'current_stock' => 100, 'active' => true,
            'outlet_id' => $outlet->id, 'is_menu_item' => true,
        ]);

        return compact('outlet', 'owner', 'pm', 'product');
    }

    private function accountNet(string $code): float
    {
        return (float) \App\Models\JournalEntryItem::whereHas('account', fn ($q) => $q->where('code', $code))
            ->selectRaw('COALESCE(SUM(debit),0) - COALESCE(SUM(credit),0) as net')->value('net');
    }

    public function test_pos_menolak_pembayaran_kurang(): void
    {
        ['outlet' => $outlet, 'owner' => $owner, 'pm' => $pm, 'product' => $product] = $this->ctx();

        $this->expectException(ValidationException::class);

        app(CheckoutService::class)->checkout([
            'outlet_id' => $outlet->id,
            'items' => [['product_id' => $product->id, 'quantity' => 2]],
            'payments' => [['payment_method_id' => $pm->id, 'amount' => 5000]],
            'require_full_payment' => true,
        ], $owner->id);
    }

    public function test_batal_item_menghitung_ulang_pajak_dan_service(): void
    {
        ['outlet' => $outlet, 'owner' => $owner, 'product' => $product] = $this->ctx();
        SystemSetting::setValue('tax_percent', '10');
        SystemSetting::setValue('service_charge_percent', '5');

        $order = app(CheckoutService::class)->checkout([
            'outlet_id' => $outlet->id,
            // Dua baris terpisah agar pembatalan satu baris menyisakan satu baris.
            'items' => [
                ['product_id' => $product->id, 'quantity' => 1],
                ['product_id' => $product->id, 'quantity' => 1],
            ],
            'payments' => [],
        ], $owner->id);

        $this->assertSame(2, $order->orderItems()->count());
        $this->assertSame(23000.0, (float) $order->total_amount);
        $this->assertSame(2000.0, (float) $order->tax_amount);
        $this->assertSame(1000.0, (float) $order->service_charge_amount);

        $item = $order->orderItems()->first();
        $order = app(CheckoutService::class)->cancelOrderItem($item, $owner->id, 'tes');

        $this->assertSame(10000.0, (float) $order->subtotal);
        $this->assertSame(1000.0, (float) $order->tax_amount);
        $this->assertSame(500.0, (float) $order->service_charge_amount);
        $this->assertSame(11500.0, (float) $order->total_amount);
    }

    public function test_command_memetakan_metode_ke_akun_coa(): void
    {
        $cash = PaymentMethod::create(['name' => 'Tunai', 'code' => 'CASH', 'type' => 'offline', 'active' => true]);
        $qris = PaymentMethod::create(['name' => 'QRIS', 'code' => 'QRIS', 'type' => 'qris', 'active' => true]);
        $transfer = PaymentMethod::create(['name' => 'Transfer Bank', 'code' => 'TRF', 'type' => 'transfer', 'active' => true]);

        $this->artisan('payment-methods:map-accounts')->assertSuccessful();

        $this->assertSame('1-1000', $cash->fresh()->account?->code);
        $this->assertSame('1-1020', $qris->fresh()->account?->code);
        $this->assertSame('1-1010', $transfer->fresh()->account?->code);
    }

    public function test_jurnal_pembayaran_memakai_akun_metode(): void
    {
        ['outlet' => $outlet, 'owner' => $owner, 'product' => $product] = $this->ctx();
        JournalService::seedDefaultCOA();

        $bank = Account::where('code', '1-1010')->firstOrFail();
        $qris = PaymentMethod::create([
            'name' => 'QRIS', 'code' => 'QRIS', 'type' => 'qris',
            'account_id' => $bank->id, 'active' => true,
        ]);

        $order = app(CheckoutService::class)->checkout([
            'outlet_id' => $outlet->id,
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
            'payments' => [['payment_method_id' => $qris->id, 'amount' => 10000]],
        ], $owner->id);

        $payment = $order->payments()->firstOrFail();
        $journal = JournalEntry::where('reference_type', 'payment')->where('reference_id', $payment->id)->firstOrFail();
        $bankDebit = (float) $journal->items()->where('account_id', $bank->id)->sum('debit');

        $this->assertSame(10000.0, $bankDebit);
    }

    public function test_split_pending_mengakui_pendapatan_saat_anak_dibayar(): void
    {
        ['outlet' => $outlet, 'owner' => $owner, 'pm' => $pm, 'product' => $product] = $this->ctx();

        $order = app(CheckoutService::class)->checkout([
            'outlet_id' => $outlet->id,
            'items' => [['product_id' => $product->id, 'quantity' => 2]],
            'payments' => [],
        ], $owner->id);

        $item = $order->orderItems()->first();
        $child = app(CheckoutService::class)->splitBill($order->fresh(), [
            ['order_item_id' => $item->id, 'quantity' => 1],
        ], $owner->id);

        $this->assertSame('pending', $child->order_status);

        Payment::create([
            'order_id' => $child->id,
            'payment_method_id' => $pm->id,
            'amount' => 10000,
            'status' => 'success',
            'paid_at' => now(),
        ]);
        $child = CheckoutService::settleOrder($child->fresh());

        $this->assertSame('completed', $child->order_status);
        $this->assertSame(1, JournalEntry::where('reference_type', 'order')->where('reference_id', $child->id)->count());
        // Kas +10.000, AR 0 (dibayar lalu diakui pendapatannya).
        $this->assertSame(0.0, $this->accountNet('1-1100'));
        $this->assertSame(-10000.0, $this->accountNet('4-1000'));
    }

    public function test_refund_memakai_harga_neto_bukan_bruto(): void
    {
        ['outlet' => $outlet, 'owner' => $owner, 'pm' => $pm, 'product' => $product] = $this->ctx();

        // 2 x 10.000, diskon baris 10% → pelanggan bayar 18.000 (9.000/pcs).
        $order = app(CheckoutService::class)->checkout([
            'outlet_id' => $outlet->id,
            'items' => [['product_id' => $product->id, 'quantity' => 2, 'discount_percent' => 10]],
            'payments' => [['payment_method_id' => $pm->id, 'amount' => 18000]],
        ], $owner->id);

        $token = $owner->createToken('t', ['pos-access'])->plainTextToken;
        $resp = $this->withToken($token)->postJson("/api/v1/orders/{$order->id}/refund", [
            'items' => [['order_item_id' => $order->orderItems()->first()->id, 'quantity' => 1]],
        ]);

        $resp->assertCreated();
        $this->assertSame(9000.0, (float) Retur::firstOrFail()->total_amount);
    }

    public function test_refund_parsial_tunai_membuat_cash_out_dan_jurnal_reklas(): void
    {
        ['outlet' => $outlet, 'owner' => $owner, 'pm' => $pm, 'product' => $product] = $this->ctx();

        $order = app(CheckoutService::class)->checkout([
            'outlet_id' => $outlet->id,
            'items' => [['product_id' => $product->id, 'quantity' => 2]],
            'payments' => [['payment_method_id' => $pm->id, 'amount' => 20000]],
        ], $owner->id);

        $retur = Retur::create([
            'order_id' => $order->id, 'outlet_id' => $outlet->id, 'user_id' => $owner->id,
            'type' => 'customer_return', 'total_amount' => 0, 'status' => 'pending',
        ]);
        ReturnItem::create([
            'return_id' => $retur->id, 'product_id' => $product->id,
            'quantity' => 1, 'unit_price' => 10000,
        ]);
        $retur->update(['status' => 'completed']);

        $this->assertDatabaseHas('cash_drawer_transactions', [
            'order_id' => $order->id, 'type' => 'cash_out', 'amount' => 10000,
        ]);
        $this->assertSame(1, JournalEntry::where('reference_type', 'return_settlement')->where('reference_id', $retur->id)->count());
        // AR bersih nol: retur mengkredit AR lalu direklas ke Kas.
        $this->assertSame(0.0, $this->accountNet('1-1100'));
        $this->assertSame(-10000.0, $this->accountNet('4-1000'));
    }
}
