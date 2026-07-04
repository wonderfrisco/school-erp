@extends('layouts.app')
@section('page_title', 'Timetable Periods')
@section('breadcrumb')
<a href="{{ route('admin.timetable.index') }}" class="hover:text-blue-600">Timetable</a>
<span class="mx-2">/</span><span>Periods</span>
@endsection

@section('content')
<div class="space-y-6" x-data="periodsPage()" @confirm-bulk.window="confirmBulk($event.detail.form)">

{{-- Header --}}
<div class="flex flex-wrap items-center justify-between gap-4">
    <div class="flex items-center gap-4">
        <div class="w-12 h-12 rounded-2xl flex items-center justify-center flex-shrink-0" style="background:linear-gradient(135deg, var(--primary), color-mix(in srgb, var(--primary) 80%, black))">
            <svg class="w-6 h-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        </div>
        <div>
            <h1 class="text-xl font-extrabold text-gray-900 dark:text-white">Daily Periods</h1>
            <p class="text-xs text-gray-400 mt-0.5">Configure your school day structure &middot; {{ $periods->count() }} periods</p>
        </div>
    </div>
    <div class="flex items-center gap-2">
        @can('manage_timetable_periods')
        <button type="button" @click="showAddModal = true" class="inline-flex items-center gap-1.5 text-xs font-semibold px-4 py-2.5 rounded-xl text-white transition-all hover:-translate-y-0.5" style="background:var(--primary);box-shadow:0 10px 15px -3px color-mix(in srgb, var(--primary) 20%, transparent)">
            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
            Add Period
        </button>
        @endcan
        <a href="{{ route('admin.timetable.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold px-3 py-2.5 rounded-xl bg-gray-100 dark:bg-gray-700 text-gray-500 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-gray-600 transition-colors">
            <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
            Timetable
        </a>
    </div>
</div>

{{-- Stats row --}}
@if($periods->isNotEmpty())
<div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-6 gap-3">
    <div class="card p-3.5 text-center relative overflow-hidden">
        <div class="absolute top-0 left-0 w-full h-0.5 bg-blue-500"></div>
        <p class="text-2xl font-black text-gray-900 dark:text-white">{{ $classPeriods->count() }}</p>
        <p class="text-[10px] font-medium text-gray-400 mt-0.5">Class Periods</p>
    </div>
    <div class="card p-3.5 text-center relative overflow-hidden">
        <div class="absolute top-0 left-0 w-full h-0.5 bg-amber-400"></div>
        <p class="text-2xl font-black text-amber-500">{{ $breakPeriods->count() }}</p>
        <p class="text-[10px] font-medium text-gray-400 mt-0.5">Breaks</p>
    </div>
    <div class="card p-3.5 text-center relative overflow-hidden">
        <div class="absolute top-0 left-0 w-full h-0.5 bg-emerald-500"></div>
        <p class="text-2xl font-black text-emerald-600">{{ $classMinutes }}<span class="text-sm font-bold text-gray-400">m</span></p>
        <p class="text-[10px] font-medium text-gray-400 mt-0.5">Teaching Time</p>
    </div>
    <div class="card p-3.5 text-center relative overflow-hidden">
        <div class="absolute top-0 left-0 w-full h-0.5 bg-orange-400"></div>
        <p class="text-2xl font-black text-orange-500">{{ $breakMinutes }}<span class="text-sm font-bold text-gray-400">m</span></p>
        <p class="text-[10px] font-medium text-gray-400 mt-0.5">Break Time</p>
    </div>
    <div class="card p-3.5 text-center relative overflow-hidden">
        <div class="absolute top-0 left-0 w-full h-0.5" style="background:var(--primary)"></div>
        <p class="text-lg font-black" style="color:var(--primary)">{{ $startTime }}</p>
        <p class="text-[10px] font-medium text-gray-400 mt-0.5">Day Starts</p>
    </div>
    <div class="card p-3.5 text-center relative overflow-hidden">
        <div class="absolute top-0 left-0 w-full h-0.5 bg-rose-500"></div>
        <p class="text-lg font-black text-rose-600 dark:text-rose-400">{{ $endTime }}</p>
        <p class="text-[10px] font-medium text-gray-400 mt-0.5">Day Ends</p>
    </div>
</div>
@endif

{{-- Visual timeline --}}
@if($periods->isNotEmpty())
<div class="card p-5">
    <h3 class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-4">Visual Timeline</h3>
    <div class="flex items-stretch gap-0.5 rounded-xl overflow-hidden" style="height:40px">
        @foreach($periods as $p)
        @php
            $pct = $totalMinutes > 0 ? ($p->durationMinutes() / $totalMinutes * 100) : 0;
        @endphp
        <div class="relative group flex items-center justify-center text-[8px] font-bold text-white cursor-default transition-all hover:opacity-90"
             style="width:{{ max($pct, 3) }}%; background:{{ $p->is_break ? '#f59e0b' : 'var(--primary)' }};"
             title="{{ $p->name }}: {{ $p->timeRange() }} ({{ $p->durationMinutes() }}min)">
            @if($pct > 6)
            <span class="truncate px-1">{{ $p->name }}</span>
            @endif
            <div class="absolute bottom-full mb-2 left-1/2 -translate-x-1/2 bg-gray-900 text-white text-[10px] px-2.5 py-1.5 rounded-lg whitespace-nowrap opacity-0 group-hover:opacity-100 transition-opacity pointer-events-none z-10 shadow-xl">
                <strong>{{ $p->name }}</strong><br>
                {{ $p->timeRange() }} &middot; {{ $p->durationMinutes() }} min
                <div class="absolute top-full left-1/2 -translate-x-1/2 -mt-px border-4 border-transparent border-t-gray-900"></div>
            </div>
        </div>
        @endforeach
    </div>
    <div class="flex items-center justify-between mt-2">
        <span class="text-[10px] font-semibold text-gray-400">{{ $startTime }}</span>
        <div class="flex items-center gap-4">
            <span class="flex items-center gap-1.5 text-[10px] text-gray-400"><span class="w-2.5 h-2.5 rounded-sm bg-blue-500 inline-block"></span> Class</span>
            <span class="flex items-center gap-1.5 text-[10px] text-gray-400"><span class="w-2.5 h-2.5 rounded-sm bg-amber-400 inline-block"></span> Break</span>
        </div>
        <span class="text-[10px] font-semibold text-gray-400">{{ $endTime }}</span>
    </div>
</div>
@endif

{{-- Period list --}}
<div class="card p-0 overflow-hidden">
    @if($periods->isEmpty())
    <div class="py-16 text-center">
        <div class="w-16 h-16 rounded-full bg-blue-50 dark:bg-blue-900/20 flex items-center justify-center mx-auto mb-4">
            <svg class="w-8 h-8 text-blue-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        </div>
        <p class="text-sm font-semibold text-gray-900 dark:text-white">No periods configured</p>
        <p class="text-xs text-gray-400 mt-1 mb-4">Set up your school day by adding periods below, or use Quick Setup for a standard template.</p>
        @can('manage_timetable_periods')
        <button type="button" @click="showAddModal = true" class="inline-flex items-center gap-1.5 text-xs font-semibold px-4 py-2 rounded-lg text-white" style="background:var(--primary)">
            <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
            Add First Period
        </button>
        @endcan
    </div>
    @else
    {{-- Table header --}}
    <div class="grid grid-cols-12 gap-2 px-4 py-2.5 bg-gray-50 dark:bg-gray-700/30 text-[10px] font-bold text-gray-400 uppercase tracking-wider">
        <div class="col-span-1 text-center">#</div>
        <div class="col-span-3">Period</div>
        <div class="col-span-2 text-center">Start</div>
        <div class="col-span-2 text-center">End</div>
        <div class="col-span-1 text-center">Duration</div>
        <div class="col-span-1 text-center">Type</div>
        <div class="col-span-2 text-right pr-2">Actions</div>
    </div>
    <div class="divide-y divide-gray-50 dark:divide-gray-700/50">
        @foreach($periods as $p)
        <div class="relative group transition-colors hover:bg-gray-50/50 dark:hover:bg-gray-800/50">
            {{-- View mode --}}
            <div x-show="editing !== {{ $p->id }}" class="grid grid-cols-12 gap-2 items-center px-4 py-3">
                {{-- Order badge --}}
                <div class="col-span-1 text-center">
                    <span class="inline-flex items-center justify-center w-7 h-7 rounded-lg text-[11px] font-bold
                        {{ $p->is_break ? 'bg-amber-50 text-amber-600 dark:bg-amber-900/20 dark:text-amber-400' : 'bg-blue-50 text-blue-600 dark:bg-blue-900/20 dark:text-blue-400' }}">
                        {{ $p->sort_order }}
                    </span>
                </div>
                {{-- Name --}}
                <div class="col-span-3">
                    <p class="text-sm font-semibold text-gray-900 dark:text-white leading-tight">{{ $p->name }}</p>
                </div>
                {{-- Start time --}}
                <div class="col-span-2 text-center">
                    <span class="text-xs font-mono font-semibold text-gray-600 dark:text-gray-300 bg-gray-100 dark:bg-gray-700 px-2 py-1 rounded-md">{{ substr($p->start_time, 0, 5) }}</span>
                </div>
                {{-- End time --}}
                <div class="col-span-2 text-center">
                    <span class="text-xs font-mono font-semibold text-gray-600 dark:text-gray-300 bg-gray-100 dark:bg-gray-700 px-2 py-1 rounded-md">{{ substr($p->end_time, 0, 5) }}</span>
                </div>
                {{-- Duration --}}
                <div class="col-span-1 text-center">
                    <span class="text-xs font-bold {{ $p->is_break ? 'text-amber-500' : 'text-blue-500' }}">{{ $p->durationMinutes() }}m</span>
                </div>
                {{-- Type --}}
                <div class="col-span-1 text-center">
                    @if($p->is_break)
                    <span class="text-[9px] font-bold px-2 py-0.5 rounded-full bg-amber-50 text-amber-600 dark:bg-amber-900/20 dark:text-amber-400">Break</span>
                    @elseif($p->teacher_reserved && $p->student_reserved)
                    <span class="text-[9px] font-bold px-2 py-0.5 rounded-full bg-rose-50 text-rose-600 dark:bg-rose-900/20 dark:text-rose-400" title="{{ $p->reserved_label }}">{{ $p->reserved_label ?: 'School' }}</span>
                    @elseif($p->teacher_reserved)
                    <span class="text-[9px] font-bold px-2 py-0.5 rounded-full bg-violet-50 text-violet-600 dark:bg-violet-900/20 dark:text-violet-400" title="{{ $p->reserved_label }}">{{ $p->reserved_label ?: 'Teacher' }}</span>
                    @elseif($p->student_reserved)
                    <span class="text-[9px] font-bold px-2 py-0.5 rounded-full bg-cyan-50 text-cyan-600 dark:bg-cyan-900/20 dark:text-cyan-400" title="{{ $p->reserved_label }}">{{ $p->reserved_label ?: 'Student' }}</span>
                    @else
                    <span class="text-[9px] font-bold px-2 py-0.5 rounded-full" style="background:var(--primary-soft);color:var(--primary)">Class</span>
                    @endif
                </div>
                {{-- Actions --}}
                <div class="col-span-2 flex items-center justify-end gap-1 pr-1 opacity-0 group-hover:opacity-100 transition-opacity">
                    <button type="button" @click="editing = {{ $p->id }}" class="w-7 h-7 rounded-lg flex items-center justify-center text-gray-400 hover:text-blue-500 hover:bg-blue-50 dark:hover:bg-blue-900/20 transition-colors" title="Edit">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                    </button>
                    <button type="button" @click="confirmDelete('{{ route('admin.timetable.periods.destroy', $p) }}', '{{ $p->name }}')" class="w-7 h-7 rounded-lg flex items-center justify-center text-gray-400 hover:text-red-500 hover:bg-red-50 dark:hover:bg-red-900/20 transition-colors" title="Delete">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                    </button>
                </div>
            </div>

            {{-- Edit mode --}}
            <div x-show="editing === {{ $p->id }}" x-cloak class="px-4 py-4 border-l-4" style="border-left-color:var(--primary);background:color-mix(in srgb, var(--primary) 3%, white)">
                <form method="POST" action="{{ route('admin.timetable.periods.update', $p) }}" class="space-y-3">
                    @csrf @method('PUT')
                    {{-- Row 1: Name, times, order --}}
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                        <div>
                            <label class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider">Name</label>
                            <input type="text" name="name" value="{{ $p->name }}" required class="form-input w-full text-sm mt-1">
                        </div>
                        <div>
                            <label class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider">Start</label>
                            <input type="time" name="start_time" value="{{ substr($p->start_time, 0, 5) }}" required class="form-input w-full text-sm mt-1">
                        </div>
                        <div>
                            <label class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider">End</label>
                            <input type="time" name="end_time" value="{{ substr($p->end_time, 0, 5) }}" required class="form-input w-full text-sm mt-1">
                        </div>
                        <div>
                            <label class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider">Order</label>
                            <input type="number" name="sort_order" value="{{ $p->sort_order }}" min="0" class="form-input w-full text-sm mt-1">
                        </div>
                    </div>
                    {{-- Row 2: Type + actions --}}
                    <div class="flex flex-wrap items-center gap-3">
                        <div>
                            <label class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider">Type</label>
                            <select name="reserved_type" class="form-select text-xs mt-1">
                                <option value="none" {{ $p->reserved_type === 'none' ? 'selected' : '' }}>Class Period</option>
                                <option value="break" {{ $p->reserved_type === 'break' ? 'selected' : '' }}>Break / Recess</option>
                                <option value="teacher_activity" {{ $p->reserved_type === 'teacher_activity' ? 'selected' : '' }}>Teacher Activity (e.g. PLC)</option>
                                <option value="student_activity" {{ $p->reserved_type === 'student_activity' ? 'selected' : '' }}>Student Activity (e.g. Assembly)</option>
                                <option value="school_activity" {{ $p->reserved_type === 'school_activity' ? 'selected' : '' }}>Whole-School Activity</option>
                            </select>
                        </div>
                        <div class="ml-auto flex items-center gap-2">
                            <button type="submit" class="inline-flex items-center gap-1 text-xs font-bold px-4 py-2 rounded-lg text-white transition-colors shadow-sm" style="background:var(--primary)">
                                <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                Save
                            </button>
                            <button type="button" @click="editing = null" class="text-xs font-semibold px-3 py-2 rounded-lg bg-white dark:bg-gray-700 text-gray-500 hover:bg-gray-100 dark:hover:bg-gray-600 transition-colors border border-gray-200 dark:border-gray-600">Cancel</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
        @endforeach
    </div>
    @endif
</div>

@can('manage_timetable_periods')
{{-- Quick Setup --}}
<div class="card overflow-hidden" x-data="quickSetup()">
    <div class="px-5 py-4 border-b border-gray-100 dark:border-gray-700 flex items-center justify-between"
         style="background:linear-gradient(135deg, color-mix(in srgb, var(--primary) 5%, white), color-mix(in srgb, var(--primary) 3%, white))">
        <div class="flex items-center gap-3">
            <div class="w-9 h-9 rounded-xl flex items-center justify-center" style="background:var(--primary-soft)">
                <svg class="w-4.5 h-4.5" style="color:var(--primary)" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
            </div>
            <div>
                <h3 class="text-sm font-bold text-gray-900 dark:text-white">Quick Setup</h3>
                <p class="text-[10px] text-gray-400">Generate a complete school day in seconds</p>
            </div>
        </div>
        <span class="text-[9px] font-bold px-2 py-1 rounded-full uppercase tracking-wider" style="background:var(--primary-soft);color:var(--primary)">Template</span>
    </div>
    <div class="p-5">
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
            <div>
                <label class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider">School Starts</label>
                <input type="time" x-model="startTime" class="form-input w-full text-sm mt-1">
            </div>
            <div>
                <label class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider">Period Length</label>
                <div class="relative mt-1">
                    <input type="number" x-model.number="duration" min="20" max="120" class="form-input w-full text-sm pr-10">
                    <span class="absolute right-3 top-1/2 -translate-y-1/2 text-[10px] font-medium text-gray-400">min</span>
                </div>
            </div>
            <div>
                <label class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider">Total Periods</label>
                <input type="number" x-model.number="count" min="1" max="12" class="form-input w-full text-sm mt-1">
            </div>
            <div>
                <label class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider">Break After</label>
                <div class="relative mt-1">
                    <input type="number" x-model.number="breakAfter" min="1" :max="count" class="form-input w-full text-sm pr-16">
                    <span class="absolute right-3 top-1/2 -translate-y-1/2 text-[10px] font-medium text-gray-400">period</span>
                </div>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-x-6 gap-y-2 mt-4 pt-4 border-t border-gray-100 dark:border-gray-700">
            <label class="inline-flex items-center gap-2 text-xs text-gray-500">
                <span class="font-medium">Break duration:</span>
                <div class="relative">
                    <input type="number" x-model.number="breakDuration" min="5" max="60" class="form-input text-sm w-20 pr-10">
                    <span class="absolute right-3 top-1/2 -translate-y-1/2 text-[10px] text-gray-400">min</span>
                </div>
            </label>
            <label class="inline-flex items-center gap-2 text-xs cursor-pointer">
                <input type="checkbox" x-model="addLunch" class="w-4 h-4 rounded border-gray-300 text-amber-500 focus:ring-amber-500">
                <span class="font-medium text-gray-500">Add lunch break</span>
            </label>
            <template x-if="addLunch">
                <div class="inline-flex items-center gap-2 text-xs text-gray-500">
                    <span>after period</span>
                    <input type="number" x-model.number="lunchAfter" min="1" :max="count" class="form-input text-sm w-14">
                    <span>for</span>
                    <input type="number" x-model.number="lunchDuration" min="15" max="90" class="form-input text-sm w-14">
                    <span>min</span>
                </div>
            </template>
            <button type="button" @click="generate()" class="ml-auto inline-flex items-center gap-1.5 text-xs font-bold px-5 py-2.5 rounded-xl text-white transition-all hover:-translate-y-0.5" style="background:var(--primary);box-shadow:0 10px 15px -3px color-mix(in srgb, var(--primary) 20%, transparent)">
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                Preview
            </button>
        </div>
    </div>

    {{-- Generated preview --}}
    <template x-if="preview.length > 0">
        <div class="border-t border-gray-100 dark:border-gray-700">
            {{-- Mini timeline preview --}}
            <div class="px-5 pt-4 pb-2">
                <div class="flex items-stretch gap-px rounded-lg overflow-hidden" style="height:28px">
                    <template x-for="(p, i) in preview" :key="i">
                        <div class="flex items-center justify-center text-[7px] font-bold text-white"
                             :style="'width:' + (100/preview.length) + '%; background:' + (p.is_break ? '#f59e0b' : 'var(--primary)')">
                            <span class="truncate px-0.5" x-text="p.name"></span>
                        </div>
                    </template>
                </div>
                <div class="flex justify-between mt-1">
                    <span class="text-[9px] font-mono text-gray-400" x-text="preview[0]?.start"></span>
                    <span class="text-[9px] font-mono text-gray-400" x-text="preview[preview.length-1]?.end"></span>
                </div>
            </div>
            <div class="px-5 pb-2">
                <table class="w-full text-xs">
                    <thead>
                        <tr class="text-[10px] text-gray-400 uppercase tracking-wider">
                            <th class="py-1.5 text-left font-semibold">#</th>
                            <th class="py-1.5 text-left font-semibold">Name</th>
                            <th class="py-1.5 text-center font-semibold">Time</th>
                            <th class="py-1.5 text-center font-semibold">Duration</th>
                            <th class="py-1.5 text-center font-semibold">Type</th>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-for="(p, i) in preview" :key="i">
                            <tr class="border-t border-gray-50 dark:border-gray-700/50" :class="p.is_break ? 'bg-amber-50/30 dark:bg-amber-900/5' : ''">
                                <td class="py-2 font-bold text-gray-400" x-text="i + 1"></td>
                                <td class="py-2 font-semibold text-gray-900 dark:text-white" x-text="p.name"></td>
                                <td class="py-2 text-center"><span class="font-mono text-gray-500" x-text="p.start + ' – ' + p.end"></span></td>
                                <td class="py-2 text-center font-bold" :class="p.is_break ? 'text-amber-500' : 'text-blue-500'" x-text="p.duration + 'm'"></td>
                                <td class="py-2 text-center"><span class="text-[9px] font-bold px-2 py-0.5 rounded-full" :class="p.is_break ? 'bg-amber-50 text-amber-500 dark:bg-amber-900/20' : 'bg-blue-50 text-blue-500 dark:bg-blue-900/20'" x-text="p.is_break ? 'Break' : 'Class'"></span></td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
            <div class="px-5 py-3 bg-gray-50 dark:bg-gray-700/20 flex items-center justify-between">
                <div class="flex items-center gap-4 text-[10px] text-gray-400">
                    <span x-text="preview.filter(p => !p.is_break).length + ' class periods'"></span>
                    <span x-text="preview.filter(p => p.is_break).length + ' breaks'"></span>
                    <span x-text="preview.reduce((a,p) => a + p.duration, 0) + ' min total'"></span>
                </div>
                <div class="flex items-center gap-2">
                    <button type="button" @click="preview = []" class="text-xs font-semibold px-3 py-1.5 rounded-lg bg-white dark:bg-gray-700 text-gray-500 border border-gray-200 dark:border-gray-600 hover:bg-gray-100 transition-colors">Clear</button>
                    <form method="POST" action="{{ route('admin.timetable.periods.bulk-store') }}" x-ref="bulkForm">
                        @csrf
                        <input type="hidden" name="periods" :value="JSON.stringify(preview)">
                        <button type="button" @click="$dispatch('confirm-bulk', { form: $refs.bulkForm })" class="inline-flex items-center gap-1.5 text-xs font-bold px-4 py-1.5 rounded-lg bg-emerald-600 text-white hover:bg-emerald-700 shadow-sm transition-colors">
                            <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                            Apply All
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </template>
</div>
@endcan

{{-- Add Period Modal --}}
<div x-show="showAddModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" x-transition.opacity>
    <div class="fixed inset-0 bg-black/40 backdrop-blur-sm" @click="showAddModal = false"></div>
    <div class="relative bg-white dark:bg-gray-800 rounded-2xl shadow-2xl max-w-md w-full z-10 overflow-hidden" @click.stop>
        <div class="px-6 py-4 flex items-center gap-3" style="background:linear-gradient(90deg, var(--primary), color-mix(in srgb, var(--primary) 80%, black))">
            <svg class="w-5 h-5 text-white/80" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <h3 class="text-sm font-bold text-white">Add Period</h3>
        </div>
        <form method="POST" action="{{ route('admin.timetable.periods.store') }}" class="p-6 space-y-4">
            @csrf
            <div>
                <label class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider">Period Name <span class="text-red-500">*</span></label>
                <input type="text" name="name" required class="form-input w-full text-sm mt-1" placeholder="e.g. Period 1, Morning Break, Lunch">
            </div>
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider">Start Time <span class="text-red-500">*</span></label>
                    <input type="time" name="start_time" required class="form-input w-full text-sm mt-1">
                </div>
                <div>
                    <label class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider">End Time <span class="text-red-500">*</span></label>
                    <input type="time" name="end_time" required class="form-input w-full text-sm mt-1">
                </div>
            </div>
            <div>
                <label class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider">Sort Order</label>
                <input type="number" name="sort_order" class="form-input w-full text-sm mt-1" value="{{ ($periods->max('sort_order') ?? 0) + 1 }}" min="0">
            </div>
            <div>
                <label class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider mb-2 block">Period Type</label>
                <select name="reserved_type" class="form-select w-full text-sm">
                    <option value="none">Class Period (teachable)</option>
                    <option value="break">Break / Recess</option>
                    <option value="teacher_activity">Teacher Activity (e.g. PLC, Staff Meeting)</option>
                    <option value="student_activity">Student Activity (e.g. Assembly, Chapel)</option>
                    <option value="school_activity">Whole-School Activity</option>
                </select>
                <p class="text-[9px] text-gray-400 mt-1.5">Non-class types block auto-scheduling and appear as reserved on the grid.</p>
            </div>
            <div class="flex gap-2 pt-2">
                <button type="submit" class="flex-1 inline-flex items-center justify-center gap-1.5 px-4 py-2.5 text-sm font-bold text-white rounded-xl transition-all" style="background:var(--primary);box-shadow:0 10px 15px -3px color-mix(in srgb, var(--primary) 20%, transparent)">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                    Add Period
                </button>
                <button type="button" @click="showAddModal = false" class="px-4 py-2.5 text-sm font-semibold text-gray-500 bg-gray-100 dark:bg-gray-700 rounded-xl hover:bg-gray-200 dark:hover:bg-gray-600 transition-colors">Cancel</button>
            </div>
        </form>
    </div>
</div>

{{-- Confirm Delete Modal --}}
<div x-show="showConfirm" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" x-transition.opacity>
    <div class="fixed inset-0 bg-black/40 backdrop-blur-sm" @click="showConfirm = false"></div>
    <div class="relative bg-white dark:bg-gray-800 rounded-2xl shadow-2xl max-w-sm w-full z-10 overflow-hidden" @click.stop>
        <div class="p-6 text-center">
            <div class="w-14 h-14 rounded-full bg-red-50 dark:bg-red-900/20 flex items-center justify-center mx-auto mb-4">
                <svg class="w-7 h-7 text-red-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z"/>
                </svg>
            </div>
            <h3 class="text-base font-bold text-gray-900 dark:text-white mb-1">Delete Period</h3>
            <p class="text-sm text-gray-500 dark:text-gray-400 mb-1">Are you sure you want to delete <strong x-text="confirmName" class="text-gray-700 dark:text-gray-300"></strong>?</p>
            <p class="text-xs text-red-400">Any timetable slots using this period will also be removed.</p>
        </div>
        <div class="flex border-t border-gray-100 dark:border-gray-700">
            <button type="button" @click="showConfirm = false" class="flex-1 px-4 py-3 text-sm font-semibold text-gray-500 hover:bg-gray-50 dark:hover:bg-gray-700/50 transition-colors">Cancel</button>
            <form :action="confirmAction" method="POST" class="flex-1 border-l border-gray-100 dark:border-gray-700">
                @csrf @method('DELETE')
                <button type="submit" class="w-full px-4 py-3 text-sm font-bold text-red-600 hover:bg-red-50 dark:hover:bg-red-900/20 transition-colors">Delete</button>
            </form>
        </div>
    </div>
</div>

{{-- Confirm Bulk Apply Modal --}}
<div x-show="showBulkConfirm" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" x-transition.opacity>
    <div class="fixed inset-0 bg-black/40 backdrop-blur-sm" @click="showBulkConfirm = false"></div>
    <div class="relative bg-white dark:bg-gray-800 rounded-2xl shadow-2xl max-w-sm w-full z-10 overflow-hidden" @click.stop>
        <div class="p-6 text-center">
            <div class="w-14 h-14 rounded-full bg-emerald-50 dark:bg-emerald-900/20 flex items-center justify-center mx-auto mb-4">
                <svg class="w-7 h-7 text-emerald-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>
            <h3 class="text-base font-bold text-gray-900 dark:text-white mb-1">Replace All Periods</h3>
            <p class="text-sm text-gray-500 dark:text-gray-400">This will <strong class="text-gray-700 dark:text-gray-300">replace all existing periods</strong> with the generated ones.</p>
        </div>
        <div class="flex border-t border-gray-100 dark:border-gray-700">
            <button type="button" @click="showBulkConfirm = false" class="flex-1 px-4 py-3 text-sm font-semibold text-gray-500 hover:bg-gray-50 dark:hover:bg-gray-700/50 transition-colors">Cancel</button>
            <button type="button" @click="submitBulk()" class="flex-1 px-4 py-3 text-sm font-bold text-emerald-600 hover:bg-emerald-50 dark:hover:bg-emerald-900/20 transition-colors border-l border-gray-100 dark:border-gray-700">Apply</button>
        </div>
    </div>
</div>

</div>

@push('scripts')
<script>
function periodsPage() {
    return {
        editing: null,
        showAddModal: false,
        showConfirm: false,
        confirmAction: '',
        confirmName: '',
        showBulkConfirm: false,
        bulkFormRef: null,

        confirmDelete(action, name) {
            this.confirmAction = action;
            this.confirmName = name;
            this.showConfirm = true;
        },

        confirmBulk(formEl) {
            this.bulkFormRef = formEl;
            this.showBulkConfirm = true;
        },

        submitBulk() {
            if (this.bulkFormRef) this.bulkFormRef.submit();
        }
    };
}

function quickSetup() {
    return {
        startTime: '07:30',
        duration: 40,
        count: 8,
        breakAfter: 3,
        breakDuration: 15,
        addLunch: true,
        lunchAfter: 5,
        lunchDuration: 45,
        preview: [],
        generate() {
            this.preview = [];
            let [h, m] = this.startTime.split(':').map(Number);
            let order = 1;
            let periodNum = 0;

            for (let i = 0; i < this.count; i++) {
                periodNum++;
                const start = this.fmt(h, m);
                m += this.duration;
                while (m >= 60) { h++; m -= 60; }
                const end = this.fmt(h, m);
                this.preview.push({ name: 'Period ' + periodNum, start, end, is_break: false, sort_order: order++, duration: this.duration });

                if (periodNum === this.breakAfter) {
                    const bs = this.fmt(h, m);
                    m += this.breakDuration;
                    while (m >= 60) { h++; m -= 60; }
                    this.preview.push({ name: 'Break', start: bs, end: this.fmt(h, m), is_break: true, sort_order: order++, duration: this.breakDuration });
                }

                if (this.addLunch && periodNum === this.lunchAfter) {
                    const ls = this.fmt(h, m);
                    m += this.lunchDuration;
                    while (m >= 60) { h++; m -= 60; }
                    this.preview.push({ name: 'Lunch', start: ls, end: this.fmt(h, m), is_break: true, sort_order: order++, duration: this.lunchDuration });
                }
            }
        },
        fmt(h, m) { return String(h).padStart(2, '0') + ':' + String(m).padStart(2, '0'); }
    };
}
</script>
@endpush
@endsection
