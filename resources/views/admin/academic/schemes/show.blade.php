@extends('layouts.app')
@section('page_title', $scheme->title)

@section('breadcrumb')
    <a href="{{ route('admin.academic.years') }}" class="hover:text-emerald-600">Academic</a>
    <span class="mx-2 text-gray-400">/</span>
    <a href="{{ route('admin.academic.schemes.index') }}" class="hover:text-emerald-600">Schemes of Work</a>
    <span class="mx-2 text-gray-400">/</span>
    <span class="text-gray-700 dark:text-gray-300">{{ $scheme->subject?->name }}</span>
@endsection

@section('content')
@php $badge = $scheme->statusBadge(); @endphp
<div class="space-y-6"
     x-data="schemeEditor('{{ csrf_token() }}', '{{ route('admin.academic.schemes.weeks.store', $scheme) }}', '{{ route('admin.academic.schemes.weeks.update', ':id') }}', '{{ route('admin.academic.schemes.weeks.destroy', ':id') }}')">

@if(session('success'))
<div class="rounded-xl bg-emerald-50 dark:bg-emerald-900/20 border border-emerald-200 dark:border-emerald-800 px-4 py-3 text-sm text-emerald-700 dark:text-emerald-400">
    {{ session('success') }}
</div>
@endif

{{-- Header --}}
<div class="flex flex-col sm:flex-row sm:items-start justify-between gap-4">
    <div>
        <div class="flex items-center gap-3 mb-1">
            <h1 class="text-2xl font-bold tracking-tight text-gray-900 dark:text-white">{{ $scheme->title }}</h1>
            <span class="text-[11px] font-semibold px-2.5 py-1 rounded-full {{ $badge['bg'] }} {{ $badge['color'] }}">
                {{ $badge['label'] }}
            </span>
        </div>
        <p class="text-sm text-gray-500 dark:text-gray-400">
            {{ $scheme->subject?->name }} &middot; {{ $scheme->class_?->name }} &middot;
            {{ $scheme->term?->name }}, {{ $scheme->term?->academicYear?->name }}
        </p>
        @if($scheme->description)
        <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">{{ $scheme->description }}</p>
        @endif
    </div>
    <div class="flex items-center gap-2 flex-shrink-0">
        <form method="POST" action="{{ route('admin.academic.schemes.publish', $scheme) }}">
            @csrf @method('PATCH')
            <button type="submit"
                    class="text-sm font-semibold px-4 py-2 rounded-xl border transition-colors
                        {{ $scheme->isPublished()
                            ? 'border-gray-200 dark:border-slate-600 text-gray-600 dark:text-slate-300 hover:bg-gray-50 dark:hover:bg-slate-800'
                            : 'border-emerald-500 text-emerald-600 dark:text-emerald-400 hover:bg-emerald-50 dark:hover:bg-emerald-900/20' }}">
                {{ $scheme->isPublished() ? 'Unpublish' : 'Publish' }}
            </button>
        </form>
        <form method="POST" action="{{ route('admin.academic.schemes.destroy', $scheme) }}"
              onsubmit="return confirm('Delete this scheme and all its weeks?')">
            @csrf @method('DELETE')
            <button type="submit" class="text-sm font-semibold px-4 py-2 rounded-xl border border-red-200 dark:border-red-800 text-red-600 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-900/20 transition-colors">
                Delete
            </button>
        </form>
    </div>
</div>

{{-- Weekly schedule --}}
<div class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-200 dark:border-slate-700/60 overflow-hidden">
    <div class="px-5 py-4 border-b border-gray-100 dark:border-slate-700/60 flex items-center justify-between">
        <div>
            <p class="text-sm font-bold text-gray-900 dark:text-white">Weekly Schedule</p>
            <p class="text-xs text-gray-400 dark:text-slate-500 mt-0.5">
                <span x-text="weeks.length"></span> of 20 weeks defined
            </p>
        </div>
        <button type="button" @click="openAddWeek()"
                class="inline-flex items-center gap-1.5 text-sm font-semibold text-emerald-600 dark:text-emerald-400 hover:text-emerald-700 dark:hover:text-emerald-300">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
            Add Week
        </button>
    </div>

    {{-- Seed from DB --}}
    <script>
    const seedWeeks = @json($scheme->weeks->map(fn($w) => [
        'id'                  => $w->id,
        'week_number'         => $w->week_number,
        'topic'               => $w->topic,
        'subtopics'           => $w->subtopics ?? '',
        'learning_objectives' => $w->learning_objectives ?? '',
        'resources'           => $w->resources ?? '',
        'notes'               => $w->notes ?? '',
    ]));
    </script>

    {{-- Weeks table --}}
    <div class="divide-y divide-gray-50 dark:divide-slate-700/40">
        <template x-for="(week, idx) in weeks" :key="week.id ?? ('new-'+idx)">
            <div class="px-5 py-4" x-data="{ expanded: false }">
                <div class="flex items-center gap-4">
                    {{-- Week badge --}}
                    <div class="w-10 h-10 rounded-xl bg-emerald-50 dark:bg-emerald-900/30 flex items-center justify-center flex-shrink-0">
                        <span class="text-xs font-bold text-emerald-700 dark:text-emerald-400" x-text="'W'+week.week_number"></span>
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="text-sm font-semibold text-gray-900 dark:text-white truncate" x-text="week.topic || '(no topic)'"></p>
                        <p class="text-xs text-gray-400 dark:text-slate-500 mt-0.5 truncate" x-text="week.subtopics || '—'"></p>
                    </div>
                    <div class="flex items-center gap-2 flex-shrink-0">
                        <button type="button" @click="expanded = !expanded"
                                class="text-xs text-emerald-600 dark:text-emerald-400 hover:underline font-medium"
                                x-text="expanded ? 'Collapse' : 'Edit'"></button>
                        <button type="button" @click="deleteWeek(week, idx)"
                                class="text-xs text-red-500 dark:text-red-400 hover:underline">Delete</button>
                    </div>
                </div>

                {{-- Expanded edit form --}}
                <div x-show="expanded" x-transition class="mt-4 grid grid-cols-1 gap-3">
                    <div>
                        <label class="text-[10px] font-semibold text-gray-500 dark:text-slate-400 uppercase">Topic *</label>
                        <input type="text" x-model="week.topic" maxlength="300"
                               class="mt-1 w-full text-sm border border-gray-200 dark:border-slate-600 rounded-xl px-3 py-2 bg-white dark:bg-slate-800 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-emerald-500">
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="text-[10px] font-semibold text-gray-500 dark:text-slate-400 uppercase">Subtopics</label>
                            <textarea x-model="week.subtopics" rows="2" maxlength="2000"
                                      class="mt-1 w-full text-sm border border-gray-200 dark:border-slate-600 rounded-xl px-3 py-2 bg-white dark:bg-slate-800 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-emerald-500 resize-none"></textarea>
                        </div>
                        <div>
                            <label class="text-[10px] font-semibold text-gray-500 dark:text-slate-400 uppercase">Learning Objectives</label>
                            <textarea x-model="week.learning_objectives" rows="2" maxlength="2000"
                                      class="mt-1 w-full text-sm border border-gray-200 dark:border-slate-600 rounded-xl px-3 py-2 bg-white dark:bg-slate-800 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-emerald-500 resize-none"></textarea>
                        </div>
                        <div>
                            <label class="text-[10px] font-semibold text-gray-500 dark:text-slate-400 uppercase">Resources</label>
                            <textarea x-model="week.resources" rows="2" maxlength="1000"
                                      class="mt-1 w-full text-sm border border-gray-200 dark:border-slate-600 rounded-xl px-3 py-2 bg-white dark:bg-slate-800 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-emerald-500 resize-none"></textarea>
                        </div>
                        <div>
                            <label class="text-[10px] font-semibold text-gray-500 dark:text-slate-400 uppercase">Notes</label>
                            <textarea x-model="week.notes" rows="2" maxlength="1000"
                                      class="mt-1 w-full text-sm border border-gray-200 dark:border-slate-600 rounded-xl px-3 py-2 bg-white dark:bg-slate-800 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-emerald-500 resize-none"></textarea>
                        </div>
                    </div>
                    <div class="flex items-center gap-3 mt-1">
                        <button type="button" @click="saveWeek(week, idx); expanded = false"
                                :disabled="saving"
                                class="bg-emerald-600 hover:bg-emerald-700 disabled:opacity-50 text-white text-xs font-semibold px-4 py-2 rounded-xl transition-colors">
                            Save Week
                        </button>
                        <button type="button" @click="expanded = false"
                                class="text-xs text-gray-400 dark:text-slate-500 hover:text-gray-600 dark:hover:text-slate-300">Cancel</button>
                        <span x-show="saving" class="text-xs text-gray-400 dark:text-slate-500 animate-pulse">Saving…</span>
                    </div>
                </div>
            </div>
        </template>

        <template x-if="weeks.length === 0">
            <div class="px-5 py-16 text-center text-sm text-gray-400 dark:text-slate-500">
                No weeks defined yet. Click <strong>Add Week</strong> to start building the scheme.
            </div>
        </template>
    </div>
</div>

{{-- Add week modal --}}
<div x-show="addModal" x-cloak
     class="fixed inset-0 bg-black/40 z-50 flex items-center justify-center p-4"
     @click.self="addModal = false">
    <div class="bg-white dark:bg-slate-900 rounded-2xl p-6 w-full max-w-lg shadow-xl space-y-4">
        <p class="text-sm font-bold text-gray-900 dark:text-white">Add Week</p>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
                <label class="text-[10px] font-semibold text-gray-500 dark:text-slate-400 uppercase">Week Number *</label>
                <input type="number" x-model.number="newWeek.week_number" min="1" max="20"
                       class="mt-1 w-full text-sm border border-gray-200 dark:border-slate-600 rounded-xl px-3 py-2 bg-white dark:bg-slate-800 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-emerald-500">
            </div>
            <div>
                <label class="text-[10px] font-semibold text-gray-500 dark:text-slate-400 uppercase">Topic *</label>
                <input type="text" x-model="newWeek.topic" maxlength="300"
                       class="mt-1 w-full text-sm border border-gray-200 dark:border-slate-600 rounded-xl px-3 py-2 bg-white dark:bg-slate-800 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-emerald-500">
            </div>
        </div>
        <div>
            <label class="text-[10px] font-semibold text-gray-500 dark:text-slate-400 uppercase">Subtopics</label>
            <textarea x-model="newWeek.subtopics" rows="2" maxlength="2000"
                      class="mt-1 w-full text-sm border border-gray-200 dark:border-slate-600 rounded-xl px-3 py-2 bg-white dark:bg-slate-800 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-emerald-500 resize-none"></textarea>
        </div>
        <div>
            <label class="text-[10px] font-semibold text-gray-500 dark:text-slate-400 uppercase">Learning Objectives</label>
            <textarea x-model="newWeek.learning_objectives" rows="2" maxlength="2000"
                      class="mt-1 w-full text-sm border border-gray-200 dark:border-slate-600 rounded-xl px-3 py-2 bg-white dark:bg-slate-800 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-emerald-500 resize-none"></textarea>
        </div>
        <div class="grid grid-cols-2 gap-3">
            <div>
                <label class="text-[10px] font-semibold text-gray-500 dark:text-slate-400 uppercase">Resources</label>
                <textarea x-model="newWeek.resources" rows="2"
                          class="mt-1 w-full text-sm border border-gray-200 dark:border-slate-600 rounded-xl px-3 py-2 bg-white dark:bg-slate-800 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-emerald-500 resize-none"></textarea>
            </div>
            <div>
                <label class="text-[10px] font-semibold text-gray-500 dark:text-slate-400 uppercase">Notes</label>
                <textarea x-model="newWeek.notes" rows="2"
                          class="mt-1 w-full text-sm border border-gray-200 dark:border-slate-600 rounded-xl px-3 py-2 bg-white dark:bg-slate-800 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-emerald-500 resize-none"></textarea>
            </div>
        </div>
        <div class="flex gap-3">
            <button type="button" @click="createWeek()" :disabled="!newWeek.week_number || !newWeek.topic || saving"
                    class="bg-emerald-600 hover:bg-emerald-700 disabled:opacity-50 text-white text-sm font-semibold px-5 py-2.5 rounded-xl transition-colors">
                Add Week
            </button>
            <button type="button" @click="addModal = false"
                    class="text-sm text-gray-500 dark:text-slate-400 hover:text-gray-700 dark:hover:text-slate-200">Cancel</button>
        </div>
    </div>
</div>

</div>

@push('scripts')
<script>
function schemeEditor(csrf, storeUrl, updateUrlTemplate, destroyUrlTemplate) {
    return {
        weeks:   [...seedWeeks],
        saving:  false,
        addModal: false,
        newWeek: { week_number: null, topic: '', subtopics: '', learning_objectives: '', resources: '', notes: '' },

        openAddWeek() {
            const used = this.weeks.map(w => w.week_number);
            let next = 1;
            while (used.includes(next) && next <= 20) next++;
            this.newWeek = { week_number: next <= 20 ? next : null, topic: '', subtopics: '', learning_objectives: '', resources: '', notes: '' };
            this.addModal = true;
        },

        async createWeek() {
            this.saving = true;
            try {
                const res = await fetch(storeUrl, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, Accept: 'application/json' },
                    body: JSON.stringify(this.newWeek),
                });
                const data = await res.json();
                const idx = this.weeks.findIndex(w => w.week_number === data.week.week_number);
                if (idx >= 0) {
                    this.weeks[idx] = data.week;
                } else {
                    this.weeks.push(data.week);
                    this.weeks.sort((a, b) => a.week_number - b.week_number);
                }
                this.addModal = false;
            } finally {
                this.saving = false;
            }
        },

        async saveWeek(week, idx) {
            if (!week.id) return;
            this.saving = true;
            try {
                const url = updateUrlTemplate.replace(':id', week.id);
                const res = await fetch(url, {
                    method: 'PUT',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, Accept: 'application/json' },
                    body: JSON.stringify({ topic: week.topic, subtopics: week.subtopics, learning_objectives: week.learning_objectives, resources: week.resources, notes: week.notes }),
                });
                const data = await res.json();
                this.weeks[idx] = { ...this.weeks[idx], ...data.week };
            } finally {
                this.saving = false;
            }
        },

        async deleteWeek(week, idx) {
            if (!confirm(`Delete Week ${week.week_number}?`)) return;
            if (!week.id) { this.weeks.splice(idx, 1); return; }
            const url = destroyUrlTemplate.replace(':id', week.id);
            await fetch(url, { method: 'DELETE', headers: { 'X-CSRF-TOKEN': csrf, Accept: 'application/json' } });
            this.weeks.splice(idx, 1);
        },
    };
}
</script>
@endpush
@endsection
