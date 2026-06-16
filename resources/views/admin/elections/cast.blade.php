@extends('layouts.app')
@section('page_title','Cast Your Vote')

@push('styles')
<style>
.vote-card {
    transition: transform .2s cubic-bezier(.4,0,.2,1),
                box-shadow .2s cubic-bezier(.4,0,.2,1),
                opacity .2s ease;
    will-change: transform;
}
.vote-card-wrap:not(.has-selection) .vote-card:hover {
    transform: translateY(-5px) scale(1.03);
    box-shadow: 0 20px 40px rgba(0,0,0,.18);
}
.vote-card.selected-card {
    box-shadow: inset 0 0 0 3px #22c55e, 0 4px 18px rgba(0,0,0,.18);
}
.vote-card.dimmed-card {
    opacity: .35;
    transform: scale(.96);
    pointer-events: none;
}
</style>
@endpush

@section('breadcrumb')
    <a href="{{ route('admin.elections.index') }}" class="hover:text-emerald-600">Elections</a>
    <span class="mx-2">/</span>
    <a href="{{ route('admin.elections.show', $vote) }}" class="hover:text-emerald-600">{{ $vote->name }}</a>
    <span class="mx-2">/</span><span>Cast Vote</span>
@endsection

@section('content')
<div class="space-y-10 max-w-5xl mx-auto">

    <div class="text-center">
        <h1 class="text-2xl font-extrabold text-gray-900 dark:text-white">{{ $vote->name }}</h1>
        <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
            Select one candidate per position. Your vote is final and cannot be changed.
        </p>
    </div>

    <form method="POST" action="{{ route('admin.elections.cast-vote.store', $vote) }}" id="cast-vote-form">
        @csrf

        <div class="space-y-12">
        @foreach($positions as $position)
        <div>
            {{-- Position heading --}}
            <div class="flex items-center justify-center gap-3 mb-6">
                <div class="h-px flex-1 bg-gray-200 dark:bg-white/10"></div>
                <h2 class="text-sm font-extrabold uppercase tracking-[.18em] text-gray-700 dark:text-gray-300 px-2">
                    {{ $position->name }}
                </h2>
                <div class="h-px flex-1 bg-gray-200 dark:bg-white/10"></div>
            </div>

            @if($myVotes->contains($position->id))
            <div class="flex items-center justify-center gap-2 py-4 text-emerald-600 dark:text-emerald-400">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <span class="text-sm font-semibold">You've already voted for this position</span>
            </div>
            @else

            <div class="vote-card-wrap grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-4 justify-items-center"
                 x-data="{ selected: null }"
                 :class="selected !== null ? 'has-selection' : ''">

                @foreach($position->candidates as $candidate)
                <div class="w-full max-w-[200px] block cursor-pointer"
                     @click="selected = {{ $candidate->id }}">

                    <input type="radio"
                           name="votes[{{ $position->id }}]"
                           value="{{ $candidate->id }}"
                           class="sr-only"
                           tabindex="-1"
                           :checked="selected === {{ $candidate->id }}">

                    <div class="vote-card relative rounded-2xl overflow-hidden bg-white dark:bg-gray-800 shadow-md"
                         :class="{
                             'selected-card': selected === {{ $candidate->id }},
                             'dimmed-card':   selected !== null && selected !== {{ $candidate->id }}
                         }">

                        {{-- Photo --}}
                        @if($candidate->photo)
                        <div class="w-full overflow-hidden" style="aspect-ratio:3/4">
                            <img src="{{ asset('storage/' . $candidate->photo) }}"
                                 class="w-full h-full object-cover object-top" alt="">
                        </div>
                        @else
                        <div class="w-full bg-gradient-to-br from-emerald-700 to-emerald-900 flex items-center justify-center"
                             style="aspect-ratio:3/4">
                            <span class="text-white font-extrabold select-none" style="font-size:4rem;line-height:1">
                                {{ strtoupper(substr($candidate->student?->full_name ?? '?', 0, 1)) }}
                            </span>
                        </div>
                        @endif

                        {{-- Checkmark badge --}}
                        <div x-show="selected === {{ $candidate->id }}"
                             x-cloak
                             x-transition:enter="transition ease-out duration-200"
                             x-transition:enter-start="opacity-0 scale-0"
                             x-transition:enter-end="opacity-100 scale-100"
                             style="position:absolute;top:10px;right:10px;transform-origin:center">
                            <div style="width:32px;height:32px;background:#22c55e;border-radius:50%;display:flex;align-items:center;justify-content:center;box-shadow:0 4px 14px rgba(0,0,0,.28)">
                                <svg style="display:block;width:18px;height:18px" fill="none" viewBox="0 0 24 24" stroke="#fff" stroke-width="2.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                                </svg>
                            </div>
                        </div>

                        {{-- Name bar --}}
                        <div class="px-3 py-2.5 text-center bg-white dark:bg-gray-800">
                            <p class="text-[11px] font-extrabold uppercase tracking-wider leading-tight transition-colors duration-150"
                               :class="selected === {{ $candidate->id }}
                                   ? 'text-emerald-600 dark:text-emerald-400'
                                   : 'text-gray-800 dark:text-gray-200'">
                                {{ $candidate->student?->full_name }}
                            </p>
                        </div>
                    </div>
                </div>
                @endforeach

            </div>
            @endif
        </div>
        @endforeach
        </div>

        @if($positions->filter(fn($p) => !$myVotes->contains($p->id))->count() > 0)
        <div class="sticky bottom-4 mt-8">
            <button type="button"
                    onclick="
                        const form = document.getElementById('cast-vote-form');
                        const groups = {};
                        form.querySelectorAll('input[type=radio]').forEach(r => {
                            groups[r.name] = groups[r.name] || [];
                            groups[r.name].push(r);
                        });
                        const missing = Object.entries(groups).filter(([,rs]) => !rs.some(r => r.checked));
                        if (missing.length > 0) {
                            alert('Please select a candidate for every position before submitting.');
                            return;
                        }
                        if (confirm('Submit your vote? This cannot be changed.')) form.submit();
                    "
                    class="w-full py-3.5 btn-primary justify-center text-base font-bold shadow-xl">
                Submit My Vote
            </button>
            <p class="text-center text-xs text-gray-400 mt-2">This action cannot be undone.</p>
        </div>
        @else
        <div class="card text-center py-8">
            <svg class="w-12 h-12 text-emerald-400 mx-auto mb-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <p class="text-sm font-semibold text-gray-600 dark:text-gray-300">You have voted in all positions.</p>
            <a href="{{ route('admin.elections.index') }}" class="text-emerald-600 text-sm hover:underline mt-2 inline-block">← Back to Elections</a>
        </div>
        @endif

    </form>
</div>
@endsection
