<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProductImport extends Model
{
    use HasFactory;

    protected $fillable = [
        'upload_id',
        'row_number',
        'handle',
        'title',
        'sku',
        'raw_data',
        'shopify_product_id',
        'status',
        'error_message',
    ];

    protected $casts = [
        'raw_data' => 'array',
    ];

    public function upload(): BelongsTo
    {
        return $this->belongsTo(Upload::class);
    }

    public function errorLogs(): HasMany
    {
        return $this->hasMany(ImportErrorLog::class);
    }
}
