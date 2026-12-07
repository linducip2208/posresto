<?php

namespace Tests\Feature;

use App\Models\Expense;
use App\Models\Order;
use App\Models\Outlet;
use App\Models\Payroll;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\User;
use App\Services\CheckoutService;
use App\Services\PayrollService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Kontrol kasir: batas diskon per peran + approval void,
 * dan payroll otomatis masuk laba rugi.
 */
class CashierControlPayrollTest extends TestCase
{
    use RefreshDatabase;

    private function ctx(): array
    {
        $outlet = Outlet::create(['name' => 'Resto', 'code' => 'CTL', 'active' => true]);
        $owner = User::create(['name' => 'Owner', 'email' => 'o@ctl.test', 'password' => 'password', 'role' => 'owner', 'active' => true]);
        $manager = User::create(['name' => 'Manager', 'email' => 'm@ctl.test', 'password' => 'password', 'role' => 'manager', 'active' => true]);
        $kasir = User::create(['name' => 'Kasir', 'email' => 'k@ctl.test', 'password' => 'password', 'role' => 'kasir', 'active' => true, 'base_salary' => 3000000]);
        foreach ([$owner, $manager, $kasir] as $u) {
            $u->outlets()->attach($outlet->id);
        }
        $pm = PaymentMethod::create(['name' => 'Tunai', 'code' => 'CASH', 'active' => true]);
        $product = Product::create([
            'name' => 'Nasi Goreng', 'slug' => 'ng-' . uniqid(),
            'sku' => 'SKU' . uniqid(), 'barcode' => '8' . random_int(1000000000, 9999999999),
            'cost_price' => 4000, 'selling_price' => 10000,
            'current_stock' => 100, 'active' => true,
            'outlet_id' => $outlet->id, 'is_menu_item' => true,
        ]);

        return compact('outlet', 'owner', 'manager', 'kasir', 'pm', 'product');
    }

    public function test_diskon_over_limit_ditolak_tanpa_approval_manager(): void
    {
        ['outlet' => $outlet, 'owner' => $owner, 'kasir' => $kasir, 'manager' => $manager, 'pm' => $pm, 'product' => $product] = $this->ctx();

        $payload = [
            'outlet_id' => $outlet->id,
            'items' => [['product_id' => $product->id, 'product_variant_id' => null, 'quantity' => 1, 'discount_percent' => 30]],
            'payments' => [['payment_method_id' => $pm->id, 'amount' => 7000]],
            'use_tax' => false,
        ];

        // Kasir (limit 10%) tanpa approval → 422 minta persetujuan.
        try {
            app(CheckoutService::class)->checkout($payload, $kasir->id);
            $this->fail('Harusnya ditolak.');
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->assertArrayHasKey('discount_approved_by', $e->errors());
        }

        // Dengan approval manager → lolos + tercatat di notes.
        $order = app(CheckoutService::class)->checkout(
            $payload + ['discount_approved_by' => $manager->id],
            $kasir->id
        );
        $this->assertStringContainsString('disetujui', $order->notes);

        // Owner bebas diskon berapa pun.
        $order2 = app(CheckoutService::class)->checkout([
            'outlet_id' => $outlet->id,
            'items' => [['product_id' => $product->id, 'product_variant_id' => null, 'quantity' => 1, 'discount_percent' => 50]],
            'payments' => [['payment_method_id' => $pm->id, 'amount' => 5000]],
            'use_tax' => false,
        ], $owner->id);
        $this->assertSame('completed', $order2->order_status);
    }

    public function test_void_kasir_wajib_approval(): void
    {
        ['outlet' => $outlet, 'owner' => $owner, 'manager' => $manager, 'kasir' => $kasir, 'pm' => $pm, 'product' => $product] = $this->ctx();

        $order = app(CheckoutService::class)->checkout([
            'outlet_id' => $outlet->id,
            'items' => [['product_id' => $product->id, 'product_variant_id' => null, 'quantity' => 2, 'discount_percent' => 0]],
            'payments' => [],
            'use_tax' => false,
        ], $kasir->id);
        $item = $order->orderItems()->first();

        try {
            app(CheckoutService::class)->cancelOrderItem($item->fresh(), $kasir->id, 'salah input');
            $this->fail('Harusnya ditolak.');
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->assertArrayHasKey('approved_by', $e->errors());
        }

        $order = app(CheckoutService::class)->cancelOrderItem($item->fresh(), $kasir->id, 'salah input', $manager->id);
        $this->assertSame(0, $order->orderItems()->count());
    }

    public function test_payroll_masuk_laba_rugi_dan_rutin_gaji_tidak_dobel(): void
    {
        ['outlet' => $outlet, 'kasir' => $kasir] = $this->ctx();
        $year = (int) now()->format('Y');
        $month = (int) now()->format('n');

        $r = PayrollService::generate($outlet->id, $year, $month);
        $this->assertSame(3, $r['created']);

        $payroll = Payroll::where('user_id', $kasir->id)->firstOrFail();
        $this->assertSame(3000000.0, (float) $payroll->base_salary);
        $this->assertSame(3000000.0, (float) $payroll->net_pay);

        PayrollService::finalize($payroll->fresh(), $kasir->id);
        $payroll = $payroll->fresh();
        $this->assertSame('finalized', $payroll->status);
        $this->assertNotNull($payroll->expense_id);
        $this->assertSame(3000000.0, (float) Expense::find($payroll->expense_id)->amount);

        // Biaya rutin kategori gaji bulan sama dilewati (tidak dobel).
        \App\Models\RecurringExpense::create([
            'outlet_id' => $outlet->id, 'category' => 'gaji',
            'name' => 'Gaji karyawan', 'amount' => 9000000,
        ]);
        $this->artisan('pos:post-recurring-expenses', ['--month' => sprintf('%04d-%02d', $year, $month)])
            ->assertSuccessful();
        $this->assertSame(1, Expense::where('category', 'gaji')->count());
    }
}
