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
    public static function calculateVersionCost(RecipeVersion $version): RecipeVersion
    {
        return DB::transaction(function () use ($version) {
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
                $qty = (float) $item->quantity * (1 + (float) $item->waste_percent / 100);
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
                $headers = $item->product?->recipeHeaders;
                if (! $headers || $headers->isEmpty()) {
                    continue;
                }

                $header = $headers->firstWhere('status', 'active') ?? $headers->first();
                $version = $header->versions()->where('status', 'active')->latest()->first()
                    ?? $header->versions()->latest()->first();
                if (! $version) {
                    continue;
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
                    $need = (float) $ri->quantity * (float) $item->quantity;
                    if ($need <= 0) {
                        continue;
                    }
                    static::deductMaterial($order, $ri->raw_material_id, $need, 'recipe_consume', $order->id, 'Konsumsi resep '.$header->name.' untuk order #'.$order->order_number);
                }
            }
        });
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
            $remaining = $qty;

            if ($material->track_batch) {
                $batches = IngredientBatch::where('raw_material_id', $material->id)
                    ->where('outlet_id', $outletId)
                    ->where('status', 'available')
                    ->where('quantity_remaining', '>', 0)
                    ->where(function ($q) {
                        $q->whereNull('expiry_date')->orWhere('expiry_date', '>=', today());
                    })
                    ->orderByRaw('COALESCE(expiry_date, DATE_ADD(CURDATE(), INTERVAL 10 YEAR)) ASC')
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
