<?php

namespace Tests\Feature;

use App\Models\Outlet;
use App\Models\Product;
use App\Models\RawMaterial;
use App\Models\Reservation;
use App\Models\DiningTable;
use App\Models\StockOpname;
use App\Models\User;
use App\Models\WriteOff;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Bukti Batch 2: opname bahan + approval, write-off approval,
 * reservasi anti double-booking + mesin status.
 */
class InventoryApprovalTest extends TestCase
{
    use RefreshDatabase;

    private function owner(): User
    {
        $u = User::create(['name' => 'Owner', 'email' => 'owner@inv.test', 'password' => 'password', 'role' => 'owner', 'active' => true]);
        return $u;
    }

    public function test_opname_bahan_pending_lalu_approve_menerapkan_stok(): void
    {
        $owner = $this->owner();
        $this->actingAs($owner);
        $o = Outlet::create(['name' => 'Resto', 'code' => 'RS', 'active' => true]);
        $unit = \App\Models\Unit::create(['name' => 'Kilogram', 'code' => 'KG']);
        $m = RawMaterial::create([
            'outlet_id' => $o->id, 'name' => 'Beras', 'code' => 'BERAS',
            'unit_id' => $unit->id, 'cost_per_unit' => 12000, 'current_stock' => 50, 'active' => true,
        ]);

        $res = $this->postJson('/api/v1/stock-opnames', [
            'outlet_id' => $o->id,
            'items' => [['raw_material_id' => $m->id, 'actual_stock' => 45]],
        ])->assertCreated()->json('data');
        $this->assertEquals('pending', $res['status']);
        // Stok belum bergerak sebelum approve.
        $this->assertEquals(50, (int) $m->fresh()->current_stock);

        $op = StockOpname::findOrFail($res['id']);
        $op->applyApproval();

        $this->assertEquals('completed', $op->fresh()->status);
        $this->assertEquals(45, (int) $m->fresh()->current_stock);
        $this->assertDatabaseHas('ingredient_movements', [
            'raw_material_id' => $m->id, 'reference_type' => 'opname', 'reference_id' => $op->id,
        ]);
        // Idempoten: approve ulang tidak menggandakan.
        $op->fresh()->applyApproval();
        $this->assertSame(1, \App\Models\IngredientMovement::where('reference_type', 'opname')->where('reference_id', $op->id)->count());
    }

    public function test_writeoff_butuh_approve_dan_harga_dari_server(): void
    {
        $owner = $this->owner();
        $this->actingAs($owner);
        $o = Outlet::create(['name' => 'Pusat', 'code' => 'PS', 'active' => true]);
        $p = Product::create(['name' => 'Susu', 'selling_price' => 15000, 'cost_price' => 10000, 'current_stock' => 20, 'active' => true]);

        $this->post('/app/supply/writeoffs', [
            'product_id' => $p->id, 'outlet_id' => $o->id,
            'quantity' => 2, 'unit_cost' => 1, 'reason' => 'expired', // unit_cost diabaikan server
        ])->assertRedirect('/app/stock-opnames');

        $wo = WriteOff::firstOrFail();
        $this->assertSame('pending', $wo->status);
        $this->assertSame(20000.0, (float) $wo->total_loss); // 2 × cost server 10000, bukan 1
        $this->assertSame(20, $p->fresh()->current_stock);
    }

    public function test_reservasi_meja_sama_ditolak_dan_status_terkunci(): void
    {
        $owner = $this->owner();
        $this->actingAs($owner);
        $o = Outlet::create(['name' => 'Resto', 'code' => 'RV', 'active' => true]);
        $t = DiningTable::create(['outlet_id' => $o->id, 'name' => 'A1', 'code' => 'A1', 'capacity' => 4, 'active' => true]);

        $this->post('/app/resto/reservations', [
            'customer_name' => 'Budi', 'customer_phone' => '0811',
            'reservation_date' => today()->toDateString(), 'time_slot' => '19:00',
            'guest_count' => 2, 'dining_table_id' => $t->id,
        ])->assertRedirect();

        // Double-booking meja sama di jam berdekatan → ditolak.
        $this->post('/app/resto/reservations', [
            'customer_name' => 'Siti', 'customer_phone' => '0812',
            'reservation_date' => today()->toDateString(), 'time_slot' => '19:30',
            'guest_count' => 2, 'dining_table_id' => $t->id,
        ])->assertSessionHasErrors('dining_table_id');

        $rsv = Reservation::firstOrFail();
        // booked → completed langsung tidak diizinkan (harus via seated).
        $this->post("/app/resto/reservations/{$rsv->id}/status", ['status' => 'completed'])
            ->assertSessionHasErrors('status');
        $this->assertSame('booked', $rsv->fresh()->status);
    }
}
