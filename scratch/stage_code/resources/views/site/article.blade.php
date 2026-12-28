@extends('layouts.site')
@section('title', $article->meta_title ?: $article->title)
@section('description', $article->meta_description ?: $article->excerpt)
@section('og_image', media($article->image))
@section('og_type', 'article')
@push('head')
    <script type="application/ld+json" nonce="{{ $cspNonce ?? '' }}">{!! json_encode(array_filter([
        '@context' => 'https://schema.org',
        '@type' => 'Article',
        'headline' => $article->title,
        'description' => $article->excerpt,
        'image' => media($article->image),
        'datePublished' => $article->published_at?->toIso8601String(),
        'dateModified' => $article->updated_at?->toIso8601String(),
        'author' => ['@type' => 'Organization', 'name' => $article->author ?: setting('site_name', 'Skin Rosy')],
        'publisher' => ['@type' => 'Organization', 'name' => setting('site_name', 'Skin Rosy')],
        'mainEntityOfPage' => $article->url,
    ]), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@endpush
@section('content')
<article class="article">
    <header class="wrap article-head">
        <nav class="crumbs" aria-label="Breadcrumb"><a href="{{ route('home') }}">Home</a><a href="{{ route('journal') }}">Beauty Journal</a><span aria-current="page">{{ $article->category_label }}</span></nav>
        <a href="{{ route('journal', ['category' => $article->category]) }}" class="post-cat">{{ $article->category_label }}</a>
        <h1>{{ $article->title }}</h1>
        @if ($article->excerpt)<p class="article-lead">{{ $article->excerpt }}</p>@endif
        <p class="post-meta">{{ $article->author ?: 'Skin Rosy Team' }} &middot; {{ $article->published_at?->timezone('Asia/Dhaka')->format('d M Y') }} &middot; {{ $article->read_minutes }} min read</p>
    </header>
    @if ($article->image)
        <figure class="wrap article-cover"><img src="{{ media($article->image) }}" alt="" width="1400" height="788"></figure>
    @endif
    <div class="wrap article-body">
        <div class="prose">{!! $article->body !!}</div>
        <p class="article-note">General skincare information, not medical advice. For persistent skin problems, see a dermatologist.</p>
    </div>
</article>

@if ($article->products->isNotEmpty())
    <section class="section section-tint">
        <div class="wrap">
            <div class="sec-head"><h2 class="sec-title">Shop this article</h2></div>
            @include('site.partials.product-slider', ['products' => $article->products])
        </div>
    </section>
@endif

@if ($more->isNotEmpty())
    <section class="section">
        <div class="wrap">
            <div class="sec-head">
                <h2 class="sec-title">Keep reading</h2>
                <a href="{{ route('journal') }}" class="link-arrow">All articles {!! icon('arrow-right') !!}</a>
            </div>
            <div class="post-grid">
                @foreach ($more as $a)
                    <a href="{{ $a->url }}" class="post-card">
                        <span class="post-img">@if ($a->image)<img src="{{ media($a->image) }}" alt="" loading="lazy" width="480" height="320">@endif</span>
                        <span class="post-cat">{{ $a->category_label }}</span>
                        <strong>{{ $a->title }}</strong>
                        <span class="post-meta">{{ $a->read_minutes }} min read</span>
                    </a>
                @endforeach
            </div>
        </div>
    </section>
@endif
@endsection
