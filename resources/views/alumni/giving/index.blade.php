@extends('alumni.layout')
@section('page_title', 'Give')

@section('content')
@php
    $cur    = school_currency();
    $open   = $projects->filter(fn ($p) => $p->acceptsDonations());
    $closed = $projects->reject(fn ($p) => $p->acceptsDonations());
    $given  = (float) $mine->sum('amount');
@endphp

<div class="ap-ph">
    <div>
        <div class="ap-eyebrow">Give back</div>
        <h1 class="ap-h1">Give back</h1>
        <p class="ap-lede">Projects your old students' association is raising money for. Every gift, big or small, goes straight to the project.</p>
    </div>
    @if($given > 0)
    <div class="ap-stat" style="min-width:200px">
        <small>You have given</small>
        <b style="color:var(--ap-brand)">{{ $cur }} {{ number_format($given, 2) }}</b>
        <span>{{ $mine->count() }} {{ Str::plural('gift', $mine->count()) }} · thank you</span>
    </div>
    @endif
</div>

@foreach([['Open for gifts', $open], ['Past projects', $closed]] as [$heading, $list])
    @continue($list->isEmpty() && $heading === 'Past projects')
    @if($heading === 'Past projects')<h2 class="text-sm font-extrabold text-slate-500 uppercase tracking-wider -mb-1">{{ $heading }}</h2>@endif
    <div class="grid sm:grid-cols-2 gap-4">
        @forelse($list as $p)
        @php $days = $p->ends_on && $p->acceptsDonations() ? (int) now()->startOfDay()->diffInDays($p->ends_on, false) : null; @endphp
        <a href="{{ route('alumni.giving.show', [$school->slug, $p]) }}" class="ap-card group flex flex-col overflow-hidden hover:border-emerald-200 transition {{ $p->acceptsDonations() ? '' : 'opacity-80' }}">
            <div class="h-1.5 {{ $p->acceptsDonations() ? 'bg-gradient-to-r from-amber-400 via-emerald-500 to-teal-500' : 'bg-slate-200' }}"></div>
            <div class="p-5 flex flex-col flex-1">
                <div class="flex items-start justify-between gap-3">
                    <p class="ap-name group-hover:text-emerald-800" style="font-size:15.5px">{{ $p->title }}</p>
                    @unless($p->acceptsDonations())
                        <span class="ap-pill mute">{{ $p->status === 'completed' ? 'Completed' : 'Closed' }}</span>
                    @elseif($days !== null && $days >= 0 && $days <= 14)
                        <span class="ap-pill warn">{{ $days === 0 ? 'Last day' : $days.' '.Str::plural('day', $days).' left' }}</span>
                    @endunless
                </div>
                @if($p->summary)<p class="text-[13px] text-slate-600 mt-1.5 line-clamp-2">{{ $p->summary }}</p>@endif
                <div class="mt-auto pt-4">
                    <div class="ap-bar"><span style="width: {{ $p->progress() }}%"></span></div>
                    <div class="flex justify-between gap-3 text-xs mt-2 tabular">
                        <span><b class="text-slate-900">{{ $cur }} {{ number_format($p->raised(), 2) }}</b> <span class="text-slate-500">raised of {{ $cur }} {{ number_format($p->target_amount, 2) }}</span></span>
                        <b class="text-emerald-700">{{ $p->progress() }}%</b>
                    </div>
                </div>
            </div>
        </a>
        @empty
        <div class="ap-card sm:col-span-2">
            <div class="ap-empty">
                <div class="ap-empty-ic"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/></svg></div>
                <b>No fundraising projects right now</b>
                When the association starts one, it will appear here.
            </div>
        </div>
        @endforelse
    </div>
@endforeach

@if($mine->isNotEmpty())
<section class="ap-card">
    <div class="ap-card-h"><div><div class="ap-card-t">My gifts</div><div class="ap-card-s">Total given: {{ $cur }} {{ number_format($given, 2) }}</div></div></div>
    <div class="ap-card-b" style="padding-top:6px">
        @foreach($mine as $d)
        <div class="ap-row">
            <span class="w-10 h-10 rounded-xl bg-amber-50 text-amber-700 flex items-center justify-center"><svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/></svg></span>
            <div class="min-w-0 flex-1">
                <p class="ap-name truncate">{{ $d->project?->title }}</p>
                <p class="ap-meta truncate">{{ $d->paid_at?->format('d M Y') }} · {{ $d->receipt_number }}@if($d->is_anonymous) · anonymous @endif</p>
            </div>
            <div class="text-right">
                <p class="text-sm font-black text-slate-900 tabular">{{ $cur }} {{ number_format($d->amount, 2) }}</p>
                <a href="{{ route('alumni.giving.receipt', [$school->slug, $d]) }}" class="ap-link">Receipt</a>
            </div>
        </div>
        @endforeach
    </div>
</section>
@endif
@endsection
