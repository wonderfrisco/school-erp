@extends('alumni.layout')
@section('page_title', $vote->name)

@section('content')
@php $pending = $positions->filter(fn ($p) => ! $myVotes->has($p->id) && $p->candidates->isNotEmpty()); @endphp
<a href="{{ route('alumni.elections', $school->slug) }}" class="text-xs font-semibold text-emerald-600 hover:underline">← All elections</a>
<div>
    <h1 class="text-xl font-black text-slate-900">{{ $vote->name }}</h1>
    @if($vote->description)<p class="text-sm text-slate-500 mt-1 whitespace-pre-line">{{ $vote->description }}</p>@endif
</div>

<form method="POST" action="{{ route('alumni.elections.cast', [$school->slug, $vote]) }}" class="space-y-4"
      x-data="{ votes: {} }" @submit="if (!confirm('Submit your vote? You cannot change it afterwards.')) $event.preventDefault()">
    @csrf
    @foreach($positions as $position)
    <div class="card">
        <h2 class="text-sm font-bold text-slate-900">{{ $position->name }}</h2>
        @if($position->description)<p class="text-xs text-slate-400">{{ $position->description }}</p>@endif

        @if($myVotes->has($position->id))
        <p class="text-sm text-emerald-700 mt-2">You voted for <strong>{{ $myVotes[$position->id]->candidate?->student?->full_name ?? 'a candidate' }}</strong>.</p>
        @elseif($position->candidates->isEmpty())
        <p class="text-sm text-slate-400 mt-2">No candidates.</p>
        @else
        <div class="grid sm:grid-cols-2 gap-2 mt-3">
            @foreach($position->candidates as $c)
            <label class="flex items-start gap-3 rounded-xl border p-3 cursor-pointer"
                   :class="votes[{{ $position->id }}] == {{ $c->id }} ? 'border-emerald-500 bg-emerald-50' : 'border-slate-200 hover:border-slate-300'">
                <input type="radio" name="votes[{{ $position->id }}]" value="{{ $c->id }}" x-model="votes[{{ $position->id }}]" class="mt-1">
                @if($c->photo)<img src="{{ Storage::url($c->photo) }}" alt="" class="w-12 h-12 rounded-xl object-cover">@endif
                <span class="min-w-0">
                    <span class="block text-sm font-semibold text-slate-900">{{ $c->student?->full_name ?? 'Candidate' }}</span>
                    @if($c->manifesto)<span class="block text-xs text-slate-500 mt-0.5 line-clamp-3">{{ $c->manifesto }}</span>@endif
                </span>
            </label>
            @endforeach
        </div>
        @endif
    </div>
    @endforeach

    @if($pending->isNotEmpty())
    <button class="btn-primary w-full sm:w-auto" :disabled="Object.keys(votes).length === 0">Submit vote</button>
    <p class="text-xs text-slate-400">You can leave a position blank. Each position can be voted on once.</p>
    @else
    <p class="text-sm text-slate-500">You have voted in every position. Results appear here once they are published.</p>
    @endif
</form>
@endsection
