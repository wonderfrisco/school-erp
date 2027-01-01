{{-- An instalment plan's parts, for the office and the parent portal. Needs $progress and $money. --}}
@php
    $stateText = ['paid' => 'Paid', 'partial' => 'Part paid', 'due' => 'Due soon', 'overdue' => 'Overdue', 'upcoming' => 'Upcoming'];
    $stateColor = ['paid' => '#047857', 'partial' => '#b45309', 'due' => '#b45309', 'overdue' => '#b91c1c', 'upcoming' => '#64748b'];
@endphp
<div style="height:6px;border-radius:99px;background:#e2e8f0;overflow:hidden;margin:2px 0 8px"><span style="display:block;height:100%;width:{{ $progress['pct'] }}%;background:#059669;border-radius:99px"></span></div>
<div style="font-size:12.5px;color:#64748b;margin-bottom:6px">{{ $money($progress['paid']) }} paid of {{ $money($progress['paid'] + $progress['left']) }}@if($progress['overdue'] > 0) · <b style="color:#b91c1c">{{ $money($progress['overdue']) }} overdue</b>@endif</div>
<ol style="list-style:none;margin:0;padding:0">
    @foreach($progress['parts'] as $n => $part)
    <li style="display:flex;align-items:center;gap:10px;padding:6px 0;border-top:1px solid rgba(148,163,184,.25);font-size:12.8px">
        <span style="width:20px;height:20px;border-radius:99px;display:grid;place-items:center;font-size:10.5px;font-weight:800;flex-shrink:0;color:#fff;background:{{ $stateColor[$part['state']] }}">{{ $n + 1 }}</span>
        <span style="flex:1;min-width:0">{{ $part['date']->format('D j M Y') }}</span>
        <span style="font-variant-numeric:tabular-nums;font-weight:700">{{ $money($part['amount']) }}</span>
        <span style="width:70px;text-align:right;font-size:11.5px;font-weight:700;color:{{ $stateColor[$part['state']] }}">{{ $stateText[$part['state']] }}</span>
    </li>
    @endforeach
</ol>
