@extends('layouts.app')
@section('page_title', 'Live Dashboard')

@section('breadcrumb')
    <a href="{{ route('admin.elections.index') }}" class="hover:text-primary-600">Elections</a>
    <span class="mx-2">/</span>
    <span>Live Dashboard</span>
@endsection

@push('styles')
<style>
/* ── Pulse ring on live indicator ── */
.live-dot { position:relative; display:inline-block; }
.live-dot::after {
    content:''; position:absolute; inset:-4px; border-radius:50%;
    border:2px solid #10b981; opacity:0;
    animation: live-ping 1.6s cubic-bezier(0,0,.2,1) infinite;
}
@keyframes live-ping { 75%,100% { transform:scale(1.8); opacity:0; } 0% { opacity:.6; } }

/* ── Vote bar animation ── */
.vote-bar { height:100%; border-radius:9999px; transition: width 0.9s cubic-bezier(0.4,0,0.2,1); }

/* ── Card hover ── */
.dash-card { transition: box-shadow .2s, transform .15s; }
.dash-card:hover { box-shadow:0 8px 28px -4px rgba(0,0,0,.09); transform:translateY(-1px); }

/* ── Shimmer on refresh ── */
@keyframes shimmer-row {
    0%   { opacity: 1; }
    50%  { opacity: 0.55; }
    100% { opacity: 1; }
}
.refreshing .shimmer-target { animation: shimmer-row .5s ease; }
</style>
@endpush

@section('content')
@php
    $statusMeta = [];
    if ($selectedVote) {
        $statusMeta = match($selectedVote->statusLabel()) {
            'Open'              => ['strip'=>'#10b981','pill'=>'bg-emerald-500','label'=>'Open','dot'=>true],
            'Results Published' => ['strip'=>'#8b5cf6','pill'=>'bg-violet-600','label'=>'Published','dot'=>false],
            'Upcoming'          => ['strip'=>'#f59e0b','pill'=>'bg-amber-400','label'=>'Upcoming','dot'=>false],
            'Closed'            => ['strip'=>'#ef4444','pill'=>'bg-red-500','label'=>'Closed','dot'=>false],
            default             => ['strip'=>'#94a3b8','pill'=>'bg-gray-400','label'=>$selectedVote->statusLabel(),'dot'=>false],
        };
    }
@endphp

<div class="space-y-5"
     x-data="liveDashboard({{ $selectedVote?->id ?? 'null' }})"
     x-init="init()">

{{-- ── Page header ── --}}
<div class="flex items-start justify-between gap-4 flex-wrap">
    <div class="flex items-center gap-4">
        <div class="w-12 h-12 rounded-2xl flex items-center justify-center shadow-sm flex-shrink-0"
             style="background:linear-gradient(135deg,#10b981,#0ea5e9)">
            <svg class="w-6 h-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
            </svg>
        </div>
        <div>
            <div class="flex items-center gap-2.5">
                <h1 class="text-2xl font-extrabold text-gray-900 dark:text-white leading-tight">Live Dashboard</h1>
                <template x-if="data.is_open">
                    <span class="flex items-center gap-1.5 text-xs font-bold px-2.5 py-1 rounded-full bg-emerald-500 text-white">
                        <span class="live-dot w-2 h-2 rounded-full bg-white/80 inline-block"></span>
                        LIVE
                    </span>
                </template>
            </div>
            <p class="text-sm text-gray-400 mt-0.5">Real-time vote monitoring — refreshes every 30 seconds</p>
        </div>
    </div>

    <div class="flex items-center gap-2">
        {{-- Manual refresh --}}
        <button @click="refresh()"
                :disabled="loading"
                class="inline-flex items-center gap-1.5 text-xs font-semibold px-3 py-2 rounded-xl
                       bg-gray-100 dark:bg-white/10 text-gray-600 dark:text-gray-300
                       hover:bg-gray-200 dark:hover:bg-white/15 transition-colors border border-gray-200 dark:border-white/10
                       disabled:opacity-50 disabled:cursor-not-allowed">
            <svg class="w-3.5 h-3.5" :class="loading ? 'animate-spin' : ''"
                 fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
            </svg>
            <span x-text="loading ? 'Refreshing…' : 'Refresh'"></span>
        </button>

        {{-- Auto-refresh toggle --}}
        <button @click="autoRefresh = !autoRefresh"
                class="inline-flex items-center gap-1.5 text-xs font-semibold px-3 py-2 rounded-xl border transition-colors"
                :style="autoRefresh
                    ? 'background:#10b98115;color:#10b981;border-color:#10b98130'
                    : 'background:#f8fafc;color:#64748b;border-color:#e2e8f0'">
            <span class="w-2 h-2 rounded-full" :style="autoRefresh ? 'background:#10b981' : 'background:#94a3b8'"></span>
            <span x-text="autoRefresh ? 'Auto ON' : 'Auto OFF'"></span>
        </button>
    </div>
</div>

{{-- ── Election selector ── --}}
<div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm overflow-hidden">
    @if($selectedVote && !empty($statusMeta))
    <div class="h-1" style="background:linear-gradient(to right,{{ $statusMeta['strip'] }},{{ $statusMeta['strip'] }}66)"></div>
    @else
    <div class="h-1" style="background:linear-gradient(to right,#10b981,#0ea5e9)"></div>
    @endif
    <div class="p-5">
        <form method="GET" class="flex flex-wrap items-end gap-4">
            <div class="flex-1 min-w-56 space-y-1">
                <label class="block text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide">Election</label>
                <select name="election_id" class="form-input w-full" onchange="this.form.submit()">
                    @forelse($elections as $e)
                    <option value="{{ $e->id }}" {{ $selectedVote?->id == $e->id ? 'selected' : '' }}>
                        {{ $e->name }} ({{ $e->statusLabel() }})
                    </option>
                    @empty
                    <option value="">No elections</option>
                    @endforelse
                </select>
            </div>
            @if($selectedVote && !empty($statusMeta))
            <div class="flex flex-wrap items-center gap-2 pb-1">
                <span class="inline-flex items-center gap-1.5 text-xs font-bold px-2.5 py-1 rounded-full {{ $statusMeta['pill'] }} text-white">
                    @if($statusMeta['dot'])
                    <span class="w-1.5 h-1.5 rounded-full bg-white/80 animate-pulse"></span>
                    @endif
                    {{ $statusMeta['label'] }}
                </span>
                <span class="text-xs font-semibold px-2.5 py-1 rounded-full bg-gray-100 dark:bg-white/10 text-gray-600 dark:text-gray-300 border border-gray-200 dark:border-white/10">
                    {{ $selectedVote->audienceLabel() }}
                </span>
                @if($selectedVote->positions_count)
                <span class="text-xs font-semibold px-2.5 py-1 rounded-full bg-indigo-50 dark:bg-indigo-500/10 text-indigo-700 dark:text-indigo-300 border border-indigo-200 dark:border-indigo-500/20">
                    {{ $selectedVote->positions_count }} {{ Str::plural('Position', $selectedVote->positions_count) }}
                </span>
                @endif
                <span class="text-xs text-gray-400" x-show="data.updated_at">
                    Last updated: <span x-text="data.updated_at" class="font-semibold text-gray-600 dark:text-gray-300"></span>
                </span>
            </div>
            @endif
        </form>
    </div>
</div>

@if(!$selectedVote)
<div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 py-20 text-center shadow-sm">
    <div class="w-16 h-16 rounded-2xl bg-emerald-50 dark:bg-emerald-500/10 mx-auto mb-4 flex items-center justify-center">
        <svg class="w-8 h-8 text-emerald-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                  d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
        </svg>
    </div>
    <p class="text-sm font-semibold text-gray-500 dark:text-gray-400">No elections available.</p>
</div>

@else

{{-- ── Top stats strip ── --}}
<div class="grid grid-cols-2 lg:grid-cols-4 gap-3" :class="refreshing ? 'refreshing' : ''">
    {{-- Turnout --}}
    <div class="dash-card bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm p-5 col-span-2 lg:col-span-1"
         style="border-top:3px solid #10b981">
        <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-2">Turnout</p>
        <div class="flex items-end gap-2 mb-3">
            <p class="text-4xl font-extrabold text-emerald-600 dark:text-emerald-400 shimmer-target leading-none"
               x-text="data.turnout_pct !== undefined ? data.turnout_pct + '%' : '—'"></p>
        </div>
        <div class="w-full rounded-full h-2 mb-2" style="background:#10b98125">
            <div class="vote-bar" style="background:#10b981"
                 :style="'width:' + (data.turnout_pct || 0) + '%'"></div>
        </div>
        <p class="text-xs text-gray-400 shimmer-target">
            <span class="font-bold text-gray-700 dark:text-gray-200" x-text="data.voted ?? '—'"></span>
            of <span x-text="data.registered ?? '—'"></span> registered
        </p>
    </div>

    {{-- Votes Cast --}}
    <div class="dash-card bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm p-5"
         style="border-top:3px solid #0ea5e9">
        <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-2">Votes Cast</p>
        <p class="text-4xl font-extrabold text-sky-600 dark:text-sky-400 shimmer-target leading-none"
           x-text="data.voted !== undefined ? data.voted.toLocaleString() : '—'"></p>
        <p class="text-xs text-gray-400 mt-2">Unique voters across all positions</p>
    </div>

    {{-- Registered --}}
    <div class="dash-card bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm p-5"
         style="border-top:3px solid #6366f1">
        <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-2">Registered</p>
        <p class="text-4xl font-extrabold text-indigo-600 dark:text-indigo-400 shimmer-target leading-none"
           x-text="data.registered !== undefined ? data.registered.toLocaleString() : '—'"></p>
        <p class="text-xs text-gray-400 mt-2">Eligible {{ $selectedVote->audienceLabel() }} voters</p>
    </div>

    {{-- Countdown / Status --}}
    <div class="dash-card bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm p-5"
         style="border-top:3px solid #f59e0b">
        <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-2">Time Remaining</p>
        <template x-if="data.seconds_remaining !== null && data.seconds_remaining > 0">
            <p class="text-3xl font-extrabold text-amber-600 dark:text-amber-400 leading-none font-mono shimmer-target"
               x-text="formatTime(countdown)"></p>
        </template>
        <template x-if="data.seconds_remaining === 0">
            <p class="text-sm font-bold text-red-500">Scheduled end passed</p>
        </template>
        <template x-if="data.seconds_remaining === null">
            <p class="text-sm text-gray-400">No end time set</p>
        </template>
        <template x-if="!data.is_open">
            <p class="text-xs font-bold text-red-500 mt-1">Election is closed</p>
        </template>
        <template x-if="data.is_open">
            <p class="text-xs text-emerald-600 dark:text-emerald-400 font-semibold mt-1 flex items-center gap-1">
                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse inline-block"></span>
                Voting is open
            </p>
        </template>
    </div>
</div>

{{-- ── Donut + Recent Activity + Class Participation row ── --}}
<div class="grid grid-cols-1 lg:grid-cols-3 gap-5">

    {{-- Turnout donut ── --}}
    <div class="dash-card bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm p-6 flex flex-col items-center justify-center">
        <p class="text-xs font-bold text-gray-400 uppercase tracking-widest mb-4">Overall Turnout</p>
        <div class="relative w-36 h-36">
            <svg viewBox="0 0 36 36" class="w-full h-full -rotate-90">
                <circle cx="18" cy="18" r="15.9155" fill="none"
                        stroke="#f1f5f9" stroke-width="3.5"/>
                <circle cx="18" cy="18" r="15.9155" fill="none"
                        stroke="#10b981" stroke-width="3.5"
                        stroke-linecap="round"
                        :stroke-dasharray="(data.turnout_pct || 0) + ' ' + (100 - (data.turnout_pct || 0))"
                        stroke-dashoffset="0"
                        style="transition:stroke-dasharray .9s cubic-bezier(.4,0,.2,1)"/>
            </svg>
            <div class="absolute inset-0 flex flex-col items-center justify-center">
                <span class="text-2xl font-extrabold text-gray-900 dark:text-white"
                      x-text="(data.turnout_pct || 0) + '%'"></span>
                <span class="text-[10px] font-semibold text-gray-400 uppercase tracking-wide">voted</span>
            </div>
        </div>
        <div class="mt-4 flex items-center gap-5 text-center">
            <div>
                <p class="text-lg font-extrabold text-emerald-600 dark:text-emerald-400" x-text="(data.voted || 0).toLocaleString()"></p>
                <p class="text-[10px] text-gray-400 font-semibold uppercase tracking-wide">Voted</p>
            </div>
            <div class="w-px h-8 bg-gray-200 dark:bg-white/10"></div>
            <div>
                <p class="text-lg font-extrabold text-gray-600 dark:text-gray-300" x-text="Math.max(0, (data.registered || 0) - (data.voted || 0)).toLocaleString()"></p>
                <p class="text-[10px] text-gray-400 font-semibold uppercase tracking-wide">Remaining</p>
            </div>
        </div>
    </div>

    {{-- Recent activity ── --}}
    <div class="dash-card bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm p-5">
        <div class="flex items-center justify-between mb-4">
            <p class="text-xs font-bold text-gray-400 uppercase tracking-widest">Recent Activity <span class="normal-case font-normal">(last 30 min)</span></p>
            <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse" x-show="data.is_open"></span>
        </div>

        <template x-if="!data.recent_activity || data.recent_activity.length === 0">
            <div class="py-6 text-center text-sm text-gray-400 italic">No recent votes recorded.</div>
        </template>

        <div class="space-y-1.5 max-h-72 overflow-y-auto pr-1" x-show="data.recent_activity && data.recent_activity.length > 0">
            <template x-for="(item, i) in (data.recent_activity || [])" :key="i">
                <div class="flex items-center gap-3 py-2 border-b border-gray-50 dark:border-white/[0.04] last:border-0 shimmer-target">
                    <div class="w-8 h-8 rounded-full flex items-center justify-center flex-shrink-0 text-xs font-bold text-white"
                         style="background:#10b981"
                         x-text="item.name.charAt(0).toUpperCase()"></div>
                    <div class="flex-1 min-w-0">
                        <p class="text-xs font-semibold text-gray-800 dark:text-gray-200 truncate" x-text="item.name"></p>
                        <p class="text-[10px] text-gray-400 truncate" x-text="item.class"></p>
                    </div>
                    <span class="text-[10px] text-gray-400 flex-shrink-0 whitespace-nowrap" x-text="item.ago"></span>
                </div>
            </template>
        </div>
    </div>

    {{-- Class participation ── --}}
    <div class="dash-card bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm p-5">
        <div class="flex items-center justify-between mb-4">
            <p class="text-xs font-bold text-gray-400 uppercase tracking-widest">Class Participation</p>
            <span class="text-[10px] font-semibold text-gray-400 bg-gray-100 dark:bg-white/10 px-2 py-0.5 rounded-full"
                  x-text="(data.class_turnout?.length || 0) + ' classes'"></span>
        </div>

        <template x-if="!data.class_turnout || data.class_turnout.length === 0">
            <div class="py-6 text-center text-sm text-gray-400">No class data available yet.</div>
        </template>

        <div class="space-y-2.5 max-h-72 overflow-y-auto pr-1" x-show="data.class_turnout && data.class_turnout.length > 0">
            <template x-for="cls in (data.class_turnout || [])" :key="cls.class">
                <div class="flex items-center gap-3 shimmer-target">
                    <p class="text-xs font-semibold text-gray-700 dark:text-gray-300 w-24 truncate flex-shrink-0"
                       x-text="cls.class"></p>
                    <div class="flex-1 bg-gray-100 dark:bg-white/5 rounded-full h-2 overflow-hidden">
                        <div class="vote-bar"
                             :style="'width:' + cls.pct + '%;background:' + (cls.pct >= 75 ? '#10b981' : cls.pct >= 40 ? '#0ea5e9' : '#f59e0b')">
                        </div>
                    </div>
                    <div class="text-right flex-shrink-0 w-20">
                        <span class="text-xs font-bold"
                              :style="'color:' + (cls.pct >= 75 ? '#10b981' : cls.pct >= 40 ? '#0ea5e9' : '#f59e0b')"
                              x-text="cls.pct + '%'"></span>
                        <span class="text-[10px] text-gray-400 ml-1"
                              x-text="'(' + cls.voted + '/' + cls.total + ')'"></span>
                    </div>
                </div>
            </template>
        </div>
    </div>
</div>

{{-- ── Per-position leaderboards (full width) ── --}}
<div>
    <div class="flex items-center justify-between mb-3">
        <p class="text-xs font-bold text-gray-400 uppercase tracking-widest">Live Leaderboard</p>
        <span class="text-[10px] font-semibold text-gray-400 italic">Not official until declared</span>
    </div>
    <template x-if="!data.positions || data.positions.length === 0">
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 py-10 text-center shadow-sm">
            <p class="text-sm text-gray-400">Loading data…</p>
        </div>
    </template>
    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4" x-show="data.positions && data.positions.length > 0">
        <template x-for="pos in (data.positions || [])" :key="pos.id">
            <div class="dash-card bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm overflow-hidden">
                <div class="px-4 py-3 flex items-center justify-between"
                     :style="'border-left:4px solid ' + pos.color + ';background:' + pos.color + '0a'">
                    <p class="text-sm font-extrabold text-gray-900 dark:text-white" x-text="pos.name"></p>
                    <span class="text-[10px] font-bold px-2 py-0.5 rounded-full text-white"
                          :style="'background:' + pos.color"
                          x-text="(pos.total_votes || 0).toLocaleString() + ' votes'"></span>
                </div>

                <template x-if="pos.total_votes === 0">
                    <div class="px-4 py-6 text-center text-xs text-gray-400">No votes cast yet</div>
                </template>

                <div class="px-4 py-3 space-y-3" x-show="pos.total_votes > 0">
                    <template x-for="(cand, idx) in (pos.candidates || [])" :key="cand.id">
                        <div class="shimmer-target">
                            <div class="flex items-center gap-2.5 mb-1">
                                <span class="w-5 h-5 rounded-full flex items-center justify-center text-[9px] font-black text-white flex-shrink-0"
                                      :style="idx === 0 ? 'background:linear-gradient(135deg,#f59e0b,#fbbf24)'
                                                        : idx === 1 ? 'background:linear-gradient(135deg,#94a3b8,#cbd5e1)'
                                                        : idx === 2 ? 'background:linear-gradient(135deg,#b45309,#d97706)'
                                                        : 'background:' + pos.color + ';opacity:.7'"
                                      x-text="'#' + cand.rank"></span>
                                <template x-if="cand.photo">
                                    <img :src="cand.photo" class="w-7 h-7 rounded-full object-cover flex-shrink-0 shadow-sm">
                                </template>
                                <template x-if="!cand.photo">
                                    <div class="w-7 h-7 rounded-full flex items-center justify-center text-[10px] font-bold text-white flex-shrink-0"
                                         :style="'background:' + pos.color"
                                         x-text="cand.init"></div>
                                </template>
                                <span class="text-xs font-semibold text-gray-800 dark:text-gray-200 truncate flex-1"
                                      x-text="cand.name"></span>
                                <template x-if="idx === 0 && pos.total_votes > 0">
                                    <span class="text-[9px] font-black px-1.5 py-0.5 rounded text-white flex-shrink-0"
                                          :style="'background:' + pos.color">Leading</span>
                                </template>
                            </div>
                            <div class="flex items-center gap-2 pl-7">
                                <div class="flex-1 rounded-full h-1.5 overflow-hidden" style="background:#f1f5f9">
                                    <div class="vote-bar"
                                         :style="'width:' + cand.pct + '%;background:' + (idx === 0 ? pos.color : pos.color + '77')"></div>
                                </div>
                                <span class="text-[10px] font-bold w-16 text-right flex-shrink-0"
                                      :style="'color:' + pos.color"
                                      x-text="cand.votes.toLocaleString() + ' (' + cand.pct + '%)'"></span>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
        </template>
    </div>
</div>

{{-- ── Dashboard status (full width) ── --}}
<div class="dash-card bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm p-5">
    <p class="text-xs font-bold text-gray-400 uppercase tracking-widest mb-4">Dashboard Status</p>
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-x-8 gap-y-4">
        <div>
            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wide mb-1">Next auto-refresh</p>
            <p class="text-sm font-bold text-gray-900 dark:text-white font-mono"
               x-text="autoRefresh ? nextRefreshIn + 's' : 'Paused'"></p>
            <div class="w-full rounded-full h-1 mt-1.5 overflow-hidden bg-gray-100 dark:bg-white/5">
                <div class="vote-bar" style="background:#0ea5e9"
                     :style="'width:' + (autoRefresh ? ((30 - nextRefreshIn) / 30 * 100) : 0) + '%'"></div>
            </div>
        </div>
        <div>
            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wide mb-1">Tab visibility</p>
            <span class="text-xs font-bold px-2 py-0.5 rounded-full"
                  :style="tabVisible ? 'background:#10b98115;color:#10b981' : 'background:#f59e0b15;color:#f59e0b'"
                  x-text="tabVisible ? 'Active' : 'Paused (hidden)'"></span>
        </div>
        <div>
            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wide mb-1">Election status</p>
            <span class="text-xs font-bold px-2 py-0.5 rounded-full"
                  :style="data.is_open ? 'background:#10b98115;color:#10b981' : 'background:#ef444415;color:#ef4444'"
                  x-text="data.is_open ? 'Open' : 'Closed'"></span>
        </div>
        <div>
            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wide mb-1">Refreshes since load</p>
            <p class="text-sm font-bold text-gray-900 dark:text-white" x-text="refreshCount"></p>
        </div>
    </div>
    <p class="text-[11px] text-gray-400 italic mt-4 border-t border-gray-100 dark:border-white/5 pt-3">
        Auto-refresh pauses when tab is hidden or voting is closed. Percentages are live approximations — not final results.
    </p>
</div>

@endif {{-- selectedVote --}}

</div>{{-- x-data --}}

@push('scripts')
<script>
function liveDashboard(electionId) {
    return {
        electionId:    electionId,
        data:          {},
        loading:       false,
        autoRefresh:   true,
        tabVisible:    true,
        refreshCount:  0,
        nextRefreshIn: 30,
        countdown:     0,
        _timer:        null,
        _tick:         null,

        init() {
            if (!this.electionId) return;
            this.refresh();

            // 1-second ticker for countdown & nextRefresh bar
            this._tick = setInterval(() => {
                if (!this.tabVisible || !this.autoRefresh) return;
                this.nextRefreshIn--;
                if (this.countdown > 0) this.countdown--;
                if (this.nextRefreshIn <= 0) {
                    this.nextRefreshIn = 30;
                    this.refresh();
                }
            }, 1000);

            // Pause when tab hidden
            document.addEventListener('visibilitychange', () => {
                this.tabVisible = document.visibilityState === 'visible';
                if (this.tabVisible) this.refresh();
            });
        },

        async refresh() {
            if (this.loading || !this.electionId) return;
            this.loading = true;
            this.refreshing = true;
            try {
                const res  = await fetch(`/admin/elections/${this.electionId}/live-data`, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
                });
                if (!res.ok) throw new Error('Network error');
                const json = await res.json();
                this.data  = json;
                this.countdown = json.seconds_remaining ?? 0;
                this.refreshCount++;
                // Stop auto-refresh when election closes
                if (!json.is_open) this.autoRefresh = false;
            } catch (e) {
                console.warn('Live dashboard fetch failed:', e);
            } finally {
                this.loading    = false;
                this.refreshing = false;
            }
        },

        formatTime(secs) {
            if (!secs || secs <= 0) return '00:00:00';
            const h = Math.floor(secs / 3600);
            const m = Math.floor((secs % 3600) / 60);
            const s = secs % 60;
            return [h, m, s].map(n => String(n).padStart(2, '0')).join(':');
        },
    };
}
</script>
@endpush
@endsection
