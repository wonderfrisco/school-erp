{{--
    Coordinated Subjects section — visible only when subject_coordinator role is selected.
    No class picker needed — coordination is subject-wide across all classes.

    Expects parent Alpine component to expose: selectedRoles, coordSubjectIds[]
    Blade vars: $subjects, $activeYear, $_existingCoordSubjects (collection of subject IDs)
--}}
@php
    $_currentRoles = old('roles', isset($staff) ? ($staff->user?->roles->pluck('name')->toArray() ?? []) : []);
    $_showCoord    = in_array('subject_coordinator', $_currentRoles);
@endphp
<div id="section-coord-subjects"
     x-show="selectedRoles.includes('subject_coordinator') && employmentType === 'teaching'"
     @if(!$_showCoord) style="display:none" @endif
     class="bg-white dark:bg-slate-800 rounded-2xl border border-teal-200/70 dark:border-teal-500/20 shadow-sm overflow-hidden">

    {{-- Header --}}
    <div class="flex items-center justify-between gap-3 px-6 py-4 border-b border-teal-100 dark:border-teal-500/10 bg-gradient-to-r from-teal-50/60 to-transparent dark:from-teal-500/5 dark:to-transparent">
        <div class="flex items-center gap-3">
            <div class="w-9 h-9 rounded-xl bg-teal-100 dark:bg-teal-500/20 flex items-center justify-center flex-shrink-0">
                <svg class="w-5 h-5 text-teal-600 dark:text-teal-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/>
                </svg>
            </div>
            <div>
                <h2 class="text-sm font-bold text-gray-900 dark:text-white">Coordinated Subjects</h2>
                <p class="text-[11px] text-gray-400 dark:text-gray-500">
                    Subjects this coordinator oversees across <strong>all classes &amp; levels</strong>
                    @if($activeYear) — {{ $activeYear->name }}@endif
                </p>
            </div>
        </div>
        <span class="text-[11px] font-semibold px-2.5 py-0.5 rounded-full bg-teal-100 text-teal-700 dark:bg-teal-500/20 dark:text-teal-400"
              x-text="coordSubjectIds.length + (coordSubjectIds.length === 1 ? ' subject' : ' subjects')"></span>
    </div>

    <div class="p-6 space-y-4">

        @if(!$activeYear)
        <div class="flex items-start gap-3 rounded-xl bg-amber-50 dark:bg-amber-500/10 border border-amber-200 dark:border-amber-500/20 px-4 py-3">
            <svg class="w-4 h-4 text-amber-500 flex-shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <p class="text-sm text-amber-700 dark:text-amber-400">No active academic year is set. Coordinated subjects can be assigned once an active year is configured.</p>
        </div>
        @else

        {{-- Context note --}}
        <div class="flex items-start gap-2.5 rounded-xl bg-teal-50 dark:bg-teal-500/10 border border-teal-200 dark:border-teal-500/20 px-4 py-3">
            <svg class="w-4 h-4 text-teal-600 dark:text-teal-400 flex-shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <p class="text-xs text-teal-700 dark:text-teal-400 leading-relaxed">
                These subjects define what the coordinator can <strong>view results for across all classes and levels</strong>.
                Their grade <strong>entry</strong> is still restricted to the class+subject pairs in the Teaching Assignments section below.
            </p>
        </div>

        {{-- Subject checkboxes — max-height so it doesn't expand the page unboundedly --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2 max-h-64 overflow-y-auto pr-1">
            @foreach($subjects->sortBy('name') as $subj)
            @php $checked = in_array($subj->id, old('coord_subjects', ($existingCoordSubjects ?? collect())->toArray())); @endphp
            <label class="relative cursor-pointer">
                <input type="checkbox"
                       name="coord_subjects[]"
                       value="{{ $subj->id }}"
                       {{ $checked ? 'checked' : '' }}
                       x-model="coordSubjectIds"
                       :value="{{ $subj->id }}"
                       class="sr-only peer">
                <div class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl border text-sm transition-colors
                            border-gray-200 dark:border-white/10
                            peer-checked:border-teal-400 peer-checked:bg-teal-50 dark:peer-checked:border-teal-500 dark:peer-checked:bg-teal-500/10
                            hover:border-gray-300 dark:hover:border-white/20">
                    <div class="w-4 h-4 rounded border-2 flex items-center justify-center flex-shrink-0 transition-colors
                                border-gray-300 dark:border-gray-600
                                peer-checked:border-teal-500 peer-checked:bg-teal-500"
                         :class="coordSubjectIds.includes({{ $subj->id }}) ? 'border-teal-500 bg-teal-500' : 'border-gray-300 dark:border-gray-600'">
                        <svg x-show="coordSubjectIds.includes({{ $subj->id }})" class="w-3 h-3 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                        </svg>
                    </div>
                    <span class="font-medium text-gray-800 dark:text-gray-200 truncate">{{ $subj->name }}</span>
                    @if($subj->code)
                    <span class="ml-auto text-[10px] font-mono text-gray-400 flex-shrink-0">{{ $subj->code }}</span>
                    @endif
                </div>
            </label>
            @endforeach
        </div>

        {{-- Quick select all / none --}}
        <div class="flex items-center gap-3 pt-1">
            <button type="button"
                    @click="coordSubjectIds = allSubjects.map(s => s.id)"
                    class="text-xs text-teal-600 dark:text-teal-400 hover:underline font-medium">
                Select all
            </button>
            <span class="text-gray-300 dark:text-gray-600">·</span>
            <button type="button"
                    @click="coordSubjectIds = []"
                    class="text-xs text-gray-400 hover:text-gray-600 dark:hover:text-gray-300 hover:underline">
                Clear
            </button>
        </div>

        @endif
    </div>
</div>
