<?php

namespace Tests\Feature;

use App\Models\IngredientBatch;
use App\Models\IngredientMovement;
use App\Models\Outlet;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\RawMaterial;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PurchaseOrderMaterialTest extends TestCase
{
    use RefreshDatabase;

    private function context(): array
    {
        $owner = User::create([
            'name' => 'Owner PO Bahan',
            'email' => 'owner@pomaterial.test',
            'password' => 'password',
            'role' => 'owner',
            'active' => true,
        ]);
        $outlet = Outlet::create(['name' => 'Outlet PO', 'code' => 'POM', 'active' => true]);
        $owner->outlets()->attach($outlet->id);
        $supplier = Supplier::create(['name' => 'Supplier PO', 'active' => true]);
        $unit = Unit::create(['name' => 'Kilogram', 'code' => 'KGPO']);
        $product = Product::create([
            'name' => 'Produk Jual PO',
            'slug' => 'produk-po-'.uniqid(),
            'sku' => 'SKU-'.strtoupper(substr(uniqid(), -6)),
            'barcode' => '899'.random_int(1000000000, 9999999999),
            'selling_price' => 10000,
            'cost_price' => 4000,
            'current_stock' => 2,
            'active' => true,
            'outlet_id' => $outlet->id,
        ]);
        $material = RawMaterial::create([
            'name' => 'Tepung PO',
            'code' => 'TPG-PO',
            'outlet_id' => $outlet->id,
            'unit_id' => $unit->id,
            'cost_per_unit' => 1000,
            'current_stock' => 0,
            'active' => true,
        ]);

        return [$owner, $outlet, $supplier, $unit, $product, $material];
    }

    public function test_web_purchase_order_mixed_items_receive_products_and_fifo_material_batches(): void
    {
        [$owner, $outlet, $supplier, , $product, $material] = $this->context();
        $this->actingAs($owner);
        $this->get('/app/purchase-create')
            ->assertOk()
            ->assertSee('Bahan baku', false)
            ->assertSee('Tepung PO', false);

        $this->post('/app/store/purchase-order', [
            'supplier_id' => $supplier->id,
            'notes' => 'Penerimaan bahan dapur',
            'items' => [
                [
                    'type' => 'product',
                    'product_id' => $product->id,
                    'quantity' => 3,
                    'unit_price' => 4000,
                ],
                [
                    'type' => 'raw_material',
                    'raw_material_id' => $material->id,
                    'quantity' => 5.5,
                    'unit_price' => 2500,
                    'batch_number' => 'PO-TEPUNG-01',
                    'expiry_date' => today()->addMonths(3)->toDateString(),
                ],
            ],
        ])->assertRedirect();

        $po = PurchaseOrder::with(['purchaseOrderItems', 'materialItems'])->firstOrFail();
        $this->assertSame('draft', $po->status);
        $this->assertSame(1, $po->purchaseOrderItems->count());
        $this->assertSame(1, $po->materialItems->count());
        $this->assertEquals(25750, (float) $po->total_amount);
        $this->get('/app/purchase-order-details?id='.$po->id)
            ->assertOk()
            ->assertSee('Bahan baku')
            ->assertSee('PO-TEPUNG-01');

        $this->post("/app/supply/po/{$po->id}/order")->assertRedirect('/app/purchase-orders');
        $this->post("/app/supply/po/{$po->id}/receive")->assertRedirect('/app/purchase-orders');

        $this->assertSame('received', $po->fresh()->status);
        $this->assertNotNull($po->fresh()->stock_received_at);
        $this->assertSame(5, (int) $product->fresh()->current_stock);
        $this->assertEquals(5.5, (float) $material->fresh()->current_stock);
        $this->assertDatabaseHas('ingredient_batches', [
            'raw_material_id' => $material->id,
            'purchase_order_id' => $po->id,
            'batch_number' => 'PO-TEPUNG-01',
            'quantity_remaining' => 5.5,
            'unit_cost' => 2500,
        ]);
        $this->assertDatabaseHas('ingredient_movements', [
            'raw_material_id' => $material->id,
            'reference_type' => 'purchase_order',
            'reference_id' => $po->id,
            'type' => 'purchase',
            'total_cost' => 13750,
        ]);

        // PO receive ulang tidak boleh menggandakan stok atau batch.
        $this->post("/app/supply/po/{$po->id}/receive")->assertStatus(422);
        $this->assertSame(5, (int) $product->fresh()->current_stock);
        $this->assertEquals(5.5, (float) $material->fresh()->current_stock);
        $this->assertSame(1, IngredientBatch::withoutGlobalScopes()->where('purchase_order_id', $po->id)->count());
    }

    public function test_api_purchase_order_can_receive_raw_material_batch_and_keeps_legacy_product_payload(): void
    {
        [$owner, $outlet, $supplier, , $product, $material] = $this->context();

        $response = $this->actingAs($owner, 'api')->postJson('/api/v1/purchase-orders', [
            'supplier_id' => $supplier->id,
            'outlet_id' => $outlet->id,
            'items' => [
                [
                    'type' => 'raw_material',
                    'raw_material_id' => $material->id,
                    'quantity' => 4,
                    'unit_price' => 3000,
                    'expiry_date' => today()->addDays(50)->toDateString(),
                ],
                [
                    // Legacy clients that only send product_id remain supported.
                    'product_id' => $product->id,
                    'quantity' => 2,
                    'unit_price' => 4000,
                ],
            ],
        ]);
        $response->assertCreated();
        $this->assertEquals(20000, (float) $response->json('data.total_amount'));
        $response->assertJsonCount(1, 'data.material_items');
        $response->assertJsonCount(1, 'data.purchase_order_items');

        $poId = (int) $response->json('data.id');
        $this->actingAs($owner, 'api')->postJson("/api/v1/purchase-orders/{$poId}/order")->assertOk();
        $this->actingAs($owner, 'api')->postJson("/api/v1/purchase-orders/{$poId}/receive")->assertOk();

        $this->assertEquals(4, (float) $material->fresh()->current_stock);
        $this->assertSame(4, (int) $product->fresh()->current_stock);
        $batch = IngredientBatch::withoutGlobalScopes()->where('purchase_order_id', $poId)->firstOrFail();
        $this->assertEquals(4, (float) $batch->quantity_remaining);
        $this->assertEquals(3000, (float) $batch->unit_cost);

        // Receive ulang idempoten: stok, batch, movement, dan journal tidak diduplikasi.
        $this->actingAs($owner, 'api')
            ->postJson("/api/v1/purchase-orders/{$poId}/receive")
            ->assertOk()
            ->assertJsonPath('message', 'PO sudah diterima sebelumnya.');
        $this->assertEquals(4, (float) $material->fresh()->current_stock);
        $this->assertSame(4, (int) $product->fresh()->current_stock);
        $this->assertSame(1, IngredientBatch::withoutGlobalScopes()->where('purchase_order_id', $poId)->count());

        $this->actingAs($owner, 'api')->getJson("/api/v1/purchase-orders/{$poId}")
            ->assertOk()
            ->assertJsonCount(1, 'data.material_items')
            ->assertJsonCount(1, 'data.purchase_order_items');
    }

    public function test_purchase_order_rejects_material_from_another_outlet(): void
    {
        [$owner, $outlet, $supplier, $unit] = $this->context();
        $other = Outlet::create(['name' => 'Outlet lain', 'code' => 'POM2', 'active' => true]);
        $owner->outlets()->attach($other->id);
        $foreignMaterial = RawMaterial::create([
            'name' => 'Bahan outlet lain',
            'code' => 'BHN-OTHER',
            'outlet_id' => $other->id,
            'unit_id' => $unit->id,
            'current_stock' => 0,
            'active' => true,
        ]);
        $this->actingAs($owner);

        $this->post('/app/store/purchase-order', [
            'supplier_id' => $supplier->id,
            'items' => [[
                'type' => 'raw_material',
                'raw_material_id' => $foreignMaterial->id,
                'quantity' => 1,
                'unit_price' => 100,
            ]],
        ])->assertSessionHasErrors('items.0.raw_material_id');

        $this->assertSame(0, PurchaseOrder::count());
    }
}
