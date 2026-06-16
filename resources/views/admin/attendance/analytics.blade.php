@extends('layouts.app')
@section('page_title', 'Attendance Analytics')

@section('breadcrumb')
    <a href="{{ route('admin.attendance.index') }}" class="text-gray-500 hover:text-gray-700 dark:text-gray-400">Attendance</a>
    <span class="mx-2 text-gray-400">/</span>
    <span class="text-gray-700 dark:text-gray-300">Analytics</span>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4/dist/chart.umd.min.js"></script>
@endpush

@section('content')
@php
    $totalPresent = array_sum(array_column($monthlyTrend, 'present'));
    $totalAbsent  = array_sum(array_column($monthlyTrend, 'absent'));
    $totalLate    = array_sum(array_column($monthlyTrend, 'late'));
    $totalExcused = array_sum(array_column($monthlyTrend, 'excused'));
    $totalRecords = $totalPresent + $totalAbsent + $totalLate + $totalExcused;
    $overallRate  = $totalRecords > 0 ? round($totalPresent / $totalRecords * 100) : 0;
    $rateColor    = $overallRate >= 85 ? '#10b981' : ($overallRate >= 70 ? '#f59e0b' : '#ef4444');
    $atRisk       = isset($chronicStudents) ? $chronicStudents->count() : 0;
@endphp

<div class="space-y-6">

    {{-- Page header --}}
    <div class="flex items-center gap-4">
        <div class="w-12 h-12 rounded-2xl flex items-center justify-center flex-shrink-0"
             style="background:linear-gradient(135deg,#0ea5e9,#6366f1)">
            <svg class="w-6 h-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
            </svg>
        </div>
        <div>
            <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Attendance Analytics</h1>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">
                Trends, class breakdown, and chronic absenteeism
                @if($term) &mdash; <span class="font-medium text-gray-700 dark:text-gray-300">{{ $term->name }}, {{ $term->academicYear->name }}</span>@endif
            </p>
        </div>
    </div>

    {{-- Year / Term filter --}}
    <form method="GET" class="card p-4"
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
                  this.$nextTick(() => this.$refs.form.submit());
              }
          }" x-ref="form">
        <div class="flex items-end gap-4 flex-wrap">
            <div class="w-5 h-5 text-gray-400 flex-shrink-0 mb-2 self-end">
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2a1 1 0 01-.293.707L13 13.414V19a1 1 0 01-.553.894l-4 2A1 1 0 017 21v-7.586L3.293 6.707A1 1 0 013 6V4z"/></svg>
            </div>
            <div class="flex-1 min-w-[180px]">
                <label class="form-label">Academic Year</label>
                <select name="year_id" class="form-input w-full"
                        x-model="yearId" @change="onYearChange()">
                    @foreach($academicYears as $y)
                    <option value="{{ $y->id }}">{{ $y->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex-1 min-w-[180px]">
                <label class="form-label">Term</label>
                <select name="term_id" class="form-input w-full"
                        x-model="termId" @change="$refs.form.submit()">
                    <option value="">Select term…</option>
                    <template x-for="t in filteredTerms" :key="t.id">
                        <option :value="t.id" x-text="t.name" :selected="String(t.id) === String(termId)"></option>
                    </template>
                </select>
            </div>
        </div>
    </form>

    @if(!$term)
    <div class="card text-center py-16">
        <div class="w-14 h-14 rounded-full bg-gray-100 dark:bg-gray-700 flex items-center justify-center mx-auto mb-3">
            <svg class="w-7 h-7 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
            </svg>
        </div>
        <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Select a term to view analytics</p>
    </div>
    @else

    {{-- Stat cards --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        {{-- School Days --}}
        <div class="card p-4 flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl flex items-center justify-center flex-shrink-0" style="background:rgba(99,102,241,.12)">
                <svg class="w-5 h-5" style="color:#6366f1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                </svg>
            </div>
            <div>
                <p class="text-xs text-gray-500 dark:text-gray-400">School Days</p>
                <p class="text-2xl font-bold text-gray-900 dark:text-white">{{ $totalDays }}</p>
            </div>
        </div>
        {{-- Overall Rate --}}
        <div class="card p-4 flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl flex items-center justify-center flex-shrink-0"
                 style="background:{{ $overallRate >= 85 ? 'rgba(16,185,129,.12)' : ($overallRate >= 70 ? 'rgba(245,158,11,.12)' : 'rgba(239,68,68,.12)') }}">
                <svg class="w-5 h-5" style="color:{{ $rateColor }}" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>
            <div>
                <p class="text-xs text-gray-500 dark:text-gray-400">Overall Rate</p>
                <p class="text-2xl font-bold" style="color:{{ $rateColor }}">{{ $overallRate }}%</p>
            </div>
        </div>
        {{-- Total Records --}}
        <div class="card p-4 flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl flex items-center justify-center flex-shrink-0" style="background:rgba(14,165,233,.12)">
                <svg class="w-5 h-5" style="color:#0ea5e9" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                </svg>
            </div>
            <div>
                <p class="text-xs text-gray-500 dark:text-gray-400">Attendance Records</p>
                <p class="text-2xl font-bold text-gray-900 dark:text-white">{{ number_format($totalRecords) }}</p>
            </div>
        </div>
        {{-- At Risk --}}
        <div class="card p-4 flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl flex items-center justify-center flex-shrink-0"
                 style="background:{{ $atRisk > 0 ? 'rgba(239,68,68,.12)' : 'rgba(16,185,129,.12)' }}">
                <svg class="w-5 h-5" style="color:{{ $atRisk > 0 ? '#ef4444' : '#10b981' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $atRisk > 0 ? 'M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z' : 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z' }}"/>
                </svg>
            </div>
            <div>
                <p class="text-xs text-gray-500 dark:text-gray-400">At Risk (&lt;75%)</p>
                <p class="text-2xl font-bold" style="color:{{ $atRisk > 0 ? '#ef4444' : '#10b981' }}">{{ $atRisk }}</p>
            </div>
        </div>
    </div>

    {{-- Quick breakdown strip --}}
    @if($totalRecords > 0)
    <div class="card p-4">
        <div class="flex items-center gap-2 mb-3">
            <p class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Term Breakdown</p>
            <span class="text-xs text-gray-400">— {{ number_format($totalRecords) }} total records</span>
        </div>
        <div class="flex rounded-lg overflow-hidden h-3" title="{{ $totalPresent }} present · {{ $totalAbsent }} absent · {{ $totalLate }} late · {{ $totalExcused }} excused">
            @if($totalPresent > 0)<div style="width:{{ round($totalPresent/$totalRecords*100) }}%;background:#10b981" title="Present: {{ $totalPresent }}"></div>@endif
            @if($totalAbsent  > 0)<div style="width:{{ round($totalAbsent/$totalRecords*100) }}%;background:#ef4444"  title="Absent: {{ $totalAbsent }}"></div>@endif
            @if($totalLate    > 0)<div style="width:{{ round($totalLate/$totalRecords*100) }}%;background:#f59e0b"    title="Late: {{ $totalLate }}"></div>@endif
            @if($totalExcused > 0)<div style="width:{{ round($totalExcused/$totalRecords*100) }}%;background:#6366f1" title="Excused: {{ $totalExcused }}"></div>@endif
        </div>
        <div class="flex gap-5 mt-2.5 flex-wrap">
            @foreach([['Present',$totalPresent,'#10b981'],['Absent',$totalAbsent,'#ef4444'],['Late',$totalLate,'#f59e0b'],['Excused',$totalExcused,'#6366f1']] as [$label,$count,$color])
            <div class="flex items-center gap-1.5 text-xs text-gray-600 dark:text-gray-400">
                <span class="w-2.5 h-2.5 rounded-sm flex-shrink-0" style="background:{{ $color }}"></span>
                <span>{{ $label }}</span>
                <span class="font-semibold text-gray-800 dark:text-gray-200">{{ number_format($count) }}</span>
                <span class="text-gray-400">({{ $totalRecords > 0 ? round($count/$totalRecords*100) : 0 }}%)</span>
            </div>
            @endforeach
        </div>
    </div>
    @endif

    {{-- Charts row --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

        {{-- Monthly trend --}}
        <div class="card p-0 overflow-hidden">
            <div class="h-1" style="background:linear-gradient(90deg,#10b981,#6366f1)"></div>
            <div class="p-5">
                <div class="flex items-start justify-between mb-4">
                    <div>
                        <h2 class="text-base font-semibold text-gray-900 dark:text-white">Monthly Trend</h2>
                        <p class="text-xs text-gray-500 mt-0.5">Attendance counts by month</p>
                    </div>
                    <div class="w-8 h-8 rounded-lg flex items-center justify-center" style="background:rgba(99,102,241,.1)">
                        <svg class="w-4 h-4" style="color:#6366f1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 12l3-3 3 3 4-4M8 21l4-4 4 4M3 4h18M4 4h16v12a1 1 0 01-1 1H5a1 1 0 01-1-1V4z"/>
                        </svg>
                    </div>
                </div>
                @if(empty($monthlyTrend))
                <div class="flex flex-col items-center justify-center py-10 text-gray-400">
                    <svg class="w-8 h-8 mb-2 opacity-40" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                    <p class="text-sm">No data for this term yet</p>
                </div>
                @else
                <canvas id="trendChart" height="220"></canvas>
                @endif
            </div>
        </div>

        {{-- Class breakdown --}}
        <div class="card p-0 overflow-hidden">
            <div class="h-1" style="background:linear-gradient(90deg,#0ea5e9,#10b981)"></div>
            <div class="p-5">
                <div class="flex items-start justify-between mb-4">
                    <div>
                        <h2 class="text-base font-semibold text-gray-900 dark:text-white">Attendance % by Class</h2>
                        <p class="text-xs text-gray-500 mt-0.5">Green ≥ 75% &nbsp;·&nbsp; Red &lt; 75%</p>
                    </div>
                    <div class="w-8 h-8 rounded-lg flex items-center justify-center" style="background:rgba(14,165,233,.1)">
                        <svg class="w-4 h-4" style="color:#0ea5e9" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                        </svg>
                    </div>
                </div>
                @if(empty($classBreakdown))
                <div class="flex flex-col items-center justify-center py-10 text-gray-400">
                    <svg class="w-8 h-8 mb-2 opacity-40" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    <p class="text-sm">No data for this term yet</p>
                </div>
                @else
                <canvas id="classChart" height="220"></canvas>
                @endif
            </div>
        </div>
    </div>

    {{-- Chronic absenteeism --}}
    <div class="card p-0 overflow-hidden">
        <div class="h-1" style="background:linear-gradient(90deg,#ef4444,#f59e0b)"></div>
        <div class="p-5">
            <div class="flex items-center justify-between mb-4">
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-xl flex items-center justify-center flex-shrink-0"
                         style="background:{{ $atRisk > 0 ? 'rgba(239,68,68,.1)' : 'rgba(16,185,129,.1)' }}">
                        <svg class="w-4.5 h-4.5 w-5 h-5" style="color:{{ $atRisk > 0 ? '#ef4444' : '#10b981' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $atRisk > 0 ? 'M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z' : 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z' }}"/>
                        </svg>
                    </div>
                    <div>
                        <h2 class="text-base font-semibold text-gray-900 dark:text-white">Chronic Absenteeism</h2>
                        <p class="text-xs text-gray-500 mt-0.5">Students below 75% attendance this term</p>
                    </div>
                </div>
                @if($atRisk > 0)
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold"
                      style="background:rgba(239,68,68,.1);color:#ef4444">
                    <span class="w-1.5 h-1.5 rounded-full bg-red-500 animate-pulse"></span>
                    {{ $atRisk }} at risk
                </span>
                @endif
            </div>

            @if($chronicStudents->isEmpty())
            <div class="flex flex-col items-center justify-center py-10">
                <div class="w-14 h-14 rounded-full flex items-center justify-center mb-3" style="background:rgba(16,185,129,.1)">
                    <svg class="w-7 h-7" style="color:#10b981" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
                <p class="text-sm font-medium text-gray-700 dark:text-gray-300">All students above 75% attendance</p>
                <p class="text-xs text-gray-400 mt-0.5">No chronic absentees this term</p>
            </div>
            @else
            <div class="overflow-x-auto -mx-5">
                <table class="school-table">
                    <thead>
                        <tr>
                            <th class="pl-5">#</th>
                            <th>Student</th>
                            <th>Class</th>
                            <th class="text-center">Days Present</th>
                            <th class="text-center w-48 pr-5">Attendance</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($chronicStudents as $i => $s)
                        @php
                            $pctColor = $s->pct >= 60 ? '#f59e0b' : '#ef4444';
                            $initial  = strtoupper(substr($s->name, 0, 1));
                        @endphp
                        <tr>
                            <td class="pl-5 text-gray-400 text-xs">{{ $i + 1 }}</td>
                            <td>
                                <div class="flex items-center gap-2.5">
                                    <div class="w-7 h-7 rounded-full flex items-center justify-center text-xs font-bold text-white flex-shrink-0"
                                         style="background:{{ $pctColor }}">{{ $initial }}</div>
                                    <span class="font-medium text-gray-900 dark:text-white">{{ $s->name }}</span>
                                </div>
                            </td>
                            <td class="text-gray-500 dark:text-gray-400">{{ $s->class }}</td>
                            <td class="text-center text-sm text-gray-700 dark:text-gray-300">
                                {{ $s->present }} <span class="text-gray-400">/ {{ $totalDays }}</span>
                            </td>
                            <td class="text-center pr-5">
                                <div class="flex items-center gap-2 justify-center">
                                    <div class="flex-1 max-w-[80px] h-1.5 rounded-full overflow-hidden" style="background:#e5e7eb">
                                        <div class="h-full rounded-full transition-all" style="width:{{ min(100,$s->pct) }}%;background:{{ $pctColor }}"></div>
                                    </div>
                                    <span class="text-xs font-bold w-9 text-right" style="color:{{ $pctColor }}">{{ $s->pct }}%</span>
                                </div>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @endif
        </div>
    </div>

    {{-- At-risk students from AttendanceAnalyticsService --}}
    @if($term && isset($atRiskStudents) && $atRiskStudents->isNotEmpty())
    <div class="card p-0 overflow-hidden">
        <div class="h-1" style="background:linear-gradient(90deg,#f97316,#ef4444)"></div>
        <div class="p-5">
            <div class="flex items-center justify-between mb-4">
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-xl flex items-center justify-center flex-shrink-0" style="background:rgba(249,115,22,.1)">
                        <svg class="w-5 h-5" style="color:#f97316" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
                        </svg>
                    </div>
                    <div>
                        <h2 class="text-base font-semibold text-gray-900 dark:text-white">At-Risk Students</h2>
                        <p class="text-xs text-gray-500 mt-0.5">Below 75% or showing declining trend</p>
                    </div>
                </div>
                <a href="{{ route('admin.attendance.alerts.index') }}?term_id={{ $termId }}"
                   class="text-xs font-semibold text-orange-600 hover:text-orange-800 dark:text-orange-400 transition-colors">
                    View Alerts &rarr;
                </a>
            </div>
            <div class="overflow-x-auto -mx-5">
                <table class="school-table">
                    <thead>
                        <tr>
                            <th class="pl-5">Student</th>
                            <th>Class</th>
                            <th class="text-center">Attendance</th>
                            <th class="text-center">Trend</th>
                            <th class="text-center pr-5">Risk</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($atRiskStudents as $s)
                        @php
                            $pct   = $s->pct ?? 0;
                            $trend = $s->trend ?? 'stable';
                            $trendIcon = match($trend) {
                                'declining'  => ['↓','text-red-500'],
                                'improving'  => ['↑','text-emerald-500'],
                                default      => ['→','text-gray-400'],
                            };
                            $pctColor = $pct >= 75 ? '#f59e0b' : '#ef4444';
                        @endphp
                        <tr>
                            <td class="pl-5">
                                <div class="font-medium text-sm text-gray-800 dark:text-white">
                                    {{ $s->student->full_name ?? '—' }}
                                </div>
                                <div class="text-xs text-gray-400">{{ $s->student->index_number ?? '' }}</div>
                            </td>
                            <td class="text-sm text-gray-500">{{ $s->student->class?->name ?? '—' }}</td>
                            <td class="text-center">
                                <div class="flex items-center gap-2 justify-center">
                                    <div class="w-16 h-1.5 rounded-full overflow-hidden" style="background:#e5e7eb">
                                        <div class="h-full rounded-full" style="width:{{ min(100,$pct) }}%;background:{{ $pctColor }}"></div>
                                    </div>
                                    <span class="text-xs font-bold" style="color:{{ $pctColor }}">{{ $pct }}%</span>
                                </div>
                            </td>
                            <td class="text-center">
                                <span class="text-sm font-bold {{ $trendIcon[1] }}">{{ $trendIcon[0] }}</span>
                                <span class="text-xs text-gray-400 ml-0.5">{{ ucfirst($trend) }}</span>
                            </td>
                            <td class="text-center pr-5">
                                @if($pct < 50)
                                <span class="px-2 py-0.5 text-[10px] font-bold rounded-full bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-400">Critical</span>
                                @elseif($pct < 75)
                                <span class="px-2 py-0.5 text-[10px] font-bold rounded-full bg-orange-100 text-orange-700 dark:bg-orange-900/30 dark:text-orange-400">At Risk</span>
                                @else
                                <span class="px-2 py-0.5 text-[10px] font-bold rounded-full bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400">Watch</span>
                                @endif
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    @endif

    @endif
</div>

@if($term && !empty($monthlyTrend))
<script>
document.addEventListener('DOMContentLoaded', function () {
    const isDark = document.documentElement.classList.contains('dark');
    const gridColor = isDark ? 'rgba(255,255,255,.06)' : 'rgba(0,0,0,.06)';
    const tickColor = isDark ? 'rgba(255,255,255,.35)' : '#9ca3af';

    const trend  = @json($monthlyTrend);
    const months = Object.keys(trend);

    new Chart(document.getElementById('trendChart'), {
        type: 'bar',
        data: {
            labels: months,
            datasets: [
                { label: 'Present', data: months.map(m => trend[m].present), backgroundColor: '#10b981', borderRadius: 3 },
                { label: 'Absent',  data: months.map(m => trend[m].absent),  backgroundColor: '#ef4444', borderRadius: 3 },
                { label: 'Late',    data: months.map(m => trend[m].late),    backgroundColor: '#f59e0b', borderRadius: 3 },
                { label: 'Excused', data: months.map(m => trend[m].excused), backgroundColor: '#6366f1', borderRadius: 3 },
            ]
        },
        options: {
            responsive: true,
            plugins: {
                legend: { position: 'bottom', labels: { color: tickColor, boxWidth: 10, padding: 14, font: { size: 11 } } }
            },
            scales: {
                x: { stacked: true, grid: { color: gridColor }, ticks: { color: tickColor, font: { size: 11 } } },
                y: { stacked: true, beginAtZero: true, grid: { color: gridColor }, ticks: { color: tickColor, font: { size: 11 } } }
            }
        }
    });

    @if(!empty($classBreakdown))
    const breakdown = @json($classBreakdown);
    const classes   = Object.keys(breakdown);

    new Chart(document.getElementById('classChart'), {
        type: 'bar',
        data: {
            labels: classes,
            datasets: [{
                label: 'Attendance %',
                data: classes.map(c => breakdown[c].pct),
                backgroundColor: classes.map(c => breakdown[c].pct >= 75 ? '#10b981' : '#ef4444'),
                borderRadius: 4,
            }]
        },
        options: {
            responsive: true,
            plugins: { legend: { display: false } },
            scales: {
                x: { grid: { color: gridColor }, ticks: { color: tickColor, font: { size: 11 } } },
                y: { beginAtZero: true, max: 100, grid: { color: gridColor },
                     ticks: { color: tickColor, font: { size: 11 }, callback: v => v + '%' } }
            }
        }
    });
    @endif
});
</script>
@endif

@endsection
