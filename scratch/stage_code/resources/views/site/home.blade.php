@extends('layouts.site')
@section('body_class', 'page-home')

@push('head')
    @if ($first = $sliders->first())
        <link rel="preload" as="image" href="{{ media($first->image) }}" media="(min-width: 768px)">
        <link rel="preload" as="image" href="{{ media($first->mobile_image ?: $first->image) }}" media="(max-width: 767px)">
    @endif
    <script type="application/ld+json" nonce="{{ $cspNonce ?? '' }}">{!! json_encode([
        '@context' => 'https://schema.org',
        '@type' => 'Organization',
        'name' => setting('site_name', 'Skin Rosy'),
        'url' => route('home'),
        'logo' => media(setting('logo')) ?: asset('favicon.svg'),
        'sameAs' => array_values(array_filter([setting('facebook'), setting('instagram'), setting('youtube'), setting('tiktok')])),
        'contactPoint' => ['@type' => 'ContactPoint', 'telephone' => setting('hotline'), 'contactType' => 'customer service', 'areaServed' => 'BD'],
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@endpush

@section('content')

{{-- Hero: full-bleed banner photo, headline in HTML on the left. --}}
@if ($sliders->isNotEmpty())
    <section class="hero" x-data="heroSlider" aria-roledescription="carousel" aria-label="Featured campaigns">
        <h1 class="sr-only">{{ setting('meta_title', setting('site_name', 'Skin Rosy')) }}</h1>
        @foreach ($sliders as $s)
            {{-- Image-only banner: the artwork carries its own text; the whole slide links to the campaign. --}}
            <a href="{{ $s->button_url ?: route('shop') }}" class="hero-slide {{ $loop->first ? 'is-active' : '' }}" aria-hidden="{{ $loop->first ? 'false' : 'true' }}" aria-roledescription="slide" aria-label="{{ $s->title ?: 'Slide '.$loop->iteration }}" @unless ($loop->first) tabindex="-1" @endunless>
                <picture class="hero-bg">
                    @if ($s->mobile_image)<source media="(max-width: 767px)" srcset="{{ media($s->mobile_image) }}">@endif
                    <img src="{{ media($s->image) }}" alt="{{ $s->title }}" width="1920" height="600" @if ($loop->first) fetchpriority="high" @else loading="lazy" @endif>
                </picture>
            </a>
        @endforeach
        @if ($sliders->count() > 1)
            <div class="hero-dots">
                @foreach ($sliders as $s)
                    <button type="button" data-dot="{{ $loop->index }}" class="{{ $loop->first ? 'is-active' : '' }}" aria-label="Show slide {{ $loop->iteration }}"></button>
                @endforeach
            </div>
        @endif
    </section>
@endif

{{-- Promise strip --}}
@if (section_on('home_features_show'))
    <section class="trust" aria-label="Why shop with us">
        <div class="trust-marquee">
            <div class="wrap trust-grid">
                @foreach (range(1, 4) as $n)
                    @if ($t = setting('feature_'.$n.'_title'))
                        <div class="trust-item">
                            <div class="trust-text"><strong>{{ $t }}</strong><span>{{ setting('feature_'.$n.'_text') }}</span></div>
                        </div>
                    @endif
                @endforeach
                {{-- Duplicate items for seamless continuous right-to-left marquee on mobile --}}
                @foreach (range(1, 4) as $n)
                    @if ($t = setting('feature_'.$n.'_title'))
                        <div class="trust-item trust-item-dup" aria-hidden="true">
                            <div class="trust-text"><strong>{{ $t }}</strong><span>{{ setting('feature_'.$n.'_text') }}</span></div>
                        </div>
                    @endif
                @endforeach
            </div>
        </div>
    </section>
@endif

{{-- Shop by category --}}
<section class="section home-cats">
    <div class="wrap">
        <div class="sec-head">
            <h2 class="sec-title">{{ setting('home_categories_title', 'Shop by Category') }}</h2>
            <a href="{{ route('shop') }}" class="link-arrow">View All Categories {!! icon('arrow-right') !!}</a>
        </div>
        <div class="pslider cat-slider" x-data="slider" data-autoplay="5200">
            <div class="ps-track cat-track" data-track>
                @foreach ($categories as $c)
                    <a href="{{ route('collection', $c->slug) }}" class="cat-tile">
                        <span class="cat-img">@if ($c->image)<img src="{{ media($c->image) }}" alt="" loading="lazy" width="200" height="150">@endif</span>
                        <span class="cat-name">{{ $c->name }}</span>
                    </a>
                @endforeach
            </div>
            <button type="button" class="ps-arrow prev" x-on:click="prev" aria-label="Previous categories">{!! icon('chevron-left') !!}</button>
            <button type="button" class="ps-arrow next" x-on:click="next" aria-label="More categories">{!! icon('chevron-right') !!}</button>
        </div>
    </div>
</section>
@include('site.partials.home-sections', ['position' => 'after_cats'])

{{-- Shop by concern --}}
@if ($concerns->isNotEmpty() && section_on('home_concerns_show'))
    <section class="section home-concerns">
        <div class="wrap">
            <div class="sec-head">
                <div class="sec-head-main">
                    <h2 class="sec-title">{{ setting('home_concerns_title', 'Shop by Concern') }}</h2>
                    <p class="sec-aside">{{ setting('home_concerns_text', 'Find the right skincare for your skin goals.') }}</p>
                </div>
                <a href="{{ route('concerns') }}" class="link-arrow">View All Concerns {!! icon('arrow-right') !!}</a>
            </div>
            <div class="cslider" x-data="slider" data-autoplay="6000">
                <div class="ps-track cslide-track" data-track>
                    @foreach ($concerns as $c)
                        <a href="{{ route('concern', $c->slug) }}" class="cslide">
                            <span class="cslide-media">@if ($c->image)<img src="{{ media($c->image) }}" alt="{{ $c->name }}" loading="lazy" width="800" height="800">@endif</span>
                            <span class="cslide-copy">
                                <span class="cslide-num">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                                <strong class="cslide-title">{{ $c->name }}</strong>
                                @if ($c->tagline)<span class="cslide-tag">{{ $c->tagline }}</span>@endif
                                <span class="cslide-cta">
                                    <span class="cslide-btn">Shop now {!! icon('arrow-right') !!}</span>
                                    @if ($c->products_count)<span class="cslide-count">{{ $c->products_count }} {{ \Illuminate\Support\Str::plural('product', $c->products_count) }}</span>@endif
                                </span>
                            </span>
                        </a>
                    @endforeach
                </div>
                <div class="cslider-foot">
                    <span class="cslider-bar" aria-hidden="true"><i x-bind:style="barStyle"></i></span>
                    <span class="cslider-nav">
                        <button type="button" class="cslider-arrow" x-on:click="prev" aria-label="Previous concerns">{!! icon('arrow-left') !!}</button>
                        <button type="button" class="cslider-arrow" x-on:click="next" aria-label="More concerns">{!! icon('arrow-right') !!}</button>
                    </span>
                </div>
            </div>
        </div>
    </section>
@endif
@include('site.partials.home-sections', ['position' => 'after_concerns'])

{{-- Bestsellers of the week, ranked --}}
@if ($bestsellers->isNotEmpty())
    <section class="section home-best">
        <div class="wrap">
            <div class="sec-head">
                <h2 class="sec-title">{{ setting('home_best_title', 'Bestsellers of the Week') }}</h2>
                <a href="{{ route('shop', ['sort' => 'popular']) }}" class="link-arrow">View All Bestsellers {!! icon('arrow-right') !!}</a>
            </div>
            <div class="pslider" x-data="slider" data-autoplay="4500">
                <div class="ps-track" data-track>
                    @foreach ($bestsellers as $product)
                        @include('site.partials.product-card', ['rank' => $loop->iteration])
                    @endforeach
                </div>
                <button type="button" class="ps-arrow prev" x-on:click="prev" aria-label="Previous products">{!! icon('chevron-left') !!}</button>
                <button type="button" class="ps-arrow next" x-on:click="next" aria-label="More products">{!! icon('chevron-right') !!}</button>
            </div>
        </div>
    </section>
@endif
@include('site.partials.home-sections', ['position' => 'after_best'])

{{-- Beauty Reels: each card opens its product. --}}
@if ($reels->isNotEmpty())
    <section class="section home-reels" x-data="slider" data-autoplay="5600">
        <div class="wrap">
            <div class="hreels-head">
                <p class="hreels-kicker">Korean skincare in Bangladesh</p>
                <h2 class="hreels-title">{{ setting('home_reels_title', 'Skin Rosy Beauty Reels') }}</h2>
                <p class="hreels-sub">See it. Love it. Shop it.</p>
            </div>
            <div class="hreels-rail">
                <div class="ps-track hreels-track" data-track>
                    @foreach ($reels as $reel)
                        @include('site.partials.home-reel')
                    @endforeach
                </div>
                <button type="button" class="ps-arrow prev" x-on:click="prev" aria-label="Previous reels">{!! icon('chevron-left') !!}</button>
                <button type="button" class="ps-arrow next" x-on:click="next" aria-label="More reels">{!! icon('chevron-right') !!}</button>
            </div>
            <div class="hreels-foot">
                <span class="hreels-bar" aria-hidden="true"><i x-bind:style="barStyle"></i></span>
                <a href="{{ route('reels') }}" class="link-arrow">Watch all reels {!! icon('arrow-right') !!}</a>
            </div>
        </div>
    </section>
@endif

{{-- Shop the look: numbered pins on the photo match the numbered list; the whole set goes to the cart at once. --}}
@if ($look && count($lookPins) && setting('home_look_show', true))
    @php $lookTotal = collect($lookPins)->sum(fn ($p) => $p['product']->final_price); @endphp
    <section class="section home-look">
        <div class="wrap">
            <div class="sec-head">
                <h2 class="sec-title">{{ setting('home_look_title', 'Shop the Look') }}</h2>
            </div>
            <div class="look" x-data="lookSet" data-currency="{{ setting('currency_symbol', 'Tk') }}">
                <div class="look-photo">
                    <img src="{{ media($look->image) }}" alt="{{ $look->title }}" loading="lazy" width="1400" height="868">
                    @foreach ($lookPins as $pin)
                        @php $p = $pin['product']; @endphp
                        <a href="{{ route('product', $p->slug) }}" class="look-pin {{ $pin['x'] > 62 ? 'tip-left' : '' }}" style="left: {{ $pin['x'] }}%; top: {{ $pin['y'] }}%"
                           data-n="{{ $loop->iteration }}" x-on:mouseenter="hot" x-on:focus="hot" x-on:mouseleave="cool" x-on:blur="cool" aria-label="{{ $loop->iteration }}. {{ $p->name }}">
                            <span class="look-pin-num" aria-hidden="true">{{ $loop->iteration }}</span>
                            <span class="look-tip" aria-hidden="true">
                                <span class="look-tip-name">{{ $p->name }}</span>
                                <span class="look-tip-price">{{ money($p->final_price) }}@if ($p->on_sale) <del>{{ money($p->price) }}</del>@endif</span>
                            </span>
                        </a>
                    @endforeach
                </div>

                <div class="look-panel">
                    <h3 class="look-title">{{ $look->title }}</h3>
                    @if ($look->subtitle)<p class="look-sub">{{ $look->subtitle }}</p>@endif
                    <ol class="look-list">
                        @foreach ($lookPins as $pin)
                            @php $p = $pin['product']; $variants = $p->variant_options; @endphp
                            <li class="look-row" data-n="{{ $loop->iteration }}" data-look-item data-id="{{ $p->id }}" data-price="{{ $p->final_price }}" x-on:mouseenter="hot" x-on:mouseleave="cool">
                                <span class="look-num" aria-hidden="true">{{ $loop->iteration }}</span>
                                <a href="{{ route('product', $p->slug) }}" class="look-thumb" tabindex="-1" aria-hidden="true">@if ($p->image)<img src="{{ media($p->image) }}" alt="" loading="lazy" width="72" height="72">@endif</a>
                                <div class="look-info">
                                    @if ($p->brand)<span class="look-brand">{{ $p->brand }}</span>@endif
                                    <a href="{{ route('product', $p->slug) }}" class="look-name">{{ $p->name }}</a>
                                    @if (count($variants) > 1)
                                        <select class="look-variant" data-look-variant x-on:change="pickVariant" aria-label="Size for {{ $p->name }}">
                                            @foreach ($variants as $v)<option value="{{ $v['label'] }}" data-price="{{ $v['final'] }}">{{ $v['label'] }}</option>@endforeach
                                        </select>
                                    @elseif (count($variants) === 1)
                                        <input type="hidden" data-look-variant value="{{ $variants[0]['label'] }}">
                                    @endif
                                </div>
                                <span class="look-price"><strong data-look-price>{{ money($p->final_price) }}</strong>@if ($p->on_sale)<del>{{ money($p->price) }}</del>@endif</span>
                            </li>
                        @endforeach
                    </ol>
                    <div class="look-foot">
                        <p class="look-total"><span>Total for {{ count($lookPins) }} items</span> <strong data-look-total>{{ money($lookTotal) }}</strong></p>
                        <button type="button" class="btn btn-lg btn-block" x-on:click="addSet" x-bind:class="busyClass">{!! icon('cart') !!} Add Set to Cart</button>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endif
@include('site.partials.home-sections', ['position' => 'after_look'])

{{-- Brands --}}
@if ($brands->isNotEmpty() && section_on('home_brands_show'))
    <section class="section home-brands">
        <div class="wrap">
            <div class="sec-head">
                <div class="sec-head-main">
                    <h2 class="sec-title">{{ setting('home_brands_title', 'Search by Brand') }}</h2>
                    <p class="sec-aside">{{ setting('home_brands_text', 'Explore your favourite Korean beauty brands.') }}</p>
                </div>
                <a href="{{ route('brands') }}" class="link-arrow">View All Brands {!! icon('arrow-right') !!}</a>
            </div>
            <div class="pslider brand-slider" x-data="slider" data-autoplay="3800">
                <div class="ps-track brand-track" data-track>
                    @foreach ($brands as $b)
                        <a href="{{ route('brand', $b->slug) }}" class="brand-cell brand-style-{{ $loop->index % 5 }}">
                            @if ($b->logo)<img src="{{ media($b->logo) }}" alt="{{ $b->name }}" loading="lazy" width="140" height="56">@else<span>{{ $b->name }}</span>@endif
                        </a>
                    @endforeach
                </div>
                <button type="button" class="ps-arrow prev" x-on:click="prev" aria-label="Previous brands">{!! icon('chevron-left') !!}</button>
                <button type="button" class="ps-arrow next" x-on:click="next" aria-label="More brands">{!! icon('chevron-right') !!}</button>
                <div class="slider-dots" aria-hidden="true"><span class="is-active"></span><span></span><span></span></div>
            </div>
        </div>
    </section>
@endif
@include('site.partials.home-sections', ['position' => 'after_brands'])

{{-- Seasonal sale banner --}}
@if (section_on('home_promo_show') && ($promoTitle = setting('home_promo_title', 'Autumn Sale')))
    @php $promoImage = media(setting('home_promo_image')); @endphp
    <section class="promo-band">
        <div class="wrap promo-in">
            <p class="promo-title">{{ $promoTitle }}</p>
            <p class="promo-deal"><span>{{ setting('home_promo_kicker', 'Up to') }}</span> {{ setting('home_promo_value', '30% OFF') }}</p>
            <p class="promo-text">{{ setting('home_promo_text', 'Korean Skincare Essentials for Healthier, Happier Skin') }}</p>
            <a href="{{ setting('home_promo_url', route('offers')) }}" class="btn btn-pill promo-btn">{{ setting('home_promo_button', 'Shop the Sale') }} {!! icon('arrow-right') !!}</a>
            @if ($promoImage)<img class="promo-img" src="{{ $promoImage }}" alt="" loading="lazy" width="360" height="160">@endif
        </div>
    </section>
@endif

{{-- New arrivals --}}
@if ($newArrivals->isNotEmpty())
    <section class="section home-new">
        <div class="wrap">
            <div class="sec-head">
                <h2 class="sec-title">{{ setting('home_new_title', 'New Arrivals') }}</h2>
                <a href="{{ route('shop', ['sort' => 'newest']) }}" class="link-arrow">View All New Arrivals {!! icon('arrow-right') !!}</a>
            </div>
            <div class="pslider" x-data="slider" data-autoplay="4900">
                <div class="ps-track" data-track>
                    @foreach ($newArrivals as $product)
                        @include('site.partials.product-card')
                    @endforeach
                </div>
                <button type="button" class="ps-arrow prev" x-on:click="prev" aria-label="Previous products">{!! icon('chevron-left') !!}</button>
                <button type="button" class="ps-arrow next" x-on:click="next" aria-label="More products">{!! icon('chevron-right') !!}</button>
            </div>
        </div>
    </section>
@endif
@include('site.partials.home-sections', ['position' => 'after_new'])
@endsection
