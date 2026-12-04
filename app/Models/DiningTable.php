<?php

namespace App\Models;

use App\Traits\HasOutletScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DiningTable extends Model
{
    use HasOutletScope;

    protected $fillable = ['outlet_id', 'dining_area_id', 'name', 'code', 'capacity', 'status', 'shape', 'pos_x', 'pos_y', 'sort_order', 'active'];

    protected function casts(): array
    {
        return ['outlet_id' => 'integer', 'dining_area_id' => 'integer', 'capacity' => 'integer', 'pos_x' => 'integer', 'pos_y' => 'integer', 'sort_order' => 'integer', 'active' => 'boolean'];
    }

    public function outlet(): BelongsTo
    {
        return $this->belongsTo(Outlet::class);
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(DiningArea::class, 'dining_area_id');
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(TableSession::class);
    }

    public function statusEvents(): HasMany
    {
        return $this->hasMany(TableStatusEvent::class);
    }

    public function activeSession(): BelongsTo
    {
        return $this->belongsTo(TableSession::class, 'id', 'dining_table_id')->where('status', 'open')->latestOfMany();
    }
}
