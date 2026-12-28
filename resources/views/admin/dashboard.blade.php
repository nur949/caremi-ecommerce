@extends('admin.layout')

@section('title', 'Dashboard')

@php
  $user = auth()->user();
  $pct = function ($c) {
      if ($c === null) return '<span class="kpi-delta muted">No earlier data</span>';
      $up = $c >= 0;
      return '<span class="kpi-delta '.($up ? 'up' : 'down').'"><span class="tri" aria-hidden="true">'.($up ? '&#9650;' : '&#9660;').'</span> '.($up ? '+' : '').number_format($c, 1).'%</span>';
  };
  $donut = [
      'delivered' => ['Delivered', '#22a447'], 'processing' => ['Processing', '#5aa9f0'], 'shipped' => ['Shipped', '#f4c43a'],
      'pending' => ['Pending', '#f08bb0'], 'cancelled' => ['Cancelled', '#c9ced6'],
  ];
  $donutTotal = max(0, (int) collect($donut)->keys()->sum(fn ($k) => $statusCounts[$k] ?? 0));
  $statusClass = ['delivered' => 'st-green', 'processing' => 'st-blue', 'confirmed' => 'st-blue', 'shipped' => 'st-yellow', 'pending' => 'st-pink', 'hold' => 'st-yellow', 'cancelled' => 'st-grey', 'returned' => 'st-grey'];
@endphp

@section('content')
<div class="dash-head">
  <div>
    <h1 class="dash-title">Welcome back, {{ \Illuminate\Support\Str::words($user->name, 2, '') }}</h1>
    <p class="dash-sub">Here's what's happening with {{ setting('site_name', 'Skin Rosy') }} today.</p>
  </div>
  <form method="GET" class="dash-range">
    <label class="visually-hidden" for="dash-days">Date range</label>
    <select id="dash-days" name="days" class="form-select" onchange="this.form.submit()">
      @foreach (\App\Http\Controllers\Admin\DashboardController::RANGES as $n => $label)
        <option value="{{ $n }}" @selected($days === $n)>{{ $label }} ({{ today()->subDays($n - 1)->format('M j') }} to {{ $to->format('M j, Y') }})</option>
      @endforeach
    </select>
  </form>
</div>

<div class="kpi-grid">
  <div class="kpi kpi-green">
    <span class="kpi-ico">{!! icon('cart') !!}</span>
    <div><div class="kpi-label">Total Sales</div><div class="kpi-value">{{ money($stats['sales']['value']) }}</div>{!! $pct($stats['sales']['change']) !!}@if ($stats['sales']['change'] !== null) <span class="kpi-note">vs. previous {{ $days }} days</span>@endif</div>
  </div>
  <div class="kpi kpi-pink">
    <span class="kpi-ico">{!! icon('bag') !!}</span>
    <div><div class="kpi-label">Total Orders</div><div class="kpi-value">{{ number_format($stats['orders']['value']) }}</div>{!! $pct($stats['orders']['change']) !!}</div>
  </div>
  <div class="kpi kpi-blue">
    <span class="kpi-ico">{!! icon('users') !!}</span>
    <div><div class="kpi-label">Total Customers</div><div class="kpi-value">{{ number_format($stats['customers']['value']) }}</div>{!! $pct($stats['customers']['change']) !!}</div>
  </div>
  <div class="kpi kpi-amber">
    <span class="kpi-ico">{!! icon('cube') !!}</span>
    <div><div class="kpi-label">Total Products</div><div class="kpi-value">{{ number_format($stats['products']['value']) }}</div><span class="kpi-delta up"><span class="tri" aria-hidden="true">&#9650;</span> +{{ $stats['products']['new'] }} New</span></div>
  </div>
  <div class="kpi kpi-purple">
    <span class="kpi-ico">{!! icon('chart') !!}</span>
    <div><div class="kpi-label">Avg. Order Value</div><div class="kpi-value">{{ money(round($stats['aov']['value'])) }}</div>{!! $pct($stats['aov']['change']) !!}</div>
  </div>
</div>

<div class="dash-row dash-row-3">
  <section class="dcard">
    <h2 class="dcard-title">Sales Overview</h2>
    <div class="sales-big">{{ money($stats['sales']['value']) }} @if ($stats['sales']['change'] !== null)<span class="chip-delta {{ $stats['sales']['change'] >= 0 ? 'up' : 'down' }}">{{ $stats['sales']['change'] >= 0 ? '+' : '' }}{{ number_format($stats['sales']['change'], 1) }}%</span>@endif</div>
    <div id="salesChart" class="sales-chart"></div>
  </section>

  <section class="dcard">
    <h2 class="dcard-title">Order Status</h2>
    <div class="donut-wrap">
      <div class="donut" id="statusDonut"></div>
      <ul class="donut-legend">
        @foreach ($donut as $key => [$label, $color])
          @php $n = (int) ($statusCounts[$key] ?? 0); @endphp
          <li><span class="dot" style="background: {{ $color }}"></span>{{ $label }}<span class="num">{{ $donutTotal ? round($n / $donutTotal * 100) : 0 }}% ({{ $n }})</span></li>
        @endforeach
      </ul>
    </div>
  </section>

  <section class="dcard">
    <h2 class="dcard-title">Quick Actions</h2>
    <div class="quick-grid">
      <a href="{{ route('admin.resource.create', 'products') }}" class="quick">{!! icon('plus') !!}<span>Add Product</span></a>
      <a href="{{ route('admin.resource.create', 'coupons') }}" class="quick">{!! icon('tag') !!}<span>Create Offer</span></a>
      <a href="{{ route('admin.resource.create', 'sliders') }}" class="quick">{!! icon('image') !!}<span>Upload Banner</span></a>
      <a href="{{ route('admin.resource.create', 'articles') }}" class="quick">{!! icon('file-text') !!}<span>New Blog</span></a>
      <a href="{{ route('admin.resource.index', 'subscribers') }}" class="quick">{!! icon('mail') !!}<span>Subscribers</span></a>
      <a href="{{ route('admin.resource.index', 'customers') }}" class="quick">{!! icon('user') !!}<span>Customers</span></a>
    </div>
  </section>
</div>

<div class="dash-row dash-row-3b">
  <section class="dcard dcard-flush">
    <div class="dcard-head"><h2 class="dcard-title">Recent Orders</h2><a href="{{ route('admin.orders.index') }}" class="dcard-link">View All Orders {!! icon('arrow-right') !!}</a></div>
    <div class="table-responsive">
      <table class="dtable">
        <thead><tr><th>Order ID</th><th>Customer</th><th class="num">Amount</th><th>Payment</th><th>Status</th><th>Date</th></tr></thead>
        <tbody>
          @forelse ($recentOrders as $o)
            <tr>
              <td><a href="{{ route('admin.orders.show', $o) }}" class="oid">#{{ $o->order_number }}</a></td>
              <td><span class="who"><span class="avatar-dot">{{ strtoupper(mb_substr($o->customer_name ?: 'C', 0, 1)) }}</span>{{ $o->customer_name }}</span></td>
              <td class="num">{{ money($o->total) }}</td>
              <td>{{ \App\Models\Order::PAYMENT_METHODS[$o->payment_method] ?? strtoupper((string) $o->payment_method) }}</td>
              <td><span class="st {{ $statusClass[$o->status] ?? 'st-grey' }}">{{ \App\Models\Order::STATUSES[$o->status] ?? $o->status }}</span></td>
              <td class="text-nowrap">{{ $o->created_at->timezone('Asia/Dhaka')->format('M j, Y') }}</td>
            </tr>
          @empty
            <tr><td colspan="6" class="dempty">No orders yet. New orders show here as they come in.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </section>

  <section class="dcard">
    <div class="dcard-head"><h2 class="dcard-title">Best Selling Products</h2><a href="{{ route('admin.reports') }}" class="dcard-link">View All {!! icon('arrow-right') !!}</a></div>
    <ul class="mini-list">
      @forelse ($bestSellers as $b)
        <li>
          <span class="mini-img">@if ($b->image)<img src="{{ media($b->image) }}" alt="" width="48" height="48" loading="lazy">@endif</span>
          <span class="mini-text"><strong>{{ $b->name }}</strong><span>Sold: {{ number_format($b->sold) }} units</span></span>
          <span class="mini-num">{{ money($b->price) }}</span>
        </li>
      @empty
        <li class="dempty">Sales will rank products here.</li>
      @endforelse
    </ul>
  </section>

  <section class="dcard">
    <h2 class="dcard-title">Top Categories <span class="dcard-note">(by Sales)</span></h2>
    <ul class="mini-list">
      @forelse ($topCategories as $c)
        <li>
          <span class="mini-img round">@if ($c['image'])<img src="{{ media($c['image']) }}" alt="" width="48" height="48" loading="lazy">@endif</span>
          <span class="mini-text"><strong>{{ $c['name'] }}</strong></span>
          <span class="bar"><i style="width: {{ $c['share'] }}%"></i></span>
          <span class="mini-num">{{ $c['share'] }}%</span>
        </li>
      @empty
        <li class="dempty">Category shares appear once orders come in.</li>
      @endforelse
    </ul>
  </section>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/apexcharts@3.54.1/dist/apexcharts.min.js"></script>
<script nonce="{{ $cspNonce ?? '' }}">
(function () {
  var taka = function (v) { return '৳ ' + Math.round(v).toLocaleString('en-IN'); };
  new ApexCharts(document.getElementById('salesChart'), {
    chart: { type: 'area', height: 250, toolbar: { show: false }, fontFamily: 'inherit', zoom: { enabled: false } },
    series: [{ name: 'Sales', data: @json($chart->pluck('s')) }],
    xaxis: { categories: @json($chart->pluck('d')), tickAmount: 9, labels: { rotate: 0, style: { colors: '#6b7280' } }, axisBorder: { show: false }, axisTicks: { show: false } },
    yaxis: { min: 0, forceNiceScale: true, labels: { formatter: function (v) { return v >= 1000 ? Math.round(v / 1000) + 'K' : Math.round(v); }, style: { colors: '#6b7280' } } },
    colors: ['#1f8a3b'], stroke: { curve: 'smooth', width: 2.5 },
    fill: { type: 'gradient', gradient: { opacityFrom: .28, opacityTo: .02 } },
    markers: { size: 3.5, colors: ['#fff'], strokeColors: '#1f8a3b', strokeWidth: 2 },
    grid: { borderColor: '#eef0ee', strokeDashArray: 0 }, dataLabels: { enabled: false },
    tooltip: { y: { formatter: taka } },
    responsive: [{ breakpoint: 640, options: { xaxis: { tickAmount: 4 }, markers: { size: 0 } } }]
  }).render();
  new ApexCharts(document.getElementById('statusDonut'), {
    chart: { type: 'donut', height: 210, fontFamily: 'inherit' },
    // With no orders yet the ring is drawn as one grey track instead of disappearing.
    series: {{ $donutTotal ? json_encode(collect($donut)->keys()->map(fn ($k) => (int) ($statusCounts[$k] ?? 0))->values()) : '[1]' }},
    labels: {!! $donutTotal ? json_encode(collect($donut)->pluck(0)->values()) : '["No orders"]' !!},
    colors: {!! $donutTotal ? json_encode(collect($donut)->pluck(1)->values()) : '["#E9ECEA"]' !!},
    tooltip: { enabled: {{ $donutTotal ? 'true' : 'false' }} },
    legend: { show: false }, dataLabels: { enabled: false }, stroke: { width: 2 },
    plotOptions: { pie: { donut: { size: '68%', labels: { show: true, name: { show: true, offsetY: 18, color: '#6b7280' }, value: { offsetY: -14, fontSize: '26px', fontWeight: 700, color: '#111' },
      total: { show: true, showAlways: true, label: 'Orders', color: '#6b7280', formatter: function () { return '{{ $donutTotal }}'; } } } } } },
    noData: { text: '' }
  }).render();
})();
</script>
@endpush
