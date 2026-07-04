@extends('layouts.app')
@section('page_title', 'Generate Timetable')
@section('breadcrumb')
<a href="{{ route('admin.timetable.index') }}" class="hover:underline" style="color:var(--primary)">Timetable</a>
<span class="mx-2">/</span><span>Generate</span>
@endsection

@section('content')
<div class="space-y-5" x-data="genPage()" x-cloak>

{{-- Header --}}
<div class="flex flex-wrap items-center justify-between gap-4">
    <div class="flex items-center gap-4">
        <div class="w-12 h-12 rounded-2xl flex items-center justify-center flex-shrink-0" style="background:linear-gradient(135deg, var(--primary), color-mix(in srgb, var(--primary) 80%, black))">
            <svg class="w-6 h-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
        </div>
        <div>
            <h1 class="text-xl font-extrabold text-gray-900 dark:text-white">Generate Timetable</h1>
            <p class="text-xs text-gray-400 mt-0.5">Auto-generate by class, program, or entire school</p>
        </div>
    </div>
    <a href="{{ route('admin.timetable.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold px-3 py-2.5 rounded-xl bg-gray-100 dark:bg-gray-700 text-gray-500 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-gray-600 transition-colors">
        <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
        Timetable
    </a>
</div>

{{-- Settings summary --}}
<div class="card p-0 overflow-hidden">
    <div class="p-4 flex flex-wrap items-center gap-5">
        <div class="flex items-center gap-2.5">
            <span class="w-8 h-8 rounded-lg flex items-center justify-center text-[10px] font-black" style="background:var(--primary-soft);color:var(--primary)">{{ $classes->count() }}</span>
            <div><p class="text-xs font-bold text-gray-900 dark:text-white leading-none">{{ $classes->count() }}</p><p class="text-[9px] text-gray-400">Classes</p></div>
        </div>
        <div class="hidden sm:block h-6 w-px bg-gray-200 dark:bg-gray-700"></div>
        <div class="flex items-center gap-2.5">
            <span class="w-8 h-8 rounded-lg flex items-center justify-center text-[10px] font-black bg-violet-50 text-violet-600 dark:bg-violet-900/20">{{ $programs->count() }}</span>
            <div><p class="text-xs font-bold text-gray-900 dark:text-white leading-none">{{ $programs->count() }}</p><p class="text-[9px] text-gray-400">Programs</p></div>
        </div>
        <div class="flex items-center gap-2.5">
            <span class="w-8 h-8 rounded-lg flex items-center justify-center text-[10px] font-black bg-blue-50 text-blue-600 dark:bg-blue-900/20">{{ $maxPerClass }}</span>
            <div><p class="text-xs font-bold text-gray-900 dark:text-white leading-none">{{ $maxPerClass }}/day</p><p class="text-[9px] text-gray-400">Max per class</p></div>
        </div>
        <div class="flex items-center gap-2.5">
            <span class="w-8 h-8 rounded-lg flex items-center justify-center text-[10px] font-black bg-amber-50 text-amber-600 dark:bg-amber-900/20">{{ $maxConsec }}</span>
            <div><p class="text-xs font-bold text-gray-900 dark:text-white leading-none">{{ $maxConsec }} max</p><p class="text-[9px] text-gray-400">Consecutive</p></div>
        </div>
        <a href="{{ route('admin.settings.general') }}" class="ml-auto text-[10px] font-semibold hover:underline" style="color:var(--primary)">Settings</a>
    </div>
</div>

{{-- Mode tabs --}}
<div class="card p-0 overflow-hidden">
    <div class="flex border-b border-gray-100 dark:border-gray-700">
        <button type="button" @click="mode = 'class'" class="flex-1 px-4 py-3 text-xs font-semibold text-center transition-colors"
            :class="mode === 'class' ? 'border-b-2 text-gray-900 dark:text-white' : 'text-gray-400 hover:text-gray-600'"
            :style="mode === 'class' ? 'border-color:var(--primary);color:var(--primary)' : ''">
            <svg class="w-4 h-4 mx-auto mb-1" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
            Single Class
        </button>
        <button type="button" @click="mode = 'program'" class="flex-1 px-4 py-3 text-xs font-semibold text-center transition-colors"
            :class="mode === 'program' ? 'border-b-2 text-gray-900 dark:text-white' : 'text-gray-400 hover:text-gray-600'"
            :style="mode === 'program' ? 'border-color:var(--primary);color:var(--primary)' : ''">
            <svg class="w-4 h-4 mx-auto mb-1" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
            By Program
        </button>
        <button type="button" @click="mode = 'school'" class="flex-1 px-4 py-3 text-xs font-semibold text-center transition-colors"
            :class="mode === 'school' ? 'border-b-2 text-gray-900 dark:text-white' : 'text-gray-400 hover:text-gray-600'"
            :style="mode === 'school' ? 'border-color:var(--primary);color:var(--primary)' : ''">
            <svg class="w-4 h-4 mx-auto mb-1" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3.055 11H5a2 2 0 012 2v1a2 2 0 002 2 2 2 0 012 2v2.945M8 3.935V5.5A2.5 2.5 0 0010.5 8h.5a2 2 0 012 2 2 2 0 104 0 2 2 0 012-2h1.064M15 20.488V18a2 2 0 012-2h3.064M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            Whole School
        </button>
    </div>

    <div class="p-5">
        <form method="POST" action="{{ route('admin.timetable.generate.run') }}">
            @csrf
            <input type="hidden" name="mode" :value="mode">

            {{-- Class mode --}}
            <div x-show="mode === 'class'">
                <label class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider">Select Class</label>
                <select name="class_id" class="form-input w-full text-sm mt-1 mb-3" style="max-width:300px">
                    <option value="">Choose a class...</option>
                    @foreach($classes as $c)
                    @php $s = $classStats[$c->id] ?? []; @endphp
                    <option value="{{ $c->id }}">{{ $c->name }} ({{ $s['subjects'] ?? 0 }} subjects, {{ $s['required'] ?? 0 }} periods)</option>
                    @endforeach
                </select>
            </div>

            {{-- Program mode --}}
            <div x-show="mode === 'program'">
                <label class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider">Select Program</label>
                <select name="program_id" class="form-input w-full text-sm mt-1 mb-3" style="max-width:300px" x-model="selectedProgram">
                    <option value="">Choose a program...</option>
                    @foreach($programs as $p)
                    @php $pClasses = $classes->where('program_id', $p->id); @endphp
                    <option value="{{ $p->id }}">{{ $p->name }} ({{ $pClasses->count() }} classes)</option>
                    @endforeach
                </select>
                <template x-if="selectedProgram">
                    <div class="mb-3">
                        <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider mb-2">Classes to generate:</p>
                        <div class="flex flex-wrap gap-1.5">
                            @foreach($classes as $c)
                            <span x-show="selectedProgram == '{{ $c->program_id }}'" class="text-[10px] font-semibold px-2 py-1 rounded-lg border border-gray-200 dark:border-gray-700 text-gray-600 dark:text-gray-400">{{ $c->name }}</span>
                            @endforeach
                        </div>
                    </div>
                </template>
            </div>

            {{-- School mode --}}
            <div x-show="mode === 'school'">
                <div class="bg-amber-50 dark:bg-amber-900/10 border border-amber-200 dark:border-amber-800 rounded-xl px-4 py-3 mb-3 flex items-start gap-3">
                    <svg class="w-4 h-4 text-amber-500 flex-shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                    <div>
                        <p class="text-xs font-bold text-amber-700 dark:text-amber-400">This will regenerate ALL {{ $classes->count() }} class timetables</p>
                        <p class="text-[10px] text-amber-600 dark:text-amber-500 mt-0.5">Existing timetable data for every class will be cleared and rebuilt. This runs as a background job and may take 30-60 seconds.</p>
                    </div>
                </div>
            </div>

            <button type="submit" class="inline-flex items-center gap-2 text-sm font-bold px-6 py-3 rounded-xl text-white transition-all hover:-translate-y-0.5"
                style="background:var(--primary);box-shadow:0 10px 15px -3px color-mix(in srgb, var(--primary) 20%, transparent)">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                <span x-text="mode === 'class' ? 'Generate for Class' : (mode === 'program' ? 'Generate for Program' : 'Generate Whole School')"></span>
            </button>
        </form>
    </div>
</div>

{{-- Progress panel --}}
@if(session('batchKey'))
<div class="card p-5" x-data="batchProgress('{{ session('batchKey') }}')" x-init="startPolling()">
    <div class="flex items-center justify-between mb-4">
        <div>
            <h3 class="text-sm font-bold text-gray-900 dark:text-white">Generation Progress</h3>
            <p class="text-[10px] text-gray-400" x-text="statusText"></p>
        </div>
        <span class="text-[9px] font-bold px-2 py-1 rounded-full uppercase tracking-wider"
            :class="batch.status === 'done' ? 'bg-emerald-50 text-emerald-600' : 'bg-blue-50 text-blue-600'"
            x-text="batch.status === 'done' ? 'Complete' : 'Running...'"></span>
    </div>

    {{-- Progress bar --}}
    <div class="flex items-center gap-3 mb-4">
        <div class="flex-1 h-2.5 bg-gray-100 dark:bg-gray-700 rounded-full overflow-hidden">
            <div class="h-full rounded-full transition-all" style="background:var(--primary)" :style="'width:' + progressPct + '%'"></div>
        </div>
        <span class="text-xs font-bold min-w-[40px] text-right" style="color:var(--primary)" x-text="batch.current + '/' + batch.total"></span>
    </div>

    {{-- Current class --}}
    <p x-show="batch.status === 'running'" class="text-xs text-gray-500 mb-4">
        Generating: <strong x-text="batch.class" class="text-gray-700 dark:text-gray-300"></strong>
    </p>

    {{-- Results table --}}
    <template x-if="batch.results && batch.results.length > 0">
        <div class="border border-gray-100 dark:border-gray-700 rounded-xl overflow-hidden">
            <div class="hidden sm:grid grid-cols-12 gap-2 px-4 py-2 bg-gray-50 dark:bg-gray-700/30 text-[10px] font-bold text-gray-400 uppercase tracking-wider">
                <div class="col-span-3">Class</div>
                <div class="col-span-1 text-center">Status</div>
                <div class="col-span-2 text-center">Slots</div>
                <div class="col-span-6">Details</div>
            </div>
            <div class="divide-y divide-gray-50 dark:divide-gray-700/50 max-h-80 overflow-y-auto">
                <template x-for="(r, i) in batch.results" :key="i">
                    <div class="grid grid-cols-12 gap-2 items-center px-4 py-2.5 text-xs">
                        <div class="col-span-6 sm:col-span-3 font-semibold text-gray-700 dark:text-gray-300" x-text="r.class"></div>
                        <div class="col-span-3 sm:col-span-1 text-center">
                            <span class="inline-flex items-center gap-1 text-[9px] font-bold px-1.5 py-0.5 rounded-full"
                                :class="{
                                    'bg-emerald-50 text-emerald-600': r.status === 'success',
                                    'bg-amber-50 text-amber-600': r.status === 'partial',
                                    'bg-red-50 text-red-600': r.status === 'error',
                                    'bg-gray-100 text-gray-400': r.status === 'skipped',
                                }">
                                <template x-if="r.status === 'success'"><svg class="w-2.5 h-2.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg></template>
                                <span x-text="r.status"></span>
                            </span>
                        </div>
                        <div class="col-span-3 sm:col-span-2 text-center font-bold" x-text="r.assigned" :class="r.status === 'success' ? 'text-emerald-600' : 'text-gray-500'"></div>
                        <div class="col-span-12 sm:col-span-6 text-[10px] text-gray-400 truncate" x-text="r.message"></div>
                    </div>
                </template>
            </div>
        </div>
    </template>

    {{-- Summary --}}
    <template x-if="batch.summary">
        <div class="mt-4 px-4 py-3 rounded-xl flex items-center gap-2" style="background:var(--primary-soft)">
            <svg class="w-4 h-4 flex-shrink-0" style="color:var(--primary)" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <p class="text-xs font-semibold" style="color:var(--primary)" x-text="batch.summary"></p>
        </div>
    </template>
</div>
@endif

{{-- Class overview table --}}
<div class="card p-0 overflow-hidden">
    <div class="px-5 py-3 bg-gray-50 dark:bg-gray-700/30 border-b border-gray-100 dark:border-gray-700 flex items-center gap-2">
        <svg class="w-4 h-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
        <h3 class="text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Class Readiness Overview</h3>
    </div>
    <div class="hidden sm:grid grid-cols-12 gap-2 px-5 py-2 text-[10px] font-bold text-gray-400 uppercase tracking-wider">
        <div class="col-span-3">Class</div>
        <div class="col-span-2">Program</div>
        <div class="col-span-1 text-center">Subjects</div>
        <div class="col-span-1 text-center">Required</div>
        <div class="col-span-1 text-center">Filled</div>
        <div class="col-span-3">Status</div>
        <div class="col-span-1 text-center">Ready</div>
    </div>
    <div class="divide-y divide-gray-50 dark:divide-gray-700/50 max-h-96 overflow-y-auto">
        @foreach($classes as $c)
        @php
            $s = $classStats[$c->id];
            $ready = $s['subjects'] > 0;
            $pct = $s['required'] > 0 ? round($s['filled'] / $s['required'] * 100) : 0;
        @endphp
        <div class="grid grid-cols-12 gap-2 items-center px-5 py-2.5 hover:bg-gray-50/50 dark:hover:bg-gray-800/30 transition-colors">
            <div class="col-span-6 sm:col-span-3 text-xs font-semibold text-gray-900 dark:text-white">{{ $c->name }}</div>
            <div class="col-span-6 sm:col-span-2 text-[10px] text-gray-400">{{ $s['program'] }}</div>
            <div class="col-span-3 sm:col-span-1 text-center text-xs font-bold" style="color:var(--primary)">{{ $s['subjects'] }}</div>
            <div class="col-span-3 sm:col-span-1 text-center text-xs font-bold text-gray-600 dark:text-gray-400">{{ $s['required'] }}</div>
            <div class="col-span-3 sm:col-span-1 text-center text-xs font-bold {{ $pct >= 100 ? 'text-emerald-600' : ($s['filled'] > 0 ? 'text-amber-500' : 'text-gray-300') }}">{{ $s['filled'] }}</div>
            <div class="col-span-3 sm:col-span-3">
                @if($s['required'] > 0)
                <div class="flex items-center gap-2">
                    <div class="flex-1 h-1.5 bg-gray-100 dark:bg-gray-700 rounded-full overflow-hidden">
                        <div class="h-full rounded-full {{ $pct >= 100 ? 'bg-emerald-500' : ($pct > 0 ? 'bg-amber-400' : 'bg-gray-200') }}" style="width:{{ min($pct, 100) }}%"></div>
                    </div>
                    <span class="text-[9px] font-bold {{ $pct >= 100 ? 'text-emerald-600' : 'text-gray-400' }}">{{ $pct }}%</span>
                </div>
                @else
                <span class="text-[9px] text-gray-300">No requirements</span>
                @endif
            </div>
            <div class="col-span-12 sm:col-span-1 text-center">
                @if($ready)
                <span class="w-5 h-5 rounded-full bg-emerald-50 text-emerald-500 dark:bg-emerald-900/20 inline-flex items-center justify-center">
                    <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                </span>
                @else
                <span class="w-5 h-5 rounded-full bg-gray-100 text-gray-300 dark:bg-gray-700 inline-flex items-center justify-center">
                    <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </span>
                @endif
            </div>
        </div>
        @endforeach
    </div>
</div>

</div>

@push('scripts')
<script>
function genPage() {
    return {
        mode: 'class',
        selectedProgram: '',
    };
}

function batchProgress(batchKey) {
    return {
        batchKey,
        batch: { status: 'queued', total: 0, current: 0, results: [], class: '', summary: null },
        polling: null,
        get progressPct() { return this.batch.total > 0 ? Math.round(this.batch.current / this.batch.total * 100) : 0; },
        get statusText() {
            if (this.batch.status === 'done') return 'Generation complete';
            if (this.batch.status === 'running') return `Processing class ${this.batch.current} of ${this.batch.total}...`;
            return 'Queued, waiting to start...';
        },
        startPolling() {
            this.poll();
            this.polling = setInterval(() => this.poll(), 2000);
        },
        async poll() {
            try {
                const res = await fetch(`{{ route('admin.timetable.generate.status') }}?batch_key=${this.batchKey}`);
                this.batch = await res.json();
                if (this.batch.status === 'done' && this.polling) {
                    clearInterval(this.polling);
                    this.polling = null;
                }
            } catch (e) {}
        }
    };
}
</script>
@endpush
@endsection
