<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Outlet;
use App\Models\Product;
use App\Models\RawMaterial;
use App\Models\RecipeHeader;
use App\Models\RecipeItem;
use App\Models\RecipeVersion;
use App\Models\Unit;
use App\Models\User;
use App\Services\RecipeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RecipeCostingTest extends TestCase
{
    use RefreshDatabase;

    public function test_costing_dan_konsumsi_fifo(): void
    {
        $outlet = Outlet::create(['name' => 'Outlet Dapur', 'code' => 'DPR1', 'active' => true]);
        $user = User::factory()->create(['role' => 'kasir']);
        $user->outlets()->attach($outlet->id);
        $unit = Unit::create(['name' => 'Gram', 'code' => 'GR']);

        $ayam = RawMaterial::create(['outlet_id' => $outlet->id, 'unit_id' => $unit->id, 'name' => 'Ayam', 'code' => 'RM-AYAM', 'cost_per_unit' => 100, 'current_stock' => 1000, 'active' => true]);
        $sambal = RawMaterial::create(['outlet_id' => $outlet->id, 'unit_id' => $unit->id, 'name' => 'Sambal', 'code' => 'RM-SMBL', 'cost_per_unit' => 50, 'current_stock' => 500, 'active' => true]);

        $menu = Product::create(['name' => 'Ayam Geprek', 'slug' => 'ayam-geprek-'.uniqid(), 'sku' => 'SKU'.uniqid(), 'barcode' => '897'.random_int(1000000000, 9999999999), 'selling_price' => 15000, 'current_stock' => 99, 'active' => true, 'outlet_id' => $outlet->id]);
        $header = RecipeHeader::create(['product_id' => $menu->id, 'name' => 'Resep Ayam Geprek', 'yield_quantity' => 1, 'status' => 'active']);
        $version = RecipeVersion::create(['recipe_header_id' => $header->id, 'version_number' => 1, 'yield_quantity' => 1, 'status' => 'active']);
        RecipeItem::create(['product_id' => $menu->id, 'raw_material_id' => $ayam->id, 'recipe_version_id' => $version->id, 'quantity' => 200]);
        RecipeItem::create(['product_id' => $menu->id, 'raw_material_id' => $sambal->id, 'recipe_version_id' => $version->id, 'quantity' => 50]);

        $version = RecipeService::calculateVersionCost($version->fresh());
        // 200*100 + 50*50 = 22500 per porsi.
        $this->assertEquals(22500, (float) $version->total_cost);
        $this->assertEquals(22500, (float) $version->cost_per_serving);

        $order = Order::create(['order_number' => 'ORD-RCP-1', 'outlet_id' => $outlet->id, 'user_id' => $user->id, 'subtotal' => 15000, 'total_amount' => 15000, 'payment_status' => 'paid', 'order_status' => 'completed']);
        OrderItem::create(['order_id' => $order->id, 'product_id' => $menu->id, 'quantity' => 2, 'unit_price' => 15000, 'subtotal' => 30000]);

        RecipeService::consumeForOrder($order->fresh());

        $this->assertEquals(600, (float) $ayam->fresh()->current_stock);
        $this->assertEquals(400, (float) $sambal->fresh()->current_stock);
        $this->assertDatabaseHas('ingredient_movements', ['reference_type' => 'recipe_consume', 'reference_id' => $order->id]);
    }

    public function test_stok_tidak_cukup_ditolak(): void
    {
        $outlet = Outlet::create(['name' => 'Outlet Dapur 2', 'code' => 'DPR2', 'active' => true]);
        $user = User::factory()->create(['role' => 'kasir']);
        $user->outlets()->attach($outlet->id);
        $unit = Unit::create(['name' => 'Gram', 'code' => 'GR2']);

        $ayam = RawMaterial::create(['outlet_id' => $outlet->id, 'unit_id' => $unit->id, 'name' => 'Ayam', 'code' => 'RM-AYAM2', 'cost_per_unit' => 100, 'current_stock' => 10, 'active' => true]);
        $menu = Product::create(['name' => 'Ayam Geprek', 'slug' => 'ayam-geprek-2-'.uniqid(), 'sku' => 'SKU'.uniqid(), 'barcode' => '896'.random_int(1000000000, 9999999999), 'selling_price' => 15000, 'current_stock' => 99, 'active' => true, 'outlet_id' => $outlet->id]);
        $header = RecipeHeader::create(['product_id' => $menu->id, 'name' => 'Resep', 'yield_quantity' => 1, 'status' => 'active']);
        $version = RecipeVersion::create(['recipe_header_id' => $header->id, 'version_number' => 1, 'yield_quantity' => 1, 'status' => 'active']);
        RecipeItem::create(['product_id' => $menu->id, 'raw_material_id' => $ayam->id, 'recipe_version_id' => $version->id, 'quantity' => 200]);

        $order = Order::create(['order_number' => 'ORD-RCP-2', 'outlet_id' => $outlet->id, 'user_id' => $user->id, 'subtotal' => 15000, 'total_amount' => 15000, 'payment_status' => 'paid', 'order_status' => 'completed']);
        OrderItem::create(['order_id' => $order->id, 'product_id' => $menu->id, 'quantity' => 1, 'unit_price' => 15000, 'subtotal' => 15000]);

        $this->expectException(\Illuminate\Validation\ValidationException::class);
        RecipeService::consumeForOrder($order->fresh());
    }

    public function test_pending_lunas_memakai_resep_otomatis(): void
    {
        $outlet = Outlet::create(['name' => 'Outlet QR', 'code' => 'QRX', 'active' => true]);
        $user = User::factory()->create(['role' => 'kasir']);
        $user->outlets()->attach($outlet->id);
        $unit = Unit::create(['name' => 'Gram', 'code' => 'GQR']);
        $ayam = RawMaterial::create(['outlet_id' => $outlet->id, 'unit_id' => $unit->id, 'name' => 'Ayam', 'code' => 'RM-QR', 'cost_per_unit' => 100, 'current_stock' => 1000, 'active' => true]);
        $menu = Product::create(['name' => 'QR Geprek', 'slug' => 'qr-'.uniqid(), 'sku' => 'SKU'.uniqid(), 'barcode' => '861'.random_int(1000000000, 9999999999), 'selling_price' => 15000, 'current_stock' => 99, 'active' => true, 'outlet_id' => $outlet->id]);
        $header = RecipeHeader::create(['product_id' => $menu->id, 'name' => 'R QR', 'yield_quantity' => 1, 'status' => 'active']);
        $version = RecipeVersion::create(['recipe_header_id' => $header->id, 'version_number' => 1, 'yield_quantity' => 1, 'status' => 'active']);
        RecipeItem::create(['product_id' => $menu->id, 'raw_material_id' => $ayam->id, 'recipe_version_id' => $version->id, 'quantity' => 100]);

        // Order QR pending: belum konsumsi.
        $order = Order::create(['order_number' => 'ORD-QR-1', 'outlet_id' => $outlet->id, 'user_id' => $user->id, 'subtotal' => 15000, 'total_amount' => 15000, 'payment_status' => 'pending', 'order_status' => 'pending']);
        OrderItem::create(['order_id' => $order->id, 'product_id' => $menu->id, 'quantity' => 1, 'unit_price' => 15000, 'subtotal' => 15000]);
        $this->assertEquals(1000, (float) $ayam->fresh()->current_stock);

        // Lunas belakangan → hook updated mengkonsumsi otomatis.
        $order->update(['order_status' => 'completed', 'payment_status' => 'paid']);
        $this->assertEquals(900, (float) $ayam->fresh()->current_stock);
        $this->assertDatabaseHas('ingredient_movements', ['reference_type' => 'recipe_consume', 'reference_id' => $order->id]);
    }
}
