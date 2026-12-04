<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RecipeItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_id', 'raw_material_id', 'quantity',
        'recipe_version_id', 'unit_id', 'waste_percent', 'cost_snapshot', 'is_optional',
    ];

    protected function casts(): array
    {
        return ['quantity' => 'decimal:4', 'waste_percent' => 'decimal:4', 'cost_snapshot' => 'decimal:2', 'is_optional' => 'boolean'];
    }

    public function recipeHeader(): BelongsTo
    {
        return $this->belongsTo(RecipeHeader::class, 'product_id', 'product_id');
    }

    public function version(): BelongsTo
    {
        return $this->belongsTo(RecipeVersion::class, 'recipe_version_id');
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function rawMaterial(): BelongsTo
    {
        return $this->belongsTo(RawMaterial::class);
    }
}
