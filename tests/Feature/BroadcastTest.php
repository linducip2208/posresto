<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Outlet;
use App\Models\Provider;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Broadcast WA: validasi, filter grup, pengiriman per customer (fake HTTP),
 * dan gagal kirim yang graceful (tanpa exception).
 */
class BroadcastTest extends TestCase
{
    use RefreshDatabase;

    private function owner(): User
    {
        return User::create(['name' => 'Owner', 'email' => 'owner@bc.test', 'password' => 'password', 'role' => 'owner', 'active' => true]);
    }

    private function provider(): void
    {
        Provider::create([
            'name' => 'WA', 'type' => 'whatsapp', 'api_format' => 'generic',
            'base_url' => 'https://wa.test', 'is_active' => true,
        ]);
    }

    public function test_tamu_dialihkan(): void
    {
        $this->post('/app/broadcast-wa', [])->assertRedirect('/login');
    }

    public function test_pesan_wajib_diisi(): void
    {
        $this->actingAs($this->owner());
        $this->post('/app/broadcast-wa', ['message' => ''])->assertSessionHasErrors('message');
    }

    public function test_tanpa_customer_wa_ditolak(): void
    {
        $this->actingAs($this->owner());
        $this->post('/app/broadcast-wa', ['message' => 'Halo'])->assertSessionHas('error');
    }

    public function test_broadcast_terkirim_ke_semua_customer(): void
    {
        $this->actingAs($this->owner());
        $this->provider();
        Customer::create(['name' => 'A', 'phone' => '0811', 'active' => true]);
        Customer::create(['name' => 'B', 'phone' => '0812', 'active' => true]);
        Customer::create(['name' => 'C', 'phone' => null, 'active' => true]); // tanpa HP → skip

        Http::fake(['*' => Http::response(['ok' => true], 200)]);
        $this->post('/app/broadcast-wa', ['message' => 'Promo'])
            ->assertSessionHas('success', 'Broadcast terkirim ke 2 dari 2 customer.');
        Http::assertSentCount(2);
    }

    public function test_gagal_kirim_tetap_graceful(): void
    {
        $this->actingAs($this->owner());
        $this->provider();
        Customer::create(['name' => 'A', 'phone' => '0811', 'active' => true]);

        Http::fake(['*' => Http::response('error', 500)]);
        $this->post('/app/broadcast-wa', ['message' => 'Promo'])
            ->assertSessionHas('success', 'Broadcast terkirim ke 0 dari 1 customer.');
    }

    public function test_tanpa_provider_tidak_meledak(): void
    {
        $this->actingAs($this->owner());
        Customer::create(['name' => 'A', 'phone' => '0811', 'active' => true]);

        $this->post('/app/broadcast-wa', ['message' => 'Promo'])
            ->assertSessionHas('success', 'Broadcast terkirim ke 0 dari 1 customer.');
    }
}
