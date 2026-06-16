@extends('layouts.app')
@section('page_title', 'Voters — ' . ($candidate->student?->full_name ?? 'Candidate'))

@section('breadcrumb')
    <a href="{{ route('admin.elections.index') }}" class="hover:text-primary-600">Elections</a>
    <span class="mx-2">/</span>
    <a href="{{ route('admin.elections.show', $vote) }}" class="hover:text-primary-600">{{ $vote->name }}</a>
    <span class="mx-2">/</span>
    <a href="{{ route('admin.elections.positions.index', $vote) }}" class="hover:text-primary-600">Positions</a>
    <span class="mx-2">/</span>
    <span>{{ $candidate->student?->full_name ?? 'Candidate' }} — Voters</span>
@endsection

@section('content')
<div class="space-y-5">

    @include('admin.elections.partials._election-nav')

    {{-- ══════════════════════════════════════════════════════
         CANDIDATE BANNER
    ══════════════════════════════════════════════════════ --}}
    @php
        $voteCount  = $voters->total();
        $pct        = $positionTotal > 0 ? round(($voteCount / $positionTotal) * 100, 1) : 0;
        $student    = $candidate->student;
    @endphp

    <div class="card p-0 overflow-hidden">
        <div class="h-1 bg-gradient-to-r from-emerald-500 to-teal-600"></div>
        <div class="px-6 py-5 flex flex-col sm:flex-row items-start sm:items-center gap-5">

            {{-- Photo / Avatar --}}
            @if($candidate->photo)
            <img src="{{ asset('storage/' . $candidate->photo) }}"
                 class="w-20 h-20 rounded-2xl object-cover ring-4 ring-emerald-200 dark:ring-emerald-800 flex-shrink-0" alt="">
            @else
            <div class="w-20 h-20 rounded-2xl bg-gradient-to-br from-emerald-500 to-teal-600 flex items-center justify-center
                        text-3xl font-extrabold text-white flex-shrink-0 shadow-md">
                {{ strtoupper(substr($student?->full_name ?? '?', 0, 1)) }}
            </div>
            @endif

            {{-- Candidate info --}}
            <div class="flex-1 min-w-0">
                <div class="flex flex-wrap items-center gap-2 mb-0.5">
                    <h1 class="text-xl font-extrabold text-gray-900 dark:text-white">
                        {{ $student?->full_name ?? 'Unknown Candidate' }}
                    </h1>
                    @if($position->declared_at)
                    @php $winnerId = $position->winner_candidate_id ?? null; @endphp
                    @if($winnerId && $winnerId === $candidate->id)
                    <span class="inline-flex items-center gap-1 text-xs font-bold px-2.5 py-0.5 rounded-full
                                 bg-amber-100 text-amber-700 dark:bg-amber-900/40 dark:text-amber-400">
                        🏆 Winner
                    </span>
                    @endif
                    @endif
                </div>
                <p class="text-sm text-gray-500 dark:text-gray-400">
                    {{ $position->name }}
                    @if($student?->class?->name)
                    · <span class="font-medium text-gray-600 dark:text-gray-300">{{ $student->class->name }}</span>
                    @endif
                    @if($student?->index_number)
                    · <span class="font-mono text-xs text-gray-400">{{ $student->index_number }}</span>
                    @endif
                </p>

                {{-- Vote share bar --}}
                <div class="mt-3 flex items-center gap-3">
                    <div class="flex-1 max-w-xs bg-gray-100 dark:bg-gray-700 rounded-full h-2">
                        <div class="bg-emerald-500 h-2 rounded-full" style="width: {{ min($pct, 100) }}%"></div>
                    </div>
                    <span class="text-sm font-bold text-emerald-600 dark:text-emerald-400">{{ $pct }}%</span>
                    <span class="text-sm text-gray-500 dark:text-gray-400">
                        of {{ number_format($positionTotal) }} votes in this position
                    </span>
                </div>
            </div>

            {{-- Total votes stat --}}
            <div class="flex-shrink-0 text-center sm:text-right border-l border-gray-100 dark:border-white/10 pl-5">
                <p class="text-4xl font-extrabold text-emerald-600 dark:text-emerald-400 leading-none">
                    {{ number_format($voteCount) }}
                </p>
                <p class="text-xs font-semibold text-gray-400 uppercase tracking-wide mt-1">
                    {{ Str::plural('Voter', $voteCount) }}
                </p>
            </div>
        </div>

        {{-- Declared info footer --}}
        <div class="px-6 py-3 border-t border-gray-100 dark:border-white/5 bg-gray-50/80 dark:bg-white/[0.015]
                    flex items-center justify-between gap-3 flex-wrap">
            <p class="text-xs text-gray-500 dark:text-gray-400">
                <span class="font-semibold text-emerald-600 dark:text-emerald-400">Declared</span>
                on {{ $position->declared_at->format('d F Y, H:i') }}
            </p>
            <div class="flex items-center gap-2">
                {{-- Excel --}}
                <a href="{{ route('admin.elections.candidates.voters.excel', $candidate) }}"
                   class="inline-flex items-center gap-1.5 text-xs font-semibold px-3 py-1.5 rounded-lg
                          bg-emerald-50 dark:bg-emerald-900/20 text-emerald-700 dark:text-emerald-400
                          border border-emerald-200 dark:border-emerald-800
                          hover:bg-emerald-100 dark:hover:bg-emerald-900/40 transition-colors">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                    </svg>
                    Export Excel
                </a>
                {{-- PDF --}}
                <a href="{{ route('admin.elections.candidates.voters.pdf', $candidate) }}"
                   class="inline-flex items-center gap-1.5 text-xs font-semibold px-3 py-1.5 rounded-lg
                          bg-red-50 dark:bg-red-900/20 text-red-700 dark:text-red-400
                          border border-red-200 dark:border-red-800
                          hover:bg-red-100 dark:hover:bg-red-900/40 transition-colors">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                    </svg>
                    Export PDF
                </a>
            </div>
        </div>
    </div>

    {{-- ══════════════════════════════════════════════════════
         VOTER TABLE
    ══════════════════════════════════════════════════════ --}}
    @if($voters->isEmpty())
    <div class="card text-center py-14">
        <svg class="w-10 h-10 text-gray-200 dark:text-gray-700 mx-auto mb-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                  d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
        </svg>
        <p class="text-sm text-gray-400">No voters recorded for this candidate.</p>
    </div>
    @else

    {{-- Class breakdown summary --}}
    @php
        $byClass = $voters->getCollection()
            ->groupBy('class_name')
            ->map(fn($g) => $g->count())
            ->sortDesc();
    @endphp
    @if($byClass->count() > 1)
    <div class="card space-y-3">
        <h2 class="text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wide">Voters by Class (this page)</h2>
        <div class="flex flex-wrap gap-2">
            @foreach($byClass as $cls => $cnt)
            <span class="inline-flex items-center gap-1.5 text-xs px-3 py-1.5 rounded-full
                         bg-gray-100 dark:bg-white/10 text-gray-600 dark:text-gray-400 border border-gray-200 dark:border-white/10">
                <span class="font-semibold text-gray-800 dark:text-white">{{ $cnt }}</span>
                {{ $cls ?: 'No class' }}
            </span>
            @endforeach
        </div>
    </div>
    @endif

    {{-- Voter table --}}
    <div class="card p-0 overflow-hidden">
        <div class="flex items-center justify-between px-5 py-3.5 border-b border-gray-100 dark:border-white/5">
            <h2 class="text-sm font-bold text-gray-700 dark:text-gray-300">
                Electorate List
                <span class="text-gray-400 font-normal ml-1">({{ number_format($voters->total()) }} total)</span>
            </h2>
            <span class="text-xs text-gray-400">
                Page {{ $voters->currentPage() }} of {{ $voters->lastPage() }}
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-gray-100 dark:border-white/5 bg-gray-50/80 dark:bg-white/[0.02]">
                        <th class="text-left px-5 py-3 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide">#</th>
                        <th class="text-left px-5 py-3 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide">Name</th>
                        <th class="text-left px-5 py-3 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide">Index No.</th>
                        <th class="text-left px-5 py-3 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide">Class</th>
                        <th class="text-left px-5 py-3 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide">Voted At</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50 dark:divide-white/[0.03]">
                    @foreach($voters as $i => $voter)
                    <tr class="hover:bg-gray-50 dark:hover:bg-white/[0.02] transition-colors">
                        <td class="px-5 py-3.5 text-xs text-gray-400 tabular-nums">
                            {{ ($voters->currentPage() - 1) * $voters->perPage() + $i + 1 }}
                        </td>
                        <td class="px-5 py-3.5">
                            <div class="flex items-center gap-2.5">
                                <div class="w-8 h-8 rounded-full bg-primary-100 dark:bg-primary-500/20 flex items-center justify-center
                                            text-xs font-bold text-primary-700 dark:text-primary-300 flex-shrink-0">
                                    {{ strtoupper(substr($voter->name, 0, 1)) }}
                                </div>
                                <div>
                                    <p class="text-sm font-semibold text-gray-800 dark:text-gray-200">{{ $voter->name }}</p>
                                </div>
                            </div>
                        </td>
                        <td class="px-5 py-3.5 text-xs font-mono text-gray-500 dark:text-gray-400">
                            {{ $voter->index_number ?: '—' }}
                        </td>
                        <td class="px-5 py-3.5">
                            @if($voter->class_name)
                            <span class="inline-flex items-center text-xs px-2 py-0.5 rounded-full
                                         bg-primary-50 dark:bg-primary-500/10 text-primary-700 dark:text-primary-400 font-medium">
                                {{ $voter->class_name }}
                            </span>
                            @else
                            <span class="text-xs text-gray-300 dark:text-gray-600">—</span>
                            @endif
                        </td>
                        <td class="px-5 py-3.5 text-xs text-gray-500 dark:text-gray-400 whitespace-nowrap">
                            {{ \Carbon\Carbon::parse($voter->voted_at)->format('d M Y, H:i') }}
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        @if($voters->hasPages())
        <div class="px-5 py-4 border-t border-gray-100 dark:border-white/5">
            {{ $voters->links() }}
        </div>
        @endif
    </div>
    @endif

    {{-- Back navigation --}}
    <div class="flex items-center gap-3">
        <a href="{{ route('admin.elections.positions.index', $vote) }}" class="btn-secondary text-sm">
            ← Back to Positions
        </a>
        <a href="{{ route('admin.elections.results', $vote) }}" class="btn-secondary text-sm">
            View Full Results
        </a>
    </div>

</div>
@endsection
