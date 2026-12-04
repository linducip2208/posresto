<?php

namespace App\Models;

use App\Traits\HasOutletScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FoodWastage extends Model
{
    use HasOutletScope;

    protected $fillable = ['outlet_id', 'recorded_by', 'waste_date', 'reason', 'notes', 'total_cost', 'status'];

    protected function casts(): array
    {
        return ['waste_date' => 'date', 'total_cost' => 'decimal:2'];
    }

    public function outlet(): BelongsTo
    {
        return $this->belongsTo(Outlet::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(FoodWastageItem::class);
    }
}
