@extends('layouts.site')
@php
    $images = $product->all_images;
    $brand = $product->brandModel;
    $inside = (float) setting('shipping_inside_dhaka', 60);
    $outside = (float) setting('shipping_outside_dhaka', 120);
    // Some old-shop SKUs hold the pack size ("100 ml"); show those as Size, not as a product code.
    $skuIsSize = $product->sku && preg_match('/^\d+(\.\d+)?\s?(ml|g|kg|l|pcs|patches)$/i', trim($product->sku));
    $size = $product->unit ?: (collect($product->variant_options)->pluck('label')->implode(', ') ?: ($skuIsSize ? $product->sku : null));
    $facts = collect([
        ['Skin Type', implode(', ', $product->skin_type_labels ?? [])],
        ['Skin Concern', $product->concerns->pluck('name')->take(3)->implode(', ')],
        ['Texture', $product->texture],
        ['Size', $size],
        ['Origin', $product->origin === 'South Korea' ? 'Korea' : $product->origin],
    ])->filter(fn ($r) => filled($r[1]));
    $specs = collect([
        ['Category', $product->category?->name],
        ['Product code', $skuIsSize ? null : $product->sku],
    ])->filter(fn ($r) => filled($r[1]))->merge(collect($product->specifications ?? [])->map(fn ($s) => [$s['label'], $s['value']]));
    $highlights = $product->features ?: [];
    $useSteps = $product->use_steps;
    $sameBrand = $brand && $side->isNotEmpty() && $side->first()->brand_id === $product->brand_id;
    $sideTitle = setting('pdp_side_title') ?: ($sameBrand ? 'More from '.$brand->name : 'More in '.($product->category?->name ?? 'this range'));
    $sideUrl = $sameBrand ? route('brand', $brand->slug) : ($product->category ? route('collection', $product->category->slug) : null);
    $trust = collect(range(1, 4))->map(fn ($n) => [setting("pdp_trust_{$n}_icon"), str_replace('{hotline}', (string) setting('hotline'), (string) setting("pdp_trust_{$n}_title"))])
        ->filter(fn ($t) => trim(str_replace('()', '', $t[1])) !== '');
    $tabs = array_filter([
        'overview' => 'Overview',
        'benefits' => ($sections['benefits'] || $highlights) ? 'Key Benefits' : null,
        'ingredients' => ($sections['ingredients'] || $product->key_ingredient_list || $product->ingredients->isNotEmpty()) ? 'Key Ingredients' : null,
        'usage' => ($sections['usage'] || $useSteps || $reel) ? 'How to Use' : null,
        'inci' => $product->full_ingredients ? 'Full Ingredients' : null,
        'reviews' => 'Reviews ('.number_format($product->reviews_count).')',
        'faqs' => ($sections['faq'] || $faqs->isNotEmpty()) ? 'FAQs' : null,
    ]);
    $sideImage = $images[1] ?? null;
    $ld = [
        '@context' => 'https://schema.org',
        '@type' => 'Product',
        'name' => $product->name,
        'image' => array_map('media', array_slice($images, 0, 4)),
        'description' => $product->short_description,
        'sku' => $product->sku,
        'brand' => $brand ? ['@type' => 'Brand', 'name' => $brand->name] : null,
        'offers' => [
            '@type' => 'Offer',
            'url' => route('product', $product->slug),
            'priceCurrency' => 'BDT',
            'price' => number_format($product->final_price, 2, '.', ''),
            'availability' => $product->in_stock ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
            'itemCondition' => 'https://schema.org/NewCondition',
        ],
    ];
    if ($product->reviews_count > 0) {
        $ld['aggregateRating'] = ['@type' => 'AggregateRating', 'ratingValue' => round($product->rating_avg, 1), 'reviewCount' => $product->reviews_count];
    }
@endphp
@section('title', $product->meta_title ?: ($product->brand ? $product->brand.' '.$product->name : $product->name))
@section('description', $product->meta_description ?: $product->short_description)
@section('og_image', media($product->image))
@section('og_type', 'product')
@section('body_class', 'page-product')

@push('head')
    <script type="application/ld+json" nonce="{{ $cspNonce ?? '' }}">{!! json_encode(array_filter($ld), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
    <script type="application/ld+json" nonce="{{ $cspNonce ?? '' }}">{!! json_encode([
        '@context' => 'https://schema.org',
        '@type' => 'BreadcrumbList',
        'itemListElement' => collect([[route('home'), 'Home']])
            ->when($product->category, fn ($c) => $c->push([route('collection', $product->category->slug), $product->category->name]))
            ->push([route('product', $product->slug), $product->name])
            ->values()->map(fn ($c, $i) => ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $c[1], 'item' => $c[0]])->all(),
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@endpush

@section('content')
@include('site.partials.ga-event', ['event' => 'view_item', 'params' => ['currency' => 'BDT', 'value' => (float) $product->final_price, 'items' => [['item_id' => (string) $product->id, 'item_name' => $product->name, 'item_brand' => $product->brand, 'price' => (float) $product->final_price]]]])
<div x-data="trackView" data-id="{{ $product->id }}"></div>

<section class="pdp" x-data="productForm" data-max="{{ min($product->stock, 20) }}" data-sticky="1">
    <div class="wrap">
        <nav class="crumbs" aria-label="Breadcrumb">
            <a href="{{ route('home') }}">Home</a>
            @if ($product->category)<a href="{{ route('collection', $product->category->slug) }}">{{ $product->category->name }}</a>@endif
            <span aria-current="page">{{ $product->name }}</span>
        </nav>

        <div class="pdp-grid">
            <div class="gallery" x-data="gallery">
                @if (count($images) > 1)
                    <div class="g-thumbs" role="list">
                        @foreach ($images as $img)
                            <button type="button" role="listitem" class="{{ $loop->first ? 'active' : '' }}" data-thumb data-src="{{ media($img) }}" x-on:click="pick" aria-label="Show image {{ $loop->iteration }}">
                                <img src="{{ media($img) }}" alt="" width="80" height="80" loading="lazy">
                            </button>
                        @endforeach
                    </div>
                @endif
                <div class="g-main" x-bind:class="mainClass" x-on:click="toggleZoom" x-on:mousemove="move">
                    @if ($images)<img src="{{ media($images[0]) }}" alt="{{ $product->name }}" data-main-img width="800" height="800" fetchpriority="high">@endif
                    <div class="pcard-flags">
                        @if ($product->is_bestseller)<span class="flag">Bestseller</span>@elseif ($product->is_new)<span class="flag flag-new">New</span>@endif
                        @if ($product->on_sale)<span class="flag flag-sale">-{{ $product->discount_percent }}%</span>@endif
                    </div>
                </div>
            </div>

            <div class="pdp-info">
                @if ($brand)<a href="{{ route('brand', $brand->slug) }}" class="pdp-brand">{{ $brand->name }}</a>@endif
                <h1 class="pdp-title">{{ $product->name }}</h1>
                @if ($product->reviews_count > 0 || $product->sold > 0)
                    <p class="pdp-meta">
                        @if ($product->reviews_count > 0)
                            <a href="#tab-reviews" class="pdp-rating">@include('site.partials.stars', ['rating' => $product->rating_avg]) <b>{{ number_format($product->rating_avg, 1) }}</b> ({{ number_format($product->reviews_count) }} {{ \Illuminate\Support\Str::plural('review', $product->reviews_count) }})</a>
                        @endif
                        @if ($product->sold > 0)<span><b>{{ number_format($product->sold) }}</b> sold</span>@endif
                    </p>
                @endif
                @if ($product->short_description)<p class="pdp-short">{{ $product->short_description }}</p>@endif

                @include('site.partials.price-block')

                <p class="pdp-sku" style="margin: 4px 0 10px; font-size: 13px; color: var(--muted);">
                    SKU: <strong id="pdp-sku-display" style="color: var(--ink); font-family: var(--sans);">{{ $product->skuFor() ?: ($product->sku ?: 'SKU-'.$product->id) }}</strong>
                </p>

                <p class="pdp-stock">
                    @if ($product->in_stock)<span class="in">In Stock</span>@else<span class="out">Out of Stock</span>@endif
                    <span class="pdp-eta">Estimated delivery: 1 to 3 days (Dhaka), 2 to 5 days outside</span>
                </p>

                @include('site.partials.buy-form', ['full' => true])
            </div>

            {{-- Same brand or category picks (Settings > Promotions > Product page). --}}
            @if ($side->isNotEmpty())
                <aside class="pdp-side" aria-label="{{ $sideTitle }}">
                    <div class="pdp-side-head">
                        <h2>{{ $sideTitle }}</h2>
                        @if ($sideUrl)<a href="{{ $sideUrl }}" class="link-arrow">View All {!! icon('arrow-right') !!}</a>@endif
                    </div>
                    <ul class="pdp-side-list">
                        @foreach ($side as $sp)
                            <li>
                                <a href="{{ route('product', $sp->slug) }}" class="side-card">
                                    <span class="side-img">
                                        @if ($sp->image)<img src="{{ media($sp->image) }}" alt="" loading="lazy" width="96" height="96">@endif
                                        @if ($sp->on_sale)<span class="flag flag-sale">-{{ $sp->discount_percent }}%</span>@endif
                                    </span>
                                    <span class="side-info">
                                        @if ($sp->brand && ! ($sameBrand && $sp->brand_id === $product->brand_id))<span class="side-brand">{{ $sp->brand }}</span>@endif
                                        <span class="side-name">{{ $sp->name }}</span>
                                        <span class="side-price"><strong>{{ money($sp->final_price) }}</strong>@if ($sp->on_sale)<del>{{ money($sp->price) }}</del>@endif</span>
                                        @unless ($sp->in_stock)<span class="side-out">Out of stock</span>@endunless
                                    </span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </aside>
            @endif

            @if (section_on('pdp_trust_show') && $trust->isNotEmpty())
                <ul class="pdp-trust" aria-label="Why shop at {{ setting('site_name', 'CareMi') }}">
                    @foreach ($trust as [$ic, $text])
                        <li>@if ($ic)<span class="pdp-trust-ic">{!! icon($ic) !!}</span>@endif<span>{{ $text }}</span></li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>

    @if ($product->in_stock)
        <div class="sticky-buy" x-bind:class="stickyClass" aria-hidden="true">
            <div class="wrap sticky-in">
                @if ($product->image)<img src="{{ media($product->image) }}" alt="" width="44" height="44">@endif
                <div class="sb-text"><strong>{{ $product->name }}</strong><span x-text="price">{{ money($product->final_price) }}</span></div>
                <button type="button" class="btn" data-sticky-btn x-on:click="stickyAdd" tabindex="-1">{!! icon('cart') !!} Add to Cart</button>
            </div>
        </div>
    @endif
</section>

<section class="pdp-lower">
    <div class="wrap pdp-lower-grid">
        <div class="pdp-tabs" x-data="tabs">
            <div class="pdp-tablist" role="tablist" aria-label="Product information">
                @foreach ($tabs as $key => $label)
                    <button type="button" role="tab" id="tab-{{ $key }}" class="{{ $loop->first ? 'is-active' : '' }}" data-tab="{{ $key }}" aria-controls="panel-{{ $key }}" aria-selected="{{ $loop->first ? 'true' : 'false' }}" x-on:click="pick">{{ $label }}</button>
                @endforeach
            </div>

            <div class="pdp-panel" id="panel-overview" role="tabpanel" aria-labelledby="tab-overview">
                <div class="ov-grid {{ $sideImage ? 'has-img' : '' }}">
                    <div>
                        <h2 class="pdp-panel-title">Product Overview</h2>
                        {{-- Stored HTML is sanitised on save (Sanitizer::html) and on import. --}}
                        <div class="prose">@if ($sections['overview']){!! $sections['overview'] !!}@else<p>{{ $product->short_description }}</p>@endif</div>
                    </div>
                    @if ($sideImage)<div class="ov-img"><img src="{{ media($sideImage) }}" alt="" loading="lazy" width="520" height="520"></div>@endif
                </div>
                @if ($facts->isNotEmpty())
                    <dl class="pdp-facts">
                        @foreach ($facts as [$label, $value])<div><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>@endforeach
                    </dl>
                @endif
                @if ($specs->isNotEmpty())
                    <table class="spec-table">@foreach ($specs as [$label, $value])<tr><th scope="row">{{ $label }}</th><td>{{ $value }}</td></tr>@endforeach</table>
                @endif
            </div>

            @isset($tabs['benefits'])
                <div class="pdp-panel" id="panel-benefits" role="tabpanel" aria-labelledby="tab-benefits" hidden>
                    <h2 class="pdp-panel-title">Key Benefits</h2>
                    @if ($highlights)<ul class="love-list">@foreach ($highlights as $h)<li>{{ $h }}</li>@endforeach</ul>@endif
                    @if ($sections['benefits'])<div class="prose">{!! $sections['benefits'] !!}</div>@endif
                    @if ($product->concerns->isNotEmpty())
                        <p class="pdp-helps">Helps with: @foreach ($product->concerns as $c)<a href="{{ route('concern', $c->slug) }}">{{ $c->name }}</a>@endforeach</p>
                    @endif
                </div>
            @endisset

            @isset($tabs['ingredients'])
                <div class="pdp-panel" id="panel-ingredients" role="tabpanel" aria-labelledby="tab-ingredients" hidden>
                    <h2 class="pdp-panel-title">Key Ingredients</h2>
                    @if ($sections['ingredients'])<div class="prose">{!! $sections['ingredients'] !!}</div>@endif
                    @if ($product->key_ingredient_list)
                        <div class="key-ings">
                            @foreach ($product->key_ingredient_list as $k)<div class="key-ing"><strong>{{ $k['name'] }}</strong>@if ($k['text'])<span>{{ $k['text'] }}</span>@endif</div>@endforeach
                        </div>
                    @endif
                    @if ($product->ingredients->isNotEmpty())
                        <p class="pdp-helps">Learn more: @foreach ($product->ingredients as $i)<a href="{{ route('ingredient', $i->slug) }}">{{ $i->name }}</a>@endforeach</p>
                    @endif
                </div>
            @endisset

            @isset($tabs['usage'])
                <div class="pdp-panel" id="panel-usage" role="tabpanel" aria-labelledby="tab-usage" hidden>
                    <h2 class="pdp-panel-title">How to Use</h2>
                    @if ($useSteps)
                        <ol class="use-steps">@foreach ($useSteps as $step)<li><span>{{ $loop->iteration }}</span><p>{{ $step }}</p></li>@endforeach</ol>
                    @elseif ($sections['usage'])
                        <div class="prose">{!! $sections['usage'] !!}</div>
                    @endif
                    <p class="muted small">Patch test on the jawline before first use. Stop using if irritation occurs.</p>
                    @if ($reel)<div class="use-reel">@include('site.partials.reel-card', ['reel' => $reel->setRelation('product', null)])</div>@endif
                </div>
            @endisset

            @isset($tabs['inci'])
                <div class="pdp-panel" id="panel-inci" role="tabpanel" aria-labelledby="tab-inci" hidden>
                    <h2 class="pdp-panel-title">Full Ingredients</h2>
                    <p class="inci-text">{{ $product->full_ingredients }}</p>
                </div>
            @endisset

            <div class="pdp-panel" id="panel-reviews" role="tabpanel" aria-labelledby="tab-reviews" hidden>
                <div class="reviews-layout">
                    <div>
                        <h2 class="pdp-panel-title">Customer Reviews</h2>
                        @if ($product->reviews_count > 0)
                            <div class="rating-big">
                                <b>{{ number_format($product->rating_avg, 1) }}</b>
                                <div>@include('site.partials.stars', ['rating' => $product->rating_avg])<span class="muted">{{ $product->reviews_count }} {{ \Illuminate\Support\Str::plural('review', $product->reviews_count) }}</span></div>
                            </div>
                            <div class="rating-bars">
                                @for ($s = 5; $s >= 1; $s--)
                                    @php $c = (int) ($breakdown[$s] ?? 0); @endphp
                                    <div><span>{{ $s }}</span><i><em style="width: {{ $product->reviews_count ? round($c / $product->reviews_count * 100) : 0 }}%"></em></i><span>{{ $c }}</span></div>
                                @endfor
                            </div>
                        @else
                            <p class="muted">No reviews yet. Tried it? Tell other shoppers how it worked for your skin.</p>
                        @endif

                        <form class="review-form" method="POST" action="{{ route('product.review', $product->slug) }}" x-data="ajaxForm" x-on:submit.prevent="submit" x-bind:class="formClass">
                            @csrf
                            <h3>Write a review</h3>
                            <input type="text" name="website" class="hp" tabindex="-1" autocomplete="off" aria-hidden="true">
                            <div class="star-pick" x-data="starPicker" role="group" aria-label="Your rating">
                                <input type="hidden" name="rating" value="5">
                                @for ($i = 1; $i <= 5; $i++)
                                    <button type="button" data-star="{{ $i }}" x-on:click="pick" aria-label="{{ $i }} {{ \Illuminate\Support\Str::plural('star', $i) }}">{!! icon('star') !!}</button>
                                @endfor
                            </div>
                            <div class="form-grid">
                                <div class="field"><label for="rv-name">Your name</label><input id="rv-name" class="input" name="name" required maxlength="80"><div class="error" data-error-for="name"></div></div>
                                <div class="field"><label for="rv-phone">Mobile (not shown)</label><input id="rv-phone" class="input" name="phone" inputmode="numeric" maxlength="20"></div>
                                <div class="field full"><label for="rv-comment">Your review</label><textarea id="rv-comment" class="textarea" name="comment" rows="3" required maxlength="1500"></textarea><div class="error" data-error-for="comment"></div></div>
                            </div>
                            <button class="btn" x-bind:class="btnClass">Submit review</button>
                            <p class="form-ok" x-show="hasMessage" x-text="message" style="display:none"></p>
                            <p class="error" x-show="hasError" x-text="error" style="display:none"></p>
                        </form>
                    </div>
                    <div class="review-list" x-data="moreList" x-bind:class="listClass">
                        @forelse ($reviews as $r)
                            <article class="rv {{ $loop->index >= 5 ? 'extra' : '' }}">
                                <div class="rv-head">
                                    <span class="av" aria-hidden="true">{{ strtoupper(mb_substr($r->name, 0, 1)) }}</span>
                                    <div><strong>{{ $r->name }}</strong><span class="muted">{{ dhaka_time($r->created_at, 'd M Y') }}</span></div>
                                    @include('site.partials.stars', ['rating' => $r->rating])
                                </div>
                                <p>{{ $r->comment }}</p>
                            </article>
                        @empty
                            <div class="empty-note"><p>Reviews from verified CareMi customers will show here.</p></div>
                        @endforelse
                        @if ($reviews->count() > 5)
                            <button type="button" class="btn btn-outline btn-sm" x-on:click="toggle" x-text="label">Show more</button>
                        @endif
                    </div>
                </div>
            </div>

            @isset($tabs['faqs'])
                <div class="pdp-panel" id="panel-faqs" role="tabpanel" aria-labelledby="tab-faqs" hidden>
                    <h2 class="pdp-panel-title">FAQs</h2>
                    @if ($sections['faq'])<div class="prose pdp-faq-product">{!! $sections['faq'] !!}</div>@endif
                    <div class="pdp-faqs">
                        @foreach ($faqs as $f)
                            <details><summary>{{ $f->question }} {!! icon('chevron-down') !!}</summary><p>{{ $f->answer }}</p></details>
                        @endforeach
                    </div>
                </div>
            @endisset
        </div>

        <div class="pdp-aside">
            @if ($bundle->count() > 1)
                @php $bundleTotal = $bundle->sum(fn ($p) => $p->final_price); @endphp
                <div class="bundle" x-data="bundleAdd">
                    <h2 class="pdp-aside-title">Buy Together</h2>
                    <div class="bundle-in">
                        <div class="bundle-items">
                            @foreach ($bundle as $b)
                                <a href="{{ route('product', $b->slug) }}" class="bundle-item" data-bundle-item data-id="{{ $b->id }}" data-variant="{{ $b->variant_options[0]['label'] ?? '' }}" title="{{ $b->name }}">
                                    @if ($b->image)<img src="{{ media($b->image) }}" alt="{{ $b->name }}" loading="lazy" width="96" height="96">@endif
                                </a>
                                @unless ($loop->last)<span class="bundle-plus" aria-hidden="true">+</span>@endunless
                            @endforeach
                        </div>
                        <div class="bundle-sum">
                            <p class="bundle-names">{{ $bundle->map(fn ($b) => $b->category?->name)->filter()->implode(' + ') }}</p>
                            <p class="bundle-price"><strong>{{ money($bundleTotal) }}</strong> for {{ $bundle->count() }} items</p>
                            <button type="button" class="btn btn-sm" x-on:click="add" x-bind:class="busyClass">{!! icon('cart') !!} Add All to Cart</button>
                        </div>
                    </div>
                </div>
            @endif

            @if ($similar->isNotEmpty())
                <div class="similar">
                    <div class="sec-head">
                        <h2 class="pdp-aside-title">Similar Products</h2>
                        @if ($product->category)<a href="{{ route('collection', $product->category->slug) }}" class="link-arrow">View All {!! icon('arrow-right') !!}</a>@endif
                    </div>
                    <div class="pslider" x-data="slider">
                        <div class="ps-track similar-track" data-track>
                            @foreach ($similar as $product2)
                                @include('site.partials.product-card', ['product' => $product2])
                            @endforeach
                        </div>
                        <button type="button" class="ps-arrow prev" x-on:click="prev" aria-label="Previous products">{!! icon('chevron-left') !!}</button>
                        <button type="button" class="ps-arrow next" x-on:click="next" aria-label="More products">{!! icon('chevron-right') !!}</button>
                    </div>
                </div>
            @endif
        </div>
    </div>
</section>

{{-- Watch in Action: Standard full-width Reels carousel like Homepage --}}
@if (isset($reels) && $reels->isNotEmpty())
    <section class="section home-reels pdp-reels" x-data="slider" data-autoplay="6000" style="padding: 44px 0 36px; border-top: 1px solid var(--line); border-bottom: 1px solid var(--line); background: var(--paper);">
        <div class="wrap">
            <div class="hreels-head">
                <p class="hreels-kicker">Real Results on Skin</p>
                <h2 class="hreels-title">Watch in Action</h2>
                <p class="hreels-sub">See it in action. Shop in one tap.</p>
            </div>
            <div class="hreels-rail">
                <div class="ps-track hreels-track" data-track>
                    @foreach ($reels as $reel)
                        @include('site.partials.home-reel', ['reel' => $reel])
                    @endforeach
                </div>
                <button type="button" class="ps-arrow prev" x-on:click="prev" aria-label="Previous reels">{!! icon('chevron-left') !!}</button>
                <button type="button" class="ps-arrow next" x-on:click="next" aria-label="More reels">{!! icon('chevron-right') !!}</button>
            </div>
            <div class="hreels-foot">
                <span class="hreels-bar" aria-hidden="true"><i x-bind:style="barStyle"></i></span>
                <a href="{{ route('reels') }}" class="link-arrow">View All Reels {!! icon('arrow-right') !!}</a>
            </div>
        </div>
    </section>
@endif

<section class="section-sm" x-data="productList" data-source="recent" data-limit="5" data-exclude="{{ $product->id }}" x-show="showList">
    <div class="wrap">
        <div class="sec-head"><h2 class="sec-title sm">Recently viewed</h2></div>
        <div class="product-grid" data-list-grid></div>
    </div>
</section>
@endsection
