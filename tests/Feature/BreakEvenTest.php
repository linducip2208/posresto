<?php

namespace Tests\Feature;

use App\Models\Expense;
use App\Models\Outlet;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\User;
use App\Services\BreakEvenService;
use App\Services\CheckoutService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Titik impas: seluruh modal sebulan (sewa, gaji, listrik/air,
 * bahan baku, gas) wajib tertutup omzet. Minimal harus terjual berapa?
 */
class BreakEvenTest extends TestCase
{
    use RefreshDatabase;

    public function test_bep_dihitung_dari_data_asli(): void
    {
        $outlet = Outlet::create(['name' => 'Resto', 'code' => 'BEP', 'active' => true]);
        $user = User::factory()->create(['role' => 'kasir']);
        $user->outlets()->attach($outlet->id);
        $pm = PaymentMethod::create(['name' => 'Tunai', 'code' => 'CASH', 'active' => true]);
        $product = Product::create([
            'name' => 'Nasi Goreng', 'slug' => 'ng-' . uniqid(),
            'sku' => 'SKU' . uniqid(), 'barcode' => '8' . random_int(1000000000, 9999999999),
            'cost_price' => 4000, 'selling_price' => 10000,
            'current_stock' => 10, 'active' => true,
            'outlet_id' => $outlet->id, 'is_menu_item' => true,
        ]);

        // Jual 5 porsi @10rb lunas bulan berjalan.
        app(CheckoutService::class)->checkout([
            'outlet_id' => $outlet->id,
            'items' => [['product_id' => $product->id, 'product_variant_id' => null, 'quantity' => 5, 'discount_percent' => 0]],
            'payments' => [['payment_method_id' => $pm->id, 'amount' => 50000]],
            'use_tax' => false,
        ], $user->id);

        $today = now();
        $mk = fn ($cat, $amt) => Expense::create([
            'outlet_id' => $outlet->id, 'category' => $cat, 'amount' => $amt,
            'description' => "Uji {$cat}", 'expense_date' => $today->format('Y-m-d'),
        ]);
        $mk('sewa', 6000);
        $mk('gaji', 9000);
        $mk('utilities', 1000);
        $mk('operasional', 2000); // gas, plastik, dll. → variabel

        $d = BreakEvenService::compute($outlet->id, (int) $today->format('Y'), (int) $today->format('n'));

        $this->assertSame(50000.0, $d['revenue']);
        $this->assertSame(20000.0, $d['cogs']); // 5 × 4000 dari jurnal HPP
        $this->assertSame(16000.0, $d['fixed_total']); // 6rb + 9rb + 1rb
        $this->assertSame(22000.0, $d['variable_total']); // 20rb HPP + 2rb operasional
        $this->assertSame(28000.0, $d['contribution']);
        $this->assertEqualsWithDelta(28571.43, $d['bep_rupiah'], 1.0);
        $this->assertSame(3, $d['bep_units']); // 28.571 / 10.000 → 3 porsi
        $this->assertSame(5, $d['sold_units']);
        $this->assertTrue($d['achieved']);
    }

    public function test_halaman_bep_butuh_login(): void
    {
        $this->get('/app/break-even')->assertRedirect('/login');
    }
}
