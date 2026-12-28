<?php

namespace App\Support\Security;

use App\Http\Controllers\CheckoutController;
use App\Http\Middleware\DeviceIdMiddleware;
use App\Models\Order;
use Illuminate\Http\Request;
use RuntimeException;

/**
 * Checks an order before it is placed, from the website checkout or the AI sales chat.
 * Refusals carry a message for the shopper; repeat offenders are blocked by SecurityGuard.
 */
class OrderRiskGuard
{
    /**
     * @return array{advance_only: bool} advance_only: this phone has a history of refused parcels,
     *                                   so cash on delivery is not offered.
     *
     * @throws RuntimeException with a message safe to show the shopper
     */
    public static function check(Request $request, string $phone, string $name, string $address, string $paymentMethod = 'cod'): array
    {
        $hotline = setting('hotline', setting('phone', ''));

        if (self::looksFake($phone, $name, $address)) {
            SecurityGuard::report($request, 'fake_order', "name: {$name}; address: ".mb_substr($address, 0, 80), $phone, 'low');
            throw new RuntimeException('Please share your real full name and a complete delivery address (house, road, area) so the rider can find you.');
        }

        if (CheckoutController::isDuplicate($phone) || self::recentOrder($phone)) {
            SecurityGuard::report($request, 'duplicate_order', 'Repeat order from the same phone', $phone, 'low');
            throw new RuntimeException(CheckoutController::duplicateMessage() ?: "You already placed an order with this number a short while ago. To change it, please call us on {$hotline}.");
        }

        $device = DeviceIdMiddleware::id($request);
        $limit = max(2, (int) setting('security_max_orders_per_day', 3));
        $since = now()->subDay();
        $fromSource = Order::where('created_at', '>=', $since)
            ->where(fn ($q) => $q->where('ip', $request->ip())->when($device, fn ($w) => $w->orWhere('device_id', $device)));
        $orders = (clone $fromSource)->count();
        $phones = (clone $fromSource)->distinct()->count('phone');
        if ($orders >= $limit || $phones >= 3) {
            SecurityGuard::report($request, 'order_velocity', "{$orders} orders, {$phones} phones in 24 hours", $phone, 'high');
            throw new RuntimeException("We could not take this order online. Please call us on {$hotline} and our team will help.");
        }

        $history = Order::where('phone', $phone)->selectRaw("SUM(status IN ('cancelled','returned')) AS refused, SUM(status = 'delivered') AS delivered")->first();
        $advanceOnly = (int) $history?->refused >= 3 && (int) $history?->delivered === 0;
        if ($advanceOnly && $paymentMethod === 'cod') {
            SecurityGuard::report($request, 'fraud_history', "{$history->refused} refused parcels, none delivered", $phone, 'low');
            throw new RuntimeException('For this number we can only take orders paid in advance with bKash or Nagad. Please choose one of those, or call us on '.$hotline.'.');
        }

        return ['advance_only' => $advanceOnly];
    }

    /** Same phone with an open order in the last 30 minutes, even when the duplicate setting is off. */
    protected static function recentOrder(string $phone): bool
    {
        return Order::where('phone', $phone)
            ->whereNotIn('status', Order::RELEASED)
            ->where('created_at', '>=', now()->subMinutes(30))
            ->exists();
    }

    protected static function looksFake(string $phone, string $name, string $address): bool
    {
        $name = trim($name);
        $address = trim($address);

        return preg_match('/(\d)\1{6,}/', substr($phone, 3)) === 1
            || in_array(substr($phone, 3), ['12345678', '87654321'], true)
            || mb_strlen($name) < 2
            || preg_match('/\d{3,}|https?:|www\.|[<>{}]/i', $name) === 1
            || mb_strlen($address) < 8
            || preg_match('/https?:|www\.|[<>{}]/i', $address) === 1
            || preg_match('/^(test|asdf|qwer|xxx|abc)/i', $name) === 1;
    }
}
