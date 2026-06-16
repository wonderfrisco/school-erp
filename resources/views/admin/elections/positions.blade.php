@extends('layouts.app')
@section('page_title', 'Positions — ' . $vote->name)

@section('breadcrumb')
    <a href="{{ route('admin.elections.index') }}" class="hover:text-primary-600">Elections</a>
    <span class="mx-2">/</span>
    <a href="{{ route('admin.elections.show', $vote) }}" class="hover:text-primary-600">{{ $vote->name }}</a>
    <span class="mx-2">/</span>
    <span>Positions</span>
@endsection

@push('styles')
<style>
.pos-card { transition: box-shadow .2s, transform .2s; }
.pos-card:hover { box-shadow: 0 8px 32px rgba(0,0,0,.10); transform: translateY(-1px); }
.dark .pos-card:hover { box-shadow: 0 8px 32px rgba(0,0,0,.35); }
.bar-fill { transition: width .7s cubic-bezier(.4,0,.2,1); }
</style>
@endpush

@section('content')
@php
    $totalDeclared  = $positions->filter(fn($p) => $p->declared_at)->count();
    $totalVotesAll  = $positions->sum('results_count');
    $totalPositions = $positions->count();

    $accentPalette = [
        ['grad' => 'from-violet-500 to-purple-600',  'light' => 'bg-violet-50 dark:bg-violet-500/10',  'border' => 'border-l-violet-500',  'text' => 'text-violet-600 dark:text-violet-400',  'num' => 'bg-violet-500',  'bar' => 'bg-violet-500'],
        ['grad' => 'from-sky-500 to-blue-600',        'light' => 'bg-sky-50 dark:bg-sky-500/10',        'border' => 'border-l-sky-500',        'text' => 'text-sky-600 dark:text-sky-400',        'num' => 'bg-sky-500',    'bar' => 'bg-sky-500'],
        ['grad' => 'from-emerald-500 to-teal-600',    'light' => 'bg-emerald-50 dark:bg-emerald-500/10','border' => 'border-l-emerald-500',    'text' => 'text-emerald-600 dark:text-emerald-400','num' => 'bg-emerald-500','bar' => 'bg-emerald-500'],
        ['grad' => 'from-amber-500 to-orange-600',    'light' => 'bg-amber-50 dark:bg-amber-500/10',    'border' => 'border-l-amber-500',      'text' => 'text-amber-600 dark:text-amber-400',    'num' => 'bg-amber-500',  'bar' => 'bg-amber-500'],
        ['grad' => 'from-rose-500 to-pink-600',       'light' => 'bg-rose-50 dark:bg-rose-500/10',      'border' => 'border-l-rose-500',       'text' => 'text-rose-600 dark:text-rose-400',      'num' => 'bg-rose-500',   'bar' => 'bg-rose-500'],
        ['grad' => 'from-indigo-500 to-blue-700',     'light' => 'bg-indigo-50 dark:bg-indigo-500/10',  'border' => 'border-l-indigo-500',     'text' => 'text-indigo-600 dark:text-indigo-400',  'num' => 'bg-indigo-500', 'bar' => 'bg-indigo-500'],
    ];
@endphp

<div class="space-y-5">

    @if(session('success'))
    <div class="rounded-xl bg-emerald-50 dark:bg-emerald-900/20 border border-emerald-200 dark:border-emerald-800 px-4 py-3 text-sm text-emerald-700 dark:text-emerald-400 flex items-center gap-2">
        <svg class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        {{ session('success') }}
    </div>
    @endif
    @if($errors->has('delete') || $errors->has('error') || session('error'))
    <div class="rounded-xl bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 px-4 py-3 text-sm text-red-700 dark:text-red-400 flex items-center gap-2">
        <svg class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
        </svg>
        {{ $errors->first('delete') ?: ($errors->first('error') ?: session('error')) }}
    </div>
    @endif

    @include('admin.elections.partials._election-nav')

    {{-- ══════════════════════════════════════════════════════
         PROGRESS SUMMARY STRIP
    ══════════════════════════════════════════════════════ --}}
    @if($totalPositions > 0)
    <div class="grid grid-cols-3 gap-3">
        <div class="card py-4 text-center">
            <p class="text-2xl font-extrabold text-gray-900 dark:text-white">{{ $totalPositions }}</p>
            <p class="text-[11px] font-semibold text-gray-400 uppercase tracking-wide mt-0.5">{{ Str::plural('Position', $totalPositions) }}</p>
        </div>
        <div class="card py-4 text-center">
            <p class="text-2xl font-extrabold {{ $totalVotesAll > 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-gray-900 dark:text-white' }}">
                {{ number_format($totalVotesAll) }}
            </p>
            <p class="text-[11px] font-semibold text-gray-400 uppercase tracking-wide mt-0.5">Total Votes</p>
        </div>
        <div class="card py-4 text-center">
            <p class="text-2xl font-extrabold {{ $totalDeclared === $totalPositions && $totalPositions > 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-gray-900 dark:text-white' }}">
                {{ $totalDeclared }}<span class="text-base font-normal text-gray-400">/{{ $totalPositions }}</span>
            </p>
            <p class="text-[11px] font-semibold text-gray-400 uppercase tracking-wide mt-0.5">Declared</p>
        </div>
    </div>
    @endif

    {{-- ══════════════════════════════════════════════════════
         ADD POSITION
    ══════════════════════════════════════════════════════ --}}
    @can('manage_elections')
    @if(!$vote->is_open && !$vote->published_at)
    <div x-data="{ open: false }"
         class="rounded-2xl border-2 border-dashed overflow-hidden transition-colors"
         :class="open ? 'border-primary-300 dark:border-primary-700' : 'border-gray-200 dark:border-white/10'">
        <button @click="open = !open" type="button"
                class="w-full flex items-center gap-3 px-6 py-3.5 text-sm font-semibold transition-colors"
                :class="open ? 'text-primary-600 dark:text-primary-400 bg-primary-50/60 dark:bg-primary-500/5'
                             : 'text-gray-500 dark:text-gray-400 hover:text-primary-600 dark:hover:text-primary-400 hover:bg-gray-50 dark:hover:bg-white/[0.02]'">
            <span class="w-6 h-6 rounded-md bg-primary-100 dark:bg-primary-500/20 flex items-center justify-center flex-shrink-0 transition-transform duration-200"
                  :class="open ? 'rotate-45 bg-primary-500 dark:bg-primary-500' : ''">
                <svg class="w-3.5 h-3.5 transition-colors" :class="open ? 'text-white' : 'text-primary-600 dark:text-primary-400'" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
                </svg>
            </span>
            <span x-text="open ? 'Cancel' : 'Add New Position'"></span>
        </button>
        <div x-show="open" x-collapse x-cloak>
            <div class="px-6 pb-5 pt-4 border-t border-gray-100 dark:border-white/5">
                <form method="POST" action="{{ route('admin.elections.positions.store', $vote) }}"
                      class="flex flex-col sm:flex-row gap-3 items-end">
                    @csrf
                    <div class="flex-1 space-y-1">
                        <label class="block text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide">
                            Position Title <span class="text-red-500 normal-case font-normal tracking-normal">*</span>
                        </label>
                        <input type="text" name="name" required placeholder="e.g. President, Secretary General"
                               class="form-input w-full" maxlength="255">
                    </div>
                    <div class="flex-1 space-y-1">
                        <label class="block text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide">
                            Description <span class="font-normal normal-case text-gray-400 tracking-normal">(optional)</span>
                        </label>
                        <input type="text" name="description" placeholder="Brief role description"
                               class="form-input w-full" maxlength="500">
                    </div>
                    <button type="submit" class="btn-primary text-sm flex-shrink-0 flex items-center gap-2 px-5">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
                        </svg>
                        Add Position
                    </button>
                </form>
            </div>
        </div>
    </div>
    @endif
    @endcan

    {{-- ══════════════════════════════════════════════════════
         POSITION CARDS
    ══════════════════════════════════════════════════════ --}}
    @forelse($positions as $i => $position)
    @php
        $sorted    = $position->candidates->sortByDesc('results_count')->values();
        $posTotal  = $position->results_count;
        $top       = $sorted->first();
        $second    = $sorted->get(1);
        $isTied    = $sorted->count() > 1 && $top?->results_count > 0 && $top?->results_count === $second?->results_count;
        $isDeclared = (bool) $position->declared_at;
        $hasVotes   = $posTotal > 0;
        $hasRerun   = (bool) ($position->rerunElection ?? false);
        $ac         = $accentPalette[$i % count($accentPalette)];

        $canDeclare = $hasVotes && !$isDeclared && !$vote->is_open && !$vote->published_at && !$isTied;
        $canRerun   = $isTied && !$vote->published_at && !$hasRerun;
        $canDelete  = $position->results_count === 0 && !$vote->is_open && !$vote->published_at;
    @endphp

    <div x-data="{ editing: false }"
         class="pos-card rounded-2xl bg-white dark:bg-gray-900 border-l-4 {{ $ac['border'] }}
                border border-gray-200 dark:border-white/[0.07] overflow-hidden shadow-sm">

        {{-- ── Top: gradient accent strip ── --}}
        <div class="h-1 bg-gradient-to-r {{ $ac['grad'] }}"></div>

        {{-- ── Header ── --}}
        <div class="px-6 pt-5 pb-4">
            <div class="flex items-start gap-4">

                {{-- Number bubble --}}
                <div class="w-11 h-11 rounded-xl {{ $ac['num'] }} bg-opacity-90 flex items-center justify-center
                            text-white text-lg font-extrabold flex-shrink-0 shadow-sm">
                    {{ $i + 1 }}
                </div>

                {{-- Title + badges --}}
                <div class="flex-1 min-w-0" x-show="!editing">
                    <div class="flex flex-wrap items-center gap-2 mb-1">
                        <h3 class="text-lg font-bold text-gray-900 dark:text-white leading-tight">
                            {{ $position->name }}
                        </h3>

                        @if($isDeclared)
                        <span class="inline-flex items-center gap-1 text-[10px] font-bold px-2 py-0.5 rounded-full
                                     bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-400 tracking-wide uppercase">
                            <svg class="w-2.5 h-2.5" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                            </svg>
                            Declared
                        </span>
                        @elseif($isTied)
                        <span class="inline-flex items-center gap-1 text-[10px] font-bold px-2 py-0.5 rounded-full
                                     bg-amber-100 text-amber-700 dark:bg-amber-900/40 dark:text-amber-400 tracking-wide uppercase">
                            ⚡ Tied
                        </span>
                        @elseif($hasVotes && !$vote->is_open && !$isDeclared)
                        <span class="inline-flex items-center gap-1 text-[10px] font-bold px-2 py-0.5 rounded-full
                                     bg-blue-100 text-blue-700 dark:bg-blue-900/40 dark:text-blue-400 tracking-wide uppercase">
                            ◉ Pending
                        </span>
                        @endif

                        @if($hasRerun)
                        <span class="inline-flex items-center gap-1 text-[10px] font-bold px-2 py-0.5 rounded-full
                                     bg-violet-100 text-violet-700 dark:bg-violet-900/40 dark:text-violet-400 tracking-wide uppercase">
                            ↩ Re-run
                        </span>
                        @endif
                    </div>
                    @if($position->description)
                    <p class="text-sm text-gray-400 dark:text-gray-500 leading-snug">{{ $position->description }}</p>
                    @endif
                </div>

                {{-- Inline edit form --}}
                <div class="flex-1 min-w-0" x-show="editing" x-cloak>
                    <form method="POST" action="{{ route('admin.elections.positions.update', $position) }}"
                          class="flex flex-col sm:flex-row gap-2">
                        @csrf @method('PUT')
                        <input type="text" name="name" value="{{ $position->name }}"
                               class="form-input text-sm flex-1" required maxlength="255" placeholder="Position title">
                        <input type="text" name="description" value="{{ $position->description }}"
                               class="form-input text-sm flex-1" maxlength="500" placeholder="Description">
                        <div class="flex gap-2 flex-shrink-0">
                            <button type="submit" class="btn-primary text-xs">Save</button>
                            <button type="button" @click="editing = false" class="btn-secondary text-xs">Cancel</button>
                        </div>
                    </form>
                </div>

                {{-- Stats (top-right) --}}
                <div class="flex items-center gap-5 flex-shrink-0 text-right" x-show="!editing">
                    <div>
                        <p class="text-2xl font-extrabold text-gray-800 dark:text-white leading-none">{{ $position->candidates_count }}</p>
                        <p class="text-[10px] font-semibold text-gray-400 uppercase tracking-wide mt-0.5">{{ Str::plural('Cand.', $position->candidates_count) }}</p>
                    </div>
                    @if($hasVotes)
                    <div>
                        <p class="text-2xl font-extrabold text-emerald-600 dark:text-emerald-400 leading-none">{{ number_format($posTotal) }}</p>
                        <p class="text-[10px] font-semibold text-gray-400 uppercase tracking-wide mt-0.5">{{ Str::plural('Vote', $posTotal) }}</p>
                    </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- ── Winner highlight (when declared or clear leader) ── --}}
        @if($hasVotes && $top && !$isTied)
        @php
            $winPct = $posTotal > 0 ? round(($top->results_count / $posTotal) * 100, 1) : 0;
        @endphp
        <div class="mx-6 mb-4 rounded-xl border border-amber-200 dark:border-amber-800/40
                    bg-gradient-to-r from-amber-50 to-yellow-50 dark:from-amber-900/10 dark:to-yellow-900/10
                    overflow-hidden">
            <div class="p-4 flex items-center gap-4">
                {{-- Photo --}}
                @if($top->photo)
                <img src="{{ asset('storage/' . $top->photo) }}"
                     class="w-14 h-14 rounded-full object-cover ring-2 ring-amber-400 flex-shrink-0" alt="">
                @else
                <div class="w-14 h-14 rounded-full flex-shrink-0 flex items-center justify-center
                            text-2xl font-extrabold text-white {{ $ac['num'] }} bg-opacity-90 shadow ring-2 ring-amber-400">
                    {{ strtoupper(substr($top->student?->full_name ?? '?', 0, 1)) }}
                </div>
                @endif

                <div class="flex-1 min-w-0">
                    <div class="flex items-center gap-2 mb-0.5">
                        <span class="text-lg">🏆</span>
                        <p class="text-sm font-bold text-gray-800 dark:text-white truncate">
                            {{ $top->student?->full_name ?? 'Unknown' }}
                        </p>
                    </div>
                    <p class="text-xs text-gray-500 dark:text-gray-400">{{ $top->student?->class?->name }}</p>
                    <div class="mt-2 w-full bg-amber-200/60 dark:bg-amber-900/30 rounded-full h-1.5">
                        <div class="bg-amber-500 h-1.5 rounded-full bar-fill" style="width:{{ $winPct }}%"></div>
                    </div>
                </div>

                <div class="text-right flex-shrink-0">
                    <p class="text-2xl font-extrabold text-amber-600 dark:text-amber-400">{{ $winPct }}%</p>
                    <p class="text-xs text-gray-400">{{ number_format($top->results_count) }} {{ Str::plural('vote', $top->results_count) }}</p>
                </div>
            </div>

            {{-- See voters link (only when declared) --}}
            @if($isDeclared)
            <a href="{{ route('admin.elections.candidates.voters', $top) }}"
               class="flex items-center justify-center gap-2 px-4 py-2.5 text-xs font-semibold
                      border-t border-amber-200 dark:border-amber-800/40
                      bg-amber-100/60 dark:bg-amber-900/20 text-amber-700 dark:text-amber-400
                      hover:bg-amber-200/60 dark:hover:bg-amber-900/40 transition-colors">
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                </svg>
                View {{ number_format($top->results_count) }} {{ Str::plural('Voter', $top->results_count) }} who voted for this candidate
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                </svg>
            </a>
            @endif
        </div>
        @endif

        {{-- ── Vote breakdown bars ── --}}
        @if($hasVotes)
        <div class="px-6 pb-4 space-y-2">
            @if(!$isTied)
                {{-- Skip #1 (shown in winner box above), show rest --}}
                @php $barCandidates = $sorted->skip(1)->take(4); @endphp
            @else
                @php $barCandidates = $sorted->take(5); @endphp
            @endif

            @foreach($barCandidates as $rank => $cand)
            @php
                $realRank = $isTied ? $rank : ($rank + 2);
                $pct = $posTotal > 0 ? round(($cand->results_count / $posTotal) * 100, 1) : 0;
                $barColors = ['bg-blue-400','bg-purple-400','bg-rose-400','bg-orange-400','bg-teal-400'];
                $bc = $barColors[$rank % count($barColors)];
                if ($isTied && $rank === 0) $bc = 'bg-amber-400';
                if ($isTied && $rank === 1) $bc = 'bg-amber-400';
            @endphp
            <div class="flex items-center gap-3 group">
                <span class="text-[10px] font-bold text-gray-400 w-4 text-center flex-shrink-0">#{{ $realRank }}</span>

                @if($cand->photo)
                <img src="{{ asset('storage/' . $cand->photo) }}"
                     class="w-6 h-6 rounded-full object-cover flex-shrink-0 {{ $isTied && $rank < 2 ? 'ring-1 ring-amber-400' : '' }}" alt="">
                @else
                <div class="w-6 h-6 rounded-full flex-shrink-0 flex items-center justify-center text-[9px] font-bold
                            {{ $isTied && $rank < 2 ? 'bg-amber-100 dark:bg-amber-900/30 text-amber-700 dark:text-amber-400' : 'bg-gray-100 dark:bg-gray-700 text-gray-500 dark:text-gray-400' }}">
                    {{ strtoupper(substr($cand->student?->full_name ?? '?', 0, 1)) }}
                </div>
                @endif

                @if($isDeclared)
                <a href="{{ route('admin.elections.candidates.voters', $cand) }}"
                   class="text-xs font-medium text-gray-600 dark:text-gray-300 w-32 truncate flex-shrink-0
                          group-hover:text-primary-600 dark:group-hover:text-primary-400 hover:underline">
                    {{ $cand->student?->full_name ?? 'Unknown' }}
                </a>
                @else
                <span class="text-xs font-medium text-gray-600 dark:text-gray-300 w-32 truncate flex-shrink-0">
                    {{ $cand->student?->full_name ?? 'Unknown' }}
                </span>
                @endif

                <div class="flex-1 bg-gray-100 dark:bg-gray-700/60 rounded-full h-2 overflow-hidden">
                    <div class="{{ $bc }} h-2 rounded-full bar-fill" style="width:{{ max($pct, 0.5) }}%"></div>
                </div>

                <span class="text-xs text-gray-500 dark:text-gray-400 w-24 text-right flex-shrink-0">
                    {{ number_format($cand->results_count) }}
                    <span class="text-gray-400">({{ $pct }}%)</span>
                </span>

                @if($isDeclared)
                <a href="{{ route('admin.elections.candidates.voters', $cand) }}"
                   class="text-gray-300 dark:text-gray-600 hover:text-primary-500 dark:hover:text-primary-400 flex-shrink-0 transition-colors"
                   title="View voters">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                    </svg>
                </a>
                @endif
            </div>
            @endforeach

            @if($sorted->count() > ($isTied ? 5 : 5))
            <p class="text-[11px] text-gray-400 pl-6 italic">
                + {{ $sorted->count() - ($isTied ? 5 : 5) }} more candidates not shown
            </p>
            @endif
        </div>

        @elseif($position->candidates->isEmpty())
        {{-- No candidates empty state --}}
        <div class="mx-6 mb-5 rounded-xl border-2 border-dashed border-gray-200 dark:border-white/10 py-6 text-center">
            <p class="text-xs text-gray-400 mb-2">No candidates yet for this position.</p>
            <a href="{{ route('admin.elections.candidates.index', [$vote, 'position_id' => $position->id]) }}"
               class="inline-flex items-center gap-1 text-xs font-semibold text-primary-600 dark:text-primary-400 hover:underline">
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                </svg>
                Add Candidates
            </a>
        </div>

        @else
        {{-- Has candidates, no votes yet — show chips --}}
        <div class="px-6 pb-5">
            <p class="text-[10px] font-semibold text-gray-400 uppercase tracking-wide mb-2">{{ $position->candidates_count }} {{ Str::plural('Candidate', $position->candidates_count) }}</p>
            <div class="flex flex-wrap gap-2">
                @foreach($position->candidates->take(8) as $cand)
                <span class="inline-flex items-center gap-1.5 text-xs px-3 py-1.5 rounded-full
                             bg-gray-50 dark:bg-white/5 text-gray-600 dark:text-gray-400
                             border border-gray-200 dark:border-white/10">
                    @if($cand->photo)
                    <img src="{{ asset('storage/' . $cand->photo) }}" class="w-4 h-4 rounded-full object-cover">
                    @else
                    <span class="w-4 h-4 rounded-full {{ $ac['num'] }} bg-opacity-80 flex items-center justify-center text-[8px] font-bold text-white flex-shrink-0">
                        {{ strtoupper(substr($cand->student?->full_name ?? '?', 0, 1)) }}
                    </span>
                    @endif
                    {{ $cand->student?->full_name ?? 'Unknown' }}
                </span>
                @endforeach
                @if($position->candidates_count > 8)
                <span class="inline-flex items-center text-xs px-3 py-1.5 rounded-full
                             bg-gray-100 dark:bg-white/10 text-gray-400 dark:text-gray-500 border border-gray-200 dark:border-white/10">
                    +{{ $position->candidates_count - 8 }} more
                </span>
                @endif
            </div>
        </div>
        @endif

        {{-- ── Footer action bar ── --}}
        <div class="flex flex-wrap items-center justify-between gap-3 px-6 py-3
                    border-t border-gray-100 dark:border-white/[0.06]
                    bg-gray-50/80 dark:bg-white/[0.015]">

            {{-- Left: navigation links --}}
            <div class="flex items-center gap-4">
                <a href="{{ route('admin.elections.candidates.index', [$vote, 'position_id' => $position->id]) }}"
                   class="inline-flex items-center gap-1.5 text-xs font-semibold text-gray-600 dark:text-gray-400
                          hover:text-primary-600 dark:hover:text-primary-400 transition-colors">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                    </svg>
                    Manage Candidates
                </a>

                @if($hasVotes)
                <a href="{{ route('admin.elections.positions.results-pdf', $position) }}" target="_blank"
                   class="inline-flex items-center gap-1.5 text-xs font-semibold text-gray-500 dark:text-gray-400
                          hover:text-red-600 dark:hover:text-red-400 transition-colors">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                    </svg>
                    Export PDF
                </a>
                @endif
            </div>

            {{-- Right: action buttons --}}
            @can('manage_elections')
            <div class="flex items-center gap-2">

                {{-- Declare --}}
                @if($canDeclare)
                <form method="POST" action="{{ route('admin.elections.positions.declare', $position) }}">
                    @csrf
                    <button type="button"
                            data-name="{{ $position->name }}"
                            onclick="swalSubmit(this, 'Declare Winner', 'Declare the winner for &quot;' + this.dataset.name + '&quot;? This cannot be undone after results are published.', 'Yes, Declare')"
                            class="inline-flex items-center gap-1.5 text-xs font-bold px-3.5 py-2 rounded-lg
                                   bg-emerald-600 hover:bg-emerald-700 active:bg-emerald-800 text-white transition-colors shadow-sm">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                        </svg>
                        Declare Winner
                    </button>
                </form>
                @elseif($isDeclared)
                <span class="inline-flex items-center gap-1 text-xs font-semibold text-emerald-600 dark:text-emerald-400">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                    </svg>
                    Winner declared {{ $position->declared_at->format('d M Y') }}
                </span>
                @endif

                {{-- Re-run --}}
                @if($canRerun)
                <form method="POST" action="{{ route('admin.elections.positions.rerun', $position) }}">
                    @csrf
                    <button type="button"
                            data-name="{{ $position->name }}"
                            onclick="swalSubmit(this, 'Schedule Re-run', 'Create a re-run election for &quot;' + this.dataset.name + '&quot;? Only tied candidates will be included.', 'Yes, Create Re-run')"
                            class="inline-flex items-center gap-1.5 text-xs font-bold px-3.5 py-2 rounded-lg
                                   bg-amber-500 hover:bg-amber-600 active:bg-amber-700 text-white transition-colors shadow-sm">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                        </svg>
                        Schedule Re-run
                    </button>
                </form>
                @endif

                {{-- Divider --}}
                @if(!$vote->is_open && !$vote->published_at)
                <div class="w-px h-5 bg-gray-200 dark:bg-white/10"></div>

                {{-- Edit --}}
                <button @click="editing = !editing"
                        class="w-8 h-8 rounded-lg flex items-center justify-center transition-colors"
                        :class="editing
                            ? 'bg-amber-100 dark:bg-amber-500/20 text-amber-600 dark:text-amber-400'
                            : 'text-gray-400 hover:text-gray-700 dark:hover:text-gray-300 hover:bg-gray-200 dark:hover:bg-white/10'"
                        title="Edit position">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                    </svg>
                </button>

                {{-- Delete --}}
                @if($canDelete)
                <form method="POST" action="{{ route('admin.elections.positions.destroy', $position) }}">
                    @csrf @method('DELETE')
                    <button type="button"
                            data-name="{{ $position->name }}"
                            onclick="swalSubmit(this, 'Remove Position', 'Remove &quot;' + this.dataset.name + '&quot; and all its candidates? This cannot be undone.', 'Yes, Remove')"
                            class="w-8 h-8 rounded-lg flex items-center justify-center
                                   text-gray-400 hover:text-red-600 dark:hover:text-red-400 hover:bg-red-50 dark:hover:bg-red-500/10 transition-colors"
                            title="Delete position">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                        </svg>
                    </button>
                </form>
                @endif
                @endif

            </div>
            @endcan
        </div>

    </div>
    @empty

    {{-- ── Empty state ── --}}
    <div class="card py-20 text-center">
        <div class="w-20 h-20 rounded-3xl bg-gradient-to-br from-gray-100 to-gray-200 dark:from-gray-700 dark:to-gray-800
                    mx-auto mb-5 flex items-center justify-center shadow-inner">
            <svg class="w-9 h-9 text-gray-300 dark:text-gray-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                      d="M9 5H7a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
            </svg>
        </div>
        <h3 class="text-base font-bold text-gray-700 dark:text-gray-300 mb-1">No positions yet</h3>
        <p class="text-sm text-gray-400 mb-5">Add your first position using the form above — e.g. President, Secretary General.</p>
    </div>

    @endforelse

</div>
@endsection
