@extends('alumni.layout')
@section('page_title', 'Give')

@section('content')
@php $cur = school_currency(); @endphp
<div>
    <h1 class="text-xl font-black text-slate-900">Give back</h1>
    <p class="text-sm text-slate-500">Projects your old students' association is raising money for.</p>
</div>

<div class="grid sm:grid-cols-2 gap-4">
    @forelse($projects as $p)
    <a href="{{ route('alumni.giving.show', [$school->slug, $p]) }}" class="card block hover:border-emerald-200">
        <div class="flex items-start justify-between gap-2">
            <p class="text-sm font-bold text-slate-900">{{ $p->title }}</p>
            @unless($p->acceptsDonations())<span class="text-[10px] font-bold uppercase text-slate-400 flex-shrink-0">{{ $p->status === 'completed' ? 'Completed' : 'Closed' }}</span>@endunless
        </div>
        @if($p->summary)<p class="text-xs text-slate-500 mt-1 line-clamp-2">{{ $p->summary }}</p>@endif
        <div class="h-2 rounded-full bg-slate-100 overflow-hidden mt-3"><div class="h-full rounded-full bg-emerald-500" style="width: {{ $p->progress() }}%"></div></div>
        <p class="text-xs text-slate-500 mt-1.5 tabular-nums"><strong class="text-slate-900">{{ $cur }} {{ number_format($p->raised(), 2) }}</strong> raised of {{ $cur }} {{ number_format($p->target_amount, 2) }}</p>
    </a>
    @empty
    <div class="card sm:col-span-2 text-center py-10">
        <p class="text-sm font-semibold text-slate-700">No fundraising projects right now</p>
        <p class="text-xs text-slate-400 mt-1">When the association starts one, it will appear here.</p>
    </div>
    @endforelse
</div>

@if($mine->isNotEmpty())
<div class="card">
    <h2 class="text-sm font-bold text-slate-900 mb-3">My gifts</h2>
    @foreach($mine as $d)
    <div class="flex items-center justify-between gap-3 py-2.5 {{ !$loop->last ? 'border-b border-slate-50' : '' }}">
        <div>
            <p class="text-sm font-semibold text-slate-900">{{ $d->project?->title }}</p>
            <p class="text-xs text-slate-400">{{ $d->paid_at?->format('d M Y') }} · {{ $d->receipt_number }}@if($d->is_anonymous) · anonymous @endif</p>
        </div>
        <div class="text-right">
            <p class="text-sm font-bold text-slate-900 tabular-nums">{{ $cur }} {{ number_format($d->amount, 2) }}</p>
            <a href="{{ route('alumni.giving.receipt', [$school->slug, $d]) }}" class="text-xs font-semibold text-emerald-600 hover:underline">Receipt</a>
        </div>
    </div>
    @endforeach
    <p class="text-xs text-slate-400 mt-3">Total given: {{ $cur }} {{ number_format($mine->sum('amount'), 2) }}</p>
</div>
@endif
@endsection
