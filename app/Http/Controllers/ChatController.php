<?php

namespace App\Http\Controllers;

use App\Actions\PlaceOrder;
use App\Http\Middleware\DeviceIdMiddleware;
use App\Models\BlockedEntry;
use App\Models\ChatConversation;
use App\Models\Product;
use App\Services\Ai\AiModel;
use App\Services\Ai\AiQuotaExceeded;
use App\Services\Ai\QuickAnswers;
use App\Services\Ai\SalesAgent;
use App\Services\Ai\SalesTools;
use App\Support\Cart;
use App\Support\Security\OrderRiskGuard;
use App\Support\Security\SecurityGuard;
use App\Support\Security\ThreatDetector;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class ChatController extends Controller
{
    protected const MAX_MESSAGES = 80;

    protected const COOKIE = 'skinrosy_chat';

    protected const DRAFT_MINUTES = 20;

    public function history(Request $request): JsonResponse
    {
        $conversation = $this->conversation($request, create: false);
        $messages = $conversation
            ? $conversation->messages()->whereIn('role', ['user', 'model'])->reorder('id', 'desc')->take(40)->get(['role', 'content', 'payload'])->reverse()->values()
            : collect();
        $products = Product::active()->whereIn('id', $messages->pluck('payload.products')->flatten()->filter()->unique()->all())->get()->keyBy('id');

        return response()->json([
            'enabled' => $this->enabled(),
            'greeting' => setting('ai_greeting', 'Hi! I am your Skin Rosy beauty advisor. Tell me about your skin or what you are looking for, and I will help you choose.'),
            'messages' => $messages->map(function ($m) use ($products) {
                $items = collect($m->payload['products'] ?? [])->map(fn ($id) => $products->get($id))->filter()->map(fn ($p) => SalesTools::productCard($p) + ['note' => $m->payload['notes'][$p->id] ?? null])->values()->all();

                return ['role' => $m->role === 'model' ? 'bot' : 'me', 'text' => $m->content, 'cards' => $items ? [['type' => 'products', 'items' => $items]] : []];
            })->all(),
        ]);
    }

    public function message(Request $request, SalesAgent $agent): JsonResponse
    {
        $data = $request->validate(['message' => 'required|string|max:600']);
        $text = trim(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $data['message']));
        if ($text === '') {
            throw ValidationException::withMessages(['message' => 'Please type a message.']);
        }

        if (! $this->enabled()) {
            return $this->say($this->offlineReply());
        }

        $conversation = $this->conversation($request);
        if ($conversation->isBlocked()) {
            return $this->blocked();
        }
        if ($conversation->messages_count >= self::MAX_MESSAGES) {
            return $this->say('This chat is quite long now. For anything else, please call us on '.setting('hotline', '').'.');
        }

        if ($attack = ThreatDetector::promptInjection($text)) {
            $conversation->messages()->create(['role' => 'user', 'content' => $text, 'flagged' => true]);
            $conversation->increment('strikes');
            if (SecurityGuard::report($request, 'prompt_injection', $attack)) {
                $conversation->update(['status' => 'blocked', 'flag_reason' => 'AI prompt attack']);

                return $this->blocked();
            }

            return $this->say('I can only help with Skin Rosy products, orders and skincare. What are you shopping for today?');
        }

        $conversation->messages()->create(['role' => 'user', 'content' => $text]);

        try {
            $answer = $agent->reply($request, $conversation, $text);
        } catch (AiQuotaExceeded $e) {
            Log::notice('AI sales chat out of free quota', ['conversation' => $conversation->id, 'daily' => $e->daily]);

            return $this->say($this->limitReply($text, $e->daily));
        } catch (RuntimeException $e) {
            Log::warning('AI sales chat failed', ['conversation' => $conversation->id, 'error' => $e->getMessage()]);

            return $this->say($this->offlineReply());
        }

        // A risky order attempt inside the tools can block this shopper mid-conversation.
        if (BlockedEntry::isBlocked($request->ip(), DeviceIdMiddleware::id($request))) {
            $conversation->update(['status' => 'blocked', 'flag_reason' => 'Blocked during order checks']);

            return $this->blocked();
        }

        // Only product ids are kept: the cards are redrawn with live prices when the chat reopens,
        // and confirm cards (which carry an order token) are never stored.
        $items = collect($answer['cards'])->where('type', 'products')->pluck('items')->flatten(1);
        $productIds = $items->pluck('id')->filter()->unique()->values()->all();
        $notes = $items->filter(fn ($i) => ! empty($i['note']))->mapWithKeys(fn ($i) => [$i['id'] => $i['note']])->all();
        $conversation->messages()->create(['role' => 'model', 'content' => $answer['reply'], 'payload' => $productIds ? ['products' => $productIds, 'notes' => $notes] : null]);
        $conversation->update(['messages_count' => $conversation->messages_count + 2, 'last_message_at' => now()]);

        return response()->json(['reply' => $answer['reply'], 'cards' => $answer['cards'], 'cart_count' => Cart::count()]);
    }

    /** The shopper pressed Confirm on the summary card: only now does the order exist. */
    public function confirm(Request $request): JsonResponse
    {
        $data = $request->validate(['token' => 'required|string|size:48']);
        $conversation = $this->conversation($request, create: false);
        $draft = $conversation?->draft;

        if (! $conversation || $conversation->isBlocked() || ! $draft || ! $conversation->draft_token
            || ! hash_equals($conversation->draft_token, hash('sha256', $data['token']))) {
            return response()->json(['message' => 'This order summary has expired. Please ask me to prepare it again.'], 422);
        }
        if (now()->timestamp - (int) ($draft['prepared_at'] ?? 0) > self::DRAFT_MINUTES * 60) {
            $conversation->update(['draft' => null, 'draft_token' => null]);

            return response()->json(['message' => 'This order summary has expired. Please ask me to prepare it again.'], 422);
        }

        try {
            OrderRiskGuard::check($request, $draft['phone'], $draft['customer_name'], $draft['address'], $draft['payment_method']);
            $order = PlaceOrder::run($request, $draft, $draft['phone'], 'ai_chat');
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        } catch (ValidationException $e) {
            return response()->json(['message' => collect($e->errors())->flatten()->first()], 422);
        }

        if (! $order) {
            return response()->json(['message' => 'Your cart is empty, so there is nothing to order.'], 422);
        }

        $text = "Thank you! Your order {$order->order_number} is placed, total ".money($order->total).'. Our team will call '.$order->phone.' to confirm it before dispatch.';
        $conversation->messages()->create(['role' => 'model', 'content' => $text]);
        $conversation->update(['order_id' => $order->id, 'draft' => null, 'draft_token' => null, 'last_message_at' => now()]);

        return response()->json([
            'reply' => $text,
            'order' => ['number' => $order->order_number, 'track' => route('track', ['order' => $order->order_number, 'phone' => $order->phone])],
            'cart_count' => Cart::count(),
        ]);
    }

    protected function conversation(Request $request, bool $create = true): ?ChatConversation
    {
        // The session, then a 30-day cookie, then the signed-in customer's latest chat, so the
        // conversation survives page loads, closed browsers and new devices after sign in.
        $uuid = $request->session()->get('chat_conversation') ?: $request->cookie(self::COOKIE);
        $conversation = is_string($uuid) && Str::isUuid($uuid) ? ChatConversation::where('uuid', $uuid)->first() : null;
        if (! $conversation && ($customer = $request->user('customer'))) {
            $conversation = ChatConversation::where('customer_id', $customer->id)->where('last_message_at', '>=', now()->subDays(30))->latest('last_message_at')->first();
        }
        if ($conversation) {
            if (! $conversation->customer_id && $request->user('customer')) {
                $conversation->update(['customer_id' => $request->user('customer')->id]);
            }
            $this->remember($request, $conversation);

            return $conversation;
        }
        if (! $create) {
            return null;
        }

        $conversation = ChatConversation::create([
            'uuid' => (string) Str::uuid(),
            'customer_id' => $request->user('customer')?->id,
            'ip' => $request->ip(),
            'device_id' => DeviceIdMiddleware::id($request),
            'user_agent' => Str::limit((string) $request->userAgent(), 250, ''),
            'last_message_at' => now(),
        ]);
        $this->remember($request, $conversation);

        return $conversation;
    }

    protected function remember(Request $request, ChatConversation $conversation): void
    {
        $request->session()->put('chat_conversation', $conversation->uuid);
        Cookie::queue(Cookie::make(self::COOKIE, $conversation->uuid, 60 * 24 * 30, null, null, null, true, false, 'lax'));
    }

    protected function enabled(): bool
    {
        return setting('ai_enabled', '0') === '1' && AiModel::configured();
    }

    protected function offlineReply(): string
    {
        return 'Our beauty advisor is offline right now. Please call us on '.setting('hotline', '').' or message us on WhatsApp, and our team will help you choose.';
    }

    /** The free AI quota is used up: say so plainly, in the shopper's language. */
    protected function limitReply(string $text, bool $daily): string
    {
        $hotline = setting('hotline', '');

        return match (QuickAnswers::language($text)) {
            'bn' => ($daily ? 'আমাদের AI সহকারী আজকের ফ্রি সীমা শেষ করে ফেলেছে।' : 'আমাদের AI সহকারী এই মুহূর্তে ব্যস্ত, এক মিনিট পরে আবার লিখুন।')." অর্ডার বা প্রশ্নের জন্য {$hotline} নম্বরে কল করুন।",
            'banglish' => ($daily ? 'Amader AI assistant er ajker free limit shesh hoye geche.' : 'AI assistant ekhon busy, ek minute por abar likhun.')." Order ba proshner jonno {$hotline} e call korun.",
            default => ($daily ? 'Our AI advisor has used up its free limit for today.' : 'Our AI advisor is busy right now, please try again in a minute.')." For orders or questions, call us on {$hotline}.",
        };
    }

    protected function say(string $text): JsonResponse
    {
        return response()->json(['reply' => $text, 'cards' => [], 'cart_count' => Cart::count()]);
    }

    protected function blocked(): JsonResponse
    {
        return response()->json([
            'reply' => $msg = 'This chat has been closed for security reasons. If you think this is a mistake, please call us on '.setting('hotline', '').'.',
            'message' => $msg,
            'blocked' => true,
        ], 403);
    }
}
