{{-- Product rows built in Admin > Storefront > Home product sections, for one spot on the home page. --}}
@foreach ($homeSections->get($position, collect()) as $hs)
    <section class="section home-custom">
        <div class="wrap">
            <div class="sec-head">
                <div class="sec-head-main">
                    <h2 class="sec-title">{{ $hs->title }}</h2>
                    @if ($hs->subtitle)<p class="sec-aside">{{ $hs->subtitle }}</p>@endif
                </div>
                @if ($url = $hs->viewAllUrl())
                    <a href="{{ $url }}" class="link-arrow">{{ $hs->button_text ?: 'View All' }} {!! icon('arrow-right') !!}</a>
                @endif
            </div>
            <div class="pslider" x-data="slider" data-autoplay="{{ 4700 + $loop->index * 300 }}">
                <div class="ps-track" data-track>
                    @foreach ($hs->items as $product)
                        @include('site.partials.product-card')
                    @endforeach
                </div>
                <button type="button" class="ps-arrow prev" x-on:click="prev" aria-label="Previous products">{!! icon('chevron-left') !!}</button>
                <button type="button" class="ps-arrow next" x-on:click="next" aria-label="More products">{!! icon('chevron-right') !!}</button>
            </div>
        </div>
    </section>
@endforeach
