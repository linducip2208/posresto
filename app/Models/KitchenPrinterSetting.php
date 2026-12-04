<?php

namespace App\Models;

use App\Traits\HasOutletScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KitchenPrinterSetting extends Model
{
    use HasOutletScope;

    protected $fillable = ['outlet_id', 'kitchen_station_id', 'printer_name', 'auto_print', 'copies', 'active'];

    protected function casts(): array
    {
        return ['auto_print' => 'boolean', 'active' => 'boolean', 'copies' => 'integer'];
    }

    public function station(): BelongsTo
    {
        return $this->belongsTo(KitchenStation::class, 'kitchen_station_id');
    }
}
