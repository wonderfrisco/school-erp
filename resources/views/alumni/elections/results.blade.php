@extends('alumni.layout')
@section('page_title', $vote->name.' — Results')

@section('content')
<a href="{{ route('alumni.elections', $school->slug) }}" class="text-xs font-semibold text-emerald-600 hover:underline">← All elections</a>
<h1 class="text-xl font-black text-slate-900">{{ $vote->name }} — results</h1>

@foreach($positions as $position)
@php $total = max($position->candidates->sum('results_count'), 1); $top = $position->candidates->max('results_count'); @endphp
<div class="card">
    <h2 class="text-sm font-bold text-slate-900 mb-3">{{ $position->name }}</h2>
    @foreach($position->candidates->sortByDesc('results_count') as $c)
    @php $pct = round($c->results_count / $total * 100); @endphp
    <div class="py-1.5" title="{{ $c->student?->full_name }}: {{ $c->results_count }} votes ({{ $pct }}%)">
        <div class="flex justify-between text-sm">
            <span class="{{ $c->results_count === $top && $top > 0 ? 'font-bold text-slate-900' : 'text-slate-700' }}">{{ $c->student?->full_name ?? 'Candidate' }}</span>
            <span class="tabular-nums text-slate-500">{{ number_format($c->results_count) }} · {{ $pct }}%</span>
        </div>
        <div class="h-2 mt-1 rounded-full bg-slate-100"><div class="h-full rounded-full bg-emerald-600" style="width: {{ max($c->results_count ? 2 : 0, $pct) }}%"></div></div>
    </div>
    @endforeach
</div>
@endforeach
@endsection
