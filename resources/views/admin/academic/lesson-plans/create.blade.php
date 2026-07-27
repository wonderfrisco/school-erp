@extends('layouts.app')
@php $editing = isset($plan); @endphp
@section('page_title', $editing ? 'Edit Lesson Plan' : 'New Lesson Plan')

@section('breadcrumb')
    <a href="{{ route('admin.academic.years') }}" class="hover:text-emerald-600">Academic</a>
    <span class="mx-2 text-gray-400">/</span>
    <a href="{{ route('admin.academic.lesson-plans.index') }}" class="hover:text-emerald-600">Lesson Plans</a>
    <span class="mx-2 text-gray-400">/</span>
    <span class="text-gray-700 dark:text-gray-300">{{ $editing ? 'Edit' : 'New' }}</span>
@endsection

@section('content')
<div class="max-w-3xl space-y-6"
     x-data="lessonPlanForm('{{ csrf_token() }}', '{{ route('admin.academic.lesson-plans.scheme-weeks') }}')">

@if($errors->any())
<div class="rounded-xl bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 px-4 py-3 text-sm text-red-700 dark:text-red-400">
    @foreach($errors->all() as $e)<p>• {{ $e }}</p>@endforeach
</div>
@endif

@if($editing && $plan->isReturned())
<div class="rounded-xl bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800 px-4 py-3 text-sm text-amber-800 dark:text-amber-300">
    <p class="font-semibold mb-1">Returned for revision</p>
    <p>{{ $plan->review_comment }}</p>
</div>
@endif

<div>
    <h1 class="text-2xl font-bold tracking-tight text-gray-900 dark:text-white">
        {{ $editing ? 'Edit Lesson Plan' : 'New Lesson Plan' }}
    </h1>
</div>

<form method="POST"
      action="{{ $editing ? route('admin.academic.lesson-plans.update', $plan) : route('admin.academic.lesson-plans.store') }}"
      class="space-y-5">
@csrf
@if($editing) @method('PUT') @endif

{{-- Context --}}
<div class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-200 dark:border-slate-700/60 p-6 space-y-4">
    <p class="text-xs font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wide">Context</p>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div>
            <label class="block text-xs font-semibold text-gray-600 dark:text-slate-400 uppercase tracking-wide mb-1.5">Subject *</label>
            <select name="subject_id" required x-model="subjectId" @change="onContextChange()"
                    class="w-full text-sm border border-gray-200 dark:border-slate-600 rounded-xl px-3 py-2.5 bg-white dark:bg-slate-800 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-emerald-500"
                    {{ $editing ? 'disabled' : '' }}>
                <option value="">Select…</option>
                @foreach($subjects as $s)
                <option value="{{ $s->id }}" {{ (old('subject_id', $editing ? $plan->subject_id : '') == $s->id) ? 'selected' : '' }}>
                    {{ $s->name }}
                </option>
                @endforeach
            </select>
            @if($editing) <input type="hidden" name="subject_id" value="{{ $plan->subject_id }}"> @endif
        </div>
        <div>
            <label class="block text-xs font-semibold text-gray-600 dark:text-slate-400 uppercase tracking-wide mb-1.5">Class *</label>
            <select name="class_id" required x-model="classId" @change="onContextChange()"
                    class="w-full text-sm border border-gray-200 dark:border-slate-600 rounded-xl px-3 py-2.5 bg-white dark:bg-slate-800 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-emerald-500"
                    {{ $editing ? 'disabled' : '' }}>
                <option value="">Select…</option>
                @foreach($classes as $c)
                <option value="{{ $c->id }}" {{ (old('class_id', $editing ? $plan->class_id : '') == $c->id) ? 'selected' : '' }}>
                    {{ $c->name }}
                </option>
                @endforeach
            </select>
            @if($editing) <input type="hidden" name="class_id" value="{{ $plan->class_id }}"> @endif
        </div>
        <div>
            <label class="block text-xs font-semibold text-gray-600 dark:text-slate-400 uppercase tracking-wide mb-1.5">Term *</label>
            <select name="term_id" required x-model="termId" @change="onContextChange()"
                    class="w-full text-sm border border-gray-200 dark:border-slate-600 rounded-xl px-3 py-2.5 bg-white dark:bg-slate-800 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-emerald-500"
                    {{ $editing ? 'disabled' : '' }}>
                <option value="">Select…</option>
                @foreach($terms as $t)
                <option value="{{ $t->id }}" {{ (old('term_id', $editing ? $plan->term_id : ($activeTerm?->id ?? '')) == $t->id) ? 'selected' : '' }}>
                    {{ $t->name }} — {{ $t->academicYear?->name }}
                </option>
                @endforeach
            </select>
            @if($editing) <input type="hidden" name="term_id" value="{{ $plan->term_id }}"> @endif
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
            <label class="block text-xs font-semibold text-gray-600 dark:text-slate-400 uppercase tracking-wide mb-1.5">Week Number *</label>
            <input type="number" name="week_number" required min="1" max="20"
                   value="{{ old('week_number', $editing ? $plan->week_number : '') }}"
                   x-model.number="weekNumber" @change="onWeekChange()"
                   class="w-full text-sm border border-gray-200 dark:border-slate-600 rounded-xl px-3 py-2.5 bg-white dark:bg-slate-800 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-emerald-500">
        </div>
        <div>
            <label class="block text-xs font-semibold text-gray-600 dark:text-slate-400 uppercase tracking-wide mb-1.5">Week Start Date *</label>
            <input type="date" name="week_start_date" required
                   value="{{ old('week_start_date', $editing ? $plan->week_start_date?->toDateString() : '') }}"
                   class="w-full text-sm border border-gray-200 dark:border-slate-600 rounded-xl px-3 py-2.5 bg-white dark:bg-slate-800 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-emerald-500">
        </div>
    </div>

    {{-- Scheme week picker --}}
    <div x-show="schemeWeeks.length > 0" x-transition>
        <label class="block text-xs font-semibold text-gray-600 dark:text-slate-400 uppercase tracking-wide mb-1.5">
            Link to Scheme of Work Week
            <span class="text-[10px] text-gray-400 dark:text-slate-500 font-normal normal-case ml-1">(auto-fills topic)</span>
        </label>
        <select name="scheme_week_id" x-model="schemeWeekId" @change="onSchemeWeekChange()"
                class="w-full text-sm border border-gray-200 dark:border-slate-600 rounded-xl px-3 py-2.5 bg-white dark:bg-slate-800 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-emerald-500">
            <option value="">None</option>
            <template x-for="sw in schemeWeeks" :key="sw.id">
                <option :value="sw.id" :selected="sw.id == {{ old('scheme_week_id', $editing ? ($plan->scheme_week_id ?? 0) : 0) }}"
                        x-text="'Week ' + sw.week + ': ' + sw.topic"></option>
            </template>
        </select>
    </div>
</div>

{{-- Plan content --}}
<div class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-200 dark:border-slate-700/60 p-6 space-y-4">
    <p class="text-xs font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wide">Plan Content</p>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
            <label class="block text-xs font-semibold text-gray-600 dark:text-slate-400 uppercase tracking-wide mb-1.5">Title *</label>
            <input type="text" name="title" required maxlength="300"
                   value="{{ old('title', $editing ? $plan->title : '') }}"
                   placeholder="e.g. Introduction to Quadratic Equations"
                   class="w-full text-sm border border-gray-200 dark:border-slate-600 rounded-xl px-3 py-2.5 bg-white dark:bg-slate-800 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-emerald-500">
        </div>
        <div>
            <label class="block text-xs font-semibold text-gray-600 dark:text-slate-400 uppercase tracking-wide mb-1.5">Topic *</label>
            <input type="text" name="topic" required maxlength="300" x-ref="topicInput"
                   value="{{ old('topic', $editing ? $plan->topic : '') }}"
                   class="w-full text-sm border border-gray-200 dark:border-slate-600 rounded-xl px-3 py-2.5 bg-white dark:bg-slate-800 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-emerald-500">
        </div>
    </div>

    @foreach([
        ['objectives',          'Learning Objectives',    "What students will be able to do by end of lesson"],
        ['introduction',        'Introduction / Set Induction', "How you will engage students at the start"],
        ['development',         'Lesson Development',    "Step-by-step teaching and learning activities"],
        ['conclusion',          'Conclusion / Wrap-up',  "How you will close the lesson"],
        ['assessment_methods',  'Assessment Methods',    "How you will assess learning"],
        ['resources_materials', 'Resources & Materials', "Textbooks, charts, equipment needed"],
        ['remarks',             'Remarks',               "Any additional notes"],
    ] as [$field, $label, $placeholder])
    <div>
        <label class="block text-xs font-semibold text-gray-600 dark:text-slate-400 uppercase tracking-wide mb-1.5">{{ $label }}</label>
        <textarea name="{{ $field }}" rows="{{ $field === 'development' ? 5 : 3 }}" maxlength="{{ $field === 'development' ? 5000 : 3000 }}"
                  placeholder="{{ $placeholder }}"
                  class="w-full text-sm border border-gray-200 dark:border-slate-600 rounded-xl px-3 py-2.5 bg-white dark:bg-slate-800 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-emerald-500 resize-none">{{ old($field, $editing ? $plan->$field : '') }}</textarea>
    </div>
    @endforeach
</div>

{{-- Actions --}}
<div class="flex flex-wrap items-center gap-3">
    <button type="submit" name="action" value="submit"
            class="bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold px-6 py-2.5 rounded-xl transition-colors">
        Submit for Review
    </button>
    <button type="submit" name="action" value="draft"
            class="bg-white dark:bg-slate-800 hover:bg-gray-50 dark:hover:bg-slate-700 text-gray-700 dark:text-slate-300 border border-gray-200 dark:border-slate-600 text-sm font-semibold px-6 py-2.5 rounded-xl transition-colors">
        Save as Draft
    </button>
    <a href="{{ route('admin.academic.lesson-plans.index') }}"
       class="text-sm text-gray-400 dark:text-slate-500 hover:text-gray-600 dark:hover:text-slate-300">
        Cancel
    </a>
</div>

</form>
</div>

@push('scripts')
<script>
function lessonPlanForm(csrf, schemeWeeksUrl) {
    return {
        subjectId:    '{{ old('subject_id', $editing ? $plan->subject_id : '') }}',
        classId:      '{{ old('class_id', $editing ? $plan->class_id : '') }}',
        termId:       '{{ old('term_id', $editing ? $plan->term_id : ($activeTerm?->id ?? '')) }}',
        weekNumber:   {{ old('week_number', $editing ? $plan->week_number : 0) }},
        schemeWeekId: '{{ old('scheme_week_id', $editing ? ($plan->scheme_week_id ?? '') : '') }}',
        schemeWeeks:  [],

        async init() {
            if (this.subjectId && this.classId && this.termId) {
                await this.fetchSchemeWeeks();
            }
        },

        onContextChange() { this.fetchSchemeWeeks(); },
        onWeekChange()    { this.autoSelectSchemeWeek(); },

        async fetchSchemeWeeks() {
            if (!this.subjectId || !this.classId || !this.termId) { this.schemeWeeks = []; return; }
            const res = await fetch(schemeWeeksUrl + '?' + new URLSearchParams({
                subject_id: this.subjectId, class_id: this.classId, term_id: this.termId,
            }), { headers: { Accept: 'application/json' } });
            const data = await res.json();
            this.schemeWeeks = data.weeks ?? [];
            this.autoSelectSchemeWeek();
        },

        autoSelectSchemeWeek() {
            if (!this.weekNumber || !this.schemeWeeks.length) return;
            const match = this.schemeWeeks.find(w => w.week === this.weekNumber);
            if (match) {
                this.schemeWeekId = match.id;
                this.onSchemeWeekChange();
            }
        },

        onSchemeWeekChange() {
            const sw = this.schemeWeeks.find(w => w.id == this.schemeWeekId);
            if (sw && this.$refs.topicInput) {
                this.$refs.topicInput.value = sw.topic;
            }
        },
    };
}
</script>
@endpush
@endsection
