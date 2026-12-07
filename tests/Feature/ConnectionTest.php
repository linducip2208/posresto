<?php

namespace Tests\Feature;

use App\Models\DiningArea;
use App\Models\DiningTable;
use App\Models\Outlet;
use App\Models\Product;
use App\Models\RawMaterial;
use App\Models\Reservation;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ConnectionTest extends TestCase
{
    use RefreshDatabase;

    private function ctx(): array
    {
        $owner = User::create(['name' => 'Owner', 'email' => 'owner@cx.test', 'password' => 'password', 'role' => 'owner', 'active' => true]);
        $outlet = Outlet::create(['name' => 'O', 'code' => 'CX', 'active' => true]);
        $owner->outlets()->attach($outlet->id);

        return [$owner, $outlet];
    }

    public function test_reservasi_diduduki_membuka_sesi(): void
    {
        [$owner, $outlet] = $this->ctx();
        $this->actingAs($owner);
        $area = DiningArea::create(['outlet_id' => $outlet->id, 'name' => 'In', 'area_type' => 'indoor']);
        $table = DiningTable::create(['outlet_id' => $outlet->id, 'dining_area_id' => $area->id, 'name' => 'M1', 'code' => 'M1X']);

        $res = $this->post('/app/resto/reservations', [
            'customer_name' => 'Budi', 'customer_phone' => '0811',
            'reservation_date' => today()->toDateString(), 'time_slot' => '19:00',
            'dining_table_id' => $table->id,
        ]);
        $res->assertRedirect();
        $rsv = Reservation::where('customer_name', 'Budi')->first();
        $this->assertNotNull($rsv);

        $this->post("/app/resto/reservations/{$rsv->id}/status", ['status' => 'seated'])->assertRedirect();
        $this->assertEquals('seated', $rsv->fresh()->status);
        $this->assertDatabaseHas('table_sessions', ['dining_table_id' => $table->id, 'status' => 'open']);
        $this->assertEquals('occupied', $table->fresh()->status);
    }

    public function test_reservasi_meja_sibuk_ditolak(): void
    {
        [$owner, $outlet] = $this->ctx();
        $this->actingAs($owner);
        $area = DiningArea::create(['outlet_id' => $outlet->id, 'name' => 'In', 'area_type' => 'indoor']);
        $table = DiningTable::create(['outlet_id' => $outlet->id, 'dining_area_id' => $area->id, 'name' => 'M1', 'code' => 'M1Y']);
        \App\Services\TableService::openSession($table, [], $owner->id);

        $this->post('/app/resto/reservations', [
            'customer_name' => 'Ani', 'customer_phone' => '0812',
            'reservation_date' => today()->toDateString(), 'time_slot' => '19:00',
            'dining_table_id' => $table->id,
        ]);
        $rsv = Reservation::where('customer_name', 'Ani')->first();
        $this->post("/app/resto/reservations/{$rsv->id}/status", ['status' => 'seated'])->assertSessionHasErrors('dining_table_id');
    }

    public function test_kombo_memakai_resep_komponen(): void
    {
        [$owner, $outlet] = $this->ctx();
        $unit = Unit::create(['name' => 'Gram', 'code' => 'GK']);
        $ayam = RawMaterial::create(['outlet_id' => $outlet->id, 'unit_id' => $unit->id, 'name' => 'Ayam', 'code' => 'AYX', 'cost_per_unit' => 100, 'current_stock' => 100000, 'active' => true]);

        $menu = Product::create(['name' => 'Geprek', 'slug' => 'g-'.uniqid(), 'sku' => 'SKU'.uniqid(), 'barcode' => '845'.random_int(1000000000, 9999999999), 'selling_price' => 15000, 'current_stock' => 99, 'active' => true, 'outlet_id' => $outlet->id]);
        $h = \App\Models\RecipeHeader::create(['product_id' => $menu->id, 'name' => 'R', 'yield_quantity' => 1, 'status' => 'active']);
        $v = \App\Models\RecipeVersion::create(['recipe_header_id' => $h->id, 'version_number' => 1, 'yield_quantity' => 1, 'status' => 'active']);
        \App\Models\RecipeItem::create(['product_id' => $menu->id, 'raw_material_id' => $ayam->id, 'recipe_version_id' => $v->id, 'quantity' => 200]);

        $combo = \App\Models\MenuCombo::create(['outlet_id' => $outlet->id, 'name' => 'Paket Hemat', 'combo_price' => 25000, 'active' => true]);
        $comboProduct = Product::create(['name' => 'Paket Hemat', 'slug' => 'pk-'.uniqid(), 'sku' => 'SKU'.uniqid(), 'barcode' => '844'.random_int(1000000000, 9999999999), 'selling_price' => 25000, 'current_stock' => 999999, 'active' => true, 'outlet_id' => $outlet->id, 'is_menu_item' => true, 'is_combo' => true]);
        $combo->update(['product_id' => $comboProduct->id]);
        \App\Models\MenuComboItem::create(['menu_combo_id' => $combo->id, 'product_id' => $menu->id, 'quantity' => 1]);

        $pm = \App\Models\PaymentMethod::create(['name' => 'Tunai', 'code' => 'CX1', 'active' => true]);
        $order = app(\App\Services\CheckoutService::class)->checkout([
            'outlet_id' => $outlet->id, 'order_channel' => 'takeaway',
            'items' => [['product_id' => $comboProduct->id, 'quantity' => 1]],
            'payments' => [['payment_method_id' => $pm->id, 'amount' => 25000]],
        ], $owner->id);

        // Kombo 1 paket = 1 porsi geprek = 200 g ayam.
        $this->assertEquals(100000 - 200, (float) $ayam->fresh()->current_stock);
        $this->assertDatabaseHas('ingredient_movements', ['reference_type' => 'recipe_consume', 'reference_id' => $order->id]);
    }
}
