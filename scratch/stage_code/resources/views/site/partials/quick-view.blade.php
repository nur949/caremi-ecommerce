@php $images = $product->all_images; @endphp
<div class="qv" x-data="productForm" data-max="{{ min($product->stock, 20) }}">
    <div class="qv-media" x-data="gallery">
        <div class="qv-main">
            @if ($images)<img src="{{ media($images[0]) }}" alt="{{ $product->name }}" data-main-img width="600" height="600">@endif
        </div>
        @if (count($images) > 1)
            <div class="qv-thumbs">
                @foreach ($images as $img)
                    <button type="button" class="{{ $loop->first ? 'active' : '' }}" data-thumb data-src="{{ media($img) }}" x-on:click="pick" aria-label="Image {{ $loop->iteration }}">
                        <img src="{{ media($img) }}" alt="" loading="lazy" width="64" height="64">
                    </button>
                @endforeach
            </div>
        @endif
    </div>
    <div class="qv-info">
        @if ($product->brandModel)<a href="{{ route('brand', $product->brandModel->slug) }}" class="pdp-brand">{{ $product->brandModel->name }}</a>@endif
        <h2 class="qv-name">{{ $product->name }}</h2>
        @if ($product->unit)<p class="pdp-size">{{ $product->unit }}</p>@endif
        @include('site.partials.price-block')
        @if ($product->short_description)<p class="pdp-short">{{ \Illuminate\Support\Str::limit($product->short_description, 160) }}</p>@endif
        @include('site.partials.buy-form', ['prefix' => 'qv'.$product->id])
        <a href="{{ route('product', $product->slug) }}" class="link-arrow">Full details {!! icon('arrow-right') !!}</a>
    </div>
</div>
