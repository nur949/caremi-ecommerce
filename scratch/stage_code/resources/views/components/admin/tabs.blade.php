{{-- Segmented tab bar from the design. Each tab is a link: $tabs = [key => [label, icon, url]]. --}}
@props(['tabs', 'active'])
<nav class="atabs" aria-label="Sections">
    @foreach ($tabs as $key => [$label, $icon, $url])
        <a href="{{ $url }}" class="atab {{ $key === $active ? 'is-active' : '' }}" @if ($key === $active) aria-current="page" @endif>{!! icon($icon) !!}<span>{{ $label }}</span></a>
    @endforeach
</nav>
