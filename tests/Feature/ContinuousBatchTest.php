<?php

namespace Tests\Feature;

use App\Models\DiningArea;
use App\Models\DiningTable;
use App\Models\Outlet;
use App\Models\Product;
use App\Models\RawMaterial;
use App\Models\Unit;
use App\Models\User;
use App\Services\CheckoutService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContinuousBatchTest extends TestCase
{
    use RefreshDatabase;

    private function ctx(): array
    {
        $owner = User::create(['name' => 'Owner', 'email' => 'owner@cb.test', 'password' => 'password', 'role' => 'owner', 'active' => true]);
        $outlet = Outlet::create(['name' => 'O', 'code' => 'CB', 'active' => true]);
        $owner->outlets()->attach($outlet->id);
        $pm = \App\Models\PaymentMethod::create(['name' => 'Tunai', 'code' => 'CB1', 'active' => true]);

        return [$owner, $outlet, $pm];
    }

    public function test_ubah_qty_item_pending(): void
    {
        [$owner, $outlet] = $this->ctx();
        $p = Product::create(['name' => 'Nasi', 'slug' => 'n-'.uniqid(), 'sku' => 'SKU'.uniqid(), 'barcode' => '849'.random_int(1000000000, 9999999999), 'selling_price' => 10000, 'current_stock' => 50, 'active' => true, 'outlet_id' => $outlet->id]);
        $order = app(CheckoutService::class)->checkout([
            'outlet_id' => $outlet->id, 'order_channel' => 'waiter',
            'items' => [['product_id' => $p->id, 'quantity' => 1]],
            'payments' => [],
        ], $owner->id);
        $item = $order->orderItems->first();
        $this->assertEquals(49, (int) $p->fresh()->current_stock);

        $this->actingAs($owner);
        $this->patch("/app/resto/order-items/{$item->id}", ['quantity' => 3])->assertRedirect();
        $this->assertEquals(47, (int) $p->fresh()->current_stock);
        $this->assertEquals(30000, (float) $order->fresh()->total_amount);

        $this->patch("/app/resto/order-items/{$item->id}", ['quantity' => 2])->assertRedirect();
        $this->assertEquals(48, (int) $p->fresh()->current_stock);

        // API juga bisa.
        $this->actingAs($owner, 'api')->patchJson("/api/v1/resto/order-items/{$item->id}", ['quantity' => 1])->assertOk();
        $this->assertEquals(49, (int) $p->fresh()->current_stock);
    }

    public function test_editor_denah_menyimpan_posisi(): void
    {
        [$owner, $outlet] = $this->ctx();
        $area = DiningArea::create(['outlet_id' => $outlet->id, 'name' => 'In', 'area_type' => 'indoor']);
        $t1 = DiningTable::create(['outlet_id' => $outlet->id, 'dining_area_id' => $area->id, 'name' => 'M1', 'code' => 'M1A']);
        $t2 = DiningTable::create(['outlet_id' => $outlet->id, 'dining_area_id' => $area->id, 'name' => 'M2', 'code' => 'M2A']);

        $this->actingAs($owner);
        $this->get('/app/floor-editor')->assertOk();
        $this->post('/app/resto/tables/positions', ['tables' => [
            ['id' => $t1->id, 'pos_x' => 120, 'pos_y' => 80],
            ['id' => $t2->id, 'pos_x' => 300, 'pos_y' => 80],
        ]])->assertRedirect();
        $this->assertEquals(120, (int) $t1->fresh()->pos_x);
        $this->assertEquals(80, (int) $t2->fresh()->pos_y);
    }

    public function test_transfer_bahan_antar_outlet(): void
    {
        [$owner, $outlet] = $this->ctx();
        $b = Outlet::create(['name' => 'Cabang B', 'code' => 'CBB', 'active' => true]);
        $owner->outlets()->attach($b->id);
        $unit = Unit::create(['name' => 'Gram', 'code' => 'GT']);
        $rm = RawMaterial::create(['outlet_id' => $outlet->id, 'unit_id' => $unit->id, 'name' => 'Gula', 'code' => 'GULA', 'cost_per_unit' => 50, 'current_stock' => 1000, 'active' => true]);

        $this->actingAs($owner);
        $this->post('/app/resto/materials/transfer', ['raw_material_id' => $rm->id, 'to_outlet_id' => $b->id, 'quantity' => 200])->assertRedirect();
        $this->assertEquals(800, (float) $rm->fresh()->current_stock);
        $dest = RawMaterial::where('outlet_id', $b->id)->where('code', 'GULA')->first();
        $this->assertNotNull($dest);
        $this->assertEquals(200, (float) $dest->current_stock);
        $this->assertDatabaseHas('ingredient_movements', ['raw_material_id' => $rm->id, 'type' => 'transfer_out']);
    }

    public function test_qr_status_polling(): void
    {
        $outlet = Outlet::create(['name' => 'QR', 'code' => 'QRS', 'active' => true]);
        $staff = User::factory()->create(['role' => 'kasir']);
        $staff->outlets()->attach($outlet->id);
        $p = Product::create(['name' => 'Kopi', 'slug' => 'k-'.uniqid(), 'sku' => 'SKU'.uniqid(), 'barcode' => '847'.random_int(1000000000, 9999999999), 'selling_price' => 8000, 'current_stock' => 50, 'active' => true, 'outlet_id' => $outlet->id, 'is_menu_item' => true]);

        $res = $this->postJson('/qr/QRS/order', ['items' => [['product_id' => $p->id, 'quantity' => 1]]]);
        $res->assertStatus(201);
        $order = \App\Models\Order::where('order_number', $res->json('order_number'))->first();

        $statusUrl = \Illuminate\Support\Facades\URL::temporarySignedRoute(
            'qr.status', now()->addHour(), ['outlet' => 'QRS', 'order' => $order->id]
        );
        $st = $this->getJson($statusUrl);
        $st->assertOk();
        $this->assertEquals('pending', $st->json('payment_status'));
        $this->assertFalse((bool) $st->json('kitchen_ready'));
        $this->assertNotEmpty($st->json('tickets'));

        $successUrl = \Illuminate\Support\Facades\URL::temporarySignedRoute(
            'qr.success', now()->addHour(), ['outlet' => 'QRS', 'order' => $order->id]
        );
        $this->get($successUrl)->assertOk();
    }
}
