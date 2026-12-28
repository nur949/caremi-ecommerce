<?php

namespace App\Http\Controllers;

use App\Actions\PlaceOrder;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Support\Notifier;
use App\Support\WholesaleCart;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;

/**
 * Wholesale accounts: a shopper (new or signed in) applies with business details, admin
 * approves, and from then on the shop shows that account wholesale prices.
 */
class WholesaleController extends Controller
{
    public function show(Request $request)
    {
        abort_unless(setting('wholesale_enabled', '0') === '1', 404);

        $customer = $request->user('customer');
        if ($customer?->isWholesale()) {
            return redirect()->route('wholesale.dashboard');
        }

        return view('site.wholesale', ['customer' => $customer]);
    }

    /** The wholesale buyer's own shop: only wholesale products, at wholesale prices. */
    public function dashboard(Request $request)
    {
        $customer = $this->buyer($request);
        $q = trim((string) $request->query('q'));
        $category = $request->filled('category') ? Category::active()->where('slug', (string) $request->query('category'))->first() : null;

        $products = Product::wholesale()
            ->when($q !== '', fn ($query) => $query->search(Str::limit($q, 60, '')))
            ->when($category, fn ($query) => $query->inCategory($category))
            ->orderByDesc('stock')->orderBy('name')
            ->paginate(24)->withQueryString();

        return view('site.wholesale-dashboard', [
            'customer' => $customer,
            'products' => $products,
            'categories' => Category::active()->whereNull('parent_id')->whereHas('products', fn ($p) => $p->wholesale())->orderBy('sort_order')->get(['id', 'name', 'slug']),
            'category' => $category,
            'q' => $q,
            'cart' => WholesaleCart::totals(),
            'orders' => $customer->orders()->where('is_wholesale', true)->take(5)->get(['id', 'order_number', 'total', 'status', 'created_at']),
        ]);
    }

    public function add(Request $request)
    {
        $this->buyer($request);
        $data = $request->validate(['product_id' => 'required|integer', 'qty' => 'required|integer|min:1|max:100000']);
        $product = Product::wholesale()->findOrFail($data['product_id']);
        WholesaleCart::add($product, min($data['qty'], max((int) setting('wholesale_max_line_qty', 500), 1)));

        return back()->with('success', $product->name.' added to your wholesale order.');
    }

    public function update(Request $request, int $product)
    {
        $this->buyer($request);
        $qty = (int) $request->validate(['qty' => 'required|integer|min:0|max:100000'])['qty'];
        WholesaleCart::set($product, min($qty, max((int) setting('wholesale_max_line_qty', 500), 1)));

        return back();
    }

    public function checkout(Request $request)
    {
        $customer = $this->buyer($request);
        $cart = WholesaleCart::totals((string) $request->old('area', 'inside'));
        if ($cart['lines']->isEmpty()) {
            return redirect()->route('wholesale.dashboard')->with('error', 'Your wholesale order is empty.');
        }

        return view('site.wholesale-checkout', ['customer' => $customer, 'cart' => $cart, 'methods' => Order::enabledPaymentMethods()]);
    }

    public function place(Request $request)
    {
        $customer = $this->buyer($request);
        $methods = array_keys(Order::enabledPaymentMethods());
        $mobile = array_values(array_diff($methods, ['cod']));
        $data = $request->validate([
            'customer_name' => 'required|string|max:120',
            'address' => 'required|string|max:500',
            'area' => 'required|in:inside,outside',
            'note' => 'nullable|string|max:1000',
            'payment_method' => 'required|in:'.implode(',', $methods),
            'transaction_id' => $mobile ? 'nullable|required_if:payment_method,'.implode(',', $mobile).'|string|max:40' : 'nullable',
            'sender_number' => $mobile ? 'nullable|required_if:payment_method,'.implode(',', $mobile).'|string|max:20' : 'nullable',
        ], [
            'transaction_id.required_if' => 'Please enter the transaction ID from your payment.',
            'sender_number.required_if' => 'Please enter the number you paid from.',
        ]);
        if (in_array($data['payment_method'], $mobile, true) && ! bd_phone($data['sender_number'] ?? '')) {
            throw ValidationException::withMessages(['sender_number' => 'Please enter the mobile number you paid from, for example 01712345678.']);
        }

        // The account was checked by admin, so the retail fraud checks do not apply here.
        $order = PlaceOrder::run($request, $data + ['email' => $customer->email], $customer->phone, 'wholesale', wholesale: true);
        if (! $order) {
            return redirect()->route('wholesale.dashboard');
        }

        return redirect()->route('order.complete', $order->order_number);
    }

    /** Only approved wholesale accounts get past this; others go to the application page. */
    protected function buyer(Request $request): Customer
    {
        abort_unless(setting('wholesale_enabled', '0') === '1', 404);
        $customer = $request->user('customer');
        if (! $customer?->isWholesale()) {
            throw new HttpResponseException(redirect()->route('wholesale'));
        }

        return $customer;
    }

    public function apply(Request $request)
    {
        abort_unless(setting('wholesale_enabled', '0') === '1', 404);
        $customer = $request->user('customer');
        if ($customer?->isWholesale()) {
            return redirect()->route('account')->with('success', 'Your wholesale account is already active.');
        }

        $request->merge(array_filter([
            'phone' => $customer ? null : (bd_phone($request->input('phone')) ?? $request->input('phone')),
            'email' => ! $customer && $request->filled('email') ? Str::lower(trim($request->input('email'))) : null,
        ]));
        $rules = [
            'business_name' => 'required|string|max:160',
            'business_address' => 'required|string|max:500',
            'trade_license' => [setting('wholesale_require_license', '0') === '1' ? 'required' : 'nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'mimetypes:application/pdf,image/jpeg,image/png', 'max:4096'],
        ];
        if (! $customer) {
            $rules += [
                'name' => 'required|string|max:120',
                'phone' => ['required', 'regex:/^01[3-9]\d{8}$/', Rule::unique('customers', 'phone')],
                'email' => ['nullable', 'email', 'max:160', Rule::unique('customers', 'email')],
                'password' => ['required', 'confirmed', PasswordRule::min(8)->letters()->numbers()],
            ];
        }
        $data = $request->validate($rules, [
            'phone.regex' => 'Enter a valid Bangladeshi mobile number, for example 01712345678.',
            'phone.unique' => 'An account with this mobile number already exists. Sign in first, then apply.',
            'email.unique' => 'An account with this email already exists. Sign in first, then apply.',
            'trade_license.mimes' => 'Upload the trade licence as a PDF, JPG or PNG.',
        ]);

        // Licences are private documents: random name on the private disk, shown only to admins.
        $license = $request->file('trade_license')?->store('wholesale-licences', 'local');

        $customer = DB::transaction(function () use ($customer, $data, $license) {
            $customer ??= Customer::create([
                'name' => clean_dashes($data['name']),
                'phone' => $data['phone'],
                'email' => $data['email'] ?? null,
                'password' => $data['password'],
            ]);
            $customer->forceFill([
                'business_name' => clean_dashes($data['business_name']),
                'business_address' => clean_dashes($data['business_address']),
                'trade_license' => $license ?? $customer->trade_license,
                'wholesale_status' => 'pending',
                'wholesale_note' => null,
                'wholesale_requested_at' => now(),
            ])->save();

            return $customer;
        });

        if (! Auth::guard('customer')->check()) {
            Auth::guard('customer')->login($customer, true);
            $request->session()->regenerate();
        }

        Notifier::send('Wholesale application: '.$customer->business_name, [
            'Business' => $customer->business_name,
            'Contact' => $customer->name.' / '.$customer->phone,
            'Address' => $customer->business_address,
            'Review' => route('admin.wholesale.show', $customer),
        ], $customer->email);

        return redirect()->route('wholesale')->with('success', 'Thank you. We will review your wholesale application and let you know.');
    }
}
