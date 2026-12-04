<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MenuAvailability extends Model
{
    protected $fillable = ['product_id', 'outlet_id', 'day_of_week', 'start_time', 'end_time', 'available', 'sold_out'];

    protected function casts(): array
    {
        return ['available' => 'boolean', 'sold_out' => 'boolean'];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
