@extends('layouts.app')
@section('page_title', 'Results by Subject')

@section('breadcrumb')
    <a href="{{ route('admin.dashboard') }}" class="hover:text-emerald-600">Dashboard</a>
    <span class="mx-2 text-gray-400">/</span>
    <span class="text-gray-700 dark:text-gray-300">Subject Results</span>
@endsection

@section('content')
@php
    $scopeCoordinatorIds ??= null;

    $deptSubjectsMap = $departments->mapWithKeys(fn($d) => [
        $d->id => $d->subjects->map(fn($s) => ['id' => $s->id, 'name' => $s->name])->values()
    ]);

    // Subject coordinators only see their assigned subjects
    $allSubjects = $departments->flatMap(fn($d) => $d->subjects)
        ->when($scopeCoordinatorIds !== null, fn($c) => $c->whereIn('id', $scopeCoordinatorIds))
        ->map(fn($s) => ['id' => $s->id, 'name' => $s->name])->values();

    // Also narrow deptSubjectsMap for coordinators
    if ($scopeCoordinatorIds !== null) {
        $deptSubjectsMap = $deptSubjectsMap->map(
            fn($subjects) => $subjects->filter(fn($s) => in_array($s['id'], $scopeCoordinatorIds))->values()
        );
    }

    $gradeColors = ['A1'=>'emerald','B2'=>'emerald','B3'=>'teal','C4'=>'cyan','C5'=>'blue','C6'=>'blue','D7'=>'amber','E8'=>'orange','F9'=>'red'];
@endphp

<div class="space-y-6">

    {{-- Header --}}
    <div>
        <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Results by Subject</h1>
        <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">View ranked student scores for a specific subject, class, and term.</p>
    </div>

    @include('admin.grades.partials.scope-notice')

    {{-- Filter Form --}}
    <div class="card">
        <form method="GET" action="{{ route('admin.grades.subject-results') }}"
              x-data="subjectFilter()" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">

            <div class="sm:col-span-1">
                <label class="form-label">Department</label>
                @if(!empty($scopeDeptId))
                    <div class="form-input bg-emerald-50 dark:bg-emerald-500/10 border-emerald-300 dark:border-emerald-500/40 text-emerald-800 dark:text-emerald-300 font-medium flex items-center gap-2 cursor-default">
                        <svg class="w-4 h-4 opacity-60 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                        {{ $departments->first()?->name ?? 'Your Department' }}
                    </div>
                    <input type="hidden" name="department_id" value="{{ $scopeDeptId }}">
                @else
                    <select x-model="dept" name="department_id" class="form-input w-full">
                        <option value="">All Departments</option>
                        @foreach($departments as $d)
                        <option value="{{ $d->id }}" {{ request('department_id') == $d->id ? 'selected' : '' }}>{{ $d->name }}</option>
                        @endforeach
                    </select>
                @endif

                <label class="form-label mt-3">Subject <span class="text-red-500">*</span></label>
                <select name="subject_id" required class="form-input w-full">
                    <option value="">— Select Subject —</option>
                    <template x-for="s in filteredSubjects" :key="s.id">
                        <option :value="s.id" :selected="s.id == {{ (int) request('subject_id', 0) }}" x-text="s.name"></option>
                    </template>
                </select>
                @if($scopeCoordinatorIds !== null)
                <p class="mt-1 text-[11px] text-emerald-600 dark:text-emerald-400 flex items-center gap-1">
                    <svg class="w-3 h-3 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                    Filtered to your {{ count($scopeCoordinatorIds) }} coordinated subject{{ count($scopeCoordinatorIds) === 1 ? '' : 's' }}
                </p>
                @endif
            </div>

            <div>
                <label class="form-label">Class <span class="text-red-500">*</span></label>
                @if(!empty($scopeClassId))
                    <div class="form-input bg-emerald-50 dark:bg-emerald-500/10 border-emerald-300 dark:border-emerald-500/40 text-emerald-800 dark:text-emerald-300 font-medium flex items-center gap-2 cursor-default">
                        <svg class="w-4 h-4 opacity-60 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                        {{ $classes->first()?->name ?? 'Your Class' }}
                    </div>
                    <input type="hidden" name="class_id" value="{{ $scopeClassId }}">
                @else
                    <select name="class_id" required class="form-input w-full">
                        <option value="">— Select Class —</option>
                        @foreach($bands as $band)
                        <optgroup label="{{ $band['label'] }}">
                            @foreach($classesByBand[$band['key']] ?? [] as $cls)
                            <option value="{{ $cls->id }}" {{ request('class_id') == $cls->id ? 'selected' : '' }}>{{ $cls->name }}</option>
                            @endforeach
                        </optgroup>
                        @endforeach
                    </select>
                @endif
            </div>

            <div>
                <label class="form-label">Term <span class="text-red-500">*</span></label>
                <select name="term_id" required class="form-input w-full">
                    <option value="">— Select Term —</option>
                    @foreach($terms as $term)
                    <option value="{{ $term->id }}" {{ request('term_id') == $term->id ? 'selected' : '' }}>
                        {{ $term->name }} — {{ $term->academicYear->name ?? '' }}
                    </option>
                    @endforeach
                </select>

                <label class="form-label mt-3">Academic Year <span class="text-red-500">*</span></label>
                <select name="academic_year_id" required class="form-input w-full">
                    <option value="">— Select Year —</option>
                    @foreach($years as $year)
                    <option value="{{ $year->id }}" {{ request('academic_year_id') == $year->id ? 'selected' : '' }}>{{ $year->name }}</option>
                    @endforeach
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

    @if($grades !== null)

        @if($grades->isEmpty())
        <div class="card text-center py-12">
            <svg class="w-12 h-12 text-gray-300 dark:text-gray-600 mx-auto mb-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
            </svg>
            <p class="text-gray-500 dark:text-gray-400 font-medium">No results found</p>
            <p class="text-sm text-gray-400 dark:text-gray-500 mt-1">No grades have been entered for this selection.</p>
        </div>
        @else

        {{-- Analytics Cards --}}
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-4">
            <div class="card text-center py-4">
                <p class="text-2xl font-bold text-gray-900 dark:text-white">{{ $analytics['count'] }}</p>
                <p class="text-xs text-gray-400 mt-0.5">Students</p>
            </div>
            <div class="card text-center py-4">
                <p class="text-2xl font-bold text-blue-600 dark:text-blue-400">{{ $analytics['average'] }}</p>
                <p class="text-xs text-gray-400 mt-0.5">Average</p>
            </div>
            <div class="card text-center py-4">
                <p class="text-2xl font-bold text-emerald-600 dark:text-emerald-400">{{ $analytics['highest'] }}</p>
                <p class="text-xs text-gray-400 mt-0.5">Highest</p>
            </div>
            <div class="card text-center py-4">
                <p class="text-2xl font-bold text-red-500 dark:text-red-400">{{ $analytics['lowest'] }}</p>
                <p class="text-xs text-gray-400 mt-0.5">Lowest</p>
            </div>
            <div class="card text-center py-4">
                @php $pr = $analytics['pass_rate']; $prColor = $pr >= 75 ? 'emerald' : ($pr >= $passMark ? 'amber' : 'red'); @endphp
                <p class="text-2xl font-bold text-{{ $prColor }}-600 dark:text-{{ $prColor }}-400">{{ $pr }}%</p>
                <p class="text-xs text-gray-400 mt-0.5">Pass Rate</p>
            </div>
        </div>

        {{-- Grade Distribution --}}
        @if(!empty($analytics['grade_dist']))
        <div class="card">
            <p class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide mb-3">Grade Distribution</p>
            <div class="flex flex-wrap gap-2">
                @foreach($analytics['grade_dist'] as $grade => $cnt)
                @php $gc = $gradeColors[$grade] ?? 'gray'; @endphp
                <div class="flex flex-col items-center min-w-[48px]">
                    <span class="text-xs font-bold px-2 py-1 rounded-lg bg-{{ $gc }}-100 dark:bg-{{ $gc }}-500/20 text-{{ $gc }}-700 dark:text-{{ $gc }}-300">
                        {{ $grade }}
                    </span>
                    <span class="text-xs text-gray-500 dark:text-gray-400 mt-1">{{ $cnt }}</span>
                </div>
                @endforeach
            </div>
        </div>
        @endif

        {{-- Context + Print --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="text-lg font-bold text-gray-900 dark:text-white">{{ $subject->name }}</h2>
                <p class="text-sm text-gray-500 dark:text-gray-400">
                    {{ $class->name }} · {{ $term->name }} · {{ $academicYear->name }}
                    @if($subject->department)
                    · <span class="text-primary-600 dark:text-primary-400">{{ $subject->department->name }}</span>
                    @endif
                </p>
            </div>
            <button onclick="window.print()" class="btn-secondary text-sm inline-flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                Print
            </button>
        </div>

        {{-- Results Table --}}
        <div class="card p-0 overflow-hidden">
            <table class="school-table">
                <thead>
                    <tr>
                        <th class="text-center w-12">Rank</th>
                        <th>Student</th>
                        <th class="text-center">Class Score<br><span class="text-[10px] font-normal text-gray-400 dark:text-gray-500">/30</span></th>
                        <th class="text-center">Exam Score<br><span class="text-[10px] font-normal text-gray-400 dark:text-gray-500">/70</span></th>
                        <th class="text-center">Total<br><span class="text-[10px] font-normal text-gray-400 dark:text-gray-500">/100</span></th>
                        <th class="text-center">Grade</th>
                        <th class="text-center">Remarks</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($grades as $g)
                    @php
                        $pct = $g->total_score;
                        $rc  = $pct >= 80 ? 'emerald' : ($pct >= 65 ? 'blue' : ($pct >= $passMark ? 'amber' : 'red'));
                        $gc  = $gradeColors[$g->grade ?? ''] ?? 'gray';
                    @endphp
                    <tr>
                        <td class="text-center">
                            @if($loop->index === 0)
                                <span class="inline-flex items-center justify-center w-7 h-7 rounded-full bg-amber-100 dark:bg-amber-500/20 text-amber-700 dark:text-amber-300 font-bold text-xs">1</span>
                            @elseif($loop->index === 1)
                                <span class="inline-flex items-center justify-center w-7 h-7 rounded-full bg-gray-100 dark:bg-white/10 text-gray-600 dark:text-gray-400 font-bold text-xs">2</span>
                            @elseif($loop->index === 2)
                                <span class="inline-flex items-center justify-center w-7 h-7 rounded-full bg-orange-100 dark:bg-orange-500/20 text-orange-700 dark:text-orange-300 font-bold text-xs">3</span>
                            @else
                                <span class="text-sm text-gray-400">{{ $g->rank }}</span>
                            @endif
                        </td>
                        <td>
                            <div class="flex items-center gap-2">
                                <div class="w-7 h-7 rounded-full bg-primary-100 dark:bg-primary-500/20 flex items-center justify-center text-xs font-bold text-primary-600 dark:text-primary-400 flex-shrink-0">
                                    {{ strtoupper(substr($g->student->full_name ?? 'S', 0, 1)) }}
                                </div>
                                <div>
                                    <p class="text-sm font-medium text-gray-900 dark:text-white">{{ $g->student->full_name ?? 'Unknown' }}</p>
                                    <p class="text-[10px] text-gray-400">{{ $g->student->student_number ?? '' }}</p>
                                </div>
                            </div>
                        </td>
                        <td class="text-center text-sm font-medium text-gray-700 dark:text-gray-300">
                            {{ number_format($g->class_score ?? 0, 1) }}
                        </td>
                        <td class="text-center text-sm font-medium text-gray-700 dark:text-gray-300">
                            {{ number_format($g->exam_score ?? 0, 1) }}
                        </td>
                        <td class="text-center">
                            <span class="text-sm font-bold text-{{ $rc }}-600 dark:text-{{ $rc }}-400">
                                {{ number_format($g->total_score, 1) }}
                            </span>
                            <div class="w-16 h-1.5 bg-gray-100 dark:bg-white/10 rounded-full mx-auto mt-1 overflow-hidden">
                                <div class="h-full bg-{{ $rc }}-500 rounded-full" style="width:{{ min(100, $g->total_score) }}%"></div>
                            </div>
                        </td>
                        <td class="text-center">
                            <span class="inline-flex items-center justify-center w-10 h-6 rounded-lg text-xs font-bold bg-{{ $gc }}-100 dark:bg-{{ $gc }}-500/20 text-{{ $gc }}-700 dark:text-{{ $gc }}-300">
                                {{ $g->grade ?? '—' }}
                            </span>
                        </td>
                        <td class="text-center text-xs text-gray-500 dark:text-gray-400">{{ $g->remarks ?? '—' }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @endif
    @endif

</div>

<script>
function subjectFilter() {
    const deptSubjects = @json($deptSubjectsMap);
    const allSubjects  = @json($allSubjects);
    return {
        dept: '{{ request('department_id') }}',
        get filteredSubjects() {
            return this.dept ? (deptSubjects[this.dept] || []) : allSubjects;
        },
    };
}
</script>
@endsection
