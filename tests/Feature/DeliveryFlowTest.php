<?php

namespace Tests\Feature;

use App\Models\Delivery;
use App\Models\Outlet;
use App\Models\Product;
use App\Models\User;
use App\Services\CheckoutService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeliveryFlowTest extends TestCase
{
    use RefreshDatabase;

    private function ctx(): array
    {
        $owner = User::create(['name' => 'Owner', 'email' => 'owner@d.test', 'password' => 'password', 'role' => 'owner', 'active' => true]);
        $outlet = Outlet::create(['name' => 'O', 'code' => 'DL', 'active' => true]);
        $owner->outlets()->attach($outlet->id);
        $pm = \App\Models\PaymentMethod::create(['name' => 'Tunai', 'code' => 'CD', 'active' => true]);

        return [$owner, $outlet, $pm];
    }

    public function test_delivery_butuh_alamat_dan_buat_pengiriman(): void
    {
        [$owner, $outlet, $pm] = $this->ctx();
        $p = Product::create(['name' => 'Nasi', 'slug' => 'n-'.uniqid(), 'sku' => 'SKU'.uniqid(), 'barcode' => '856'.random_int(1000000000, 9999999999), 'selling_price' => 20000, 'current_stock' => 50, 'active' => true, 'outlet_id' => $outlet->id, 'is_menu_item' => true]);
        \App\Models\SystemSetting::setValue('delivery_flat_fee', '5000');

        // Tanpa alamat → tolak.
        try {
            app(CheckoutService::class)->checkout([
                'outlet_id' => $outlet->id, 'order_channel' => 'delivery',
                'items' => [['product_id' => $p->id, 'quantity' => 1]],
                'payments' => [['payment_method_id' => $pm->id, 'amount' => 25000]],
            ], $owner->id);
            $this->fail('Harus validasi alamat.');
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->assertTrue(true);
        }

        $order = app(CheckoutService::class)->checkout([
            'outlet_id' => $outlet->id, 'order_channel' => 'delivery',
            'delivery_address' => 'Jl. Mawar 1', 'recipient_name' => 'Budi',
            'items' => [['product_id' => $p->id, 'quantity' => 1]],
            'payments' => [['payment_method_id' => $pm->id, 'amount' => 25000]],
        ], $owner->id);

        $this->assertEquals(25000, (float) $order->total_amount);
        $this->assertDatabaseHas('deliveries', ['order_id' => $order->id, 'status' => 'pending']);
        $this->assertDatabaseHas('order_fulfillments', ['order_id' => $order->id, 'fulfillment_type' => 'delivery', 'delivery_fee' => 5000]);
    }

    public function test_delivery_ui_assign_dan_maju(): void
    {
        [$owner, $outlet] = $this->ctx();
        $driver = User::factory()->create(['role' => 'driver']);
        $driver->outlets()->attach($outlet->id);
        $order = \App\Models\Order::create(['order_number' => 'DLV-1', 'outlet_id' => $outlet->id, 'user_id' => $owner->id, 'subtotal' => 10000, 'total_amount' => 10000, 'payment_status' => 'paid', 'order_status' => 'completed']);
        $delivery = Delivery::create(['delivery_number' => 'DLV-X', 'order_id' => $order->id, 'outlet_id' => $outlet->id, 'status' => 'pending', 'shipping_address' => 'Jl. A']);

        $this->actingAs($owner);
        $this->get('/app/delivery-orders')->assertOk();
        $this->post("/app/resto/deliveries/{$delivery->id}/assign", ['driver_id' => $driver->id])->assertRedirect();
        $this->assertEquals($driver->id, (int) $delivery->fresh()->driver_id);
        $this->post("/app/resto/deliveries/{$delivery->id}/advance")->assertRedirect();
        $this->assertEquals('packed', $delivery->fresh()->status);
    }

    public function test_stasiun_dan_printer_bisa_ditambah(): void
    {
        [$owner, $outlet] = $this->ctx();
        $this->actingAs($owner);
        $this->post('/app/resto/kitchen/stations', ['name' => 'Sushi Bar', 'code' => 'SUSHI'])->assertRedirect();
        $st = \App\Models\KitchenStation::where('outlet_id', $outlet->id)->where('code', 'SUSHI')->first();
        $this->assertNotNull($st);
        $this->post('/app/resto/kitchen/printers', ['printer_name' => 'Printer Bar', 'kitchen_station_id' => $st->id])->assertRedirect();
        $this->assertDatabaseHas('kitchen_printer_settings', ['printer_name' => 'Printer Bar']);
        $this->get('/app/kitchen-display')->assertOk();
    }

    public function test_qr_dengan_modifier(): void
    {
        $outlet = Outlet::create(['name' => 'QR', 'code' => 'QRM', 'active' => true]);
        $staff = User::factory()->create(['role' => 'kasir']);
        $staff->outlets()->attach($outlet->id);
        $p = Product::create(['name' => 'Kopi', 'slug' => 'k-'.uniqid(), 'sku' => 'SKU'.uniqid(), 'barcode' => '855'.random_int(1000000000, 9999999999), 'selling_price' => 10000, 'current_stock' => 50, 'active' => true, 'outlet_id' => $outlet->id, 'is_menu_item' => true]);
        $g = \App\Models\ModifierGroup::create(['outlet_id' => $outlet->id, 'name' => 'Gula', 'selection_type' => 'single', 'max_select' => 1, 'active' => true]);
        $o = \App\Models\ModifierOption::create(['modifier_group_id' => $g->id, 'name' => 'Less', 'price_delta' => 0, 'active' => true]);
        \App\Models\MenuItemModifierGroup::create(['product_id' => $p->id, 'modifier_group_id' => $g->id]);

        $this->get('/qr/QRM')->assertOk();
        $res = $this->postJson('/qr/QRM/order', [
            'items' => [['product_id' => $p->id, 'quantity' => 1, 'modifiers' => [['modifier_option_id' => $o->id, 'quantity' => 1]]]],
        ]);
        $res->assertStatus(201);
        $order = \App\Models\Order::where('order_number', $res->json('order_number'))->first();
        $this->assertEquals(1, $order->orderItems->first()->modifiers()->count());
    }
}
