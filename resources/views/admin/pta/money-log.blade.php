@extends('layouts.app')
@section('page_title', 'PTA · Money log')
@section('breadcrumb')<a href="{{ route('admin.pta.index') }}" class="hover:underline" style="color:var(--primary)">PTA</a><span class="mx-2">/</span><a href="{{ route('admin.pta.finance') }}" class="hover:underline" style="color:var(--primary)">Finance</a><span class="mx-2">/</span><span>Money log</span>@endsection

@include('admin.pta._styles')

@php
    $cur   = school_currency();
    $money = fn ($v) => $cur.' '.number_format((float) $v, (float) $v == floor((float) $v) ? 0 : 2);
    $filtered = $f['q'] !== '' || $f['action'] || $f['by'] || $f['from'] || $f['to'];
    $query = array_filter(['q' => $f['q'], 'action' => $f['action'], 'by' => $f['by'], 'from' => $f['from']?->toDateString(), 'to' => $f['to']?->toDateString()]);
    $tone  = ['payment' => 'var(--ax-green)', 'payment_online' => 'var(--ax-green)', 'payment_reversed' => 'var(--ax-red)', 'bill_cancelled' => 'var(--ax-red)', 'fines_cancelled' => 'var(--ax-red)', 'waived' => 'var(--ax-amber)', 'plan_cancelled' => 'var(--ax-amber)'];
@endphp

@section('content')
<div class="ax">
<div class="ax-head">
    <div>
        <div class="ax-eyebrow">PTA · Finance</div>
        <h1 class="ax-title">Money log</h1>
        <div class="ax-head-sub">Who did what with PTA money: payments and reversals, bills sent and cancelled, fines, waivers and instalment plans. Entries can’t be edited.</div>
    </div>
    <div class="ax-tools">
        <a href="{{ route('admin.pta.money-log.export', $query) }}" class="ax-tb">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>Export
        </a>
        <a href="{{ route('admin.pta.payments') }}" class="ax-tb">Payments</a>
    </div>
</div>

@include('admin.pta._nav')

<section class="ax-card" style="overflow:hidden">
    <form method="GET" action="{{ route('admin.pta.money-log') }}" class="ax-bar">
        <label class="ax-in">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11A6 6 0 115 11a6 6 0 0112 0z"/></svg>
            <input type="search" name="q" value="{{ $f['q'] }}" placeholder="Search, e.g. a name or receipt number" aria-label="Search the log">
        </label>
        <select name="action" class="ax-sel {{ $f['action'] ? 'on' : '' }}" aria-label="Action" onchange="this.form.submit()">
            <option value="">Every action</option>
            @foreach(\App\Models\PtaMoneyLog::ACTIONS as $k => $v)<option value="{{ $k }}" @selected($f['action'] === $k)>{{ $v }}</option>@endforeach
        </select>
        @if($people->isNotEmpty())
        <select name="by" class="ax-sel {{ $f['by'] ? 'on' : '' }}" aria-label="By" onchange="this.form.submit()">
            <option value="">Anyone</option>
            @foreach($people as $u)<option value="{{ $u->id }}" @selected($f['by'] === $u->id)>{{ $u->name }}</option>@endforeach
        </select>
        @endif
        <input type="date" name="from" value="{{ $f['from']?->toDateString() }}" class="ax-sel" aria-label="From">
        <input type="date" name="to" value="{{ $f['to']?->toDateString() }}" class="ax-sel" aria-label="To">
        <button type="submit" class="ax-tb">Filter</button>
        @if($filtered)<a href="{{ route('admin.pta.money-log') }}" class="ax-link" style="font-size:12.5px">Clear</a>@endif
    </form>

    @if($entries->isEmpty())
    <div class="pt-none" style="padding:24px"><b>{{ $filtered ? 'Nothing matches' : 'Nothing logged yet' }}</b>@unless($filtered)Payments, bills, fines and waivers appear here as they happen.@endunless</div>
    @else
    <div style="overflow-x:auto">
    <table class="ax-table">
        <thead><tr><th>When</th><th>What</th><th>Amount</th><th class="h-md">By</th></tr></thead>
        <tbody>
        @foreach($entries as $e)
        <tr style="cursor:default">
            <td style="white-space:nowrap"><div class="ax-name" style="font-size:12.8px">{{ $e->created_at?->format('j M Y') }}</div><div class="ax-meta">{{ $e->created_at?->format('g:ia') }}</div></td>
            <td><span class="ax-tag" style="color:{{ $tone[$e->action] ?? 'inherit' }}">{{ \App\Models\PtaMoneyLog::ACTIONS[$e->action] ?? $e->action }}</span><div class="ax-meta" style="margin-top:3px;white-space:normal">{{ $e->subject }}</div></td>
            <td><span class="pt-amt">{{ $e->amount !== null ? $money($e->amount) : '—' }}</span></td>
            <td class="h-md"><span class="ax-sub" style="margin:0">{{ $e->user?->name ?? ($e->action === 'payment_online' ? 'Parent, online' : 'System') }}</span></td>
        </tr>
        @endforeach
        </tbody>
    </table>
    </div>
    @if($entries->hasPages())<div class="ax-pager"><span>Page {{ $entries->currentPage() }} of {{ $entries->lastPage() }}</span>{{ $entries->links() }}</div>@endif
    @endif
</section>
</div>
@endsection
