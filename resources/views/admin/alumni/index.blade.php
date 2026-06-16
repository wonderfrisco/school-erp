@extends('layouts.app')
@section('page_title','Alumni Registry')

@section('content')
<div class="space-y-5" x-data="{
    search: '{{ $search }}',
    year: '{{ $yearFilter ?? '' }}',
    program: '{{ $progFilter ?? '' }}',
    results: [],
    total: {{ $alumni->total() }},
    loading: false,
    liveMode: false,
    timer: null,
    init() {
        // Switch to live mode once the user starts typing
        this.$watch('search', v  => { if(v.length>0||this.liveMode) this.doLive(); });
        this.$watch('year',    () => { if(this.liveMode) this.doLive(); else this.submitForm(); });
        this.$watch('program', () => { if(this.liveMode) this.doLive(); else this.submitForm(); });
    },
    doLive() {
        this.liveMode = true;
        clearTimeout(this.timer);
        if (!this.search.trim() && !this.year && !this.program) {
            this.liveMode = false;
            this.results  = [];
            return;
        }
        this.timer = setTimeout(() => this.fetch(), 280);
    },
    async fetch() {
        this.loading = true;
        try {
            const p = new URLSearchParams();
            if (this.search)  p.set('search',  this.search);
            if (this.year)    p.set('year',     this.year);
            if (this.program) p.set('program',  this.program);
            const res  = await fetch('{{ route('admin.alumni.index') }}?' + p.toString(), {
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
            });
            this.results = await res.json();
            this.total   = this.results.length;
        } catch {}
        this.loading = false;
    },
    clearAll() { this.search=''; this.year=''; this.program=''; this.liveMode=false; this.results=[]; this.total={{ $alumni->total() }}; },
    submitForm() { document.getElementById('alumniFilterForm')?.submit(); }
}">

{{-- ── Header ── --}}
<div class="flex items-start justify-between gap-4 flex-wrap">
    <div>
        <h1 class="text-xl font-bold text-gray-900 dark:text-white tracking-tight">Alumni Registry</h1>
        <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">Manage and track school graduates</p>
    </div>
    <div class="flex gap-2 flex-wrap">
        <button @click="$dispatch('open-bulk-sms')"
                class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl border border-gray-200 dark:border-white/10 bg-white dark:bg-white/5 text-sm font-medium text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-white/10 transition-colors">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/>
            </svg>
            Bulk SMS
        </button>
        <a href="{{ route('admin.alumni.create') }}"
           class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold shadow-sm transition-colors">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
            </svg>
            Add Alumni
        </a>
    </div>
</div>

{{-- ── KPI Strip ── --}}
<div class="grid grid-cols-3 gap-3">
    @php
    $kpis = [
        ['Total Alumni',     $total,      'text-gray-900 dark:text-white',           'bg-gray-50 dark:bg-white/5',           'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z'],
        [date('Y').' Cohort', $cohortSize, 'text-violet-600 dark:text-violet-400',    'bg-violet-50 dark:bg-violet-500/10',   'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z'],
        ['Contactable',      $withPhone,  'text-emerald-600 dark:text-emerald-400',   'bg-emerald-50 dark:bg-emerald-500/10', 'M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z'],
    ];
    @endphp
    @foreach($kpis as [$lbl, $val, $valCls, $bg, $icon])
    <div class="rounded-2xl {{ $bg }} border border-gray-100 dark:border-white/8 p-4 flex items-center gap-3">
        <div class="w-9 h-9 rounded-xl bg-white/60 dark:bg-black/20 flex items-center justify-center flex-shrink-0">
            <svg class="w-4 h-4 {{ $valCls }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                <path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}"/>
            </svg>
        </div>
        <div>
            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wide">{{ $lbl }}</p>
            <p class="text-2xl font-black {{ $valCls }} tabular-nums leading-tight">{{ number_format($val) }}</p>
        </div>
    </div>
    @endforeach
</div>

{{-- ── Main card ── --}}
<div class="card p-0 overflow-hidden">

    {{-- Cohort year tabs --}}
    @if($years->isNotEmpty())
    <div class="px-5 pt-4 pb-0 flex items-center gap-2 flex-wrap border-b border-gray-100 dark:border-white/5">
        <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wide mr-1 mb-4">Cohort</span>
        <button @click="year=''; program=''; search=''; liveMode=false; submitForm()"
                class="px-3 py-1.5 rounded-full text-xs font-semibold mb-4 transition-all {{ !$yearFilter ? 'bg-emerald-600 text-white shadow-sm' : 'text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-200' }}">
            All
        </button>
        @foreach($years as $yr)
        <a href="{{ route('admin.alumni.index', array_merge(request()->except('year','page'), ['year'=>$yr])) }}"
           class="px-3 py-1.5 rounded-full text-xs font-semibold mb-4 transition-all {{ $yearFilter == $yr ? 'bg-emerald-600 text-white shadow-sm' : 'text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-200 hover:bg-gray-100 dark:hover:bg-white/8' }}">
            {{ $yr }}
        </a>
        @endforeach
    </div>
    @endif

    {{-- Filter toolbar --}}
    <form method="GET" id="alumniFilterForm" class="px-5 py-3 border-b border-gray-100 dark:border-white/5 flex flex-wrap items-center gap-3">

        {{-- Live search --}}
        <div class="relative flex-1 min-w-52 max-w-sm">
            <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 pointer-events-none transition-colors z-10"
                 :class="search ? 'text-emerald-500' : 'text-gray-400'"
                 fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
            </svg>
            <input type="text" name="search" x-model="search"
                   placeholder="Search by name or index number…"
                   class="form-input h-9 text-sm w-full transition-all"
                   style="padding-left:2.25rem;padding-right:2rem;"
                   :class="search ? 'border-emerald-400 dark:border-emerald-500/50 ring-1 ring-emerald-400/20' : ''"
                   autocomplete="off" spellcheck="false">
            <button x-show="search" type="button" @click="search=''; doLive()" x-cloak
                    class="absolute right-2.5 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600 dark:hover:text-gray-300 transition-colors p-0.5 rounded-full hover:bg-gray-100 dark:hover:bg-white/10">
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        {{-- Programme filter --}}
        @if($programmes->isNotEmpty())
        <select name="program" x-model="program" class="form-input h-9 text-sm pr-8 min-w-40">
            <option value="">All programmes</option>
            @foreach($programmes as $prog)
            <option value="{{ $prog }}" {{ $progFilter === $prog ? 'selected' : '' }}>{{ $prog }}</option>
            @endforeach
        </select>
        @endif

        {{-- Result count / loading --}}
        <div class="text-sm text-gray-500 dark:text-gray-400 flex items-center gap-2">
            <svg x-show="loading" class="w-4 h-4 text-emerald-500 animate-spin" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
            </svg>
            <span x-show="!loading">
                <span class="font-semibold text-gray-800 dark:text-gray-200" x-text="liveMode ? results.length : {{ $alumni->total() }}"></span>
                alumni
            </span>
        </div>

        {{-- Clear all filters --}}
        @if($search || $yearFilter || $progFilter)
        <a href="{{ route('admin.alumni.index') }}"
           class="text-xs text-gray-400 hover:text-gray-600 dark:hover:text-gray-300 underline-offset-2 hover:underline whitespace-nowrap">
            Clear filters
        </a>
        @endif
    </form>

    {{-- Active filter chips --}}
    @if($search || $yearFilter || $progFilter)
    <div class="px-5 py-2 border-b border-gray-100 dark:border-white/5 flex flex-wrap gap-2">
        @if($search)
        <span class="inline-flex items-center gap-1.5 text-xs font-medium px-2.5 py-1 rounded-full bg-emerald-50 dark:bg-emerald-500/10 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-500/25">
            <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
            "{{ $search }}"
            <a href="{{ route('admin.alumni.index', array_merge(request()->except('search','page'))) }}" class="ml-0.5 opacity-60 hover:opacity-100">✕</a>
        </span>
        @endif
        @if($yearFilter)
        <span class="inline-flex items-center gap-1.5 text-xs font-medium px-2.5 py-1 rounded-full bg-violet-50 dark:bg-violet-500/10 text-violet-700 dark:text-violet-300 border border-violet-200 dark:border-violet-500/25">
            Cohort {{ $yearFilter }}
            <a href="{{ route('admin.alumni.index', array_merge(request()->except('year','page'))) }}" class="ml-0.5 opacity-60 hover:opacity-100">✕</a>
        </span>
        @endif
        @if($progFilter)
        <span class="inline-flex items-center gap-1.5 text-xs font-medium px-2.5 py-1 rounded-full bg-blue-50 dark:bg-blue-500/10 text-blue-700 dark:text-blue-300 border border-blue-200 dark:border-blue-500/25">
            {{ $progFilter }}
            <a href="{{ route('admin.alumni.index', array_merge(request()->except('program','page'))) }}" class="ml-0.5 opacity-60 hover:opacity-100">✕</a>
        </span>
        @endif
    </div>
    @endif

    {{-- Table — server-rendered rows (hidden in live mode) --}}
    <div x-show="!liveMode">
        @if($alumni->isNotEmpty())
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 dark:bg-white/[0.02] border-b border-gray-100 dark:border-white/5">
                    <tr>
                        <th class="px-5 py-3 text-left text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Alumni</th>
                        <th class="px-4 py-3 text-left text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Index No.</th>
                        <th class="px-4 py-3 text-center text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Cohort</th>
                        <th class="px-4 py-3 text-left text-[11px] font-semibold text-gray-500 uppercase tracking-wider hidden sm:table-cell">Programme</th>
                        <th class="px-4 py-3 text-left text-[11px] font-semibold text-gray-500 uppercase tracking-wider hidden lg:table-cell">Occupation</th>
                        <th class="px-4 py-3 text-left text-[11px] font-semibold text-gray-500 uppercase tracking-wider hidden md:table-cell">Phone</th>
                        <th class="px-5 py-3 text-right text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50 dark:divide-white/[0.04]">
                    @foreach($alumni as $a)
                    @php $initial = strtoupper(substr($a->full_name, 0, 1)); @endphp
                    <tr class="hover:bg-gray-50/60 dark:hover:bg-white/[0.02] transition-colors group cursor-pointer"
                        onclick="window.location='{{ route('admin.alumni.show', $a) }}'">
                        <td class="px-5 py-3.5">
                            <div class="flex items-center gap-3">
                                <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-violet-100 to-indigo-100 dark:from-violet-900/30 dark:to-indigo-900/30 text-violet-700 dark:text-violet-400 flex items-center justify-center text-sm font-bold flex-shrink-0">
                                    {{ $initial }}
                                </div>
                                <div>
                                    <p class="font-semibold text-gray-900 dark:text-white text-sm leading-tight">{{ $a->full_name }}</p>
                                    @if($a->current_location)
                                    <p class="text-[11px] text-gray-400 mt-0.5 flex items-center gap-1">
                                        <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                        {{ $a->current_location }}
                                    </p>
                                    @endif
                                </div>
                            </div>
                        </td>
                        <td class="px-4 py-3.5">
                            <span class="font-mono text-xs text-gray-500 dark:text-gray-400">{{ $a->index_number }}</span>
                        </td>
                        <td class="px-4 py-3.5 text-center">
                            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-violet-100 dark:bg-violet-500/15 text-violet-700 dark:text-violet-300">
                                {{ $a->graduation_year }}
                            </span>
                        </td>
                        <td class="px-4 py-3.5 hidden sm:table-cell">
                            @if($a->program)
                            <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-medium bg-blue-50 dark:bg-blue-500/10 text-blue-700 dark:text-blue-300 border border-blue-100 dark:border-blue-500/20">
                                {{ $a->program }}
                            </span>
                            @else
                            <span class="text-gray-300 dark:text-gray-600">—</span>
                            @endif
                        </td>
                        <td class="px-4 py-3.5 hidden lg:table-cell">
                            <span class="text-sm text-gray-600 dark:text-gray-400">{{ $a->current_occupation ?? '—' }}</span>
                        </td>
                        <td class="px-4 py-3.5 hidden md:table-cell">
                            @if($a->phone_number)
                            <a href="tel:{{ $a->phone_number }}" onclick="event.stopPropagation()"
                               class="text-sm text-emerald-600 dark:text-emerald-400 hover:underline flex items-center gap-1">
                                <svg class="w-3 h-3 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                                {{ $a->phone_number }}
                            </a>
                            @else
                            <span class="text-gray-300 dark:text-gray-600">—</span>
                            @endif
                        </td>
                        <td class="px-5 py-3.5 text-right" onclick="event.stopPropagation()">
                            <div class="flex items-center justify-end gap-0.5 opacity-0 group-hover:opacity-100 transition-opacity">
                                <a href="{{ route('admin.alumni.show', $a) }}" title="View profile"
                                   class="w-8 h-8 inline-flex items-center justify-center rounded-lg text-primary-600 dark:text-primary-400 hover:bg-primary-50 dark:hover:bg-primary-500/10 transition-colors">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                </a>
                                <a href="{{ route('admin.alumni.edit', $a) }}" title="Edit"
                                   class="w-8 h-8 inline-flex items-center justify-center rounded-lg text-gray-500 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-white/10 transition-colors">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                </a>
                            </div>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if($alumni->hasPages())
        <div class="px-5 py-3 border-t border-gray-100 dark:border-white/5">
            {{ $alumni->withQueryString()->links() }}
        </div>
        @endif

        @else
        {{-- Empty state --}}
        <div class="py-20 text-center">
            <div class="w-16 h-16 rounded-2xl bg-violet-50 dark:bg-violet-500/10 flex items-center justify-center mx-auto mb-4">
                <svg class="w-8 h-8 text-violet-400 dark:text-violet-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                </svg>
            </div>
            @if($search || $yearFilter || $progFilter)
            <p class="text-sm font-semibold text-gray-700 dark:text-gray-200">No alumni match your filters</p>
            <p class="text-xs text-gray-400 mt-1">Try adjusting or <a href="{{ route('admin.alumni.index') }}" class="text-emerald-600 hover:underline">clearing the filters</a>.</p>
            @else
            <p class="text-sm font-semibold text-gray-700 dark:text-gray-200">No alumni records yet</p>
            <p class="text-xs text-gray-400 mt-1">Graduate a final-year class to create alumni records automatically.</p>
            <a href="{{ route('admin.alumni.create') }}" class="inline-flex items-center gap-2 mt-4 px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold transition-colors">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                Add manually
            </a>
            @endif
        </div>
        @endif
    </div>

    {{-- Live search results --}}
    <div x-show="liveMode" x-cloak>
        <div x-show="loading" class="py-12 text-center">
            <svg class="w-8 h-8 text-emerald-500 animate-spin mx-auto" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/></svg>
        </div>
        <div x-show="!loading && results.length === 0" class="py-12 text-center">
            <p class="text-sm font-semibold text-gray-500 dark:text-gray-400">No alumni match "<span x-text="search"></span>"</p>
        </div>
        <div x-show="!loading && results.length > 0" class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 dark:bg-white/[0.02] border-b border-gray-100 dark:border-white/5">
                    <tr>
                        <th class="px-5 py-3 text-left text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Alumni</th>
                        <th class="px-4 py-3 text-left text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Index No.</th>
                        <th class="px-4 py-3 text-center text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Cohort</th>
                        <th class="px-4 py-3 text-left text-[11px] font-semibold text-gray-500 uppercase tracking-wider hidden sm:table-cell">Programme</th>
                        <th class="px-4 py-3 text-left text-[11px] font-semibold text-gray-500 uppercase tracking-wider hidden md:table-cell">Phone</th>
                        <th class="px-5 py-3 text-right text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50 dark:divide-white/[0.04]">
                    <template x-for="a in results" :key="a.id">
                        <tr class="hover:bg-gray-50/60 dark:hover:bg-white/[0.02] transition-colors group cursor-pointer"
                            @click="window.location = a.show_url">
                            <td class="px-5 py-3.5">
                                <div class="flex items-center gap-3">
                                    <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-violet-100 to-indigo-100 dark:from-violet-900/30 dark:to-indigo-900/30 text-violet-700 dark:text-violet-400 flex items-center justify-center text-sm font-bold flex-shrink-0"
                                         x-text="a.initial"></div>
                                    <p class="font-semibold text-gray-900 dark:text-white text-sm" x-text="a.full_name"></p>
                                </div>
                            </td>
                            <td class="px-4 py-3.5">
                                <span class="font-mono text-xs text-gray-500 dark:text-gray-400" x-text="a.index_number"></span>
                            </td>
                            <td class="px-4 py-3.5 text-center">
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-violet-100 dark:bg-violet-500/15 text-violet-700 dark:text-violet-300" x-text="a.graduation_year"></span>
                            </td>
                            <td class="px-4 py-3.5 hidden sm:table-cell">
                                <template x-if="a.program">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-medium bg-blue-50 dark:bg-blue-500/10 text-blue-700 dark:text-blue-300 border border-blue-100 dark:border-blue-500/20" x-text="a.program"></span>
                                </template>
                                <template x-if="!a.program"><span class="text-gray-300 dark:text-gray-600">—</span></template>
                            </td>
                            <td class="px-4 py-3.5 hidden md:table-cell">
                                <template x-if="a.phone_number">
                                    <a :href="'tel:' + a.phone_number" @click.stop
                                       class="text-sm text-emerald-600 dark:text-emerald-400 hover:underline flex items-center gap-1">
                                        <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                                        <span x-text="a.phone_number"></span>
                                    </a>
                                </template>
                                <template x-if="!a.phone_number"><span class="text-gray-300 dark:text-gray-600">—</span></template>
                            </td>
                            <td class="px-5 py-3.5 text-right" @click.stop>
                                <div class="flex items-center justify-end gap-0.5 opacity-0 group-hover:opacity-100 transition-opacity">
                                    <a :href="a.show_url" title="View" class="w-8 h-8 inline-flex items-center justify-center rounded-lg text-primary-600 dark:text-primary-400 hover:bg-primary-50 dark:hover:bg-primary-500/10 transition-colors">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                    </a>
                                    <a :href="a.edit_url" title="Edit" class="w-8 h-8 inline-flex items-center justify-center rounded-lg text-gray-500 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-white/10 transition-colors">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </div>

</div>{{-- end main card --}}

{{-- Bulk SMS Modal --}}
<div x-data="{ open:false, year:'{{ $yearFilter ?? '' }}' }" @open-bulk-sms.window="open=true" x-show="open" x-cloak
     class="fixed inset-0 z-50 flex items-center justify-center p-4"
     @keydown.escape.window="open=false">
    <div class="fixed inset-0 bg-black/50 backdrop-blur-sm" @click="open=false"></div>
    <div class="relative bg-white dark:bg-gray-900 rounded-2xl shadow-2xl max-w-md w-full p-6 z-10 border border-gray-200 dark:border-white/10" @click.stop>
        <div class="flex items-center gap-3 mb-5">
            <div class="w-9 h-9 rounded-xl bg-emerald-100 dark:bg-emerald-900/30 flex items-center justify-center flex-shrink-0">
                <svg class="w-4 h-4 text-emerald-600 dark:text-emerald-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/></svg>
            </div>
            <div>
                <h3 class="text-base font-bold text-gray-900 dark:text-white">Bulk SMS to Alumni</h3>
                <p class="text-xs text-gray-500 mt-0.5">Send a message to all alumni or a specific cohort</p>
            </div>
            <button @click="open=false" class="ml-auto w-8 h-8 flex items-center justify-center rounded-xl text-gray-400 hover:bg-gray-100 dark:hover:bg-white/10 transition-colors">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
        <form method="POST" action="{{ route('admin.alumni.bulk-sms') }}" class="space-y-4">
            @csrf
            <div>
                <label class="form-label">Cohort Year <span class="text-gray-400 font-normal">(optional)</span></label>
                <select name="year" x-model="year" class="form-input w-full">
                    <option value="">All cohorts</option>
                    @foreach($years as $yr)
                    <option value="{{ $yr }}">{{ $yr }}</option>
                    @endforeach
                </select>
                <p class="text-xs text-gray-400 mt-1" x-text="year ? 'Sending to ' + year + ' cohort only' : 'Sending to all alumni with phone numbers'"></p>
            </div>
            <div>
                <label class="form-label">Message <span class="text-red-500">*</span></label>
                <textarea name="message" required rows="4" maxlength="320" class="form-input w-full resize-none" placeholder="Type your message…"></textarea>
                <p class="text-xs text-gray-400 mt-1">Max 320 characters · {{ $withPhone }} alumni have phone numbers</p>
            </div>
            <div class="flex gap-3 pt-1">
                <button type="button" @click="open=false" class="btn-secondary flex-1">Cancel</button>
                <button type="submit" class="flex-1 inline-flex items-center justify-center gap-2 px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold transition-colors">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/></svg>
                    Send SMS
                </button>
            </div>
        </form>
    </div>
</div>

</div>
@endsection
