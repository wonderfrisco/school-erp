@extends('layouts.app')
@section('page_title', 'PTA · Meeting fines')
@section('breadcrumb')<a href="{{ route('admin.pta.index') }}" class="hover:underline" style="color:var(--primary)">PTA</a><span class="mx-2">/</span><a href="{{ route('admin.pta.finance') }}" class="hover:underline" style="color:var(--primary)">Finance</a><span class="mx-2">/</span><span>Meeting fines</span>@endsection

@include('admin.pta._styles')

@php
    $cur   = school_currency();
    $money = fn ($v) => $cur.' '.number_format((float) $v, (float) $v == floor((float) $v) ? 0 : 2);
    $sum   = fn ($k) => (float) $rows->sum($k);
    $due   = $sum('charged') - $sum('waived');
    $pct   = $due > 0 ? (int) floor($sum('paid') / $due * 100) : 0;
@endphp

@section('content')
<div class="ax">
<div class="ax-head">
    <div>
        <div class="ax-eyebrow">PTA · Finance</div>
        <h1 class="ax-title">Meeting fines</h1>
        <div class="ax-head-sub">Fines for missing or coming late to meetings: charged, paid, waived and still owed</div>
    </div>
    <div class="ax-tools">
        @if($rows->isNotEmpty())
        <a href="{{ route('admin.pta.fines.report.export') }}" class="ax-tb">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>Export
        </a>
        @endif
        <a href="{{ route('admin.pta.settings') }}#fines" class="ax-tb">Fine settings</a>
    </div>
</div>

@include('admin.pta._nav')

<div class="ax-kpis">
    <div class="ax-kpi"><div class="ax-kpi-l">Charged</div><div class="ax-kpi-v">{{ $money($sum('charged')) }}</div><div class="ax-kpi-f">{{ number_format($sum('fined')) }} fines at {{ number_format($rows->count()) }} {{ Str::plural('meeting', $rows->count()) }}</div></div>
    <div class="ax-kpi"><div class="ax-kpi-l">Paid</div><div class="ax-kpi-v">{{ $money($sum('paid')) }}</div><div class="ax-meter"><span style="width:{{ $pct }}%"></span></div><div class="ax-kpi-f">{{ $pct }}% of fines not waived</div></div>
    <div class="ax-kpi"><div class="ax-kpi-l">Still owed</div><div class="ax-kpi-v" style="color:var(--ax-red)">{{ $money($sum('owed')) }}</div><div class="ax-kpi-f">&nbsp;</div></div>
    <div class="ax-kpi"><div class="ax-kpi-l">Waived</div><div class="ax-kpi-v">{{ $money($sum('waived')) }}</div><div class="ax-kpi-f">{{ number_format($sum('waived_count')) }} {{ Str::plural('fine', (int) $sum('waived_count')) }} let off</div></div>
</div>

<section class="ax-card" style="overflow:hidden">
    @if($rows->isEmpty())
    <div class="pt-none" style="padding:24px"><b>No fines yet</b>
        @if($fines['absent'] > 0 || $fines['late'] > 0)After a meeting is completed, charge its fines from the meeting page.@else Set fine amounts under <a href="{{ route('admin.pta.settings') }}" class="ax-link">PTA → Settings → Meeting fines</a>.@endif
    </div>
    @else
    <div style="overflow-x:auto">
    <table class="ax-table">
        <thead><tr><th>Meeting</th><th>Fined</th><th>Charged</th><th>Paid</th><th class="h-md">Waived</th><th>Owed</th></tr></thead>
        <tbody>
        @foreach($rows as $r)
        <tr onclick="location.href='{{ route('admin.pta.finance', ['bill' => 'fines', 'meeting' => $r->id]) }}'">
            <td><div class="ax-name">{{ $r->title }}</div><div class="ax-meta">{{ \Carbon\Carbon::parse($r->meeting_date)->format('D j M Y') }} · {{ $types[$r->type] ?? $r->type }}</div></td>
            <td><span class="pt-amt">{{ number_format($r->fined) }}</span><div class="ax-meta">{{ $r->absent }} absent · {{ $r->late }} late</div></td>
            <td><span class="pt-amt">{{ $money($r->charged) }}</span></td>
            <td><span class="pt-amt">{{ $money($r->paid) }}</span></td>
            <td class="h-md"><span class="pt-amt">{{ $r->waived > 0 ? $money($r->waived) : '—' }}</span></td>
            <td><span class="pt-amt" style="{{ $r->owed > 0 ? 'color:var(--ax-red)' : 'color:var(--ax-faint)' }}">{{ $r->owed > 0 ? $money($r->owed) : '—' }}</span></td>
        </tr>
        @endforeach
        </tbody>
    </table>
    </div>
    @endif
</section>
</div>
@endsection
