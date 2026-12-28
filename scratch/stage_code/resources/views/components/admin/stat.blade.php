{{-- One soft tinted stat card (same look as the dashboard KPIs). --}}
@props(['label', 'value', 'icon' => 'chart', 'tone' => 'green', 'note' => null, 'noteTone' => 'up'])
<div class="kpi kpi-{{ $tone }}">
    <span class="kpi-ico">{!! icon($icon) !!}</span>
    <div>
        <div class="kpi-label">{{ $label }}</div>
        <div class="kpi-value">{{ $value }}</div>
        @if ($note !== null)<span class="kpi-pill kpi-pill-{{ $noteTone }}">{{ $note }}</span>@endif
        {{ $slot }}
    </div>
</div>
