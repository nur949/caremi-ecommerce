<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BlockedEntry;
use App\Models\SecurityEvent;
use Illuminate\Http\Request;

class SecurityLogController extends Controller
{
    public function index(Request $request)
    {
        $type = array_key_exists($request->query('type'), SecurityEvent::TYPES) ? $request->query('type') : null;
        $q = trim((string) $request->query('q', ''));

        $events = SecurityEvent::query()
            ->when($type, fn ($w) => $w->where('type', $type))
            ->when($q !== '', fn ($w) => $w->where(fn ($s) => $s->where('ip', 'like', "%{$q}%")->orWhere('phone', 'like', "%{$q}%")->orWhere('device_id', $q)))
            ->latest()
            ->paginate(40)
            ->withQueryString();

        $stats = [
            'events' => SecurityEvent::where('created_at', '>=', now()->subDay())->count(),
            'blocked' => SecurityEvent::where('action', 'blocked')->where('created_at', '>=', now()->subDay())->count(),
            'active_blocks' => BlockedEntry::active()->count(),
        ];

        return view('admin.security-log.index', compact('events', 'stats', 'type', 'q'));
    }
}
