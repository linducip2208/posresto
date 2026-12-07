<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MarketplaceWebhookTest extends TestCase
{
    use RefreshDatabase;

    public function test_duplikat_webhook_tidak_ganda(): void
    {
        $payload = ['ordersn' => 'SPX-1', 'total_amount' => 50000];
        $first = $this->postJson('/api/v1/webhooks/marketplace/shopee', $payload);
        $first->assertStatus(201);
        $second = $this->postJson('/api/v1/webhooks/marketplace/shopee', $payload);
        $second->assertOk();
        $this->assertTrue((bool) $second->json('duplicate'));
        $this->assertEquals(1, \App\Models\MarketplaceOrder::where('platform', 'shopee')->where('platform_order_id', 'SPX-1')->count());
    }

    public function test_tanpa_id_ditolak(): void
    {
        $this->postJson('/api/v1/webhooks/marketplace/tokopedia', ['total_amount' => 100])->assertStatus(422);
    }
}
