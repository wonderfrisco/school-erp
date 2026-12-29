@extends('alumni.layout')
@section('page_title', $vote->name)

@section('content')
@php
    $pending = $positions->filter(fn ($p) => ! $myVotes->has($p->id) && $p->candidates->isNotEmpty());
    $hue     = fn ($n) => crc32((string) $n) % 360;
@endphp
<a href="{{ route('alumni.elections', $school->slug) }}" class="ap-link inline-flex items-center gap-1 -mb-2">
    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>All elections
</a>

<div class="ap-ph">
    <div>
        <div class="ap-eyebrow">{{ $vote->is_open ? 'Voting open' : 'Election' }}@if($vote->scheduled_end_at && $vote->is_open) · closes {{ $vote->scheduled_end_at->format('d M, g:i A') }}@endif</div>
        <h1 class="ap-h1">{{ $vote->name }}</h1>
        @if($vote->description)<p class="ap-lede whitespace-pre-line">{{ $vote->description }}</p>@endif
    </div>
</div>

<form method="POST" action="{{ route('alumni.elections.cast', [$school->slug, $vote]) }}" class="flex flex-col gap-4"
      x-data="{ votes: {} }" @submit="if (!confirm('Submit your vote? You cannot change it afterwards.')) $event.preventDefault()">
    @csrf
    @foreach($positions as $position)
    <section class="ap-card">
        <div class="ap-card-h">
            <div><div class="ap-card-t">{{ $position->name }}</div>@if($position->description)<div class="ap-card-s">{{ $position->description }}</div>@endif</div>
            @if($myVotes->has($position->id))
                <span class="ap-pill ok">Voted</span>
            @elseif($position->candidates->isNotEmpty())
                <span class="ap-pill" :class="votes[{{ $position->id }}] ? 'ok' : 'mute'" x-text="votes[{{ $position->id }}] ? 'Chosen' : 'Choose one'">Choose one</span>
            @endif
        </div>
        <div class="ap-card-b">
            @if($myVotes->has($position->id))
            <p class="flex items-center gap-2 text-sm text-emerald-800 rounded-xl bg-emerald-50 px-3.5 py-3">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <span>You voted for <strong>{{ $myVotes[$position->id]->candidate?->student?->full_name ?? 'a candidate' }}</strong>.</span>
            </p>
            @elseif($position->candidates->isEmpty())
            <p class="text-sm text-slate-400">No candidates.</p>
            @else
            <div class="grid sm:grid-cols-2 gap-2.5">
                @foreach($position->candidates as $c)
                @php $nm = $c->student?->full_name ?? 'Candidate'; @endphp
                <label class="relative flex items-start gap-3 rounded-2xl border-2 p-3.5 cursor-pointer transition"
                       :class="votes[{{ $position->id }}] == {{ $c->id }} ? 'border-emerald-600 bg-emerald-50/70' : 'border-slate-200 hover:border-slate-300'">
                    <input type="radio" name="votes[{{ $position->id }}]" value="{{ $c->id }}" x-model="votes[{{ $position->id }}]" class="sr-only">
                    @if($c->photo)
                        <img src="{{ Storage::url($c->photo) }}" alt="" class="ap-av lg">
                    @else
                        <span class="ap-av lg" style="--h: {{ $hue($nm) }}">{{ mb_strtoupper(mb_substr($nm, 0, 1)) }}</span>
                    @endif
                    <span class="min-w-0 flex-1">
                        <span class="block ap-name">{{ $nm }}</span>
                        @if($c->manifesto)<span class="block text-[12.5px] text-slate-500 mt-0.5 line-clamp-3">{{ $c->manifesto }}</span>@endif
                    </span>
                    <span class="w-6 h-6 rounded-full border-2 flex items-center justify-center flex-shrink-0"
                          :class="votes[{{ $position->id }}] == {{ $c->id }} ? 'border-emerald-600 bg-emerald-600 text-white' : 'border-slate-300'">
                        <svg x-show="votes[{{ $position->id }}] == {{ $c->id }}" x-cloak class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                    </span>
                </label>
                @endforeach
            </div>
            @endif
        </div>
    </section>
    @endforeach

    @if($pending->isNotEmpty())
    <div class="ap-card sticky bottom-3 z-10 flex items-center justify-between gap-4 flex-wrap" style="padding:14px 18px">
        <p class="text-xs text-slate-500"><b class="text-slate-900 tabular" x-text="Object.keys(votes).length">0</b> of {{ $pending->count() }} chosen. You can leave a position blank. Each position can be voted on once.</p>
        <button class="ap-btn ap-btn-primary" :disabled="Object.keys(votes).length === 0">Submit vote</button>
    </div>
    @else
    <div class="ap-flash ap-flash-ok">
        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        <span>You have voted in every position. Results appear here once they are published.</span>
    </div>
    @endif
</form>
@endsection
