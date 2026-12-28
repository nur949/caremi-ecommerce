{{-- Removable tags for the filters in use. Values are read by ui.js (data-unset). --}}
@php
    $tags = [];
    $nameOf = fn ($list, $slug) => optional(collect($list)->firstWhere('slug', $slug))->name ?? $slug;
    if (request('q')) { $tags[] = ['q', 'Search: '.request('q')]; }
    if (request('category')) { $tags[] = ['category', $nameOf($facets['categories'] ?? [], request('category'))]; }
    if (request('brand')) { $tags[] = ['brand', $nameOf($facets['brands'] ?? [], request('brand'))]; }
    if (request('concern')) { $tags[] = ['concern', $nameOf($facets['concerns'] ?? [], request('concern'))]; }
    if (request('ingredient')) { $tags[] = ['ingredient', $nameOf($facets['ingredients'] ?? [], request('ingredient'))]; }
    if (($skin = request('skin')) && isset(\App\Models\Product::SKIN_TYPES[$skin])) { $tags[] = ['skin', \App\Models\Product::SKIN_TYPES[$skin].' skin']; }
    if (request('min') || request('max')) {
        $tags[] = ['min,max', money(request('min') ?: 0).' to '.(request('max') ? money(request('max')) : 'any')];
    }
    if (request()->boolean('in_stock')) { $tags[] = ['in_stock', 'In stock'] ; }
    if (request()->boolean('sale') && ! request()->routeIs('offers')) { $tags[] = ['sale', 'On offer']; }
@endphp
@if ($tags)
    <div class="active-filters">
        @foreach ($tags as [$key, $label])
            <button type="button" class="af-tag" data-unset="{{ $key }}">{{ $label }} {!! icon('x') !!}<span class="sr-only">Remove filter</span></button>
        @endforeach
        <button type="button" class="af-clear" data-unset="all">Clear all</button>
    </div>
@endif
