<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MenuComboItem extends Model
{
    protected $fillable = ['menu_combo_id', 'product_id', 'product_variant_id', 'quantity', 'sort_order'];

    public function combo(): BelongsTo
    {
        return $this->belongsTo(MenuCombo::class, 'menu_combo_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
