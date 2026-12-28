@php
    /** @var \App\Models\Reel $reel @var \App\Models\Product $product */
    $images = $product->all_images;
@endphp
{{-- Reel popup: the clip on the left, the product on the right, add to cart without leaving the page. --}}
<div class="rq" x-data="reelQuick" data-play="{{ route('reels.play', $reel) }}">
    <div class="rq-video" style="position: relative; overflow: hidden; background: #000;">
        @if ($reel->isYouTube())
            <iframe src="{{ $reel->youtube_embed_url }}" style="width:100%; height:100%; min-height:480px; border:0; aspect-ratio: 9/16;" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>
            <p class="rq-caption">{{ $reel->title }}</p>
        @else
            <video src="{{ media($reel->video) }}" @if ($reel->poster) poster="{{ media($reel->poster) }}" @endif autoplay playsinline muted loop disablepictureinpicture width="540" height="960" aria-label="{{ $reel->caption ?: $reel->title }}"></video>
            <button type="button" class="rq-sound" x-on:click="toggleSound" x-bind:aria-label="soundLabel" aria-label="Turn sound on">
                <span class="rq-hint" x-show="muted">Tap to unmute</span>
                <span class="rq-ico" x-bind:class="soundClass">{!! icon('volume-x', 'icon i-muted') !!}{!! icon('volume', 'icon i-sound') !!}</span>
            </button>
            <p class="rq-caption">{{ $reel->title }}</p>
        @endif
    </div>

    <div class="rq-info" x-data="productForm" data-max="{{ max(min($product->stock, 20), 1) }}">
        @if ($images)
            <div class="rq-gallery" x-data="slider">
                <div class="rq-track" data-track>
                    @foreach ($images as $img)
                        <img src="{{ media($img) }}" alt="{{ $loop->first ? $product->name : '' }}" width="420" height="420" @unless ($loop->first) loading="lazy" @endunless>
                    @endforeach
                </div>
                @if (count($images) > 1)<span class="rq-bar" aria-hidden="true"><i x-bind:style="barStyle"></i></span>@endif
            </div>
        @endif

        <div class="rq-body">
            @if ($product->brandModel)<a href="{{ route('brand', $product->brandModel->slug) }}" class="pdp-brand">{{ $product->brandModel->name }}</a>@endif
            <h2 class="rq-name">{{ $product->name }}</h2>
            @if ($product->unit)<p class="pdp-size">{{ $product->unit }}</p>@endif
            @include('site.partials.price-block')
            @include('site.partials.buy-form', ['prefix' => 'rq'.$reel->id])
            <a href="{{ route('product', $product->slug) }}" class="btn btn-quiet btn-block rq-more">{!! icon('file-text') !!} More info</a>

            @if ($product->description || $product->short_description)
                <details class="rq-desc" open>
                    <summary>Description {!! icon('chevron-down') !!}</summary>
                    <div class="prose">
                        @if ($product->description){!! $product->description !!}@else<p>{{ $product->short_description }}</p>@endif
                    </div>
                </details>
            @endif
        </div>
    </div>
</div>
