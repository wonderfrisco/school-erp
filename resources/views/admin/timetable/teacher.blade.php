@extends('layouts.app')
@section('page_title', 'Teacher Timetable')
@section('breadcrumb')
<a href="{{ route('admin.timetable.index') }}" class="hover:text-blue-600">Timetable</a>
<span class="mx-2">/</span><span>Teacher View</span>
@endsection

@section('content')
<div class="space-y-5">

<div class="flex flex-wrap items-center justify-between gap-4">
    <div class="flex items-center gap-4">
        <div class="w-11 h-11 rounded-2xl flex items-center justify-center flex-shrink-0" style="background:linear-gradient(135deg, var(--primary), color-mix(in srgb, var(--primary) 80%, black))">
            <svg class="w-5 h-5 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
        </div>
        <div>
            <h1 class="text-xl font-extrabold text-gray-900 dark:text-white">Teacher Timetable</h1>
            <p class="text-xs text-gray-400">View any teacher's weekly schedule and workload</p>
        </div>
    </div>
    <div class="flex items-center gap-2">
        @if($teacherId)
        <a href="{{ route('admin.timetable.export.ical', ['teacher_id' => $teacherId]) }}"
           class="inline-flex items-center gap-1 text-[10px] font-semibold px-2.5 py-1.5 rounded-lg border shadow-sm bg-white dark:bg-gray-800 border-gray-200 dark:border-gray-700 text-gray-500 hover:text-blue-500 transition-colors">
            <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>iCal</a>
        <a href="{{ route('admin.timetable.export.teacher-pdf', ['teacher_id' => $teacherId]) }}" target="_blank"
           class="inline-flex items-center gap-1 text-[10px] font-semibold px-2.5 py-1.5 rounded-lg border shadow-sm" style="background:#fff7ed;border-color:#fed7aa;color:#ea580c">
            <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>PDF</a>
        @endif
    </div>
</div>

{{-- Teacher selector --}}
<form method="GET" class="flex items-center gap-3">
    <select name="teacher_id" onchange="this.form.submit()" class="form-input text-sm" style="min-width:250px">
        @foreach($teachers as $t)
        <option value="{{ $t->id }}" {{ $teacherId == $t->id ? 'selected' : '' }}>{{ $t->name }}</option>
        @endforeach
    </select>
</form>

@if($workload)
{{-- Workload stats --}}
<div class="grid grid-cols-2 md:grid-cols-5 gap-3">
    <div class="card p-3.5 text-center">
        <p class="text-lg font-black text-gray-900 dark:text-white">{{ $workload['total_periods'] }}</p>
        <p class="text-[10px] text-gray-400">Total Periods</p>
    </div>
    <div class="card p-3.5 text-center">
        <p class="text-lg font-black text-emerald-600">{{ $workload['free_periods'] }}</p>
        <p class="text-[10px] text-gray-400">Free Periods</p>
    </div>
    <div class="card p-3.5 text-center">
        <p class="text-lg font-black" style="color:var(--primary)">{{ $workload['utilization'] }}%</p>
        <p class="text-[10px] text-gray-400">Utilization</p>
    </div>
    <div class="card p-3.5 text-center">
        <p class="text-lg font-black text-gray-900 dark:text-white">{{ $workload['classes_count'] }}</p>
        <p class="text-[10px] text-gray-400">Classes</p>
    </div>
    <div class="card p-3.5 text-center">
        <p class="text-lg font-black {{ $workload['max_consecutive'] > 4 ? 'text-red-500' : 'text-gray-900 dark:text-white' }}">{{ $workload['max_consecutive'] }}</p>
        <p class="text-[10px] text-gray-400">Max Consecutive</p>
    </div>
</div>

{{-- Timetable grid --}}
<div class="card p-0 overflow-x-auto">
    <table class="w-full text-xs border-collapse min-w-[700px]">
        <thead>
            <tr class="bg-gray-50 dark:bg-gray-700/30">
                <th class="px-3 py-2.5 text-left text-[10px] font-bold text-gray-400 uppercase w-24 border-b border-gray-100 dark:border-gray-700">Period</th>
                @foreach($days as $day)
                <th class="px-2 py-2.5 text-center text-[10px] font-bold uppercase border-b border-gray-100 dark:border-gray-700
                    {{ strtolower(now()->format('l')) === $day ? '' : 'text-gray-400' }}"
                    @if(strtolower(now()->format('l')) === $day) style="color:var(--primary);background:color-mix(in srgb, var(--primary) 6%, white)" @endif>
                    {{ \App\Models\TimetableSlot::shortDay($day) }}
                </th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @foreach($periods as $period)
            @php $blocksTeacher = $period->blocksTeachers(); @endphp
            <tr class="{{ $blocksTeacher ? 'bg-amber-50/30 dark:bg-amber-900/5' : '' }}">
                <td class="px-3 py-2 border-b border-gray-50 dark:border-gray-700/50">
                    <p class="font-semibold text-gray-700 dark:text-gray-300 text-[11px]">{{ $period->name }}</p>
                    <p class="text-[9px] text-gray-400">{{ $period->timeRange() }}</p>
                    @if($period->teacher_reserved_label)<p class="text-[8px] font-bold text-violet-500">{{ $period->teacher_reserved_label }}</p>@endif
                </td>
                @foreach($days as $day)
                @php
                    $slot = $slots->get($period->id . '-' . $day)?->first();
                    $isBlocked = !$blocksTeacher && collect($unavailable ?? [])->contains(fn($u) => $u['day'] === $day && ($u['period_id'] === null || $u['period_id'] == $period->id));
                @endphp
                <td class="px-1.5 py-1.5 border-b border-gray-50 dark:border-gray-700/50 border-l border-gray-50 dark:border-gray-700/30
                    {{ $isBlocked ? 'bg-red-50/40 dark:bg-red-900/5' : '' }}"
                    @if(!$isBlocked && !$blocksTeacher && strtolower(now()->format('l')) === $day) style="background:color-mix(in srgb, var(--primary) 4%, transparent)" @endif>
                    @if($blocksTeacher)
                    <div class="text-center text-[9px] py-2 font-bold {{ $period->is_break ? 'text-amber-400' : 'text-violet-400' }}">{{ $period->teacherLabel() }}</div>
                    @elseif($slot)
                    <div class="rounded-lg p-1.5 border min-h-[44px]" style="background:color-mix(in srgb, var(--primary) 8%, white);border-color:color-mix(in srgb, var(--primary) 15%, transparent)">
                        <p class="font-bold text-[10px]" style="color:color-mix(in srgb, var(--primary) 85%, black)">{{ $slot->class_?->name ?? '—' }}</p>
                        <p class="text-[9px]" style="color:var(--primary)">{{ $slot->subject?->name }}</p>
                        @if($slot->room_)<p class="text-[8px]" style="color:color-mix(in srgb, var(--primary) 60%, gray)">{{ $slot->room_->name }}</p>@endif
                    </div>
                    @elseif($isBlocked)
                    <div class="min-h-[44px] flex items-center justify-center rounded-lg bg-red-50 dark:bg-red-900/10 border border-red-100 dark:border-red-900/20">
                        <span class="text-[8px] font-bold text-red-400 uppercase tracking-wider">Unavailable</span>
                    </div>
                    @else
                    <div class="min-h-[44px] flex items-center justify-center text-[9px] text-gray-200 dark:text-gray-700">Free</div>
                    @endif
                </td>
                @endforeach
            </tr>
            @endforeach
        </tbody>
    </table>
</div>

{{-- Daily breakdown --}}
<div class="card p-4">
    <h3 class="text-sm font-bold text-gray-900 dark:text-white mb-3">Periods per Day</h3>
    <div class="flex items-end gap-3">
        @foreach($days as $day)
        @php $cnt = $workload['by_day'][$day] ?? 0; $maxDay = max(array_values($workload['by_day'])); $pct = $maxDay > 0 ? round($cnt/$maxDay*100) : 0; @endphp
        <div class="flex-1 text-center">
            <div class="bg-gray-100 dark:bg-gray-700 rounded-lg overflow-hidden flex items-end" style="height:80px">
                <div class="rounded-lg w-full transition-all" style="height:{{ $pct }}%;background:var(--primary)"></div>
            </div>
            <p class="text-[10px] font-bold text-gray-700 dark:text-gray-300 mt-1">{{ $cnt }}</p>
            <p class="text-[9px] text-gray-400">{{ \App\Models\TimetableSlot::shortDay($day) }}</p>
        </div>
        @endforeach
    </div>
</div>
@endif

</div>
@endsection
