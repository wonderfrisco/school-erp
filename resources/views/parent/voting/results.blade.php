@extends('parent.layout')
@section('page_title', 'Election Results')

@section('content')
<div class="space-y-6">

    {{-- Header --}}
    <div>
        <a href="{{ route('parent.voting.index') }}"
           class="text-sm text-gray-400 dark:text-slate-500 hover:text-gray-600 dark:text-slate-400 flex items-center gap-1.5 mb-3">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
            </svg>
            Back to Elections
        </a>
        <h1 class="text-xl font-bold text-gray-900 dark:text-white">{{ $vote->name }}</h1>
        <p class="text-sm text-gray-500 dark:text-slate-400 mt-1">Official results</p>
        <p class="text-xs text-gray-400 dark:text-slate-500 mt-0.5">
            Published {{ $vote->published_at->format('d M Y, H:i') }}
        </p>
    </div>

    {{-- Summary --}}
    <div class="grid grid-cols-3 gap-3">
        <div class="bg-white dark:bg-slate-800/60 rounded-2xl border border-gray-200 dark:border-slate-700/60 p-4 text-center shadow-sm">
            <p class="text-2xl font-bold text-gray-900 dark:text-white">{{ $positions->count() }}</p>
            <p class="text-xs text-gray-400 dark:text-slate-500 mt-0.5">{{ Str::plural('Position', $positions->count()) }}</p>
        </div>
        <div class="bg-white dark:bg-slate-800/60 rounded-2xl border border-gray-200 dark:border-slate-700/60 p-4 text-center shadow-sm">
            <p class="text-2xl font-bold text-gray-900 dark:text-white">{{ $positions->sum(fn($p) => $p->candidates->count()) }}</p>
            <p class="text-xs text-gray-400 dark:text-slate-500 mt-0.5">Candidates</p>
        </div>
        <div class="bg-white dark:bg-slate-800/60 rounded-2xl border border-gray-200 dark:border-slate-700/60 p-4 text-center shadow-sm">
            <p class="text-2xl font-bold text-emerald-600">{{ number_format($totalVotes) }}</p>
            <p class="text-xs text-gray-400 dark:text-slate-500 mt-0.5">Total Votes</p>
        </div>
    </div>

    {{-- Position results --}}
    @foreach($positions as $position)
    @php
        $posTotal = $position->candidates->sum('results_count');
        $sorted   = $position->candidates->sortByDesc('results_count')->values();
        $winner   = $sorted->first();
        $isTied   = $sorted->count() > 1
                    && $winner?->results_count === $sorted->get(1)?->results_count
                    && $winner?->results_count > 0;
    @endphp
    <div class="bg-white dark:bg-slate-800/60 rounded-2xl border border-gray-200 dark:border-slate-700/60 p-5 shadow-sm">
        <div class="flex items-start justify-between mb-4">
            <div>
                <h2 class="text-base font-bold text-gray-900 dark:text-white">{{ $position->name }}</h2>
                <p class="text-sm text-gray-400 dark:text-slate-500 mt-0.5">
                    {{ number_format($posTotal) }} {{ Str::plural('vote', $posTotal) }}
                    @if($isTied)
                        · <span class="text-amber-500 font-medium">Tie</span>
                    @endif
                </p>
            </div>
            @if($winner && $posTotal > 0 && !$isTied)
            <div class="flex items-center gap-2 bg-amber-50 dark:bg-amber-900/20 border border-amber-200 rounded-xl px-3 py-2">
                <span class="text-base">🏆</span>
                <div>
                    <p class="text-[10px] text-amber-600 font-semibold uppercase tracking-wide">Winner</p>
                    <p class="text-sm font-bold text-gray-900 dark:text-white">{{ $winner->student?->full_name }}</p>
                </div>
            </div>
            @endif
        </div>

        <div class="space-y-3">
            @foreach($sorted as $rank => $candidate)
            @php
                $pct      = $posTotal > 0 ? round(($candidate->results_count / $posTotal) * 100, 1) : 0;
                $isWinner = $rank === 0 && $posTotal > 0 && !$isTied;
            @endphp
            <div class="flex items-center gap-3">
                <div class="w-7 h-7 rounded-full flex items-center justify-center text-xs font-bold flex-shrink-0
                            {{ $isWinner ? 'bg-amber-100 text-amber-700' : 'bg-gray-100 dark:bg-slate-700/50 text-gray-500 dark:text-slate-400' }}">
                    {{ $rank + 1 }}
                </div>
                @if($candidate->photo)
                <img src="{{ asset('storage/' . $candidate->photo) }}"
                     class="w-9 h-9 rounded-full object-cover flex-shrink-0" alt="">
                @else
                <div class="w-9 h-9 rounded-full flex-shrink-0 flex items-center justify-center font-bold
                            {{ $isWinner ? 'bg-emerald-100 text-emerald-700' : 'bg-gray-100 dark:bg-slate-700/50 text-gray-500 dark:text-slate-400' }}">
                    {{ strtoupper(substr($candidate->student?->full_name ?? '?', 0, 1)) }}
                </div>
                @endif
                <div class="flex-1 min-w-0">
                    <div class="flex justify-between items-baseline mb-1">
                        <span class="text-sm font-semibold {{ $isWinner ? 'text-emerald-700' : 'text-gray-800' }}">
                            {{ $candidate->student?->full_name ?? 'Unknown' }}
                            @if($isWinner) 👑 @endif
                        </span>
                        <span class="text-sm font-bold text-gray-700 dark:text-slate-300 ml-2 flex-shrink-0">
                            {{ number_format($candidate->results_count) }}
                            <span class="text-xs font-normal text-gray-400 dark:text-slate-500">({{ $pct }}%)</span>
                        </span>
                    </div>
                    <div class="w-full bg-gray-100 dark:bg-slate-700/50 rounded-full h-2">
                        <div class="{{ $isWinner ? 'bg-emerald-500' : 'bg-blue-300' }} h-2 rounded-full"
                             style="width: {{ $pct }}%"></div>
                    </div>
                </div>
            </div>
            @endforeach
        </div>

        @if($posTotal === 0)
        <p class="text-sm text-gray-400 dark:text-slate-500 italic mt-2">No votes were cast for this position.</p>
        @endif
    </div>
    @endforeach

</div>
@endsection
