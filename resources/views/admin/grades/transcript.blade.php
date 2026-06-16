@extends('layouts.app')
@section('page_title','Student Transcript')

@section('content')
@php
$gradeConfig = [
    'A1' => ['cls' => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-500/20 dark:text-emerald-300', 'bar' => 'bg-emerald-500'],
    'B2' => ['cls' => 'bg-blue-100 text-blue-800 dark:bg-blue-500/20 dark:text-blue-300',            'bar' => 'bg-blue-500'],
    'B3' => ['cls' => 'bg-sky-100 text-sky-800 dark:bg-sky-500/20 dark:text-sky-300',               'bar' => 'bg-sky-400'],
    'C4' => ['cls' => 'bg-amber-100 text-amber-800 dark:bg-amber-500/20 dark:text-amber-300',        'bar' => 'bg-amber-400'],
    'C5' => ['cls' => 'bg-yellow-100 text-yellow-800 dark:bg-yellow-500/20 dark:text-yellow-300',    'bar' => 'bg-yellow-400'],
    'C6' => ['cls' => 'bg-yellow-50 text-yellow-700 dark:bg-yellow-500/15 dark:text-yellow-400',     'bar' => 'bg-yellow-300'],
    'D7' => ['cls' => 'bg-orange-100 text-orange-800 dark:bg-orange-500/20 dark:text-orange-300',    'bar' => 'bg-orange-400'],
    'E8' => ['cls' => 'bg-orange-50 text-orange-700 dark:bg-orange-500/15 dark:text-orange-400',     'bar' => 'bg-orange-300'],
    'F9' => ['cls' => 'bg-red-100 text-red-800 dark:bg-red-500/20 dark:text-red-300',               'bar' => 'bg-red-500'],
];

// Build unique year keys for tab switcher
$yearKeys = collect($transcript)->pluck('year')->toArray();
$defaultYear = $yearId ? (collect($transcript)->firstWhere('year_id', $yearId)?->year ?? ($yearKeys[0] ?? null)) : ($yearKeys[0] ?? null);
@endphp

<div class="space-y-5 max-w-5xl"
     x-data="{ activeYear: '{{ $defaultYear ?? '' }}' }">

    {{-- ── Header ── --}}
    <div class="flex items-start justify-between gap-4 flex-wrap">
        <div>
            <div class="flex items-center gap-2.5 flex-wrap">
                <h1 class="text-xl font-bold text-gray-900 dark:text-white tracking-tight">Student Transcript</h1>
                <span class="inline-flex items-center gap-1 text-xs font-semibold px-2.5 py-1 rounded-full bg-violet-100 dark:bg-violet-500/15 text-violet-700 dark:text-violet-300">
                    <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    Academic Record
                </span>
            </div>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
                {{ $student->full_name }} · <span class="font-mono">{{ $student->index_number }}</span>
            </p>
        </div>
        <div class="flex gap-2 flex-wrap">
            <a href="{{ route('admin.grades.class-results', ['class_id' => $student->class_id, 'term_id' => request('term_id', 1), 'academic_year_id' => request('academic_year_id', 1)]) }}"
               class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl border border-gray-200 dark:border-white/10 bg-white dark:bg-white/5 text-sm font-medium text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-white/10 transition-colors">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                Class Results
            </a>
            @php $latestTrans = \App\Models\Transcript::where('student_id', $student->id)->whereNotNull('file_path')->latest()->first(); @endphp
            @if($latestTrans)
            <a href="{{ route('admin.certificates.download', $latestTrans) }}"
               class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-violet-600 hover:bg-violet-700 text-white text-sm font-semibold shadow-sm transition-colors">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3M3 17V7a2 2 0 012-2h6l2 2h6a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2z"/></svg>
                Download PDF
            </a>
            @endif
        </div>
    </div>

    {{-- ── Student Hero Card ── --}}
    <div class="card p-0 overflow-hidden">
        <div class="h-1.5 bg-gradient-to-r from-violet-500 via-purple-500 to-indigo-500"></div>
        <div class="p-5 flex items-start gap-5">
            {{-- Photo --}}
            <div class="flex-shrink-0">
                @if($student->passport_photo && file_exists(storage_path('app/public/'.$student->passport_photo)))
                <img src="{{ asset('storage/'.$student->passport_photo) }}"
                     class="w-20 h-20 rounded-2xl object-cover object-top ring-2 ring-gray-100 dark:ring-white/10">
                @else
                <div class="w-20 h-20 rounded-2xl bg-gradient-to-br from-violet-100 to-indigo-100 dark:from-violet-900/30 dark:to-indigo-900/30 text-violet-600 dark:text-violet-400 flex items-center justify-center text-3xl font-black">
                    {{ strtoupper(substr($student->full_name, 0, 1)) }}
                </div>
                @endif
            </div>

            {{-- Details grid --}}
            <div class="flex-1 min-w-0">
                <h2 class="text-lg font-bold text-gray-900 dark:text-white leading-tight">{{ $student->full_name }}</h2>
                <p class="text-sm font-mono text-gray-500 dark:text-gray-400 mt-0.5">{{ $student->index_number }}</p>

                <div class="grid grid-cols-2 sm:grid-cols-4 gap-x-6 gap-y-3 mt-4">
                    @foreach([
                        ['Class',       $student->class?->name ?? '—',                        'M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-2 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4'],
                        ['Programme',   $student->program?->name ?? '—',                       'M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253'],
                        ['Gender',      ucfirst($student->gender ?? '—'),                      'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z'],
                        ['Acad. Year',  $student->academicYear?->name ?? '—',                  'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z'],
                    ] as [$lbl, $val, $ico])
                    <div>
                        <div class="flex items-center gap-1 mb-0.5">
                            <svg class="w-3 h-3 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="{{ $ico }}"/>
                            </svg>
                            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wide">{{ $lbl }}</p>
                        </div>
                        <p class="text-sm font-semibold text-gray-800 dark:text-gray-200">{{ $val }}</p>
                    </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    {{-- ── Year Pill Tabs ── --}}
    @if(count($yearKeys) > 0)
    <div class="flex items-center gap-2 flex-wrap">
        <span class="text-xs font-semibold text-gray-400 uppercase tracking-wide mr-1">Academic Year</span>
        @foreach($yearKeys as $yk)
        <button @click="activeYear = '{{ $yk }}'"
                :class="activeYear === '{{ $yk }}'
                    ? 'bg-violet-600 text-white shadow-sm'
                    : 'bg-white dark:bg-white/5 border border-gray-200 dark:border-white/10 text-gray-600 dark:text-gray-400 hover:border-violet-400 hover:text-violet-600 dark:hover:text-violet-400'"
                class="px-4 py-1.5 rounded-full text-sm font-semibold transition-all">
            {{ $yk }}
        </button>
        @endforeach
        <button @click="activeYear = 'all'"
                :class="activeYear === 'all'
                    ? 'bg-gray-700 dark:bg-white/20 text-white'
                    : 'bg-white dark:bg-white/5 border border-gray-200 dark:border-white/10 text-gray-600 dark:text-gray-400 hover:border-gray-400'"
                class="px-4 py-1.5 rounded-full text-sm font-semibold transition-all">
            All Years
        </button>
    </div>
    @endif

    {{-- ── Transcript Body ── --}}
    @forelse($transcript as $yearData)
    <div x-show="activeYear === '{{ $yearData['year'] }}' || activeYear === 'all'" class="space-y-3">

        {{-- Year label --}}
        <div class="flex items-center gap-3">
            <div class="h-px flex-1 bg-gray-200 dark:bg-white/10"></div>
            <span class="text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-widest px-2">{{ $yearData['year'] }}</span>
            <div class="h-px flex-1 bg-gray-200 dark:bg-white/10"></div>
        </div>

        @foreach($yearData['terms'] as $termData)
        @php
            $avg       = $termData['average'];
            $avgColor  = $avg >= 70 ? 'text-emerald-600 dark:text-emerald-400' : ($avg >= 50 ? 'text-amber-600 dark:text-amber-400' : 'text-red-600 dark:text-red-400');
            $passed    = collect($termData['grades'])->where('total_score', '>=', 50)->count();
            $total     = collect($termData['grades'])->count();
        @endphp
        <div class="card p-0 overflow-hidden">
            {{-- Term header --}}
            <div class="px-5 py-4 flex flex-wrap items-center justify-between gap-3 bg-gray-50/60 dark:bg-white/[0.02] border-b border-gray-100 dark:border-white/5">
                <div class="flex items-center gap-3">
                    <div class="w-8 h-8 rounded-lg bg-violet-100 dark:bg-violet-500/15 flex items-center justify-center flex-shrink-0">
                        <svg class="w-4 h-4 text-violet-600 dark:text-violet-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                        </svg>
                    </div>
                    <p class="text-sm font-bold text-gray-900 dark:text-white">{{ $termData['term'] }}</p>
                </div>
                <div class="flex items-center gap-5">
                    <div class="text-center">
                        <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wide">Subjects</p>
                        <p class="text-base font-bold text-gray-700 dark:text-gray-200 tabular-nums">{{ $total }}</p>
                    </div>
                    <div class="text-center">
                        <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wide">Passed</p>
                        <p class="text-base font-bold text-emerald-600 dark:text-emerald-400 tabular-nums">{{ $passed }}</p>
                    </div>
                    <div class="text-center">
                        <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wide">Average</p>
                        <p class="text-base font-bold {{ $avgColor }} tabular-nums">{{ $avg }}%</p>
                    </div>
                    @if($termData['position'])
                    <div class="text-center">
                        <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wide">Position</p>
                        <p class="text-base font-black text-gray-900 dark:text-white tabular-nums">{{ $termData['position'] }}</p>
                    </div>
                    @endif
                </div>
            </div>

            {{-- Grade table --}}
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="border-b border-gray-100 dark:border-white/5">
                        <tr>
                            <th class="text-left px-5 py-2.5 text-[11px] font-semibold text-gray-500 uppercase tracking-wider w-6">#</th>
                            <th class="text-left px-4 py-2.5 text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Subject</th>
                            <th class="text-center px-3 py-2.5 text-[11px] font-semibold text-gray-500 uppercase tracking-wider">CA</th>
                            <th class="text-center px-3 py-2.5 text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Exam</th>
                            <th class="text-center px-3 py-2.5 text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Total</th>
                            <th class="text-center px-3 py-2.5 text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Grade</th>
                            <th class="text-center px-3 py-2.5 text-[11px] font-semibold text-gray-500 uppercase tracking-wider hidden md:table-cell">Pos.</th>
                            <th class="text-center px-3 py-2.5 text-[11px] font-semibold text-gray-500 uppercase tracking-wider hidden lg:table-cell">Class Avg</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50 dark:divide-white/[0.03]">
                        @foreach($termData['grades'] as $i => $grade)
                        @php
                            $gc  = $gradeConfig[$grade->grade] ?? ['cls' => 'bg-gray-100 text-gray-600', 'bar' => 'bg-gray-400'];
                            $pct = min(100, ($grade->total_score ?? 0));
                            $totalColor = ($grade->total_score ?? 0) >= 70
                                ? 'text-emerald-600 dark:text-emerald-400'
                                : (($grade->total_score ?? 0) >= 50
                                    ? 'text-blue-600 dark:text-blue-400'
                                    : 'text-red-500');
                        @endphp
                        <tr class="hover:bg-gray-50/60 dark:hover:bg-white/[0.02] transition-colors">
                            <td class="px-5 py-3 text-xs text-gray-400 tabular-nums">{{ $i + 1 }}</td>
                            <td class="px-4 py-3 font-semibold text-gray-900 dark:text-white">{{ $grade->subject?->name }}</td>
                            <td class="px-3 py-3 text-center text-gray-600 dark:text-gray-400 tabular-nums text-xs">{{ number_format($grade->class_score ?? 0, 1) }}</td>
                            <td class="px-3 py-3 text-center text-gray-600 dark:text-gray-400 tabular-nums text-xs">{{ number_format($grade->exam_score ?? 0, 1) }}</td>
                            <td class="px-3 py-3 text-center">
                                <div class="flex flex-col items-center gap-0.5">
                                    <span class="text-sm font-bold {{ $totalColor }} tabular-nums">{{ number_format($grade->total_score ?? 0, 1) }}</span>
                                    <div class="w-12 h-1 rounded-full bg-gray-100 dark:bg-white/10 overflow-hidden">
                                        <div class="h-full rounded-full {{ $gc['bar'] }}" style="width:{{ $pct }}%"></div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-3 py-3 text-center">
                                <span class="text-xs font-bold px-2.5 py-1 rounded-lg {{ $gc['cls'] }}">{{ $grade->grade }}</span>
                            </td>
                            <td class="px-3 py-3 text-center text-xs text-gray-500 dark:text-gray-400 hidden md:table-cell">
                                {{ $grade->class_position ?? '—' }}
                            </td>
                            <td class="px-3 py-3 text-center text-xs text-gray-500 dark:text-gray-400 hidden lg:table-cell">
                                {{ $grade->class_average ? number_format($grade->class_average, 1).'%' : '—' }}
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="border-t border-gray-200 dark:border-white/10 bg-gray-50/80 dark:bg-white/[0.02]">
                        <tr>
                            <td colspan="4" class="px-5 py-2.5 text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wide">Term Summary</td>
                            <td class="px-3 py-2.5 text-center">
                                <span class="text-sm font-black {{ $avgColor }} tabular-nums">{{ $termData['total'] }}</span>
                            </td>
                            <td class="px-3 py-2.5 text-center">
                                <span class="text-xs font-bold {{ $avgColor }}">{{ $avg }}%</span>
                            </td>
                            <td colspan="2" class="hidden md:table-cell px-3 py-2.5 text-center text-xs text-gray-400">
                                {{ $passed }}/{{ $total }} subjects passed
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
        @endforeach

        {{-- Year aggregate summary --}}
        @php
            $yearGrades  = collect($yearData['terms'])->flatMap(fn($t) => $t['grades']);
            $yearTotal   = $yearGrades->sum('total_score');
            $yearCount   = $yearGrades->count();
            $yearAvg     = $yearCount > 0 ? round($yearTotal / $yearCount, 1) : 0;
            $yearPassed  = $yearGrades->where('total_score', '>=', 50)->count();
            $yearAvgColor = $yearAvg >= 70 ? 'text-emerald-600 dark:text-emerald-400' : ($yearAvg >= 50 ? 'text-amber-600 dark:text-amber-400' : 'text-red-600 dark:text-red-400');
        @endphp
        @if($yearCount > 0)
        <div class="rounded-2xl border border-gray-200 dark:border-white/10 bg-gradient-to-r from-violet-50/50 to-indigo-50/50 dark:from-violet-500/5 dark:to-indigo-500/5 px-5 py-4">
            <div class="flex items-center justify-between flex-wrap gap-4">
                <div class="flex items-center gap-2">
                    <svg class="w-4 h-4 text-violet-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                    <span class="text-sm font-bold text-violet-700 dark:text-violet-300">{{ $yearData['year'] }} Summary</span>
                </div>
                <div class="flex items-center gap-6">
                    <div class="text-center">
                        <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wide">Aggregate</p>
                        <p class="text-lg font-black text-gray-900 dark:text-white tabular-nums">{{ number_format($yearTotal, 1) }}</p>
                    </div>
                    <div class="text-center">
                        <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wide">Average</p>
                        <p class="text-lg font-black {{ $yearAvgColor }} tabular-nums">{{ $yearAvg }}%</p>
                    </div>
                    <div class="text-center">
                        <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wide">Passed</p>
                        <p class="text-lg font-black text-emerald-600 dark:text-emerald-400 tabular-nums">{{ $yearPassed }}<span class="text-sm font-semibold text-gray-400">/{{ $yearCount }}</span></p>
                    </div>
                </div>
            </div>
        </div>
        @endif

    </div>
    @empty
    <div class="card py-16 text-center">
        <div class="w-14 h-14 rounded-2xl bg-gray-100 dark:bg-white/5 flex items-center justify-center mx-auto mb-4">
            <svg class="w-7 h-7 text-gray-300 dark:text-gray-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
            </svg>
        </div>
        <p class="text-sm font-semibold text-gray-500 dark:text-gray-400">No grade records found</p>
        <p class="text-xs text-gray-400 dark:text-gray-500 mt-1">No grades have been entered for this student yet.</p>
    </div>
    @endforelse

</div>
@endsection
