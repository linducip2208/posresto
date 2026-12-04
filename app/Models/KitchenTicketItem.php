<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KitchenTicketItem extends Model
{
    protected $fillable = ['kitchen_ticket_id', 'order_item_id', 'product_id', 'product_name_snapshot', 'quantity', 'completed_quantity', 'status', 'notes'];

    protected function casts(): array
    {
        return ['quantity' => 'decimal:2', 'completed_quantity' => 'decimal:2'];
    }

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(KitchenTicket::class, 'kitchen_ticket_id');
    }

    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }
}
