{{--
 * _entry-fragment.blade.php
 * Self-contained grade-entry fragment.
 * Used two ways:
 *   1. Direct URL  — included by entry.blade.php inside the layout
 *   2. AJAX embed  — returned directly by GradeController::entry() for XHR requests
 *
 * The <style> block carries a stable id so the loader can deduplicate it in <head>.
 * All JS runs inside an IIFE; global event-listeners use AbortController so they
 * are cleaned up automatically when a new sheet is loaded.
--}}

{{-- ── Styles ───────────────────────────────────────────────────────────────── --}}
<style id="grade-entry-styles">
.row-pass  td{background:rgba(5,150,105,.04)!important}.row-pass:hover td{background:rgba(5,150,105,.08)!important}
.row-credit td{background:rgba(245,158,11,.04)!important}.row-credit:hover td{background:rgba(245,158,11,.08)!important}
.row-fail  td{background:rgba(239,68,68,.04)!important}.row-fail:hover td{background:rgba(239,68,68,.08)!important}
.dark .row-pass  td{background:rgba(5,150,105,.09)!important}
.dark .row-credit td{background:rgba(245,158,11,.08)!important}
.dark .row-fail  td{background:rgba(239,68,68,.09)!important}
.score-input{text-align:center;font-variant-numeric:tabular-nums;font-size:.875rem;padding:.375rem .5rem;border-radius:.5rem;width:100%;transition:border-color .15s,box-shadow .15s}
.comp-input,.parts-mode .class-score,.parts-mode .exam-score{min-width:4.25rem}
.parts-mode .class-score,.parts-mode .exam-score{font-weight:600;cursor:default}
.parts-mode .grade-row td{white-space:nowrap}
.score-input:focus{outline:none;border-color:#059669!important;box-shadow:0 0 0 3px rgba(5,150,105,.15)}
.score-input.over-limit{border-color:#ef4444!important;background:#fef2f2;box-shadow:0 0 0 2px rgba(239,68,68,.2)}
.dark .score-input.over-limit{background:rgba(239,68,68,.12)}
.dist-pill{display:inline-flex;align-items:center;padding:2px 8px;border-radius:99px;font-size:11px;font-weight:600;gap:4px;transition:all .2s;cursor:default}
.dist-pill:hover{filter:brightness(1.05)}
.absent-check:checked~*{opacity:.35;pointer-events:none}
input:disabled{background:#f9fafb!important;color:#9ca3af;cursor:not-allowed}
.dark input:disabled{background:rgba(255,255,255,.04)!important;color:rgba(156,163,175,.6)}
.grade-stat-card{display:flex;flex-direction:column;align-items:center;min-width:54px;padding:.375rem .625rem;border-radius:.625rem;background:white;border:1px solid rgba(0,0,0,.07);box-shadow:0 1px 2px rgba(0,0,0,.04)}
.dark .grade-stat-card{background:rgba(255,255,255,.05);border-color:rgba(255,255,255,.08);box-shadow:none}
.grade-stat-card .stat-val{font-size:1rem;font-weight:700;font-variant-numeric:tabular-nums;line-height:1.2}
.grade-stat-card .stat-lbl{font-size:.65rem;font-weight:500;text-transform:uppercase;letter-spacing:.05em;color:#9ca3af;margin-top:1px}
.notes-input{font-size:.75rem}
.kbd-key{display:inline-flex;align-items:center;padding:1px 5px;border-radius:4px;background:rgba(0,0,0,.07);border:1px solid rgba(0,0,0,.15);font-size:10px;font-family:ui-monospace,monospace;line-height:1.5}
.dark .kbd-key{background:rgba(255,255,255,.08);border-color:rgba(255,255,255,.15)}
</style>

{{-- ── Content ──────────────────────────────────────────────────────────────── --}}
<div class="space-y-4 grade-entry-root" data-entry-url="{{ route('admin.grades.entry', ['class_id'=>$class->id,'subject_id'=>$subject->id,'term_id'=>$term->id,'academic_year_id'=>$academicYear->id]) }}">

    {{-- Header --}}
    <div class="flex items-center justify-between gap-3 flex-wrap">
        <div class="min-w-0">
            <div class="flex items-center gap-2.5 flex-wrap">
                <h1 class="text-xl font-bold text-gray-900 dark:text-white tracking-tight">Grade Entry</h1>
                @if($isLocked)
                <span class="inline-flex items-center gap-1 text-xs font-semibold px-2.5 py-1 rounded-full bg-amber-100 dark:bg-amber-500/15 text-amber-700 dark:text-amber-300 border border-amber-200 dark:border-amber-500/25">
                    <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M5 9V7a5 5 0 0110 0v2a2 2 0 012 2v5a2 2 0 01-2 2H5a2 2 0 01-2-2v-5a2 2 0 012-2zm8-2v2H7V7a3 3 0 016 0z" clip-rule="evenodd"/></svg>
                    Locked
                </span>
                @endif
            </div>
            <div class="flex items-center gap-1.5 mt-1 flex-wrap">
                <span class="text-sm font-semibold text-gray-700 dark:text-gray-200">{{ $class->name }}</span>
                <span class="text-gray-300 dark:text-gray-600">·</span>
                <span class="text-sm text-emerald-600 dark:text-emerald-400 font-medium">{{ $subject->name }}</span>
                <span class="text-gray-300 dark:text-gray-600">·</span>
                <span class="text-sm text-gray-500 dark:text-gray-400">{{ $term->name }}, {{ $academicYear->name }}</span>
            </div>
        </div>
        <div class="flex gap-2 flex-wrap items-center">
            @if(!$isLocked)
            <button type="button" id="importBtn"
                    class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl border border-gray-200 dark:border-white/10 bg-white dark:bg-white/5 text-sm font-medium text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-white/10 transition-colors">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                Import Excel
            </button>
            @endif
            {{-- "Back" behaves differently when embedded vs standalone --}}
            <a href="{{ route('admin.grades.index') }}" id="gradeBackBtn"
               class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl border border-gray-200 dark:border-white/10 bg-white dark:bg-white/5 text-sm font-medium text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-white/10 transition-colors">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                Back
            </a>
        </div>
    </div>

    {{-- Subject enrollment warning --}}
    @if($subjectEnrollmentMissing)
    <div class="flex items-start gap-3 bg-amber-50 dark:bg-amber-500/10 border border-amber-200 dark:border-amber-500/25 rounded-xl px-4 py-3">
        <svg class="w-5 h-5 text-amber-500 flex-shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        <div class="flex-1 min-w-0">
            <p class="text-sm font-semibold text-amber-800 dark:text-amber-300">Subject enrollment data is incomplete</p>
            <p class="text-xs text-amber-700 dark:text-amber-400 mt-0.5">
                No students in <strong>{{ $class->name }}</strong> have <strong>{{ $subject->name }}</strong> in their subject list —
                showing all {{ $students->count() }} class students as a fallback.
                @can('manage_classes')
                <a href="{{ route('admin.academic.classes.student-subjects', ['class' => $class, 'subject' => $subject->id]) }}" class="font-semibold underline hover:no-underline">Set who takes {{ $subject->name }} →</a>
                @else
                Ask an administrator to set the students' subjects under Classes › {{ $class->name }} › Student subjects.
                @endcan
            </p>
        </div>
    </div>
    @endif

    {{-- Lock banner --}}
    @if($isLocked)
    <div class="flex items-center gap-3 bg-yellow-50 dark:bg-yellow-900/30 border border-yellow-200 dark:border-yellow-800 rounded-xl p-4">
        <svg class="w-5 h-5 text-yellow-500 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M5 9V7a5 5 0 0110 0v2a2 2 0 012 2v5a2 2 0 01-2 2H5a2 2 0 01-2-2v-5a2 2 0 012-2zm8-2v2H7V7a3 3 0 016 0z" clip-rule="evenodd"/></svg>
        <div class="flex-1">
            <p class="text-sm font-semibold text-yellow-800 dark:text-yellow-300">Grades are locked</p>
            <p class="text-xs text-yellow-600 dark:text-yellow-400 mt-0.5">Contact the headmaster to unlock for editing.</p>
        </div>
        @can('unlock_grades')
        <button type="button" id="unlockBtn" class="btn-secondary text-sm text-yellow-700 dark:text-yellow-300 border-yellow-300">Unlock Grades</button>
        @endcan
    </div>
    @endif

    {{-- Grade entry card --}}
    <form method="POST" action="{{ route('admin.grades.store') }}" id="gradeForm">
        @csrf
        <input type="hidden" name="class_id"         value="{{ $class->id }}">
        <input type="hidden" name="subject_id"        value="{{ $subject->id }}">
        <input type="hidden" name="term_id"           value="{{ $term->id }}">
        <input type="hidden" name="academic_year_id"  value="{{ $academicYear->id }}">

        <div class="card p-0 overflow-hidden">

            {{-- Stats strip --}}
            <div class="px-5 py-3 bg-gray-50/80 dark:bg-white/[.025] border-b border-gray-200 dark:border-gray-700/60">
                <div class="flex flex-wrap items-center gap-3">
                    <div class="flex items-center gap-1.5 pr-3 border-r border-gray-200 dark:border-gray-700">
                        <div class="text-center">
                            <div class="text-lg font-bold text-gray-900 dark:text-white leading-tight" id="visibleCount">{{ $students->count() }}</div>
                            <div class="text-[10px] font-medium uppercase tracking-wide text-gray-400">Students</div>
                        </div>
                        <div class="w-px h-7 bg-gray-200 dark:bg-gray-700 mx-1"></div>
                        <div class="text-center">
                            <div class="text-lg font-bold text-emerald-600 dark:text-emerald-400 leading-tight" id="enteredCount">{{ $existingGrades->count() }}</div>
                            <div class="text-[10px] font-medium uppercase tracking-wide text-gray-400">Entered</div>
                        </div>
                    </div>
                    <div class="grade-stat-card"><div class="stat-val text-gray-700 dark:text-gray-200" id="statAvg">{{ $analytics ? number_format($analytics['average'],1) : '—' }}</div><div class="stat-lbl">Avg</div></div>
                    <div class="grade-stat-card"><div class="stat-val text-emerald-600 dark:text-emerald-400" id="statHigh">{{ $analytics ? $analytics['highest'] : '—' }}</div><div class="stat-lbl">High</div></div>
                    <div class="grade-stat-card"><div class="stat-val text-red-500" id="statLow">{{ $analytics ? $analytics['lowest'] : '—' }}</div><div class="stat-lbl">Low</div></div>
                    <div class="grade-stat-card"><div class="stat-val {{ ($analytics['pass_rate'] ?? 0) >= 50 ? 'text-blue-600 dark:text-blue-400' : 'text-orange-500' }}" id="statPass">{{ $analytics ? $analytics['pass_rate'].'%' : '—' }}</div><div class="stat-lbl">Pass</div></div>
                    @if(!$isLocked)
                    <div class="ml-auto flex items-center gap-2">
                        <div class="relative">
                            <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-3.5 h-3.5 text-gray-400 pointer-events-none z-10" id="searchIcon" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                            <input type="text" id="studentSearch" placeholder="Search by name or index…" class="form-input h-9 text-sm w-56 transition-all" style="padding-left:2.25rem;padding-right:2rem;" autocomplete="off" spellcheck="false">
                            <button type="button" id="searchClear" style="display:none" class="absolute right-2.5 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600 dark:hover:text-gray-300 transition-colors p-0.5 rounded-full hover:bg-gray-100 dark:hover:bg-white/10">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>
                        </div>
                        <button type="submit" class="inline-flex items-center gap-1.5 h-9 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-medium transition-colors shadow-sm">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                            Save All
                        </button>
                    </div>
                    @else
                    <div class="ml-auto">
                        <div class="relative">
                            <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-3.5 h-3.5 text-gray-400 pointer-events-none z-10" id="searchIcon" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                            <input type="text" id="studentSearch" placeholder="Search by name or index…" class="form-input h-9 text-sm w-56 transition-all" style="padding-left:2.25rem;padding-right:2rem;" autocomplete="off" spellcheck="false">
                            <button type="button" id="searchClear" style="display:none" class="absolute right-2.5 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600 dark:hover:text-gray-300 transition-colors p-0.5 rounded-full hover:bg-gray-100 dark:hover:bg-white/10">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>
                        </div>
                    </div>
                    @endif
                </div>
            </div>

            {{-- Distribution + unsaved --}}
            <div class="px-5 py-2 border-b border-gray-200 dark:border-gray-700 flex items-center gap-2 flex-wrap bg-white dark:bg-transparent">
                <svg class="w-3.5 h-3.5 text-gray-400 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                <span class="text-gray-400 text-xs font-medium">Distribution</span>
                <div id="distBar" class="flex gap-1 flex-wrap"></div>
                <div id="unsavedBadge" class="ml-auto hidden">
                    <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-amber-600 dark:text-amber-400 bg-amber-50 dark:bg-amber-500/10 border border-amber-200 dark:border-amber-500/25 px-2.5 py-1 rounded-full">
                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span>
                        Unsaved — Ctrl+S
                    </span>
                </div>
            </div>

            {{-- Bulk fill toolbar --}}
            @if(!$isLocked)
            <div class="px-5 py-2.5 border-b border-gray-200 dark:border-gray-700 flex items-center gap-3 flex-wrap bg-blue-50/40 dark:bg-blue-950/20">
                <div class="flex items-center gap-2">
                    <svg class="w-3.5 h-3.5 text-blue-500 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h7"/></svg>
                    <span class="text-blue-700 dark:text-blue-300 text-xs font-semibold">Bulk fill {{ $components ? '' : 'CA score' }}:</span>
                </div>
                <div class="flex items-center gap-2">
                    @if($components)
                    <select id="bulkComponent" class="form-input h-7 text-xs py-0 border-blue-200 dark:border-blue-700/50">
                        @foreach($components as $c)<option value="{{ $c['key'] }}">{{ $c['short'] }} (/{{ rtrim(rtrim(number_format($c['out_of'], 2), '0'), '.') }})</option>@endforeach
                    </select>
                    @endif
                    <input type="number" id="bulkClassScore" min="0" max="{{ $components ? '' : $caWeight }}" step="0.5" placeholder="{{ $components ? 'Mark' : '0 – '.$caWeight }}" class="form-input h-7 w-24 text-center text-xs py-0 border-blue-200 dark:border-blue-700/50 focus:border-blue-400">
                    <button type="button" id="bulkFillBtn" class="inline-flex items-center gap-1 h-7 px-3 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs font-medium transition-colors whitespace-nowrap">Apply to empty</button>
                </div>
                <span class="text-blue-400/70 dark:text-blue-400/50 text-xs hidden sm:block">Only fills blank cells</span>
                <span class="ml-auto text-gray-400 text-xs hidden lg:flex items-center gap-2">
                    <kbd class="kbd-key">Ctrl S</kbd> save
                    <span class="text-gray-300 dark:text-gray-600">·</span>
                    <kbd class="kbd-key">Tab</kbd> / <kbd class="kbd-key">Enter</kbd> next cell
                </span>
            </div>
            @endif

            {{-- Table --}}
            <div class="overflow-x-auto">
                <table class="school-table {{ $components ? 'parts-mode' : '' }}">
                    <thead>
                        <tr>
                            <th class="w-8 text-center">#</th>
                            <th class="w-28">Index No.</th>
                            <th>Student Name</th>
                            @if(!$isLocked)
                            <th class="w-14 text-center" title="Mark absent">
                                <span class="inline-flex items-center gap-1">
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/></svg>
                                    Abs
                                </span>
                            </th>
                            @endif
                            @foreach($components as $c)
                            <th class="w-24 text-center" title="{{ $c['label'] }} — marked out of {{ rtrim(rtrim(number_format($c['out_of'], 2), '0'), '.') }}, worth {{ rtrim(rtrim(number_format($c['weight'], 2), '0'), '.') }} points of the {{ $c['part'] === 'exam' ? 'exam' : 'CA' }}">
                                <span class="block leading-tight">{{ $c['short'] }}</span>
                                <span class="text-[10px] font-normal text-gray-400 dark:text-gray-500">/{{ rtrim(rtrim(number_format($c['out_of'], 2), '0'), '.') }} → {{ rtrim(rtrim(number_format($c['weight'], 2), '0'), '.') }}</span>
                            </th>
                            @endforeach
                            <th class="w-28 text-center">CA <span class="ml-1 text-[10px] font-normal text-gray-400 dark:text-gray-500">/{{ $caWeight }}</span></th>
                            <th class="w-28 text-center">Exam <span class="ml-1 text-[10px] font-normal text-gray-400 dark:text-gray-500">/{{ $examWeight }}</span></th>
                            <th class="w-20 text-center">Total</th>
                            <th class="w-20 text-center">Grade</th>
                            <th class="w-24 text-center">Remark</th>
                            @if(!$isLocked)<th class="w-32">Notes</th>@endif
                            @if(!$isLocked)<th class="w-10 text-center"></th>@endif
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($students as $i => $student)
                        @php
                            $existing   = $existingGrades[$student->id] ?? null;
                            $isAbsent   = $existing?->subject_remark === 'Absent';
                            $total      = $existing && !$isAbsent ? ($existing->class_score + $existing->exam_score) : 0;
                            $rowClass   = $existing && !$isAbsent
                                ? ($total >= $topTierMin ? 'row-pass' : ($total >= $passMark ? 'row-credit' : 'row-fail'))
                                : '';
                            $totalColor = $existing && !$isAbsent
                                ? ($total >= $topTierMin ? 'text-emerald-600 dark:text-emerald-400'
                                    : ($total >= $passMark ? 'text-blue-600 dark:text-blue-400'
                                    : 'text-red-500'))
                                : 'text-gray-400 dark:text-gray-500';
                        @endphp
                        <tr class="grade-row {{ $rowClass }}" data-student="{{ $student->id }}">
                            <td class="text-center text-gray-400 text-xs tabular-nums">{{ $i + 1 }}</td>
                            <td class="font-mono text-xs text-gray-500 dark:text-gray-400 student-index tracking-wide">{{ $student->index_number }}</td>
                            <td class="font-medium text-gray-800 dark:text-gray-200 student-name">{{ $student->full_name }}</td>
                            @if(!$isLocked)
                            <td class="text-center">
                                <input type="checkbox" class="absent-check w-4 h-4 rounded accent-red-500 cursor-pointer"
                                       data-student="{{ $student->id }}"
                                       {{ $isAbsent ? 'checked' : '' }} title="Mark as absent">
                            </td>
                            @endif
                            @foreach($components as $c)
                            @php $cv = $existing?->component_scores[$c['key']] ?? null; @endphp
                            <td class="py-1.5 px-2">
                                @if(!$isLocked)
                                <input type="number" name="grades[{{ $student->id }}][components][{{ $c['key'] }}]"
                                       value="{{ $isAbsent || $cv === null ? '' : rtrim(rtrim(number_format((float) $cv, 2, '.', ''), '0'), '.') }}"
                                       min="0" max="{{ $c['out_of'] }}" step="0.5"
                                       class="score-input form-input comp-input"
                                       data-student="{{ $student->id }}" data-key="{{ $c['key'] }}"
                                       placeholder="—" aria-label="{{ $c['label'] }}"
                                       {{ $isAbsent ? 'disabled' : '' }}>
                                @else
                                <span class="block text-center tabular-nums text-gray-600 dark:text-gray-300">{{ $isAbsent ? 'ABS' : ($cv !== null ? rtrim(rtrim(number_format((float) $cv, 1), '0'), '.') : '—') }}</span>
                                @endif
                            </td>
                            @endforeach
                            <td class="py-1.5 px-2">
                                @if(!$isLocked)
                                <input type="number" name="grades[{{ $student->id }}][class_score]"
                                       value="{{ $isAbsent || $existing?->class_score === null ? '' : (float) $existing->class_score }}"
                                       min="0" max="{{ $caWeight }}" step="0.5"
                                       class="score-input form-input class-score {{ $components ? 'bg-gray-50 dark:bg-white/5' : '' }}"
                                       data-student="{{ $student->id }}" placeholder="—"
                                       @if($components) readonly tabindex="-1" title="Worked out from the parts" @endif
                                       {{ $isAbsent ? 'disabled' : '' }}>
                                @else
                                <span class="block text-center font-semibold tabular-nums {{ $isAbsent ? 'text-gray-400' : 'text-gray-700 dark:text-gray-200' }}">{{ $isAbsent ? 'ABS' : ($existing?->class_score !== null ? number_format($existing->class_score, 1) : '—') }}</span>
                                @endif
                            </td>
                            <td class="py-1.5 px-2">
                                @if(!$isLocked)
                                <input type="number" name="grades[{{ $student->id }}][exam_score]"
                                       value="{{ $isAbsent || $existing?->exam_score === null ? '' : (float) $existing->exam_score }}"
                                       min="0" max="{{ $examWeight }}" step="0.5"
                                       class="score-input form-input exam-score {{ $components ? 'bg-gray-50 dark:bg-white/5' : '' }}"
                                       data-student="{{ $student->id }}" placeholder="—"
                                       @if($components) readonly tabindex="-1" title="Worked out from the parts" @endif
                                       {{ $isAbsent ? 'disabled' : '' }}>
                                @else
                                <span class="block text-center font-semibold tabular-nums {{ $isAbsent ? 'text-gray-400' : 'text-gray-700 dark:text-gray-200' }}">{{ $isAbsent ? 'ABS' : ($existing?->exam_score !== null ? number_format($existing->exam_score, 1) : '—') }}</span>
                                @endif
                            </td>
                            <td class="text-center">
                                <span class="total-display text-base font-bold tabular-nums {{ $totalColor }}"
                                      id="total-{{ $student->id }}" data-val="{{ $existing && !$isAbsent ? $total : 0 }}">
                                    @if($isAbsent)<span class="text-xs font-semibold text-gray-400">ABS</span>
                                    @elseif($existing){{ number_format($total, 1) }}
                                    @else<span class="text-gray-300 dark:text-gray-600">—</span>
                                    @endif
                                </span>
                            </td>
                            <td class="text-center">
                                <span class="grade-display badge {{ $isAbsent ? 'badge-gray' : ($existing && $total >= $passMark ? 'badge-green' : ($existing ? 'badge-red' : 'badge-gray')) }} text-xs font-bold" id="grade-{{ $student->id }}">
                                    {{ $isAbsent ? 'ABS' : ($existing?->grade ?? '—') }}
                                </span>
                            </td>
                            <td class="text-center">
                                <span class="text-xs {{ $isAbsent ? 'text-gray-400 dark:text-gray-500' : ($existing ? 'text-gray-600 dark:text-gray-300' : 'text-gray-300 dark:text-gray-600') }}" id="remark-{{ $student->id }}">
                                    {{ $isAbsent ? 'Absent' : ($existing?->remark ?? '—') }}
                                </span>
                            </td>
                            @if(!$isLocked)
                            <td class="py-1.5 px-2">
                                <input type="text" name="grades[{{ $student->id }}][remark]"
                                       value="{{ $isAbsent ? '' : $existing?->subject_remark }}"
                                       placeholder="Optional…"
                                       class="form-input text-xs w-full notes-input"
                                       data-student="{{ $student->id }}"
                                       {{ $isAbsent ? 'disabled' : '' }}>
                            </td>
                            <td class="text-center">
                                <span id="row-status-{{ $student->id }}" class="inline-flex items-center justify-center w-5 h-5">
                                    @if($existing)<svg class="w-3.5 h-3.5 text-emerald-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>@endif
                                </span>
                            </td>
                            @endif
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Footer --}}
            @if(!$isLocked)
            <div class="px-5 py-4 border-t border-gray-100 dark:border-gray-700/60 bg-gray-50/50 dark:bg-white/[.015] flex flex-wrap items-center justify-between gap-3">
                <p class="text-xs text-gray-400 dark:text-gray-500 flex items-center gap-1.5">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    Grades computed using GES scale (A1–F9)
                </p>
                <div class="flex gap-2 flex-wrap items-center">
                    @can('lock_grades')
                    <button type="button" id="lockBtn"
                            class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl border border-orange-200 dark:border-orange-700/40 bg-orange-50 dark:bg-orange-500/10 text-sm font-medium text-orange-700 dark:text-orange-400 hover:bg-orange-100 dark:hover:bg-orange-500/15 transition-colors">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                        Lock Grades
                    </button>
                    @endcan
                    @if($nextSubject)
                    <button type="button" id="saveNextBtn"
                            class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl border border-emerald-200 dark:border-emerald-700/40 bg-emerald-50 dark:bg-emerald-500/10 text-sm font-medium text-emerald-700 dark:text-emerald-400 hover:bg-emerald-100 dark:hover:bg-emerald-500/15 transition-colors">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 5l7 7-7 7M5 5l7 7-7 7"/></svg>
                        Save &amp; Next: {{ $nextSubject->name }}
                    </button>
                    @endif
                    <button type="submit"
                            class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 active:bg-emerald-800 text-white text-sm font-semibold transition-colors shadow-sm">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                        Save All Grades
                    </button>
                </div>
            </div>
            @endif
        </div>
    </form>
</div>

{{-- Modals --}}
<div x-data="{ open: false }" @open-import.window="open = true" x-show="open" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
    <div class="fixed inset-0 bg-black/50" @click="open = false"></div>
    <div class="relative bg-white dark:bg-gray-800 rounded-xl shadow-xl max-w-lg w-full p-6 z-10">
        <h3 class="text-lg font-semibold mb-1 text-gray-900 dark:text-white">Import Grades from Excel</h3>
        <p class="text-sm text-gray-500 dark:text-gray-400 mb-4">Upload the pre-filled template (.xlsx). Fill in Class Score and Exam Score columns — grades are auto-calculated.</p>
        <div class="mb-4">
            <a href="{{ route('admin.grades.download-template', ['class_id'=>$class->id,'subject_id'=>$subject->id,'term_id'=>$term->id,'academic_year_id'=>$academicYear->id]) }}"
               class="inline-flex items-center gap-1.5 text-xs text-emerald-600 dark:text-emerald-400 hover:underline font-medium">
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                Download pre-filled template
            </a>
        </div>
        <form method="POST" action="{{ route('admin.grades.import') }}" enctype="multipart/form-data" id="importForm">
            @csrf
            <input type="hidden" name="class_id"         value="{{ $class->id }}">
            <input type="hidden" name="subject_id"       value="{{ $subject->id }}">
            <input type="hidden" name="term_id"          value="{{ $term->id }}">
            <input type="hidden" name="academic_year_id" value="{{ $academicYear->id }}">
            <div class="mb-5">
                <label class="form-label">Excel File <span class="text-red-500">*</span></label>
                <input type="file" name="excel_file" accept=".xlsx,.xls" required class="block w-full text-sm text-gray-600 dark:text-gray-300 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-medium file:bg-emerald-50 file:text-emerald-700 dark:file:bg-emerald-500/15 dark:file:text-emerald-400 hover:file:bg-emerald-100 cursor-pointer">
                <p class="text-xs text-gray-400 mt-1">Accepted: .xlsx, .xls — max 10 MB</p>
            </div>
            <div id="importResult" class="hidden mb-4 text-sm rounded-lg p-3"></div>
            <div class="flex gap-3 justify-end">
                <button type="button" @click="open = false" class="btn-secondary">Cancel</button>
                <button type="submit" id="importSubmitBtn" class="btn-primary">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                    Import
                </button>
            </div>
        </form>
    </div>
</div>

<div x-data="{ open: false }" @open-lock.window="open = true" x-show="open" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
    <div class="fixed inset-0 bg-black/50" @click="open = false"></div>
    <div class="relative bg-white dark:bg-gray-800 rounded-xl shadow-xl max-w-md w-full p-6 z-10">
        <h3 class="text-lg font-semibold mb-2">Lock Grades</h3>
        <p class="text-sm text-gray-500 mb-4">This will lock all {{ $students->count() }} grade entries for <strong>{{ $class->name }} — {{ $subject->name }}</strong> in {{ $term->name }}.</p>
        <form method="POST" action="{{ route('admin.grades.lock') }}">
            @csrf
            <input type="hidden" name="class_id"         value="{{ $class->id }}">
            <input type="hidden" name="term_id"          value="{{ $term->id }}">
            <input type="hidden" name="academic_year_id" value="{{ $academicYear->id }}">
            <div class="flex gap-3 justify-end">
                <button type="button" @click="open = false" class="btn-secondary">Cancel</button>
                <button type="submit" class="btn-danger">Lock Grades</button>
            </div>
        </form>
    </div>
</div>

<div x-data="{ open: false }" @open-unlock.window="open = true" x-show="open" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
    <div class="fixed inset-0 bg-black/50" @click="open = false"></div>
    <div class="relative bg-white dark:bg-gray-800 rounded-xl shadow-xl max-w-md w-full p-6 z-10">
        <h3 class="text-lg font-semibold mb-2">Unlock Grades</h3>
        <p class="text-sm text-gray-500 mb-4">Provide a justification for unlocking these grades. This action is audit-logged.</p>
        <form method="POST" action="{{ route('admin.grades.unlock') }}">
            @csrf
            <input type="hidden" name="class_id"         value="{{ $class->id }}">
            <input type="hidden" name="term_id"          value="{{ $term->id }}">
            <input type="hidden" name="academic_year_id" value="{{ $academicYear->id }}">
            <div class="mb-4">
                <label class="form-label">Justification (min 10 characters) <span class="text-red-500">*</span></label>
                <textarea name="justification" rows="3" class="form-input" placeholder="Reason for unlocking…" required minlength="10"></textarea>
            </div>
            <div class="flex gap-3 justify-end">
                <button type="button" @click="open = false" class="btn-secondary">Cancel</button>
                <button type="submit" class="btn-primary">Unlock Grades</button>
            </div>
        </form>
    </div>
</div>

{{-- ── Script ───────────────────────────────────────────────────────────────── --}}
@php
$nextSubjectJson = $nextSubject
    ? json_encode(['id' => $nextSubject->id, 'url' => route('admin.grades.entry', ['class_id'=>$class->id,'subject_id'=>$nextSubject->id,'term_id'=>$term->id,'academic_year_id'=>$academicYear->id])])
    : 'null';
@endphp
<script>
(function () {
// Abort any listeners from a previously loaded grade sheet
window.__gradeEntryAbort?.abort();
window.__gradeEntryAbort = new AbortController();
const signal = window.__gradeEntryAbort.signal;

const CA_MAX       = {{ $caWeight }};
const EXAM_MAX     = {{ $examWeight }};
const PASS_MARK    = {{ $passMark }};
const TOP_TIER_MIN = {{ $topTierMin }};
const IS_LOCKED    = {{ $isLocked ? 'true' : 'false' }};
const AUTOSAVE_URL = "{{ route('admin.grades.autosave') }}";
const CSRF         = "{{ csrf_token() }}";
const META         = { class_id:{{ $class->id }}, subject_id:{{ $subject->id }}, term_id:{{ $term->id }}, academic_year_id:{{ $academicYear->id }} };
const NEXT_SUBJECT = {!! $nextSubjectJson !!};
const STUDENT_COUNT = {{ $students->count() }};
const COMPONENTS   = {!! json_encode(array_map(fn ($c) => ['key' => $c['key'], 'part' => $c['part'], 'out_of' => $c['out_of'], 'weight' => $c['weight']], $components)) !!};

// Component mode: the CA and exam boxes are worked out from the parts.
function recomputeFromComponents(studentId) {
    if (!COMPONENTS.length) return;
    const row = document.querySelector(`tr[data-student="${studentId}"]`);
    if (!row) return;
    let ca = 0, ex = 0, any = false;
    COMPONENTS.forEach(c => {
        const inp = row.querySelector(`.comp-input[data-key="${c.key}"]`);
        if (!inp) return;
        const raw = parseFloat(inp.value);
        inp.classList.toggle('over-limit', raw > c.out_of);
        if (inp.value === '' || isNaN(raw)) return;
        any = true;
        const v = Math.min(c.out_of, Math.max(0, raw)) / c.out_of * c.weight;
        if (c.part === 'exam') ex += v; else ca += v;
    });
    const fmt = n => String(Math.round(n * 100) / 100);
    const ci = row.querySelector('.class-score'), ei = row.querySelector('.exam-score');
    if (ci) ci.value = any ? fmt(ca) : '';
    if (ei) ei.value = any ? fmt(ex) : '';
}
function componentValues(row) {
    const out = {};
    row?.querySelectorAll('.comp-input').forEach(i => { out[i.dataset.key] = i.value; });
    return out;
}

const gradeScale = {!! $gradeScaleJs !!};
function computeGrade(total) {
    // Highest band whose minimum is reached (handles decimals like 79.5).
    return [...gradeScale].sort((a,b) => b.min - a.min).find(s => total >= s.min) || {grade:'F9',remark:'Fail',color:'badge-red'};
}

// Unsaved guard
const dirtyRows = new Set();
let hasUnsaved = false;
function markDirty(id) { dirtyRows.add(String(id)); hasUnsaved = true; document.getElementById('unsavedBadge')?.classList.remove('hidden'); setRowStatus(id,'dirty'); }
function markClean(id) { dirtyRows.delete(String(id)); if(!dirtyRows.size){hasUnsaved=false;document.getElementById('unsavedBadge')?.classList.add('hidden');} }

function confirmLeave(href) {
    _showModal({ title:'Leave page?', text:'You have unsaved grade changes that will be lost.', confirmText:'Leave', cancelText:'Stay', danger:true })
        .then(ok => { if (ok) { hasUnsaved = false; window.location.href = href; } });
}

// Guard all links in the grade sheet
document.querySelectorAll('.grade-entry-root a[href]').forEach(link => {
    const href = link.getAttribute('href');
    if (!href || href === '#' || href.startsWith('javascript:') || link.target === '_blank') return;
    link.dataset.guardAttached = '1';
    link.addEventListener('click', function(e) {
        if (!hasUnsaved) return;
        e.preventDefault(); e.stopImmediatePropagation();
        confirmLeave(href);
    }, { signal });
});

// Guard sidebar/topbar links using capture (with signal for cleanup)
document.addEventListener('click', function(e) {
    if (!hasUnsaved) return;
    const link = e.target.closest('a[href]');
    if (!link || link.dataset.guardAttached) return;
    const href = link.getAttribute('href');
    if (!href || href === '#' || href.startsWith('javascript:') || link.target === '_blank') return;
    e.preventDefault();
    confirmLeave(href);
}, { capture: true, signal });

// In AJAX-embedded mode, "Back" closes the sheet instead of navigating
const backBtn = document.getElementById('gradeBackBtn');
if (backBtn && window.__gradeSheetMode === 'ajax') {
    backBtn.addEventListener('click', function(e) {
        if (hasUnsaved) {
            e.preventDefault();
            confirmLeave(backBtn.getAttribute('href'));
            return;
        }
        e.preventDefault();
        window.dispatchEvent(new CustomEvent('grade-sheet-close'));
        history.back();
    }, { signal });
}

const ENTRY_RELOAD_URL = '{{ route("admin.grades.entry") }}?class_id={{ $class->id }}&subject_id={{ $subject->id }}&term_id={{ $term->id }}&academic_year_id={{ $academicYear->id }}';

document.getElementById('gradeForm')?.addEventListener('submit', async function(e) {
    if (window.__gradeSheetMode === 'ajax' && typeof window.loadGradeSheet === 'function') {
        e.preventDefault();
        hasUnsaved = false; dirtyRows.clear();

        // Show full-page loader
        if (typeof window.showPageLoader === 'function') {
            window.showPageLoader('Saving grades…', '{{ $class->name }} · {{ $subject->name }}');
        }

        const fd = new FormData(this);
        try {
            await fetch(this.action, {
                method:  'POST',
                body:    fd,
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
            });
        } catch {/* autosave covered it */}

        window.loadGradeSheet(ENTRY_RELOAD_URL);
        return;
    }
    hasUnsaved = false; dirtyRows.clear();
});

window.addEventListener('beforeunload', function(e) {
    if (!hasUnsaved) return;
    e.preventDefault();
    e.returnValue = '';
}, { signal });

// Row status icons
const STATUS_ICONS = {
    dirty:  '<svg class="w-3.5 h-3.5 text-amber-400" fill="currentColor" viewBox="0 0 24 24"><circle cx="12" cy="12" r="5"/></svg>',
    saving: '<svg class="w-3.5 h-3.5 text-gray-400 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/></svg>',
    saved:  '<svg class="w-3.5 h-3.5 text-emerald-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>',
    error:  '<svg class="w-3.5 h-3.5 text-red-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>',
};
function setRowStatus(id, status) { const el = document.getElementById(`row-status-${id}`); if (el) el.innerHTML = STATUS_ICONS[status] ?? ''; }

function updateRow(studentId) {
    const row = document.querySelector(`tr[data-student="${studentId}"]`);
    const ci  = row?.querySelector('.class-score');
    const ei  = row?.querySelector('.exam-score');
    const tel = document.getElementById(`total-${studentId}`);
    const gel = document.getElementById(`grade-${studentId}`);
    const rel = document.getElementById(`remark-${studentId}`);
    if (!ci || !ei) return;
    ci.classList.toggle('over-limit', parseFloat(ci.value) > CA_MAX);
    ei.classList.toggle('over-limit', parseFloat(ei.value)  > EXAM_MAX);
    const cs = Math.min(CA_MAX,   Math.max(0, parseFloat(ci.value) || 0));
    const es = Math.min(EXAM_MAX, Math.max(0, parseFloat(ei.value) || 0));
    const t  = cs + es;
    const hv = ci.value !== '' || ei.value !== '';
    const info = computeGrade(t);
    tel.dataset.val = hv ? t : 0; tel.textContent  = hv ? t.toFixed(1) : '—';
    gel.textContent = hv ? info.grade  : '—'; gel.className = `grade-display badge ${hv ? info.color : 'badge-gray'}`;
    rel.textContent = hv ? info.remark : '—';
    row.classList.remove('row-pass','row-credit','row-fail');
    if (hv) { if(t>=TOP_TIER_MIN) row.classList.add('row-pass'); else if(t>=PASS_MARK) row.classList.add('row-credit'); else row.classList.add('row-fail'); }
    updateStats();
}

const DIST_COLORS = {A1:'#059669',B2:'#10b981',B3:'#34d399',C4:'#3b82f6',C5:'#60a5fa',C6:'#93c5fd',D7:'#f59e0b',E8:'#fbbf24',F9:'#ef4444'};
function updateStats() {
    const totals=[]; const dist={}; let absent=0;
    document.querySelectorAll('.grade-row').forEach(row => {
        const cb = row.querySelector('.absent-check');
        if (cb?.checked) { absent++; return; }
        const v = parseFloat(row.querySelector('.total-display')?.dataset.val);
        if (!isNaN(v) && (row.querySelector('.class-score')?.value!=='' || row.querySelector('.exam-score')?.value!=='')) {
            totals.push(v);
            const g = row.querySelector('.grade-display')?.textContent.trim();
            if (g && g!=='—') dist[g] = (dist[g]||0)+1;
        }
    });
    const avg  = totals.length ? (totals.reduce((a,b)=>a+b,0)/totals.length).toFixed(1) : '—';
    const high = totals.length ? Math.max(...totals).toFixed(1) : '—';
    const low  = totals.length ? Math.min(...totals).toFixed(1) : '—';
    const pr   = totals.length ? Math.round(totals.filter(t=>t>=PASS_MARK).length/totals.length*100) : '—';
    document.getElementById('statAvg').textContent  = avg;
    document.getElementById('statHigh').textContent = high;
    document.getElementById('statLow').textContent  = low;
    document.getElementById('statPass').textContent = pr!=='—' ? pr+'%' : '—';
    document.getElementById('enteredCount').textContent = totals.length + absent;
    const bar = document.getElementById('distBar');
    if (bar) {
        const order=['A1','B2','B3','C4','C5','C6','D7','E8','F9'];
        bar.innerHTML = order.filter(g=>dist[g])
            .map(g=>`<span class="dist-pill" style="background:${DIST_COLORS[g]}20;color:${DIST_COLORS[g]};border:1px solid ${DIST_COLORS[g]}40">${g}: ${dist[g]}</span>`)
            .join('') + (absent ? `<span class="dist-pill" style="background:#f3f4f6;color:#6b7280;border:1px solid #d1d5db">ABS: ${absent}</span>` : '')
            || '<span class="text-gray-400 text-xs italic">No grades yet</span>';
    }
}

const autoSaveTimers = {};
async function autoSaveRow(id) {
    if (IS_LOCKED) return;
    clearTimeout(autoSaveTimers[id]);
    autoSaveTimers[id] = setTimeout(async () => {
        setRowStatus(id, 'saving');
        const row = document.querySelector(`tr[data-student="${id}"]`);
        try {
            const res  = await fetch(AUTOSAVE_URL, { method:'POST', headers:{'Content-Type':'application/json','X-CSRF-TOKEN':CSRF,'Accept':'application/json'}, body: JSON.stringify({...META, student_id:id, class_score:row?.querySelector('.class-score')?.value??'', exam_score:row?.querySelector('.exam-score')?.value??'', ...(COMPONENTS.length ? {components: componentValues(row)} : {}), is_absent:row?.querySelector('.absent-check')?.checked?1:0, notes:row?.querySelector('.notes-input')?.value??''}) });
            const json = await res.json();
            setRowStatus(id, json.status==='success' ? 'saved' : 'error');
            if (json.status === 'success') markClean(id);
        } catch { setRowStatus(id, 'error'); }
    }, 800);
}

document.querySelectorAll('.score-input').forEach(inp => {
    inp.addEventListener('input',  () => { recomputeFromComponents(inp.dataset.student); updateRow(inp.dataset.student); markDirty(inp.dataset.student); });
    inp.addEventListener('change', () => { markDirty(inp.dataset.student); autoSaveRow(inp.dataset.student); });
    inp.addEventListener('keydown', function(e) {
        if (e.key==='Enter'||e.key==='Tab') {
            e.preventDefault();
            const all=[...document.querySelectorAll('.score-input:not(:disabled):not([readonly])')];
            const next=all[all.indexOf(this)+1];
            if(next) next.focus();
        }
    });
});
document.querySelectorAll('.notes-input').forEach(inp => { inp.addEventListener('change', ()=>autoSaveRow(inp.dataset.student)); });

document.querySelectorAll('.absent-check').forEach(cb => {
    cb.addEventListener('change', function() {
        const id=this.dataset.student, row=this.closest('tr');
        const ci=row.querySelector('.class-score'), ei=row.querySelector('.exam-score'), ni=row.querySelector('.notes-input');
        const parts=row.querySelectorAll('.comp-input');
        parts.forEach(p => { p.disabled = this.checked; if (this.checked) p.value = ''; });
        if (this.checked) {
            ci.disabled=ei.disabled=true; if(ni) ni.disabled=true; ci.value=ei.value='';
            document.getElementById(`total-${id}`).textContent='ABS'; document.getElementById(`total-${id}`).dataset.val=0;
            document.getElementById(`grade-${id}`).textContent='ABS'; document.getElementById(`grade-${id}`).className='grade-display badge badge-gray';
            document.getElementById(`remark-${id}`).textContent='Absent';
            row.classList.remove('row-pass','row-credit','row-fail');
        } else { ci.disabled=ei.disabled=false; if(ni) ni.disabled=false; updateRow(id); }
        markDirty(id); autoSaveRow(id); updateStats();
    });
});

document.getElementById('bulkFillBtn')?.addEventListener('click', () => {
    const val=document.getElementById('bulkClassScore').value;
    if(val===''||isNaN(parseFloat(val))) return;
    let n=0;
    if (COMPONENTS.length) {
        const key = document.getElementById('bulkComponent')?.value;
        const c = COMPONENTS.find(x => x.key === key);
        if (!c) return;
        document.querySelectorAll(`.comp-input[data-key="${key}"]:not(:disabled)`).forEach(inp => {
            if(inp.value===''){inp.value=Math.min(c.out_of,Math.max(0,parseFloat(val)));recomputeFromComponents(inp.dataset.student);updateRow(inp.dataset.student);markDirty(inp.dataset.student);autoSaveRow(inp.dataset.student);n++;}
        });
    } else
    document.querySelectorAll('.class-score:not(:disabled)').forEach(inp => {
        if(inp.value===''){inp.value=Math.min(CA_MAX,Math.max(0,parseFloat(val)));updateRow(inp.dataset.student);markDirty(inp.dataset.student);n++;}
    });
    if(n){const btn=document.getElementById('bulkFillBtn');btn.textContent=`Applied to ${n} student${n>1?'s':''}`;setTimeout(()=>btn.textContent='Apply to empty',2000);}
});

// Search
const searchInput=document.getElementById('studentSearch');
const searchClear=document.getElementById('searchClear');
const searchIcon =document.getElementById('searchIcon');
searchClear?.addEventListener('click', ()=>{searchInput.value='';searchInput.dispatchEvent(new Event('input'));searchInput.focus();});
searchInput?.addEventListener('input', function() {
    const hasVal=this.value.length>0;
    if(searchClear) searchClear.style.display=hasVal?'':'none';
    if(searchIcon) searchIcon.style.color=hasVal?'#059669':'';
    searchInput.style.borderColor=hasVal?'#34d399':''; searchInput.style.boxShadow=hasVal?'0 0 0 3px rgba(52,211,153,.15)':'';
    const q=this.value.toLowerCase().trim(); let visible=0;
    document.querySelectorAll('.grade-row').forEach(row=>{
        const show=!q||row.querySelector('.student-name')?.textContent.toLowerCase().includes(q)||row.querySelector('.student-index')?.textContent.toLowerCase().includes(q);
        row.style.display=show?'':'none'; if(show) visible++;
    });
    document.getElementById('visibleCount').textContent=q?visible:STUDENT_COUNT;
});

// Ctrl+S
document.addEventListener('keydown', e=>{
    if((e.ctrlKey||e.metaKey)&&e.key==='s'){
        e.preventDefault();
        // Trigger the form's submit event so the AJAX handler above intercepts it
        document.getElementById('gradeForm')?.dispatchEvent(new Event('submit', {bubbles:true,cancelable:true}));
    }
}, { signal });

// Save & Next
document.getElementById('saveNextBtn')?.addEventListener('click', async function() {
    if (!NEXT_SUBJECT) return;
    hasUnsaved = false; dirtyRows.clear();

    if (window.__gradeSheetMode === 'ajax' && typeof window.loadGradeSheet === 'function') {
        // Show full-page overlay before async work begins
        if (typeof window.showPageLoader === 'function') {
            window.showPageLoader(
                'Loading next subject…',
                '{{ $nextSubject ? $nextSubject->name : "" }}'
            );
        }
        // AJAX mode: POST grades via fetch, then load next sheet without page reload
        try {
            const form = document.getElementById('gradeForm');
            const fd   = new FormData(form);
            fd.set('_redirect', NEXT_SUBJECT.url);
            await fetch(form.action, {
                method:  'POST',
                body:    fd,
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
            });
        } catch {/* autosave likely covered it */}
        window.loadGradeSheet(NEXT_SUBJECT.url);
    } else {
        // Standard mode: add redirect input and submit form normally
        const form  = document.getElementById('gradeForm');
        const redir = document.createElement('input');
        redir.type = 'hidden'; redir.name = '_redirect'; redir.value = NEXT_SUBJECT.url;
        form.appendChild(redir);
        form.submit();
    }
});

// Modal triggers
document.getElementById('importBtn')?.addEventListener('click',  ()=>window.dispatchEvent(new CustomEvent('open-import')));
document.getElementById('lockBtn')?.addEventListener('click',    ()=>window.dispatchEvent(new CustomEvent('open-lock')));
document.getElementById('unlockBtn')?.addEventListener('click',  ()=>window.dispatchEvent(new CustomEvent('open-unlock')));

// Import AJAX
document.getElementById('importForm')?.addEventListener('submit', async function(e) {
    e.preventDefault();
    const btn=document.getElementById('importSubmitBtn'), result=document.getElementById('importResult');
    btn.disabled=true; btn.textContent='Importing…'; result.className='hidden mb-4 text-sm rounded-lg p-3';
    try {
        const res=await fetch(this.action,{method:'POST',body:new FormData(this)});
        const json=await res.json();
        if(json.status==='success'){
            result.className='mb-4 text-sm rounded-lg p-3 bg-emerald-50 dark:bg-emerald-500/10 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-500/20';
            result.innerHTML='<strong>'+(json.data?.saved??0)+' row(s) imported.</strong>';
            // Reload the grade sheet (respects AJAX mode)
            setTimeout(()=>window.dispatchEvent(new CustomEvent('grade-entry-reload', {detail:{url:window.location.href}})), 1800);
        } else {
            result.className='mb-4 text-sm rounded-lg p-3 bg-red-50 dark:bg-red-500/10 text-red-700 dark:text-red-300 border border-red-200 dark:border-red-500/20';
            result.textContent=json.message??'Import failed.';
        }
    } catch { result.className='mb-4 text-sm rounded-lg p-3 bg-red-50 text-red-700 border border-red-200'; result.textContent='Network error — please try again.'; }
    btn.disabled=false; btn.innerHTML='<svg class="w-4 h-4 inline mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>Import';
});

updateStats();
})(); // end IIFE
</script>
