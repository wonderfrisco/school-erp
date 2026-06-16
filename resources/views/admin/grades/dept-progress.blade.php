@extends('layouts.app')
@section('page_title', 'Department Progress')

@section('breadcrumb')
    <a href="{{ route('admin.dashboard') }}" class="hover:text-primary-600">Dashboard</a>
    <span class="mx-2 text-gray-400">/</span>
    <span class="text-gray-700 dark:text-gray-300">Department Progress</span>
@endsection

@section('content')
<div class="space-y-5">

    {{-- Header --}}
    <div>
        <h1 class="text-xl font-bold text-gray-900 dark:text-white">Department Progress</h1>
        <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">
            Department-wide analytics — subject ranking, class ranking and term-over-term trends.
        </p>
    </div>

    @include('admin.grades.partials.scope-notice')

    {{-- Filters --}}
    <div class="card">
        <form method="GET" class="flex flex-wrap gap-3 items-end">
            @if(!$scopeDeptId)
            <div class="flex-1 min-w-40">
                <label class="form-label">Department</label>
                <select name="department_id" class="form-input w-full"
                        onchange="this.form.submit()">
                    <option value="">— Select department —</option>
                    @foreach($departments as $d)
                    <option value="{{ $d->id }}" {{ $deptId == $d->id ? 'selected' : '' }}>{{ $d->name }}</option>
                    @endforeach
                </select>
            </div>
            @else
            <input type="hidden" name="department_id" value="{{ $scopeDeptId }}">
            @endif

            <div class="flex-1 min-w-40">
                <label class="form-label">Academic Year</label>
                <select name="year_id" class="form-input w-full" onchange="this.form.submit()">
                    <option value="">— Select year —</option>
                    @foreach($years as $y)
                    <option value="{{ $y->id }}" {{ $yearId == $y->id ? 'selected' : '' }}>{{ $y->name }}</option>
                    @endforeach
                </select>
            </div>
        </form>
    </div>

    @if(!$department)
    <div class="card text-center py-12">
        <p class="text-gray-400 dark:text-gray-500 text-sm">Select a department to view progress.</p>
    </div>
    @else

    {{-- Dept + year context --}}
    <div class="flex items-center gap-3">
        <h2 class="text-base font-bold text-gray-900 dark:text-white">{{ $department->name }}</h2>
        @if($selectedYear)
        <span class="text-sm text-gray-500 dark:text-gray-400">— {{ $selectedYear->name }}</span>
        @endif
    </div>

    @if($overallStats)
    {{-- ── Overall stats ── --}}
    @php
        $avgC = ($overallStats['avg'] ?? 0) >= 65 ? 'emerald' : (($overallStats['avg'] ?? 0) >= $passMark ? 'amber' : 'red');
        $prC  = ($overallStats['pass_rate'] ?? 0) >= 75 ? 'emerald' : (($overallStats['pass_rate'] ?? 0) >= $passMark ? 'amber' : 'red');
    @endphp
    <div class="grid grid-cols-2 sm:grid-cols-5 gap-3">
        <div class="card text-center py-4 sm:col-span-1">
            <p class="text-2xl font-extrabold text-{{ $avgC }}-600 dark:text-{{ $avgC }}-400">
                {{ $overallStats['avg'] ?? '—' }}
            </p>
            <p class="text-xs text-gray-500 mt-0.5">Dept Average</p>
        </div>
        <div class="card text-center py-4">
            <p class="text-2xl font-extrabold text-{{ $prC }}-600 dark:text-{{ $prC }}-400">
                {{ $overallStats['pass_rate'] ?? '—' }}%
            </p>
            <p class="text-xs text-gray-500 mt-0.5">Pass Rate</p>
        </div>
        <div class="card text-center py-4">
            <p class="text-2xl font-extrabold text-gray-900 dark:text-white">{{ number_format($overallStats['entries']) }}</p>
            <p class="text-xs text-gray-500 mt-0.5">Grade Entries</p>
        </div>
        <div class="card text-center py-4">
            <p class="text-2xl font-extrabold text-blue-600 dark:text-blue-400">{{ $overallStats['subjects'] }}</p>
            <p class="text-xs text-gray-500 mt-0.5">Subjects</p>
        </div>
        <div class="card text-center py-4">
            <p class="text-2xl font-extrabold text-violet-600 dark:text-violet-400">{{ $overallStats['classes'] }}</p>
            <p class="text-xs text-gray-500 mt-0.5">Classes</p>
        </div>
    </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">

        {{-- ── Subject Ranking ── --}}
        @if($subjectRanking && $subjectRanking->isNotEmpty())
        <div class="card">
            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-4">Subject Ranking (Active Term)</p>
            <div class="space-y-3">
                @foreach($subjectRanking as $i => $row)
                @php
                    $rColor = $row->average >= 65 ? 'emerald' : ($row->average >= $passMark ? 'amber' : 'red');
                    $pRate  = $row->students > 0 ? round($row->pass_rate, 1) : 0;
                @endphp
                <div class="flex items-center gap-3">
                    <span class="text-xs font-bold text-gray-400 w-5 flex-shrink-0 text-center">{{ $i + 1 }}</span>
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center justify-between mb-1">
                            <span class="text-sm font-medium text-gray-800 dark:text-gray-200 truncate">{{ $row->subject?->name ?? '—' }}</span>
                            <span class="text-xs font-bold text-{{ $rColor }}-600 dark:text-{{ $rColor }}-400 ml-2 flex-shrink-0">
                                {{ $row->average }} avg
                            </span>
                        </div>
                        <div class="h-2 bg-gray-100 dark:bg-gray-700 rounded-full overflow-hidden">
                            <div class="h-full rounded-full bg-{{ $rColor }}-500 transition-all"
                                 style="width: {{ min(100, $row->average) }}%"></div>
                        </div>
                        <div class="flex items-center gap-3 mt-0.5">
                            <span class="text-[10px] text-gray-400">{{ $pRate }}% pass</span>
                            <span class="text-[10px] text-gray-400">{{ $row->highest }}/{{ $row->lowest }} range</span>
                            <span class="text-[10px] text-gray-400">{{ $row->students }} students</span>
                        </div>
                    </div>
                </div>
                @endforeach
            </div>
        </div>
        @endif

        {{-- ── Class Ranking ── --}}
        @if($classRanking && $classRanking->isNotEmpty())
        <div class="card">
            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-4">Class Ranking in Department (Active Term)</p>
            <div class="space-y-3">
                @foreach($classRanking as $i => $row)
                @php
                    $rColor = $row->average >= 65 ? 'emerald' : ($row->average >= $passMark ? 'amber' : 'red');
                    $pRate  = round($row->pass_rate, 1);
                @endphp
                <div class="flex items-center gap-3">
                    <span class="text-xs font-bold text-gray-400 w-5 flex-shrink-0 text-center">{{ $i + 1 }}</span>
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center justify-between mb-1">
                            <div>
                                <span class="text-sm font-medium text-gray-800 dark:text-gray-200">{{ $row->class?->name ?? '—' }}</span>
                                @if($row->class?->program)
                                <span class="text-[10px] text-gray-400 ml-1">{{ $row->class->program->name }}</span>
                                @endif
                            </div>
                            <span class="text-xs font-bold text-{{ $rColor }}-600 dark:text-{{ $rColor }}-400 ml-2 flex-shrink-0">
                                {{ $row->average }}
                            </span>
                        </div>
                        <div class="h-2 bg-gray-100 dark:bg-gray-700 rounded-full overflow-hidden">
                            <div class="h-full rounded-full bg-{{ $rColor }}-500 transition-all"
                                 style="width: {{ min(100, $row->average) }}%"></div>
                        </div>
                        <div class="flex items-center gap-3 mt-0.5">
                            <span class="text-[10px] text-gray-400">{{ $pRate }}% pass</span>
                            <span class="text-[10px] text-gray-400">{{ $row->students }} students</span>
                        </div>
                    </div>
                </div>
                @endforeach
            </div>
        </div>
        @endif

    </div>

    {{-- ── Term-over-Term Trend ── --}}
    @if($termTrends && $termTrends->where('entries', '>', 0)->isNotEmpty())
    <div class="card">
        <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-4">Term-over-Term Trend — {{ $selectedYear->name ?? '' }}</p>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-gray-100 dark:border-white/5">
                        <th class="text-left py-2 pr-4 text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Term</th>
                        <th class="text-center py-2 px-4 text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Avg Score</th>
                        <th class="text-left py-2 px-4 text-[11px] font-semibold text-gray-500 uppercase tracking-wider w-48">Progress</th>
                        <th class="text-center py-2 px-4 text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Pass Rate</th>
                        <th class="text-center py-2 pl-4 text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Entries</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50 dark:divide-white/[0.04]">
                    @php $prevTermAvg = null; @endphp
                    @foreach($termTrends as $tt)
                    @php
                        $tAvg   = $tt['avg'];
                        $tPr    = $tt['pass_rate'];
                        $tColor = $tAvg >= 65 ? 'emerald' : ($tAvg >= $passMark ? 'amber' : 'red');
                        $arrow  = null;
                        if ($prevTermAvg !== null && $tAvg !== null) {
                            $arrow = $tAvg > $prevTermAvg + 0.5 ? 'up'
                                   : ($tAvg < $prevTermAvg - 0.5 ? 'down' : 'stable');
                        }
                        $prevTermAvg = $tAvg;
                    @endphp
                    <tr class="{{ $tt['entries'] === 0 ? 'opacity-40' : '' }}">
                        <td class="py-3 pr-4 font-medium text-gray-900 dark:text-white">{{ $tt['term']->name }}</td>
                        <td class="py-3 px-4 text-center">
                            @if($tAvg !== null)
                            <span class="font-bold text-{{ $tColor }}-600 dark:text-{{ $tColor }}-400">{{ $tAvg }}</span>
                            @if($arrow === 'up')   <span class="text-emerald-500 text-xs ml-1">▲</span>
                            @elseif($arrow === 'down') <span class="text-red-500 text-xs ml-1">▼</span>
                            @elseif($arrow === 'stable') <span class="text-gray-400 text-xs ml-1">—</span>
                            @endif
                            @else <span class="text-gray-300">—</span> @endif
                        </td>
                        <td class="py-3 px-4">
                            @if($tAvg !== null)
                            <div class="h-2 bg-gray-100 dark:bg-gray-700 rounded-full overflow-hidden w-full">
                                <div class="h-full rounded-full bg-{{ $tColor }}-500 transition-all"
                                     style="width: {{ min(100, $tAvg) }}%"></div>
                            </div>
                            @endif
                        </td>
                        <td class="py-3 px-4 text-center text-sm">
                            @if($tPr !== null)
                            @php $prC = $tPr >= 75 ? 'emerald' : ($tPr >= $passMark ? 'amber' : 'red'); @endphp
                            <span class="font-semibold text-{{ $prC }}-600 dark:text-{{ $prC }}-400">{{ $tPr }}%</span>
                            @else <span class="text-gray-300">—</span> @endif
                        </td>
                        <td class="py-3 pl-4 text-center text-sm text-gray-500">{{ number_format($tt['entries']) }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @endif

    @if(!$overallStats && $department)
    <div class="card text-center py-12">
        <p class="text-gray-400 dark:text-gray-500 text-sm">No grade data found for this department and year.</p>
    </div>
    @endif

    @endif

</div>
@endsection
