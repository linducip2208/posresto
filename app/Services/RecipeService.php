<?php

namespace App\Services;

use App\Models\IngredientBatch;
use App\Models\IngredientMovement;
use App\Models\Order;
use App\Models\RecipeHeader;
use App\Models\RecipeVersion;
use App\Models\StockMovement;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Resep dan food costing: hitung biaya, konsumsi bahan dengan FIFO/FEFO,
 * pencatatan waste. Tidak pernah mengembalikan bahan matang ke stok.
 */
class RecipeService
{
    /** Hitung dan simpan costing versi resep dari recipe_items aktif. */
    public static function calculateVersionCost(RecipeVersion $version, array $visited = []): RecipeVersion
    {
        return DB::transaction(function () use ($version, $visited) {
            $version->loadMissing('header');
            $items = \App\Models\RecipeItem::where('recipe_version_id', $version->id)
                ->with('rawMaterial')
                ->get();

            if ($items->isEmpty()) {
                // Fallback: item tanpa versi (resep lama) milik header yang sama.
                $items = \App\Models\RecipeItem::whereNull('recipe_version_id')
                    ->whereHas('recipeHeader', fn ($q) => $q->where('id', $version->header->id))
                    ->with('rawMaterial')
                    ->get();
            }

            $total = 0;
            foreach ($items as $item) {
                $cost = (float) ($item->rawMaterial?->cost_per_unit ?? 0);
                // Bahan setengah-jadi: pakai biaya sub-resep aktif (rekursif, anti-siklus).
                $material = $item->rawMaterial;
                // Harga bahan per SATUAN STOK; qty resep dikonversi dulu.
                $qtyInStockUnit = static::convertQty(
                    $item->unit_id ?? null,
                    $material?->unit_id ?? null,
                    (float) $item->quantity,
                    'resep id '.$version->header_id
                );
                if ($material && $material->is_semi_finished && $material->product_id && ! in_array($material->id, $visited, true)) {
                    $subVersion = \App\Models\RecipeVersion::whereHas('header', fn ($q) => $q->where('product_id', $material->product_id))
                        ->where('status', 'active')->latest()->first()
                        ?? \App\Models\RecipeVersion::whereHas('header', fn ($q) => $q->where('product_id', $material->product_id))->latest()->first();
                    if ($subVersion) {
                        $subVersion = static::calculateVersionCost($subVersion, [...$visited, $material->id]);
                        $cost = (float) $subVersion->cost_per_serving;
                    }
                }
                $qty = (float) ($qtyInStockUnit ?? $item->quantity) * (1 + (float) $item->waste_percent / 100);
                $line = $qty * $cost;
                $item->update(['cost_snapshot' => round($line, 2)]);
                $total += $line;
            }

            $loss = 1 + ((float) ($version->header->preparation_loss_percent ?? 0) + (float) ($version->header->cooking_loss_percent ?? 0)) / 100;
            $totalWithLoss = $total * $loss;
            $yield = max((float) $version->yield_quantity, 0.0001);
            $perServing = $totalWithLoss / $yield;

            $version->update([
                'total_cost' => round($totalWithLoss, 2),
                'cost_per_serving' => round($perServing, 2),
            ]);

            // Single source of truth = BOM: versi AKTIF mendorong harga
            // pokok produk agar HPP jurnal tetap benar. Jangan timpa dengan
            // NOL (bahan belum ada harga) — nol akan men-Nol-kan HPP.
            if ($version->status === 'active' && $version->header?->product_id && (float) $perServing > 0) {
                \App\Models\Product::whereKey($version->header->product_id)
                    ->update(['cost_price' => round($perServing, 2)]);
            } elseif ($version->status === 'active') {
                \Illuminate\Support\Facades\Log::warning("Resep {$version->id} aktif tapi food cost Rp 0 — cek harga bahan.");
            }

            return $version->fresh();
        });
    }

    /**
     * Konsumsi bahan untuk order yang selesai. Dipanggil sekali per order.
     * Aturan: sebelum produksi → boleh restore; sesudah matang → tidak restore.
     */
    public static function consumeForOrder(Order $order): void
    {
        $order->loadMissing('orderItems.product.recipeHeaders.versions');

        DB::transaction(function () use ($order) {
            // Idempotency: jangan konsumsi dua kali untuk order yang sama.
            $already = IngredientMovement::where('reference_type', 'recipe_consume')
                ->where('reference_id', $order->id)
                ->exists();
            if ($already) {
                return;
            }

            foreach ($order->orderItems as $item) {
                static::consumeProductQty($order, (int) $item->product_id, (float) $item->quantity, $order->order_number, 0);
            }

            // Stok tampil menu mengikuti sisa bahan (anti angka ngaco di kasir).
            $seen = [];
            foreach ($order->orderItems as $item) {
                $pid = (int) $item->product_id;
                if (isset($seen[$pid])) {
                    continue;
                }
                $seen[$pid] = true;
                if ($p = \App\Models\Product::find($pid)) {
                    static::syncMenuStock($p);
                }
            }
        });
    }

    /**
     * Porsi maksimal yang bisa dibuat dari stok bahan saat ini (BOM).
     * Cerminan consumeProductQty: kombo diledakkan, sub-resep diikuti,
     * item opsional diabaikan, waste dihitung, satuan dikonversi.
     * Return null bila produk tidak punya resep (stok manual, jangan diubah).
     */
    public static function maxServings(\App\Models\Product $product, int $depth = 0, array $visited = []): ?int
    {
        if ($depth > 3 || in_array($product->id, $visited, true)) {
            return 0;
        }

        if ($product->is_combo) {
            $combo = \App\Models\MenuCombo::with('items.product')->where('product_id', $product->id)->where('active', true)->first();
            if ($combo && $combo->items->isNotEmpty()) {
                $min = null;
                foreach ($combo->items as $ci) {
                    if (! $ci->product || (float) $ci->quantity <= 0) {
                        continue;
                    }
                    $s = static::maxServings($ci->product, $depth + 1, [...$visited, $product->id]);
                    if ($s === null) {
                        continue;
                    }
                    $min = $min === null ? (int) floor($s / (float) $ci->quantity) : min($min, (int) floor($s / (float) $ci->quantity));
                }

                return $min;
            }

            return null;
        }

        $headers = $product->relationLoaded('recipeHeaders')
            ? $product->recipeHeaders
            : $product->recipeHeaders()->get();
        if ($headers->isEmpty()) {
            return null;
        }

        $header = $headers->firstWhere('status', 'active') ?? $headers->first();
        $version = $header->versions()->where('status', 'active')->latest()->first()
            ?? $header->versions()->latest()->first();
        if (! $version) {
            return null;
        }

        $items = \App\Models\RecipeItem::where(function ($q) use ($version, $header) {
            $q->where('recipe_version_id', $version->id)
                ->orWhere(function ($q2) use ($header) {
                    $q2->whereNull('recipe_version_id')->whereHas('recipeHeader', fn ($qq) => $qq->where('id', $header->id));
                });
        })->with('rawMaterial')->get();

        $min = null;
        foreach ($items as $ri) {
            if ($ri->is_optional || (float) $ri->quantity <= 0) {
                continue;
            }
            $avail = static::servingsFromItem($product, $ri, $depth, [...$visited, $product->id]);
            if ($avail === null) {
                continue;
            }
            $min = $min === null ? $avail : min($min, $avail);
        }

        return $min;
    }

    /** Porsi dari satu baris BOM (mengikuti sub-resep bila bahan setengah-jadi). */
    protected static function servingsFromItem(\App\Models\Product $product, \App\Models\RecipeItem $ri, int $depth, array $visited): ?int
    {
        $material = $ri->rawMaterial;
        if ($depth < 3 && $material && $material->is_semi_finished && $material->product_id && ! in_array($material->id, $visited, true)) {
            $sub = \App\Models\Product::find($material->product_id);
            if ($sub) {
                $subHeader = \App\Models\RecipeHeader::where('product_id', $sub->id)->where('status', 'active')->first()
                    ?? \App\Models\RecipeHeader::where('product_id', $sub->id)->latest()->first();
                $subVersion = $subHeader?->versions()->where('status', 'active')->latest()->first()
                    ?? $subHeader?->versions()->latest()->first();
                if ($subHeader && $subVersion) {
                    $yield = max((float) $subVersion->yield_quantity, 0.0001);
                    $s = static::maxServings($sub, $depth + 1, [...$visited, $material->id]);
                    if ($s !== null) {
                        return (int) floor($s / $yield);
                    }
                }
            }
        }

        if (! $material) {
            return 0;
        }
        $need = (float) $ri->quantity * (1 + (float) $ri->waste_percent / 100);
        if ($need <= 0) {
            return null;
        }
        $need = static::convertQty($ri->unit_id ?? null, $material->unit_id, $need, "cek porsi {$product->name}");
        $stock = static::effectiveMaterialStock($material, (int) $product->outlet_id);

        return (int) floor($stock / $need);
    }

    /** Stok bahan yang benar-benar bisa dipakai (batch aktif non-kedaluarsa bila dilacak). */
    public static function effectiveMaterialStock(\App\Models\RawMaterial $material, int $outletId): float
    {
        if ($material->track_batch && $outletId > 0) {
            return (float) \App\Models\IngredientBatch::where('raw_material_id', $material->id)
                ->where('outlet_id', $outletId)
                ->where('status', 'available')
                ->where('quantity_remaining', '>', 0)
                ->where(function ($q) {
                    $q->whereNull('expiry_date')->orWhere('expiry_date', '>=', today());
                })
                ->sum('quantity_remaining');
        }

        return max(0.0, (float) $material->current_stock);
    }

    /**
     * Samakan stok tampil menu dengan porsi maksimal dari BOM.
     * Dipanggil setelah konsumsi/terima/opname bahan. Return null bila
     * produk tidak beresep (stok manual, tidak disentuh).
     */
    public static function syncMenuStock(\App\Models\Product $product): ?int
    {
        $s = static::maxServings($product->fresh() ?? $product);
        if ($s === null) {
            return null;
        }
        $product->current_stock = max(0, $s);
        $product->saveQuietly();

        return max(0, $s);
    }

    /** Samakan semua menu beresep di satu outlet (dipakai seeder, command, scheduler). */
    public static function syncOutletMenus(int $outletId): array
    {
        $ok = 0;
        $none = 0;
        foreach (\App\Models\Product::where('outlet_id', $outletId)->where('active', true)->get() as $p) {
            $s = static::syncMenuStock($p);
            if ($s === null) {
                $none++;
            } else {
                $ok++;
            }
        }

        return ['synced' => $ok, 'manual' => $none];
    }

    /**
     * Konversi qty antar satuan via unit_conversions.
     * Konvensi: 1 from_unit = conversion_rate to_unit (mis. 1 kg = 1000 g).
     * Tanpa baris konversi: warning + pakai angka apa adanya (terlihat di log).
     */
    public static function convertQty(?int $fromUnitId, ?int $toUnitId, float $qty, string $context = ''): float
    {
        if (! $fromUnitId || ! $toUnitId || (int) $fromUnitId === (int) $toUnitId || $qty == 0) {
            return $qty;
        }
        $conv = \App\Models\UnitConversion::where('from_unit_id', $fromUnitId)
            ->where('to_unit_id', $toUnitId)
            ->first();
        if (! $conv || (float) $conv->conversion_rate <= 0) {
            \Illuminate\Support\Facades\Log::warning("Resep tanpa konversi satuan: unit {$fromUnitId} -> {$toUnitId} {$context}; dipakai 1:1, perbaiki data master.");
            return $qty;
        }

        return $qty * (float) $conv->conversion_rate;
    }

    /**
     * Konsumsi resep satu produk sebanyak qty (satuan resep).
     * Kombo (is_combo) diledakkan ke tiap isi paket — dapur hanya masak
     * komponennya, jadi bahan yang berkurang adalah bahan komponen.
     */
    protected static function consumeProductQty(Order $order, int $productId, float $qty, string $context, int $depth): void
    {
        if ($qty <= 0 || $depth > 3) {
            return;
        }

        $product = \App\Models\Product::find($productId);
        if (! $product) {
            return;
        }

        if ($product->is_combo) {
            $combo = \App\Models\MenuCombo::with('items.product')->where('product_id', $product->id)->where('active', true)->first();
            if ($combo && $combo->items->isNotEmpty()) {
                foreach ($combo->items as $ci) {
                    static::consumeProductQty($order, (int) $ci->product_id, (float) $ci->quantity * $qty, $context.' [kombo '.$combo->name.']', $depth + 1);
                }

                return;
            }
        }

        $headers = $product->recipeHeaders;
        if (! $headers || $headers->isEmpty()) {
            return;
        }

        $header = $headers->firstWhere('status', 'active') ?? $headers->first();
        $version = $header->versions()->where('status', 'active')->latest()->first()
            ?? $header->versions()->latest()->first();
        if (! $version) {
            return;
        }

        $recipeItems = \App\Models\RecipeItem::where(function ($q) use ($version, $header) {
            $q->where('recipe_version_id', $version->id)
                ->orWhere(function ($q2) use ($header) {
                    $q2->whereNull('recipe_version_id')->whereHas('recipeHeader', fn ($qq) => $qq->where('id', $header->id));
                });
        })->with('rawMaterial')->get();

        foreach ($recipeItems as $ri) {
            if ($ri->is_optional) {
                continue;
            }
            $need = (float) $ri->quantity * $qty;
            if ($need <= 0) {
                continue;
            }
            // Satuan resep -> satuan stok bahan (mis. resep pakai gram, stok kg).
            $need = static::convertQty($ri->unit_id ?? null, $ri->rawMaterial?->unit_id, $need, "resep {$header->name}");
            static::consumeMaterialRecursive($order, $ri, $need, $header->name.' untuk order #'.$context, 0, []);
        }
    }

    /**
     * Konsumsi satu bahan; bila bahan setengah-jadi tertaut ke produk
     * beresep aktif, ledakkan ke komponennya (maks 3 level, anti-siklus).
     */
    protected static function consumeMaterialRecursive(Order $order, \App\Models\RecipeItem $ri, float $need, string $context, int $depth, array $visited): void
    {
        $material = $ri->rawMaterial;
        if ($depth < 3 && $material && $material->is_semi_finished && $material->product_id && ! in_array($material->id, $visited, true)) {
            $subHeader = \App\Models\RecipeHeader::where('product_id', $material->product_id)->where('status', 'active')->first()
                ?? \App\Models\RecipeHeader::where('product_id', $material->product_id)->latest()->first();
            $subVersion = $subHeader?->versions()->where('status', 'active')->latest()->first()
                ?? $subHeader?->versions()->latest()->first();
            if ($subHeader && $subVersion) {
                $yield = max((float) $subVersion->yield_quantity, 0.0001);
                $scale = $need / $yield;
                $components = \App\Models\RecipeItem::where('recipe_version_id', $subVersion->id)->with('rawMaterial')->get();
                if ($components->isNotEmpty()) {
                    foreach ($components as $comp) {
                        if ($comp->is_optional) {
                            continue;
                        }
                        // Waste tiap komponen diterapkan di level leaf (sekali saja).
                        $compNeed = (float) $comp->quantity * $scale;
                        if ($compNeed > 0) {
                            static::consumeMaterialRecursive($order, $comp, $compNeed, $subHeader->name.' (sub-resep '.$context.')', $depth + 1, [...$visited, $material->id]);
                        }
                    }

                    return;
                }
            }
        }

        $need *= (1 + (float) $ri->waste_percent / 100);
        static::deductMaterial($order, $ri->raw_material_id, $need, 'recipe_consume', $order->id, 'Konsumsi resep '.$context);
    }

    /** Kurangi stok bahan dengan FIFO/FEFO batch bila dilacak, else current_stock. */
    public static function deductMaterial(Order|int $orderOrOutlet, int $rawMaterialId, float $qty, string $refType = 'adjustment', ?int $refId = null, ?string $notes = null): void
    {
        $material = \App\Models\RawMaterial::find($rawMaterialId);
        if (! $material) {
            throw ValidationException::withMessages(['raw_material_id' => 'Bahan baku tidak ditemukan.']);
        }

        $outletId = $orderOrOutlet instanceof Order ? $orderOrOutlet->outlet_id : (int) $orderOrOutlet;

        DB::transaction(function () use ($material, $outletId, $qty, $refType, $refId, $notes) {
            // Karantina otomatis: batch kedaluwarsa tidak boleh dipakai lagi.
            IngredientBatch::where('raw_material_id', $material->id)
                ->where('outlet_id', $outletId)
                ->where('status', 'available')
                ->whereNotNull('expiry_date')
                ->whereDate('expiry_date', '<', today())
                ->update(['status' => 'expired']);
            $remaining = $qty;

            if ($material->track_batch) {
                $batches = IngredientBatch::where('raw_material_id', $material->id)
                    ->where('outlet_id', $outletId)
                    ->where('status', 'available')
                    ->where('quantity_remaining', '>', 0)
                    ->where(function ($q) {
                        $q->whereNull('expiry_date')->orWhere('expiry_date', '>=', today());
                    })
                    ->orderByRaw(
                        DB::connection()->getDriverName() === 'sqlite'
                            ? "COALESCE(expiry_date, date('now', '+10 years')) ASC"
                            : 'COALESCE(expiry_date, DATE_ADD(CURDATE(), INTERVAL 10 YEAR)) ASC'
                    )
                    ->orderBy('received_date')
                    ->lockForUpdate()
                    ->get();

                foreach ($batches as $batch) {
                    if ($remaining <= 0) {
                        break;
                    }
                    $take = min((float) $batch->quantity_remaining, $remaining);
                    $batch->decrement('quantity_remaining', $take);
                    if ((float) $batch->fresh()->quantity_remaining <= 0) {
                        $batch->update(['status' => 'depleted']);
                    }
                    $remaining -= $take;
                }

                if ($remaining > 0.0001 && ! $material->allow_negative) {
                    throw ValidationException::withMessages(['stock' => 'Stok bahan '.$material->name.' kurang ('.($qty - $remaining).'/'.$qty.' terpenuhi).']);
                }
            }

            $material->refresh();
            $newStock = (float) $material->current_stock - $qty;
            if ($newStock < 0 && ! $material->allow_negative) {
                throw ValidationException::withMessages(['stock' => 'Stok bahan '.$material->name.' tidak mencukupi.']);
            }
            $material->update(['current_stock' => $newStock]);
            $balanceAfter = (float) $material->fresh()->current_stock;

            IngredientMovement::create([
                'raw_material_id' => $material->id,
                'outlet_id' => $outletId,
                'type' => $refType === 'recipe_consume' ? 'consume' : $refType,
                'quantity' => $qty,
                'balance_after' => $balanceAfter,
                'reference_type' => $refType,
                'reference_id' => $refId,
                'notes' => $notes ?? 'Konsumsi bahan '.$material->name,
            ]);
        });
    }
}
