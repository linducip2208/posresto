<?php

namespace Tests\Feature;

use App\Models\IngredientBatch;
use App\Models\IngredientMovement;
use App\Models\JournalEntry;
use App\Models\Outlet;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\RawMaterial;
use App\Models\RecipeHeader;
use App\Models\RecipeItem;
use App\Models\RecipeVersion;
use App\Models\Unit;
use App\Models\User;
use App\Services\CheckoutService;
use App\Services\InventoryBatchService;
use App\Services\RecipeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FifoBatchAutoTest extends TestCase
{
    use RefreshDatabase;

    private function context(): array
    {
        $owner = User::create([
            'name' => 'Owner', 'email' => 'owner@fifo.test', 'password' => 'password',
            'role' => 'owner', 'active' => true,
        ]);
        $outlet = Outlet::create(['name' => 'Outlet FIFO', 'code' => 'FIFO', 'active' => true]);
        $owner->outlets()->attach($outlet->id);
        $unit = Unit::create(['name' => 'Gram', 'code' => 'GRF']);

        return [$owner, $outlet, $unit];
    }

    public function test_bahan_baru_otomatis_track_batch_dan_punya_batch_opening(): void
    {
        [, $outlet, $unit] = $this->context();
        $material = RawMaterial::create([
            'outlet_id' => $outlet->id, 'unit_id' => $unit->id,
            'name' => 'Beras FIFO', 'code' => 'BRS-FIFO',
            'cost_per_unit' => 1000, 'current_stock' => 100, 'active' => true,
        ]);

        $this->assertTrue((bool) $material->fresh()->track_batch);
        $this->assertSame('fifo', $material->fresh()->valuation_method);
        $this->assertDatabaseHas('ingredient_batches', [
            'raw_material_id' => $material->id,
            'quantity_received' => 100,
            'quantity_remaining' => 100,
            'unit_cost' => 1000,
            'status' => 'available',
        ]);
        $this->assertDatabaseHas('ingredient_movements', [
            'raw_material_id' => $material->id,
            'type' => 'opening',
            'quantity' => 100,
            'total_cost' => 100000,
        ]);
    }

    public function test_fefo_lalu_fifo_memetih_batch_dan_mencatat_biaya_per_batch(): void
    {
        [$owner, $outlet, $unit] = $this->context();
        $this->actingAs($owner);

        $material = RawMaterial::create([
            'outlet_id' => $outlet->id, 'unit_id' => $unit->id,
            'name' => 'Ayam FIFO', 'code' => 'AYM-FIFO',
            'cost_per_unit' => 1000, 'current_stock' => 100, 'active' => true,
        ]);

        InventoryBatchService::receive($material, 50, 2000, [
            'type' => 'purchase', 'expiry_date' => today()->addDays(30)->toDateString(),
        ]);
        InventoryBatchService::receive($material->fresh(), 40, 1500, [
            'type' => 'purchase', 'expiry_date' => today()->addDays(10)->toDateString(),
        ]);

        $result = InventoryBatchService::deduct($material->fresh(), $outlet->id, 60, 'waste', null, 'Tes FEFO', [
            'created_by' => $owner->id,
        ]);

        // FEFO: batch expiry +10 (40 @1500) lalu batch expiry +30 (20 @2000).
        $this->assertEquals(100000, $result['total_cost']);
        $this->assertEquals(130, (float) $material->fresh()->current_stock);

        $this->assertDatabaseHas('ingredient_batches', [
            'raw_material_id' => $material->id, 'quantity_remaining' => 0, 'status' => 'depleted', 'unit_cost' => 1500,
        ]);
        $this->assertDatabaseHas('ingredient_batches', [
            'raw_material_id' => $material->id, 'quantity_remaining' => 30, 'status' => 'available', 'unit_cost' => 2000,
        ]);

        $movements = IngredientMovement::withoutGlobalScopes()
            ->where('raw_material_id', $material->id)
            ->where('type', 'waste')
            ->orderBy('id')->get();
        $this->assertCount(2, $movements);
        $this->assertNotNull($movements[0]->ingredient_batch_id);
        $this->assertNotNull($movements[1]->ingredient_batch_id);
        $this->assertSame(1500.0, (float) $movements[0]->unit_cost);
        $this->assertSame(2000.0, (float) $movements[1]->unit_cost);
        $this->assertSame(60000.0, (float) $movements[0]->total_cost);
        $this->assertSame(40000.0, (float) $movements[1]->total_cost);
    }

    public function test_batch_kedaluwarsa_otomatis_dikarantina_dan_tidak_dipakai(): void
    {
        [, $outlet, $unit] = $this->context();
        $material = RawMaterial::create([
            'outlet_id' => $outlet->id, 'unit_id' => $unit->id,
            'name' => 'Susu FIFO', 'code' => 'SSU-FIFO',
            'cost_per_unit' => 1000, 'current_stock' => 10, 'active' => true,
        ]);

        $expired = InventoryBatchService::receive($material->fresh(), 10, 2000, [
            'type' => 'purchase', 'expiry_date' => today()->subDay()->toDateString(),
        ]);

        $result = InventoryBatchService::deduct($material->fresh(), $outlet->id, 5, 'waste', null, 'Tes expired');

        $this->assertEquals(5000, $result['total_cost']); // 5 x opening @1000, bukan batch expired @2000
        $this->assertSame('expired', $expired->fresh()->status);
        $this->assertEquals(10, (float) $expired->fresh()->quantity_remaining);
        $this->assertEquals(15, (float) $material->fresh()->current_stock);
    }

    public function test_transfer_antar_outlet_memindahkan_batch_dan_biaya(): void
    {
        [$owner, $outlet, $unit] = $this->context();
        $other = Outlet::create(['name' => 'Outlet B', 'code' => 'FIFOB', 'active' => true]);
        $owner->outlets()->attach($other->id);
        $this->actingAs($owner);

        $material = RawMaterial::create([
            'outlet_id' => $outlet->id, 'unit_id' => $unit->id,
            'name' => 'Gula FIFO', 'code' => 'GUL-FIFO',
            'cost_per_unit' => 500, 'current_stock' => 100, 'active' => true,
        ]);
        InventoryBatchService::receive($material->fresh(), 50, 700, [
            'type' => 'purchase', 'expiry_date' => today()->addDays(20)->toDateString(),
        ]);

        $this->post('/app/resto/materials/transfer', [
            'raw_material_id' => $material->id,
            'to_outlet_id' => $other->id,
            'quantity' => 120,
        ])->assertRedirect();

        $this->assertEquals(30, (float) $material->fresh()->current_stock);
        $dest = RawMaterial::withoutGlobalScopes()->where('outlet_id', $other->id)->where('code', 'GUL-FIFO')->firstOrFail();
        $this->assertEquals(120, (float) $dest->current_stock);

        $destBatches = IngredientBatch::withoutGlobalScopes()->where('raw_material_id', $dest->id)->orderBy('id')->get();
        $this->assertCount(2, $destBatches);
        $this->assertSame(700.0, (float) $destBatches->firstWhere('unit_cost', 700)->unit_cost);
        $this->assertSame(50.0, (float) $destBatches->firstWhere('unit_cost', 700)->quantity_remaining);
        $this->assertNotNull($destBatches->firstWhere('unit_cost', 700)->expiry_date);
        $this->assertSame(500.0, (float) $destBatches->firstWhere('unit_cost', 500)->unit_cost);
        $this->assertSame(70.0, (float) $destBatches->firstWhere('unit_cost', 500)->quantity_remaining);

        $destMovement = IngredientMovement::withoutGlobalScopes()
            ->where('raw_material_id', $dest->id)->where('type', 'transfer_in')->firstOrFail();
        $this->assertNotNull($destMovement->reference_number);
        $this->assertSame(2, IngredientMovement::withoutGlobalScopes()->where('raw_material_id', $dest->id)->where('type', 'transfer_in')->count());
    }

    public function test_opname_sinkron_batch_plus_dan_minus(): void
    {
        [$owner, $outlet, $unit] = $this->context();
        $this->actingAs($owner);

        $material = RawMaterial::create([
            'outlet_id' => $outlet->id, 'unit_id' => $unit->id,
            'name' => 'Tepung FIFO', 'code' => 'TPG-FIFO',
            'cost_per_unit' => 1000, 'current_stock' => 50, 'active' => true,
        ]);

        // Surplus: 50 -> 80 membuat batch adjustment 30.
        $plus = InventoryBatchService::adjustTo($material, 80, 'opname', 99, 'Opname plus');
        $this->assertEquals(30, $plus['quantity']);
        $this->assertEquals(80, (float) $material->fresh()->current_stock);
        $this->assertSame(80.0, (float) IngredientBatch::withoutGlobalScopes()->where('raw_material_id', $material->id)->sum('quantity_remaining'));
        $this->assertSame(2, IngredientBatch::withoutGlobalScopes()->where('raw_material_id', $material->id)->count());

        // Minus: 80 -> 40 memotong batch FEFO/FIFO.
        $minus = InventoryBatchService::adjustTo($material->fresh(), 40, 'opname', 100, 'Opname minus');
        $this->assertEquals(40, $minus['quantity']);
        $this->assertEquals(40, (float) $material->fresh()->current_stock);
        $this->assertSame(40.0, (float) IngredientBatch::withoutGlobalScopes()->where('raw_material_id', $material->id)->sum('quantity_remaining'));
        $this->assertDatabaseHas('ingredient_movements', [
            'raw_material_id' => $material->id, 'reference_type' => 'opname', 'reference_id' => 100, 'type' => 'adjustment',
        ]);
    }

    public function test_checkout_hpp_memakai_biaya_fifo_aktual(): void
    {
        [$owner, $outlet, $unit] = $this->context();
        $this->actingAs($owner);

        $pm = PaymentMethod::create(['name' => 'Tunai FIFO', 'code' => 'FIFO-CASH', 'active' => true]);
        $material = RawMaterial::create([
            'outlet_id' => $outlet->id, 'unit_id' => $unit->id,
            'name' => 'Bahan Menu FIFO', 'code' => 'BM-FIFO',
            'cost_per_unit' => 1000, 'current_stock' => 10, 'active' => true,
        ]);
        InventoryBatchService::receive($material->fresh(), 10, 2000, ['type' => 'purchase']);

        $product = Product::create([
            'name' => 'Menu FIFO', 'slug' => 'menu-fifo-'.uniqid(), 'sku' => 'SKU'.uniqid(),
            'barcode' => '899'.random_int(1000000000, 9999999999),
            'selling_price' => 30000, 'current_stock' => 50, 'active' => true,
            'outlet_id' => $outlet->id, 'is_menu_item' => true,
        ]);
        $header = RecipeHeader::create([
            'product_id' => $product->id, 'name' => 'Resep FIFO', 'yield_quantity' => 1, 'status' => 'active',
        ]);
        $version = RecipeVersion::create([
            'recipe_header_id' => $header->id, 'version_number' => 1, 'yield_quantity' => 1, 'status' => 'active',
        ]);
        RecipeItem::create([
            'product_id' => $product->id, 'raw_material_id' => $material->id,
            'recipe_version_id' => $version->id, 'unit_id' => $unit->id, 'quantity' => 10,
        ]);
        RecipeService::calculateVersionCost($version->fresh());
        // Rata-rata tertimbang bahan = (10*1000 + 10*2000)/20 = 1500 => food cost 15000.
        $this->assertEquals(1500, (float) $material->fresh()->cost_per_unit);
        $this->assertEquals(15000, (float) $version->fresh()->cost_per_serving);

        $order = app(CheckoutService::class)->checkout([
            'outlet_id' => $outlet->id,
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
            'payments' => [['payment_method_id' => $pm->id, 'amount' => 30000]],
            'use_tax' => false,
        ], $owner->id);

        $this->assertSame('completed', $order->order_status);
        // FIFO aktual: batch opening 10 @1000 habis -> HPP aktual 10000, bukan rata-rata 15000.
        $item = $order->orderItems()->firstOrFail();
        $this->assertEquals(10000, (float) $item->unit_cost);
        $je = JournalEntry::where('reference_type', 'order')->where('reference_id', $order->id)->firstOrFail();
        $hpp = $je->items()->whereHas('account', fn ($q) => $q->where('code', '5-1000'))->firstOrFail();
        $this->assertEquals(10000, (float) $hpp->debit);
        // Sisa batch: 10 @2000.
        $this->assertEquals(10, (float) $material->fresh()->current_stock);
        $this->assertSame(2000.0, (float) IngredientBatch::withoutGlobalScopes()
            ->where('raw_material_id', $material->id)->where('status', 'available')->value('unit_cost'));
    }
}
