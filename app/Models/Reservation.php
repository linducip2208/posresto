<?php

namespace App\Models;

use App\Traits\HasOutletScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Reservation extends Model
{
    use HasOutletScope;

    protected $fillable = ['reservation_number', 'outlet_id', 'dining_table_id', 'customer_id', 'customer_name', 'customer_phone', 'reservation_date', 'time_slot', 'guest_count', 'deposit_amount', 'deposit_status', 'status', 'notes', 'created_by'];

    protected function casts(): array
    {
        return ['reservation_date' => 'date', 'guest_count' => 'integer', 'deposit_amount' => 'decimal:2'];
    }

    public function outlet(): BelongsTo
    {
        return $this->belongsTo(Outlet::class);
    }

    public function table(): BelongsTo
    {
        return $this->belongsTo(DiningTable::class, 'dining_table_id');
    }

    public function guests(): HasMany
    {
        return $this->hasMany(ReservationGuest::class);
    }
}
