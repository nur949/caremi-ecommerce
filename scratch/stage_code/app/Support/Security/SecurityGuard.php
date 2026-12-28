<?php

namespace App\Support\Security;

use App\Http\Middleware\DeviceIdMiddleware;
use App\Models\BlockedEntry;
use App\Models\SecurityEvent;
use Illuminate\Http\Request;

/**
 * One place that records an attack or abuse and decides whether to block the IP and device.
 * Strikes are counted from the security log, so they survive across sessions and conversations.
 */
class SecurityGuard
{
    public const BLOCK_NOW = ['sqli', 'rce', 'traversal', 'scanner', 'order_velocity'];

    public static function report(Request $request, string $type, string $detail, ?string $phone = null, string $severity = 'medium'): bool
    {
        $ip = $request->ip();
        $device = DeviceIdMiddleware::id($request);

        $event = SecurityEvent::create([
            'type' => $type,
            'severity' => in_array($type, self::BLOCK_NOW, true) ? 'high' : $severity,
            'ip' => $ip,
            'device_id' => $device,
            'phone' => $phone,
            'path' => mb_substr('/'.ltrim($request->path(), '/'), 0, 250),
            'detail' => mb_substr($detail, 0, 1000),
        ]);

        if (! self::shouldBlock($type, $ip, $device)) {
            return false;
        }

        $reason = (SecurityEvent::TYPES[$type] ?? $type).': '.mb_substr($detail, 0, 160);
        BlockedEntry::block('ip', $ip, $reason, $type === 'prompt_injection' || str_contains($type, 'order') ? 'ai' : 'firewall');
        BlockedEntry::block('device', $device, $reason, $type === 'prompt_injection' || str_contains($type, 'order') ? 'ai' : 'firewall');
        $event->update(['action' => 'blocked']);

        return true;
    }

    /** Hard attacks block at once; softer abuse blocks after a few strikes in the window. */
    protected static function shouldBlock(string $type, ?string $ip, ?string $device): bool
    {
        if (setting('security_auto_block', '1') !== '1') {
            return false;
        }
        if (in_array($type, self::BLOCK_NOW, true)) {
            return true;
        }

        $window = now()->subMinutes(max(5, (int) setting('security_strike_window', 60)));
        $limit = max(2, (int) setting('security_strike_limit', 3));
        $strikes = SecurityEvent::where('created_at', '>=', $window)
            ->where(fn ($q) => $q->where('ip', $ip)->when($device, fn ($w) => $w->orWhere('device_id', $device)))
            ->count();

        return $strikes >= $limit;
    }
}
