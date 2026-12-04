<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FoodWastageItem extends Model
{
    protected $fillable = ['food_wastage_id', 'raw_material_id', 'product_id', 'quantity', 'unit_id', 'unit_cost', 'total_cost'];

    protected function casts(): array
    {
        return ['quantity' => 'decimal:4', 'unit_cost' => 'decimal:2', 'total_cost' => 'decimal:2'];
    }

    public function wastage(): BelongsTo
    {
        return $this->belongsTo(FoodWastage::class, 'food_wastage_id');
    }

    public function rawMaterial(): BelongsTo
    {
        return $this->belongsTo(RawMaterial::class);
    }
}
