@extends('layouts.app')
@section('page_title', 'Grades & Results')
@section('breadcrumb', 'Grades')

@php
    $statusMap = collect($classData)->map(fn($d) => $d['status']);

    // program_id keyed by class_id — used by Alpine for filtering
    $programMap = $classes->pluck('program_id', 'id');

    // Unique programs present in the class list
    $programs = $classes->filter(fn($c) => $c->program)
        ->pluck('program')->unique('id')->sortBy('name')->values();

    $entryBase = $activeTerm && $activeYear
        ? route('admin.grades.entry') . "?term_id={$activeTerm->id}&academic_year_id={$activeYear->id}&class_id="
        : null;
    $resultsBase = $activeTerm && $activeYear
        ? route('admin.grades.class-results') . "?term_id={$activeTerm->id}&academic_year_id={$activeYear->id}&class_id="
        : null;

    $typeLabels = ['core' => '', 'elective_mandatory' => 'Elective', 'elective_group' => 'Group'];

    // Distinct level+number bands (Primary 1, JHS 2, SHS 1…) ordered Primary→JHS→SHS, then number.
    $bands = $classes
        ->map(fn($c) => ['key' => $c->bandKey(), 'label' => $c->bandLabel(), 'order' => $c->bandOrder()])
        ->unique('key')->sortBy('order')->values();
    $bandMap       = $classes->mapWithKeys(fn($c) => [$c->id => $c->bandKey()])->toArray();
    $classesByBand = $classes->groupBy(fn($c) => $c->bandKey());
@endphp

@section('content')
<div class="space-y-5" x-data="gradesPage()">

    {{-- ── Header ── --}}
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold text-gray-900 dark:text-white">Grades &amp; Results</h1>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">Enter, review and lock student grades per class, subject and term.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            @canany(['view_grades','enter_grades'])
            <a href="{{ route('admin.grades.class-results') }}" class="btn-secondary text-sm">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                Class Results
            </a>
            <a href="{{ route('admin.grades.analytics') }}" class="btn-secondary text-sm">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 8v8m-4-5v5m-4-2v2m-2 4h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                Analytics
            </a>
            @endcanany
            @can('enter_grades')
            <button type="button" id="downloadTemplateBtn" class="btn-secondary text-sm">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                Download Template
            </button>
            @endcan
        </div>
    </div>

    {{-- ── Unassigned subject teacher warning ── --}}
    @if(isset($subjectClassPairs) && $subjectClassPairs !== null && $subjectClassPairs->isEmpty())
    <div class="rounded-2xl bg-amber-50 dark:bg-amber-500/10 border border-amber-200 dark:border-amber-500/20 px-5 py-4 flex items-start gap-3">
        <svg class="w-5 h-5 text-amber-500 flex-shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        <div>
            <p class="text-sm font-semibold text-amber-800 dark:text-amber-300">No teaching assignments for this academic year</p>
            <p class="text-xs text-amber-700 dark:text-amber-400 mt-0.5">
                Your account has the <strong>Subject Teacher</strong> role, but no subjects have been assigned to you yet.
                Contact your administrator to add assignments.
            </p>
        </div>
    </div>
    @endif

    {{-- ── Stat cards ── --}}
    @if($gradeStats)
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
        <a href="{{ $resultsBase ? route('admin.grades.class-results') : '#' }}"
           class="rounded-2xl p-4 text-center bg-blue-50 dark:bg-blue-500/10 text-blue-700 dark:text-blue-300 hover:shadow-md transition-shadow block">
            <p class="text-2xl font-extrabold">{{ number_format($gradeStats['total_entries']) }}</p>
            <p class="text-xs font-semibold uppercase tracking-wide opacity-70 mt-0.5">Total Entries</p>
        </a>
        <a href="{{ route('admin.grades.class-results') }}"
           class="rounded-2xl p-4 text-center bg-emerald-50 dark:bg-emerald-500/10 text-emerald-700 dark:text-emerald-300 hover:shadow-md transition-shadow block">
            <p class="text-2xl font-extrabold">{{ number_format($gradeStats['locked']) }}</p>
            <p class="text-xs font-semibold uppercase tracking-wide opacity-70 mt-0.5">Locked</p>
        </a>
        <button type="button" @click="setFilter('complete')"
           class="rounded-2xl p-4 text-center bg-amber-50 dark:bg-amber-500/10 text-amber-700 dark:text-amber-300 hover:shadow-md transition-shadow w-full">
            <p class="text-2xl font-extrabold">{{ $gradeStats['classes_done'] }}</p>
            <p class="text-xs font-semibold uppercase tracking-wide opacity-70 mt-0.5">Classes Done</p>
        </button>
        <a href="{{ route('admin.grades.analytics') }}"
           class="rounded-2xl p-4 text-center bg-violet-50 dark:bg-violet-500/10 text-violet-700 dark:text-violet-300 hover:shadow-md transition-shadow block">
            <p class="text-2xl font-extrabold">{{ $gradeStats['avg_score'] > 0 ? $gradeStats['avg_score'] : '—' }}</p>
            <p class="text-xs font-semibold uppercase tracking-wide opacity-70 mt-0.5">Avg Score</p>
        </a>
    </div>
    @endif

    {{-- ── Overall term progress ── --}}
    @if($overallProgress && $overallProgress['total'] > 0)
    <div class="card py-3 px-5">
        <div class="flex items-center justify-between mb-2 gap-3">
            <div class="flex items-center gap-2">
                <svg class="w-4 h-4 text-emerald-500 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                <span class="text-sm font-semibold text-gray-800 dark:text-white">
                    Term Progress
                    @if($activeTerm)<span class="text-gray-400 font-normal"> — {{ $activeTerm->name }}</span>@endif
                </span>
            </div>
            <span class="text-sm font-bold text-gray-700 dark:text-gray-200">
                {{ $overallProgress['graded'] }}<span class="text-gray-400 font-normal">/{{ $overallProgress['total'] }}</span>
                <span class="text-xs text-gray-400 font-normal ml-1">subjects graded</span>
            </span>
        </div>
        <div class="h-2.5 bg-gray-100 dark:bg-gray-700 rounded-full overflow-hidden">
            <div class="h-full rounded-full transition-all duration-500
                {{ $overallProgress['pct'] >= 80 ? 'bg-emerald-500' : ($overallProgress['pct'] >= 40 ? 'bg-amber-400' : 'bg-red-400') }}"
                 style="width: {{ $overallProgress['pct'] }}%"></div>
        </div>
        <p class="text-xs text-gray-400 mt-1.5">{{ $overallProgress['pct'] }}% school-wide completion this term</p>
    </div>
    @endif

    {{-- ── Grade entry selector ── --}}
    <div class="card" id="selectorCard">
        <div class="flex items-center justify-between mb-3">
            <h2 class="text-sm font-semibold text-gray-900 dark:text-white">Open Grade Entry Sheet</h2>
            <div id="quickJumpBanner" class="hidden items-center gap-2 text-xs">
                <svg class="w-3.5 h-3.5 text-amber-500" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M11.3 1.046A1 1 0 0112 2v5h4a1 1 0 01.82 1.573l-7 10A1 1 0 018 18v-5H4a1 1 0 01-.82-1.573l7-10a1 1 0 011.12-.38z" clip-rule="evenodd"/></svg>
                <span class="text-gray-500">Last session:</span>
                <span id="quickJumpLabel" class="font-medium text-gray-700 dark:text-gray-200"></span>
                <button id="quickJumpBtn" class="text-emerald-600 hover:underline font-medium">Resume →</button>
                <button id="quickJumpClear" class="text-gray-400 hover:text-gray-600">✕</button>
            </div>
        </div>
        <form method="GET" action="{{ route('admin.grades.entry') }}" id="gradeEntryForm"
              class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">

            <div>
                <label class="form-label">Academic Year <span class="text-red-500">*</span></label>
                <select name="academic_year_id" id="selYear" class="form-input w-full" required>
                    <option value="">Select year…</option>
                    @foreach($years as $year)
                    <option value="{{ $year->id }}" {{ $year->is_active ? 'selected' : '' }}>{{ $year->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="form-label">Term <span class="text-red-500">*</span></label>
                <select name="term_id" id="selTerm" class="form-input w-full" required>
                    <option value="">Select term…</option>
                    @foreach($terms as $term)
                    <option value="{{ $term->id }}" {{ $term->is_active ? 'selected' : '' }}>
                        {{ $term->name }}
                    </option>
                    @endforeach
                </select>
            </div>

            {{-- Form (band) filter — narrows the Class dropdown --}}
            <div>
                <label class="form-label">Form</label>
                <select id="selBand" class="form-input w-full">
                    <option value="">All forms</option>
                    @foreach($bands as $band)
                    <option value="{{ $band['key'] }}">{{ $band['label'] }}</option>
                    @endforeach
                </select>
                <p class="text-xs text-gray-400 mt-1" id="bandHint">Filters the class list below</p>
            </div>

            <div>
                <label class="form-label">Class <span class="text-red-500">*</span></label>
                @if(isset($subjectClassPairs) && $subjectClassPairs !== null && $classes->count() === 1)
                <div class="form-input bg-emerald-50 dark:bg-emerald-500/10 border-emerald-300 dark:border-emerald-500/40 text-emerald-800 dark:text-emerald-300 font-medium flex items-center gap-2 cursor-default">
                    <svg class="w-4 h-4 opacity-60 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                    {{ $classes->first()->name }}
                </div>
                <input type="hidden" name="class_id" id="gradeClassSelect" value="{{ $classes->first()->id }}">
                @else
                <select name="class_id" id="gradeClassSelect" class="form-input w-full" required>
                    <option value="">Select class…</option>
                    @foreach($bands as $band)
                    @foreach($classesByBand[$band['key']] ?? [] as $class)
                    <option value="{{ $class->id }}" data-band="{{ $band['key'] }}">{{ $class->name }}</option>
                    @endforeach
                    @endforeach
                </select>
                <p class="text-xs text-gray-400 mt-1" id="classCount"></p>
                @endif
            </div>

            <div>
                <label class="form-label">Subject <span class="text-red-500">*</span></label>
                <select name="subject_id" id="gradeSubjectSelect" class="form-input w-full" required>
                    <option value="">Select class first…</option>
                </select>
                <p class="text-xs text-gray-400 mt-1" id="subjectHint">Subjects update when class is chosen</p>
            </div>

            <div class="lg:col-span-5 flex justify-end">
                <button type="submit" id="openSheetBtn" class="btn-primary">
                    <svg class="w-4 h-4" id="openSheetBtnIcon" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                    <svg class="w-4 h-4 hidden animate-spin" id="openSheetBtnSpinner" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/></svg>
                    <span id="openSheetBtnLabel">Open Grade Sheet</span>
                </button>
            </div>
        </form>
    </div>

    {{-- ── Grade sheet zone (AJAX target) ── --}}
    <div id="gradeSheetZone" style="display:none" class="space-y-0">
        {{-- Content injected here by loadGradeSheet() --}}
    </div>

    {{-- Error zone --}}
    <div id="gradeSheetError" style="display:none"
         class="card flex items-start gap-3 bg-red-50 dark:bg-red-500/10 border border-red-200 dark:border-red-500/25 p-4">
        <svg class="w-5 h-5 text-red-500 flex-shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
        </svg>
        <div>
            <p class="text-sm font-semibold text-red-800 dark:text-red-300">Failed to load grade sheet</p>
            <p id="gradeSheetErrorMsg" class="text-xs text-red-600 dark:text-red-400 mt-0.5"></p>
            <button onclick="document.getElementById('gradeSheetError').style.display='none'" class="text-xs text-red-500 hover:underline mt-1">Dismiss</button>
        </div>
    </div>

    {{-- ── Filter tabs + class cards ── --}}
    <div>
        {{-- Band filter: Primary 1, JHS 2, SHS 1… --}}
        @if($bands->count() > 1)
        <div class="flex flex-wrap items-center gap-2 mb-3">
            <span class="text-xs text-gray-400 font-medium mr-1">Level:</span>
            <button type="button"
                    @click="setBand('all')"
                    :class="bandFilter === 'all'
                        ? 'bg-emerald-600 text-white border-emerald-600'
                        : 'bg-white dark:bg-slate-800 text-gray-600 dark:text-gray-300 border-gray-200 dark:border-gray-700 hover:border-emerald-400'"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border text-xs font-medium transition-all">
                All
                <span class="font-bold opacity-70" x-text="bandCount('all')"></span>
            </button>
            @foreach($bands as $band)
            <button type="button"
                    @click="setBand('{{ $band['key'] }}')"
                    :class="bandFilter === '{{ $band['key'] }}'
                        ? 'bg-emerald-600 text-white border-emerald-600'
                        : 'bg-white dark:bg-slate-800 text-gray-600 dark:text-gray-300 border-gray-200 dark:border-gray-700 hover:border-emerald-400'"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border text-xs font-medium transition-all">
                {{ $band['label'] }}
                <span class="font-bold opacity-70" x-text="bandCount('{{ $band['key'] }}')"></span>
            </button>
            @endforeach
        </div>
        @endif

        {{-- Filter bar: status tabs + program filter --}}
        <div class="flex flex-wrap items-center gap-2 mb-4">
            <span class="text-xs text-gray-400 font-medium mr-1">Status:</span>
            @foreach([
                ['all',       'All'],
                ['attention', 'Needs Attention'],
                ['complete',  'Complete'],
                ['locked',    'All Locked'],
            ] as [$fKey, $fLabel])
            <button type="button"
                    @click="setFilter('{{ $fKey }}')"
                    :class="filter === '{{ $fKey }}'
                        ? 'bg-emerald-600 text-white border-emerald-600'
                        : 'bg-white dark:bg-slate-800 text-gray-600 dark:text-gray-300 border-gray-200 dark:border-gray-700 hover:border-emerald-400'"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border text-xs font-medium transition-all">
                {{ $fLabel }}
                <span class="font-bold opacity-70" x-text="count('{{ $fKey }}')"></span>
            </button>
            @endforeach

            @if($programs->count() > 1)
            <div class="flex items-center gap-2 ml-2 pl-2 border-l border-gray-200 dark:border-gray-700">
                <span class="text-xs text-gray-400 font-medium">Programme:</span>
                <select @change="setProgramFilter($event.target.value)"
                        :value="programFilter"
                        class="form-input h-8 text-xs py-0 pr-8 pl-2 w-auto min-w-[130px]">
                    <option value="all">All Programmes</option>
                    @foreach($programs as $prog)
                    <option value="{{ $prog->id }}">{{ $prog->name }}</option>
                    @endforeach
                    @if($classes->filter(fn($c) => !$c->program)->count())
                    <option value="none">No Programme</option>
                    @endif
                </select>
            </div>
            @endif

            <div class="flex items-center gap-2 ml-auto">
                <span class="text-xs text-gray-400">
                    <span x-text="count(filter)"></span> class<span x-text="count(filter) !== 1 ? 'es' : ''"></span> shown
                </span>
                <div class="pl-2 border-l border-gray-200 dark:border-gray-700 flex items-center gap-1.5">
                    <span class="text-xs text-gray-400 font-medium">Sort:</span>
                    <select id="gradeSortSelect" class="form-input h-8 text-xs py-0 pr-8 pl-2 w-auto min-w-[140px]">
                        <option value="level">By Level</option>
                        <option value="program">By Programme</option>
                        <option value="name">By Name (A–Z)</option>
                        <option value="pct_desc">Most Complete First</option>
                        <option value="pct_asc">Least Complete First</option>
                    </select>
                </div>
            </div>
        </div>

        {{-- Class cards grid --}}
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4" id="classCardsGrid">
            @foreach($classes as $class)
            @php $cd = $classData[$class->id]; @endphp

            <div x-show="show({{ $class->id }})" x-transition:enter="transition ease-out duration-150"
                 x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
                 class="card p-0 overflow-hidden flex flex-col"
                 data-class-id="{{ $class->id }}"
                 data-band="{{ $class->bandKey() }}"
                 data-sort-level="{{ $class->level_number ?? 99 }}"
                 data-sort-name="{{ $class->name }}"
                 data-sort-program="{{ $class->program?->name ?? 'zzz' }}"
                 data-sort-pct="{{ $cd['pct'] }}">

                {{-- Card header --}}
                <div class="px-4 pt-4 pb-3">
                    <div class="flex items-start justify-between gap-2 mb-2">
                        <div class="min-w-0">
                            <h3 class="font-semibold text-gray-900 dark:text-white truncate">{{ $class->name }}</h3>
                            <p class="text-xs text-gray-400 mt-0.5">
                                @if($class->program)
                                <span class="text-emerald-600 dark:text-emerald-400 font-medium">{{ $class->program->name }}</span>
                                <span class="mx-1">·</span>
                                @endif
                                {{ $cd['student_count'] }} student{{ $cd['student_count'] != 1 ? 's' : '' }}
                                · {{ $cd['total_subjects'] }} subject{{ $cd['total_subjects'] != 1 ? 's' : '' }}
                            </p>
                        </div>
                        @php
                            $badge = match($cd['status']) {
                                'all_locked' => ['badge-green', '✓ All Locked'],
                                'complete'   => ['badge-blue', 'Complete'],
                                'partial'    => ['badge-yellow', 'In Progress'],
                                default      => ['badge-gray', 'Not Started'],
                            };
                        @endphp
                        <span class="badge {{ $badge[0] }} text-xs flex-shrink-0">{{ $badge[1] }}</span>
                    </div>

                    {{-- Progress bar --}}
                    @if($cd['total_subjects'] > 0)
                    <div class="flex items-center gap-2">
                        <div class="flex-1 h-1.5 bg-gray-100 dark:bg-gray-700 rounded-full overflow-hidden">
                            <div class="h-full rounded-full transition-all duration-500
                                {{ $cd['pct'] >= 100 ? 'bg-emerald-500' : ($cd['pct'] >= 50 ? 'bg-amber-400' : 'bg-red-400') }}"
                                 style="width: {{ $cd['pct'] }}%"></div>
                        </div>
                        <span class="text-xs text-gray-400 whitespace-nowrap">{{ $cd['graded_subjects'] }}/{{ $cd['total_subjects'] }}</span>
                    </div>
                    @endif
                </div>

                {{-- Expandable subject list --}}
                <div x-show="open[{{ $class->id }}]" x-collapse
                     class="border-t border-gray-100 dark:border-gray-700 divide-y divide-gray-50 dark:divide-gray-700/50">
                    @forelse($cd['subjects'] as $sub)
                    <div class="flex items-center gap-2.5 px-4 py-2.5 text-sm hover:bg-gray-50 dark:hover:bg-white/3 transition-colors">
                        {{-- Status icon --}}
                        @if($sub['is_locked'])
                            <svg class="w-4 h-4 text-emerald-500 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                        @elseif($sub['has_entries'])
                            <svg class="w-4 h-4 text-amber-400 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        @else
                            <svg class="w-4 h-4 text-gray-300 dark:text-gray-600 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><circle cx="12" cy="12" r="9" stroke-width="2"/></svg>
                        @endif

                        {{-- Name + type --}}
                        <span class="flex-1 min-w-0 truncate text-gray-700 dark:text-gray-300">
                            {{ $sub['subject_name'] }}
                            @if($sub['subject_type'] !== 'core')
                                <span class="text-gray-400 text-xs">({{ $typeLabels[$sub['subject_type']] ?? '' }})</span>
                            @endif
                        </span>

                        {{-- Entry count --}}
                        @if($sub['entry_count'] > 0)
                        <span class="text-xs text-gray-400 flex-shrink-0">{{ $sub['entry_count'] }}</span>
                        @endif

                        {{-- Action link --}}
                        @if($entryBase)
                            @if($sub['is_locked'])
                                <span class="text-xs text-emerald-600 font-medium flex-shrink-0">Locked</span>
                            @else
                                @can('enter_grades')
                                <a href="{{ $entryBase . $class->id }}&subject_id={{ $sub['subject_id'] }}"
                                   class="text-xs font-semibold flex-shrink-0
                                          {{ $sub['has_entries'] ? 'text-amber-600 hover:text-amber-700' : 'text-emerald-600 hover:text-emerald-700' }}
                                          hover:underline">
                                    {{ $sub['has_entries'] ? 'Edit' : 'Enter' }} →
                                </a>
                                @endcan
                            @endif
                        @endif
                    </div>
                    @empty
                    <p class="px-4 py-3 text-xs text-gray-400 italic">No subjects attached.</p>
                    @endforelse
                </div>

                {{-- Card footer --}}
                <div class="mt-auto border-t border-gray-100 dark:border-gray-700 px-4 py-2.5 flex items-center justify-between">
                    <div class="flex gap-3">
                        @if($resultsBase)
                        @can('view_grades')
                        <a href="{{ $resultsBase . $class->id }}" class="text-xs text-emerald-600 dark:text-emerald-400 hover:underline font-medium">Results →</a>
                        @endcan
                        @endif
                        @can('generate_reports')
                        <a href="{{ route('admin.reports.index') }}?class_id={{ $class->id }}{{ $activeTerm ? '&term_id='.$activeTerm->id : '' }}"
                           class="text-xs text-gray-400 hover:underline">Reports →</a>
                        @endcan
                    </div>
                    <button type="button"
                            @click="open[{{ $class->id }}] = !open[{{ $class->id }}]"
                            class="text-xs text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 flex items-center gap-1 transition-colors">
                        <span x-text="open[{{ $class->id }}] ? 'Hide' : 'Subjects'"></span>
                        <svg :class="open[{{ $class->id }}] ? 'rotate-180' : ''"
                             class="w-3.5 h-3.5 transition-transform"
                             fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>
                </div>
            </div>
            @endforeach
        </div>

        {{-- Empty state for filter --}}
        <p x-show="count(filter) === 0"
           class="text-center text-gray-400 text-sm py-12">
            No classes match this filter.
        </p>
    </div>
</div>
{{-- ── Full-page sheet loader overlay ── --}}
<div id="pageSheetLoader" style="display:none"
     class="fixed inset-0 z-[9999] flex flex-col items-center justify-center bg-white/90 dark:bg-gray-900/90 backdrop-blur-sm">
    <div class="flex flex-col items-center gap-5">
        {{-- Animated rings --}}
        <div class="relative w-16 h-16">
            <div class="absolute inset-0 rounded-full border-4 border-emerald-200 dark:border-emerald-900"></div>
            <div class="absolute inset-0 rounded-full border-4 border-transparent border-t-emerald-600 dark:border-t-emerald-400 animate-spin"></div>
            <div class="absolute inset-2 rounded-full border-4 border-transparent border-t-emerald-400 dark:border-t-emerald-600 animate-spin" style="animation-duration:.6s;animation-direction:reverse"></div>
        </div>
        <div class="text-center">
            <p class="text-base font-bold text-gray-900 dark:text-white" id="pageSheetLoaderTitle">Loading grade sheet…</p>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5" id="pageSheetLoaderSub">Please wait</p>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
// ── Alpine component ──────────────────────────────────────────────────────────
const _gradeStatuses  = @json($statusMap);
const _gradeProgramMap = @json($programMap);   // { class_id: program_id|null }
const _gradeBandMap    = @json($bandMap);      // { class_id: "shs-1" }

function gradesPage() {
    return {
        filter:        localStorage.getItem('grade_filter')   || 'all',
        programFilter: localStorage.getItem('grade_prog_filter') || 'all',
        bandFilter:    localStorage.getItem('grade_band_filter') || 'all',
        statuses:   _gradeStatuses,
        programMap: _gradeProgramMap,
        bandMap:    _gradeBandMap,
        open: {},

        setFilter(f) {
            this.filter = f;
            localStorage.setItem('grade_filter', f);
        },
        setProgramFilter(p) {
            this.programFilter = p;
            localStorage.setItem('grade_prog_filter', p);
        },
        setBand(b) {
            this.bandFilter = b;
            localStorage.setItem('grade_band_filter', b);
        },

        _progOk(id) {
            if (this.programFilter === 'all') return true;
            const pid = this.programMap[id];
            if (this.programFilter === 'none') return !pid;
            return String(pid) === String(this.programFilter);
        },
        _bandOk(id) {
            if (this.bandFilter === 'all') return true;
            return this.bandMap[id] === this.bandFilter;
        },
        _statusOk(id, f) {
            const s = this.statuses[id];
            return f === 'all'       ? true
                 : f === 'attention' ? (s === 'none' || s === 'partial')
                 : f === 'complete'  ? (s === 'complete' || s === 'all_locked')
                 : f === 'locked'    ?  s === 'all_locked'
                 : false;
        },

        show(id) {
            return this._bandOk(id) && this._progOk(id) && this._statusOk(id, this.filter);
        },
        count(f) {
            return Object.keys(this.statuses)
                .filter(id => this._bandOk(id) && this._progOk(id) && this._statusOk(id, f))
                .length;
        },
        // Count for a band chip — respects the active status + programme filters,
        // but ignores the band filter itself so each chip shows its own total.
        bandCount(b) {
            return Object.keys(this.statuses).filter(id => {
                const bandOk = b === 'all' ? true : this.bandMap[id] === b;
                return bandOk && this._progOk(id) && this._statusOk(id, this.filter);
            }).length;
        },
    };
}

const classSubjectsMap   = @json($classSubjectsMap ?? []);
const termsByYear        = @json($termsByYear ?? []);
const preselectedSubject = '{{ request('subject_id') }}';
const STORAGE_KEY        = 'grade_last_selection_v2';
const ENTRY_ROUTE        = '{{ route('admin.grades.entry') }}';

// ── Band (Form) → Class filter ────────────────────────────────────────────────
function filterClassesByBand(bandKey) {
    const classSel  = document.getElementById('gradeClassSelect');
    const countEl   = document.getElementById('classCount');
    if (!classSel) return;

    const prevVal   = classSel.value;
    const allOpts   = [...classSel.querySelectorAll('option[data-band]')];
    let   visible   = 0;

    allOpts.forEach(opt => {
        const show = !bandKey || opt.dataset.band === bandKey;
        opt.hidden   = !show;
        opt.disabled = !show;
        if (show) visible++;
    });

    // Clear selection if the currently-selected class was hidden
    const selOpt = classSel.querySelector(`option[value="${prevVal}"]`);
    if (selOpt && selOpt.hidden) {
        classSel.value = '';
        // Reset subject dropdown too
        const subSel = document.getElementById('gradeSubjectSelect');
        if (subSel) {
            subSel.innerHTML = '<option value="">Select class first…</option>';
            document.getElementById('subjectHint').textContent = 'Subjects update when class is chosen';
        }
    }

    if (countEl) {
        countEl.textContent = bandKey && visible > 0 ? `${visible} class${visible === 1 ? '' : 'es'} in this form` : '';
    }
}

document.getElementById('selBand')?.addEventListener('change', function () {
    filterClassesByBand(this.value);
});

// ── Term dropdown cascade (year → terms) ─────────────────────────────────────
function updateTermDropdown(yearId, preserveTermId) {
    const select = document.getElementById('selTerm');
    if (!select) return;

    const terms = termsByYear[yearId] ?? [];
    select.innerHTML = '<option value="">Select term…</option>';

    terms.forEach(t => {
        const opt = document.createElement('option');
        opt.value = t.id;
        opt.textContent = t.name;
        if (String(t.id) === String(preserveTermId)) opt.selected = true;
        else if (!preserveTermId && t.is_active) opt.selected = true;
        select.appendChild(opt);
    });

    // Auto-select when there is only one term for this year
    if (terms.length === 1) select.value = terms[0].id;
}

// ── Subject dropdown ──────────────────────────────────────────────────────────
function updateSubjectDropdown(classId, preselectId) {
    const select = document.getElementById('gradeSubjectSelect');
    const hint   = document.getElementById('subjectHint');
    if (!select) return;

    const subjects = classSubjectsMap[classId] ?? [];
    if (!classId || subjects.length === 0) {
        select.innerHTML = '<option value="">Select class first…</option>';
        if (hint) hint.textContent = 'Subjects update when class is chosen';
        return;
    }

    const typeLabels = { core:'', elective_mandatory:' (Elective)', elective_group:' (Group)' };
    select.innerHTML = '<option value="">Select subject…</option>';
    subjects.forEach(s => {
        const opt = document.createElement('option');
        opt.value       = s.id;
        opt.textContent = s.name + (typeLabels[s.type] ?? '');
        if (String(s.id) === String(preselectId || preselectedSubject)) opt.selected = true;
        select.appendChild(opt);
    });

    if (hint) hint.textContent = subjects.length + ' subject' + (subjects.length !== 1 ? 's' : '') + ' available';

    // Auto-navigate if only one subject
    if (subjects.length === 1 && !preselectId) {
        select.value = subjects[0].id;
        hint.textContent = 'Only one subject — ready to open.';
    }
}

// ── LocalStorage quick-jump ───────────────────────────────────────────────────
function loadSavedSelection() {
    try {
        const s = JSON.parse(localStorage.getItem(STORAGE_KEY) || '{}');
        if (!s.class_id) return;

        const yearSel  = document.getElementById('selYear');
        const termSel  = document.getElementById('selTerm');
        const classSel = document.getElementById('gradeClassSelect');

        if (s.year_id  && yearSel)  {
            yearSel.value = s.year_id;
            updateTermDropdown(s.year_id, s.term_id);
        }
        if (s.class_id && classSel) {
            // Restore band filter first so the class option is visible
            const savedBand = _gradeBandMap[s.class_id];
            if (savedBand) {
                const bandSel = document.getElementById('selBand');
                if (bandSel) { bandSel.value = savedBand; filterClassesByBand(savedBand); }
            }
            classSel.value = s.class_id;
            updateSubjectDropdown(s.class_id, s.subject_id);
        }

        // Show quick-jump banner
        if (s.class_name && s.subject_name) {
            const banner  = document.getElementById('quickJumpBanner');
            const label   = document.getElementById('quickJumpLabel');
            const jumpBtn = document.getElementById('quickJumpBtn');
            if (banner && label) {
                label.textContent = s.class_name + ' — ' + s.subject_name;
                banner.classList.remove('hidden');
                banner.classList.add('flex');
            }
            jumpBtn?.addEventListener('click', () => {
                const url = new URL(ENTRY_ROUTE, window.location.origin);
                url.searchParams.set('class_id',         s.class_id);
                url.searchParams.set('subject_id',       s.subject_id);
                url.searchParams.set('term_id',          s.term_id);
                url.searchParams.set('academic_year_id', s.year_id);
                window.location.href = url.toString();
            });
            document.getElementById('quickJumpClear')?.addEventListener('click', () => {
                localStorage.removeItem(STORAGE_KEY);
                banner.classList.add('hidden');
                banner.classList.remove('flex');
            });
        }
    } catch(e) {}
}

function saveSelection() {
    try {
        const classSel   = document.getElementById('gradeClassSelect');
        const subjectSel = document.getElementById('gradeSubjectSelect');
        const classOpt   = classSel?.options[classSel.selectedIndex];
        const subjectOpt = subjectSel?.options[subjectSel.selectedIndex];
        if (!classSel?.value || !subjectSel?.value) return;
        localStorage.setItem(STORAGE_KEY, JSON.stringify({
            year_id:      document.getElementById('selYear')?.value,
            term_id:      document.getElementById('selTerm')?.value,
            class_id:     classSel.value,
            subject_id:   subjectSel.value,
            class_name:   classOpt?.textContent.trim()   ?? '',
            subject_name: subjectOpt?.textContent.trim() ?? '',
        }));
    } catch(e) {}
}

// ── Download template ─────────────────────────────────────────────────────────
document.getElementById('downloadTemplateBtn')?.addEventListener('click', function() {
    const yearId    = document.getElementById('selYear')?.value;
    const termId    = document.getElementById('selTerm')?.value;
    const classId   = document.getElementById('gradeClassSelect')?.value;
    const subjectId = document.getElementById('gradeSubjectSelect')?.value;
    const missing   = [['Academic Year',yearId],['Term',termId],['Class',classId],['Subject',subjectId]]
        .filter(([,v]) => !v).map(([n]) => n);
    if (missing.length) {
        _showModal({ title:'Selection Required', html:'Please select:<br><strong>'+missing.join(', ')+'</strong>', confirmText:'OK', alertOnly:true });
        return;
    }
    const url = new URL('{{ route("admin.grades.download-template") }}', window.location.origin);
    url.searchParams.set('academic_year_id', yearId);
    url.searchParams.set('term_id',          termId);
    url.searchParams.set('class_id',         classId);
    url.searchParams.set('subject_id',       subjectId);
    window.location.href = url.toString();
});

// ── Card sorting ─────────────────────────────────────────────────────────────
function sortCards(by) {
    const grid = document.getElementById('classCardsGrid');
    if (!grid) return;
    const cards = [...grid.querySelectorAll('[data-class-id]')];
    cards.sort((a, b) => {
        switch (by) {
            case 'program':
                return (a.dataset.sortProgram).localeCompare(b.dataset.sortProgram)
                    || a.dataset.sortName.localeCompare(b.dataset.sortName);
            case 'name':
                return a.dataset.sortName.localeCompare(b.dataset.sortName);
            case 'pct_desc':
                return parseFloat(b.dataset.sortPct) - parseFloat(a.dataset.sortPct);
            case 'pct_asc':
                return parseFloat(a.dataset.sortPct) - parseFloat(b.dataset.sortPct);
            default: // level
                return (parseInt(a.dataset.sortLevel) - parseInt(b.dataset.sortLevel))
                    || a.dataset.sortName.localeCompare(b.dataset.sortName);
        }
    });
    cards.forEach(card => grid.appendChild(card));
    localStorage.setItem('grade_sort', by);
}

// ── Grade Sheet AJAX Loader ───────────────────────────────────────────────────

/**
 * Inject an HTML fragment (containing <style> + HTML + <script>) into a container.
 * - Deduplicates <style id="grade-entry-styles"> in <head>
 * - Replaces container innerHTML with non-script content
 * - Executes <script> blocks by cloning them (innerHTML assignment doesn't execute scripts)
 */
function injectFragment(container, html) {
    const doc = new DOMParser().parseFromString(html, 'text/html');

    // Deduplicate style block in <head>
    doc.querySelectorAll('style').forEach(s => {
        const existing = document.getElementById(s.id);
        if (existing) existing.remove();
        const style = document.createElement('style');
        if (s.id) style.id = s.id;
        style.textContent = s.textContent;
        document.head.appendChild(style);
    });

    // Inject HTML content (exclude <style> and <script> nodes)
    container.innerHTML = '';
    Array.from(doc.body.childNodes).forEach(node => {
        if (node.nodeName === 'SCRIPT' || node.nodeName === 'STYLE') return;
        container.appendChild(document.importNode(node, true));
    });

    // Execute <script> blocks — must use createElement, not innerHTML
    doc.querySelectorAll('script').forEach(s => {
        const script = document.createElement('script');
        script.textContent = s.textContent;
        document.body.appendChild(script);
        script.remove(); // tidy up body immediately after execution
    });

    // Init Alpine on newly injected content
    if (window.Alpine?.initTree) window.Alpine.initTree(container);
}

function showPageLoader(title, sub) {
    const el    = document.getElementById('pageSheetLoader');
    const tEl   = document.getElementById('pageSheetLoaderTitle');
    const sEl   = document.getElementById('pageSheetLoaderSub');
    if (!el) return;
    if (tEl) tEl.textContent = title || 'Loading grade sheet…';
    if (sEl) sEl.textContent = sub   || 'Please wait';
    el.style.display = '';
    // Fade in
    el.style.opacity = '0';
    requestAnimationFrame(() => {
        el.style.transition = 'opacity .2s ease';
        el.style.opacity    = '1';
    });
}
function hidePageLoader() {
    const el = document.getElementById('pageSheetLoader');
    if (!el) return;
    el.style.transition = 'opacity .15s ease';
    el.style.opacity    = '0';
    setTimeout(() => { el.style.display = 'none'; el.style.opacity = '1'; }, 160);
}

function setLoadingState(loading) {
    const btn     = document.getElementById('openSheetBtn');
    const icon    = document.getElementById('openSheetBtnIcon');
    const spinner = document.getElementById('openSheetBtnSpinner');
    const label   = document.getElementById('openSheetBtnLabel');
    if (!btn) return;
    btn.disabled = loading;
    icon?.classList.toggle('hidden', loading);
    spinner?.classList.toggle('hidden', !loading);
    if (label) label.textContent = loading ? 'Loading…' : 'Open Grade Sheet';
}

async function loadGradeSheet(url) {
    const zone  = document.getElementById('gradeSheetZone');
    const errEl = document.getElementById('gradeSheetError');
    const errMsg= document.getElementById('gradeSheetErrorMsg');
    if (!zone) return;

    errEl.style.display = 'none';
    setLoadingState(true);

    // Scroll to the zone so users see it loading
    zone.style.display = '';
    zone.scrollIntoView({ behavior: 'smooth', block: 'start' });

    try {
        const res = await fetch(url, {
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html' },
        });

        if (!res.ok) {
            const text = await res.text();
            // Try to extract a meaningful error from the response
            const doc = new DOMParser().parseFromString(text, 'text/html');
            const msg = doc.querySelector('h2,h3,.exception-message')?.textContent?.trim()
                || `HTTP ${res.status} — ${res.statusText}`;
            throw new Error(msg);
        }

        const html = await res.text();

        // Set AJAX mode flag so the fragment's Back button fires close event
        window.__gradeSheetMode = 'ajax';

        injectFragment(zone, html);

        // Replace the current history entry with the sheet URL so the address bar
        // reflects what's open, but WITHOUT creating a new history entry.
        // This means the browser Back button exits the grades page entirely
        // rather than cycling through previous sheets.
        const entryUrl = new URL(url, window.location.origin);
        history.replaceState({ gradeSheet: false }, '', entryUrl.pathname + entryUrl.search);

        hidePageLoader();
        // Scroll into the loaded sheet
        zone.scrollIntoView({ behavior: 'smooth', block: 'start' });

    } catch (err) {
        hidePageLoader();
        zone.innerHTML = '';
        zone.style.display = 'none';
        errEl.style.display = '';
        if (errMsg) errMsg.textContent = err.message || 'An unexpected error occurred.';
    } finally {
        setLoadingState(false);
    }
}

function closeGradeSheet() {
    const zone = document.getElementById('gradeSheetZone');
    if (!zone) return;
    // Abort any running autosave timers / event listeners in the sheet
    window.__gradeEntryAbort?.abort();
    window.__gradeSheetMode = null;
    zone.innerHTML = '';
    zone.style.display = 'none';
    document.getElementById('selectorCard')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

// Back button — always close the open sheet (replaceState means no per-sheet history entries)
window.addEventListener('popstate', function() {
    const zone = document.getElementById('gradeSheetZone');
    if (zone && zone.style.display !== 'none') closeGradeSheet();
});

// Grade sheet close event (fired by Back button inside the fragment)
window.addEventListener('grade-sheet-close', closeGradeSheet);

// After import: reload the currently open sheet
window.addEventListener('grade-entry-reload', function(e) {
    const zone = document.getElementById('gradeSheetZone');
    if (zone && zone.style.display !== 'none') {
        const url = e.detail?.url || window.location.href;
        loadGradeSheet(url);
    } else {
        window.location.reload();
    }
});

// ── Init ──────────────────────────────────────────────────────────────────────
document.addEventListener('DOMContentLoaded', () => {
    // Year → term cascade
    const yearSel = document.getElementById('selYear');
    const termSel = document.getElementById('selTerm');
    if (yearSel) {
        // Capture whichever term was server-rendered as selected
        const savedTermId = termSel?.value || '';
        // Populate terms for the initial year without overriding the saved term
        if (yearSel.value) updateTermDropdown(yearSel.value, savedTermId);
        yearSel.addEventListener('change', () => updateTermDropdown(yearSel.value, ''));
    }

    const classSel = document.getElementById('gradeClassSelect');
    classSel?.addEventListener('change', () => updateSubjectDropdown(classSel.value));
    if (classSel?.value) updateSubjectDropdown(classSel.value);

    loadSavedSelection();
    // Intercept form submit → AJAX
    document.getElementById('gradeEntryForm')?.addEventListener('submit', function(e) {
        e.preventDefault();
        saveSelection();
        const url = this.action + '?' + new URLSearchParams(new FormData(this)).toString();
        showPageLoader('Opening grade sheet…', 'Fetching students and grades');
        loadGradeSheet(url);
    });

    // Auto-load grade sheet if URL already contains entry params
    // (happens after Save All redirects back, or when opening a bookmarked URL)
    const _p = new URLSearchParams(window.location.search);
    if (_p.get('class_id') && _p.get('subject_id') && _p.get('term_id') && _p.get('academic_year_id')) {
        showPageLoader('Loading grade sheet…', 'Restoring your session');
        loadGradeSheet(window.location.pathname + window.location.search);
    }

    // Restore and wire sort select
    const sortSel = document.getElementById('gradeSortSelect');
    if (sortSel) {
        const saved = localStorage.getItem('grade_sort') || 'level';
        sortSel.value = saved;
        sortCards(saved);
        sortSel.addEventListener('change', () => sortCards(sortSel.value));
    }
});
</script>
@endpush
