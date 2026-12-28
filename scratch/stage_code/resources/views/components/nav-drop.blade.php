{{-- One header dropdown: a plain list of links. $links is [[url, label], ...]. --}}
@props(['label', 'url', 'links', 'active' => false])
@if (count($links))
    <li class="nav-item has-drop">
        <a href="{{ $url }}" class="nav-link {{ $active ? 'active' : '' }}">{{ $label }} {!! icon('chevron-down', 'icon nav-chev') !!}</a>
        <div class="drop">
            @foreach ($links as [$href, $text])
                <a href="{{ $href }}">{{ $text }}</a>
            @endforeach
        </div>
    </li>
@endif
