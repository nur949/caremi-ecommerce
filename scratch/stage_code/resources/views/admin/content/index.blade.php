@extends('admin.layout')
@section('title', 'Website Content Manager')

@php
  $tabs = collect(\App\Http\Controllers\Admin\ContentController::TABS)->map(fn ($t, $k) => [$t[0], $t[1], route('admin.content.index', ['tab' => $k])])->all();
  $resKey = ['sliders' => 'sliders', 'banners' => 'banners', 'looks' => 'looks'][$tab] ?? null;
  $addLabel = ['sliders' => 'Add Slider', 'banners' => 'Add Banner', 'looks' => 'Add Look'][$tab] ?? null;
@endphp

@section('content')
<x-admin.head title="Website Content Manager" sub="Update sliders, banners, pages and homepage content without coding." icon="monitor" :crumbs="['Content (CMS)' => null, 'Website Content' => null]">
  <a href="{{ route('home') }}" target="_blank" rel="noopener" class="btn btn-outline-secondary">View Website {!! icon('arrow-up-right') !!}</a>
</x-admin.head>

<x-admin.tabs :tabs="$tabs" :active="$tab" />

<div class="agrid agrid-cms">
  <section class="dcard">
    @if ($resKey)
      <div class="dcard-head">
        <h2 class="dcard-title with-ico">{!! icon($tabs[$tab][1]) !!} {{ $tabs[$tab][0] }} <span class="dcard-note">({{ $items->count() }})</span></h2>
        <a href="{{ route('admin.resource.create', $resKey) }}" class="btn btn-sm btn-primary">{!! icon('plus') !!} {{ $addLabel }}</a>
      </div>
      <ul class="slide-list">
        @forelse ($items as $item)
          <li class="{{ $item->is_active ? 'is-on' : '' }}">
            <span class="slide-thumb">@if ($item->image)<img src="{{ media($item->image) }}" alt="" loading="lazy" width="132" height="74">@endif</span>
            <span class="slide-text"><strong>{{ $item->title }}</strong><span>{{ $tab === 'banners' ? (\App\Models\Banner::POSITIONS[$item->position] ?? $item->position) : ($tab === 'looks' ? count($item->hotspots ?? []).' product pins' : ($item->button_url ?: 'No link')) }}</span></span>
            <label class="form-check form-switch m-0" title="Show on the website"><input class="form-check-input" type="checkbox" @checked($item->is_active) data-toggle-url="{{ route('admin.resource.toggle', [$resKey, $item->id]) }}" data-field="is_active" aria-label="Active"></label>
            <a href="{{ route('admin.resource.edit', [$resKey, $item->id]) }}" class="ibtn" title="Edit">{!! icon('pen') !!}</a>
          </li>
        @empty
          <li class="dempty">Nothing here yet.</li>
        @endforelse
      </ul>
      <p class="form-hint mt-3">{{ $tab === 'sliders' ? 'Banner artwork: 1920 x 600 px desktop, 780 x 640 px phone. The order follows each slide\'s sort order.' : ($tab === 'looks' ? 'Click Edit to manage the photo, title, and interactive product pins. Switch off to hide.' : 'Switch an item off to hide it without deleting it.') }}</p>
    @elseif ($tab === 'pages')
      <div class="dcard-head"><h2 class="dcard-title with-ico">{!! icon('file-text') !!} Website Content Pages</h2><a href="{{ route('admin.resource.create', 'pages') }}" class="btn btn-sm btn-primary">{!! icon('plus') !!} Add New Page</a></div>
      <div class="table-responsive">
        <table class="dtable">
          <thead><tr><th>Page</th><th>Last Updated</th><th>Status</th><th class="text-end">Action</th></tr></thead>
          <tbody>
            @foreach ($pages as $p)
              <tr>
                <td><span class="mod">{!! icon('file-text') !!}{{ $p->title }}</span></td>
                <td class="text-nowrap">{{ $p->updated_at?->timezone('Asia/Dhaka')->format('M j, Y, h:i A') }}</td>
                <td><span class="st {{ $p->is_active ? 'st-green' : 'st-grey' }}">{{ $p->is_active ? 'Published' : 'Hidden' }}</span></td>
                <td class="text-end text-nowrap"><a href="{{ route('admin.resource.edit', ['pages', $p->id]) }}" class="ibtn" title="Edit">{!! icon('pen') !!}</a> <a href="{{ route('page', $p->slug) }}" target="_blank" rel="noopener" class="ibtn" title="View">{!! icon('arrow-up-right') !!}</a></td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    @else
      <div class="dcard-head"><h2 class="dcard-title with-ico">{!! icon('layers') !!} Homepage Sections</h2></div>
      <p class="dcard-lead">Headings, texts, the sale banner and which sections show on the homepage.</p>
      <ul class="slide-list">
        @foreach ($sections as $key => $label)
          <li><span class="slide-text"><strong>{{ $label }}</strong></span><a href="{{ route('admin.settings', 'home') }}#{{ $key }}" class="ibtn" title="Edit">{!! icon('pen') !!}</a></li>
        @endforeach
        <li><span class="slide-text"><strong>Top bar messages</strong><span>The thin green bar above the header</span></span><a href="{{ route('admin.settings', 'promotions') }}" class="ibtn" title="Edit">{!! icon('pen') !!}</a></li>
      </ul>
    @endif
  </section>

  <section class="dcard">
    <div class="dcard-head">
      <h2 class="dcard-title with-ico">{!! icon('monitor') !!} Live Website Preview</h2>
      <div class="seg seg-sm" role="group" aria-label="Preview size">
        <button type="button" class="seg-btn is-on" data-pv="100%">{!! icon('monitor') !!} Desktop</button>
        <button type="button" class="seg-btn" data-pv="768px">Tablet</button>
        <button type="button" class="seg-btn" data-pv="390px">Mobile</button>
      </div>
    </div>
    <div class="preview-shell"><iframe src="{{ route('home') }}" title="Website preview" loading="lazy" data-preview-frame></iframe></div>
  </section>
</div>

<section class="dcard">
  <h2 class="dcard-title">Quick Content Update</h2>
  <div class="quick-grid quick-grid-6">
    <a href="{{ route('admin.settings', 'home') }}" class="quick">{!! icon('pen') !!}<span>Edit Homepage Content</span></a>
    <a href="{{ route('admin.content.index', ['tab' => 'sections']) }}" class="quick">{!! icon('grid') !!}<span>Update Sections</span></a>
    <a href="{{ route('admin.settings', 'promotions') }}" class="quick">{!! icon('file-text') !!}<span>Top Bar Text</span></a>
    <a href="{{ route('admin.resource.index', 'articles') }}" class="quick">{!! icon('book') !!}<span>Blog &amp; Articles</span></a>
    <a href="{{ route('admin.resource.index', 'faqs') }}" class="quick">{!! icon('list') !!}<span>FAQs</span></a>
    <a href="{{ route('admin.appearance.edit') }}" class="quick">{!! icon('palette') !!}<span>Colors &amp; Fonts</span></a>
  </div>
</section>
@endsection

@push('scripts')
<script nonce="{{ $cspNonce ?? '' }}">
document.querySelectorAll('[data-pv]').forEach(function (b) {
  b.addEventListener('click', function () {
    document.querySelectorAll('[data-pv]').forEach(function (x) { x.classList.toggle('is-on', x === b); });
    document.querySelector('[data-preview-frame]').style.width = b.dataset.pv;
  });
});
</script>
@endpush
