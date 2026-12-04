<?php

namespace Tests\Feature;

use App\Models\DiningArea;
use App\Models\DiningTable;
use App\Models\Outlet;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RestaurantApiTest extends TestCase
{
    use RefreshDatabase;

    private function auth(): array
    {
        $user = User::factory()->create(['role' => 'kasir']);
        $outlet = Outlet::create(['name' => 'Outlet API', 'code' => 'API1', 'active' => true]);
        $user->outlets()->attach($outlet->id);

        return [$user, $outlet];
    }

    public function test_menu_tidak_bocor_lintas_outlet(): void
    {
        [$user, $outlet] = $this->auth();
        $other = Outlet::create(['name' => 'Lain', 'code' => 'LAIN', 'active' => true]);
        Product::create(['name' => 'Menu A', 'slug' => 'a-'.uniqid(), 'sku' => 'SKU'.uniqid(), 'barcode' => '894'.random_int(1000000000, 9999999999), 'selling_price' => 10000, 'current_stock' => 10, 'active' => true, 'outlet_id' => $outlet->id, 'is_menu_item' => true]);
        Product::create(['name' => 'Menu B', 'slug' => 'b-'.uniqid(), 'sku' => 'SKU'.uniqid(), 'barcode' => '893'.random_int(1000000000, 9999999999), 'selling_price' => 12000, 'current_stock' => 10, 'active' => true, 'outlet_id' => $other->id, 'is_menu_item' => true]);

        $res = $this->actingAs($user, 'api')->getJson('/api/v1/resto/menu?outlet_id='.$outlet->id);
        $res->assertOk();
        $names = collect($res->json('data'))->pluck('name')->all();
        $this->assertContains('Menu A', $names);
        $this->assertNotContains('Menu B', $names);

        // Outlet asing → 403.
        $this->actingAs($user, 'api')->getJson('/api/v1/resto/menu?outlet_id='.$other->id)->assertForbidden();
    }

    public function test_alur_meja_dan_dapur_via_api(): void
    {
        [$user, $outlet] = $this->auth();
        $area = DiningArea::create(['outlet_id' => $outlet->id, 'name' => 'Indoor', 'area_type' => 'indoor']);
        $table = DiningTable::create(['outlet_id' => $outlet->id, 'dining_area_id' => $area->id, 'name' => 'M1', 'code' => 'M1']);

        $open = $this->actingAs($user, 'api')->postJson('/api/v1/resto/sessions/open', ['outlet_id' => $outlet->id, 'dining_table_id' => $table->id, 'guest_count' => 2]);
        $open->assertCreated();
        $sessionId = $open->json('data.id');
        $this->assertNotEmpty($sessionId);

        // Sesi ganda ditolak.
        $this->actingAs($user, 'api')->postJson('/api/v1/resto/sessions/open', ['outlet_id' => $outlet->id, 'dining_table_id' => $table->id])->assertStatus(422);

        // Order dine-in via API dengan sesi meja.
        $pm = \App\Models\PaymentMethod::create(['name' => 'Tunai', 'code' => 'CASHAPI', 'active' => true]);
        $product = Product::create(['name' => 'Nasi Goreng', 'slug' => 'ng-'.uniqid(), 'sku' => 'SKU'.uniqid(), 'barcode' => '892'.random_int(1000000000, 9999999999), 'selling_price' => 18000, 'current_stock' => 50, 'active' => true, 'outlet_id' => $outlet->id, 'is_menu_item' => true]);

        $order = $this->actingAs($user, 'api')->postJson('/api/v1/orders', [
            'outlet_id' => $outlet->id,
            'order_channel' => 'dine_in',
            'table_session_id' => $sessionId,
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
            'payments' => [['payment_method_id' => $pm->id, 'amount' => 18000]],
        ]);
        $order->assertStatus(201);
        $this->assertEquals('dine_in', $order->json('data.order_channel'));

        // Tiket dapur terbentuk dan bisa dimajukan via API.
        $tickets = $this->actingAs($user, 'api')->getJson('/api/v1/resto/kitchen/tickets?outlet_id='.$outlet->id);
        $tickets->assertOk();
        $this->assertNotEmpty($tickets->json('data'));
        $ticketId = $tickets->json('data.0.id');

        $adv = $this->actingAs($user, 'api')->postJson("/api/v1/resto/kitchen/tickets/{$ticketId}/advance", ['to' => 'accepted']);
        $adv->assertOk();
        $this->assertEquals('accepted', $adv->json('data.status'));

        // Tutup sesi: order sudah completed → boleh.
        $close = $this->actingAs($user, 'api')->postJson("/api/v1/resto/sessions/{$sessionId}/close", ['outlet_id' => $outlet->id]);
        $close->assertOk();
    }

    public function test_duplikat_pembayaran_dicegah_idempotency(): void
    {
        [$user, $outlet] = $this->auth();
        $pm = \App\Models\PaymentMethod::create(['name' => 'Tunai', 'code' => 'CASHDUP', 'active' => true]);
        $product = Product::create(['name' => 'Es Teh', 'slug' => 'et-'.uniqid(), 'sku' => 'SKU'.uniqid(), 'barcode' => '891'.random_int(1000000000, 9999999999), 'selling_price' => 5000, 'current_stock' => 50, 'active' => true, 'outlet_id' => $outlet->id, 'is_menu_item' => true]);

        $payload = [
            'outlet_id' => $outlet->id, 'client_uuid' => 'dup-'.uniqid(),
            'order_channel' => 'takeaway',
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
            'payments' => [['payment_method_id' => $pm->id, 'amount' => 5000]],
        ];
        $first = $this->actingAs($user, 'api')->postJson('/api/v1/orders', $payload);
        $first->assertStatus(201);
        $second = $this->actingAs($user, 'api')->postJson('/api/v1/orders', $payload);
        $second->assertOk();
        $this->assertTrue((bool) $second->json('duplicate'));
        $this->assertEquals(49, (int) $product->fresh()->current_stock);
    }
}
