<?php

namespace Tests\Feature;

use App\Models\KitchenStation;
use App\Models\MenuItemStation;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Outlet;
use App\Models\Product;
use App\Models\User;
use App\Services\KitchenService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Ping KDS: hitungan tiket aktif/siap + id terbaru, scope outlet.
 */
class KdsPingTest extends TestCase
{
    use RefreshDatabase;

    public function test_ping_mengembalikan_hitungan_dan_berubah_saat_tiket_baru(): void
    {
        $owner = User::create(['name' => 'Owner', 'email' => 'owner@kds.test', 'password' => 'password', 'role' => 'owner', 'active' => true]);
        $this->actingAs($owner);
        $outlet = Outlet::create(['name' => 'Resto', 'code' => 'KDS', 'active' => true]);
        $station = KitchenStation::create(['outlet_id' => $outlet->id, 'name' => 'Dapur', 'code' => 'DPR']);
        $product = Product::create([
            'name' => 'Ayam', 'slug' => 'ayam-' . uniqid(), 'sku' => 'SKU' . uniqid(),
            'barcode' => '8' . random_int(1000000000, 9999999999),
            'selling_price' => 20000, 'current_stock' => 50, 'active' => true, 'outlet_id' => $outlet->id,
        ]);
        MenuItemStation::create(['product_id' => $product->id, 'kitchen_station_id' => $station->id]);

        $before = $this->getJson('/app/resto/kitchen/ping')->assertOk()->json();
        $this->assertSame(0, $before['active']);
        $this->assertSame(0, $before['ready']);

        $order = Order::create([
            'order_number' => 'ORD-KDS-P', 'outlet_id' => $outlet->id, 'user_id' => $owner->id,
            'subtotal' => 20000, 'total_amount' => 20000, 'payment_status' => 'pending', 'order_status' => 'processing',
        ]);
        OrderItem::create(['order_id' => $order->id, 'product_id' => $product->id, 'quantity' => 1, 'unit_price' => 20000, 'subtotal' => 20000]);
        KitchenService::routeOrder($order->fresh());

        $after = $this->getJson('/app/resto/kitchen/ping')->assertOk()->json();
        $this->assertSame(1, $after['active']);
        $this->assertNotNull($after['newest_id']);
        $this->assertGreaterThan((int) ($before['newest_id'] ?? 0), (int) $after['newest_id']);

        // Filter stasiun lain → tidak terlihat.
        $other = KitchenStation::create(['outlet_id' => $outlet->id, 'name' => 'Bar', 'code' => 'BAR']);
        $filtered = $this->getJson('/app/resto/kitchen/ping?station_id=' . $other->id)->assertOk()->json();
        $this->assertSame(0, $filtered['active']);

        // Tiket ready berpindah bucket.
        $ticket = \App\Models\KitchenTicket::latest('id')->firstOrFail();
        KitchenService::advanceTicket($ticket, 'accepted', $owner->id);
        KitchenService::advanceTicket($ticket->fresh(), 'preparing', $owner->id);
        KitchenService::advanceTicket($ticket->fresh(), 'ready', $owner->id);
        $ready = $this->getJson('/app/resto/kitchen/ping')->assertOk()->json();
        $this->assertSame(0, $ready['active']);
        $this->assertSame(1, $ready['ready']);
    }

    public function test_ping_butuh_login(): void
    {
        // Middleware web auth: tamu diarahkan ke login.
        $this->getJson('/app/resto/kitchen/ping')->assertRedirect('/login');
    }
}
