@extends('layouts.app')
@section('page_title', 'Teacher Assignments')
@section('breadcrumb')
<a href="{{ route('admin.timetable.index') }}" class="hover:underline" style="color:var(--primary)">Timetable</a>
<span class="mx-2">/</span><span>Teacher Assignments</span>
@endsection

@section('content')
<div class="space-y-5" x-data="taPage()" x-cloak x-init="@if($errors->addAssignment->any()) showAddModal = true @endif">

{{-- Header --}}
<div class="flex flex-wrap items-center justify-between gap-4">
    <div class="flex items-center gap-4">
        <div class="w-12 h-12 rounded-2xl flex items-center justify-center flex-shrink-0" style="background:linear-gradient(135deg, var(--primary), color-mix(in srgb, var(--primary) 80%, black))">
            <svg class="w-6 h-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
        </div>
        <div>
            <h1 class="text-xl font-extrabold text-gray-900 dark:text-white">Teacher Assignments</h1>
            <p class="text-xs text-gray-400 mt-0.5">Manage teaching loads &middot; Assign classes and subjects to teachers</p>
        </div>
    </div>
    <div class="flex items-center gap-2">
        @if($teacherId)
        <button type="button" @click="showAddModal = true"
            class="inline-flex items-center gap-1.5 text-xs font-semibold px-4 py-2.5 rounded-xl text-white transition-all hover:-translate-y-0.5" style="background:var(--primary);box-shadow:0 10px 15px -3px color-mix(in srgb, var(--primary) 20%, transparent)">
            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
            Add Assignment
        </button>
        @endif
        <a href="{{ route('admin.timetable.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold px-3 py-2.5 rounded-xl bg-gray-100 dark:bg-gray-700 text-gray-500 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-gray-600 transition-colors">
            <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
            Timetable
        </a>
    </div>
</div>

{{-- Teacher selector + load stats --}}
<div class="card p-0 overflow-hidden">
    <div class="p-4 flex flex-wrap items-center gap-4">
        <form method="GET" class="flex items-center gap-2">
            <select name="teacher_id" onchange="this.form.submit()" class="form-input text-sm py-2.5 font-semibold" style="min-width:250px">
                @foreach($teachers as $t)
                <option value="{{ $t->id }}" {{ $teacherId == $t->id ? 'selected' : '' }}>{{ $t->name }}</option>
                @endforeach
            </select>
        </form>

        @if($load)
        <div class="hidden sm:block h-8 w-px bg-gray-200 dark:bg-gray-700"></div>
        <div class="flex items-center gap-5 flex-wrap flex-1">
            <div class="flex items-center gap-2">
                <span class="w-7 h-7 rounded-lg flex items-center justify-center text-[10px] font-black" style="background:var(--primary-soft);color:var(--primary)">{{ $load['total_required'] }}</span>
                <div><p class="text-xs font-bold text-gray-900 dark:text-white leading-none">{{ $load['total_required'] }}</p><p class="text-[9px] text-gray-400">Periods/wk</p></div>
            </div>
            <div class="flex items-center gap-2">
                <span class="w-7 h-7 rounded-lg flex items-center justify-center text-[10px] font-black {{ $load['is_overloaded'] ? 'bg-red-50 text-red-600 dark:bg-red-900/20' : 'bg-emerald-50 text-emerald-600 dark:bg-emerald-900/20' }}">{{ $load['load_pct'] }}%</span>
                <div><p class="text-xs font-bold leading-none {{ $load['is_overloaded'] ? 'text-red-600' : 'text-emerald-600' }}">{{ $load['load_pct'] }}%</p><p class="text-[9px] text-gray-400">Load</p></div>
            </div>
            <div class="flex items-center gap-2">
                <span class="w-7 h-7 rounded-lg flex items-center justify-center text-[10px] font-black bg-blue-50 text-blue-600 dark:bg-blue-900/20">{{ $load['classes_count'] }}</span>
                <div><p class="text-xs font-bold text-gray-900 dark:text-white leading-none">{{ $load['classes_count'] }}</p><p class="text-[9px] text-gray-400">Classes</p></div>
            </div>
            <div class="flex items-center gap-2">
                <span class="w-7 h-7 rounded-lg flex items-center justify-center text-[10px] font-black bg-violet-50 text-violet-600 dark:bg-violet-900/20">{{ $load['subjects_count'] }}</span>
                <div><p class="text-xs font-bold text-gray-900 dark:text-white leading-none">{{ $load['subjects_count'] }}</p><p class="text-[9px] text-gray-400">Subjects</p></div>
            </div>
            {{-- Capacity --}}
            <div class="flex items-center gap-2 ml-auto">
                <form id="capacity-form" method="POST" action="{{ route('admin.timetable.teacher-capacity') }}" class="flex items-center gap-1.5">
                    @csrf
                    <input type="hidden" name="teacher_id" value="{{ $teacherId }}">
                    <span class="text-[9px] text-gray-400 font-medium">Max:</span>
                    <input type="number" name="max_weekly_periods" value="{{ $load['max_weekly'] }}" min="1" max="50" class="form-input text-xs py-1 w-14 text-center" form="capacity-form">
                    <button type="submit" form="capacity-form" class="text-[9px] font-bold px-2 py-1 rounded-lg text-white" style="background:var(--primary)">Set</button>
                </form>
            </div>
        </div>
        @endif
    </div>

    @if($load)
    <div class="px-4 pb-3">
        <div class="flex items-center gap-3">
            <span class="text-[9px] font-bold text-gray-400 uppercase tracking-wider">Load</span>
            <div class="flex-1 h-1.5 bg-gray-100 dark:bg-gray-700 rounded-full overflow-hidden">
                <div class="h-full rounded-full transition-all {{ $load['is_overloaded'] ? 'bg-red-500' : ($load['load_pct'] >= 70 ? 'bg-amber-400' : '') }}" style="width:{{ min($load['load_pct'], 100) }}%;{{ $load['load_pct'] < 70 ? 'background:var(--primary)' : '' }}"></div>
            </div>
            <span class="text-[10px] font-bold {{ $load['is_overloaded'] ? 'text-red-600' : '' }}" style="{{ !$load['is_overloaded'] ? 'color:var(--primary)' : '' }}">{{ $load['total_required'] }}/{{ $load['max_weekly'] }}</span>
            @if($load['is_overloaded'])<span class="text-[8px] font-bold text-red-500 bg-red-50 px-1.5 py-0.5 rounded-full uppercase">Overloaded</span>@endif
        </div>
    </div>
    @endif
</div>

{{-- Assignments table --}}
<div class="card p-0 overflow-hidden">
    @if($assignments->isEmpty())
    <div class="py-16 text-center">
        <div class="w-16 h-16 rounded-full flex items-center justify-center mx-auto mb-4" style="background:var(--primary-soft)">
            <svg class="w-8 h-8" style="color:var(--primary)" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
        </div>
        <p class="text-sm font-bold text-gray-900 dark:text-white">No assignments yet</p>
        <p class="text-xs text-gray-400 mt-1 mb-4">Assign classes and subjects to this teacher.</p>
        <button type="button" @click="showAddModal = true" class="inline-flex items-center gap-1.5 text-xs font-semibold px-4 py-2.5 rounded-xl text-white" style="background:var(--primary)">
            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
            Add First Assignment
        </button>
    </div>
    @else
    <div class="hidden sm:grid grid-cols-12 gap-2 px-5 py-2.5 bg-gray-50 dark:bg-gray-700/30 text-[10px] font-bold text-gray-400 uppercase tracking-wider">
        <div class="col-span-3">Class</div>
        <div class="col-span-3">Subject</div>
        <div class="col-span-1 text-center">Required</div>
        <div class="col-span-1 text-center">Assigned</div>
        <div class="col-span-2">Progress</div>
        <div class="col-span-1 text-center">Role</div>
        <div class="col-span-1 text-right pr-2">Actions</div>
    </div>
    <div class="divide-y divide-gray-50 dark:divide-gray-700/50">
        @foreach($assignments->sortBy(fn($a) => $a->class_?->name) as $a)
        @php $assigned = $a->assignedPeriods(); $pct = $a->periods_per_week > 0 ? round($assigned / $a->periods_per_week * 100) : 0; $ok = $assigned >= $a->periods_per_week; @endphp
        <div class="relative">
            <div x-show="editing !== {{ $a->id }}" class="grid grid-cols-12 gap-2 items-center px-5 py-3.5 group hover:bg-gray-50/50 dark:hover:bg-gray-800/30 transition-colors">
                <div class="col-span-6 sm:col-span-3">
                    <p class="text-sm font-semibold text-gray-900 dark:text-white">{{ $a->class_?->name }}</p>
                </div>
                <div class="col-span-6 sm:col-span-3">
                    <div class="flex items-center gap-2">
                        <span class="w-6 h-6 rounded-md flex items-center justify-center text-[8px] font-black flex-shrink-0" style="background:var(--primary-soft);color:var(--primary)">{{ strtoupper(substr($a->subject?->code ?? $a->subject?->name ?? '?', 0, 2)) }}</span>
                        <div>
                            <p class="text-xs font-medium text-gray-700 dark:text-gray-300">{{ $a->subject?->name }}</p>
                            @if($a->preferredRoom)<p class="text-[9px] text-gray-400">{{ $a->preferredRoom->name }}</p>@endif
                        </div>
                    </div>
                </div>
                <div class="col-span-3 sm:col-span-1 text-center">
                    <span class="text-sm font-black text-gray-700 dark:text-gray-300">{{ $a->periods_per_week }}</span>
                </div>
                <div class="col-span-3 sm:col-span-1 text-center">
                    <span class="text-sm font-black {{ $ok ? 'text-emerald-600' : 'text-amber-500' }}">{{ $assigned }}</span>
                </div>
                <div class="col-span-6 sm:col-span-2">
                    <div class="flex items-center gap-2">
                        <div class="flex-1 h-2 bg-gray-100 dark:bg-gray-700 rounded-full overflow-hidden">
                            <div class="h-full rounded-full transition-all {{ $ok ? 'bg-emerald-500' : 'bg-amber-400' }}" style="width:{{ min($pct, 100) }}%"></div>
                        </div>
                        <span class="text-[10px] font-bold min-w-[32px] text-right {{ $ok ? 'text-emerald-600' : 'text-amber-500' }}">{{ $pct }}%</span>
                    </div>
                </div>
                <div class="col-span-6 sm:col-span-1 text-center">
                    @if($a->is_class_teacher)
                    <span class="text-[8px] font-bold px-1.5 py-0.5 rounded-full uppercase tracking-wider" style="background:var(--primary-soft);color:var(--primary)">Class T.</span>
                    @endif
                </div>
                <div class="col-span-12 sm:col-span-1 flex items-center justify-end gap-0.5 opacity-0 group-hover:opacity-100 transition-all">
                    <button type="button" @click="editing = {{ $a->id }}" class="w-7 h-7 rounded-lg flex items-center justify-center text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors" onmouseenter="this.style.color='var(--primary)'" onmouseleave="this.style.color=''">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                    </button>
                    <button type="button" @click="showConfirm('{{ route('admin.timetable.teacher-assignments.destroy', $a) }}', 'Remove Assignment', 'Remove <strong>{{ $a->subject?->name }}</strong> for <strong>{{ $a->class_?->name }}</strong>?', 'Remove', 'text-red-600 hover:bg-red-50 dark:hover:bg-red-900/20', 'warning', 'DELETE')"
                        class="w-7 h-7 rounded-lg flex items-center justify-center text-gray-300 hover:text-red-500 hover:bg-red-50 dark:hover:bg-red-900/20 transition-all">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                    </button>
                </div>
            </div>
            {{-- Edit mode --}}
            <div x-show="editing === {{ $a->id }}" x-cloak class="px-5 py-4 border-l-4" style="border-left-color:var(--primary);background:color-mix(in srgb, var(--primary) 3%, white)">
                <form method="POST" action="{{ route('admin.timetable.teacher-assignments.update', $a) }}">
                    @csrf @method('PUT')
                    <p class="text-xs font-bold text-gray-900 dark:text-white mb-3">{{ $a->class_?->name }} &mdash; {{ $a->subject?->name }}</p>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                        <div>
                            <label class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider">Periods/Week</label>
                            <input type="number" name="periods_per_week" value="{{ $a->periods_per_week }}" min="1" max="15" required class="form-input w-full text-sm mt-1">
                        </div>
                        <div>
                            <label class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider">Room</label>
                            <select name="preferred_room_id" class="form-input w-full text-sm mt-1">
                                <option value="">Any</option>
                                @foreach($rooms as $r)<option value="{{ $r->id }}" {{ $a->preferred_room_id == $r->id ? 'selected' : '' }}>{{ $r->name }}</option>@endforeach
                            </select>
                        </div>
                        <div>
                            <label class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider">Max/Day</label>
                            <input type="number" name="max_periods_per_day" value="{{ $a->max_periods_per_day }}" min="1" max="10" class="form-input w-full text-sm mt-1" placeholder="No limit">
                        </div>
                        <div class="flex items-end gap-2 pb-0.5">
                            <label class="inline-flex items-center gap-2 text-xs cursor-pointer">
                                <input type="checkbox" name="is_class_teacher" value="1" {{ $a->is_class_teacher ? 'checked' : '' }} class="w-4 h-4 rounded" style="accent-color:var(--primary)">
                                <span class="font-medium text-gray-600 dark:text-gray-300">Class Teacher</span>
                            </label>
                        </div>
                    </div>
                    <div class="flex items-center gap-2 mt-3">
                        <button type="submit" class="inline-flex items-center gap-1 text-xs font-bold px-4 py-2 rounded-lg text-white" style="background:var(--primary)">
                            <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                            Save
                        </button>
                        <button type="button" @click="editing = null" class="text-xs font-semibold px-3 py-2 rounded-lg bg-white dark:bg-gray-700 text-gray-500 border border-gray-200 dark:border-gray-600">Cancel</button>
                    </div>
                </form>
            </div>
        </div>
        @endforeach
    </div>
    @endif
</div>

{{-- Availability Grid --}}
@if($teacherId && $periods->isNotEmpty())
<div class="card overflow-hidden" x-data="availGrid()">
    <div class="px-5 py-4 border-b border-gray-100 dark:border-gray-700 flex items-center justify-between"
         style="background:linear-gradient(135deg, color-mix(in srgb, var(--primary) 5%, white), color-mix(in srgb, var(--primary) 3%, white))">
        <div class="flex items-center gap-3">
            <div class="w-9 h-9 rounded-xl flex items-center justify-center" style="background:var(--primary-soft)">
                <svg class="w-4.5 h-4.5" style="color:var(--primary)" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
            </div>
            <div>
                <h3 class="text-sm font-bold text-gray-900 dark:text-white">Availability Preferences</h3>
                <p class="text-[10px] text-gray-400">Click to block/unblock time slots &middot; Red = unavailable</p>
            </div>
        </div>
        <div class="flex items-center gap-2">
            <span class="text-[9px] font-bold px-2 py-1 rounded-full bg-red-50 text-red-500" x-text="blocked + ' blocked'"></span>
            <button type="button" @click="saveAvailability()" :disabled="saving"
                class="inline-flex items-center gap-1 text-[10px] font-bold px-3 py-1.5 rounded-lg text-white transition-all" style="background:var(--primary)"
                :class="saving ? 'opacity-50' : ''">
                <svg x-show="!saving" class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                <span x-text="saving ? 'Saving...' : (dirty ? 'Save Changes' : 'Saved')"></span>
            </button>
        </div>
    </div>
    <div class="p-4 overflow-x-auto">
        <table class="w-full text-xs border-collapse min-w-[500px]">
            <thead>
                <tr>
                    <th class="px-2 py-2 text-left text-[10px] font-bold text-gray-400 uppercase tracking-wider w-28">Period</th>
                    @foreach($days as $day)
                    <th class="px-1 py-2 text-center text-[10px] font-bold text-gray-400 uppercase tracking-wider">
                        {{ \App\Models\TimetableSlot::shortDay($day) }}
                        <button type="button" @click="toggleDay('{{ $day }}')" class="block mx-auto mt-1 text-[8px] font-semibold px-1.5 py-0.5 rounded transition-colors"
                            :class="isDayBlocked('{{ $day }}') ? 'bg-red-50 text-red-400 hover:bg-red-100' : 'bg-gray-100 text-gray-400 hover:bg-gray-200'"
                            x-text="isDayBlocked('{{ $day }}') ? 'Blocked' : 'All'"></button>
                    </th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach($periods as $period)
                <tr class="{{ $period->is_break ? 'bg-amber-50/30 dark:bg-amber-900/5' : '' }}">
                    <td class="px-2 py-1.5">
                        <p class="font-semibold text-gray-700 dark:text-gray-300 text-[11px]">{{ $period->name }}</p>
                        <p class="text-[9px] text-gray-400 font-mono">{{ $period->timeRange() }}</p>
                    </td>
                    @foreach($days as $day)
                    <td class="px-1 py-1 text-center">
                        @if($period->is_break)
                        <div class="text-[9px] text-amber-400 py-1.5">—</div>
                        @else
                        <button type="button" @click="toggle('{{ $day }}', {{ $period->id }})"
                            class="w-full py-2.5 rounded-lg transition-all text-[9px] font-bold"
                            :class="isBlocked('{{ $day }}', {{ $period->id }})
                                ? 'bg-red-100 dark:bg-red-900/30 text-red-500 hover:bg-red-200 border border-red-200 dark:border-red-800'
                                : 'bg-emerald-50 dark:bg-emerald-900/10 text-emerald-500 hover:bg-emerald-100 border border-emerald-200 dark:border-emerald-800'">
                            <span x-text="isBlocked('{{ $day }}', {{ $period->id }}) ? '✕' : '✓'"></span>
                        </button>
                        @endif
                    </td>
                    @endforeach
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="px-4 pb-3 flex items-center gap-4 text-[10px] text-gray-400">
        <span class="flex items-center gap-1.5"><span class="w-3 h-3 rounded-sm bg-emerald-50 border border-emerald-200 inline-block"></span> Available</span>
        <span class="flex items-center gap-1.5"><span class="w-3 h-3 rounded-sm bg-red-100 border border-red-200 inline-block"></span> Blocked</span>
        <span class="ml-auto" x-show="dirty" x-cloak class="font-semibold" style="color:var(--primary)">Unsaved changes</span>
    </div>
</div>
@endif

{{-- Workload Overview Chart --}}
@if(count($allLoads) > 0)
<div class="card p-5">
    <div class="flex items-center justify-between mb-4">
        <div>
            <h3 class="text-sm font-bold text-gray-900 dark:text-white">Workload Overview</h3>
            <p class="text-[10px] text-gray-400">Teaching load across all staff</p>
        </div>
        @php $overloaded = collect($allLoads)->where('pct', '>', 100)->count(); @endphp
        @if($overloaded > 0)
        <span class="text-[9px] font-bold px-2 py-1 rounded-full bg-red-50 text-red-600 uppercase tracking-wider">{{ $overloaded }} overloaded</span>
        @endif
    </div>
    <div style="height:{{ min(count($allLoads) * 28 + 20, 350) }}px"><canvas id="workloadChart"></canvas></div>
</div>
@endif

{{-- Add Assignment Modal --}}
<div x-show="showAddModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" x-transition.opacity>
    <div class="fixed inset-0 bg-black/50 backdrop-blur-sm" @click="showAddModal = false"></div>
    <div class="relative bg-white dark:bg-gray-800 rounded-2xl shadow-2xl max-w-md w-full z-10 overflow-hidden" @click.stop>
        <div class="px-6 py-4 flex items-center gap-3" style="background:linear-gradient(90deg, var(--primary), color-mix(in srgb, var(--primary) 80%, black))">
            <svg class="w-5 h-5 text-white/80" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
            <h3 class="text-sm font-bold text-white">Add Assignment</h3>
        </div>
        <form method="POST" action="{{ route('admin.timetable.teacher-assignments.store') }}" class="p-6 space-y-4">
            @csrf
            <input type="hidden" name="teacher_id" value="{{ $teacherId }}">
            @if($errors->addAssignment->any())
            <div class="bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-500/30 rounded-xl px-3 py-2 text-[10px] text-red-600">
                @foreach($errors->addAssignment->all() as $e)<p>{{ $e }}</p>@endforeach
            </div>
            @endif

            <div>
                <label class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider">Class <span class="text-red-500">*</span></label>
                <select name="class_id" x-model="addClassId" @change="loadClassSubjects()" class="form-input w-full text-sm mt-1" required>
                    <option value="">Select class...</option>
                    @foreach($classes as $c)
                    <option value="{{ $c->id }}">{{ $c->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider">
                    Subject <span class="text-red-500">*</span>
                    <span x-show="loadingSubjects" class="text-[9px] text-gray-400 font-normal ml-1">loading...</span>
                    <span x-show="!loadingSubjects && addSubjectId && subjectFromReq" x-cloak class="text-[9px] font-normal ml-1" style="color:var(--primary)">from requirements</span>
                </label>
                <select name="subject_id" class="form-input w-full text-sm mt-1" required :disabled="!classSubjects.length" x-model="addSubjectId">
                    <option value="">Select subject...</option>
                    <template x-for="s in classSubjects" :key="s.id">
                        <option :value="s.id" x-text="s.name + (s.code ? ' (' + s.code + ')' : '') + (s.from_requirement ? ' ★' : '')"></option>
                    </template>
                </select>
                <p x-show="addClassId && !loadingSubjects && !classSubjects.length" class="text-[10px] text-amber-500 mt-1">No available subjects — all already assigned or none attached to this class</p>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider">Periods/Week <span class="text-red-500">*</span></label>
                    <input type="number" name="periods_per_week" required min="1" max="15" value="3" class="form-input w-full text-sm mt-1">
                </div>
                <div>
                    <label class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider">Room</label>
                    <select name="preferred_room_id" class="form-input w-full text-sm mt-1">
                        <option value="">Any room</option>
                        @foreach($rooms as $r)<option value="{{ $r->id }}">{{ $r->name }}</option>@endforeach
                    </select>
                </div>
            </div>

            <div class="flex items-center gap-4">
                <label class="inline-flex items-center gap-2.5 px-3 py-2 rounded-xl border border-gray-200 dark:border-gray-600 cursor-pointer transition-colors hover:border-gray-300">
                    <input type="checkbox" name="is_class_teacher" value="1" class="w-4 h-4 rounded" style="accent-color:var(--primary)">
                    <div>
                        <span class="text-xs font-semibold text-gray-700 dark:text-gray-300">Class Teacher</span>
                        <p class="text-[9px] text-gray-400">Designate as form/class teacher</p>
                    </div>
                </label>
            </div>

            <div class="flex gap-2 pt-1">
                <button type="submit" class="flex-1 inline-flex items-center justify-center gap-1.5 px-4 py-2.5 text-sm font-bold text-white rounded-xl transition-all hover:-translate-y-0.5" style="background:var(--primary);box-shadow:0 10px 15px -3px color-mix(in srgb, var(--primary) 20%, transparent)">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                    Add Assignment
                </button>
                <button type="button" @click="showAddModal = false" class="px-4 py-2.5 text-sm font-semibold text-gray-500 bg-gray-100 dark:bg-gray-700 rounded-xl hover:bg-gray-200 transition-colors">Cancel</button>
            </div>
        </form>
    </div>
</div>

{{-- Confirm Modal --}}
@include('admin.timetable._confirm-modal')

</div>

@push('scripts')
<script>
function availGrid() {
    return {
        unavailable: @json($availability ?? []),
        dirty: false,
        saving: false,
        get blocked() { return this.unavailable.length; },

        isBlocked(day, periodId) {
            return this.unavailable.some(u =>
                u.day === day && (u.period_id === null || u.period_id === periodId)
            );
        },

        isDayBlocked(day) {
            return this.unavailable.some(u => u.day === day && u.period_id === null);
        },

        toggle(day, periodId) {
            const idx = this.unavailable.findIndex(u => u.day === day && u.period_id === periodId);
            if (idx >= 0) {
                this.unavailable.splice(idx, 1);
            } else {
                const dayIdx = this.unavailable.findIndex(u => u.day === day && u.period_id === null);
                if (dayIdx >= 0) {
                    this.unavailable.splice(dayIdx, 1);
                    @foreach($periods->where('is_break', false) as $p)
                    if ({{ $p->id }} !== periodId) this.unavailable.push({ day, period_id: {{ $p->id }} });
                    @endforeach
                } else {
                    this.unavailable.push({ day, period_id: periodId });
                }
            }
            this.dirty = true;
        },

        toggleDay(day) {
            if (this.isDayBlocked(day)) {
                this.unavailable = this.unavailable.filter(u => u.day !== day);
            } else {
                this.unavailable = this.unavailable.filter(u => u.day !== day);
                this.unavailable.push({ day, period_id: null });
            }
            this.dirty = true;
        },

        async saveAvailability() {
            this.saving = true;
            try {
                await fetch('{{ route("admin.timetable.teacher-availability") }}', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' },
                    body: JSON.stringify({ teacher_id: {{ $teacherId ?? 'null' }}, unavailable: this.unavailable })
                });
                this.dirty = false;
            } catch (e) { console.error(e); }
            this.saving = false;
        }
    };
}

function taPage() {
    return {
        editing: null,
        showAddModal: false,
        addClassId: '',
        addSubjectId: '',
        subjectFromReq: false,
        classSubjects: [],
        loadingSubjects: false,
        confirmModal: false, confirmAction: '', confirmTitle: '', confirmMsg: '',
        confirmBtnText: 'Confirm', confirmBtnClass: 'text-red-600 hover:bg-red-50 dark:hover:bg-red-900/20',
        confirmIcon: 'warning', confirmFormMethod: 'POST',
        showConfirm(a, t, m, btn, cls, icon, method) {
            this.confirmAction = a; this.confirmTitle = t; this.confirmMsg = m;
            this.confirmBtnText = btn || 'Confirm';
            this.confirmBtnClass = cls || 'text-red-600 hover:bg-red-50 dark:hover:bg-red-900/20';
            this.confirmIcon = icon || 'warning'; this.confirmFormMethod = method || 'POST';
            this.confirmModal = true;
        },
        async loadClassSubjects() {
            this.classSubjects = [];
            this.addSubjectId = '';
            this.subjectFromReq = false;
            if (!this.addClassId) return;
            this.loadingSubjects = true;
            try {
                const res = await fetch(`{{ route('admin.timetable.class-subjects-for-teacher') }}?class_id=${this.addClassId}&teacher_id={{ $teacherId }}`, {
                    headers: { 'Accept': 'application/json' }
                });
                this.classSubjects = await res.json();
                const fromReq = this.classSubjects.find(s => s.from_requirement);
                if (fromReq) {
                    this.addSubjectId = String(fromReq.id);
                    this.subjectFromReq = true;
                }
            } catch (e) {}
            this.loadingSubjects = false;
        }
    };
}

document.addEventListener('DOMContentLoaded', function() {
    const pc = '{{ school_primary_color() }}';
    const isDark = document.documentElement.classList.contains('dark');
    const gridColor = isDark ? 'rgba(255,255,255,0.06)' : 'rgba(0,0,0,0.04)';

    @if(count($allLoads) > 0)
    const loads = @json(array_slice($allLoads, 0, 20));
    new Chart(document.getElementById('workloadChart'), {
        type: 'bar',
        data: {
            labels: loads.map(l => l.name),
            datasets: [{
                label: 'Load %',
                data: loads.map(l => l.pct),
                backgroundColor: loads.map(l => l.pct > 100 ? '#ef4444' : (l.pct > 70 ? '#f59e0b' : pc)),
                borderRadius: 4,
                borderSkipped: false,
                barThickness: 14,
            }]
        },
        options: {
            indexAxis: 'y',
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                x: { max: Math.max(100, ...loads.map(l => l.pct)) + 10, grid: { color: gridColor }, ticks: { callback: v => v + '%' } },
                y: { grid: { display: false }, ticks: { font: { size: 10 } } }
            },
            plugins: {
                legend: { display: false },
                tooltip: { callbacks: { label: ctx => ctx.raw + '% of capacity (' + loads[ctx.dataIndex].required + '/' + loads[ctx.dataIndex].max + ' periods)' }, boxPadding: 4, padding: 10, cornerRadius: 8 }
            }
        }
    });
    @endif
});
</script>
@endpush
@endsection
