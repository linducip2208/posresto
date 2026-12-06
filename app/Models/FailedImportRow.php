<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FailedImportRow extends Model
{
    protected $fillable = ['import_id', 'data', 'validation_error'];

    protected function casts(): array
    {
        return ['data' => 'array'];
    }

    public function import(): BelongsTo
    {
        return $this->belongsTo(Import::class);
    }
}
