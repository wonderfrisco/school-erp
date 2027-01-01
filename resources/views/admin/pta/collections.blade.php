@extends('layouts.app')
@section('page_title', 'PTA · Who owes')
@section('breadcrumb')<a href="{{ route('admin.pta.index') }}" class="hover:underline" style="color:var(--primary)">PTA</a><span class="mx-2">/</span><a href="{{ route('admin.pta.finance') }}" class="hover:underline" style="color:var(--primary)">Finance</a><span class="mx-2">/</span><span>Who owes</span>@endsection

@include('admin.pta._styles')

@php
    $cur   = school_currency();
    $money = fn ($v) => $cur.' '.number_format((float) $v, (float) $v == floor((float) $v) ? 0 : 2);
    $t     = $report['total'];
    $url   = fn (array $q) => route('admin.pta.collections', array_merge(['by' => $by, 'bills' => $bills], $q));
@endphp

@section('content')
<div class="ax">
<div class="ax-head">
    <div>
        <div class="ax-eyebrow">PTA · Finance</div>
        <h1 class="ax-title">Who owes, by group</h1>
        <div class="ax-head-sub">Billed, collected and still owed per {{ strtolower(\App\Services\PtaBillingService::GROUP_BY[$by]) }}</div>
    </div>
    <div class="ax-tools">
        <a href="{{ route('admin.pta.collections.export', ['by' => $by, 'bills' => $bills]) }}" class="ax-tb">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>Export
        </a>
        <button type="button" class="ax-tb" onclick="window.print()">Print</button>
    </div>
</div>

@include('admin.pta._nav')

<div class="ax-kpis">
    <div class="ax-kpi"><div class="ax-kpi-l">Billed</div><div class="ax-kpi-v">{{ $money($t['billed']) }}</div><div class="ax-kpi-f">{{ number_format($t['parents']) }} parents</div></div>
    <div class="ax-kpi"><div class="ax-kpi-l">Collected</div><div class="ax-kpi-v">{{ $money($t['paid']) }}</div><div class="ax-meter"><span style="width:{{ $t['pct'] }}%"></span></div><div class="ax-kpi-f">{{ $t['pct'] }}% of what is due</div></div>
    <div class="ax-kpi"><div class="ax-kpi-l">Still owed</div><div class="ax-kpi-v" style="color:var(--ax-red)">{{ $money($t['owed']) }}</div><div class="ax-kpi-f">{{ number_format($t['owing']) }} {{ Str::plural('parent', $t['owing']) }}@if($t['arrears'] > 0) · {{ $money($t['arrears']) }} from earlier terms @endif</div></div>
    @if($t['waived'] > 0)<div class="ax-kpi"><div class="ax-kpi-l">Waived</div><div class="ax-kpi-v">{{ $money($t['waived']) }}</div><div class="ax-kpi-f">Fines let off</div></div>@endif
</div>

<section class="ax-card" style="overflow:hidden">
    <div class="ax-views" style="padding:12px 14px 0">
        @foreach(\App\Services\PtaBillingService::GROUP_BY as $k => $l)
        <a href="{{ $url(['by' => $k]) }}" class="ax-view {{ $by === $k ? 'on' : '' }}">{{ $l }}</a>
        @endforeach
    </div>
    <div class="ax-bar">
        @foreach(\App\Services\PtaBillingService::BILLS as $k => $l)
        <a href="{{ $url(['bills' => $k]) }}" class="ax-tb ax-tb-sm {{ $bills === $k ? 'ax-tb-primary' : '' }}">{{ $l }}</a>
        @endforeach
    </div>
    @if(! $report['rows'])
    <div class="pt-none" style="padding:24px"><b>No bills yet</b>Bill parents from <a href="{{ route('admin.pta.bulk-dues') }}" class="ax-link">Bill dues</a>.</div>
    @else
    <div style="overflow-x:auto">
    <table class="ax-table">
        <thead><tr><th>{{ \App\Services\PtaBillingService::GROUP_BY[$by] }}</th><th>Parents</th><th>Billed</th><th>Collected</th><th>Owed</th><th class="h-md">Owing</th></tr></thead>
        <tbody>
        @foreach($report['rows'] as $r)
        <tr style="cursor:default">
            <td><span class="ax-name">{{ $r['name'] }}</span></td>
            <td><span class="pt-amt">{{ number_format($r['parents']) }}</span></td>
            <td><span class="pt-amt">{{ $money($r['billed']) }}</span>@if($r['waived'] > 0)<div class="ax-meta">{{ $money($r['waived']) }} waived</div>@endif</td>
            <td style="min-width:150px">
                <div style="display:flex;justify-content:space-between;font-size:12.5px"><b>{{ $money($r['paid']) }}</b><span style="color:var(--ax-muted)">{{ $r['pct'] }}%</span></div>
                <div class="pt-pb" style="margin-top:5px"><span style="width: {{ $r['pct'] }}%;{{ $r['pct'] >= 80 ? 'background:var(--ax-green)' : '' }}"></span></div>
            </td>
            <td><span class="pt-amt" style="{{ $r['owed'] > 0 ? 'color:var(--ax-red)' : 'color:var(--ax-faint)' }}">{{ $r['owed'] > 0 ? $money($r['owed']) : '—' }}</span>@if($r['arrears'] > 0)<div class="ax-meta">{{ $money($r['arrears']) }} earlier terms</div>@endif</td>
            <td class="h-md"><span class="ax-sub" style="margin:0">{{ number_format($r['owing']) }} of {{ number_format($r['parents']) }}</span></td>
        </tr>
        @endforeach
        <tr style="cursor:default;font-weight:700;background:var(--ax-surface-2)">
            <td>All parents</td><td>{{ number_format($t['parents']) }}</td><td>{{ $money($t['billed']) }}</td><td>{{ $money($t['paid']) }} ({{ $t['pct'] }}%)</td><td>{{ $money($t['owed']) }}</td><td class="h-md">{{ number_format($t['owing']) }}</td>
        </tr>
        </tbody>
    </table>
    </div>
    @if($report['overlap'])<p class="pt-help" style="padding:0 16px 14px">A parent with children in more than one {{ strtolower(\App\Services\PtaBillingService::GROUP_BY[$by]) }} shows in each, so the groups can add up to more than “All parents”. To chase a group, open <a href="{{ route('admin.pta.members', ['dues' => 'owing']) }}" class="ax-link">Members</a> and filter by it.</p>@endif
    @endif
</section>
</div>
@endsection
