<?php

namespace Tests\Feature;

use App\Models\IngredientBatch;
use App\Models\IngredientMovement;
use App\Models\Outlet;
use App\Models\RawMaterial;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FifoApiTest extends TestCase
{
    use RefreshDatabase;

    private function context(): array
    {
        $owner = User::create([
            'name' => 'Owner API FIFO', 'email' => 'owner@fifoapi.test', 'password' => 'password',
            'role' => 'owner', 'active' => true,
        ]);
        $outlet = Outlet::create(['name' => 'Outlet API FIFO', 'code' => 'AFIFO', 'active' => true]);
        $other = Outlet::create(['name' => 'Outlet Tujuan FIFO', 'code' => 'AFIFB', 'active' => true]);
        $unit = Unit::create(['name' => 'Gram', 'code' => 'GAF']);
        $owner->outlets()->attach([$outlet->id, $other->id]);

        $material = RawMaterial::create([
            'outlet_id' => $outlet->id, 'unit_id' => $unit->id,
            'name' => 'Bahan API FIFO', 'code' => 'API-FIFO',
            'cost_per_unit' => 1000, 'current_stock' => 100, 'active' => true,
        ]);

        return [$owner, $outlet, $other, $unit, $material];
    }

    public function test_alur_lengkap_batch_transfer_waste_dan_mutasi_via_api(): void
    {
        [$owner, $outlet, $other, $unit, $material] = $this->context();

        // Terima batch baru via API (harga beda + expiry dekat).
        $res = $this->actingAs($owner, 'api')->postJson('/api/v1/resto/ingredients/batches', [
            'outlet_id' => $outlet->id,
            'raw_material_id' => $material->id,
            'quantity' => 50,
            'unit_cost' => 2000,
            'expiry_date' => today()->addDays(20)->toDateString(),
            'batch_number' => 'API-BATCH-1',
        ]);
        $res->assertCreated();
        $this->assertSame('API-BATCH-1', $res->json('data.batch_number'));
        $this->assertEquals(150, $res->json('meta.current_stock'));
        $this->assertEquals(150, (float) $material->fresh()->current_stock);

        // Daftar batch + filter status.
        $this->actingAs($owner, 'api')
            ->getJson('/api/v1/resto/ingredients/batches?outlet_id='.$outlet->id.'&raw_material_id='.$material->id.'&status=available')
            ->assertOk()
            ->assertJsonCount(2, 'data');

        // Transfer 120 ke outlet lain: FEFO ambil batch 50 @2000 lalu 70 dari opening @1000.
        $transfer = $this->actingAs($owner, 'api')->postJson('/api/v1/resto/ingredients/transfer', [
            'outlet_id' => $outlet->id,
            'raw_material_id' => $material->id,
            'to_outlet_id' => $other->id,
            'quantity' => 120,
        ]);
        $transfer->assertOk();
        $transferNo = $transfer->json('data.transfer_number');
        $this->assertStringStartsWith('TRM-', $transferNo);
        $this->assertEquals(170000, $transfer->json('data.total_cost'));
        $this->assertEquals(30, (float) $material->fresh()->current_stock);
        $this->assertEquals(120, (float) $transfer->json('data.destination.current_stock'));

        // Batch tujuan ikut pindah: 50 @2000 (expiry terjaga) + 70 @1000.
        $dest = RawMaterial::withoutGlobalScopes()->where('outlet_id', $other->id)->where('code', 'API-FIFO')->firstOrFail();
        $destBatches = IngredientBatch::withoutGlobalScopes()->where('raw_material_id', $dest->id)->orderBy('id')->get();
        $this->assertCount(2, $destBatches);
        $this->assertSame(50.0, (float) $destBatches->firstWhere('unit_cost', 2000)->quantity_remaining);
        $this->assertNotNull($destBatches->firstWhere('unit_cost', 2000)->expiry_date);
        $this->assertSame(70.0, (float) $destBatches->firstWhere('unit_cost', 1000)->quantity_remaining);
        $this->assertDatabaseHas('ingredient_movements', [
            'raw_material_id' => $dest->id, 'type' => 'transfer_in', 'reference_number' => $transferNo,
        ]);

        // Waste 10 dari sisa 30 @1000 => biaya aktual 10000.
        $waste = $this->actingAs($owner, 'api')->postJson('/api/v1/resto/ingredients/waste', [
            'outlet_id' => $outlet->id,
            'raw_material_id' => $material->id,
            'quantity' => 10,
            'waste_date' => today()->toDateString(),
            'reason' => 'expired',
            'notes' => 'Tes waste API',
        ]);
        $waste->assertCreated();
        $this->assertEquals(10000, (float) $waste->json('data.total_cost'));
        $this->assertEquals(20, (float) $material->fresh()->current_stock);

        // Riwayat mutasi membawa batch + biaya per layer.
        $movements = $this->actingAs($owner, 'api')
            ->getJson('/api/v1/resto/ingredients/movements?outlet_id='.$outlet->id.'&raw_material_id='.$material->id.'&type=waste');
        $movements->assertOk();
        $this->assertCount(1, $movements->json('data'));
        $this->assertEquals(10000, (float) $movements->json('data.0.total_cost'));
        $this->assertEquals(1000, (float) $movements->json('data.0.unit_cost'));
        $this->assertNotNull($movements->json('data.0.ingredient_batch_id'));
    }

    public function test_kasir_tanpa_izin_inventori_ditolak_403(): void
    {
        [$owner, $outlet, $other, $unit, $material] = $this->context();
        $kasir = User::factory()->create(['role' => 'kasir', 'active' => true]);
        $kasir->outlets()->attach($outlet->id);

        $this->actingAs($kasir, 'api')->postJson('/api/v1/resto/ingredients/batches', [
            'outlet_id' => $outlet->id,
            'raw_material_id' => $material->id,
            'quantity' => 5,
            'unit_cost' => 1000,
        ])->assertForbidden();

        $this->actingAs($kasir, 'api')->postJson('/api/v1/resto/ingredients/transfer', [
            'outlet_id' => $outlet->id,
            'raw_material_id' => $material->id,
            'to_outlet_id' => $other->id,
            'quantity' => 5,
        ])->assertForbidden();

        $this->actingAs($kasir, 'api')->postJson('/api/v1/resto/ingredients/waste', [
            'outlet_id' => $outlet->id,
            'raw_material_id' => $material->id,
            'quantity' => 5,
            'waste_date' => today()->toDateString(),
            'reason' => 'other',
        ])->assertForbidden();
    }

    public function test_transfer_ke_outlet_tanpa_akses_ditolak_403(): void
    {
        [$owner, $outlet, $other, $unit, $material] = $this->context();
        $gudang = User::create([
            'name' => 'Gudang', 'email' => 'gudang@fifoapi.test', 'password' => 'password',
            'role' => 'gudang', 'active' => true,
        ]);
        $gudang->outlets()->attach($outlet->id);

        $this->actingAs($gudang, 'api')->postJson('/api/v1/resto/ingredients/transfer', [
            'outlet_id' => $outlet->id,
            'raw_material_id' => $material->id,
            'to_outlet_id' => $other->id,
            'quantity' => 5,
        ])->assertForbidden();
    }
}
