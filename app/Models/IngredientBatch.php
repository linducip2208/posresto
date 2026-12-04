<?php

namespace App\Models;

use App\Traits\HasOutletScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IngredientBatch extends Model
{
    use HasOutletScope;

    protected $fillable = ['raw_material_id', 'outlet_id', 'batch_number', 'quantity_received', 'quantity_remaining', 'unit_cost', 'received_date', 'expiry_date', 'purchase_order_id', 'supplier_id', 'status'];

    protected function casts(): array
    {
        return ['quantity_received' => 'decimal:4', 'quantity_remaining' => 'decimal:4', 'unit_cost' => 'decimal:2', 'received_date' => 'date', 'expiry_date' => 'date'];
    }

    public function rawMaterial(): BelongsTo
    {
        return $this->belongsTo(RawMaterial::class);
    }
}
