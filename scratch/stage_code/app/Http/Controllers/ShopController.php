<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Concern;
use App\Models\Faq;
use App\Models\HomeSection;
use App\Models\Ingredient;
use App\Models\Look;
use App\Models\Product;
use App\Models\Reel;
use App\Models\Slider;
use App\Support\ProductSections;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ShopController extends Controller
{
    public const SORTS = [
        'featured' => 'Recommended',
        'popular' => 'Best selling',
        'newest' => 'Newest',
        'price-asc' => 'Price: low to high',
        'price-desc' => 'Price: high to low',
        'discount' => 'Biggest discount',
        'rating' => 'Top rated',
    ];

    /** Home page product tabs: key => [label, view all url params]. */
    public const TABS = [
        'bestsellers' => ['Bestsellers', ['sort' => 'popular']],
        'new' => ['New Arrivals', ['sort' => 'newest']],
        'trending' => ['Trending', []],
        'offers' => ['Special Offer', ['sale' => 1]],
    ];

    /** The five-step routine shown on the home page and the routine builder. */
    public const ROUTINE = [
        ['cleanser', 'Cleanse', 'Remove sunscreen, oil and the day.'],
        ['toner', 'Tone', 'Rehydrate and prep the skin.'],
        ['serum-ampoule', 'Treat', 'One serum for your main goal.'],
        ['moisturizer', 'Moisturise', 'Seal in hydration.'],
        ['sunscreen', 'Protect', 'SPF50+ every morning.'],
    ];

    public function home()
    {
        return view('site.home', [
            'sliders' => Slider::active()->get(),
            'categories' => Category::active()->top()->get(['id', 'name', 'slug', 'image']),
            'concerns' => Concern::active()->withCount(['products' => fn ($q) => $q->active()])->get(),
            'bestsellers' => $this->tabQuery('bestsellers')->take(10)->get(),
            'reels' => section_on('home_reels_show') ? Reel::active()->whereHas('product', fn ($q) => $q->active())
                ->with('product:id,name,slug,image,price,sale_price,variants,brand,stock')->take(8)->get() : collect(),
            'brands' => Brand::active()->where('is_featured', true)->whereHas('products', fn ($q) => $q->active())
                ->withCount(['products' => fn ($q) => $q->active()])->take(16)->get(['id', 'name', 'slug', 'logo']),
            'newArrivals' => $this->tabQuery('new')->take(12)->get(),
            'look' => $look = Look::active()->first(),
            'lookPins' => $look?->pins() ?? [],
            // Admin-built product rows, grouped by the spot they take on the page; empty rows are dropped.
            'homeSections' => HomeSection::active()->with(['brand:id,slug', 'category:id,slug,parent_id', 'concern:id,slug', 'tiles.brand:id,name,slug'])->get()
                // Only product rows load products here; image, coupon and tab layouts load their own
                // content in the partial, which also skips any section that ends up empty.
                ->each(fn ($s) => $s->setRelation('items', ($s->layout ?: 'products') === 'products' ? $s->items() : collect()))
                ->groupBy('position'),
        ]);
    }

    protected function tabQuery(string $key): Builder
    {
        $q = Product::active()->with('category:id,name');

        return match ($key) {
            'new' => $q->orderByDesc('is_new')->latest('id'),
            'trending' => $q->orderByDesc('is_featured')->orderByDesc('views')->orderBy('sort_order'),
            'offers' => $q->whereNotNull('sale_price')->where('sale_price', '>', 0)->whereColumn('sale_price', '<', 'price')->orderByDesc('is_hot')->orderBy('sort_order'),
            default => $q->orderByDesc('is_bestseller')->orderByDesc('sold')->orderBy('sort_order'),
        };
    }

    /** AJAX: one home page product tab. */
    public function tab(string $key)
    {
        abort_unless(isset(self::TABS[$key]), 404);
        $products = $this->tabQuery($key)->take(10)->get();

        return response()->json([
            'html' => view('site.partials.product-grid', ['products' => $products, 'bare' => true])->render(),
        ])->header('Cache-Control', 'private, max-age=60');
    }

    public function shop(Request $request, ?string $slug = null)
    {
        $category = $slug ? Category::where('slug', $slug)->where('is_active', true)->with(['parent', 'children'])->firstOrFail() : null;

        return $this->listing($request, $category);
    }

    public function brand(Request $request, string $slug)
    {
        return $this->listing($request, Brand::where('slug', $slug)->where('is_active', true)->firstOrFail());
    }

    public function concern(Request $request, string $slug)
    {
        return $this->listing($request, Concern::where('slug', $slug)->where('is_active', true)->firstOrFail());
    }

    public function ingredient(Request $request, string $slug)
    {
        return $this->listing($request, Ingredient::where('slug', $slug)->where('is_active', true)->firstOrFail());
    }

    public function offers(Request $request)
    {
        $request->merge(['sale' => 1]);

        return $this->listing($request, null, 'offers');
    }

    /**
     * Every product list (shop, category, brand, concern, ingredient, offers) runs through here.
     * $context is the page's own subject; the query string adds filters on top of it.
     */
    protected function listing(Request $request, ?Model $context, ?string $mode = null)
    {
        $base = Product::active();
        $this->scopeContext($base, $context);

        $query = (clone $base)->with('category:id,name');
        $this->applyFilters($query, $request, $context);

        $sort = array_key_exists($request->get('sort'), self::SORTS) ? $request->get('sort') : 'featured';
        match ($sort) {
            'newest' => $query->latest('id'),
            'price-asc' => $query->orderByRaw('COALESCE(NULLIF(sale_price, 0), price) asc'),
            'price-desc' => $query->orderByRaw('COALESCE(NULLIF(sale_price, 0), price) desc'),
            'popular' => $query->orderByDesc('is_bestseller')->orderByDesc('sold')->orderByDesc('views'),
            'rating' => $query->orderByDesc('rating_avg')->orderByDesc('reviews_count'),
            'discount' => $query->orderByRaw('CASE WHEN sale_price > 0 AND sale_price < price THEN (price - sale_price) / price ELSE 0 END desc'),
            default => $query->orderByDesc('is_bestseller')->orderByDesc('is_featured')->orderBy('sort_order')->latest('id'),
        };

        $products = $query->paginate(20)->withQueryString();
        $title = $this->title($context, $request, $mode);

        if ($request->ajax() || $request->boolean('ajax')) {
            $products->appends(['ajax' => null]);

            return response()->json([
                'html' => view('site.partials.product-grid', ['products' => $products, 'bare' => $products->currentPage() > 1])->render(),
                'total' => $products->total(),
                'next' => $products->nextPageUrl(),
                'label' => $products->total().' '.Str::plural('product', $products->total()),
                'active' => view('site.partials.shop-active', ['facets' => $this->facets($base, $context)])->render(),
                'title' => $title.' | '.setting('site_name', 'Skin Rosy'),
            ]);
        }

        return view('site.shop', [
            'context' => $context,
            'kind' => $context ? Str::kebab(class_basename($context)) : ($mode ?? 'shop'),
            'title' => $title,
            'products' => $products,
            'facets' => $this->facets($base, $context),
            'sorts' => self::SORTS,
            'sort' => $sort,
            'categories' => Category::active()->top()->get(['id', 'name', 'slug']),
        ]);
    }

    protected function scopeContext(Builder $q, ?Model $context): void
    {
        match (true) {
            $context instanceof Category => $q->inCategory($context),
            $context instanceof Brand => $q->where('brand_id', $context->id),
            $context instanceof Concern => $q->whereHas('concerns', fn ($c) => $c->whereKey($context->id)),
            $context instanceof Ingredient => $q->whereHas('ingredients', fn ($c) => $c->whereKey($context->id)),
            default => null,
        };
    }

    protected function applyFilters(Builder $query, Request $request, ?Model $context): void
    {
        if ($q = mb_substr(trim((string) $request->get('q')), 0, 60)) {
            $query->search($q);
        }
        if (! $context instanceof Category && ($cat = $request->get('category'))) {
            $query->whereHas('category', fn ($c) => $c->where('slug', $cat));
        }
        if (! $context instanceof Brand && ($brand = $request->get('brand'))) {
            $query->whereHas('brandModel', fn ($b) => $b->where('slug', $brand));
        }
        if (! $context instanceof Concern && ($concern = $request->get('concern'))) {
            $query->whereHas('concerns', fn ($c) => $c->where('slug', $concern));
        }
        if (! $context instanceof Ingredient && ($ingredient = $request->get('ingredient'))) {
            $query->whereHas('ingredients', fn ($c) => $c->where('slug', $ingredient));
        }
        if (($skin = $request->get('skin')) && isset(Product::SKIN_TYPES[$skin])) {
            // "All skin types" products suit everyone, so they stay in every skin type filter.
            $query->where(fn ($w) => $w->whereJsonContains('skin_types', $skin)->orWhereJsonContains('skin_types', 'all'));
        }
        if ($request->filled('min')) {
            $query->whereRaw('COALESCE(NULLIF(sale_price, 0), price) >= ?', [(float) $request->get('min')]);
        }
        if ($request->filled('max')) {
            $query->whereRaw('COALESCE(NULLIF(sale_price, 0), price) <= ?', [(float) $request->get('max')]);
        }
        if ($request->boolean('in_stock')) {
            $query->where('stock', '>', 0);
        }
        if ($request->boolean('sale')) {
            $query->whereNotNull('sale_price')->whereColumn('sale_price', '<', 'price')->where('sale_price', '>', 0);
        }
    }

    /** Filter options with product counts inside the page's own context. */
    protected function facets(Builder $base, ?Model $context): array
    {
        $ids = (clone $base)->pluck('id');

        return [
            'categories' => $context instanceof Category ? collect() : Category::active()->top()
                ->withCount(['products' => fn ($q) => $q->active()->whereIn('id', $ids)])->get(['id', 'name', 'slug'])->where('products_count', '>', 0)->values(),
            'brands' => $context instanceof Brand ? collect() : Brand::active()
                ->withCount(['products' => fn ($q) => $q->active()->whereIn('id', $ids)])->get(['id', 'name', 'slug'])->where('products_count', '>', 0)->values(),
            'concerns' => $context instanceof Concern ? collect() : Concern::active()
                ->withCount(['products' => fn ($q) => $q->active()->whereIn('products.id', $ids)])->get(['id', 'name', 'slug'])->where('products_count', '>', 0)->values(),
            'ingredients' => $context instanceof Ingredient ? collect() : Ingredient::active()
                ->withCount(['products' => fn ($q) => $q->active()->whereIn('products.id', $ids)])->get(['id', 'name', 'slug'])->where('products_count', '>', 0)->values(),
            'skin' => Product::SKIN_TYPES,
        ];
    }

    protected function title(?Model $context, Request $request, ?string $mode): string
    {
        if ($context) {
            return $context->name;
        }
        if ($q = trim((string) $request->get('q'))) {
            return 'Results for "'.Str::limit($q, 40).'"';
        }
        if ($mode === 'offers' || $request->boolean('sale')) {
            return 'Offers';
        }

        return match ($request->get('sort')) {
            'newest' => 'New arrivals',
            'popular' => 'Bestsellers',
            default => 'All products',
        };
    }

    public function product(string $slug)
    {
        $product = Product::active()->where('slug', $slug)
            ->with(['category:id,name,slug', 'brandModel', 'images', 'concerns:id,name,slug,icon', 'ingredients:id,name,slug,image,tagline'])
            ->firstOrFail();
        $product->increment('views');

        $reviews = $product->approvedReviews()->take(20)->get();
        $breakdown = $product->approvedReviews()->reorder()->selectRaw('rating, COUNT(*) c')->groupBy('rating')->pluck('c', 'rating');
        $reel = Reel::active()->where('product_id', $product->id)->with('product')->first();
        $productReels = Reel::active()->where('product_id', $product->id)->with('product')->take(6)->get();
        if ($productReels->count() < 4) {
            $otherReels = Reel::active()->where('product_id', '!=', $product->id)->with('product')->take(6 - $productReels->count())->get();
            $reels = $productReels->concat($otherReels);
        } else {
            $reels = $productReels;
        }
        $sections = ProductSections::split($product->description);
        $side = $this->sideProducts($product);
        $similar = Product::active()->where('id', '!=', $product->id)->where('category_id', $product->category_id)
            ->whereNotIn('id', $side->pluck('id'))
            ->orderByDesc('is_bestseller')->latest('id')->take(10)->get();
        // Buy together: this product plus two from other routine steps that can go straight to the cart.
        $bundle = $this->routineMates($product)
            ->filter(fn ($p) => $p->in_stock && count($p->variant_options) <= 1)->take(2)->values();
        if ($bundle->isNotEmpty() && $product->in_stock && count($product->variant_options) <= 1) {
            $bundle->prepend($product);
        } else {
            $bundle = collect();
        }
        $faqs = Faq::active()->take(8)->get();

        return view('site.product', compact('product', 'reviews', 'breakdown', 'reel', 'reels', 'sections', 'similar', 'bundle', 'faqs', 'side'));
    }

    /**
     * Two or three products for the panel beside the buy box (Settings > Promotions > Product page):
     * same brand first and then same category, or the other way round. In-stock products come first.
     */
    protected function sideProducts(Product $product)
    {
        $mode = setting('pdp_side_source', 'brand');
        if ($mode === 'off') {
            return collect();
        }
        $count = (int) setting('pdp_side_count', 3) === 2 ? 2 : 3;
        $groups = array_filter([
            'brand' => $product->brand_id ? ['brand_id', $product->brand_id] : null,
            'category' => $product->category_id ? ['category_id', $product->category_id] : null,
        ]);
        if ($mode === 'category') {
            $groups = array_reverse($groups, true);
        }

        $picked = collect();
        foreach ($groups as [$column, $id]) {
            $picked = $picked->merge(Product::active()->where($column, $id)
                ->whereNotIn('id', $picked->pluck('id')->push($product->id))
                ->orderByRaw('stock > 0 desc')->orderByDesc('is_bestseller')->orderByDesc('sold')->latest('id')
                ->take($count - $picked->count())->get());
            if ($picked->count() >= $count) {
                break;
            }
        }

        return $picked;
    }

    /** Products from the other routine steps that share a concern, for "complete the routine". */
    protected function routineMates(Product $product)
    {
        $steps = collect(self::ROUTINE)->pluck(0);
        $concernIds = $product->concerns->pluck('id');
        if ($concernIds->isEmpty()) {
            return collect();
        }

        return Product::active()->where('id', '!=', $product->id)
            ->whereHas('category', fn ($c) => $c->whereIn('slug', $steps)->where('id', '!=', $product->category_id))
            ->whereHas('concerns', fn ($c) => $c->whereIn('concerns.id', $concernIds))
            ->with('category:id,name,slug')
            ->orderByDesc('is_bestseller')->take(12)->get()
            ->unique('category_id')->take(4)->values();
    }

    /** AJAX: "You may also like" row (same category first, then shared concerns). */
    public function related(string $slug)
    {
        $product = Product::active()->where('slug', $slug)->with('concerns:id')->firstOrFail();
        $products = Product::active()->where('id', '!=', $product->id)->with('category:id,name')
            ->orderByRaw('category_id = ? desc', [$product->category_id])
            ->orderByDesc('is_bestseller')->latest('id')->take(10)->get();
        $html = $products->isEmpty() ? '' : view('site.partials.related', compact('product', 'products'))->render();

        return response()->json(['html' => $html]);
    }

    /** AJAX: compact product view for the quick view modal. */
    public function quick(string $slug)
    {
        $product = Product::active()->where('slug', $slug)->with(['category', 'images', 'brandModel'])->firstOrFail();

        return view('site.partials.quick-view', compact('product'));
    }

    /** AJAX: cards for a list of product ids (wishlist and recently viewed). */
    public function byIds(Request $request)
    {
        $ids = collect(explode(',', (string) $request->get('ids')))->map(fn ($i) => (int) $i)->filter()->unique()->take(40);
        $products = Product::active()->with('category:id,name')->whereIn('id', $ids)->get()
            ->sortBy(fn ($p) => $ids->search($p->id))->values();

        return response()->json([
            'html' => view('site.partials.product-grid', ['products' => $products, 'bare' => true])->render(),
            'count' => $products->count(),
        ]);
    }

    public function wishlist()
    {
        return view('site.wishlist');
    }

    /** Live search suggestions for the header search box. */
    public function suggest(Request $request)
    {
        $q = mb_substr(trim((string) $request->get('q')), 0, 60);
        if (mb_strlen($q) < 2) {
            return response()->json(['products' => [], 'collections' => [], 'total' => 0]);
        }
        $base = Product::active()->search($q);
        $total = (clone $base)->count();
        $products = $base->orderByDesc('sold')->take(6)->get()
            ->map(fn ($p) => [
                // The brand shows on its own line, so drop it from the start of the name.
                'name' => $p->brand && stripos($p->name, $p->brand.' ') === 0 ? ltrim(substr($p->name, strlen($p->brand)), ' -') : $p->name,
                'url' => route('product', $p->slug),
                'image' => media($p->image),
                'price' => money($p->final_price),
                'old_price' => $p->on_sale ? money($p->price) : null,
                'category' => $p->brand,
                'in_stock' => $p->in_stock,
            ]);
        $like = '%'.addcslashes($q, '%_\\').'%';
        $collections = collect()
            ->merge(Brand::active()->where('name', 'like', $like)->take(3)->get()->map(fn ($b) => ['name' => 'Brand: '.$b->name, 'url' => route('brand', $b->slug), 'count' => $b->products()->active()->count()]))
            ->merge(Category::active()->where('name', 'like', $like)->take(3)->get()->map(fn ($c) => ['name' => $c->name, 'url' => route('collection', $c->slug), 'count' => $c->products()->active()->count()]))
            ->merge(Concern::active()->where('name', 'like', $like)->take(2)->get()->map(fn ($c) => ['name' => 'Concern: '.$c->name, 'url' => route('concern', $c->slug), 'count' => $c->products()->active()->count()]))
            ->merge(Ingredient::active()->where('name', 'like', $like)->take(2)->get()->map(fn ($c) => ['name' => 'Ingredient: '.$c->name, 'url' => route('ingredient', $c->slug), 'count' => $c->products()->active()->count()]))
            ->values();

        return response()->json([
            'products' => $products,
            'collections' => $collections,
            'total' => $total,
            'all' => route('shop', ['q' => $q]),
        ]);
    }
}
