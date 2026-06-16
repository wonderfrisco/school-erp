@extends('layouts.app')
@section('page_title', 'Subject Progress')

@section('breadcrumb')
    <a href="{{ route('admin.dashboard') }}" class="hover:text-primary-600">Dashboard</a>
    <span class="mx-2 text-gray-400">/</span>
    <span class="text-gray-700 dark:text-gray-300">Subject Progress</span>
@endsection

@section('content')
@php
    $gradeColors = [
        'A1'=>'emerald','B2'=>'emerald','B3'=>'teal',
        'C4'=>'cyan','C5'=>'blue','C6'=>'indigo',
        'D7'=>'amber','E8'=>'orange','F9'=>'red',
    ];
    $trendIcon = fn($t) => match($t) {
        'up'     => '<svg class="w-4 h-4 text-emerald-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"/></svg>',
        'down'   => '<svg class="w-4 h-4 text-red-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 17l5-5m0 0l-5-5m5 5H6"/></svg>',
        'stable' => '<svg class="w-4 h-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12h14"/></svg>',
        default  => '',
    };
@endphp

<div class="space-y-5">

    {{-- Header --}}
    <div>
        <h1 class="text-xl font-bold text-gray-900 dark:text-white">Subject Progress</h1>
        <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">
            Per-subject performance breakdown across classes — averages, pass rates and term trends.
        </p>
    </div>

    @include('admin.grades.partials.scope-notice')

    {{-- Filters --}}
    <div class="card">
        <form method="GET" class="flex flex-wrap gap-3 items-end">
            @if(!$scopeDeptId)
            <div class="flex-1 min-w-40">
                <label class="form-label">Department</label>
                <select name="department_id" class="form-input w-full">
                    <option value="">— Select —</option>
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
                <select name="year_id" class="form-input w-full">
                    <option value="">— Select —</option>
                    @foreach($years as $y)
                    <option value="{{ $y->id }}" {{ $yearId == $y->id ? 'selected' : '' }}>{{ $y->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="flex-1 min-w-40">
                <label class="form-label">Term</label>
                <select name="term_id" class="form-input w-full">
                    <option value="">— Select —</option>
                    @foreach($terms as $t)
                    <option value="{{ $t->id }}" {{ $termId == $t->id ? 'selected' : '' }}>
                        {{ $t->name }} — {{ $t->academicYear->name ?? '' }}
                    </option>
                    @endforeach
                </select>
            </div>

            <button type="submit" class="btn-primary text-sm">View</button>
        </form>
    </div>

    @if($subjectStats->isEmpty() && $department)
    <div class="card text-center py-12">
        <p class="text-gray-400 dark:text-gray-500 text-sm">No grade data found for this selection.</p>
    </div>
    @elseif(!$department)
    <div class="card text-center py-12">
        <p class="text-gray-400 dark:text-gray-500 text-sm">Select a department and term to view subject progress.</p>
    </div>
    @else

    {{-- Dept + term context --}}
    <div class="flex flex-wrap items-center gap-3">
        <h2 class="text-base font-bold text-gray-900 dark:text-white">{{ $department->name }}</h2>
        @if($selectedTerm)
        <span class="text-sm text-gray-500 dark:text-gray-400">— {{ $selectedTerm->name }}
            @if($selectedTerm->academicYear) ({{ $selectedTerm->academicYear->name }})@endif
        </span>
        @endif
        <span class="ml-auto text-xs text-gray-400">{{ $subjectStats->where('has_data', true)->count() }} / {{ $subjectStats->count() }} subjects have data</span>
    </div>

    {{-- Subject cards --}}
    <div class="space-y-4">
        @foreach($subjectStats->sortByDesc('avg') as $stat)
        @php
            $subject  = $stat['subject'];
            $avg      = $stat['avg'];
            $prevAvg  = $stat['prev_avg'];
            $passRate = $stat['pass_rate'];
            $trend    = $stat['trend'];
            $dist     = $stat['dist'];
            $avColor  = $avg >= 65 ? 'emerald' : ($avg >= $passMark ? 'amber' : 'red');
            $prColor  = $passRate >= 75 ? 'emerald' : ($passRate >= $passMark ? 'amber' : 'red');
        @endphp
        <div class="card overflow-hidden p-0">
            {{-- Subject header --}}
            <div class="flex flex-wrap items-center justify-between gap-3 px-5 py-3.5 border-b border-gray-100 dark:border-white/5 bg-gray-50/60 dark:bg-white/[0.02]">
                <div class="flex items-center gap-3">
                    <div class="w-8 h-8 rounded-lg bg-primary-100 dark:bg-primary-500/20 flex items-center justify-center text-[10px] font-bold text-primary-700 dark:text-primary-300">
                        {{ $subject->code ?? substr($subject->name, 0, 2) }}
                    </div>
                    <div>
                        <p class="font-semibold text-gray-900 dark:text-white text-sm">{{ $subject->name }}</p>
                        @if($subject->code)<p class="text-[10px] font-mono text-gray-400">{{ $subject->code }}</p>@endif
                    </div>
                </div>

                @if($stat['has_data'])
                <div class="flex items-center gap-4 text-sm">
                    {{-- Average --}}
                    <div class="text-center">
                        <div class="flex items-center gap-1">
                            <span class="text-xl font-extrabold text-{{ $avColor }}-600 dark:text-{{ $avColor }}-400">{{ $avg }}</span>
                            @if($trend) {!! $trendIcon($trend) !!} @endif
                        </div>
                        <p class="text-[10px] text-gray-400">Avg
                            @if($prevAvg !== null)
                            <span class="text-gray-300">(was {{ $prevAvg }})</span>
                            @endif
                        </p>
                    </div>
                    {{-- Pass rate --}}
                    <div class="text-center">
                        <span class="text-xl font-extrabold text-{{ $prColor }}-600 dark:text-{{ $prColor }}-400">{{ $passRate }}%</span>
                        <p class="text-[10px] text-gray-400">Pass rate</p>
                    </div>
                    {{-- Range --}}
                    <div class="text-center hidden sm:block">
                        <span class="text-sm font-semibold text-gray-700 dark:text-gray-300">{{ $stat['lowest'] }} – {{ $stat['highest'] }}</span>
                        <p class="text-[10px] text-gray-400">Range</p>
                    </div>
                    {{-- Students --}}
                    <div class="text-center hidden sm:block">
                        <span class="text-sm font-semibold text-gray-700 dark:text-gray-300">{{ number_format($stat['total']) }}</span>
                        <p class="text-[10px] text-gray-400">Students</p>
                    </div>
                </div>
                @else
                <span class="text-xs text-gray-400 italic">No data this term</span>
                @endif
            </div>

            @if($stat['has_data'])
            <div class="p-4 grid grid-cols-1 lg:grid-cols-2 gap-4">

                {{-- Per-class breakdown --}}
                <div>
                    <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-2">Per Class</p>
                    <div class="space-y-1.5">
                        @forelse($stat['classes'] as $row)
                        @php
                            $rColor = $row->average >= 65 ? 'emerald' : ($row->average >= $passMark ? 'amber' : 'red');
                            $pRate  = $row->students > 0 ? round($row->passed / $row->students * 100) : 0;
                        @endphp
                        <div class="flex items-center gap-3">
                            <span class="text-xs font-medium text-gray-600 dark:text-gray-400 w-28 flex-shrink-0 truncate">{{ $row->class?->name ?? '—' }}</span>
                            <div class="flex-1 h-2 bg-gray-100 dark:bg-gray-700 rounded-full overflow-hidden">
                                <div class="h-full rounded-full bg-{{ $rColor }}-500 transition-all"
                                     style="width: {{ min(100, $row->average) }}%"></div>
                            </div>
                            <span class="text-xs font-bold text-{{ $rColor }}-600 dark:text-{{ $rColor }}-400 w-10 text-right flex-shrink-0">{{ $row->average }}</span>
                            <span class="text-[10px] text-gray-400 w-12 text-right flex-shrink-0">{{ $pRate }}% pass</span>
                        </div>
                        @empty
                        <p class="text-xs text-gray-400">No class data.</p>
                        @endforelse
                    </div>
                </div>

                {{-- Grade distribution --}}
                <div>
                    <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-2">Grade Distribution</p>
                    @if($dist->isNotEmpty())
                    <div class="flex flex-wrap gap-1.5">
                        @foreach(['A1','B2','B3','C4','C5','C6','D7','E8','F9'] as $g)
                        @php $gc = $gradeColors[$g] ?? 'gray'; $cnt = $dist->get($g)?->cnt ?? 0; @endphp
                        <div class="text-center min-w-[40px]">
                            <span class="block text-xs font-bold px-2 py-1 rounded-lg bg-{{ $gc }}-100 dark:bg-{{ $gc }}-500/20 text-{{ $gc }}-700 dark:text-{{ $gc }}-300">{{ $g }}</span>
                            <span class="block text-[10px] text-gray-500 mt-0.5 {{ $cnt === 0 ? 'opacity-30' : '' }}">{{ $cnt }}</span>
                        </div>
                        @endforeach
                    </div>
                    @else
                    <p class="text-xs text-gray-400">No grade data.</p>
                    @endif
                </div>

            </div>
            @endif
        </div>
        @endforeach
    </div>
    @endif

</div>
@endsection
