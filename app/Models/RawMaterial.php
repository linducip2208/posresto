<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Traits\HasOutletScope;

class RawMaterial extends Model
{
    use HasFactory, SoftDeletes, HasOutletScope;

    protected $attributes = [
        'track_batch' => true,
        'track_expiry' => true,
        'valuation_method' => 'fifo',
        'allow_negative' => false,
    ];

    protected static function booted(): void
    {
        static::created(function (RawMaterial $material) {
            if ((bool) $material->track_batch && (float) $material->current_stock > 0) {
                // Stok awal otomatis punya batch OPENING agar FIFO/FEFO langsung berlaku.
                \App\Services\InventoryBatchService::ensureOpeningBatch($material);
            }
        });
    }

    protected $fillable = [
        'name', 'code', 'outlet_id', 'unit_id', 'product_id',
        'cost_per_unit', 'current_stock', 'min_stock', 'active',
        'category', 'is_semi_finished', 'valuation_method',
        'track_batch', 'track_expiry', 'allow_negative',
    ];

    protected function casts(): array
    {
        return [
            'cost_per_unit' => 'decimal:2', 'current_stock' => 'decimal:2', 'min_stock' => 'decimal:2',
            'active' => 'boolean', 'is_semi_finished' => 'boolean',
            'track_batch' => 'boolean', 'track_expiry' => 'boolean', 'allow_negative' => 'boolean',
        ];
    }

    public function outlet(): BelongsTo
    {
        return $this->belongsTo(Outlet::class);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function recipeItems(): HasMany
    {
        return $this->hasMany(RecipeItem::class);
    }

    public function batches(): HasMany
    {
        return $this->hasMany(IngredientBatch::class);
    }

    public function movements(): HasMany
    {
        return $this->hasMany(IngredientMovement::class);
    }
}
