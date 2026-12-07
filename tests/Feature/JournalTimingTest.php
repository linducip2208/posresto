<?php

namespace Tests\Feature;

use App\Models\JournalEntry;
use App\Models\Outlet;
use App\Models\Product;
use App\Models\User;
use App\Services\CheckoutService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JournalTimingTest extends TestCase
{
    use RefreshDatabase;

    public function test_jurnal_punya_hpp_setelah_checkout(): void
    {
        $outlet = Outlet::create(['name' => 'O', 'code' => 'JH', 'active' => true]);
        $user = User::factory()->create(['role' => 'kasir']);
        $user->outlets()->attach($outlet->id);
        $pm = \App\Models\PaymentMethod::create(['name' => 'Tunai', 'code' => 'JH1', 'active' => true]);
        $product = Product::create(['name' => 'Nasi', 'slug' => 'n-'.uniqid(), 'sku' => 'SKU'.uniqid(), 'barcode' => '840'.random_int(1000000000, 9999999999), 'cost_price' => 8000, 'selling_price' => 20000, 'current_stock' => 50, 'active' => true, 'outlet_id' => $outlet->id]);

        // COA minimal.
        $ar = \App\Models\Account::create(['code' => '1-1100', 'name' => 'Piutang', 'type' => 'asset', 'active' => true]);
        $rev = \App\Models\Account::create(['code' => '4-1000', 'name' => 'Penjualan', 'type' => 'revenue', 'active' => true]);
        $cogs = \App\Models\Account::create(['code' => '5-1000', 'name' => 'HPP', 'type' => 'expense', 'active' => true]);
        $inv = \App\Models\Account::create(['code' => '1-1300', 'name' => 'Persediaan', 'type' => 'asset', 'active' => true]);

        $order = app(CheckoutService::class)->checkout([
            'outlet_id' => $outlet->id,
            'items' => [['product_id' => $product->id, 'quantity' => 2]],
            'payments' => [['payment_method_id' => $pm->id, 'amount' => 40000]],
        ], $user->id);

        $je = JournalEntry::where('reference_type', 'order')->where('reference_id', $order->id)->first();
        $this->assertNotNull($je, 'Jurnal pendapatan harus ada.');
        $descs = $je->items->pluck('description')->all();
        $this->assertContains('HPP penjualan', $descs);
        $this->assertContains('Keluar persediaan', $descs);
        // HPP = 8000 x 2.
        $hpp = $je->items->firstWhere('description', 'HPP penjualan');
        $this->assertEquals(16000, (float) $hpp->debit);
    }
}
