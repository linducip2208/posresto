<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ModifierGroup extends Model
{
    protected $fillable = ['outlet_id', 'name', 'code', 'selection_type', 'min_select', 'max_select', 'required', 'active', 'sort_order'];

    protected function casts(): array
    {
        return ['required' => 'boolean', 'active' => 'boolean', 'min_select' => 'integer', 'max_select' => 'integer', 'sort_order' => 'integer'];
    }

    public function options(): HasMany
    {
        return $this->hasMany(ModifierOption::class)->orderBy('sort_order');
    }

    public function outlet(): BelongsTo
    {
        return $this->belongsTo(Outlet::class);
    }
}
