<?php

namespace App\Console\Commands;

use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\PurchaseOrderMaterialItem;
use App\Models\RawMaterial;
use App\Models\Supplier;
use App\Models\SystemSetting;
use App\Models\User;
use App\Notifications\OperationalAlert;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class AutoGeneratePurchaseOrder extends Command
{
    protected $signature = 'pos:auto-po {--force : Abaikan kunci idempotency harian}';

    protected $description = 'Buat draft PO otomatis untuk produk dan bahan baku di bawah stok minimum (idempoten)';

    public function handle(): int
    {
        if (! SystemSetting::getBool('auto_po_enabled', true)) {
            $this->warn('auto_po_enabled=false — dilewati. Aktifkan via Pengaturan Sistem.');

            return self::SUCCESS;
        }

        // Idempotency: satu PO otomatis per outlet + supplier per hari (kecuali --force).
        $today = now()->format('Y-m-d');

        $fallbackOutletId = DB::table('outlets')->where('active', true)->orderBy('id')->value('id');
        if (! $fallbackOutletId) {
            $this->warn('Tidak ada outlet aktif.');

            return self::SUCCESS;
        }

        $systemUserId = User::where('role', 'owner')->orderBy('id')->value('id')
            ?? User::orderBy('id')->value('id');
        if (! $systemUserId) {
            $this->warn('Tidak ada user untuk PO otomatis.');

            return self::SUCCESS;
        }

        $lowStockProducts = Product::where('active', true)
            ->whereColumn('current_stock', '<=', 'min_stock')
            ->where('min_stock', '>', 0)
            ->get();

        $lowStockMaterials = RawMaterial::where('active', true)
            ->whereColumn('current_stock', '<=', 'min_stock')
            ->where('min_stock', '>', 0)
            ->get();

        if ($lowStockProducts->isEmpty() && $lowStockMaterials->isEmpty()) {
            $this->info('Tidak ada produk atau bahan baku di bawah stok minimum.');

            return self::SUCCESS;
        }

        // Item yang sudah tercakup PO terbuka (draft/dipesan/dikirim) tidak dibuatkan lagi.
        $coveredProductIds = PurchaseOrderItem::whereHas('purchaseOrder', fn ($q) => $q->whereIn('status', ['draft', 'ordered', 'sent']))
            ->distinct()->pluck('product_id')->all();
        $lowStockProducts = $lowStockProducts->reject(fn ($p) => in_array($p->id, $coveredProductIds, true));

        $coveredMaterialIds = PurchaseOrderMaterialItem::whereHas('purchaseOrder', fn ($q) => $q->whereIn('status', ['draft', 'ordered', 'sent']))
            ->distinct()->pluck('raw_material_id')->all();
        $lowStockMaterials = $lowStockMaterials->reject(fn ($m) => in_array($m->id, $coveredMaterialIds, true));

        if ($lowStockProducts->isEmpty() && $lowStockMaterials->isEmpty()) {
            $this->info('Semua item stok rendah sudah tercakup PO terbuka.');

            return self::SUCCESS;
        }

        // Supplier berdasarkan riwayat PO terakhir, fallback supplier aktif pertama.
        $lastSupplierByProduct = DB::table('purchase_order_items')
            ->join('purchase_orders', 'purchase_order_items.purchase_order_id', '=', 'purchase_orders.id')
            ->whereIn('purchase_order_items.product_id', $lowStockProducts->pluck('id'))
            ->selectRaw('purchase_order_items.product_id, MAX(purchase_orders.supplier_id) as supplier_id')
            ->groupBy('purchase_order_items.product_id')
            ->pluck('supplier_id', 'product_id');

        $lastSupplierByMaterial = DB::table('purchase_order_material_items')
            ->join('purchase_orders', 'purchase_order_material_items.purchase_order_id', '=', 'purchase_orders.id')
            ->whereIn('purchase_order_material_items.raw_material_id', $lowStockMaterials->pluck('id'))
            ->selectRaw('purchase_order_material_items.raw_material_id, MAX(purchase_orders.supplier_id) as supplier_id')
            ->groupBy('purchase_order_material_items.raw_material_id')
            ->pluck('supplier_id', 'raw_material_id');

        $defaultSupplierId = Supplier::where('active', true)->orderBy('id')->value('id');
        if (! $defaultSupplierId) {
            $this->warn('Tidak ada supplier aktif.');

            return self::SUCCESS;
        }

        // Kelompokkan produk dan bahan baku per (outlet, supplier).
        $groups = [];
        foreach ($lowStockProducts as $product) {
            $outletId = $product->outlet_id ?: $fallbackOutletId;
            $supplierId = $lastSupplierByProduct[$product->id] ?? $defaultSupplierId;
            $key = $outletId.':'.$supplierId;
            $groups[$key] ??= ['products' => [], 'materials' => []];
            $groups[$key]['products'][] = $product;
        }
        foreach ($lowStockMaterials as $material) {
            $outletId = $material->outlet_id ?: $fallbackOutletId;
            $supplierId = $lastSupplierByMaterial[$material->id] ?? $defaultSupplierId;
            $key = $outletId.':'.$supplierId;
            $groups[$key] ??= ['products' => [], 'materials' => []];
            $groups[$key]['materials'][] = $material;
        }

        $poCount = 0;
        $itemCount = 0;
        foreach ($groups as $key => $group) {
            [$outletId, $supplierId] = explode(':', $key);
            $products = $group['products'];
            $materials = $group['materials'];

            if (! $this->option('force') && PurchaseOrder::whereDate('created_at', $today)
                    ->where('outlet_id', $outletId)
                    ->where('supplier_id', $supplierId)
                    ->where('notes', 'like', 'Auto-generated:%')->exists()) {
                continue;
            }

            DB::transaction(function () use ($outletId, $supplierId, $products, $materials, $systemUserId, &$poCount, &$itemCount) {
                $count = count($products) + count($materials);
                $po = PurchaseOrder::create([
                    'po_number' => PurchaseOrder::generateNumber(),
                    'supplier_id' => $supplierId,
                    'outlet_id' => $outletId,
                    'user_id' => $systemUserId,
                    'total_amount' => 0,
                    'status' => 'draft',
                    'notes' => 'Auto-generated: '.$count.' item stok rendah',
                ]);

                $total = 0;
                foreach ($products as $product) {
                    $qty = (int) $product->max_stock - (int) $product->current_stock;
                    if ($qty <= 0) {
                        $qty = max(10, (int) $product->min_stock * 2);
                    }
                    $subtotal = $qty * (float) $product->cost_price;
                    PurchaseOrderItem::create([
                        'purchase_order_id' => $po->id,
                        'product_id' => $product->id,
                        'quantity' => $qty,
                        'unit_price' => $product->cost_price,
                        'subtotal' => $subtotal,
                    ]);
                    $total += $subtotal;
                }

                foreach ($materials as $material) {
                    $qty = max(
                        (float) $material->min_stock * 2 - (float) $material->current_stock,
                        (float) $material->min_stock
                    );
                    if ($qty <= 0) {
                        continue;
                    }
                    $unitCost = (float) $material->cost_per_unit;
                    $subtotal = round($qty * $unitCost, 2);
                    PurchaseOrderMaterialItem::create([
                        'purchase_order_id' => $po->id,
                        'raw_material_id' => $material->id,
                        'quantity' => $qty,
                        'unit_price' => $unitCost,
                        'subtotal' => $subtotal,
                    ]);
                    $total += $subtotal;
                }

                $po->update(['total_amount' => $total]);
                $poCount++;
                $itemCount += $count;
                $this->info("PO #{$po->po_number}: outlet #{$outletId}, supplier #{$supplierId}, {$count} item, Rp ".number_format($total, 0, ',', '.'));
            });
        }

        if ($poCount > 0) {
            foreach (User::notifyTargets(['*', 'view-pembelian'])->where('active', true)->get() as $user) {
                $user->notify(new OperationalAlert(
                    'PO Otomatis Dibuat',
                    "{$poCount} draft PO otomatis untuk {$itemCount} produk/bahan baku stok rendah. Periksa sebelum dikirim ke supplier.",
                    'warning',
                ));
            }
        }

        $this->info("Done. {$poCount} PO(s) generated.");

        return self::SUCCESS;
    }
}
