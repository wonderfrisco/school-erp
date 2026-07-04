@extends('parent.layout')
@section('page_title','Cast Your Vote')
@section('content')
<div class="space-y-6">
    <div>
        <a href="{{ route('parent.voting.index') }}" class="text-sm text-emerald-600 hover:underline">← Back to Elections</a>
        <h1 class="text-xl font-bold text-gray-900 dark:text-white mt-2">{{ $vote->name }}</h1>
        <p class="text-sm text-gray-500 dark:text-slate-400 mt-1">Select one candidate per position. Your vote is anonymous and cannot be changed.</p>
    </div>

    <form method="POST" action="{{ route('parent.voting.cast', $vote) }}" x-data="{ votes:{} }">
        @csrf
        <div class="space-y-6">
            @foreach($positions as $position)
            <div class="bg-white dark:bg-slate-800/60 rounded-2xl border border-gray-200 dark:border-slate-700/60 p-5 shadow-sm">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-base font-semibold text-gray-900 dark:text-white">{{ $position->name }}</h2>
                    @if($myVotes->contains($position->id))
                        <span class="text-xs bg-green-100 text-green-700 font-semibold px-2 py-0.5 rounded-full">✓ Already voted</span>
                    @endif
                </div>

                @if($myVotes->contains($position->id))
                    <p class="text-sm text-gray-400 dark:text-slate-500 italic">You have already cast your vote for this position.</p>
                @else
                <div class="grid grid-cols-2 md:grid-cols-3 gap-3">
                    @foreach($position->candidates as $candidate)
                    <label class="cursor-pointer" for="vote_{{ $position->id }}_{{ $candidate->id }}">
                        <input type="radio"
                               name="votes[{{ $position->id }}]"
                               value="{{ $candidate->id }}"
                               id="vote_{{ $position->id }}_{{ $candidate->id }}"
                               class="peer hidden"
                               required>
                        <div class="border-2 border-gray-200 dark:border-slate-700/60 peer-checked:border-emerald-500 peer-checked:bg-emerald-50 dark:bg-emerald-900/20 rounded-xl p-4 text-center transition-all hover:border-emerald-300">
                            <div class="w-14 h-14 rounded-full bg-emerald-100 mx-auto flex items-center justify-center text-emerald-700 font-bold text-xl mb-2">
                                {{ strtoupper(substr($candidate->student?->full_name ?? '?', 0, 1)) }}
                            </div>
                            <p class="text-sm font-semibold text-gray-900 dark:text-white">{{ $candidate->student?->full_name }}</p>
                            <p class="text-xs text-gray-500 dark:text-slate-400">{{ $candidate->student?->class?->name }}</p>
                            @if($candidate->manifesto)
                            <p class="text-xs text-gray-400 dark:text-slate-500 mt-1 line-clamp-2">{{ $candidate->manifesto }}</p>
                            @endif
                        </div>
                    </label>
                    @endforeach
                </div>
                @endif
            </div>
            @endforeach
        </div>

        @if($positions->filter(fn($p) => !$myVotes->contains($p->id))->count() > 0)
        <div class="sticky bottom-4 mt-6">
            <button type="submit"
                    class="w-full py-3 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-xl transition-colors shadow-lg">
                Submit My Vote
            </button>
        </div>
        @endif
    </form>
</div>
@endsection
