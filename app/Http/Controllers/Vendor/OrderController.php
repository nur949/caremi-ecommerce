<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\VendorOrder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Orders that include this vendor's products. Skin Rosy delivers, so vendors see what to pack
 * and the order status, not the shopper's phone or address.
 */
class OrderController extends Controller
{
    public function index(Request $request)
    {
        $vendor = $request->user('vendor');
        $filter = in_array($request->query('show'), ['new', 'packed', 'handed_over'], true) ? $request->query('show') : null;

        $orders = $vendor->orders()
            ->with(['order:id,order_number,status,area,created_at', 'order.items:id,order_id,vendor_id,name,variant,color,qty,price,total'])
            ->when($filter, fn ($q) => $q->where('fulfillment', $filter))
            ->latest()->paginate(20)->withQueryString();

        return view('vendor.orders.index', ['orders' => $orders, 'filter' => $filter]);
    }

    public function update(Request $request, VendorOrder $vendorOrder)
    {
        abort_unless($vendorOrder->vendor_id === $request->user('vendor')->id, 404);
        $data = $request->validate(['fulfillment' => ['required', Rule::in(array_keys(VendorOrder::FULFILLMENT))]]);
        abort_if(in_array($vendorOrder->order->status, ['cancelled', 'returned', 'delivered'], true), 422, 'This order is closed.');

        $vendorOrder->update($data);

        return back()->with('success', 'Order '.$vendorOrder->order->order_number.' marked '.strtolower(VendorOrder::FULFILLMENT[$data['fulfillment']]).'.');
    }
}
