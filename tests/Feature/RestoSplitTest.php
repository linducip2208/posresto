<?php

namespace Tests\Feature;

use App\Models\DiningArea;
use App\Models\DiningTable;
use App\Models\Order;
use App\Models\Outlet;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\TableSession;
use App\Models\User;
use App\Services\CheckoutService;
use App\Services\TableService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RestoSplitTest extends TestCase
{
    use RefreshDatabase;

    public function test_split_mewarisi_meja_dan_service_charge(): void
    {
        $outlet = Outlet::create(['name' => 'O', 'code' => 'RS', 'active' => true]);
        $user = User::factory()->create(['role' => 'kasir']);
        $user->outlets()->attach($outlet->id);
        $pm = PaymentMethod::create(['name' => 'Tunai', 'code' => 'C1', 'active' => true]);
        $product = Product::create(['name' => 'Nasi', 'slug' => 'nasi-'.uniqid(), 'sku' => 'SKU'.uniqid(), 'barcode' => '880'.random_int(1000000000, 9999999999), 'selling_price' => 20000, 'current_stock' => 50, 'active' => true, 'outlet_id' => $outlet->id]);
        $area = DiningArea::create(['outlet_id' => $outlet->id, 'name' => 'In', 'area_type' => 'indoor']);
        $table = DiningTable::create(['outlet_id' => $outlet->id, 'dining_area_id' => $area->id, 'name' => 'M1', 'code' => 'M1']);
        $session = TableService::openSession($table, [], $user->id);

        // Service charge kini dari setting server (bukan payload kasir).
        \App\Models\SystemSetting::setValue('service_charge_percent', '10');

        $order = app(CheckoutService::class)->checkout([
            'outlet_id' => $outlet->id, 'order_channel' => 'dine_in',
            'dining_table_id' => $table->id, 'table_session_id' => $session->id,
            'items' => [['product_id' => $product->id, 'quantity' => 2]],
            'payments' => [['payment_method_id' => $pm->id, 'amount' => 44000]],
        ], $user->id);

        $this->assertEquals(4000, (float) $order->service_charge_amount);
        $this->assertEquals(44000, (float) $order->total_amount);

        $child = app(CheckoutService::class)->splitBill($order, [
            ['order_item_id' => $order->orderItems->first()->id, 'quantity' => 1],
        ], $user->id);

        $child = $child->fresh();
        $parent = $order->fresh();
        // Anak mewarisi channel + meja + sesi; service 10% dari 20000 = 2000.
        $this->assertEquals('dine_in', $child->order_channel);
        $this->assertEquals($table->id, (int) $child->dining_table_id);
        $this->assertEquals($session->id, (int) $child->table_session_id);
        $this->assertEquals(2000, (float) $child->service_charge_amount);
        $this->assertEquals(22000, (float) $child->total_amount);
        // Induk berkurang seimbang: 2000 service + total 22000.
        $this->assertEquals(2000, (float) $parent->service_charge_amount);
        $this->assertEquals(22000, (float) $parent->total_amount);
        // Snapshot ikut ke anak.
        $this->assertEquals('Nasi', $child->orderItems->first()->product_name_snapshot);
    }

    public function test_batal_order_membatalkan_tiket_dapur_terbuka(): void
    {
        $outlet = Outlet::create(['name' => 'O2', 'code' => 'RS2', 'active' => true]);
        $user = User::factory()->create(['role' => 'kasir']);
        $user->outlets()->attach($outlet->id);
        $pm = PaymentMethod::create(['name' => 'Tunai', 'code' => 'C2', 'active' => true]);
        $product = Product::create(['name' => 'Mie', 'slug' => 'mie-'.uniqid(), 'sku' => 'SKU'.uniqid(), 'barcode' => '881'.random_int(1000000000, 9999999999), 'selling_price' => 15000, 'current_stock' => 50, 'active' => true, 'outlet_id' => $outlet->id]);

        $order = app(CheckoutService::class)->checkout([
            'outlet_id' => $outlet->id, 'order_channel' => 'dine_in',
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
            'payments' => [['payment_method_id' => $pm->id, 'amount' => 15000]],
        ], $user->id);
        $this->assertDatabaseHas('kitchen_tickets', ['order_id' => $order->id, 'status' => 'new']);

        $order->update(['order_status' => 'cancelled']);
        $this->assertDatabaseHas('kitchen_tickets', ['order_id' => $order->id, 'status' => 'cancelled']);
    }

    public function test_meja_lintas_outlet_ditolak(): void
    {
        $a = Outlet::create(['name' => 'A', 'code' => 'RA', 'active' => true]);
        $b = Outlet::create(['name' => 'B', 'code' => 'RB', 'active' => true]);
        $user = User::factory()->create(['role' => 'kasir']);
        $user->outlets()->attach([$a->id, $b->id]);
        $pm = PaymentMethod::create(['name' => 'Tunai', 'code' => 'C3', 'active' => true]);
        $area = DiningArea::create(['outlet_id' => $b->id, 'name' => 'In', 'area_type' => 'indoor']);
        $tableB = DiningTable::create(['outlet_id' => $b->id, 'dining_area_id' => $area->id, 'name' => 'M1', 'code' => 'MB1']);
        $product = Product::create(['name' => 'Teh', 'slug' => 'teh-'.uniqid(), 'sku' => 'SKU'.uniqid(), 'barcode' => '882'.random_int(1000000000, 9999999999), 'selling_price' => 5000, 'current_stock' => 50, 'active' => true, 'outlet_id' => $a->id]);

        $this->expectException(\Illuminate\Validation\ValidationException::class);
        app(CheckoutService::class)->checkout([
            'outlet_id' => $a->id, 'order_channel' => 'dine_in',
            'dining_table_id' => $tableB->id,
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
            'payments' => [['payment_method_id' => $pm->id, 'amount' => 5000]],
        ], $user->id);
    }
}
