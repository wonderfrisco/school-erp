@extends('layouts.app')
@section('page_title', 'Results by Department')

@section('breadcrumb')
    <a href="{{ route('admin.dashboard') }}" class="hover:text-emerald-600">Dashboard</a>
    <span class="mx-2 text-gray-400">/</span>
    <span class="text-gray-700 dark:text-gray-300">Department Results</span>
@endsection

@section('content')
<div class="space-y-6">

    {{-- Header --}}
    <div>
        <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Results by Department</h1>
        <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">Department-wide performance overview: per-subject averages, class summaries, and top performers.</p>
    </div>

    @include('admin.grades.partials.scope-notice')

    {{-- Filter Form --}}
    <div class="card"
         x-data="{
             yearId: {{ request('academic_year_id') ? (int) request('academic_year_id') : 'null' }},
             termId: {{ request('term_id') ? (int) request('term_id') : 'null' }},
             allTerms: @js($terms->map(fn($t) => ['id' => $t->id, 'name' => $t->name, 'year_id' => $t->academic_year_id])),
             get filteredTerms() {
                 return this.yearId ? this.allTerms.filter(t => t.year_id === this.yearId) : [];
             }
         }"
         x-init="$watch('yearId', () => { termId = null })">
        <form method="GET" action="{{ route('admin.grades.department-results') }}"
              class="grid grid-cols-1 sm:grid-cols-4 gap-4">
            <div>
                <label class="form-label">Department <span class="text-red-500">*</span></label>
                @if(!empty($scopeDeptId))
                    <div class="form-input bg-emerald-50 dark:bg-emerald-500/10 border-emerald-300 dark:border-emerald-500/40 text-emerald-800 dark:text-emerald-300 font-medium flex items-center gap-2 cursor-default">
                        <svg class="w-4 h-4 opacity-60 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                        {{ $departments->first()?->name ?? 'Your Department' }}
                    </div>
                    <input type="hidden" name="department_id" value="{{ $scopeDeptId }}">
                @else
                    <select name="department_id" required class="form-input w-full">
                        <option value="">— Select Department —</option>
                        @foreach($departments as $dept)
                        <option value="{{ $dept->id }}" {{ request('department_id') == $dept->id ? 'selected' : '' }}>{{ $dept->name }}</option>
                        @endforeach
                    </select>
                @endif
            </div>
            <div>
                <label class="form-label">Academic Year <span class="text-red-500">*</span></label>
                <select name="academic_year_id" required class="form-input w-full"
                        x-model.number="yearId">
                    <option value="">— Select Year —</option>
                    @foreach($years as $year)
                    <option value="{{ $year->id }}">{{ $year->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="form-label">Term <span class="text-red-500">*</span></label>
                <select name="term_id" required class="form-input w-full"
                        x-model.number="termId"
                        :disabled="!yearId">
                    <option value="">— Select Term —</option>
                    <template x-for="t in filteredTerms" :key="t.id">
                        <option :value="t.id" :selected="t.id === termId" x-text="t.name"></option>
                    </template>
                </select>
            </div>
            <div class="flex items-end">
                <button type="submit" class="btn-primary w-full">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    View Results
                </button>
            </div>
        </form>
    </div>

    @if($department !== null)
    {{-- Department Info Banner --}}
    <div class="card bg-primary-50 dark:bg-primary-500/10 border border-primary-200 dark:border-primary-500/20">
        <div class="flex items-center justify-between flex-wrap gap-3">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-primary-100 dark:bg-primary-500/20 flex items-center justify-center flex-shrink-0">
                    <svg class="w-5 h-5 text-primary-600 dark:text-primary-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                    </svg>
                </div>
                <div>
                    <h2 class="text-base font-bold text-gray-900 dark:text-white">{{ $department->name }}</h2>
                    <p class="text-xs text-gray-500 dark:text-gray-400">
                        {{ $term->name }} · {{ $academicYear->name }}
                        @if($department->hod)
                        · HOD: <span class="font-medium">{{ $department->hod->name }}</span>
                        @endif
                        · {{ $department->subjects->count() }} subject(s)
                    </p>
                </div>
            </div>
            <button onclick="window.print()" class="btn-secondary text-sm inline-flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                Print
            </button>
        </div>
    </div>

    @if($subjectRows->isEmpty() && $classSummary->isEmpty())
    <div class="card text-center py-12">
        <svg class="w-12 h-12 text-gray-300 dark:text-gray-600 mx-auto mb-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
        </svg>
        <p class="text-gray-500 dark:text-gray-400 font-medium">No results found</p>
        <p class="text-sm text-gray-400 dark:text-gray-500 mt-1">No grades have been entered for this department in the selected period.</p>
    </div>
    @else

    {{-- Two-column layout for Subject Summary + Class Summary --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

        {{-- Subject Performance --}}
        <div>
            <h3 class="text-sm font-bold text-gray-700 dark:text-gray-300 uppercase tracking-wide mb-3">Subject Performance</h3>
            <div class="card p-0 overflow-hidden">
                <table class="school-table">
                    <thead>
                        <tr>
                            <th>Subject</th>
                            <th>Class</th>
                            <th class="text-center">Students</th>
                            <th class="text-center">Avg</th>
                            <th class="text-center">Pass%</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($subjectRows->sortBy(fn($r) => $r->subject->name ?? '') as $row)
                        @php
                            $passRate = $row->students > 0 ? round($row->passed / $row->students * 100) : 0;
                            $avgColor = $row->average >= 65 ? 'emerald' : ($row->average >= $passMark ? 'amber' : 'red');
                            $prColor  = $passRate >= 75 ? 'emerald' : ($passRate >= $passMark ? 'amber' : 'red');
                        @endphp
                        <tr>
                            <td>
                                <p class="text-sm font-medium text-gray-900 dark:text-white">{{ $row->subject->name ?? '—' }}</p>
                                <p class="text-[10px] text-gray-400">{{ $row->subject->code ?? '' }}</p>
                            </td>
                            <td class="text-sm text-gray-600 dark:text-gray-400">{{ $row->class->name ?? '—' }}</td>
                            <td class="text-center text-sm text-gray-600 dark:text-gray-400">{{ $row->students }}</td>
                            <td class="text-center">
                                <span class="text-sm font-bold text-{{ $avgColor }}-600 dark:text-{{ $avgColor }}-400">
                                    {{ number_format($row->average, 1) }}
                                </span>
                            </td>
                            <td class="text-center">
                                <span class="text-xs font-semibold text-{{ $prColor }}-600 dark:text-{{ $prColor }}-400">
                                    {{ $passRate }}%
                                </span>
                                <div class="w-12 h-1 bg-gray-100 dark:bg-white/10 rounded-full mx-auto mt-0.5 overflow-hidden">
                                    <div class="h-full bg-{{ $prColor }}-500 rounded-full" style="width:{{ $passRate }}%"></div>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="5" class="text-center py-6 text-gray-400 text-sm">No subject data</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Class Performance --}}
        <div>
            <h3 class="text-sm font-bold text-gray-700 dark:text-gray-300 uppercase tracking-wide mb-3">Performance by Class</h3>
            <div class="card p-0 overflow-hidden">
                <table class="school-table">
                    <thead>
                        <tr>
                            <th>Class</th>
                            <th class="text-center">Students</th>
                            <th class="text-center">Avg Score</th>
                            <th class="text-center">Entries</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($classSummary as $i => $row)
                        @php
                            $avgColor = $row->average >= 65 ? 'emerald' : ($row->average >= $passMark ? 'amber' : 'red');
                        @endphp
                        <tr>
                            <td>
                                <div class="flex items-center gap-2">
                                    @if($i === 0)
                                    <span class="inline-flex items-center justify-center w-5 h-5 rounded-full bg-amber-100 dark:bg-amber-500/20 text-amber-700 dark:text-amber-300 text-[10px] font-bold flex-shrink-0">1</span>
                                    @elseif($i === 1)
                                    <span class="inline-flex items-center justify-center w-5 h-5 rounded-full bg-gray-100 dark:bg-white/10 text-gray-500 text-[10px] font-bold flex-shrink-0">2</span>
                                    @elseif($i === 2)
                                    <span class="inline-flex items-center justify-center w-5 h-5 rounded-full bg-orange-100 dark:bg-orange-500/20 text-orange-700 dark:text-orange-300 text-[10px] font-bold flex-shrink-0">3</span>
                                    @else
                                    <span class="w-5 h-5 flex-shrink-0 text-center text-xs text-gray-400">{{ $i + 1 }}</span>
                                    @endif
                                    <span class="text-sm font-medium text-gray-900 dark:text-white">{{ $row->class->name ?? '—' }}</span>
                                </div>
                            </td>
                            <td class="text-center text-sm text-gray-600 dark:text-gray-400">{{ $row->students }}</td>
                            <td class="text-center">
                                <span class="text-sm font-bold text-{{ $avgColor }}-600 dark:text-{{ $avgColor }}-400">
                                    {{ number_format($row->average, 1) }}
                                </span>
                                <div class="w-16 h-1 bg-gray-100 dark:bg-white/10 rounded-full mx-auto mt-0.5 overflow-hidden">
                                    <div class="h-full bg-{{ $avgColor }}-500 rounded-full" style="width:{{ min(100, $row->average) }}%"></div>
                                </div>
                            </td>
                            <td class="text-center text-xs text-gray-400">{{ $row->entries }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="4" class="text-center py-6 text-gray-400 text-sm">No class data</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Top Performers --}}
    @if($topStudents && $topStudents->isNotEmpty())
    <div>
        <h3 class="text-sm font-bold text-gray-700 dark:text-gray-300 uppercase tracking-wide mb-3">Top Performers in {{ $department->name }}</h3>
        <div class="card p-0 overflow-hidden">
            <table class="school-table">
                <thead>
                    <tr>
                        <th class="text-center w-12">Rank</th>
                        <th>Student</th>
                        <th>Class</th>
                        <th class="text-center">Subjects Taken</th>
                        <th class="text-center">Dept. Average</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($topStudents as $i => $ts)
                    @php
                        $avgColor = $ts->average >= 65 ? 'emerald' : ($ts->average >= $passMark ? 'amber' : 'red');
                    @endphp
                    <tr>
                        <td class="text-center">
                            @if($i === 0)
                                <span class="inline-flex items-center justify-center w-7 h-7 rounded-full bg-amber-100 dark:bg-amber-500/20 text-amber-700 dark:text-amber-300 font-bold text-xs">1</span>
                            @elseif($i === 1)
                                <span class="inline-flex items-center justify-center w-7 h-7 rounded-full bg-gray-100 dark:bg-white/10 text-gray-600 dark:text-gray-400 font-bold text-xs">2</span>
                            @elseif($i === 2)
                                <span class="inline-flex items-center justify-center w-7 h-7 rounded-full bg-orange-100 dark:bg-orange-500/20 text-orange-700 dark:text-orange-300 font-bold text-xs">3</span>
                            @else
                                <span class="text-sm text-gray-400">{{ $i + 1 }}</span>
                            @endif
                        </td>
                        <td>
                            <div class="flex items-center gap-2">
                                <div class="w-7 h-7 rounded-full bg-primary-100 dark:bg-primary-500/20 flex items-center justify-center text-xs font-bold text-primary-600 dark:text-primary-400 flex-shrink-0">
                                    {{ strtoupper(substr($ts->student->full_name ?? 'S', 0, 1)) }}
                                </div>
                                <div>
                                    <p class="text-sm font-medium text-gray-900 dark:text-white">{{ $ts->student->full_name ?? 'Unknown' }}</p>
                                    <p class="text-[10px] text-gray-400">{{ $ts->student->student_number ?? '' }}</p>
                                </div>
                            </div>
                        </td>
                        <td class="text-sm text-gray-600 dark:text-gray-400">{{ $ts->student->class->name ?? '—' }}</td>
                        <td class="text-center text-sm text-gray-600 dark:text-gray-400">{{ $ts->subjects_taken }}</td>
                        <td class="text-center">
                            <span class="text-sm font-bold text-{{ $avgColor }}-600 dark:text-{{ $avgColor }}-400">
                                {{ number_format($ts->average, 1) }}
                            </span>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @endif

    @endif
    @endif

</div>
@endsection
