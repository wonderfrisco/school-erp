@extends('layouts.app')
@section('page_title', 'Exam Timetable')
@section('breadcrumb')
<a href="{{ route('admin.timetable.index') }}" class="hover:underline" style="color:var(--primary)">Timetable</a>
<span class="mx-2">/</span><span>Exams</span>
@endsection

@section('content')
<div class="space-y-5" x-data="examPage()">

<div class="flex flex-wrap items-center justify-between gap-4">
    <div class="flex items-center gap-4">
        <div class="w-12 h-12 rounded-2xl flex items-center justify-center flex-shrink-0" style="background:linear-gradient(135deg, var(--primary), color-mix(in srgb, var(--primary) 80%, black))">
            <svg class="w-6 h-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/></svg>
        </div>
        <div>
            <h1 class="text-xl font-extrabold text-gray-900 dark:text-white">Exam Timetable</h1>
            <p class="text-xs text-gray-400 mt-0.5">Schedule exams with room and invigilator assignments</p>
        </div>
    </div>
    <div class="flex items-center gap-2">
        <button type="button" @click="showScheduleModal = true" class="inline-flex items-center gap-1.5 text-xs font-semibold px-4 py-2.5 rounded-xl text-white transition-all hover:-translate-y-0.5" style="background:var(--primary);box-shadow:0 10px 15px -3px color-mix(in srgb, var(--primary) 20%, transparent)">
            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
            New Schedule
        </button>
        @if($schedule)
        <button type="button" @click="showSlotModal = true" class="inline-flex items-center gap-1.5 text-xs font-semibold px-3 py-2.5 rounded-xl bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300 hover:bg-gray-200 transition-colors">+ Add Exam</button>
        <a href="{{ route('admin.timetable.exams.pdf', $schedule) }}" target="_blank" class="inline-flex items-center gap-1.5 text-[10px] font-semibold px-3 py-2 rounded-xl border shadow-sm" style="background:#fff7ed;border-color:#fed7aa;color:#ea580c">PDF</a>
        @endif
    </div>
</div>

{{-- Schedule selector --}}
<div class="card p-4">
    <form method="GET" class="flex items-center gap-3">
        <select name="schedule_id" onchange="this.form.submit()" class="form-input text-sm py-2.5 font-semibold" style="min-width:250px">
            @foreach($schedules as $sch)
            <option value="{{ $sch->id }}" {{ $scheduleId == $sch->id ? 'selected' : '' }}>{{ $sch->name }} ({{ $sch->start_date->format('d M') }} – {{ $sch->end_date->format('d M Y') }})</option>
            @endforeach
        </select>
        @if($schedule)
        <span class="text-[10px] px-2 py-1 rounded-full font-bold uppercase tracking-wider {{ $schedule->status === 'published' ? 'bg-emerald-50 text-emerald-600' : ($schedule->status === 'completed' ? 'bg-gray-100 text-gray-500' : 'bg-amber-50 text-amber-600') }}">{{ $schedule->status }}</span>
        <span class="text-xs text-gray-400">{{ $slots->count() }} exams &middot; {{ $schedule->daysCount() }} days</span>
        @endif
    </form>
</div>

{{-- Exam slots --}}
@if($schedule)
<div class="card p-0 overflow-hidden">
    @if($slots->isEmpty())
    <div class="py-16 text-center">
        <div class="w-16 h-16 rounded-full flex items-center justify-center mx-auto mb-4" style="background:var(--primary-soft)">
            <svg class="w-8 h-8" style="color:var(--primary)" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
        </div>
        <p class="text-sm font-bold text-gray-900 dark:text-white">No exams scheduled</p>
        <p class="text-xs text-gray-400 mt-1">Add exam slots to this schedule.</p>
    </div>
    @else
    <div class="hidden sm:grid grid-cols-12 gap-2 px-5 py-2.5 bg-gray-50 dark:bg-gray-700/30 text-[10px] font-bold text-gray-400 uppercase tracking-wider">
        <div class="col-span-2">Date</div>
        <div class="col-span-2">Subject</div>
        <div class="col-span-1">Time</div>
        <div class="col-span-2">Classes</div>
        <div class="col-span-2">Room</div>
        <div class="col-span-2">Invigilator</div>
        <div class="col-span-1 text-right">Actions</div>
    </div>
    @php $grouped = $slots->groupBy(fn($s) => $s->exam_date->format('Y-m-d')); @endphp
    @foreach($grouped as $date => $daySlots)
    <div class="px-5 py-2 bg-gray-50/50 dark:bg-gray-700/10 border-y border-gray-100 dark:border-gray-700">
        <span class="text-[10px] font-bold text-gray-500 uppercase tracking-wider">{{ \Carbon\Carbon::parse($date)->format('l, d F Y') }}</span>
    </div>
    @foreach($daySlots as $slot)
    <div class="grid grid-cols-12 gap-2 items-center px-5 py-3 group hover:bg-gray-50/50 dark:hover:bg-gray-800/30 transition-colors">
        <div class="col-span-6 sm:col-span-2">
            <div class="flex items-center gap-2">
                <span class="w-8 h-8 rounded-lg flex flex-col items-center justify-center text-[9px] font-bold flex-shrink-0" style="background:var(--primary-soft);color:var(--primary)">
                    {{ $slot->exam_date->format('d') }}<span class="text-[7px]">{{ $slot->exam_date->format('M') }}</span>
                </span>
                <span class="text-xs text-gray-500">{{ $slot->exam_date->format('D') }}</span>
            </div>
        </div>
        <div class="col-span-6 sm:col-span-2">
            <p class="text-xs font-semibold text-gray-900 dark:text-white">{{ $slot->subject?->name }}</p>
        </div>
        <div class="col-span-4 sm:col-span-1">
            <span class="text-[10px] font-mono text-gray-500">{{ $slot->timeRange() }}</span>
        </div>
        <div class="col-span-4 sm:col-span-2">
            <div class="flex flex-wrap gap-1">
                @foreach($slot->classes as $c)
                <span class="text-[8px] font-bold px-1.5 py-0.5 rounded bg-gray-100 dark:bg-gray-700 text-gray-500">{{ $c->name }}</span>
                @endforeach
            </div>
        </div>
        <div class="col-span-4 sm:col-span-2 text-xs text-gray-500">{{ $slot->room?->name ?? '—' }}</div>
        <div class="col-span-6 sm:col-span-2 text-xs text-gray-500">{{ $slot->invigilator?->name ?? '—' }}</div>
        <div class="col-span-6 sm:col-span-1 text-right">
            <form method="POST" action="{{ route('admin.timetable.exams.slot.destroy', $slot) }}" class="inline" onsubmit="return confirm('Remove this exam slot?')">
                @csrf @method('DELETE')
                <button type="submit" class="w-6 h-6 rounded-lg flex items-center justify-center text-gray-300 hover:text-red-500 hover:bg-red-50 opacity-0 group-hover:opacity-100 transition-all">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                </button>
            </form>
        </div>
    </div>
    @endforeach
    @endforeach
    @endif
</div>
@endif

{{-- New Schedule Modal --}}
<div x-show="showScheduleModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" x-transition.opacity>
    <div class="fixed inset-0 bg-black/50 backdrop-blur-sm" @click="showScheduleModal = false"></div>
    <div class="relative bg-white dark:bg-gray-800 rounded-2xl shadow-2xl max-w-sm w-full z-10 overflow-hidden" @click.stop>
        <div class="px-6 py-4 flex items-center gap-3" style="background:linear-gradient(90deg, var(--primary), color-mix(in srgb, var(--primary) 80%, black))">
            <h3 class="text-sm font-bold text-white">New Exam Schedule</h3>
        </div>
        <form method="POST" action="{{ route('admin.timetable.exams.schedule.store') }}" class="p-6 space-y-4">
            @csrf
            <div><label class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider">Name <span class="text-red-500">*</span></label><input type="text" name="name" required class="form-input w-full text-sm mt-1" placeholder="e.g. End of Term 1 Exams"></div>
            <div class="grid grid-cols-2 gap-3">
                <div><label class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider">Start Date</label><input type="date" name="start_date" required class="form-input w-full text-sm mt-1"></div>
                <div><label class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider">End Date</label><input type="date" name="end_date" required class="form-input w-full text-sm mt-1"></div>
            </div>
            <div class="flex gap-2"><button type="submit" class="flex-1 btn-primary py-2.5">Create Schedule</button><button type="button" @click="showScheduleModal = false" class="px-4 py-2.5 text-sm text-gray-500 bg-gray-100 rounded-xl">Cancel</button></div>
        </form>
    </div>
</div>

{{-- Add Exam Slot Modal --}}
@if($schedule)
<div x-show="showSlotModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" x-transition.opacity>
    <div class="fixed inset-0 bg-black/50 backdrop-blur-sm" @click="showSlotModal = false"></div>
    <div class="relative bg-white dark:bg-gray-800 rounded-2xl shadow-2xl max-w-lg w-full z-10 overflow-hidden" @click.stop>
        <div class="px-6 py-4 flex items-center gap-3" style="background:linear-gradient(90deg, var(--primary), color-mix(in srgb, var(--primary) 80%, black))">
            <h3 class="text-sm font-bold text-white">Add Exam Slot</h3>
        </div>
        <form method="POST" action="{{ route('admin.timetable.exams.slot.store') }}" class="p-6 space-y-4">
            @csrf
            <input type="hidden" name="schedule_id" value="{{ $schedule->id }}">
            <div class="grid grid-cols-2 gap-3">
                <div><label class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider">Subject <span class="text-red-500">*</span></label><select name="subject_id" required class="form-input w-full text-sm mt-1"><option value="">Select...</option>@foreach($subjects as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</select></div>
                <div><label class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider">Date <span class="text-red-500">*</span></label><input type="date" name="exam_date" required class="form-input w-full text-sm mt-1" min="{{ $schedule->start_date->format('Y-m-d') }}" max="{{ $schedule->end_date->format('Y-m-d') }}"></div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div><label class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider">Start Time</label><input type="time" name="start_time" required class="form-input w-full text-sm mt-1" value="08:00"></div>
                <div><label class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider">End Time</label><input type="time" name="end_time" required class="form-input w-full text-sm mt-1" value="10:00"></div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div><label class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider">Room</label><select name="room_id" class="form-input w-full text-sm mt-1"><option value="">Any</option>@foreach($rooms as $r)<option value="{{ $r->id }}">{{ $r->name }}</option>@endforeach</select></div>
                <div><label class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider">Invigilator</label><select name="invigilator_id" class="form-input w-full text-sm mt-1"><option value="">None</option>@foreach($teachers as $t)<option value="{{ $t->id }}">{{ $t->name }}</option>@endforeach</select></div>
            </div>
            <div>
                <label class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider">Classes <span class="text-red-500">*</span></label>
                <div class="grid grid-cols-3 gap-1.5 mt-1 max-h-32 overflow-y-auto">
                    @foreach($classes as $c)
                    <label class="flex items-center gap-1.5 text-xs cursor-pointer"><input type="checkbox" name="class_ids[]" value="{{ $c->id }}" class="w-3.5 h-3.5 rounded" style="accent-color:var(--primary)"> {{ $c->name }}</label>
                    @endforeach
                </div>
            </div>
            <div class="flex gap-2"><button type="submit" class="flex-1 btn-primary py-2.5">Add Exam</button><button type="button" @click="showSlotModal = false" class="px-4 py-2.5 text-sm text-gray-500 bg-gray-100 rounded-xl">Cancel</button></div>
        </form>
    </div>
</div>
@endif

</div>
@push('scripts')
<script>
function examPage() { return { showScheduleModal: false, showSlotModal: false }; }
</script>
@endpush
@endsection
