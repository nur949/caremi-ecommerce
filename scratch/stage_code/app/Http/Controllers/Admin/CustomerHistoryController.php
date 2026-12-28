<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderHistory;
use App\Models\ReturnRequest;
use App\Models\Review;
use Illuminate\Http\Request;

class CustomerHistoryController extends Controller
{
    public const TABS = ['orders' => ['Order History', 'cart'], 'activity' => ['Activity Log', 'activity'], 'details' => ['Customer Details', 'user'], 'addresses' => ['Addresses', 'map-pin'], 'reviews' => ['Reviews', 'star']];

    public function show(Request $request, Customer $customer)
    {
        $tab = array_key_exists($request->query('tab'), self::TABS) ? $request->query('tab') : 'orders';
        // Orders placed while signed in, plus guest orders from the same mobile number.
        $orders = fn () => Order::where(fn ($q) => $q->where('customer_id', $customer->id)->when($customer->phone, fn ($w) => $w->orWhere('phone', $customer->phone)));
        $kept = fn () => $orders()->whereNotIn('status', Order::RELEASED);
        $count = $orders()->count();
        $spent = (float) $kept()->sum('total');
        $keptCount = $kept()->count();

        $timeline = collect()
            ->merge($orders()->latest()->take(15)->get()->map(fn ($o) => ['at' => $o->created_at, 'text' => 'Placed an order #'.$o->order_number, 'tag' => 'Order', 'tone' => 't-green', 'icon' => 'cart']))
            ->merge(OrderHistory::whereIn('order_id', $orders()->pluck('id'))->whereIn('status', ['shipped', 'delivered', 'cancelled', 'returned'])->with('order:id,order_number')->latest()->take(15)->get()
                ->map(fn ($h) => ['at' => $h->created_at, 'text' => 'Order '.(Order::STATUSES[$h->status] ?? $h->status).' #'.$h->order?->order_number, 'tag' => Order::STATUSES[$h->status] ?? $h->status, 'tone' => $h->status === 'delivered' ? 't-green' : ($h->status === 'shipped' ? 't-blue' : 't-grey'), 'icon' => $h->status === 'delivered' ? 'check-circle' : 'truck']))
            ->merge($customer->phone ? Review::where('phone', $customer->phone)->latest()->take(10)->get()->map(fn ($r) => ['at' => $r->created_at, 'text' => 'Submitted a product review ('.$r->rating.'/5)', 'tag' => 'Review', 'tone' => 't-yellow', 'icon' => 'star']) : collect())
            ->merge($customer->phone ? ReturnRequest::where('phone', $customer->phone)->latest()->take(10)->get()->map(fn ($r) => ['at' => $r->created_at, 'text' => 'Requested a return for #'.$r->order_number, 'tag' => 'Return', 'tone' => 't-pink', 'icon' => 'return']) : collect())
            ->when($customer->last_login_at, fn ($c) => $c->push(['at' => $customer->last_login_at, 'text' => 'Logged in to account', 'tag' => 'Login', 'tone' => 't-purple', 'icon' => 'login']))
            ->push(['at' => $customer->created_at, 'text' => 'Created an account', 'tag' => 'Account', 'tone' => 't-purple', 'icon' => 'user'])
            ->filter(fn ($e) => $e['at'])->sortByDesc('at')->take(12)->values();

        return view('admin.customers.history', [
            'customer' => $customer,
            'tab' => $tab,
            'stats' => ['orders' => $count, 'spent' => $spent, 'aov' => $keptCount ? $spent / $keptCount : 0, 'last' => $orders()->max('created_at')],
            'orderList' => $orders()->with('items:id,order_id,image')->latest()->paginate(8)->withQueryString(),
            'timeline' => $timeline,
            'addresses' => $orders()->select('address', 'area', 'city')->whereNotNull('address')->distinct()->take(10)->get(),
            'reviews' => $customer->phone ? Review::where('phone', $customer->phone)->with('product:id,name,slug')->latest()->take(20)->get() : collect(),
            'vip' => $spent >= 10000 || $keptCount >= 5,
        ]);
    }
}
