<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class TrackingController extends Controller
{
    /** Google tag e-commerce events the storefront sends: key => [label, when]. */
    public const EVENTS = [
        'page_view' => ['Page View', 'Tracks when a page is viewed.'],
        'view_item' => ['View Item', 'When a product page is viewed.'],
        'add_to_cart' => ['Add to Cart', 'When a product is added to cart.'],
        'begin_checkout' => ['Begin Checkout', 'When checkout is started.'],
        'purchase' => ['Purchase', 'When an order is completed.'],
        'search' => ['Search', 'When a product search is performed.'],
    ];

    /** Which events are on, for the storefront script; null when no Google tag is set. */
    public static function storefrontFlags(): ?array
    {
        if (! setting('ga_id')) {
            return null;
        }

        return collect(array_keys(self::EVENTS))->mapWithKeys(fn ($e) => [$e => setting('ga_event_'.$e, '1') === '1'])->all();
    }

    public function index()
    {
        $events = collect(self::EVENTS)->map(fn ($e, $key) => $e + [2 => setting('ga_event_'.$key, '1') === '1']);

        return view('admin.tracking.index', [
            'gaId' => setting('ga_id'),
            'fbId' => setting('fb_pixel_id'),
            'events' => $events,
            'activeEvents' => $events->filter(fn ($e) => $e[2])->count(),
            'verified' => Cache::get('ga_verified_at'),
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'ga_id' => ['nullable', 'string', 'max:30', 'regex:/^(G|GT|AW|UA)-[A-Z0-9-]+$/i'],
            'fb_pixel_id' => ['nullable', 'string', 'max:30', 'regex:/^\d{6,20}$/'],
            'events' => 'nullable|array',
        ], ['ga_id.regex' => 'Use the Measurement ID from Google, for example G-ABCD1234EF.', 'fb_pixel_id.regex' => 'The Meta Pixel ID is a number.']);

        Setting::updateOrCreate(['key' => 'ga_id'], ['value' => strtoupper((string) ($data['ga_id'] ?? ''))]);
        Setting::updateOrCreate(['key' => 'fb_pixel_id'], ['value' => (string) ($data['fb_pixel_id'] ?? '')]);
        if ($request->boolean('events_present')) {
            foreach (array_keys(self::EVENTS) as $event) {
                Setting::updateOrCreate(['key' => 'ga_event_'.$event], ['value' => in_array($event, (array) ($data['events'] ?? []), true) ? '1' : '0']);
            }
        }
        Cache::forget('site_settings');
        Cache::forget('ga_verified_at');

        return back()->with('success', 'Tracking settings saved.');
    }

    /** Loads the live home page and checks that the Google tag with this ID is on it. */
    public function verify()
    {
        $id = (string) setting('ga_id');
        if ($id === '') {
            return back()->with('error', 'Add your Google Pixel ID first.');
        }
        try {
            $html = Http::timeout(15)->get(route('home'))->body();
        } catch (\Throwable) {
            return back()->with('error', 'Could not load the website to check it. Try again in a minute.');
        }
        if (str_contains($html, 'googletagmanager.com/gtag/js?id='.$id)) {
            Cache::forever('ga_verified_at', now()->toIso8601String());

            return back()->with('success', 'The Google tag '.$id.' is installed on your website.');
        }

        return back()->with('error', 'The Google tag was not found on the home page yet. Clear the cache and try again.');
    }
}
