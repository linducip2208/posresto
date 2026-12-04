<?php

namespace App\Models;

use App\Traits\HasOutletScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WaitingList extends Model
{
    use HasOutletScope;

    protected $fillable = ['outlet_id', 'customer_id', 'customer_name', 'customer_phone', 'guest_count', 'status', 'queued_at', 'called_at', 'resolved_at', 'notes'];

    protected function casts(): array
    {
        return ['queued_at' => 'datetime', 'called_at' => 'datetime', 'resolved_at' => 'datetime'];
    }

    public function outlet(): BelongsTo
    {
        return $this->belongsTo(Outlet::class);
    }
}
