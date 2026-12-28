<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class CourierSetupController extends Controller
{
    /** Couriers with an API in this app: key => [name, kind, colour]. */
    public const COURIERS = [
        'steadfast' => ['Steadfast', 'Courier', '#1E8E4B'],
        'pathao' => ['Pathao', 'Courier & Parcel', '#E5262D'],
        'carrybee' => ['Carrybee', 'Courier', '#F2A51A'],
    ];

    public function index()
    {
        $connected = [
            'steadfast' => (bool) (setting('steadfast_api_key') && setting('steadfast_secret_key')),
            'pathao' => (bool) (setting('pathao_client_id') && setting('pathao_client_secret') && setting('pathao_username') && setting('pathao_password') && setting('pathao_store_id')),
            'carrybee' => (bool) setting('carrybee_api_key'),
        ];

        return view('admin.couriers.index', [
            'couriers' => self::COURIERS,
            'connected' => $connected,
            'shipments' => Order::whereNotNull('courier')->latest('courier_sent_at')->latest('id')->take(8)->get(),
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'default_courier' => 'required|in:steadfast,pathao,carrybee,manual',
            'pickup_address' => 'nullable|string|max:255',
        ]);
        foreach ($data as $key => $value) {
            Setting::updateOrCreate(['key' => $key], ['value' => (string) $value]);
        }
        Cache::forget('site_settings');

        return back()->with('success', 'Courier settings saved.');
    }
}
