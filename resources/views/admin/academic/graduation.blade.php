@extends('layouts.app')
@section('page_title', 'Graduate Students')

@section('breadcrumb')
    <a href="{{ route('admin.academic.classes') }}" class="hover:text-emerald-600">Classes</a>
    <span class="mx-2">/</span>
    <span class="text-gray-700 dark:text-gray-300">Graduate Students</span>
@endsection

@section('content')
@php
    $byLevel     = $classes->groupBy('level');
    $levelLabels = ['primary' => 'Primary', 'jhs' => 'Junior High (JHS)', 'shs' => 'Senior High (SHS)'];
@endphp

<div x-data="graduationManager()" class="space-y-6">

    {{-- Header --}}
    <div>
        <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Graduate Students</h1>
        <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">
            Mark a final-year class as graduated, close their enrolments, and create alumni records.
        </p>
    </div>

    {{-- Flash messages --}}
    @if(session('success'))
    <div x-data="{v:true}" x-show="v" x-init="setTimeout(()=>v=false,7000)"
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
    <div class="px-4 py-3 rounded-xl bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 text-sm text-red-700 dark:text-red-400">
        @foreach($errors->all() as $e)<p>{{ $e }}</p>@endforeach
    </div>
    @endif

    {{-- Warning --}}
    <div class="flex gap-3 px-4 py-3.5 rounded-xl bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800">
        <svg class="w-5 h-5 text-red-500 flex-shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
            <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
        </svg>
        <div class="text-sm text-red-800 dark:text-red-300">
            <p class="font-semibold">Terminal action — cannot be undone.</p>
            <p class="mt-0.5 opacity-80">Graduated students are deactivated, removed from class rolls and house counts, and their enrolments are closed. Alumni records are created automatically.</p>
        </div>
    </div>

    <form method="POST" action="{{ route('admin.academic.graduation.execute') }}" id="graduationForm">
        @csrf

        <div class="space-y-4">

            {{-- ── COHORT SELECTION ─────────────────────────────────────────── --}}
            <div class="card p-5 space-y-4">
                <h2 class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide">
                    Graduating Cohort
                </h2>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    {{-- Class --}}
                    <div>
                        <label class="form-label text-xs">Graduating Class</label>
                        <select name="class_id" x-model="classId"
                                @change="resetPreview()"
                                class="form-input w-full" required>
                            <option value="">Select class…</option>
                            @foreach($byLevel as $level => $levelClasses)
                            <optgroup label="{{ $levelLabels[$level] ?? strtoupper($level) }}">
                                @foreach($levelClasses as $cls)
                                <option value="{{ $cls->id }}"
                                        data-class-id="{{ $cls->id }}"
                                        data-class-name="{{ $cls->name }}">{{ $cls->name }} ({{ $cls->students_count }} active)</option>
                                @endforeach
                            </optgroup>
                            @endforeach
                        </select>
                    </div>

                    {{-- Academic Year --}}
                    <div>
                        <label class="form-label text-xs">Academic Year (graduating cohort)</label>
                        <select name="from_year_id" x-model="yearId"
                                @change="resetPreview()"
                                class="form-input w-full">
                            <option value="">All years (no filter)</option>
                            @foreach($academicYears as $ay)
                            <option value="{{ $ay->id }}"
                                    {{ $ay->id === ($activeYear?->id) ? 'selected' : '' }}>
                                {{ $ay->name }}{{ $ay->is_active ? '  ✓ current' : '' }}
                            </option>
                            @endforeach
                        </select>
                        <p class="text-[11px] text-gray-400 dark:text-gray-500 mt-1">
                            Only students whose <code class="text-[10px]">academic_year</code> matches will be graduated.
                        </p>
                    </div>
                </div>

                {{-- Year summary chip --}}
                <div x-show="classId"
                     class="flex items-center gap-2 text-xs text-gray-500 dark:text-gray-400 pt-1">
                    <svg class="w-3.5 h-3.5 text-teal-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l9-5-9-5-9 5 9 5z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z"/>
                    </svg>
                    <span>
                        Graduating class
                        <strong class="text-gray-700 dark:text-gray-300" x-text="classLabel || '—'"></strong>
                        <template x-if="yearLabel">
                            <span> · cohort <strong class="text-gray-700 dark:text-gray-300" x-text="yearLabel"></strong></span>
                        </template>
                    </span>
                </div>
            </div>

            {{-- ── PREVIEW ───────────────────────────────────────────────── --}}
            <div class="card p-4 space-y-3">
                <div class="flex items-center gap-3">
                    <button type="button" @click="loadPreview()"
                            :disabled="!classId || loading"
                            class="inline-flex items-center gap-1.5 text-xs font-semibold px-3 py-1.5 rounded-lg
                                   bg-teal-50 hover:bg-teal-100 dark:bg-teal-500/10 dark:hover:bg-teal-500/20
                                   text-teal-700 dark:text-teal-400 border border-teal-200 dark:border-teal-500/30
                                   disabled:opacity-40 disabled:cursor-not-allowed transition-colors">
                        <template x-if="!loading">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                        </template>
                        <template x-if="loading">
                            <svg class="w-3.5 h-3.5 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/></svg>
                        </template>
                        <span x-text="loading ? 'Loading…' : 'Preview Students'"></span>
                    </button>
                    <span x-show="loaded" x-cloak class="text-xs text-gray-500 dark:text-gray-400">
                        <span class="font-semibold text-gray-700 dark:text-gray-200" x-text="students.length"></span>
                        student(s) will be graduated
                    </span>
                </div>

                <div x-show="loaded && libraryOwing.length > 0" x-cloak
                     class="rounded-xl border border-amber-200 dark:border-amber-500/30 bg-amber-50 dark:bg-amber-500/10 px-3 py-2.5 text-xs text-amber-800 dark:text-amber-300">
                    <p class="font-semibold"><span x-text="libraryOwing.length"></span> student(s) still owe the library (books out or fines unpaid).</p>
                    <p class="mt-0.5" x-text="libraryOwing.slice(0, 8).join(', ') + (libraryOwing.length > 8 ? ' …' : '')"></p>
                    <p class="mt-1">
                        @if(current_school()?->getSetting('library_clearance_required', 'false') === 'true')
                            Graduation is blocked until they are cleared.
                        @else
                            You can still graduate them; the library will keep the record.
                        @endif
                        <a href="{{ route('admin.library.clearance') }}" class="underline font-semibold">Open the clearance list</a>
                    </p>
                </div>

                <div x-show="loaded && students.length > 0" x-cloak
                     class="rounded-xl border border-gray-200 dark:border-white/10 overflow-hidden">
                    <div class="bg-gray-50 dark:bg-white/[0.02] px-3 py-2 flex items-center justify-between border-b border-gray-200 dark:border-white/10">
                        <span class="text-[11px] font-semibold text-gray-500 uppercase tracking-wide">Students to be graduated</span>
                        <span class="text-[11px] text-gray-400" x-text="students.length + ' total'"></span>
                    </div>
                    <div class="max-h-64 overflow-y-auto divide-y divide-gray-50 dark:divide-white/[0.04]">
                        <template x-for="s in students" :key="s.id">
                            <div class="flex items-center justify-between px-3 py-2">
                                <span class="text-sm text-gray-800 dark:text-gray-200" x-text="s.full_name"></span>
                                <span class="text-[11px] font-mono text-gray-400" x-text="s.index_number"></span>
                            </div>
                        </template>
                    </div>
                </div>

                <div x-show="loaded && students.length === 0" x-cloak
                     class="text-xs text-amber-600 dark:text-amber-400 bg-amber-50 dark:bg-amber-500/10 px-3 py-2 rounded-lg border border-amber-200 dark:border-amber-500/20">
                    No active students match the selected class and year.
                </div>
            </div>

            {{-- ── OPTIONS ──────────────────────────────────────────────── --}}
            <div class="card p-4">
                <h2 class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide mb-3">Options</h2>
                <div class="flex items-start gap-3">
                    <svg class="w-4 h-4 mt-0.5 text-teal-600 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                    <div>
                        <p class="text-sm font-medium text-gray-800 dark:text-gray-200">Graduates become alumni automatically</p>
                        <p class="text-[11px] text-gray-400 dark:text-gray-500 mt-0.5">
                            Each graduate gets an alumni record, their student login becomes an alumni portal login, and they are texted a link to the alumni portal. Existing alumni records are kept.
                        </p>
                    </div>
                </div>
            </div>

            {{-- Submit --}}
            <div class="flex justify-end pt-2">
                <button type="button" @click="confirmAndSubmit()"
                        :disabled="!classId"
                        class="btn-danger px-8 disabled:opacity-40 disabled:cursor-not-allowed">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l9-5-9-5-9 5 9 5zm0 0l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z"/>
                    </svg>
                    Graduate Students
                </button>
            </div>

        </div>
    </form>

    {{-- ── GRADUATION HISTORY ────────────────────────────────────────────── --}}
    @if($history->isNotEmpty())
    <div>
        <h2 class="text-base font-bold text-gray-900 dark:text-white mb-3">Recent Graduations</h2>
        <div class="card p-0 overflow-hidden">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 dark:bg-white/[0.02] border-b border-gray-100 dark:border-white/5">
                    <tr>
                        <th class="px-4 py-3 text-left text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Date</th>
                        <th class="px-4 py-3 text-left text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Class</th>
                        <th class="px-4 py-3 text-left text-[11px] font-semibold text-gray-500 uppercase tracking-wider hidden lg:table-cell">Cohort Year</th>
                        <th class="px-4 py-3 text-left text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Grad Year</th>
                        <th class="px-4 py-3 text-center text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Students</th>
                        <th class="px-4 py-3 text-left text-[11px] font-semibold text-gray-500 uppercase tracking-wider hidden md:table-cell">By</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50 dark:divide-white/[0.04]">
                    @foreach($history as $h)
                    <tr class="hover:bg-gray-50/60 dark:hover:bg-white/[0.02]">
                        <td class="px-4 py-3 text-gray-500 dark:text-gray-400 text-xs whitespace-nowrap">{{ $h->created_at->format('d M Y, H:i') }}</td>
                        <td class="px-4 py-3 font-medium text-gray-800 dark:text-gray-200">
                            {{ $h->old_values['class'] ?? '—' }}
                            @if(!empty($h->old_values['from_year']))
                            <span class="ml-1 text-[10px] text-gray-400">({{ $h->old_values['from_year'] }})</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-gray-500 dark:text-gray-400 text-xs hidden lg:table-cell">{{ $h->old_values['from_year'] ?? '—' }}</td>
                        <td class="px-4 py-3 text-gray-700 dark:text-gray-300 font-semibold text-xs">{{ $h->new_values['grad_year'] ?? '—' }}</td>
                        <td class="px-4 py-3 text-center font-bold text-teal-600 dark:text-teal-400">{{ $h->new_values['count'] ?? '—' }}</td>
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
function graduationManager() {
    return {
        classId:      '',
        yearId:       '{{ $activeYear?->id ?? '' }}',

        academicYears: @json($academicYearsJs),

        students: [],
        libraryOwing: [],
        loaded:   false,
        loading:  false,

        previewUrl: '{{ route('admin.academic.graduation.preview') }}',
        csrf:       '{{ csrf_token() }}',

        get classLabel() {
            const opt = document.querySelector(`[data-class-id="${this.classId}"]`);
            return opt ? opt.dataset.className : '';
        },
        get yearLabel() {
            const y = this.academicYears.find(a => a.id === String(this.yearId));
            return y ? y.name : '';
        },

        resetPreview() {
            this.students = [];
            this.libraryOwing = [];
            this.loaded   = false;
        },

        async loadPreview() {
            if (!this.classId) return;
            this.loading = true;
            this.loaded  = false;
            try {
                const res = await fetch(this.previewUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': this.csrf,
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({
                        from_class_id: this.classId,
                        from_year_id:  this.yearId || null,
                    }),
                });
                const data    = await res.json();
                this.students = data.students || [];
                this.libraryOwing = data.library_owing || [];
                this.loaded   = true;
            } catch (e) {
                this.students = [];
                this.loaded   = true;
            } finally {
                this.loading = false;
            }
        },

        confirmAndSubmit() {
            if (!this.classId) return;

            const className   = this.classLabel || 'selected class';
            const yearName    = this.yearLabel   || 'all years';
            const countHtml   = this.loaded && this.students.length > 0
                ? `<strong>${this.students.length} student(s)</strong>`
                : `the matching students`;
            const alumniNote  = `<br><small class="text-gray-500">They will become alumni and be invited to the alumni portal.</small>`;

            _showModal({
                title: 'Confirm Graduation',
                html:
                    `This will permanently graduate ${countHtml} from ` +
                    `<strong>${className}</strong> (cohort: ${yearName}).<br><br>` +
                    `<small class="text-red-500 font-semibold">Students will be deactivated and removed from class rolls. This cannot be undone.</small>` +
                    alumniNote,
                confirmText: 'Yes, graduate',
                danger: true,
            }).then(ok => {
                if (ok) document.getElementById('graduationForm').submit();
            });
        },
    };
}
</script>
@endpush

@endsection
