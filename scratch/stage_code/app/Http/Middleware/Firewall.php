<?php

namespace App\Http\Middleware;

use App\Models\BlockedEntry;
use App\Support\Security\SecurityGuard;
use App\Support\Security\ThreatDetector;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Application firewall for the storefront: blocked IPs and devices are turned away,
 * and requests that carry injection, traversal or scanner fingerprints are logged and refused.
 * Admin pages skip the payload checks (editors save HTML) but still get scanner checks.
 */
class Firewall
{
    /** Fields that may hold anything and are never shown back as HTML. */
    protected const SKIP_FIELDS = ['_token', 'password', 'password_confirmation', 'current_password'];

    public function handle(Request $request, Closure $next): Response
    {
        if (setting('security_firewall', '1') !== '1') {
            return $next($request);
        }

        $isAdmin = $request->is(config('app.admin_path'), config('app.admin_path').'/*');

        if (! $isAdmin && BlockedEntry::isBlocked($request->ip(), DeviceIdMiddleware::id($request))) {
            return $this->deny($request, 'Access restricted. If you think this is a mistake, please call us on '.setting('hotline', setting('phone', '')).'.');
        }

        $input = $isAdmin ? [] : array_merge($request->query(), $request->except(self::SKIP_FIELDS));
        if ($hit = ThreatDetector::scanRequest($request->path(), $input, $request->userAgent())) {
            [$type, $sample] = $hit;
            SecurityGuard::report($request, $type, $sample);

            return $this->deny($request, 'This request was blocked for security reasons.');
        }

        return $next($request);
    }

    protected function deny(Request $request, string $message): Response
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => $message, 'blocked' => true], 403);
        }

        abort(403, $message);
    }
}
