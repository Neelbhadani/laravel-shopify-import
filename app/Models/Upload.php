<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Upload extends Model
{
    use HasFactory;

    protected $fillable = [
        'original_filename',
        'stored_path',
        'status',
        'total_rows',
        'processed_rows',
        'success_count',
        'failed_count',
        'error_message',
    ];

    public function productImports(): HasMany
    {
        return $this->hasMany(ProductImport::class);
    }

    public function errorLogs(): HasMany
    {
        return $this->hasMany(ImportErrorLog::class);
    }
}
