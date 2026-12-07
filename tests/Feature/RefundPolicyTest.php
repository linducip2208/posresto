<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Outlet;
use App\Models\Permission;
use App\Models\Product;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RefundPolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_kasir_dengan_izin_bisa_refund_api(): void
    {
        $outlet = Outlet::create(['name' => 'O', 'code' => 'RF', 'active' => true]);
        $perm = Permission::create(['name' => 'Hapus Transaksi', 'slug' => 'delete-transaksi', 'group' => 'transaksi']);
        $role = Role::create(['name' => 'kasir_refund', 'slug' => 'kasir_refund']);
        $role->permissions()->attach($perm->id);
        $user = User::factory()->create(['role' => 'kasir']);
        $user->outlets()->attach($outlet->id);
        $user->roles()->attach($role->id);
        $pm = \App\Models\PaymentMethod::create(['name' => 'Tunai', 'code' => 'RF1', 'active' => true]);
        $product = Product::create(['name' => 'Nasi', 'slug' => 'n-'.uniqid(), 'sku' => 'SKU'.uniqid(), 'barcode' => '839'.random_int(1000000000, 9999999999), 'selling_price' => 20000, 'current_stock' => 50, 'active' => true, 'outlet_id' => $outlet->id]);

        $order = app(\App\Services\CheckoutService::class)->checkout([
            'outlet_id' => $outlet->id,
            'items' => [['product_id' => $product->id, 'quantity' => 2]],
            'payments' => [['payment_method_id' => $pm->id, 'amount' => 40000]],
        ], $user->id);

        // Tanpa izin → 403.
        $plain = User::factory()->create(['role' => 'kasir']);
        $plain->outlets()->attach($outlet->id);
        $this->actingAs($plain, 'api')->postJson("/api/v1/orders/{$order->id}/refund", [
            'items' => [['order_item_id' => $order->orderItems->first()->id, 'quantity' => 1]],
        ])->assertForbidden();

        // Dengan izin delete-transaksi → 201.
        $res = $this->actingAs($user, 'api')->postJson("/api/v1/orders/{$order->id}/refund", [
            'items' => [['order_item_id' => $order->orderItems->first()->id, 'quantity' => 1]],
        ]);
        $res->assertStatus(201);
    }
}
