{{--
    Teaching Assignments section — shared between create and edit forms.
    Expects parent Alpine component to expose:
        employmentType, assignments, allSubjects, allClasses,
        newSubjectId, newClassId, addAssignment(), subjectName(), className()
    Blade vars: $activeYear, $subjects, $classes (with classSubjects loaded)
--}}
@php
// Build bidirectional maps: subject_id → [class_ids] and class_id → [subject_ids]
$_subjectToClasses = [];
$_classToSubjects  = [];
foreach ($classes as $cls) {
    foreach ($cls->classSubjects ?? [] as $cs) {
        $sid = (int) $cs->subject_id;
        $cid = (int) $cls->id;
        $_subjectToClasses[$sid][] = $cid;
        $_classToSubjects[$cid][]  = $sid;
    }
}
@endphp

@if($activeYear)
<script>
const _subjectToClasses = @json($_subjectToClasses);
const _classToSubjects  = @json($_classToSubjects);
</script>
@endif

@php $__isTeaching = (old('employment_type', $_employmentType ?? 'teaching') === 'teaching'); @endphp
<div id="section-assignments"
     x-show="employmentType === 'teaching'"
     @if(!$__isTeaching) style="display:none" @endif
     class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-200/70 dark:border-white/8 shadow-sm overflow-hidden">

    {{-- Section header --}}
    <div class="flex items-center justify-between gap-3 px-6 py-4 border-b border-gray-100 dark:border-white/5 bg-gradient-to-r from-orange-50/60 to-transparent dark:from-orange-500/5 dark:to-transparent">
        <div class="flex items-center gap-3">
            <div class="w-9 h-9 rounded-xl bg-orange-100 dark:bg-orange-500/20 flex items-center justify-center flex-shrink-0">
                <svg class="w-5 h-5 text-orange-600 dark:text-orange-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.331.477-4.5 1.253"/>
                </svg>
            </div>
            <div>
                <h2 class="text-sm font-bold text-gray-900 dark:text-white">Teaching Assignments</h2>
                <p class="text-[11px] text-gray-400 dark:text-gray-500">
                    @if($activeYear) {{ $activeYear->name }} — @endif subject &amp; class pairings
                </p>
            </div>
        </div>
        <span class="text-[11px] font-semibold px-2.5 py-0.5 rounded-full bg-orange-100 text-orange-700 dark:bg-orange-500/20 dark:text-orange-400"
              x-text="assignments.length + (assignments.length === 1 ? ' assignment' : ' assignments')"></span>
    </div>

    <div class="p-6 space-y-4">
        @if(!$activeYear)
        <div class="flex items-start gap-3 rounded-xl bg-amber-50 dark:bg-amber-500/10 border border-amber-200 dark:border-amber-500/20 px-4 py-3">
            <svg class="w-4 h-4 text-amber-500 flex-shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <p class="text-sm text-amber-700 dark:text-amber-400">No active academic year is set. Teaching assignments can be managed once an active year is configured.</p>
        </div>
        @else

        {{-- Add row --}}
        <div class="flex flex-col sm:flex-row gap-2 items-end">

            {{-- Subject select — filtered by selected class --}}
            <div class="flex-1">
                <label class="form-label text-[11px]">
                    Subject
                    <span x-show="newClassId" x-cloak
                          class="ml-1 text-orange-500 font-normal normal-case tracking-normal">filtered by class</span>
                </label>
                <select x-model="newSubjectId"
                        @change="if (newClassId && !(_subjectToClasses[+newSubjectId] || []).includes(+newClassId)) newClassId = ''"
                        class="form-input w-full text-sm">
                    <option value="">— Pick subject —</option>
                    <template
                        x-for="s in (newClassId
                            ? allSubjects.filter(s => (_classToSubjects[+newClassId] || []).includes(s.id))
                            : allSubjects)"
                        :key="s.id">
                        <option :value="s.id" x-text="s.name"></option>
                    </template>
                </select>
            </div>

            {{-- Class select — filtered by selected subject --}}
            <div class="flex-1">
                <label class="form-label text-[11px]">
                    Class
                    <span x-show="newSubjectId" x-cloak
                          class="ml-1 text-orange-500 font-normal normal-case tracking-normal">filtered by subject</span>
                </label>
                <select x-model="newClassId"
                        @change="if (newSubjectId && !(_classToSubjects[+newClassId] || []).includes(+newSubjectId)) newSubjectId = ''"
                        class="form-input w-full text-sm">
                    <option value="">— Pick class —</option>
                    <template
                        x-for="c in (newSubjectId
                            ? allClasses.filter(c => (_subjectToClasses[+newSubjectId] || []).includes(c.id))
                            : allClasses)"
                        :key="c.id">
                        <option :value="c.id" x-text="c.name"></option>
                    </template>
                </select>
            </div>

            <button type="button"
                    @click="addAssignment()"
                    :disabled="!newSubjectId || !newClassId"
                    class="flex-shrink-0 inline-flex items-center gap-1.5 px-4 py-2.5 rounded-lg bg-orange-500 hover:bg-orange-600 disabled:opacity-40 disabled:cursor-not-allowed text-white text-sm font-medium transition-colors">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                Add
            </button>
        </div>

        {{-- Assignment list --}}
        <div x-show="assignments.length > 0" class="rounded-xl border border-gray-100 dark:border-white/8 overflow-hidden">
            <table class="w-full text-sm">
                <thead>
                    <tr class="bg-gray-50 dark:bg-white/[0.03]">
                        <th class="px-4 py-2.5 text-left text-[11px] font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider w-8">#</th>
                        <th class="px-4 py-2.5 text-left text-[11px] font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Subject</th>
                        <th class="px-4 py-2.5 text-left text-[11px] font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Class</th>
                        <th class="px-4 py-2.5 w-20"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50 dark:divide-white/[0.04]">
                    <template x-for="(a, i) in assignments" :key="i">
                        <tr class="hover:bg-gray-50/60 dark:hover:bg-white/[0.02] transition-colors">
                            <td class="px-4 py-2.5 text-xs text-gray-400" x-text="i + 1"></td>
                            <td class="px-4 py-2.5 font-medium text-gray-800 dark:text-gray-200" x-text="subjectName(a.subject_id)"></td>
                            <td class="px-4 py-2.5 text-gray-600 dark:text-gray-400" x-text="className(a.class_id)"></td>
                            <td class="px-4 py-2.5 text-right">
                                <button type="button" @click="assignments.splice(i, 1)"
                                        class="inline-flex items-center gap-1 text-[11px] text-red-500 hover:text-red-700 transition-colors">
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                    Remove
                                </button>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>

            {{-- Hidden inputs for form submission --}}
            <template x-for="(a, i) in assignments" :key="'input-' + i">
                <span>
                    <input type="hidden" :name="'assignments['+i+'][subject_id]'" :value="a.subject_id">
                    <input type="hidden" :name="'assignments['+i+'][class_id]'" :value="a.class_id">
                </span>
            </template>
        </div>

        <p x-show="assignments.length === 0" class="text-sm text-center text-gray-400 dark:text-gray-500 py-3">
            No assignments yet — pick a subject and class above.
        </p>

        @endif
    </div>
</div>
