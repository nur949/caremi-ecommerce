@php
    /** @var \App\Models\Reel $reel */
    $p = $reel->product;
    if (! $p) return;
    $url = route('product', $p->slug);
    $variants = $p->variant_options;
    $isYt = $reel->isYouTube();
    $posterUrl = $reel->poster_url ?: ($reel->poster ? media($reel->poster) : ($p->image ? media($p->image) : ''));
@endphp
{{-- Tall clip that plays muted while on screen; the clip or the name opens the reel popup, the button adds to the cart. --}}
<article class="hreel" x-data="reelPreview">
    <a href="{{ $url }}" class="hreel-media" data-quick="{{ route('reels.quick', $reel) }}" aria-label="Watch {{ $reel->title }}">
        @if ($isYt)
            <img src="{{ $posterUrl }}" alt="{{ $reel->title }}" loading="lazy" width="540" height="960" style="width:100%;height:100%;object-fit:cover;">
        @else
            <video src="{{ media($reel->video) }}" @if ($posterUrl) poster="{{ $posterUrl }}" @endif preload="metadata" playsinline muted loop autoplay disablepictureinpicture width="540" height="960"></video>
        @endif
        <span class="hreel-play">{!! icon('play') !!}</span>
    </a>
    <a href="{{ $url }}" class="hreel-thumb" data-quick="{{ route('reels.quick', $reel) }}" tabindex="-1" aria-hidden="true">@if ($p->image)<img src="{{ media($p->image) }}" alt="" loading="lazy" width="96" height="96">@endif</a>
    <div class="hreel-body">
        <a href="{{ $url }}" class="hreel-name" data-quick="{{ route('reels.quick', $reel) }}">{{ $p->brand && ! str_starts_with($p->name, $p->brand) ? $p->brand.' ' : '' }}{{ $p->name }}</a>
        <p class="hreel-price">{{ money($p->final_price) }}@if ($p->on_sale) <del>{{ money($p->price) }}</del>@endif</p>
    </div>
    @if (! $p->in_stock)
        <a href="{{ $url }}" class="hreel-btn is-muted">Out of stock</a>
    @elseif (count($variants) > 1)
        <a href="{{ $url }}" class="hreel-btn">Choose size</a>
    @else
        <form method="POST" action="{{ route('cart.add') }}" data-add-to-cart data-quiet>
            @csrf
            <input type="hidden" name="product_id" value="{{ $p->id }}">
            @if ($variants)<input type="hidden" name="variant" value="{{ $variants[0]['label'] }}">@endif
            <button type="submit" class="hreel-btn">Add to cart</button>
        </form>
    @endif
</article>
