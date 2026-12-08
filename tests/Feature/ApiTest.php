<?php

namespace Tests\Feature;

use App\Models\Outlet;
use App\Models\Order;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_returns_token_and_user(): void
    {
        $user = User::factory()->create(['role' => 'kasir']);

        $response = $this->postJson('/api/v1/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertStatus(200);
        $response->assertJsonStructure(['token', 'user']);
        $response->assertJsonPath('user.email', $user->email);
        $response->assertJsonPath('user.role', 'kasir');
    }

    public function test_authenticated_products_endpoint_returns_data_array(): void
    {
        $user = User::factory()->create(['role' => 'kasir']);
        $outlet = Outlet::factory()->create(['active' => true]);
        $user->outlets()->attach($outlet);

        Product::factory()->create([
            'active' => true,
            'name' => 'Test Product',
            'outlet_id' => $outlet->id,
        ]);

        $response = $this->actingAs($user, 'api')
            ->getJson('/api/v1/products');

        $response->assertStatus(200);
        $response->assertJsonStructure(['data', 'meta']);
        $response->assertJsonCount(1, 'data');
    }

    public function test_authenticated_payment_methods_returns_data(): void
    {
        $user = User::factory()->create(['role' => 'kasir']);

        PaymentMethod::factory()->create(['active' => true, 'name' => 'Cash']);

        $response = $this->actingAs($user, 'api')
            ->getJson('/api/v1/payment-methods');

        $response->assertStatus(200);
        $response->assertJsonStructure(['data']);
    }

    public function test_mobile_tables_endpoint_returns_flat_list(): void
    {
        $user = User::factory()->create(['role' => 'kasir']);
        $outlet = Outlet::factory()->create(['active' => true]);
        $user->outlets()->attach($outlet->id);

        $response = $this->actingAs($user, 'api')
            ->getJson('/api/v1/tables?outlet_id=' . $outlet->id);

        $response->assertStatus(200);
        $response->assertJsonStructure(['data']);
    }

    public function test_user_endpoint_returns_logged_in_user_info(): void
    {
        $user = User::factory()->create(['role' => 'kasir']);

        $response = $this->actingAs($user, 'api')
            ->getJson('/api/v1/user');

        $response->assertStatus(200);
        $response->assertJsonPath('email', $user->email);
        $response->assertJsonPath('role', 'kasir');
    }

    public function test_create_order_with_valid_payload(): void
    {
        $user = User::factory()->create(['role' => 'kasir']);
        $outlet = Outlet::factory()->create(['active' => true]);
        $user->outlets()->attach($outlet);
        $product = Product::factory()->create([
            'active' => true,
            'selling_price' => 15000,
            'current_stock' => 100,
            'outlet_id' => $outlet->id,
        ]);
        $paymentMethod = PaymentMethod::factory()->create(['active' => true]);

        $response = $this->actingAs($user, 'api')
            ->postJson('/api/v1/orders', [
                'items' => [
                    [
                        'product_id' => $product->id,
                        'quantity' => 2,
                        'unit_price' => 15000,
                        'discount_percent' => 0,
                    ],
                ],
                'payments' => [
                    [
                        'payment_method_id' => $paymentMethod->id,
                        'amount' => 30000,
                    ],
                ],
                'outlet_id' => $outlet->id,
                'order_type' => 'walk_in',
            ]);

        $response->assertStatus(201);
        $response->assertJsonStructure(['data']);
        $this->assertSame(30000.0, (float) $response->json('data.total_amount'));
        $response->assertJsonPath('data.order_status', 'completed');
    }

    public function test_orders_today_returns_list(): void
    {
        $user = User::factory()->create(['role' => 'kasir']);
        $outlet = Outlet::factory()->create(['active' => true]);
        $user->outlets()->attach($outlet);
        $product = Product::factory()->create([
            'active' => true,
            'selling_price' => 10000,
            'current_stock' => 50,
            'outlet_id' => $outlet->id,
        ]);
        $paymentMethod = PaymentMethod::factory()->create(['active' => true]);

        $this->actingAs($user, 'api')
            ->postJson('/api/v1/orders', [
                'items' => [
                    [
                        'product_id' => $product->id,
                        'quantity' => 1,
                        'unit_price' => 10000,
                    ],
                ],
                'payments' => [
                    [
                        'payment_method_id' => $paymentMethod->id,
                        'amount' => 10000,
                    ],
                ],
                'outlet_id' => $outlet->id,
            ]);

        $response = $this->actingAs($user, 'api')
            ->getJson('/api/v1/orders/today?outlet_id='.$outlet->id);

        $response->assertStatus(200);
        $response->assertJsonStructure(['data']);
        $response->assertJsonCount(1, 'data');
    }

    public function test_unauthenticated_access_returns_401(): void
    {
        $response = $this->getJson('/api/v1/products');
        $response->assertStatus(401);

        $response = $this->getJson('/api/v1/user');
        $response->assertStatus(401);
    }

    public function test_order_detail_cannot_cross_outlet_boundary(): void
    {
        $user = User::factory()->create(['role' => 'kasir']);
        $allowedOutlet = Outlet::factory()->create();
        $privateOutlet = Outlet::factory()->create();
        $user->outlets()->attach($allowedOutlet);
        $order = Order::factory()->create(['outlet_id' => $privateOutlet->id]);

        $this->actingAs($user, 'api')
            ->getJson('/api/v1/orders/'.$order->id)
            ->assertNotFound();
    }

    // ── PATCH MOBILE-COMPAT (resto): open-bill, alias, dapur, meja, resep ──

    private function makeRestoOrderFixtures(): array
    {
        $user = User::factory()->create(['role' => 'kasir']);
        $outlet = Outlet::factory()->create(['active' => true]);
        $user->outlets()->attach($outlet);
        $product = Product::factory()->create([
            'active' => true,
            'selling_price' => 20000,
            'current_stock' => 100,
            'outlet_id' => $outlet->id,
        ]);

        return [$user, $outlet, $product];
    }

    public function test_open_bill_order_without_payments_is_pending(): void
    {
        [$user, $outlet, $product] = $this->makeRestoOrderFixtures();

        $response = $this->actingAs($user, 'api')
            ->postJson('/api/v1/orders', [
                'items' => [['product_id' => $product->id, 'quantity' => 1]],
                'payments' => [],
                'kitchen_fire' => true,
                'outlet_id' => $outlet->id,
                'order_type' => 'dine_in',
                'order_channel' => 'dine_in',
            ]);

        $response->assertStatus(201);
        $response->assertJsonPath('data.payment_status', 'pending');
        $response->assertJsonPath('data.order_status', 'pending');
    }

    public function test_order_accepts_resto_aliases_table_note_waiter(): void
    {
        [$user, $outlet, $product] = $this->makeRestoOrderFixtures();
        $table = \App\Models\DiningTable::create([
            'outlet_id' => $outlet->id,
            'name' => 'A1',
            'code' => 'A1',
        ]);
        $method = PaymentMethod::factory()->create(['active' => true]);

        $response = $this->actingAs($user, 'api')
            ->postJson('/api/v1/orders', [
                'items' => [[
                    'product_id' => $product->id,
                    'quantity' => 1,
                    'note' => 'tanpa bawang',
                ]],
                'payments' => [['payment_method_id' => $method->id, 'amount' => 20000]],
                'outlet_id' => $outlet->id,
                'order_type' => 'dine_in',
                'order_channel' => 'dine_in',
                'table_number' => 'A1',
                'note' => 'Level 3',
                'waiter_name' => 'Budi',
            ]);

        $response->assertStatus(201);
        $order = Order::findOrFail($response->json('data.id'));
        $this->assertSame($table->id, (int) $order->dining_table_id);
        $this->assertStringContainsString('Budi', (string) $order->order_notes);
        $this->assertStringContainsString('Level 3', (string) $order->order_notes);
        $this->assertSame('tanpa bawang', $order->orderItems->first()->item_notes);
    }

    public function test_sync_batch_accepts_open_bill_with_aliases(): void
    {
        [$user, $outlet, $product] = $this->makeRestoOrderFixtures();

        $response = $this->actingAs($user, 'api')
            ->postJson('/api/v1/orders/sync-batch', [
                'orders' => [[
                    'client_uuid' => 'uuid-batch-resto-1',
                    'outlet_id' => $outlet->id,
                    'items' => [[
                        'product_id' => $product->id,
                        'quantity' => 2,
                        'kitchen_note' => 'es sedikit',
                    ]],
                    'payments' => [],
                    'kitchen_fire' => true,
                    'order_type' => 'takeaway',
                ]],
            ]);

        $response->assertStatus(200);
        $this->assertSame('created', $response->json('data.0.status'));
        $order = Order::where('client_uuid', 'uuid-batch-resto-1')->firstOrFail();
        $this->assertSame('pending', $order->payment_status);
        $this->assertSame('es sedikit', $order->orderItems->first()->item_notes);
    }

    public function test_kitchen_status_advances_tickets(): void
    {
        [$user, $outlet, $product] = $this->makeRestoOrderFixtures();
        $method = PaymentMethod::factory()->create(['active' => true]);

        $created = $this->actingAs($user, 'api')
            ->postJson('/api/v1/orders', [
                'items' => [['product_id' => $product->id, 'quantity' => 1]],
                'payments' => [['payment_method_id' => $method->id, 'amount' => 20000]],
                'outlet_id' => $outlet->id,
            ]);
        $created->assertStatus(201);
        $orderId = $created->json('data.id');

        $response = $this->actingAs($user, 'api')
            ->postJson("/api/v1/orders/{$orderId}/kitchen-status", [
                'kitchen_status' => 'cooking',
            ]);

        $response->assertStatus(200);
        $response->assertJsonPath('data.kitchen_status', 'cooking');
    }

    public function test_mobile_tables_flat_and_status_update(): void
    {
        [$user, $outlet] = (function () {
            $u = User::factory()->create(['role' => 'kasir']);
            $o = Outlet::factory()->create(['active' => true]);
            $u->outlets()->attach($o);

            return [$u, $o];
        })();
        $table = \App\Models\DiningTable::create([
            'outlet_id' => $outlet->id,
            'name' => 'Meja 5',
            'code' => '5',
        ]);

        $list = $this->actingAs($user, 'api')
            ->getJson('/api/v1/tables?outlet_id=' . $outlet->id);
        $list->assertStatus(200);
        $list->assertJsonFragment(['id' => $table->id, 'number' => '5']);
        $row = collect($list->json('data'))->firstWhere('id', $table->id);
        $this->assertArrayHasKey('session_id', $row);
        $this->assertArrayHasKey('current_order_id', $row);

        $update = $this->actingAs($user, 'api')
            ->postJson("/api/v1/tables/{$table->id}/status", ['status' => 'dirty']);
        $update->assertStatus(200);
        $update->assertJsonPath('data.status', 'dirty');
        $this->assertSame('cleaning', $table->fresh()->status);
    }

    public function test_table_session_transfer_moves_orders(): void
    {
        [$user, $outlet, $product] = $this->makeRestoOrderFixtures();
        $from = \App\Models\DiningTable::create([
            'outlet_id' => $outlet->id, 'name' => 'C1', 'code' => 'C1',
        ]);
        $to = \App\Models\DiningTable::create([
            'outlet_id' => $outlet->id, 'name' => 'C2', 'code' => 'C2',
        ]);
        $session = \App\Services\TableService::openSession(
            $from, ['guest_count' => 2], (int) $user->id,
        );

        $response = $this->actingAs($user, 'api')
            ->postJson("/api/v1/resto/sessions/{$session->id}/transfer", [
                'dining_table_id' => $to->id,
            ]);

        $response->assertStatus(200);
        $this->assertSame('available', $from->fresh()->status);
        $this->assertSame('occupied', $to->fresh()->status);
    }

    public function test_recipe_alias_lookup_and_save(): void
    {
        [$user, $outlet, $product] = $this->makeRestoOrderFixtures();
        $material = \App\Models\RawMaterial::create([
            'name' => 'Beras',
            'outlet_id' => $outlet->id,
            'current_stock' => 50,
        ]);

        $this->actingAs($user, 'api')
            ->getJson('/api/v1/recipes?product_id=' . $product->id)
            ->assertStatus(404);

        $saved = $this->actingAs($user, 'api')
            ->postJson('/api/v1/recipes', [
                'product_id' => $product->id,
                'items' => [['raw_material_id' => $material->id, 'quantity' => 0.2]],
            ]);
        $saved->assertStatus(201);
        $saved->assertJsonPath('data.product_id', $product->id);

        $lookup = $this->actingAs($user, 'api')
            ->getJson('/api/v1/recipes?product_id=' . $product->id);
        $lookup->assertStatus(200);
        $lookup->assertJsonCount(1, 'data.items');
    }

    public function test_raw_material_store_without_code_generates_code(): void
    {
        $user = User::factory()->create(['role' => 'owner']);
        $outlet = Outlet::factory()->create(['active' => true]);
        $unit = \App\Models\Unit::create(['name' => 'Kilogram', 'code' => 'KG']);

        $response = $this->actingAs($user, 'api')
            ->postJson('/api/v1/raw-materials', [
                'name' => 'Gula',
                'outlet_id' => $outlet->id,
                'unit_id' => $unit->id,
            ]);

        $response->assertStatus(201);
        $this->assertNotEmpty($response->json('data.code'));
    }

    public function test_held_cart_store_accepts_qty_alias(): void
    {
        [$user, $outlet, $product] = $this->makeRestoOrderFixtures();

        $response = $this->actingAs($user, 'api')
            ->postJson('/api/v1/held-carts', [
                'outlet_id' => $outlet->id,
                'items' => [['product_id' => $product->id, 'qty' => 3]],
            ]);

        $response->assertStatus(201);
        $this->assertSame(3, (int) $response->json('data.items.0.quantity'));
    }

    public function test_reports_purchases_and_attendance_history_exist(): void
    {
        $user = User::factory()->create(['role' => 'owner']);
        $outlet = Outlet::factory()->create(['active' => true]);
        $user->outlets()->attach($outlet);

        $this->actingAs($user, 'api')
            ->getJson('/api/v1/reports/purchases?outlet_id=' . $outlet->id)
            ->assertStatus(200);

        $this->actingAs($user, 'api')
            ->getJson('/api/v1/attendances/history')
            ->assertStatus(200);
    }
}
