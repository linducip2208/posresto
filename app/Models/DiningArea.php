<?php

namespace App\Models;

use App\Traits\HasOutletScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DiningArea extends Model
{
    use HasOutletScope;

    protected $fillable = ['outlet_id', 'name', 'code', 'area_type', 'floor', 'sort_order', 'active'];

    protected function casts(): array
    {
        return ['outlet_id' => 'integer', 'floor' => 'integer', 'sort_order' => 'integer', 'active' => 'boolean'];
    }

    public function outlet(): BelongsTo
    {
        return $this->belongsTo(Outlet::class);
    }

    public function tables(): HasMany
    {
        return $this->hasMany(DiningTable::class);
    }
}
