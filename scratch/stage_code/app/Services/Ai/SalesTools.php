<?php

namespace App\Services\Ai;

use App\Models\ChatConversation;
use App\Models\Concern;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Page;
use App\Models\Product;
use App\Support\Cart;
use App\Support\Security\OrderRiskGuard;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * The only things the AI sales assistant can do. Every argument from the model is treated as
 * untrusted input: ids are looked up, quantities clamped, and prices and stock always come from
 * the database. Placing the order is not a tool at all: the shopper confirms it with a button.
 */
class SalesTools
{
    /** UI cards collected while answering one message (product list, cart, order confirmation). */
    public array $cards = [];

    public function __construct(protected Request $request, protected ChatConversation $conversation) {}

    public static function declarations(): array
    {
        $str = fn (string $d) => ['type' => 'STRING', 'description' => $d];
        $int = fn (string $d) => ['type' => 'INTEGER', 'description' => $d];

        return [
            ['name' => 'search_products', 'description' => 'Search the Skin Rosy catalogue. Use it before recommending or naming any product. Returns at most 6 products with live price and stock.',
                'parameters' => ['type' => 'OBJECT', 'properties' => [
                    'query' => $str('Words to search: product type, brand or ingredient, in English, for example "toner", "COSRX", "centella sunscreen".'),
                    'concern' => $str('Skin concern slug, one of: '.implode(', ', Concern::active()->pluck('slug')->all())),
                    'skin_type' => $str('One of: '.implode(', ', array_keys(Product::SKIN_TYPES))),
                    'max_price' => $int('Highest price in taka.'),
                ]]],
            ['name' => 'product_details', 'description' => 'Full details for one product: sizes, key ingredients, how to use, skin types, stock.',
                'parameters' => ['type' => 'OBJECT', 'properties' => ['product_id' => $int('Product id from search_products.')], 'required' => ['product_id']]],
            ['name' => 'add_to_cart', 'description' => 'Add a product to the shopper cart. Only after the shopper agreed to buy it.',
                'parameters' => ['type' => 'OBJECT', 'properties' => [
                    'product_id' => $int('Product id.'),
                    'quantity' => $int('How many, 1 to 5.'),
                    'size' => $str('Size label when the product has several sizes.'),
                ], 'required' => ['product_id']]],
            ['name' => 'update_cart', 'description' => 'Change the quantity of a product already in the cart. Quantity 0 removes it.',
                'parameters' => ['type' => 'OBJECT', 'properties' => ['product_id' => $int('Product id.'), 'quantity' => $int('New quantity, 0 to 5.')], 'required' => ['product_id', 'quantity']]],
            ['name' => 'view_cart', 'description' => 'Current cart lines and totals, with delivery fee inside and outside Dhaka.',
                'parameters' => ['type' => 'OBJECT', 'properties' => new \stdClass]],
            ['name' => 'apply_coupon', 'description' => 'Apply a coupon code the shopper typed. Never invent codes.',
                'parameters' => ['type' => 'OBJECT', 'properties' => ['code' => $str('Coupon code.')], 'required' => ['code']]],
            ['name' => 'prepare_order', 'description' => 'Check delivery details and prepare the order for the shopper to confirm. Call it only when you have full name, phone, full address, delivery area and payment method. The order is NOT placed until the shopper presses the Confirm button.',
                'parameters' => ['type' => 'OBJECT', 'properties' => [
                    'full_name' => $str('Shopper full name.'),
                    'phone' => $str('Bangladeshi mobile number, 11 digits starting with 01.'),
                    'address' => $str('Full delivery address: house, road, area, thana.'),
                    'city' => $str('District or city.'),
                    'area' => $str('"inside" for inside Dhaka city, "outside" for anywhere else.'),
                    'payment_method' => $str('One of: '.implode(', ', array_keys(Order::enabledPaymentMethods()))),
                    'transaction_id' => $str('bKash or Nagad transaction ID, only for advance payment.'),
                    'sender_number' => $str('Number the bKash or Nagad payment was sent from.'),
                    'note' => $str('Delivery note, optional.'),
                ], 'required' => ['full_name', 'phone', 'address', 'area', 'payment_method']]],
            ['name' => 'track_order', 'description' => 'Status of an existing order. Needs both the order number and the phone used on it.',
                'parameters' => ['type' => 'OBJECT', 'properties' => ['order_number' => $str('Order number like CM2611041234.'), 'phone' => $str('Phone used on the order.')], 'required' => ['order_number', 'phone']]],
            ['name' => 'store_info', 'description' => 'Store policies and contact details.',
                'parameters' => ['type' => 'OBJECT', 'properties' => ['topic' => $str('One of: delivery, returns, payment, authenticity, contact.')], 'required' => ['topic']]],
        ];
    }

    public function call(string $name, array $args): array
    {
        try {
            return match ($name) {
                'search_products' => $this->searchProducts($args),
                'product_details' => $this->productDetails($args),
                'add_to_cart' => $this->addToCart($args),
                'update_cart' => $this->updateCart($args),
                'view_cart' => $this->viewCart(),
                'apply_coupon' => $this->applyCoupon($args),
                'prepare_order' => $this->prepareOrder($args),
                'track_order' => $this->trackOrder($args),
                'store_info' => $this->storeInfo($args),
                default => ['error' => 'Unknown tool.'],
            };
        } catch (RuntimeException $e) {
            return ['error' => $e->getMessage()];
        }
    }

    protected function searchProducts(array $args): array
    {
        $query = Product::active()->with('category:id,name');
        if ($q = Str::limit(trim((string) ($args['query'] ?? '')), 60, '')) {
            $query->search($q);
        }
        if ($category = $args['category'] ?? null) {
            $query->whereHas('category', fn ($c) => $c->where('slug', (string) $category));
        }
        if ($concern = $args['concern'] ?? null) {
            $query->whereHas('concerns', fn ($c) => $c->where('slug', (string) $concern));
        }
        if (($skin = $args['skin_type'] ?? null) && isset(Product::SKIN_TYPES[$skin])) {
            $query->where(fn ($w) => $w->whereJsonContains('skin_types', $skin)->orWhereJsonContains('skin_types', 'all'));
        }
        if (($max = (int) ($args['max_price'] ?? 0)) > 0) {
            $query->whereRaw('COALESCE(NULLIF(sale_price, 0), price) <= ?', [$max]);
        }

        $products = $query->orderByDesc('stock')->orderByDesc('is_bestseller')->orderByDesc('sold')->take(6)->get();
        if ($products->isEmpty() && ! empty($args['query'])) {
            $products = Product::active()->where('stock', '>', 0)->orderByDesc('is_bestseller')->take(4)->get();
            $note = 'Nothing matched exactly; these are popular alternatives.';
        }

        $this->cards[] = ['type' => 'products', 'items' => $products->map(fn ($p) => self::productCard($p))->all()];

        return ['products' => $products->map(fn ($p) => $this->summary($p))->all(), 'note' => $note ?? null];
    }

    protected function productDetails(array $args): array
    {
        $p = Product::active()->with(['concerns:id,name', 'brandModel:id,name'])->find((int) ($args['product_id'] ?? 0));
        if (! $p) {
            throw new RuntimeException('That product is not available.');
        }
        $this->cards[] = ['type' => 'products', 'items' => [self::productCard($p)]];

        return $this->summary($p) + [
            'description' => Str::limit(strip_tags((string) ($p->short_description ?: $p->description)), 400),
            'sizes' => collect($p->variant_options)->map(fn ($v) => ['size' => $v['label'], 'price' => money($v['final'])])->all(),
            'key_ingredients' => $p->key_ingredient_list,
            'how_to_use' => $p->use_steps,
            'skin_types' => $p->skin_type_labels,
            'helps_with' => $p->concerns->pluck('name')->all(),
        ];
    }

    protected function addToCart(array $args): array
    {
        $p = Product::active()->find((int) ($args['product_id'] ?? 0));
        if (! $p) {
            throw new RuntimeException('That product is not available.');
        }
        if (! $p->in_stock) {
            throw new RuntimeException("{$p->name} is out of stock right now.");
        }
        $variants = $p->variant_options;
        $size = $args['size'] ?? null;
        if (count($variants) > 1) {
            $match = collect($variants)->first(fn ($v) => $size && strcasecmp($v['label'], (string) $size) === 0);
            if (! $match) {
                throw new RuntimeException('Please ask which size: '.collect($variants)->pluck('label')->implode(', ').'.');
            }
            $size = $match['label'];
        } else {
            $size = $variants[0]['label'] ?? null;
        }

        Cart::add($p, max(1, min(5, (int) ($args['quantity'] ?? 1))), null, $size);

        return ['added' => $p->name.($size ? " ({$size})" : '')] + $this->viewCart();
    }

    protected function updateCart(array $args): array
    {
        $id = (int) ($args['product_id'] ?? 0);
        $qty = max(0, min(5, (int) ($args['quantity'] ?? 0)));
        $keys = collect(array_keys(Cart::raw()))->filter(fn ($k) => (int) explode('|', $k)[0] === $id);
        if ($keys->isEmpty()) {
            throw new RuntimeException('That product is not in the cart.');
        }
        foreach ($keys as $key) {
            $qty > 0 ? Cart::set($key, $qty) : Cart::remove($key);
        }

        return $this->viewCart();
    }

    protected function viewCart(): array
    {
        $totals = Cart::totals('inside');
        $lines = $totals['lines']->map(fn ($l) => [
            'product_id' => $l->product->id,
            'name' => $l->product->name.($l->options ? ' ('.$l->options.')' : ''),
            'qty' => $l->qty,
            'price' => money($l->price),
            'line_total' => money($l->total),
        ])->values()->all();
        $afterDiscount = $totals['subtotal'] - $totals['bulk_discount'] - $totals['discount'];

        $cart = [
            'lines' => $lines,
            'subtotal' => money($totals['subtotal']),
            'discount' => $totals['discount'] + $totals['bulk_discount'] > 0 ? money($totals['discount'] + $totals['bulk_discount']) : null,
            'coupon' => $totals['coupon']?->code,
            'delivery_inside_dhaka' => money(Cart::shippingFee('inside', $afterDiscount)),
            'delivery_outside_dhaka' => money(Cart::shippingFee('outside', $afterDiscount)),
            'total_before_delivery' => money($afterDiscount),
        ];
        if ($lines) {
            $this->cards[] = ['type' => 'cart', 'lines' => $lines, 'total' => $cart['total_before_delivery'], 'checkout' => route('checkout')];
        }

        return $cart + ['empty' => ! $lines];
    }

    protected function applyCoupon(array $args): array
    {
        $coupon = Coupon::findCode(Str::limit(trim((string) ($args['code'] ?? '')), 40, ''));
        $problem = $coupon ? $coupon->problem((float) Cart::lines()->sum('total')) : 'This coupon code is not valid.';
        if ($problem) {
            throw new RuntimeException($problem);
        }
        session(['coupon' => $coupon->code]);

        return ['applied' => $coupon->code] + $this->viewCart();
    }

    protected function prepareOrder(array $args): array
    {
        if (Cart::count() < 1) {
            throw new RuntimeException('The cart is empty. Add a product first.');
        }

        $phone = bd_phone((string) ($args['phone'] ?? ''));
        if (! $phone) {
            throw new RuntimeException('Ask for a valid Bangladeshi mobile number, 11 digits starting with 01.');
        }
        $methods = Order::enabledPaymentMethods();
        $method = strtolower((string) ($args['payment_method'] ?? 'cod'));
        if (! isset($methods[$method])) {
            $method = 'cod';
        }
        $isMobile = $method !== 'cod';
        $data = [
            'customer_name' => Str::limit(strip_tags(trim((string) ($args['full_name'] ?? ''))), 120, ''),
            'address' => Str::limit(strip_tags(trim((string) ($args['address'] ?? ''))), 500, ''),
            'city' => Str::limit(strip_tags(trim((string) ($args['city'] ?? ''))), 80, '') ?: null,
            'area' => ($args['area'] ?? '') === 'outside' ? 'outside' : 'inside',
            'note' => Str::limit(strip_tags(trim((string) ($args['note'] ?? ''))), 500, '') ?: null,
            'payment_method' => $method,
            'transaction_id' => $isMobile ? Str::limit(preg_replace('/[^A-Za-z0-9]/', '', (string) ($args['transaction_id'] ?? '')), 40, '') : null,
            'sender_number' => $isMobile ? bd_phone((string) ($args['sender_number'] ?? '')) : null,
            'email' => null,
        ];
        if ($isMobile && (! $data['transaction_id'] || ! $data['sender_number'])) {
            $number = setting($method.'_number');
            throw new RuntimeException("For {$methods[$method]} the shopper must first send the total to {$number} and then share the transaction ID and the number they paid from.");
        }

        // Throws with a shopper-facing message; repeat abuse is logged and blocked inside.
        OrderRiskGuard::check($this->request, $phone, $data['customer_name'], $data['address'], $method);

        $totals = Cart::totals($data['area']);
        $token = Str::random(48);
        $this->conversation->update([
            'draft' => $data + ['phone' => $phone, 'prepared_at' => now()->timestamp],
            'draft_token' => hash('sha256', $token),
        ]);

        $summary = [
            'items' => $totals['lines']->map(fn ($l) => $l->qty.' x '.$l->product->name.($l->options ? ' ('.$l->options.')' : ''))->values()->all(),
            'subtotal' => money($totals['subtotal']),
            'discount' => $totals['discount'] + $totals['bulk_discount'] > 0 ? money($totals['discount'] + $totals['bulk_discount']) : null,
            'delivery' => money($totals['shipping']),
            'total' => money($totals['total']),
            'name' => $data['customer_name'],
            'phone' => $phone,
            'address' => $data['address'].($data['city'] ? ', '.$data['city'] : ''),
            'payment' => $methods[$method],
        ];
        $this->cards[] = ['type' => 'confirm', 'token' => $token, 'summary' => $summary];

        return ['ready' => true, 'summary' => $summary, 'next' => 'Ask the shopper to check the summary and press the Confirm order button. Do not say the order is placed.'];
    }

    protected function trackOrder(array $args): array
    {
        $order = Order::where('order_number', strtoupper(trim((string) ($args['order_number'] ?? ''))))
            ->where('phone', bd_phone((string) ($args['phone'] ?? '')) ?? '-')
            ->first(['order_number', 'status', 'total', 'created_at', 'courier', 'tracking_code']);
        if (! $order) {
            throw new RuntimeException('No order matches that number and phone.');
        }

        return [
            'order_number' => $order->order_number,
            'status' => $order->status_label,
            'total' => money($order->total),
            'placed' => dhaka_time($order->created_at),
            'courier' => $order->courier,
            'tracking_code' => $order->tracking_code,
            'track_page' => route('track', ['order' => $order->order_number]),
        ];
    }

    protected function storeInfo(array $args): array
    {
        $slug = match ($args['topic'] ?? '') {
            'returns' => 'return-policy',
            'authenticity' => 'authenticity',
            'delivery' => 'delivery-policy',
            default => null,
        };
        $page = $slug ? Page::where('slug', $slug)->where('is_active', true)->first(['title', 'content']) : null;

        return array_filter([
            'policy' => $page ? Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags((string) $page->content))), 900) : null,
            'delivery' => setting('delivery_time'),
            'delivery_fee_inside_dhaka' => money((float) setting('shipping_inside_dhaka', 60)),
            'delivery_fee_outside_dhaka' => money((float) setting('shipping_outside_dhaka', 120)),
            'free_delivery_over' => (float) setting('free_shipping_min', 0) > 0 ? money((float) setting('free_shipping_min')) : null,
            'payment_methods' => array_values(Order::enabledPaymentMethods()),
            'hotline' => setting('hotline'),
            'whatsapp' => setting('whatsapp'),
            'email' => setting('email'),
            'hours' => setting('business_hours'),
        ]);
    }

    protected function summary(Product $p): array
    {
        return [
            'product_id' => $p->id,
            'name' => $p->name,
            'brand' => $p->brand,
            'size' => $p->variant_options[0]['label'] ?? $p->unit,
            'price' => money($p->final_price),
            'regular_price' => $p->on_sale ? money($p->price) : null,
            'in_stock' => $p->in_stock,
            'has_sizes' => count($p->variant_options) > 1,
            'url' => route('product', $p->slug),
        ];
    }

    /** Product card for the chat widget; also used to redraw saved replies with live prices. */
    public static function productCard(Product $p): array
    {
        return [
            'id' => $p->id,
            'name' => $p->name,
            'brand' => $p->brand,
            'image' => media($p->image),
            'price' => money($p->final_price),
            'old' => $p->on_sale ? money($p->price) : null,
            'off' => $p->on_sale && $p->price > 0 ? (int) round((1 - $p->final_price / $p->price) * 100) : null,
            'url' => route('product', $p->slug),
            'in_stock' => $p->in_stock,
            'quick' => $p->in_stock && count($p->variant_options) <= 1,
        ];
    }
}
