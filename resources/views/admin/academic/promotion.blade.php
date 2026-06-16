@extends('layouts.app')
@section('page_title', 'Promote Students')

@section('breadcrumb')
    <a href="{{ route('admin.academic.classes') }}" class="hover:text-emerald-600">Classes</a>
    <span class="mx-2">/</span>
    <span class="text-gray-700 dark:text-gray-300">Promote Students</span>
@endsection

@section('content')
@php
    $levelLabels = ['primary' => 'Primary', 'jhs' => 'Junior High (JHS)', 'shs' => 'Senior High (SHS)'];
@endphp

<div x-data="promotionManager()" class="space-y-6">

    {{-- Header --}}
    <div>
        <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Promote Students</h1>
        <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">
            Move students between classes. Preview each pair before committing.
        </p>
    </div>

    {{-- Flash messages --}}
    @if(session('success'))
    <div x-data="{v:true}" x-show="v" x-init="setTimeout(()=>v=false,6000)"
         class="flex items-center gap-2.5 px-4 py-3 rounded-xl bg-emerald-50 dark:bg-emerald-900/20 border border-emerald-200 dark:border-emerald-800 text-sm text-emerald-700 dark:text-emerald-400">
        <svg class="w-4 h-4 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
        {{ session('success') }}
    </div>
    @endif
    @if(session('info'))
    <div class="px-4 py-3 rounded-xl bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-800 text-sm text-blue-700 dark:text-blue-400">
        {{ session('info') }}
    </div>
    @endif
    @if($errors->any())
    <div class="px-4 py-3 rounded-xl bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 text-sm text-red-700 dark:text-red-400 space-y-0.5">
        @foreach($errors->all() as $e)<p>{{ $e }}</p>@endforeach
    </div>
    @endif

    {{-- Warning --}}
    <div class="flex gap-3 px-4 py-3.5 rounded-xl bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800">
        <svg class="w-5 h-5 text-red-500 flex-shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
            <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
        </svg>
        <div class="text-sm text-red-800 dark:text-red-300">
            <p class="font-semibold">Use only at the end of a term or academic year.</p>
            <p class="mt-0.5 opacity-80">
                Students' stream assignments will be cleared and their subjects reconciled with the new class.
                <strong>To recover from a mistake:</strong> do a reverse promotion (e.g. SHS 2 → SHS 1) and then
                run <code class="text-[11px]">php artisan subjects:reconcile-all</code>. Recent promotions are listed below.
            </p>
        </div>
    </div>

    <form method="POST" action="{{ route('admin.academic.promotion.execute') }}" id="promotionForm">
        @csrf

        <div class="space-y-4">

            {{-- ── ACADEMIC YEAR SELECTION ───────────────────────────────── --}}
            <div class="card p-5 space-y-4">
                <h2 class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide">
                    Academic Year
                </h2>

                <div class="grid grid-cols-1 sm:grid-cols-[1fr_40px_1fr] gap-3 items-start">
                    {{-- From year --}}
                    <div>
                        <label class="form-label text-xs">Promoting FROM year</label>
                        <select name="from_year_id" x-model="fromYearId"
                                @change="resetAllPreviews()"
                                class="form-input w-full">
                            <option value="" class="text-orange-600 font-semibold">
                                ⚠ All years — moves every active student
                            </option>
                            @foreach($academicYears as $ay)
                            <option value="{{ $ay->id }}"
                                    {{ $ay->id === ($fromYearId ?? $activeYear?->id) ? 'selected' : '' }}>
                                {{ $ay->name }}{{ $ay->is_active ? '  ✓ current' : '' }}
                            </option>
                            @endforeach
                        </select>
                        <p class="text-[11px] text-gray-400 dark:text-gray-500 mt-1">
                            Only students enrolled in the selected year will be moved.
                        </p>
                    </div>

                    {{-- Arrow --}}
                    <div class="flex items-center justify-center pt-6">
                        <svg class="w-5 h-5 text-gray-300 dark:text-gray-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 5l7 7-7 7M5 5l7 7-7 7"/>
                        </svg>
                    </div>

                    {{-- Target year --}}
                    <div>
                        <label class="form-label text-xs">Promoting INTO year</label>
                        <select name="target_year_id" x-model="targetYearId"
                                class="form-input w-full">
                            <option value="">Use current active year</option>
                            @foreach($academicYears as $ay)
                            <option value="{{ $ay->id }}"
                                    {{ $ay->id === ($nextYear?->id ?? $activeYear?->id) ? 'selected' : '' }}>
                                {{ $ay->name }}{{ $ay->is_active ? '  ✓ current' : '' }}
                            </option>
                            @endforeach
                        </select>
                        <p class="text-[11px] text-gray-400 dark:text-gray-500 mt-1">
                            Enrolment records and <code class="text-[10px]">academic_year</code> on
                            promoted students will be set to this year.
                        </p>
                    </div>
                </div>

                {{-- Year summary chip --}}
                <div x-show="fromYearId || targetYearId"
                     class="flex items-center gap-2 text-xs text-gray-500 dark:text-gray-400 pt-1">
                    <svg class="w-3.5 h-3.5 text-indigo-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                    <span>
                        Moving cohort
                        <strong class="text-gray-700 dark:text-gray-300" x-text="fromYearLabel || 'all years'"></strong>
                        →
                        <strong class="text-gray-700 dark:text-gray-300" x-text="targetYearLabel || 'current active year'"></strong>
                    </span>
                </div>

                {{-- Same-year warning --}}
                <div x-show="sameYearWarning" x-cloak
                     class="flex items-center gap-2 px-3 py-2 rounded-lg bg-orange-50 dark:bg-orange-500/10 border border-orange-200 dark:border-orange-500/25 text-xs text-orange-700 dark:text-orange-300">
                    <svg class="w-3.5 h-3.5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                    <span>FROM and INTO year are the same — students would move into the year they are already in. Please choose different years.</span>
                </div>
            </div>

            {{-- ── CLASS PAIRS ───────────────────────────────────────────── --}}
            <template x-for="(row, i) in rows" :key="i">
                <div class="card p-4 space-y-3">

                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide"
                              x-text="rows.length > 1 ? 'Class Pair ' + (i+1) : 'Class Selection'"></span>
                        <button type="button" @click="removeRow(i)"
                                x-show="rows.length > 1"
                                class="text-xs text-red-500 hover:text-red-700 dark:text-red-400 flex items-center gap-1">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                            Remove
                        </button>
                    </div>

                    {{-- From / To selects --}}
                    <div class="grid grid-cols-1 sm:grid-cols-[1fr_40px_1fr] gap-3 items-center">
                        <div>
                            <label class="form-label text-xs">From Class</label>
                            <select :name="`pairs[${i}][from_class_id]`" x-model="row.from"
                                    @change="row.students=[]; row.loaded=false"
                                    class="form-input w-full" required>
                                <option value="">Select current class…</option>
                                @foreach($bands as $band)
                                <optgroup label="{{ $band['label'] }}">
                                    @foreach($classesByBand[$band['key']] ?? [] as $cls)
                                    <option value="{{ $cls->id }}"
                                            data-class-id="{{ $cls->id }}"
                                            data-class-name="{{ $cls->name }}">{{ $cls->name }} ({{ $cls->students_count }} active)</option>
                                    @endforeach
                                </optgroup>
                                @endforeach
                            </select>
                        </div>
                        <div class="flex items-end justify-center pb-1">
                            <svg class="w-5 h-5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 5l7 7-7 7M5 5l7 7-7 7"/>
                            </svg>
                        </div>
                        <div>
                            <label class="form-label text-xs">To Class</label>
                            <select :name="`pairs[${i}][to_class_id]`" x-model="row.to"
                                    class="form-input w-full" required>
                                <option value="">Select destination class…</option>
                                @foreach($bands as $band)
                                <optgroup label="{{ $band['label'] }}">
                                    @foreach($classesByBand[$band['key']] ?? [] as $cls)
                                    {{-- No count shown — destination capacity is not the concern here --}}
                                    <option value="{{ $cls->id }}" :disabled="row.from == '{{ $cls->id }}'">{{ $cls->name }}</option>
                                    @endforeach
                                </optgroup>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    {{-- Preview button + count --}}
                    <div class="flex items-center gap-3">
                        <button type="button" @click="loadPreview(i)"
                                :disabled="!row.from || row.loading"
                                class="inline-flex items-center gap-1.5 text-xs font-semibold px-3 py-1.5 rounded-lg
                                       bg-indigo-50 hover:bg-indigo-100 dark:bg-indigo-500/10 dark:hover:bg-indigo-500/20
                                       text-indigo-700 dark:text-indigo-400 border border-indigo-200 dark:border-indigo-500/30
                                       disabled:opacity-40 disabled:cursor-not-allowed transition-colors">
                            <template x-if="!row.loading">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                            </template>
                            <template x-if="row.loading">
                                <svg class="w-3.5 h-3.5 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/></svg>
                            </template>
                            <span x-text="row.loading ? 'Loading…' : 'Preview Students'"></span>
                        </button>
                        <span x-show="row.loaded" x-cloak class="text-xs text-gray-500 dark:text-gray-400">
                            <span class="font-semibold text-gray-700 dark:text-gray-200" x-text="row.students.length"></span>
                            student(s) will be moved
                            <template x-if="fromYearId">
                                <span class="text-indigo-500 dark:text-indigo-400">
                                    from <span x-text="fromYearLabel"></span>
                                </span>
                            </template>
                        </span>
                        {{-- Preview required nudge --}}
                        <span x-show="row.from && row.to && !row.loaded" x-cloak
                              class="text-[11px] text-amber-600 dark:text-amber-400 italic">
                            Preview required before promoting
                        </span>
                    </div>

                    {{-- Student preview list --}}
                    <div x-show="row.loaded && row.students.length > 0" x-cloak
                         class="rounded-xl border border-gray-200 dark:border-white/10 overflow-hidden">
                        <div class="bg-gray-50 dark:bg-white/[0.02] px-3 py-2 flex items-center justify-between border-b border-gray-200 dark:border-white/10">
                            <span class="text-[11px] font-semibold text-gray-500 uppercase tracking-wide">
                                Students to be promoted
                            </span>
                            <span class="text-[11px] text-gray-400" x-text="row.students.length + ' total'"></span>
                        </div>
                        <div class="max-h-52 overflow-y-auto divide-y divide-gray-50 dark:divide-white/[0.04]">
                            <template x-for="s in row.students" :key="s.id">
                                <div class="flex items-center justify-between px-3 py-2">
                                    <span class="text-sm text-gray-800 dark:text-gray-200" x-text="s.full_name"></span>
                                    <span class="text-[11px] font-mono text-gray-400" x-text="s.index_number"></span>
                                </div>
                            </template>
                        </div>
                    </div>

                    <div x-show="row.loaded && row.students.length === 0" x-cloak
                         class="text-xs text-amber-600 dark:text-amber-400 bg-amber-50 dark:bg-amber-500/10 px-3 py-2 rounded-lg border border-amber-200 dark:border-amber-500/20">
                        No active students match the selected year in this class.
                    </div>
                </div>
            </template>

            {{-- Add another pair --}}
            <div class="flex items-center justify-between">
                <button type="button" @click="addRow()"
                        :disabled="rows.length >= MAX_PAIRS"
                        class="inline-flex items-center gap-2 text-sm font-semibold text-emerald-600 dark:text-emerald-400 hover:text-emerald-700 dark:hover:text-emerald-300 transition-colors disabled:opacity-40 disabled:cursor-not-allowed">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    Add Another Class Pair
                </button>
                <span x-show="rows.length >= MAX_PAIRS" x-cloak
                      class="text-xs text-gray-400 dark:text-gray-500 italic">
                    Maximum <span x-text="MAX_PAIRS"></span> pairs per promotion
                </span>
            </div>

            {{-- Submit --}}
            <div class="flex items-center justify-end gap-3 pt-2">
                <span x-show="unpreviewedPairs > 0" x-cloak
                      class="text-xs text-amber-600 dark:text-amber-400 font-medium">
                    <span x-text="unpreviewedPairs"></span> pair(s) not yet previewed
                </span>
                <button type="button" @click="confirmAndSubmit()"
                        :disabled="!canSubmit"
                        class="btn-danger px-8 disabled:opacity-40 disabled:cursor-not-allowed">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 5l7 7-7 7M5 5l7 7-7 7"/></svg>
                    Promote Students
                </button>
            </div>

        </div>
    </form>

    {{-- ── PROMOTION HISTORY ─────────────────────────────────────────── --}}
    @if($history->isNotEmpty())
    <div>
        <h2 class="text-base font-bold text-gray-900 dark:text-white mb-3">Recent Promotions</h2>
        <div class="card p-0 overflow-hidden">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 dark:bg-white/[0.02] border-b border-gray-100 dark:border-white/5">
                    <tr>
                        <th class="px-4 py-3 text-left text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Date</th>
                        <th class="px-4 py-3 text-left text-[11px] font-semibold text-gray-500 uppercase tracking-wider">From</th>
                        <th class="px-4 py-3 text-left text-[11px] font-semibold text-gray-500 uppercase tracking-wider">To</th>
                        <th class="px-4 py-3 text-left text-[11px] font-semibold text-gray-500 uppercase tracking-wider hidden lg:table-cell">Target Year</th>
                        <th class="px-4 py-3 text-center text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Students</th>
                        <th class="px-4 py-3 text-left text-[11px] font-semibold text-gray-500 uppercase tracking-wider hidden md:table-cell">By</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50 dark:divide-white/[0.04]">
                    @foreach($history as $h)
                    <tr class="hover:bg-gray-50/60 dark:hover:bg-white/[0.02]">
                        <td class="px-4 py-3 text-gray-500 dark:text-gray-400 text-xs whitespace-nowrap">{{ $h->created_at->format('d M Y, H:i') }}</td>
                        <td class="px-4 py-3 font-medium text-gray-800 dark:text-gray-200">
                            {{ $h->old_values['from_class'] ?? '—' }}
                            @php $fromYear = $h->old_values['from_year'] ?? null; @endphp
                            @if($fromYear && $fromYear !== 'All years')
                            <span class="ml-1 text-[10px] text-gray-400 font-mono">({{ $fromYear }})</span>
                            @elseif($fromYear === 'All years')
                            <span class="ml-1 text-[10px] text-orange-400">all years</span>
                            @else
                            <span class="ml-1 text-[10px] text-gray-300 dark:text-gray-600 italic">year unknown</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 font-medium text-gray-800 dark:text-gray-200">{{ $h->new_values['to_class'] ?? '—' }}</td>
                        <td class="px-4 py-3 text-gray-500 dark:text-gray-400 text-xs hidden lg:table-cell">
                            {{ $h->new_values['target_year'] ?? '—' }}
                        </td>
                        <td class="px-4 py-3 text-center font-bold text-emerald-600 dark:text-emerald-400">{{ $h->new_values['count'] ?? '—' }}</td>
                        <td class="px-4 py-3 text-gray-500 dark:text-gray-400 text-xs hidden md:table-cell">{{ $h->user?->name ?? '—' }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @endif

</div>

@php
    $academicYearsJs = $academicYears->map(fn($ay) => [
        'id'        => (string) $ay->id,
        'name'      => $ay->name,
        'is_active' => (bool) $ay->is_active,
    ])->values();
@endphp

@push('scripts')
<script>
function promotionManager() {
    return {
        rows: [{ from: '', to: '', students: [], loaded: false, loading: false }],

        fromYearId:   '{{ $fromYearId ?? $activeYear?->id ?? '' }}',
        targetYearId: '{{ $nextYear?->id ?? $activeYear?->id ?? '' }}',

        academicYears: @json($academicYearsJs),
        classCounts: {},

        MAX_PAIRS: 10,

        previewUrl:      '{{ route('admin.academic.promotion.preview') }}',
        classCountsUrl:  '{{ route('admin.academic.promotion.class-counts') }}',
        csrf:            '{{ csrf_token() }}',

        // ── Computed year labels ──────────────────────────────────────────
        get fromYearLabel() {
            const y = this.academicYears.find(a => a.id === String(this.fromYearId));
            return y ? y.name : '';
        },
        get targetYearLabel() {
            const y = this.academicYears.find(a => a.id === String(this.targetYearId));
            return y ? y.name : '';
        },

        // ── Same-year warning ─────────────────────────────────────────────
        get sameYearWarning() {
            return this.fromYearId && this.targetYearId &&
                   String(this.fromYearId) === String(this.targetYearId);
        },

        // ── How many valid pairs have NOT been previewed yet ──────────────
        get unpreviewedPairs() {
            return this.rows.filter(r => r.from && r.to && r.from !== r.to && !r.loaded).length;
        },

        // ── Submit is enabled only when:
        //    • at least one valid pair exists
        //    • all valid pairs have been previewed
        //    • FROM and INTO years are different (or at least one is blank)
        get canSubmit() {
            const validPairs = this.rows.filter(r => r.from && r.to && r.from !== r.to);
            if (!validPairs.length) return false;
            if (this.sameYearWarning) return false;
            // All valid pairs must have been previewed
            return validPairs.every(r => r.loaded);
        },

        // ── Init ─────────────────────────────────────────────────────────
        init() {
            this.fetchClassCounts();
        },

        // ── Class counts (year-filtered) — updates the FROM dropdown labels ──
        async fetchClassCounts() {
            try {
                const url = new URL(this.classCountsUrl);
                if (this.fromYearId) url.searchParams.set('year_id', this.fromYearId);
                const res    = await fetch(url, { headers: { 'Accept': 'application/json' } });
                const counts = await res.json();
                this.classCounts = counts;
                document.querySelectorAll('[data-class-id]').forEach(opt => {
                    const id    = opt.dataset.classId;
                    const name  = opt.dataset.className;
                    const count = counts[id] ?? 0;
                    opt.textContent = `${name} (${count} active)`;
                });
            } catch (_) {}
        },

        // ── Row management ────────────────────────────────────────────────
        addRow() {
            if (this.rows.length >= this.MAX_PAIRS) return;
            this.rows.push({ from: '', to: '', students: [], loaded: false, loading: false });
        },
        removeRow(i) {
            if (this.rows.length > 1) this.rows.splice(i, 1);
        },
        resetAllPreviews() {
            this.rows.forEach(r => { r.students = []; r.loaded = false; });
            this.fetchClassCounts();
        },

        // ── Preview AJAX ──────────────────────────────────────────────────
        async loadPreview(i) {
            const row = this.rows[i];
            if (!row.from) return;
            row.loading = true;
            row.loaded  = false;
            try {
                const res = await fetch(this.previewUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': this.csrf,
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({
                        from_class_id: row.from,
                        from_year_id:  this.fromYearId || null,
                    }),
                });
                const data   = await res.json();
                row.students = data.students || [];
                row.loaded   = true;
            } catch (e) {
                row.students = [];
                row.loaded   = true;
            } finally {
                row.loading = false;
            }
        },

        // ── Duplicate pair check ──────────────────────────────────────────
        hasDuplicatePairs() {
            const seen = new Set();
            for (const r of this.rows) {
                if (!r.from || !r.to || r.from === r.to) continue;
                const key = `${r.from}-${r.to}`;
                if (seen.has(key)) return true;
                seen.add(key);
            }
            return false;
        },

        // ── Confirm + submit ──────────────────────────────────────────────
        confirmAndSubmit() {
            if (!this.canSubmit) return;

            // Final client-side duplicate guard (server also blocks these)
            if (this.hasDuplicatePairs()) {
                _alertModal('Duplicate class pairs', 'You have added the same class pair more than once. Please remove the duplicate before promoting.');
                return;
            }

            const validPairs    = this.rows.filter(r => r.from && r.to && r.from !== r.to && r.loaded);
            const totalStudents = validPairs.reduce((sum, r) => sum + r.students.length, 0);
            const fromLabel     = this.fromYearLabel   || 'all years';
            const targetLabel   = this.targetYearLabel || 'active year';

            const pairDesc = validPairs.map(r => {
                const fromOpt  = document.querySelector(`option[value="${r.from}"][data-class-id]`);
                const toOpt    = document.querySelector(`[name*="to_class_id"] option[value="${r.to}"]`);
                const fromName = fromOpt ? fromOpt.dataset.className : r.from;
                const toName   = toOpt   ? toOpt.textContent.trim()  : r.to;
                return `${fromName} → ${toName} <span class="text-gray-400">(${r.students.length} students)</span>`;
            }).join('<br>');

            _showModal({
                title: 'Confirm Promotion',
                html:
                    `Moving <strong>${totalStudents} student(s)</strong> from cohort ` +
                    `<strong>${fromLabel}</strong> into <strong>${targetLabel}</strong>.<br><br>` +
                    `<div class="text-left text-sm">${pairDesc}</div><br>` +
                    `<small class="text-red-500 font-semibold">Stream assignments will be cleared. ` +
                    `To undo: do a reverse promotion and run <code>subjects:reconcile-all</code>.</small>`,
                confirmText: 'Yes, promote',
                danger: true,
            }).then(ok => {
                if (ok) document.getElementById('promotionForm').submit();
            });
        },
    };
}
</script>
@endpush

@endsection
