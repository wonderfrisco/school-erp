@extends('layouts.app')
@section('page_title', 'Staff Attendance Summary')

@section('breadcrumb')
    <a href="{{ route('admin.attendance.staff.index') }}" class="hover:text-primary-600">Staff Attendance</a>
    <span class="mx-2">/</span>
    <span>Summary</span>
@endsection

@section('content')
<div class="space-y-6" x-data="{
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

{{-- ── Page header ── --}}
<div class="flex flex-wrap items-start justify-between gap-4">
    <div class="flex items-center gap-4">
        <div class="w-12 h-12 rounded-2xl flex items-center justify-center shadow-sm flex-shrink-0"
             style="background:linear-gradient(135deg,#0891b2,#0ea5e9)">
            <svg class="w-6 h-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
            </svg>
        </div>
        <div>
            <h1 class="text-2xl font-extrabold text-gray-900 dark:text-white leading-tight">Staff Attendance Summary</h1>
            <p class="text-sm text-gray-400 mt-0.5">
                {{ $term->name }} &mdash; {{ $term->academicYear?->name }}
                &nbsp;&middot;&nbsp; {{ $totalDays }} school day{{ $totalDays != 1 ? 's' : '' }} recorded
            </p>
        </div>
    </div>
    <a href="{{ route('admin.attendance.staff.index') }}"
       class="inline-flex items-center gap-1.5 text-xs font-semibold px-3.5 py-2 rounded-xl
              bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700
              text-gray-500 dark:text-gray-400 hover:border-gray-300 transition-colors shadow-sm">
        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
        </svg>
        Back
    </a>
</div>

{{-- ── Filters ── --}}
<div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm overflow-hidden">
    <div class="h-1" style="background:linear-gradient(to right,#0891b2,#0ea5e9)"></div>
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
            <div class="flex items-end">
                <a href="{{ route('admin.attendance.staff.summary') }}?term_id={{ $termId }}&year_id={{ $yearId }}"
                   class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl text-sm font-semibold
                          bg-gray-100 dark:bg-white/10 text-gray-500 dark:text-gray-400
                          hover:bg-gray-200 dark:hover:bg-white/15 transition-colors">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                    </svg>
                    Refresh
                </a>
            </div>
        </div>
    </form>
</div>

{{-- ── Stat cards ── --}}
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
    @php
        $statCards = [
            ['label'=>'Total Staff',     'value'=>$rows->count(),  'color'=>'#0891b2', 'bg'=>'rgba(8,145,178,.1)',
             'icon'=>'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z'],
            ['label'=>'School Days',     'value'=>$totalDays,      'color'=>'#6366f1', 'bg'=>'rgba(99,102,241,.1)',
             'icon'=>'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z'],
            ['label'=>'Overall Rate',    'value'=>$overallPct.'%', 'color'=>$overallPct >= 85 ? '#10b981' : ($overallPct >= 70 ? '#f59e0b' : '#ef4444'),
             'bg'=>$overallPct >= 85 ? 'rgba(16,185,129,.1)' : ($overallPct >= 70 ? 'rgba(245,158,11,.1)' : 'rgba(239,68,68,.1)'),
             'icon'=>'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z'],
            ['label'=>'At Risk (<75%)',  'value'=>$atRiskCount,    'color'=>$atRiskCount > 0 ? '#ef4444' : '#10b981',
             'bg'=>$atRiskCount > 0 ? 'rgba(239,68,68,.1)' : 'rgba(16,185,129,.1)',
             'icon'=>$atRiskCount > 0 ? 'M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z' : 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z'],
        ];
    @endphp
    @foreach($statCards as $card)
    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm p-4 flex items-center gap-3">
        <div class="w-11 h-11 rounded-xl flex items-center justify-center flex-shrink-0" style="background:{{ $card['bg'] }}">
            <svg class="w-5 h-5" style="color:{{ $card['color'] }}" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $card['icon'] }}"/>
            </svg>
        </div>
        <div>
            <p class="text-2xl font-extrabold leading-tight" style="color:{{ $card['color'] }}">{{ $card['value'] }}</p>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">{{ $card['label'] }}</p>
        </div>
    </div>
    @endforeach
</div>

{{-- ── Staff table ── --}}
<div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm overflow-hidden">
    <div class="h-1" style="background:linear-gradient(to right,#0891b2,#0ea5e9)"></div>
    <div class="px-5 py-4 border-b border-gray-100 dark:border-white/[0.06] flex items-center justify-between">
        <h2 class="text-sm font-bold text-gray-800 dark:text-white">Staff Breakdown</h2>
        <span class="text-xs text-gray-400">Sorted by attendance %</span>
    </div>

    @if($rows->isEmpty() || $totalDays === 0)
    <div class="flex flex-col items-center justify-center py-14">
        <div class="w-14 h-14 rounded-2xl flex items-center justify-center mb-3" style="background:rgba(8,145,178,.08)">
            <svg class="w-7 h-7" style="color:#0891b2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                      d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
            </svg>
        </div>
        <p class="text-sm font-medium text-gray-600 dark:text-gray-400">No attendance data for this term</p>
        <p class="text-xs text-gray-400 mt-1">Start marking the register to see summary data</p>
    </div>
    @else
    <div class="overflow-x-auto">
        <table class="school-table">
            <thead>
                <tr>
                    <th class="pl-5">#</th>
                    <th>Staff Member</th>
                    <th>Department</th>
                    <th class="text-center">Present</th>
                    <th class="text-center">Absent</th>
                    <th class="text-center">Late</th>
                    <th class="text-center">Excused</th>
                    <th class="text-center w-44 pr-5">Attendance</th>
                </tr>
            </thead>
            <tbody>
                @foreach($rows as $i => $row)
                @php
                    $atRisk   = $row->pct < 75 && $totalDays > 0;
                    $pctColor = $row->pct >= 85 ? '#10b981' : ($row->pct >= 75 ? '#f59e0b' : '#ef4444');
                    $initial  = strtoupper(substr($row->name, 0, 1));
                @endphp
                <tr class="{{ $atRisk ? 'bg-red-50/50 dark:bg-red-950/20' : '' }}">
                    <td class="pl-5 text-gray-400 text-xs">{{ $i + 1 }}</td>
                    <td>
                        <div class="flex items-center gap-2.5">
                            <div class="w-8 h-8 rounded-full flex items-center justify-center text-xs font-bold text-white flex-shrink-0"
                                 style="background:{{ $pctColor }}">{{ $initial }}</div>
                            <span class="font-medium text-sm text-gray-900 dark:text-white">{{ $row->name }}</span>
                            @if($atRisk)
                            <span class="text-[10px] font-bold px-1.5 py-0.5 rounded-full bg-red-100 text-red-600 dark:bg-red-900/30 dark:text-red-400">
                                At Risk
                            </span>
                            @endif
                        </div>
                    </td>
                    <td class="text-sm text-gray-500 dark:text-gray-400">{{ $row->department }}</td>
                    <td class="text-center">
                        <span class="text-sm font-semibold text-emerald-600 dark:text-emerald-400">{{ $row->present }}</span>
                    </td>
                    <td class="text-center">
                        <span class="text-sm font-semibold {{ $row->absent > 0 ? 'text-red-500' : 'text-gray-400' }}">{{ $row->absent }}</span>
                    </td>
                    <td class="text-center">
                        <span class="text-sm font-semibold {{ $row->late > 0 ? 'text-amber-500' : 'text-gray-400' }}">{{ $row->late }}</span>
                    </td>
                    <td class="text-center">
                        <span class="text-sm font-semibold {{ $row->excused > 0 ? 'text-indigo-500' : 'text-gray-400' }}">{{ $row->excused }}</span>
                    </td>
                    <td class="text-center pr-5">
                        <div class="flex items-center gap-2 justify-center">
                            <div class="flex-1 max-w-[80px] h-1.5 rounded-full overflow-hidden" style="background:#e5e7eb">
                                <div class="h-full rounded-full transition-all" style="width:{{ min(100,$row->pct) }}%;background:{{ $pctColor }}"></div>
                            </div>
                            <span class="text-xs font-bold w-9 text-right" style="color:{{ $pctColor }}">{{ $row->pct }}%</span>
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
@endsection
