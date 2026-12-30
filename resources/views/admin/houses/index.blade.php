@extends('layouts.app')
@section('page_title', 'Houses')

@section('breadcrumb')
    <span class="text-gray-700 dark:text-gray-300">Houses</span>
@endsection

@section('content')
@php
    $overallPct = $stats['capacity'] > 0 ? round(($stats['students'] / $stats['capacity']) * 100) : 0;
    $housesData = $houses->map(fn($h) => [
        'name'   => strtolower($h->name),
        'masters' => strtolower($h->houseMasters->pluck('full_name')->implode(' ')),
        'gender' => $h->gender,
        'closed' => (bool) $h->is_closed,
        'pct'    => $h->capacity > 0 ? (int) round(($h->students_count / $h->capacity) * 100) : 0,
    ])->values()->toArray();
@endphp

<div class="space-y-6" x-data="housesManager()">

    {{-- ── Page header ─────────────────────────────────────────────── --}}
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-gray-900 dark:text-white">Houses</h1>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">Manage boarding and day student house allocations</p>
        </div>
        @can('manage_houses')
        <div class="flex items-center gap-2 shrink-0">
            <form method="POST" action="{{ route('admin.houses.sync-all') }}" id="syncAllForm">
                @csrf
                <button type="button"
                        onclick="_showModal({title:'Sync All Counts?',text:'Recalculate occupancy counts for every house from live student data.',confirmText:'Yes, sync all'}).then(ok=>ok&&document.getElementById('syncAllForm').submit())"
                        class="inline-flex items-center gap-2 text-sm font-semibold px-3.5 py-2 rounded-xl border border-violet-200 dark:border-violet-500/30 bg-violet-50 dark:bg-violet-500/10 text-violet-700 dark:text-violet-400 hover:bg-violet-100 dark:hover:bg-violet-500/20 transition-colors">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                    </svg>
                    Sync Counts
                </button>
            </form>
            <a href="{{ route('admin.houses.create') }}"
               class="btn-primary inline-flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                </svg>
                New House
            </a>
        </div>
        @endcan
    </div>

    {{-- ── Stats row ────────────────────────────────────────────────── --}}
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
        @foreach([
            ['label' => 'Total Houses',   'value' => $stats['total'],    'icon' => 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6', 'color' => 'text-violet-600 dark:text-violet-400', 'bg' => 'bg-violet-50 dark:bg-violet-500/10'],
            ['label' => 'Total Students', 'value' => $stats['students'], 'icon' => 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z', 'color' => 'text-emerald-600 dark:text-emerald-400', 'bg' => 'bg-emerald-50 dark:bg-emerald-500/10'],
            ['label' => 'Total Capacity', 'value' => $stats['capacity'], 'icon' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2', 'color' => 'text-sky-600 dark:text-sky-400', 'bg' => 'bg-sky-50 dark:bg-sky-500/10'],
            ['label' => 'Open Houses',    'value' => $stats['open'],     'icon' => 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z', 'color' => 'text-amber-600 dark:text-amber-400', 'bg' => 'bg-amber-50 dark:bg-amber-500/10'],
        ] as $stat)
        <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-200/70 dark:border-white/8 p-4 flex items-center gap-3 shadow-sm">
            <div class="w-10 h-10 rounded-xl {{ $stat['bg'] }} flex items-center justify-center shrink-0">
                <svg class="w-5 h-5 {{ $stat['color'] }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="{{ $stat['icon'] }}"/>
                </svg>
            </div>
            <div class="min-w-0">
                <p class="text-2xl font-bold text-gray-900 dark:text-white leading-tight">{{ $stat['value'] }}</p>
                <p class="text-xs text-gray-500 dark:text-gray-400 truncate">{{ $stat['label'] }}</p>
            </div>
        </div>
        @endforeach
    </div>

    {{-- Overall occupancy banner --}}
    @if($stats['capacity'] > 0)
    <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-200/70 dark:border-white/8 px-5 py-3.5 shadow-sm">
        <div class="flex items-center justify-between mb-1.5">
            <div class="flex items-center gap-2">
                <span class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide">Overall Occupancy</span>
                @if($yearFilter && $yearFilter !== $activeYearId)
                    @php $yl = $academicYears->firstWhere('id', $yearFilter)?->name ?? '' @endphp
                    @if($yl)
                    <span class="text-[10px] font-semibold px-2 py-0.5 rounded-full bg-amber-100 dark:bg-amber-500/15 text-amber-700 dark:text-amber-300">
                        {{ $yl }}
                    </span>
                    @endif
                @elseif(!$yearFilter)
                    <span class="text-[10px] font-semibold px-2 py-0.5 rounded-full bg-gray-100 dark:bg-white/8 text-gray-500 dark:text-gray-400">
                        All Years
                    </span>
                @endif
            </div>
            <span class="text-sm font-bold {{ $overallPct >= 90 ? 'text-red-600' : ($overallPct >= 70 ? 'text-amber-600' : 'text-emerald-600') }}">
                {{ $stats['students'] }} / {{ $stats['capacity'] }} &nbsp;·&nbsp; {{ $overallPct }}%
            </span>
        </div>
        <div class="w-full h-2.5 bg-gray-100 dark:bg-white/8 rounded-full overflow-hidden">
            <div class="h-full rounded-full transition-all duration-700
                {{ $overallPct >= 100 ? 'bg-red-500' : ($overallPct >= 90 ? 'bg-orange-500' : ($overallPct >= 70 ? 'bg-amber-400' : 'bg-emerald-500')) }}"
                 style="width: {{ min(100, $overallPct) }}%"></div>
        </div>
    </div>
    @endif

    {{-- House masters who can't open their house yet --}}
    @php $blocked = $houses->flatMap->houseMasters->filter(fn ($m) => $m->houseAccessIssue()); @endphp
    @if($blocked->isNotEmpty())
    <div class="flex items-start gap-3 rounded-2xl px-5 py-3.5 bg-amber-50 dark:bg-amber-500/10 ring-1 ring-amber-200 dark:ring-amber-500/30 text-sm text-amber-800 dark:text-amber-300">
        <svg class="w-5 h-5 shrink-0 mt-px" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>
        <p>
            <span class="font-semibold">{{ $blocked->count() }} {{ Str::plural('house master', $blocked->count()) }} can't open their house yet</span>
            — they need a login account with the house master or mistress role. They're marked ⚠ below; open the house to fix each one.
        </p>
    </div>
    @endif

    {{-- ── Filter bar ───────────────────────────────────────────────── --}}
    <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-200/70 dark:border-white/8 px-4 py-3 shadow-sm flex flex-wrap items-center gap-3">

        {{-- Academic Year (server-side — triggers page reload) --}}
        <form method="GET" action="{{ route('admin.houses.index') }}" class="shrink-0">
            <select name="year_id" onchange="this.form.submit()"
                    class="text-sm border border-gray-200 dark:border-white/10 rounded-xl px-3 py-2 bg-gray-50 dark:bg-slate-700 text-gray-700 dark:text-gray-200 focus:outline-none focus:ring-2 focus:ring-emerald-400">
                <option value="" {{ $yearFilter === null ? 'selected' : '' }}>All Years</option>
                @foreach($academicYears as $ay)
                <option value="{{ $ay->id }}" {{ $yearFilter == $ay->id ? 'selected' : '' }}>
                    {{ $ay->name }}{{ $ay->is_active ? ' ✓' : '' }}
                </option>
                @endforeach
            </select>
        </form>

        {{-- Search --}}
        <div class="relative flex-1 min-w-[160px]">
            <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11A6 6 0 115 11a6 6 0 0112 0z"/>
            </svg>
            <input x-model.debounce.200="search" type="text" placeholder="House or master…"
                   class="w-full pl-9 pr-3 py-2 text-sm border border-gray-200 dark:border-white/10 rounded-xl bg-gray-50 dark:bg-slate-700 text-gray-900 dark:text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-emerald-400 transition-all">
        </div>

        {{-- Gender filter --}}
        <div class="flex items-center gap-1 bg-gray-100 dark:bg-slate-700 rounded-xl p-1">
            @foreach(['all' => 'All', 'male' => 'Male', 'female' => 'Female', 'mixed' => 'Mixed'] as $val => $lbl)
            <button @click="genderFilter = '{{ $val }}'"
                    :class="genderFilter === '{{ $val }}' ? 'bg-white dark:bg-slate-600 shadow text-gray-900 dark:text-white' : 'text-gray-500 dark:text-gray-400 hover:text-gray-700'"
                    class="px-3 py-1.5 text-xs font-semibold rounded-lg transition-all">{{ $lbl }}</button>
            @endforeach
        </div>

        {{-- Status filter --}}
        <div class="flex items-center gap-1 bg-gray-100 dark:bg-slate-700 rounded-xl p-1">
            @foreach(['all' => 'All', 'open' => 'Open', 'near' => 'Near Full', 'closed' => 'Closed'] as $val => $lbl)
            <button @click="statusFilter = '{{ $val }}'"
                    :class="statusFilter === '{{ $val }}' ? 'bg-white dark:bg-slate-600 shadow text-gray-900 dark:text-white' : 'text-gray-500 dark:text-gray-400 hover:text-gray-700'"
                    class="px-3 py-1.5 text-xs font-semibold rounded-lg transition-all">{{ $lbl }}</button>
            @endforeach
        </div>

        {{-- View toggle --}}
        <div class="flex items-center gap-1 bg-gray-100 dark:bg-slate-700 rounded-xl p-1 ml-auto">
            <button @click="view='grid'" :class="view==='grid' ? 'bg-white dark:bg-slate-600 shadow text-gray-900 dark:text-white' : 'text-gray-400'" class="p-1.5 rounded-lg transition-all" title="Grid view">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>
            </button>
            <button @click="view='list'" :class="view==='list' ? 'bg-white dark:bg-slate-600 shadow text-gray-900 dark:text-white' : 'text-gray-400'" class="p-1.5 rounded-lg transition-all" title="List view">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
            </button>
        </div>
    </div>

    {{-- ── No results ───────────────────────────────────────────────── --}}
    <div x-show="noResults()" x-cloak class="text-center py-16 text-gray-400">
        <svg class="w-12 h-12 mx-auto mb-3 opacity-40" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
            <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
        </svg>
        <p class="font-semibold text-sm">No houses match your filters</p>
        <button @click="search='';genderFilter='all';statusFilter='all'" class="mt-2 text-xs text-emerald-600 hover:underline">Clear filters</button>
    </div>

    {{-- ── GRID VIEW ────────────────────────────────────────────────── --}}
    <div x-show="view === 'grid'" x-cloak class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">

        @foreach($houses as $i => $house)
        @php
            $pct       = $house->capacity > 0 ? (int) round(($house->students_count / $house->capacity) * 100) : 0;
            $available = max(0, $house->capacity - $house->students_count);
            $hex       = $house->color?->hex_code ?? '#6366f1';
            $genderIcon = match($house->gender) {
                'male'   => 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z',
                'female' => 'M5.121 17.804A13.937 13.937 0 0112 16c2.5 0 4.847.655 6.879 1.804M15 10a3 3 0 11-6 0 3 3 0 016 0z',
                default  => 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z',
            };
            $card = $housesData[$i];
        @endphp
        <div x-show="matchesCard(@js($card))" x-cloak
             class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-200/70 dark:border-white/8 shadow-sm overflow-hidden flex flex-col hover:shadow-md transition-shadow group">

            {{-- Color accent stripe --}}
            <div class="h-1.5 w-full" style="background-color: {{ $hex }}"></div>

            {{-- Card body --}}
            <div class="p-5 flex-1 flex flex-col gap-4">

                {{-- Header row --}}
                <div class="flex items-start justify-between gap-3">
                    <div class="flex items-center gap-3 min-w-0">
                        {{-- House color avatar --}}
                        <div class="w-11 h-11 rounded-xl shrink-0 flex items-center justify-center shadow-sm font-bold text-white text-base"
                             style="background-color: {{ $hex }}">
                            {{ strtoupper(substr($house->name, 0, 1)) }}
                        </div>
                        <div class="min-w-0">
                            <h3 class="font-bold text-gray-900 dark:text-white truncate">{{ $house->name }}</h3>
                            <div class="flex items-center gap-1.5 mt-0.5">
                                <svg class="w-3.5 h-3.5 text-gray-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="{{ $genderIcon }}"/>
                                </svg>
                                <span class="text-xs text-gray-500 dark:text-gray-400 capitalize">{{ ucfirst($house->gender) }}</span>
                                @if($house->house_number)
                                <span class="text-gray-300 dark:text-gray-600">·</span>
                                <span class="text-xs text-gray-500 dark:text-gray-400">House {{ $house->house_number }}</span>
                                @endif
                            </div>
                        </div>
                    </div>

                    {{-- Status badge --}}
                    @if($house->is_closed)
                        <span class="shrink-0 inline-flex items-center gap-1 px-2.5 py-1 text-xs font-semibold rounded-full bg-red-100 text-red-700 dark:bg-red-500/15 dark:text-red-400">
                            <span class="w-1.5 h-1.5 rounded-full bg-red-500"></span>Closed
                        </span>
                    @elseif($pct >= 100)
                        <span class="shrink-0 inline-flex items-center gap-1 px-2.5 py-1 text-xs font-semibold rounded-full bg-red-100 text-red-700 dark:bg-red-500/15 dark:text-red-400">
                            <span class="w-1.5 h-1.5 rounded-full bg-red-500"></span>Full
                        </span>
                    @elseif($pct >= 90)
                        <span class="shrink-0 inline-flex items-center gap-1 px-2.5 py-1 text-xs font-semibold rounded-full bg-amber-100 text-amber-700 dark:bg-amber-500/15 dark:text-amber-400">
                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span>Near Full
                        </span>
                    @else
                        <span class="shrink-0 inline-flex items-center gap-1 px-2.5 py-1 text-xs font-semibold rounded-full bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-400">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>Open
                        </span>
                    @endif
                </div>

                {{-- House masters --}}
                <div class="flex items-start gap-1.5 text-xs">
                    <svg class="w-3.5 h-3.5 mt-px shrink-0 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                    @if($house->houseMasters->isNotEmpty())
                        <span class="text-gray-600 dark:text-gray-300 font-medium">
                            @foreach($house->houseMasters as $m)
                                @php $issue = $m->houseAccessIssue(); @endphp
                                <span @if($issue) class="text-amber-700 dark:text-amber-400" title="{{ $issue['label'] }}" @endif>{{ $m->full_name }}@if($issue) ⚠@endif</span>{{ $loop->last ? '' : ',' }}
                            @endforeach
                        </span>
                    @else
                        <span class="text-gray-400 italic">No house master</span>
                    @endif
                </div>

                {{-- Occupancy bar --}}
                <div>
                    <div class="flex items-center justify-between text-xs mb-1.5">
                        <span class="text-gray-500 dark:text-gray-400 font-medium">
                            <span class="font-bold text-gray-700 dark:text-gray-200">{{ $house->students_count }}</span> / {{ $house->capacity }} students
                        </span>
                        <span class="font-bold {{ $pct >= 90 ? 'text-red-500' : ($pct >= 70 ? 'text-amber-500' : 'text-emerald-600 dark:text-emerald-400') }}">
                            {{ $pct }}%
                        </span>
                    </div>
                    <div class="w-full h-2 bg-gray-100 dark:bg-white/8 rounded-full overflow-hidden">
                        <div class="h-full rounded-full transition-all duration-500
                            {{ $pct >= 100 ? 'bg-red-500' : ($pct >= 90 ? 'bg-orange-500' : ($pct >= 70 ? 'bg-amber-400' : 'bg-emerald-500')) }}"
                             style="width: {{ min(100, $pct) }}%"></div>
                    </div>
                </div>

                {{-- Mini stats --}}
                <div class="grid grid-cols-3 gap-2">
                    @foreach([
                        ['label' => 'Enrolled',  'value' => $house->students_count],
                        ['label' => 'Capacity',  'value' => $house->capacity],
                        ['label' => 'Available', 'value' => $available],
                    ] as $s)
                    <div class="text-center bg-gray-50 dark:bg-white/5 rounded-xl py-2">
                        <p class="text-base font-bold text-gray-900 dark:text-white leading-tight">{{ $s['value'] }}</p>
                        <p class="text-[10px] text-gray-400 mt-0.5">{{ $s['label'] }}</p>
                    </div>
                    @endforeach
                </div>
            </div>

            {{-- Footer actions --}}
            <div class="px-5 pb-4 flex items-center justify-end gap-1.5 border-t border-gray-100 dark:border-white/6 pt-3.5">
                {{-- View students --}}
                <a href="{{ route('admin.houses.show', $house) }}"
                   title="View Students"
                   class="p-2 rounded-xl border border-emerald-200 dark:border-emerald-500/30 bg-emerald-50 dark:bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 shadow-sm hover:bg-emerald-100 dark:hover:bg-emerald-500/20 hover:shadow-md hover:-translate-y-0.5 active:translate-y-0 active:shadow-sm transition-all duration-150 cursor-pointer">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                    </svg>
                </a>
                {{-- Download dropdown visible to any view_houses user --}}
                <div class="relative" x-data="{ open: false }">
                    <button @click="open=!open" @click.outside="open=false"
                            title="Download list"
                            class="p-2 rounded-xl border border-violet-200 dark:border-violet-500/30 bg-violet-50 dark:bg-violet-500/10 text-violet-600 dark:text-violet-400 shadow-sm hover:bg-violet-100 dark:hover:bg-violet-500/20 hover:shadow-md hover:-translate-y-0.5 active:translate-y-0 active:shadow-sm transition-all duration-150 cursor-pointer">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                        </svg>
                    </button>
                    <div x-show="open" x-cloak
                         class="absolute right-0 bottom-full mb-2 w-36 bg-white dark:bg-slate-700 border border-gray-100 dark:border-white/10 rounded-xl shadow-lg py-1 z-20">
                        <a href="{{ route('admin.houses.download', ['house' => $house, 'fmt' => 'excel']) }}"
                           class="flex items-center gap-2 px-3 py-2 text-xs text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-white/5">
                            <svg class="w-3.5 h-3.5 text-green-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                            Excel
                        </a>
                        <a href="{{ route('admin.houses.download', ['house' => $house, 'fmt' => 'pdf']) }}"
                           class="flex items-center gap-2 px-3 py-2 text-xs text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-white/5">
                            <svg class="w-3.5 h-3.5 text-red-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                            PDF
                        </a>
                    </div>
                </div>
                @can('manage_houses')
                {{-- Edit --}}
                <a href="{{ route('admin.houses.edit', $house) }}"
                   title="Edit House"
                   class="p-2 rounded-xl border border-blue-200 dark:border-blue-500/30 bg-blue-50 dark:bg-blue-500/10 text-blue-600 dark:text-blue-400 shadow-sm hover:bg-blue-100 dark:hover:bg-blue-500/20 hover:shadow-md hover:-translate-y-0.5 active:translate-y-0 active:shadow-sm transition-all duration-150 cursor-pointer">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                    </svg>
                </a>
                {{-- Close / Re-open --}}
                <form method="POST" action="{{ route('admin.houses.toggle-closed', $house) }}" id="toggle-closed-{{ $house->id }}">
                    @csrf @method('PATCH')
                    <button type="button"
                            title="{{ $house->is_closed ? 'Re-open House' : 'Close House' }}"
                            onclick="_showModal({title:'{{ $house->is_closed ? 'Re-open' : 'Close' }} house?',text:'{{ addslashes($house->name) }} will be marked as {{ $house->is_closed ? 'open' : 'closed' }}.',confirmText:'{{ $house->is_closed ? 'Yes, re-open' : 'Yes, close it' }}',danger:{{ $house->is_closed ? 'false' : 'true' }}}).then(ok=>ok&&document.getElementById('toggle-closed-{{ $house->id }}').submit())"
                            class="p-2 rounded-xl border shadow-sm hover:shadow-md hover:-translate-y-0.5 active:translate-y-0 active:shadow-sm transition-all duration-150 cursor-pointer
                                {{ $house->is_closed
                                    ? 'border-emerald-200 dark:border-emerald-500/30 bg-emerald-50 dark:bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 hover:bg-emerald-100 dark:hover:bg-emerald-500/20'
                                    : 'border-red-200 dark:border-red-500/30 bg-red-50 dark:bg-red-500/10 text-red-500 dark:text-red-400 hover:bg-red-100 dark:hover:bg-red-500/20' }}">
                        @if($house->is_closed)
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8 11V7a4 4 0 118 0m-4 8v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2z"/>
                        </svg>
                        @else
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zM10 9V7a2 2 0 114 0v2"/>
                        </svg>
                        @endif
                    </button>
                </form>
                {{-- Delete — hidden while the house still has students assigned --}}
                @if($house->students_count === 0)
                <form method="POST" action="{{ route('admin.houses.destroy', $house) }}" id="del-grid-{{ $house->id }}">
                    @csrf @method('DELETE')
                    <button type="button"
                            title="Delete House"
                            onclick="_showModal({title:'Delete {{ addslashes($house->name) }}?',text:'This is permanent.',confirmText:'Yes, delete',danger:true}).then(ok=>ok&&document.getElementById('del-grid-{{ $house->id }}').submit())"
                            class="p-2 rounded-xl border border-red-200 dark:border-red-500/30 bg-red-50 dark:bg-red-500/10 text-red-500 dark:text-red-400 shadow-sm hover:bg-red-100 dark:hover:bg-red-500/20 hover:shadow-md hover:-translate-y-0.5 active:translate-y-0 active:shadow-sm transition-all duration-150 cursor-pointer">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                        </svg>
                    </button>
                </form>
                @endif
                @endcan
            </div>
        </div>
        @endforeach
    </div>

    {{-- ── LIST VIEW ────────────────────────────────────────────────── --}}
    <div x-show="view === 'list'" x-cloak class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-200/70 dark:border-white/8 shadow-sm overflow-hidden">
        <table class="w-full text-sm">
            <thead>
                <tr class="border-b border-gray-100 dark:border-white/8 bg-gray-50/60 dark:bg-white/3 text-left">
                    <th class="px-5 py-3.5 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide">House</th>
                    <th class="px-4 py-3.5 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide">Gender</th>
                    <th class="px-4 py-3.5 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide">House Masters</th>
                    <th class="px-4 py-3.5 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide">Students</th>
                    <th class="px-4 py-3.5 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide">Occupancy</th>
                    <th class="px-4 py-3.5 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide">Status</th>
                    <th class="px-4 py-3.5 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-white/6">
                @foreach($houses as $i => $house)
                @php
                    $pct = $house->capacity > 0 ? (int) round(($house->students_count / $house->capacity) * 100) : 0;
                    $hex = $house->color?->hex_code ?? '#6366f1';
                    $card = $housesData[$i];
                @endphp
                <tr x-show="matchesCard(@js($card))" x-cloak
                    class="hover:bg-gray-50/70 dark:hover:bg-white/3 transition-colors">
                    <td class="px-5 py-3.5">
                        <div class="flex items-center gap-3">
                            <div class="w-8 h-8 rounded-lg shrink-0 flex items-center justify-center font-bold text-white text-sm"
                                 style="background-color: {{ $hex }}">
                                {{ strtoupper(substr($house->name, 0, 1)) }}
                            </div>
                            <span class="font-semibold text-gray-900 dark:text-white">{{ $house->name }}</span>
                        </div>
                    </td>
                    <td class="px-4 py-3.5 text-gray-600 dark:text-gray-300 capitalize">{{ ucfirst($house->gender) }}</td>
                    <td class="px-4 py-3.5 text-gray-600 dark:text-gray-300">
                        @forelse($house->houseMasters as $m)
                            @php $issue = $m->houseAccessIssue(); @endphp
                            <span class="block leading-snug @if($issue) text-amber-700 dark:text-amber-400 @endif" @if($issue) title="{{ $issue['label'] }}" @endif>{{ $m->full_name }}@if($issue) ⚠@endif</span>
                        @empty
                            <span class="text-gray-400 italic">None</span>
                        @endforelse
                    </td>
                    <td class="px-4 py-3.5 text-gray-700 dark:text-gray-300 font-medium">
                        {{ $house->students_count }} / {{ $house->capacity }}
                    </td>
                    <td class="px-4 py-3.5">
                        <div class="flex items-center gap-2">
                            <div class="w-24 h-1.5 bg-gray-100 dark:bg-white/8 rounded-full overflow-hidden">
                                <div class="h-full rounded-full {{ $pct >= 100 ? 'bg-red-500' : ($pct >= 90 ? 'bg-orange-500' : ($pct >= 70 ? 'bg-amber-400' : 'bg-emerald-500')) }}"
                                     style="width: {{ min(100, $pct) }}%"></div>
                            </div>
                            <span class="text-xs font-semibold {{ $pct >= 90 ? 'text-red-500' : ($pct >= 70 ? 'text-amber-500' : 'text-emerald-600 dark:text-emerald-400') }}">
                                {{ $pct }}%
                            </span>
                        </div>
                    </td>
                    <td class="px-4 py-3.5">
                        @if($house->is_closed)
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 text-xs font-semibold rounded-full bg-red-100 text-red-700 dark:bg-red-500/15 dark:text-red-400">
                                <span class="w-1.5 h-1.5 rounded-full bg-red-500"></span>Closed
                            </span>
                        @elseif($pct >= 100)
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 text-xs font-semibold rounded-full bg-red-100 text-red-700 dark:bg-red-500/15 dark:text-red-400">
                                <span class="w-1.5 h-1.5 rounded-full bg-red-500"></span>Full
                            </span>
                        @elseif($pct >= 90)
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 text-xs font-semibold rounded-full bg-amber-100 text-amber-700 dark:bg-amber-500/15 dark:text-amber-400">
                                <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>Near Full
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 text-xs font-semibold rounded-full bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-400">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>Open
                            </span>
                        @endif
                    </td>
                    <td class="px-4 py-3.5 text-right">
                        <div class="flex items-center justify-end gap-1.5">
                            <a href="{{ route('admin.houses.show', $house) }}"
                               title="View Students"
                               class="p-1.5 rounded-lg border border-emerald-200 dark:border-emerald-500/30 bg-emerald-50 dark:bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 shadow-sm hover:bg-emerald-100 dark:hover:bg-emerald-500/20 hover:shadow-md hover:-translate-y-0.5 active:translate-y-0 active:shadow-sm transition-all duration-150 cursor-pointer">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                                </svg>
                            </a>
                            @can('manage_houses')
                            <a href="{{ route('admin.houses.edit', $house) }}"
                               title="Edit House"
                               class="p-1.5 rounded-lg border border-blue-200 dark:border-blue-500/30 bg-blue-50 dark:bg-blue-500/10 text-blue-600 dark:text-blue-400 shadow-sm hover:bg-blue-100 dark:hover:bg-blue-500/20 hover:shadow-md hover:-translate-y-0.5 active:translate-y-0 active:shadow-sm transition-all duration-150 cursor-pointer">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                </svg>
                            </a>
                            <form method="POST" action="{{ route('admin.houses.toggle-closed', $house) }}" id="toggle-closed-list-{{ $house->id }}">
                                @csrf @method('PATCH')
                                <button type="button"
                                        title="{{ $house->is_closed ? 'Re-open House' : 'Close House' }}"
                                        onclick="_showModal({title:'{{ $house->is_closed ? 'Re-open' : 'Close' }} house?',text:'{{ addslashes($house->name) }} will be marked as {{ $house->is_closed ? 'open' : 'closed' }}.',confirmText:'{{ $house->is_closed ? 'Yes, re-open' : 'Yes, close it' }}',danger:{{ $house->is_closed ? 'false' : 'true' }}}).then(ok=>ok&&document.getElementById('toggle-closed-list-{{ $house->id }}').submit())"
                                        class="p-1.5 rounded-lg border shadow-sm hover:shadow-md hover:-translate-y-0.5 active:translate-y-0 active:shadow-sm transition-all duration-150 cursor-pointer
                                            {{ $house->is_closed
                                                ? 'border-emerald-200 dark:border-emerald-500/30 bg-emerald-50 dark:bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 hover:bg-emerald-100 dark:hover:bg-emerald-500/20'
                                                : 'border-red-200 dark:border-red-500/30 bg-red-50 dark:bg-red-500/10 text-red-500 dark:text-red-400 hover:bg-red-100 dark:hover:bg-red-500/20' }}">
                                    @if($house->is_closed)
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 11V7a4 4 0 118 0m-4 8v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2z"/>
                                    </svg>
                                    @else
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zM10 9V7a2 2 0 114 0v2"/>
                                    </svg>
                                    @endif
                                </button>
                            </form>
                            <a href="{{ route('admin.houses.download', ['house' => $house, 'fmt' => 'excel']) }}"
                               title="Download Excel"
                               class="p-1.5 rounded-lg border border-violet-200 dark:border-violet-500/30 bg-violet-50 dark:bg-violet-500/10 text-violet-600 dark:text-violet-400 shadow-sm hover:bg-violet-100 dark:hover:bg-violet-500/20 hover:shadow-md hover:-translate-y-0.5 active:translate-y-0 active:shadow-sm transition-all duration-150 cursor-pointer">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                                </svg>
                            </a>
                            <a href="{{ route('admin.houses.download', ['house' => $house, 'fmt' => 'pdf']) }}"
                               title="Download PDF"
                               class="p-1.5 rounded-lg border border-red-200 dark:border-red-500/30 bg-red-50 dark:bg-red-500/10 text-red-500 dark:text-red-400 shadow-sm hover:bg-red-100 dark:hover:bg-red-500/20 hover:shadow-md hover:-translate-y-0.5 active:translate-y-0 active:shadow-sm transition-all duration-150 cursor-pointer">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                                </svg>
                            </a>
                            {{-- Delete — hidden while the house still has students assigned --}}
                            @if($house->students_count === 0)
                            <form method="POST" action="{{ route('admin.houses.destroy', $house) }}" id="del-list-{{ $house->id }}">
                                @csrf @method('DELETE')
                                <button type="button"
                                        title="Delete House"
                                        onclick="_showModal({title:'Delete {{ addslashes($house->name) }}?',text:'This is permanent.',confirmText:'Yes, delete',danger:true}).then(ok=>ok&&document.getElementById('del-list-{{ $house->id }}').submit())"
                                        class="p-1.5 rounded-lg border border-red-200 dark:border-red-500/30 bg-red-50 dark:bg-red-500/10 text-red-500 dark:text-red-400 shadow-sm hover:bg-red-100 dark:hover:bg-red-500/20 hover:shadow-md hover:-translate-y-0.5 active:translate-y-0 active:shadow-sm transition-all duration-150 cursor-pointer">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                    </svg>
                                </button>
                            </form>
                            @endif
                            @endcan
                        </div>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>

        @if($houses->isEmpty())
        <div class="text-center py-16 text-gray-400">
            <p class="text-sm">No houses found. <a href="{{ route('admin.houses.create') }}" class="text-emerald-600 hover:underline">Create one</a>.</p>
        </div>
        @endif
    </div>

</div>

<script>
function housesManager() {
    const cards = @json($housesData);

    return {
        search: '',
        genderFilter: 'all',
        statusFilter: 'all',
        view: 'grid',

        matchesCard(card) {
            if (this.genderFilter !== 'all' && this.genderFilter !== card.gender) return false;

            if (this.statusFilter === 'open'   && (card.closed || card.pct >= 90))  return false;
            if (this.statusFilter === 'near'   && (!card.closed && (card.pct < 90 || card.pct >= 100))) return false;
            if (this.statusFilter === 'closed' && !card.closed && card.pct < 100)   return false;

            if (this.search && !(card.name + ' ' + card.masters).includes(this.search.toLowerCase())) return false;

            return true;
        },

        noResults() {
            if (!this.search && this.genderFilter === 'all' && this.statusFilter === 'all') return false;
            return cards.every(c => !this.matchesCard(c));
        },
    };
}
</script>
@endsection
