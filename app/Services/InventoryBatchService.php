<?php

namespace App\Services;

use App\Models\FoodWastage;
use App\Models\FoodWastageItem;
use App\Models\IngredientBatch;
use App\Models\IngredientMovement;
use App\Models\RawMaterial;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Pusat otomatisasi FIFO/FEFO bahan baku:
 * - semua stok masuk membuat batch (opening/purchase/transfer/opname),
 * - semua stok keluar memotong batch FEFO (expiry terdekat) lalu FIFO (received_date),
 * - setiap layer menulis ingredient_movements berisi batch, qty, dan biaya aktual.
 */
class InventoryBatchService
{
    /** Buat batch opening dari saldo stok yang belum punya batch (idempoten). */
    public static function ensureOpeningBatch(RawMaterial $material, ?string $type = 'opening', ?string $notes = null, ?int $userId = null): ?IngredientBatch
    {
        if (! $material->track_batch || (float) $material->current_stock <= 0) {
            return null;
        }

        $exists = IngredientBatch::withoutGlobalScopes()
            ->where('raw_material_id', $material->id)
            ->where('outlet_id', $material->outlet_id)
            ->exists();
        if ($exists) {
            return null;
        }

        return DB::transaction(function () use ($material, $type, $notes, $userId) {
            $qty = (float) $material->current_stock;
            $cost = (float) ($material->cost_per_unit ?? 0);

            $batch = IngredientBatch::withoutGlobalScopes()->create([
                'raw_material_id' => $material->id,
                'outlet_id' => $material->outlet_id,
                'batch_number' => static::uniqueBatchNumber('OPEN-'.now()->format('Ymd').'-'.$material->id),
                'quantity_received' => $qty,
                'quantity_remaining' => $qty,
                'unit_cost' => $cost,
                'received_date' => today(),
                'expiry_date' => null,
                'status' => 'available',
            ]);

            IngredientMovement::withoutGlobalScopes()->create([
                'raw_material_id' => $material->id,
                'outlet_id' => $material->outlet_id,
                'ingredient_batch_id' => $batch->id,
                'unit_cost' => $cost,
                'total_cost' => round($qty * $cost, 2),
                'type' => $type,
                'quantity' => $qty,
                'balance_after' => $qty,
                'reference_type' => $type,
                'notes' => $notes ?? ('Saldo awal batch '.$batch->batch_number),
                'created_by' => $userId,
            ]);

            return $batch;
        });
    }

    /**
     * Terima stok bahan (manual/PO/transfer/opname).
     * $options: type, reference_type, reference_id, reference_number, notes,
     * received_date, expiry_date, batch_number, purchase_order_id, supplier_id,
     * created_by, sync_cost (bool), force_track (bool).
     */
    public static function receive(RawMaterial $material, float $qty, float $unitCost, array $options = []): ?IngredientBatch
    {
        if ($qty <= 0) {
            return null;
        }

        return DB::transaction(function () use ($material, $qty, $unitCost, $options) {
            $material = RawMaterial::withoutGlobalScopes()->whereKey($material->id)->lockForUpdate()->firstOrFail();

            if (array_key_exists('force_track', $options) && $options['force_track']) {
                $material->track_batch = true;
                $material->saveQuietly();
            }

            $tracked = (bool) $material->track_batch;
            $batch = null;
            if ($tracked) {
                $batch = IngredientBatch::withoutGlobalScopes()->create([
                    'raw_material_id' => $material->id,
                    'outlet_id' => $material->outlet_id,
                    'batch_number' => ! empty($options['batch_number'])
                        ? $options['batch_number']
                        : static::uniqueBatchNumber('B-'.now()->format('Ymd')),
                    'quantity_received' => $qty,
                    'quantity_remaining' => $qty,
                    'unit_cost' => $unitCost,
                    'received_date' => ! empty($options['received_date']) ? $options['received_date'] : today(),
                    'expiry_date' => $options['expiry_date'] ?? null,
                    'purchase_order_id' => $options['purchase_order_id'] ?? null,
                    'supplier_id' => $options['supplier_id'] ?? null,
                    'status' => 'available',
                ]);
            }

            $newStock = (float) $material->current_stock + $qty;
            $material->current_stock = $newStock;
            if (! $tracked || ($options['sync_cost'] ?? true)) {
                if ($tracked) {
                    static::syncWeightedCost($material, $unitCost);
                } else {
                    $material->cost_per_unit = $unitCost;
                }
            }
            $material->saveQuietly();

            IngredientMovement::withoutGlobalScopes()->create([
                'raw_material_id' => $material->id,
                'outlet_id' => $material->outlet_id,
                'ingredient_batch_id' => $batch?->id,
                'unit_cost' => $unitCost,
                'total_cost' => round($qty * $unitCost, 2),
                'type' => $options['type'] ?? 'purchase',
                'quantity' => $qty,
                'balance_after' => $newStock,
                'reference_type' => $options['reference_type'] ?? ($options['type'] ?? 'purchase'),
                'reference_id' => $options['reference_id'] ?? null,
                'reference_number' => $options['reference_number'] ?? null,
                'notes' => $options['notes'] ?? null,
                'created_by' => $options['created_by'] ?? null,
            ]);

            return $batch;
        });
    }

    /**
     * Potong stok bahan dengan FEFO (expiry terdekat), lalu FIFO (received_date).
     * Mengembalikan layer batch yang terpakai beserta biaya aktualnya.
     *
     * @return array{quantity: float, total_cost: float, layers: array<int, array<string, mixed>>}
     */
    public static function deduct(RawMaterial $material, int $outletId, float $qty, string $refType = 'adjustment', ?int $refId = null, ?string $notes = null, array $options = []): array
    {
        if ($qty <= 0) {
            return ['quantity' => 0.0, 'total_cost' => 0.0, 'layers' => []];
        }

        return DB::transaction(function () use ($material, $outletId, $qty, $refType, $refId, $notes, $options) {
            $material = RawMaterial::withoutGlobalScopes()->whereKey($material->id)->lockForUpdate()->firstOrFail();
            $outletId = $outletId ?: (int) $material->outlet_id;
            $movementType = match ($refType) {
                'recipe_consume' => 'consume',
                'opname' => 'adjustment',
                default => $refType,
            };
            $createdBy = $options['created_by'] ?? null;
            $referenceNumber = $options['reference_number'] ?? null;
            $allowNegative = array_key_exists('allow_negative', $options)
                ? (bool) $options['allow_negative']
                : (bool) $material->allow_negative;

            $remaining = $qty;
            $runningStock = (float) $material->current_stock;
            $totalCost = 0.0;
            $layers = [];

            if (! (bool) $material->track_batch) {
                if ($runningStock - $qty < 0 && ! $allowNegative) {
                    throw ValidationException::withMessages([
                        'stock' => 'Stok bahan '.$material->name.' kurang ('.$runningStock.'/'.$qty.' terpenuhi).',
                    ]);
                }

                $unitCost = (float) $material->cost_per_unit;
                $layerCost = round($qty * $unitCost, 2);
                $runningStock -= $qty;
                $material->current_stock = round($runningStock, 4);
                $material->saveQuietly();

                IngredientMovement::withoutGlobalScopes()->create([
                    'raw_material_id' => $material->id,
                    'outlet_id' => $outletId,
                    'ingredient_batch_id' => null,
                    'unit_cost' => $unitCost,
                    'total_cost' => $layerCost,
                    'type' => $movementType,
                    'quantity' => $qty,
                    'balance_after' => round($runningStock, 4),
                    'reference_type' => $refType,
                    'reference_id' => $refId,
                    'reference_number' => $referenceNumber,
                    'notes' => $notes,
                    'created_by' => $createdBy,
                ]);

                return [
                    'quantity' => $qty,
                    'total_cost' => $layerCost,
                    'layers' => [[
                        'batch_id' => null,
                        'batch_number' => null,
                        'quantity' => $qty,
                        'unit_cost' => $unitCost,
                        'total_cost' => $layerCost,
                        'expiry_date' => null,
                        'received_date' => today()->toDateString(),
                    ]],
                ];
            }

            if ((bool) $material->track_batch) {
                // Pastikan bahan lama tanpa batch otomatis dibuatkan batch OPENING.
                $hasAnyBatch = IngredientBatch::withoutGlobalScopes()
                    ->where('raw_material_id', $material->id)
                    ->where('outlet_id', $outletId)
                    ->exists();
                if (! $hasAnyBatch && (float) $material->current_stock > 0) {
                    static::ensureOpeningBatch($material, 'opening', null, $createdBy);
                }

                // Batch kedaluwarsa otomatis dikarantina.
                IngredientBatch::withoutGlobalScopes()
                    ->where('raw_material_id', $material->id)
                    ->where('outlet_id', $outletId)
                    ->where('status', 'available')
                    ->whereNotNull('expiry_date')
                    ->whereDate('expiry_date', '<', today())
                    ->update(['status' => 'expired']);

                $batches = IngredientBatch::withoutGlobalScopes()
                    ->where('raw_material_id', $material->id)
                    ->where('outlet_id', $outletId)
                    ->where('status', 'available')
                    ->where('quantity_remaining', '>', 0)
                    ->where(function ($q) {
                        $q->whereNull('expiry_date')->orWhereDate('expiry_date', '>=', today());
                    })
                    ->orderByRaw('CASE WHEN expiry_date IS NULL THEN 1 ELSE 0 END ASC')
                    ->orderBy('expiry_date')
                    ->orderBy('received_date')
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get();

                foreach ($batches as $batch) {
                    if ($remaining <= 0.00001) {
                        break;
                    }
                    $available = (float) $batch->quantity_remaining;
                    $take = min($available, $remaining);
                    if ($take <= 0) {
                        continue;
                    }

                    $newRemaining = round($available - $take, 4);
                    $batch->quantity_remaining = $newRemaining;
                    if ($newRemaining <= 0.00001) {
                        $batch->status = 'depleted';
                    }
                    $batch->saveQuietly();

                    $unitCost = (float) $batch->unit_cost;
                    $layerCost = round($take * $unitCost, 2);
                    $totalCost += $layerCost;
                    $remaining -= $take;
                    $runningStock -= $take;

                    IngredientMovement::withoutGlobalScopes()->create([
                        'raw_material_id' => $material->id,
                        'outlet_id' => $outletId,
                        'ingredient_batch_id' => $batch->id,
                        'unit_cost' => $unitCost,
                        'total_cost' => $layerCost,
                        'type' => $movementType,
                        'quantity' => $take,
                        'balance_after' => round($runningStock, 4),
                        'reference_type' => $refType,
                        'reference_id' => $refId,
                        'reference_number' => $referenceNumber,
                        'notes' => $notes,
                        'created_by' => $createdBy,
                    ]);

                    $layers[] = [
                        'batch_id' => $batch->id,
                        'batch_number' => $batch->batch_number,
                        'quantity' => $take,
                        'unit_cost' => $unitCost,
                        'total_cost' => $layerCost,
                        'expiry_date' => $batch->expiry_date?->toDateString(),
                        'received_date' => $batch->received_date?->toDateString(),
                    ];
                }
            }

            if ($remaining > 0.00001) {
                if (! $allowNegative) {
                    throw ValidationException::withMessages([
                        'stock' => 'Stok bahan '.$material->name.' kurang ('.round($qty - $remaining, 4).'/'.$qty.' terpenuhi).',
                    ]);
                }

                $unitCost = (float) $material->cost_per_unit;
                $layerCost = round($remaining * $unitCost, 2);
                $totalCost += $layerCost;
                $runningStock -= $remaining;

                IngredientMovement::withoutGlobalScopes()->create([
                    'raw_material_id' => $material->id,
                    'outlet_id' => $outletId,
                    'ingredient_batch_id' => null,
                    'unit_cost' => $unitCost,
                    'total_cost' => $layerCost,
                    'type' => $movementType,
                    'quantity' => $remaining,
                    'balance_after' => round($runningStock, 4),
                    'reference_type' => $refType,
                    'reference_id' => $refId,
                    'reference_number' => $referenceNumber,
                    'notes' => $notes,
                    'created_by' => $createdBy,
                ]);

                $layers[] = [
                    'batch_id' => null,
                    'batch_number' => null,
                    'quantity' => $remaining,
                    'unit_cost' => $unitCost,
                    'total_cost' => $layerCost,
                    'expiry_date' => null,
                    'received_date' => today()->toDateString(),
                ];
                $remaining = 0.0;
            }

            $material->current_stock = round($runningStock, 4);
            if ((bool) $material->track_batch) {
                static::syncWeightedCost($material);
            }
            $material->saveQuietly();

            return ['quantity' => $qty, 'total_cost' => round($totalCost, 2), 'layers' => $layers];
        });
    }

    /**
     * Set stok aktual bahan (opname/manual): selisih plus dibuat batch,
     * selisih minus dipotong FEFO/FIFO. Return data perubahan.
     */
    public static function adjustTo(RawMaterial $material, float $actualStock, string $refType = 'adjustment', ?int $refId = null, ?string $notes = null, array $options = []): array
    {
        return DB::transaction(function () use ($material, $actualStock, $refType, $refId, $notes, $options) {
            $material = RawMaterial::withoutGlobalScopes()->whereKey($material->id)->lockForUpdate()->firstOrFail();
            $delta = round($actualStock - (float) $material->current_stock, 4);

            if (abs($delta) < 0.00001) {
                return ['quantity' => 0.0, 'total_cost' => 0.0, 'layers' => []];
            }

            if ($delta > 0) {
                $unitCost = array_key_exists('unit_cost', $options)
                    ? (float) $options['unit_cost']
                    : static::latestUnitCost($material);
                $batch = static::receive($material, $delta, $unitCost, array_merge($options, [
                    'type' => 'adjustment',
                    'reference_type' => $refType,
                    'reference_id' => $refId,
                    'notes' => $notes,
                    'received_date' => $options['received_date'] ?? today(),
                ]));

                return [
                    'quantity' => $delta,
                    'total_cost' => round($delta * $unitCost, 2),
                    'layers' => [[
                        'batch_id' => $batch?->id,
                        'batch_number' => $batch?->batch_number,
                        'quantity' => $delta,
                        'unit_cost' => $unitCost,
                        'total_cost' => round($delta * $unitCost, 2),
                        'expiry_date' => $batch?->expiry_date?->toDateString(),
                        'received_date' => $batch?->received_date?->toDateString(),
                    ]],
                ];
            }

            return static::deduct($material, (int) $material->outlet_id, abs($delta), $refType, $refId, $notes, array_merge($options, [
                'allow_negative' => true,
            ]));
        });
    }

    /**
     * Transfer bahan antar outlet: potong batch asal (FEFO/FIFO) lalu
     * buat batch di outlet tujuan dengan expiry dan biaya layer yang sama.
     */
    public static function transferBetweenOutlets(RawMaterial $material, int $toOutletId, float $qty, ?int $userId = null, ?string $notes = null): array
    {
        if ($qty <= 0) {
            throw ValidationException::withMessages(['quantity' => 'Qty transfer harus lebih dari 0.']);
        }
        if ((int) $toOutletId === (int) $material->outlet_id) {
            throw ValidationException::withMessages(['to_outlet_id' => 'Outlet tujuan sama dengan asal.']);
        }

        return DB::transaction(function () use ($material, $toOutletId, $qty, $userId, $notes) {
            $source = RawMaterial::withoutGlobalScopes()->whereKey($material->id)->lockForUpdate()->firstOrFail();
            $transferNo = 'TRM-'.now()->format('Ymd').'-'.strtoupper(substr(uniqid(), -4));

            $deducted = static::deduct(
                $source,
                (int) $source->outlet_id,
                $qty,
                'transfer_out',
                null,
                'Transfer ke outlet #'.$toOutletId.' ['.$transferNo.']'.($notes ? ' - '.$notes : ''),
                ['reference_number' => $transferNo, 'created_by' => $userId]
            );

            $dest = RawMaterial::withoutGlobalScopes()
                ->where('outlet_id', $toOutletId)
                ->where('code', $source->code)
                ->first();
            if (! $dest) {
                $dest = $source->replicate(['current_stock']);
                $dest->outlet_id = $toOutletId;
                $dest->current_stock = 0;
                $dest->save();
            }

            foreach ($deducted['layers'] as $layer) {
                $layerQty = (float) ($layer['quantity'] ?? 0);
                if ($layerQty <= 0) {
                    continue;
                }
                static::receive(
                    $dest->fresh(),
                    $layerQty,
                    (float) ($layer['unit_cost'] ?? $source->cost_per_unit),
                    [
                        'type' => 'transfer_in',
                        'reference_type' => 'transfer',
                        'reference_number' => $transferNo,
                        'notes' => 'Transfer dari outlet #'.$source->outlet_id.' ('.$source->code.')'
                            .(! empty($layer['batch_number']) ? ' batch '.$layer['batch_number'] : ''),
                        'received_date' => today(),
                        'expiry_date' => $layer['expiry_date'] ?? null,
                        'created_by' => $userId,
                        'force_track' => (bool) $source->track_batch,
                        'sync_cost' => true,
                    ]
                );
            }

            return [
                'transfer_number' => $transferNo,
                'source' => $source->fresh(),
                'destination' => $dest->fresh(),
                'deducted' => $deducted,
            ];
        });
    }

    /**
     * Catat food waste + potong batch FEFO/FIFO + simpan biaya aktual.
     */
    public static function recordWaste(RawMaterial $material, float $qty, string $wasteDate, string $reason, ?string $notes = null, ?int $userId = null): FoodWastage
    {
        return DB::transaction(function () use ($material, $qty, $wasteDate, $reason, $notes, $userId) {
            $material = RawMaterial::withoutGlobalScopes()->whereKey($material->id)->lockForUpdate()->firstOrFail();

            $wastage = FoodWastage::create([
                'outlet_id' => $material->outlet_id,
                'recorded_by' => $userId,
                'waste_date' => $wasteDate,
                'reason' => $reason,
                'notes' => $notes,
                'total_cost' => 0,
                'status' => 'recorded',
            ]);

            $deducted = static::deduct(
                $material,
                (int) $material->outlet_id,
                $qty,
                'waste',
                (int) $wastage->id,
                'Waste '.$reason.' #'.$wastage->id,
                ['created_by' => $userId]
            );
            $totalCost = (float) $deducted['total_cost'];
            $unitCost = $qty > 0 ? round($totalCost / $qty, 2) : 0.0;

            $wastage->update(['total_cost' => $totalCost]);
            FoodWastageItem::create([
                'food_wastage_id' => $wastage->id,
                'raw_material_id' => $material->id,
                'quantity' => $qty,
                'unit_id' => $material->unit_id,
                'unit_cost' => $unitCost,
                'total_cost' => $totalCost,
            ]);

            return $wastage->fresh('items');
        });
    }

    /** Harga rata-rata tertimbang batch aktif yang belum kedaluwarsa. */
    public static function syncWeightedCost(RawMaterial $material, ?float $fallbackCost = null): void
    {
        $batches = IngredientBatch::withoutGlobalScopes()
            ->where('raw_material_id', $material->id)
            ->where('outlet_id', $material->outlet_id)
            ->where('status', 'available')
            ->where('quantity_remaining', '>', 0)
            ->where(function ($q) {
                $q->whereNull('expiry_date')->orWhereDate('expiry_date', '>=', today());
            })
            ->get(['quantity_remaining', 'unit_cost']);

        $qty = (float) $batches->sum('quantity_remaining');
        if ($qty > 0) {
            $value = $batches->sum(fn ($b) => (float) $b->quantity_remaining * (float) $b->unit_cost);
            $material->cost_per_unit = round($value / $qty, 2);
        } elseif ($fallbackCost !== null) {
            $material->cost_per_unit = round($fallbackCost, 2);
        }
    }

    public static function latestUnitCost(RawMaterial $material): float
    {
        $cost = IngredientBatch::withoutGlobalScopes()
            ->where('raw_material_id', $material->id)
            ->where('outlet_id', $material->outlet_id)
            ->where('quantity_remaining', '>', 0)
            ->orderByDesc('received_date')
            ->orderByDesc('id')
            ->value('unit_cost');

        return $cost !== null ? (float) $cost : (float) $material->cost_per_unit;
    }

    protected static function uniqueBatchNumber(string $base): string
    {
        $prefix = mb_substr($base, 0, 45);
        $candidate = $prefix;
        $i = 1;
        while (IngredientBatch::withoutGlobalScopes()->where('batch_number', $candidate)->exists()) {
            $candidate = $prefix.'-'.$i++;
        }

        return mb_substr($candidate, 0, 50);
    }
}
