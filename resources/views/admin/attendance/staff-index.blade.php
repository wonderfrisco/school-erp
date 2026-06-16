@extends('layouts.app')
@section('page_title', 'Staff Attendance')

@section('breadcrumb')
    <a href="{{ route('admin.attendance.index') }}" class="hover:text-primary-600">Attendance</a>
    <span class="mx-2">/</span>
    <span>Staff</span>
@endsection

@section('content')
@php
    $totalStaff  = $staff->count();
    $pendingCount = $totalStaff - $todayMarked;
    $markedPct   = $totalStaff > 0 ? round($todayMarked / $totalStaff * 100) : 0;
@endphp

<div class="space-y-6" x-data="{
    yearId: '{{ $activeTerm?->academic_year_id ?? '' }}',
    termId: '{{ $activeTerm?->id ?? '' }}',
    allTerms: {{ $termsJson }},
    get filteredTerms() {
        if (!this.yearId) return this.allTerms;
        return this.allTerms.filter(t => String(t.year_id) === String(this.yearId));
    },
    onYearChange() {
        const match = this.filteredTerms.find(t => t.active) ?? this.filteredTerms[0];
        this.termId = match ? String(match.id) : '';
    }
}">

{{-- ── Page header ── --}}
<div class="flex flex-wrap items-start justify-between gap-4">
    <div class="flex items-center gap-4">
        <div class="w-12 h-12 rounded-2xl flex items-center justify-center shadow-sm flex-shrink-0"
             style="background:linear-gradient(135deg,#0891b2,#0ea5e9)">
            <svg class="w-6 h-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
            </svg>
        </div>
        <div>
            <h1 class="text-2xl font-extrabold text-gray-900 dark:text-white leading-tight">Staff Attendance</h1>
            <p class="text-sm text-gray-400 mt-0.5">Track daily attendance for all active staff members.</p>
        </div>
    </div>
    <div class="flex flex-wrap items-center gap-2">
        <a href="{{ route('admin.attendance.index') }}"
           class="inline-flex items-center gap-1.5 text-xs font-semibold px-3.5 py-2 rounded-xl
                  bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700
                  text-gray-500 dark:text-gray-400 hover:border-gray-300 transition-colors shadow-sm">
            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
            </svg>
            Student Attendance
        </a>
        <a href="{{ route('admin.attendance.staff.summary') }}?term_id={{ $activeTerm?->id }}"
           class="inline-flex items-center gap-1.5 text-xs font-semibold px-3.5 py-2 rounded-xl
                  bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700
                  text-gray-500 dark:text-gray-400 hover:border-cyan-400 hover:text-cyan-700
                  dark:hover:border-cyan-500 dark:hover:text-cyan-400 transition-colors shadow-sm">
            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
            </svg>
            Term Summary
        </a>
    </div>
</div>

{{-- ── Today's progress strip ── --}}
<div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm overflow-hidden">
    <div class="h-1" style="background:linear-gradient(to right,#0891b2,#0ea5e9)"></div>
    <div class="px-5 py-4 flex flex-wrap items-center justify-between gap-4">
        <div class="flex items-center gap-4">
            <div>
                <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-0.5">Today — {{ today()->format('l, d F Y') }}</p>
                <p class="text-sm font-bold text-gray-800 dark:text-white">
                    <span style="color:#0891b2">{{ $todayMarked }}</span>
                    <span class="text-gray-400 font-normal">of</span>
                    {{ $totalStaff }}
                    <span class="text-gray-500 font-normal">staff marked</span>
                </p>
            </div>
            <div class="w-36 hidden sm:block">
                <div class="w-full h-2 rounded-full bg-gray-100 dark:bg-white/10 overflow-hidden">
                    <div class="h-full rounded-full transition-all duration-700"
                         style="width:{{ $markedPct }}%;background:linear-gradient(to right,#0891b2,#0ea5e9)"></div>
                </div>
                <p class="text-[10px] text-gray-400 mt-0.5 text-right">{{ $markedPct }}% complete</p>
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-2 text-xs">
            @foreach([
                [$todayPresent,'Present','#10b981','rgba(16,185,129,.1)'],
                [$todayAbsent, 'Absent', '#ef4444','rgba(239,68,68,.1)'],
                [$todayLate,   'Late',   '#f59e0b','rgba(245,158,11,.1)'],
                [$pendingCount,'Pending','#9ca3af','rgba(156,163,175,.1)'],
            ] as [$count,$label,$color,$bg])
            <span class="flex items-center gap-1.5 font-semibold px-2.5 py-1 rounded-full border"
                  style="color:{{ $color }};background:{{ $bg }};border-color:{{ $color }}30">
                <span class="w-1.5 h-1.5 rounded-full" style="background:{{ $color }}"></span>
                {{ $count }} {{ $label }}
            </span>
            @endforeach
        </div>
    </div>
</div>

{{-- ── Open Register form ── --}}
<div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm overflow-hidden">
    <div class="h-1" style="background:linear-gradient(to right,#0891b2,#0ea5e9)"></div>
    <div class="p-5">
        <div class="flex items-center gap-2 mb-4">
            <div class="w-7 h-7 rounded-lg flex items-center justify-center" style="background:rgba(8,145,178,.1)">
                <svg class="w-3.5 h-3.5" style="color:#0891b2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                </svg>
            </div>
            <h2 class="text-sm font-bold text-gray-800 dark:text-white">Open Register</h2>
        </div>

        <form method="GET" action="{{ route('admin.attendance.staff.mark') }}"
              class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">

            {{-- Academic Year --}}
            <div class="space-y-1">
                <label class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">
                    Academic Year <span class="text-red-500">*</span>
                </label>
                <select class="form-input w-full" x-model="yearId" @change="onYearChange()" required>
                    <option value="">Select year…</option>
                    @foreach($academicYears as $year)
                    <option value="{{ $year->id }}">{{ $year->name }}</option>
                    @endforeach
                </select>
            </div>

            {{-- Term --}}
            <div class="space-y-1">
                <label class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">
                    Term <span class="text-red-500">*</span>
                </label>
                <select name="term_id" class="form-input w-full" x-model="termId" required>
                    <option value="">Select term…</option>
                    <template x-for="t in filteredTerms" :key="t.id">
                        <option :value="t.id" x-text="t.name" :selected="String(t.id) === String(termId)"></option>
                    </template>
                </select>
            </div>

            {{-- Date --}}
            <div class="space-y-1">
                <label class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">
                    Date <span class="text-red-500">*</span>
                </label>
                <input type="date" name="date" value="{{ today()->toDateString() }}"
                       max="{{ today()->toDateString() }}" class="form-input w-full" required>
            </div>

            {{-- Submit --}}
            <div class="flex items-end">
                <button type="submit"
                        class="w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl
                               text-sm font-bold text-white shadow-sm"
                        style="background:linear-gradient(135deg,#0891b2,#0ea5e9)"
                        onmouseover="this.style.opacity='.9'" onmouseout="this.style.opacity='1'">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                    </svg>
                    Open Register
                </button>
            </div>
        </form>
    </div>
</div>

{{-- ── Today's staff list ── --}}
<div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm overflow-hidden">
    <div class="h-1" style="background:linear-gradient(to right,#0891b2,#0ea5e9)"></div>
    <div class="px-5 py-4 border-b border-gray-100 dark:border-white/[0.06] flex items-center justify-between">
        <h2 class="text-sm font-bold text-gray-800 dark:text-white">All Staff — Today</h2>
        <span class="text-xs text-gray-400">{{ $totalStaff }} members</span>
    </div>

    @if($todayMarked === 0)
    <div class="flex flex-col items-center justify-center py-12">
        <div class="w-14 h-14 rounded-2xl flex items-center justify-center mb-3" style="background:rgba(8,145,178,.08)">
            <svg class="w-7 h-7" style="color:#0891b2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                      d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
            </svg>
        </div>
        <p class="text-sm font-medium text-gray-600 dark:text-gray-400">No staff attendance recorded today</p>
        <p class="text-xs text-gray-400 mt-1">Use the form above to open today's register</p>
    </div>
    @else
    <div class="divide-y divide-gray-50 dark:divide-white/[0.04]">
        @foreach($staff as $s)
        @php
            $status = $today[$s->id] ?? null;
            $statusConfig = match($status) {
                'present' => ['bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400', '#10b981'],
                'absent'  => ['bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-400', '#ef4444'],
                'late'    => ['bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400', '#f59e0b'],
                'excused' => ['bg-indigo-100 text-indigo-700 dark:bg-indigo-900/30 dark:text-indigo-400', '#6366f1'],
                default   => ['bg-gray-100 text-gray-500 dark:bg-white/10 dark:text-gray-400', '#9ca3af'],
            };
            [$badgeCls, $dotColor] = $statusConfig;
        @endphp
        <div class="flex items-center gap-3 px-5 py-3 hover:bg-gray-50 dark:hover:bg-white/[0.02] transition-colors">
            <div class="w-9 h-9 rounded-full flex items-center justify-center text-xs font-bold text-white flex-shrink-0"
                 style="background:{{ $dotColor }}">
                {{ strtoupper(substr($s->full_name, 0, 1)) }}
            </div>
            <div class="flex-1 min-w-0">
                <p class="text-sm font-medium text-gray-900 dark:text-white truncate">{{ $s->full_name }}</p>
                <p class="text-xs text-gray-400">{{ $s->department?->name ?? 'No dept.' }}</p>
            </div>
            @if($status)
            <span class="text-xs font-semibold px-2.5 py-1 rounded-full {{ $badgeCls }}">
                {{ ucfirst($status) }}
            </span>
            @else
            <span class="text-xs text-gray-300 dark:text-gray-600 italic">Not marked</span>
            @endif
        </div>
        @endforeach
    </div>
    @endif
</div>

</div>
@endsection
