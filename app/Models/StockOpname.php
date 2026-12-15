<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Traits\HasOutletScope;

class StockOpname extends Model
{
    use HasFactory, HasOutletScope;

    protected $fillable = [
        'opname_number', 'outlet_id', 'user_id', 'status', 'notes',
    ];

    public function outlet(): BelongsTo
    {
        return $this->belongsTo(Outlet::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function stockOpnameItems(): HasMany
    {
        return $this->hasMany(StockOpnameItem::class);
    }

    /**
     * Terapkan hasil opname yang sudah disetujui: set stok = aktual,
     * catat StockMovement (produk) / IngredientMovement (bahan).
     * Idempoten per status (hanya sekali, terkunci).
     */
    public function applyApproval(): static
    {
        return \Illuminate\Support\Facades\DB::transaction(function () {
            $opname = static::whereKey($this->id)->lockForUpdate()->firstOrFail();
            if ($opname->status === 'completed') {
                return $opname->fresh();
            }
            if ($opname->status !== 'pending') {
                throw \Illuminate\Validation\ValidationException::withMessages(['status' => 'Hanya opname pending yang bisa disetujui.']);
            }

            $opname->loadMissing('stockOpnameItems');
            foreach ($opname->stockOpnameItems as $item) {
                if ((int) $item->difference === 0) {
                    continue;
                }
                if ($item->raw_material_id) {
                    $material = \App\Models\RawMaterial::withoutGlobalScopes()
                        ->whereKey($item->raw_material_id)
                        ->lockForUpdate()
                        ->first();
                    if ($material) {
                        \App\Services\InventoryBatchService::adjustTo(
                            $material,
                            (float) $item->actual_stock,
                            'opname',
                            (int) $opname->id,
                            'Koreksi opname #' . $opname->opname_number,
                            [
                                'created_by' => $opname->user_id,
                                'received_date' => today(),
                            ]
                        );
                    }
                } else {
                    \App\Models\Product::whereKey($item->product_id)->lockForUpdate()->update(['current_stock' => $item->actual_stock]);
                    \App\Models\StockMovement::create([
                        'product_id' => $item->product_id,
                        'product_variant_id' => $item->product_variant_id,
                        'outlet_id' => $opname->outlet_id,
                        'type' => 'adjustment',
                        'quantity' => abs((int) $item->difference),
                        'reference_type' => 'opname',
                        'reference_id' => $opname->id,
                        'notes' => 'Koreksi opname #' . $opname->opname_number,
                    ]);
                }
            }

            $opname->update(['status' => 'completed']);

            return $opname->fresh();
        });
    }
}
