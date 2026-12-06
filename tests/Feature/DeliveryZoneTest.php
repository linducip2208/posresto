<?php

namespace Tests\Feature;

use App\Models\DeliveryZone;
use App\Models\Outlet;
use App\Models\Product;
use App\Models\User;
use App\Services\CheckoutService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeliveryZoneTest extends TestCase
{
    use RefreshDatabase;

    public function test_zona_tarif_dipakai_checkout(): void
    {
        $owner = User::create(['name' => 'Owner', 'email' => 'owner@z.test', 'password' => 'password', 'role' => 'owner', 'active' => true]);
        $outlet = Outlet::create(['name' => 'O', 'code' => 'DZ', 'active' => true]);
        $owner->outlets()->attach($outlet->id);
        $pm = \App\Models\PaymentMethod::create(['name' => 'Tunai', 'code' => 'DZ1', 'active' => true]);
        $p = Product::create(['name' => 'Nasi', 'slug' => 'n-'.uniqid(), 'sku' => 'SKU'.uniqid(), 'barcode' => '846'.random_int(1000000000, 9999999999), 'selling_price' => 20000, 'current_stock' => 50, 'active' => true, 'outlet_id' => $outlet->id]);
        \App\Models\SystemSetting::setValue('delivery_flat_fee', '5000');

        $this->actingAs($owner);
        $this->post('/app/resto/zones', ['name' => 'Luar Kota', 'fee' => 15000])->assertRedirect();
        $zone = DeliveryZone::where('outlet_id', $outlet->id)->first();
        $this->assertNotNull($zone);

        // Tanpa zona → flat 5000.
        $o1 = app(CheckoutService::class)->checkout([
            'outlet_id' => $outlet->id, 'order_channel' => 'delivery',
            'delivery_address' => 'Jl. A',
            'items' => [['product_id' => $p->id, 'quantity' => 1]],
            'payments' => [['payment_method_id' => $pm->id, 'amount' => 25000]],
        ], $owner->id);
        $this->assertEquals(25000, (float) $o1->total_amount);

        // Dengan zona → 15000.
        $o2 = app(CheckoutService::class)->checkout([
            'outlet_id' => $outlet->id, 'order_channel' => 'delivery',
            'delivery_address' => 'Jl. B', 'delivery_zone_id' => $zone->id,
            'items' => [['product_id' => $p->id, 'quantity' => 1]],
            'payments' => [['payment_method_id' => $pm->id, 'amount' => 35000]],
        ], $owner->id);
        $this->assertEquals(35000, (float) $o2->total_amount);

        // Zona outlet lain ditolak.
        $other = Outlet::create(['name' => 'X', 'code' => 'DZX', 'active' => true]);
        $zo = DeliveryZone::create(['outlet_id' => $other->id, 'name' => 'Z', 'fee' => 99999, 'active' => true]);
        $this->expectException(\Illuminate\Validation\ValidationException::class);
        app(CheckoutService::class)->checkout([
            'outlet_id' => $outlet->id, 'order_channel' => 'delivery',
            'delivery_address' => 'Jl. C', 'delivery_zone_id' => $zo->id,
            'items' => [['product_id' => $p->id, 'quantity' => 1]],
            'payments' => [['payment_method_id' => $pm->id, 'amount' => 120000]],
        ], $owner->id);
    }
}
