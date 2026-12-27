@extends('alumni.layout')
@section('page_title', 'Dues')

@section('content')
@php $cur = school_currency(); @endphp
<div>
    <h1 class="text-xl font-black text-slate-900">Dues</h1>
    <p class="text-sm text-slate-500">{{ $association }} · Class of {{ $alumni->graduation_year }}</p>
</div>

@error('payment')
<div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{{ $message }}</div>
@enderror

<div class="space-y-3">
    @forelse($dues as $due)
    <div class="card flex items-center justify-between gap-4 flex-wrap">
        <div class="min-w-0">
            <p class="text-sm font-bold text-slate-900">{{ $due->title }}</p>
            <p class="text-xs text-slate-400">{{ $cur }} {{ number_format($due->amount, 2) }}@if($due->due_date) · due {{ $due->due_date->format('d M Y') }}@endif</p>
            @if($due->description)<p class="text-xs text-slate-500 mt-1 whitespace-pre-line">{{ $due->description }}</p>@endif
        </div>
        <div class="text-right">
            @if($due->balance <= 0)
                <span class="inline-flex items-center rounded-full bg-emerald-50 text-emerald-700 text-xs font-bold px-3 py-1">Paid</span>
            @else
                @if($due->paid > 0)<p class="text-xs text-slate-500 mb-1">Paid {{ $cur }} {{ number_format($due->paid, 2) }}</p>@endif
                @if($onlineEnabled)
                <form method="POST" action="{{ route('alumni.dues.pay', [$school->slug, $due]) }}">
                    @csrf
                    <button class="btn-primary">Pay {{ $cur }} {{ number_format($due->balance, 2) }}</button>
                </form>
                @else
                <p class="text-sm font-bold text-red-600">{{ $cur }} {{ number_format($due->balance, 2) }} owed</p>
                <p class="text-[11px] text-slate-400">Pay through your year group leader or the association executives.</p>
                @endif
            @endif
        </div>
    </div>
    @empty
    <div class="card text-center py-10">
        <p class="text-sm font-semibold text-slate-700">No dues right now</p>
        <p class="text-xs text-slate-400 mt-1">When the association sets dues for your year group, they will appear here.</p>
    </div>
    @endforelse
</div>

@if($onlineEnabled && $dues->contains(fn ($d) => $d->balance > 0))
<p class="text-xs text-slate-400">Payments are made securely through Paystack (Mobile Money or card) and go straight to the association's account.</p>
@endif

<div class="card">
    <h2 class="text-sm font-bold text-slate-900 mb-3">Payment history</h2>
    @forelse($history as $p)
    <div class="flex items-center justify-between gap-3 py-2.5 {{ !$loop->last ? 'border-b border-slate-50' : '' }}">
        <div>
            <p class="text-sm font-semibold text-slate-900">{{ $p->due?->title }}</p>
            <p class="text-xs text-slate-400">{{ $p->paid_at?->format('d M Y') }} · {{ $p->methodLabel() }} · {{ $p->receipt_number }}</p>
        </div>
        <div class="text-right">
            <p class="text-sm font-bold text-slate-900 tabular-nums">{{ $cur }} {{ number_format($p->amount, 2) }}</p>
            <a href="{{ route('alumni.dues.receipt', [$school->slug, $p]) }}" class="text-xs font-semibold text-emerald-600 hover:underline">Receipt</a>
        </div>
    </div>
    @empty
    <p class="text-sm text-slate-400">No payments yet.</p>
    @endforelse
</div>
@endsection
