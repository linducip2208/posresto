<?php

namespace Tests\Feature;

use App\Models\DiningArea;
use App\Models\DiningTable;
use App\Models\Outlet;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WaiterCallTest extends TestCase
{
    use RefreshDatabase;

    public function test_qr_call_dan_penyelesaian(): void
    {
        $outlet = Outlet::create(['name' => 'QR', 'code' => 'QRC', 'active' => true]);
        $staff = User::factory()->create(['role' => 'kasir']);
        $staff->outlets()->attach($outlet->id);
        $area = DiningArea::create(['outlet_id' => $outlet->id, 'name' => 'In', 'area_type' => 'indoor']);
        DiningTable::create(['outlet_id' => $outlet->id, 'dining_area_id' => $area->id, 'name' => 'M1', 'code' => 'M1']);

        // QR call tanpa login.
        $res = $this->postJson('/qr/QRC/call', ['table_code' => 'M1', 'call_type' => 'waiter', 'customer_name' => 'Tamu']);
        $res->assertStatus(201);
        $this->assertDatabaseHas('waiter_calls', ['outlet_id' => $outlet->id, 'call_type' => 'waiter', 'status' => 'waiting']);

        // Anti-spam: panggilan sama dalam 10 menit tidak duplikat.
        $again = $this->postJson('/qr/QRC/call', ['table_code' => 'M1', 'call_type' => 'waiter']);
        $again->assertOk();
        $this->assertEquals(1, \App\Models\WaiterCall::count());

        // Request bill tipe lain tetap dibuat.
        $this->postJson('/qr/QRC/call', ['table_code' => 'M1', 'call_type' => 'bill'])->assertStatus(201);

        // Staff menyelesaikan dari floor plan.
        $owner = User::create(['name' => 'Owner', 'email' => 'o@c.test', 'password' => 'password', 'role' => 'owner', 'active' => true]);
        $owner->outlets()->attach($outlet->id);
        $this->actingAs($owner);
        $this->get('/app/floor-plan')->assertOk();
        $call = \App\Models\WaiterCall::first();
        $this->post("/app/resto/calls/{$call->id}", ['action' => 'ack'])->assertRedirect();
        $this->assertEquals('acknowledged', $call->fresh()->status);
        $this->post("/app/resto/calls/{$call->id}", ['action' => 'done'])->assertRedirect();
        $this->assertEquals('done', $call->fresh()->status);
    }
}
