<?php

namespace App\Models;

use App\Traits\HasOutletScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KitchenTicket extends Model
{
    use HasOutletScope;

    protected $fillable = ['ticket_number', 'order_id', 'outlet_id', 'kitchen_station_id', 'table_session_id', 'status', 'priority', 'is_delayed', 'notes', 'accepted_at', 'ready_at', 'served_at', 'printed_at', 'completed_at'];

    protected function casts(): array
    {
        return ['is_delayed' => 'boolean', 'accepted_at' => 'datetime', 'ready_at' => 'datetime', 'served_at' => 'datetime', 'printed_at' => 'datetime', 'completed_at' => 'datetime'];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function station(): BelongsTo
    {
        return $this->belongsTo(KitchenStation::class, 'kitchen_station_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(KitchenTicketItem::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(KitchenTicketEvent::class);
    }
}
