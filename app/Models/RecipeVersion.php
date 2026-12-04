<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RecipeVersion extends Model
{
    protected $fillable = ['recipe_header_id', 'version_number', 'yield_quantity', 'total_cost', 'cost_per_serving', 'suggested_price', 'gross_margin_percent', 'status', 'created_by', 'approved_by', 'approved_at', 'notes'];

    protected function casts(): array
    {
        return ['total_cost' => 'decimal:2', 'cost_per_serving' => 'decimal:2', 'approved_at' => 'datetime'];
    }

    public function header(): BelongsTo
    {
        return $this->belongsTo(RecipeHeader::class, 'recipe_header_id');
    }

    public function preparations(): HasMany
    {
        return $this->hasMany(RecipePreparation::class);
    }
}
