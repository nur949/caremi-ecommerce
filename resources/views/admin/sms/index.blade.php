@extends('admin.layout')
@section('title', 'SMS Panel')

@php
  $rate = fn ($n) => $stats['total'] ? number_format($n / $stats['total'] * 100, 1).'%' : '0%';
  $typeClass = ['order' => 't-blue', 'shipping' => 't-purple', 'delivered' => 't-green', 'promotion' => 't-pink', 'manual' => 't-grey'];
  $autoIcons = ['order_placed' => 'cart', 'shipped' => 'truck', 'delivered' => 'check-circle', 'cancelled' => 'x'];
  $mode = old('mode', 'single');
@endphp

@section('content')
<x-admin.head title="SMS Panel" sub="Send order updates, promotions, and important notifications to your customers." icon="mail" :crumbs="['Marketing' => null, 'SMS Panel' => null]">
  <a href="{{ route('admin.settings', 'sms') }}" class="btn btn-outline-secondary">{!! icon('settings') !!} Gateway settings</a>
</x-admin.head>

@unless ($configured)
  <div class="anote">{!! icon('alert') !!}<span>The SMS gateway is not set up yet, so nothing can be sent. Add your gateway API key in <a href="{{ route('admin.settings', 'sms') }}">Settings &rsaquo; SMS gateway</a>.</span></div>
@endunless

<div class="kpi-grid kpi-grid-4">
  <x-admin.stat label="SMS Balance" :value="$balance !== null ? $balance : ($configured ? 'Not reported' : 'Not set up')" icon="send" tone="green" />
  <x-admin.stat label="Total Sent" :value="number_format($stats['total'])" icon="layers" tone="green" />
  <x-admin.stat label="Delivered" :value="number_format($stats['sent'])" icon="check-circle" tone="green" :note="$rate($stats['sent'])" />
  <x-admin.stat label="Failed" :value="number_format($stats['failed'])" icon="x" tone="pink" :note="$rate($stats['failed'])" note-tone="down" />
</div>

<div class="agrid agrid-3">
  <section class="dcard" x-data>
    <h2 class="dcard-title with-ico">{!! icon('send') !!} Send SMS</h2>
    <form method="POST" action="{{ route('admin.sms.send') }}" data-sms-form>
      @csrf
      <div class="seg" role="tablist" aria-label="Send to">
        @foreach (['single' => ['Single SMS', 'user'], 'bulk' => ['Bulk SMS', 'users'], 'list' => ['From List', 'list']] as $key => [$label, $ico])
          <label class="seg-btn"><input type="radio" name="mode" value="{{ $key }}" @checked($mode === $key) data-sms-mode>{!! icon($ico) !!} {{ $label }}</label>
        @endforeach
      </div>
      <div class="mb-3" data-sms-pane="single" @if ($mode !== 'single') hidden @endif>
        <label class="form-label" for="sms-phone">Mobile Number <span class="text-danger">*</span></label>
        <div class="input-group"><span class="input-group-text">+880</span><input id="sms-phone" class="form-control" name="phone" value="{{ old('phone') }}" placeholder="1XXXXXXXXX" inputmode="tel" maxlength="20"></div>
      </div>
      <div class="mb-3" data-sms-pane="bulk" @if ($mode !== 'bulk') hidden @endif>
        <label class="form-label" for="sms-phones">Mobile Numbers <span class="text-danger">*</span></label>
        <textarea id="sms-phones" class="form-control" name="phones" rows="3" placeholder="01712345678, 01812345678 (one per line or comma separated, up to 500)">{{ old('phones') }}</textarea>
      </div>
      <div class="mb-3" data-sms-pane="list" @if ($mode !== 'list') hidden @endif>
        <label class="form-label" for="sms-list">Recipient list <span class="text-danger">*</span></label>
        <select id="sms-list" class="form-select" name="list">@foreach ($lists as $key => $label)<option value="{{ $key }}" @selected(old('list') === $key)>{{ $label }}</option>@endforeach</select>
      </div>
      <div class="mb-2">
        <label class="form-label" for="sms-message">Message <span class="text-danger">*</span></label>
        <textarea id="sms-message" class="form-control" name="message" rows="4" maxlength="900" placeholder="Type your message here..." data-sms-text required>{{ old('message') }}</textarea>
        <div class="sms-count" data-sms-count>0 / 160 (1 SMS)</div>
      </div>
      <div class="chip-row mb-3">
        @foreach (['{customer_name}', '{site_name}'] as $ph)<button type="button" class="ph-chip" data-sms-insert="{{ $ph }}">{{ $ph }}</button>@endforeach
      </div>
      <div class="d-flex align-items-center justify-content-between gap-2 flex-wrap">
        <select name="type" class="form-select form-select-sm w-auto" aria-label="Message type">
          @foreach (\App\Models\SmsLog::TYPES as $key => $label)<option value="{{ $key }}" @selected(old('type', 'promotion') === $key)>{{ $label }}</option>@endforeach
        </select>
        <button class="btn btn-primary" @disabled(! $configured)>{!! icon('send') !!} Send SMS</button>
      </div>
    </form>
  </section>

  <section class="dcard">
    <div class="dcard-head">
      <h2 class="dcard-title with-ico">{!! icon('file-text') !!} SMS Templates</h2>
      <button type="button" class="btn btn-sm btn-soft" data-bs-toggle="modal" data-bs-target="#tplModal" data-tpl-new>Add Template {!! icon('plus') !!}</button>
    </div>
    <ul class="tpl-list">
      @forelse ($templates as $t)
        <li>
          <div class="tpl-text"><strong>{{ $t->name }}</strong><span>{{ \Illuminate\Support\Str::limit($t->body, 70) }}</span></div>
          <div class="tpl-act">
            <button type="button" class="ibtn" title="Edit" data-bs-toggle="modal" data-bs-target="#tplModal" data-tpl="{{ json_encode(['id' => $t->id, 'name' => $t->name, 'event' => $t->event, 'body' => $t->body]) }}">{!! icon('pen') !!}</button>
            <form method="POST" action="{{ route('admin.sms.templates.delete', $t) }}" onsubmit="return confirm('Delete this template?')">@csrf @method('DELETE')<button class="ibtn ibtn-danger" title="Delete">{!! icon('trash') !!}</button></form>
          </div>
        </li>
      @empty
        <li class="dempty">No templates yet.</li>
      @endforelse
    </ul>
  </section>

  <section class="dcard dcard-tint">
    <h2 class="dcard-title with-ico">{!! icon('settings') !!} Automation (Auto SMS)</h2>
    <form method="POST" action="{{ route('admin.sms.automation') }}" data-autosave>
      @csrf
      <ul class="auto-list">
        @foreach (\App\Models\SmsTemplate::EVENTS as $event => [$label, $when])
          @php $hasTpl = $templates->contains('event', $event); @endphp
          <li>
            <span class="auto-ico">{!! icon($autoIcons[$event]) !!}</span>
            <span class="auto-text"><strong>{{ $label }}</strong><span>{{ $hasTpl ? $when : 'Needs a template set to this event' }}</span></span>
            <label class="form-check form-switch m-0"><input class="form-check-input" type="checkbox" name="{{ $event }}" value="1" @checked(setting('sms_auto_'.$event) === '1') @disabled(! $hasTpl) aria-label="{{ $label }}"></label>
          </li>
        @endforeach
      </ul>
      <noscript><button class="btn btn-primary btn-sm mt-2">Save</button></noscript>
    </form>
  </section>
</div>

<div class="agrid agrid-2">
  <section class="dcard dcard-flush">
    <div class="dcard-head"><h2 class="dcard-title with-ico">{!! icon('file-text') !!} Recent SMS Logs</h2></div>
    <div class="table-responsive">
      <table class="dtable">
        <thead><tr><th>Date &amp; Time</th><th>Mobile Number</th><th>Message (Preview)</th><th>Type</th><th>Status</th></tr></thead>
        <tbody>
          @forelse ($logs as $l)
            <tr>
              <td class="text-nowrap">{{ $l->created_at->timezone('Asia/Dhaka')->format('M j, Y, h:i A') }}</td>
              <td class="text-nowrap">+{{ $l->phone }}</td>
              <td class="cell-clip" title="{{ $l->response }}">{{ \Illuminate\Support\Str::limit($l->message, 40) }}</td>
              <td><span class="tag {{ $typeClass[$l->type] ?? 't-grey' }}">{{ \App\Models\SmsLog::TYPES[$l->type] ?? $l->type }}</span></td>
              <td><span class="st {{ $l->status === 'sent' ? 'st-green' : 'st-pink' }}">{{ $l->status === 'sent' ? 'Delivered' : 'Failed' }}</span></td>
            </tr>
          @empty
            <tr><td colspan="5" class="dempty">No SMS sent yet.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </section>

  <section class="dcard">
    <div class="dcard-head"><h2 class="dcard-title with-ico">{!! icon('chart') !!} SMS Usage <span class="dcard-note">(Last 30 Days)</span></h2><strong class="usage-total">{{ number_format($usage->sum('n')) }} SMS</strong></div>
    <div id="smsUsage"></div>
  </section>
</div>

<div class="modal fade" id="tplModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form class="modal-content" method="POST" action="{{ route('admin.sms.templates.save') }}">
      @csrf
      <input type="hidden" name="id" data-tpl-field="id">
      <div class="modal-header"><h5 class="modal-title">SMS template</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
      <div class="modal-body">
        <div class="mb-3"><label class="form-label" for="tpl-name">Name</label><input id="tpl-name" class="form-control" name="name" required maxlength="80" data-tpl-field="name"></div>
        <div class="mb-3"><label class="form-label" for="tpl-event">Send automatically on</label>
          <select id="tpl-event" class="form-select" name="event" data-tpl-field="event"><option value="">Nothing (manual template)</option>@foreach (\App\Models\SmsTemplate::EVENTS as $k => [$label]) <option value="{{ $k }}">{{ $label }}</option>@endforeach</select></div>
        <div class="mb-2"><label class="form-label" for="tpl-body">Message</label><textarea id="tpl-body" class="form-control" name="body" rows="4" required maxlength="900" data-tpl-field="body"></textarea></div>
        <div class="form-hint">Placeholders: {{ implode(' ', \App\Models\SmsTemplate::PLACEHOLDERS) }}</div>
      </div>
      <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary">Save template</button></div>
    </form>
  </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/apexcharts@3.54.1/dist/apexcharts.min.js"></script>
<script nonce="{{ $cspNonce ?? '' }}">
(function () {
  var form = document.querySelector('[data-sms-form]');
  form.querySelectorAll('[data-sms-mode]').forEach(function (r) {
    r.addEventListener('change', function () {
      form.querySelectorAll('[data-sms-pane]').forEach(function (p) { p.hidden = p.dataset.smsPane !== r.value; });
    });
  });
  var text = form.querySelector('[data-sms-text]'), count = form.querySelector('[data-sms-count]');
  var update = function () {
    var v = text.value, uni = /[^\x00-\x7F]/.test(v), len = v.length;
    var per = uni ? 70 : 160, parts = len === 0 ? 1 : (len <= per ? 1 : Math.ceil(len / (uni ? 67 : 153)));
    count.textContent = len + ' / ' + (parts * (len <= per ? per : (uni ? 67 : 153))) + ' (' + parts + ' SMS' + (uni ? ', Unicode' : '') + ')';
  };
  text.addEventListener('input', update); update();
  form.querySelectorAll('[data-sms-insert]').forEach(function (b) {
    b.addEventListener('click', function () {
      var s = text.selectionStart || text.value.length;
      text.value = text.value.slice(0, s) + b.dataset.smsInsert + text.value.slice(text.selectionEnd || s);
      text.focus(); update();
    });
  });
  // Automation switches save as soon as they change.
  var auto = document.querySelector('[data-autosave]');
  auto.addEventListener('change', function () { auto.submit(); });
  // Template modal: blank for new, filled for edit.
  var modal = document.getElementById('tplModal');
  modal.addEventListener('show.bs.modal', function (e) {
    var data = e.relatedTarget && e.relatedTarget.dataset.tpl ? JSON.parse(e.relatedTarget.dataset.tpl) : { id: '', name: '', event: '', body: '' };
    modal.querySelectorAll('[data-tpl-field]').forEach(function (f) { f.value = data[f.dataset.tplField] || ''; });
  });
  new ApexCharts(document.getElementById('smsUsage'), {
    chart: { type: 'bar', height: 260, toolbar: { show: false }, fontFamily: 'inherit' },
    series: [{ name: 'SMS', data: @json($usage->pluck('n')) }],
    xaxis: { categories: @json($usage->pluck('d')), tickAmount: 10, labels: { rotate: 0, hideOverlappingLabels: true, style: { colors: '#6b7280' } }, axisBorder: { show: false }, axisTicks: { show: false } },
    yaxis: { min: 0, forceNiceScale: true, labels: { style: { colors: '#6b7280' } } },
    colors: ['#7BC48A'], plotOptions: { bar: { columnWidth: '62%', borderRadius: 2 } },
    dataLabels: { enabled: false }, grid: { borderColor: '#eef0ee' }
  }).render();
})();
</script>
@endpush
