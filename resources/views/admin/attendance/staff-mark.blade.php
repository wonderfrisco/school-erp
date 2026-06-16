@extends('layouts.app')
@section('page_title', 'Mark Staff Attendance')

@section('breadcrumb')
    <a href="{{ route('admin.attendance.staff.index') }}" class="hover:text-primary-600">Staff Attendance</a>
    <span class="mx-2">/</span>
    <span>Mark Register</span>
@endsection

@section('content')
@php
    $dateCarbon = \Carbon\Carbon::parse($date);
    $isToday    = $dateCarbon->isToday();
    $isPast     = $dateCarbon->lt(today());
    $isFuture   = $dateCarbon->gt(today());
@endphp

<div class="space-y-6"
     x-data="{
         rows: @js($staff->map(fn($s) => ['id' => $s->id, 'status' => $existing[$s->id] ?? 'present'])->values()),
         get present() { return this.rows.filter(r => r.status === 'present').length; },
         get absent()  { return this.rows.filter(r => r.status === 'absent').length; },
         get late()    { return this.rows.filter(r => r.status === 'late').length; },
         get excused() { return this.rows.filter(r => r.status === 'excused').length; },
         markAll(status) {
             this.rows.forEach(r => r.status = status);
             document.querySelectorAll('.status-select').forEach(s => s.value = status);
         },
         updateRow(id, status) {
             const r = this.rows.find(r => r.id == id);
             if (r) r.status = status;
         }
     }">

{{-- ── Header ── --}}
<div class="flex flex-wrap items-start justify-between gap-4">
    <div class="flex items-center gap-4">
        <div class="w-12 h-12 rounded-2xl flex items-center justify-center shadow-sm flex-shrink-0"
             style="background:linear-gradient(135deg,#0891b2,#0ea5e9)">
            <svg class="w-6 h-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
            </svg>
        </div>
        <div>
            <h1 class="text-2xl font-extrabold text-gray-900 dark:text-white leading-tight">Staff Attendance Register</h1>
            <p class="text-sm text-gray-400 mt-0.5">
                {{ $term->name }} &mdash; {{ $term->academicYear?->name }}
                &nbsp;&middot;&nbsp;
                <span class="{{ $isToday ? 'text-emerald-600 dark:text-emerald-400 font-semibold' : ($isFuture ? 'text-amber-600' : '') }}">
                    {{ $dateCarbon->format('l, d F Y') }}
                    @if($isToday) (Today) @elseif($isPast) (Backdated) @elseif($isFuture) (Future) @endif
                </span>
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
        Cancel
    </a>
</div>

@if($isFuture)
<div class="flex items-center gap-3 px-4 py-3 rounded-xl bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800 text-amber-700 dark:text-amber-400 text-sm">
    <svg class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
    </svg>
    <strong>Warning:</strong>&nbsp; You are recording attendance for a future date.
</div>
@endif

@if($isPast)
<div class="flex items-center gap-3 px-4 py-3 rounded-xl bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-800 text-blue-700 dark:text-blue-400 text-sm">
    <svg class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
    </svg>
    Backdated entry &mdash; recording for {{ $dateCarbon->diffForHumans() }}.
</div>
@endif

{{-- ── Live counter bar ── --}}
<div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm overflow-hidden">
    <div class="h-1" style="background:linear-gradient(to right,#0891b2,#0ea5e9)"></div>
    <div class="px-5 py-3 flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-1 text-[10px] font-bold text-gray-400 uppercase tracking-widest">
            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
            </svg>
            {{ $staff->count() }} staff
        </div>
        <div class="flex flex-wrap gap-2 text-xs font-semibold">
            <span class="px-2.5 py-1 rounded-full" style="background:rgba(16,185,129,.1);color:#10b981">
                <span x-text="present"></span> Present
            </span>
            <span class="px-2.5 py-1 rounded-full" style="background:rgba(239,68,68,.1);color:#ef4444">
                <span x-text="absent"></span> Absent
            </span>
            <span class="px-2.5 py-1 rounded-full" style="background:rgba(245,158,11,.1);color:#f59e0b">
                <span x-text="late"></span> Late
            </span>
            <span class="px-2.5 py-1 rounded-full" style="background:rgba(99,102,241,.1);color:#6366f1">
                <span x-text="excused"></span> Excused
            </span>
        </div>
        <div class="flex items-center gap-2 text-xs">
            <span class="text-gray-400 font-medium">Mark all:</span>
            <button type="button" @click="markAll('present')"
                    class="px-2.5 py-1 rounded-lg font-semibold bg-emerald-50 dark:bg-emerald-900/20 text-emerald-700 dark:text-emerald-400 hover:bg-emerald-100 transition-colors">
                Present
            </button>
            <button type="button" @click="markAll('absent')"
                    class="px-2.5 py-1 rounded-lg font-semibold bg-red-50 dark:bg-red-900/20 text-red-600 dark:text-red-400 hover:bg-red-100 transition-colors">
                Absent
            </button>
            <button type="button" @click="markAll('late')"
                    class="px-2.5 py-1 rounded-lg font-semibold bg-amber-50 dark:bg-amber-900/20 text-amber-700 dark:text-amber-400 hover:bg-amber-100 transition-colors">
                Late
            </button>
        </div>
    </div>
</div>

{{-- ── Register form ── --}}
<form method="POST" action="{{ route('admin.attendance.staff.mark.store') }}">
    @csrf
    <input type="hidden" name="term_id"          value="{{ $term->id }}">
    <input type="hidden" name="academic_year_id" value="{{ $term->academic_year_id }}">
    <input type="hidden" name="date"             value="{{ $date }}">

    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm overflow-hidden">
        <div class="divide-y divide-gray-50 dark:divide-white/[0.04]">
            @foreach($staff as $s)
            @php $cur = $existing[$s->id] ?? 'present'; @endphp
            <div class="flex items-center gap-4 px-5 py-3.5 hover:bg-gray-50 dark:hover:bg-white/[0.02] transition-colors">
                {{-- Avatar --}}
                <div class="w-9 h-9 rounded-full flex items-center justify-center text-xs font-bold text-white flex-shrink-0"
                     :style="`background:${rows.find(r => r.id == {{ $s->id }})?.status === 'present' ? '#10b981' : rows.find(r => r.id == {{ $s->id }})?.status === 'absent' ? '#ef4444' : rows.find(r => r.id == {{ $s->id }})?.status === 'late' ? '#f59e0b' : '#6366f1'}`">
                    {{ strtoupper(substr($s->full_name, 0, 1)) }}
                </div>

                {{-- Name + dept --}}
                <div class="flex-1 min-w-0">
                    <p class="text-sm font-medium text-gray-900 dark:text-white truncate">{{ $s->full_name }}</p>
                    <p class="text-xs text-gray-400">{{ $s->department?->name ?? 'No dept.' }}</p>
                </div>

                {{-- Status select --}}
                <select name="attendance[{{ $s->id }}][status]"
                        class="status-select form-input text-sm py-1.5 w-28 flex-shrink-0"
                        @change="updateRow({{ $s->id }}, $event.target.value)">
                    <option value="present" {{ $cur === 'present' ? 'selected' : '' }}>Present</option>
                    <option value="absent"  {{ $cur === 'absent'  ? 'selected' : '' }}>Absent</option>
                    <option value="late"    {{ $cur === 'late'    ? 'selected' : '' }}>Late</option>
                    <option value="excused" {{ $cur === 'excused' ? 'selected' : '' }}>Excused</option>
                </select>

                {{-- Note --}}
                <input type="text" name="attendance[{{ $s->id }}][notes]"
                       class="form-input text-sm py-1.5 flex-shrink-0 hidden md:block"
                       style="width:160px"
                       placeholder="Note (optional)…">
            </div>
            @endforeach
        </div>
    </div>

    <div class="flex justify-end gap-3 mt-4">
        <a href="{{ route('admin.attendance.staff.index') }}"
           class="inline-flex items-center gap-1.5 px-5 py-2.5 rounded-xl text-sm font-semibold
                  bg-gray-100 dark:bg-white/10 text-gray-600 dark:text-gray-300
                  hover:bg-gray-200 dark:hover:bg-white/15 transition-colors">
            Cancel
        </a>
        <button type="submit"
                class="inline-flex items-center gap-2 px-6 py-2.5 rounded-xl text-sm font-bold text-white shadow-sm transition-opacity"
                style="background:linear-gradient(135deg,#0891b2,#0ea5e9)"
                onmouseover="this.style.opacity='.9'" onmouseout="this.style.opacity='1'">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
            </svg>
            Save Attendance
        </button>
    </div>
</form>

</div>
@endsection
