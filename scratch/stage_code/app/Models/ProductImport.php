<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductImport extends Model
{
    protected $fillable = ['user_id', 'file', 'original_name', 'total', 'processed', 'created', 'updated', 'failed', 'errors', 'replace_images', 'status'];

    protected $casts = ['errors' => 'array', 'replace_images' => 'boolean'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isDone(): bool
    {
        return $this->status === 'done';
    }
}
