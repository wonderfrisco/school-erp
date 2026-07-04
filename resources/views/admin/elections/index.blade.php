@extends('layouts.app')
@section('page_title', 'Elections')

@push('styles')
<style>
/* ── Election card hover effects ── */
.el-card {
    position: relative;
    overflow: hidden;
    transition:
        transform  0.3s cubic-bezier(0.34, 1.3, 0.64, 1),
        box-shadow 0.3s cubic-bezier(0.4, 0, 0.2, 1),
        border-color 0.3s ease;
}

/* Shimmer sweep */
.el-card::before {
    content: '';
    position: absolute;
    top: 0; left: -80%;
    width: 55%;
    height: 100%;
    background: linear-gradient(
        90deg,
        transparent 0%,
        rgba(255,255,255,0.07) 50%,
        transparent 100%
    );
    transform: skewX(-15deg);
    pointer-events: none;
    z-index: 2;
}

.el-card:hover {
    transform: translateY(-3px);
}

.el-card:hover::before {
    animation: el-shine 0.7s ease-out forwards;
}

@keyframes el-shine {
    to { left: 140%; }
}

/* Status-matched left-border glow + depth shadow */
.el-card.ec-open:hover {
    box-shadow:
        -5px 0 14px -2px rgba(16, 185, 129, 0.4),
        0 20px 50px -10px rgba(16, 185, 129, 0.15),
        0 8px 20px -5px rgba(0, 0, 0, 0.08);
}
.el-card.ec-published:hover {
    box-shadow:
        -5px 0 14px -2px rgba(99, 102, 241, 0.4),
        0 20px 50px -10px rgba(99, 102, 241, 0.15),
        0 8px 20px -5px rgba(0, 0, 0, 0.08);
}
.el-card.ec-upcoming:hover {
    box-shadow:
        -5px 0 14px -2px rgba(245, 158, 11, 0.4),
        0 20px 50px -10px rgba(245, 158, 11, 0.15),
        0 8px 20px -5px rgba(0, 0, 0, 0.08);
}
.el-card.ec-closed:hover,
.el-card.ec-draft:hover {
    box-shadow:
        -5px 0 14px -2px rgba(148, 163, 184, 0.3),
        0 20px 50px -10px rgba(0, 0, 0, 0.07),
        0 8px 20px -5px rgba(0, 0, 0, 0.06);
}

/* Subtle title highlight on card hover */
.el-card:hover .el-title {
    color: #0f172a;
}
.dark .el-card:hover .el-title {
    color: #f8fafc;
}

/* Action buttons slide in slightly on hover */
.el-card .el-actions {
    transform: translateX(4px);
    transition: transform 0.3s cubic-bezier(0.34, 1.3, 0.64, 1), opacity 0.2s ease;
    opacity: 0.88;
}
.el-card:hover .el-actions {
    transform: translateX(0);
    opacity: 1;
}
</style>
@endpush

@section('content')
<div class="space-y-6">

    @if(session('success'))
    <div class="rounded-xl bg-emerald-50 dark:bg-emerald-900/20 border border-emerald-200 dark:border-emerald-800 px-4 py-3 text-sm text-emerald-700 dark:text-emerald-400">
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

    {{-- ══════════════════════════════════════════════════════════
         MANAGER VIEW
         ══════════════════════════════════════════════════════════ --}}
    @if($canManage)

    {{-- Page header --}}
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Elections</h1>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">Manage voting rounds, candidates, and results.</p>
        </div>
        @can('manage_elections')
        <a href="{{ route('admin.elections.create') }}" class="btn-primary">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            New Election
        </a>
        @endcan
    </div>

    {{-- Stats strip --}}
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
        <div class="rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 px-4 py-3 flex items-center gap-3">
            <div class="w-8 h-8 rounded-lg bg-gray-100 dark:bg-gray-700 flex items-center justify-center">
                <svg class="w-4 h-4 text-gray-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
            </div>
            <div>
                <p class="text-xl font-bold text-gray-900 dark:text-white leading-none">{{ $stats['total'] }}</p>
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Total</p>
            </div>
        </div>
        <div class="rounded-xl border border-emerald-200 dark:border-emerald-800 bg-emerald-50 dark:bg-emerald-900/20 px-4 py-3 flex items-center gap-3">
            <div class="w-8 h-8 rounded-lg bg-emerald-100 dark:bg-emerald-800/50 flex items-center justify-center">
                <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 animate-pulse"></span>
            </div>
            <div>
                <p class="text-xl font-bold text-emerald-700 dark:text-emerald-400 leading-none">{{ $stats['open'] }}</p>
                <p class="text-xs text-emerald-600 dark:text-emerald-500 mt-0.5">Open Now</p>
            </div>
        </div>
        <div class="rounded-xl border border-indigo-200 dark:border-indigo-800 bg-indigo-50 dark:bg-indigo-900/20 px-4 py-3 flex items-center gap-3">
            <div class="w-8 h-8 rounded-lg bg-indigo-100 dark:bg-indigo-800/50 flex items-center justify-center">
                <svg class="w-4 h-4 text-indigo-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
            <div>
                <p class="text-xl font-bold text-indigo-700 dark:text-indigo-400 leading-none">{{ $stats['published'] }}</p>
                <p class="text-xs text-indigo-600 dark:text-indigo-500 mt-0.5">Published</p>
            </div>
        </div>
        <div class="rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 px-4 py-3 flex items-center gap-3">
            <div class="w-8 h-8 rounded-lg bg-gray-100 dark:bg-gray-700 flex items-center justify-center">
                <svg class="w-4 h-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
            </div>
            <div>
                <p class="text-xl font-bold text-gray-700 dark:text-gray-300 leading-none">{{ $stats['draft'] }}</p>
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Draft</p>
            </div>
        </div>
    </div>

    {{-- Election cards --}}
    @forelse($votes as $vote)
    @php
        $total  = (int)($voteTotals[$vote->id] ?? 0);
        $status = $vote->statusLabel();

        $audienceColors = [
            'student' => 'badge-purple',
            'parent'  => 'badge-green',
            'staff'   => 'badge-blue',
            'alumni'  => 'badge-yellow',
        ];

        $borderColor = match($status) {
            'Open'              => 'border-l-emerald-500',
            'Results Published' => 'border-l-indigo-500',
            'Upcoming'          => 'border-l-amber-400',
            'Closed'            => 'border-l-gray-400',
            default             => 'border-l-gray-300',
        };

        // Voting progress for open/upcoming elections
        $votePct  = 0;
        $daysLeft = null;
        if ($vote->scheduled_start_at && $vote->scheduled_end_at) {
            $totalSec   = max(1, $vote->scheduled_start_at->diffInSeconds($vote->scheduled_end_at));
            $elapsedSec = max(0, $vote->scheduled_start_at->diffInSeconds(now(), false));
            $votePct    = (int) min(100, round(($elapsedSec / $totalSec) * 100));
            $daysLeft   = (int) max(0, now()->diffInDays($vote->scheduled_end_at, false));
        }

        $statusClass = match($status) {
            'Open'              => 'ec-open',
            'Results Published' => 'ec-published',
            'Upcoming'          => 'ec-upcoming',
            'Closed'            => 'ec-closed',
            default             => 'ec-draft',
        };
        $canPublish = !$vote->is_open
            && !$vote->published_at
            && $vote->positions_count > 0
            && $vote->declared_positions_count === $vote->positions_count;
    @endphp

    <div class="el-card {{ $statusClass }} bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 border-l-4 {{ $borderColor }} shadow-sm">
        <div class="p-5 relative z-10">
            <div class="flex items-start justify-between gap-4">

                {{-- Left: content --}}
                <div class="min-w-0 flex-1">

                    {{-- Badge row --}}
                    <div class="flex flex-wrap items-center gap-2 mb-2">
                        {{-- Status badge --}}
                        @if($status === 'Open')
                        <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-emerald-700 dark:text-emerald-400 bg-emerald-100 dark:bg-emerald-900/30 px-2.5 py-1 rounded-full">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>Open
                        </span>
                        @elseif($status === 'Results Published')
                        <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-indigo-700 dark:text-indigo-400 bg-indigo-100 dark:bg-indigo-900/30 px-2.5 py-1 rounded-full">
                            <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>Results Published
                        </span>
                        @elseif($status === 'Upcoming')
                        <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-amber-700 dark:text-amber-400 bg-amber-100 dark:bg-amber-900/30 px-2.5 py-1 rounded-full">
                            <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>Upcoming
                        </span>
                        @elseif($status === 'Closed')
                        <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-gray-500 dark:text-gray-400 bg-gray-100 dark:bg-gray-700 px-2.5 py-1 rounded-full">
                            <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/></svg>Closed
                        </span>
                        @else
                        <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-gray-500 dark:text-gray-400 bg-gray-100 dark:bg-gray-700 px-2.5 py-1 rounded-full">
                            <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>Draft
                        </span>
                        @endif

                        {{-- Audience --}}
                        <span class="{{ $audienceColors[$vote->eligible_voters] ?? 'badge-gray' }} text-xs">
                            {{ $vote->audienceLabel() }}
                        </span>

                        {{-- Positions pill --}}
                        <span class="inline-flex items-center gap-1 text-xs font-medium text-gray-500 dark:text-gray-400 bg-gray-100 dark:bg-gray-700/60 px-2 py-0.5 rounded-full">
                            <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                            {{ $vote->positions_count }} {{ Str::plural('position', $vote->positions_count) }}
                        </span>

                        @if($vote->is_anonymous)
                        <span class="inline-flex items-center gap-1 text-xs text-gray-400 bg-gray-100 dark:bg-gray-700/60 px-2 py-0.5 rounded-full">
                            <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 4.411m0 0L21 21"/></svg>
                            Anonymous
                        </span>
                        @endif
                    </div>

                    {{-- Title --}}
                    <h2 class="el-title text-base font-bold text-gray-900 dark:text-white leading-snug transition-colors duration-200">{{ $vote->name }}</h2>

                    @if($vote->description)
                    <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5 line-clamp-1">{{ $vote->description }}</p>
                    @endif

                    {{-- Metadata row --}}
                    <div class="flex flex-wrap items-center gap-x-5 gap-y-1.5 mt-3">
                        @if($vote->nomination_start_at)
                        <div class="flex items-center gap-1.5 text-xs text-gray-500 dark:text-gray-400">
                            <svg class="w-3.5 h-3.5 text-amber-400 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                            Nominations: {{ $vote->nomination_start_at->format('d M') }}@if($vote->nomination_end_at) → {{ $vote->nomination_end_at->format('d M Y') }}@endif
                        </div>
                        @endif

                        <div class="flex items-center gap-1.5 text-xs text-gray-500 dark:text-gray-400">
                            <svg class="w-3.5 h-3.5 text-emerald-500 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                            {{ $vote->scheduled_start_at->format('d M') }} → {{ $vote->scheduled_end_at->format('d M Y') }}
                        </div>

                        @if($total > 0)
                        <div class="flex items-center gap-1.5 text-xs font-semibold text-emerald-600 dark:text-emerald-400">
                            <svg class="w-3.5 h-3.5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            {{ number_format($total) }} {{ Str::plural('vote', $total) }} cast
                        </div>
                        @endif
                    </div>

                    {{-- Progress bar for open / upcoming elections --}}
                    @if(in_array($status, ['Open','Upcoming']) && $vote->scheduled_start_at && $vote->scheduled_end_at)
                    <div class="mt-3 flex items-center gap-2">
                        <div class="flex-1 h-1.5 rounded-full bg-gray-100 dark:bg-gray-700 overflow-hidden">
                            <div class="h-full rounded-full {{ $status === 'Open' ? 'bg-emerald-500' : 'bg-amber-400' }}"
                                 style="width:{{ $votePct }}%"></div>
                        </div>
                        <span class="text-xs text-gray-400 flex-shrink-0 w-28 text-right">
                            @if($status === 'Open')
                                @if($daysLeft === 0) Closes today
                                @elseif($daysLeft === 1) 1 day left
                                @else {{ $daysLeft }} days left
                                @endif
                            @else
                                Starts {{ $vote->scheduled_start_at->diffForHumans() }}
                            @endif
                        </span>
                    </div>
                    @endif

                </div>

                {{-- Right: action buttons --}}
                <div class="el-actions flex items-center gap-2 flex-shrink-0 flex-wrap justify-end">
                    <a href="{{ route('admin.elections.show', $vote) }}"
                       class="btn-secondary text-xs">Manage</a>

                    @can('manage_elections')
                    @if($status === 'Results Published')
                        {{-- Published: show View Results, no open/close --}}
                        @can('view_election_results')
                        <a href="{{ route('admin.elections.results', $vote) }}"
                           class="inline-flex items-center gap-1.5 text-xs font-semibold text-indigo-600 dark:text-indigo-400 bg-indigo-50 dark:bg-indigo-900/20 border border-indigo-200 dark:border-indigo-800 px-3 py-1.5 rounded-lg hover:bg-indigo-100 transition-colors">
                            View Results
                        </a>
                        @endcan
                    @elseif($canPublish)
                        {{-- Ready to publish --}}
                        <form method="POST" action="{{ route('admin.elections.publish', $vote) }}">
                            @csrf @method('PATCH')
                            <button type="submit"
                                    class="inline-flex items-center gap-1.5 text-xs font-semibold text-white bg-indigo-600 hover:bg-indigo-700 px-3 py-1.5 rounded-lg transition-colors">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"/></svg>
                                Publish Results
                            </button>
                        </form>
                    @else
                        {{-- Open / Draft / Closed --}}
                        <form method="POST" action="{{ route('admin.elections.toggle', $vote) }}">
                            @csrf @method('PATCH')
                            <button type="submit"
                                    class="{{ $vote->is_open
                                        ? 'text-red-600 dark:text-red-400 bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 hover:bg-red-100'
                                        : 'text-emerald-700 dark:text-emerald-400 bg-emerald-50 dark:bg-emerald-900/20 border border-emerald-200 dark:border-emerald-800 hover:bg-emerald-100' }}
                                           inline-flex items-center gap-1.5 text-xs font-semibold px-3 py-1.5 rounded-lg transition-colors">
                                @if($vote->is_open)
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9 0H12m0 0V8m0 4v4"/></svg>
                                Close Voting
                                @else
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                Open Voting
                                @endif
                            </button>
                        </form>
                        @if(!$vote->is_open && $vote->published_at)
                        @can('view_election_results')
                        <a href="{{ route('admin.elections.results', $vote) }}"
                           class="inline-flex items-center gap-1.5 text-xs font-semibold text-indigo-600 dark:text-indigo-400 bg-indigo-50 dark:bg-indigo-900/20 border border-indigo-200 dark:border-indigo-800 px-3 py-1.5 rounded-lg hover:bg-indigo-100 transition-colors">
                            View Results
                        </a>
                        @endcan
                        @endif
                    @endif
                    @endcan

                    @cannot('manage_elections')
                    @can('view_election_results')
                    @if($vote->published_at)
                    <a href="{{ route('admin.elections.results', $vote) }}"
                       class="inline-flex items-center gap-1.5 text-xs font-semibold text-indigo-600 dark:text-indigo-400 bg-indigo-50 dark:bg-indigo-900/20 border border-indigo-200 dark:border-indigo-800 px-3 py-1.5 rounded-lg hover:bg-indigo-100 transition-colors">
                        View Results
                    </a>
                    @endif
                    @endcan
                    @endcannot
                </div>

            </div>
        </div>
    </div>
    @empty
    <div class="rounded-xl border-2 border-dashed border-gray-200 dark:border-gray-700 text-center py-16">
        <svg class="w-12 h-12 mx-auto mb-3 text-gray-300 dark:text-gray-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                  d="M9 5H7a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
        </svg>
        <p class="text-sm text-gray-400 mb-4">No elections created yet.</p>
        @can('manage_elections')
        <a href="{{ route('admin.elections.create') }}" class="btn-primary text-sm">Create First Election</a>
        @endcan
    </div>
    @endforelse

    {{ $votes->links() }}

    {{-- ══════════════════════════════════════════════════════════
         VOTER VIEW (staff, alumni)
         ══════════════════════════════════════════════════════════ --}}
    @else

    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Elections</h1>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
                Showing elections open to
                <span class="font-medium capitalize">{{ $voterType ?? 'all' }}</span>
            </p>
        </div>
    </div>

    {{-- Open elections --}}
    @if($openElections->isNotEmpty())
    <div>
        <div class="flex items-center gap-2 mb-3">
            <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 animate-pulse"></span>
            <h2 class="text-sm font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide">Open for Voting</h2>
        </div>
        <div class="space-y-3">
            @foreach($openElections as $vote)
            @php
                $positionIds    = $vote->positions->pluck('id')->all();
                $votedCount     = count(array_intersect($positionIds, $myVotedPositionIds));
                $totalPositions = count($positionIds);
                $fullyVoted     = $totalPositions > 0 && $votedCount >= $totalPositions;
            @endphp
            <div class="el-card {{ $fullyVoted ? 'ec-published' : 'ec-open' }} bg-white dark:bg-gray-800 rounded-xl border border-l-4 {{ $fullyVoted ? 'border-emerald-200 dark:border-emerald-500/30 border-l-emerald-500' : 'border-gray-200 dark:border-gray-700 border-l-emerald-400' }} shadow-sm">
                <div class="p-5 relative z-10 flex items-start justify-between gap-4">
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2 mb-2">
                            @if($fullyVoted)
                            <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-emerald-700 bg-emerald-100 dark:bg-emerald-900/30 dark:text-emerald-400 px-2.5 py-1 rounded-full">
                                <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                Voted
                            </span>
                            @else
                            <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-emerald-600 bg-emerald-50 dark:bg-emerald-900/20 border border-emerald-200 dark:border-emerald-800 px-2.5 py-1 rounded-full">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                                Open
                            </span>
                            @if($votedCount > 0)
                            <span class="text-xs text-amber-600 dark:text-amber-400 font-medium">
                                {{ $votedCount }}/{{ $totalPositions }} positions voted
                            </span>
                            @endif
                            @endif
                        </div>
                        <h2 class="text-base font-bold text-gray-900 dark:text-white">{{ $vote->name }}</h2>
                        @if($vote->description)
                        <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5 line-clamp-1">{{ $vote->description }}</p>
                        @endif
                        <p class="flex items-center gap-1.5 text-xs text-gray-400 mt-2">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            Closes {{ $vote->scheduled_end_at->format('d M Y, H:i') }}
                        </p>
                        @if($vote->positions->isNotEmpty())
                        <div class="mt-2 flex flex-wrap gap-1.5">
                            @foreach($vote->positions as $pos)
                            <span class="text-xs px-2 py-0.5 rounded-full bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300 font-medium">
                                {{ $pos->name }}
                            </span>
                            @endforeach
                        </div>
                        @endif
                    </div>
                    @if(!$fullyVoted)
                    <a href="{{ route('admin.elections.cast-vote.show', $vote) }}"
                       class="btn-success text-xs flex-shrink-0">Vote Now →</a>
                    @endif
                </div>
            </div>
            @endforeach
        </div>
    </div>
    @endif

    {{-- Published results --}}
    @if($publishedElections->isNotEmpty())
    <div>
        <div class="flex items-center gap-2 mb-3">
            <span class="w-2.5 h-2.5 rounded-full bg-indigo-400"></span>
            <h2 class="text-sm font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide">Results Available</h2>
        </div>
        <div class="space-y-3">
            @foreach($publishedElections as $vote)
            <div class="el-card ec-published bg-white dark:bg-gray-800 rounded-xl border border-l-4 border-gray-200 dark:border-gray-700 border-l-indigo-500 shadow-sm">
                <div class="p-5 relative z-10 flex items-center justify-between gap-4">
                    <div>
                        <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-indigo-700 dark:text-indigo-400 bg-indigo-100 dark:bg-indigo-900/30 px-2.5 py-1 rounded-full">
                            <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                            Results Published
                        </span>
                        <h2 class="text-base font-bold text-gray-900 dark:text-white mt-1.5">{{ $vote->name }}</h2>
                        <p class="text-xs text-gray-400 mt-0.5">Published {{ $vote->published_at->format('d M Y') }}</p>
                    </div>
                    <a href="{{ route('admin.elections.results', $vote) }}"
                       class="flex-shrink-0 inline-flex items-center gap-1.5 text-sm font-semibold text-indigo-600 dark:text-indigo-400 bg-indigo-50 dark:bg-indigo-900/20 border border-indigo-200 dark:border-indigo-800 px-3 py-1.5 rounded-lg hover:bg-indigo-100 transition-colors">
                        View Results →
                    </a>
                </div>
            </div>
            @endforeach
        </div>
    </div>
    @endif

    @if($openElections->isEmpty() && $publishedElections->isEmpty())
    <div class="rounded-xl border-2 border-dashed border-gray-200 dark:border-gray-700 text-center py-16">
        <svg class="w-12 h-12 mx-auto mb-3 text-gray-300 dark:text-gray-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                  d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z"/>
        </svg>
        <p class="text-sm text-gray-400">No elections available for you at this time.</p>
    </div>
    @endif

    @endif {{-- end voter view --}}

</div>
@endsection
