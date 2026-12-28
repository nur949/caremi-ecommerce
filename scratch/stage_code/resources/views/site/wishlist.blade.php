@extends('layouts.site')
@section('title', 'Wishlist')
@section('robots', 'noindex, follow')
@section('content')
<section class="page-head">
    <div class="wrap">
        <nav class="crumbs" aria-label="Breadcrumb"><a href="{{ route('home') }}">Home</a><span aria-current="page">Wishlist</span></nav>
        <h1>Your wishlist</h1>
        <p class="list-intro">Saved on this device. Tap the heart on any product to add or remove it.</p>
    </div>
</section>
<section class="section-sm" x-data="productList" data-source="wishlist">
    <div class="wrap">
        <div class="product-grid" data-list-grid x-show="showList"></div>
        <div class="empty-note" x-show="showEmpty" style="display:none">
            {!! icon('heart') !!}
            <p>Nothing saved yet.</p>
            <a href="{{ route('shop', ['sort' => 'popular']) }}" class="btn">Browse bestsellers</a>
        </div>
    </div>
</section>
@endsection
