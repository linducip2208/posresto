<?php

namespace Tests\Feature;

use App\Models\DiningArea;
use App\Models\DiningTable;
use App\Models\KitchenStation;
use App\Models\Order;
use App\Models\Outlet;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RestaurantPagesTest extends TestCase
{
    use RefreshDatabase;

    private function owner(): User
    {
        $user = User::create(['name' => 'Owner', 'email' => 'owner@resto.test', 'password' => 'password', 'role' => 'owner', 'active' => true]);
        $outlet = Outlet::create(['name' => 'Outlet', 'code' => 'RST', 'active' => true]);
        $user->outlets()->attach($outlet->id);

        return $user;
    }

    public function test_halaman_resto_merender(): void
    {
        $this->actingAs($this->owner());

        foreach (['/app/floor-plan', '/app/kitchen-display', '/app/reservations', '/app/menu-modifiers', '/app/recipes'] as $url) {
            $res = $this->get($url);
            $this->assertTrue(in_array($res->status(), [200, 302], true), $url.' → '.$res->status());
        }
    }

    public function test_aksi_resto_web_fungsional(): void
    {
        $owner = $this->owner();
        $this->actingAs($owner);
        $outletId = $owner->outlets()->first()->id;
        $area = DiningArea::create(['outlet_id' => $outletId, 'name' => 'Indoor', 'area_type' => 'indoor']);
        $table = DiningTable::create(['outlet_id' => $outletId, 'dining_area_id' => $area->id, 'name' => 'M1', 'code' => 'M1']);
        KitchenStation::create(['outlet_id' => $outletId, 'name' => 'Bar', 'code' => 'BAR']);

        // Buka sesi dari UI.
        $res = $this->post('/app/resto/sessions/open', ['dining_table_id' => $table->id, 'guest_count' => 2]);
        $res->assertRedirect();
        $this->assertDatabaseHas('table_sessions', ['dining_table_id' => $table->id, 'status' => 'open']);

        // Reservasi + waiting dari UI.
        $res = $this->post('/app/resto/reservations', [
            'customer_name' => 'Budi', 'customer_phone' => '0812', 'reservation_date' => today()->toDateString(), 'time_slot' => '19:00',
        ]);
        $res->assertRedirect();
        $this->assertDatabaseHas('reservations', ['customer_name' => 'Budi']);

        $res = $this->post('/app/resto/waiting', ['customer_name' => 'Ani', 'guest_count' => 3]);
        $res->assertRedirect();
        $this->assertDatabaseHas('waiting_lists', ['customer_name' => 'Ani', 'status' => 'waiting']);

        // Modifier dari UI.
        $res = $this->post('/app/resto/modifiers/groups', ['name' => 'Sambal', 'max_select' => 1]);
        $res->assertRedirect();
        $this->assertDatabaseHas('modifier_groups', ['name' => 'Sambal']);
    }

    public function test_checkout_resto_penuh_meja_modifier_kds_resep(): void
    {
        $owner = $this->owner();
        $outletId = $owner->outlets()->first()->id;

        $area = DiningArea::create(['outlet_id' => $outletId, 'name' => 'Indoor', 'area_type' => 'indoor']);
        $table = DiningTable::create(['outlet_id' => $outletId, 'dining_area_id' => $area->id, 'name' => 'M1', 'code' => 'M1']);
        $session = \App\Services\TableService::openSession($table, ['guest_count' => 2], $owner->id);

        $unit = \App\Models\Unit::create(['name' => 'Gram', 'code' => 'GRX']);
        $rm = \App\Models\RawMaterial::create(['outlet_id' => $outletId, 'unit_id' => $unit->id, 'name' => 'Ayam', 'code' => 'RMX', 'cost_per_unit' => 100, 'current_stock' => 10000, 'active' => true]);
        $product = \App\Models\Product::create(['name' => 'Ayam Geprek', 'slug' => 'ag-'.uniqid(), 'sku' => 'SKU'.uniqid(), 'barcode' => '895'.random_int(1000000000, 9999999999), 'selling_price' => 20000, 'current_stock' => 100, 'active' => true, 'outlet_id' => $outletId]);
        $header = \App\Models\RecipeHeader::create(['product_id' => $product->id, 'name' => 'R AG', 'yield_quantity' => 1, 'status' => 'active']);
        $version = \App\Models\RecipeVersion::create(['recipe_header_id' => $header->id, 'version_number' => 1, 'yield_quantity' => 1, 'status' => 'active']);
        \App\Models\RecipeItem::create(['product_id' => $product->id, 'raw_material_id' => $rm->id, 'recipe_version_id' => $version->id, 'quantity' => 200]);

        $station = KitchenStation::create(['outlet_id' => $outletId, 'name' => 'Dapur', 'code' => 'DPR']);
        \App\Models\MenuItemStation::create(['product_id' => $product->id, 'kitchen_station_id' => $station->id]);

        $group = \App\Models\ModifierGroup::create(['outlet_id' => $outletId, 'name' => 'Pedas', 'selection_type' => 'single', 'max_select' => 1, 'active' => true]);
        $opt = \App\Models\ModifierOption::create(['modifier_group_id' => $group->id, 'name' => 'Extra Pedas', 'price_delta' => 3000, 'active' => true]);
        \App\Models\MenuItemModifierGroup::create(['product_id' => $product->id, 'modifier_group_id' => $group->id]);

        $pm = \App\Models\PaymentMethod::create(['name' => 'Tunai', 'code' => 'CASHX', 'active' => true]);

        $order = app(\App\Services\CheckoutService::class)->checkout([
            'outlet_id' => $outletId,
            'order_channel' => 'dine_in',
            'dining_table_id' => $table->id,
            'table_session_id' => $session->id,
            'guest_count' => 2,
            'service_charge_percent' => 5,
            'tip_amount' => 2000,
            'items' => [[
                'product_id' => $product->id,
                'quantity' => 1,
                'item_notes' => 'Pedas pisah',
                'modifiers' => [['modifier_option_id' => $opt->id, 'quantity' => 1]],
            ]],
            'payments' => [['payment_method_id' => $pm->id, 'amount' => 26150]],
        ], $owner->id);

        // 20000 + 3000 modifier = 23000; service 5% = 1150; tip 2000 ditagih → total 26150.
        $this->assertEquals(26150, (float) $order->total_amount);
        $this->assertEquals(1150, (float) $order->service_charge_amount);
        $this->assertEquals(2000, (float) $order->tip_amount);
        $this->assertEquals('dine_in', $order->order_channel);
        $this->assertEquals($session->id, (int) $order->table_session_id);

        $item = $order->orderItems()->first();
        $this->assertEquals('Pedas pisah', $item->item_notes);
        $this->assertEquals('Ayam Geprek', $item->product_name_snapshot);
        $this->assertCount(1, $item->modifiers);

        // KDS + resep otomatis.
        $this->assertDatabaseHas('kitchen_tickets', ['order_id' => $order->id, 'kitchen_station_id' => $station->id]);
        $this->assertDatabaseHas('ingredient_movements', ['reference_type' => 'recipe_consume', 'reference_id' => $order->id]);
        $this->assertEquals(9800, (float) $rm->fresh()->current_stock);
        $this->assertDatabaseHas('order_status_events', ['order_id' => $order->id]);
    }
}
