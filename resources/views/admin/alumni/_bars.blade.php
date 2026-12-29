{{-- Horizontal bar list: one series, one hue, value labelled at the end. $rows = label => value; $format = 'count'|'money'; $of = total for a share --}}
@php
    $max = max((float) collect($rows)->max(), 1);
    $fmt = fn ($v) => ($format ?? 'count') === 'money' ? school_currency().' '.number_format((float) $v, 2) : number_format((float) $v);
@endphp
@forelse($rows as $label => $value)
<div class="an-hb" title="{{ $label }}: {{ $fmt($value) }}">
    <div class="an-hb-h">
        <span>{{ $label }}</span>
        <span>{{ $fmt($value) }}@if(! empty($of))<small> · {{ (int) round((float) $value / max($of, 1) * 100) }}%</small>@endif</span>
    </div>
    <div class="an-hb-b"><span style="width: {{ max(2, round((float) $value / $max * 100)) }}%"></span></div>
</div>
@empty
<div class="an-empty">{{ $empty ?? 'No data yet.' }}</div>
@endforelse
