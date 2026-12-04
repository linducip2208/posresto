<?php

namespace Tests\Feature;

use App\Models\Outlet;
use App\Models\RawMaterial;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BatchWasteTest extends TestCase
{
    use RefreshDatabase;

    private function owner(): array
    {
        $user = User::create(['name' => 'Owner', 'email' => 'owner@b.test', 'password' => 'password', 'role' => 'owner', 'active' => true]);
        $outlet = Outlet::create(['name' => 'Outlet', 'code' => 'B1', 'active' => true]);
        $user->outlets()->attach($outlet->id);

        return [$user, $outlet];
    }

    public function test_terima_batch_menambah_stok(): void
    {
        [$user, $outlet] = $this->owner();
        $this->actingAs($user);
        $unit = Unit::create(['name' => 'Gram', 'code' => 'GB']);
        $rm = RawMaterial::create(['outlet_id' => $outlet->id, 'unit_id' => $unit->id, 'name' => 'Beras', 'code' => 'BERAS', 'cost_per_unit' => 20, 'current_stock' => 100, 'active' => true]);

        $this->get('/app/ingredient-batches')->assertOk();

        $res = $this->post('/app/resto/batches', [
            'raw_material_id' => $rm->id, 'quantity' => 500, 'unit_cost' => 20,
            'expiry_date' => today()->addMonth()->toDateString(),
        ]);
        $res->assertRedirect();
        $this->assertEquals(600, (float) $rm->fresh()->current_stock);
        $this->assertDatabaseHas('ingredient_batches', ['raw_material_id' => $rm->id, 'quantity_remaining' => 500]);
        $this->assertDatabaseHas('ingredient_movements', ['raw_material_id' => $rm->id, 'type' => 'purchase']);
    }

    public function test_waste_mengurangi_stok_dan_ledger(): void
    {
        [$user, $outlet] = $this->owner();
        $this->actingAs($user);
        $unit = Unit::create(['name' => 'Gram', 'code' => 'GW']);
        $rm = RawMaterial::create(['outlet_id' => $outlet->id, 'unit_id' => $unit->id, 'name' => 'Ayam', 'code' => 'AYM', 'cost_per_unit' => 100, 'current_stock' => 1000, 'active' => true]);

        $this->get('/app/food-wastage')->assertOk();

        $res = $this->post('/app/resto/wastage', [
            'raw_material_id' => $rm->id, 'quantity' => 100,
            'waste_date' => today()->toDateString(), 'reason' => 'spoiled',
        ]);
        $res->assertRedirect();
        $this->assertEquals(900, (float) $rm->fresh()->current_stock);
        $this->assertDatabaseHas('food_wastages', ['reason' => 'spoiled', 'total_cost' => 10000]);
        $this->assertDatabaseHas('ingredient_movements', ['reference_type' => 'waste']);
    }

    public function test_flag_delayed_command(): void
    {
        [$user, $outlet] = $this->owner();
        $station = \App\Models\KitchenStation::create(['outlet_id' => $outlet->id, 'name' => 'Dapur', 'code' => 'D']);
        $order = \App\Models\Order::create(['order_number' => 'DL', 'outlet_id' => $outlet->id, 'user_id' => $user->id, 'subtotal' => 0, 'total_amount' => 0, 'payment_status' => 'pending', 'order_status' => 'processing']);
        $ticket = \App\Models\KitchenTicket::create(['ticket_number' => 'T1', 'order_id' => $order->id, 'outlet_id' => $outlet->id, 'kitchen_station_id' => $station->id, 'status' => 'preparing']);
        \App\Models\KitchenTicket::where('id', $ticket->id)->update(['created_at' => now()->subMinutes(30)]);
        $this->artisan('kds:flag-delayed', ['--sla' => 15])->assertSuccessful();
        $this->assertTrue((bool) $ticket->fresh()->is_delayed);
    }

    public function test_laporan_resto_merender(): void
    {
        [$user] = $this->owner();
        $this->actingAs($user)->get('/app/resto-reports')->assertOk();
    }
}
