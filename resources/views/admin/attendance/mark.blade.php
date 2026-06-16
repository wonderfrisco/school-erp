@extends('layouts.app')
@section('page_title', 'Mark Attendance')

@section('breadcrumb')
    <a href="{{ route('admin.attendance.index') }}" class="hover:text-primary-600">Attendance</a>
    <span class="mx-2">/</span>
    <span>Mark Register</span>
@endsection

@push('styles')
<style>
#qr-reader { border:none !important; }
#qr-reader video { border-radius:.75rem; }

/* Status segmented control */
.seg-wrap {
    display:flex;
    background:#f3f4f6;
    border-radius:12px;
    padding:3px;
    gap:2px;
    flex-shrink:0;
}
.dark .seg-wrap { background:rgba(255,255,255,.06); }
.seg-item { flex:1; cursor:pointer; user-select:none; }
.seg-btn {
    display:flex;
    flex-direction:column;
    align-items:center;
    justify-content:center;
    gap:1px;
    padding:5px 10px;
    border-radius:9px;
    font-size:11px;
    font-weight:800;
    letter-spacing:.03em;
    transition:all .15s cubic-bezier(.4,0,.2,1);
    color:#9ca3af;
    background:transparent;
    line-height:1;
}
.dark .seg-btn { color:#4b5563; }
.seg-btn:hover { color:#374151; background:rgba(255,255,255,.8); }
.dark .seg-btn:hover { color:#d1d5db; background:rgba(255,255,255,.08); }
.seg-btn .seg-icon { font-size:13px; line-height:1; }
.seg-btn.on-present { background:#10b981; color:#fff; box-shadow:0 2px 8px rgba(16,185,129,.45); }
.seg-btn.on-absent  { background:#ef4444; color:#fff; box-shadow:0 2px 8px rgba(239,68,68,.45); }
.seg-btn.on-late    { background:#f59e0b; color:#fff; box-shadow:0 2px 8px rgba(245,158,11,.45); }
.seg-btn.on-excused { background:#6366f1; color:#fff; box-shadow:0 2px 8px rgba(99,102,241,.45); }
</style>
@endpush

@section('content')
@php
    $markDate   = \Carbon\Carbon::parse(request('date'));
    $baseParams = "class_id={$class->id}&term_id={$term->id}&date=" . $markDate->toDateString();
    $isToday    = $markDate->isToday();
    $isFuture   = $markDate->isAfter(today());
    $isPast     = $markDate->lt(today());
    $periods    = [0=>'Daily',1=>'Period 1',2=>'Period 2',3=>'Period 3',4=>'Period 4',
                   5=>'Period 5',6=>'Period 6',7=>'Period 7',8=>'Period 8'];
@endphp
<div class="space-y-5" x-data="attendanceForm()">

{{-- ── Banners ── --}}
@if($isFuture)
<div class="flex items-center gap-3 px-4 py-3 rounded-xl bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800 text-amber-700 dark:text-amber-400 text-sm">
    <svg class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
    </svg>
    <strong>Future date</strong> — saving will be rejected by the server.
</div>
@elseif($isPast)
<div class="flex items-center gap-3 px-4 py-3 rounded-xl bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-800 text-blue-700 dark:text-blue-400 text-sm">
    <svg class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
    </svg>
    <strong>Backdated entry</strong> — this register will be flagged as backdated ({{ $markDate->diffForHumans() }}).
</div>
@endif

{{-- ── Header ── --}}
<div class="flex flex-wrap items-start justify-between gap-4">
    {{-- Left: nav + title --}}
    <div class="flex items-center gap-3">
        {{-- Prev/Next day --}}
        <div class="flex items-center gap-1">
            <a href="{{ route('admin.attendance.mark') }}?{{ $baseParams }}&date={{ $prevDate->toDateString() }}&period={{ $period }}"
               class="w-8 h-8 rounded-xl flex items-center justify-center border border-gray-200 dark:border-gray-700
                      text-gray-400 hover:border-emerald-400 hover:text-emerald-600 dark:hover:border-emerald-600 transition-colors bg-white dark:bg-gray-800">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                </svg>
            </a>
            @if($canGoNext)
            <a href="{{ route('admin.attendance.mark') }}?{{ $baseParams }}&date={{ $nextDate->toDateString() }}&period={{ $period }}"
               class="w-8 h-8 rounded-xl flex items-center justify-center border border-gray-200 dark:border-gray-700
                      text-gray-400 hover:border-emerald-400 hover:text-emerald-600 dark:hover:border-emerald-600 transition-colors bg-white dark:bg-gray-800">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                </svg>
            </a>
            @else
            <span class="w-8 h-8 rounded-xl flex items-center justify-center border border-gray-100 dark:border-gray-800 text-gray-200 dark:text-gray-700 cursor-not-allowed">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                </svg>
            </span>
            @endif
        </div>

        {{-- Icon + title --}}
        <div class="flex items-center gap-3">
            <div class="w-11 h-11 rounded-2xl flex items-center justify-center shadow-sm flex-shrink-0"
                 style="background:linear-gradient(135deg,#059669,#34d399)">
                <svg class="w-5 h-5 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                </svg>
            </div>
            <div>
                <h1 class="text-xl font-extrabold text-gray-900 dark:text-white leading-tight">
                    {{ $class->name }}
                </h1>
                <p class="text-sm text-gray-400 mt-0.5 flex items-center gap-1.5">
                    <span class="{{ $isToday ? 'text-emerald-600 dark:text-emerald-400 font-semibold' : ($isFuture ? 'text-amber-600' : '') }}">
                        {{ $markDate->format('l, d F Y') }}
                        @if($isToday) <span class="text-[10px] font-bold px-1.5 py-0.5 rounded-full bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400 ml-1">Today</span>@endif
                    </span>
                    <span class="text-gray-300">·</span>
                    {{ $term->name }}
                    <span class="text-gray-300">·</span>
                    {{ $students->count() }} students
                </p>
            </div>
        </div>
    </div>

    {{-- Right: action buttons --}}
    <div class="flex flex-wrap gap-2">
        <button type="button" @click="markAll('present')"
                class="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-bold rounded-xl
                       bg-emerald-50 text-emerald-700 border border-emerald-200
                       hover:bg-emerald-100 dark:bg-emerald-900/20 dark:text-emerald-400 dark:border-emerald-800 transition-colors">
            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
            </svg>
            All Present
        </button>
        <button type="button" @click="markAll('absent')"
                class="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-bold rounded-xl
                       bg-red-50 text-red-600 border border-red-200
                       hover:bg-red-100 dark:bg-red-900/20 dark:text-red-400 dark:border-red-800 transition-colors">
            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/>
            </svg>
            All Absent
        </button>
        <button type="button" @click="qrMode=!qrMode"
                :class="qrMode
                    ? 'bg-violet-100 text-violet-700 border-violet-300 dark:bg-violet-900/30 dark:text-violet-400 dark:border-violet-700'
                    : 'bg-white dark:bg-gray-800 text-gray-500 dark:text-gray-400 border-gray-200 dark:border-gray-700 hover:border-violet-400 hover:text-violet-600'"
                class="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-bold rounded-xl border transition-colors">
            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"/>
            </svg>
            <span x-text="qrMode ? 'Close QR' : 'QR Scan'"></span>
        </button>
        <form method="POST" action="{{ route('admin.attendance.copy-previous') }}" class="inline">
            @csrf
            <input type="hidden" name="class_id"         value="{{ $class->id }}">
            <input type="hidden" name="term_id"           value="{{ $term->id }}">
            <input type="hidden" name="academic_year_id"  value="{{ $term->academic_year_id }}">
            <input type="hidden" name="date"              value="{{ $markDate->toDateString() }}">
            <button type="submit"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-bold rounded-xl
                           bg-white dark:bg-gray-800 text-gray-500 dark:text-gray-400
                           border border-gray-200 dark:border-gray-700
                           hover:border-gray-300 hover:text-gray-700 transition-colors">
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/>
                </svg>
                Copy Previous
            </button>
        </form>
    </div>
</div>

{{-- ── Period tab strip ── --}}
<div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm overflow-hidden">
    <div class="flex overflow-x-auto scrollbar-hide">

        {{-- Daily tab --}}
        <a href="{{ route('admin.attendance.mark') }}?{{ $baseParams }}&period=0"
           class="relative flex flex-col items-center justify-center gap-0.5 px-5 py-3 flex-shrink-0 text-xs font-bold transition-colors border-r border-gray-100 dark:border-white/[0.06]
                  {{ $period == 0
                      ? 'text-emerald-700 dark:text-emerald-400 bg-emerald-50 dark:bg-emerald-900/20'
                      : 'text-gray-400 hover:text-gray-700 dark:hover:text-gray-200 hover:bg-gray-50 dark:hover:bg-white/[0.03]' }}">
            @if($period == 0)
            <span class="absolute top-0 left-0 right-0 h-0.5 rounded-b" style="background:linear-gradient(to right,#059669,#34d399)"></span>
            @endif
            <svg class="w-4 h-4 {{ $period == 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-gray-300 dark:text-gray-600' }}"
                 fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
            </svg>
            Daily
        </a>

        {{-- Period tabs --}}
        <div class="flex flex-1 overflow-x-auto scrollbar-hide divide-x divide-gray-100 dark:divide-white/[0.06]">
            @foreach(range(1,8) as $p)
            <a href="{{ route('admin.attendance.mark') }}?{{ $baseParams }}&period={{ $p }}"
               class="relative flex flex-col items-center justify-center gap-0.5 px-4 py-3 flex-shrink-0 transition-colors
                      {{ $period == $p
                          ? 'text-emerald-700 dark:text-emerald-400 bg-emerald-50 dark:bg-emerald-900/20'
                          : 'text-gray-400 hover:text-gray-700 dark:hover:text-gray-200 hover:bg-gray-50 dark:hover:bg-white/[0.03]' }}">
                @if($period == $p)
                <span class="absolute top-0 left-0 right-0 h-0.5 rounded-b" style="background:linear-gradient(to right,#059669,#34d399)"></span>
                @endif
                <span class="text-base font-extrabold leading-none {{ $period == $p ? 'text-emerald-600 dark:text-emerald-400' : 'text-gray-300 dark:text-gray-600' }}">
                    {{ $p }}
                </span>
                <span class="text-[9px] font-semibold uppercase tracking-widest">P{{ $p }}</span>
            </a>
            @endforeach
        </div>

    </div>
</div>

{{-- ── Subject selector (period mode) ── --}}
@if($period > 0)
<div class="flex items-center gap-3">
    <div class="flex items-center gap-2 px-3 py-1.5 rounded-xl bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 shadow-sm">
        <svg class="w-3.5 h-3.5 text-gray-400 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
        </svg>
        <span class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Subject</span>
        <select id="subject-select" name="subject_id_temp"
                class="text-sm font-medium text-gray-700 dark:text-gray-300 bg-transparent border-0 outline-none focus:ring-0 pl-0 pr-6 py-0">
            <option value="">— none —</option>
            @foreach($subjects as $subject)
            <option value="{{ $subject->id }}" {{ request('subject_id') == $subject->id ? 'selected' : '' }}>
                {{ $subject->name }}@if($subject->code) ({{ $subject->code }})@endif
            </option>
            @endforeach
        </select>
    </div>
</div>
@endif

{{-- ── QR Scanner ── --}}
<div x-show="qrMode" x-cloak x-transition
     class="bg-white dark:bg-gray-800 rounded-2xl border border-violet-200 dark:border-violet-800 shadow-sm overflow-hidden">
    <div class="h-1" style="background:linear-gradient(to right,#7c3aed,#a78bfa)"></div>
    <div class="p-5 space-y-3">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-2">
                <div class="w-6 h-6 rounded-lg flex items-center justify-center" style="background:rgba(124,58,237,.1)">
                    <svg class="w-3.5 h-3.5" style="color:#7c3aed" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"/>
                    </svg>
                </div>
                <span class="text-sm font-bold text-gray-800 dark:text-white">QR Code Scanner</span>
            </div>
            <span class="text-xs font-semibold px-2.5 py-1 rounded-full" style="background:rgba(124,58,237,.1);color:#7c3aed" x-text="qrStatus"></span>
        </div>
        <div id="qr-reader" class="w-full max-w-xs mx-auto rounded-xl overflow-hidden bg-black"></div>
        <p class="text-xs text-gray-400 text-center">Scan a student QR code to automatically mark them present</p>
    </div>
</div>

{{-- ── Register Form ── --}}
<form method="POST" action="{{ route('admin.attendance.mark') }}" @submit="saving=true" id="mark-form">
    @csrf
    <input type="hidden" name="class_id"         value="{{ $class->id }}">
    <input type="hidden" name="term_id"           value="{{ $term->id }}">
    <input type="hidden" name="academic_year_id"  value="{{ $term->academic_year_id }}">
    <input type="hidden" name="date"              value="{{ $markDate->toDateString() }}">
    <input type="hidden" name="period"            value="{{ $period }}">
    @if($period > 0)
    <input type="hidden" name="subject_id" id="subject-id-input">
    @endif

    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm overflow-hidden">
        <div class="h-1" style="background:linear-gradient(to right,#059669,#34d399)"></div>

        {{-- Live counter strip --}}
        <div class="px-5 py-3.5 border-b border-gray-100 dark:border-white/[0.06]
                    flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap gap-3 text-sm font-semibold">
                <span class="flex items-center gap-1.5" style="color:#10b981">
                    <span class="w-2 h-2 rounded-full" style="background:#10b981"></span>
                    Present: <span x-text="counts.present"></span>
                </span>
                <span class="flex items-center gap-1.5" style="color:#ef4444">
                    <span class="w-2 h-2 rounded-full" style="background:#ef4444"></span>
                    Absent: <span x-text="counts.absent"></span>
                </span>
                <span class="flex items-center gap-1.5" style="color:#f59e0b">
                    <span class="w-2 h-2 rounded-full" style="background:#f59e0b"></span>
                    Late: <span x-text="counts.late"></span>
                </span>
                <span class="flex items-center gap-1.5" style="color:#3b82f6">
                    <span class="w-2 h-2 rounded-full" style="background:#3b82f6"></span>
                    Excused: <span x-text="counts.excused"></span>
                </span>
            </div>
            {{-- Progress bar --}}
            <div class="flex items-center gap-2 min-w-[120px]">
                <div class="flex-1 h-2 rounded-full overflow-hidden bg-gray-100 dark:bg-white/10" style="min-width:80px">
                    <div class="h-full rounded-full transition-all duration-500"
                         style="background:linear-gradient(to right,#059669,#34d399)"
                         :style="{ width: ({{ $students->count() }} > 0 ? Math.round(counts.present * 100 / {{ $students->count() }}) : 0) + '%' }">
                    </div>
                </div>
                <span class="text-xs font-bold text-gray-400 whitespace-nowrap">
                    {{ $students->count() }} total
                </span>
            </div>
        </div>

        {{-- Student rows --}}
        @forelse($students as $i => $student)
        @php
            $existing      = $existingAttendance[$student->id] ?? null;
            $defaultStatus = $existing?->status ?? 'present';
            $isEdited      = $existing?->is_edited ?? false;
            $editCount     = $existing ? $existing->editLogs->count() : 0;
            $avatarColors  = ['present'=>'#10b981','absent'=>'#ef4444','late'=>'#f59e0b','excused'=>'#3b82f6'];
        @endphp
        <div x-data="{ status: '{{ $defaultStatus }}', note: '{{ addslashes($existing?->notes ?? '') }}' }"
             :class="{
                 'bg-emerald-50/40 dark:bg-emerald-950/20': status==='present',
                 'bg-red-50/40 dark:bg-red-950/20':         status==='absent',
                 'bg-amber-50/40 dark:bg-amber-950/20':     status==='late',
                 'bg-blue-50/40 dark:bg-blue-950/20':       status==='excused'
             }"
             class="flex items-center gap-4 px-5 py-3.5 border-b border-gray-100 dark:border-white/[0.04] transition-colors"
             data-student-id="{{ $student->id }}"
             data-student-name="{{ $student->full_name }}">

            {{-- Row number --}}
            <span class="text-xs text-gray-300 dark:text-gray-600 w-5 text-right flex-shrink-0 select-none">{{ $i + 1 }}</span>

            {{-- Avatar (color = current status) --}}
            <div class="w-9 h-9 rounded-full flex items-center justify-center text-xs font-extrabold text-white flex-shrink-0 transition-colors"
                 :style="`background:${ status==='present' ? '#10b981' : status==='absent' ? '#ef4444' : status==='late' ? '#f59e0b' : '#3b82f6' }`">
                {{ strtoupper(substr($student->full_name, 0, 1)) }}
            </div>

            {{-- Name + index + edited badge --}}
            <div class="flex-1 min-w-0">
                <div class="flex items-center gap-2 flex-wrap">
                    <span class="text-sm font-semibold text-gray-900 dark:text-white truncate">{{ $student->full_name }}</span>
                    @if($isEdited)
                    <span class="inline-flex items-center gap-0.5 text-[9px] font-bold px-1.5 py-0.5 rounded-full bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400 flex-shrink-0">
                        <svg class="w-2.5 h-2.5" fill="currentColor" viewBox="0 0 20 20">
                            <path d="M13.586 3.586a2 2 0 112.828 2.828l-.793.793-2.828-2.828.793-.793zM11.379 5.793L3 14.172V17h2.828l8.38-8.379-2.83-2.828z"/>
                        </svg>
                        Edited{{ $editCount > 1 ? " ({$editCount}×)" : '' }}
                    </span>
                    @endif
                </div>
                <span class="text-xs font-mono text-gray-400">{{ $student->index_number }}</span>
            </div>

            {{-- Status segmented control --}}
            <div class="seg-wrap">
                @foreach([
                    'present' => ['P', '✓'],
                    'absent'  => ['A', '✕'],
                    'late'    => ['L', '◷'],
                    'excused' => ['E', '~'],
                ] as $s => [$lbl, $icon])
                <label class="seg-item">
                    <input type="radio"
                           name="attendance[{{ $student->id }}][status]"
                           value="{{ $s }}"
                           {{ $defaultStatus === $s ? 'checked' : '' }}
                           x-model="status"
                           @change="$dispatch('status-changed')"
                           class="hidden">
                    <span class="seg-btn"
                          :class="status === '{{ $s }}' ? 'on-{{ $s }}' : ''">
                        <span class="seg-icon">{{ $icon }}</span>
                        <span>{{ $lbl }}</span>
                    </span>
                </label>
                @endforeach
            </div>

            {{-- Note input --}}
            <input type="text"
                   name="attendance[{{ $student->id }}][notes]"
                   value="{{ $existing?->notes }}"
                   placeholder="Note…"
                   class="hidden lg:block form-input text-xs py-1.5 flex-shrink-0"
                   style="width:160px">

            {{-- Edit reason (hidden, set when status changes from saved value) --}}
            @if($existing)
            <input type="hidden"
                   name="attendance[{{ $student->id }}][edit_reason]"
                   :value="status !== '{{ $existing->status }}' ? 'Changed by {{ addslashes(auth()->user()->name) }}' : ''">
            @endif
        </div>
        @empty
        <div class="flex flex-col items-center justify-center py-14">
            <div class="w-12 h-12 rounded-2xl flex items-center justify-center mb-3" style="background:rgba(5,150,105,.08)">
                <svg class="w-6 h-6" style="color:#059669" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                          d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>
                </svg>
            </div>
            <p class="text-sm font-medium text-gray-500 dark:text-gray-400">No students found for this class and academic year</p>
        </div>
        @endforelse

        {{-- Footer --}}
        <div class="px-5 py-4 border-t border-gray-100 dark:border-white/[0.06]
                    flex flex-wrap items-center justify-between gap-3">
            <p class="text-xs text-gray-400 flex items-center gap-1.5">
                <svg class="w-3.5 h-3.5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/>
                </svg>
                Absent students will receive an SMS notification to their primary guardian.
            </p>
            <div class="flex gap-2.5">
                <a href="{{ route('admin.attendance.index') }}"
                   class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl text-sm font-semibold
                          bg-gray-100 dark:bg-white/10 text-gray-600 dark:text-gray-300
                          hover:bg-gray-200 dark:hover:bg-white/15 transition-colors">
                    Cancel
                </a>
                <button type="submit" :disabled="saving"
                        class="inline-flex items-center gap-2 px-6 py-2.5 rounded-xl text-sm font-bold text-white shadow-sm transition-opacity disabled:opacity-60"
                        style="background:linear-gradient(135deg,#059669,#34d399)"
                        onmouseover="if(!this.disabled)this.style.opacity='.9'" onmouseout="this.style.opacity='1'">
                    <svg x-show="saving" x-cloak class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
                    </svg>
                    <svg x-show="!saving" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                    </svg>
                    <span x-text="saving ? 'Saving…' : 'Save Attendance'"></span>
                </button>
            </div>
        </div>
    </div>
</form>

</div>
@endsection

@push('scripts')
<script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
<script>
function attendanceForm() {
    return {
        saving:   false,
        qrMode:   false,
        qrStatus: 'Ready',
        qrScanner: null,
        counts: {
            present: {{ $existingAttendance->where('status','present')->count() ?: ($existingAttendance->isEmpty() ? $students->count() : 0) }},
            absent:  {{ $existingAttendance->where('status','absent')->count() }},
            late:    {{ $existingAttendance->where('status','late')->count() }},
            excused: {{ $existingAttendance->where('status','excused')->count() }},
        },

        init() {
            const sel = document.getElementById('subject-select');
            const inp = document.getElementById('subject-id-input');
            if (sel && inp) {
                inp.value = sel.value;
                sel.addEventListener('change', () => { inp.value = sel.value; });
            }
            document.addEventListener('status-changed', () => this.recount());
            this.$watch('qrMode', val => { if (val) this.startQr(); else this.stopQr(); });
        },

        recount() {
            this.counts = { present: 0, absent: 0, late: 0, excused: 0 };
            document.querySelectorAll('input[type=radio]:checked').forEach(r => {
                if (this.counts[r.value] !== undefined) this.counts[r.value]++;
            });
        },

        markAll(status) {
            document.querySelectorAll(`input[type=radio][value="${status}"]`).forEach(r => {
                r.checked = true;
                r.dispatchEvent(new Event('change', { bubbles: true }));
            });
            this.recount();
        },

        startQr() {
            this.$nextTick(() => {
                this.qrScanner = new Html5Qrcode('qr-reader');
                this.qrScanner.start(
                    { facingMode: 'environment' },
                    { fps: 10, qrbox: { width: 220, height: 220 } },
                    (decoded) => {
                        const studentId = decoded.trim();
                        const row = document.querySelector(`[data-student-id="${studentId}"]`);
                        if (row) {
                            const radio = row.querySelector(`input[type=radio][value="present"]`);
                            if (radio && !radio.checked) {
                                radio.checked = true;
                                radio.dispatchEvent(new Event('change', { bubbles: true }));
                                this.recount();
                                this.qrStatus = '✓ ' + (row.dataset.studentName || studentId);
                                row.scrollIntoView({ behavior: 'smooth', block: 'center' });
                            } else {
                                this.qrStatus = 'Already marked';
                            }
                        } else {
                            this.qrStatus = `Not in this class`;
                        }
                    },
                    () => {}
                ).catch(() => { this.qrStatus = 'Camera unavailable'; });
            });
        },

        stopQr() {
            if (this.qrScanner?.isScanning) this.qrScanner.stop().catch(() => {});
        },
    };
}
</script>
@endpush
