@php
    /** @var \App\Models\Reel $reel */
    $p = $reel->product;
    $isYt = $reel->isYouTube();
    $posterUrl = $reel->poster_url ?: ($reel->poster ? media($reel->poster) : ($p && $p->image ? media($p->image) : ''));
@endphp
<article class="reel" x-data="reel" data-play="{{ route('reels.play', $reel) }}">
    <div class="reel-media" x-bind:class="stateClass">
        @if ($isYt)
            <iframe src="{{ $reel->youtube_embed_url }}" style="width:100%;height:100%;min-height:480px;border:0;aspect-ratio:9/16;" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>
        @else
            <video src="{{ media($reel->video) }}" @if ($posterUrl) poster="{{ $posterUrl }}" @endif preload="metadata" playsinline muted width="540" height="960" aria-label="{{ $reel->caption ?: $reel->title }}"></video>
            <button type="button" class="reel-play" x-on:click="toggle" x-bind:aria-label="playLabel" aria-label="Play video">
                {!! icon('play', 'icon i-play') !!}{!! icon('pause', 'icon i-pause') !!}{!! icon('replay', 'icon i-replay') !!}
            </button>
            <div class="reel-ctrls">
                <button type="button" x-on:click="mute" x-bind:aria-label="muteLabel" aria-label="Turn sound on">{!! icon('volume-x', 'icon i-muted') !!}{!! icon('volume', 'icon i-sound') !!}</button>
                <button type="button" x-on:click="full" aria-label="Full screen">{!! icon('maximize') !!}</button>
            </div>
        @endif
        <span class="reel-tag">{{ $reel->tag_label }}</span>
        <p class="reel-title">{{ $reel->title }}</p>
    </div>
    @if ($p)
        <a href="{{ route('product', $p->slug) }}" class="reel-product">
            @if ($p->image)<img src="{{ media($p->image) }}" alt="" loading="lazy" width="48" height="48">@endif
            <span class="rp-info">
                <span class="rp-brand">{{ $p->brand }}</span>
                <span class="rp-name">{{ $p->name }}</span>
                <span class="rp-price">{{ money($p->final_price) }}@if ($p->on_sale) <del>{{ money($p->price) }}</del>@endif</span>
            </span>
            <span class="rp-shop">Shop {!! icon('arrow-right') !!}</span>
        </a>
    @endif
</article>
