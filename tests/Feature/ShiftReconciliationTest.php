<?php

namespace Tests\Feature;

use App\Models\Outlet;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\User;
use App\Services\CheckoutService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Rekonsiliasi shift: buka (anti dobel), tutup dengan kas harapan vs aktual,
 * selisih tercatat, kas online dikecualikan dari laci.
 */
class ShiftReconciliationTest extends TestCase
{
    use RefreshDatabase;

    private function ctx(): array
    {
        $outlet = Outlet::create(['name' => 'Resto', 'code' => 'SH' . random_int(10, 99), 'active' => true]);
        $owner = User::create(['name' => 'Owner', 'email' => 'o' . uniqid() . '@sh.test', 'password' => 'password', 'role' => 'owner', 'active' => true]);
        $owner->outlets()->attach($outlet->id);
        $cash = PaymentMethod::create(['name' => 'Tunai', 'code' => 'C' . uniqid(), 'active' => true, 'type' => 'offline']);
        $qris = PaymentMethod::create(['name' => 'QRIS', 'code' => 'Q' . uniqid(), 'active' => true, 'type' => 'online']);
        $product = Product::create([
            'name' => 'Nasi', 'slug' => 'n-' . uniqid(), 'sku' => 'SKU' . uniqid(),
            'barcode' => '8' . random_int(1000000000, 9999999999),
            'cost_price' => 4000, 'selling_price' => 10000,
            'current_stock' => 100, 'active' => true, 'outlet_id' => $outlet->id,
        ]);

        return compact('outlet', 'owner', 'cash', 'qris', 'product');
    }

    public function test_shift_butuh_login(): void
    {
        $this->postJson('/api/v1/shifts/open', [])->assertUnauthorized();
    }

    public function test_buka_tutup_cocok_nol_selisih(): void
    {
        $c = $this->ctx();
        $this->actingAs($c['owner'], 'api');

        $shift = $this->postJson('/api/v1/shifts/open', ['outlet_id' => $c['outlet']->id, 'starting_cash' => 100000])
            ->assertCreated()->json('data');

        // Shift ganda ditolak.
        $this->postJson('/api/v1/shifts/open', ['outlet_id' => $c['outlet']->id, 'starting_cash' => 50000])->assertStatus(422);

        // Jual tunai 50000.
        app(CheckoutService::class)->checkout([
            'outlet_id' => $c['outlet']->id,
            'items' => [['product_id' => $c['product']->id, 'quantity' => 5]],
            'payments' => [['payment_method_id' => $c['cash']->id, 'amount' => 50000]],
            'use_tax' => false,
        ], $c['owner']->id);

        $closed = $this->postJson("/api/v1/shifts/{$shift['id']}/close", ['ending_cash' => 150000])->assertOk()->json('data');
        $this->assertSame('closed', $closed['status']);
        $this->assertSame(150000.0, (float) $closed['expected_cash']);
        $this->assertSame(0.0, (float) $closed['difference']);

        // Tutup ulang ditolak.
        $this->postJson("/api/v1/shifts/{$shift['id']}/close", ['ending_cash' => 150000])->assertStatus(422);
    }

    public function test_selisih_kas_tercatat(): void
    {
        $c = $this->ctx();
        $this->actingAs($c['owner'], 'api');

        $shift = $this->postJson('/api/v1/shifts/open', ['outlet_id' => $c['outlet']->id, 'starting_cash' => 100000])
            ->assertCreated()->json('data');

        $closed = $this->postJson("/api/v1/shifts/{$shift['id']}/close", ['ending_cash' => 98000])->assertOk()->json('data');
        $this->assertSame(100000.0, (float) $closed['expected_cash']);
        $this->assertSame(-2000.0, (float) $closed['difference']);
    }

    public function test_qris_tidak_masuk_laci(): void
    {
        $c = $this->ctx();
        $this->actingAs($c['owner'], 'api');

        $shift = $this->postJson('/api/v1/shifts/open', ['outlet_id' => $c['outlet']->id, 'starting_cash' => 100000])
            ->assertCreated()->json('data');

        app(CheckoutService::class)->checkout([
            'outlet_id' => $c['outlet']->id,
            'items' => [['product_id' => $c['product']->id, 'quantity' => 2]],
            'payments' => [['payment_method_id' => $c['qris']->id, 'amount' => 20000]],
            'use_tax' => false,
        ], $c['owner']->id);

        $closed = $this->postJson("/api/v1/shifts/{$shift['id']}/close", ['ending_cash' => 100000])->assertOk()->json('data');
        $this->assertSame(100000.0, (float) $closed['expected_cash']);
        $this->assertSame(0.0, (float) $closed['difference']);
    }

    public function test_outlet_lain_ditolak(): void
    {
        $c = $this->ctx();
        $kasir = User::create(['name' => 'Kasir', 'email' => 'k' . uniqid() . '@sh.test', 'password' => 'password', 'role' => 'kasir', 'active' => true]);
        $kasir->outlets()->attach($c['outlet']->id);
        $other = Outlet::create(['name' => 'X', 'code' => 'X' . random_int(10, 99), 'active' => true]);
        $this->actingAs($kasir, 'api');

        $this->postJson('/api/v1/shifts/open', ['outlet_id' => $other->id, 'starting_cash' => 1000])->assertForbidden();
    }
}
