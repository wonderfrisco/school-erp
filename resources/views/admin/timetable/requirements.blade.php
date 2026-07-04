@extends('layouts.app')
@section('page_title', 'Subject Requirements')
@section('breadcrumb')
<a href="{{ route('admin.timetable.index') }}" class="hover:underline" style="color:var(--primary)">Timetable</a>
<span class="mx-2">/</span><span>Requirements</span>
@endsection

@section('content')
<div class="space-y-5" x-data="reqPage()" x-cloak>

{{-- Header --}}
<div class="flex flex-wrap items-center justify-between gap-4">
    <div class="flex items-center gap-4">
        <div class="w-12 h-12 rounded-2xl flex items-center justify-center flex-shrink-0" style="background:linear-gradient(135deg, var(--primary), color-mix(in srgb, var(--primary) 80%, black))">
            <svg class="w-6 h-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
        </div>
        <div>
            <h1 class="text-xl font-extrabold text-gray-900 dark:text-white">Subject Requirements</h1>
            <p class="text-xs text-gray-400 mt-0.5">Define how many periods each subject needs per week</p>
        </div>
    </div>
    <div class="flex items-center gap-2">
        @if($classId && $requirements->isNotEmpty())
        <form method="POST" action="{{ route('admin.timetable.auto-generate') }}" x-ref="autoGenForm">
            @csrf <input type="hidden" name="class_id" value="{{ $classId }}">
        </form>
        <button type="button" @click="showConfirm('{{ route('admin.timetable.auto-generate') }}', 'Auto-Generate Timetable', 'This will <strong>clear the existing timetable</strong> for this class and auto-generate based on these requirements.', 'Generate', 'text-emerald-600 hover:bg-emerald-50 dark:hover:bg-emerald-900/20', 'action', 'POST')"
            class="inline-flex items-center gap-1.5 text-xs font-semibold px-4 py-2.5 rounded-xl text-white transition-all hover:-translate-y-0.5" style="background:var(--primary);box-shadow:0 10px 15px -3px color-mix(in srgb, var(--primary) 20%, transparent)">
            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
            Auto-Generate
        </button>
        @endif
        <a href="{{ route('admin.timetable.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold px-3 py-2.5 rounded-xl bg-gray-100 dark:bg-gray-700 text-gray-500 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-gray-600 transition-colors">
            <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
            Timetable
        </a>
    </div>
</div>

{{-- Class selector + stats --}}
<div class="card p-0 overflow-hidden">
    <div class="p-4 flex flex-wrap items-center gap-4">
        <form method="GET" class="flex items-center gap-2">
            <select name="class_id" onchange="this.form.submit()" class="form-input text-sm py-2.5 font-semibold" style="min-width:220px">
                @foreach($classes as $c)
                <option value="{{ $c->id }}" {{ $classId == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                @endforeach
            </select>
        </form>

        @if($requirements->isNotEmpty())
        @php $overallPct = $totalRequired > 0 ? round($totalAssigned / $totalRequired * 100) : 0; @endphp
        <div class="hidden sm:block h-8 w-px bg-gray-200 dark:bg-gray-700"></div>
        <div class="flex items-center gap-5 flex-wrap flex-1">
            <div class="flex items-center gap-2">
                <span class="w-7 h-7 rounded-lg flex items-center justify-center text-[10px] font-black" style="background:var(--primary-soft);color:var(--primary)">{{ $requirements->count() }}</span>
                <div><p class="text-xs font-bold text-gray-900 dark:text-white leading-none">{{ $requirements->count() }}</p><p class="text-[9px] text-gray-400">Subjects</p></div>
            </div>
            <div class="flex items-center gap-2">
                <span class="w-7 h-7 rounded-lg flex items-center justify-center text-[10px] font-black bg-violet-50 text-violet-600 dark:bg-violet-900/20 dark:text-violet-400">{{ $totalRequired }}</span>
                <div><p class="text-xs font-bold text-gray-900 dark:text-white leading-none">{{ $totalRequired }}</p><p class="text-[9px] text-gray-400">Required/wk</p></div>
            </div>
            <div class="flex items-center gap-2">
                <span class="w-7 h-7 rounded-lg flex items-center justify-center text-[10px] font-black {{ $overallPct >= 100 ? 'bg-emerald-50 text-emerald-600 dark:bg-emerald-900/20 dark:text-emerald-400' : 'bg-amber-50 text-amber-600 dark:bg-amber-900/20 dark:text-amber-400' }}">{{ $totalAssigned }}</span>
                <div><p class="text-xs font-bold leading-none {{ $overallPct >= 100 ? 'text-emerald-600' : 'text-amber-500' }}">{{ $totalAssigned }}/{{ $totalRequired }}</p><p class="text-[9px] text-gray-400">Assigned</p></div>
            </div>
            <div class="flex items-center gap-2">
                <span class="w-7 h-7 rounded-lg flex items-center justify-center text-[10px] font-black {{ $fulfilled === $requirements->count() ? 'bg-emerald-50 text-emerald-600 dark:bg-emerald-900/20' : 'bg-amber-50 text-amber-600 dark:bg-amber-900/20' }}">
                    @if($fulfilled === $requirements->count())<svg class="w-3.5 h-3.5 text-emerald-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>@else{{ $fulfilled }}@endif
                </span>
                <div><p class="text-xs font-bold leading-none {{ $fulfilled === $requirements->count() ? 'text-emerald-600' : 'text-amber-500' }}">{{ $fulfilled }}/{{ $requirements->count() }}</p><p class="text-[9px] text-gray-400">Fulfilled</p></div>
            </div>
            <div class="flex items-center gap-2">
                <span class="w-7 h-7 rounded-lg flex items-center justify-center text-[10px] font-black bg-gray-100 text-gray-500 dark:bg-gray-700 dark:text-gray-400">{{ max(0, $capacity - $totalRequired) }}</span>
                <div><p class="text-xs font-bold text-gray-900 dark:text-white leading-none">{{ max(0, $capacity - $totalRequired) }}</p><p class="text-[9px] text-gray-400">Free slots</p></div>
            </div>
        </div>
        @else
        <span class="text-xs text-gray-400">No subjects configured yet</span>
        @endif
    </div>

    {{-- Overall progress bar --}}
    @if($requirements->isNotEmpty())
    <div class="px-4 pb-3">
        <div class="flex items-center gap-3">
            <span class="text-[9px] font-bold text-gray-400 uppercase tracking-wider">Coverage</span>
            <div class="flex-1 h-1.5 bg-gray-100 dark:bg-gray-700 rounded-full overflow-hidden">
                <div class="h-full rounded-full transition-all {{ $overallPct >= 100 ? 'bg-emerald-500' : ($overallPct >= 50 ? 'bg-amber-400' : 'bg-red-400') }}" style="width:{{ min($overallPct, 100) }}%"></div>
            </div>
            <span class="text-[10px] font-bold {{ $overallPct >= 100 ? 'text-emerald-600' : 'text-amber-500' }}">{{ $overallPct }}%</span>
        </div>
    </div>
    @endif
</div>

{{-- Requirements table --}}
<div class="card p-0 overflow-hidden">
    @if($requirements->isEmpty())
    <div class="py-16 text-center">
        <div class="w-16 h-16 rounded-full flex items-center justify-center mx-auto mb-4" style="background:var(--primary-soft)">
            <svg class="w-8 h-8" style="color:var(--primary)" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
        </div>
        <p class="text-sm font-bold text-gray-900 dark:text-white">No requirements configured</p>
        <p class="text-xs text-gray-400 mt-1">Add subjects below to define how many periods each needs per week.</p>
    </div>
    @else
    {{-- Table header --}}
    <div class="hidden sm:grid grid-cols-12 gap-2 px-5 py-2.5 bg-gray-50 dark:bg-gray-700/30 text-[10px] font-bold text-gray-400 uppercase tracking-wider">
        <div class="col-span-3">Subject</div>
        <div class="col-span-2">Teacher</div>
        <div class="col-span-1 text-center">Room</div>
        <div class="col-span-1 text-center">Required</div>
        <div class="col-span-1 text-center">Assigned</div>
        <div class="col-span-3">Progress</div>
        <div class="col-span-1 text-right pr-2">Actions</div>
    </div>
    <div class="divide-y divide-gray-50 dark:divide-gray-700/50">
        @foreach($requirements as $req)
        @php
            $assigned = $req->assignedPeriods();
            $pct = $req->fulfillmentPercent();
            $ok = $assigned >= $req->periods_per_week;
        @endphp
        <div class="relative">
            {{-- View mode --}}
            <div x-show="editing !== {{ $req->id }}" class="grid grid-cols-12 gap-2 items-center px-5 py-3.5 group hover:bg-gray-50/50 dark:hover:bg-gray-800/30 transition-colors">
                {{-- Subject --}}
                <div class="col-span-12 sm:col-span-3">
                    <div class="flex items-center gap-2.5">
                        <span class="w-8 h-8 rounded-lg flex items-center justify-center text-[10px] font-black flex-shrink-0"
                            style="background:var(--primary-soft);color:var(--primary)">
                            {{ strtoupper(substr($req->subject?->code ?? $req->subject?->name ?? '?', 0, 2)) }}
                        </span>
                        <div>
                            <p class="text-sm font-semibold text-gray-900 dark:text-white leading-tight">{{ $req->subject?->name }}</p>
                            <div class="flex items-center gap-1.5 mt-0.5">
                                @if($req->needs_double_period)
                                <span class="text-[8px] font-bold px-1.5 py-px rounded-md bg-violet-100 text-violet-600 dark:bg-violet-900/30 dark:text-violet-400 uppercase tracking-wider">Double</span>
                                @endif
                                @if($req->subject?->code)
                                <span class="text-[9px] text-gray-400">{{ $req->subject->code }}</span>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
                {{-- Teacher --}}
                <div class="col-span-6 sm:col-span-2">
                    <p class="text-xs text-gray-600 dark:text-gray-400 truncate">{{ $req->teacher?->name ?? '—' }}</p>
                </div>
                {{-- Room --}}
                <div class="col-span-6 sm:col-span-1 text-center">
                    <p class="text-xs text-gray-400 truncate">{{ $req->preferredRoom?->name ?? '—' }}</p>
                </div>
                {{-- Required --}}
                <div class="col-span-3 sm:col-span-1 text-center">
                    <span class="text-sm font-black text-gray-700 dark:text-gray-300">{{ $req->periods_per_week }}</span>
                </div>
                {{-- Assigned --}}
                <div class="col-span-3 sm:col-span-1 text-center">
                    <span class="text-sm font-black {{ $ok ? 'text-emerald-600' : 'text-amber-500' }}">{{ $assigned }}</span>
                </div>
                {{-- Progress --}}
                <div class="col-span-6 sm:col-span-3">
                    <div class="flex items-center gap-2.5">
                        <div class="flex-1 h-2 bg-gray-100 dark:bg-gray-700 rounded-full overflow-hidden">
                            <div class="h-full rounded-full transition-all {{ $ok ? 'bg-emerald-500' : 'bg-amber-400' }}" style="width:{{ min($pct, 100) }}%"></div>
                        </div>
                        <div class="flex items-center gap-1 min-w-[52px] justify-end">
                            @if($ok)
                            <svg class="w-3.5 h-3.5 text-emerald-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                            @endif
                            <span class="text-[10px] font-bold {{ $ok ? 'text-emerald-600' : 'text-amber-500' }}">{{ $pct }}%</span>
                        </div>
                    </div>
                </div>
                {{-- Actions --}}
                <div class="col-span-12 sm:col-span-1 flex items-center justify-end gap-0.5 opacity-0 group-hover:opacity-100 transition-all">
                    <button type="button" @click="editing = {{ $req->id }}"
                        class="w-7 h-7 rounded-lg flex items-center justify-center text-gray-300 hover:bg-blue-50 dark:hover:bg-blue-900/20 transition-colors" style="--tw-text-opacity:1" title="Edit"
                        onmouseenter="this.style.color='var(--primary)'" onmouseleave="this.style.color=''">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                    </button>
                    <button type="button" @click="showConfirm('{{ route('admin.timetable.requirements.destroy', $req) }}', 'Remove Requirement', 'Remove <strong>{{ $req->subject?->name }}</strong> requirement?', 'Remove', 'text-red-600 hover:bg-red-50 dark:hover:bg-red-900/20', 'warning', 'DELETE')"
                        class="w-7 h-7 rounded-lg flex items-center justify-center text-gray-300 hover:text-red-500 hover:bg-red-50 dark:hover:bg-red-900/20 transition-all" title="Remove">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                    </button>
                </div>
            </div>

            {{-- Edit mode --}}
            <div x-show="editing === {{ $req->id }}" x-cloak class="px-5 py-4 border-l-4 transition-colors" style="border-left-color:var(--primary);background:color-mix(in srgb, var(--primary) 3%, white)">
                <form method="POST" action="{{ route('admin.timetable.requirements.update', $req) }}">
                    @csrf @method('PUT')
                    <div class="flex items-center gap-2.5 mb-3">
                        <span class="w-7 h-7 rounded-lg flex items-center justify-center text-[9px] font-black flex-shrink-0"
                            style="background:var(--primary-soft);color:var(--primary)">
                            {{ strtoupper(substr($req->subject?->code ?? $req->subject?->name ?? '?', 0, 2)) }}
                        </span>
                        <p class="text-sm font-bold text-gray-900 dark:text-white">{{ $req->subject?->name }}</p>
                    </div>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                        <div>
                            <label class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider">Teacher</label>
                            <div x-data="searchSelect({ items: {{ Js::from($teachers->map(fn($t) => ['id' => $t->id, 'name' => $t->name])) }}, modelKey: null, parent: null })"
                                 x-init="selectedId = '{{ $req->teacher_id ?? '' }}'; let f = items.find(i => String(i.id) === selectedId); selectedName = f?.name || ''; search = f?.name || '';"
                                 class="relative">
                                <input type="hidden" name="teacher_id" :value="selectedId">
                                <div class="relative mt-1">
                                    <input type="text" x-model="search" @focus="open = true" @click="open = true"
                                        class="form-input w-full text-sm pr-8" :placeholder="selectedName || 'Search...'"
                                        :class="selectedId ? 'font-semibold' : ''">
                                    <button type="button" x-show="selectedId" @click="clear()" class="absolute right-2 top-1/2 -translate-y-1/2 text-gray-400 hover:text-red-400">
                                        <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                                    </button>
                                </div>
                                <div x-show="open" @click.outside="open = false" x-cloak
                                    class="absolute z-30 left-0 right-0 mt-1 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-600 rounded-xl shadow-xl max-h-40 overflow-y-auto">
                                    <template x-for="item in filtered" :key="item.id">
                                        <button type="button" @click="select(item)" class="w-full text-left px-3 py-2 text-xs hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors" :class="selectedId == item.id ? 'font-bold' : ''">
                                            <span x-text="item.name"></span>
                                        </button>
                                    </template>
                                    <div x-show="filtered.length === 0" class="px-3 py-2 text-xs text-gray-400 text-center">No match</div>
                                </div>
                            </div>
                        </div>
                        <div>
                            <label class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider">Periods/Week</label>
                            <input type="number" name="periods_per_week" value="{{ $req->periods_per_week }}" min="1" max="15" required class="form-input w-full text-sm mt-1">
                        </div>
                        <div>
                            <label class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider">Room</label>
                            <select name="preferred_room_id" class="form-input w-full text-sm mt-1">
                                <option value="">Any room</option>
                                @foreach($rooms as $r)<option value="{{ $r->id }}" {{ $req->preferred_room_id == $r->id ? 'selected' : '' }}>{{ $r->name }}</option>@endforeach
                            </select>
                        </div>
                        <div class="flex items-end gap-2 pb-0.5">
                            <label class="inline-flex items-center gap-2 text-xs cursor-pointer">
                                <input type="checkbox" name="needs_double_period" value="1" {{ $req->needs_double_period ? 'checked' : '' }} class="w-4 h-4 rounded border-gray-300 text-violet-500 focus:ring-violet-500">
                                <span class="font-medium text-gray-600 dark:text-gray-300">Double</span>
                            </label>
                        </div>
                    </div>
                    <div class="flex items-center gap-2 mt-3">
                        <button type="submit" class="inline-flex items-center gap-1 text-xs font-bold px-4 py-2 rounded-lg text-white transition-colors" style="background:var(--primary)">
                            <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                            Save
                        </button>
                        <button type="button" @click="editing = null" class="text-xs font-semibold px-3 py-2 rounded-lg bg-white dark:bg-gray-700 text-gray-500 border border-gray-200 dark:border-gray-600 hover:bg-gray-100 dark:hover:bg-gray-600 transition-colors">Cancel</button>
                    </div>
                </form>
            </div>
        </div>
        @endforeach
    </div>

    {{-- Overall progress footer --}}
    @if($requirements->count() > 1)
    @php $overallPct = $totalRequired > 0 ? round($totalAssigned / $totalRequired * 100) : 0; @endphp
    <div class="px-5 py-3 bg-gray-50 dark:bg-gray-700/20 border-t border-gray-100 dark:border-gray-700 flex items-center gap-4">
        <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Overall</span>
        <div class="flex-1 h-2 bg-gray-200 dark:bg-gray-600 rounded-full overflow-hidden">
            <div class="h-full rounded-full transition-all {{ $overallPct >= 100 ? 'bg-emerald-500' : ($overallPct >= 50 ? 'bg-amber-400' : 'bg-red-400') }}" style="width:{{ min($overallPct, 100) }}%"></div>
        </div>
        <span class="text-xs font-bold {{ $overallPct >= 100 ? 'text-emerald-600' : 'text-amber-500' }}">{{ $totalAssigned }}/{{ $totalRequired }} ({{ $overallPct }}%)</span>
    </div>
    @endif
    @endif
</div>

{{-- Add Requirement --}}
@can('manage_settings')
<div class="card overflow-hidden">
    <div class="px-5 py-4 border-b border-gray-100 dark:border-gray-700 flex items-center gap-3"
         style="background:linear-gradient(135deg, color-mix(in srgb, var(--primary) 5%, white), color-mix(in srgb, var(--primary) 3%, white))">
        <div class="w-9 h-9 rounded-xl flex items-center justify-center" style="background:var(--primary-soft)">
            <svg class="w-4.5 h-4.5" style="color:var(--primary)" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
        </div>
        <div>
            <h3 class="text-sm font-bold text-gray-900 dark:text-white">Add Requirement</h3>
            <p class="text-[10px] text-gray-400">Assign a subject with its weekly period count</p>
        </div>
    </div>
    <form method="POST" action="{{ route('admin.timetable.requirements.store') }}" class="p-5" x-data="addReqForm()">
        @csrf
        <input type="hidden" name="class_id" value="{{ $classId }}">
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
            <div>
                <label class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider">Subject <span class="text-red-500">*</span></label>
                <select name="subject_id" required class="form-input w-full text-sm mt-1" x-model="subjectId" @change="fetchTeacher()">
                    <option value="">Select subject...</option>
                    @foreach($subjects as $s)
                    @if(!$requirements->contains('subject_id', $s->id))
                    <option value="{{ $s->id }}">{{ $s->name }}</option>
                    @endif
                    @endforeach
                </select>
            </div>
            <div x-data="searchSelect({
                    items: {{ Js::from($teachers->map(fn($t) => ['id' => $t->id, 'name' => $t->name])) }},
                    modelKey: 'teacherId',
                    parent: $data
                })" class="relative">
                <label class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider">
                    Teacher
                    <span x-show="$data.parent?.loadingTeacher" class="text-[9px] text-gray-400 font-normal ml-1">loading...</span>
                    <span x-show="$data.parent?.autoFilled && !$data.parent?.loadingTeacher" x-cloak class="text-[9px] font-normal ml-1" style="color:var(--primary)">auto-filled</span>
                </label>
                <input type="hidden" name="teacher_id" :value="selectedId">
                <div class="relative mt-1">
                    <input type="text" x-model="search" @focus="open = true" @click="open = true"
                        class="form-input w-full text-sm pr-8" :placeholder="selectedName || 'Search teacher...'"
                        :class="selectedId ? 'font-semibold' : ''">
                    <button type="button" x-show="selectedId" @click="clear()" class="absolute right-2 top-1/2 -translate-y-1/2 text-gray-400 hover:text-red-400">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
                <div x-show="open" @click.outside="open = false" x-cloak
                    class="absolute z-30 left-0 right-0 mt-1 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-600 rounded-xl shadow-xl max-h-48 overflow-y-auto">
                    <template x-for="item in filtered" :key="item.id">
                        <button type="button" @click="select(item)" class="w-full text-left px-3 py-2 text-xs hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors flex items-center gap-2"
                            :class="selectedId == item.id ? 'font-bold' : ''">
                            <span class="w-5 h-5 rounded-md flex items-center justify-center text-[8px] font-bold flex-shrink-0 bg-gray-100 dark:bg-gray-700 text-gray-500" x-text="item.name.substring(0,2).toUpperCase()"></span>
                            <span x-text="item.name" class="truncate"></span>
                        </button>
                    </template>
                    <div x-show="filtered.length === 0" class="px-3 py-3 text-xs text-gray-400 text-center">No teachers found</div>
                </div>
            </div>
            <div>
                <label class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider">Periods/Week <span class="text-red-500">*</span></label>
                <input type="number" name="periods_per_week" required min="1" max="15" value="3" class="form-input w-full text-sm mt-1">
            </div>
            <div>
                <label class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider">Preferred Room</label>
                <select name="preferred_room_id" class="form-input w-full text-sm mt-1">
                    <option value="">Any room</option>
                    @foreach($rooms as $r)<option value="{{ $r->id }}">{{ $r->name }}</option>@endforeach
                </select>
            </div>
        </div>
        <div class="flex items-center gap-4 mt-4 pt-4 border-t border-gray-100 dark:border-gray-700">
            <label class="inline-flex items-center gap-2.5 px-3 py-2 rounded-xl border border-gray-200 dark:border-gray-600 cursor-pointer hover:border-violet-300 transition-colors">
                <input type="checkbox" name="needs_double_period" value="1" class="w-4 h-4 rounded border-gray-300 text-violet-500 focus:ring-violet-500">
                <div>
                    <span class="text-xs font-semibold text-gray-700 dark:text-gray-300">Double Period</span>
                    <p class="text-[9px] text-gray-400">For labs, practicals, or extended sessions</p>
                </div>
            </label>
            <button type="submit" class="ml-auto inline-flex items-center gap-1.5 text-xs font-bold px-5 py-2.5 rounded-xl text-white transition-all hover:-translate-y-0.5" style="background:var(--primary);box-shadow:0 10px 15px -3px color-mix(in srgb, var(--primary) 20%, transparent)">
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                Add Requirement
            </button>
        </div>
    </form>
</div>

{{-- Capacity info --}}
@if($requirements->isNotEmpty())
<div class="flex items-center gap-3 px-1 text-[10px]">
    <span class="font-bold text-gray-400">Capacity:</span>
    <span class="text-gray-500">{{ $capacity }} slots/week ({{ count(\App\Models\TimetableSlot::activeDays()) }} days &times; {{ $periodCount ?? \App\Models\TimetablePeriod::teachable()->count() }} periods)</span>
    <span class="text-gray-300 dark:text-gray-600">&middot;</span>
    <span class="{{ $totalRequired > $capacity ? 'text-red-500 font-bold' : 'text-gray-500' }}">{{ $totalRequired }} required{{ $totalRequired > $capacity ? ' — exceeds capacity!' : '' }}</span>
</div>
@endif
@endcan

{{-- Confirm Modal --}}
@include('admin.timetable._confirm-modal')
</div>

@push('scripts')
<script>
function searchSelect({ items, modelKey, parent }) {
    return {
        items,
        search: '',
        open: false,
        selectedId: parent?.[modelKey] || '',
        selectedName: '',
        parent,
        init() {
            this.$watch(() => this.parent?.[modelKey], (val) => {
                this.selectedId = val || '';
                const found = this.items.find(i => String(i.id) === String(val));
                this.selectedName = found?.name || '';
                this.search = found?.name || '';
            });
            if (this.selectedId) {
                const found = this.items.find(i => String(i.id) === String(this.selectedId));
                this.selectedName = found?.name || '';
                this.search = found?.name || '';
            }
        },
        get filtered() {
            const q = this.search.toLowerCase();
            if (!q || q === this.selectedName?.toLowerCase()) return this.items;
            return this.items.filter(i => i.name.toLowerCase().includes(q));
        },
        select(item) {
            this.selectedId = String(item.id);
            this.selectedName = item.name;
            this.search = item.name;
            this.open = false;
            if (this.parent && modelKey) this.parent[modelKey] = String(item.id);
        },
        clear() {
            this.selectedId = '';
            this.selectedName = '';
            this.search = '';
            if (this.parent && modelKey) this.parent[modelKey] = '';
        }
    };
}

function addReqForm() {
    return {
        subjectId: '',
        teacherId: '',
        loadingTeacher: false,
        autoFilled: false,
        async fetchTeacher() {
            this.autoFilled = false;
            if (!this.subjectId) { this.teacherId = ''; return; }
            this.loadingTeacher = true;
            try {
                const res = await fetch(`{{ route('admin.timetable.subject-teacher') }}?class_id={{ $classId }}&subject_id=${this.subjectId}`, {
                    headers: { 'Accept': 'application/json' }
                });
                const data = await res.json();
                if (data.teacher_id) {
                    this.teacherId = String(data.teacher_id);
                    this.autoFilled = true;
                } else {
                    this.teacherId = '';
                }
            } catch (e) {}
            this.loadingTeacher = false;
        }
    };
}

function reqPage() {
    return {
        editing: null,
        confirmModal: false, confirmAction: '', confirmTitle: '', confirmMsg: '',
        confirmBtnText: 'Confirm', confirmBtnClass: 'text-red-600 hover:bg-red-50 dark:hover:bg-red-900/20',
        confirmIcon: 'warning', confirmFormMethod: 'POST',
        showConfirm(a, t, m, btn, cls, icon, method) {
            this.confirmAction = a; this.confirmTitle = t; this.confirmMsg = m;
            this.confirmBtnText = btn || 'Confirm';
            this.confirmBtnClass = cls || 'text-red-600 hover:bg-red-50 dark:hover:bg-red-900/20';
            this.confirmIcon = icon || 'warning';
            this.confirmFormMethod = method || 'POST';
            this.confirmModal = true;
        }
    };
}
</script>
@endpush
@endsection
