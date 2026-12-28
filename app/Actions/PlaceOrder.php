<?php

namespace App\Actions;

use App\Http\Middleware\DeviceIdMiddleware;
use App\Models\Coupon;
use App\Models\IncompleteOrder;
use App\Models\Order;
use App\Models\Product;
use App\Models\Vendor;
use App\Models\VendorOrder;
use App\Support\Cart;
use App\Support\Notifier;
use App\Support\WholesaleCart;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Turns the session cart into an order. Shared by the checkout page and the AI sales chat,
 * so prices, stock and coupons always come from the database, never from the client or the model.
 */
class PlaceOrder
{
    /**
     * @param  array{customer_name: string, email?: ?string, address: string, city?: ?string, area: string, note?: ?string, payment_method: string, transaction_id?: ?string, sender_number?: ?string}  $data
     */
    public static function run(Request $request, array $data, string $phone, string $channel = 'website', bool $wholesale = false): ?Order
    {
        $isMobile = in_array($data['payment_method'], ['bkash', 'nagad'], true);

        $order = DB::transaction(function () use ($data, $phone, $request, $isMobile, $channel, $wholesale) {
            $totals = $wholesale ? WholesaleCart::totals($data['area']) : Cart::totals($data['area']);
            if ($totals['lines']->isEmpty()) {
                return null;
            }
            if ($totals['wholesale_error'] ?? null) {
                throw ValidationException::withMessages(['cart' => $totals['wholesale_error']]);
            }

            // Lock the rows so two customers cannot buy the last item at the same time.
            $products = Product::whereIn('id', $totals['lines']->pluck('product.id'))->lockForUpdate()->get()->keyBy('id');
            $needed = $totals['lines']->groupBy(fn ($l) => $l->product->id)->map(fn ($g) => $g->sum('qty'));
            foreach ($needed as $id => $qty) {
                $p = $products->get($id);
                if (! $p || $p->stock < $qty) {
                    throw ValidationException::withMessages(['cart' => ($p?->name ?? 'An item').' only has '.max($p?->stock ?? 0, 0).' left in stock. Please update your cart.']);
                }
            }

            $order = Order::create([
                'order_number' => Order::nextNumber(),
                'customer_id' => $request->user('customer')?->id,
                'customer_name' => clean_dashes($data['customer_name']),
                'phone' => $phone,
                'email' => $data['email'] ?? null,
                'address' => clean_dashes($data['address']),
                'city' => $data['city'] ?? null,
                'area' => $data['area'],
                'note' => $data['note'] ?? null,
                'subtotal' => $totals['subtotal'],
                'shipping' => $totals['shipping'],
                'discount' => $totals['discount'],
                'bulk_discount' => $totals['bulk_discount'],
                'total' => $totals['total'],
                'coupon_code' => $totals['coupon']?->code,
                'is_wholesale' => $wholesale,
                'payment_method' => $data['payment_method'],
                'channel' => $channel,
                'transaction_id' => $isMobile ? strtoupper(trim((string) ($data['transaction_id'] ?? ''))) ?: null : null,
                'sender_number' => $isMobile ? bd_phone($data['sender_number'] ?? '') : null,
                'status' => 'pending',
                'ip' => $request->ip(),
                'device_id' => DeviceIdMiddleware::id($request),
            ]);

            // Commission is taken from each vendor line at the vendor's rate; order-level discounts
            // and delivery belong to Skin Rosy, so they do not change what the vendor earns.
            $vendors = Vendor::whereIn('id', $products->pluck('vendor_id')->filter()->unique())->get()->keyBy('id');
            $parts = [];
            foreach ($totals['lines'] as $line) {
                $vendor = $vendors->get($products[$line->product->id]->vendor_id);
                $rate = $vendor ? $vendor->commissionRate() : 0;
                $commission = $vendor ? round($line->total * $rate / 100, 2) : 0;
                if ($vendor) {
                    $parts[$vendor->id] ??= ['items_total' => 0, 'commission' => 0, 'earning' => 0];
                    $parts[$vendor->id]['items_total'] += $line->total;
                    $parts[$vendor->id]['commission'] += $commission;
                    $parts[$vendor->id]['earning'] += $line->total - $commission;
                }
                $order->items()->create([
                    'product_id' => $line->product->id,
                    'vendor_id' => $vendor?->id,
                    'is_wholesale' => $wholesale,
                    'commission_rate' => $rate,
                    'commission' => $commission,
                    'vendor_earning' => $vendor ? $line->total - $commission : 0,
                    'name' => $line->product->name,
                    'sku' => $line->product->skuFor($line->variant) ?: $line->product->sku,
                    'image' => $line->product->image,
                    'color' => $line->color,
                    'variant' => $line->variant,
                    'price' => $line->price,
                    'qty' => $line->qty,
                    'total' => $line->total,
                ]);
            }
            foreach ($parts as $vendorId => $part) {
                VendorOrder::create(['order_id' => $order->id, 'vendor_id' => $vendorId] + array_map(fn ($v) => round($v, 2), $part));
            }
            foreach ($needed as $id => $qty) {
                $products[$id]->decrement('stock', $qty, ['sold' => DB::raw('sold + '.(int) $qty)]);
            }
            if ($totals['coupon']) {
                Coupon::whereKey($totals['coupon']->id)->increment('used_count');
            }
            $order->histories()->create(['status' => 'pending', 'note' => match (true) {
                $wholesale => 'Wholesale order placed from the wholesale dashboard.',
                $channel === 'ai_chat' => 'Order placed through the AI sales chat.',
                default => 'Order placed on the website.',
            }]);

            return $order;
        });

        if (! $order) {
            return null;
        }

        $wholesale ? WholesaleCart::clear() : Cart::clear();
        if ($id = session()->pull('incomplete_order_id')) {
            IncompleteOrder::whereKey($id)->delete();
        }
        session(['last_order' => $order->order_number]);

        Notifier::send('New order '.$order->order_number.' ('.money($order->total).')'.($channel === 'ai_chat' ? ' via AI chat' : ''), [
            'Order' => $order->order_number,
            'Customer' => $order->customer_name,
            'Phone' => $order->phone,
            'Address' => $order->address.' ('.($order->area === 'outside' ? 'Outside Dhaka' : 'Inside Dhaka').')',
            'Payment' => $order->payment_label.($order->transaction_id ? ' TrxID '.$order->transaction_id.' from '.$order->sender_number : ''),
            'Items' => $order->items->map(fn ($i) => $i->qty.' x '.$i->name.trim(' '.$i->variant.' '.$i->color))->implode(', '),
            'Total' => money($order->total),
            'Admin link' => route('admin.orders.show', $order),
        ], $order->email);

        return $order;
    }
}
