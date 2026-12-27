{{-- Horizontal bar list: one series, one hue, value labelled at the end. $rows = label => value; $format = 'count'|'money' --}}
@php
    $max = max((float) collect($rows)->max(), 1);
    $fmt = fn ($v) => ($format ?? 'count') === 'money' ? school_currency().' '.number_format((float) $v, 2) : number_format((float) $v);
@endphp
@forelse($rows as $label => $value)
<div class="py-1" title="{{ $label }}: {{ $fmt($value) }}">
    <div class="flex justify-between gap-3 text-xs">
        <span class="text-gray-700 dark:text-gray-200 truncate">{{ $label }}</span>
        <span class="tabular-nums text-gray-500 dark:text-gray-400 flex-shrink-0">{{ $fmt($value) }}</span>
    </div>
    <div class="h-1.5 mt-1 rounded-full bg-gray-100 dark:bg-white/10">
        <div class="h-full rounded-full bg-emerald-600 dark:bg-emerald-400" style="width: {{ max(2, round((float) $value / $max * 100)) }}%"></div>
    </div>
</div>
@empty
<p class="text-sm text-gray-400">{{ $empty ?? 'No data yet.' }}</p>
@endforelse
