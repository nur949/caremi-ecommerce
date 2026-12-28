@extends('admin.layout')
@section('title', 'Courier Integration')

@php
  $shipClass = ['shipped' => 'st-blue', 'delivered' => 'st-green', 'processing' => 'st-purple', 'confirmed' => 'st-purple', 'cancelled' => 'st-grey', 'returned' => 'st-grey'];
@endphp

@section('content')
<x-admin.head title="Courier Integration" sub="Connect and manage your courier partners for order delivery, tracking and status updates." icon="truck" :crumbs="['Settings' => route('admin.settings'), 'Courier Integration' => null]" />

<div class="courier-grid">
  @foreach ($couriers as $key => [$name, $kind, $color])
    <div class="courier-card">
      <span class="courier-logo" style="--c: {{ $color }}">{{ mb_substr($name, 0, 1) }}</span>
      <div class="courier-text">
        <strong>{{ $name }}</strong><span>{{ $kind }}</span>
        <span class="st {{ $connected[$key] ? 'st-green' : 'st-grey' }}">{!! $connected[$key] ? icon('check').' Connected' : 'Not Connected' !!}</span>
      </div>
      <a href="{{ route('admin.settings', 'courier') }}#{{ $key }}" class="btn btn-sm btn-outline-secondary">{{ $connected[$key] ? 'Edit' : 'Connect' }}</a>
    </div>
  @endforeach
  <a href="{{ route('admin.settings', 'courier') }}" class="courier-card courier-add">{!! icon('plus') !!}<strong>API keys &amp; accounts</strong></a>
</div>

<div class="agrid agrid-2">
  <section class="dcard">
    <h2 class="dcard-title with-ico">{!! icon('settings') !!} Configuration &amp; Settings</h2>
    <form method="POST" action="{{ route('admin.couriers.update') }}" class="cfg-form">
      @csrf @method('PUT')
      <div class="cfg-row"><label for="def-courier">Default Courier</label>
        <select id="def-courier" name="default_courier" class="form-select">
          @foreach ($couriers + ['manual' => ['Own delivery / other']] as $key => $c)<option value="{{ $key }}" @selected(setting('default_courier', 'steadfast') === $key)>{{ $c[0] }}</option>@endforeach
        </select></div>
      <div class="cfg-row"><label>COD Service</label><span class="cfg-val">{{ setting('steadfast_api_key') || setting('pathao_client_id') ? 'Cash to collect is sent with every parcel' : 'Set up a courier first' }}</span></div>
      <div class="cfg-row"><label>Bulk booking</label><span class="cfg-val">Select orders on the order list and choose Send to courier</span></div>
      <div class="cfg-row"><label for="pickup">Pickup Address</label><input id="pickup" name="pickup_address" class="form-control" maxlength="255" value="{{ setting('pickup_address', setting('address')) }}"></div>
      <div class="text-end"><button class="btn btn-primary">{!! icon('check') !!} Save</button></div>
    </form>
  </section>

  <section class="dcard dcard-tint">
    <h2 class="dcard-title with-ico">{!! icon('truck') !!} How It Works</h2>
    <ol class="steps4">
      <li><span class="s-ico">{!! icon('cart') !!}<b>1</b></span><strong>Order Confirmed</strong><span>Customer places an order and your team confirms it</span></li>
      <li><span class="s-ico">{!! icon('package') !!}<b>2</b></span><strong>Parcel Created</strong><span>Booked with the chosen courier in one click</span></li>
      <li><span class="s-ico">{!! icon('truck') !!}<b>3</b></span><strong>Picked Up &amp; In Transit</strong><span>Tracking code saved on the order</span></li>
      <li><span class="s-ico">{!! icon('check-circle') !!}<b>4</b></span><strong>Delivered</strong><span>Refresh the status from the order page</span></li>
    </ol>
  </section>
</div>

<section class="dcard dcard-flush">
  <div class="dcard-head"><h2 class="dcard-title with-ico">{!! icon('package') !!} Recent Shipments</h2><a href="{{ route('admin.orders.index', ['status' => 'shipped']) }}" class="dcard-link">View All Shipments {!! icon('arrow-right') !!}</a></div>
  <div class="table-responsive">
    <table class="dtable">
      <thead><tr><th>Order ID</th><th>Customer</th><th>Courier</th><th>Tracking ID</th><th>Status</th><th>Last Update</th><th class="text-end">Action</th></tr></thead>
      <tbody>
        @forelse ($shipments as $o)
          <tr>
            <td><a class="oid" href="{{ route('admin.orders.show', $o) }}">#{{ $o->order_number }}</a></td>
            <td><span class="who"><span class="avatar-dot">{{ strtoupper(mb_substr($o->customer_name ?: 'C', 0, 1)) }}</span>{{ $o->customer_name }}</span></td>
            <td>{{ $o->courier_label }}</td>
            <td class="text-nowrap">{{ $o->tracking_code ?: ($o->consignment_id ?: 'Not booked') }}</td>
            <td><span class="st {{ $shipClass[$o->status] ?? 'st-yellow' }}">{{ $o->courier_status ?: (\App\Models\Order::STATUSES[$o->status] ?? $o->status) }}</span></td>
            <td class="text-nowrap">{{ ($o->courier_sent_at ?? $o->updated_at)->timezone('Asia/Dhaka')->format('M j, Y, h:i A') }}</td>
            <td class="text-end">@if ($o->courier_tracking_url)<a href="{{ $o->courier_tracking_url }}" target="_blank" rel="noopener" class="btn btn-sm btn-soft">{!! icon('eye') !!} Track</a>@else<a href="{{ route('admin.orders.show', $o) }}" class="btn btn-sm btn-outline-secondary">Open</a>@endif</td>
          </tr>
        @empty
          <tr><td colspan="7" class="dempty">No parcels booked yet. Book one from an order page.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
</section>
@endsection
