@extends('layouts.site')
@section('title', 'Routine builder')
@section('description', 'Build a simple five-step Korean skincare routine for your skin type and main concern.')
@if (request()->query()) @section('robots', 'noindex, follow') @endif
@section('content')
<section class="page-head">
    <div class="wrap">
        <nav class="crumbs" aria-label="Breadcrumb"><a href="{{ route('home') }}">Home</a><span aria-current="page">Routine builder</span></nav>
        <h1>Build your Korean skincare routine</h1>
        <p class="list-intro">Choose your skin type and main concern. We suggest products for each of the five steps. Swap any of them.</p>
    </div>
</section>

<section class="section-sm">
    <div class="wrap">
        <form class="routine-form" method="GET" action="{{ route('routine') }}">
            <fieldset>
                <legend>Your skin type</legend>
                <div class="seg">
                    @foreach ($skinTypes as $key => $label)
                        @continue($key === 'all')
                        <label><input type="radio" name="skin" value="{{ $key }}" @checked($skin === $key)><span>{{ $label }}</span></label>
                    @endforeach
                </div>
            </fieldset>
            <fieldset>
                <legend>Your main concern</legend>
                <div class="seg">
                    @foreach ($concerns as $c)
                        <label><input type="radio" name="concern" value="{{ $c->slug }}" @checked($concern?->id === $c->id)><span>{{ $c->name }}</span></label>
                    @endforeach
                </div>
            </fieldset>
            <div class="routine-actions">
                <button class="btn btn-lg">Show my routine {!! icon('arrow-right') !!}</button>
                @if ($skin || $concern)<a href="{{ route('routine') }}" class="link-btn">Start again</a>@endif
            </div>
        </form>

        <ol class="routine-list">
            @foreach ($steps as $s)
                <li class="routine-row">
                    <div class="routine-head">
                        <span class="routine-num">{{ $s['n'] }}</span>
                        <div>
                            <h2>{{ $s['step'] }} <span>{{ $s['category']->name }}</span></h2>
                            <p>{{ $s['text'] }}</p>
                            <a href="{{ route('collection', $s['category']->slug) }}" class="link-arrow">See all {{ strtolower($s['category']->name) }} {!! icon('arrow-right') !!}</a>
                        </div>
                    </div>
                    <div class="routine-picks">
                        @forelse ($s['options'] as $product)
                            @include('site.partials.product-card')
                        @empty
                            <p class="muted">Nothing matches this skin type yet. <a href="{{ route('collection', $s['category']->slug) }}">Browse the category</a>.</p>
                        @endforelse
                    </div>
                </li>
            @endforeach
        </ol>
        <p class="muted small routine-note">Suggestions are general product discovery based on product labels, not a skin diagnosis. Patch test new products and introduce them one at a time.</p>
    </div>
</section>
@endsection
