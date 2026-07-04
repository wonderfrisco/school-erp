@extends('layouts.app')
@section('page_title', 'Attendance')

@section('breadcrumb')
    <span class="text-gray-700 dark:text-gray-300">Attendance</span>
@endsection

@push('styles')
<style>
.att-card { transition: box-shadow .15s, transform .15s; }
.att-card:hover { box-shadow: 0 6px 24px -4px rgba(0,0,0,.08); transform: translateY(-1px); }
</style>
@endpush

@section('content')
@php
    $activeTerm  = $terms->firstWhere('is_active', true);
    $todayStr    = today()->toDateString();
    $totalCount  = $classes->count();

    // Build per-class summary from pre-loaded data
    $classSummary = $classes->map(function ($class) use ($todayAttendance) {
        $rows    = $todayAttendance->get($class->id, collect());
        $present = (int) ($rows->firstWhere('status', 'present')?->count ?? 0);
        $absent  = (int) ($rows->firstWhere('status', 'absent')?->count  ?? 0);
        $late    = (int) ($rows->firstWhere('status', 'late')?->count    ?? 0);
        $total   = $present + $absent + $late;
        return compact('present', 'absent', 'late', 'total');
    })->values();

    $markedCount = $classSummary->filter(fn($s) => $s['total'] > 0)->count();
    $markedPct   = $totalCount > 0 ? round($markedCount / $totalCount * 100) : 0;
@endphp

<div class="space-y-6">

{{-- ── Page header ── --}}
<div class="flex flex-wrap items-start justify-between gap-4">
    <div class="flex items-center gap-4">
        <div class="w-12 h-12 rounded-2xl flex items-center justify-center shadow-sm flex-shrink-0"
             style="background:linear-gradient(135deg,var(--primary),#0ea5e9)">
            <svg class="w-6 h-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
            </svg>
        </div>
        <div>
            <h1 class="text-2xl font-extrabold text-gray-900 dark:text-white leading-tight">Attendance</h1>
            <p class="text-sm text-gray-400 mt-0.5">Mark and review daily attendance for students and staff.</p>
        </div>
    </div>

    <div class="flex flex-wrap items-center gap-2">
        @can('view_attendance')
        {{-- Alerts badge --}}
        <a href="{{ route('admin.attendance.alerts.index') }}"
           class="relative inline-flex items-center gap-1.5 text-xs font-semibold px-3.5 py-2 rounded-xl
                  bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700
                  text-gray-600 dark:text-gray-300 hover:border-red-400 dark:hover:border-red-500
                  hover:text-red-700 dark:hover:text-red-400 transition-colors shadow-sm">
            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
            </svg>
            Alerts
            @if(!empty($openAlertsCount) && $openAlertsCount > 0)
            <span class="absolute -top-1.5 -right-1.5 w-4 h-4 rounded-full bg-red-500 text-white text-[9px] font-bold flex items-center justify-center">
                {{ $openAlertsCount > 9 ? '9+' : $openAlertsCount }}
            </span>
            @endif
        </a>
        {{-- Excuses --}}
        <a href="{{ route('admin.attendance.excuses.index') }}"
           class="relative inline-flex items-center gap-1.5 text-xs font-semibold px-3.5 py-2 rounded-xl
                  bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700
                  text-gray-600 dark:text-gray-300 hover:border-violet-400 dark:hover:border-violet-500
                  hover:text-violet-700 dark:hover:text-violet-400 transition-colors shadow-sm">
            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
            </svg>
            Excuses
            @if(!empty($pendingExcusesCount) && $pendingExcusesCount > 0)
            <span class="absolute -top-1.5 -right-1.5 w-4 h-4 rounded-full bg-amber-500 text-white text-[9px] font-bold flex items-center justify-center">
                {{ $pendingExcusesCount > 9 ? '9+' : $pendingExcusesCount }}
            </span>
            @endif
        </a>
        <a href="{{ route('admin.attendance.staff.index') }}"
           class="inline-flex items-center gap-1.5 text-xs font-semibold px-3.5 py-2 rounded-xl
                  bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700
                  text-gray-600 dark:text-gray-300 hover:border-teal-400 dark:hover:border-teal-500
                  hover:text-teal-700 dark:hover:text-teal-400 transition-colors shadow-sm">
            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
            </svg>
            Staff Attendance
        </a>
        <a href="{{ route('admin.attendance.analytics') }}"
           class="inline-flex items-center gap-1.5 text-xs font-semibold px-3.5 py-2 rounded-xl
                  bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700
                  text-gray-600 dark:text-gray-300 hover:border-indigo-400 dark:hover:border-indigo-500
                  hover:text-indigo-700 dark:hover:text-indigo-400 transition-colors shadow-sm">
            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
            </svg>
            Analytics
        </a>
        <a href="{{ route('admin.attendance.holidays') }}"
           class="inline-flex items-center gap-1.5 text-xs font-semibold px-3.5 py-2 rounded-xl
                  bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700
                  text-gray-600 dark:text-gray-300 hover:border-amber-400 dark:hover:border-amber-500
                  hover:text-amber-700 dark:hover:text-amber-400 transition-colors shadow-sm">
            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
            </svg>
            Holidays
        </a>
        @endcan
    </div>
</div>

{{-- ── Today's progress strip ── --}}
<div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm overflow-hidden">
    <div class="h-1" style="background:linear-gradient(to right,var(--primary),#0ea5e9)"></div>
    <div class="px-5 py-4 flex flex-wrap items-center justify-between gap-4">
        <div class="flex items-center gap-4">
            <div>
                <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-0.5">Today's Progress</p>
                <p class="text-sm font-bold text-gray-800 dark:text-white">
                    <span style="color:var(--primary)">{{ $markedCount }}</span>
                    <span class="text-gray-400 font-normal">of</span>
                    {{ $totalCount }}
                    <span class="text-gray-500 font-normal">classes marked</span>
                </p>
            </div>
            <div class="w-40 hidden sm:block">
                <div class="w-full h-2 rounded-full bg-gray-100 dark:bg-white/10 overflow-hidden">
                    <div class="h-full rounded-full transition-all duration-700"
                         style="width:{{ $markedPct }}%;background:linear-gradient(to right,var(--primary),#0ea5e9)"></div>
                </div>
                <p class="text-[10px] text-gray-400 mt-0.5 text-right">{{ $markedPct }}% complete</p>
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-2 text-xs">
            <span class="flex items-center gap-1 font-semibold px-2.5 py-1 rounded-full bg-emerald-50 dark:bg-emerald-500/10 text-emerald-700 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-500/20">
                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                {{ $markedCount }} marked
            </span>
            <span class="flex items-center gap-1 font-semibold px-2.5 py-1 rounded-full bg-amber-50 dark:bg-amber-500/10 text-amber-700 dark:text-amber-400 border border-amber-200 dark:border-amber-500/20">
                <span class="w-1.5 h-1.5 rounded-full bg-amber-400"></span>
                {{ $totalCount - $markedCount }} pending
            </span>
            @if($activeTerm)
            <span class="font-semibold px-2.5 py-1 rounded-full bg-indigo-50 dark:bg-indigo-500/10 text-indigo-700 dark:text-indigo-400 border border-indigo-200 dark:border-indigo-500/20">
                {{ $activeTerm->name }} · {{ $activeTerm->academicYear->name }}
            </span>
            @endif
        </div>
    </div>
</div>

{{-- ── Mark Attendance form ── --}}
<div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm overflow-hidden">
    <div class="h-1" style="background:linear-gradient(to right,var(--primary),#0ea5e9)"></div>
    <div class="p-5">
        <div class="flex items-center gap-2 mb-4">
            <div class="w-7 h-7 rounded-lg flex items-center justify-center" style="background:var(--primary)15">
                <svg class="w-3.5 h-3.5" style="color:var(--primary)" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                </svg>
            </div>
            <h2 class="text-sm font-bold text-gray-800 dark:text-white">Open Register</h2>
        </div>

        @php
            $activeYear = $academicYears->firstWhere('is_active', true);
            $activeTerm = $terms->firstWhere('is_active', true);
            // Build terms JSON keyed by academic_year_id for Alpine filtering
            $termsJson = $terms->map(fn($t) => [
                'id'      => $t->id,
                'name'    => $t->name,
                'year_id' => $t->academic_year_id,
                'active'  => (bool) $t->is_active,
            ])->values()->toJson();
        @endphp

        <form method="GET" action="{{ route('admin.attendance.mark') }}"
              class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4"
              x-data="{
                  yearId: '{{ $activeYear?->id ?? '' }}',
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

            {{-- Term (filtered by year) --}}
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

            {{-- Class --}}
            <div class="space-y-1">
                <label class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">
                    Form Class <span class="text-red-500">*</span>
                </label>
                <select name="class_id" class="form-input w-full" required>
                    <option value="">Select class…</option>
                    @foreach($classes as $class)
                    <option value="{{ $class->id }}">{{ $class->name }}</option>
                    @endforeach
                </select>
            </div>

            {{-- Date --}}
            <div class="space-y-1">
                <label class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">
                    Date <span class="text-red-500">*</span>
                </label>
                <input type="date" name="date" value="{{ $todayStr }}"
                       max="{{ $todayStr }}" class="form-input w-full" required>
            </div>

            {{-- Submit --}}
            <div class="flex items-end">
                <button type="submit"
                        class="w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl
                               text-sm font-bold text-white shadow-sm"
                        style="background:linear-gradient(135deg,var(--primary),#0ea5e9)"
                        onmouseover="this.style.opacity='.9'" onmouseout="this.style.opacity='1'">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                    </svg>
                    Open Register
                </button>
            </div>
        </form>

        {{-- Bulk Holiday --}}
        @can('mark_attendance')
        <div class="mt-4 pt-4 border-t border-gray-100 dark:border-white/[0.06]"
             x-data="{ open: false }">
            <button @click="open=!open" type="button"
                    class="inline-flex items-center gap-1.5 text-xs font-semibold text-gray-500 hover:text-amber-600 dark:hover:text-amber-400 transition-colors">
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                </svg>
                Mark School Holiday for All Classes
                <svg class="w-3 h-3 transition-transform" :class="open?'rotate-180':''" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                </svg>
            </button>
            <div x-show="open" x-collapse class="mt-3">
                <form method="POST" action="{{ route('admin.attendance.bulk-holiday') }}"
                      class="flex flex-wrap gap-3 items-end">
                    @csrf
                    <div>
                        <label class="text-[10px] font-bold text-gray-400 uppercase tracking-widest block mb-1">Date</label>
                        <input type="date" name="date" value="{{ today()->toDateString() }}" required
                               class="form-input text-sm">
                    </div>
                    <div>
                        <label class="text-[10px] font-bold text-gray-400 uppercase tracking-widest block mb-1">Term</label>
                        <select name="term_id" required class="form-input text-sm">
                            <option value="">Select term…</option>
                            @foreach($terms as $t)
                            <option value="{{ $t->id }}" {{ $t->is_active ? 'selected' : '' }}>{{ $t->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="flex-1 min-w-48">
                        <label class="text-[10px] font-bold text-gray-400 uppercase tracking-widest block mb-1">Note (optional)</label>
                        <input type="text" name="notes" placeholder="e.g. Independence Day" class="form-input text-sm w-full">
                    </div>
                    <button type="submit"
                            class="px-4 py-2 text-xs font-bold rounded-lg bg-amber-500 text-white hover:bg-amber-600 transition-colors"
                            onclick="return confirm('Mark all classes as excused (holiday) for this date?')">
                        Mark Holiday
                    </button>
                </form>
            </div>
        </div>
        @endcan
    </div>
</div>

{{-- ── Class cards ── --}}
@if($classes->isNotEmpty())
<div>
    <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-3">All Classes — Today</p>
    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
        @foreach($classes as $i => $class)
        @php
            $s       = $classSummary[$i];
            $marked  = $s['total'] > 0;
            $present = $s['present'];
            $absent  = $s['absent'];
            $late    = $s['late'];
            $total   = $s['total'];
            $pPct    = $total > 0 ? round($present / $total * 100) : 0;
            $aPct    = $total > 0 ? round($absent  / $total * 100) : 0;
            $lPct    = $total > 0 ? round($late    / $total * 100) : 0;
            $borderColor = $marked ? '#10b981' : '#f59e0b';
        @endphp
        <div class="att-card bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm overflow-hidden">
            {{-- Colored left border --}}
            <div class="flex">
                <div class="w-1 flex-shrink-0 rounded-l-2xl" style="background:{{ $borderColor }}"></div>
                <div class="flex-1 p-4">
                    {{-- Header row --}}
                    <div class="flex items-start justify-between gap-2 mb-3">
                        @php $enrolled = $enrolledCounts->get($class->id, 0); @endphp
                        <div class="min-w-0">
                            <h3 class="text-sm font-extrabold text-gray-900 dark:text-white truncate">{{ $class->name }}</h3>
                            @if($enrolled)
                            <p class="text-[10px] text-gray-400 mt-0.5">{{ $enrolled }} {{ Str::plural('student', $enrolled) }}</p>
                            @endif
                        </div>
                        @if($marked)
                        <span class="flex-shrink-0 inline-flex items-center gap-1 text-[10px] font-bold px-2 py-0.5 rounded-full"
                              style="background:color-mix(in srgb, var(--primary) 8%, transparent);color:var(--primary);border:1px solid color-mix(in srgb, var(--primary) 20%, transparent)">
                            <svg class="w-2.5 h-2.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/>
                            </svg>
                            Marked
                        </span>
                        @else
                        <span class="flex-shrink-0 inline-flex items-center gap-1 text-[10px] font-bold px-2 py-0.5 rounded-full"
                              style="background:#f59e0b15;color:#d97706;border:1px solid #f59e0b30">
                            <span class="w-1.5 h-1.5 rounded-full bg-amber-400 animate-pulse"></span>
                            Pending
                        </span>
                        @endif
                    </div>

                    {{-- Attendance data --}}
                    @if($marked)
                    <div class="mb-3">
                        {{-- Stacked bar --}}
                        <div class="flex h-1.5 rounded-full overflow-hidden gap-px mb-2">
                            @if($pPct > 0)
                            <div class="rounded-sm" style="width:{{ $pPct }}%;background:var(--primary)"></div>
                            @endif
                            @if($lPct > 0)
                            <div class="rounded-sm" style="width:{{ $lPct }}%;background:#f59e0b"></div>
                            @endif
                            @if($aPct > 0)
                            <div class="rounded-sm" style="width:{{ $aPct }}%;background:#ef4444"></div>
                            @endif
                            @if($total === 0)
                            <div class="rounded-sm w-full" style="background:#e5e7eb"></div>
                            @endif
                        </div>
                        {{-- Stats --}}
                        <div class="flex items-center gap-3">
                            <span class="flex items-center gap-1 text-[11px] font-semibold" style="color:var(--primary)">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                {{ $present }} present
                            </span>
                            @if($absent > 0)
                            <span class="flex items-center gap-1 text-[11px] font-semibold" style="color:#ef4444">
                                <span class="w-1.5 h-1.5 rounded-full bg-red-500"></span>
                                {{ $absent }} absent
                            </span>
                            @endif
                            @if($late > 0)
                            <span class="flex items-center gap-1 text-[11px] font-semibold" style="color:#f59e0b">
                                <span class="w-1.5 h-1.5 rounded-full bg-amber-400"></span>
                                {{ $late }} late
                            </span>
                            @endif
                        </div>
                    </div>
                    @else
                    <p class="text-xs text-gray-400 mb-3">No attendance recorded today</p>
                    @endif

                    {{-- Action buttons --}}
                    <div class="flex items-center gap-2 pt-3 border-t border-gray-100 dark:border-white/[0.06]">
                        <a href="{{ route('admin.attendance.mark') }}?class_id={{ $class->id }}&term_id={{ $activeTerm?->id }}&date={{ $todayStr }}"
                           class="flex-1 inline-flex items-center justify-center gap-1.5 text-[11px] font-bold px-3 py-1.5 rounded-lg text-white transition-opacity"
                           style="background:{{ $marked ? 'var(--primary)' : 'linear-gradient(135deg,var(--primary),#0ea5e9)' }}"
                           onmouseover="this.style.opacity='.85'" onmouseout="this.style.opacity='1'">
                            <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                      d="{{ $marked ? 'M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z' : 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4' }}"/>
                            </svg>
                            {{ $marked ? 'Edit' : 'Mark' }} Today
                        </a>
                        <a href="{{ route('admin.attendance.class', $class) }}?term_id={{ $activeTerm?->id }}"
                           class="inline-flex items-center justify-center gap-1.5 text-[11px] font-semibold px-3 py-1.5 rounded-lg
                                  bg-gray-100 dark:bg-white/10 text-gray-600 dark:text-gray-300
                                  hover:bg-gray-200 dark:hover:bg-white/15 transition-colors">
                            <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                      d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                            </svg>
                            Summary
                        </a>
                        <a href="{{ route('admin.attendance.heatmap') }}?class_id={{ $class->id }}&term_id={{ $activeTerm?->id }}"
                           class="inline-flex items-center justify-center gap-1.5 text-[11px] font-semibold px-3 py-1.5 rounded-lg
                                  bg-gray-100 dark:bg-white/10 text-gray-600 dark:text-gray-300
                                  hover:bg-gray-200 dark:hover:bg-white/15 transition-colors"
                           title="Heatmap">
                            <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zm10 0a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zm10 0a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/>
                            </svg>
                        </a>
                    </div>
                </div>
            </div>
        </div>
        @endforeach
    </div>
</div>
@endif

</div>
@endsection
