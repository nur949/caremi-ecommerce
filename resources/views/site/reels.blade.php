@extends('layouts.site')
@section('title', 'Beauty Reels')
@section('description', 'Short skincare videos from Skin Rosy: routines, textures and product demos you can shop in one tap.')
@section('body_class', 'page-reels')
@section('content')
<section class="page-head">
    <div class="wrap">
        <nav class="crumbs" aria-label="Breadcrumb"><a href="{{ route('home') }}">Home</a><span aria-current="page">Beauty Reels</span></nav>
        <h1>Skin Rosy Beauty Reels</h1>
        <p class="list-intro">See it. Love it. Shop it. Tap a video to play, and tap the product under it to shop.</p>
        @if (count($tags) > 1)
            <nav class="tabs tabs-link" aria-label="Filter reels">
                <a href="{{ route('reels') }}" class="tab {{ ! $tag ? 'active' : '' }}">All</a>
                @foreach ($tags as $key => $label)
                    <a href="{{ route('reels', ['tag' => $key]) }}" class="tab {{ $tag === $key ? 'active' : '' }}">{{ $label }}</a>
                @endforeach
            </nav>
        @endif
    </div>
</section>
<section class="section-sm">
    <div class="wrap">
        @if ($reels->isEmpty())
            <div class="empty-note">{!! icon('play') !!}<p>No reels in this category yet.</p></div>
        @else
            <div class="reel-grid">
                @foreach ($reels as $reel)
                    @include('site.partials.reel-card')
                @endforeach
            </div>
        @endif
    </div>
</section>
@endsection
