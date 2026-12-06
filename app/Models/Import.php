<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Import extends Model
{
    protected $fillable = ['file_name', 'file_path', 'importer', 'total_rows', 'processed_rows', 'successful_rows', 'user_id', 'completed_at'];

    public function failedRows(): HasMany
    {
        return $this->hasMany(FailedImportRow::class);
    }
}
