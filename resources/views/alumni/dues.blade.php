@extends('alumni.layout')
@section('page_title', 'Dues')

@section('content')
@php
    $cur      = school_currency();
    $owing    = $dues->filter(fn ($d) => $d->balance > 0);
    $owed     = (float) $owing->sum('balance');
    $paidAll  = (float) $history->sum('amount');
    $thisYear = (float) $history->filter(fn ($p) => $p->paid_at?->isCurrentYear())->sum('amount');
@endphp

<div class="ap-ph">
    <div>
        <div class="ap-eyebrow">{{ $association }}</div>
        <h1 class="ap-h1">Dues</h1>
        <p class="ap-lede">Your membership dues as Class of {{ $alumni->graduation_year }}. Paying keeps the association running and supports the school.</p>
    </div>
</div>

@error('payment')
<div class="ap-flash ap-flash-bad">
    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
    <span>{{ $message }}</span>
</div>
@enderror

<div class="ap-stats">
    <div class="ap-stat" @if($owed > 0) style="border-color:#fbd0bd;background:var(--ap-red-soft)" @endif>
        <small>You owe</small>
        <b style="color: {{ $owed > 0 ? 'var(--ap-red)' : 'var(--ap-brand)' }}">{{ $cur }} {{ number_format($owed, 2) }}</b>
        <span>{{ $owed > 0 ? $owing->count().' '.Str::plural('due', $owing->count()).' outstanding' : 'You are all paid up' }}</span>
    </div>
    <div class="ap-stat"><small>Paid this year</small><b>{{ $cur }} {{ number_format($thisYear, 2) }}</b><span>{{ now()->year }}</span></div>
    <div class="ap-stat"><small>Paid in total</small><b>{{ $cur }} {{ number_format($paidAll, 2) }}</b><span>{{ $history->count() }} {{ Str::plural('payment', $history->count()) }}</span></div>
    <div class="ap-stat"><small>Dues for you</small><b>{{ $dues->count() }}</b><span>{{ $dues->count() - $owing->count() }} paid in full</span></div>
</div>

<section class="ap-card">
    <div class="ap-card-h"><div><div class="ap-card-t">Your dues</div><div class="ap-card-s">Unpaid dues are listed first</div></div></div>
    <div class="ap-card-b flex flex-col gap-3">
        @forelse($dues->sortBy(fn ($d) => $d->balance <= 0 ? 2 : ($d->due_date && $d->due_date->isPast() ? 0 : 1)) as $due)
        @php
            $pct  = $due->amount > 0 ? (int) min(100, round($due->paid / $due->amount * 100)) : 100;
            $done = $due->balance <= 0;
            $late = ! $done && $due->due_date && $due->due_date->isPast();
        @endphp
        <div class="rounded-2xl border p-4 {{ $done ? 'border-slate-100 bg-slate-50/60' : ($late ? 'border-orange-200 bg-orange-50/40' : 'border-slate-200 bg-white') }}">
            <div class="flex items-start justify-between gap-4 flex-wrap">
                <div class="min-w-0 flex-1">
                    <div class="flex items-center gap-2 flex-wrap">
                        <p class="ap-name">{{ $due->title }}</p>
                        @if($done)
                            <span class="ap-pill ok"><svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>Paid</span>
                        @elseif($late)
                            <span class="ap-pill bad">Overdue</span>
                        @elseif($due->paid > 0)
                            <span class="ap-pill warn">Part paid</span>
                        @endif
                    </div>
                    <p class="ap-meta">{{ $cur }} {{ number_format($due->amount, 2) }}@if($due->due_date) · due {{ $due->due_date->format('d M Y') }}@endif</p>
                    @if($due->description)<p class="text-[13px] text-slate-600 mt-1.5 whitespace-pre-line">{{ $due->description }}</p>@endif
                </div>
                @unless($done)
                <div class="text-right">
                    @if($onlineEnabled)
                    <form method="POST" action="{{ route('alumni.dues.pay', [$school->slug, $due]) }}" x-data="{ busy: false }" @submit="busy = true">
                        @csrf
                        <button class="ap-btn ap-btn-primary" :disabled="busy">
                            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg>
                            <span x-text="busy ? 'Opening Paystack…' : 'Pay {{ $cur }} {{ number_format($due->balance, 2) }}'">Pay {{ $cur }} {{ number_format($due->balance, 2) }}</span>
                        </button>
                    </form>
                    @else
                    <p class="text-base font-black text-orange-700 tabular">{{ $cur }} {{ number_format($due->balance, 2) }} owed</p>
                    <p class="text-[11.5px] text-slate-500 max-w-[220px]">Pay through your year group leader or the association executives.</p>
                    @endif
                </div>
                @endunless
            </div>
            @if(! $done && $due->paid > 0)
            <div class="mt-3">
                <div class="ap-bar"><span style="width: {{ $pct }}%"></span></div>
                <p class="text-[11.5px] text-slate-500 mt-1.5 tabular">Paid {{ $cur }} {{ number_format($due->paid, 2) }} of {{ $cur }} {{ number_format($due->amount, 2) }} ({{ $pct }}%)</p>
            </div>
            @endif
        </div>
        @empty
        <div class="ap-empty">
            <div class="ap-empty-ic"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2z"/></svg></div>
            <b>No dues right now</b>
            When the association sets dues for your year group, they will appear here.
        </div>
        @endforelse

        @if($onlineEnabled && $owing->isNotEmpty())
        <p class="flex items-center gap-2 text-xs text-slate-500">
            <svg class="w-4 h-4 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
            Payments are made securely through Paystack (Mobile Money or card) and go straight to the association's account.
        </p>
        @endif
    </div>
</section>

<section class="ap-card">
    <div class="ap-card-h"><div><div class="ap-card-t">Payment history</div><div class="ap-card-s">Open a receipt to print or save it</div></div></div>
    <div class="ap-card-b" style="padding-top:6px">
        @forelse($history as $p)
        <div class="ap-row">
            <span class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-700 flex items-center justify-center"><svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg></span>
            <div class="min-w-0 flex-1">
                <p class="ap-name truncate">{{ $p->due?->title }}</p>
                <p class="ap-meta truncate">{{ $p->paid_at?->format('d M Y') }} · {{ $p->methodLabel() }} · {{ $p->receipt_number }}</p>
            </div>
            <div class="text-right">
                <p class="text-sm font-black text-slate-900 tabular">{{ $cur }} {{ number_format($p->amount, 2) }}</p>
                <a href="{{ route('alumni.dues.receipt', [$school->slug, $p]) }}" class="ap-link">Receipt</a>
            </div>
        </div>
        @empty
        <div class="ap-empty" style="padding:22px 10px">No payments yet.</div>
        @endforelse
    </div>
</section>
@endsection
