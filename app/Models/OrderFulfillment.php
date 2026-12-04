<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderFulfillment extends Model
{
    protected $fillable = ['order_id', 'fulfillment_type', 'status', 'driver_id', 'delivery_fee', 'delivery_address', 'notes', 'assigned_at', 'completed_at'];

    protected function casts(): array
    {
        return ['delivery_fee' => 'decimal:2', 'assigned_at' => 'datetime', 'completed_at' => 'datetime'];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
