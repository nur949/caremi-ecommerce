@extends('admin.layout')
@section('title', 'Google Pixel Setup')

@php
  $evIcons = ['page_view' => 'file-text', 'view_item' => 'eye', 'add_to_cart' => 'cart', 'begin_checkout' => 'card', 'purchase' => 'bag', 'search' => 'search'];
  $snippet = "<!-- Google tag (gtag.js) -->\n<script async src=\"https://www.googletagmanager.com/gtag/js?id=".($gaId ?: 'G-XXXXXXXXXX')."\"></script>\n<script>\n  window.dataLayer = window.dataLayer || [];\n  function gtag(){dataLayer.push(arguments);}\n  gtag('js', new Date());\n\n  gtag('config', '".($gaId ?: 'G-XXXXXXXXXX')."');\n</script>";
@endphp

@section('content')
<x-admin.head title="Google Pixel Setup" sub="Connect your store with Google Ads and Analytics to track customer actions and measure campaign performance." icon="chart" :crumbs="['Marketing' => null, 'Google Pixel Setup' => null]">
  <a href="https://support.google.com/analytics/answer/9539598" target="_blank" rel="noopener" class="btn btn-outline-secondary">{!! icon('bulb') !!} Setup Guide</a>
</x-admin.head>

<div class="kpi-grid kpi-grid-4">
  <div class="kpi kpi-plain">
    <span class="kpi-ico kpi-ico-solid {{ $gaId ? '' : 'is-off' }}">{!! icon($gaId ? 'check' : 'x') !!}</span>
    <div>
      <div class="kpi-label-strong">Google Pixel <span class="st {{ $gaId ? 'st-green' : 'st-grey' }}">{{ $gaId ? 'Connected' : 'Not connected' }}</span></div>
      <div class="kpi-sub">Pixel ID: {{ $gaId ?: 'Not set' }}</div>
      <div class="kpi-sub">{{ $verified ? 'Verified: '.\Illuminate\Support\Carbon::parse($verified)->timezone('Asia/Dhaka')->format('M j, Y, h:i A') : 'Not verified yet' }}</div>
    </div>
  </div>
  <x-admin.stat label="Events Tracked" :value="$activeEvents" icon="chart" tone="purple" :note="$gaId ? 'Active' : 'Waiting for ID'" />
  <x-admin.stat label="Data Status" :value="$gaId ? 'Receiving Data' : 'No tag yet'" icon="users" tone="blue" :note="$gaId ? 'Live' : 'Off'" :note-tone="$gaId ? 'up' : 'muted'" />
  <x-admin.stat label="Meta Pixel" :value="$fbId ? 'Connected' : 'Not set'" icon="activity" tone="amber" :note="$fbId ? 'ID '.$fbId : 'Optional'" :note-tone="$fbId ? 'up' : 'muted'" />
</div>

<div class="agrid agrid-2">
  <section class="dcard">
    <h2 class="dcard-title with-ico">{!! icon('code') !!} Pixel Installation</h2>
    <p class="dcard-lead">Add your Google tag ID and the store adds the code to every page for you. No theme editing needed.</p>
    <form method="POST" action="{{ route('admin.tracking.update') }}" id="pixel-form">
      @csrf @method('PUT')
      <input type="hidden" name="events_present" value="1">
      <ol class="vsteps">
        <li>
          <span class="vs-num">1</span>
          <div class="vs-body">
            <strong>Get Your Pixel ID</strong><span>From Google Analytics (Admin, Data streams) or Google Ads.</span>
            <div class="row g-2 mt-1">
              <div class="col-sm-6"><label class="form-label small mb-1" for="ga-id">Google Measurement ID</label><input id="ga-id" class="form-control" name="ga_id" value="{{ old('ga_id', $gaId) }}" placeholder="G-ABCD1234EF" maxlength="30"></div>
              <div class="col-sm-6"><label class="form-label small mb-1" for="fb-id">Meta (Facebook) Pixel ID</label><input id="fb-id" class="form-control" name="fb_pixel_id" value="{{ old('fb_pixel_id', $fbId) }}" placeholder="Optional" maxlength="30" inputmode="numeric"></div>
            </div>
          </div>
        </li>
        <li>
          <span class="vs-num">2</span>
          <div class="vs-body">
            <strong>Pixel Code on Your Website</strong><span>Added to the &lt;head&gt; of every page automatically once the ID is saved.</span>
            <div class="code-box"><button type="button" class="ibtn code-copy" data-copy="#gtag-code" title="Copy code">{!! icon('copy') !!}</button><pre id="gtag-code">{{ $snippet }}</pre></div>
          </div>
        </li>
        <li>
          <span class="vs-num">3</span>
          <div class="vs-body">
            <strong>Save &amp; Verify</strong><span>Save, then click Verify Installation to confirm the tag is live on your store.</span>
            <div class="d-flex gap-2 mt-2 flex-wrap">
              <button class="btn btn-outline-secondary">{!! icon('check') !!} Save</button>
              <button class="btn btn-primary" form="verify-form" @disabled(! $gaId)>{!! icon('check-circle') !!} Verify Installation</button>
            </div>
          </div>
        </li>
      </ol>
    </form>
    <form method="POST" action="{{ route('admin.tracking.verify') }}" id="verify-form">@csrf</form>
  </section>

  <div class="seo-side">
    <section class="dcard">
      <h2 class="dcard-title with-ico">{!! icon('cart') !!} Event Tracking (E-commerce)</h2>
      <p class="dcard-lead">Track important customer actions on your store.</p>
      <ul class="auto-list">
        @foreach ($events as $key => [$label, $when, $on])
          <li>
            <span class="auto-ico">{!! icon($evIcons[$key]) !!}</span>
            <span class="auto-text"><strong>{{ $label }}</strong><span>{{ $when }}</span></span>
            <span class="st {{ $on ? 'st-green' : 'st-grey' }}">{{ $on ? 'Active' : 'Off' }}</span>
            <label class="form-check form-switch m-0"><input form="pixel-form" class="form-check-input" type="checkbox" name="events[]" value="{{ $key }}" @checked($on) aria-label="{{ $label }}" data-ev-switch></label>
          </li>
        @endforeach
      </ul>
    </section>

    <section class="dcard dcard-tint">
      <h2 class="dcard-title with-ico">{!! icon('chart') !!} How It Works</h2>
      <ol class="steps4">
        <li><span class="s-ico">{!! icon('code') !!}</span><strong>Google Pixel</strong><span>Tracking code</span></li>
        <li><span class="s-ico">{!! icon('monitor') !!}</span><strong>Your Website</strong><span>{{ setting('site_name', 'CareMi') }}</span></li>
        <li><span class="s-ico">{!! icon('chart') !!}</span><strong>Tracks Actions</strong><span>View, add to cart, purchase</span></li>
        <li><span class="s-ico">{!! icon('activity') !!}</span><strong>Google Ads</strong><span>Performance and ROI</span></li>
      </ol>
    </section>
  </div>
</div>
@endsection

@push('scripts')
<script nonce="{{ $cspNonce ?? '' }}">
document.querySelectorAll('[data-copy]').forEach(function (b) {
  b.addEventListener('click', function () {
    navigator.clipboard.writeText(document.querySelector(b.dataset.copy).textContent).then(function () { b.title = 'Copied'; });
  });
});
// Event switches save straight away.
document.querySelectorAll('[data-ev-switch]').forEach(function (s) { s.addEventListener('change', function () { document.getElementById('pixel-form').submit(); }); });
</script>
@endpush
