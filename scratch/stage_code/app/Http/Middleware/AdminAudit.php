<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\AdminActivity;
use App\Models\Order;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Writes one line to the working history for every successful change made in the admin panel.
 * Reads (GET) are not logged; failed or rejected changes are not logged either.
 */
class AdminAudit
{
    protected const SKIP = ['admin.logout', 'admin.editor.upload'];

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($request->isMethodSafe() || $response->getStatusCode() >= 400 || session('errors')?->any()) {
            return $response;
        }
        $route = $request->route();
        $name = (string) $route?->getName();
        if (in_array($name, self::SKIP, true)) {
            return $response;
        }

        [$module, $action, $details] = $this->describe($request, $name);
        AdminActivity::record($module, $action, $details);

        return $response;
    }

    /** @return array{0: string, 1: string, 2: ?string} */
    protected function describe(Request $request, string $name): array
    {
        $verb = match ($request->method()) {
            'POST' => 'Created',
            'PUT', 'PATCH' => 'Updated',
            'DELETE' => 'Deleted',
            default => 'Changed',
        };
        $label = $request->input('name') ?? $request->input('title') ?? $request->input('code') ?? $request->input('question');
        $label = is_string($label) ? Str::limit(strip_tags($label), 120) : null;

        if (str_starts_with($name, 'admin.resource.')) {
            $key = (string) $request->route('resource');
            $res = config("admin.resources.$key", []);
            $singular = $res['singular'] ?? Str::singular(Str::headline($key));
            $module = Str::headline(match ($key) {
                'products' => 'Products', 'categories', 'brands', 'concerns', 'ingredients' => 'Catalogue',
                'customers', 'return-requests', 'stock-alerts', 'subscribers' => 'Customers',
                'coupons' => 'Promotions', default => 'Content',
            });
            $action = str_ends_with($name, '.toggle') ? 'Switched '.strtolower($singular) : $verb.' '.strtolower($singular);

            return [$module, $action, $label ?? ($request->route('id') ? $singular.' #'.$request->route('id') : null)];
        }

        if (str_starts_with($name, 'admin.orders.') || str_starts_with($name, 'admin.call-center.') || str_starts_with($name, 'admin.incomplete.')) {
            $order = $request->route('order');
            $number = $order instanceof Order ? '#'.$order->order_number : null;
            $status = $request->input('status');
            $detail = trim(($number ?? '').($status ? ' marked '.(Order::STATUSES[$status] ?? $status) : ''));
            $count = is_array($request->input('ids')) ? count($request->input('ids')).' orders' : null;
            $action = Str::of($name)->after('admin.')->replace(['.', '-'], ' ')->headline()->toString();

            return ['Orders', $action, $detail !== '' ? $detail : $count];
        }

        if ($name === 'admin.settings.update') {
            $group = (string) $request->route('group');

            return ['Settings', 'Changed settings', config("settings.$group.title", Str::headline($group))];
        }

        $section = Str::of($name)->after('admin.')->before('.')->replace('-', ' ')->headline()->toString();

        return [$section ?: 'Admin', $verb.' '.strtolower(Str::singular($section)), $label];
    }
}
