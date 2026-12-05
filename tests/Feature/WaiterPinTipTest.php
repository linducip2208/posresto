<?php

namespace Tests\Feature;

use App\Models\DiningArea;
use App\Models\DiningTable;
use App\Models\Outlet;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WaiterPinTipTest extends TestCase
{
    use RefreshDatabase;

    private function ctx(): array
    {
        $owner = User::create(['name' => 'Owner', 'email' => 'owner@p.test', 'password' => 'password', 'role' => 'owner', 'active' => true]);
        $waiter = User::factory()->create(['role' => 'waiter']);
        $outlet = Outlet::create(['name' => 'Outlet', 'code' => 'P1', 'active' => true]);
        $owner->outlets()->attach($outlet->id);
        $waiter->outlets()->attach($outlet->id);

        return [$owner, $waiter, $outlet];
    }

    public function test_pin_mengunci_dan_membuka_waiter(): void
    {
        [$owner, $waiter, $outlet] = $this->ctx();
        $area = DiningArea::create(['outlet_id' => $outlet->id, 'name' => 'In', 'area_type' => 'indoor']);
        $table = DiningTable::create(['outlet_id' => $outlet->id, 'dining_area_id' => $area->id, 'name' => 'M1', 'code' => 'M1']);
        $product = Product::create(['name' => 'Teh', 'slug' => 'teh-'.uniqid(), 'sku' => 'SKU'.uniqid(), 'barcode' => '860'.random_int(1000000000, 9999999999), 'selling_price' => 5000, 'current_stock' => 50, 'active' => true, 'outlet_id' => $outlet->id, 'is_menu_item' => true]);

        // Hanya view-sistem (owner) boleh set PIN.
        $this->actingAs($waiter)->post('/app/resto/waiter/pin/set', ['outlet_id' => $outlet->id, 'pin' => '1234'])->assertForbidden();
        $this->actingAs($owner)->post('/app/resto/waiter/pin/set', ['outlet_id' => $outlet->id, 'pin' => '1234'])->assertRedirect();
        $this->assertNotNull(\App\Models\SystemSetting::getValue('waiter_pin_hash', null, $outlet->id));

        // Waiter: buka sesi tanpa PIN ditolak.
        $this->actingAs($waiter);
        $this->post('/app/resto/sessions/open', ['dining_table_id' => $table->id, 'via' => 'waiter'])->assertSessionHasErrors('waiter_pin');
        $this->assertDatabaseMissing('table_sessions', ['dining_table_id' => $table->id]);

        // Dengan PIN benar: terbuka + sesi dibuat.
        $this->post('/app/resto/sessions/open', ['dining_table_id' => $table->id, 'via' => 'waiter', 'waiter_pin' => '1234'])->assertRedirect();
        $session = \App\Models\TableSession::where('dining_table_id', $table->id)->first();
        $this->assertNotNull($session);

        // Tambah item (sudah unlock via sesi yang sama).
        $this->post('/app/resto/waiter/sessions/'.$session->id.'/items', ['product_id' => $product->id, 'quantity' => 1])->assertRedirect();
        $this->assertDatabaseHas('orders', ['table_session_id' => $session->id, 'order_channel' => 'waiter']);

        // Nonaktifkan PIN.
        $this->actingAs($owner)->post('/app/resto/waiter/pin/set', ['outlet_id' => $outlet->id])->assertRedirect();
        $this->assertNull(\App\Models\SystemSetting::getValue('waiter_pin_hash', null, $outlet->id));
    }

    public function test_distribusi_tip_tercatat(): void
    {
        [$owner, $waiter, $outlet] = $this->ctx();
        $this->actingAs($owner);
        $this->get('/app/resto-reports')->assertOk();
        $this->post('/app/resto/tips/distribute', [
            'outlet_id' => $outlet->id, 'user_id' => $waiter->id, 'amount' => 25000,
        ])->assertRedirect();
        $this->assertDatabaseHas('tip_distributions', ['outlet_id' => $outlet->id, 'user_id' => $waiter->id, 'amount' => 25000]);
        $this->get('/app/resto-reports')->assertOk();
    }
}
