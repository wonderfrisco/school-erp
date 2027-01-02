@extends('layouts.app')
@include('admin.settings._styles')
@section('page_title','Grading Settings')

@section('breadcrumb')
<a href="{{ route('admin.settings.index') }}" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200">Settings</a>
<span class="mx-2 text-gray-300">/</span>
<span class="text-gray-700 dark:text-gray-300">Grading</span>
@endsection

@section('content')
@include('admin.settings._nav')
<div x-data="gradingSettings()" class="settings-wrap space-y-5">

    {{-- ── Unsaved changes banner ── --}}
    <div x-show="isDirty" x-cloak x-transition
         class="flex items-center gap-3 px-4 py-2.5 rounded-xl bg-amber-50 dark:bg-amber-900/20
                border border-amber-200 dark:border-amber-800 text-sm text-amber-800 dark:text-amber-300">
        <svg class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>
        <span class="font-medium">You have unsaved changes.</span>
        <span class="text-amber-600 dark:text-amber-400">Save the active tab before switching away.</span>
    </div>

    {{-- ── Flash ── --}}
    @if(session('success'))
    <div x-data="{v:true}" x-show="v" x-init="setTimeout(()=>v=false,4000)"
         class="flex items-center gap-2.5 px-4 py-3 rounded-xl bg-emerald-50 dark:bg-emerald-900/20
                border border-emerald-200 dark:border-emerald-800 text-sm text-emerald-700 dark:text-emerald-400">
        <svg class="w-4 h-4 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
        {{ session('success') }}
    </div>
    @endif
    @if($errors->any())
    <div class="px-4 py-3 rounded-xl bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 text-sm text-red-700 dark:text-red-400">
        {{ $errors->first() }}
    </div>
    @endif

    {{-- ── Page header ── --}}
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Grading Settings</h1>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">Configure score weighting, grade scale, performance tiers, and document defaults.</p>
        </div>
        <div class="flex items-center gap-2 flex-wrap">
            {{-- Export --}}
            <button type="button" @click="exportSettings()"
                    class="btn-secondary text-xs flex items-center gap-1.5">
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                Export JSON
            </button>
            {{-- Import --}}
            <label class="btn-secondary text-xs flex items-center gap-1.5 cursor-pointer">
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l4-4m0 0l4 4m-4-4v12"/></svg>
                Import JSON
                <input type="file" accept=".json" class="sr-only" @change="importSettings($event)">
            </label>
            {{-- Reset --}}
            <button type="button" @click="showResetModal=true"
                    class="btn-secondary text-xs text-red-600 dark:text-red-400 flex items-center gap-1.5">
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                Reset to Defaults
            </button>
            <a href="{{ route('admin.settings.index') }}" class="btn-secondary text-xs">← Back</a>
        </div>
    </div>

    {{-- ── Tab bar ── --}}
    <div class="border-b border-gray-200 dark:border-white/10">
        <div class="flex gap-1 overflow-x-auto">
            @php
            $tabs = [
                'scoring' => ['Scoring',           $school->passMark()],
                'scale'   => ['Grade Scale',        count($school->gradeScale())],
                'tiers'   => ['Performance Tiers',  count($school->performanceTiers())],
                'remarks' => ['Remark Templates',   $ctTemplates->count() + $hmTemplates->count()],
            ];
            $activeTab = request('tab', session('grading_tab', 'scoring'));
            @endphp
            @foreach($tabs as $key => [$label, $count])
            <button type="button" @click="switchTab('{{ $key }}')"
                    :class="tab==='{{ $key }}'
                        ? 'border-b-2 border-primary-600 text-primary-600 dark:text-primary-400 dark:border-primary-400'
                        : 'border-b-2 border-transparent text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-200'"
                    class="flex items-center gap-1.5 px-4 pb-3 pt-1 text-sm font-semibold whitespace-nowrap transition-colors">
                {{ $label }}
                <span :class="tab==='{{ $key }}'
                        ? 'bg-primary-100 text-primary-700 dark:bg-primary-900/30 dark:text-primary-400'
                        : 'bg-gray-100 dark:bg-white/10 text-gray-500 dark:text-gray-400'"
                      class="text-[10px] font-bold px-1.5 py-0.5 rounded-full">{{ $count }}</span>
            </button>
            @endforeach
        </div>
    </div>

    {{-- ══════════════════════════════════════════════════════════════ --}}
    {{-- TAB: SCORING                                                   --}}
    {{-- ══════════════════════════════════════════════════════════════ --}}
    <div x-show="tab==='scoring'" x-cloak>
        <form method="POST" action="{{ route('admin.settings.grading.update') }}" @submit="isDirty=false">
            @csrf
            <input type="hidden" name="section" value="scoring">

            <div class="card space-y-6">
                <div>
                    <h2 class="text-base font-bold text-gray-900 dark:text-white">Score Weighting</h2>
                    <p class="text-xs text-gray-400 mt-0.5">How the CA and Exam marks split. Must add up to 100%.</p>
                </div>

                {{-- items-start so all three columns top-align by their labels ── --}}
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-5 items-start">
                    <div>
                        <label class="form-label">Continuous Assessment (%)</label>
                        <input type="number" name="ca_weight" min="0" max="100"
                               x-model.number="caWeight" @input="isDirty=true"
                               @if($school->usesAssessmentComponents()) readonly title="Set by the assessment parts below" @endif
                               class="form-input w-full" required>
                        <p class="text-xs text-gray-400 mt-1">e.g. 30 for a 30/70 split</p>
                    </div>
                    <div>
                        <label class="form-label">Exam (%)</label>
                        <input type="number" name="exam_weight" min="0" max="100"
                               x-model.number="examWeight" @input="isDirty=true"
                               @if($school->usesAssessmentComponents()) readonly title="Set by the assessment parts below" @endif
                               class="form-input w-full" required>
                        {{-- Same-height spacer so input aligns with CA input ── --}}
                        <p class="text-xs text-gray-400 mt-1">Must sum to 100% with CA</p>
                    </div>
                    {{-- Live sum indicator — label + box at same height as the two inputs ── --}}
                    <div>
                        <label class="form-label">Sum</label>
                        <div :class="weightValid
                                ? 'border-emerald-300 dark:border-emerald-700 bg-emerald-50 dark:bg-emerald-900/20 text-emerald-700 dark:text-emerald-400'
                                : 'border-red-300 dark:border-red-700 bg-red-50 dark:bg-red-900/20 text-red-700 dark:text-red-400'"
                             class="flex items-center justify-center gap-2 border-2 rounded-xl px-4 py-2.5 font-bold text-lg w-full transition-colors">
                            <span x-text="caWeight + ' + ' + examWeight + ' = ' + weightSum"></span>
                            <template x-if="weightValid">
                                <svg class="w-5 h-5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                            </template>
                            <template x-if="!weightValid">
                                <svg class="w-5 h-5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                            </template>
                        </div>
                        <p x-show="!weightValid" x-cloak class="text-[11px] text-red-500 mt-1 font-medium">Must equal 100%</p>
                        <p x-show="weightValid" x-cloak class="text-[11px] text-emerald-500 mt-1 font-medium">Weights are valid ✓</p>
                    </div>
                </div>

                <div class="border-t border-gray-100 dark:border-white/5 pt-5">
                    <h2 class="text-base font-bold text-gray-900 dark:text-white mb-1">Pass Mark</h2>
                    <p class="text-xs text-gray-400 mb-4">Minimum score out of 100 to pass a subject. Affects "Subjects Passed" on all reports.</p>
                    <div class="flex items-center gap-5">
                        <div class="w-36">
                            <label class="form-label">Pass Mark (/100)</label>
                            <input type="number" name="pass_mark" min="1" max="100"
                                   x-model.number="passMark" @input="isDirty=true"
                                   class="form-input w-full" required>
                        </div>
                        <div class="flex-1 pt-5">
                            {{-- Label above --}}
                            <div class="flex justify-center mb-2">
                                <span class="text-[11px] font-bold text-emerald-600 dark:text-emerald-400"
                                      x-text="passMark + '% pass mark'"></span>
                            </div>

                            {{-- Draggable range slider styled as the visual bar --}}
                            <div class="flex items-center gap-2 text-xs text-gray-500">
                                <span>0</span>
                                <div class="flex-1 relative">
                                    {{-- Coloured track behind the range --}}
                                    <div class="absolute inset-0 flex rounded-full overflow-hidden pointer-events-none h-2 top-1/2 -translate-y-1/2">
                                        <div class="bg-red-300 dark:bg-red-700 transition-all duration-100 rounded-l-full"
                                             :style="'width:'+passMark+'%'"></div>
                                        <div class="flex-1 bg-emerald-100 dark:bg-emerald-900/40 rounded-r-full"></div>
                                    </div>
                                    <input type="range" min="1" max="99"
                                           x-model.number="passMark"
                                           @input="isDirty=true"
                                           class="relative w-full h-2 appearance-none bg-transparent cursor-pointer
                                                  [&::-webkit-slider-thumb]:appearance-none
                                                  [&::-webkit-slider-thumb]:w-5
                                                  [&::-webkit-slider-thumb]:h-5
                                                  [&::-webkit-slider-thumb]:rounded-full
                                                  [&::-webkit-slider-thumb]:bg-white
                                                  [&::-webkit-slider-thumb]:border-2
                                                  [&::-webkit-slider-thumb]:border-emerald-500
                                                  [&::-webkit-slider-thumb]:shadow-md
                                                  [&::-webkit-slider-thumb]:cursor-grab
                                                  [&::-webkit-slider-thumb]:active:cursor-grabbing
                                                  [&::-moz-range-thumb]:w-5
                                                  [&::-moz-range-thumb]:h-5
                                                  [&::-moz-range-thumb]:rounded-full
                                                  [&::-moz-range-thumb]:bg-white
                                                  [&::-moz-range-thumb]:border-2
                                                  [&::-moz-range-thumb]:border-emerald-500
                                                  [&::-moz-range-thumb]:shadow-md
                                                  [&::-moz-range-thumb]:cursor-grab">
                                </div>
                                <span>100</span>
                            </div>

                            <div class="flex justify-between text-[10px] mt-2">
                                <span class="text-red-500 font-semibold">← Fail zone</span>
                                <span class="text-emerald-500 font-semibold">Pass zone →</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="flex justify-end">
                    <button type="submit" :disabled="!weightValid"
                            class="btn-primary disabled:opacity-50 disabled:cursor-not-allowed">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                        Save Scoring
                    </button>
                </div>
            </div>
        </form>

        {{-- ── Assessment parts ─────────────────────────────────────── --}}
        @php
            $partsOn  = $school->usesAssessmentComponents();
            $partsNow = $school->getSetting('assessment_components') ? $school->assessmentComponentsRaw() : config('school-erp.grading.components');
        @endphp
        <form method="POST" action="{{ route('admin.settings.grading.update') }}" class="mt-6"
              x-data="assessmentParts(@js(array_values($partsNow)), {{ $partsOn ? 'true' : 'false' }})"
              @submit="if (!valid) { $event.preventDefault(); } else { isDirty = false; }">
            @csrf
            <input type="hidden" name="section" value="components">
            <input type="hidden" name="components_json" :value="JSON.stringify(parts)">
            <input type="hidden" name="components_enabled" :value="enabled ? 1 : 0">

            <div class="card space-y-5">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h2 class="text-base font-bold text-gray-900 dark:text-white">Assessment Parts</h2>
                        <p class="text-xs text-gray-400 mt-0.5 max-w-xl">Break the score into parts. Teachers type each part as a raw mark (e.g. 64 out of 100); the system scales it to the points it is worth. CA parts make up the class score, exam parts the exam score. All points must add up to 100.</p>
                    </div>
                    <label class="inline-flex items-center gap-2 text-sm font-medium text-gray-700 dark:text-gray-200 cursor-pointer">
                        <input type="checkbox" x-model="enabled" @change="isDirty=true" class="w-4 h-4 rounded accent-emerald-600">
                        Use parts when entering scores
                    </label>
                </div>

                <div x-show="enabled" x-cloak class="space-y-3">
                    <div class="overflow-x-auto">
                        <table class="school-table text-sm">
                            <thead><tr>
                                <th>Part</th><th style="width:9.5rem">Short name</th><th style="width:7.5rem">Counts in</th>
                                <th class="text-center" style="width:7rem">Marked out of</th><th class="text-center" style="width:7rem">Worth (points)</th><th class="w-10"></th>
                            </tr></thead>
                            <tbody>
                                <template x-for="(p, i) in parts" :key="i">
                                    <tr>
                                        <td><input type="text" x-model="p.label" @input="isDirty=true" maxlength="120" class="form-input w-full text-sm" required></td>
                                        <td><input type="text" x-model="p.short" @input="isDirty=true" maxlength="20" class="form-input w-full text-sm" style="min-width:8.5rem"></td>
                                        <td><select x-model="p.part" @change="isDirty=true" class="form-input w-full text-sm" style="min-width:6.5rem"><option value="ca">CA</option><option value="exam">Exam</option></select></td>
                                        <td><input type="number" x-model.number="p.out_of" @input="isDirty=true" min="1" max="1000" step="any" class="form-input w-full text-center text-sm" style="min-width:6rem"></td>
                                        <td><input type="number" x-model.number="p.weight" @input="isDirty=true" min="0" max="100" step="any" class="form-input w-full text-center text-sm" style="min-width:6rem"></td>
                                        <td class="text-center">
                                            <button type="button" @click="parts.splice(i,1); isDirty=true" :disabled="!!(parts.length <= 1)" class="text-gray-400 hover:text-red-500 disabled:opacity-30" title="Remove part">
                                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                                            </button>
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                    <div class="flex flex-wrap items-center gap-3 text-sm">
                        <button type="button" @click="parts.push({key:'', label:'New part', short:'New', part:'ca', out_of:100, weight:0}); isDirty=true" class="btn-secondary text-xs">+ Add part</button>
                        <span class="text-gray-500">CA: <strong x-text="fmt(caSum)"></strong></span>
                        <span class="text-gray-500">Exam: <strong x-text="fmt(examSum)"></strong></span>
                        <span :class="valid ? 'text-emerald-600' : 'text-red-600'" class="font-semibold" x-text="'Total ' + fmt(caSum + examSum) + ' / 100'"></span>
                        <span x-show="!wholeParts" x-cloak class="text-red-600 text-xs">CA points and exam points must each be a whole number.</span>
                    </div>
                    <p class="text-xs text-amber-600 dark:text-amber-400">Changing the points later does not change marks already saved until you click <em>Recalculate</em> on the class results page.</p>
                </div>

                <div class="flex justify-end">
                    <button type="submit" :disabled="!!(!valid)" class="btn-primary disabled:opacity-50 disabled:cursor-not-allowed">Save Parts</button>
                </div>
            </div>
        </form>
    </div>

    {{-- ══════════════════════════════════════════════════════════════ --}}
    {{-- TAB: GRADE SCALE                                               --}}
    {{-- ══════════════════════════════════════════════════════════════ --}}
    <div x-show="tab==='scale'" x-cloak>
        <form method="POST" action="{{ route('admin.settings.grading.update') }}" @submit="isDirty=false">
            @csrf
            <input type="hidden" name="section" value="scale">

            <div class="card space-y-5">
                <div class="flex items-center justify-between">
                    <div>
                        <h2 class="text-base font-bold text-gray-900 dark:text-white">Grade Scale</h2>
                        <p class="text-xs text-gray-400 mt-0.5">Define score ranges and their grade letters. Printed as a legend on every PDF.</p>
                    </div>
                    <button type="button" @click="addGrade()"
                            class="btn-secondary text-sm flex items-center gap-1.5">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                        Add Band
                    </button>
                </div>

                {{-- Visual grade bar --}}
                <div>
                    <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Visual Preview (0 → 100)</p>
                    <div class="flex h-9 rounded-xl overflow-hidden border border-gray-200 dark:border-white/10">
                        <template x-for="band in sortedScale" :key="band.grade">
                            <div :style="'width:' + Math.max(1, band.max - band.min + 1) + '%;background:' + (band.min >= passMark ? passColor(band.max - band.min) : '#dc2626')"
                                 class="flex items-center justify-center text-white text-[10px] font-bold overflow-hidden border-r border-white/20 last:border-0 cursor-default transition-all"
                                 :title="band.grade + ' (' + band.min + '–' + band.max + ') ' + band.label"
                                 x-text="band.grade">
                            </div>
                        </template>
                    </div>
                    {{-- Pass mark line --}}
                    <div class="relative h-5 mt-0.5">
                        <div class="absolute h-full flex flex-col items-center"
                             :style="'left:' + passMark + '%'; transform:'translateX(-50%)'">
                            <div class="w-0.5 h-3 bg-amber-500"></div>
                            <span class="text-[9px] font-bold text-amber-600 dark:text-amber-400 whitespace-nowrap"
                                  x-text="passMark + '% pass mark'"></span>
                        </div>
                    </div>
                </div>

                {{-- Grade bands table --}}
                <div class="overflow-x-auto rounded-xl border border-gray-200 dark:border-white/10">
                    <table class="w-full text-sm">
                        <thead class="bg-gray-50 dark:bg-white/[0.02]">
                            <tr>
                                <th class="px-4 py-2.5 text-left text-[11px] font-semibold text-gray-500 uppercase w-8">Order</th>
                                <th class="px-4 py-2.5 text-left text-[11px] font-semibold text-gray-500 uppercase">Grade</th>
                                <th class="px-4 py-2.5 text-left text-[11px] font-semibold text-gray-500 uppercase">Min</th>
                                <th class="px-4 py-2.5 text-left text-[11px] font-semibold text-gray-500 uppercase">Max</th>
                                <th class="px-4 py-2.5 text-left text-[11px] font-semibold text-gray-500 uppercase">Label</th>
                                <th class="px-4 py-2.5 text-center text-[11px] font-semibold text-gray-500 uppercase">
                                    Status
                                    <span class="block text-[9px] font-normal normal-case text-gray-400">auto from pass mark</span>
                                </th>
                                <th class="px-4 py-2.5 w-20"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-50 dark:divide-white/[0.04]">
                            <template x-for="(g, i) in gradeScale" :key="i">
                                <tr class="hover:bg-gray-50/40 dark:hover:bg-white/[0.02]">
                                    <td class="px-3 py-2">
                                        <div class="flex flex-col gap-0.5">
                                            <button type="button" @click="moveGrade(i, i-1)" :disabled="i===0"
                                                    class="w-5 h-5 flex items-center justify-center rounded text-gray-400 hover:text-gray-700 dark:hover:text-white disabled:opacity-20 disabled:cursor-not-allowed transition-colors">
                                                <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 15l7-7 7 7"/></svg>
                                            </button>
                                            <button type="button" @click="moveGrade(i, i+1)" :disabled="i===gradeScale.length-1"
                                                    class="w-5 h-5 flex items-center justify-center rounded text-gray-400 hover:text-gray-700 dark:hover:text-white disabled:opacity-20 disabled:cursor-not-allowed transition-colors">
                                                <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                            </button>
                                        </div>
                                    </td>
                                    <td class="px-4 py-2">
                                        <input type="text" :name="'grade_scale['+i+'][grade]'" x-model="g.grade"
                                               @input="isDirty=true" maxlength="5"
                                               class="form-input w-16 text-sm py-1 font-mono font-bold text-center">
                                    </td>
                                    <td class="px-4 py-2">
                                        <input type="number" :name="'grade_scale['+i+'][min]'" x-model.number="g.min"
                                               @input="isDirty=true" min="0" max="100"
                                               class="form-input w-18 text-sm py-1">
                                    </td>
                                    <td class="px-4 py-2">
                                        <input type="number" :name="'grade_scale['+i+'][max]'" x-model.number="g.max"
                                               @input="isDirty=true" min="0" max="100"
                                               class="form-input w-18 text-sm py-1">
                                    </td>
                                    <td class="px-4 py-2">
                                        <input type="text" :name="'grade_scale['+i+'][label]'" x-model="g.label"
                                               @input="isDirty=true" maxlength="30"
                                               class="form-input w-28 text-sm py-1">
                                    </td>
                                    {{-- Pass status auto-derived from passMark — no manual toggle --}}
                                    <td class="px-4 py-2 text-center">
                                        <span :class="g.min >= passMark
                                                ? 'text-emerald-700 bg-emerald-50 dark:bg-emerald-900/20 dark:text-emerald-400'
                                                : 'text-red-700 bg-red-50 dark:bg-red-900/20 dark:text-red-400'"
                                              class="inline-flex items-center gap-1 text-[11px] font-bold px-2 py-1 rounded-full">
                                            <span class="w-1.5 h-1.5 rounded-full flex-shrink-0"
                                                  :class="g.min >= passMark ? 'bg-emerald-500' : 'bg-red-500'"></span>
                                            <span x-text="g.min >= passMark ? 'Pass' : 'Fail'"></span>
                                        </span>
                                    </td>
                                    <td class="px-4 py-2 text-right">
                                        <button type="button" @click="gradeScale.splice(i,1);isDirty=true"
                                                class="w-7 h-7 flex items-center justify-center rounded-lg text-gray-400 hover:text-red-500 hover:bg-red-50 dark:hover:bg-red-900/20 transition-colors">
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                        </button>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>

                <div class="flex justify-end">
                    <button type="submit" class="btn-primary">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                        Save Grade Scale
                    </button>
                </div>
            </div>
        </form>
    </div>

    {{-- ══════════════════════════════════════════════════════════════ --}}
    {{-- TAB: PERFORMANCE TIERS                                         --}}
    {{-- ══════════════════════════════════════════════════════════════ --}}
    <div x-show="tab==='tiers'" x-cloak>
        <form method="POST" action="{{ route('admin.settings.grading.update') }}" @submit="isDirty=false">
            @csrf
            <input type="hidden" name="section" value="tiers">

            <div class="card space-y-5">
                <div class="flex items-center justify-between">
                    <div>
                        <h2 class="text-base font-bold text-gray-900 dark:text-white">Performance Tiers</h2>
                        <p class="text-xs text-gray-400 mt-0.5">Shown as a badge on report cards. Evaluated highest min-score first.</p>
                    </div>
                    <button type="button" @click="addTier()"
                            class="btn-secondary text-sm flex items-center gap-1.5">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                        Add Tier
                    </button>
                </div>

                <div class="space-y-3">
                    <template x-for="(tier, i) in tiers" :key="i">
                        <div class="flex items-center gap-3 p-4 bg-gray-50 dark:bg-white/[0.03] rounded-xl border border-gray-100 dark:border-white/5">

                            {{-- Reorder --}}
                            <div class="flex flex-col gap-0.5 flex-shrink-0">
                                <button type="button" @click="moveTier(i, i-1)" :disabled="i===0"
                                        class="w-6 h-6 flex items-center justify-center rounded text-gray-400 hover:text-gray-700 dark:hover:text-white disabled:opacity-20 disabled:cursor-not-allowed">
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 15l7-7 7 7"/></svg>
                                </button>
                                <button type="button" @click="moveTier(i, i+1)" :disabled="i===tiers.length-1"
                                        class="w-6 h-6 flex items-center justify-center rounded text-gray-400 hover:text-gray-700 dark:hover:text-white disabled:opacity-20 disabled:cursor-not-allowed">
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                </button>
                            </div>

                            {{-- Live badge preview --}}
                            <div class="flex-shrink-0 w-28">
                                <span class="inline-flex items-center justify-center w-full px-3 py-1.5 rounded-full text-xs font-bold uppercase tracking-wider transition-all"
                                      :style="'background:'+tier.bg+';color:'+tier.color"
                                      x-text="tier.label || 'PREVIEW'">
                                </span>
                            </div>

                            {{-- Fields --}}
                            <div class="flex-1 grid grid-cols-2 sm:grid-cols-4 gap-3">
                                <div>
                                    <label class="text-[10px] text-gray-400 uppercase font-semibold tracking-wide">Min Score (%)</label>
                                    <input type="number" :name="'performance_tiers['+i+'][min]'"
                                           x-model.number="tier.min" @input="isDirty=true"
                                           min="0" max="100" class="form-input w-full text-sm mt-1">
                                </div>
                                <div>
                                    <label class="text-[10px] text-gray-400 uppercase font-semibold tracking-wide">Label</label>
                                    <input type="text" :name="'performance_tiers['+i+'][label]'"
                                           x-model="tier.label" @input="isDirty=true"
                                           maxlength="20" class="form-input w-full text-sm mt-1">
                                </div>
                                <div>
                                    <label class="text-[10px] text-gray-400 uppercase font-semibold tracking-wide">Background</label>
                                    <div class="flex items-center gap-2 mt-1">
                                        <input type="color" :value="normalizeColor(tier.bg)"
                                               @input="tier.bg=$event.target.value;isDirty=true"
                                               class="w-9 h-9 rounded-lg cursor-pointer border border-gray-200 dark:border-white/10 p-0.5">
                                        <input type="text" :name="'performance_tiers['+i+'][bg]'"
                                               x-model="tier.bg" @input="isDirty=true"
                                               maxlength="20" class="form-input flex-1 text-xs font-mono py-1.5">
                                    </div>
                                </div>
                                <div>
                                    <label class="text-[10px] text-gray-400 uppercase font-semibold tracking-wide">Text Colour</label>
                                    <div class="flex items-center gap-2 mt-1">
                                        <input type="color" :value="normalizeColor(tier.color)"
                                               @input="tier.color=$event.target.value;isDirty=true"
                                               class="w-9 h-9 rounded-lg cursor-pointer border border-gray-200 dark:border-white/10 p-0.5">
                                        <input type="text" :name="'performance_tiers['+i+'][color]'"
                                               x-model="tier.color" @input="isDirty=true"
                                               maxlength="20" class="form-input flex-1 text-xs font-mono py-1.5">
                                    </div>
                                </div>
                            </div>

                            {{-- Delete --}}
                            <button type="button" @click="tiers.splice(i,1);isDirty=true"
                                    class="w-8 h-8 flex-shrink-0 flex items-center justify-center rounded-lg text-gray-400 hover:text-red-500 hover:bg-red-50 dark:hover:bg-red-900/20 transition-colors">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                            </button>
                        </div>
                    </template>

                    <p class="text-xs text-gray-400 italic">
                        Tiers are evaluated top-to-bottom — the first tier whose min score the student meets wins.
                        The last tier (min=0) is the catch-all.
                    </p>
                </div>

                <div class="flex justify-end">
                    <button type="submit" class="btn-primary">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                        Save Tiers
                    </button>
                </div>
            </div>
        </form>
    </div>


    {{-- ══════════════════════════════════════════════════════════════ --}}
    {{-- TAB: REMARK TEMPLATES                                          --}}
    {{-- ══════════════════════════════════════════════════════════════ --}}
    <div x-show="tab==='remarks'" x-cloak>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            @foreach(['class_teacher' => ['Class Teacher Remarks', $ctTemplates], 'headmaster' => ["Headmaster's Remarks", $hmTemplates]] as $type => [$title, $templates])
            <div class="card space-y-4">
                <div>
                    <h2 class="text-base font-bold text-gray-900 dark:text-white">{{ $title }}</h2>
                    <p class="text-xs text-gray-400 mt-0.5">Templates available in the report card remarks dropdown.</p>
                </div>

                <div class="space-y-2">
                    @forelse($templates as $idx => $tpl)
                    <div class="group flex items-start gap-2 p-3 bg-gray-50 dark:bg-white/[0.03] rounded-xl border border-gray-100 dark:border-white/5 hover:border-gray-200 dark:hover:border-white/10 transition-colors">
                        <span class="w-5 h-5 rounded-full bg-gray-200 dark:bg-white/10 text-gray-500 dark:text-gray-400 text-[10px] font-bold flex items-center justify-center flex-shrink-0 mt-0.5">
                            {{ $idx + 1 }}
                        </span>
                        <p class="flex-1 text-sm text-gray-700 dark:text-gray-300 leading-relaxed">{{ $tpl->body }}</p>
                        <form method="POST" action="{{ route('admin.settings.remark-templates.destroy', $tpl) }}" class="flex-shrink-0 opacity-0 group-hover:opacity-100 transition-opacity">
                            @csrf @method('DELETE')
                            <button type="submit"
                                    class="w-6 h-6 flex items-center justify-center rounded-lg text-gray-400 hover:text-red-500 hover:bg-red-50 dark:hover:bg-red-900/20 transition-colors">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>
                        </form>
                    </div>
                    @empty
                    <div class="text-center py-6 text-xs text-gray-400 italic">
                        No templates yet. Add one below.
                    </div>
                    @endforelse
                </div>

                <form method="POST" action="{{ route('admin.settings.remark-templates.store') }}">
                    @csrf
                    <input type="hidden" name="type" value="{{ $type }}">
                    <div class="flex gap-2">
                        <textarea name="body" rows="2" maxlength="500" required
                                  placeholder="Type a remark template…"
                                  class="form-input flex-1 text-sm resize-none"></textarea>
                        <button type="submit"
                                class="inline-flex items-center gap-1.5 px-3 py-2 text-sm font-semibold
                                       bg-violet-600 hover:bg-violet-700 text-white rounded-lg transition-colors self-end">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                            Add
                        </button>
                    </div>
                </form>
            </div>
            @endforeach
        </div>
    </div>

    {{-- ══════════════════════════════════════════════════════════════ --}}
    {{-- RESET TO DEFAULTS MODAL                                        --}}
    {{-- ══════════════════════════════════════════════════════════════ --}}
    <div x-show="showResetModal" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4"
         @keydown.escape.window="showResetModal=false">
        <div class="absolute inset-0 bg-black/50 backdrop-blur-sm" @click="showResetModal=false"></div>
        <div class="relative bg-white dark:bg-gray-900 rounded-2xl shadow-2xl w-full max-w-sm z-10
                    border border-gray-200 dark:border-white/10 p-6">
            <div class="w-12 h-12 rounded-2xl bg-red-100 dark:bg-red-900/30 flex items-center justify-center mx-auto mb-4">
                <svg class="w-6 h-6 text-red-600 dark:text-red-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
            </div>
            <h3 class="text-base font-bold text-gray-900 dark:text-white text-center">Reset to WAEC Defaults?</h3>
            <p class="text-sm text-gray-500 dark:text-gray-400 text-center mt-2">
                This will restore pass mark (50), score weighting (30/70), the standard A1–F9 grade scale,
                and the DISTINCTION/MERIT/CREDIT tiers. Your changes won't be saved unless you click Save.
            </p>
            <div class="flex gap-3 mt-5">
                <button type="button" @click="showResetModal=false" class="btn-secondary flex-1 justify-center">Cancel</button>
                <button type="button" @click="resetToDefaults()" class="flex-1 flex items-center justify-center gap-2 px-4 py-2 text-sm font-semibold bg-red-600 hover:bg-red-700 text-white rounded-lg transition-colors">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                    Reset
                </button>
            </div>
        </div>
    </div>

</div>

@push('scripts')
<script>
function assessmentParts(initial, enabled) {
    return {
        parts: initial.map(p => ({...p})),
        enabled: !!enabled,
        sum(part) { return this.parts.filter(p => p.part === part).reduce((a, p) => a + (parseFloat(p.weight) || 0), 0); },
        get caSum()   { return this.sum('ca'); },
        get examSum() { return this.sum('exam'); },
        get wholeParts() { return Math.abs(this.caSum - Math.round(this.caSum)) < 0.001 && Math.abs(this.examSum - Math.round(this.examSum)) < 0.001; },
        get valid() {
            if (!this.enabled) return true;
            return this.parts.length > 0 && Math.abs(this.caSum + this.examSum - 100) < 0.001 && this.wholeParts
                && this.parts.every(p => (p.label || '').trim() !== '' && parseFloat(p.out_of) > 0);
        },
        fmt(n) { return String(Math.round(n * 100) / 100); },
    };
}
function gradingSettings() {
    return {
        tab:            '{{ request('tab', 'scoring') }}',
        isDirty:        false,
        showResetModal: false,

        // ── Scoring ──────────────────────────────────────────────────────────
        passMark:   {{ old('pass_mark',   $school->passMark()) }},
        caWeight:   {{ old('ca_weight',   $school->caWeight()) }},
        examWeight: {{ old('exam_weight', $school->examWeight()) }},

        get weightSum()   { return (parseInt(this.caWeight)||0) + (parseInt(this.examWeight)||0); },
        get weightValid() { return this.weightSum === 100; },

        // ── Tiers ────────────────────────────────────────────────────────────
        tiers: @json($school->performanceTiers()),

        addTier() {
            this.tiers.push({ min: 0, label: 'NEW TIER', bg: '#6b7280', color: '#ffffff' });
            this.isDirty = true;
        },
        moveTier(from, to) {
            if (to < 0 || to >= this.tiers.length) return;
            const item = this.tiers.splice(from, 1)[0];
            this.tiers.splice(to, 0, item);
            this.isDirty = true;
        },

        // ── Grade scale ───────────────────────────────────────────────────────
        gradeScale: @json($school->gradeScale()),

        addGrade() {
            this.gradeScale.push({ min: 0, max: 0, grade: 'X0', label: 'New Grade' });
            this.isDirty = true;
        },
        moveGrade(from, to) {
            if (to < 0 || to >= this.gradeScale.length) return;
            const item = this.gradeScale.splice(from, 1)[0];
            this.gradeScale.splice(to, 0, item);
            this.isDirty = true;
        },
        get sortedScale() {
            return [...this.gradeScale].sort((a, b) => b.min - a.min);
        },
        passColor(width) {
            // Richer green for A grades, lighter for C grades
            if (width > 10) return '#15803d';
            if (width > 5)  return '#16a34a';
            return '#22c55e';
        },

        // ── Colour picker normalization ───────────────────────────────────────
        normalizeColor(hex) {
            if (!hex || !hex.startsWith('#')) return '#000000';
            // Expand #RGB → #RRGGBB
            if (hex.length === 4) {
                return '#' + hex[1]+hex[1] + hex[2]+hex[2] + hex[3]+hex[3];
            }
            return hex.length === 7 ? hex : '#000000';
        },

        // ── Tab switching ─────────────────────────────────────────────────────
        switchTab(t) {
            this.tab = t;
            sessionStorage.setItem('gradingTab', t);
        },

        // ── Export JSON ───────────────────────────────────────────────────────
        exportSettings() {
            const data = {
                meta:        { exported_at: new Date().toISOString(), school: '{{ $school->name }}' },
                pass_mark:   this.passMark,
                ca_weight:   this.caWeight,
                exam_weight: this.examWeight,
                performance_tiers: this.tiers,
                grade_scale:       this.gradeScale,
            };
            const blob = new Blob([JSON.stringify(data, null, 2)], { type: 'application/json' });
            const url  = URL.createObjectURL(blob);
            const a    = document.createElement('a');
            a.href     = url;
            a.download = 'grading_settings_{{ Str::slug($school->name) }}.json';
            a.click();
            URL.revokeObjectURL(url);
        },

        // ── Import JSON ───────────────────────────────────────────────────────
        importSettings(event) {
            const file = event.target.files[0];
            if (!file) return;
            const reader = new FileReader();
            reader.onload = (e) => {
                try {
                    const d = JSON.parse(e.target.result);
                    if (Array.isArray(d.performance_tiers)) this.tiers      = d.performance_tiers;
                    if (Array.isArray(d.grade_scale))       this.gradeScale = d.grade_scale;
                    if (d.pass_mark)   this.passMark   = parseInt(d.pass_mark);
                    if (d.ca_weight)   this.caWeight   = parseInt(d.ca_weight);
                    if (d.exam_weight) this.examWeight = parseInt(d.exam_weight);
                    this.isDirty = true;
                    alert('Settings imported. Review each tab and click Save to apply.');
                } catch (err) {
                    alert('Invalid JSON file. Please export from another school first.');
                }
            };
            reader.readAsText(file);
            event.target.value = ''; // reset so same file can be re-imported
        },

        // ── Reset to system defaults ──────────────────────────────────────────
        defaults: @json(config('school-erp.grading')),
        resetToDefaults() {
            this.tiers      = JSON.parse(JSON.stringify(this.defaults.performance_tiers));
            this.gradeScale = JSON.parse(JSON.stringify(this.defaults.grade_scale));
            this.passMark   = this.defaults.pass_mark;
            this.caWeight   = this.defaults.ca_weight;
            this.examWeight = this.defaults.exam_weight;
            this.showResetModal = false;
            this.isDirty        = true;
        },

        // ── Lifecycle ─────────────────────────────────────────────────────────
        init() {
            // Restore tab from sessionStorage (survives same-tab navigation)
            const saved = sessionStorage.getItem('gradingTab');
            if (saved) this.tab = saved;

            // Warn before navigating away with unsaved changes
            window.addEventListener('beforeunload', (e) => {
                if (this.isDirty) { e.preventDefault(); e.returnValue = ''; }
            });
        },
    };
}
</script>
@endpush
@endsection
