@php
    /** @var \App\Models\Product $product */
    $rank = $rank ?? null;
    $url = route('product', $product->slug);
    $variants = $product->variant_options;
    $firstVariant = $variants[0]['label'] ?? null;
    $size = $firstVariant ?: $product->unit;
    // The brand has its own line, so a name that starts with it ("Anua Heartleaf ...") drops the repeat.
    $displayName = $product->brand && stripos($product->name, $product->brand.' ') === 0
        ? ltrim(substr($product->name, strlen($product->brand)), ' -')
        : $product->name;
    $low = $product->in_stock && $product->stock <= (int) setting('low_stock_threshold', 5);
    // One corner badge, as in the design: bestseller, then new, then the sale percentage.
    $badge = match (true) {
        ! $product->in_stock, $rank !== null => null,
        (bool) $product->is_bestseller => ['Bestseller', 'flag-best'],
        (bool) $product->is_new => ['New', 'flag-new'],
        $product->on_sale => ['-'.$product->discount_percent.'%', 'flag-sale'],
        default => null,
    };
    $cartRaw = \App\Support\Cart::raw();
    $cartKey = \App\Support\Cart::key($product->id, null, $firstVariant);
    $inCart = (int) ($cartRaw[$cartKey] ?? 0);
@endphp
<article class="pcard" data-id="{{ $product->id }}">
    <div class="pcard-media">
        <a href="{{ $url }}" tabindex="-1" aria-hidden="true">
            @if ($product->image)
                <img src="{{ media($product->image) }}" alt="" loading="lazy" width="400" height="400" class="pcard-img">
            @endif
            @if ($product->hover_image)
                <img src="{{ media($product->hover_image) }}" alt="" loading="lazy" width="400" height="400" class="pcard-img-alt">
            @endif
        </a>
        @if ($badge)<span class="flag {{ $badge[1] }}">{{ $badge[0] }}</span>@endif
        @if ($rank)
            <span class="rank {{ $rank === 1 ? 'rank-1' : '' }}" aria-label="Number {{ $rank }} bestseller">{{ $rank }}</span>
        @endif
        <button type="button" class="pcard-wish" data-wish="{{ $product->id }}" aria-label="Save {{ $product->name }} to wishlist" aria-pressed="false">{!! icon('heart') !!}</button>
        @unless ($product->in_stock)<span class="pcard-out">Out of stock</span>@endunless
    </div>

    <div class="pcard-body">
        @if ($product->brand)<p class="pcard-brand">{{ $product->brand }}</p>@endif
        <h3 class="pcard-name"><a href="{{ $url }}">{{ $displayName }}@if ($size) <span data-v-unit>{{ $size }}</span>@endif</a></h3>
        @if ($product->reviews_count > 0)
            <p class="pcard-rating">{!! icon('star', 'icon star-fill') !!} <b>{{ number_format($product->rating_avg, 1) }}</b> <span>({{ number_format($product->reviews_count) }} {{ \Illuminate\Support\Str::plural('review', $product->reviews_count) }})</span></p>
        @elseif ($low)
            <p class="pcard-low">Only {{ $product->stock }} left</p>
        @endif
        <div class="pcard-price">
            <strong data-v-price>{{ money($product->final_price) }}</strong>
            <del data-v-del @unless ($product->on_sale) style="display:none" @endunless>{{ $product->on_sale ? money($product->price) : '' }}</del>
            @if ($product->on_sale && ($badge[1] ?? null) !== 'flag-sale')<span class="pcard-pct">-{{ $product->discount_percent }}%</span>@endif
        </div>

        <div class="pcard-cta">
            @if (! $product->in_stock)
                <a href="{{ $url }}" class="btn btn-quiet btn-block btn-sm">Notify me</a>
            @elseif (count($variants) > 1)
                <a href="{{ $url }}" class="btn btn-block btn-sm">{!! icon('cart') !!} Choose Size</a>
            @else
                <div class="pcard-cart" x-data="cardCart" data-key="{{ $cartKey }}" data-id="{{ $product->id }}" data-variant="{{ $firstVariant }}" data-qty="{{ $inCart }}" data-max="{{ min($product->stock, 20) }}">
                    <button type="button" class="btn btn-block btn-sm" x-show="isZero" x-on:click="add" x-bind:class="busyClass" @if ($inCart) style="display:none" @endif>{!! icon('cart') !!} Add to Cart</button>
                    <div class="stepper" x-show="hasQty" x-bind:class="busyClass" @unless ($inCart) style="display:none" @endunless>
                        <button type="button" x-on:click="dec" aria-label="One less">{!! icon('minus') !!}</button>
                        <b x-text="qty">{{ $inCart }}</b>
                        <button type="button" x-on:click="inc" x-bind:disabled="atMax" aria-label="One more">{!! icon('plus') !!}</button>
                    </div>
                </div>
            @endif
        </div>
    </div>
</article>
