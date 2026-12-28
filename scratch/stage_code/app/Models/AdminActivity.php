<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdminActivity extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'module', 'action', 'details', 'ip'];

    protected $casts = ['created_at' => 'datetime'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Record what a staff member did. Never breaks the request it describes. */
    public static function record(string $module, string $action, ?string $details = null, ?int $userId = null): void
    {
        try {
            static::create([
                'user_id' => $userId ?? auth()->id(),
                'module' => mb_substr($module, 0, 40),
                'action' => mb_substr($action, 0, 80),
                'details' => $details !== null ? mb_substr($details, 0, 255) : null,
                'ip' => request()?->ip(),
            ]);
        } catch (\Throwable) {
            // Logging is best effort: the admin action itself already succeeded.
        }
    }
}
