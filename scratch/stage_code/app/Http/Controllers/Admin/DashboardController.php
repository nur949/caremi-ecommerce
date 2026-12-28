<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public const RANGES = [7 => 'Last 7 Days', 30 => 'Last 30 Days', 90 => 'Last 90 Days'];

    public function __invoke(Request $request)
    {
        $days = array_key_exists((int) $request->query('days'), self::RANGES) ? (int) $request->query('days') : 30;
        $to = now();
        $from = today()->subDays($days - 1);
        $prevFrom = $from->copy()->subDays($days);
        $prevTo = $from->copy()->subSecond();

        // Cancelled and returned orders do not count as sales.
        $sales = fn () => Order::whereNotIn('status', Order::RELEASED);
        $totals = fn (Carbon $a, Carbon $b) => $sales()->whereBetween('created_at', [$a, $b])->selectRaw('COUNT(*) n, COALESCE(SUM(total), 0) s')->first();

        $cur = $totals($from, $to);
        $prev = $totals($prevFrom, $prevTo);
        $aov = $cur->n ? $cur->s / $cur->n : 0;
        $prevAov = $prev->n ? $prev->s / $prev->n : 0;

        $stats = [
            'sales' => ['value' => (float) $cur->s, 'change' => $this->change($cur->s, $prev->s)],
            'orders' => ['value' => (int) $cur->n, 'change' => $this->change($cur->n, $prev->n)],
            'customers' => ['value' => Customer::count(), 'change' => $this->change(
                Customer::whereBetween('created_at', [$from, $to])->count(),
                Customer::whereBetween('created_at', [$prevFrom, $prevTo])->count(),
            )],
            'products' => ['value' => Product::count(), 'new' => Product::whereBetween('created_at', [$from, $to])->count()],
            'aov' => ['value' => $aov, 'change' => $this->change($aov, $prevAov)],
        ];

        // Every day in the range is present, even with no orders.
        $rows = $sales()->whereBetween('created_at', [$from, $to])->selectRaw('DATE(created_at) d, SUM(total) s')->groupBy('d')->pluck('s', 'd');
        $chart = collect(range(0, $days - 1))->map(fn ($i) => [
            'd' => $from->copy()->addDays($i)->format('M d'),
            's' => (float) ($rows[$from->copy()->addDays($i)->toDateString()] ?? 0),
        ]);

        $statusCounts = Order::whereBetween('created_at', [$from, $to])->selectRaw('status, COUNT(*) c')->groupBy('status')->pluck('c', 'status');

        $itemSales = fn () => OrderItem::query()->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereNotIn('orders.status', Order::RELEASED)->whereBetween('orders.created_at', [$from, $to]);
        $bestSellers = $itemSales()
            ->select('order_items.product_id', DB::raw('MAX(order_items.name) name'), DB::raw('MAX(order_items.image) image'), DB::raw('SUM(order_items.qty) sold'), DB::raw('MAX(order_items.price) price'))
            ->groupBy('order_items.product_id')->orderByDesc('sold')->take(5)->get();
        $byCategory = $itemSales()->join('products', 'products.id', '=', 'order_items.product_id')
            ->join('categories', 'categories.id', '=', 'products.category_id')
            ->select('categories.name', 'categories.image', DB::raw('SUM(order_items.total) s'))
            ->groupBy('categories.id', 'categories.name', 'categories.image')->orderByDesc('s')->take(5)->get();
        $categoryTotal = max(1, (float) $byCategory->sum('s'));

        return view('admin.dashboard', [
            'days' => $days,
            'from' => $from,
            'to' => $to,
            'stats' => $stats,
            'chart' => $chart,
            'statusCounts' => $statusCounts,
            'recentOrders' => Order::latest()->take(5)->get(),
            'bestSellers' => $bestSellers,
            'topCategories' => $byCategory->map(fn ($c) => ['name' => $c->name, 'image' => $c->image, 'share' => (int) round($c->s / $categoryTotal * 100)]),
        ]);
    }

    /** Percent change against the previous period; null when there is nothing to compare with. */
    protected function change(float|int|string $now, float|int|string $before): ?float
    {
        return (float) $before > 0 ? round(((float) $now - (float) $before) / (float) $before * 100, 1) : null;
    }
}
