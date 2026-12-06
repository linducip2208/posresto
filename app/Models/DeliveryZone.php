<?php

namespace App\Models;

use App\Traits\HasOutletScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DeliveryZone extends Model
{
    use HasOutletScope;

    protected $fillable = ['outlet_id', 'name', 'fee', 'min_order', 'active', 'sort_order'];

    protected function casts(): array
    {
        return ['fee' => 'decimal:2', 'min_order' => 'decimal:2', 'active' => 'boolean'];
    }

    public function outlet(): BelongsTo
    {
        return $this->belongsTo(Outlet::class);
    }
}
