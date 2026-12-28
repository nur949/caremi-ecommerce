<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\VendorLedger;
use App\Models\VendorPayout;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Payout requests: admin sends the money outside the site, then records it here. */
class VendorPayoutController extends Controller
{
    public function index(Request $request)
    {
        $status = in_array($request->query('status'), array_keys(VendorPayout::STATUSES), true) ? $request->query('status') : 'requested';

        return view('admin.vendors.payouts', [
            'payouts' => VendorPayout::with('vendor:id,shop_name,phone')->where('status', $status)->latest('id')->paginate(25)->withQueryString(),
            'status' => $status,
            'counts' => VendorPayout::selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status'),
        ]);
    }

    public function pay(Request $request, VendorPayout $payout)
    {
        $data = $request->validate(['reference' => 'required|string|max:100']);

        // Locked and re-checked so a double click cannot pay or debit twice.
        DB::transaction(function () use ($payout, $data, $request) {
            $payout = VendorPayout::whereKey($payout->id)->lockForUpdate()->first();
            abort_unless($payout->status === 'requested', 422, 'This payout is already processed.');
            $payout->update(['status' => 'paid', 'reference' => $data['reference'], 'processed_by' => $request->user()->id, 'processed_at' => now()]);
            VendorLedger::create([
                'vendor_id' => $payout->vendor_id, 'type' => 'payout', 'amount' => -$payout->amount, 'vendor_payout_id' => $payout->id,
                'note' => 'Payout sent, reference '.$data['reference'], 'user_id' => $request->user()->id,
            ]);
        });

        return back()->with('success', 'Payout marked as paid.');
    }

    public function reject(Request $request, VendorPayout $payout)
    {
        $data = $request->validate(['note' => 'required|string|max:500']);
        abort_unless($payout->status === 'requested', 422, 'This payout is already processed.');
        $payout->update(['status' => 'rejected', 'note' => $data['note'], 'processed_by' => $request->user()->id, 'processed_at' => now()]);

        return back()->with('success', 'Payout request rejected.');
    }
}
