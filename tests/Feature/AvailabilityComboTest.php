<?php

namespace Tests\Feature;

use App\Models\MenuCombo;
use App\Models\Outlet;
use App\Models\Product;
use App\Models\User;
use App\Services\CheckoutService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AvailabilityComboTest extends TestCase
{
    use RefreshDatabase;

    private function ctx(): array
    {
        $owner = User::create(['name' => 'Owner', 'email' => 'owner@a.test', 'password' => 'password', 'role' => 'owner', 'active' => true]);
        $outlet = Outlet::create(['name' => 'O', 'code' => 'AV', 'active' => true]);
        $owner->outlets()->attach($outlet->id);
        $pm = \App\Models\PaymentMethod::create(['name' => 'Tunai', 'code' => 'CA', 'active' => true]);

        return [$owner, $outlet, $pm];
    }

    public function test_menu_habis_ditolak_checkout(): void
    {
        [$owner, $outlet, $pm] = $this->ctx();
        $p = Product::create(['name' => 'Habis', 'slug' => 'h-'.uniqid(), 'sku' => 'SKU'.uniqid(), 'barcode' => '859'.random_int(1000000000, 9999999999), 'selling_price' => 10000, 'current_stock' => 50, 'active' => true, 'outlet_id' => $outlet->id, 'is_menu_item' => true, 'is_sold_out' => true]);

        $this->expectException(\Illuminate\Validation\ValidationException::class);
        app(CheckoutService::class)->checkout([
            'outlet_id' => $outlet->id,
            'items' => [['product_id' => $p->id, 'quantity' => 1]],
            'payments' => [['payment_method_id' => $pm->id, 'amount' => 10000]],
        ], $owner->id);
    }

    public function test_jadwal_blokir_ditolak_checkout(): void
    {
        [$owner, $outlet, $pm] = $this->ctx();
        $p = Product::create(['name' => 'Pagi', 'slug' => 'p-'.uniqid(), 'sku' => 'SKU'.uniqid(), 'barcode' => '858'.random_int(1000000000, 9999999999), 'selling_price' => 10000, 'current_stock' => 50, 'active' => true, 'outlet_id' => $outlet->id, 'is_menu_item' => true]);
        \App\Models\MenuAvailability::create(['product_id' => $p->id, 'outlet_id' => $outlet->id, 'available' => false, 'sold_out' => false]);

        $this->expectException(\Illuminate\Validation\ValidationException::class);
        app(CheckoutService::class)->checkout([
            'outlet_id' => $outlet->id,
            'items' => [['product_id' => $p->id, 'quantity' => 1]],
            'payments' => [['payment_method_id' => $pm->id, 'amount' => 10000]],
        ], $owner->id);
    }

    public function test_kombo_terjual_sebagai_produk(): void
    {
        [$owner, $outlet, $pm] = $this->ctx();
        $this->actingAs($owner);
        $p = Product::create(['name' => 'Ayam', 'slug' => 'a-'.uniqid(), 'sku' => 'SKU'.uniqid(), 'barcode' => '857'.random_int(1000000000, 9999999999), 'selling_price' => 20000, 'current_stock' => 50, 'active' => true, 'outlet_id' => $outlet->id]);

        $this->post('/app/resto/combos', ['name' => 'Paket A', 'combo_price' => 25000])->assertRedirect();
        $combo = MenuCombo::where('name', 'Paket A')->first();
        $this->assertNotNull($combo->product_id);
        $this->post('/app/resto/combos/items', ['menu_combo_id' => $combo->id, 'product_id' => $p->id])->assertRedirect();

        $order = app(CheckoutService::class)->checkout([
            'outlet_id' => $outlet->id, 'order_channel' => 'dine_in',
            'items' => [['product_id' => $combo->product_id, 'quantity' => 1]],
            'payments' => [['payment_method_id' => $pm->id, 'amount' => 25000]],
        ], $owner->id);
        $this->assertEquals(25000, (float) $order->total_amount);
        $this->assertTrue((bool) $order->orderItems->first()->product->is_combo);
    }
}
