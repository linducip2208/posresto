<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MenuCombo extends Model
{
    protected $fillable = ['outlet_id', 'name', 'description', 'combo_price', 'active'];

    protected function casts(): array
    {
        return ['combo_price' => 'decimal:2', 'active' => 'boolean'];
    }

    public function items(): HasMany
    {
        return $this->hasMany(MenuComboItem::class);
    }

    public function outlet(): BelongsTo
    {
        return $this->belongsTo(Outlet::class);
    }
}
