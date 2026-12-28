<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

/** A product row on the home page whose title and products are set in the admin. */
class HomeSection extends Model
{
    public const SOURCES = [
        'brand' => 'One brand',
        'category' => 'One category',
        'concern' => 'One skin concern',
        'products' => 'Products I pick',
        'bestsellers' => 'Bestsellers',
        'new' => 'New arrivals',
        'offers' => 'Products on offer',
        'all' => 'All products',
        'bundles' => 'Combo / bundle products',
        'bogo' => 'Buy one get one products',
    ];

    /** How the section looks. Product layouts use "Which products"; tile layouts use their own cards. */
    public const LAYOUTS = [
        'products' => 'Product carousel',
        'tabs' => 'Product carousel with tabs',
        'tiles' => 'Square image cards (Trending)',
        'wide' => 'Wide image cards with button',
        'circles' => 'Round pictures on a tinted panel',
        'coupons' => 'Coupon tickets (from Coupons marked Show on home)',
        'brands' => 'Brand offer cards',
    ];

    public const TAB_BY = ['category' => 'Category', 'skin' => 'Skin type'];

    public const TINTS = ['blush' => 'Blush pink', 'rose' => 'Rose', 'nude' => 'Nude beige', 'ivory' => 'Ivory'];

    public const SORTS = [
        'featured' => 'Recommended',
        'popular' => 'Best selling',
        'newest' => 'Newest',
        'price-asc' => 'Price: low to high',
        'price-desc' => 'Price: high to low',
        'discount' => 'Biggest discount',
    ];

    /** Where the row sits on the home page. */
    public const POSITIONS = [
        'after_cats' => 'After Shop by Category',
        'after_concerns' => 'After Shop by Concern',
        'after_best' => 'After Bestsellers of the Week',
        'after_look' => 'After Shop the Look',
        'after_brands' => 'After Search by Brand',
        'after_new' => 'After New Arrivals (end of page)',
    ];

    protected $fillable = [
        'title', 'subtitle', 'layout', 'tab_by', 'tint', 'source', 'brand_id', 'category_id', 'concern_id', 'sort', 'limit',
        'position', 'button_text', 'is_active', 'sort_order',
    ];

    protected $casts = ['is_active' => 'boolean'];

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function concern(): BelongsTo
    {
        return $this->belongsTo(Concern::class);
    }

    public function tiles(): HasMany
    {
        return $this->hasMany(HomeTile::class)->where('is_active', true)->orderBy('sort_order')->orderBy('id');
    }

    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class);
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true)->orderBy('sort_order')->orderBy('id');
    }

    /** The active products this row shows, in the chosen order. */
    public function items(?\Closure $scope = null): Collection
    {
        $q = Product::active()->with('category:id,name');
        if ($scope) {
            $scope($q);
        }
        $limit = max(1, min(24, (int) $this->limit ?: 10));

        match ($this->source) {
            'brand' => $q->where('brand_id', $this->brand_id ?: 0),
            'category' => $this->category ? $q->inCategory($this->category) : $q->whereRaw('0 = 1'),
            'concern' => $q->whereHas('concerns', fn ($c) => $c->whereKey($this->concern_id ?: 0)),
            'products' => $q->whereIn('id', $this->products()->pluck('products.id')),
            'bestsellers' => $q->where(fn ($w) => $w->where('is_bestseller', true)->orWhere('sold', '>', 0)),
            'new' => $q->where('is_new', true),
            'offers' => $q->whereNotNull('sale_price')->where('sale_price', '>', 0)->whereColumn('sale_price', '<', 'price'),
            'all' => $q,
            'bundles' => $q->where('is_bundle', true),
            'bogo' => $q->where('is_bogo', true),
            default => $q->whereRaw('0 = 1'),
        };

        match ($this->sort) {
            'newest' => $q->latest('id'),
            'popular' => $q->orderByDesc('is_bestseller')->orderByDesc('sold')->orderByDesc('views'),
            'price-asc' => $q->orderByRaw('COALESCE(NULLIF(sale_price, 0), price) asc'),
            'price-desc' => $q->orderByRaw('COALESCE(NULLIF(sale_price, 0), price) desc'),
            'discount' => $q->orderByRaw('CASE WHEN sale_price > 0 AND sale_price < price THEN (price - sale_price) / price ELSE 0 END desc'),
            default => $q->orderByDesc('is_bestseller')->orderByDesc('is_featured')->orderBy('sort_order')->latest('id'),
        };

        return $q->take($limit)->get();
    }

    /**
     * Tabs for the tabbed layout: [label => products]. Tabs come from top-level categories or
     * skin types; a tab with no products for this section is left out.
     */
    public function tabs(): Collection
    {
        if ($this->tab_by === 'skin') {
            return collect(Product::SKIN_TYPES)->except('all')
                // Products made for that skin type first; all-skin-type products only top up a short tab.
                ->map(function ($label, $key) {
                    $specific = $this->items(fn ($q) => $q->whereJsonContains('skin_types', $key));
                    $limit = max(1, min(24, (int) $this->limit ?: 10));
                    $items = $specific->count() >= 4 ? $specific : $specific->concat($this->items(fn ($q) => $q->whereJsonContains('skin_types', 'all')->whereNotIn('products.id', $specific->pluck('id'))))->take($limit);

                    return [$label, $items->values()];
                })
                ->filter(fn ($t) => $t[1]->isNotEmpty())->values();
        }

        return Category::active()->whereNull('parent_id')->orderBy('sort_order')->get()
            ->map(fn ($c) => [$c->name, $this->items(fn ($q) => $q->inCategory($c))])
            ->filter(fn ($t) => $t[1]->isNotEmpty())->take(6)->values();
    }

    /**
     * Brand offer cards: the brands picked as tiles, or every brand with products on offer.
     * The "Up to X% off" figure and the product photos are read live from the catalogue.
     */
    public function brandOffers(): Collection
    {
        $tiles = $this->tiles()->with('brand:id,name,slug')->get()->filter(fn ($t) => $t->brand);
        $brands = $tiles->isNotEmpty() ? $tiles->pluck('brand') : Brand::active()->get(['id', 'name', 'slug']);

        return $brands->map(function ($brand) use ($tiles) {
            $products = Product::active()->where('brand_id', $brand->id)->orderByDesc('is_bestseller')->orderByDesc('sold')->get();
            $best = (int) $products->max(fn ($p) => $p->discount_percent);
            $tile = $tiles->firstWhere('brand_id', $brand->id);

            return (object) [
                'brand' => $brand,
                'images' => $products->pluck('image')->filter()->take(3)->values(),
                'badge' => $tile?->badge ?: ($best > 0 ? 'Up to '.$best.'% off' : null),
                'line' => $tile?->subtitle ?: ($best > 0 ? 'On the entire brand' : $products->count().' products'),
                'image' => $tile?->image,
            ];
        })->filter(fn ($b) => $b->images->isNotEmpty() && ($b->badge || $tiles->isNotEmpty()))->take(max(1, min(12, (int) $this->limit ?: 5)))->values();
    }

    /** "View all" link for the row, or null when the products have no listing page of their own. */
    public function viewAllUrl(): ?string
    {
        return match ($this->source) {
            'brand' => $this->brand ? route('brand', $this->brand->slug) : null,
            'category' => $this->category ? route('collection', $this->category->slug) : null,
            'concern' => $this->concern ? route('concern', $this->concern->slug) : null,
            'bestsellers' => route('shop', ['sort' => 'popular']),
            'new' => route('shop', ['sort' => 'newest']),
            'offers' => route('offers'),
            default => null,
        };
    }
}
