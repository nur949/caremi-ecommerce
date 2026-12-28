<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class BlockedEntry extends Model
{
    protected $fillable = ['type', 'value', 'reason', 'source', 'expires_at', 'hits'];

    protected $casts = ['expires_at' => 'datetime'];

    public static function isBlocked(?string $ip, ?string $deviceId): bool
    {
        $all = Cache::remember('blocked.entries', 300, fn () => static::active()->get(['type', 'value', 'expires_at'])
            ->groupBy('type')
            ->map(fn ($g) => $g->mapWithKeys(fn ($b) => [$b->value => $b->expires_at?->timestamp])->all())
            ->all());

        foreach ([['ip', $ip], ['device', $deviceId]] as [$type, $value]) {
            if (! $value || ! array_key_exists($value, $all[$type] ?? [])) {
                continue;
            }
            $until = $all[$type][$value];
            if ($until === null || $until > time()) {
                return true;
            }
        }

        return false;
    }

    /**
     * Block an IP or device. Repeat offenders get longer blocks: the hours double
     * with every earlier block on the same value, up to 30 days.
     */
    public static function block(string $type, ?string $value, string $reason, string $source = 'ai', ?int $hours = null): ?self
    {
        if (! $value || ! in_array($type, ['ip', 'device'], true) || self::isTrusted($type, $value)) {
            return null;
        }

        $entry = static::firstOrNew(['type' => $type, 'value' => $value]);
        $base = $hours ?? max(1, (int) setting('ai_block_hours', 24));
        $hours = min($base * (2 ** min($entry->hits, 5)), 24 * 30);

        $entry->fill([
            'reason' => mb_substr($reason, 0, 250),
            'source' => $entry->exists && $entry->source === 'manual' ? 'manual' : $source,
            'expires_at' => $entry->exists && $entry->source === 'manual' && ! $entry->expires_at ? null : now()->addHours($hours),
            'hits' => $entry->hits + 1,
        ])->save();

        return $entry;
    }

    /** IPs on the allow list (Settings > Security) are never auto-blocked, so the shop cannot lock out its own office. */
    protected static function isTrusted(string $type, string $value): bool
    {
        if ($type !== 'ip') {
            return false;
        }
        $allow = array_filter(array_map('trim', preg_split('/[\s,]+/', (string) setting('security_allow_ips'))));

        return in_array($value, $allow, true);
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where(fn ($w) => $w->whereNull('expires_at')->orWhere('expires_at', '>', now()));
    }

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget('blocked.entries'));
        static::deleted(fn () => Cache::forget('blocked.entries'));
    }
}
