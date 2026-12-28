@php
    $light = $light ?? false;
    $logoSrc = brand_logo($light) ?: ($light ? asset('assets/branding/skinrosy-logo-horizontal-white.svg') : asset('assets/branding/skinrosy-logo-horizontal.svg'));
@endphp
@if ($logoSrc)
    <img src="{{ $logoSrc }}" alt="{{ setting('site_name', 'Skin Rosy') }}" class="logo-img" width="188" height="38">
@else
    <span class="wordmark">
        <span class="wm-name">Skin<span class="wm-mi">Rosy</span></span>
        <span class="wm-tag">{{ setting('site_tagline', 'Korean Skincare Destination') }}</span>
    </span>
@endif
