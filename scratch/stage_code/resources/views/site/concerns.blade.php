@extends('layouts.site')
@section('title', 'Shop by skin concern')
@section('description', 'Find Korean skincare for acne, dryness, dark spots, sensitive skin, oily skin and sun protection.')
@section('content')
<section class="page-head">
    <div class="wrap">
        <nav class="crumbs" aria-label="Breadcrumb"><a href="{{ route('home') }}">Home</a><span aria-current="page">Skin concerns</span></nav>
        <h1>Shop by skin concern</h1>
        <p class="list-intro">Pick what bothers your skin most. Each page has plain advice and the products that fit. This is general guidance, not a diagnosis.</p>
    </div>
</section>
<section class="section-sm">
    <div class="wrap concern-index">
        @foreach ($concerns as $c)
            <a href="{{ route('concern', $c->slug) }}" class="concern-card">
                <span class="concern-img">@if ($c->image)<img src="{{ media($c->image) }}" alt="" loading="lazy" width="400" height="400">@endif</span>
                <span class="concern-body">
                    <strong>{!! icon($c->icon ?: 'target') !!} {{ $c->name }}</strong>
                    <span>{{ $c->tagline }}</span>
                    <span class="muted small">{{ $c->products_count }} {{ \Illuminate\Support\Str::plural('product', $c->products_count) }}</span>
                </span>
            </a>
        @endforeach
    </div>
</section>
@endsection
