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

class KitchenFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function makeOrder(): Order
    {
        $outlet = Outlet::create(['name' => 'Outlet KDS', 'code' => 'KDS1', 'active' => true]);
        $user = User::factory()->create(['role' => 'kasir']);
        $user->outlets()->attach($outlet->id);

        $grill = KitchenStation::create(['outlet_id' => $outlet->id, 'name' => 'Grill', 'code' => 'GRILL']);
        $bar = KitchenStation::create(['outlet_id' => $outlet->id, 'name' => 'Bar', 'code' => 'BAR']);

        $burger = Product::create(['name' => 'Burger', 'slug' => 'burger-'.uniqid(), 'sku' => 'SKU'.uniqid(), 'barcode' => '899'.random_int(1000000000, 9999999999), 'selling_price' => 25000, 'current_stock' => 50, 'active' => true, 'outlet_id' => $outlet->id]);
        $kopi = Product::create(['name' => 'Kopi Susu', 'slug' => 'kopi-'.uniqid(), 'sku' => 'SKU'.uniqid(), 'barcode' => '898'.random_int(1000000000, 9999999999), 'selling_price' => 15000, 'current_stock' => 50, 'active' => true, 'outlet_id' => $outlet->id]);

        MenuItemStation::create(['product_id' => $burger->id, 'kitchen_station_id' => $grill->id]);
        MenuItemStation::create(['product_id' => $kopi->id, 'kitchen_station_id' => $bar->id]);

        $order = Order::create(['order_number' => 'ORD-KDS-1', 'outlet_id' => $outlet->id, 'user_id' => $user->id, 'subtotal' => 40000, 'total_amount' => 40000, 'payment_status' => 'pending', 'order_status' => 'processing']);
        OrderItem::create(['order_id' => $order->id, 'product_id' => $burger->id, 'quantity' => 1, 'unit_price' => 25000, 'subtotal' => 25000]);
        OrderItem::create(['order_id' => $order->id, 'product_id' => $kopi->id, 'quantity' => 1, 'unit_price' => 15000, 'subtotal' => 15000]);

        return $order->fresh();
    }

    public function test_routing_multi_stasiun(): void
    {
        $order = $this->makeOrder();
        $tickets = KitchenService::routeOrder($order);

        $this->assertCount(2, $tickets);
        $codes = collect($tickets)->map(fn ($t) => $t->station->code)->sort()->values()->all();
        $this->assertEquals(['BAR', 'GRILL'], $codes);
    }

    public function test_flow_tiket_dan_recall(): void
    {
        $order = $this->makeOrder();
        [$ticket] = [KitchenService::routeOrder($order)[0]];
        $user = $order->user;

        KitchenService::advanceTicket($ticket, 'accepted', $user->id);
        KitchenService::advanceTicket($ticket->fresh(), 'preparing', $user->id);
        KitchenService::advanceTicket($ticket->fresh(), 'ready', $user->id);
        KitchenService::advanceTicket($ticket->fresh(), 'served', $user->id);
        $this->assertEquals('served', $ticket->fresh()->status);

        KitchenService::recallTicket($ticket->fresh(), $user->id, 'Komplain pelanggan');
        $this->assertEquals('preparing', $ticket->fresh()->status);
    }

    public function test_routing_idempotent(): void
    {
        $order = $this->makeOrder();
        KitchenService::routeOrder($order);
        $again = KitchenService::routeOrder($order);
        $this->assertCount(2, $again);
    }
}
