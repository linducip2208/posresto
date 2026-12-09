<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\DiningArea;
use App\Models\DiningTable;
use App\Models\KitchenStation;
use App\Models\ModifierGroup;
use App\Models\ModifierOption;
use App\Models\MenuItemModifierGroup;
use App\Models\MenuItemStation;
use App\Models\Outlet;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\RawMaterial;
use App\Models\RecipeHeader;
use App\Models\RecipeItem;
use App\Models\RecipeVersion;
use App\Models\Unit;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Paket operasional resto contoh: 30 meja / 120 kursi, bahan pokok +
 * stok awal, 16 menu + resep (BOM) + routing dapur + varian + modifier.
 *
 * Idempoten (firstOrCreate/updateOrCreate) — aman dijalankan ulang.
 * JANGAN daftarkan ke DatabaseSeeder (khusus instalasi baru / staging).
 * Jalankan: php artisan db:seed --class=RestoOperationalSeeder --force
 */
class RestoOperationalSeeder extends Seeder
{
    public function run(): void
    {
        foreach (Outlet::where('active', true)->get() as $outlet) {
            $this->seedLayout($outlet);
            $this->seedStations($outlet);
            $units = $this->seedUnits();
            $materials = $this->seedMaterials($outlet, $units);
            $cats = $this->seedCategories($outlet);
            $this->seedMenus($outlet, $cats, $materials);
            $this->command?->info("RestoOperationalSeeder: outlet {$outlet->name} selesai.");
        }

        // Stok tampil menu = porsi maksimal dari BOM (bukan angka dummy).
        foreach (Outlet::where('active', true)->get() as $outlet) {
            $r = \App\Services\RecipeService::syncOutletMenus((int) $outlet->id);
            $this->command?->info("RestoOperationalSeeder: stok {$outlet->name}: {$r['synced']} tersinkron.");
        }
    }

    /** Stasiun dapur standar (sama kunci dengan RestaurantStarterSeeder). */
    protected function seedStations(Outlet $outlet): void
    {
        foreach ([
            ['name' => 'Dapur Panas', 'code' => 'HOT'],
            ['name' => 'Dapur Dingin', 'code' => 'COLD'],
            ['name' => 'Minuman & Bar', 'code' => 'BAR'],
            ['name' => 'Packing', 'code' => 'PACK'],
        ] as $i => $s) {
            KitchenStation::firstOrCreate(
                ['outlet_id' => $outlet->id, 'code' => $s['code']],
                ['name' => $s['name'], 'active' => true, 'sort_order' => $i]
            );
        }
        $pedas = ModifierGroup::firstOrCreate(
            ['outlet_id' => $outlet->id, 'name' => 'Level Pedas'],
            ['selection_type' => 'single', 'min_select' => 0, 'max_select' => 1, 'required' => false, 'active' => true, 'sort_order' => 2]
        );
        foreach (['Tidak Pedas' => 0, 'Sedang' => 0, 'Pedas' => 2000, 'Extra Pedas' => 3000] as $name => $delta) {
            ModifierOption::firstOrCreate(
                ['modifier_group_id' => $pedas->id, 'name' => $name],
                ['price_delta' => $delta, 'active' => true]
            );
        }
    }

    /** 30 meja / 120 kursi: Indoor 14 + Outdoor 12 + VIP 4, @4 kursi. */
    protected function seedLayout(Outlet $outlet): void
    {
        $plan = [
            ['name' => 'Indoor', 'prefix' => 'I', 'count' => 14, 'type' => 'indoor'],
            ['name' => 'Outdoor', 'prefix' => 'O', 'count' => 12, 'type' => 'outdoor'],
            ['name' => 'VIP', 'prefix' => 'V', 'count' => 4, 'type' => 'vip'],
        ];
        foreach ($plan as $ai => $a) {
            $area = DiningArea::firstOrCreate(
                ['outlet_id' => $outlet->id, 'name' => $a['name']],
                ['area_type' => $a['type'], 'floor' => 1, 'active' => true, 'sort_order' => $ai]
            );
            for ($i = 1; $i <= $a['count']; $i++) {
                DiningTable::updateOrCreate(
                    ['outlet_id' => $outlet->id, 'code' => $a['prefix'] . $i],
                    ['dining_area_id' => $area->id, 'name' => $a['name'] . ' ' . $i,
                        'capacity' => 4, 'status' => 'available', 'active' => true, 'sort_order' => $i]
                );
            }
        }
    }

    protected function seedUnits(): array
    {
        $out = [];
        foreach (['KG' => 'Kilogram', 'G' => 'Gram', 'L' => 'Liter', 'ML' => 'Mililiter', 'PCS' => 'Pcs', 'BKS' => 'Bungkus', 'EKR' => 'Ekor'] as $code => $name) {
            $out[$code] = Unit::firstOrCreate(['code' => $code], ['name' => $name])->id;
        }

        return $out;
    }

    /**
     * Bahan pokok + stok awal. Harga = biaya per satuan stok.
     * [kode => [nama, unit, cost, stok, min]]
     */
    protected function seedMaterials(Outlet $outlet, array $u): array
    {
        $list = [
            'BERAS' => ['Beras', 'KG', 12000, 50, 10],
            'AYAM' => ['Ayam', 'KG', 38000, 20, 5],
            'DAGING' => ['Daging sapi', 'KG', 130000, 8, 2],
            'TELUR' => ['Telur', 'PCS', 2200, 100, 20],
            'MIE' => ['Mie telur', 'BKS', 3500, 60, 12],
            'TEPUNG' => ['Tepung terigu', 'KG', 14000, 12, 3],
            'MINYAK' => ['Minyak goreng', 'L', 20000, 20, 5],
            'BWM' => ['Bawang merah', 'KG', 30000, 10, 2],
            'BWP' => ['Bawang putih', 'KG', 35000, 10, 2],
            'CABAI' => ['Cabai merah', 'KG', 40000, 8, 2],
            'GULA' => ['Gula pasir', 'KG', 17000, 15, 3],
            'GARAM' => ['Garam', 'KG', 12000, 10, 2],
            'KECAP' => ['Kecap manis', 'PCS', 18000, 12, 3],
            'SUSU' => ['Susu cair', 'L', 22000, 15, 3],
            'KOPI' => ['Kopi bubuk', 'KG', 120000, 5, 1],
            'TEH' => ['Teh celup', 'BKS', 8000, 20, 5],
            'JERUK' => ['Jeruk peras', 'KG', 15000, 10, 2],
            'ALPUKAT' => ['Alpukat', 'KG', 25000, 8, 2],
            'KENTANG' => ['Kentang', 'KG', 16000, 12, 3],
            'PISANG' => ['Pisang raja', 'PCS', 2500, 40, 10],
            'SAYUR' => ['Sawi hijau', 'KG', 12000, 8, 2],
            'ES' => ['Es batu', 'KG', 5000, 20, 5],
        ];
        $out = [];
        foreach ($list as $code => [$name, $unit, $cost, $stock, $min]) {
            $out[$code] = RawMaterial::updateOrCreate(
                ['outlet_id' => $outlet->id, 'code' => $code],
                ['name' => $name, 'unit_id' => $u[$unit], 'cost_per_unit' => $cost,
                    'current_stock' => $stock, 'min_stock' => $min, 'active' => true]
            );
        }

        return $out;
    }

    protected function seedCategories(Outlet $outlet): array
    {
        $out = [];
        foreach (['Makanan' => 'makanan', 'Minuman' => 'minuman', 'Snack' => 'snack'] as $name => $slug) {
            $out[$slug] = Category::firstOrCreate(
                ['outlet_id' => $outlet->id, 'slug' => $slug . '-' . $outlet->id],
                ['name' => $name, 'active' => true]
            );
        }

        return $out;
    }

    /**
     * 16 menu: [nama, kategori, harga, stasiun, BOM [kode_bahan => qty], pedas?]
     * Qty BOM dalam SATUAN STOK bahan (1:1, tanpa konversi).
     */
    protected function seedMenus(Outlet $outlet, array $cats, array $m): void
    {
        $menus = [
            ['Nasi Goreng Spesial', 'makanan', 32000, 'HOT', ['BERAS' => 0.25, 'TELUR' => 1, 'AYAM' => 0.1, 'BWM' => 0.02, 'BWP' => 0.02, 'CABAI' => 0.02, 'MINYAK' => 0.03, 'GARAM' => 0.01, 'KECAP' => 0.02], true],
            ['Mie Goreng Jawa', 'makanan', 28000, 'HOT', ['MIE' => 1, 'TELUR' => 1, 'AYAM' => 0.08, 'SAYUR' => 0.05, 'MINYAK' => 0.03, 'KECAP' => 0.02, 'GARAM' => 0.01], true],
            ['Ayam Geprek', 'makanan', 25000, 'HOT', ['AYAM' => 0.25, 'BERAS' => 0.25, 'CABAI' => 0.03, 'BWP' => 0.01, 'MINYAK' => 0.05, 'GARAM' => 0.01], true],
            ['Ayam Bakar Madu', 'makanan', 35000, 'HOT', ['AYAM' => 0.3, 'BERAS' => 0.25, 'KECAP' => 0.03, 'BWM' => 0.02, 'BWP' => 0.02, 'MINYAK' => 0.02], false],
            ['Nasi Ayam Lalapan', 'makanan', 28000, 'HOT', ['AYAM' => 0.25, 'BERAS' => 0.25, 'SAYUR' => 0.05, 'CABAI' => 0.02, 'MINYAK' => 0.04], true],
            ['Soto Ayam', 'makanan', 22000, 'HOT', ['AYAM' => 0.15, 'BERAS' => 0.2, 'TELUR' => 1, 'BWM' => 0.02, 'BWP' => 0.02, 'MINYAK' => 0.02, 'GARAM' => 0.01], false],
            ['Rawon Sapi', 'makanan', 38000, 'HOT', ['DAGING' => 0.12, 'BERAS' => 0.25, 'TELUR' => 1, 'BWM' => 0.02, 'BWP' => 0.02, 'MINYAK' => 0.02], true],
            ['Capcay Ayam', 'makanan', 25000, 'HOT', ['AYAM' => 0.05, 'SAYUR' => 0.15, 'BERAS' => 0.2, 'BWP' => 0.02, 'MINYAK' => 0.03, 'GARAM' => 0.01], false],
            ['Es Teh Manis', 'minuman', 8000, 'BAR', ['TEH' => 0.02, 'GULA' => 0.03, 'ES' => 0.2], false],
            ['Teh Hangat', 'minuman', 5000, 'BAR', ['TEH' => 0.02, 'GULA' => 0.03], false],
            ['Kopi Tubruk', 'minuman', 10000, 'BAR', ['KOPI' => 0.02, 'GULA' => 0.03], false],
            ['Kopi Susu Gula Aren', 'minuman', 18000, 'BAR', ['KOPI' => 0.02, 'SUSU' => 0.15, 'GULA' => 0.04, 'ES' => 0.15], false],
            ['Es Jeruk Peras', 'minuman', 15000, 'BAR', ['JERUK' => 0.3, 'GULA' => 0.03, 'ES' => 0.2], false],
            ['Jus Alpukat', 'minuman', 20000, 'BAR', ['ALPUKAT' => 0.25, 'SUSU' => 0.1, 'GULA' => 0.03, 'ES' => 0.15], false],
            ['Pisang Goreng Coklat Keju', 'snack', 18000, 'HOT', ['PISANG' => 2, 'TEPUNG' => 0.1, 'MINYAK' => 0.05, 'GULA' => 0.02], false],
            ['Kentang Goreng', 'snack', 15000, 'HOT', ['KENTANG' => 0.3, 'MINYAK' => 0.05, 'GARAM' => 0.01], false],
        ];

        $stations = [];
        foreach (['HOT', 'COLD', 'BAR'] as $code) {
            $stations[$code] = KitchenStation::where('outlet_id', $outlet->id)->where('code', $code)->first()?->id;
        }
        $pedas = ModifierGroup::where('outlet_id', $outlet->id)->where('name', 'Level Pedas')->first()?->id;

        foreach ($menus as [$name, $cat, $price, $station, $bom, $spicy]) {
            $product = Product::updateOrCreate(
                ['outlet_id' => $outlet->id, 'name' => $name],
                ['slug' => Str::slug($name) . '-' . $outlet->id, 'sku' => 'MNU-' . $outlet->id . '-' . strtoupper(substr(md5($name), 0, 6)),
                    'barcode' => '8' . random_int(1000000000, 9999999999),
                    'category_id' => $cats[$cat]->id, 'selling_price' => $price,
                    'image' => 'products/' . Str::slug($name) . '.jpg',
                    'current_stock' => 0, 'active' => true, 'is_menu_item' => true]
            );
            if (! empty($stations[$station])) {
                MenuItemStation::firstOrCreate(['product_id' => $product->id, 'kitchen_station_id' => $stations[$station]]);
            }
            if ($spicy && $pedas) {
                \App\Models\MenuItemModifierGroup::firstOrCreate(['product_id' => $product->id, 'modifier_group_id' => $pedas]);
            }

            $header = RecipeHeader::firstOrCreate(
                ['product_id' => $product->id],
                ['name' => 'Resep ' . $name, 'yield_quantity' => 1, 'status' => 'active']
            );
            $version = RecipeVersion::firstOrCreate(
                ['recipe_header_id' => $header->id, 'version_number' => 1],
                ['yield_quantity' => 1, 'status' => 'active']
            );
            foreach ($bom as $code => $qty) {
                RecipeItem::updateOrCreate(
                    ['recipe_version_id' => $version->id, 'raw_material_id' => $m[$code]->id],
                    ['product_id' => $product->id, 'quantity' => $qty, 'unit_id' => $m[$code]->unit_id, 'waste_percent' => 0]
                );
            }
            \App\Services\RecipeService::calculateVersionCost($version->fresh());
        }

        // Varian: porsi jumbo nasi goreng (+Rp8000).
        $ng = Product::where('outlet_id', $outlet->id)->where('name', 'Nasi Goreng Spesial')->first();
        if ($ng) {
            ProductVariant::updateOrCreate(
                ['product_id' => $ng->id, 'name' => 'Porsi Jumbo'],
                ['sku' => $ng->sku . '-J', 'cost_price' => (float) $ng->fresh()->cost_price * 1.4,
                    'selling_price' => 40000, 'current_stock' => 999]
            );
        }
    }
}
