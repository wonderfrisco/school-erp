@extends('parent.layout')
@section('page_title','Academic Results')

@section('content')
<div class="space-y-5 max-w-4xl">

    <div class="flex items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Academic Results</h1>
            <p class="text-sm text-slate-400 mt-0.5">{{ $student->full_name }}'s performance</p>
        </div>
        {{-- Report card download if admitted --}}
        @if($student->admission_status === 'admitted')
        <a href="{{ route('student.personal-record') }}" target="_blank"
           class="flex items-center gap-2 text-xs font-semibold text-emerald-600 border border-emerald-200 px-3 py-2 rounded-xl hover:bg-emerald-50 dark:bg-emerald-900/20 transition-colors">
            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3M3 17V7a2 2 0 012-2h6l2 2h6a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2z"/></svg>
            Personal Record PDF
        </a>
        @endif
        {{-- Term selector --}}
        <form method="GET" action="{{ route('parent.results') }}">
            <select name="term_id" onchange="this.form.submit()"
                    class="px-3 py-2 border border-slate-200 rounded-xl text-sm bg-white text-slate-700 focus:outline-none focus:ring-2 focus:ring-emerald-400">
                @foreach($terms as $t)
                <option value="{{ $t->id }}" {{ $selectedTerm?->id === $t->id ? 'selected' : '' }}>
                    {{ $t->name }} — {{ $t->academicYear?->name }}
                </option>
                @endforeach
            </select>
        </form>
    </div>

    {{-- Not yet published notice --}}
    @if($selectedTerm && !($published ?? false))
    <div class="bg-amber-50 dark:bg-amber-900/20 border border-amber-200 rounded-2xl px-5 py-8 text-center">
        <svg class="w-10 h-10 mx-auto mb-3 text-amber-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                  d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
        </svg>
        @if(!empty($withheld))
        <p class="text-sm font-semibold text-amber-800">Results held back</p>
        <p class="text-xs text-amber-600 mt-1">{{ $withheld }}</p>
        @else
        <p class="text-sm font-semibold text-amber-800">Results not yet published</p>
        <p class="text-xs text-amber-600 mt-1">
            Results for <strong>{{ $student->full_name }}</strong> — <strong>{{ $selectedTerm->name }}</strong>
            have not been released yet. Check back after the school publishes report cards.
        </p>
        @endif
    </div>
    @endif

    @if($grades->count())
    @include('partials.progress-terms', ['progress' => $progress ?? [], 'passMark' => $school?->passMark() ?? 50])
    @endif

    {{-- Summary tiles --}}
    @if($grades->count())
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
        @foreach([
            ['Average', $avgScore !== null ? $avgScore.'%' : '—', 'bg-emerald-50 dark:bg-emerald-900/20 text-emerald-700'],
            ['Subjects', $grades->count(), 'bg-blue-50 dark:bg-blue-900/20 text-blue-700'],
            ['Highest',  $highest ? round($highest).'%' : '—', 'bg-amber-50 dark:bg-amber-900/20 text-amber-700'],
            ['Lowest',   $lowest  ? round($lowest).'%'  : '—', 'bg-red-50 dark:bg-red-900/20 text-red-700'],
        ] as [$l,$v,$c])
        <div class="{{ $c }} rounded-2xl p-4 text-center">
            <p class="text-2xl font-extrabold">{{ $v }}</p>
            <p class="text-xs font-semibold uppercase tracking-wide opacity-70 mt-0.5">{{ $l }}</p>
        </div>
        @endforeach
    </div>

    {{-- Results table --}}
    <div class="bg-white dark:bg-slate-800/60 rounded-2xl border border-slate-100 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-50">
            <h3 class="text-xs font-bold text-slate-400 uppercase tracking-widest">
                {{ $selectedTerm?->name }} Results
            </h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="text-left px-5 py-3 text-xs font-bold text-slate-500 uppercase tracking-wide">Subject</th>
                        <th class="text-center px-4 py-3 text-xs font-bold text-slate-500 uppercase tracking-wide">Class Score</th>
                        <th class="text-center px-4 py-3 text-xs font-bold text-slate-500 uppercase tracking-wide">Exam Score</th>
                        <th class="text-center px-4 py-3 text-xs font-bold text-slate-500 uppercase tracking-wide">Total</th>
                        <th class="text-center px-4 py-3 text-xs font-bold text-slate-500 uppercase tracking-wide">Grade</th>
                        <th class="text-center px-4 py-3 text-xs font-bold text-slate-500 uppercase tracking-wide">Position</th>
                        <th class="text-center px-4 py-3 text-xs font-bold text-slate-500 uppercase tracking-wide">Class Avg</th>
                        <th class="text-center px-4 py-3 text-xs font-bold text-slate-500 uppercase tracking-wide">Remark</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50">
                    @foreach($grades as $g)
                    @php
                        $total    = $g->total_score ?? 0;
                        $grade    = $g->grade ?? ($total>=80?'A1':($total>=70?'B2':($total>=65?'B3':($total>=60?'C4':($total>=55?'C5':($total>=50?'C6':($total>=45?'D7':($total>=40?'E8':'F9'))))))));
                        $remark   = $g->remark ?? ($total>=80?'Excellent':($total>=70?'Very Good':($total>=65?'Good':($total>=50?'Credit':($total>=45?'Pass':'Fail')))));
                        $scoreClr = $total>=70?'text-emerald-600 bg-emerald-50':($total>=50?'text-amber-600 bg-amber-50':'text-red-600 bg-red-50');
                        $gradeClr = match(true) {
                            in_array($grade,['A1'])           => 'text-emerald-700 bg-emerald-100',
                            in_array($grade,['B2','B3'])      => 'text-blue-700 bg-blue-100',
                            in_array($grade,['C4','C5','C6']) => 'text-amber-700 bg-amber-100',
                            in_array($grade,['D7','E8'])      => 'text-orange-700 bg-orange-100',
                            default                           => 'text-red-700 bg-red-100',
                        };
                    @endphp
                    <tr class="hover:bg-slate-50/50 transition-colors">
                        <td class="px-5 py-3.5 text-sm font-semibold text-slate-900">{{ $g->subject?->name ?? '—' }}</td>
                        <td class="px-4 py-3.5 text-center text-sm text-slate-600">{{ $g->class_score ?? '—' }}</td>
                        <td class="px-4 py-3.5 text-center text-sm text-slate-600">{{ $g->exam_score ?? '—' }}</td>
                        <td class="px-4 py-3.5 text-center">
                            <span class="text-sm font-bold {{ $scoreClr }} px-2.5 py-0.5 rounded-lg">{{ $total }}</span>
                        </td>
                        <td class="px-4 py-3.5 text-center">
                            <span class="text-sm font-extrabold px-2.5 py-0.5 rounded-lg {{ $gradeClr }}">{{ $grade }}</span>
                        </td>
                        <td class="px-4 py-3.5 text-center text-xs font-semibold text-slate-500">
                            {{ $g->class_position ? $g->class_position.'/'.$grades->count() : '—' }}
                        </td>
                        <td class="px-4 py-3.5 text-center text-xs text-slate-500">
                            {{ $g->class_average ? round($g->class_average,1).'%' : '—' }}
                        </td>
                        <td class="px-4 py-3.5 text-center text-xs font-semibold text-slate-500">{{ $remark }}</td>
                    </tr>
                    @endforeach
                </tbody>
                <tfoot class="bg-slate-50">
                    <tr>
                        <td class="px-5 py-3 text-sm font-bold text-slate-700">Average</td>
                        <td colspan="5"></td>
                        <td class="text-center">
                            <span class="text-sm font-extrabold {{ $avgScore>=70?'text-emerald-600':($avgScore>=50?'text-amber-600':'text-red-600') }}">
                                {{ $avgScore }}%
                            </span>
                        </td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
    @else
    <div class="bg-white dark:bg-slate-800/60 rounded-2xl border border-slate-100 px-6 py-16 text-center shadow-sm">
        <svg class="w-10 h-10 text-slate-200 mx-auto mb-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
        </svg>
        <p class="text-sm font-semibold text-slate-400">No results available for this term</p>
    </div>
    @endif
</div>
@endsection
