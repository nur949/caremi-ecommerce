{{-- Admin page heading from the design: breadcrumb, big outline icon, title, one-line description, actions on the right. --}}
@props(['title', 'sub' => null, 'icon' => 'grid', 'crumbs' => []])
<div class="ahead">
    @if ($crumbs)
        <nav class="acrumbs" aria-label="Breadcrumb">
            <a href="{{ route('admin.dashboard') }}" aria-label="Dashboard">{!! icon('home') !!}</a>
            @foreach ($crumbs as $label => $url)
                <span aria-hidden="true">&rsaquo;</span>
                @if (is_string($url))<a href="{{ $url }}">{{ $label }}</a>@else<span aria-current="page">{{ is_int($label) ? $url : $label }}</span>@endif
            @endforeach
        </nav>
    @endif
    <div class="ahead-row">
        <span class="ahead-ico">{!! icon($icon) !!}</span>
        <div class="ahead-text">
            <h1 class="ahead-title">{{ $title }}</h1>
            @if ($sub)<p class="ahead-sub">{{ $sub }}</p>@endif
        </div>
        @if (trim($slot) !== '')<div class="ahead-actions">{{ $slot }}</div>@endif
    </div>
</div>
