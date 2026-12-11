<?php

namespace App\Models;

use App\Traits\HasOutletScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MenuCombo extends Model
{
    use HasOutletScope;

    /** Combo outlet_id NULL = combo pusat. */
    protected $outletNullable = true;

    protected $fillable = ['outlet_id', 'product_id', 'name', 'description', 'combo_price', 'active'];

    protected function casts(): array
    {
        return ['combo_price' => 'decimal:2', 'active' => 'boolean'];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(MenuComboItem::class);
    }

    public function outlet(): BelongsTo
    {
        return $this->belongsTo(Outlet::class);
    }
}
