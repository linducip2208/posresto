<?php

namespace Tests\Feature;

use App\Models\Outlet;
use App\Models\Product;
use App\Models\User;
use App\Services\CheckoutService;
use App\Services\RecipeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Harga tampil = harga yang ditagih; stok tampil = porsi dari BOM.
 * Mengunci sinkronisasi web + QR + REST API + Flutter.
 */
class PriceStockSyncTest extends TestCase
{
    use RefreshDatabase;

    private function owner(): User
    {
        return User::factory()->create(['role' => 'owner', 'active' => true]);
    }

    public function test_api_menu_price_equals_checkout_charge_with_channel_price(): void
    {
        $outlet = Outlet::create(['name' => 'A', 'code' => 'PA', 'active' => true]);
        $product = Product::create([
            'name' => 'Menu Sync', 'slug' => 'menu-sync-'.uniqid(), 'sku' => 'SKU'.strtoupper(substr(uniqid(), -6)),
            'cost_price' => 5000, 'selling_price' => 20000,
            'current_stock' => 50, 'active' => true, 'is_menu_item' => true, 'outlet_id' => $outlet->id,
        ]);
        \App\Models\MenuChannelPrice::create([
            'product_id' => $product->id, 'product_variant_id' => null,
            'channel' => 'dine_in', 'price' => 25000, 'active' => true,
        ]);

        $res = $this->actingAs($this->owner(), 'api')
            ->getJson("/api/v1/resto/menu?outlet_id={$outlet->id}&channel=dine_in");
        $res->assertOk()->assertJsonPath('data.0.price', 25000);

        $order = app(CheckoutService::class)->checkout([
            'outlet_id' => $outlet->id, 'order_channel' => 'dine_in',
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
            'payments' => [],
        ], $this->owner()->id);

        $this->assertEquals(25000, (float) $order->orderItems()->first()->unit_price);
    }

    public function test_menu_stock_follows_bom_and_syncs_after_sale(): void
    {
        $outlet = Outlet::create(['name' => 'B', 'code' => 'PB', 'active' => true]);
        $unit = \App\Models\Unit::create(['name' => 'Pcs', 'code' => 'PCS']);
        $bahan = \App\Models\RawMaterial::create([
            'name' => 'Bahan X', 'code' => 'BX', 'unit_id' => $unit->id,
            'current_stock' => 10, 'active' => true, 'outlet_id' => $outlet->id,
        ]);
        $product = Product::create([
            'name' => 'Menu Bom', 'slug' => 'menu-bom-'.uniqid(), 'sku' => 'SKU'.strtoupper(substr(uniqid(), -6)),
            'cost_price' => 3000, 'selling_price' => 12000,
            'current_stock' => 999, 'active' => true, 'is_menu_item' => true, 'outlet_id' => $outlet->id,
        ]);
        $header = \App\Models\RecipeHeader::create([
            'product_id' => $product->id, 'name' => 'Resep', 'status' => 'active', 'outlet_id' => $outlet->id,
        ]);
        $version = \App\Models\RecipeVersion::create([
            'recipe_header_id' => $header->id, 'version' => 1, 'status' => 'active', 'yield_quantity' => 1,
        ]);
        \App\Models\RecipeItem::create([
            'product_id' => $product->id,
            'recipe_version_id' => $version->id, 'raw_material_id' => $bahan->id,
            'quantity' => 2, 'unit_id' => $unit->id, 'is_optional' => false,
        ]);

        $this->assertSame(5, RecipeService::maxServings($product));
        $this->assertSame(5, RecipeService::syncMenuStock($product));

        // Jual 1 porsi lunas (completed): bahan 10 -> 8, stok tampil 5 -> 4.
        $pm = \App\Models\PaymentMethod::create(['name' => 'Tunai', 'code' => 'CASH', 'active' => true]);
        app(CheckoutService::class)->checkout([
            'outlet_id' => $outlet->id, 'order_channel' => 'dine_in',
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
            'payments' => [['payment_method_id' => $pm->id, 'amount' => 12000]],
        ], $this->owner()->id);

        $this->assertSame(8, (int) $bahan->fresh()->current_stock);
        $this->assertSame(4, (int) $product->fresh()->current_stock);

        // API menampilkan stok hasil sinkron (yang dilihat aplikasi kasir).
        $res = $this->actingAs($this->owner(), 'api')
            ->getJson("/api/v1/resto/menu?outlet_id={$outlet->id}&channel=dine_in");
        $res->assertOk()->assertJsonPath('data.0.stock', 4);
    }

    public function test_qr_menu_shows_channel_price(): void
    {
        $outlet = Outlet::create(['name' => 'C', 'code' => 'PC', 'active' => true]);
        $product = Product::create([
            'name' => 'Menu QR', 'slug' => 'menu-qr-'.uniqid(), 'sku' => 'SKU'.strtoupper(substr(uniqid(), -6)),
            'cost_price' => 4000, 'selling_price' => 15000,
            'current_stock' => 10, 'active' => true, 'is_menu_item' => true,
            'is_sold_out' => false, 'outlet_id' => $outlet->id,
        ]);
        \App\Models\MenuChannelPrice::create([
            'product_id' => $product->id, 'product_variant_id' => null,
            'channel' => 'qr', 'price' => 13000, 'active' => true,
        ]);

        $this->get("/qr/{$outlet->code}")
            ->assertOk()
            ->assertSee('13.000', false);
    }
}
