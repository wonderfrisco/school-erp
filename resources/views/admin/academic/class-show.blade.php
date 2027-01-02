@extends('layouts.app')
@section('page_title', $class->name)

@section('breadcrumb')
    <a href="{{ route('admin.academic.classes') }}" class="hover:text-emerald-600">Classes</a>
    <span class="mx-2">/</span>
    <span class="text-gray-700 dark:text-gray-300">{{ $class->name }}</span>
@endsection

@section('content')
@php
    $hex        = '#' . $class->levelHex();
    $occupied   = $filteredCount;
    $capacity   = $class->capacity ?? 0;
    $available  = max(0, $capacity - $occupied);
    $pct        = $capacity > 0 ? (int) round(($occupied / $capacity) * 100) : 0;
    $isFiltered = request()->hasAny(['year_id','gender','boarding_status','search']);

    // year_id preserved as empty string when "All Years" is explicitly selected
    // so the download uses the same year scope as the page.
    $filterParts = [];
    if (request()->has('year_id')) {
        $filterParts['year_id'] = $yearFilter ?? '';
    }
    foreach (['gender', 'boarding_status', 'search'] as $_fk) {
        $fv = request()->input($_fk, '');
        if ($fv !== '') $filterParts[$_fk] = $fv;
    }
    $filterQs = http_build_query($filterParts);
    $levelLabel = strtoupper($class->level ?? '');
@endphp

<div x-data="{
    boarding: '{{ request('boarding_status', '') }}',
    setBoarding(val) {
        this.boarding = val;
        this.$nextTick(() => this.$refs.filterForm.submit());
    }
}" class="space-y-5">

    {{-- Flash --}}
    @if(session('success'))
    <div x-data="{v:true}" x-show="v" x-init="setTimeout(()=>v=false,5000)"
         class="flex items-center gap-2.5 px-4 py-3 rounded-xl bg-emerald-50 dark:bg-emerald-900/20 border border-emerald-200 dark:border-emerald-800 text-sm text-emerald-700 dark:text-emerald-400">
        <svg class="w-4 h-4 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
        {{ session('success') }}
    </div>
    @endif
    @if($errors->any())
    <div class="px-4 py-3 rounded-xl bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 text-sm text-red-700 dark:text-red-400">
        @foreach($errors->all() as $e)<p>{{ $e }}</p>@endforeach
    </div>
    @endif

    {{-- ── HERO CARD ────────────────────────────────────────────────── --}}
    <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-200/70 dark:border-white/8 shadow-sm overflow-hidden">

        <div class="h-2 w-full" style="background-color: {{ $hex }}"></div>

        <div class="px-6 py-5">
            <div class="flex flex-wrap items-start justify-between gap-4">

                {{-- Class identity --}}
                <div class="flex items-center gap-4">
                    <div class="w-14 h-14 rounded-2xl flex items-center justify-center font-black text-white text-xl shadow-md shrink-0"
                         style="background-color: {{ $hex }}">
                        {{ strtoupper(substr($class->name, 0, 1)) }}
                    </div>
                    <div>
                        <div class="flex items-center gap-2 flex-wrap">
                            <h1 class="text-xl font-bold text-gray-900 dark:text-white">{{ $class->name }}</h1>
                            @if($levelLabel)
                            <span class="text-xs font-semibold px-2.5 py-0.5 rounded-full" style="background-color: {{ $hex }}1a; color: {{ $hex }}">
                                {{ $levelLabel }}
                            </span>
                            @endif
                            @if($programName)
                            <span class="text-xs text-gray-400 dark:text-gray-500">{{ $programName }}</span>
                            @endif
                            {{-- Status badge --}}
                            @if(!$class->is_active)
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 text-xs font-semibold rounded-full bg-gray-100 text-gray-600 dark:bg-white/5 dark:text-gray-400">
                                    <span class="w-1.5 h-1.5 rounded-full bg-gray-400"></span>Inactive
                                </span>
                            @elseif($pct >= 100)
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 text-xs font-semibold rounded-full bg-red-100 text-red-700 dark:bg-red-500/15 dark:text-red-400">
                                    <span class="w-1.5 h-1.5 rounded-full bg-red-500"></span>Full
                                </span>
                            @elseif($pct >= 90)
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 text-xs font-semibold rounded-full bg-amber-100 text-amber-700 dark:bg-amber-500/15 dark:text-amber-400">
                                    <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span>Near Full
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 text-xs font-semibold rounded-full bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-400">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>Open
                                </span>
                            @endif
                        </div>
                        @if($isFiltered)
                        <p class="text-xs text-amber-600 dark:text-amber-400 mt-1 font-medium">
                            Showing filtered view — occupancy reflects applied filters
                        </p>
                        @endif
                    </div>
                </div>

                {{-- Action buttons --}}
                <div class="flex items-center gap-2 flex-wrap">
                    @can('manage_classes')
                    <a href="{{ route('admin.academic.classes.student-subjects', $class) }}"
                       class="inline-flex items-center gap-1.5 text-xs font-semibold px-3 py-2 rounded-xl border border-indigo-200 dark:border-indigo-500/30 bg-indigo-50 dark:bg-indigo-500/10 text-indigo-700 dark:text-indigo-300 hover:bg-indigo-100 dark:hover:bg-indigo-500/20 transition-colors">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
                        Student subjects
                    </a>
                    @endcan
                    <a href="{{ route('admin.academic.classes.download', [$class, 'excel']) }}{{ $filterQs ? '?' . $filterQs : '' }}"
                       class="inline-flex items-center gap-1.5 text-xs font-semibold px-3 py-2 rounded-xl border border-emerald-200 dark:border-emerald-500/30 bg-emerald-50 dark:bg-emerald-500/10 text-emerald-700 dark:text-emerald-400 hover:bg-emerald-100 dark:hover:bg-emerald-500/20 transition-colors">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        Excel
                    </a>
                    <a href="{{ route('admin.academic.classes.download', [$class, 'pdf']) }}{{ $filterQs ? '?' . $filterQs : '' }}" target="_blank"
                       class="inline-flex items-center gap-1.5 text-xs font-semibold px-3 py-2 rounded-xl border border-red-200 dark:border-red-500/30 bg-red-50 dark:bg-red-500/10 text-red-700 dark:text-red-400 hover:bg-red-100 dark:hover:bg-red-500/20 transition-colors">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                        PDF
                    </a>
                    <a href="{{ route('admin.academic.classes') }}"
                       class="inline-flex items-center gap-1.5 text-xs font-semibold px-3 py-2 rounded-xl border border-gray-200 dark:border-white/10 bg-white dark:bg-slate-700 text-gray-600 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-white/10 transition-colors">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                        Back
                    </a>
                </div>
            </div>

            {{-- Occupancy stats + bar --}}
            <div class="mt-5 grid grid-cols-3 sm:grid-cols-4 gap-3">
                @foreach([
                    ['Enrolled',  $occupied,  'text-gray-900 dark:text-white'],
                    ['Available', $available, $available === 0 ? 'text-red-600 dark:text-red-400' : 'text-emerald-600 dark:text-emerald-400'],
                    ['Capacity',  $capacity,  'text-gray-700 dark:text-gray-200'],
                ] as [$label, $value, $cls])
                <div class="text-center bg-gray-50 dark:bg-white/[0.03] rounded-xl py-3 px-2 border border-gray-100 dark:border-white/5">
                    <p class="text-xl font-extrabold {{ $cls }} leading-tight">{{ $value }}</p>
                    <p class="text-[10px] text-gray-400 dark:text-gray-500 mt-0.5 uppercase tracking-wide">{{ $label }}</p>
                </div>
                @endforeach
                <div class="col-span-3 sm:col-span-1 bg-gray-50 dark:bg-white/[0.03] rounded-xl py-3 px-4 border border-gray-100 dark:border-white/5 flex flex-col justify-center gap-1.5">
                    <div class="flex items-center justify-between text-xs">
                        <span class="text-gray-500 dark:text-gray-400 font-medium">Occupancy</span>
                        <span class="font-bold {{ $pct >= 90 ? 'text-red-500' : ($pct >= 70 ? 'text-amber-500' : 'text-emerald-600 dark:text-emerald-400') }}">{{ $pct }}%</span>
                    </div>
                    <div class="w-full h-2.5 bg-gray-100 dark:bg-white/8 rounded-full overflow-hidden">
                        <div class="h-full rounded-full {{ $pct >= 100 ? 'bg-red-500' : ($pct >= 90 ? 'bg-orange-500' : ($pct >= 70 ? 'bg-amber-400' : 'bg-emerald-500')) }}"
                             style="width: {{ min(100, $pct) }}%"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- ── SUBJECTS ─────────────────────────────────────────────────── --}}
    @php
        $coreSubjects      = $class->classSubjects->where('subject_type', 'core');
        $mandatorySubjects = $class->classSubjects->where('subject_type', 'elective_mandatory');
        $groupedSubjects   = $class->classSubjects->where('subject_type', 'elective_group')
                                ->groupBy('elective_group');
        $totalSubjects     = $class->classSubjects->count();
    @endphp
    @if($totalSubjects > 0)
    <div x-data="{ open: false }"
         class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-200/70 dark:border-white/8 shadow-sm overflow-hidden">

        <button type="button" @click="open = !open"
                class="w-full flex items-center justify-between px-5 py-3.5 hover:bg-gray-50/60 dark:hover:bg-white/[0.02] transition-colors">
            <div class="flex items-center gap-3">
                <svg class="w-4 h-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                </svg>
                <span class="text-sm font-semibold text-gray-700 dark:text-gray-200">Subjects</span>
                <span class="text-xs font-semibold px-2 py-0.5 rounded-full bg-gray-100 dark:bg-white/8 text-gray-500 dark:text-gray-400">
                    {{ $totalSubjects }}
                </span>
            </div>
            <svg :class="open ? 'rotate-180' : ''" class="w-4 h-4 text-gray-400 transition-transform"
                 fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
            </svg>
        </button>

        <div x-show="open" x-collapse class="border-t border-gray-100 dark:border-white/5 px-5 py-4 space-y-4">

            {{-- Core subjects --}}
            @if($coreSubjects->count())
            <div>
                <p class="text-[10px] font-bold text-blue-500 dark:text-blue-400 uppercase tracking-widest mb-2">
                    Core Subjects
                </p>
                <div class="flex flex-wrap gap-2">
                    @foreach($coreSubjects as $cs)
                    <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-semibold
                                 bg-blue-50 dark:bg-blue-500/10 text-blue-700 dark:text-blue-300
                                 border border-blue-100 dark:border-blue-500/20">
                        <span class="w-1.5 h-1.5 rounded-full bg-blue-400 flex-shrink-0"></span>
                        {{ $cs->subject?->name }}
                    </span>
                    @endforeach
                </div>
            </div>
            @endif

            {{-- Mandatory electives --}}
            @if($mandatorySubjects->count())
            <div>
                <p class="text-[10px] font-bold text-amber-500 dark:text-amber-400 uppercase tracking-widest mb-2">
                    Mandatory Electives
                </p>
                <div class="flex flex-wrap gap-2">
                    @foreach($mandatorySubjects as $cs)
                    <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-semibold
                                 bg-amber-50 dark:bg-amber-500/10 text-amber-700 dark:text-amber-300
                                 border border-amber-100 dark:border-amber-500/20">
                        <span class="w-1.5 h-1.5 rounded-full bg-amber-400 flex-shrink-0"></span>
                        {{ $cs->subject?->name }}
                    </span>
                    @endforeach
                </div>
            </div>
            @endif

            {{-- Elective groups --}}
            @if($groupedSubjects->count())
            <div>
                <p class="text-[10px] font-bold text-violet-500 dark:text-violet-400 uppercase tracking-widest mb-2">
                    Elective Groups
                </p>
                <div class="space-y-2">
                    @foreach($groupedSubjects as $groupName => $groupSubjects)
                    <div class="flex items-start gap-3">
                        <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wide pt-1.5 w-14 flex-shrink-0">
                            {{ $groupName ?: 'Group' }}
                        </span>
                        <div class="flex flex-wrap gap-2">
                            @foreach($groupSubjects as $cs)
                            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-semibold
                                         bg-violet-50 dark:bg-violet-500/10 text-violet-700 dark:text-violet-300
                                         border border-violet-100 dark:border-violet-500/20">
                                <span class="w-1.5 h-1.5 rounded-full bg-violet-400 flex-shrink-0"></span>
                                {{ $cs->subject?->name }}
                            </span>
                            @endforeach
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
            @endif

        </div>
    </div>
    @endif

    {{-- ── FILTER PANEL ─────────────────────────────────────────────── --}}
    <form method="GET" action="{{ route('admin.academic.classes.show', $class) }}" id="filterForm" x-ref="filterForm"
          class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-200/70 dark:border-white/8 shadow-sm px-4 py-3 flex flex-wrap items-center gap-3">

        {{-- Academic Year --}}
        <select name="year_id" onchange="this.form.submit()"
                class="text-sm border border-gray-200 dark:border-white/10 rounded-xl px-3 py-2 bg-gray-50 dark:bg-slate-700 text-gray-700 dark:text-gray-200 focus:outline-none focus:ring-2 focus:ring-emerald-400">
            <option value="" {{ $yearFilter === null ? 'selected' : '' }}>All Years</option>
            @foreach($academicYears as $ay)
            <option value="{{ $ay->id }}" {{ (string)$yearFilter === (string)$ay->id ? 'selected' : '' }}>
                {{ $ay->name }}{{ $ay->is_active ? ' ✓' : '' }}
            </option>
            @endforeach
        </select>

        {{-- Gender --}}
        <select name="gender" onchange="this.form.submit()"
                class="text-sm border border-gray-200 dark:border-white/10 rounded-xl px-3 py-2 bg-gray-50 dark:bg-slate-700 text-gray-700 dark:text-gray-200 focus:outline-none focus:ring-2 focus:ring-emerald-400">
            <option value="">All Genders</option>
            @foreach(['male' => 'Male', 'female' => 'Female'] as $val => $lbl)
            <option value="{{ $val }}" {{ request('gender') === $val ? 'selected' : '' }}>{{ $lbl }}</option>
            @endforeach
        </select>

        {{-- Boarding status tabs --}}
        <input type="hidden" name="boarding_status" :value="boarding">
        <div class="flex items-center gap-1 bg-gray-100 dark:bg-slate-700 rounded-xl p-1">
            @foreach([''=>'All','Day'=>'Day','Boarding'=>'Boarding'] as $val => $lbl)
            <button type="button"
                    @click="setBoarding('{{ $val }}')"
                    :class="boarding === '{{ $val }}' ? 'bg-white dark:bg-slate-600 shadow text-gray-900 dark:text-white' : 'text-gray-500 dark:text-gray-400'"
                    class="px-3 py-1.5 text-xs font-semibold rounded-lg transition-all">{{ $lbl }}</button>
            @endforeach
        </div>

        {{-- Search --}}
        <div class="relative flex-1 min-w-[180px]">
            <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11A6 6 0 115 11a6 6 0 0112 0z"/>
            </svg>
            <input type="text" name="search" value="{{ request('search') }}"
                   placeholder="Search name or index…"
                   x-on:input.debounce.500="$el.form.submit()"
                   class="w-full pl-9 pr-3 py-2 text-sm border border-gray-200 dark:border-white/10 rounded-xl bg-gray-50 dark:bg-slate-700 text-gray-900 dark:text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-emerald-400 transition-all">
        </div>

        @if($isFiltered)
        <a href="{{ route('admin.academic.classes.show', $class) }}"
           class="text-xs font-semibold text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 whitespace-nowrap transition-colors">
            Clear filters
        </a>
        @endif
    </form>

    {{-- ── STUDENT TABLE ────────────────────────────────────────────── --}}
    <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-200/70 dark:border-white/8 shadow-sm overflow-hidden">

        <div class="flex items-center justify-between px-5 py-3 bg-gray-50/60 dark:bg-white/[0.02] border-b border-gray-100 dark:border-white/5">
            <span class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide">
                {{ $students->total() }} student(s)
                @if($isFiltered)<span class="text-amber-500 font-normal ml-1">(filtered)</span>@endif
            </span>
            @if($students->hasPages())
            <span class="text-xs text-gray-400">Page {{ $students->currentPage() }} of {{ $students->lastPage() }}</span>
            @endif
        </div>

        <table class="w-full text-sm">
            <thead>
                <tr class="border-b border-gray-100 dark:border-white/5 bg-gray-50/40 dark:bg-white/[0.02] text-left">
                    <th class="px-4 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wide w-10">#</th>
                    <th class="px-4 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wide">Student</th>
                    <th class="px-4 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wide hidden sm:table-cell">Index No.</th>
                    <th class="px-4 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wide hidden lg:table-cell">Gender</th>
                    <th class="px-4 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wide hidden lg:table-cell">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50 dark:divide-white/[0.04]">
                @forelse($students as $i => $student)
                <tr class="hover:bg-gray-50/70 dark:hover:bg-white/[0.02] transition-colors">
                    <td class="px-4 py-3 text-gray-400 text-xs">{{ $students->firstItem() + $i }}</td>
                    <td class="px-4 py-3">
                        <a href="{{ route('admin.admission.show', $student) }}"
                           class="font-semibold text-gray-900 dark:text-white hover:text-emerald-600 dark:hover:text-emerald-400 transition-colors">
                            {{ $student->full_name }}
                        </a>
                    </td>
                    <td class="px-4 py-3 hidden sm:table-cell">
                        <span class="font-mono text-xs bg-gray-100 dark:bg-white/5 text-gray-600 dark:text-gray-400 px-2 py-0.5 rounded-md">
                            {{ $student->index_number }}
                        </span>
                    </td>
                    <td class="px-4 py-3 hidden lg:table-cell">
                        <span class="text-xs font-semibold px-2 py-0.5 rounded-full capitalize
                            {{ $student->gender === 'male' ? 'bg-blue-50 text-blue-600 dark:bg-blue-500/10 dark:text-blue-400' : 'bg-pink-50 text-pink-600 dark:bg-pink-500/10 dark:text-pink-400' }}">
                            {{ ucfirst($student->gender ?? '—') }}
                        </span>
                    </td>
                    <td class="px-4 py-3 hidden lg:table-cell">
                        <span class="text-xs font-semibold px-2 py-0.5 rounded-full
                            {{ $student->status === 'Boarding' ? 'bg-violet-50 text-violet-600 dark:bg-violet-500/10 dark:text-violet-400' : 'bg-gray-100 text-gray-600 dark:bg-white/5 dark:text-gray-400' }}">
                            {{ $student->status ?? '—' }}
                        </span>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="5" class="text-center py-14 text-gray-400">
                        <svg class="w-10 h-10 mx-auto mb-3 opacity-30" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                        </svg>
                        <p class="text-sm font-semibold">No students match the selected filters</p>
                        @if($isFiltered)
                        <a href="{{ route('admin.academic.classes.show', $class) }}" class="mt-1.5 inline-block text-xs text-emerald-600 hover:underline">Clear filters</a>
                        @endif
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>

        @if($students->hasPages())
        <div class="px-5 py-4 border-t border-gray-100 dark:border-white/5">
            {{ $students->links() }}
        </div>
        @endif
    </div>

</div>

@endsection
