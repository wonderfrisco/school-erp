@extends('layouts.app')
@section('page_title', 'Timetable')
@section('breadcrumb')<span>Timetable</span>@endsection

@section('content')
<div class="space-y-5" x-data="timetableGrid()" x-cloak>

{{-- Header --}}
<div class="flex flex-wrap items-center justify-between gap-4">
    <div class="flex items-center gap-4">
        <div class="w-12 h-12 rounded-2xl flex items-center justify-center flex-shrink-0" style="background:linear-gradient(135deg, var(--primary), color-mix(in srgb, var(--primary) 80%, black)); box-shadow:0 10px 15px -3px color-mix(in srgb, var(--primary) 20%, transparent)">
            <svg class="w-6 h-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
        </div>
        <div>
            <h1 class="text-xl font-extrabold text-gray-900 dark:text-white">Class Timetable</h1>
            <p class="text-xs text-gray-400 mt-0.5">Drag slots to rearrange &middot; Click empty cells to assign &middot; Hover for actions</p>
        </div>
    </div>
    <div class="flex items-center gap-2 flex-wrap">
        @if($classId)
        <a href="{{ route('admin.timetable.export.pdf', ['class_id' => $classId]) }}" target="_blank"
           class="inline-flex items-center gap-1.5 text-[10px] font-semibold px-3 py-2 rounded-xl border shadow-sm hover:-translate-y-0.5 transition-all" style="background:#fff7ed;border-color:#fed7aa;color:#ea580c">
            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
            Export PDF</a>
        <a href="{{ route('admin.timetable.export.master-pdf') }}" target="_blank"
           class="inline-flex items-center gap-1.5 text-[10px] font-semibold px-3 py-2 rounded-xl border shadow-sm bg-white dark:bg-gray-800 border-gray-200 dark:border-gray-700 text-gray-500 hover:-translate-y-0.5 transition-all">
            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
            Master PDF</a>
        @endif
    </div>
</div>

{{-- Toolbar card --}}
<div class="card p-4">
    <div class="flex items-center gap-3 flex-wrap">
        {{-- Class selector --}}
        <form method="GET" class="flex items-center gap-2">
            <select name="class_id" onchange="this.form.submit()" class="form-input text-sm py-2.5 font-semibold" style="min-width:220px">
                @foreach($classes as $c)
                <option value="{{ $c->id }}" {{ $classId == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                @endforeach
            </select>
        </form>

        <div class="h-6 w-px bg-gray-200 dark:bg-gray-700 hidden sm:block"></div>

        @if($classId)
        {{-- Auto-generate --}}
        <form method="POST" action="{{ route('admin.timetable.auto-generate') }}" x-ref="autoGenForm">
            @csrf <input type="hidden" name="class_id" value="{{ $classId }}">
            <button type="button" @click="showConfirm('{{ route('admin.timetable.auto-generate') }}', 'Auto-Generate Timetable', 'This will <strong>clear the current timetable</strong> for this class and auto-generate based on subject requirements.', 'Generate', 'text-violet-600 hover:bg-violet-50 dark:hover:bg-violet-900/20', 'action', 'POST', {class_id: '{{ $classId }}'})"
                class="inline-flex items-center gap-1.5 text-xs font-semibold px-3.5 py-2.5 rounded-xl text-white transition-all hover:-translate-y-0.5" style="background:var(--primary);box-shadow:0 10px 15px -3px color-mix(in srgb, var(--primary) 20%, transparent)">
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                Auto-Generate
            </button>
        </form>

        {{-- Copy --}}
        <form method="POST" action="{{ route('admin.timetable.copy') }}" class="flex items-center gap-1.5" x-ref="copyForm">
            @csrf <input type="hidden" name="from_class_id" value="{{ $classId }}">
            <select name="to_class_id" required class="form-input text-xs py-2 rounded-lg" style="min-width:150px" x-ref="copyTarget">
                <option value="">Copy to class...</option>
                @foreach($classes->where('id', '!=', $classId) as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach
            </select>
            <button type="button" @click="if($refs.copyTarget.value) showConfirm('{{ route('admin.timetable.copy') }}', 'Copy Timetable', 'This will <strong>overwrite</strong> the target class timetable with this one.', 'Copy', 'text-blue-600 hover:bg-blue-50 dark:hover:bg-blue-900/20', 'info', 'POST', {from_class_id: '{{ $classId }}', to_class_id: $refs.copyTarget.value})"
                class="text-xs font-semibold px-3 py-2 rounded-lg bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-gray-600 transition-colors">
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
            </button>
        </form>

        <div class="h-6 w-px bg-gray-200 dark:bg-gray-700 hidden sm:block"></div>

        {{-- Save version --}}
        <form method="POST" action="{{ route('admin.timetable.versions.store') }}" class="flex items-center gap-1.5">
            @csrf
            <input type="text" name="name" required class="form-input text-xs py-2 rounded-lg" style="width:140px" placeholder="Version name...">
            <button type="submit" class="text-xs font-semibold px-3 py-2 rounded-lg bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-gray-600 transition-colors">
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4"/></svg>
            </button>
        </form>
        @endif
    </div>
</div>

{{-- Unfulfilled requirements warning --}}
@if($unfulfilledReqs->isNotEmpty())
<div class="bg-amber-50 dark:bg-amber-900/10 border border-amber-200 dark:border-amber-800 rounded-xl px-4 py-3 flex items-start gap-3">
    <svg class="w-4 h-4 text-amber-500 flex-shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
    <div>
        <p class="text-xs font-bold text-amber-700 dark:text-amber-400">{{ $unfulfilledReqs->count() }} subject{{ $unfulfilledReqs->count() > 1 ? 's' : '' }} not fully scheduled</p>
        <p class="text-[10px] text-amber-600 dark:text-amber-500 mt-0.5">
            @foreach($unfulfilledReqs as $ur){{ $ur->subject?->name }} ({{ $ur->assignedPeriods() }}/{{ $ur->periods_per_week }}){{ !$loop->last ? ', ' : '' }}@endforeach
            — <a href="{{ route('admin.timetable.requirements', ['class_id' => $classId]) }}" class="underline hover:no-underline font-semibold">manage requirements</a>
        </p>
    </div>
</div>
@endif

{{-- Stats row --}}
@if($classId && $periods->isNotEmpty())
<div class="grid grid-cols-2 sm:grid-cols-5 gap-3">
    <div class="card p-3 text-center relative overflow-hidden">
        <div class="absolute top-0 left-0 w-full h-0.5" style="background:linear-gradient(90deg, var(--primary), color-mix(in srgb, var(--primary) 60%, white))"></div>
        <p class="text-2xl font-black text-gray-900 dark:text-white">{{ $filledCount }}<span class="text-sm font-bold text-gray-300">/{{ $totalCapacity }}</span></p>
        <p class="text-[10px] font-medium text-gray-400 mt-0.5">Slots Filled</p>
    </div>
    <div class="card p-3 text-center relative overflow-hidden">
        <div class="absolute top-0 left-0 w-full h-0.5" style="background:linear-gradient(90deg,#10b981,#34d399)"></div>
        <p class="text-2xl font-black {{ $fillPct >= 80 ? 'text-emerald-600' : ($fillPct >= 40 ? 'text-amber-500' : 'text-red-500') }}">{{ $fillPct }}<span class="text-sm font-bold">%</span></p>
        <p class="text-[10px] font-medium text-gray-400 mt-0.5">Coverage</p>
    </div>
    <div class="card p-3 text-center relative overflow-hidden">
        <div class="absolute top-0 left-0 w-full h-0.5" style="background:linear-gradient(90deg, var(--primary), color-mix(in srgb, var(--primary) 50%, white))"></div>
        <p class="text-2xl font-black" style="color:var(--primary)">{{ $uniqueSubjects }}</p>
        <p class="text-[10px] font-medium text-gray-400 mt-0.5">Subjects</p>
    </div>
    <div class="card p-3 text-center relative overflow-hidden">
        <div class="absolute top-0 left-0 w-full h-0.5" style="background:linear-gradient(90deg,#f59e0b,#fbbf24)"></div>
        <p class="text-2xl font-black text-amber-500">{{ $uniqueTeachers }}</p>
        <p class="text-[10px] font-medium text-gray-400 mt-0.5">Teachers</p>
    </div>
    <div class="card p-3 text-center relative overflow-hidden">
        <div class="absolute top-0 left-0 w-full h-0.5" style="background:linear-gradient(90deg,#ef4444,#f87171)"></div>
        <p class="text-2xl font-black text-gray-900 dark:text-white">{{ $totalCapacity - $filledCount }}</p>
        <p class="text-[10px] font-medium text-gray-400 mt-0.5">Empty Slots</p>
    </div>
</div>
@endif

{{-- Conflict errors --}}
@if($errors->has('conflict'))
<div class="bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-500/30 rounded-xl px-4 py-3 text-sm text-red-700 dark:text-red-300 flex items-center gap-2">
    <svg class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
    <strong>Conflict:</strong> {{ $errors->first('conflict') }}
</div>
@endif

{{-- Drag feedback toast --}}
<div x-show="toast" x-transition.opacity class="fixed top-4 right-4 z-50 px-5 py-3 rounded-2xl shadow-2xl text-sm font-semibold flex items-center gap-2"
     :class="toastType === 'success' ? 'bg-emerald-500 text-white' : 'bg-red-500 text-white'">
    <template x-if="toastType === 'success'"><svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg></template>
    <template x-if="toastType !== 'success'"><svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg></template>
    <span x-text="toastMsg"></span>
</div>

{{-- Subject fulfillment chips --}}
@if($requirements->isNotEmpty())
<div class="card p-3.5">
    <div class="flex items-center gap-2 flex-wrap">
        <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider mr-1">Requirements:</span>
        @foreach($requirements as $req)
        @php $assigned = $req->assignedPeriods(); $ok = $assigned >= $req->periods_per_week; $pct = $req->periods_per_week > 0 ? round($assigned / $req->periods_per_week * 100) : 0; @endphp
        <span class="inline-flex items-center gap-1.5 text-[10px] font-semibold px-2.5 py-1.5 rounded-lg border transition-all
            {{ $ok ? 'bg-emerald-50 border-emerald-200 text-emerald-700 dark:bg-emerald-900/20 dark:border-emerald-800 dark:text-emerald-400' : 'bg-amber-50 border-amber-200 text-amber-700 dark:bg-amber-900/20 dark:border-amber-800 dark:text-amber-400' }}">
            @if($ok)<svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>@endif
            {{ $req->subject?->name }}: {{ $assigned }}/{{ $req->periods_per_week }}
        </span>
        @endforeach
    </div>
</div>
@endif

{{-- Timetable grid --}}
@if($periods->isEmpty())
<div class="card p-16 text-center">
    <div class="w-16 h-16 rounded-full flex items-center justify-center mx-auto mb-4" style="background:var(--primary-soft)">
        <svg class="w-8 h-8" style="color:var(--primary)" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
    </div>
    <p class="text-sm font-bold text-gray-900 dark:text-white">No periods configured</p>
    <p class="text-xs text-gray-400 mt-1 mb-4">Set up your school day structure before creating a timetable.</p>
    <a href="{{ route('admin.timetable.periods') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold px-4 py-2.5 rounded-xl text-white transition-all" style="background:var(--primary);box-shadow:0 10px 15px -3px color-mix(in srgb, var(--primary) 20%, transparent)">
        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        Configure Periods
    </a>
</div>
@else
<div class="card p-0 overflow-x-auto">
    <table class="w-full text-xs border-collapse min-w-[750px]" id="timetable-grid">
        <thead>
            <tr>
                <th class="px-3 py-3 text-left text-[10px] font-bold text-gray-400 uppercase tracking-wider w-28 border-b-2 border-gray-100 dark:border-gray-700 bg-gray-50/80 dark:bg-gray-700/30 sticky left-0 z-10">
                    <span class="flex items-center gap-1.5">
                        <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        Period
                    </span>
                </th>
                @foreach($days as $day)
                @php $isToday = strtolower(now()->format('l')) === $day; @endphp
                <th class="px-2 py-3 text-center text-[10px] font-bold uppercase tracking-wider border-b-2 border-gray-100 dark:border-gray-700 bg-gray-50/80 dark:bg-gray-700/30"
                    @if($isToday) style="color:var(--primary);background:color-mix(in srgb, var(--primary) 6%, white)" @endif>
                    <span class="flex flex-col items-center">
                        {{ \App\Models\TimetableSlot::shortDay($day) }}
                        @if($isToday)<span class="w-1.5 h-1.5 rounded-full mt-1" style="background:var(--primary)"></span>@endif
                    </span>
                </th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @foreach($periods as $period)
            @php $isReserved = $period->isReserved(); $blocksStudents = $period->blocksStudents(); @endphp
            <tr class="{{ $isReserved ? 'bg-gradient-to-r from-amber-50/40 to-orange-50/20 dark:from-amber-900/5 dark:to-orange-900/5' : 'hover:bg-gray-50/30 dark:hover:bg-gray-800/20' }} transition-colors">
                <td class="px-3 py-2.5 border-b border-gray-100/80 dark:border-gray-700/50 sticky left-0 bg-white dark:bg-gray-800 z-10">
                    <div class="flex items-center gap-2">
                        @php $barColor = $period->is_break ? 'bg-amber-400' : ($period->teacher_reserved && $period->student_reserved ? 'bg-rose-400' : ($period->teacher_reserved ? 'bg-violet-400' : ($period->student_reserved ? 'bg-cyan-400' : ''))); @endphp
                        <span class="w-1.5 h-6 rounded-full flex-shrink-0 {{ $barColor }}" @if(!$isReserved) style="background:var(--primary)" @endif></span>
                        <div>
                            <p class="font-bold text-gray-700 dark:text-gray-300 text-[11px]">{{ $period->name }}</p>
                            <p class="text-[9px] text-gray-400 font-mono">{{ $period->timeRange() }}</p>
                            @if($period->student_reserved && $period->studentLabel())<p class="text-[8px] font-bold text-cyan-500">{{ $period->studentLabel() }}</p>@endif
                        </div>
                    </div>
                </td>
                @foreach($days as $day)
                @php $slot = $slots->get($period->id . '-' . $day)?->first(); $isToday = strtolower(now()->format('l')) === $day; @endphp
                <td class="px-1 py-1 border-b border-gray-100/60 dark:border-gray-700/40 border-l border-gray-100/60 dark:border-gray-700/30
                    "
                    @if($isToday) style="background:color-mix(in srgb, var(--primary) 4%, transparent)" @endif
                    data-period="{{ $period->id }}" data-day="{{ $day }}"
                    @if(!$blocksStudents)
                    @dragover.prevent="handleDragOver($event)"
                    @dragleave="handleDragLeave($event)"
                    @drop.prevent="handleDrop($event, {{ $period->id }}, '{{ $day }}')"
                    @endif>

                    @if($blocksStudents)
                    <div class="text-center py-2.5">
                        <span class="inline-flex items-center gap-1 text-[9px] font-bold {{ $period->is_break ? 'text-amber-400' : 'text-cyan-500' }}">
                            <svg class="w-2.5 h-2.5" fill="currentColor" viewBox="0 0 20 20"><path d="M10 2a.75.75 0 01.75.75v1.5a.75.75 0 01-1.5 0v-1.5A.75.75 0 0110 2zM10 15a.75.75 0 01.75.75v1.5a.75.75 0 01-1.5 0v-1.5A.75.75 0 0110 15zM10 7a3 3 0 100 6 3 3 0 000-6z"/></svg>
                            {{ $period->studentLabel() }}
                        </span>
                    </div>
                    @elseif($slot)
                    @php $isBlock = $slot->is_block_start; @endphp
                    <div class="rounded-xl p-2 border min-h-[52px] relative group cursor-grab active:cursor-grabbing transition-all hover:shadow-md hover:-translate-y-px {{ $isBlock ? 'bg-violet-50 dark:bg-violet-900/20 border-violet-200 dark:border-violet-800/30' : '' }}"
                        @if(!$isBlock) style="background:color-mix(in srgb, var(--primary) 8%, white);border-color:color-mix(in srgb, var(--primary) 15%, transparent)" @endif
                        draggable="true"
                        @dragstart="handleDragStart($event, {{ $slot->id }})"
                        @dragend="handleDragEnd($event)"
                        data-slot-id="{{ $slot->id }}">

                        <p class="font-bold text-[10px] leading-tight {{ $isBlock ? 'text-violet-800 dark:text-violet-300' : '' }}" @if(!$isBlock) style="color:color-mix(in srgb, var(--primary) 85%, black)" @endif>{{ $slot->subject?->name ?? '—' }}</p>
                        @if($slot->teacher)<p class="text-[9px] mt-0.5 {{ $isBlock ? 'text-violet-500' : '' }}" @if(!$isBlock) style="color:var(--primary)" @endif>{{ $slot->teacher->name }}</p>@endif
                        @if($slot->room_)<p class="text-[8px] mt-0.5 flex items-center gap-0.5 {{ $isBlock ? 'text-violet-400' : '' }}" @if(!$isBlock) style="color:color-mix(in srgb, var(--primary) 60%, gray)" @endif><svg class="w-2 h-2" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/></svg>{{ $slot->room_->name }}</p>@endif

                        @if($slot->is_block_start)
                        <span class="absolute top-1 right-1 text-[6px] font-black text-violet-600 bg-violet-100 dark:bg-violet-900/40 px-1 py-px rounded-md uppercase tracking-wider">Block</span>
                        @endif

                        {{-- Hover actions --}}
                        <div class="absolute -top-1 -right-1 hidden group-hover:flex items-center gap-0.5 z-20">
                            <button type="button" @click.stop="editSlot({{ $slot->id }}, {{ $slot->subject_id ?? 'null' }}, {{ $slot->teacher_id ?? 'null' }}, {{ $slot->room_id ?? 'null' }}, {{ $slot->is_block_start ? 'true' : 'false' }})"
                                class="w-5 h-5 rounded-lg text-white flex items-center justify-center shadow-lg transition-all" style="background:var(--primary)" title="Edit">
                                <svg class="w-2.5 h-2.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                            </button>
                            <button type="button" @click.stop="showConfirm('{{ route('admin.timetable.slots.destroy', $slot) }}', 'Clear Slot', 'Remove <strong>{{ $slot->subject?->name }}</strong> from this time slot?', 'Clear', 'text-red-600 hover:bg-red-50 dark:hover:bg-red-900/20', 'warning', 'DELETE')"
                                class="w-5 h-5 rounded-lg bg-red-500 text-white flex items-center justify-center hover:bg-red-600 shadow-lg transition-all" title="Clear">
                                <svg class="w-2.5 h-2.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>
                        </div>
                    </div>
                    @else
                    @can('manage_timetable')
                    <div class="min-h-[52px] relative"
                         x-data="{ show: false }" @click.outside="show=false">
                        <form method="POST" action="{{ route('admin.timetable.slots.store') }}">
                            @csrf
                            <input type="hidden" name="period_id" value="{{ $period->id }}">
                            <input type="hidden" name="class_id" value="{{ $classId }}">
                            <input type="hidden" name="day" value="{{ $day }}">
                            <div x-show="show" x-cloak x-transition.scale.origin.top class="space-y-1 p-0.5">
                                <select name="subject_id" required class="w-full text-[9px] border border-gray-200 dark:border-gray-600 rounded-md px-1.5 py-1 bg-white dark:bg-gray-800 focus:ring-1 focus:ring-blue-400 focus:border-blue-400">
                                    <option value="">Subject...</option>
                                    @foreach($subjects as $subj)<option value="{{ $subj->id }}">{{ $subj->name }}</option>@endforeach
                                </select>
                                <select name="teacher_id" class="w-full text-[9px] border border-gray-200 dark:border-gray-600 rounded-md px-1.5 py-1 bg-white dark:bg-gray-800">
                                    <option value="">Teacher...</option>
                                    @foreach($teachers as $t)<option value="{{ $t->id }}">{{ $t->name }}</option>@endforeach
                                </select>
                                <select name="room_id" class="w-full text-[9px] border border-gray-200 dark:border-gray-600 rounded-md px-1.5 py-1 bg-white dark:bg-gray-800">
                                    <option value="">Room...</option>
                                    @foreach($rooms as $rm)<option value="{{ $rm->id }}">{{ $rm->name }}</option>@endforeach
                                </select>
                                <div class="flex items-center gap-2 px-0.5">
                                    <label class="flex items-center gap-1 text-[8px] text-gray-400 cursor-pointer"><input type="checkbox" name="is_block_start" value="1" class="rounded w-3 h-3"> Block</label>
                                </div>
                                <button type="submit" class="w-full text-[9px] font-bold text-white rounded-lg py-1 transition-colors" style="background:var(--primary)">Add</button>
                            </div>
                        </form>
                        <div x-show="!show" @click="show=true"
                             class="flex items-center justify-center min-h-[52px] rounded-xl transition-all cursor-pointer
                                    text-gray-200 dark:text-gray-700 tt-empty-hover"
                             :class="dragOverCell === '{{ $period->id }}-{{ $day }}' ? 'tt-drop-active' : 'border border-dashed border-transparent'">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                        </div>
                    </div>
                    @else
                    <div class="min-h-[52px]"></div>
                    @endcan
                    @endif
                </td>
                @endforeach
            </tr>
            @endforeach
        </tbody>
    </table>
</div>

{{-- Coverage bar --}}
@if($classId)
<div class="flex items-center gap-3 px-1">
    <span class="text-[10px] font-bold text-gray-400">Coverage</span>
    <div class="flex-1 h-2 bg-gray-100 dark:bg-gray-700 rounded-full overflow-hidden">
        <div class="h-full rounded-full transition-all {{ $fillPct >= 80 ? 'bg-emerald-500' : ($fillPct >= 40 ? 'bg-amber-400' : 'bg-red-400') }}" style="width:{{ $fillPct }}%"></div>
    </div>
    <span class="text-[10px] font-bold {{ $fillPct >= 80 ? 'text-emerald-600' : ($fillPct >= 40 ? 'text-amber-500' : 'text-red-500') }}">{{ $fillPct }}%</span>
</div>
@endif
@endif

{{-- Edit Slot Modal --}}
<div x-show="editModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" x-transition.opacity>
    <div class="fixed inset-0 bg-black/50 backdrop-blur-sm" @click="editModal = false"></div>
    <div class="relative bg-white dark:bg-gray-800 rounded-2xl shadow-2xl max-w-sm w-full z-10 overflow-hidden" @click.stop>
        <div class="px-6 py-4 flex items-center gap-3" style="background:linear-gradient(90deg, var(--primary), color-mix(in srgb, var(--primary) 80%, black))">
            <svg class="w-5 h-5 text-white/80" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
            <h3 class="text-sm font-bold text-white">Edit Slot</h3>
        </div>
        <form method="POST" :action="'{{ route('admin.timetable.slots.store') }}'" class="p-6 space-y-3">
            @csrf
            <input type="hidden" name="period_id" x-bind:value="editPeriodId">
            <input type="hidden" name="class_id" value="{{ $classId }}">
            <input type="hidden" name="day" x-bind:value="editDay">
            <input type="hidden" name="force" value="1">
            <div>
                <label class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider">Subject</label>
                <select name="subject_id" required class="form-input w-full text-sm mt-1" x-model="editSubject">
                    <option value="">Select...</option>
                    @foreach($subjects as $subj)<option value="{{ $subj->id }}">{{ $subj->name }}</option>@endforeach
                </select>
            </div>
            <div>
                <label class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider">Teacher</label>
                <select name="teacher_id" class="form-input w-full text-sm mt-1" x-model="editTeacher">
                    <option value="">None</option>
                    @foreach($teachers as $t)<option value="{{ $t->id }}">{{ $t->name }}</option>@endforeach
                </select>
            </div>
            <div>
                <label class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider">Room</label>
                <select name="room_id" class="form-input w-full text-sm mt-1" x-model="editRoom">
                    <option value="">None</option>
                    @foreach($rooms as $rm)<option value="{{ $rm->id }}">{{ $rm->name }}</option>@endforeach
                </select>
            </div>
            <div class="flex items-center gap-4 pt-1">
                <label class="flex items-center gap-2 text-xs cursor-pointer"><input type="checkbox" name="is_block_start" value="1" x-model="editBlock" class="w-4 h-4 rounded border-gray-300 text-violet-500 focus:ring-violet-500"> Block period</label>
            </div>
            <div class="flex gap-2 pt-2">
                <button type="submit" class="flex-1 inline-flex items-center justify-center gap-1.5 px-4 py-2.5 text-sm font-bold text-white rounded-xl transition-all" style="background:var(--primary);box-shadow:0 10px 15px -3px color-mix(in srgb, var(--primary) 20%, transparent)">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                    Update
                </button>
                <button type="button" @click="editModal = false" class="px-4 py-2.5 text-sm font-semibold text-gray-500 bg-gray-100 dark:bg-gray-700 rounded-xl hover:bg-gray-200 dark:hover:bg-gray-600 transition-colors">Cancel</button>
            </div>
        </form>
    </div>
</div>

{{-- Confirm Modal --}}
@include('admin.timetable._confirm-modal')

{{-- Versions --}}
@if($versions->isNotEmpty())
<div class="card overflow-hidden">
    <div class="px-4 py-3 bg-gray-50 dark:bg-gray-700/30 border-b border-gray-100 dark:border-gray-700 flex items-center gap-2">
        <svg class="w-4 h-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        <h3 class="text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Saved Versions</h3>
    </div>
    <div class="divide-y divide-gray-50 dark:divide-gray-700/50">
        @foreach($versions as $v)
        <div class="flex items-center justify-between px-4 py-2.5 hover:bg-gray-50/50 dark:hover:bg-gray-800/30 transition-colors group">
            <div class="flex items-center gap-3">
                <span class="w-7 h-7 rounded-lg flex items-center justify-center" style="background:var(--primary-soft);color:var(--primary)">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4"/></svg>
                </span>
                <div>
                    <span class="text-xs font-semibold text-gray-700 dark:text-gray-300">{{ $v->name }}</span>
                    <span class="text-[10px] text-gray-400 ml-2">{{ $v->created_at->diffForHumans() }} &middot; {{ count($v->snapshot) }} slots</span>
                </div>
            </div>
            <button type="button" @click="showConfirm('{{ route('admin.timetable.versions.restore', $v) }}', 'Restore Version', 'Restore <strong>{{ $v->name }}</strong>?{{ $v->term_id ? ' This replaces the timetable for the associated term only.' : ' This replaces the current timetable.' }}', 'Restore', 'text-blue-600 hover:bg-blue-50 dark:hover:bg-blue-900/20', 'info', 'POST', {confirmed: '1'})" class="text-xs font-semibold opacity-0 group-hover:opacity-100 transition-all" style="color:var(--primary)">Restore</button>
        </div>
        @endforeach
    </div>
</div>
@endif

</div>

@push('scripts')
<script>
function timetableGrid() {
    return {
        dragSlotId: null,
        dragOverCell: null,
        toast: false,
        toastMsg: '',
        toastType: 'success',
        editModal: false,
        editSlotId: null,
        editPeriodId: null,
        editDay: null,
        editSubject: '',
        editTeacher: '',
        editRoom: '',
        editBlock: false,
        confirmModal: false,
        confirmAction: '',
        confirmTitle: '',
        confirmMsg: '',
        confirmBtnText: 'Confirm',
        confirmBtnClass: 'text-red-600 hover:bg-red-50 dark:hover:bg-red-900/20',
        confirmIcon: 'warning',
        confirmFormMethod: 'POST',
        confirmExtra: null,

        showConfirm(action, title, msg, btnText, btnClass, icon, method, extra) {
            this.confirmAction = action;
            this.confirmTitle = title;
            this.confirmMsg = msg;
            this.confirmBtnText = btnText || 'Confirm';
            this.confirmBtnClass = btnClass || 'text-red-600 hover:bg-red-50 dark:hover:bg-red-900/20';
            this.confirmIcon = icon || 'warning';
            this.confirmFormMethod = method || 'POST';
            this.confirmExtra = extra || null;
            this.confirmModal = true;
        },

        handleDragStart(e, slotId) {
            this.dragSlotId = slotId;
            e.dataTransfer.effectAllowed = 'move';
            e.dataTransfer.setData('text/plain', slotId);
            e.target.style.opacity = '0.4';
            e.target.style.transform = 'scale(0.95)';
        },

        handleDragEnd(e) {
            e.target.style.opacity = '1';
            e.target.style.transform = '';
            this.dragSlotId = null;
            this.dragOverCell = null;
            document.querySelectorAll('.drop-highlight').forEach(el => el.classList.remove('drop-highlight'));
        },

        handleDragOver(e) {
            if (!this.dragSlotId) return;
            e.dataTransfer.dropEffect = 'move';
            const td = e.target.closest('td');
            if (td) {
                this.dragOverCell = td.dataset.period + '-' + td.dataset.day;
                td.classList.add('drop-highlight');
            }
        },

        handleDragLeave(e) {
            const td = e.target.closest('td');
            if (td) td.classList.remove('drop-highlight');
        },

        async handleDrop(e, periodId, day) {
            const td = e.target.closest('td');
            if (td) td.classList.remove('drop-highlight');
            this.dragOverCell = null;
            if (!this.dragSlotId) return;
            const slotId = this.dragSlotId;
            this.dragSlotId = null;

            try {
                const res = await fetch('{{ route("admin.timetable.slots.move") }}', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' },
                    body: JSON.stringify({ slot_id: slotId, period_id: periodId, day: day })
                });
                const data = await res.json();
                if (res.ok && data.success) {
                    this.showToast(data.action === 'swapped' ? 'Slots swapped!' : 'Slot moved!', 'success');
                    await this.refreshGrid();
                } else {
                    this.showToast(data.conflicts ? data.conflicts.join('; ') : 'Move failed', 'error');
                }
            } catch (err) {
                this.showToast('Network error', 'error');
            }
        },

        async refreshGrid() {
            try {
                const res = await fetch(window.location.href);
                if (!res.ok) return;
                const html = await res.text();
                const doc = new DOMParser().parseFromString(html, 'text/html');
                const newTbody = doc.querySelector('#timetable-grid tbody');
                const oldTbody = document.querySelector('#timetable-grid tbody');
                if (newTbody && oldTbody) {
                    oldTbody.innerHTML = newTbody.innerHTML;
                    Alpine.initTree(oldTbody);
                }
            } catch (e) {
                location.reload();
            }
        },

        editSlot(id, subjectId, teacherId, roomId, isBlock) {
            this.editSlotId = id;
            this.editSubject = subjectId || '';
            this.editTeacher = teacherId || '';
            this.editRoom = roomId || '';
            this.editBlock = isBlock;
            const el = document.querySelector(`[data-slot-id="${id}"]`);
            if (el) {
                const td = el.closest('td');
                this.editPeriodId = td?.dataset.period;
                this.editDay = td?.dataset.day;
            }
            this.editModal = true;
        },

        showToast(msg, type) {
            this.toastMsg = msg;
            this.toastType = type;
            this.toast = true;
            setTimeout(() => this.toast = false, 3000);
        }
    };
}
</script>
<style>
    td.drop-highlight {
        background: color-mix(in srgb, var(--primary) 8%, transparent) !important;
        outline: 2px dashed var(--primary);
        outline-offset: -2px;
        border-radius: 12px;
    }
    .tt-empty-hover:hover { color: var(--primary) !important; background: color-mix(in srgb, var(--primary) 5%, transparent); }
    .tt-drop-active { background: color-mix(in srgb, var(--primary) 12%, transparent) !important; border: 2px dashed var(--primary) !important; color: var(--primary) !important; }
    [draggable="true"] { transition: opacity 0.2s, transform 0.2s, box-shadow 0.2s; }
    #timetable-grid td { vertical-align: top; }
</style>
@endpush
@endsection
