<?php

namespace App\Models;

use App\Traits\HasOutletScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TableMerge extends Model
{
    use HasOutletScope;

    protected $fillable = ['outlet_id', 'target_session_id', 'source_session_id', 'merged_by', 'notes'];

    public function targetSession(): BelongsTo
    {
        return $this->belongsTo(TableSession::class, 'target_session_id');
    }

    public function sourceSession(): BelongsTo
    {
        return $this->belongsTo(TableSession::class, 'source_session_id');
    }
}
