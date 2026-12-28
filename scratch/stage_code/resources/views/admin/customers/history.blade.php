@extends('admin.layout')
@section('title', 'Customer History')

@php
  $statusClass = ['delivered' => 'st-green', 'processing' => 'st-blue', 'confirmed' => 'st-blue', 'shipped' => 'st-yellow', 'pending' => 'st-pink', 'hold' => 'st-yellow', 'cancelled' => 'st-grey', 'returned' => 'st-grey'];
  $tabs = collect(\App\Http\Controllers\Admin\CustomerHistoryController::TABS)->map(fn ($t, $k) => [$t[0], $t[1], route('admin.customers.history', [$customer, 'tab' => $k])])->all();
  $where = collect([$customer->area, $customer->city])->filter()->implode(', ') ?: 'Bangladesh';
@endphp

@section('content')
<x-admin.head title="Customer History" sub="Complete order, activity and interaction history of this customer." icon="users" :crumbs="['Customers' => route('admin.resource.index', 'customers'), 'Customer History' => null]">
  <a href="{{ route('admin.resource.index', 'customers') }}" class="btn btn-outline-secondary">{!! icon('arrow-left') !!} Back to Customers</a>
</x-admin.head>

<div class="cust-top">
  <section class="dcard cust-card">
    <span class="cust-avatar">{{ strtoupper(mb_substr($customer->name ?: 'C', 0, 1)) }}</span>
    <div class="cust-info">
      <div class="cust-name">{{ $customer->name }} @if ($vip)<span class="vip">{!! icon('crown') !!} VIP Customer</span>@endif</div>
      @if ($customer->phone)<a href="tel:{{ $customer->phone }}">{!! icon('phone') !!} {{ $customer->phone }}</a>@endif
      @if ($customer->email)<a href="mailto:{{ $customer->email }}">{!! icon('mail') !!} {{ $customer->email }}</a>@endif
      <span>{!! icon('map-pin') !!} {{ $where }}</span>
      <span class="st {{ $customer->is_active ? 'st-green' : 'st-grey' }}">{{ $customer->is_active ? 'Active' : 'Blocked' }}</span>
    </div>
    <a href="{{ route('admin.resource.edit', ['customers', $customer->id]) }}" class="btn btn-sm btn-outline-secondary align-self-start">{!! icon('pen') !!} Edit</a>
  </section>
  <div class="kpi-grid kpi-grid-4 m-0">
    <x-admin.stat label="Total Orders" :value="number_format($stats['orders'])" icon="cart" tone="green" />
    <x-admin.stat label="Total Spent" :value="money($stats['spent'])" icon="cash" tone="blue" />
    <x-admin.stat label="Avg. Order Value" :value="money(round($stats['aov']))" icon="heart" tone="pink" />
    <x-admin.stat label="Last Order" :value="$stats['last'] ? \Illuminate\Support\Carbon::parse($stats['last'])->timezone('Asia/Dhaka')->format('M j, Y') : 'None yet'" icon="calendar" tone="purple" />
  </div>
</div>

<x-admin.tabs :tabs="$tabs" :active="$tab" />

<div class="agrid agrid-hist">
  <section class="dcard dcard-flush">
    @if ($tab === 'orders')
      <div class="dcard-head"><h2 class="dcard-title with-ico">{!! icon('cart') !!} Order History <span class="dcard-note">({{ $stats['orders'] }} {{ \Illuminate\Support\Str::plural('Order', $stats['orders']) }})</span></h2></div>
      <div class="table-responsive">
        <table class="dtable">
          <thead><tr><th>Order ID</th><th>Date</th><th>Items</th><th class="num">Total</th><th>Payment</th><th>Status</th><th class="text-end">Action</th></tr></thead>
          <tbody>
            @forelse ($orderList as $o)
              <tr>
                <td><a class="oid" href="{{ route('admin.orders.show', $o) }}">#{{ $o->order_number }}</a></td>
                <td class="text-nowrap">{{ $o->created_at->timezone('Asia/Dhaka')->format('M j, Y') }}</td>
                <td><span class="thumbs">@foreach ($o->items->take(2) as $it)<img src="{{ media($it->image) }}" alt="" width="34" height="34" loading="lazy">@endforeach</span> {{ $o->items->count() }} {{ \Illuminate\Support\Str::plural('item', $o->items->count()) }}</td>
                <td class="num">{{ money($o->total) }}</td>
                <td>{{ \App\Models\Order::PAYMENT_METHODS[$o->payment_method] ?? strtoupper((string) $o->payment_method) }}</td>
                <td><span class="st {{ $statusClass[$o->status] ?? 'st-grey' }}">{{ \App\Models\Order::STATUSES[$o->status] ?? $o->status }}</span></td>
                <td class="text-end"><a href="{{ route('admin.orders.show', $o) }}" class="dcard-link">{!! icon('eye') !!} View</a></td>
              </tr>
            @empty
              <tr><td colspan="7" class="dempty">No orders from this customer yet.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
      @if ($orderList->hasPages())<div class="px-4 pt-3">{{ $orderList->links() }}</div>@endif
    @elseif ($tab === 'activity')
      <div class="dcard-head"><h2 class="dcard-title with-ico">{!! icon('activity') !!} Activity Log</h2></div>
      <div class="px-4 pb-3">@include('admin.customers.partials.timeline')</div>
    @elseif ($tab === 'details')
      <div class="dcard-head"><h2 class="dcard-title with-ico">{!! icon('user') !!} Customer Details</h2></div>
      <dl class="kv-list px-4">
        <div><dt>Name</dt><dd>{{ $customer->name }}</dd></div>
        <div><dt>Mobile</dt><dd>{{ $customer->phone ?: 'Not given' }}</dd></div>
        <div><dt>Email</dt><dd>{{ $customer->email ?: 'Not given' }}</dd></div>
        <div><dt>Address</dt><dd>{{ $customer->address ?: 'Not given' }}</dd></div>
        <div><dt>Joined</dt><dd>{{ $customer->created_at?->timezone('Asia/Dhaka')->format('M j, Y, h:i A') }}</dd></div>
        <div><dt>Last login</dt><dd>{{ $customer->last_login_at?->timezone('Asia/Dhaka')->format('M j, Y, h:i A') ?? 'Never' }}</dd></div>
      </dl>
    @elseif ($tab === 'addresses')
      <div class="dcard-head"><h2 class="dcard-title with-ico">{!! icon('map-pin') !!} Delivery Addresses</h2></div>
      <ul class="mini-list px-4">
        @forelse ($addresses as $a)
          <li><span class="mini-img round grid-ico">{!! icon('map-pin') !!}</span><span class="mini-text"><strong>{{ $a->address }}</strong><span>{{ collect([$a->area, $a->city])->filter()->implode(', ') }}</span></span></li>
        @empty
          <li class="dempty">No delivery addresses yet.</li>
        @endforelse
      </ul>
    @else
      <div class="dcard-head"><h2 class="dcard-title with-ico">{!! icon('star') !!} Reviews</h2></div>
      <ul class="mini-list px-4">
        @forelse ($reviews as $r)
          <li><span class="mini-text"><strong>{{ $r->product?->name ?? 'Deleted product' }} &middot; {{ $r->rating }}/5</strong><span>{{ \Illuminate\Support\Str::limit($r->comment, 140) }}</span></span><span class="st {{ $r->is_approved ? 'st-green' : 'st-yellow' }}">{{ $r->is_approved ? 'Published' : 'Pending' }}</span></li>
        @empty
          <li class="dempty">No reviews from this customer.</li>
        @endforelse
      </ul>
    @endif
  </section>

  <section class="dcard">
    <h2 class="dcard-title with-ico">{!! icon('activity') !!} Customer Activity Timeline</h2>
    @include('admin.customers.partials.timeline')
  </section>
</div>
@endsection
