@extends('layouts.site')
@section('title', 'Korean skincare ingredient guide')
@section('description', 'What centella, heartleaf, rice, ginseng, snail mucin and other Korean skincare ingredients do, and which products use them.')
@section('content')
<section class="page-head">
    <div class="wrap">
        <nav class="crumbs" aria-label="Breadcrumb"><a href="{{ route('home') }}">Home</a><span aria-current="page">Ingredients</span></nav>
        <h1>Find by ingredient</h1>
        <p class="list-intro">The ingredients Korean skincare is known for, what they are good at, and the products built around them.</p>
    </div>
</section>
<section class="section-sm">
    <div class="wrap ing-index">
        @foreach ($ingredients as $i)
            <a href="{{ route('ingredient', $i->slug) }}" class="ing-card">
                @if ($i->image)<span class="ing-card-img"><img src="{{ media($i->image) }}" alt="" loading="lazy" width="400" height="300"></span>@endif
                <span class="ing-card-body">
                    <strong>{{ $i->name }}</strong>
                    <span>{{ $i->tagline }}</span>
                    @if ($i->good_for)<span class="muted small">Good for: {{ $i->good_for }}</span>@endif
                </span>
            </a>
        @endforeach
    </div>
</section>
@endsection
