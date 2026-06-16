@extends('layouts.app')
@section('page_title','Class Results')

@section('content')
@php
$gradeColors = [
    'A1'=>'bg-emerald-100 text-emerald-800','B2'=>'bg-blue-100 text-blue-800','B3'=>'bg-blue-100 text-blue-800',
    'C4'=>'bg-amber-100 text-amber-800','C5'=>'bg-amber-100 text-amber-800','C6'=>'bg-amber-100 text-amber-800',
    'D7'=>'bg-orange-100 text-orange-800','E8'=>'bg-orange-100 text-orange-800','F9'=>'bg-red-100 text-red-800',
];
@endphp

<div class="space-y-6">

    {{-- Header --}}
    <div class="flex items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 dark:text-white tracking-tight">Class Results</h1>
            @if(!empty($summary))
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">
                {{ $class->name }} · {{ $term->name }} · {{ $academicYear->name }}
            </p>
            @endif
        </div>
        <div class="flex items-center gap-2">
            @if(!empty($summary))
            <a href="{{ route('admin.grades.export-class', ['class_id'=>$class->id,'term_id'=>$term->id,'academic_year_id'=>$academicYear->id]) }}"
               class="btn-secondary flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                Export Excel
            </a>
            @endif
            <a href="{{ route('admin.grades.index') }}" class="btn-secondary">← Back</a>
        </div>
    </div>

    @include('admin.grades.partials.scope-notice')

    {{-- Selector --}}
    <div class="card">
        <form method="GET" action="{{ route('admin.grades.class-results') }}"
              class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">

            {{-- Academic Year --}}
            <div>
                <label class="form-label">Academic Year <span class="text-red-500">*</span></label>
                <select name="academic_year_id" id="crYearSel" class="form-input w-full" required>
                    @foreach($years as $y)
                    <option value="{{ $y->id }}" {{ request('academic_year_id')==$y->id?'selected':'' }}>{{ $y->name }}</option>
                    @endforeach
                </select>
            </div>

            {{-- Term --}}
            <div>
                <label class="form-label">Term <span class="text-red-500">*</span></label>
                <select name="term_id" id="crTermSel" class="form-input w-full" required>
                    <option value="">Select term…</option>
                    @foreach($terms as $t)
                    <option value="{{ $t->id }}"
                            data-year="{{ $t->academic_year_id }}"
                            {{ request('term_id')==$t->id?'selected':'' }}>
                        {{ $t->name }}
                    </option>
                    @endforeach
                </select>
            </div>

            {{-- Form (band) filter --}}
            <div>
                <label class="form-label">Form</label>
                <select id="crBandSel" class="form-input w-full">
                    <option value="">All forms</option>
                    @foreach($bands as $band)
                    <option value="{{ $band['key'] }}">{{ $band['label'] }}</option>
                    @endforeach
                </select>
            </div>

            {{-- Class --}}
            <div>
                <label class="form-label">Class <span class="text-red-500">*</span></label>
                @if(!empty($scopeClassId))
                <div class="form-input bg-emerald-50 dark:bg-emerald-500/10 border-emerald-300 dark:border-emerald-500/40 text-emerald-800 dark:text-emerald-300 font-medium flex items-center gap-2 cursor-default">
                    <svg class="w-4 h-4 opacity-60 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                    {{ $classes->first()?->name ?? 'Your Class' }}
                </div>
                <input type="hidden" name="class_id" value="{{ $scopeClassId }}">
                @else
                <select name="class_id" id="crClassSel" class="form-input w-full" required>
                    <option value="">Select class…</option>
                    @foreach($bands as $band)
                    @foreach($classesByBand[$band['key']] ?? [] as $c)
                    <option value="{{ $c->id }}"
                            data-band="{{ $band['key'] }}"
                            {{ request('class_id')==$c->id?'selected':'' }}>
                        {{ $c->name }}
                    </option>
                    @endforeach
                    @endforeach
                </select>
                @endif
            </div>

            <div class="flex items-end">
                <button type="submit" class="btn-primary w-full">View Results</button>
            </div>
        </form>
    </div>

    @include('admin.grades.partials._filter-utils')
    <script>filterUtils.init('crYearSel', 'crTermSel', 'crBandSel', 'crClassSel');</script>

    @if(!empty($summary))

    {{-- KPI tiles --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        @foreach([
            ['Class Average',  $summary['class_average'].'%', 'bg-blue-50 dark:bg-blue-500/10 text-blue-700 dark:text-blue-400'],
            ['Highest Score',  $summary['highest'].'%',       'bg-emerald-50 dark:bg-emerald-500/10 text-emerald-700 dark:text-emerald-400'],
            ['Lowest Score',   $summary['lowest'].'%',        'bg-red-50 dark:bg-red-500/10 text-red-700 dark:text-red-400'],
            ['Pass Rate',      $summary['pass_rate'].'%',     'bg-amber-50 dark:bg-amber-500/10 text-amber-700 dark:text-amber-400'],
        ] as [$label,$value,$cls])
        <div class="{{ $cls }} rounded-2xl p-4 text-center">
            <p class="text-2xl font-extrabold">{{ $value }}</p>
            <p class="text-xs font-semibold uppercase tracking-wide opacity-70 mt-0.5">{{ $label }}</p>
        </div>
        @endforeach
    </div>

    {{-- Grade distribution --}}
    <div class="card">
        <h3 class="text-sm font-bold text-gray-900 dark:text-white mb-4">Grade Distribution</h3>
        <div class="flex flex-wrap gap-3">
            @foreach($summary['grade_dist'] as $grade => $count)
            <div class="flex flex-col items-center">
                <div class="w-12 h-12 rounded-xl flex items-center justify-center text-sm font-extrabold {{ $gradeColors[$grade] ?? 'bg-gray-100 text-gray-600' }}">
                    {{ $grade }}
                </div>
                <span class="text-xs text-gray-500 mt-1">{{ $count }}</span>
            </div>
            @endforeach
        </div>
    </div>

    {{-- Results table --}}
    <div class="card p-0 overflow-hidden">
        <div class="px-5 py-4 border-b border-gray-100 dark:border-white/5 flex items-center justify-between">
            <h3 class="text-sm font-bold text-gray-900 dark:text-white">Student Rankings</h3>
            <span class="text-xs text-gray-400">{{ count($summary['students']) }} students</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 dark:bg-white/2">
                    <tr>
                        <th class="text-left px-4 py-3 text-xs font-bold text-gray-500 uppercase">Pos</th>
                        <th class="text-left px-4 py-3 text-xs font-bold text-gray-500 uppercase">Student</th>
                        <th class="text-center px-4 py-3 text-xs font-bold text-gray-500 uppercase">Total</th>
                        <th class="text-center px-4 py-3 text-xs font-bold text-gray-500 uppercase">Average</th>
                        <th class="text-center px-4 py-3 text-xs font-bold text-gray-500 uppercase">Subjects</th>
                        <th class="text-center px-4 py-3 text-xs font-bold text-gray-500 uppercase">Passed</th>
                        <th class="text-center px-4 py-3 text-xs font-bold text-gray-500 uppercase">Failed</th>
                        <th class="text-center px-4 py-3 text-xs font-bold text-gray-500 uppercase">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50 dark:divide-white/3">
                    @foreach($summary['students'] as $i => $row)
                    @php
                        $avg   = $row['average'];
                        $cls   = $avg>=70?'text-emerald-600 bg-emerald-50':($avg>=50?'text-amber-600 bg-amber-50':'text-red-600 bg-red-50');
                        $medal = $i===0?'🥇':($i===1?'🥈':($i===2?'🥉':''));
                    @endphp
                    <tr class="hover:bg-gray-50/50 dark:hover:bg-white/2 transition-colors">
                        <td class="px-4 py-3 font-extrabold text-gray-900 dark:text-white">
                            {{ $medal }} {{ $i + 1 }}
                        </td>
                        <td class="px-4 py-3">
                            <p class="font-semibold text-gray-900 dark:text-white">{{ $row['student']?->full_name }}</p>
                            <p class="text-xs text-gray-400 font-mono">{{ $row['student']?->index_number }}</p>
                        </td>
                        <td class="px-4 py-3 text-center font-bold text-gray-900 dark:text-white">{{ $row['total'] }}</td>
                        <td class="px-4 py-3 text-center">
                            <span class="text-xs font-bold px-2 py-0.5 rounded-lg {{ $cls }}">{{ $row['average'] }}%</span>
                        </td>
                        <td class="px-4 py-3 text-center text-gray-600 dark:text-gray-400">{{ $row['subjects'] }}</td>
                        <td class="px-4 py-3 text-center text-emerald-600 font-semibold">{{ $row['passed'] }}</td>
                        <td class="px-4 py-3 text-center text-red-500 font-semibold">{{ $row['failed'] }}</td>
                        <td class="px-4 py-3 text-center">
                            <a href="{{ route('admin.grades.transcript', $row['student']) }}"
                               class="text-xs text-emerald-600 dark:text-emerald-400 hover:underline font-semibold">Transcript</a>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    @endif
</div>
@endsection
