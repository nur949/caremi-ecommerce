@extends('layouts.site')
@php
    $filterKeys = ['q', 'category', 'brand', 'concern', 'ingredient', 'skin', 'min', 'max', 'in_stock', 'sort'];
    $filtered = collect($filterKeys)->contains(fn ($k) => request()->filled($k)) || (request()->boolean('sale') && $kind !== 'offers');
    $crumbs = match ($kind) {
        'brand' => [[route('brands'), 'Brands']],
        'concern' => [[route('concerns'), 'Skin concerns']],
        'ingredient' => [[route('ingredients'), 'Ingredients']],
        default => [],
    };
    $intro = $context?->tagline;
    $about = match ($kind) {
        'category', 'brand', 'concern', 'ingredient' => $context->description,
        'offers' => 'Current offers on Korean skincare. Prices shown already include the discount.',
        default => null,
    };
    $heroImg = match ($kind) {
        // Same photo as the category tile on the home page.
        'category' => $context->image ?: $context->banner,
        // Brand logo, as in the home page brand row, until a banner is uploaded.
        'brand' => $context->banner ?: $context->logo,
        'concern', 'ingredient' => $context->image,
        default => null,
    };
@endphp
@section('title', $context?->meta_title ?: $title)
@section('description', $context?->meta_description ?: ($about ? \Illuminate\Support\Str::limit($about, 155) : 'Shop '.$title.' at CareMi. Authentic Korean skincare in Bangladesh, cash on delivery.'))
@if ($filtered) @section('robots', 'noindex, follow') @endif
@section('body_class', 'page-shop')

@push('head')
    <script type="application/ld+json" nonce="{{ $cspNonce ?? '' }}">{!! json_encode([
        '@context' => 'https://schema.org',
        '@type' => 'BreadcrumbList',
        'itemListElement' => collect([[route('home'), 'Home']])->merge($crumbs)->push([url()->current(), $title])
            ->values()->map(fn ($c, $i) => ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $c[1], 'item' => $c[0]])->all(),
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@endpush

@section('content')
@if (request()->filled('q'))@include('site.partials.ga-event', ['event' => 'search', 'params' => ['search_term' => mb_substr((string) request('q'), 0, 100)]])@endif
<section class="list-hero {{ $heroImg ? 'has-img' : '' }}">
    <div class="wrap list-hero-in">
        <div class="list-hero-copy">
            <nav class="crumbs" aria-label="Breadcrumb">
                <a href="{{ route('home') }}">Home</a>
                @foreach ($crumbs as [$url, $label])<a href="{{ $url }}">{{ $label }}</a>@endforeach
                <span aria-current="page">{{ $title }}</span>
            </nav>
            @if ($kind === 'brand' && $context->country)<p class="list-kicker">{{ $context->country }}</p>@endif
            <h1>{{ $title }}</h1>
            @if ($intro)<p class="list-intro">{{ $intro }}</p>@endif
            @if ($about && $about !== $intro)<p class="list-about">{{ $about }}</p>@endif
            @if ($kind === 'ingredient' && $context->benefit_list)
                <ul class="ing-benefits">
                    @foreach ($context->benefit_list as $b)<li>{!! icon('check') !!} {{ $b }}</li>@endforeach
                </ul>
                @if ($context->good_for)<p class="list-note"><strong>Good for:</strong> {{ $context->good_for }}</p>@endif
            @endif
            @if ($kind === 'concern')<p class="list-note">General skincare guidance, not medical advice.</p>@endif
        </div>
        @if ($heroImg)
            <div class="list-hero-img {{ $kind === 'category' || ($kind === 'brand' && ! $context->banner) ? 'is-art' : '' }} {{ $kind === 'brand' && ! $context->banner ? 'is-logo' : '' }}"><img src="{{ media($heroImg) }}" alt="" width="640" height="480"></div>
        @endif
    </div>
</section>

<section class="section-sm shop" x-data="shopFilters" data-next="{{ $products->nextPageUrl() }}">
    <div class="wrap shop-layout">
        <aside class="filters" x-bind:class="filtersClass" aria-label="Filters">
            <div class="filters-head">
                <h2>Filter</h2>
                <button type="button" class="link-btn" data-unset="all">Clear all</button>
                <button type="button" class="icon-btn filters-x" x-on:click="closeFilters" aria-label="Close filters">{!! icon('x') !!}</button>
            </div>
            <form data-filter-form x-on:change="apply" x-on:input="priceInput" x-on:submit.prevent="apply">
                @php
                    $groups = [
                        ['category', 'Category', $facets['categories']],
                        ['brand', 'Brand', $facets['brands']],
                        ['concern', 'Skin concern', $facets['concerns']],
                    ];
                @endphp
                @foreach ($groups as [$key, $label, $items])
                    @if ($items->isNotEmpty())
                        <details class="fgroup" open>
                            <summary>{{ $label }} {!! icon('chevron-down') !!}</summary>
                            <div class="flist {{ $items->count() > 7 ? 'is-long' : '' }}" x-data="moreList" x-bind:class="listClass">
                                @foreach ($items as $item)
                                    <a href="{{ request()->fullUrlWithQuery([$key => request($key) === $item->slug ? null : $item->slug, 'page' => null]) }}" class="fopt {{ request($key) === $item->slug ? 'active' : '' }}"
                                       data-filter-link="{{ $key }}" data-value="{{ request($key) === $item->slug ? '' : $item->slug }}" rel="nofollow">
                                        <span class="fbox" aria-hidden="true">{!! icon('check') !!}</span>{{ $item->name }}<span class="fcount">{{ $item->products_count }}</span>
                                    </a>
                                @endforeach
                                @if ($items->count() > 7)<button type="button" class="link-btn fmore" x-on:click="toggle" x-text="label">Show more</button>@endif
                            </div>
                        </details>
                    @endif
                @endforeach

                <details class="fgroup" open>
                    <summary>Skin type {!! icon('chevron-down') !!}</summary>
                    <div class="flist">
                        @foreach ($facets['skin'] as $key => $label)
                            @continue($key === 'all')
                            <a href="{{ request()->fullUrlWithQuery(['skin' => request('skin') === $key ? null : $key, 'page' => null]) }}" class="fopt {{ request('skin') === $key ? 'active' : '' }}"
                               data-filter-link="skin" data-value="{{ request('skin') === $key ? '' : $key }}" rel="nofollow">
                                <span class="fbox" aria-hidden="true">{!! icon('check') !!}</span>{{ $label }}
                            </a>
                        @endforeach
                    </div>
                </details>

                @if ($facets['ingredients']->isNotEmpty())
                    <details class="fgroup">
                        <summary>Ingredient {!! icon('chevron-down') !!}</summary>
                        <div class="flist">
                            @foreach ($facets['ingredients'] as $item)
                                <a href="{{ request()->fullUrlWithQuery(['ingredient' => request('ingredient') === $item->slug ? null : $item->slug, 'page' => null]) }}" class="fopt {{ request('ingredient') === $item->slug ? 'active' : '' }}"
                                   data-filter-link="ingredient" data-value="{{ request('ingredient') === $item->slug ? '' : $item->slug }}" rel="nofollow">
                                    <span class="fbox" aria-hidden="true">{!! icon('check') !!}</span>{{ $item->name }}<span class="fcount">{{ $item->products_count }}</span>
                                </a>
                            @endforeach
                        </div>
                    </details>
                @endif

                <details class="fgroup" open>
                    <summary>Price {!! icon('chevron-down') !!}</summary>
                    <div class="price-range">
                        <label><span>Min</span><input class="input" type="number" name="min" min="0" step="50" inputmode="numeric" value="{{ request('min') }}" placeholder="0"></label>
                        <label><span>Max</span><input class="input" type="number" name="max" min="0" step="50" inputmode="numeric" value="{{ request('max') }}" placeholder="Any"></label>
                    </div>
                </details>

                <details class="fgroup" open>
                    <summary>Availability {!! icon('chevron-down') !!}</summary>
                    <label class="check"><input type="checkbox" name="in_stock" value="1" @checked(request()->boolean('in_stock'))> In stock only</label>
                    @unless ($kind === 'offers')
                        <label class="check"><input type="checkbox" name="sale" value="1" @checked(request()->boolean('sale'))> On offer</label>
                    @endunless
                </details>
            </form>
            <div class="filters-foot"><button type="button" class="btn btn-block" x-on:click="closeFilters">Show <span x-text="label">{{ $products->total() }} products</span></button></div>
        </aside>

        <div class="shop-main">
            <div class="shop-toolbar">
                <p class="count" x-text="label">{{ $products->total() }} {{ \Illuminate\Support\Str::plural('product', $products->total()) }}</p>
                <button type="button" class="btn btn-quiet btn-sm filters-btn" x-on:click="openFilters">{!! icon('sliders') !!} Filter</button>
                <label class="sort">
                    <span class="sr-only">Sort by</span>
                    <select class="select" name="sort" x-on:change="sort">
                        @foreach ($sorts as $key => $label)
                            <option value="{{ $key }}" @selected($sort === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
            </div>
            <div data-active-filters>@include('site.partials.shop-active')</div>

            <div class="product-grid" data-shop-grid x-bind:class="gridClass">
                @include('site.partials.product-grid')
            </div>

            <div class="shop-more" x-show="hasNext" @unless ($products->nextPageUrl()) style="display:none" @endunless>
                <button type="button" class="btn btn-outline" x-on:click="more" x-bind:class="moreClass">Load more products</button>
            </div>
            <div data-more-sentinel aria-hidden="true"></div>
            <noscript>{{ $products->links('site.partials.pagination') }}</noscript>
        </div>
    </div>
</section>
@endsection
