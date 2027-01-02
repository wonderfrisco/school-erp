@extends('student.layout')
@section('page_title', 'My Grades')

@section('content')
<div class="space-y-6">

    <div class="flex items-center justify-between">
        <h1 class="text-xl font-bold text-gray-900 dark:text-white">My Grades</h1>
        {{-- Term selector --}}
        <form method="GET">
            <select name="term_id" class="text-sm border border-gray-200 dark:border-slate-700/60 rounded-lg px-3 py-1.5" onchange="this.form.submit()">
                @foreach($terms as $t)
                <option value="{{ $t->id }}" {{ $selectedTerm?->id == $t->id ? 'selected' : '' }}>
                    {{ $t->name }} — {{ $t->academicYear?->name }}
                </option>
                @endforeach
            </select>
        </form>
    </div>

    @if($selectedTerm && !($published ?? false))
    {{-- Results not yet published --}}
    <div class="bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-500/30 rounded-2xl px-5 py-8 text-center">
        <svg class="w-10 h-10 mx-auto mb-3 text-amber-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                  d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
        </svg>
        @if(!empty($withheld))
        <p class="text-sm font-semibold text-amber-800 dark:text-amber-300">Results held back</p>
        <p class="text-xs text-amber-600 dark:text-amber-400 mt-1">{{ $withheld }}</p>
        @else
        <p class="text-sm font-semibold text-amber-800 dark:text-amber-300">Results not yet published</p>
        <p class="text-xs text-amber-600 dark:text-amber-400 mt-1">
            Your results for <strong>{{ $selectedTerm->name }}</strong> have not been released yet.
            Check back after your school publishes the report cards.
        </p>
        @endif
    </div>
    @elseif($selectedTerm && $grades->count())

    @include('partials.progress-terms', ['progress' => $progress ?? [], 'passMark' => $student->school?->passMark() ?? 50])

    {{-- Aggregate summary --}}
    @php
        $total    = $grades->sum('total_score');
        $count    = $grades->count();
        $average  = $count > 0 ? round($total / $count, 1) : 0;
        $position = $classPosition;
    @endphp
    <div class="grid grid-cols-3 gap-3">
        <div class="bg-white dark:bg-slate-800/60 rounded-2xl border border-gray-200 dark:border-slate-700/60 p-4 text-center">
            <p class="text-2xl font-bold text-primary-600">{{ $average }}</p>
            <p class="text-xs text-gray-500 dark:text-slate-400 mt-1">Average Score</p>
        </div>
        <div class="bg-white dark:bg-slate-800/60 rounded-2xl border border-gray-200 dark:border-slate-700/60 p-4 text-center">
            <p class="text-2xl font-bold text-green-600">{{ $total }}</p>
            <p class="text-xs text-gray-500 dark:text-slate-400 mt-1">Total Marks</p>
        </div>
        <div class="bg-white dark:bg-slate-800/60 rounded-2xl border border-gray-200 dark:border-slate-700/60 p-4 text-center">
            <p class="text-2xl font-bold text-orange-500">
                @if($position) {{ $position }}<sup class="text-sm">{{ $position == 1 ? 'st' : ($position == 2 ? 'nd' : ($position == 3 ? 'rd' : 'th')) }}</sup>
                @else —
                @endif
            </p>
            <p class="text-xs text-gray-500 dark:text-slate-400 mt-1">Class Position</p>
        </div>
    </div>

    {{-- Grades table --}}
    <div class="bg-white dark:bg-slate-800/60 rounded-2xl border border-gray-200 dark:border-slate-700/60 overflow-hidden">
        <table class="w-full text-sm">
            <thead>
                <tr class="bg-gray-50 dark:bg-slate-800/30 border-b border-gray-200 dark:border-slate-700/60">
                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 dark:text-slate-400 uppercase">Subject</th>
                    <th class="px-4 py-3 text-center text-xs font-semibold text-gray-500 dark:text-slate-400 uppercase">Class (/30)</th>
                    <th class="px-4 py-3 text-center text-xs font-semibold text-gray-500 dark:text-slate-400 uppercase">Exam (/70)</th>
                    <th class="px-4 py-3 text-center text-xs font-semibold text-gray-500 dark:text-slate-400 uppercase">Total</th>
                    <th class="px-4 py-3 text-center text-xs font-semibold text-gray-500 dark:text-slate-400 uppercase">Grade</th>
                    <th class="px-4 py-3 text-center text-xs font-semibold text-gray-500 dark:text-slate-400 uppercase">Position</th>
                    <th class="px-4 py-3 text-center text-xs font-semibold text-gray-500 dark:text-slate-400 uppercase">Class Avg</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 dark:text-slate-400 uppercase">Remark</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-slate-700/50">
                @foreach($grades->sortBy('subject.name') as $grade)
                @php
                    $gradeColor = match(true) {
                        in_array($grade->grade, ['A1'])          => 'text-emerald-700 bg-emerald-50',
                        in_array($grade->grade, ['B2','B3'])     => 'text-blue-700 bg-blue-50',
                        in_array($grade->grade, ['C4','C5','C6'])=> 'text-yellow-700 bg-yellow-50',
                        in_array($grade->grade, ['D7','E8'])     => 'text-orange-700 bg-orange-50',
                        default                                   => 'text-red-700 bg-red-50',
                    };
                @endphp
                <tr class="hover:bg-gray-50 dark:hover:bg-slate-700/50">
                    <td class="px-4 py-3">
                        <p class="font-medium text-gray-900 dark:text-white">{{ $grade->subject?->name }}</p>
                        <p class="text-xs text-gray-400 dark:text-slate-500">{{ $grade->subject?->code }}</p>
                    </td>
                    <td class="px-4 py-3 text-center font-medium">{{ $grade->class_score }}</td>
                    <td class="px-4 py-3 text-center font-medium">{{ $grade->exam_score }}</td>
                    <td class="px-4 py-3 text-center font-bold text-lg text-gray-900 dark:text-white">{{ $grade->total_score }}</td>
                    <td class="px-4 py-3 text-center">
                        <span class="inline-flex items-center justify-center w-10 h-10 rounded-full text-sm font-bold {{ $gradeColor }}">
                            {{ $grade->grade }}
                        </span>
                    </td>
                    <td class="px-4 py-3 text-center text-sm text-gray-600 dark:text-slate-400">
                        {{ $grade->class_position ? $grade->class_position.'/'.$grades->count() : '—' }}
                    </td>
                    <td class="px-4 py-3 text-center text-sm text-gray-600 dark:text-slate-400">
                        {{ $grade->class_average ? round($grade->class_average,1).'%' : '—' }}
                    </td>
                    <td class="px-4 py-3 text-gray-500 dark:text-slate-400 text-sm">{{ $grade->remark ?? '—' }}</td>
                </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr class="bg-gray-50 dark:bg-slate-800/30 border-t-2 border-gray-200 dark:border-slate-700/60 font-bold">
                    <td class="px-4 py-3" colspan="3">Total / Average</td>
                    <td class="px-4 py-3 text-center text-primary-700">{{ $total }}</td>
                    <td class="px-4 py-3 text-center text-primary-700">{{ $average }}%</td>
                    <td></td>
                </tr>
            </tfoot>
        </table>
    </div>

    @elseif($selectedTerm)
    <div class="bg-white dark:bg-slate-800/60 rounded-2xl border border-gray-200 dark:border-slate-700/60 p-10 text-center text-gray-400 dark:text-slate-500">
        <svg class="w-12 h-12 mx-auto mb-3 opacity-40" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
        <p class="text-sm">No grades recorded for this term yet.</p>
        <p class="text-xs mt-1">Check back after assessments are entered by your teachers.</p>
    </div>
    @else
    <div class="bg-white dark:bg-slate-800/60 rounded-2xl border border-gray-200 dark:border-slate-700/60 p-10 text-center text-gray-400 dark:text-slate-500">
        <p class="text-sm">Select a term to view your grades.</p>
    </div>
    @endif
</div>
@endsection
