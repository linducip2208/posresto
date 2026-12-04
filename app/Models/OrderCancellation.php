<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderCancellation extends Model
{
    protected $fillable = ['order_id', 'cancelled_by', 'stage', 'reason', 'stock_restored', 'notes'];

    protected function casts(): array
    {
        return ['stock_restored' => 'boolean'];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
