<?php

namespace App\Http\Controllers;

use App\Actions\PlaceOrder;
use App\Http\Middleware\DeviceIdMiddleware;
use App\Models\IncompleteOrder;
use App\Models\Order;
use App\Support\Cart;
use App\Support\Security\OrderRiskGuard;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class CheckoutController extends Controller
{
    public function show(Request $request)
    {
        $customer = $request->user('customer');
        $area = $request->old('area', $customer?->area ?: 'inside') === 'outside' ? 'outside' : 'inside';
        $totals = Cart::totals($area);
        if ($totals['lines']->isEmpty()) {
            return redirect()->route('cart');
        }

        return view('site.checkout', $totals + ['area' => $area, 'customer' => $customer]);
    }

    public function place(Request $request)
    {
        $methods = array_keys(Order::enabledPaymentMethods());
        $mobile = array_values(array_diff($methods, ['cod']));
        $data = $request->validate([
            'customer_name' => 'required|string|max:120',
            'phone' => 'required|string|max:20',
            'email' => 'nullable|email|max:160',
            'address' => 'required|string|max:500',
            'city' => 'nullable|string|max:80',
            'area' => 'required|in:inside,outside',
            'note' => 'nullable|string|max:1000',
            'payment_method' => 'required|in:'.implode(',', $methods),
            'transaction_id' => $mobile ? 'nullable|required_if:payment_method,'.implode(',', $mobile).'|string|max:40' : 'nullable',
            'sender_number' => $mobile ? 'nullable|required_if:payment_method,'.implode(',', $mobile).'|string|max:20' : 'nullable',
        ], [
            'transaction_id.required_if' => 'Please enter the transaction ID from your payment.',
            'sender_number.required_if' => 'Please enter the number you paid from.',
        ]);

        $phone = bd_phone($data['phone']);
        if (! $phone) {
            throw ValidationException::withMessages(['phone' => 'Please enter a valid Bangladeshi mobile number, for example 01712345678.']);
        }
        $isMobile = in_array($data['payment_method'], $mobile, true);
        if ($isMobile && ! bd_phone($data['sender_number'] ?? '')) {
            throw ValidationException::withMessages(['sender_number' => 'Please enter the mobile number you paid from, for example 01712345678.']);
        }
        try {
            OrderRiskGuard::check($request, $phone, $data['customer_name'], $data['address'], $data['payment_method']);
        } catch (RuntimeException $e) {
            throw ValidationException::withMessages(['phone' => $e->getMessage()]);
        }

        $order = PlaceOrder::run($request, $data, $phone);
        if (! $order) {
            return redirect()->route('cart');
        }

        return redirect()->route('order.complete', $order->order_number);
    }

    /**
     * Abandoned checkout tracker: while the shopper types, keep one row per
     * session with their details and cart, so the call center can follow up.
     */
    public function capture(Request $request)
    {
        $lines = Cart::lines();
        if ($lines->isEmpty()) {
            return response()->json(['ok' => false]);
        }
        $data = [
            'name' => mb_substr(trim((string) $request->input('customer_name', '')), 0, 120) ?: null,
            'phone' => mb_substr(preg_replace('/[^\d+]/', '', (string) $request->input('phone', '')), 0, 20) ?: null,
            'address' => mb_substr(trim((string) $request->input('address', '')), 0, 500) ?: null,
            'cart' => $lines->map(fn ($l) => [
                'id' => $l->product->id,
                'name' => $l->product->name,
                'image' => $l->product->image,
                'variant' => $l->variant,
                'color' => $l->color,
                'price' => (float) $l->price,
                'qty' => (int) $l->qty,
            ])->values()->all(),
            'cart_total' => (float) $lines->sum('total'),
            'ip' => $request->ip(),
            'device_id' => DeviceIdMiddleware::id($request),
        ];
        if (! $data['name'] && ! $data['phone'] && ! $data['address']) {
            return response()->json(['ok' => false]);
        }

        $row = ($id = session('incomplete_order_id')) ? IncompleteOrder::find($id) : null;
        if ($row) {
            $row->update($data);
        } else {
            $row = IncompleteOrder::create($data);
            session(['incomplete_order_id' => $row->id]);
        }

        return response()->json(['ok' => true]);
    }

    /** Settings > Duplicate order: one order per phone inside the time window. */
    public static function isDuplicate(string $phone): bool
    {
        if (setting('duplicate_block_enabled') !== '1') {
            return false;
        }
        $window = max(1, (int) setting('duplicate_window_minutes', 60));

        return Order::where('phone', $phone)->where('created_at', '>=', now()->subMinutes($window))->exists();
    }

    public static function duplicateMessage(): string
    {
        $msg = setting('duplicate_block_message') ?: 'You placed an order with this number a short while ago. To change it or order again, please call us on {hotline}.';

        return str_replace('{hotline}', (string) setting('hotline', setting('phone', '')), $msg);
    }

    public function complete(string $number)
    {
        abort_unless(session('last_order') === $number, 404);
        $order = Order::where('order_number', $number)->with('items')->firstOrFail();

        return view('site.order-complete', compact('order'));
    }

    public function track(Request $request)
    {
        $order = null;
        $searched = false;
        if ($request->filled('order') && $request->filled('phone')) {
            $searched = true;
            $order = Order::where('order_number', strtoupper(trim($request->get('order'))))
                ->where('phone', bd_phone($request->get('phone')) ?? '-')
                ->with(['items', 'histories'])->first();
        }

        return view('site.track', compact('order', 'searched'));
    }
}
