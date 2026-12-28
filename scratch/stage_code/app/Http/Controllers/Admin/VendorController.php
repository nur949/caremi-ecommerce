<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Vendor;
use App\Models\VendorLedger;
use App\Support\Sms;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/** Approve and manage sellers: status, commission, product review and manual ledger entries. */
class VendorController extends Controller
{
    public function index(Request $request)
    {
        $status = in_array($request->query('status'), array_keys(Vendor::STATUSES), true) ? $request->query('status') : null;
        $q = trim((string) $request->query('q'));

        $vendors = Vendor::query()
            ->withCount(['products', 'products as review_count' => fn ($p) => $p->where('is_approved', false)])
            ->withSum('ledger as balance', 'amount')
            ->when($status, fn ($query) => $query->where('status', $status))
            ->when($q !== '', fn ($query) => $query->where(fn ($w) => $w->where('shop_name', 'like', '%'.addcslashes($q, '%_\\').'%')
                ->orWhere('email', 'like', '%'.addcslashes($q, '%_\\').'%')->orWhere('phone', 'like', '%'.addcslashes($q, '%_\\').'%')))
            ->latest()->paginate(25)->withQueryString();

        return view('admin.vendors.index', [
            'vendors' => $vendors,
            'status' => $status,
            'q' => $q,
            'counts' => Vendor::selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status'),
            'reviewTotal' => Product::whereNotNull('vendor_id')->where('is_approved', false)->count(),
        ]);
    }

    public function show(Vendor $vendor)
    {
        return view('admin.vendors.show', [
            'vendor' => $vendor,
            'balance' => $vendor->balance(),
            'available' => $vendor->availableBalance(),
            'pending' => $vendor->pendingEarnings(),
            'review' => $vendor->products()->where('is_approved', false)->latest()->get(['id', 'name', 'slug', 'image', 'price', 'stock', 'updated_at']),
            'products' => $vendor->products()->where('is_approved', true)->latest()->take(20)->get(['id', 'name', 'price', 'sale_price', 'stock', 'is_active']),
            'ledger' => $vendor->ledger()->latest('id')->take(30)->get(),
        ]);
    }

    public function status(Request $request, Vendor $vendor)
    {
        $data = $request->validate(['status' => ['required', Rule::in(array_keys(Vendor::STATUSES))], 'admin_note' => 'nullable|string|max:500']);
        $vendor->forceFill([
            'status' => $data['status'],
            'admin_note' => $data['admin_note'] ?? null,
            'approved_at' => $data['status'] === 'approved' ? ($vendor->approved_at ?? now()) : $vendor->approved_at,
        ])->save();
        if ($data['status'] === 'approved' && Sms::configured()) {
            Sms::send($vendor->phone, 'Your shop '.$vendor->shop_name.' is approved on '.setting('site_name', 'Skin Rosy').'. Sign in: '.route('vendor.login'));
        }

        return back()->with('success', $vendor->shop_name.': '.strtolower(Vendor::STATUSES[$data['status']]).'.');
    }

    public function commission(Request $request, Vendor $vendor)
    {
        $data = $request->validate(['commission_rate' => 'nullable|numeric|min:0|max:90']);
        $vendor->forceFill(['commission_rate' => $data['commission_rate'] ?? null])->save();

        return back()->with('success', 'Commission for '.$vendor->shop_name.' is now '.$vendor->commissionRate().'%. It applies to new orders.');
    }

    public function adjust(Request $request, Vendor $vendor)
    {
        $data = $request->validate(['amount' => 'required|numeric|not_in:0|between:-1000000,1000000', 'note' => 'required|string|max:255']);
        VendorLedger::create(['vendor_id' => $vendor->id, 'type' => 'adjustment', 'amount' => round((float) $data['amount'], 2), 'note' => $data['note'], 'user_id' => $request->user()->id]);

        return back()->with('success', 'Ledger adjusted by '.money((float) $data['amount']).'.');
    }

    public function approveProduct(Vendor $vendor, Product $product)
    {
        abort_unless($product->vendor_id === $vendor->id, 404);
        $product->forceFill(['is_approved' => true])->save();

        return back()->with('success', $product->name.' is live.');
    }

    public function license(Vendor $vendor)
    {
        abort_unless($vendor->trade_license && Storage::disk('local')->exists($vendor->trade_license), 404);

        return Storage::disk('local')->response($vendor->trade_license, 'vendor-licence-'.$vendor->id.'.'.pathinfo($vendor->trade_license, PATHINFO_EXTENSION), [
            'Content-Security-Policy' => "default-src 'none'; img-src 'self'; style-src 'unsafe-inline'",
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
