@extends('layouts.app')
@section('page_title', 'Substitutions')
@section('breadcrumb')
<a href="{{ route('admin.timetable.index') }}" class="hover:underline" style="color:var(--primary)">Timetable</a>
<span class="mx-2">/</span><span>Substitutions</span>
@endsection

@section('content')
<div class="space-y-5" x-data="subsPage()">

{{-- Header --}}
<div class="flex flex-wrap items-center justify-between gap-4">
    <div class="flex items-center gap-4">
        <div class="w-12 h-12 rounded-2xl flex items-center justify-center flex-shrink-0" style="background:linear-gradient(135deg, var(--primary), color-mix(in srgb, var(--primary) 80%, black))">
            <svg class="w-6 h-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/></svg>
        </div>
        <div>
            <h1 class="text-xl font-extrabold text-gray-900 dark:text-white">Substitutions</h1>
            <p class="text-xs text-gray-400 mt-0.5">Track teacher absences and substitute assignments</p>
        </div>
    </div>
    <div class="flex items-center gap-2">
        <button type="button" @click="showModal = true"
            class="inline-flex items-center gap-1.5 text-xs font-semibold px-4 py-2.5 rounded-xl text-white transition-all hover:-translate-y-0.5" style="background:var(--primary);box-shadow:0 10px 15px -3px color-mix(in srgb, var(--primary) 20%, transparent)">
            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
            Record Substitution
        </button>
        <a href="{{ route('admin.timetable.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold px-3 py-2.5 rounded-xl bg-gray-100 dark:bg-gray-700 text-gray-500 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-gray-600 transition-colors">
            <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
            Timetable
        </a>
    </div>
</div>

{{-- Stats --}}
<div class="card p-0 overflow-hidden">
    <div class="p-4 flex flex-wrap items-center gap-5">
        <div class="flex items-center gap-2.5">
            <span class="w-8 h-8 rounded-lg flex items-center justify-center text-[10px] font-black" style="background:var(--primary-soft);color:var(--primary)">{{ $totalSubs }}</span>
            <div><p class="text-xs font-bold text-gray-900 dark:text-white leading-none">{{ $totalSubs }}</p><p class="text-[9px] text-gray-400">Total</p></div>
        </div>
        <div class="h-6 w-px bg-gray-200 dark:bg-gray-700 hidden sm:block"></div>
        <div class="flex items-center gap-2.5">
            <span class="w-8 h-8 rounded-lg flex items-center justify-center text-[10px] font-black bg-blue-50 text-blue-600 dark:bg-blue-900/20 dark:text-blue-400">{{ $thisMonth }}</span>
            <div><p class="text-xs font-bold text-gray-900 dark:text-white leading-none">{{ $thisMonth }}</p><p class="text-[9px] text-gray-400">This Month</p></div>
        </div>
        <div class="flex items-center gap-2.5">
            <span class="w-8 h-8 rounded-lg flex items-center justify-center text-[10px] font-black {{ $todaySubs > 0 ? 'bg-amber-50 text-amber-600 dark:bg-amber-900/20 dark:text-amber-400' : 'bg-gray-100 text-gray-400 dark:bg-gray-700' }}">{{ $todaySubs }}</span>
            <div><p class="text-xs font-bold text-gray-900 dark:text-white leading-none">{{ $todaySubs }}</p><p class="text-[9px] text-gray-400">Today</p></div>
        </div>
        @if($unassigned > 0)
        <div class="flex items-center gap-2.5">
            <span class="w-8 h-8 rounded-lg flex items-center justify-center text-[10px] font-black bg-red-50 text-red-600 dark:bg-red-900/20 dark:text-red-400">{{ $unassigned }}</span>
            <div><p class="text-xs font-bold text-red-600 leading-none">{{ $unassigned }}</p><p class="text-[9px] text-gray-400">Unassigned</p></div>
        </div>
        @endif
    </div>
    {{-- Filters --}}
    <div class="px-4 pb-3 border-t border-gray-100 dark:border-gray-700 pt-3">
        <form method="GET" class="flex flex-wrap items-center gap-2">
            <input type="date" name="date_from" value="{{ request('date_from') }}" class="form-input text-xs py-1.5 rounded-lg" placeholder="From">
            <input type="date" name="date_to" value="{{ request('date_to') }}" class="form-input text-xs py-1.5 rounded-lg" placeholder="To">
            <select name="class_filter" class="form-input text-xs py-1.5 rounded-lg" style="min-width:140px">
                <option value="">All classes</option>
                @foreach($classes as $c)<option value="{{ $c->id }}" {{ request('class_filter') == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>@endforeach
            </select>
            <select name="status_filter" class="form-input text-xs py-1.5 rounded-lg">
                <option value="">All status</option>
                <option value="covered" {{ request('status_filter') === 'covered' ? 'selected' : '' }}>Covered</option>
                <option value="open" {{ request('status_filter') === 'open' ? 'selected' : '' }}>Open</option>
            </select>
            <button type="submit" class="text-xs font-semibold px-3 py-1.5 rounded-lg text-white" style="background:var(--primary)">Filter</button>
            @if(request()->hasAny(['date_from','date_to','class_filter','status_filter']))
            <a href="{{ route('admin.timetable.substitutions') }}" class="text-xs text-gray-400 hover:text-gray-600">Clear</a>
            @endif
        </form>
    </div>
</div>

{{-- Substitutions list --}}
<div class="card p-0 overflow-hidden">
    @if($subs->isEmpty())
    <div class="py-16 text-center">
        <div class="w-16 h-16 rounded-full flex items-center justify-center mx-auto mb-4" style="background:var(--primary-soft)">
            <svg class="w-8 h-8" style="color:var(--primary)" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/></svg>
        </div>
        <p class="text-sm font-bold text-gray-900 dark:text-white">No substitutions recorded</p>
        <p class="text-xs text-gray-400 mt-1 mb-4">Record a substitution when a teacher is absent and needs coverage.</p>
        <button type="button" @click="showModal = true"
            class="inline-flex items-center gap-1.5 text-xs font-semibold px-4 py-2.5 rounded-xl text-white" style="background:var(--primary)">
            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
            Record First Substitution
        </button>
    </div>
    @else
    {{-- Table header --}}
    <div class="hidden md:grid grid-cols-12 gap-2 px-5 py-2.5 bg-gray-50 dark:bg-gray-700/30 text-[10px] font-bold text-gray-400 uppercase tracking-wider">
        <div class="col-span-2">Date</div>
        <div class="col-span-2">Class / Subject</div>
        <div class="col-span-1">Period</div>
        <div class="col-span-2">Absent Teacher</div>
        <div class="col-span-1 text-center">Status</div>
        <div class="col-span-2">Substitute</div>
        <div class="col-span-2">Reason</div>
    </div>
    <div class="divide-y divide-gray-50 dark:divide-gray-700/50">
        @foreach($subs as $s)
        @php
            $isToday = $s->date->isToday();
            $isPast = $s->date->isPast() && !$isToday;
            $isFuture = $s->date->isFuture();
        @endphp
        <div class="grid grid-cols-12 gap-2 items-center px-5 py-3.5 group hover:bg-gray-50/50 dark:hover:bg-gray-800/30 transition-colors {{ $isToday ? 'border-l-3' : '' }}" @if($isToday) style="border-left:3px solid var(--primary)" @endif>
            {{-- Date --}}
            <div class="col-span-6 md:col-span-2">
                <div class="flex items-center gap-2.5">
                    <div class="w-10 h-10 rounded-xl flex flex-col items-center justify-center flex-shrink-0 {{ $isToday ? 'text-white' : ($isFuture ? 'bg-blue-50 text-blue-600 dark:bg-blue-900/20 dark:text-blue-400' : 'bg-gray-100 text-gray-500 dark:bg-gray-700 dark:text-gray-400') }}"
                        @if($isToday) style="background:var(--primary)" @endif>
                        <span class="text-[10px] font-bold leading-none">{{ $s->date->format('d') }}</span>
                        <span class="text-[8px] font-semibold uppercase leading-none mt-0.5">{{ $s->date->format('M') }}</span>
                    </div>
                    <div>
                        <p class="text-xs font-semibold text-gray-700 dark:text-gray-300">{{ $s->date->format('l') }}</p>
                        @if($isToday)<span class="text-[8px] font-bold uppercase tracking-wider" style="color:var(--primary)">Today</span>
                        @elseif($isFuture)<span class="text-[8px] font-bold text-blue-500 uppercase tracking-wider">Upcoming</span>
                        @endif
                    </div>
                </div>
            </div>
            {{-- Class / Subject --}}
            <div class="col-span-6 md:col-span-2">
                <p class="text-xs font-semibold text-gray-900 dark:text-white">{{ $s->slot?->class_?->name }}</p>
                <p class="text-[10px]" style="color:var(--primary)">{{ $s->slot?->subject?->name }}</p>
            </div>
            {{-- Period --}}
            <div class="col-span-4 md:col-span-1">
                <p class="text-xs font-medium text-gray-600 dark:text-gray-400">{{ $s->slot?->period?->name }}</p>
                <p class="text-[9px] text-gray-400 font-mono">{{ $s->slot?->period?->timeRange() }}</p>
            </div>
            {{-- Absent teacher --}}
            <div class="col-span-4 md:col-span-2">
                <div class="flex items-center gap-2">
                    <span class="w-6 h-6 rounded-md flex items-center justify-center text-[8px] font-bold bg-red-50 text-red-500 dark:bg-red-900/20 flex-shrink-0">
                        {{ strtoupper(substr($s->originalTeacher?->name ?? '?', 0, 2)) }}
                    </span>
                    <p class="text-xs text-gray-600 dark:text-gray-400 truncate">{{ $s->originalTeacher?->name }}</p>
                </div>
            </div>
            {{-- Status --}}
            <div class="col-span-4 md:col-span-1 text-center">
                @if($s->substituteTeacher)
                <span class="inline-flex items-center gap-1 text-[9px] font-bold px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-600 dark:bg-emerald-900/20 dark:text-emerald-400">
                    <svg class="w-2.5 h-2.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                    Covered
                </span>
                @else
                <span class="inline-flex items-center gap-1 text-[9px] font-bold px-2 py-0.5 rounded-full bg-red-50 text-red-500 dark:bg-red-900/20 dark:text-red-400">
                    <svg class="w-2.5 h-2.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01"/></svg>
                    Open
                </span>
                @endif
            </div>
            {{-- Substitute --}}
            <div class="col-span-6 md:col-span-2">
                @if($s->substituteTeacher)
                <div class="flex items-center gap-2">
                    <span class="w-6 h-6 rounded-md flex items-center justify-center text-[8px] font-bold bg-emerald-50 text-emerald-600 dark:bg-emerald-900/20 flex-shrink-0">
                        {{ strtoupper(substr($s->substituteTeacher->name, 0, 2)) }}
                    </span>
                    <p class="text-xs font-semibold text-emerald-600">{{ $s->substituteTeacher->name }}</p>
                </div>
                @else
                <span class="text-xs text-gray-300 dark:text-gray-600 italic">No substitute assigned</span>
                @endif
            </div>
            {{-- Reason + Actions --}}
            <div class="col-span-6 md:col-span-2 flex items-center gap-2">
                <div class="flex-1 min-w-0">
                    @if($s->reason)
                    <p class="text-[10px] text-gray-400 leading-tight truncate" title="{{ $s->reason }}">{{ Str::limit($s->reason, 30) }}</p>
                    @else
                    <span class="text-[10px] text-gray-300 dark:text-gray-600">—</span>
                    @endif
                </div>
                <a href="{{ route('admin.timetable.cover-sheet', $s) }}" target="_blank" class="flex-shrink-0 w-6 h-6 rounded-lg flex items-center justify-center text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700 opacity-0 group-hover:opacity-100 transition-all" title="Print Cover Sheet" onmouseenter="this.style.color='var(--primary)'" onmouseleave="this.style.color=''">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                </a>
            </div>
        </div>
        @endforeach
    </div>
    @if($subs->hasPages())
    <div class="p-3 border-t border-gray-100 dark:border-gray-700">{{ $subs->links() }}</div>
    @endif
    @endif
</div>

{{-- Record Substitution Modal --}}
<div x-show="showModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" x-transition.opacity>
    <div class="fixed inset-0 bg-black/50 backdrop-blur-sm" @click="showModal = false"></div>
    <div class="relative bg-white dark:bg-gray-800 rounded-2xl shadow-2xl max-w-md w-full z-10 overflow-hidden" @click.stop>
        <div class="px-6 py-4 flex items-center gap-3" style="background:linear-gradient(90deg, var(--primary), color-mix(in srgb, var(--primary) 80%, black))">
            <svg class="w-5 h-5 text-white/80" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/></svg>
            <h3 class="text-sm font-bold text-white">Record Substitution</h3>
        </div>
        <form method="POST" action="{{ route('admin.timetable.substitutions.store') }}" class="p-6 space-y-4">
            @csrf
            <input type="hidden" name="slot_id" x-model="slotId">

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider">Class <span class="text-red-500">*</span></label>
                    <select x-model="classId" @change="loadSlots()" class="form-input w-full text-sm mt-1" required>
                        <option value="">Select class...</option>
                        @foreach($classes as $c)
                        <option value="{{ $c->id }}">{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider">Day <span class="text-red-500">*</span></label>
                    <select x-model="day" @change="loadSlots()" class="form-input w-full text-sm mt-1" required>
                        <option value="">Select day...</option>
                        @foreach(\App\Models\TimetableSlot::activeDays() as $d)
                        <option value="{{ $d }}">{{ ucfirst($d) }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div>
                <label class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider">Period / Subject <span class="text-red-500">*</span></label>
                <select x-model="slotId" class="form-input w-full text-sm mt-1" required :disabled="!slots.length">
                    <option value="">Select period...</option>
                    <template x-for="s in slots" :key="s.id">
                        <option :value="s.id" x-text="s.period + ' — ' + s.subject + ' (' + s.teacher + ')'"></option>
                    </template>
                </select>
                <p x-show="classId && day && !loading && !slots.length" class="text-[10px] text-amber-500 mt-1">No assigned slots found</p>
                <p x-show="loading" class="text-[10px] text-gray-400 mt-1">Loading slots...</p>
            </div>

            <div>
                <label class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider">Date <span class="text-red-500">*</span></label>
                <input type="date" name="date" required class="form-input w-full text-sm mt-1" value="{{ today()->format('Y-m-d') }}">
            </div>

            <div x-data="{ search: '', open: false, selId: '', selName: '',
                    teachers: {{ Js::from($allTeachers->map(fn($t) => ['id' => $t->id, 'name' => $t->name])) }},
                    get filtered() { const q = this.search.toLowerCase(); if (!q || q === this.selName?.toLowerCase()) return this.teachers; return this.teachers.filter(t => t.name.toLowerCase().includes(q)); },
                    pick(t) { this.selId = t.id; this.selName = t.name; this.search = t.name; this.open = false; },
                    clear() { this.selId = ''; this.selName = ''; this.search = ''; }
                }" class="relative">
                <label class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider">Substitute Teacher</label>
                <input type="hidden" name="substitute_teacher_id" :value="selId">
                <div class="relative mt-1">
                    <input type="text" x-model="search" @focus="open = true" @click="open = true"
                        class="form-input w-full text-sm pr-8" :placeholder="selName || 'Search teaching staff...'"
                        :class="selId ? 'font-semibold' : ''">
                    <button type="button" x-show="selId" @click="clear()" class="absolute right-2 top-1/2 -translate-y-1/2 text-gray-400 hover:text-red-400">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
                <div x-show="open" @click.outside="open = false" x-cloak
                    class="absolute z-30 left-0 right-0 mt-1 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-600 rounded-xl shadow-xl max-h-48 overflow-y-auto">
                    <template x-for="t in filtered" :key="t.id">
                        <button type="button" @click="pick(t)" class="w-full text-left px-3 py-2 text-xs hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors flex items-center gap-2"
                            :class="selId == t.id ? 'font-bold' : ''">
                            <span class="w-5 h-5 rounded-md flex items-center justify-center text-[8px] font-bold bg-gray-100 dark:bg-gray-700 text-gray-500 flex-shrink-0" x-text="t.name.substring(0,2).toUpperCase()"></span>
                            <span x-text="t.name" class="truncate"></span>
                        </button>
                    </template>
                    <div x-show="filtered.length === 0" class="px-3 py-3 text-xs text-gray-400 text-center">No teachers found</div>
                </div>
            </div>

            <div>
                <label class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider">Reason</label>
                <textarea name="reason" rows="2" class="form-input w-full text-sm mt-1" placeholder="e.g. Sick leave, Workshop, Personal emergency..."></textarea>
            </div>

            <div class="flex gap-2 pt-1">
                <button type="submit" class="flex-1 inline-flex items-center justify-center gap-1.5 px-4 py-2.5 text-sm font-bold text-white rounded-xl transition-all" style="background:var(--primary);box-shadow:0 10px 15px -3px color-mix(in srgb, var(--primary) 20%, transparent)" :disabled="!slotId" :class="!slotId ? 'opacity-50 cursor-not-allowed' : 'hover:-translate-y-0.5'">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                    Record
                </button>
                <button type="button" @click="showModal = false" class="px-4 py-2.5 text-sm font-semibold text-gray-500 bg-gray-100 dark:bg-gray-700 rounded-xl hover:bg-gray-200 dark:hover:bg-gray-600 transition-colors">Cancel</button>
            </div>
        </form>
    </div>
</div>

</div>

@push('scripts')
<script>
function subsPage() {
    return {
        showModal: false,
        classId: '',
        day: '',
        slotId: '',
        substituteId: '',
        slots: [],
        loading: false,

        async loadSlots() {
            this.slotId = '';
            this.slots = [];
            if (!this.classId || !this.day) return;

            this.loading = true;
            try {
                const res = await fetch(`{{ url('admin/timetable/slots-for-sub') }}?class_id=${this.classId}&day=${this.day}`, {
                    headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
                });
                this.slots = await res.json();
            } catch (e) {
                console.error(e);
            }
            this.loading = false;
        }
    };
}
</script>
@endpush
@endsection
