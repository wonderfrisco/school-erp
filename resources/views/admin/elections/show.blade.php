@extends('layouts.app')
@section('page_title', $vote->name)

@push('styles')
<style>
/* Donut ring animation */
.donut-ring { transition: stroke-dasharray 1s cubic-bezier(0.4,0,0.2,1); }

/* Timeline connector line */
.tl-line { position:absolute; left:10px; top:20px; bottom:0; width:2px; background:linear-gradient(to bottom,#e2e8f0,transparent); }
.tl-line.done { background:linear-gradient(to bottom,#10b981,#e2e8f0); }

/* Action card hover */
.act-card { transition: transform 0.2s cubic-bezier(0.34,1.3,0.64,1), box-shadow 0.2s ease, border-color 0.2s ease; }
.act-card:hover { transform: translateY(-2px); box-shadow: 0 8px 24px -6px rgba(0,0,0,0.1); }
</style>
@endpush

@section('breadcrumb')
    <a href="{{ route('admin.elections.index') }}" class="hover:text-primary-600">Elections</a>
    <span class="mx-2">/</span>
    <span>{{ $vote->name }}</span>
@endsection

@section('content')
@php
    $status      = $vote->statusLabel();
    $turnoutPct  = $eligibleVoterCount > 0 ? (int) min(100, round($uniqueVoters / $eligibleVoterCount * 100)) : 0;
    $declarePct  = $vote->positions_count > 0 ? (int) round($declaredCount / $vote->positions_count * 100) : 0;

    $statusColor = match($status) {
        'Open'              => ['bg'=>'#ecfdf5','text'=>'#059669','border'=>'#a7f3d0','dot'=>'#10b981','animate'=>true],
        'Results Published' => ['bg'=>'#ede9fe','text'=>'#7c3aed','border'=>'#c4b5fd','dot'=>'#8b5cf6','animate'=>false],
        'Upcoming'          => ['bg'=>'#fffbeb','text'=>'#d97706','border'=>'#fde68a','dot'=>'#f59e0b','animate'=>false],
        'Closed'            => ['bg'=>'#fef2f2','text'=>'#dc2626','border'=>'#fecaca','dot'=>'#ef4444','animate'=>false],
        default             => ['bg'=>'#f8fafc','text'=>'#64748b','border'=>'#e2e8f0','dot'=>'#94a3b8','animate'=>false],
    };
@endphp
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

    @include('admin.elections.partials._election-nav')

    {{-- ── Stats cards ── --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">

        {{-- Positions --}}
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 border-t-4 border-t-sky-400 p-5 shadow-sm">
            <div class="flex items-start justify-between mb-3">
                <div class="w-9 h-9 rounded-xl bg-sky-50 dark:bg-sky-500/10 flex items-center justify-center">
                    <svg class="w-5 h-5 text-sky-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                </div>
            </div>
            <p class="text-3xl font-black text-gray-900 dark:text-white leading-none">{{ $vote->positions_count }}</p>
            <p class="text-xs text-gray-500 dark:text-gray-400 font-semibold uppercase tracking-wide mt-1">{{ Str::plural('Position', $vote->positions_count) }}</p>
            <a href="{{ route('admin.elections.positions.index', $vote) }}"
               class="inline-flex items-center gap-1 text-[11px] text-sky-600 dark:text-sky-400 hover:underline mt-2 font-medium">
                Manage <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
            </a>
        </div>

        {{-- Candidates --}}
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 border-t-4 border-t-violet-400 p-5 shadow-sm">
            <div class="flex items-start justify-between mb-3">
                <div class="w-9 h-9 rounded-xl bg-violet-50 dark:bg-violet-500/10 flex items-center justify-center">
                    <svg class="w-5 h-5 text-violet-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                </div>
            </div>
            <p class="text-3xl font-black text-gray-900 dark:text-white leading-none">{{ $totalCandidates }}</p>
            <p class="text-xs text-gray-500 dark:text-gray-400 font-semibold uppercase tracking-wide mt-1">Candidates</p>
            <a href="{{ route('admin.elections.candidates.index', $vote) }}"
               class="inline-flex items-center gap-1 text-[11px] text-violet-600 dark:text-violet-400 hover:underline mt-2 font-medium">
                Manage <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
            </a>
        </div>

        {{-- Votes cast --}}
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 border-t-4 border-t-emerald-400 p-5 shadow-sm">
            <div class="flex items-start justify-between mb-3">
                <div class="w-9 h-9 rounded-xl bg-emerald-50 dark:bg-emerald-500/10 flex items-center justify-center">
                    <svg class="w-5 h-5 text-emerald-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
                @if($uniqueVoters > 0 && $eligibleVoterCount > 0)
                <span class="text-[10px] font-bold text-emerald-600 bg-emerald-50 dark:bg-emerald-900/20 px-1.5 py-0.5 rounded-full">
                    {{ $turnoutPct }}%
                </span>
                @endif
            </div>
            <p class="text-3xl font-black text-emerald-600 dark:text-emerald-400 leading-none">{{ number_format($totalVotes) }}</p>
            <p class="text-xs text-gray-500 dark:text-gray-400 font-semibold uppercase tracking-wide mt-1">Votes Cast</p>
            @if($uniqueVoters > 0)
            <p class="text-[11px] text-gray-400 mt-2">{{ number_format($uniqueVoters) }} unique voter{{ $uniqueVoters !== 1 ? 's' : '' }}</p>
            @endif
        </div>

        {{-- Status --}}
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 p-5 shadow-sm"
             style="border-top: 4px solid {{ $statusColor['dot'] }}">
            <div class="flex items-start justify-between mb-3">
                <div class="w-9 h-9 rounded-xl flex items-center justify-center"
                     style="background:{{ $statusColor['bg'] }}">
                    @if($status === 'Open')
                    <span class="w-3 h-3 rounded-full animate-pulse" style="background:{{ $statusColor['dot'] }}"></span>
                    @elseif($status === 'Results Published')
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="{{ $statusColor['dot'] }}"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                    @else
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="{{ $statusColor['dot'] }}"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    @endif
                </div>
            </div>
            <p class="text-xl font-black leading-none" style="color:{{ $statusColor['text'] }}">{{ $status }}</p>
            <p class="text-xs text-gray-500 dark:text-gray-400 font-semibold uppercase tracking-wide mt-1">Status</p>
            @if($vote->closed_at && !$vote->published_at)
            <p class="text-[11px] text-amber-500 mt-2 font-medium">Awaiting publish</p>
            @elseif($vote->published_at)
            <p class="text-[11px] text-indigo-500 mt-2 font-medium">{{ $vote->published_at->format('d M Y') }}</p>
            @endif
        </div>
    </div>

    {{-- ── Turnout + declaration strip ── --}}
    @if($totalVotes > 0 || $vote->positions_count > 0)
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">

        {{-- Voter turnout --}}
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 p-5 shadow-sm flex items-center gap-5">
            {{-- SVG donut ring (r=15.9155 → circumference≈100) --}}
            <div class="flex-shrink-0">
                <svg class="w-20 h-20 -rotate-90" viewBox="0 0 36 36">
                    <circle cx="18" cy="18" r="15.9155" fill="none" stroke="#f1f5f9" stroke-width="3"/>
                    <circle cx="18" cy="18" r="15.9155" fill="none"
                            stroke="{{ $turnoutPct >= 60 ? '#10b981' : ($turnoutPct >= 30 ? '#f59e0b' : '#ef4444') }}"
                            stroke-width="3" stroke-linecap="round"
                            stroke-dasharray="{{ $turnoutPct }} {{ 100 - $turnoutPct }}"
                            class="donut-ring"/>
                    <text x="18" y="22" text-anchor="middle" fill="{{ $turnoutPct >= 60 ? '#059669' : ($turnoutPct >= 30 ? '#d97706' : '#dc2626') }}"
                          font-size="7" font-weight="900" style="transform:rotate(90deg);transform-origin:18px 18px">
                        {{ $turnoutPct }}%
                    </text>
                </svg>
            </div>
            <div class="min-w-0">
                <p class="text-sm font-bold text-gray-900 dark:text-white">Voter Turnout</p>
                <p class="text-2xl font-black {{ $turnoutPct >= 60 ? 'text-emerald-600' : ($turnoutPct >= 30 ? 'text-amber-500' : 'text-red-500') }} leading-none mt-1">
                    {{ number_format($uniqueVoters) }}
                    <span class="text-base font-semibold text-gray-400">/ {{ number_format($eligibleVoterCount) }}</span>
                </p>
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">eligible {{ Str::plural($vote->eligible_voters) }}</p>
            </div>
        </div>

        {{-- Position declarations --}}
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 p-5 shadow-sm">
            <div class="flex items-center justify-between mb-3">
                <p class="text-sm font-bold text-gray-900 dark:text-white">Position Declarations</p>
                <span class="text-xs font-bold px-2 py-0.5 rounded-full
                             {{ $declaredCount === $vote->positions_count && $vote->positions_count > 0 ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400' : 'bg-gray-100 dark:bg-gray-700 text-gray-500' }}">
                    {{ $declaredCount }} / {{ $vote->positions_count }}
                </span>
            </div>
            <div class="h-2 rounded-full bg-gray-100 dark:bg-gray-700 overflow-hidden mb-2">
                <div class="h-full rounded-full transition-all duration-700"
                     style="width:{{ $declarePct }}%; background:linear-gradient(to right,#6366f1,#8b5cf6)"></div>
            </div>
            <p class="text-xs text-gray-500 dark:text-gray-400">
                @if($declaredCount === $vote->positions_count && $vote->positions_count > 0)
                    <span class="text-emerald-600 dark:text-emerald-400 font-medium">All positions declared</span>
                @elseif($declaredCount > 0)
                    {{ $vote->positions_count - $declaredCount }} position{{ $vote->positions_count - $declaredCount !== 1 ? 's' : '' }} pending declaration
                @else
                    No positions declared yet
                @endif
            </p>
        </div>

    </div>
    @endif

    {{-- ── Results preview (published) ── --}}
    @if($vote->published_at && !empty($winnersByPosition))
    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-gray-100 dark:border-white/5 flex items-center justify-between">
            <div class="flex items-center gap-2">
                <div class="w-7 h-7 rounded-lg bg-amber-50 dark:bg-amber-500/10 flex items-center justify-center">
                    <svg class="w-4 h-4 text-amber-500" fill="currentColor" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                </div>
                <h2 class="text-sm font-bold text-gray-800 dark:text-white">Winners</h2>
            </div>
            <a href="{{ route('admin.elections.results', $vote) }}"
               class="text-xs text-indigo-600 dark:text-indigo-400 hover:underline font-medium flex items-center gap-1">
                Full Results <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
            </a>
        </div>
        <div class="divide-y divide-gray-100 dark:divide-gray-700">
            @foreach($winnersByPosition as $w)
            <div class="flex items-center gap-4 px-5 py-3.5">
                {{-- Photo / initials --}}
                <div class="w-10 h-10 rounded-full flex-shrink-0 overflow-hidden"
                     style="background:linear-gradient(135deg,#f59e0b,#fbbf24);padding:2px">
                    @if($w->photo)
                    <img src="{{ asset('storage/' . $w->photo) }}" class="w-full h-full rounded-full object-cover" style="border:2px solid white" alt="">
                    @else
                    <div class="w-full h-full rounded-full bg-amber-100 flex items-center justify-center text-xs font-bold text-amber-700"
                         style="border:2px solid white">{{ $w->initials }}</div>
                    @endif
                </div>
                {{-- Name + position --}}
                <div class="flex-1 min-w-0">
                    <p class="text-sm font-bold text-gray-900 dark:text-white truncate">{{ $w->name }}</p>
                    <p class="text-xs text-gray-400">{{ $w->position }}</p>
                </div>
                {{-- Vote count --}}
                <div class="text-right flex-shrink-0">
                    <p class="text-sm font-bold text-amber-600">{{ number_format($w->votes) }}</p>
                    <p class="text-[10px] text-gray-400">
                        {{ $w->total > 0 ? round($w->votes / $w->total * 100) : 0 }}% of votes
                    </p>
                </div>
            </div>
            @endforeach
        </div>
    </div>
    @endif

    {{-- ── Timeline ── --}}
    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm p-5">
        <h2 class="text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-widest mb-5">Timeline</h2>

        @php
        $milestones = [];

        if ($vote->nomination_start_at) {
            $milestones[] = [
                'done'  => true,
                'color' => '#f59e0b',
                'label' => 'Nominations',
                'date'  => $vote->nomination_start_at->format('d M Y, H:i') .
                           ($vote->nomination_end_at ? ' → ' . $vote->nomination_end_at->format('d M Y, H:i') : ''),
                'rel'   => null,
                'icon'  => 'M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z',
            ];
        }

        $milestones[] = [
            'done'  => true,
            'color' => '#0ea5e9',
            'label' => 'Voting Period',
            'date'  => $vote->scheduled_start_at->format('d M Y, H:i') . ' → ' . $vote->scheduled_end_at->format('d M Y, H:i'),
            'rel'   => null,
            'icon'  => 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z',
        ];

        if ($vote->opened_at) {
            $milestones[] = [
                'done'  => true,
                'color' => '#10b981',
                'label' => 'Voting Opened',
                'date'  => $vote->opened_at->format('d M Y, H:i'),
                'rel'   => $vote->opened_at->diffForHumans(),
                'icon'  => 'M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
            ];
        }

        if ($vote->closed_at) {
            $milestones[] = [
                'done'  => true,
                'color' => '#ef4444',
                'label' => 'Voting Closed',
                'date'  => $vote->closed_at->format('d M Y, H:i'),
                'rel'   => $vote->closed_at->diffForHumans(),
                'icon'  => 'M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9 0H12m0 0V8m0 4v4',
            ];
        } else {
            $milestones[] = [
                'done'  => false,
                'color' => '#94a3b8',
                'label' => 'Voting Closes',
                'date'  => $vote->scheduled_end_at->format('d M Y, H:i'),
                'rel'   => $vote->scheduled_end_at->isFuture() ? $vote->scheduled_end_at->diffForHumans() : 'overdue',
                'icon'  => 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z',
            ];
        }

        if ($vote->published_at) {
            $milestones[] = [
                'done'  => true,
                'color' => '#8b5cf6',
                'label' => 'Results Published',
                'date'  => $vote->published_at->format('d M Y, H:i'),
                'rel'   => ($vote->publishedBy ? 'by ' . $vote->publishedBy->name : null),
                'icon'  => 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z',
            ];
        } else {
            $milestones[] = [
                'done'  => false,
                'color' => '#94a3b8',
                'label' => 'Results Published',
                'date'  => 'Pending',
                'rel'   => null,
                'icon'  => 'M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z',
            ];
        }
        @endphp

        <div class="space-y-0">
            @foreach($milestones as $mi => $m)
            <div class="flex items-start gap-4 {{ !$loop->last ? 'pb-5' : '' }} relative">
                {{-- Connector line --}}
                @if(!$loop->last)
                <div class="absolute left-[11px] top-6 bottom-0 w-0.5"
                     style="background:{{ $m['done'] ? 'linear-gradient(to bottom,' . $m['color'] . '44,#e2e8f0)' : 'repeating-linear-gradient(to bottom,#e2e8f0 0,#e2e8f0 4px,transparent 4px,transparent 8px)' }}"></div>
                @endif
                {{-- Icon dot --}}
                <div class="w-6 h-6 rounded-full flex items-center justify-center flex-shrink-0 mt-0.5 shadow-sm"
                     style="background:{{ $m['done'] ? $m['color'] : '#f8fafc' }}; border: 2px solid {{ $m['done'] ? $m['color'] : '#e2e8f0' }}">
                    <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24"
                         stroke="{{ $m['done'] ? '#fff' : '#cbd5e1' }}" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="{{ $m['icon'] }}"/>
                    </svg>
                </div>
                {{-- Content --}}
                <div class="flex-1 min-w-0 pt-0">
                    <div class="flex flex-wrap items-center gap-2 mb-0.5">
                        <span class="text-sm font-semibold {{ $m['done'] ? 'text-gray-800 dark:text-white' : 'text-gray-400 dark:text-gray-500' }}">
                            {{ $m['label'] }}
                        </span>
                        @if($m['rel'])
                        <span class="text-[10px] px-2 py-0.5 rounded-full font-medium"
                              style="{{ $m['done'] ? 'background:' . $m['color'] . '18;color:' . $m['color'] : 'background:#f1f5f9;color:#94a3b8' }}">
                            {{ $m['rel'] }}
                        </span>
                        @endif
                    </div>
                    <p class="text-xs {{ $m['done'] ? 'text-gray-500 dark:text-gray-400' : 'text-gray-400 dark:text-gray-600 italic' }}">
                        {{ $m['date'] }}
                    </p>
                </div>
            </div>
            @endforeach
        </div>
    </div>

    {{-- ── Readiness checklist ── --}}
    @can('manage_elections')
    @if(!$vote->published_at)
    @php
        $checks = [
            ['ok' => $vote->positions_count > 0,   'label' => 'At least one position added',    'fix' => route('admin.elections.positions.index', $vote)],
            ['ok' => $totalCandidates > 0,          'label' => 'At least one candidate added',   'fix' => route('admin.elections.candidates.index', $vote)],
            ['ok' => $vote->scheduled_start_at && $vote->scheduled_end_at, 'label' => 'Voting dates configured', 'fix' => route('admin.elections.edit', $vote)],
        ];
        $allReady = collect($checks)->every(fn($c) => $c['ok']);
    @endphp
    <div class="bg-white dark:bg-gray-800 rounded-2xl border {{ $allReady ? 'border-emerald-200 dark:border-emerald-800' : 'border-gray-200 dark:border-gray-700' }} shadow-sm p-5">
        <div class="flex items-center gap-2 mb-4">
            <div class="w-7 h-7 rounded-lg {{ $allReady ? 'bg-emerald-50 dark:bg-emerald-500/10' : 'bg-amber-50 dark:bg-amber-500/10' }} flex items-center justify-center">
                <svg class="w-4 h-4 {{ $allReady ? 'text-emerald-500' : 'text-amber-500' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>
            <h2 class="text-sm font-bold text-gray-800 dark:text-white">Readiness Checklist</h2>
            @if($allReady)
            <span class="text-[10px] font-bold bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400 px-2 py-0.5 rounded-full ml-auto">Ready to open</span>
            @endif
        </div>
        <div class="space-y-2.5">
            @foreach($checks as $check)
            <div class="flex items-center gap-3 p-3 rounded-xl {{ $check['ok'] ? 'bg-emerald-50/50 dark:bg-emerald-900/10' : 'bg-amber-50 dark:bg-amber-900/10 border border-amber-100 dark:border-amber-900/30' }}">
                <div class="w-5 h-5 rounded-full flex items-center justify-center flex-shrink-0
                            {{ $check['ok'] ? 'bg-emerald-100 dark:bg-emerald-500/20' : 'bg-amber-100 dark:bg-amber-500/20' }}">
                    <svg class="w-3 h-3 {{ $check['ok'] ? 'text-emerald-600 dark:text-emerald-400' : 'text-amber-600 dark:text-amber-400' }}"
                         fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        @if($check['ok'])
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                        @else
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01"/>
                        @endif
                    </svg>
                </div>
                <span class="text-sm flex-1 {{ $check['ok'] ? 'text-gray-600 dark:text-gray-400' : 'text-gray-800 dark:text-gray-200 font-medium' }}">
                    {{ $check['label'] }}
                </span>
                @if(!$check['ok'])
                <a href="{{ $check['fix'] }}"
                   class="text-xs text-amber-600 dark:text-amber-400 hover:underline font-semibold flex-shrink-0 flex items-center gap-0.5">
                    Fix <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </a>
                @endif
            </div>
            @endforeach
        </div>
    </div>
    @endif
    @endcan

    {{-- ── Quick Actions ── --}}
    @can('manage_elections')
    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm p-5">
        <h2 class="text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-widest mb-4">Quick Actions</h2>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">

            {{-- Clone --}}
            <form method="POST" action="{{ route('admin.elections.clone', $vote) }}">
                @csrf
                <button type="button" class="act-card w-full text-left flex items-start gap-3 p-4 rounded-xl border border-gray-200 dark:border-gray-700 hover:border-sky-300 dark:hover:border-sky-700 bg-white dark:bg-gray-800"
                        data-name="{{ $vote->name }}"
                        onclick="swalSubmit(this, 'Clone Election', 'Create a copy of \'' + this.dataset.name + '\'? Positions and candidates will be duplicated.', 'Yes, Clone')">
                    <div class="w-8 h-8 rounded-lg bg-sky-50 dark:bg-sky-500/10 flex items-center justify-center flex-shrink-0">
                        <svg class="w-4 h-4 text-sky-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-4 10h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                    </div>
                    <div>
                        <p class="text-sm font-semibold text-gray-800 dark:text-white">Clone Election</p>
                        <p class="text-xs text-gray-400 mt-0.5">Duplicate with all positions &amp; candidates</p>
                    </div>
                </button>
            </form>

            {{-- Audit Log --}}
            <a href="{{ route('admin.elections.audit-log', $vote) }}"
               class="act-card flex items-start gap-3 p-4 rounded-xl border border-gray-200 dark:border-gray-700 hover:border-indigo-300 dark:hover:border-indigo-700">
                <div class="w-8 h-8 rounded-lg bg-indigo-50 dark:bg-indigo-500/10 flex items-center justify-center flex-shrink-0">
                    <svg class="w-4 h-4 text-indigo-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                </div>
                <div>
                    <p class="text-sm font-semibold text-gray-800 dark:text-white">Audit Log</p>
                    <p class="text-xs text-gray-400 mt-0.5">View all activity on this election</p>
                </div>
            </a>

            {{-- Results / PDF --}}
            @if($totalVotes > 0)
            <a href="{{ route('admin.elections.results', $vote) }}"
               class="act-card flex items-start gap-3 p-4 rounded-xl border border-gray-200 dark:border-gray-700 hover:border-emerald-300 dark:hover:border-emerald-700">
                <div class="w-8 h-8 rounded-lg bg-emerald-50 dark:bg-emerald-500/10 flex items-center justify-center flex-shrink-0">
                    <svg class="w-4 h-4 text-emerald-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                </div>
                <div>
                    <p class="text-sm font-semibold text-gray-800 dark:text-white">View Results</p>
                    <p class="text-xs text-gray-400 mt-0.5">Full breakdown with charts &amp; PDF export</p>
                </div>
            </a>
            @else
            <div class="flex items-start gap-3 p-4 rounded-xl border border-dashed border-gray-200 dark:border-gray-700 opacity-50">
                <div class="w-8 h-8 rounded-lg bg-gray-50 dark:bg-gray-700 flex items-center justify-center flex-shrink-0">
                    <svg class="w-4 h-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                </div>
                <div>
                    <p class="text-sm font-semibold text-gray-500">View Results</p>
                    <p class="text-xs text-gray-400 mt-0.5">Available once votes are cast</p>
                </div>
            </div>
            @endif
        </div>
    </div>
    @endcan

    {{-- ── Settings ── --}}
    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm p-5">
        <h2 class="text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-widest mb-4">Settings</h2>
        <div class="grid grid-cols-2 sm:grid-cols-3 gap-4">
            <div class="space-y-0.5">
                <p class="text-[10px] font-semibold text-gray-400 uppercase tracking-wide">Eligible Voters</p>
                <p class="text-sm font-semibold text-gray-800 dark:text-gray-200">{{ $vote->audienceLabel() }}</p>
            </div>
            <div class="space-y-0.5">
                <p class="text-[10px] font-semibold text-gray-400 uppercase tracking-wide">Anonymous</p>
                <p class="text-sm font-semibold {{ $vote->is_anonymous ? 'text-emerald-600 dark:text-emerald-400' : 'text-gray-500' }}">
                    {{ $vote->is_anonymous ? 'Yes' : 'No' }}
                </p>
            </div>
            <div class="space-y-0.5">
                <p class="text-[10px] font-semibold text-gray-400 uppercase tracking-wide">Created</p>
                <p class="text-sm font-semibold text-gray-800 dark:text-gray-200">
                    {{ $vote->created_at->format('d M Y') }}
                    @if($vote->createdBy) <span class="font-normal text-gray-400">by {{ $vote->createdBy->name }}</span>@endif
                </p>
            </div>
        </div>
        @if($vote->description)
        <div class="mt-4 pt-4 border-t border-gray-100 dark:border-white/5">
            <p class="text-[10px] font-semibold text-gray-400 uppercase tracking-wide mb-1">Description</p>
            <p class="text-sm text-gray-600 dark:text-gray-400 leading-relaxed">{{ $vote->description }}</p>
        </div>
        @endif
    </div>

    {{-- ── Danger zone ── --}}
    @can('manage_elections')
    @if(!$vote->is_open && $totalVotes === 0)
    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-red-200 dark:border-red-900/40 shadow-sm p-5">
        <h2 class="text-xs font-bold text-red-500 uppercase tracking-widest mb-3">Danger Zone</h2>
        <div class="flex items-center justify-between gap-4 p-4 rounded-xl bg-red-50 dark:bg-red-900/10">
            <div>
                <p class="text-sm font-semibold text-gray-800 dark:text-gray-200">Delete this election</p>
                <p class="text-xs text-gray-400 mt-0.5">Permanently removes all positions and candidates. Cannot be undone.</p>
            </div>
            <form method="POST" action="{{ route('admin.elections.destroy', $vote) }}">
                @csrf @method('DELETE')
                <button type="button" class="btn-danger text-xs flex-shrink-0"
                        data-name="{{ $vote->name }}"
                        onclick="swalSubmit(this, 'Delete Election', 'Delete \'' + this.dataset.name + '\'? All positions and candidates will also be removed. This cannot be undone.', 'Yes, Delete')">
                    Delete Election
                </button>
            </form>
        </div>
    </div>
    @endif
    @endcan

</div>
@endsection
