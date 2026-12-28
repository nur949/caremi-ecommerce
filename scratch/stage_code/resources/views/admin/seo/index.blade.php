@extends('admin.layout')
@section('title', 'SEO')

@section('content')
<x-admin.head title="On-Page SEO" sub="Every product's search score. Open one to fix its title, description and keywords." icon="search" :crumbs="['SEO & Analytics' => null, 'On-Page SEO' => null]" />

<section class="dcard dcard-flush">
  <div class="dcard-head">
    <form method="GET" class="topbar-search" style="max-width:24rem" role="search">
      <label class="visually-hidden" for="seo-q">Search products</label>
      <input id="seo-q" type="search" name="q" value="{{ $q }}" placeholder="Search products">
      <button type="submit" aria-label="Search">{!! icon('search') !!}</button>
    </form>
    <span class="dcard-note">Average score: <b>{{ $scores->count() ? round($scores->avg('score')) : 0 }}/100</b></span>
  </div>
  <div class="table-responsive">
    <table class="dtable">
      <thead><tr><th>Product</th><th>Focus keyword</th><th>Title</th><th>Description</th><th class="num">Score</th><th></th></tr></thead>
      <tbody>
        @forelse ($products as $p)
          @php $s = $scores[$p->id]; $tone = $s['score'] >= 85 ? 'st-green' : ($s['score'] >= 65 ? 'st-yellow' : 'st-pink'); @endphp
          <tr>
            <td><span class="who"><span class="mini-img">@if ($p->image)<img src="{{ media($p->image) }}" alt="" width="40" height="40" loading="lazy">@endif</span><span class="cell-clip">{{ $p->name }}</span></span></td>
            <td>{{ $p->focus_keyword ?: 'Not set' }}</td>
            <td>{{ mb_strlen($s['title']) }} chars</td>
            <td>{{ mb_strlen($s['description']) }} chars</td>
            <td class="num"><span class="st {{ $tone }}">{{ $s['score'] }}</span></td>
            <td class="text-end"><a href="{{ route('admin.seo.edit', $p) }}" class="btn btn-sm btn-soft">Optimize</a></td>
          </tr>
        @empty
          <tr><td colspan="6" class="dempty">No products found.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
  <div class="px-4 pt-3">{{ $products->links() }}</div>
</section>
@endsection
