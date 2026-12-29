@extends('alumni.layout')
@section('page_title', $vote->name.' — Results')

@section('content')
@php $hue = fn ($n) => crc32((string) $n) % 360; @endphp
<a href="{{ route('alumni.elections', $school->slug) }}" class="ap-link inline-flex items-center gap-1 -mb-2">
    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>All elections
</a>
<div class="ap-ph">
    <div>
        <div class="ap-eyebrow">{{ $vote->published_at ? 'Results · published '.$vote->published_at->format('d M Y') : 'Results' }}</div>
        <h1 class="ap-h1">{{ $vote->name }} — results</h1>
    </div>
</div>

<div class="grid md:grid-cols-2 gap-5">
@foreach($positions as $position)
@php
    $sum   = $position->candidates->sum('results_count');
    $total = max($sum, 1);
    $top   = $position->candidates->max('results_count');
    $wins  = $position->candidates->where('results_count', $top)->count();
@endphp
<section class="ap-card">
    <div class="ap-card-h"><div><div class="ap-card-t">{{ $position->name }}</div><div class="ap-card-s">{{ number_format($sum) }} {{ Str::plural('vote', $sum) }} cast</div></div></div>
    <div class="ap-card-b flex flex-col gap-3.5">
        @foreach($position->candidates->sortByDesc('results_count') as $c)
        @php
            $pct = round($c->results_count / $total * 100);
            $won = $c->results_count === $top && $top > 0;
            $nm  = $c->student?->full_name ?? 'Candidate';
        @endphp
        <div title="{{ $c->student?->full_name }}: {{ $c->results_count }} votes ({{ $pct }}%)">
            <div class="flex items-center gap-3">
                <span class="ap-av" style="--h: {{ $hue($nm) }}; width:34px; height:34px; border-radius:10px; font-size:12px; {{ $won ? '' : 'opacity:.55' }}">{{ mb_strtoupper(mb_substr($nm, 0, 1)) }}</span>
                <div class="flex-1 min-w-0">
                    <div class="flex justify-between gap-3 text-sm">
                        <span class="truncate {{ $won ? 'font-extrabold text-slate-900' : 'text-slate-700' }}">{{ $nm }}
                            @if($won)<span class="ap-pill {{ $wins > 1 ? 'warn' : 'ok' }}" style="font-size:10px;padding:1px 7px;margin-left:4px">{{ $wins > 1 ? 'Tie' : 'Elected' }}</span>@endif</span>
                        <span class="tabular text-slate-500 whitespace-nowrap">{{ number_format($c->results_count) }} · {{ $pct }}%</span>
                    </div>
                    <div class="h-2 mt-1.5 rounded-full bg-slate-100 overflow-hidden"><div class="h-full rounded-full {{ $won ? 'bg-emerald-600' : 'bg-slate-300' }}" style="width: {{ max($c->results_count ? 2 : 0, $pct) }}%"></div></div>
                </div>
            </div>
        </div>
        @endforeach
    </div>
</section>
@endforeach
</div>
@endsection
