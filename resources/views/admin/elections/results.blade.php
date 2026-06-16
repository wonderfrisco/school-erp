@extends('layouts.app')
@section('page_title', 'Election Results')

@section('breadcrumb')
    <a href="{{ route('admin.elections.index') }}" class="hover:text-primary-600">Elections</a>
    <span class="mx-2">/</span>
    <a href="{{ route('admin.elections.show', $vote) }}" class="hover:text-primary-600">{{ $vote->name }}</a>
    <span class="mx-2">/</span>
    <span>Results</span>
@endsection

@section('content')
<div class="space-y-6" id="results-content">

    @include('admin.elections.partials._election-nav')

    {{-- ── Results header banner ── --}}
    @php
        $hdrTotalVotes = $positions->sum(fn($p) => $p->candidates->sum('results_count'));
        $hdrCandCount  = $positions->sum(fn($p) => $p->candidates->count());
        $hdrTurnoutPct = (isset($registeredVoters) && $registeredVoters > 0)
            ? (int) min(100, round($votersCast / $registeredVoters * 100))
            : null;
    @endphp
    <div class="rounded-2xl overflow-hidden shadow-sm print:shadow-none border print:border-gray-200
                {{ $vote->is_open
                    ? 'border-emerald-200 dark:border-emerald-800'
                    : 'border-violet-200 dark:border-violet-900/40' }}">

        {{-- Top accent strip --}}
        <div class="h-1 {{ $vote->is_open
            ? 'bg-gradient-to-r from-emerald-400 to-emerald-500'
            : 'bg-gradient-to-r from-violet-500 to-indigo-500' }}"></div>

        <div class="px-5 py-4
                    {{ $vote->is_open
                        ? 'bg-emerald-50 dark:bg-emerald-900/10'
                        : 'bg-violet-50/60 dark:bg-violet-900/10' }}">
            <div class="flex items-start justify-between gap-4 flex-wrap">

                {{-- Left: status + meta --}}
                <div class="flex items-start gap-3 min-w-0">
                    {{-- Icon bubble --}}
                    <div class="w-10 h-10 rounded-xl flex items-center justify-center flex-shrink-0
                                {{ $vote->is_open
                                    ? 'bg-emerald-100 dark:bg-emerald-500/20'
                                    : 'bg-violet-100 dark:bg-violet-500/20' }}">
                        @if($vote->is_open)
                        <span class="w-3 h-3 rounded-full bg-emerald-500 animate-pulse"></span>
                        @else
                        <svg class="w-5 h-5 text-violet-600 dark:text-violet-400" fill="currentColor" viewBox="0 0 20 20">
                            <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                        </svg>
                        @endif
                    </div>

                    <div class="min-w-0">
                        @if($vote->is_open)
                        <div class="flex items-center gap-2">
                            <span class="text-xs font-black uppercase tracking-widest text-emerald-700 dark:text-emerald-400">Live Results</span>
                            <span id="liveCountdown" class="text-[10px] text-emerald-500/70 print:hidden"></span>
                        </div>
                        @else
                        <span class="text-xs font-black uppercase tracking-widest {{ $vote->published_at ? 'text-violet-700 dark:text-violet-400' : 'text-gray-500 dark:text-gray-400' }}">
                            {{ $vote->published_at ? 'Official Results' : 'Final Results (Unpublished)' }}
                        </span>
                        @endif

                        <p class="text-sm font-semibold text-gray-700 dark:text-gray-200 mt-0.5">
                            {{ $vote->name }}
                        </p>

                        {{-- Meta chips --}}
                        <div class="flex flex-wrap items-center gap-2 mt-2">
                            @if($vote->published_at)
                            <span class="inline-flex items-center gap-1 text-[11px] font-semibold
                                         text-violet-700 dark:text-violet-300
                                         bg-violet-100 dark:bg-violet-500/15 px-2 py-0.5 rounded-full">
                                <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                                </svg>
                                Published {{ $vote->published_at->format('d M Y, H:i') }}
                            </span>
                            @endif

                            <span class="inline-flex items-center gap-1 text-[11px] font-semibold text-gray-500 dark:text-gray-400 bg-white dark:bg-white/10 border border-gray-200 dark:border-white/10 px-2 py-0.5 rounded-full">
                                <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                                </svg>
                                {{ $positions->count() }} {{ Str::plural('position', $positions->count()) }}
                            </span>

                            <span class="inline-flex items-center gap-1 text-[11px] font-semibold text-gray-500 dark:text-gray-400 bg-white dark:bg-white/10 border border-gray-200 dark:border-white/10 px-2 py-0.5 rounded-full">
                                <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                                </svg>
                                {{ $hdrCandCount }} {{ Str::plural('candidate', $hdrCandCount) }}
                            </span>

                            <span class="inline-flex items-center gap-1 text-[11px] font-bold
                                         {{ $vote->is_open ? 'text-emerald-700 dark:text-emerald-400 bg-emerald-100 dark:bg-emerald-500/15' : 'text-indigo-700 dark:text-indigo-400 bg-indigo-100 dark:bg-indigo-500/15' }}
                                         px-2 py-0.5 rounded-full">
                                <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                                {{ number_format($hdrTotalVotes) }} votes
                            </span>

                            @if($hdrTurnoutPct !== null)
                            <span class="inline-flex items-center gap-1 text-[11px] font-bold px-2 py-0.5 rounded-full
                                         {{ $hdrTurnoutPct >= 60 ? 'text-emerald-700 dark:text-emerald-400 bg-emerald-100 dark:bg-emerald-500/15' : 'text-amber-700 dark:text-amber-400 bg-amber-100 dark:bg-amber-500/15' }}">
                                {{ $hdrTurnoutPct }}% turnout
                            </span>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- Right: actions --}}
                <div class="flex items-center gap-2 print:hidden flex-shrink-0">
                    <a href="{{ route('admin.elections.show', $vote) }}"
                       class="inline-flex items-center gap-1.5 text-xs font-semibold px-3 py-2 rounded-xl
                              bg-white dark:bg-white/10 border border-gray-200 dark:border-white/10
                              text-gray-600 dark:text-gray-300 hover:border-gray-300 dark:hover:border-white/20
                              transition-colors shadow-sm">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                        </svg>
                        Back
                    </a>
                    <button type="button" onclick="window.print()"
                            class="inline-flex items-center gap-1.5 text-xs font-semibold px-3 py-2 rounded-xl
                                   {{ $vote->published_at
                                       ? 'bg-violet-600 hover:bg-violet-700 text-white border border-violet-700'
                                       : 'bg-white dark:bg-white/10 border border-gray-200 dark:border-white/10 text-gray-600 dark:text-gray-300 hover:border-gray-300' }}
                                   transition-colors shadow-sm">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                        </svg>
                        Print
                    </button>
                </div>
            </div>
        </div>
    </div>

    @php
        /* Shared position colour palette — consistent across all sections */
        $_rPalette  = ['#10b981','#0ea5e9','#6366f1','#f59e0b','#ec4899','#94a3b8'];
        $_rColorMap = [];
        foreach ($positions as $_ri => $_rp) {
            $_rColorMap[$_rp->id] = $_rPalette[$_ri % count($_rPalette)];
        }
        $_totalCands = $positions->sum(fn($p) => $p->candidates->count());
        $_avgVotes   = $positions->count() > 0
            ? (int) $positions->avg(fn($p) => $p->candidates->sum('results_count'))
            : 0;
    @endphp

    {{-- ── Summary stats ── --}}
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">

        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 border-t-4 border-t-sky-400 p-5 shadow-sm">
            <div class="w-9 h-9 rounded-xl bg-sky-50 dark:bg-sky-500/10 flex items-center justify-center mb-3">
                <svg class="w-5 h-5 text-sky-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                </svg>
            </div>
            <p class="text-3xl font-black text-gray-900 dark:text-white leading-none">{{ $positions->count() }}</p>
            <p class="text-xs text-gray-500 dark:text-gray-400 font-semibold uppercase tracking-wide mt-1">{{ Str::plural('Position', $positions->count()) }}</p>
        </div>

        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 border-t-4 border-t-violet-400 p-5 shadow-sm">
            <div class="w-9 h-9 rounded-xl bg-violet-50 dark:bg-violet-500/10 flex items-center justify-center mb-3">
                <svg class="w-5 h-5 text-violet-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                </svg>
            </div>
            <p class="text-3xl font-black text-gray-900 dark:text-white leading-none">{{ $_totalCands }}</p>
            <p class="text-xs text-gray-500 dark:text-gray-400 font-semibold uppercase tracking-wide mt-1">Candidates</p>
        </div>

        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 border-t-4 border-t-emerald-400 p-5 shadow-sm">
            <div class="w-9 h-9 rounded-xl bg-emerald-50 dark:bg-emerald-500/10 flex items-center justify-center mb-3">
                <svg class="w-5 h-5 text-emerald-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>
            <p class="text-3xl font-black text-emerald-600 dark:text-emerald-400 leading-none">{{ number_format($votersCast) }}</p>
            <p class="text-xs text-gray-500 dark:text-gray-400 font-semibold uppercase tracking-wide mt-1">Votes Cast</p>
        </div>

        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 border-t-4 border-t-indigo-400 p-5 shadow-sm">
            <div class="w-9 h-9 rounded-xl bg-indigo-50 dark:bg-indigo-500/10 flex items-center justify-center mb-3">
                <svg class="w-5 h-5 text-indigo-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                </svg>
            </div>
            <p class="text-3xl font-black text-indigo-600 dark:text-indigo-400 leading-none">{{ number_format($_avgVotes) }}</p>
            <p class="text-xs text-gray-500 dark:text-gray-400 font-semibold uppercase tracking-wide mt-1">Avg Votes / Position</p>
        </div>

    </div>

    {{-- ── Turnout Analytics ── --}}
    @if(isset($registeredVoters) && $registeredVoters > 0)
    @php
        $tPct   = (int) min(100, round($turnoutPct));
        $tColor = $tPct >= 70 ? '#10b981' : ($tPct >= 40 ? '#f59e0b' : '#ef4444');
        $tText  = $tPct >= 70 ? 'text-emerald-600 dark:text-emerald-400' : ($tPct >= 40 ? 'text-amber-500' : 'text-red-500');
    @endphp
    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-gray-100 dark:border-white/5 flex items-center justify-between">
            <h2 class="text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-widest">Voter Turnout</h2>
            <span class="text-xs font-bold px-2.5 py-1 rounded-full"
                  style="background:{{ $tColor }}18;color:{{ $tColor }}">
                {{ number_format($turnoutPct, 1) }}%
            </span>
        </div>
        <div class="p-5">
            <div class="flex items-center gap-6">
                {{-- SVG donut ring --}}
                <div class="flex-shrink-0">
                    <svg class="w-24 h-24 -rotate-90" viewBox="0 0 36 36">
                        <circle cx="18" cy="18" r="15.9155" fill="none" stroke="#f1f5f9" stroke-width="3"/>
                        <circle cx="18" cy="18" r="15.9155" fill="none"
                                stroke="{{ $tColor }}" stroke-width="3" stroke-linecap="round"
                                stroke-dasharray="{{ $tPct }} {{ 100 - $tPct }}"/>
                        <text x="18" y="22" text-anchor="middle" fill="{{ $tColor }}"
                              font-size="7" font-weight="900"
                              style="transform:rotate(90deg);transform-origin:18px 18px">{{ $tPct }}%</text>
                    </svg>
                </div>
                {{-- Stats --}}
                <div class="flex-1 space-y-3">
                    <div class="flex items-center justify-between">
                        <span class="text-sm text-gray-500 dark:text-gray-400">Voted</span>
                        <span class="text-sm font-bold {{ $tText }}">{{ number_format($votersCast) }}</span>
                    </div>
                    <div class="h-2 rounded-full bg-gray-100 dark:bg-gray-700 overflow-hidden">
                        <div class="h-full rounded-full transition-all duration-700"
                             style="width:{{ $tPct }}%;background:{{ $tColor }}"></div>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-sm text-gray-500 dark:text-gray-400">Registered</span>
                        <span class="text-sm font-bold text-gray-700 dark:text-gray-300">{{ number_format($registeredVoters) }}</span>
                    </div>
                </div>
            </div>

            {{-- Class breakdown --}}
            @if(isset($classTurnout) && $classTurnout->isNotEmpty())
            <div class="mt-5 pt-4 border-t border-gray-100 dark:border-white/5">
                <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-3">Breakdown by Class</p>
                <div class="space-y-2.5">
                    @foreach($classTurnout as $cls)
                    @php
                        $clsPct   = $cls['total'] > 0 ? round(($cls['voted'] / $cls['total']) * 100) : 0;
                        $clsColor = $clsPct >= 70 ? '#10b981' : ($clsPct >= 40 ? '#f59e0b' : '#ef4444');
                    @endphp
                    <div class="flex items-center gap-3">
                        <span class="text-xs font-semibold text-gray-600 dark:text-gray-400 w-28 truncate flex-shrink-0">
                            {{ $cls['class'] }}
                        </span>
                        <div class="flex-1 h-2 rounded-full bg-gray-100 dark:bg-gray-700 overflow-hidden">
                            <div class="h-full rounded-full transition-all duration-500"
                                 style="width:{{ min($clsPct,100) }}%;background:{{ $clsColor }}"></div>
                        </div>
                        <span class="text-[11px] font-bold w-10 text-right flex-shrink-0"
                              style="color:{{ $clsColor }}">{{ $clsPct }}%</span>
                        <span class="text-[10px] text-gray-400 w-16 text-right flex-shrink-0">
                            {{ $cls['voted'] }}/{{ $cls['total'] }}
                        </span>
                    </div>
                    @endforeach
                </div>
            </div>
            @endif
        </div>
    </div>
    @endif

    {{-- ── Votes by Position ── --}}
    @if($positions->count() > 0 && $totalVotes > 0)
    @php $posMax = $positions->max(fn($p) => $p->candidates->sum('results_count')); @endphp
    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-gray-100 dark:border-white/5">
            <h2 class="text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-widest">Votes by Position</h2>
        </div>
        <div class="p-5 space-y-4">
            @foreach($positions as $pos)
            @php
                $posVotes  = $pos->candidates->sum('results_count');
                $posPct    = $posMax > 0 ? round($posVotes / $posMax * 100) : 0;
                $posColor  = $_rColorMap[$pos->id];
                $topCand   = $pos->candidates->sortByDesc('results_count')->first();
                $topInitials = $topCand ? collect(explode(' ', $topCand->student?->full_name ?? '?'))
                    ->map(fn($w) => strtoupper(substr($w,0,1)))->filter()->take(2)->implode('') : '?';
            @endphp
            <div>
                <div class="flex items-center justify-between mb-1.5">
                    <div class="flex items-center gap-2 min-w-0">
                        <span class="w-2.5 h-2.5 rounded-full flex-shrink-0" style="background:{{ $posColor }}"></span>
                        <span class="text-sm font-bold text-gray-800 dark:text-white truncate">{{ $pos->name }}</span>
                    </div>
                    <div class="flex items-center gap-2 flex-shrink-0 ml-3">
                        @if($topCand)
                        <div class="flex items-center gap-1.5">
                            @if($topCand->photo)
                            <img src="{{ asset('storage/'.$topCand->photo) }}"
                                 class="w-5 h-5 rounded-full object-cover flex-shrink-0" alt="">
                            @else
                            <span class="w-5 h-5 rounded-full text-[9px] font-bold flex items-center justify-center flex-shrink-0"
                                  style="background:{{ $posColor }}22;color:{{ $posColor }}">{{ $topInitials }}</span>
                            @endif
                            <span class="text-xs text-gray-500 dark:text-gray-400 truncate max-w-[120px]">
                                {{ $topCand->student?->full_name }}
                            </span>
                        </div>
                        @endif
                        <span class="text-xs font-bold text-gray-700 dark:text-gray-300">{{ number_format($posVotes) }}</span>
                    </div>
                </div>
                <div class="h-3 rounded-full bg-gray-100 dark:bg-gray-700 overflow-hidden">
                    <div class="h-full rounded-full transition-all duration-700"
                         style="width:{{ max($posPct,1) }}%;background:linear-gradient(to right,{{ $posColor }},{{ $posColor }}cc)"></div>
                </div>
            </div>
            @endforeach
        </div>
    </div>
    @endif

    {{-- ── Position result cards ── --}}
    @foreach($positions as $position)
    @php
        $posTotal  = $position->candidates->sum('results_count');
        $sorted    = $position->candidates->sortByDesc('results_count')->values();
        $winner    = $sorted->first();
        $isTied    = $sorted->count() > 1 && $winner?->results_count === $sorted->get(1)?->results_count;
        $posColor  = $_rColorMap[$position->id];
        $isLive    = $vote->is_open;
        $showWinner = $winner && $posTotal > 0 && !$isTied;
    @endphp
    <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm overflow-hidden border border-gray-200 dark:border-gray-700"
         style="border-left: 4px solid {{ $posColor }}">

        {{-- Position header --}}
        <div class="px-5 py-4 border-b border-gray-100 dark:border-white/5 flex items-start justify-between gap-3 flex-wrap">
            <div>
                <div class="flex items-center gap-2 mb-0.5">
                    <span class="w-2.5 h-2.5 rounded-full" style="background:{{ $posColor }}"></span>
                    <h2 class="text-base font-extrabold text-gray-900 dark:text-white">{{ $position->name }}</h2>
                </div>
                <p class="text-xs text-gray-400 pl-4">
                    @if($posTotal > 0)
                        {{ number_format($posTotal) }} {{ Str::plural('vote', $posTotal) }} cast
                        @if($isTied)
                        · <span class="text-amber-500 font-semibold">Tied</span>
                        @endif
                    @else
                        No votes yet
                    @endif
                </p>
            </div>

            @if($showWinner)
            {{-- Winner / leading callout --}}
            <div class="flex items-center gap-2.5 px-3 py-2 rounded-xl"
                 style="background:linear-gradient(135deg,#fef3c7,#fde68a);border:1px solid #fbbf24">
                <div class="w-7 h-7 rounded-full overflow-hidden flex-shrink-0"
                     style="background:linear-gradient(135deg,#f59e0b,#fbbf24);padding:1.5px">
                    @if($winner->photo)
                    <img src="{{ asset('storage/'.$winner->photo) }}" class="w-full h-full rounded-full object-cover" style="border:1.5px solid #fff" alt="">
                    @else
                    @php $wInit = collect(explode(' ',$winner->student?->full_name??'?'))->map(fn($w)=>strtoupper(substr($w,0,1)))->filter()->take(2)->implode(''); @endphp
                    <div class="w-full h-full rounded-full bg-amber-100 flex items-center justify-center text-[9px] font-black text-amber-700"
                         style="border:1.5px solid #fff">{{ $wInit }}</div>
                    @endif
                </div>
                <div>
                    <p class="text-[9px] font-black uppercase tracking-widest text-amber-700">
                        {{ $isLive ? 'Leading' : 'Winner' }}
                    </p>
                    <p class="text-xs font-bold text-gray-900 leading-tight">{{ $winner->student?->full_name }}</p>
                </div>
                <svg class="w-4 h-4 text-amber-500 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                    <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                </svg>
            </div>
            @elseif($isTied)
            <span class="inline-flex items-center gap-1.5 text-xs font-bold text-amber-600 bg-amber-50 dark:bg-amber-500/10 border border-amber-200 dark:border-amber-500/30 px-3 py-1.5 rounded-xl">
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
                </svg>
                Tied
            </span>
            @endif
        </div>

        {{-- Candidate rows --}}
        @if($sorted->isEmpty() || $posTotal === 0)
        <div class="px-5 py-8 text-center">
            <p class="text-sm text-gray-400 italic">No votes cast for this position yet.</p>
        </div>
        @else
        <div class="divide-y divide-gray-50 dark:divide-white/[0.04]">
            @foreach($sorted as $rank => $candidate)
            @php
                $pct      = $posTotal > 0 ? round($candidate->results_count / $posTotal * 100, 1) : 0;
                $isWin    = $rank === 0 && !$isTied && $posTotal > 0;
                $initials = collect(explode(' ', $candidate->student?->full_name ?? '?'))
                    ->map(fn($w) => strtoupper(substr($w,0,1)))->filter()->take(2)->implode('');
                $medalStyle = match($rank) {
                    0 => 'background:linear-gradient(135deg,#f59e0b,#fbbf24);color:#fff',
                    1 => 'background:linear-gradient(135deg,#94a3b8,#cbd5e1);color:#fff',
                    2 => 'background:linear-gradient(135deg,#b45309,#d97706);color:#fff',
                    default => 'background:#f1f5f9;color:#94a3b8',
                };
                $barStyle = ($rank === 0 && !$isTied)
                    ? 'background:linear-gradient(to right,#f59e0b,#fbbf24)'
                    : 'background:linear-gradient(to right,' . $posColor . ',' . $posColor . 'aa)';
            @endphp
            <div class="flex items-center gap-3 px-5 py-3.5 {{ $isWin ? 'bg-amber-50/40 dark:bg-amber-500/5' : '' }}">

                {{-- Rank medal --}}
                <div class="w-7 h-7 rounded-full flex items-center justify-center text-[11px] font-black flex-shrink-0 shadow-sm"
                     style="{{ $medalStyle }}">{{ $rank + 1 }}</div>

                {{-- Photo / initials --}}
                <div class="w-9 h-9 rounded-full flex-shrink-0 overflow-hidden"
                     style="background:{{ $posColor }}22;padding:{{ $isWin ? '1.5px' : '0' }}">
                    @if($isWin)
                    <div style="background:linear-gradient(135deg,#f59e0b,#fbbf24);padding:1.5px;border-radius:9999px;width:100%;height:100%">
                    @endif
                    @if($candidate->photo)
                    <img src="{{ asset('storage/'.$candidate->photo) }}"
                         class="w-full h-full rounded-full object-cover"
                         style="{{ $isWin ? 'border:1.5px solid #fff' : '' }}" alt="">
                    @else
                    <div class="w-full h-full rounded-full flex items-center justify-center text-xs font-bold"
                         style="{{ $isWin ? 'border:1.5px solid #fff;' : '' }}background:{{ $posColor }}22;color:{{ $posColor }}">
                        {{ $initials }}
                    </div>
                    @endif
                    @if($isWin)</div>@endif
                </div>

                {{-- Name + bar --}}
                <div class="flex-1 min-w-0">
                    <div class="flex items-baseline justify-between gap-2 mb-1">
                        <span class="text-sm font-bold truncate {{ $isWin ? 'text-amber-700 dark:text-amber-400' : 'text-gray-800 dark:text-gray-200' }}">
                            {{ $candidate->student?->full_name ?? 'Unknown' }}
                        </span>
                        <span class="text-xs font-black flex-shrink-0" style="color:{{ $posColor }}">
                            {{ number_format($candidate->results_count) }}
                            <span class="font-normal text-gray-400">({{ $pct }}%)</span>
                        </span>
                    </div>
                    <div class="h-2 rounded-full bg-gray-100 dark:bg-gray-700 overflow-hidden">
                        <div class="h-full rounded-full transition-all duration-700"
                             style="width:{{ $pct }}%;{{ $barStyle }}"></div>
                    </div>
                    @if($candidate->student?->class?->name)
                    <p class="text-[10px] text-gray-400 mt-0.5">{{ $candidate->student->class->name }}</p>
                    @endif
                </div>

            </div>
            @endforeach
        </div>
        @endif

    </div>
    @endforeach
</div>

<style>
@media print {
    /* ── 1. Break out of the layout's overflow:hidden / h-screen containers ── */
    html, body {
        height: auto !important;
        overflow: visible !important;
        background: white !important;
    }
    /* Root flex wrapper */
    body > div:first-of-type {
        height: auto !important;
        overflow: visible !important;
        display: block !important;
    }
    /* Main column wrapper */
    body > div > div.flex-1 {
        height: auto !important;
        overflow: visible !important;
        display: block !important;
        width: 100% !important;
    }
    /* The scrollable <main> */
    main.main-content {
        overflow: visible !important;
        height: auto !important;
    }

    /* ── 2. Hide everything that is not the results content ── */
    #main-sidebar,
    header.topbar,
    #mobileBottomBar,
    #cmdPalette,
    #kbdOverlay,
    #pageLoadBar,
    #navCtxMenu,
    .print\:hidden { display: none !important; }

    /* Inner padding wrapper — full width on paper */
    main.main-content > div {
        padding: 0 !important;
        max-width: none !important;
    }

    /* ── 3. Clean up card styles ── */
    .card { box-shadow: none !important; border: 1px solid #e5e7eb !important; }

    /* ── 4. Strip colored banner backgrounds to white ── */
    #results-content > div:first-child { background: white !important; border: 1px solid #e2e8f0 !important; }
    #results-content > div:first-child > div:first-child { display: none !important; }
    #results-content > div:first-child > div:last-child  { background: white !important; }

    /* ── 5. Keep vote bars in color ── */
    * { -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }
}
</style>

@if($vote->is_open)
<script>
(function () {
    const INTERVAL = 30;
    let remaining  = INTERVAL;
    let paused     = false;
    const el       = document.getElementById('liveCountdown');

    window.addEventListener('beforeprint', function () { paused = true; });
    window.addEventListener('afterprint',  function () { paused = false; remaining = INTERVAL; });

    function tick() {
        if (paused) return;
        if (el) el.textContent = '· refreshing in ' + remaining + 's';
        remaining--;
        if (remaining < 0) { location.reload(); }
    }

    tick();
    setInterval(tick, 1000);
})();
</script>
@endif
@endsection
