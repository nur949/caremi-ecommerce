<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Support\SeoScore;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SeoController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q'));
        $products = Product::query()
            ->when($q !== '', fn ($w) => $w->where('name', 'like', '%'.addcslashes($q, '%_\\').'%'))
            ->with('images')->orderBy('name')->paginate(20)->withQueryString();
        $scores = $products->getCollection()->mapWithKeys(fn ($p) => [$p->id => SeoScore::for($p)]);

        return view('admin.seo.index', compact('products', 'scores', 'q'));
    }

    public function edit(Product $product)
    {
        $product->load('images');

        return view('admin.seo.edit', ['product' => $product, 'seo' => SeoScore::for($product)]);
    }

    public function update(Request $request, Product $product)
    {
        $data = $request->validate([
            'meta_title' => 'nullable|string|max:120',
            'meta_description' => 'nullable|string|max:320',
            'slug' => ['required', 'string', 'max:160', 'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/', Rule::unique('products', 'slug')->ignore($product->id)],
            'focus_keyword' => 'nullable|string|max:120',
            'seo_keywords' => 'nullable|string|max:600',
        ]);
        $product->forceFill([
            'meta_title' => ($data['meta_title'] ?? null) ?: null,
            'meta_description' => ($data['meta_description'] ?? null) ?: null,
            'slug' => Str::slug($data['slug']),
            'focus_keyword' => ($data['focus_keyword'] ?? null) ?: null,
            'seo_keywords' => collect(explode(',', (string) ($data['seo_keywords'] ?? '')))->map(fn ($k) => trim($k))->filter()->unique()->take(10)->values()->all() ?: null,
        ])->save();

        return redirect()->route('admin.seo.edit', $product)->with('success', 'SEO saved. New score: '.SeoScore::for($product->fresh(['images']))['score'].'/100.');
    }
}
