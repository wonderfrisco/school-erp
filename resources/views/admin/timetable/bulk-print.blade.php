@extends('layouts.app')
@section('page_title', 'Bulk Print')
@section('breadcrumb')
<a href="{{ route('admin.timetable.index') }}" class="hover:underline" style="color:var(--primary)">Timetable</a>
<span class="mx-2">/</span><span>Bulk Print</span>
@endsection

@section('content')
<div class="space-y-5" x-data="bulkPrint()">

{{-- Header --}}
<div class="flex flex-wrap items-center justify-between gap-4">
    <div class="flex items-center gap-4">
        <div class="w-12 h-12 rounded-2xl flex items-center justify-center flex-shrink-0" style="background:linear-gradient(135deg, var(--primary), color-mix(in srgb, var(--primary) 80%, black))">
            <svg class="w-6 h-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
        </div>
        <div>
            <h1 class="text-xl font-extrabold text-gray-900 dark:text-white">Bulk Print Center</h1>
            <p class="text-xs text-gray-400 mt-0.5">Generate PDF timetables for multiple classes or teachers</p>
        </div>
    </div>
    <a href="{{ route('admin.timetable.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold px-3 py-2.5 rounded-xl bg-gray-100 dark:bg-gray-700 text-gray-500 dark:text-gray-300 hover:bg-gray-200 transition-colors">
        <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
        Timetable
    </a>
</div>

{{-- Stats --}}
<div class="card p-0 overflow-hidden">
    <div class="p-4 flex flex-wrap items-center gap-5">
        <div class="flex items-center gap-2.5">
            <span class="w-8 h-8 rounded-lg flex items-center justify-center text-[10px] font-black" style="background:var(--primary-soft);color:var(--primary)">{{ $classes->count() }}</span>
            <div><p class="text-xs font-bold text-gray-900 dark:text-white leading-none">{{ $classes->count() }}</p><p class="text-[9px] text-gray-400">Classes</p></div>
        </div>
        <div class="hidden sm:block h-6 w-px bg-gray-200 dark:bg-gray-700"></div>
        <div class="flex items-center gap-2.5">
            <span class="w-8 h-8 rounded-lg flex items-center justify-center text-[10px] font-black bg-violet-50 text-violet-600 dark:bg-violet-900/20">{{ $teachers->count() }}</span>
            <div><p class="text-xs font-bold text-gray-900 dark:text-white leading-none">{{ $teachers->count() }}</p><p class="text-[9px] text-gray-400">Teachers</p></div>
        </div>
        <div class="flex items-center gap-2.5">
            <span class="w-8 h-8 rounded-lg flex items-center justify-center text-[10px] font-black bg-blue-50 text-blue-600 dark:bg-blue-900/20">{{ $programs->count() }}</span>
            <div><p class="text-xs font-bold text-gray-900 dark:text-white leading-none">{{ $programs->count() }}</p><p class="text-[9px] text-gray-400">Programs</p></div>
        </div>
        <div class="flex items-center gap-2.5">
            <span class="w-8 h-8 rounded-lg flex items-center justify-center text-[10px] font-black bg-emerald-50 text-emerald-600 dark:bg-emerald-900/20">{{ $slotCounts->sum() }}</span>
            <div><p class="text-xs font-bold text-gray-900 dark:text-white leading-none">{{ $slotCounts->sum() }}</p><p class="text-[9px] text-gray-400">Total Slots</p></div>
        </div>
    </div>
</div>

{{-- Tabs --}}
<div class="card p-0 overflow-hidden">
    <div class="flex border-b border-gray-100 dark:border-gray-700">
        <button type="button" @click="tab = 'classes'; resetSelection()" class="flex-1 px-4 py-3.5 text-xs font-semibold text-center transition-colors flex items-center justify-center gap-2"
            :class="tab === 'classes' ? 'border-b-2' : 'text-gray-400'" :style="tab === 'classes' ? 'border-color:var(--primary);color:var(--primary)' : ''">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
            Class Timetables <span class="text-[9px] px-1.5 py-0.5 rounded-full bg-gray-100 dark:bg-gray-700 text-gray-400">{{ $classes->count() }}</span>
        </button>
        <button type="button" @click="tab = 'teachers'; resetSelection()" class="flex-1 px-4 py-3.5 text-xs font-semibold text-center transition-colors flex items-center justify-center gap-2"
            :class="tab === 'teachers' ? 'border-b-2' : 'text-gray-400'" :style="tab === 'teachers' ? 'border-color:var(--primary);color:var(--primary)' : ''">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
            Teacher Timetables <span class="text-[9px] px-1.5 py-0.5 rounded-full bg-gray-100 dark:bg-gray-700 text-gray-400">{{ $teachers->count() }}</span>
        </button>
    </div>

    {{-- Classes tab --}}
    <div x-show="tab === 'classes'">
        <form method="POST" action="{{ route('admin.timetable.bulk-print.generate') }}" target="_blank">
            @csrf
            <input type="hidden" name="type" value="classes">

            {{-- Toolbar --}}
            <div class="px-5 py-3 bg-gray-50/50 dark:bg-gray-700/10 border-b border-gray-100 dark:border-gray-700 flex flex-wrap items-center gap-3">
                <label class="inline-flex items-center gap-2 text-xs cursor-pointer">
                    <input type="checkbox" x-model="selectAll" @change="toggleAll('.cb-class')" class="w-4 h-4 rounded" style="accent-color:var(--primary)">
                    <span class="font-semibold text-gray-600 dark:text-gray-300">Select All</span>
                </label>
                <div class="hidden sm:block h-5 w-px bg-gray-200 dark:bg-gray-600"></div>
                <input type="text" x-model="search" placeholder="Search classes..." class="form-input text-xs py-1.5 px-3 rounded-lg" style="width:180px">
                <select x-model="filterProgram" class="form-input text-xs py-1.5 rounded-lg" style="min-width:140px">
                    <option value="">All Programs</option>
                    @foreach($programs as $prog)
                    <option value="{{ $prog->id }}">{{ $prog->name }}</option>
                    @endforeach
                </select>
                <span class="text-[10px] text-gray-400" x-text="selectedCount + ' selected'"></span>
                <button type="submit" class="ml-auto inline-flex items-center gap-1.5 text-xs font-bold px-5 py-2.5 rounded-xl text-white transition-all hover:-translate-y-0.5" style="background:var(--primary);box-shadow:0 10px 15px -3px color-mix(in srgb, var(--primary) 20%, transparent)">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                    Generate PDF
                </button>
            </div>

            {{-- Class grid --}}
            <div class="p-5">
                @php $grouped = $classes->groupBy(fn($c) => $c->program?->name ?? 'No Program'); @endphp
                @foreach($grouped as $progName => $progClasses)
                <div class="mb-5 last:mb-0" x-show="!filterProgram || filterProgram == '{{ $progClasses->first()?->program_id }}'">
                    <div class="flex items-center gap-2 mb-2">
                        <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">{{ $progName }}</span>
                        <span class="text-[9px] text-gray-300">{{ $progClasses->count() }} classes</span>
                        <div class="flex-1 h-px bg-gray-100 dark:bg-gray-700"></div>
                    </div>
                    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-2">
                        @foreach($progClasses as $c)
                        @php $slots = $slotCounts[$c->id] ?? 0; @endphp
                        <label class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 cursor-pointer hover:border-gray-300 dark:hover:border-gray-600 transition-all hover:shadow-sm group"
                               x-show="!search || '{{ strtolower($c->name) }}'.includes(search.toLowerCase())"
                               :class="{ 'border-2': false }" style="--check-color: var(--primary)">
                            <input type="checkbox" name="ids[]" value="{{ $c->id }}" class="cb-class w-4 h-4 rounded flex-shrink-0" style="accent-color:var(--primary)" @change="updateCount()">
                            <div class="flex-1 min-w-0">
                                <p class="text-xs font-semibold text-gray-700 dark:text-gray-300 truncate">{{ $c->name }}</p>
                                <p class="text-[9px] text-gray-400">{{ $slots }} slot{{ $slots !== 1 ? 's' : '' }}</p>
                            </div>
                            @if($slots > 0)
                            <span class="w-2 h-2 rounded-full bg-emerald-400 flex-shrink-0" title="Has timetable"></span>
                            @else
                            <span class="w-2 h-2 rounded-full bg-gray-200 dark:bg-gray-600 flex-shrink-0" title="Empty"></span>
                            @endif
                        </label>
                        @endforeach
                    </div>
                </div>
                @endforeach
                <p class="text-[10px] text-gray-400 mt-3">Leave all unchecked to print all classes. Green dot = has timetable data.</p>
            </div>
        </form>
    </div>

    {{-- Teachers tab --}}
    <div x-show="tab === 'teachers'">
        <form method="POST" action="{{ route('admin.timetable.bulk-print.generate') }}" target="_blank">
            @csrf
            <input type="hidden" name="type" value="teachers">

            {{-- Toolbar --}}
            <div class="px-5 py-3 bg-gray-50/50 dark:bg-gray-700/10 border-b border-gray-100 dark:border-gray-700 flex flex-wrap items-center gap-3">
                <label class="inline-flex items-center gap-2 text-xs cursor-pointer">
                    <input type="checkbox" x-model="selectAll" @change="toggleAll('.cb-teacher')" class="w-4 h-4 rounded" style="accent-color:var(--primary)">
                    <span class="font-semibold text-gray-600 dark:text-gray-300">Select All</span>
                </label>
                <div class="hidden sm:block h-5 w-px bg-gray-200 dark:bg-gray-600"></div>
                <input type="text" x-model="search" placeholder="Search teachers..." class="form-input text-xs py-1.5 px-3 rounded-lg" style="width:200px">
                <span class="text-[10px] text-gray-400" x-text="selectedCount + ' selected'"></span>
                <button type="submit" class="ml-auto inline-flex items-center gap-1.5 text-xs font-bold px-5 py-2.5 rounded-xl text-white transition-all hover:-translate-y-0.5" style="background:var(--primary);box-shadow:0 10px 15px -3px color-mix(in srgb, var(--primary) 20%, transparent)">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                    Generate PDF
                </button>
            </div>

            {{-- Teacher grid --}}
            <div class="p-5">
                <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-2">
                    @foreach($teachers as $t)
                    @php $tSlots = $teacherSlotCounts[$t->id] ?? 0; @endphp
                    <label class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 cursor-pointer hover:border-gray-300 dark:hover:border-gray-600 transition-all hover:shadow-sm"
                           x-show="!search || '{{ strtolower(addslashes($t->name)) }}'.includes(search.toLowerCase())">
                        <input type="checkbox" name="ids[]" value="{{ $t->id }}" class="cb-teacher w-4 h-4 rounded flex-shrink-0" style="accent-color:var(--primary)" @change="updateCount()">
                        <div class="w-7 h-7 rounded-lg flex items-center justify-center text-[9px] font-bold flex-shrink-0" style="background:var(--primary-soft);color:var(--primary)">{{ strtoupper(substr($t->name, 0, 2)) }}</div>
                        <div class="flex-1 min-w-0">
                            <p class="text-xs font-semibold text-gray-700 dark:text-gray-300 truncate">{{ $t->name }}</p>
                            <p class="text-[9px] text-gray-400">{{ $tSlots }} period{{ $tSlots !== 1 ? 's' : '' }}</p>
                        </div>
                        @if($tSlots > 0)
                        <span class="w-2 h-2 rounded-full bg-emerald-400 flex-shrink-0"></span>
                        @else
                        <span class="w-2 h-2 rounded-full bg-gray-200 dark:bg-gray-600 flex-shrink-0"></span>
                        @endif
                    </label>
                    @endforeach
                </div>
                <p class="text-[10px] text-gray-400 mt-3">Leave all unchecked to print all teachers.</p>
            </div>
        </form>
    </div>
</div>

</div>

@push('scripts')
<script>
function bulkPrint() {
    return {
        tab: 'classes',
        selectAll: false,
        search: '',
        filterProgram: '',
        selectedCount: 0,

        toggleAll(selector) {
            document.querySelectorAll(selector).forEach(c => {
                if (c.closest('[x-show]')?.style.display !== 'none') c.checked = this.selectAll;
            });
            this.updateCount();
        },

        updateCount() {
            const sel = this.tab === 'classes' ? '.cb-class' : '.cb-teacher';
            this.selectedCount = document.querySelectorAll(sel + ':checked').length;
        },

        resetSelection() {
            this.selectAll = false;
            this.search = '';
            this.filterProgram = '';
            this.selectedCount = 0;
        }
    };
}
</script>
@endpush
@endsection
