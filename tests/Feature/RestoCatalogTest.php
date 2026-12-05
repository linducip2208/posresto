<?php

namespace Tests\Feature;

use App\Models\MenuCombo;
use App\Models\Outlet;
use App\Models\Product;
use App\Models\RawMaterial;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RestoCatalogTest extends TestCase
{
    use RefreshDatabase;

    private function owner(): array
    {
        $user = User::create(['name' => 'Owner', 'email' => 'owner@c.test', 'password' => 'password', 'role' => 'owner', 'active' => true]);
        $outlet = Outlet::create(['name' => 'Outlet', 'code' => 'C1', 'active' => true]);
        $user->outlets()->attach($outlet->id);

        return [$user, $outlet];
    }

    public function test_kombo_isi_dan_harga_channel_dan_soldout(): void
    {
        [$user, $outlet] = $this->owner();
        $this->actingAs($user);
        $p1 = Product::create(['name' => 'Ayam', 'slug' => 'ayam-'.uniqid(), 'sku' => 'SKU'.uniqid(), 'barcode' => '870'.random_int(1000000000, 9999999999), 'selling_price' => 20000, 'current_stock' => 50, 'active' => true, 'outlet_id' => $outlet->id]);
        $p2 = Product::create(['name' => 'Teh', 'slug' => 'teh-'.uniqid(), 'sku' => 'SKU'.uniqid(), 'barcode' => '871'.random_int(1000000000, 9999999999), 'selling_price' => 5000, 'current_stock' => 50, 'active' => true, 'outlet_id' => $outlet->id]);

        // Kombo + isi.
        $this->post('/app/resto/combos', ['name' => 'Paket Hemat', 'combo_price' => 22000])->assertRedirect();
        $combo = MenuCombo::where('name', 'Paket Hemat')->first();
        $this->assertNotNull($combo);
        $this->post('/app/resto/combos/items', ['menu_combo_id' => $combo->id, 'product_id' => $p1->id, 'quantity' => 1])->assertRedirect();
        $this->post('/app/resto/combos/items', ['menu_combo_id' => $combo->id, 'product_id' => $p2->id, 'quantity' => 1])->assertRedirect();
        $this->assertEquals(2, $combo->fresh()->items()->count());

        // Sold-out toggle.
        $this->post("/app/resto/products/{$p1->id}/sold-out")->assertRedirect();
        $this->assertTrue((bool) $p1->fresh()->is_sold_out);
        $this->get('/app/menu-modifiers')->assertOk();

        // Harga channel dipakai checkout.
        $this->post('/app/resto/channel-prices', ['product_id' => $p2->id, 'channel' => 'delivery', 'price' => 7000])->assertRedirect();
        $pm = \App\Models\PaymentMethod::create(['name' => 'Tunai', 'code' => 'CC', 'active' => true]);
        $order = app(\App\Services\CheckoutService::class)->checkout([
            'outlet_id' => $outlet->id, 'order_channel' => 'delivery',
            'delivery_address' => 'Jl. Tes 1',
            'items' => [['product_id' => $p2->id, 'quantity' => 1]],
            'payments' => [['payment_method_id' => $pm->id, 'amount' => 7000]],
        ], $user->id);
        $this->assertEquals(7000, (float) $order->total_amount);

        // Jadwal availability.
        $this->post('/app/resto/availability', ['product_id' => $p1->id, 'day_of_week' => 'sat', 'start_time' => '10:00', 'end_time' => '22:00'])->assertRedirect();
        $this->assertDatabaseHas('menu_availability', ['product_id' => $p1->id, 'day_of_week' => 'sat']);
    }

    public function test_resep_crud_web_dan_api(): void
    {
        [$user, $outlet] = $this->owner();
        $this->actingAs($user);
        $unit = Unit::create(['name' => 'Gram', 'code' => 'GRC']);
        $rm = RawMaterial::create(['outlet_id' => $outlet->id, 'unit_id' => $unit->id, 'name' => 'Ayam', 'code' => 'AYM', 'cost_per_unit' => 100, 'current_stock' => 5000, 'active' => true]);
        $menu = Product::create(['name' => 'Geprek', 'slug' => 'gep-'.uniqid(), 'sku' => 'SKU'.uniqid(), 'barcode' => '872'.random_int(1000000000, 9999999999), 'selling_price' => 15000, 'current_stock' => 50, 'active' => true, 'outlet_id' => $outlet->id]);

        // Web: buat resep + tambah bahan + aktifkan.
        $this->post('/app/resto/recipes', ['product_id' => $menu->id, 'name' => 'R Geprek', 'yield_quantity' => 1])->assertRedirect();
        $version = \App\Models\RecipeVersion::latest()->first();
        $this->assertEquals('draft', $version->status);
        $this->post('/app/resto/recipes/items', ['recipe_version_id' => $version->id, 'raw_material_id' => $rm->id, 'quantity' => 100])->assertRedirect();
        $this->assertEquals(10000, (float) $version->fresh()->cost_per_serving);
        $this->post("/app/resto/recipes/versions/{$version->id}/approve")->assertRedirect();
        $this->assertEquals('active', $version->fresh()->status);
        $this->get('/app/recipes')->assertOk();

        // API: resep baru + bahan + hitung.
        $api = $this->actingAs($user, 'api');
        $created = $api->postJson('/api/v1/resto/recipes', ['outlet_id' => $outlet->id, 'product_id' => $menu->id, 'name' => 'R Geprek 2'])->assertStatus(201);
        $v2 = \App\Models\RecipeVersion::where('recipe_header_id', $created->json('data.id'))->first();
        $api->postJson('/api/v1/resto/recipes/items', ['recipe_version_id' => $v2->id, 'raw_material_id' => $rm->id, 'quantity' => 50])->assertStatus(201);
        $calc = $api->postJson("/api/v1/resto/recipes/versions/{$v2->id}/calculate")->assertOk();
        $this->assertEquals(5000, (float) $calc->json('data.cost_per_serving'));
    }
}
