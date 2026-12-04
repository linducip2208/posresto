<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RecipeHeader extends Model
{
    protected $fillable = ['product_id', 'name', 'description', 'yield_quantity', 'yield_unit_id', 'preparation_loss_percent', 'cooking_loss_percent', 'status'];

    protected function casts(): array
    {
        return ['yield_quantity' => 'decimal:4', 'preparation_loss_percent' => 'decimal:4', 'cooking_loss_percent' => 'decimal:4'];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function versions(): HasMany
    {
        return $this->hasMany(RecipeVersion::class);
    }
}
