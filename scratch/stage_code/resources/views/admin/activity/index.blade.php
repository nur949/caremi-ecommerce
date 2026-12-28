@extends('admin.layout')
@section('title', 'Working History')

@php
  $roleTone = fn ($label) => ['t-green', 't-blue', 't-pink', 't-purple', 't-yellow'][abs(crc32((string) $label)) % 5];
  $modIcons = ['Orders' => 'cart', 'Products' => 'cube', 'Catalogue' => 'grid', 'Customers' => 'users', 'Content' => 'image', 'Promotions' => 'tag', 'Settings' => 'settings', 'Account' => 'login', 'Users' => 'user', 'Roles' => 'shield'];
  $q = request()->except(['tab', 'page', 'lpage']);
  $tabs = collect(\App\Http\Controllers\Admin\ActivityController::TABS)->map(fn ($t, $k) => [$t[0], $t[1], route('admin.activity.index', $q + ['tab' => $k])])->all();
@endphp

@section('content')
<x-admin.head title="Role-wise Working History" sub="Track team activities, account access and task history by user and role." icon="users" :crumbs="['Users & Roles' => route('admin.users.index'), 'Working History' => null]" />

<div class="kpi-grid kpi-grid-5">
  <x-admin.stat label="Total Users" :value="$stats['users']" icon="users" tone="blue" />
  <x-admin.stat label="Active Users" :value="$stats['active']" icon="layers" tone="green" />
  <x-admin.stat label="Roles" :value="$stats['roles']" icon="shield-check" tone="amber" />
  <x-admin.stat label="Total Activities (30 Days)" :value="number_format($stats['activities'])" icon="clipboard" tone="blue" />
  <x-admin.stat label="Login Sessions" :value="number_format($stats['logins'])" icon="login" tone="purple" />
</div>

<div class="agrid agrid-work">
  <div class="min-w-0">
    <x-admin.tabs :tabs="$tabs" :active="$tab" />

    <form method="GET" class="dcard filter-bar">
      <input type="hidden" name="tab" value="{{ $tab }}">
      <label>User<select name="user" class="form-select"><option value="">All Users</option>@foreach ($users as $u)<option value="{{ $u->id }}" @selected((int) request('user') === $u->id)>{{ $u->name }}</option>@endforeach</select></label>
      <label>Role<select name="role" class="form-select"><option value="">All Roles</option>@foreach ($roles as $r)<option value="{{ $r->id }}" @selected((int) request('role') === $r->id)>{{ $r->name }}</option>@endforeach</select></label>
      <label>Module<select name="module" class="form-select"><option value="">All Activities</option>@foreach ($modules as $m)<option value="{{ $m }}" @selected(request('module') === $m)>{{ $m }}</option>@endforeach</select></label>
      <label>From<input type="date" name="from" class="form-control" value="{{ $from->format('Y-m-d') }}"></label>
      <label>To<input type="date" name="to" class="form-control" value="{{ $to->format('Y-m-d') }}"></label>
      <div class="filter-act"><button class="btn btn-outline-secondary">Apply</button><a href="{{ route('admin.activity.export', request()->query()) }}" class="btn btn-primary">{!! icon('download') !!} Export</a></div>
    </form>

    @if ($tab === 'activity')
      <section class="dcard dcard-flush">
        <div class="dcard-head"><h2 class="dcard-title with-ico">{!! icon('list') !!} Working History / Activity Log</h2><span class="dcard-note">Showing {{ $activities->firstItem() ?? 0 }} to {{ $activities->lastItem() ?? 0 }} of {{ $activities->total() }} activities</span></div>
        <div class="table-responsive">
          <table class="dtable">
            <thead><tr><th>Date &amp; Time</th><th>User</th><th>Role</th><th>Activity / Action</th><th>Module</th><th>Details (Summary)</th><th>IP Address</th></tr></thead>
            <tbody>
              @forelse ($activities as $a)
                @php $role = $a->user?->role_label ?? 'Removed user'; @endphp
                <tr>
                  <td class="text-nowrap">{{ $a->created_at->timezone('Asia/Dhaka')->format('M j, Y, h:i A') }}</td>
                  <td><span class="who"><span class="avatar-dot">{{ strtoupper(mb_substr($a->user?->name ?? '?', 0, 1)) }}</span>{{ $a->user?->name ?? 'Removed user' }}</span></td>
                  <td><span class="tag {{ $roleTone($role) }}">{{ $role }}</span></td>
                  <td class="text-nowrap">{{ $a->action }}</td>
                  <td class="text-nowrap"><span class="mod">{!! icon($modIcons[$a->module] ?? 'grid') !!}{{ $a->module }}</span></td>
                  <td class="cell-clip">{{ $a->details }}</td>
                  <td class="text-nowrap">{{ $a->ip }}</td>
                </tr>
              @empty
                <tr><td colspan="7" class="dempty">No activity in this range. Every change made in the admin is recorded here.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
        <div class="table-foot">
          <form method="GET">@foreach (request()->except('per', 'page') as $k => $v)<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endforeach
            <label class="small">Rows per page <select name="per" class="form-select form-select-sm d-inline-block w-auto" onchange="this.form.submit()"><option value="10">10</option><option value="25" @selected((int) request('per') === 25)>25</option></select></label></form>
          {{ $activities->links() }}
        </div>
      </section>
    @elseif ($tab === 'summary')
      <section class="dcard dcard-flush">
        <div class="dcard-head"><h2 class="dcard-title with-ico">{!! icon('layers') !!} Role-wise Summary</h2></div>
        <div class="table-responsive">
          <table class="dtable">
            <thead><tr><th>Role</th><th class="num">People active</th><th class="num">Activities</th><th>Last activity</th></tr></thead>
            <tbody>
              @forelse ($summary as $s)
                <tr><td><span class="tag {{ $roleTone($s->role) }}">{{ $s->role }}</span></td><td class="num">{{ $s->people }}</td><td class="num">{{ number_format($s->total) }}</td><td>{{ \Illuminate\Support\Carbon::parse($s->last_at)->timezone('Asia/Dhaka')->format('M j, Y, h:i A') }}</td></tr>
              @empty
                <tr><td colspan="4" class="dempty">No activity in this range.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </section>
    @else
      <section class="dcard dcard-flush">
        <div class="dcard-head"><h2 class="dcard-title with-ico">{!! icon('login') !!} Login History</h2></div>
        <div class="table-responsive">
          <table class="dtable">
            <thead><tr><th>Date &amp; Time</th><th>User</th><th>Role</th><th>IP Address</th><th>Device</th></tr></thead>
            <tbody>
              @forelse ($logins as $l)
                <tr>
                  <td class="text-nowrap">{{ $l->created_at->timezone('Asia/Dhaka')->format('M j, Y, h:i A') }}</td>
                  <td>{{ $l->user?->name }}</td>
                  <td><span class="tag {{ $roleTone($l->user?->role_label) }}">{{ $l->user?->role_label }}</span></td>
                  <td>{{ $l->ip }}</td>
                  <td class="cell-clip" title="{{ $l->user_agent }}">{{ \Illuminate\Support\Str::limit($l->user_agent, 60) }}</td>
                </tr>
              @empty
                <tr><td colspan="5" class="dempty">No sign-ins in this range.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
        @if ($logins->hasPages())<div class="table-foot">{{ $logins->links() }}</div>@endif
      </section>
    @endif
  </div>

  <aside class="seo-side">
    @if ($selected)
      <section class="dcard">
        <h2 class="dcard-title with-ico">{!! icon('user') !!} Employee Details</h2>
        <div class="emp">
          <span class="cust-avatar sm">{{ strtoupper(mb_substr($selected->name, 0, 1)) }}</span>
          <div class="emp-text">
            <strong>{{ $selected->name }}</strong> <span class="st {{ $selected->last_login_at && $selected->last_login_at->gte(now()->subDays(30)) ? 'st-green' : 'st-grey' }}">{{ $selected->last_login_at && $selected->last_login_at->gte(now()->subDays(30)) ? 'Active' : 'Inactive' }}</span>
            <span class="tag t-grey">{{ $selected->role_label }}</span>
            <span>{!! icon('mail') !!} {{ $selected->email }}</span>
          </div>
        </div>
      </section>
      <section class="dcard">
        <div class="dcard-head"><h2 class="dcard-title with-ico">{!! icon('shield-check') !!} Role &amp; Permissions</h2><span class="tag t-blue">{{ $selected->role_label }}</span></div>
        @if ($selected->is_admin)
          <p class="dcard-lead m-0">Full system access.</p>
        @else
          <ul class="perm-list">@forelse ($permissions as $p)<li>{!! icon('check') !!} {{ \Illuminate\Support\Str::headline($p) }}</li>@empty<li class="dempty">No permissions.</li>@endforelse</ul>
        @endif
      </section>
      <section class="dcard">
        <h2 class="dcard-title with-ico">{!! icon('chart') !!} Work Summary <span class="dcard-note">(Last 30 Days)</span></h2>
        <div class="work-grid">
          @foreach (['Orders' => ['cart', 'kpi-green'], 'Products' => ['cube', 'kpi-amber'], 'Content' => ['file-text', 'kpi-purple'], 'Settings' => ['settings', 'kpi-blue']] as $m => [$ico, $tone])
            <div class="work-cell {{ $tone }}">{!! icon($ico) !!}<span>{{ $m }}</span><strong>{{ number_format($work[$m] ?? 0) }}</strong></div>
          @endforeach
        </div>
      </section>
      <section class="dcard">
        <h2 class="dcard-title with-ico">{!! icon('clock') !!} Recent Activities</h2>
        <ol class="vline">@forelse ($recent as $r)<li><strong>{{ $r->action }}{{ $r->details ? ': '.$r->details : '' }}</strong><span>{{ $r->created_at->timezone('Asia/Dhaka')->format('M j, Y, h:i A') }}</span></li>@empty<li class="dempty">No activity yet.</li>@endforelse</ol>
      </section>
    @else
      <section class="dcard">
        <h2 class="dcard-title with-ico">{!! icon('user') !!} Employee Details</h2>
        <p class="dcard-lead">Pick a user in the filter to see their role, permissions, work summary and recent activity.</p>
        <ul class="mini-list">
          @foreach ($users->take(8) as $u)
            <li><span class="avatar-dot">{{ strtoupper(mb_substr($u->name, 0, 1)) }}</span><span class="mini-text"><strong><a href="{{ route('admin.activity.index', ['user' => $u->id]) }}">{{ $u->name }}</a></strong><span>{{ $u->role_label }}</span></span><span class="small text-secondary">{{ $u->last_login_at?->diffForHumans() ?? 'Never signed in' }}</span></li>
          @endforeach
        </ul>
      </section>
    @endif
  </aside>
</div>
@endsection
