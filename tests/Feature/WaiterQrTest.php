<?php

namespace Tests\Feature;

use App\Models\DiningArea;
use App\Models\DiningTable;
use App\Models\Outlet;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WaiterQrTest extends TestCase
{
    use RefreshDatabase;

    private function owner(): array
    {
        $user = User::create(['name' => 'Owner', 'email' => 'owner@w.test', 'password' => 'password', 'role' => 'owner', 'active' => true]);
        $outlet = Outlet::create(['name' => 'Outlet', 'code' => 'W1', 'active' => true]);
        $user->outlets()->attach($outlet->id);

        return [$user, $outlet];
    }

    public function test_waiter_membuka_sesi_menambah_item(): void
    {
        [$user, $outlet] = $this->owner();
        $this->actingAs($user);
        $area = DiningArea::create(['outlet_id' => $outlet->id, 'name' => 'Indoor', 'area_type' => 'indoor']);
        $table = DiningTable::create(['outlet_id' => $outlet->id, 'dining_area_id' => $area->id, 'name' => 'M1', 'code' => 'M1']);
        $product = Product::create(['name' => 'Teh', 'slug' => 'teh-'.uniqid(), 'sku' => 'SKU'.uniqid(), 'barcode' => '890'.random_int(1000000000, 9999999999), 'selling_price' => 5000, 'current_stock' => 50, 'active' => true, 'outlet_id' => $outlet->id, 'is_menu_item' => true]);

        $this->get('/app/waiter')->assertOk();

        $this->post('/app/resto/sessions/open', ['dining_table_id' => $table->id])->assertRedirect();
        $session = \App\Models\TableSession::where('dining_table_id', $table->id)->first();
        $this->assertNotNull($session);

        $this->get('/app/resto/waiter/sessions/'.$session->id)->assertOk();

        $res = $this->post('/app/resto/waiter/sessions/'.$session->id.'/items', [
            'product_id' => $product->id, 'quantity' => 2, 'item_notes' => 'Hangat',
        ]);
        $res->assertRedirect();
        $order = \App\Models\Order::where('table_session_id', $session->id)->first();
        $this->assertNotNull($order);
        $this->assertEquals('waiter', $order->order_channel);
        $this->assertEquals('pending', $order->payment_status);
        $this->assertEquals('Hangat', $order->orderItems->first()->item_notes);
        $this->assertDatabaseHas('kitchen_tickets', ['order_id' => $order->id]);
    }

    public function test_qr_publik_tanpa_login(): void
    {
        $outlet = Outlet::create(['name' => 'Outlet QR', 'code' => 'QR1', 'active' => true]);
        $staff = User::factory()->create(['role' => 'kasir']);
        $staff->outlets()->attach($outlet->id);
        $area = DiningArea::create(['outlet_id' => $outlet->id, 'name' => 'Indoor', 'area_type' => 'indoor']);
        DiningTable::create(['outlet_id' => $outlet->id, 'dining_area_id' => $area->id, 'name' => 'M1', 'code' => 'M1']);
        $product = Product::create(['name' => 'Kopi', 'slug' => 'kopi-'.uniqid(), 'sku' => 'SKU'.uniqid(), 'barcode' => '889'.random_int(1000000000, 9999999999), 'selling_price' => 8000, 'current_stock' => 50, 'active' => true, 'outlet_id' => $outlet->id, 'is_menu_item' => true]);

        // Menu publik bisa diakses tanpa login.
        $this->get('/qr/QR1')->assertOk();
        $this->get('/qr/QR1/M1')->assertOk();
        $this->get('/qr/NOPE')->assertNotFound();

        // Order QR tanpa login: pending, tiket dapur terbentuk.
        $res = $this->postJson('/qr/QR1/order', [
            'customer_name' => 'Tamu', 'table_code' => 'M1',
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ]);
        $res->assertStatus(201);
        $order = \App\Models\Order::where('order_number', $res->json('order_number'))->first();
        $this->assertNotNull($order);
        $this->assertEquals('qr', $order->order_channel);
        $this->assertEquals('pending', $order->payment_status);
        $this->assertDatabaseHas('kitchen_tickets', ['order_id' => $order->id]);

        $successUrl = \Illuminate\Support\Facades\URL::temporarySignedRoute(
            'qr.success', now()->addHour(), ['outlet' => 'QR1', 'order' => $order->id]
        );
        $this->get($successUrl)->assertOk();
    }
}
