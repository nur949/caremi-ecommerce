<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Concern;
use App\Models\ContactMessage;
use App\Models\Faq;
use App\Models\Ingredient;
use App\Models\Page;
use App\Models\Product;
use App\Models\Subscriber;
use App\Support\Notifier;
use Illuminate\Http\Request;

class PageController extends Controller
{
    public function page(string $slug)
    {
        $page = Page::where('slug', $slug)->where('is_active', true)->first();
        if (! $page && ($slug === 'why-skin-rosy' || $slug === 'why-caremi')) {
            $fallbackSlug = $slug === 'why-skin-rosy' ? 'why-caremi' : 'why-skin-rosy';
            $page = Page::where('slug', $fallbackSlug)->where('is_active', true)->first();
        }
        if (! $page) {
            abort(404);
        }
        $view = view()->exists('site.pages.'.$slug) ? 'site.pages.'.$slug : 'site.page';

        return view($view, compact('page'));
    }

    public function contact()
    {
        return view('site.contact', ['page' => Page::where('slug', 'contact')->first()]);
    }

    public function submitContact(Request $request)
    {
        // Honeypot: bots fill every field.
        if ($request->filled('website')) {
            return $request->expectsJson() ? response()->json(['message' => 'Thank you.']) : back();
        }
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'email' => 'nullable|email|max:160|required_without:phone',
            'phone' => 'nullable|string|max:20|required_without:email',
            'subject' => 'nullable|string|max:160',
            'message' => 'required|string|max:3000',
        ]);
        $msg = ContactMessage::create($data + ['ip' => $request->ip()]);
        Notifier::send('Website message from '.$msg->name, [
            'Name' => $msg->name, 'Email' => $msg->email, 'Phone' => $msg->phone,
            'Subject' => $msg->subject, 'Message' => $msg->message,
        ], $msg->email);
        $thanks = 'Thank you. We will get back to you shortly.';

        return $request->expectsJson() ? response()->json(['message' => $thanks, 'reset' => true]) : back()->with('success', $thanks);
    }

    public function subscribe(Request $request)
    {
        $data = $request->validate(['email' => 'required|email|max:160']);
        Subscriber::firstOrCreate(['email' => strtolower($data['email'])], ['ip' => $request->ip()]);
        $msg = 'Thank you for subscribing.';

        return $request->expectsJson() ? response()->json(['message' => $msg]) : back()->with('success', $msg);
    }

    public function faq()
    {
        return view('site.faq', ['faqs' => Faq::active()->get()]);
    }

    /**
     * Sitemap with last-modified dates and product images. Listing pages change whenever
     * products do, so they take the newest product date.
     */
    public function sitemap()
    {
        $products = Product::active()->get(['slug', 'name', 'image', 'updated_at']);
        $newest = $products->max('updated_at') ?? now();
        $urls = collect([[route('home'), $newest, '1.0'], [route('shop'), $newest, '0.9'], [route('offers'), $newest, '0.8']]);
        foreach ([route('brands'), route('concerns'), route('ingredients'), route('reels'), route('journal'), route('routine'), route('contact'), route('faq')] as $u) {
            $urls->push([$u, null, '0.5']);
        }
        if (setting('wholesale_enabled', '0') === '1') {
            $urls->push([route('wholesale'), null, '0.4']);
        }
        Category::active()->get(['slug', 'updated_at'])->each(fn ($c) => $urls->push([route('collection', $c->slug), max($c->updated_at, $newest), '0.8']));
        Brand::active()->get(['slug', 'updated_at'])->each(fn ($b) => $urls->push([route('brand', $b->slug), $b->updated_at, '0.7']));
        Concern::active()->get(['slug', 'updated_at'])->each(fn ($c) => $urls->push([route('concern', $c->slug), $c->updated_at, '0.7']));
        Ingredient::active()->get(['slug', 'updated_at'])->each(fn ($i) => $urls->push([route('ingredient', $i->slug), $i->updated_at, '0.6']));
        Article::published()->get(['slug', 'updated_at'])->each(fn ($a) => $urls->push([route('journal.show', $a->slug), $a->updated_at, '0.6']));
        Page::where('is_active', true)->where('slug', '!=', 'contact')->get(['slug', 'updated_at'])->each(fn ($p) => $urls->push([route('page', $p->slug), $p->updated_at, '0.4']));

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">';
        foreach ($urls->unique(0) as [$loc, $date, $priority]) {
            $xml .= '<url><loc>'.e($loc).'</loc>'.($date ? '<lastmod>'.$date->toAtomString().'</lastmod>' : '').'<priority>'.$priority.'</priority></url>';
        }
        foreach ($products as $p) {
            $xml .= '<url><loc>'.e(route('product', $p->slug)).'</loc><lastmod>'.$p->updated_at?->toAtomString().'</lastmod><priority>0.8</priority>'
                .($p->image ? '<image:image><image:loc>'.e(media($p->image)).'</image:loc><image:title>'.e($p->name).'</image:title></image:image>' : '').'</url>';
        }
        $xml .= '</urlset>';

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8', 'Cache-Control' => 'public, max-age=3600']);
    }

    /** robots.txt with the real sitemap address and the private areas closed to crawlers. */
    public function robots()
    {
        $admin = trim((string) config('app.admin_path', 'admin'), '/');
        $lines = ['User-agent: *'];
        foreach (["/$admin", '/cart', '/checkout', '/account', '/wishlist', '/order/', '/track-order', '/search/', '/products/', '/product/*/quick', '/reels/*/quick', '/chat/', '/seller', '/wholesale/', '/return-request', '/lp/', '/*?*sort=', '/*?*min=', '/*?*max='] as $path) {
            $lines[] = 'Disallow: '.$path;
        }
        $lines[] = '';
        $lines[] = 'Sitemap: '.route('sitemap');

        return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8', 'Cache-Control' => 'public, max-age=86400']);
    }
}
