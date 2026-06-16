@extends('layouts.app')
@section('page_title', 'Classes & Streams')

@section('breadcrumb')
    <a href="{{ route('admin.academic.years') }}" class="hover:text-emerald-600">Academic</a>
    <span class="mx-2 text-gray-400">/</span>
    <span class="text-gray-700 dark:text-gray-300">Classes</span>
@endsection

@section('content')
@php
    $cardsData = $classes->map(fn($c) => [
        'name'   => strtolower($c->name),
        'level'  => $c->level,
        'active' => (bool) $c->is_active,
    ])->values()->toArray();
@endphp
@php
$levelMeta = [
    'shs'     => ['label'=>'SHS',     'bg'=>'bg-violet-500', 'light'=>'bg-violet-50 dark:bg-violet-500/10', 'text'=>'text-violet-700 dark:text-violet-300', 'ring'=>'ring-violet-200 dark:ring-violet-500/30'],
    'jhs'     => ['label'=>'JHS',     'bg'=>'bg-teal-500',   'light'=>'bg-teal-50 dark:bg-teal-500/10',     'text'=>'text-teal-700 dark:text-teal-300',     'ring'=>'ring-teal-200 dark:ring-teal-500/30'],
    'primary' => ['label'=>'Primary', 'bg'=>'bg-amber-500',  'light'=>'bg-amber-50 dark:bg-amber-500/10',   'text'=>'text-amber-700 dark:text-amber-300',   'ring'=>'ring-amber-200 dark:ring-amber-500/30'],
];
$lmFallback = ['label'=>'?','bg'=>'bg-slate-500','light'=>'bg-slate-50 dark:bg-slate-500/10','text'=>'text-slate-700 dark:text-slate-300','ring'=>'ring-slate-200'];

$totalCapacity = $stats['total_capacity'];
$totalStudents = $stats['total_students'];
$fillPct = $totalCapacity > 0 ? round(($totalStudents / $totalCapacity) * 100) : 0;
@endphp

<div x-data="classesManager()" class="space-y-5">

    {{-- ── Header ──────────────────────────────────────────────────────────── --}}
    <div class="flex items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-gray-900 dark:text-white">Classes &amp; Streams</h1>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">Manage classes, streams and attached subjects</p>
        </div>
        <button onclick="document.getElementById('addClassModal').classList.remove('hidden')"
                class="btn-primary flex items-center gap-2">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
            </svg>
            New Class
        </button>
    </div>

    {{-- Flash --}}
    @if(session('success'))
    <div class="flex items-center gap-2 px-4 py-3 bg-emerald-50 dark:bg-emerald-500/10 border border-emerald-200 dark:border-emerald-500/20 text-emerald-700 dark:text-emerald-400 rounded-xl text-sm">
        <svg class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        {{ session('success') }}
    </div>
    @endif
    @if($errors->any())
    <div class="px-4 py-3 bg-red-50 dark:bg-red-500/10 border border-red-200 dark:border-red-500/20 text-red-700 dark:text-red-400 rounded-xl text-sm space-y-0.5">
        @foreach($errors->all() as $e)<p>{{ $e }}</p>@endforeach
    </div>
    @endif

    {{-- Year context notice — shown when viewing a year other than the active one --}}
    @if($yearFilter !== $activeYearId)
    <div class="flex items-center gap-2 px-4 py-2.5 rounded-xl
        {{ $yearFilter === null
            ? 'bg-gray-50 dark:bg-white/3 border border-gray-200 dark:border-white/8 text-gray-500 dark:text-gray-400'
            : 'bg-amber-50 dark:bg-amber-500/10 border border-amber-200 dark:border-amber-500/25 text-amber-700 dark:text-amber-300' }}
        text-xs font-medium">
        <svg class="w-3.5 h-3.5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
        </svg>
        @if($yearFilter === null)
            Showing student counts across <strong>all academic years</strong>
        @else
            @php $selectedYear = $academicYears->firstWhere('id', $yearFilter) @endphp
            Showing student counts for <strong>{{ $selectedYear?->name }}</strong>
        @endif
        &nbsp;—&nbsp;
        <a href="{{ route('admin.academic.classes') }}" class="underline underline-offset-2 hover:no-underline">
            Back to active year
        </a>
    </div>
    @endif

    {{-- ── Summary Stats ────────────────────────────────────────────────────── --}}
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
        @foreach([
            ['Total Classes',   $stats['total_classes'],  'text-violet-600 dark:text-violet-400', 'bg-violet-50 dark:bg-violet-500/10',  'M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10'],
            ['Total Students',  $stats['total_students'], 'text-blue-600 dark:text-blue-400',     'bg-blue-50 dark:bg-blue-500/10',      'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z'],
            ['Capacity Fill',   $fillPct.'%',             $fillPct >= 80 ? 'text-red-600 dark:text-red-400' : ($fillPct >= 50 ? 'text-amber-600 dark:text-amber-400' : 'text-emerald-600 dark:text-emerald-400'), $fillPct >= 80 ? 'bg-red-50 dark:bg-red-500/10' : ($fillPct >= 50 ? 'bg-amber-50 dark:bg-amber-500/10' : 'bg-emerald-50 dark:bg-emerald-500/10'), 'M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z'],
            ['Needs Setup',     $stats['incomplete'],     $stats['incomplete'] > 0 ? 'text-amber-600 dark:text-amber-400' : 'text-gray-400 dark:text-gray-500', $stats['incomplete'] > 0 ? 'bg-amber-50 dark:bg-amber-500/10' : 'bg-gray-50 dark:bg-gray-800/50', 'M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z'],
        ] as [$label, $value, $color, $bg, $icon])
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-100 dark:border-white/6 shadow-sm p-4 flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl {{ $bg }} flex items-center justify-center flex-shrink-0">
                <svg class="w-5 h-5 {{ $color }}" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="{{ $icon }}"/>
                </svg>
            </div>
            <div class="min-w-0">
                <p class="text-xl font-bold text-gray-900 dark:text-white leading-tight">{{ $value }}</p>
                <p class="text-xs text-gray-400 truncate">{{ $label }}</p>
            </div>
        </div>
        @endforeach
    </div>

    {{-- ── Filter + search bar ──────────────────────────────────────────────── --}}
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-100 dark:border-white/6 shadow-sm p-3 flex flex-wrap items-center gap-3">

        {{-- Academic Year (server-side — triggers page reload, recalculates student counts) --}}
        <form method="GET" action="{{ route('admin.academic.classes') }}" class="shrink-0">
            <select name="year_id" onchange="this.form.submit()"
                    class="text-sm border border-gray-200 dark:border-white/10 rounded-xl px-3 py-2 bg-gray-50 dark:bg-slate-800 text-gray-700 dark:text-gray-200 focus:outline-none focus:ring-2 focus:ring-emerald-400">
                <option value="" {{ $yearFilter === null ? 'selected' : '' }}>All Years</option>
                @foreach($academicYears as $ay)
                <option value="{{ $ay->id }}" {{ $yearFilter == $ay->id ? 'selected' : '' }}>
                    {{ $ay->name }}{{ $ay->is_active ? ' ✓' : '' }}
                </option>
                @endforeach
            </select>
        </form>

        {{-- Search --}}
        <div class="relative flex-1 min-w-[180px]">
            <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
            </svg>
            <input type="text" x-model.debounce.200="search" placeholder="Search classes…"
                   class="w-full pl-9 pr-4 py-2 text-sm bg-gray-50 dark:bg-slate-800 border border-gray-200 dark:border-white/10 rounded-xl text-gray-700 dark:text-gray-300 placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-emerald-400/40 transition-all">
        </div>

        {{-- Level filter --}}
        <div class="flex items-center gap-0.5 bg-gray-100 dark:bg-white/5 rounded-xl p-1">
            @foreach(['all'=>'All','primary'=>'Primary','jhs'=>'JHS','shs'=>'SHS'] as $key=>$lbl)
            <button type="button" @click="levelFilter='{{ $key }}'"
                    :class="levelFilter==='{{ $key }}' ? 'bg-white dark:bg-slate-800 shadow text-gray-900 dark:text-white font-semibold' : 'text-gray-500 dark:text-gray-400 hover:text-gray-700'"
                    class="px-3 py-1.5 text-xs rounded-lg transition-all">{{ $lbl }}</button>
            @endforeach
        </div>

        {{-- Status filter --}}
        <div class="flex items-center gap-0.5 bg-gray-100 dark:bg-white/5 rounded-xl p-1">
            @foreach(['all'=>'All','active'=>'Active','inactive'=>'Inactive'] as $key=>$lbl)
            <button type="button" @click="statusFilter='{{ $key }}'"
                    :class="statusFilter==='{{ $key }}' ? 'bg-white dark:bg-slate-800 shadow text-gray-900 dark:text-white font-semibold' : 'text-gray-500 dark:text-gray-400 hover:text-gray-700'"
                    class="px-3 py-1.5 text-xs rounded-lg transition-all">{{ $lbl }}</button>
            @endforeach
        </div>

        {{-- View toggle --}}
        <div class="flex items-center gap-0.5 bg-gray-100 dark:bg-white/5 rounded-xl p-1 ml-auto">
            <button type="button" @click="view='grid'"
                    :class="view==='grid' ? 'bg-white dark:bg-slate-800 shadow text-emerald-600' : 'text-gray-400 hover:text-gray-600'"
                    class="p-1.5 rounded-lg transition-all" title="Grid view">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zm10 0a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zm10 0a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/></svg>
            </button>
            <button type="button" @click="view='list'"
                    :class="view==='list' ? 'bg-white dark:bg-slate-800 shadow text-emerald-600' : 'text-gray-400 hover:text-gray-600'"
                    class="p-1.5 rounded-lg transition-all" title="List view">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16"/></svg>
            </button>
        </div>
    </div>

    {{-- ── GRID VIEW ────────────────────────────────────────────────────────── --}}
    <div x-show="view==='grid'"
         class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">

        @forelse($classes as $class)
        @php
            $lm        = $levelMeta[$class->level] ?? $lmFallback;
            $subCount  = $class->classSubjects->count();
            $stuCount  = $class->students_count;
            $cap       = $class->capacity ?? 0;
            $capPct    = $cap > 0 ? min(round(($stuCount / $cap) * 100), 100) : 0;
            $capColor   = $capPct >= 90 ? 'bg-red-500' : ($capPct >= 70 ? 'bg-amber-500' : ($capPct >= 40 ? 'bg-emerald-500' : 'bg-blue-400'));
            $capText    = $capPct >= 90 ? 'text-red-600 dark:text-red-400' : ($capPct >= 70 ? 'text-amber-600 dark:text-amber-400' : 'text-gray-600 dark:text-gray-300');
            $overCap    = $cap > 0 && $stuCount > $cap;
            $needsSetup = $subCount === 0;
        @endphp

        <div x-show="matchesCard('{{ strtolower($class->name) }}','{{ $class->level }}',{{ $class->is_active ? 'true':'false' }})"
             x-data="{ showAddStream:false, showSubjects:false }"
             class="bg-white dark:bg-slate-900 border border-gray-100 dark:border-white/5 rounded-2xl overflow-hidden hover:shadow-md transition-all duration-200 flex flex-col">

            {{-- Level accent stripe --}}
            <div class="h-1.5 w-full {{ $lm['bg'] }}"></div>

            {{-- Card header --}}
            <div class="px-5 pt-4 pb-3">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0 flex-1">
                        <h3 class="text-base font-bold text-gray-900 dark:text-white truncate">{{ $class->name }}</h3>
                        <div class="flex flex-wrap items-center gap-1.5 mt-1.5">
                            <span class="inline-flex items-center px-2 py-0.5 text-[10px] font-bold uppercase rounded-full {{ $lm['light'] }} {{ $lm['text'] }}">
                                {{ $lm['label'] }} {{ $class->level_number }}
                            </span>
                            @if($class->program)
                            <span class="px-2 py-0.5 text-[10px] font-semibold rounded-full bg-blue-50 dark:bg-blue-500/10 text-blue-700 dark:text-blue-400">
                                {{ $class->program->name }}
                            </span>
                            @endif
                            @if($class->is_active)
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 text-[10px] font-semibold rounded-full bg-emerald-50 dark:bg-emerald-500/15 text-emerald-700 dark:text-emerald-400">
                                <span class="w-1 h-1 rounded-full bg-emerald-500"></span>Active
                            </span>
                            @else
                            <span class="px-2 py-0.5 text-[10px] font-semibold rounded-full bg-gray-100 dark:bg-white/5 text-gray-400">Inactive</span>
                            @endif
                            @if($overCap)
                            <span class="inline-flex items-center gap-0.5 px-2 py-0.5 text-[10px] font-bold rounded-full bg-red-100 dark:bg-red-500/15 text-red-700 dark:text-red-400 ring-1 ring-red-200 dark:ring-red-500/30"
                                  title="{{ $stuCount }} students / {{ $cap }} capacity">
                                <svg class="w-2.5 h-2.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                                Over Capacity
                            </span>
                            @endif
                        </div>
                    </div>
                    <div class="flex items-center gap-1 flex-shrink-0">
                        <a href="{{ route('admin.academic.classes.show', $class) }}"
                           class="w-7 h-7 flex items-center justify-center rounded-lg hover:bg-emerald-50 dark:hover:bg-emerald-500/10 text-gray-400 hover:text-emerald-600 dark:hover:text-emerald-400 transition-colors" title="View students">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                        </a>
                        <button type="button"
                            onclick="openEditModal({{ $class->id }},'{{ addslashes($class->name) }}','{{ $class->level }}',{{ $class->level_number }},{{ $class->capacity ?? 45 }},{{ $class->program_id ?? 'null' }},{{ $class->is_active ? 'true':'false' }})"
                            class="w-7 h-7 flex items-center justify-center rounded-lg hover:bg-gray-100 dark:hover:bg-white/5 text-gray-400 hover:text-gray-700 dark:hover:text-gray-200 transition-colors" title="Edit">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                        </button>
                        @if($class->students_count === 0)
                        <form method="POST" action="{{ route('admin.academic.classes.destroy', $class) }}" class="inline">
                            @csrf @method('DELETE')
                            <button type="button"
                                    onclick="swalSubmit(this, 'Delete Class', 'Delete {{ addslashes($class->name) }}? This cannot be undone.', 'Delete')"
                                    class="w-7 h-7 flex items-center justify-center rounded-lg hover:bg-red-50 dark:hover:bg-red-500/10 text-gray-400 hover:text-red-500 transition-colors" title="Delete">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                            </button>
                        </form>
                        @endif
                    </div>
                </div>

                {{-- Setup warnings --}}
                @if($needsSetup || $stuCount === 0)
                <div class="flex flex-wrap gap-1.5 mt-2.5">
                    @if($needsSetup)
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 text-[10px] font-semibold rounded-full bg-amber-50 dark:bg-amber-500/10 text-amber-700 dark:text-amber-300">
                        <svg class="w-2.5 h-2.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        No subjects attached
                    </span>
                    @endif
                    @if($stuCount === 0)
                    <span class="px-2 py-0.5 text-[10px] font-semibold rounded-full bg-gray-100 dark:bg-white/5 text-gray-500 dark:text-gray-400">
                        No students enrolled
                    </span>
                    @endif
                </div>
                @endif

                {{-- Capacity bar --}}
                @if($cap > 0)
                <div class="mt-3">
                    <div class="flex items-center justify-between text-xs mb-1.5">
                        <span class="text-gray-400 font-medium">Capacity</span>
                        <span class="font-semibold {{ $capText }}">
                            {{ $stuCount }}<span class="text-gray-400 font-normal"> / {{ $cap }} ({{ $capPct }}%)</span>
                        </span>
                    </div>
                    <div class="h-2 bg-gray-100 dark:bg-gray-800 rounded-full overflow-hidden">
                        <div class="h-full rounded-full transition-all {{ $capColor }}" style="width:{{ $capPct }}%"></div>
                    </div>
                </div>
                @endif
            </div>

            {{-- Stats row --}}
            <div class="grid grid-cols-4 divide-x divide-gray-100 dark:divide-white/5 border-t border-b border-gray-100 dark:border-white/5 px-2 py-3">
                @foreach([
                    ['Students', $stuCount],
                    ['Capacity', $cap ?: '∞'],
                    ['Streams',  $class->streams->count()],
                    ['Subjects', $subCount],
                ] as [$lbl, $val])
                <div class="text-center px-1">
                    <p class="text-sm font-extrabold text-gray-900 dark:text-white leading-tight">{{ $val }}</p>
                    <p class="text-[10px] text-gray-400 mt-0.5">{{ $lbl }}</p>
                </div>
                @endforeach
            </div>

            {{-- Body: streams + actions --}}
            <div class="px-5 py-3 space-y-3 flex-1 flex flex-col">

                {{-- Stream pills --}}
                @if($class->streams->count() > 0)
                <div>
                    <p class="text-[10px] font-semibold text-gray-400 uppercase tracking-wide mb-1.5">Streams</p>
                    <div class="flex flex-wrap gap-1.5">
                        @foreach($class->streams as $stream)
                        <span class="inline-flex items-center gap-1 pl-2.5 pr-1 py-1 text-xs font-medium rounded-full
                            {{ $stream->is_active ? $lm['light'].' '.$lm['text'] : 'bg-gray-100 dark:bg-white/5 text-gray-400' }}">
                            <span class="w-1.5 h-1.5 rounded-full {{ $stream->is_active ? $lm['bg'] : 'bg-gray-400' }}"></span>
                            {{ $stream->name }}
                            <form method="POST"
                                  action="{{ route('admin.academic.streams.destroy', [$class, $stream]) }}"
                                  class="inline">
                                @csrf @method('DELETE')
                                <button type="button"
                                        onclick="swalSubmit(this, 'Remove Stream', 'Remove stream &quot;{{ addslashes($stream->name) }}&quot;? This cannot be undone.', 'Remove')"
                                        class="ml-0.5 rounded-full hover:bg-black/10 dark:hover:bg-white/10 p-0.5 transition-colors"
                                        title="Remove stream">
                                    <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                                    </svg>
                                </button>
                            </form>
                        </span>
                        @endforeach
                    </div>
                </div>
                @endif

                {{-- Add stream inline --}}
                <div>
                    <button @click="showAddStream=!showAddStream"
                            class="text-xs font-semibold text-emerald-600 dark:text-emerald-400 hover:text-emerald-700 dark:hover:text-emerald-300 flex items-center gap-1 transition-colors">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                        Add Stream
                    </button>
                    <div x-show="showAddStream" x-cloak class="mt-2">
                        <form method="POST" action="{{ route('admin.academic.streams.store', $class) }}" class="flex gap-2">
                            @csrf
                            <input type="text" name="name" placeholder="e.g. Science" required
                                   class="flex-1 px-3 py-1.5 border border-gray-200 dark:border-white/10 rounded-xl text-xs bg-white dark:bg-slate-800 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-emerald-400 transition-all">
                            <button type="submit" class="px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold rounded-xl transition-colors">Add</button>
                        </form>
                    </div>
                </div>

                {{-- Manage subjects CTA --}}
                <div class="mt-auto pt-1">
                    <button @click="showSubjects=!showSubjects"
                            :class="showSubjects
                                ? 'bg-blue-50 dark:bg-blue-500/10 border-blue-200 dark:border-blue-500/30 text-blue-700 dark:text-blue-300'
                                : '{{ $needsSetup
                                    ? 'bg-amber-50 dark:bg-amber-500/10 border-amber-200 dark:border-amber-500/30 text-amber-700 dark:text-amber-300'
                                    : 'bg-gray-50 dark:bg-white/3 border-gray-200 dark:border-white/8 text-gray-600 dark:text-gray-400' }}'"
                            class="w-full flex items-center justify-between px-3.5 py-2.5 rounded-xl border text-xs font-semibold transition-all">
                        <span class="flex items-center gap-2">
                            @if($needsSetup)
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            Attach Subjects
                            @else
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                            Manage Subjects
                            @endif
                            <span class="px-1.5 py-0.5 text-[10px] rounded-full
                                {{ $needsSetup ? 'bg-amber-200 dark:bg-amber-500/30 text-amber-800 dark:text-amber-200' : 'bg-gray-200 dark:bg-white/10 text-gray-600 dark:text-gray-400' }}">
                                {{ $subCount }}
                            </span>
                        </span>
                        <svg class="w-3.5 h-3.5 transition-transform duration-200" :class="showSubjects ? 'rotate-180':''" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                    </button>

                    <div x-show="showSubjects" x-cloak class="mt-2 border border-gray-100 dark:border-white/5 rounded-xl overflow-hidden">
                        <form method="POST" action="{{ route('admin.academic.classes.subjects.update', $class) }}">
                            @csrf
                            <div class="max-h-52 overflow-y-auto">
                                <table class="w-full text-xs">
                                    <thead class="bg-gray-50 dark:bg-white/2 sticky top-0">
                                        <tr>
                                            <th class="text-left px-3 py-2 text-gray-500 font-semibold">Subject</th>
                                            <th class="text-left px-3 py-2 text-gray-500 font-semibold">Type</th>
                                            <th class="text-left px-3 py-2 text-gray-500 font-semibold">Grp</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-50 dark:divide-white/3">
                                        @foreach($subjects as $sub)
                                        @php $cs = $class->classSubjects->firstWhere('subject_id', $sub->id); @endphp
                                        <tr x-data="{ stype: '{{ $cs?->subject_type ?? '' }}' }">
                                            <td class="px-3 py-1.5">
                                                <label class="flex items-center gap-1.5 cursor-pointer">
                                                    <input type="checkbox" class="accent-emerald-600"
                                                           :checked="stype !== ''"
                                                           @change="stype = $event.target.checked ? '{{ $sub->type === 'core' ? 'core' : 'elective_mandatory' }}' : ''">
                                                    <span class="text-gray-900 dark:text-white">{{ $sub->name }}</span>
                                                </label>
                                            </td>
                                            <td class="px-3 py-1.5">
                                                <select name="subjects[{{ $sub->id }}]" x-model="stype" :disabled="stype === ''"
                                                        class="text-xs border border-gray-200 dark:border-white/10 rounded-lg px-1.5 py-0.5 bg-white dark:bg-slate-800 disabled:opacity-30">
                                                    <option value="">--</option>
                                                    <option value="core">Core</option>
                                                    <option value="elective_mandatory">Mandatory</option>
                                                    <option value="elective_group">Group</option>
                                                </select>
                                            </td>
                                            <td class="px-3 py-1.5">
                                                <input type="text" name="subject_group[{{ $sub->id }}]"
                                                       value="{{ $cs?->elective_group }}" placeholder="A" maxlength="10"
                                                       :disabled="stype !== 'elective_group'"
                                                       class="text-xs border border-gray-200 dark:border-white/10 rounded-lg px-1.5 py-0.5 w-12 bg-white dark:bg-slate-800 disabled:opacity-30">
                                            </td>
                                        </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                            <div class="px-3 py-2 bg-gray-50 dark:bg-white/2 flex justify-end">
                                <button type="submit" class="px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold rounded-lg transition-colors">
                                    Save Subjects
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        @empty
        <div class="col-span-3 bg-white dark:bg-slate-900 border border-gray-100 dark:border-white/5 rounded-2xl px-6 py-16 text-center">
            <svg class="w-12 h-12 text-gray-200 dark:text-gray-700 mx-auto mb-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/>
            </svg>
            <p class="text-sm font-semibold text-gray-400">No classes yet</p>
            <button onclick="document.getElementById('addClassModal').classList.remove('hidden')"
                    class="mt-2 text-xs text-emerald-600 dark:text-emerald-400 hover:underline font-medium">
                Create the first class →
            </button>
        </div>
        @endforelse
    </div>

    {{-- ── LIST VIEW ────────────────────────────────────────────────────────── --}}
    <div x-show="view==='list'" x-cloak
         class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-100 dark:border-white/6 shadow-sm overflow-hidden">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 dark:bg-white/3 border-b border-gray-100 dark:border-white/6">
                <tr>
                    <th class="text-left px-5 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wide">Class</th>
                    <th class="text-left px-4 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wide hidden sm:table-cell">Level</th>
                    <th class="text-center px-4 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wide">Students</th>
                    <th class="text-left px-4 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wide hidden lg:table-cell">Capacity</th>
                    <th class="text-center px-4 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wide hidden sm:table-cell">Streams</th>
                    <th class="text-center px-4 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wide hidden md:table-cell">Subjects</th>
                    <th class="text-left px-4 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wide">Status</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50 dark:divide-white/5">
                @forelse($classes as $class)
                @php
                    $lm      = $levelMeta[$class->level] ?? $lmFallback;
                    $sub     = $class->classSubjects->count();
                    $stu     = $class->students_count;
                    $cap     = $class->capacity ?? 0;
                    $pct     = $cap > 0 ? min(round(($stu/$cap)*100),100) : 0;
                    $barCol  = $pct>=90?'bg-red-500':($pct>=70?'bg-amber-500':($pct>=40?'bg-emerald-500':'bg-blue-400'));
                    $overCap = $cap > 0 && $stu > $cap;
                @endphp
                <tr x-show="matchesCard('{{ strtolower($class->name) }}','{{ $class->level }}',{{ $class->is_active?'true':'false' }})"
                    class="hover:bg-gray-50/60 dark:hover:bg-white/[0.02] transition-colors group">
                    <td class="px-5 py-3.5">
                        <div class="flex items-center gap-3">
                            <div class="w-1 h-9 rounded-full {{ $lm['bg'] }} flex-shrink-0"></div>
                            <div>
                                <p class="font-semibold text-gray-900 dark:text-white">{{ $class->name }}</p>
                                @if($class->program)
                                <p class="text-xs text-blue-600 dark:text-blue-400">{{ $class->program->name }}</p>
                                @endif
                            </div>
                        </div>
                    </td>
                    <td class="px-4 py-3.5 hidden sm:table-cell">
                        <span class="px-2 py-0.5 text-[10px] font-bold rounded-full {{ $lm['light'] }} {{ $lm['text'] }}">
                            {{ $lm['label'] }} {{ $class->level_number }}
                        </span>
                    </td>
                    <td class="px-4 py-3.5 text-center font-bold text-gray-900 dark:text-white">{{ $stu }}</td>
                    <td class="px-4 py-3.5 hidden lg:table-cell">
                        @if($cap > 0)
                        <div class="flex items-center gap-2">
                            <div class="w-20 h-1.5 bg-gray-100 dark:bg-gray-800 rounded-full overflow-hidden">
                                <div class="h-full rounded-full {{ $barCol }}" style="width:{{ $pct }}%"></div>
                            </div>
                            <span class="text-xs text-gray-400">{{ $pct }}%</span>
                        </div>
                        @else
                        <span class="text-xs text-gray-400">—</span>
                        @endif
                    </td>
                    <td class="px-4 py-3.5 text-center hidden sm:table-cell">
                        <span class="font-semibold text-gray-700 dark:text-gray-300">{{ $class->streams->count() }}</span>
                    </td>
                    <td class="px-4 py-3.5 text-center hidden md:table-cell">
                        @if($sub === 0)
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 text-[10px] font-semibold rounded-full bg-amber-50 dark:bg-amber-500/10 text-amber-700 dark:text-amber-400">
                            <svg class="w-2.5 h-2.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            None
                        </span>
                        @else
                        <span class="font-semibold text-gray-700 dark:text-gray-300">{{ $sub }}</span>
                        @endif
                    </td>
                    <td class="px-4 py-3.5">
                        <div class="flex flex-wrap gap-1">
                            @if($class->is_active)
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 text-[10px] font-semibold rounded-full bg-emerald-50 dark:bg-emerald-500/15 text-emerald-700 dark:text-emerald-400">
                                <span class="w-1 h-1 rounded-full bg-emerald-500"></span>Active
                            </span>
                            @else
                            <span class="px-2 py-0.5 text-[10px] font-semibold rounded-full bg-gray-100 dark:bg-white/5 text-gray-400">Inactive</span>
                            @endif
                            @if($overCap)
                            <span class="inline-flex items-center gap-0.5 px-2 py-0.5 text-[10px] font-bold rounded-full bg-red-100 dark:bg-red-500/15 text-red-700 dark:text-red-400"
                                  title="{{ $stu }} students / {{ $cap }} capacity">
                                <svg class="w-2.5 h-2.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                                Over Cap
                            </span>
                            @endif
                        </div>
                    </td>
                    <td class="px-4 py-3.5">
                        <div class="flex items-center justify-end gap-1 opacity-0 group-hover:opacity-100 transition-opacity">
                            {{-- View students --}}
                            <a href="{{ route('admin.academic.classes.show', $class) }}"
                               title="View students"
                               class="w-8 h-8 inline-flex items-center justify-center rounded-lg
                                      text-emerald-600 hover:bg-emerald-50 dark:text-emerald-400 dark:hover:bg-emerald-500/15 transition-colors">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                                </svg>
                            </a>
                            {{-- Edit --}}
                            <button type="button"
                                title="Edit {{ $class->name }}"
                                onclick="openEditModal({{ $class->id }},'{{ addslashes($class->name) }}','{{ $class->level }}',{{ $class->level_number }},{{ $class->capacity ?? 45 }},{{ $class->program_id ?? 'null' }},{{ $class->is_active?'true':'false' }})"
                                class="w-8 h-8 inline-flex items-center justify-center rounded-lg
                                       text-gray-500 hover:bg-gray-100 dark:text-gray-400 dark:hover:bg-white/10 transition-colors">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                          d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                </svg>
                            </button>
                            {{-- Delete --}}
                            @if($class->students_count === 0)
                            <form method="POST" action="{{ route('admin.academic.classes.destroy', $class) }}" class="inline">
                                @csrf @method('DELETE')
                                <button type="button"
                                    title="Delete {{ $class->name }}"
                                    onclick="swalSubmit(this, 'Delete Class', 'Delete {{ addslashes($class->name) }}? This cannot be undone.', 'Delete')"
                                    class="w-8 h-8 inline-flex items-center justify-center rounded-lg
                                           text-red-400 hover:bg-red-50 dark:hover:bg-red-500/15 transition-colors">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                              d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                    </svg>
                                </button>
                            </form>
                            @else
                            <span title="{{ number_format($class->students_count) }} students enrolled — cannot delete"
                                  class="w-8 h-8 inline-flex items-center justify-center rounded-lg
                                         text-gray-200 dark:text-gray-700 cursor-not-allowed">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                          d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                </svg>
                            </span>
                            @endif
                        </div>
                    </td>
                </tr>
                @empty
                <tr><td colspan="8" class="px-5 py-12 text-center text-sm text-gray-400">No classes found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- No results message --}}
    <div x-show="noResults()" x-cloak class="text-center py-10">
        <p class="text-sm text-gray-400">
            No classes match your filters.
            <button type="button" @click="search='';levelFilter='all';statusFilter='all'"
                    class="text-emerald-600 dark:text-emerald-400 hover:underline font-medium ml-1">
                Clear filters
            </button>
        </p>
    </div>

</div>

{{-- ══════════════════════════════════════════════════════════════════════════ --}}
{{-- ADD CLASS MODAL                                                           --}}
{{-- ══════════════════════════════════════════════════════════════════════════ --}}
<div id="addClassModal" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-sm">
    <div class="bg-white dark:bg-slate-900 rounded-2xl shadow-2xl w-full max-w-2xl overflow-hidden max-h-[90vh] overflow-y-auto">
        <div class="px-5 py-4 border-b border-gray-100 dark:border-white/8 flex items-center justify-between">
            <h3 class="text-sm font-bold text-gray-900 dark:text-white">Add New Class</h3>
            <button onclick="document.getElementById('addClassModal').classList.add('hidden')"
                    class="w-7 h-7 flex items-center justify-center rounded-full hover:bg-gray-100 dark:hover:bg-white/5 text-gray-400">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
        <form method="POST" action="{{ route('admin.academic.classes.store') }}" class="p-5 space-y-4">
            @csrf
            <div class="grid grid-cols-2 gap-4">
                <div class="col-span-2">
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Class Name <span class="text-red-500">*</span></label>
                    <input type="text" name="name" required placeholder="e.g. SHS 1 Science"
                           class="w-full px-3 py-2.5 border border-gray-200 dark:border-white/10 rounded-xl text-sm bg-white dark:bg-slate-800 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-emerald-400">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Level</label>
                    <select name="level" class="w-full px-3 py-2.5 border border-gray-200 dark:border-white/10 rounded-xl text-sm bg-white dark:bg-slate-800 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-emerald-400">
                        <option value="shs">SHS</option>
                        <option value="jhs">JHS</option>
                        <option value="primary">Primary</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Level Number <span class="text-red-500">*</span></label>
                    <input type="number" name="level_number" required min="1" max="6" placeholder="1"
                           class="w-full px-3 py-2.5 border border-gray-200 dark:border-white/10 rounded-xl text-sm bg-white dark:bg-slate-800 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-emerald-400">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Capacity</label>
                    <input type="number" name="capacity" value="45" min="1"
                           class="w-full px-3 py-2.5 border border-gray-200 dark:border-white/10 rounded-xl text-sm bg-white dark:bg-slate-800 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-emerald-400">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Programme</label>
                    <select name="program_id" class="w-full px-3 py-2.5 border border-gray-200 dark:border-white/10 rounded-xl text-sm bg-white dark:bg-slate-800 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-emerald-400">
                        <option value="">-- General / All --</option>
                        @foreach($programs as $prog)
                        <option value="{{ $prog->id }}">{{ $prog->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            {{-- Subjects --}}
            <div x-data="{ subjectSearch: '' }">
                <div class="flex items-center justify-between mb-2">
                    <label class="text-xs font-semibold text-gray-700 dark:text-gray-300">
                        Attach Subjects
                        <span class="ml-1 text-gray-400 font-normal">(optional — can be done later)</span>
                    </label>
                    <a href="{{ route('admin.academic.subjects') }}" target="_blank"
                       class="inline-flex items-center gap-1.5 text-xs font-semibold text-emerald-600 dark:text-emerald-400
                              hover:text-emerald-700 dark:hover:text-emerald-300 transition-colors">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                        </svg>
                        Add Subject
                    </a>
                </div>

                {{-- Search --}}
                <div class="relative mb-3">
                    <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-3.5 h-3.5 text-gray-400 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                    <input type="text" x-model="subjectSearch" placeholder="Filter subjects…"
                           class="w-full pl-8 pr-3 py-2 text-xs border border-gray-200 dark:border-white/10 rounded-xl bg-gray-50 dark:bg-slate-800 text-gray-700 dark:text-gray-300 placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-emerald-400/40">
                </div>

                {{-- Core subjects --}}
                @php $coreSubjects = $subjects->where('type','core'); $electiveSubjects = $subjects->where('type','elective'); @endphp

                @if($coreSubjects->count())
                <p class="text-[10px] font-bold text-blue-500 dark:text-blue-400 uppercase tracking-widest mb-2">Core Subjects</p>
                <div class="space-y-1 mb-4">
                    @foreach($coreSubjects as $sub)
                    <div x-data="{ stype: 'core' }"
                         x-show="!subjectSearch || '{{ strtolower($sub->name) }}'.includes(subjectSearch.toLowerCase())"
                         class="flex items-center gap-3 px-3 py-2 rounded-xl border transition-colors cursor-pointer"
                         :class="stype ? 'border-blue-200 dark:border-blue-500/30 bg-blue-50 dark:bg-blue-500/10' : 'border-gray-100 dark:border-white/5 bg-white dark:bg-slate-800/50 hover:border-gray-200 dark:hover:border-white/10'">
                        <input type="checkbox" class="accent-blue-600 w-3.5 h-3.5 flex-shrink-0"
                               :checked="stype !== ''"
                               @change="stype = $event.target.checked ? 'core' : ''">
                        <span class="text-sm font-medium text-gray-800 dark:text-gray-200 flex-1 select-none"
                              @click="stype = stype ? '' : 'core'">{{ $sub->name }}</span>
                        <select name="subjects[{{ $sub->id }}]" x-model="stype" :disabled="stype === ''"
                                class="text-xs border border-gray-200 dark:border-white/10 rounded-lg px-2 py-1 bg-white dark:bg-slate-700 disabled:opacity-0 transition-opacity">
                            <option value="">--</option>
                            <option value="core">Core</option>
                            <option value="elective_mandatory">Mandatory</option>
                            <option value="elective_group">Group</option>
                        </select>
                    </div>
                    @endforeach
                </div>
                @endif

                {{-- Elective subjects --}}
                @if($electiveSubjects->count())
                <p class="text-[10px] font-bold text-amber-500 dark:text-amber-400 uppercase tracking-widest mb-2">Elective Subjects</p>
                <div class="space-y-1">
                    @foreach($electiveSubjects as $sub)
                    <div x-data="{ stype: '' }"
                         x-show="!subjectSearch || '{{ strtolower($sub->name) }}'.includes(subjectSearch.toLowerCase())"
                         class="flex items-center gap-3 px-3 py-2 rounded-xl border transition-colors"
                         :class="stype ? 'border-amber-200 dark:border-amber-500/30 bg-amber-50 dark:bg-amber-500/10' : 'border-gray-100 dark:border-white/5 bg-white dark:bg-slate-800/50 hover:border-gray-200 dark:hover:border-white/10'">
                        <input type="checkbox" class="accent-amber-600 w-3.5 h-3.5 flex-shrink-0"
                               :checked="stype !== ''"
                               @change="stype = $event.target.checked ? 'elective_mandatory' : ''">
                        <span class="text-sm font-medium text-gray-800 dark:text-gray-200 flex-1 select-none"
                              @click="stype = stype ? '' : 'elective_mandatory'">{{ $sub->name }}</span>
                        <select name="subjects[{{ $sub->id }}]" x-model="stype" :disabled="stype === ''"
                                class="text-xs border border-gray-200 dark:border-white/10 rounded-lg px-2 py-1 bg-white dark:bg-slate-700 disabled:opacity-0 transition-opacity">
                            <option value="">--</option>
                            <option value="core">Core</option>
                            <option value="elective_mandatory">Mandatory</option>
                            <option value="elective_group">Group</option>
                        </select>
                        <input type="text" name="subject_group[{{ $sub->id }}]" placeholder="Grp"
                               maxlength="10" :disabled="stype !== 'elective_group'"
                               class="text-xs border border-gray-200 dark:border-white/10 rounded-lg px-2 py-1 w-14 bg-white dark:bg-slate-700 disabled:opacity-0 transition-opacity">
                    </div>
                    @endforeach
                </div>
                @endif
            </div>
            <div class="flex gap-3 pt-2">
                <button type="button" onclick="document.getElementById('addClassModal').classList.add('hidden')" class="btn-secondary flex-1">Cancel</button>
                <button type="submit" class="btn-primary flex-1">Create Class</button>
            </div>
        </form>
    </div>
</div>

{{-- ══════════════════════════════════════════════════════════════════════════ --}}
{{-- EDIT CLASS MODAL                                                          --}}
{{-- ══════════════════════════════════════════════════════════════════════════ --}}
<div id="editClassModal" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-sm">
    <div class="bg-white dark:bg-slate-900 rounded-2xl shadow-2xl w-full max-w-lg overflow-hidden">
        <div class="px-5 py-4 border-b border-gray-100 dark:border-white/8 flex items-center justify-between">
            <h3 class="text-sm font-bold text-gray-900 dark:text-white">Edit Class</h3>
            <button onclick="document.getElementById('editClassModal').classList.add('hidden')"
                    class="w-7 h-7 flex items-center justify-center rounded-full hover:bg-gray-100 dark:hover:bg-white/5 text-gray-400">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
        <form id="editClassForm" method="POST" action="" class="p-5 space-y-4">
            @csrf @method('PUT')
            <div class="grid grid-cols-2 gap-4">
                <div class="col-span-2">
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Class Name <span class="text-red-500">*</span></label>
                    <input type="text" id="editClassName" name="name" required
                           class="w-full px-3 py-2.5 border border-gray-200 dark:border-white/10 rounded-xl text-sm bg-white dark:bg-slate-800 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-emerald-400">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Level</label>
                    <select id="editClassLevel" name="level" class="w-full px-3 py-2.5 border border-gray-200 dark:border-white/10 rounded-xl text-sm bg-white dark:bg-slate-800 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-emerald-400">
                        <option value="shs">SHS</option>
                        <option value="jhs">JHS</option>
                        <option value="primary">Primary</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Level Number</label>
                    <input type="number" id="editClassLevelNum" name="level_number" min="1" max="6" required
                           class="w-full px-3 py-2.5 border border-gray-200 dark:border-white/10 rounded-xl text-sm bg-white dark:bg-slate-800 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-emerald-400">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Capacity</label>
                    <input type="number" id="editClassCapacity" name="capacity" min="1"
                           class="w-full px-3 py-2.5 border border-gray-200 dark:border-white/10 rounded-xl text-sm bg-white dark:bg-slate-800 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-emerald-400">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Programme</label>
                    <select id="editClassProgram" name="program_id" class="w-full px-3 py-2.5 border border-gray-200 dark:border-white/10 rounded-xl text-sm bg-white dark:bg-slate-800 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-emerald-400">
                        <option value="">-- General / All --</option>
                        @foreach($programs as $prog)
                        <option value="{{ $prog->id }}">{{ $prog->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-span-2">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" id="editClassActive" name="is_active" value="1" class="w-4 h-4 rounded accent-emerald-600">
                        <span class="text-sm text-gray-700 dark:text-gray-300">Class is Active</span>
                    </label>
                </div>
            </div>
            <div class="flex gap-3 pt-2">
                <button type="button" onclick="document.getElementById('editClassModal').classList.add('hidden')" class="btn-secondary flex-1">Cancel</button>
                <button type="submit" class="btn-primary flex-1">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<script>
function openEditModal(id, name, level, levelNum, capacity, programId, isActive) {
    document.getElementById('editClassName').value    = name;
    document.getElementById('editClassLevel').value   = level;
    document.getElementById('editClassLevelNum').value = levelNum;
    document.getElementById('editClassCapacity').value = capacity;
    document.getElementById('editClassActive').checked = isActive;
    document.getElementById('editClassProgram').value  = programId || '';
    document.getElementById('editClassForm').action    = '/admin/academic/classes/' + id;
    document.getElementById('editClassModal').classList.remove('hidden');
}

function classesManager() {
    const cards = @json($cardsData);

    return {
        search: '',
        levelFilter: 'all',
        statusFilter: 'all',
        view: 'grid',

        matchesCard(name, level, isActive) {
            if (this.levelFilter !== 'all' && this.levelFilter !== level) return false;
            if (this.statusFilter === 'active'   && !isActive) return false;
            if (this.statusFilter === 'inactive' && isActive)  return false;
            if (this.search && !name.includes(this.search.toLowerCase())) return false;
            return true;
        },

        noResults() {
            if (!this.search && this.levelFilter === 'all' && this.statusFilter === 'all') return false;
            return cards.every(c => !this.matchesCard(c.name, c.level, c.active));
        },
    };
}
</script>
@endsection
