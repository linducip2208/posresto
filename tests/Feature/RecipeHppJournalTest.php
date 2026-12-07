<?php

namespace Tests\Feature;

use App\Models\JournalEntry;
use App\Models\Outlet;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\RawMaterial;
use App\Models\RecipeHeader;
use App\Models\RecipeItem;
use App\Models\RecipeVersion;
use App\Models\Unit;
use App\Models\User;
use App\Services\CheckoutService;
use App\Services\RecipeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Laba rugi restoran wajib benar: HPP jurnal harus dari food cost
 * resep aktif (BOM), bukan angka cost_price statis di produk.
 */
class RecipeHppJournalTest extends TestCase
{
    use RefreshDatabase;

    public function test_hpp_jurnal_memakai_food_cost_resep_aktif(): void
    {
        $outlet = Outlet::create(['name' => 'Resto', 'code' => 'RST', 'active' => true]);
        $user = User::factory()->create(['role' => 'kasir']);
        $user->outlets()->attach($outlet->id);
        $pm = PaymentMethod::create(['name' => 'Tunai', 'code' => 'CASH', 'active' => true]);
        $unit = Unit::create(['name' => 'Gram', 'code' => 'G']);

        // Bahan: beras Rp 80/gram, stok cukup.
        $beras = RawMaterial::create([
            'outlet_id' => $outlet->id, 'unit_id' => $unit->id,
            'name' => 'Beras', 'code' => 'BRS', 'cost_per_unit' => 80,
            'current_stock' => 100000, 'active' => true,
        ]);

        // Produk Nasi Goreng: cost_price statis SENGAJA beda (1000) agar
        // ketahuan bila jurnal masih memakai angka statis.
        $nasi = Product::create([
            'name' => 'Nasi Goreng', 'slug' => 'nasi-goreng-' . uniqid(),
            'sku' => 'SKU' . uniqid(), 'barcode' => '8' . random_int(1000000000, 9999999999),
            'cost_price' => 1000, 'selling_price' => 15000,
            'current_stock' => 10, 'active' => true,
            'outlet_id' => $outlet->id, 'is_menu_item' => true,
        ]);

        // Resep aktif: 100 gram beras = Rp 8.000/porsi.
        $header = RecipeHeader::create([
            'product_id' => $nasi->id, 'name' => 'R Nasi Goreng',
            'yield_quantity' => 1, 'status' => 'active',
        ]);
        $version = RecipeVersion::create([
            'recipe_header_id' => $header->id, 'version_number' => 1,
            'yield_quantity' => 1, 'status' => 'active',
        ]);
        RecipeItem::create([
            'product_id' => $nasi->id, 'raw_material_id' => $beras->id,
            'recipe_version_id' => $version->id, 'unit_id' => $unit->id,
            'quantity' => 100,
        ]);

        RecipeService::calculateVersionCost($version->fresh());

        // Cost produk ikut food cost resep, bukan angka statis.
        $this->assertSame(8000.0, (float) $nasi->fresh()->cost_price);

        // Jual 2 porsi lunas → order completed → jurnal terposting.
        $order = app(CheckoutService::class)->checkout([
            'outlet_id' => $outlet->id,
            'items' => [['product_id' => $nasi->id, 'product_variant_id' => null, 'quantity' => 2, 'discount_percent' => 0]],
            'payments' => [['payment_method_id' => $pm->id, 'amount' => 30000]],
            'use_tax' => false,
        ], $user->id);

        $this->assertSame('completed', $order->order_status);

        $je = JournalEntry::where('reference_type', 'order')
            ->where('reference_id', $order->id)
            ->firstOrFail();
        $hpp = $je->items()->whereHas('account', fn ($q) => $q->where('code', '5-1000'))->firstOrFail();

        // 2 porsi × Rp 8.000 (resep), BUKAN 2 × Rp 1.000 (statis).
        $this->assertSame(16000.0, (float) $hpp->debit);

        // Bahan ikut berkurang 200 gram via BOM.
        $this->assertSame(99800.0, (float) $beras->fresh()->current_stock);
    }
}
