@extends('admin.layout')
@section('title', 'On-Page SEO')

@php
  $tone = $seo['score'] >= 85 ? 'good' : ($seo['score'] >= 65 ? 'ok' : 'bad');
  $url = route('product', $product->slug);
  $host = parse_url(config('app.url'), PHP_URL_HOST);
@endphp

@section('content')
<x-admin.head title="On-Page SEO" sub="Optimize your product page for better search ranking and visibility on Google." icon="search"
  :crumbs="['Products' => route('admin.resource.index', 'products'), 'Edit Product' => route('admin.resource.edit', ['products', $product->id]), 'On-Page SEO' => null]">
  <div class="seo-score-card">
    <div><span class="ssc-label">SEO Score</span><span class="ssc-num">{{ $seo['score'] }}<small> / 100</small></span></div>
    <span class="ssc-badge ssc-{{ $tone }}">{{ $seo['label'] }}</span>
  </div>
</x-admin.head>

<div class="agrid agrid-seo">
  <section class="dcard">
    <div class="seo-prod">
      <span class="seo-prod-img">@if ($product->image)<img src="{{ media($product->image) }}" alt="" width="96" height="96">@endif</span>
      <div class="seo-prod-text"><strong>{{ $product->name }}</strong><span>URL: /product/{{ $product->slug }}</span></div>
      <a href="{{ $url }}" target="_blank" rel="noopener" class="btn btn-outline-secondary btn-sm">View Product {!! icon('arrow-up-right') !!}</a>
    </div>

    <form method="POST" action="{{ route('admin.seo.update', $product) }}" data-seo-form>
      @csrf @method('PUT')
      <div class="mb-3">
        <div class="d-flex justify-content-between"><label class="form-label" for="seo-title">SEO Page Title</label><span class="form-hint m-0" data-count-for="seo-title" data-max="70"></span></div>
        <input id="seo-title" class="form-control" name="meta_title" value="{{ old('meta_title', $product->meta_title) }}" placeholder="{{ $product->name }}" maxlength="120" data-preview="title">
      </div>
      <div class="mb-3">
        <div class="d-flex justify-content-between"><label class="form-label" for="seo-desc">Meta Description</label><span class="form-hint m-0" data-count-for="seo-desc" data-max="160"></span></div>
        <textarea id="seo-desc" class="form-control" name="meta_description" rows="3" maxlength="320" data-preview="desc">{{ old('meta_description', $product->meta_description) }}</textarea>
      </div>
      <div class="mb-3">
        <label class="form-label" for="seo-slug">URL Slug <span class="text-danger">*</span></label>
        <input id="seo-slug" class="form-control" name="slug" value="{{ old('slug', $product->slug) }}" required maxlength="160" pattern="[a-z0-9]+(-[a-z0-9]+)*" data-preview="slug">
        <div class="form-hint">Lowercase letters, numbers and hyphens. Changing it changes the product's address.</div>
      </div>
      <div class="mb-3">
        <label class="form-label" for="seo-kw">Focus Keyword</label>
        <input id="seo-kw" class="form-control" name="focus_keyword" value="{{ old('focus_keyword', $product->focus_keyword) }}" maxlength="120" placeholder="For example: skin1004 sun serum">
      </div>
      <div class="mb-3">
        <label class="form-label" for="seo-kws">Secondary Keywords</label>
        <input id="seo-kws" class="form-control" name="seo_keywords" value="{{ old('seo_keywords', implode(', ', $product->seo_keywords ?? [])) }}" maxlength="600" placeholder="Comma separated, up to 10">
      </div>
      <div class="d-flex gap-2">
        <button class="btn btn-primary">{!! icon('check') !!} Update SEO</button>
        <a href="{{ route('admin.seo.edit', $product) }}" class="btn btn-outline-secondary">{!! icon('refresh') !!} Reset</a>
      </div>
    </form>
  </section>

  <div class="seo-side">
    <section class="dcard">
      <h2 class="dcard-title">SEO Score Breakdown</h2>
      <div class="seo-break">
        <div class="ring ring-{{ $tone }}" style="--p: {{ $seo['score'] }}"><strong>{{ $seo['score'] }}</strong><span>/100</span></div>
        <ul class="seo-parts">
          @foreach ($seo['parts'] as $label => $v)
            <li><span class="sp-ico {{ $v >= 85 ? 'ok' : ($v >= 60 ? 'mid' : 'bad') }}">{!! icon($v >= 60 ? 'check' : 'x') !!}</span>{{ $label }}<b>{{ $v }}</b></li>
          @endforeach
        </ul>
      </div>
    </section>

    <section class="dcard">
      <div class="dcard-head"><h2 class="dcard-title">Google Search Preview</h2>
        <div class="seg seg-sm" role="group" aria-label="Preview size"><button type="button" class="seg-btn is-on" data-gp="mobile">Mobile</button><button type="button" class="seg-btn" data-gp="desktop">Desktop</button></div></div>
      <div class="gpreview" data-gpreview>
        <div class="gp-url">{{ $host }} &rsaquo; product &rsaquo; <span data-gp-slug>{{ $product->slug }}</span></div>
        <div class="gp-title" data-gp-title>{{ $seo['title'] }}</div>
        <div class="gp-desc" data-gp-desc>{{ $seo['description'] }}</div>
      </div>
    </section>

    <section class="dcard">
      <h2 class="dcard-title">SEO Checklist</h2>
      <ul class="checklist">
        @foreach ($seo['checks'] as [$label, $ok])
          <li class="{{ $ok ? 'ok' : '' }}"><span class="cb">@if ($ok){!! icon('check') !!}@endif</span>{{ $label }}</li>
        @endforeach
      </ul>
    </section>

    <section class="dcard">
      <h2 class="dcard-title with-ico">{!! icon('bulb') !!} Key Recommendations</h2>
      <ul class="tips">@foreach ($seo['tips'] as $tip)<li>{!! icon('check') !!}<span>{{ $tip }}</span></li>@endforeach</ul>
    </section>
  </div>
</div>
@endsection

@push('scripts')
<script nonce="{{ $cspNonce ?? '' }}">
(function () {
  var f = document.querySelector('[data-seo-form]');
  var name = {{ \Illuminate\Support\Js::from($product->name) }};
  var auto = {{ \Illuminate\Support\Js::from(\Illuminate\Support\Str::limit(strip_tags((string) $product->short_description), 160)) }};
  var set = function (sel, v) { var el = document.querySelector(sel); if (el) el.textContent = v; };
  var refresh = function () {
    f.querySelectorAll('[data-count-for]').forEach(function (c) {
      var el = document.getElementById(c.dataset.countFor), n = el.value.length;
      c.textContent = n + ' / ' + c.dataset.max;
      c.classList.toggle('text-danger', n > Number(c.dataset.max));
    });
    set('[data-gp-title]', f.meta_title.value || name);
    set('[data-gp-desc]', f.meta_description.value || auto);
    set('[data-gp-slug]', f.slug.value);
  };
  f.addEventListener('input', refresh); refresh();
  document.querySelectorAll('[data-gp]').forEach(function (b) {
    b.addEventListener('click', function () {
      document.querySelectorAll('[data-gp]').forEach(function (x) { x.classList.toggle('is-on', x === b); });
      document.querySelector('[data-gpreview]').classList.toggle('is-desktop', b.dataset.gp === 'desktop');
    });
  });
})();
</script>
@endpush
