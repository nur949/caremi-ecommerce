@extends('admin.layout')
@section('title', 'Website Customization')

@php
  use App\Http\Controllers\Admin\AppearanceController as A;
  $val = fn ($key) => old($key, setting($key, A::COLORS[$key][2] ?? null));
@endphp

@section('content')
<form method="POST" action="{{ route('admin.appearance.update') }}" id="look-form">
  @csrf @method('PUT')
  <x-admin.head title="Website Customization" sub="Change your website colours, fonts and style. The preview updates as you edit." icon="palette" :crumbs="['Settings' => route('admin.settings'), 'Appearance & Customization' => null]">
    <div class="seg seg-sm" role="group" aria-label="Preview size">
      <button type="button" class="seg-btn is-on" data-pv="100%" title="Desktop">{!! icon('monitor') !!}</button>
      <button type="button" class="seg-btn" data-pv="768px" title="Tablet">Tablet</button>
      <button type="button" class="seg-btn" data-pv="390px" title="Mobile">Mobile</button>
    </div>
    <button type="submit" form="reset-form" class="btn btn-outline-secondary" onclick="return confirm('Go back to the original CareMi colours and fonts?')">{!! icon('refresh') !!} Reset</button>
    <button class="btn btn-primary">{!! icon('check') !!} Save Changes</button>
  </x-admin.head>

  <div class="agrid agrid-look">
    <div class="seo-side">
      <section class="dcard">
        <h2 class="dcard-title with-ico">{!! icon('palette') !!} Color Theme</h2>
        <div class="color-cols">
          <div class="color-fields">
            @foreach (A::COLORS as $key => [$label, $var])
              <label class="color-row">
                <span>{{ $label }}</span>
                <span class="color-input"><input type="color" value="{{ $val($key) }}" data-color-pick="{{ $key }}" aria-label="{{ $label }}"><input type="text" class="form-control" name="{{ $key }}" value="{{ $val($key) }}" maxlength="7" pattern="#[0-9A-Fa-f]{6}" data-color-text="{{ $key }}" data-var="{{ $var }}"></span>
              </label>
            @endforeach
          </div>
          <div>
            <div class="form-label">Theme Presets</div>
            <ul class="presets">
              @foreach (A::PRESETS as $name => $c)
                <li><button type="button" class="preset" data-preset="{{ json_encode(array_combine(array_keys(A::COLORS), $c)) }}">
                  <span class="sw">@foreach (array_slice($c, 0, 4) as $hex)<i style="background: {{ $hex }}"></i>@endforeach</span>{{ $name }}
                </button></li>
              @endforeach
            </ul>
          </div>
        </div>
      </section>

      <section class="dcard">
        <h2 class="dcard-title with-ico">{!! icon('file-text') !!} Typography &amp; Style</h2>
        <div class="row g-3">
          <div class="col-sm-6"><label class="form-label" for="f-body">Body Font</label><select id="f-body" name="theme_font" class="form-select" data-font="--sans">@foreach (A::FONTS as $f)<option @selected(old('theme_font', setting('theme_font', 'Inter')) === $f)>{{ $f }}</option>@endforeach</select></div>
          <div class="col-sm-6"><label class="form-label" for="f-head">Heading Font</label><select id="f-head" name="theme_heading_font" class="form-select" data-font="--serif">@foreach (A::FONTS as $f)<option @selected(old('theme_heading_font', setting('theme_heading_font', 'Plus Jakarta Sans')) === $f)>{{ $f }}</option>@endforeach</select></div>
          <div class="col-sm-6"><label class="form-label" for="f-weight">Heading Style</label><select id="f-weight" name="theme_heading_weight" class="form-select">@foreach (A::WEIGHTS as $k => $l)<option value="{{ $k }}" @selected(old('theme_heading_weight', setting('theme_heading_weight', '700')) === (string) $k)>{{ $l }}</option>@endforeach</select></div>
          <div class="col-sm-6"><label class="form-label" for="f-radius">Corners</label><select id="f-radius" name="theme_radius" class="form-select">@foreach (A::RADII as $k => $l)<option value="{{ $k }}" @selected(old('theme_radius', setting('theme_radius', '8')) === (string) $k)>{{ $l }}</option>@endforeach</select></div>
        </div>
      </section>

      <section class="dcard">
        <h2 class="dcard-title with-ico">{!! icon('code') !!} Custom CSS</h2>
        <textarea name="custom_css" class="form-control font-monospace small" rows="6" maxlength="20000" placeholder=".hero-title { letter-spacing: -0.02em; }">{{ old('custom_css', setting('custom_css')) }}</textarea>
        <div class="form-hint">For small tweaks. Added after the site's own styles on every page.</div>
      </section>

      <section class="dcard">
        <h2 class="dcard-title with-ico">{!! icon('image') !!} Logo &amp; Favicon</h2>
        <div class="logo-row">
          <span class="logo-box">@if (logo_url())<img src="{{ logo_url() }}" alt="Logo">@else<b>{{ setting('site_name', 'CareMi') }}</b>@endif</span>
          <span class="logo-box sm">@if (brand_favicon())<img src="{{ brand_favicon() }}" alt="Favicon">@endif</span>
          <a href="{{ route('admin.settings', 'general') }}" class="btn btn-outline-secondary btn-sm">Change logo &amp; favicon</a>
        </div>
      </section>
    </div>

    <section class="dcard preview-card">
      <div class="browser-bar"><i></i><i></i><i></i><span>{{ config('app.url') }}</span></div>
      <div class="preview-shell tall"><iframe src="{{ route('home') }}" title="Website preview" data-preview-frame></iframe></div>
    </section>
  </div>
</form>
<form method="POST" action="{{ route('admin.appearance.reset') }}" id="reset-form">@csrf</form>
@endsection

@push('scripts')
<script nonce="{{ $cspNonce ?? '' }}">
(function () {
  var frame = document.querySelector('[data-preview-frame]');
  var root = function () { try { return frame.contentDocument && frame.contentDocument.documentElement; } catch (e) { return null; } };
  var apply = function (v, val) { var r = root(); if (r && /^#[0-9a-fA-F]{6}$/.test(val)) r.style.setProperty(v, val); };
  document.querySelectorAll('[data-color-text]').forEach(function (t) {
    var pick = document.querySelector('[data-color-pick="' + t.dataset.colorText + '"]');
    pick.addEventListener('input', function () { t.value = pick.value.toUpperCase(); apply(t.dataset.var, t.value); });
    t.addEventListener('input', function () { if (/^#[0-9a-fA-F]{6}$/.test(t.value)) { pick.value = t.value; apply(t.dataset.var, t.value); } });
  });
  document.querySelectorAll('[data-preset]').forEach(function (b) {
    b.addEventListener('click', function () {
      var c = JSON.parse(b.dataset.preset);
      Object.keys(c).forEach(function (k) {
        var t = document.querySelector('[data-color-text="' + k + '"]'); t.value = c[k];
        document.querySelector('[data-color-pick="' + k + '"]').value = c[k];
        apply(t.dataset.var, c[k]);
      });
      document.querySelectorAll('[data-preset]').forEach(function (x) { x.classList.toggle('is-on', x === b); });
    });
  });
  document.querySelectorAll('[data-pv]').forEach(function (b) {
    b.addEventListener('click', function () {
      document.querySelectorAll('[data-pv]').forEach(function (x) { x.classList.toggle('is-on', x === b); });
      frame.style.width = b.dataset.pv;
    });
  });
})();
</script>
@endpush
