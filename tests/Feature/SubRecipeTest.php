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

class SubRecipeTest extends TestCase
{
    use RefreshDatabase;

    public function test_subresep_meledak_ke_bahan_dasar(): void
    {
        $outlet = Outlet::create(['name' => 'O', 'code' => 'SUB', 'active' => true]);
        $user = User::factory()->create(['role' => 'kasir']);
        $user->outlets()->attach($outlet->id);
        $unit = Unit::create(['name' => 'Gram', 'code' => 'GS']);

        // Bahan dasar (stok besar agar cukup).
        $cabe = RawMaterial::create(['outlet_id' => $outlet->id, 'unit_id' => $unit->id, 'name' => 'Cabe', 'code' => 'CABE', 'cost_per_unit' => 200, 'current_stock' => 100000, 'active' => true]);
        $bawang = RawMaterial::create(['outlet_id' => $outlet->id, 'unit_id' => $unit->id, 'name' => 'Bawang', 'code' => 'BWNG', 'cost_per_unit' => 100, 'current_stock' => 100000, 'active' => true]);
        $ayam = RawMaterial::create(['outlet_id' => $outlet->id, 'unit_id' => $unit->id, 'name' => 'Ayam', 'code' => 'AYM', 'cost_per_unit' => 100, 'current_stock' => 100000, 'active' => true]);

        // Produk sambal (setengah jadi) + resepnya: 100 g cabe + 50 g bawang = 1 porsi.
        $sambalProduct = Product::create(['name' => 'Sambal', 'slug' => 'sambal-'.uniqid(), 'sku' => 'SKU'.uniqid(), 'barcode' => '850'.random_int(1000000000, 9999999999), 'selling_price' => 0, 'current_stock' => 0, 'active' => true, 'outlet_id' => $outlet->id]);
        $sambalMat = RawMaterial::create(['outlet_id' => $outlet->id, 'unit_id' => $unit->id, 'product_id' => $sambalProduct->id, 'name' => 'Sambal jadi', 'code' => 'SMBL', 'cost_per_unit' => 0, 'current_stock' => 0, 'is_semi_finished' => true, 'active' => true]);
        $sh = RecipeHeader::create(['product_id' => $sambalProduct->id, 'name' => 'R Sambal', 'yield_quantity' => 1, 'status' => 'active']);
        $sv = RecipeVersion::create(['recipe_header_id' => $sh->id, 'version_number' => 1, 'yield_quantity' => 1, 'status' => 'active']);
        RecipeItem::create(['product_id' => $sambalProduct->id, 'raw_material_id' => $cabe->id, 'recipe_version_id' => $sv->id, 'quantity' => 100]);
        RecipeItem::create(['product_id' => $sambalProduct->id, 'raw_material_id' => $bawang->id, 'recipe_version_id' => $sv->id, 'quantity' => 50]);

        // Menu ayam geprek: 200 g ayam + 30 g sambal.
        $menu = Product::create(['name' => 'Geprek', 'slug' => 'gep-'.uniqid(), 'sku' => 'SKU'.uniqid(), 'barcode' => '851'.random_int(1000000000, 9999999999), 'selling_price' => 15000, 'current_stock' => 99, 'active' => true, 'outlet_id' => $outlet->id]);
        $hh = RecipeHeader::create(['product_id' => $menu->id, 'name' => 'R Geprek', 'yield_quantity' => 1, 'status' => 'active']);
        $hv = RecipeVersion::create(['recipe_header_id' => $hh->id, 'version_number' => 1, 'yield_quantity' => 1, 'status' => 'active']);
        RecipeItem::create(['product_id' => $menu->id, 'raw_material_id' => $ayam->id, 'recipe_version_id' => $hv->id, 'quantity' => 200]);
        RecipeItem::create(['product_id' => $menu->id, 'raw_material_id' => $sambalMat->id, 'recipe_version_id' => $hv->id, 'quantity' => 30]);

        // Costing induk memakai biaya sub-resep: sambal = 100*200+50*100 = 25000/porsi.
        $hv = RecipeService::calculateVersionCost($hv->fresh());
        $this->assertEquals(25000, (float) $sv->fresh()->cost_per_serving);
        $this->assertEquals(20000 + 30 * 25000, (float) $hv->total_cost);

        // Konsumsi order 2 porsi: ayam 400; sambal 60 unit sub-resep
        // → cabe 6000, bawang 3000. Stok sambal jadi TIDAK tersentuh.
        $order = Order::create(['order_number' => 'SUB-1', 'outlet_id' => $outlet->id, 'user_id' => $user->id, 'subtotal' => 30000, 'total_amount' => 30000, 'payment_status' => 'paid', 'order_status' => 'completed']);
        OrderItem::create(['order_id' => $order->id, 'product_id' => $menu->id, 'quantity' => 2, 'unit_price' => 15000, 'subtotal' => 30000]);
        RecipeService::consumeForOrder($order->fresh());

        $this->assertEquals(100000 - 400, (float) $ayam->fresh()->current_stock);
        $this->assertEquals(100000 - 6000, (float) $cabe->fresh()->current_stock);
        $this->assertEquals(100000 - 3000, (float) $bawang->fresh()->current_stock);
        $this->assertEquals(0, (float) $sambalMat->fresh()->current_stock);
        $this->assertDatabaseHas('ingredient_movements', ['reference_type' => 'recipe_consume', 'reference_id' => $order->id, 'raw_material_id' => $cabe->id]);
    }
}
