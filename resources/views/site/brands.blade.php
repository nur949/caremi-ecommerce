@extends('layouts.site')
@section('title', 'Korean skincare brands')
@section('description', 'Every Korean skincare brand stocked at CareMi, from Anua and COSRX to Beauty of Joseon and SKIN1004.')
@section('content')
<section class="page-head">
    <div class="wrap">
        <nav class="crumbs" aria-label="Breadcrumb"><a href="{{ route('home') }}">Home</a><span aria-current="page">Brands</span></nav>
        <h1>Brands A to Z</h1>
        <p class="list-intro">{{ $count }} Korean brands, each bought from the brand or its authorised distributors.</p>
        <nav class="az" aria-label="Jump to letter">
            @foreach ($groups->keys() as $letter)<a href="#letter-{{ $letter === '#' ? 'num' : $letter }}">{{ $letter }}</a>@endforeach
        </nav>
    </div>
</section>
<section class="section-sm">
    <div class="wrap">
        @foreach ($groups as $letter => $brands)
            <div class="az-group" id="letter-{{ $letter === '#' ? 'num' : $letter }}">
                <h2 class="az-letter">{{ $letter }}</h2>
                <div class="az-list">
                    @foreach ($brands as $b)
                        <a href="{{ route('brand', $b->slug) }}" class="az-brand {{ $b->logo ? 'has-logo' : '' }}">
                            @if ($b->logo)<span class="az-logo"><img src="{{ media($b->logo) }}" alt="" loading="lazy" width="140" height="70"></span>@endif
                            <strong>{{ $b->name }}</strong>
                            <span>{{ $b->tagline }}</span>
                            <span class="muted small">{{ $b->products_count }} {{ \Illuminate\Support\Str::plural('product', $b->products_count) }}</span>
                        </a>
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>
</section>
@endsection
