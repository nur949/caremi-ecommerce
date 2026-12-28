<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ChatConversation;
use App\Models\SecurityEvent;
use Illuminate\Http\Request;

class AiChatController extends Controller
{
    public function index(Request $request)
    {
        $status = in_array($request->query('status'), ['open', 'blocked', 'ordered'], true) ? $request->query('status') : null;
        $q = trim((string) $request->query('q', ''));

        $conversations = ChatConversation::query()
            ->with('order:id,order_number,total')
            ->withCount(['messages as user_messages' => fn ($m) => $m->where('role', 'user')])
            ->when($status === 'ordered', fn ($w) => $w->whereNotNull('order_id'))
            ->when($status && $status !== 'ordered', fn ($w) => $w->where('status', $status))
            ->when($q !== '', fn ($w) => $w->where(fn ($s) => $s->where('ip', 'like', "%{$q}%")
                ->orWhereHas('messages', fn ($m) => $m->where('content', 'like', '%'.addcslashes($q, '%_\\').'%'))))
            ->latest('last_message_at')
            ->paginate(25)
            ->withQueryString();

        $stats = [
            'today' => ChatConversation::where('created_at', '>=', today())->count(),
            'orders' => ChatConversation::whereNotNull('order_id')->where('created_at', '>=', now()->subDays(30))->count(),
            'blocked' => ChatConversation::where('status', 'blocked')->where('created_at', '>=', now()->subDays(30))->count(),
        ];

        return view('admin.ai-chats.index', compact('conversations', 'stats', 'status', 'q'));
    }

    public function show(ChatConversation $conversation)
    {
        $conversation->load(['messages', 'order:id,order_number,total,status', 'customer:id,name,phone']);
        $events = SecurityEvent::where(fn ($w) => $w->where('ip', $conversation->ip)->when($conversation->device_id, fn ($d) => $d->orWhere('device_id', $conversation->device_id)))
            ->latest()->take(10)->get();

        return view('admin.ai-chats.show', compact('conversation', 'events'));
    }
}
