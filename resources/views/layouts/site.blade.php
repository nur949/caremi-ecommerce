<!doctype html>
<html lang="en" class="no-js">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @php
        $siteName = setting('site_name', 'Skin Rosy');
        $pageTitle = trim($__env->yieldContent('title'));
        $fullTitle = $pageTitle ? $pageTitle.' | '.$siteName : setting('meta_title', $siteName);
        $metaDesc = trim($__env->yieldContent('description')) ?: setting('meta_description');
        $ogImage = trim($__env->yieldContent('og_image')) ?: media(setting('og_image'));
        $favicon = media(setting('favicon')) ?: asset('favicon.svg');
        $hotline = setting('hotline') ?: setting('phone');
        $canonical = trim($__env->yieldContent('canonical')) ?: url()->current();
    @endphp
    <title>{{ $fullTitle }}</title>
    @if ($metaDesc)<meta name="description" content="{{ \Illuminate\Support\Str::limit(strip_tags($metaDesc), 160) }}">@endif
    <link rel="canonical" href="{{ $canonical }}">
    @hasSection('robots')<meta name="robots" content="@yield('robots')">@endif
    <meta property="og:site_name" content="{{ $siteName }}">
    <meta property="og:title" content="{{ $fullTitle }}">
    @if ($metaDesc)<meta property="og:description" content="{{ \Illuminate\Support\Str::limit(strip_tags($metaDesc), 200) }}">@endif
    <meta property="og:url" content="{{ $canonical }}">
    <meta property="og:type" content="@yield('og_type', 'website')">
    @if ($ogImage)<meta property="og:image" content="{{ $ogImage }}">@endif
    <meta name="twitter:card" content="summary_large_image">
    <meta name="theme-color" content="#B23A5B">
    <link rel="icon" href="{{ $favicon }}">
    <link rel="apple-touch-icon" href="{{ media(setting('favicon')) ?: asset('apple-touch-icon.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@500;600;700;800&family=Inter:wght@400;500;600;700&family=Fraunces:opsz,wght@72,600&family=Hind+Siliguri:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('assets/site/caremi.css') }}?v={{ filemtime(public_path('assets/site/caremi.css')) }}">
    {{-- Admin > Appearance: palette, fonts and custom CSS (values are validated on save). --}}
    @php $themeFonts = \App\Http\Controllers\Admin\AppearanceController::storefrontFonts(); $themeCss = \App\Http\Controllers\Admin\AppearanceController::storefrontCss(); @endphp
    @if ($themeFonts)<link href="https://fonts.googleapis.com/css2?{{ collect($themeFonts)->map(fn ($f) => 'family='.str_replace(' ', '+', $f).':wght@400;500;600;700;800')->implode('&') }}&display=swap" rel="stylesheet">@endif
    @if ($themeCss !== '')<style nonce="{{ $cspNonce ?? '' }}">{!! $themeCss !!}</style>@endif
    @stack('head')
    @if ($ga = setting('ga_id'))
        <script async src="https://www.googletagmanager.com/gtag/js?id={{ $ga }}"></script>
        <script nonce="{{ $cspNonce ?? '' }}">window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag('js',new Date());gtag('config',@json($ga),{send_page_view:{{ setting('ga_event_page_view', '1') === '1' ? 'true' : 'false' }}});</script>
    @endif
    @if ($px = setting('fb_pixel_id'))
        <script nonce="{{ $cspNonce ?? '' }}">!function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');fbq('init',@json($px));fbq('track','PageView');</script>
    @endif
</head>
<body class="@yield('body_class')" x-data="shell" x-on:keydown.escape.window="closeAll">
<a href="#main" class="skip">Skip to content</a>
<div class="nav-progress" data-nav-progress aria-hidden="true"></div>

@php
    $topbarItems = collect(preg_split('/\r\n|\r|\n/', (string) setting('topbar_items', "100% Authentic Korean Skincare\nFast Delivery Across Bangladesh\nEasy Returns & Support")))->map(fn ($t) => trim($t))->filter()->take(3)->values();
@endphp
@if ($topbarItems->isNotEmpty())
    <div class="topbar">
        <ul class="wrap topbar-in">
            @foreach ($topbarItems as $item)
                <li class="topbar-item">{{ $item }}</li>
            @endforeach
        </ul>
    </div>
@endif

<header class="hdr" x-bind:class="headerClass" x-bind:data-searching="searchingAttr">
    <div class="wrap hdr-main">
        <button class="icon-btn hdr-menu" type="button" x-on:click="openNav" aria-label="Open menu">{!! icon('menu') !!}</button>

        <a href="{{ route('home') }}" class="logo" aria-label="{{ $siteName }} home">@include('site.partials.logo')</a>

        <div class="search" x-bind:class="mSearchClass" x-on:click.outside="closeSearch">
            <form class="search-form" action="{{ route('shop') }}" method="GET" role="search" x-on:submit="searchSubmit">
                <label for="site-search" class="sr-only">Search products, brands or concerns</label>
                <input id="site-search" type="search" name="q" placeholder="Search for products, brands, ingredients..." autocomplete="off" spellcheck="false"
                       role="combobox" aria-autocomplete="list" aria-controls="search-results" x-bind:aria-expanded="searchExpanded"
                       data-search-input x-on:focus="openSearch" x-on:input="searchInput" x-on:keydown="searchKey">
                <span class="search-spin" x-show="searching" style="display:none"><span class="spinner"></span></span>
                <button type="button" class="search-clear" x-show="clearOn" x-on:click="clearSearch" aria-label="Clear search" style="display:none">{!! icon('x') !!}</button>
                <button type="submit" class="search-btn" aria-label="Search">{!! icon('search') !!}</button>
            </form>
            {{-- Opens only once there is something to show: results come in by AJAX after two letters. --}}
            <div class="search-drop" x-show="dropOn" style="display:none" role="dialog" aria-label="Search results">
                <div class="search-results" id="search-results" role="listbox" data-search-results></div>
            </div>
        </div>

        <nav class="hdr-actions" aria-label="Your account">
            <button type="button" class="hdr-act hdr-search" x-on:click="toggleMSearch" x-bind:aria-expanded="mSearchExpanded" aria-label="Search">{!! icon('search') !!}</button>
            <a href="{{ $shopper ? route('account') : route('account.login') }}" class="hdr-act hdr-account" aria-label="{{ $shopper ? 'My account' : 'Sign in or register' }}" title="{{ $shopper ? 'My account' : 'Sign in or register' }}">{!! icon('user') !!}</a>
            <a href="{{ route('wishlist') }}" class="hdr-act hdr-wish" aria-label="Wishlist" title="Wishlist">{!! icon('heart') !!}<b class="badge" x-bind:class="wishBadgeClass" x-text="wishCount"></b></a>
            <a href="{{ route('cart') }}" class="hdr-act hdr-cart" x-on:click="openCart" aria-label="Cart" title="Cart">{!! icon('cart') !!}<b class="badge" x-bind:class="cartBadgeClass" x-text="cartCount">{{ $cartCount }}</b></a>
        </nav>
    </div>

    <nav class="nav" aria-label="Main">
        <div class="wrap nav-in">
            <ul class="nav-list">
                <li class="nav-item has-mega">
                    <a href="{{ route('shop') }}" class="nav-link nav-all">{!! icon('menu') !!} All Categories</a>
                    <div class="mega">
                        <div class="wrap mega-in mega-cats">
                            <div class="mega-grid">
                                @foreach ($navCategories as $c)
                                    <a href="{{ route('collection', $c->slug) }}" class="mega-cat">
                                        <span class="mega-cat-img">@if ($c->image)<img src="{{ media($c->image) }}" alt="" loading="lazy" width="72" height="72">@endif</span>
                                        <span>{{ $c->name }}</span>
                                    </a>
                                @endforeach
                            </div>
                            <div class="mega-side">
                                <p class="mega-label">Shop by list</p>
                                <a href="{{ route('shop', ['sort' => 'popular']) }}">Bestsellers</a>
                                <a href="{{ route('shop', ['sort' => 'newest']) }}">New arrivals</a>
                                <a href="{{ route('offers') }}">Offers</a>
                                <a href="{{ route('shop') }}">All products</a>
                            </div>
                        </div>
                    </div>
                </li>
                <x-nav-drop label="Brands" :url="route('brands')" :active="request()->routeIs('brand*')"
                    :links="collect($navMenu['brands'])->map(fn ($b) => [route('brand', $b['slug']), $b['name']])->all()" />
                @foreach (['skincare' => 'Skincare', 'makeup' => 'Makeup', 'hair-body' => 'Hair & Body'] as $group => $label)
                    @php $groupCats = $navGroups[$group]; @endphp
                    @if ($groupCats->isNotEmpty())
                        <x-nav-drop :label="$label" :url="route('collection', $groupCats->first()->slug)" :active="$groupCats->contains('slug', request()->route('slug'))"
                            :links="$groupCats->flatMap(fn ($c) => collect([$c])->merge($c->children))->map(fn ($c) => [route('collection', $c->slug), $c->name])->all()" />
                    @endif
                @endforeach
                <x-nav-drop label="By Concern" :url="route('concerns')" :active="request()->routeIs('concern*')"
                    :links="collect($navMenu['concerns'])->map(fn ($c) => [route('concern', $c['slug']), $c['name']])->all()" />
                <x-nav-drop label="By Ingredient" :url="route('ingredients')" :active="request()->routeIs('ingredient*')"
                    :links="collect($navMenu['ingredients'])->map(fn ($i) => [route('ingredient', $i['slug']), $i['name']])->all()" />
                <li class="nav-item"><a href="{{ route('routine') }}" class="nav-link {{ request()->routeIs('routine') ? 'active' : '' }}">Routine Builder</a></li>
            </ul>
            {{-- The design swaps the end pill: Beauty Journal while reading the journal, Offers everywhere else. --}}
            @if (request()->routeIs('journal*'))
                <a href="{{ route('journal') }}" class="nav-offers nav-journal active">Beauty Journal</a>
            @else
                <a href="{{ route('offers') }}" class="nav-offers {{ request()->routeIs('offers') ? 'active' : '' }}">Offers</a>
            @endif
        </div>
    </nav>
</header>

<main id="main">
    @yield('content')
</main>

<footer class="ftr">
    @if (section_on('home_newsletter_show'))
        <div class="ftr-news">
            <div class="wrap ftr-news-in">
                <div>
                    <h2>{{ setting('newsletter_title', 'Skincare notes, once a week') }}</h2>
                    <p>{{ setting('newsletter_text', 'New arrivals, routine tips and members-first offers.') }}</p>
                </div>
                <form class="news-form" method="POST" action="{{ route('newsletter') }}" x-data="ajaxForm" x-on:submit.prevent="submit" x-bind:class="formClass" data-toast="1">
                    @csrf
                    <label for="news-email" class="sr-only">Email address</label>
                    <input id="news-email" class="input" type="email" name="email" placeholder="Your email address" required autocomplete="email">
                    <button class="btn" x-bind:class="btnClass">Subscribe</button>
                    <p class="news-msg" x-show="hasError" x-text="error" style="display:none"></p>
                </form>
            </div>
        </div>
    @endif

    <div class="wrap ftr-grid">
        <div class="ftr-brand">
            <a href="{{ route('home') }}" class="logo logo-light" aria-label="{{ $siteName }} home">@include('site.partials.logo', ['light' => true])</a>
            <p>{{ setting('footer_about', 'Original Korean skincare for Bangladesh, bought from authorised suppliers and delivered to your door.') }}</p>
            <div class="socials">
                @foreach (['facebook' => 'facebook', 'instagram' => 'instagram', 'youtube' => 'youtube', 'tiktok' => 'tiktok'] as $key => $ico)
                    @if ($url = setting($key))
                        <a href="{{ $url }}" target="_blank" rel="noopener" aria-label="{{ ucfirst($key) }}">{!! icon($ico) !!}</a>
                    @endif
                @endforeach
            </div>
        </div>
        <div class="ftr-col" x-data="footCol" x-bind:class="colClass">
            <h3><button type="button" x-on:click="toggle" x-bind:aria-expanded="expanded">Shop {!! icon('chevron-down') !!}</button></h3>
            <div class="ftr-links">
                @foreach ($navCategories->take(6) as $c)
                    <a href="{{ route('collection', $c->slug) }}">{{ $c->name }}</a>
                @endforeach
                <a href="{{ route('brands') }}">Brands</a>
                <a href="{{ route('offers') }}">Offers</a>
            </div>
        </div>
        <div class="ftr-col" x-data="footCol" x-bind:class="colClass">
            <h3><button type="button" x-on:click="toggle" x-bind:aria-expanded="expanded">Discover {!! icon('chevron-down') !!}</button></h3>
            <div class="ftr-links">
                <a href="{{ route('concerns') }}">Shop by concern</a>
                <a href="{{ route('ingredients') }}">Ingredient guide</a>
                <a href="{{ route('routine') }}">Routine builder</a>
                <a href="{{ route('reels') }}">Beauty Reels</a>
                <a href="{{ route('journal') }}">Beauty Journal</a>
                <a href="{{ route('page', 'why-skin-rosy') }}">Why Skin Rosy</a>
                <a href="{{ route('page', 'about-us') }}">About Skin Rosy</a>
            </div>
        </div>
        <div class="ftr-col" x-data="footCol" x-bind:class="colClass">
            <h3><button type="button" x-on:click="toggle" x-bind:aria-expanded="expanded">Help {!! icon('chevron-down') !!}</button></h3>
            <div class="ftr-links">
                <a href="{{ route('track') }}">Track your order</a>
                <a href="{{ route('page', 'delivery-policy') }}">Delivery</a>
                <a href="{{ route('page', 'return-policy') }}">Returns and refunds</a>
                <a href="{{ route('returns') }}">Request a return</a>
                <a href="{{ route('faq') }}">FAQ</a>
                <a href="{{ route('contact') }}">Contact us</a>
                @if ($hasStores)<a href="{{ route('stores') }}">Our stores</a>@endif
            </div>
        </div>
        <div class="ftr-contact">
            <h3>Talk to us</h3>
            @if ($hotline)<a href="tel:{{ preg_replace('/[^\d+]/', '', $hotline) }}" class="ftr-hot">{{ $hotline }}</a>@endif
            @if ($v = setting('business_hours'))<p>{{ $v }}</p>@endif
            @if ($v = setting('email'))<a href="mailto:{{ $v }}">{{ $v }}</a>@endif
            @if ($v = setting('address'))<p>{{ $v }}</p>@endif
        </div>
    </div>

    <div class="wrap ftr-bottom">
        <div class="pay-row" aria-label="Payment methods">
            <span class="pay-chip">Cash on delivery</span>
            @if (setting('bkash_enabled') === '1')<span class="pay-chip"><img src="{{ asset('assets/pay/bkash.png') }}" alt="bKash" height="18" loading="lazy"></span>@endif
            @if (setting('nagad_enabled') === '1')<span class="pay-chip"><img src="{{ asset('assets/pay/nagad.png') }}" alt="Nagad" height="18" loading="lazy"></span>@endif
            @if (setting('pay_show_cards') === '1')
                <span class="pay-chip"><img src="{{ asset('assets/pay/visa.svg') }}" alt="Visa" height="14" loading="lazy"></span>
                <span class="pay-chip"><img src="{{ asset('assets/pay/mastercard.svg') }}" alt="Mastercard" height="18" loading="lazy"></span>
            @endif
        </div>
        <div class="ftr-legal">
            <span>&copy; {{ now('Asia/Dhaka')->year }} {{ $siteName }}</span>
            <a href="{{ route('page', 'privacy-policy') }}">Privacy</a>
            <a href="{{ route('page', 'terms-and-conditions') }}">Terms</a>
            <span>Developed by <a href="https://github.com/nur949" target="_blank" rel="noopener">Nur</a></span>
        </div>
    </div>
</footer>

@if ($wa = setting('whatsapp'))
    <a class="wa-float" href="https://wa.me/{{ preg_replace('/\D/', '', $wa) }}" target="_blank" rel="noopener" aria-label="Chat with us on WhatsApp">{!! icon('whatsapp') !!}</a>
@endif

<div class="overlay" x-show="overlayOn" x-on:click="closeAll" x-transition.opacity style="display:none"></div>

<aside class="drawer drawer-left" x-bind:class="navClass" aria-label="Menu">
    <div class="drawer-head">
        <a href="{{ route('home') }}" class="logo">@include('site.partials.logo')</a>
        <button class="icon-btn" type="button" x-on:click="closeAll" aria-label="Close menu">{!! icon('x') !!}</button>
    </div>
    <div class="drawer-body mnav">
        <div class="mnav-quick">
            <a href="{{ route('offers') }}">Offers</a>
            <a href="{{ route('reels') }}">Reels</a>
            <a href="{{ route('routine') }}">Routine</a>
            <a href="{{ route('track') }}">Track</a>
        </div>
        <p class="mnav-title">Categories</p>
        @foreach ($navCategories as $c)
            <a class="mnav-link" href="{{ route('collection', $c->slug) }}">{{ $c->name }} {!! icon('chevron-right') !!}</a>
        @endforeach
        <details class="mnav-group">
            <summary>Brands {!! icon('chevron-down') !!}</summary>
            <div class="mnav-sub">
                @foreach ($navMenu['brands'] as $b)<a href="{{ route('brand', $b['slug']) }}">{{ $b['name'] }}</a>@endforeach
                <a href="{{ route('brands') }}"><strong>All brands</strong></a>
            </div>
        </details>
        <details class="mnav-group">
            <summary>By concern {!! icon('chevron-down') !!}</summary>
            <div class="mnav-sub">
                @foreach ($navMenu['concerns'] as $c)<a href="{{ route('concern', $c['slug']) }}">{{ $c['name'] }}</a>@endforeach
            </div>
        </details>
        <details class="mnav-group">
            <summary>By ingredient {!! icon('chevron-down') !!}</summary>
            <div class="mnav-sub">
                @foreach ($navMenu['ingredients'] as $i)<a href="{{ route('ingredient', $i['slug']) }}">{{ $i['name'] }}</a>@endforeach
            </div>
        </details>
        <a class="mnav-link" href="{{ route('journal') }}">Beauty Journal {!! icon('chevron-right') !!}</a>
        <p class="mnav-title">Help</p>
        <a class="mnav-link" href="{{ route('faq') }}">FAQ {!! icon('chevron-right') !!}</a>
        <a class="mnav-link" href="{{ route('contact') }}">Contact us {!! icon('chevron-right') !!}</a>
        @if ($hotline)<a class="mnav-link" href="tel:{{ preg_replace('/[^\d+]/', '', $hotline) }}">Call {{ $hotline }} {!! icon('phone') !!}</a>@endif
    </div>
</aside>

<aside class="drawer" x-bind:class="cartClass" aria-label="Cart">
    <div class="drawer-head">
        <h2 class="drawer-title">Your cart</h2>
        <button class="icon-btn" type="button" x-on:click="closeAll" aria-label="Close cart">{!! icon('x') !!}</button>
    </div>
    <div class="drawer-content" data-cart-body x-on:click="cartAction" x-on:change="cartQty" x-on:keydown="cartQtyKey"></div>
</aside>

<div class="modal" x-show="quickOpen" x-on:click.self="closeAll" style="display:none" role="dialog" aria-modal="true" aria-label="Quick view">
    <div class="modal-box">
        <button class="icon-btn modal-x" type="button" x-on:click="closeAll" aria-label="Close">{!! icon('x') !!}</button>
        <div data-quick-body></div>
    </div>
</div>

<nav class="bnav" aria-label="Quick links">
    <a href="{{ route('home') }}" class="{{ request()->routeIs('home') ? 'active' : '' }}">{!! icon('home') !!}<span>Home</span></a>
    <button type="button" x-on:click="openNav">{!! icon('grid') !!}<span>Shop</span></button>
    <a href="{{ route('reels') }}" class="{{ request()->routeIs('reels') ? 'active' : '' }}">{!! icon('play') !!}<span>Reels</span></a>
    <a href="{{ route('cart') }}" x-on:click="openCart" class="{{ request()->routeIs('cart') ? 'active' : '' }}">{!! icon('bag') !!}<span>Cart</span><b class="badge {{ $cartCount ? '' : 'is-empty' }}" x-bind:class="cartBadgeClass" x-text="cartCount">{{ $cartCount }}</b></a>
    <a href="{{ $shopper ? route('account') : route('account.login') }}" class="{{ request()->routeIs('account*') ? 'active' : '' }}">{!! icon('user') !!}<span>Account</span></a>
</nav>

<div class="toast" x-bind:class="toastClass" role="status" aria-live="polite"><span x-text="toastMsg"></span></div>

<script nonce="{{ $cspNonce ?? '' }}">
    window.EE = {
        csrf: @json(csrf_token()),
        cartCount: {{ (int) $cartCount }},
        cartTotal: @json($cartTotal),
        mark: '',
        routes: {
            add: @json(route('cart.add')),
            update: @json(route('cart.update')),
            remove: @json(route('cart.remove')),
            drawer: @json(route('cart.drawer')),
            suggest: @json(route('search.suggest')),
            ids: @json(route('products.ids')),
        },
        ga: @json(\App\Http\Controllers\Admin\TrackingController::storefrontFlags()),
        flash: @json(session('success')),
        flashError: @json(session('error')),
    };
</script>
<script src="{{ asset('assets/site/ui.js') }}?v={{ filemtime(public_path('assets/site/ui.js')) }}" defer></script>
<script src="{{ asset('assets/vendor/alpine-csp.min.js') }}?v=3.17.4" defer></script>
@stack('scripts')
</body>
</html>
