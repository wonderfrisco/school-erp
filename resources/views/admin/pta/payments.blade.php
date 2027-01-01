@extends('layouts.app')
@section('page_title', 'PTA · Payments')
@section('breadcrumb')<a href="{{ route('admin.pta.index') }}" class="hover:underline" style="color:var(--primary)">PTA</a><span class="mx-2">/</span><a href="{{ route('admin.pta.finance') }}" class="hover:underline" style="color:var(--primary)">Finance</a><span class="mx-2">/</span><span>Payments</span>@endsection

@include('admin.pta._styles')

@php
    $cur    = school_currency();
    $money  = fn ($v) => $cur.' '.number_format((float) $v, (float) $v == floor((float) $v) ? 0 : 2);
    $ledger = app(\App\Services\PtaPaymentLedger::class);
    $filtered = $f['q'] !== '' || $f['how'] || $f['by'] || $f['from'] || $f['to'];
    $query  = array_filter(['q' => $f['q'], 'how' => $f['how'], 'by' => $f['by'], 'from' => $f['from']?->toDateString(), 'to' => $f['to']?->toDateString()]);
@endphp

@section('content')
<div class="ax" x-data="{ rev: null }" @keydown.escape.window="rev = null">
<div class="ax-head">
    <div>
        <div class="ax-eyebrow">PTA · Finance</div>
        <h1 class="ax-title">Payments</h1>
        <div class="ax-head-sub">Every payment at the office and online, with its receipt. {{ number_format($totals->n ?? 0) }} {{ Str::plural('payment', (int) ($totals->n ?? 0)) }} · {{ $money($totals->total ?? 0) }} received{{ $filtered ? ' (filtered)' : '' }}</div>
    </div>
    <div class="ax-tools">
        <a href="{{ route('admin.pta.payments.export', $query) }}" class="ax-tb">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>Export
        </a>
        <a href="{{ route('admin.pta.money-log') }}" class="ax-tb">Money log</a>
    </div>
</div>

@include('admin.pta._nav')

<section class="ax-card" style="overflow:hidden">
    <form method="GET" action="{{ route('admin.pta.payments') }}" class="ax-bar">
        <label class="ax-in">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11A6 6 0 115 11a6 6 0 0112 0z"/></svg>
            <input type="search" name="q" value="{{ $f['q'] }}" placeholder="Parent, phone or receipt number" aria-label="Search payments">
        </label>
        <select name="how" class="ax-sel {{ $f['how'] ? 'on' : '' }}" aria-label="How paid" onchange="this.form.submit()">
            <option value="">Office and online</option>
            <option value="office" @selected($f['how'] === 'office')>At the office</option>
            <option value="online" @selected($f['how'] === 'online')>Online</option>
            <option value="reversed" @selected($f['how'] === 'reversed')>Reversed</option>
        </select>
        @if($takers->isNotEmpty())
        <select name="by" class="ax-sel {{ $f['by'] ? 'on' : '' }}" aria-label="Taken by" onchange="this.form.submit()">
            <option value="">Anyone</option>
            @foreach($takers as $t)<option value="{{ $t->id }}" @selected($f['by'] === $t->id)>{{ $t->name }}</option>@endforeach
        </select>
        @endif
        <input type="date" name="from" value="{{ $f['from']?->toDateString() }}" class="ax-sel" aria-label="From">
        <input type="date" name="to" value="{{ $f['to']?->toDateString() }}" class="ax-sel" aria-label="To">
        <button type="submit" class="ax-tb">Filter</button>
        @if($filtered)<a href="{{ route('admin.pta.payments') }}" class="ax-link" style="font-size:12.5px">Clear</a>@endif
    </form>

    @if($payments->isEmpty())
    <div class="pt-none" style="padding:24px"><b>{{ $filtered ? 'No payments match' : 'No payments yet' }}</b>@unless($filtered)Record one from <a href="{{ route('admin.pta.finance') }}" class="ax-link">Finance</a> by clicking a bill.@endunless</div>
    @else
    <div style="overflow-x:auto">
    <table class="ax-table">
        <thead><tr><th>Receipt</th><th>Parent</th><th class="h-md">How</th><th class="h-lg">Taken by</th><th>Amount</th><th class="c-act"><span class="sr-only">Actions</span></th></tr></thead>
        <tbody>
        @foreach($payments as $p)
        @php $who = $p->member?->user?->name ?? 'A parent'; @endphp
        <tr style="cursor:default;{{ $p->isReversed() ? 'opacity:.65' : '' }}">
            <td><a href="{{ route('admin.pta.payments.receipt', $p) }}" target="_blank" class="ax-link" style="font-weight:700">{{ $p->receipt_number }}</a><div class="ax-meta">{{ $p->paid_at?->format('j M Y, g:ia') }}</div></td>
            <td><div class="ax-name">{{ $who }}</div><div class="ax-meta">{{ $p->member?->user?->phone }}@if($p->note) · {{ Str::limit($p->note, 40) }}@endif</div></td>
            <td class="h-md"><span class="ax-tag">{{ $p->methodLabel() }}</span></td>
            <td class="h-lg"><span class="ax-sub" style="margin:0">{{ $p->recorder?->name ?? ($p->isOnline() ? 'Paid online' : '—') }}</span></td>
            <td><span class="pt-amt" style="{{ $p->isReversed() ? 'text-decoration:line-through' : '' }}">{{ $money($p->amount) }}</span>
                @if($p->isReversed())<div class="ax-meta" style="color:var(--ax-red)" title="{{ $p->reverse_reason }}">Reversed {{ $p->reversed_at?->format('j M') }}{{ $p->reverser ? ' by '.$p->reverser->name : '' }}</div>@endif</td>
            <td class="c-act">
                @if($ledger->canReverse(auth()->user(), $p))
                <button type="button" class="ax-tb ax-tb-sm" @click="rev = @js(['url' => route('admin.pta.payments.reverse', $p), 'receipt' => $p->receipt_number, 'name' => $who, 'amount' => $money($p->amount), 'online' => $p->isOnline()])">Reverse</button>
                @endif
            </td>
        </tr>
        @endforeach
        </tbody>
    </table>
    </div>
    @if($payments->hasPages())<div class="ax-pager"><span>Page {{ $payments->currentPage() }} of {{ $payments->lastPage() }}</span>{{ $payments->links() }}</div>@endif
    @endif
</section>
@cannot('manage_pta')<div class="pt-help" style="margin-top:10px">You can reverse a payment you took today. For older ones, ask a PTA manager.</div>@endcannot

@include('admin.pta._reverse-dialog')
</div>
@endsection
