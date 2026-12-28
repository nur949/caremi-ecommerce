<?php

namespace App\Actions;

use App\Models\Order;
use App\Models\VendorLedger;
use App\Models\VendorOrder;
use Illuminate\Support\Facades\DB;

/**
 * Vendor money moves only on delivery: a delivered order credits each vendor's earning once,
 * and a delivered order that is later returned takes it back. Both are safe to run twice.
 */
class SettleVendorEarnings
{
    public static function credit(Order $order): void
    {
        DB::transaction(function () use ($order) {
            $parts = VendorOrder::where('order_id', $order->id)->whereNull('settled_at')->lockForUpdate()->get();
            foreach ($parts as $part) {
                VendorLedger::create([
                    'vendor_id' => $part->vendor_id, 'type' => 'earning', 'amount' => $part->earning, 'order_id' => $order->id,
                    'note' => 'Order '.$order->order_number.' delivered ('.money($part->items_total).' less '.money($part->commission).' commission)',
                ]);
                $part->update(['settled_at' => now()]);
            }
        });
    }

    public static function reverse(Order $order): void
    {
        DB::transaction(function () use ($order) {
            $parts = VendorOrder::where('order_id', $order->id)->whereNotNull('settled_at')->lockForUpdate()->get();
            foreach ($parts as $part) {
                VendorLedger::create([
                    'vendor_id' => $part->vendor_id, 'type' => 'reversal', 'amount' => -$part->earning, 'order_id' => $order->id,
                    'note' => 'Order '.$order->order_number.' returned',
                ]);
                $part->update(['settled_at' => null]);
            }
        });
    }
}
