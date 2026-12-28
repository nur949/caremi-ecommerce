@extends('layouts.site')
@section('title', $category ? \App\Models\Article::CATEGORIES[$category].' | Beauty Journal' : 'Beauty Journal')
@section('description', 'Korean skincare routines, ingredient guides and honest product notes from the Skin Rosy team.')
@if ($search !== '') @section('robots', 'noindex, follow') @endif
@section('content')
<section class="page-head">
    <div class="wrap">
        <nav class="crumbs" aria-label="Breadcrumb"><a href="{{ route('home') }}">Home</a><span aria-current="page">Beauty Journal</span></nav>
        <h1>Skin Rosy Beauty Journal</h1>
        <p class="list-intro">Your guide to Korean skincare: routines, ingredients and the products worth knowing.</p>
    </div>
</section>

<section class="section-sm">
    <div class="wrap journal-layout">
        <div class="journal-main">
            @if ($featured)
                <a href="{{ $featured->url }}" class="post-featured">
                    <span class="pf-img">@if ($featured->image)<img src="{{ media($featured->image) }}" alt="" width="800" height="533">@endif</span>
                    <span class="pf-body">
                        <span class="post-cat">{{ $featured->category_label }}</span>
                        <strong>{{ $featured->title }}</strong>
                        <span class="pf-excerpt">{{ $featured->excerpt }}</span>
                        <span class="post-meta">{{ $featured->published_at?->timezone('Asia/Dhaka')->format('d M Y') }} &middot; {{ $featured->read_minutes }} min read</span>
                        <span class="link-arrow">Read article {!! icon('arrow-right') !!}</span>
                    </span>
                </a>
            @endif

            @if ($category || $search !== '')
                <p class="journal-filter">
                    {{ $articles->total() }} {{ \Illuminate\Support\Str::plural('article', $articles->total()) }}
                    @if ($category) in <strong>{{ \App\Models\Article::CATEGORIES[$category] }}</strong>@endif
                    @if ($search !== '') for <strong>"{{ $search }}"</strong>@endif
                    <a href="{{ route('journal') }}" class="link-btn">Clear</a>
                </p>
            @endif

            <div class="post-grid">
                @forelse ($articles as $a)
                    <a href="{{ $a->url }}" class="post-card">
                        <span class="post-img">@if ($a->image)<img src="{{ media($a->image) }}" alt="" loading="lazy" width="480" height="320">@endif</span>
                        <span class="post-cat">{{ $a->category_label }}</span>
                        <strong>{{ $a->title }}</strong>
                        <span class="post-meta">{{ $a->published_at?->timezone('Asia/Dhaka')->format('d M Y') }} &middot; {{ $a->read_minutes }} min read</span>
                    </a>
                @empty
                    <div class="empty-note">{!! icon('book') !!}<p>No articles here yet.</p></div>
                @endforelse
            </div>
            {{ $articles->links('site.partials.pagination') }}
        </div>

        <aside class="journal-side">
            <form class="side-search" action="{{ route('journal') }}" method="GET" role="search">
                <label for="j-search" class="sr-only">Search articles</label>
                <input id="j-search" class="input" type="search" name="q" value="{{ $search }}" placeholder="Search articles">
                <button class="icon-btn" aria-label="Search">{!! icon('search') !!}</button>
            </form>
            <div class="side-box">
                <h2>Categories</h2>
                <ul class="side-list">
                    @foreach (\App\Models\Article::CATEGORIES as $key => $label)
                        @if ($counts[$key] ?? 0)
                            <li><a href="{{ route('journal', ['category' => $key]) }}" class="{{ $category === $key ? 'active' : '' }}">{{ $label }}<span>{{ $counts[$key] }}</span></a></li>
                        @endif
                    @endforeach
                </ul>
            </div>
            @if ($popular->isNotEmpty())
                <div class="side-box">
                    <h2>Most read</h2>
                    @foreach ($popular as $p)
                        <a href="{{ $p->url }}" class="side-post">
                            @if ($p->image)<img src="{{ media($p->image) }}" alt="" loading="lazy" width="72" height="56">@endif
                            <span>{{ $p->title }}</span>
                        </a>
                    @endforeach
                </div>
            @endif
        </aside>
    </div>
</section>
@endsection
