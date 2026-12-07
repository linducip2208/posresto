<?php

namespace Tests\Feature;

use App\Models\Outlet;
use App\Models\Product;
use App\Models\User;
use App\Services\CheckoutService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CancelItemTest extends TestCase
{
    use RefreshDatabase;

    private function ctx(): array
    {
        $owner = User::create(['name' => 'Owner', 'email' => 'owner@ci.test', 'password' => 'password', 'role' => 'owner', 'active' => true]);
        $outlet = Outlet::create(['name' => 'O', 'code' => 'CI', 'active' => true]);
        $owner->outlets()->attach($outlet->id);
        $pm = \App\Models\PaymentMethod::create(['name' => 'Tunai', 'code' => 'CI1', 'active' => true]);

        return [$owner, $outlet, $pm];
    }

    public function test_batal_item_pending_kembalikan_stok(): void
    {
        [$owner, $outlet, $pm] = $this->ctx();
        $p = Product::create(['name' => 'Nasi', 'slug' => 'n-'.uniqid(), 'sku' => 'SKU'.uniqid(), 'barcode' => '849'.random_int(1000000000, 9999999999), 'selling_price' => 20000, 'current_stock' => 50, 'active' => true, 'outlet_id' => $outlet->id]);

        // Order pending (tanpa bayar, mis. waiter/QR).
        $order = app(CheckoutService::class)->checkout([
            'outlet_id' => $outlet->id, 'order_channel' => 'waiter',
            'items' => [
                ['product_id' => $p->id, 'quantity' => 1],
                ['product_id' => $p->id, 'quantity' => 1, 'item_notes' => 'hangat'],
            ],
            'payments' => [],
        ], $owner->id);
        $this->assertEquals(48, (int) $p->fresh()->current_stock);
        $itemId = $order->orderItems()->where('item_notes', 'hangat')->first()->id;

        $this->actingAs($owner);
        $this->delete("/app/resto/order-items/{$itemId}", ['reason' => 'salah catat'])->assertRedirect();
        $this->assertEquals(49, (int) $p->fresh()->current_stock);
        // Soft-delete: baris dilindungi untuk KDS/audit, bukan hilang fisik.
        $this->assertSoftDeleted('order_items', ['id' => $itemId]);
        $this->assertDatabaseHas('stock_movements', ['reference_type' => 'order_item_cancel', 'reference_id' => $order->id]);
    }

    public function test_batal_item_order_completed_ditolak(): void
    {
        [$owner, $outlet, $pm] = $this->ctx();
        $this->actingAs($owner, 'api');
        $p = Product::create(['name' => 'Teh', 'slug' => 't-'.uniqid(), 'sku' => 'SKU'.uniqid(), 'barcode' => '848'.random_int(1000000000, 9999999999), 'selling_price' => 5000, 'current_stock' => 50, 'active' => true, 'outlet_id' => $outlet->id]);
        $order = app(CheckoutService::class)->checkout([
            'outlet_id' => $outlet->id,
            'items' => [['product_id' => $p->id, 'quantity' => 1]],
            'payments' => [['payment_method_id' => $pm->id, 'amount' => 5000]],
        ], $owner->id);
        $itemId = $order->orderItems->first()->id;

        $this->deleteJson("/api/v1/resto/order-items/{$itemId}")->assertStatus(422);
    }
}
