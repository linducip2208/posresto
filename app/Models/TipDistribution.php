<?php

namespace App\Models;

use App\Traits\HasOutletScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TipDistribution extends Model
{
    use HasOutletScope;

    protected $fillable = ['outlet_id', 'shift_id', 'user_id', 'amount', 'distribution_date', 'distributed_by', 'notes'];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'distribution_date' => 'date'];
    }

    public function outlet(): BelongsTo
    {
        return $this->belongsTo(Outlet::class);
    }

    public function waiter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
