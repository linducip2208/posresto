<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Expense;
use App\Models\JournalEntry;
use App\Models\Outlet;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\RawMaterial;
use App\Models\Unit;
use App\Models\User;
use App\Services\BreakEvenService;
use App\Services\CheckoutService;
use App\Services\FinancialIntelligenceService as FI;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Financial Intelligence: engine, BEP range, simulasi, target harian,
 * kesehatan, profit menu, rekonsiliasi, timezone, isolasi, edge cases.
 */
class FinancialIntelligenceTest extends TestCase
{
    use RefreshDatabase;

    private function ctx(float $cost = 4000, float $price = 10000, int $stock = 100): array
    {
        $outlet = Outlet::create(['name' => 'Resto', 'code' => 'FI' . random_int(10, 99), 'active' => true]);
        $owner = User::create(['name' => 'Owner', 'email' => 'o' . uniqid() . '@fi.test', 'password' => 'password', 'role' => 'owner', 'active' => true]);
        $owner->outlets()->attach($outlet->id);
        $pm = PaymentMethod::create(['name' => 'Tunai', 'code' => 'CASH' . uniqid(), 'active' => true, 'type' => 'offline']);
        $product = Product::create([
            'name' => 'Nasi', 'slug' => 'nasi-' . uniqid(), 'sku' => 'SKU' . uniqid(),
            'barcode' => '8' . random_int(1000000000, 9999999999),
            'cost_price' => $cost, 'selling_price' => $price,
            'current_stock' => $stock, 'active' => true,
            'outlet_id' => $outlet->id, 'is_menu_item' => true,
        ]);

        return compact('outlet', 'owner', 'pm', 'product');
    }

    private function sell(array $c, int $qty = 1, float $discount = 0, float $tip = 0, array $extra = []): \App\Models\Order
    {
        return app(CheckoutService::class)->checkout(array_merge([
            'outlet_id' => $c['outlet']->id,
            'items' => [['product_id' => $c['product']->id, 'product_variant_id' => null, 'quantity' => $qty, 'discount_percent' => $discount]],
            'payments' => [['payment_method_id' => $c['pm']->id, 'amount' => $qty * 10000 * (1 - $discount / 100) + $tip]],
            'use_tax' => false,
            'tip_amount' => $tip,
        ], $extra), $c['owner']->id);
    }

    private function range(): array
    {
        $today = now()->format('Y-m-d');
        return [$today, $today];
    }

    public function test_rekonsiliasi_penuh_satu_order(): void
    {
        $c = $this->ctx();
        $this->sell($c, 1, 0, 2000);
        [$s, $e] = $this->range();

        $r = FI::summary($c['outlet']->id, $s, $e);
        // total = 10000 + tip 2000 = 12000; jurnal pendapatan = total − tip.
        $this->assertSame(10000.0, $r['gross_sales']);
        $this->assertSame(0.0, $r['discount_total']);
        $this->assertSame(0.0, $r['refund_total']);
        $this->assertSame(10000.0, $r['net_sales']);
        $this->assertSame(2000.0, $r['tip_total']);
        $this->assertSame(10000.0, $r['revenue_journal']);
        $this->assertSame(4000.0, $r['cogs']);
        $this->assertSame(6000.0, $r['gross_profit']);
        $this->assertSame(6000.0, $r['net_profit']); // tanpa beban
        $this->assertSame(12000.0, $r['cash_in']);
        $this->assertSame(0.0, $r['change_given']);
    }

    public function test_diskon_pajak_sc_terpisah_benar(): void
    {
        $c = $this->ctx();
        \App\Models\SystemSetting::setValue('tax_percent', '10');
        $order = app(CheckoutService::class)->checkout([
            'outlet_id' => $c['outlet']->id,
            'items' => [['product_id' => $c['product']->id, 'product_variant_id' => null, 'quantity' => 2, 'discount_percent' => 10]],
            'payments' => [['payment_method_id' => $c['pm']->id, 'amount' => 30000]],
            'use_tax' => true, 'service_charge_percent' => 5, 'tip_amount' => 0,
        ], $c['owner']->id);
        // subtotal 20000 − diskon 2000 = 18000; pajak 1800; SC 900; total 20700 > bayar 20000?
        // Checkout menolak kurang bayar — cukup pastikan tercatat, bukan nominal.
        [$s, $e] = $this->range();
        $r = FI::summary($c['outlet']->id, $s, $e);
        $this->assertSame(20000.0, $r['gross_sales']);
        $this->assertSame(2000.0, $r['discount_total']);
        $this->assertSame(1800.0, $r['tax_total']);
        $this->assertSame(900.0, $r['service_total']);
        $this->assertSame(18000.0, $r['net_sales']);
        $this->assertGreaterThan(0, $order->fresh()->total_amount);
    }

    public function test_bep_range_sama_dengan_compute(): void
    {
        $c = $this->ctx();
        $this->sell($c, 5);
        Expense::create(['outlet_id' => $c['outlet']->id, 'category' => 'sewa', 'amount' => 6000, 'description' => 'Sewa', 'expense_date' => now()->format('Y-m-d')]);
        $t = now();

        $a = BreakEvenService::compute($c['outlet']->id, (int) $t->format('Y'), (int) $t->format('n'));
        $b = FI::bepRange($c['outlet']->id, $t->copy()->startOfMonth()->format('Y-m-d'), $t->copy()->endOfMonth()->format('Y-m-d'));
        foreach (['revenue', 'cogs', 'variable_expenses', 'variable_total', 'fixed_total', 'contribution', 'cm_ratio', 'bep_rupiah', 'progress', 'achieved', 'shortage'] as $k) {
            $this->assertEquals($a[$k], $b[$k], "BEP key {$k} harus sama");
        }
    }

    public function test_kategori_baru_masuk_tetap_atau_variabel(): void
    {
        $c = $this->ctx();
        $this->sell($c, 5); // revenue 50000, cogs 20000
        $mk = fn ($cat, $amt) => Expense::create(['outlet_id' => $c['outlet']->id, 'category' => $cat, 'amount' => $amt, 'description' => "Uji {$cat}", 'expense_date' => now()->format('Y-m-d')]);
        $mk('listrik', 3000);
        $mk('air', 1000);
        $mk('internet', 1000);
        $mk('transportasi', 2000); // variabel
        [$s, $e] = [$this->range()[0], $this->range()[0]];
        $t = now();
        $b = FI::bepRange($c['outlet']->id, $t->copy()->startOfMonth()->format('Y-m-d'), $t->copy()->endOfMonth()->format('Y-m-d'));
        $this->assertSame(5000.0, $b['fixed_total']); // listrik+air+internet
        $this->assertSame(22000.0, $b['variable_total']); // 20000 HPP + 2000 transportasi
    }

    public function test_simulasi_sesuai_contoh_spesifikasi(): void
    {
        // Fixed 15jt, CM 60% → BEP 25jt (contoh §D/§E).
        $sim = FI::simulate(15000000, 0.6);
        $this->assertSame(25000000.0, $sim['bep']);
        $map = collect($sim['rows'])->mapWithKeys(fn ($r) => [$r['level'] => $r]);
        $this->assertSame(6250000.0, $map[25]['sales']);
        $this->assertSame(-11250000.0, $map[25]['profit']);
        $this->assertSame(-7500000.0, $map[50]['profit']);
        $this->assertSame(-3750000.0, $map[75]['profit']);
        $this->assertSame(0.0, $map[100]['profit']);
        $this->assertSame(3750000.0, $map[125]['profit']);
        $this->assertSame(7500000.0, $map[150]['profit']);
        $this->assertSame(15000000.0, $map[200]['profit']);
    }

    public function test_simulasi_tanpa_margin_tidak_bagi_nol(): void
    {
        $sim = FI::simulate(100000, 0);
        $this->assertNull($sim['bep']);
        foreach ($sim['rows'] as $r) {
            $this->assertNull($r['sales']);
            $this->assertNull($r['profit']);
        }
    }

    public function test_target_harian_matematika_benar(): void
    {
        $c = $this->ctx();
        $this->sell($c, 2); // 20000 hari ini
        Expense::create(['outlet_id' => $c['outlet']->id, 'category' => 'sewa', 'amount' => 50000, 'description' => 'Sewa', 'expense_date' => now()->format('Y-m-d')]);
        $t = now();
        $d = FI::dailyTarget($c['outlet']->id, (int) $t->format('Y'), (int) $t->format('n'));
        $this->assertSame(1, $d['sales_days']);
        $this->assertSame(20000.0, $d['mtd_revenue']);
        $this->assertSame(20000.0, $d['today_revenue']);
        // pace = 20000 / tgl-berjalan; proyeksi = pace × hari-sebulan.
        $elapsed = max(1, (int) $t->format('j'));
        $this->assertEqualsWithDelta(20000 / $elapsed * $t->daysInMonth, $d['projected_eom'], 1.0);
        $this->assertFalse($d['achieved']);
    }

    public function test_kesehatan_status_dari_laba_aktual(): void
    {
        $c = $this->ctx();
        [$s, $e] = $this->range();
        // Tanpa penjualan + tanpa beban: belum ada kontribusi → RUGI + alert BEP.
        $h = FI::health(FI::summary($c['outlet']->id, $s, $e), FI::bepRange($c['outlet']->id, $s, $e), FI::dailyTarget($c['outlet']->id, (int) now()->format('Y'), (int) now()->format('n')));
        $this->assertSame('RUGI', $h['status']);
        $this->assertNotEmpty($h['alerts']);

        $this->sell($c, 10); // 100000, HPP 40000
        $bep = FI::bepRange($c['outlet']->id, $s, $e); // fixed 0 → progress 100
        $h2 = FI::health(FI::summary($c['outlet']->id, $s, $e), $bep, FI::dailyTarget($c['outlet']->id, (int) now()->format('Y'), (int) now()->format('n')));
        $this->assertSame('UNTUNG', $h2['status']);
    }

    public function test_menu_profit_dan_flag(): void
    {
        $c = $this->ctx();
        $this->sell($c, 3);
        [$s, $e] = $this->range();
        $rows = FI::menuProfit($c['outlet']->id, $s, $e);
        $this->assertCount(1, $rows);
        $m = $rows[0];
        $this->assertSame(30000.0, $m['revenue']);
        $this->assertSame(12000.0, $m['cogs']); // snapshot unit_cost 4000 × 3
        $this->assertSame(18000.0, $m['margin']);
        $this->assertSame(40.0, $m['food_cost_pct']);
        $this->assertContains('tanpa-resep', $m['flags']); // produk ctx tanpa BOM

        // Harga jual berubah setelah laku → angka historis stabil (snapshot).
        $c['product']->update(['selling_price' => 20000, 'cost_price' => 9000]);
        $rows2 = FI::menuProfit($c['outlet']->id, $s, $e);
        $this->assertSame(30000.0, $rows2[0]['revenue']);
        $this->assertSame(12000.0, $rows2[0]['cogs']);
    }

    public function test_menu_rugi_dan_food_cost_tinggi_diflag(): void
    {
        $c = $this->ctx(11000, 10000); // HPP di atas harga jual → rugi
        $this->sell($c, 1);
        [$s, $e] = $this->range();
        $m = FI::menuProfit($c['outlet']->id, $s, $e)[0];
        $this->assertSame(110.0, $m['food_cost_pct']);
        $this->assertContains('rugi', $m['flags']);
        $this->assertContains('food-cost-tinggi', $m['flags']);
        $this->assertStringContainsString('Harga', $m['recommendation']);
    }

    public function test_refund_penuh_keluar_dari_net(): void
    {
        $c = $this->ctx();
        $order = $this->sell($c, 1);
        $retur = \App\Models\Retur::create([
            'order_id' => $order->id, 'outlet_id' => $c['outlet']->id, 'user_id' => $c['owner']->id,
            'type' => 'customer_return', 'total_amount' => 10000, 'status' => 'pending',
        ]);
        \App\Models\ReturnItem::create(['return_id' => $retur->id, 'product_id' => $c['product']->id, 'order_item_id' => $order->orderItems()->first()->id, 'quantity' => 1, 'unit_price' => 10000]);
        $retur->update(['status' => 'completed']);
        $this->assertSame('refunded', $order->fresh()->order_status);

        [$s, $e] = $this->range();
        $r = FI::summary($c['outlet']->id, $s, $e);
        $this->assertSame(10000.0, $r['gross_sales']);
        $this->assertSame(10000.0, $r['refund_total']);
        $this->assertSame(0.0, $r['net_sales']);
    }

    public function test_retur_parsial_masuk_refund(): void
    {
        $c = $this->ctx();
        $order = $this->sell($c, 2); // 20000
        $retur = \App\Models\Retur::create([
            'order_id' => $order->id, 'outlet_id' => $c['outlet']->id, 'user_id' => $c['owner']->id,
            'type' => 'customer_return', 'total_amount' => 0, 'status' => 'pending',
        ]);
        \App\Models\ReturnItem::create(['return_id' => $retur->id, 'product_id' => $c['product']->id, 'order_item_id' => $order->orderItems()->first()->id, 'quantity' => 1, 'unit_price' => 9000]);
        $retur->update(['status' => 'completed']);

        [$s, $e] = $this->range();
        $r = FI::summary($c['outlet']->id, $s, $e);
        $this->assertSame(9000.0, $r['refund_total']);
        $this->assertSame(11000.0, $r['net_sales']);
    }

    public function test_cancel_tidak_masuk_penjualan(): void
    {
        $c = $this->ctx();
        $order = $this->sell($c, 1);
        $order->update(['order_status' => 'cancelled']); // hook mem-mirror jurnal
        [$s, $e] = $this->range();
        $r = FI::summary($c['outlet']->id, $s, $e);
        $this->assertSame(0.0, $r['gross_sales']);
        $this->assertSame(0, $r['order_count']);
    }

    public function test_stok_negatif_ditolak(): void
    {
        $c = $this->ctx(4000, 10000, 1);
        try {
            $this->sell($c, 5);
            $this->fail('Harus ditolak saat stok kurang.');
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->assertNotEmpty($e->errors());
        }
        $this->assertSame(1, (int) $c['product']->fresh()->current_stock);
    }

    public function test_transaksi_lintas_bulan_terpisah(): void
    {
        $c = $this->ctx();
        $this->sell($c, 1);
        $lastMonth = now()->subMonthNoOverflow()->format('Y-m-d');
        [$s, $e] = $this->range();
        // Order bulan lalu tidak masuk ringkasan bulan berjalan (basis created_at).
        \App\Models\Order::query()->update(['created_at' => $lastMonth . ' 10:00:00']);
        $r = FI::summary($c['outlet']->id, $s, $e);
        $this->assertSame(0.0, $r['gross_sales']);
    }

    public function test_isolasi_multi_outlet(): void
    {
        $c = $this->ctx();
        $other = Outlet::create(['name' => 'Cabang', 'code' => 'CB' . random_int(10, 99), 'active' => true]);
        $c['owner']->outlets()->attach($other->id);
        $this->sell($c, 1);
        [$s, $e] = $this->range();
        $r = FI::summary($other->id, $s, $e);
        $this->assertSame(0.0, $r['gross_sales']);
        $b = FI::bepRange($other->id, $s, $e);
        $this->assertSame(0.0, $b['revenue']);
    }

    public function test_timezone_asia_jakarta(): void
    {
        $this->assertSame('Asia/Jakarta', config('app.timezone'));
        [$start, $end] = FI::resolveRange('today');
        $this->assertSame(now()->format('Y-m-d'), $start->format('Y-m-d'));
        // Batas hari memakai WIB: order 00:30 WIB masuk hari ini.
        $c = $this->ctx();
        $order = $this->sell($c, 1);
        $order->update(['created_at' => now()->format('Y-m-d') . ' 00:30:00']);
        [$s, $e] = $this->range();
        $this->assertSame(10000.0, FI::summary($c['outlet']->id, $s, $e)['gross_sales']);
    }

    public function test_expense_tidak_double_posting(): void
    {
        $c = $this->ctx();
        $exp = Expense::create(['outlet_id' => $c['outlet']->id, 'category' => 'listrik', 'amount' => 50000, 'description' => 'PLN', 'expense_date' => now()->format('Y-m-d')]);
        \App\Services\JournalService::postExpense($exp->fresh());
        \App\Services\JournalService::postExpense($exp->fresh()); // idempoten
        $this->assertSame(1, JournalEntry::where('reference_type', 'expense')->where('reference_id', $exp->id)->count());
        $this->assertSame(50000.0, (float) $exp->fresh()->amount);
    }

    public function test_valuasi_dan_pembelian_bukan_hpp(): void
    {
        $c = $this->ctx();
        $unit = Unit::create(['name' => 'Kg', 'code' => 'KG' . uniqid()]);
        $rm = RawMaterial::create(['outlet_id' => $c['outlet']->id, 'name' => 'Beras', 'code' => 'BRS', 'unit_id' => $unit->id, 'cost_per_unit' => 12000, 'current_stock' => 10, 'active' => true]);
        [$s, $e] = $this->range();
        // Stok 10×12000 + produk 100×4000 = 520000; HPP tetap 0 sebelum ada penjualan.
        $v = FI::inventoryValue($c['outlet']->id);
        $this->assertSame(520000.0, $v['total']);
        $this->assertSame(0.0, FI::summary($c['outlet']->id, $s, $e)['cogs']);
    }

    public function test_api_intelligence_kompatibel_flutter(): void
    {
        $c = $this->ctx();
        $this->actingAs($c['owner'], 'api');
        $this->sell($c, 2);
        $res = $this->getJson('/api/v1/reports/intelligence?outlet_id=' . $c['outlet']->id)->assertOk()->json('data');
        $this->assertArrayHasKey('summary', $res);
        $this->assertArrayHasKey('bep', $res);
        $this->assertArrayHasKey('simulation', $res);
        $this->assertArrayHasKey('daily_target', $res);
        $this->assertArrayHasKey('health', $res);
        $this->assertSame(20000.0, (float) $res['summary']['gross_sales']);

        // Outlet lain → 403.
        $other = Outlet::create(['name' => 'X', 'code' => 'XX' . random_int(10, 99), 'active' => true]);
        $this->getJson('/api/v1/reports/intelligence?outlet_id=' . $other->id)->assertForbidden();
    }

    public function test_dashboard_butuh_login_dan_otorisasi(): void
    {
        $this->get('/app/financial-dashboard')->assertRedirect('/login');
        $c = $this->ctx();
        $this->actingAs($c['owner']);
        $this->get('/app/financial-dashboard')->assertOk();
        $this->get('/app/financial-dashboard?preset=today')->assertOk();
    }
}
