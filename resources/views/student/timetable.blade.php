@extends('student.layout')
@section('page_title', 'My Timetable')

@section('content')
<div class="space-y-5">
    <div class="flex items-center justify-between">
        <h1 class="text-xl font-bold text-gray-900 dark:text-white">My Timetable</h1>
        @if($student->class_id)
        <span class="text-xs font-semibold px-3 py-1.5 rounded-lg" style="background:var(--primary-soft, #ecfdf5);color:var(--primary, #059669)">{{ $student->class?->name }}</span>
        @endif
    </div>

    @if($periods->isEmpty())
    <div class="bg-white dark:bg-slate-800/60 rounded-2xl border border-gray-200 dark:border-slate-700/60 p-10 text-center text-gray-400 dark:text-slate-500">
        <svg class="w-10 h-10 mx-auto mb-3 opacity-40" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
        <p class="text-sm font-medium">Timetable not available yet</p>
        <p class="text-xs mt-1">Your school hasn't set up the timetable. Check back later.</p>
    </div>
    @else
    @php
        $studentSubjectIds = $student->class_id ? \App\Models\ClassSubject::where('class_id', $student->class_id)->pluck('subject_id')->toArray() : [];
    @endphp
    <div class="bg-white dark:bg-slate-800/60 rounded-2xl border border-gray-200 dark:border-slate-700/60 overflow-x-auto">
        <table class="w-full text-xs border-collapse min-w-[600px]">
            <thead>
                <tr class="bg-gray-50 dark:bg-slate-800/30">
                    <th class="px-3 py-2.5 text-left text-[10px] font-bold text-gray-400 dark:text-slate-500 uppercase w-24 border-b border-gray-100 dark:border-slate-700/60">Period</th>
                    @foreach($days as $day)
                    @php $isToday = strtolower(now()->format('l')) === $day; @endphp
                    <th class="px-2 py-2.5 text-center text-[10px] font-bold uppercase border-b border-gray-100 dark:border-slate-700/60"
                        @if($isToday) style="color:var(--primary, #059669);background:color-mix(in srgb, var(--primary, #059669) 6%, white)" @else style="color:#9ca3af" @endif>
                        {{ \App\Models\TimetableSlot::shortDay($day) }}
                        @if($isToday)<span class="block w-1 h-1 rounded-full mx-auto mt-1" style="background:var(--primary, #059669)"></span>@endif
                    </th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach($periods as $period)
                @php $blocksStudents = $period->blocksStudents(); @endphp
                <tr class="{{ $blocksStudents ? 'bg-amber-50/30 dark:bg-amber-900/5' : '' }}">
                    <td class="px-3 py-2 border-b border-gray-50 dark:border-slate-700/50">
                        <p class="font-semibold text-gray-700 dark:text-slate-300 text-[11px]">{{ $period->name }}</p>
                        <p class="text-[9px] text-gray-400 dark:text-slate-600">{{ $period->timeRange() }}</p>
                        @if($period->reserved_label)<span class="text-[8px] font-bold {{ $period->reserved_type === 'student_activity' ? 'text-cyan-500' : 'text-amber-500' }}">{{ $period->reserved_label }}</span>@endif
                    </td>
                    @foreach($days as $day)
                    @php $slot = $slots->get($period->id . '-' . $day)?->first(); $isToday = strtolower(now()->format('l')) === $day; @endphp
                    <td class="px-1.5 py-1.5 border-b border-gray-50 dark:border-slate-700/50 border-l border-gray-50 dark:border-slate-700/30"
                        @if($isToday && !$blocksStudents) style="background:color-mix(in srgb, var(--primary, #059669) 4%, transparent)" @endif>
                        @if($blocksStudents)
                        <div class="text-center text-[9px] font-bold py-2 {{ $period->reserved_type === 'student_activity' ? 'text-cyan-400' : 'text-amber-400' }}">{{ $period->displayLabel() }}</div>
                        @elseif($slot)
                        <div class="rounded-lg p-1.5 border min-h-[38px]" style="background:color-mix(in srgb, var(--primary, #059669) 8%, white);border-color:color-mix(in srgb, var(--primary, #059669) 15%, transparent)">
                            <p class="font-bold text-[10px] leading-tight" style="color:color-mix(in srgb, var(--primary, #059669) 85%, black)">{{ $slot->subject?->name ?? '—' }}</p>
                            @if($slot->teacher)<p class="text-[9px] mt-0.5" style="color:var(--primary, #059669)">{{ $slot->teacher->name }}</p>@endif
                            @if($slot->room_)<p class="text-[8px]" style="color:color-mix(in srgb, var(--primary, #059669) 60%, gray)">{{ $slot->room_->name }}</p>@endif
                        </div>
                        @else
                        <div class="min-h-[38px]"></div>
                        @endif
                    </td>
                    @endforeach
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @endif
</div>
@endsection
