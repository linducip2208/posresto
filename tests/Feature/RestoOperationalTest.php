<?php

namespace Tests\Feature;

use App\Models\DiningTable;
use App\Models\Outlet;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\RawMaterial;
use App\Models\User;
use App\Services\CheckoutService;
use Database\Seeders\RestoOperationalSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\TestCase;

/**
 * Paket operasional resto: 30 meja/120 kursi, bahan + stok, 16 menu +
 * resep, dan laporan laris-per-jam. Seeder idempoten.
 */
class RestoOperationalTest extends TestCase
{
    use RefreshDatabase;

    private function ctx(): array
    {
        $outlet = Outlet::create(['name' => 'Resto', 'code' => 'OPS', 'active' => true]);
        $owner = User::create(['name' => 'Owner', 'email' => 'owner@ops.test', 'password' => 'password', 'role' => 'owner', 'active' => true]);
        $owner->outlets()->attach($outlet->id);
        $pm = PaymentMethod::create(['name' => 'Tunai', 'code' => 'CASH', 'active' => true, 'type' => 'offline']);

        return compact('outlet', 'owner', 'pm');
    }

    public function test_seeder_membangun_paket_30_meja_dan_16_menu(): void
    {
        ['outlet' => $outlet] = $this->ctx();
        $this->seed(RestoOperationalSeeder::class);
        $this->seed(RestoOperationalSeeder::class); // idempoten: jalan 2x tetap sama

        $this->assertSame(30, DiningTable::where('outlet_id', $outlet->id)->count());
        $this->assertSame(120, (int) DiningTable::where('outlet_id', $outlet->id)->sum('capacity'));

        $menus = Product::where('outlet_id', $outlet->id)->where('is_menu_item', true)->where('active', true)->get();
        $this->assertSame(16, $menus->count());
        foreach ($menus as $m) {
            $this->assertGreaterThan(0, (float) $m->fresh()->cost_price, "HPP {$m->name} harus tersinkron dari resep");
            $foodPct = $m->selling_price > 0 ? (float) $m->fresh()->cost_price / (float) $m->selling_price * 100 : 100;
            $this->assertLessThan(70, $foodPct, "Food cost {$m->name} wajar (<70%)");
            $this->assertTrue($m->stations()->exists(), "Menu {$m->name} harus routing ke stasiun dapur");
        }

        $this->assertGreaterThan(0, RawMaterial::where('outlet_id', $outlet->id)->where('current_stock', '>', 0)->count());
    }

    public function test_semua_menu_bisa_dijual_dan_memotong_stok_bahan(): void
    {
        $c = $this->ctx();
        $this->seed(RestoOperationalSeeder::class);
        $before = RawMaterial::where('outlet_id', $c['outlet']->id)->sum('current_stock');

        $menus = Product::where('outlet_id', $c['outlet']->id)->where('is_menu_item', true)->get();
        foreach ($menus as $m) {
            $order = app(CheckoutService::class)->checkout([
                'outlet_id' => $c['outlet']->id, 'order_channel' => 'dine_in',
                'items' => [['product_id' => $m->id, 'quantity' => 1]],
                'payments' => [['payment_method_id' => $c['pm']->id, 'amount' => (float) $m->selling_price]],
            ], $c['owner']->id);
            $this->assertSame('completed', $order->fresh()->order_status);
        }

        $after = RawMaterial::where('outlet_id', $c['outlet']->id)->sum('current_stock');
        $this->assertLessThan((float) $before, (float) $after, 'Stok bahan harus berkurang setelah penjualan');

        // Varian porsi jumbo ikut terjual.
        $ng = Product::where('outlet_id', $c['outlet']->id)->where('name', 'Nasi Goreng Spesial')->firstOrFail();
        $variant = $ng->variants()->where('name', 'Porsi Jumbo')->firstOrFail();
        $order = app(CheckoutService::class)->checkout([
            'outlet_id' => $c['outlet']->id,
            'items' => [['product_id' => $ng->id, 'product_variant_id' => $variant->id, 'quantity' => 1]],
            'payments' => [['payment_method_id' => $c['pm']->id, 'amount' => 40000]],
        ], $c['owner']->id);
        $this->assertSame('completed', $order->fresh()->order_status);

        // Modifier pedas terpasang di menu pedas.
        $geprek = Product::where('outlet_id', $c['outlet']->id)->where('name', 'Ayam Geprek')->firstOrFail();
        $this->assertTrue($geprek->modifierGroups()->exists());
    }

    public function test_laporan_laris_per_jam_benar(): void
    {
        $c = $this->ctx();
        $this->seed(RestoOperationalSeeder::class);
        $teh = Product::where('outlet_id', $c['outlet']->id)->where('name', 'Es Teh Manis')->firstOrFail();
        $ng = Product::where('outlet_id', $c['outlet']->id)->where('name', 'Nasi Goreng Spesial')->firstOrFail();

        $mk = function (Product $p, int $qty, string $at) use ($c) {
            $o = app(CheckoutService::class)->checkout([
                'outlet_id' => $c['outlet']->id,
                'items' => [['product_id' => $p->id, 'quantity' => $qty]],
                'payments' => [['payment_method_id' => $c['pm']->id, 'amount' => (float) $p->selling_price * $qty]],
            ], $c['owner']->id);
            $o->update(['created_at' => $at, 'updated_at' => $at]);
            $o->orderItems()->update(['created_at' => $at, 'updated_at' => $at]);
        };
        $today = today()->format('Y-m-d');
        $mk($teh, 5, "{$today} 10:15:00"); // pagi: teh mendominasi
        $mk($ng, 2, "{$today} 10:30:00");
        $mk($ng, 6, "{$today} 19:05:00"); // malam: nasgor mendominasi
        $mk($teh, 1, "{$today} 19:20:00");

        $this->actingAs($c['owner']);
        $req = Request::create('/app/resto-reports', 'GET', ['from' => $today, 'to' => $today]);
        $req->setUserResolver(fn () => $c['owner']);
        $data = \App\Services\Retail\RestaurantData::restoReports($req);

        $this->assertSame('Es Teh Manis', $data['topMenuPerHour']['10:00']['name']);
        $this->assertSame(5.0, $data['topMenuPerHour']['10:00']['qty']);
        $this->assertSame('Nasi Goreng Spesial', $data['topMenuPerHour']['19:00']['name']);
        // Laju tercepat: nasgor 8 qty / 2 jam = 4/jam > teh 6/2 = 3/jam.
        $this->assertSame('Nasi Goreng Spesial', $data['fastest'][0]['name']);
        $this->assertSame(4.0, $data['fastest'][0]['rate']);

        // Halaman web merender section baru tanpa error.
        $this->get('/app/resto-reports?from=' . $today . '&to=' . $today)->assertOk()
            ->assertSee('Menu terlaris per jam', false)
            ->assertSee('Paling cepat laris', false)
            ->assertSee('Peta panas', false);
    }
}
