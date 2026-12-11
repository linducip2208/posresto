<?php

namespace App\Models;

use App\Traits\HasOutletScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IngredientMovement extends Model
{
    use HasOutletScope;

    protected $fillable = ['raw_material_id', 'outlet_id', 'ingredient_batch_id', 'type', 'quantity', 'balance_after', 'reference_type', 'reference_id', 'notes', 'created_by'];

    protected function casts(): array
    {
        return ['quantity' => 'decimal:4', 'balance_after' => 'decimal:4'];
    }

    public function rawMaterial(): BelongsTo
    {
        return $this->belongsTo(RawMaterial::class);
    }
}
