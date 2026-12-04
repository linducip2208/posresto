<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RecipePreparation extends Model
{
    protected $fillable = ['recipe_version_id', 'step_order', 'instruction', 'duration_minutes'];

    public function version(): BelongsTo
    {
        return $this->belongsTo(RecipeVersion::class, 'recipe_version_id');
    }
}
