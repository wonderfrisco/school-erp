@extends('layouts.app')
@section('page_title', 'Attendance Heatmap')

@section('breadcrumb')
    <a href="{{ route('admin.attendance.index') }}" class="hover:text-primary-600">Attendance</a>
    <span class="mx-2">/</span>
    <span>Heatmap</span>
@endsection

@push('styles')
<style>
.hm-cell {
    width:32px; height:32px; border-radius:6px;
    display:flex; align-items:center; justify-content:center;
    font-size:10px; font-weight:700; flex-shrink:0; cursor:default;
    transition:transform .12s, box-shadow .12s;
}
.hm-cell:not(.hm-weekend):not(.hm-out):hover {
    transform:scale(1.25);
    box-shadow:0 4px 14px rgba(0,0,0,.22);
    position:relative; z-index:10;
}
.cell-100 { background:#065f46; color:#a7f3d0; }
.cell-90  { background:#059669; color:#d1fae5; }
.cell-75  { background:#34d399; color:#064e3b; }
.cell-50  { background:#fbbf24; color:#451a03; }
.cell-25  { background:#fb923c; color:#431407; }
.cell-0   { background:#ef4444; color:#fee2e2; }
.cell-nil { background:#f1f5f9; color:#94a3b8; }
.dark .cell-nil { background:#1e293b; color:#475569; }
.hm-weekend { background:transparent; color:#cbd5e1; font-size:9px; }
.dark .hm-weekend { color:#374151; }
.hm-out { opacity:0; pointer-events:none; }
</style>
@endpush

@section('content')
@php
    $recordedDays = count($heatmap);
    $avgPct = $recordedDays > 0 ? (int) round(array_sum(array_column($heatmap, 'pct')) / $recordedDays) : 0;
    $allDates = collect(array_keys($heatmap))->sort()->values();
    $atRiskCount = 0;
    if (!empty($studentHeatmaps)) {
        foreach ($students as $st) {
            $shm = $studentHeatmaps[$st->id] ?? [];
            $tot = count($shm);
            if ($tot > 0 && collect($shm)->filter(fn($s) => $s === 'present')->count() / $tot < 0.75) $atRiskCount++;
        }
    }
    $startDate = \Carbon\Carbon::parse($term->start_date ?? today()->startOfMonth());
    $endDate   = \Carbon\Carbon::parse($term->end_date ?? today());
    $months = collect();
    $cursor = $startDate->copy()->startOfMonth();
    while ($cursor->lte($endDate)) { $months[] = $cursor->copy(); $cursor->addMonth(); }
    $avgColor = $avgPct >= 90 ? '#059669' : ($avgPct >= 75 ? '#10b981' : ($avgPct >= 50 ? '#f59e0b' : '#ef4444'));
@endphp

<div class="space-y-6"
     x-data="{
         yearId: '{{ $yearId }}',
         termId: '{{ $termId }}',
         allTerms: {{ $termsJson }},
         get filteredTerms() {
             if (!this.yearId) return this.allTerms;
             return this.allTerms.filter(t => String(t.year_id) === String(this.yearId));
         },
         onYearChange() {
             const match = this.filteredTerms.find(t => t.active) ?? this.filteredTerms[0];
             this.termId = match ? String(match.id) : '';
             this.$nextTick(() => this.$refs.filterForm.submit());
         }
     }">

{{-- ── Header ── --}}
<div class="flex flex-wrap items-start justify-between gap-4">
    <div class="flex items-center gap-4">
        <div class="w-12 h-12 rounded-2xl flex items-center justify-center shadow-sm flex-shrink-0"
             style="background:linear-gradient(135deg,#7c3aed,#a78bfa)">
            <svg class="w-6 h-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M9 17V7m0 10a2 2 0 01-2 2H5a2 2 0 01-2-2V7a2 2 0 012-2h2a2 2 0 012 2m0 10a2 2 0 002 2h2a2 2 0 002-2M9 7a2 2 0 012-2h2a2 2 0 012 2m0 10V7m0 10a2 2 0 002 2h2a2 2 0 002-2V7a2 2 0 00-2-2h-2a2 2 0 00-2 2"/>
            </svg>
        </div>
        <div>
            <h1 class="text-2xl font-extrabold text-gray-900 dark:text-white leading-tight">Attendance Heatmap</h1>
            <p class="text-sm text-gray-400 mt-0.5">
                {{ $class->name }}
                &nbsp;&middot;&nbsp;
                {{ $term->name }} &mdash; {{ $term->academicYear?->name }}
            </p>
        </div>
    </div>
    <a href="{{ route('admin.attendance.index') }}"
       class="inline-flex items-center gap-1.5 text-xs font-semibold px-3.5 py-2 rounded-xl
              bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700
              text-gray-500 dark:text-gray-400 hover:border-gray-300 transition-colors shadow-sm">
        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
        </svg>
        Attendance
    </a>
</div>

{{-- ── Filters ── --}}
<div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm overflow-hidden">
    <div class="h-1" style="background:linear-gradient(to right,#7c3aed,#a78bfa)"></div>
    <form method="GET" x-ref="filterForm" class="p-5">
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="space-y-1">
                <label class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Academic Year</label>
                <select name="year_id" class="form-input w-full text-sm"
                        x-model="yearId" @change="onYearChange()">
                    <option value="">All Years</option>
                    @foreach($academicYears as $y)
                    <option value="{{ $y->id }}" {{ $yearId == $y->id ? 'selected' : '' }}>{{ $y->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="space-y-1">
                <label class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Term</label>
                <select name="term_id" class="form-input w-full text-sm"
                        x-model="termId" @change="$refs.filterForm.submit()">
                    <option value="">Select term…</option>
                    <template x-for="t in filteredTerms" :key="t.id">
                        <option :value="t.id" x-text="t.name" :selected="String(t.id) === String(termId)"></option>
                    </template>
                </select>
            </div>
            <div class="space-y-1">
                <label class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Class</label>
                <select name="class_id" class="form-input w-full text-sm" onchange="this.form.submit()">
                    @foreach($classes as $c)
                    <option value="{{ $c->id }}" {{ $class->id == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>
    </form>
</div>

{{-- ── Stat cards ── --}}
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
    @php $statCards = [
        ['Recorded Days',   $recordedDays,          '#7c3aed', 'rgba(124,58,237,.1)',
         'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z'],
        ['Avg Attendance',  $avgPct.'%',             $avgColor, 'rgba(16,185,129,.1)',
         'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z'],
        ['Students',        $students->count(),      '#0891b2', 'rgba(8,145,178,.1)',
         'M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z'],
        ['At Risk (<75%)',  $atRiskCount,            $atRiskCount > 0 ? '#ef4444' : '#10b981',
         $atRiskCount > 0 ? 'rgba(239,68,68,.1)' : 'rgba(16,185,129,.1)',
         'M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z'],
    ]; @endphp
    @foreach($statCards as [$label,$value,$color,$bg,$icon])
    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm p-4 flex items-center gap-3">
        <div class="w-10 h-10 rounded-xl flex items-center justify-center flex-shrink-0" style="background:{{ $bg }}">
            <svg class="w-5 h-5" style="color:{{ $color }}" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $icon }}"/>
            </svg>
        </div>
        <div>
            <p class="text-xl font-extrabold leading-tight" style="color:{{ $color }}">{{ $value }}</p>
            <p class="text-xs text-gray-400 mt-0.5">{{ $label }}</p>
        </div>
    </div>
    @endforeach
</div>

{{-- ── Legend ── --}}
<div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm px-5 py-3">
    <div class="flex flex-wrap items-center gap-x-5 gap-y-2">
        <span class="text-[10px] font-bold text-gray-400 uppercase tracking-widest mr-1">Legend</span>
        @foreach([
            ['cell-100','100%'],
            ['cell-90', '90–99%'],
            ['cell-75', '75–89%'],
            ['cell-50', '50–74%'],
            ['cell-25', '25–49%'],
            ['cell-0',  '< 25%'],
            ['cell-nil','No data'],
        ] as [$cls,$lbl])
        <span class="flex items-center gap-1.5 text-xs text-gray-500 dark:text-gray-400">
            <span class="hm-cell {{ $cls }}" style="width:18px;height:18px;font-size:0;border-radius:3px;flex-shrink:0"></span>
            {{ $lbl }}
        </span>
        @endforeach
        <span class="flex items-center gap-1.5 text-xs text-gray-400">
            <span style="width:18px;height:18px;border-radius:3px;background:#f1f5f9;flex-shrink:0;display:inline-block"></span>
            Weekend
        </span>
    </div>
</div>

{{-- ── Calendar ── --}}
<div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm overflow-hidden">
    <div class="h-1" style="background:linear-gradient(to right,#7c3aed,#a78bfa)"></div>
    <div class="px-5 py-4 border-b border-gray-100 dark:border-white/[0.06] flex items-center justify-between">
        <div>
            <h2 class="text-sm font-bold text-gray-800 dark:text-white">Class Attendance Calendar</h2>
            <p class="text-xs text-gray-400 mt-0.5">{{ $class->name }} — hover a day to see details</p>
        </div>
        @if($recordedDays > 0)
        <span class="text-xs font-semibold px-2.5 py-1 rounded-full" style="background:rgba(124,58,237,.1);color:#7c3aed">
            {{ $recordedDays }} day{{ $recordedDays != 1 ? 's' : '' }} recorded
        </span>
        @endif
    </div>

    @if($recordedDays === 0)
    <div class="flex flex-col items-center justify-center py-14">
        <div class="w-14 h-14 rounded-2xl flex items-center justify-center mb-3" style="background:rgba(124,58,237,.08)">
            <svg class="w-7 h-7" style="color:#7c3aed" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                      d="M9 17V7m0 10a2 2 0 01-2 2H5a2 2 0 01-2-2V7a2 2 0 012-2h2a2 2 0 012 2m0 10a2 2 0 002 2h2a2 2 0 002-2M9 7a2 2 0 012-2h2a2 2 0 012 2m0 10V7m0 10a2 2 0 002 2h2a2 2 0 002-2V7a2 2 0 00-2-2h-2a2 2 0 00-2 2"/>
            </svg>
        </div>
        <p class="text-sm font-medium text-gray-500 dark:text-gray-400">No attendance recorded for this term yet</p>
        <p class="text-xs text-gray-400 mt-1">Start marking daily attendance to see the heatmap</p>
    </div>
    @else
    <div class="p-5 grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-8">
        @foreach($months as $month)
        @php
            $monthDays = [];
            for ($day = 1; $day <= $month->daysInMonth; $day++) {
                $date = $month->copy()->setDay($day);
                $key  = $date->format('Y-m-d');
                $monthDays[] = ['date' => $date, 'key' => $key, 'data' => $heatmap[$key] ?? null];
            }
            $daysWithData = collect($monthDays)->filter(fn($d) => !$d['date']->isWeekend() && $d['data']);
            $monthAvg = $daysWithData->count() > 0
                ? (int) round($daysWithData->avg(fn($d) => $d['data']['pct']))
                : null;
            $monthAvgColor = $monthAvg === null ? '#9ca3af' : ($monthAvg >= 90 ? '#059669' : ($monthAvg >= 75 ? '#10b981' : ($monthAvg >= 50 ? '#f59e0b' : '#ef4444')));
            $offset = $month->copy()->startOfMonth()->dayOfWeekIso - 1;
        @endphp
        <div class="space-y-2">
            {{-- Month header --}}
            <div class="flex items-center justify-between mb-1">
                <h3 class="text-sm font-bold text-gray-700 dark:text-gray-300">{{ $month->format('F Y') }}</h3>
                @if($monthAvg !== null)
                <span class="text-[10px] font-bold px-2 py-0.5 rounded-full"
                      style="background:{{ $monthAvgColor }}20;color:{{ $monthAvgColor }}">
                    avg {{ $monthAvg }}%
                </span>
                @else
                <span class="text-[10px] text-gray-400 italic">no data</span>
                @endif
            </div>
            {{-- Day-of-week headers --}}
            <div class="grid gap-0.5" style="grid-template-columns:repeat(7,32px)">
                @foreach(['M','T','W','T','F','S','S'] as $dh)
                <div class="text-center text-[9px] font-bold text-gray-400 pb-0.5" style="width:32px">{{ $dh }}</div>
                @endforeach
                {{-- Offset --}}
                @for($o = 0; $o < $offset; $o++)
                <div style="width:32px;height:32px"></div>
                @endfor
                {{-- Day cells --}}
                @foreach($monthDays as $d)
                @php
                    $date = $d['date'];
                    $data = $d['data'];
                    $inTerm = $date->between($startDate, $endDate);
                    if (!$inTerm) {
                        $cellClass = 'hm-out';
                        $tip = '';
                    } elseif ($date->isWeekend()) {
                        $cellClass = 'hm-weekend';
                        $tip = 'Weekend — ' . $date->format('D d M');
                    } elseif (!$data) {
                        $cellClass = 'cell-nil';
                        $tip = $d['key'] . ': No data';
                    } else {
                        $p = $data['pct'];
                        $cellClass = $p >= 100 ? 'cell-100' : ($p >= 90 ? 'cell-90' : ($p >= 75 ? 'cell-75' : ($p >= 50 ? 'cell-50' : ($p >= 25 ? 'cell-25' : 'cell-0'))));
                        $tip = $d['key'].': '.$p.'%  ·  '.$data['present'].'P / '.$data['absent'].'A / '.$data['late'].'L / '.$data['excused'].'E';
                    }
                @endphp
                <div class="hm-cell {{ $cellClass }}" title="{{ $tip }}">
                    {{ !$inTerm ? '' : $date->day }}
                </div>
                @endforeach
            </div>
        </div>
        @endforeach
    </div>
    @endif
</div>

{{-- ── Per-student matrix ── --}}
@if(!empty($studentHeatmaps) && $allDates->isNotEmpty())
<div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm overflow-hidden">
    <div class="h-1" style="background:linear-gradient(to right,#7c3aed,#a78bfa)"></div>
    <div class="px-5 py-4 border-b border-gray-100 dark:border-white/[0.06] flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-sm font-bold text-gray-800 dark:text-white">Per-Student Breakdown</h2>
            <p class="text-xs text-gray-400 mt-0.5">{{ $allDates->count() }} recorded day{{ $allDates->count() != 1 ? 's' : '' }}</p>
        </div>
        <div class="flex items-center gap-4 text-[10px] font-bold">
            @foreach(['present'=>['#10b981','Present'],'absent'=>['#ef4444','Absent'],'late'=>['#f59e0b','Late'],'excused'=>['#6366f1','Excused']] as $st=>[$c,$lbl])
            <span class="flex items-center gap-1.5" style="color:{{ $c }}">
                <span class="w-3 h-3 rounded-sm" style="background:{{ $c }};display:inline-block"></span>
                {{ $lbl }}
            </span>
            @endforeach
            <span class="flex items-center gap-1.5 text-gray-400">
                <span class="w-3 h-3 rounded-sm bg-gray-200 dark:bg-gray-700 inline-block"></span>
                No data
            </span>
        </div>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full" style="min-width:max-content">
            <thead>
                <tr class="border-b border-gray-100 dark:border-white/[0.06]">
                    <th class="text-left px-5 py-2.5 text-[10px] font-bold text-gray-400 uppercase tracking-widest
                               sticky left-0 bg-white dark:bg-gray-800 z-10 whitespace-nowrap" style="min-width:200px">
                        Student
                    </th>
                    @foreach($allDates as $d)
                    <th class="py-2 px-px text-[9px] font-normal text-gray-400 text-center"
                        style="min-width:16px;writing-mode:vertical-rl;transform:rotate(180deg);max-height:52px;white-space:nowrap">
                        {{ \Carbon\Carbon::parse($d)->format('d/m') }}
                    </th>
                    @endforeach
                    <th class="px-5 py-2.5 text-[10px] font-bold text-gray-400 uppercase tracking-widest text-right
                               sticky right-0 bg-white dark:bg-gray-800 z-10 whitespace-nowrap">
                        Rate
                    </th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50 dark:divide-white/[0.04]">
                @foreach($students as $student)
                @php
                    $shm     = $studentHeatmaps[$student->id] ?? [];
                    $present = collect($shm)->filter(fn($s) => $s === 'present')->count();
                    $total   = count($shm);
                    $pct     = $total > 0 ? (int) round(($present / $total) * 100) : 0;
                    $pc      = $pct >= 90 ? '#059669' : ($pct >= 75 ? '#10b981' : ($pct >= 50 ? '#f59e0b' : '#ef4444'));
                @endphp
                <tr class="hover:bg-gray-50 dark:hover:bg-white/[0.02] transition-colors {{ $pct < 75 && $total > 0 ? 'bg-red-50/40 dark:bg-red-950/20' : '' }}">
                    <td class="px-5 py-2 sticky left-0 bg-inherit z-10">
                        <div class="flex items-center gap-2.5 whitespace-nowrap">
                            <div class="w-7 h-7 rounded-full flex items-center justify-center text-[10px] font-bold text-white flex-shrink-0"
                                 style="background:{{ $pc }}">
                                {{ strtoupper(substr($student->full_name, 0, 1)) }}
                            </div>
                            <span class="text-sm font-medium text-gray-800 dark:text-white">{{ $student->full_name }}</span>
                            @if($pct < 75 && $total > 0)
                            <span class="text-[9px] font-bold px-1.5 py-0.5 rounded-full bg-red-100 text-red-600 dark:bg-red-900/30 dark:text-red-400">
                                At Risk
                            </span>
                            @endif
                        </div>
                    </td>
                    @foreach($allDates as $d)
                    @php
                        $status = $shm[$d] ?? null;
                        $dotColor = match($status) {
                            'present' => '#10b981',
                            'absent'  => '#ef4444',
                            'late'    => '#f59e0b',
                            'excused' => '#6366f1',
                            default   => null,
                        };
                    @endphp
                    <td class="py-2 px-px text-center"
                        title="{{ $student->full_name }} — {{ \Carbon\Carbon::parse($d)->format('d M') }}: {{ $status ?? 'no data' }}">
                        <div class="w-3.5 h-3.5 rounded-sm mx-auto"
                             style="background:{{ $dotColor ?? 'rgba(148,163,184,.2)' }}"></div>
                    </td>
                    @endforeach
                    <td class="px-5 py-2 sticky right-0 bg-inherit z-10">
                        <div class="flex items-center justify-end gap-2">
                            <div class="w-14 h-1.5 rounded-full overflow-hidden hidden sm:block" style="background:#e5e7eb">
                                <div class="h-full rounded-full" style="width:{{ $pct }}%;background:{{ $pc }}"></div>
                            </div>
                            <span class="text-xs font-bold whitespace-nowrap" style="color:{{ $pc }}">{{ $pct }}%</span>
                        </div>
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
