<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Order;
use App\Support\Sms;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/** Admin review of wholesale applications: approve, reject with a reason, or revoke. */
class WholesaleAccountController extends Controller
{
    public function index(Request $request)
    {
        $status = in_array($request->query('status'), array_keys(Customer::WHOLESALE_STATUSES), true) ? $request->query('status') : 'pending';
        $q = trim((string) $request->query('q'));

        $accounts = Customer::where('wholesale_status', $status)
            ->when($q !== '', fn ($query) => $query->where(fn ($w) => $w->where('business_name', 'like', '%'.addcslashes($q, '%_\\').'%')
                ->orWhere('phone', 'like', '%'.addcslashes($q, '%_\\').'%')->orWhere('name', 'like', '%'.addcslashes($q, '%_\\').'%')))
            ->latest('wholesale_requested_at')
            ->paginate(25)->withQueryString();

        return view('admin.wholesale.index', [
            'accounts' => $accounts,
            'status' => $status,
            'q' => $q,
            'counts' => Customer::whereNotNull('wholesale_status')->selectRaw('wholesale_status, count(*) as c')->groupBy('wholesale_status')->pluck('c', 'wholesale_status'),
        ]);
    }

    public function show(Customer $customer)
    {
        abort_unless($customer->wholesale_status, 404);
        $orders = Order::where('customer_id', $customer->id)->where('is_wholesale', true)->latest()->take(10)->get(['id', 'order_number', 'total', 'status', 'created_at']);

        return view('admin.wholesale.show', ['customer' => $customer, 'orders' => $orders]);
    }

    public function approve(Customer $customer)
    {
        abort_unless($customer->wholesale_status, 404);
        $customer->forceFill(['wholesale_status' => 'approved', 'wholesale_note' => null, 'wholesale_approved_at' => now()])->save();
        $this->tell($customer, 'Your '.setting('site_name', 'Skin Rosy').' wholesale account is approved. Sign in to see wholesale prices: '.route('wholesale.dashboard'));

        return back()->with('success', $customer->business_name.' can now buy at wholesale prices.');
    }

    public function reject(Request $request, Customer $customer)
    {
        abort_unless($customer->wholesale_status, 404);
        $data = $request->validate(['note' => 'nullable|string|max:500']);
        $customer->forceFill(['wholesale_status' => 'rejected', 'wholesale_note' => $data['note'] ?? null, 'wholesale_approved_at' => null])->save();

        return back()->with('success', 'Wholesale access for '.$customer->business_name.' is off.');
    }

    /** Licences live on the private disk; only signed-in staff with customer access reach this. */
    public function license(Customer $customer)
    {
        abort_unless($customer->trade_license && Storage::disk('local')->exists($customer->trade_license), 404);

        return Storage::disk('local')->response($customer->trade_license, 'trade-licence-'.$customer->id.'.'.pathinfo($customer->trade_license, PATHINFO_EXTENSION), [
            'Content-Security-Policy' => "default-src 'none'; img-src 'self'; style-src 'unsafe-inline'",
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    protected function tell(Customer $customer, string $message): void
    {
        if (Sms::configured() && $customer->phone) {
            Sms::send($customer->phone, $message);
        }
    }
}
