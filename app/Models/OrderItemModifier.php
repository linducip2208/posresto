<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItemModifier extends Model
{
    protected $fillable = ['order_item_id', 'modifier_group_id', 'modifier_option_id', 'group_name_snapshot', 'option_name_snapshot', 'price_delta_snapshot', 'quantity'];

    protected function casts(): array
    {
        return ['price_delta_snapshot' => 'decimal:2', 'quantity' => 'decimal:2'];
    }

    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }
}
