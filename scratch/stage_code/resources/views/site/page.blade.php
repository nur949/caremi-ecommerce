@extends('layouts.site')
@section('title', $page->meta_title ?: $page->title)
@section('description', $page->meta_description ?: $page->subtitle)
@section('og_image', media($page->image))
@section('body_class', 'page-doc')

@section('content')
<section class="page-head {{ $page->image ? 'has-img' : '' }}">
    <div class="wrap page-head-in">
        <div>
            <nav class="crumbs" aria-label="Breadcrumb"><a href="{{ route('home') }}">Home</a><span aria-current="page">{{ $page->title }}</span></nav>
            <h1>{{ $page->title }}</h1>
            @if ($page->subtitle)<p class="list-intro">{{ $page->subtitle }}</p>@endif
        </div>
        @if ($page->image)<div class="page-head-img"><img src="{{ media($page->image) }}" alt="" width="640" height="420"></div>@endif
    </div>
</section>

<section class="section">
    <div class="wrap doc">
        {{-- A paragraph that is only bold text is a title line, so it gets the heading style. --}}
        <div class="prose">{!! preg_replace('#<p>\s*<strong>([^<]*)</strong>\s*</p>#u', '<p class="doc-title">$1</p>', $page->content) !!}</div>
        @if (in_array($page->slug, ['about-us', 'authenticity', 'why-caremi', 'why-skin-rosy'], true))
            <p class="doc-cta"><a href="{{ route('shop', ['sort' => 'popular']) }}" class="btn">Shop bestsellers {!! icon('arrow-right') !!}</a></p>
        @endif
    </div>
</section>
@endsection
