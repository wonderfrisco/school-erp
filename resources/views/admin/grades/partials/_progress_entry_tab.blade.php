{{--
  Progress page — Entry Status tab.
  Variables same as subject-entry-status view (via gradeProgress() → entryStatusData()).
--}}
@include('admin.grades.partials.scope-notice')

@if($superAdminNoSchool ?? false)
<div class="rounded-2xl bg-amber-50 dark:bg-amber-500/10 border border-amber-200 dark:border-amber-500/20 px-5 py-4 flex items-start gap-3">
    <svg class="w-5 h-5 text-amber-500 flex-shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
    <p class="text-sm text-amber-800 dark:text-amber-300">No school context. <a href="{{ route('super_admin.schools.index') }}" class="underline font-medium">Go to Schools</a></p>
</div>
@else

{{-- Filters --}}
<div class="card">
    <form method="GET" id="progressFilterForm" class="flex flex-wrap gap-4 items-end">
        <input type="hidden" name="tab" value="entry">
        @if(($isAdmin ?? false) && isset($departments) && $departments->isNotEmpty())
        <div class="flex-1 min-w-36">
            <label class="form-label">Department</label>
            <select name="department_id" class="form-input w-full" onchange="this.form.submit()">
                <option value="">All Departments</option>
                @foreach($departments as $dept)
                <option value="{{ $dept->id }}" {{ ($filterDeptId ?? null) == $dept->id ? 'selected' : '' }}>{{ $dept->name }}</option>
                @endforeach
            </select>
        </div>
        @endif
        <div class="flex-1 min-w-36">
            <label class="form-label">Academic Year</label>
            <select name="year_id" id="progressYearSel" class="form-input w-full"
                    onchange="this.form.submit()">
                @foreach($years ?? [] as $y)
                <option value="{{ $y->id }}" {{ ($yearId ?? null) == $y->id ? 'selected' : '' }}>{{ $y->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="flex-1 min-w-36">
            <label class="form-label">Term</label>
            <select name="term_id" id="progressTermSel" class="form-input w-full" onchange="this.form.submit()">
                @foreach($terms ?? [] as $t)
                <option value="{{ $t->id }}"
                        data-year="{{ $t->academic_year_id }}"
                        {{ ($termId ?? null) == $t->id ? 'selected' : '' }}>
                    {{ $t->name }}
                </option>
                @endforeach
            </select>
        </div>
    </form>
</div>

@php $bandMap = []; @endphp
@include('admin.grades.partials._filter-utils')
<script>
filterUtils.updateTerms('progressYearSel', 'progressTermSel');
</script>

{{-- Overall stats banner --}}
@if(isset($overallStats))
@php $pctColor = ($overallStats['pct'] ?? 0) >= 80 ? 'emerald' : (($overallStats['pct'] ?? 0) >= 40 ? 'amber' : 'red'); @endphp
<div class="card p-6">
    <div class="flex items-baseline gap-2.5 mb-4">
        <span class="text-4xl font-extrabold text-{{ $pctColor }}-600 dark:text-{{ $pctColor }}-400">{{ $overallStats['pct'] ?? 0 }}%</span>
        <span class="text-sm text-gray-500 dark:text-gray-400">grades recorded</span>
    </div>
    <div class="w-full bg-gray-100 dark:bg-gray-700 rounded-full h-3 mb-5">
        <div class="h-3 rounded-full bg-{{ $pctColor }}-500" style="width:{{ $overallStats['pct'] ?? 0 }}%"></div>
    </div>
    <div class="grid grid-cols-3 sm:grid-cols-6 gap-4 pt-5 border-t border-gray-100 dark:border-white/5">
        @foreach([
            ['Subjects',    $overallStats['subjects']    ?? 0, ''],
            ['Complete',    $overallStats['complete']    ?? 0, 'text-emerald-600 dark:text-emerald-400'],
            ['Not Started', $overallStats['not_started'] ?? 0, ($overallStats['not_started'] ?? 0) > 0 ? 'text-red-500' : 'text-gray-300 dark:text-gray-600'],
            ['Grades In',   $overallStats['entered']     ?? 0, 'text-emerald-600 dark:text-emerald-400'],
            ['Pending',     $overallStats['pending']     ?? 0, ($overallStats['pending'] ?? 0) > 0 ? 'text-red-500' : 'text-gray-300 dark:text-gray-600'],
            ['Enrolled',    $overallStats['enrolled']    ?? 0, ''],
        ] as [$lbl, $val, $cls])
        <div class="text-center">
            <p class="text-2xl font-bold {{ $cls ?: 'text-gray-900 dark:text-white' }}">{{ number_format($val) }}</p>
            <p class="text-[10px] font-semibold text-gray-400 uppercase tracking-wide mt-0.5">{{ $lbl }}</p>
        </div>
        @endforeach
    </div>
</div>
@endif

{{-- ── Active filter notice ── --}}
@if(isset($filterStatus) && $filterStatus === 'not_started')
<div class="flex items-center gap-2 text-xs text-amber-700 dark:text-amber-400
            bg-amber-50 dark:bg-amber-500/10 border border-amber-200 dark:border-amber-500/20
            rounded-xl px-4 py-2.5">
    <svg class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
              d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707v3.172a1 1 0 01-.553.894l-4 2A1 1 0 019 19v-5.172a1 1 0 00-.293-.707L2.293 6.707A1 1 0 012 6V4z"/>
    </svg>
    Showing {{ count($subjectData ?? []) }} subject(s) with no grades entered yet.
    <a href="{{ request()->fullUrlWithQuery(['tab' => 'entry', 'filter' => null]) }}" class="underline font-medium ml-0.5">Show all</a>
</div>
@endif

{{-- ── Teacher overview (admin / HOD / coordinator) ── --}}
@if(isset($hodTeacherSummary) && $hodTeacherSummary && count($hodTeacherSummary) > 0)
@php
    $sl = fn($col) => request()->fullUrlWithQuery(['tab' => 'entry', 'sort' => $col, 'filter' => request('filter'), 'department_id' => request('department_id'), 'term_id' => request('term_id'), 'year_id' => request('year_id')]);
    $remindableIds = array_values(array_map(
        fn($te) => $te['staff']?->id,
        array_filter($hodTeacherSummary, fn($te) => $te['pending'] > 0 && !empty($te['staff']?->phone_number))
    ));
    $defaultMsg = "Hi {name}, you have {count} grade entries pending ({subjects}) for {term}. Deadline: {deadline}. Please submit. Thank you — {school}.";
@endphp

{{-- Hidden bulk-remind form (populated by Alpine) --}}
<form id="bulk-remind-form" method="POST" action="{{ route('admin.grades.subject-entry-status.remind') }}">
    @csrf
    <input type="hidden" name="term_id" value="{{ $termId ?? '' }}">
    <input type="hidden" name="year_id" value="{{ $yearId ?? '' }}">
    <textarea name="message" id="bulk-remind-msg" class="hidden">{{ $defaultMsg }}</textarea>
</form>

@php
    $teacherCombosMap = [];
    foreach ($hodTeacherSummary as $te) {
        if ($te['staff']) {
            $teacherCombosMap[$te['staff']->id] = array_values(array_unique($te['combos']));
        }
    }
@endphp

<div x-data="{
        open: true,
        selected: [],
        teacherCombos: {{ json_encode($teacherCombosMap) }},
        toggle(id) { const i = this.selected.indexOf(id); i === -1 ? this.selected.push(id) : this.selected.splice(i, 1); },
        toggleAll() {
            const all = {{ json_encode($remindableIds) }};
            this.selected = this.selected.length === all.length ? [] : [...all];
        },
        isSelected(id) { return this.selected.includes(id); },
        get allSelected() { return {{ count($remindableIds) }} > 0 && this.selected.length === {{ count($remindableIds) }}; },
        submitBulk() {
            const form = document.getElementById('bulk-remind-form');
            document.querySelectorAll('.bulk-dynamic').forEach(el => el.remove());
            this.selected.forEach(id => {
                const addInput = (name, value) => {
                    const el = document.createElement('input');
                    el.type = 'hidden'; el.name = name; el.value = value;
                    el.className = 'bulk-dynamic';
                    form.appendChild(el);
                };
                addInput('staff_ids[]', id);
                (this.teacherCombos[id] || []).forEach(combo => {
                    addInput(\`pending_combos[\${id}][]\`, combo);
                });
            });
            form.submit();
        }
     }"
     class="card overflow-hidden p-0">

    {{-- Card header — click to collapse ──────────────────────────────── --}}
    <div id="teacher-overview-header"
         onclick="toggleTeacherOverview()"
         class="px-6 py-4 border-b border-gray-100 dark:border-white/5 flex items-center justify-between gap-4 flex-wrap cursor-pointer select-none hover:bg-gray-50/60 dark:hover:bg-white/[0.02] transition-colors">
        <div class="flex items-center gap-3 min-w-0">
            <svg id="teacher-overview-chevron"
                 class="w-4 h-4 text-gray-400 flex-shrink-0"
                 style="transition:transform .2s ease"
                 fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
            </svg>
            <div>
                <h2 class="text-sm font-bold text-gray-900 dark:text-white">
                    {{ $labels['overview'] ?? 'Teacher Overview' }}
                    @if(($isAdmin ?? false) && ($filterDeptId ?? null))
                    <span class="text-gray-400 font-normal text-xs ml-1">— {{ ($departments ?? collect())->firstWhere('id', $filterDeptId)?->name }}</span>
                    @endif
                </h2>
                <p class="text-xs text-gray-400 mt-0.5">
                    {{ count($hodTeacherSummary) }} {{ count($hodTeacherSummary) === 1 ? 'teacher' : 'teachers' }}
                    @if(count($remindableIds) > 0)
                    · <span class="text-amber-500">{{ count($remindableIds) }} with pending entries</span>
                    @endif
                    <span id="teacher-overview-hint" style="display:none" class="text-gray-300 dark:text-gray-600"> · click to expand</span>
                </p>
            </div>
        </div>
        <a href="{{ request()->fullUrlWithQuery(['tab' => 'entry', 'export' => 'csv']) }}"
           onclick="event.stopPropagation()"
           class="inline-flex items-center gap-1.5 text-xs font-medium text-gray-500 dark:text-gray-400
                  hover:text-gray-700 dark:hover:text-gray-200 border border-gray-200 dark:border-white/10
                  px-3 py-1.5 rounded-lg transition-colors">
            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
            </svg>
            Export CSV
        </a>
    </div>

    {{-- Table (collapsed by default) --}}
    <div id="teacher-overview-body" class="overflow-x-auto" style="display:none">
        <table class="w-full text-sm">
            <thead>
                <tr class="bg-gray-50 dark:bg-white/[0.02] border-b border-gray-100 dark:border-white/5">
                    <th class="pl-5 pr-2 py-3 w-8">
                        @if(count($remindableIds) > 0)
                        @can('send_sms')
                        <input type="checkbox" @change="toggleAll()" :checked="allSelected"
                               class="rounded border-gray-300 dark:border-gray-600 text-primary-600 cursor-pointer">
                        @endcan
                        @endif
                    </th>
                    <th class="px-4 py-3 text-left">
                        <a href="{{ $sl('name') }}" class="inline-flex items-center gap-1 text-[11px] font-semibold text-gray-500 uppercase tracking-wider hover:text-gray-700 dark:hover:text-gray-300 transition-colors">
                            Teacher @if(($sortBy ?? null) === 'name')<svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"/></svg>@endif
                        </a>
                    </th>
                    <th class="px-4 py-3 text-left text-[11px] font-semibold text-gray-500 uppercase tracking-wider hidden lg:table-cell">Assignments</th>
                    <th class="px-4 py-3 text-center">
                        <a href="{{ $sl('entered') }}" class="inline-flex items-center justify-center gap-1 text-[11px] font-semibold text-gray-500 uppercase tracking-wider hover:text-gray-700 dark:hover:text-gray-300 transition-colors">
                            Entered @if(($sortBy ?? null) === 'entered')<svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"/></svg>@endif
                        </a>
                    </th>
                    <th class="px-4 py-3 text-center">
                        <a href="{{ $sl('pending') }}" class="inline-flex items-center justify-center gap-1 text-[11px] font-semibold text-gray-500 uppercase tracking-wider hover:text-gray-700 dark:hover:text-gray-300 transition-colors">
                            Pending @if(($sortBy ?? null) === 'pending')<svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"/></svg>@endif
                        </a>
                    </th>
                    <th class="px-4 py-3 text-center">
                        <a href="{{ $sl('pct') }}" class="inline-flex items-center justify-center gap-1 text-[11px] font-semibold text-gray-500 uppercase tracking-wider hover:text-gray-700 dark:hover:text-gray-300 transition-colors">
                            % Done @if(($sortBy ?? null) === 'pct')<svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"/></svg>@endif
                        </a>
                    </th>
                    <th class="px-4 py-3 text-center text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Status</th>
                    @can('send_sms')
                    <th class="px-4 py-3 text-center text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Action</th>
                    @endcan
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50 dark:divide-white/[0.04]">
                @foreach($hodTeacherSummary as $te)
                @php
                    $tPct      = $te['enrolled'] > 0 ? (int) round($te['entered'] / $te['enrolled'] * 100) : 0;
                    $tColor    = $tPct === 100 ? 'emerald' : ($tPct > 0 ? 'amber' : 'red');
                    $combos    = array_unique($te['combos']);
                    $canRemind = $te['pending'] > 0 && !empty($te['staff']?->phone_number);
                @endphp
                <tr class="hover:bg-gray-50/60 dark:hover:bg-white/[0.02] transition-colors"
                    :class="isSelected({{ $te['staff']?->id ?? 0 }}) ? 'bg-primary-50/40 dark:bg-primary-500/5' : ''">

                    {{-- Checkbox --}}
                    <td class="pl-5 pr-2 py-4">
                        @if($canRemind)
                        @can('send_sms')
                        <input type="checkbox"
                               :checked="isSelected({{ $te['staff']->id }})"
                               @change="toggle({{ $te['staff']->id }})"
                               class="rounded border-gray-300 dark:border-gray-600 text-primary-600 cursor-pointer">
                        @endcan
                        @endif
                    </td>

                    {{-- Teacher --}}
                    <td class="px-4 py-4">
                        <div class="flex items-center gap-3">
                            <div class="w-8 h-8 rounded-full bg-primary-100 dark:bg-primary-500/20
                                        flex items-center justify-center text-xs font-bold
                                        text-primary-700 dark:text-primary-300 flex-shrink-0">
                                {{ $te['staff']->initials ?? substr($te['staff']->full_name, 0, 1) }}
                            </div>
                            <div>
                                <p class="font-semibold text-gray-900 dark:text-white text-sm leading-tight">{{ $te['staff']->full_name }}</p>
                                <p class="text-[10px] text-gray-400 mt-0.5">{{ $te['staff']->staff_number }}</p>
                                @if($te['staff']->phone_number)
                                <a href="tel:{{ $te['staff']->phone_number }}"
                                   class="inline-flex items-center gap-1 text-[10px] text-primary-600 dark:text-primary-400 hover:underline mt-0.5">
                                    <svg class="w-2.5 h-2.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                              d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/>
                                    </svg>
                                    {{ $te['staff']->phone_number }}
                                </a>
                                @endif
                            </div>
                        </div>
                    </td>

                    {{-- Assignments --}}
                    <td class="px-4 py-4 hidden lg:table-cell max-w-xs">
                        <div x-data="{ showAll: false }" class="flex flex-wrap gap-1 items-center">
                            @foreach($combos as $i => $combo)
                            <span @if($i >= 2) x-show="showAll" x-cloak @endif
                                  class="text-[10px] px-1.5 py-0.5 rounded bg-gray-100 dark:bg-white/10 text-gray-600 dark:text-gray-400 whitespace-nowrap">{{ $combo }}</span>
                            @endforeach
                            @if(count($combos) > 2)
                            <button @click="showAll = !showAll" class="text-[10px] font-semibold text-primary-600 dark:text-primary-400 hover:underline flex-shrink-0">
                                <span x-text="showAll ? '− less' : '+{{ count($combos) - 2 }} more'"></span>
                            </button>
                            @endif
                        </div>
                    </td>

                    {{-- Entered --}}
                    <td class="px-4 py-4 text-center font-bold text-emerald-600 dark:text-emerald-400">{{ $te['entered'] }}</td>

                    {{-- Pending --}}
                    <td class="px-4 py-4 text-center font-bold {{ $te['pending'] > 0 ? 'text-red-500' : 'text-gray-300 dark:text-gray-600' }}">{{ $te['pending'] }}</td>

                    {{-- % Done --}}
                    <td class="px-4 py-4">
                        <div class="flex items-center gap-2 justify-center">
                            <div class="w-20 h-2 bg-gray-100 dark:bg-gray-700 rounded-full overflow-hidden">
                                <div class="h-full rounded-full bg-{{ $tColor }}-500" style="width:{{ $tPct }}%"></div>
                            </div>
                            <span class="text-xs font-bold text-{{ $tColor }}-600 dark:text-{{ $tColor }}-400 w-9 text-right">{{ $tPct }}%</span>
                        </div>
                    </td>

                    {{-- Status --}}
                    <td class="px-4 py-4 text-center">
                        @if($tPct === 100)
                        <span class="text-[10px] font-bold px-2.5 py-1 rounded-full bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-400">Complete</span>
                        @elseif($tPct > 0)
                        <span class="text-[10px] font-bold px-2.5 py-1 rounded-full bg-amber-100 text-amber-700 dark:bg-amber-500/15 dark:text-amber-400">Partial</span>
                        @else
                        <span class="text-[10px] font-bold px-2.5 py-1 rounded-full bg-red-100 text-red-700 dark:bg-red-500/15 dark:text-red-400">Not Started</span>
                        @endif
                    </td>

                    {{-- Action: per-row Remind --}}
                    @can('send_sms')
                    <td class="px-4 py-4 text-center">
                        @if($canRemind)
                        <form method="POST" action="{{ route('admin.grades.subject-entry-status.remind') }}">
                            @csrf
                            <input type="hidden" name="staff_ids[]" value="{{ $te['staff']->id }}">
                            <input type="hidden" name="term_id"     value="{{ $termId ?? '' }}">
                            <input type="hidden" name="year_id"     value="{{ $yearId ?? '' }}">
                            @foreach(array_unique($combos) as $combo)
                            <input type="hidden" name="pending_combos[{{ $te['staff']->id }}][]" value="{{ $combo }}">
                            @endforeach
                            <button type="submit"
                                    class="inline-flex items-center gap-1 text-xs font-semibold text-primary-600 dark:text-primary-400
                                           hover:text-primary-700 border border-primary-200 dark:border-primary-500/30
                                           px-2.5 py-1 rounded-lg hover:bg-primary-50 dark:hover:bg-primary-500/10 transition-colors">
                                <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                          d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                                </svg>
                                Remind
                            </button>
                        </form>
                        @elseif($te['pending'] > 0)
                        <span class="text-[10px] text-gray-300 dark:text-gray-600" title="No phone number on record">—</span>
                        @endif
                    </td>
                    @endcan
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>{{-- end collapsible table --}}

    {{-- ── Sticky bulk action bar ── --}}
    @can('send_sms')
    @if(count($remindableIds) > 0)
    <div x-show="selected.length > 0" x-cloak x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 translate-y-2" x-transition:enter-end="opacity-0 translate-y-0"
         class="sticky bottom-0 z-20 bg-white dark:bg-gray-800 border-t border-gray-100 dark:border-white/5
                px-6 py-3 flex flex-wrap items-center justify-between gap-3 shadow-lg">
        <p class="text-sm text-gray-700 dark:text-gray-300">
            <span class="font-bold text-primary-600 dark:text-primary-400" x-text="selected.length"></span>
            <span x-text="selected.length === 1 ? ' teacher selected' : ' teachers selected'"></span>
        </p>
        <div class="flex flex-wrap items-center gap-3" x-data="{ editMsg: false }">
            <div>
                <button @click="editMsg = !editMsg"
                        class="text-xs text-gray-400 hover:text-gray-600 dark:hover:text-gray-300 underline transition-colors">
                    <span x-text="editMsg ? 'Hide message' : 'Customise message'"></span>
                </button>
                <div x-show="editMsg" x-collapse x-cloak class="mt-2 space-y-1.5">
                    <textarea id="bulk-remind-msg-edit"
                              rows="3" maxlength="320"
                              class="form-input text-xs w-72 resize-none font-mono"
                              @input="document.getElementById('bulk-remind-msg').value = $event.target.value"
                              placeholder="Use placeholders: {name} {count} {subjects} {deadline} {school} {term}">{{ $defaultMsg }}</textarea>
                    <div class="flex flex-wrap gap-1">
                        @foreach(['{name}'=>'First name','{count}'=>'No. pending','{subjects}'=>'Subject list','{deadline}'=>'Term deadline','{school}'=>'School name','{term}'=>'Term & year'] as $ph => $hint)
                        <button type="button"
                                @click="
                                    const ta = document.getElementById('bulk-remind-msg-edit');
                                    const pos = ta.selectionStart;
                                    const ph = '{{ $ph }}';
                                    ta.value = ta.value.slice(0,pos) + ph + ta.value.slice(pos);
                                    document.getElementById('bulk-remind-msg').value = ta.value;
                                    ta.focus(); ta.selectionStart = ta.selectionEnd = pos + ph.length;
                                "
                                class="text-[10px] px-1.5 py-0.5 rounded bg-gray-100 dark:bg-white/10 text-gray-600 dark:text-gray-300 hover:bg-primary-100 dark:hover:bg-primary-500/20 hover:text-primary-700 dark:hover:text-primary-400 transition-colors font-mono cursor-pointer"
                                title="{{ $hint }}">{{ $ph }}</button>
                        @endforeach
                    </div>
                    <p class="text-[10px] text-gray-400">Click a placeholder to insert it at the cursor. Each SMS is personalised per recipient.</p>
                </div>
            </div>
            <button @click="selected = []" class="btn-secondary text-xs">Clear</button>
            <button @click="submitBulk()"
                    class="btn-primary text-xs inline-flex items-center gap-1.5">
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                </svg>
                Send Reminders (<span x-text="selected.length"></span>)
            </button>
        </div>
    </div>
    @endif
    @endcan

</div>
@endif

{{-- Subject cards — grouped by DEPARTMENT for admin/HOD, flat for others --}}
@if(isset($subjectData) && count($subjectData) > 0)
@php
    $showDeptGroups = ($isAdmin ?? false) || ($isHod ?? false);
    $subjectsByDept = $showDeptGroups
        ? collect($subjectData)->groupBy(fn($sd) => $sd['subject']->department?->id ?? 0)
        : collect();
    $worstDeptPct = $showDeptGroups
        ? $subjectsByDept->map(fn($grp) => $grp->sum('enrolled') > 0 ? (int) round($grp->sum('entered') / $grp->sum('enrolled') * 100) : 0)
          ->filter(fn($pct) => $pct > 0 && $pct < 100)->min()
        : null;
@endphp

{{-- Header + Expand/Collapse all --}}
<div class="flex items-center justify-between" x-data>
    <p class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide">
        {{ count($subjectData) }} {{ count($subjectData) === 1 ? 'Subject' : 'Subjects' }}
    </p>
    @if($showDeptGroups)
    <div class="flex items-center gap-3">
        <button @click="$dispatch('expand-all')" class="text-xs text-gray-500 dark:text-gray-400 hover:text-primary-600 dark:hover:text-primary-400 font-medium transition-colors">Expand All</button>
        <span class="text-gray-300 dark:text-gray-600">·</span>
        <button @click="$dispatch('collapse-all')" class="text-xs text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-200 font-medium transition-colors">Collapse All</button>
    </div>
    @endif
</div>

@if($showDeptGroups)
{{-- Department accordion → subjects within --}}
@foreach($subjectsByDept as $deptId => $deptSubjects)
@php
    $deptName     = $deptSubjects->first()['subject']->department?->name ?? 'No Department';
    $deptEnrolled = $deptSubjects->sum('enrolled');
    $deptEntered  = $deptSubjects->sum('entered');
    $deptPct      = $deptEnrolled > 0 ? (int) round($deptEntered / $deptEnrolled * 100) : 0;
    $deptColor    = $deptPct >= 80 ? 'emerald' : ($deptPct >= 40 ? 'amber' : 'red');
@endphp
<div x-data="{ open: false }" @expand-all.window="open=true" @collapse-all.window="open=false" class="space-y-3">
    <button @click="open=!open" type="button"
            class="w-full flex items-center justify-between gap-4 px-5 py-3.5 border border-gray-200 dark:border-white/10 rounded-xl transition-colors"
            :class="open ? 'bg-primary-50 dark:bg-primary-500/10 border-primary-200 dark:border-primary-500/20' : 'bg-gray-50 dark:bg-white/[0.03] hover:bg-gray-100 dark:hover:bg-white/[0.05]'">
        <div class="flex items-center gap-3 min-w-0">
            <svg :class="open ? 'rotate-90 text-primary-500' : 'text-gray-400'" class="w-4 h-4 flex-shrink-0 transition-all duration-150" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
            </svg>
            <span class="font-semibold text-sm truncate" :class="open ? 'text-primary-700 dark:text-primary-400' : 'text-gray-800 dark:text-gray-200'">{{ $deptName }}</span>
            <span class="text-xs text-gray-400 flex-shrink-0">{{ $deptSubjects->count() }} {{ $deptSubjects->count() === 1 ? 'subject' : 'subjects' }}</span>
        </div>
        <div class="flex items-center gap-3 flex-shrink-0">
            <div class="w-24 h-1.5 bg-gray-200 dark:bg-gray-700 rounded-full overflow-hidden hidden sm:block">
                <div class="h-full rounded-full bg-{{ $deptColor }}-500" style="width:{{ $deptPct }}%"></div>
            </div>
            <span class="text-sm font-bold text-{{ $deptColor }}-600 dark:text-{{ $deptColor }}-400">{{ $deptPct }}%</span>
            <span class="text-xs text-gray-400 hidden sm:block">{{ number_format($deptEntered) }}/{{ number_format($deptEnrolled) }}</span>
        </div>
    </button>
    <div x-show="open" x-collapse class="space-y-4">
        @foreach($deptSubjects as $sd)
            @include('admin.grades.partials._subject-card', ['sd' => $sd, 'labels' => $labels ?? [], 'autoOpen' => false])
        @endforeach
    </div>
</div>
@endforeach

@else
{{-- Flat list for coordinator / class teacher / subject teacher --}}
@forelse($subjectData as $sd)
    @include('admin.grades.partials._subject-card', ['sd' => $sd, 'labels' => $labels ?? [], 'autoOpen' => false])
@empty
<div class="card text-center py-14">
    <p class="text-sm text-gray-400">No teaching assignments found for this term.</p>
</div>
@endforelse
@endif

@else
<div class="card text-center py-14">
    <p class="text-sm text-gray-400">No subjects found for the selected filters.</p>
</div>
@endif

<script>
// Set collapsed state on load
document.addEventListener('DOMContentLoaded', function () {
    var chevron = document.getElementById('teacher-overview-chevron');
    var hint    = document.getElementById('teacher-overview-hint');
    var header  = document.getElementById('teacher-overview-header');
    if (chevron) chevron.style.transform = 'rotate(-90deg)';
    if (hint)    hint.style.display = 'inline';
    if (header)  header.style.borderBottom = 'none';
});

function toggleTeacherOverview() {
    var body    = document.getElementById('teacher-overview-body');
    var chevron = document.getElementById('teacher-overview-chevron');
    var hint    = document.getElementById('teacher-overview-hint');
    var header  = document.getElementById('teacher-overview-header');
    if (!body) return;
    var isOpen = body.style.display !== 'none';
    body.style.display        = isOpen ? 'none' : '';
    chevron.style.transform   = isOpen ? 'rotate(-90deg)' : 'rotate(0deg)';
    hint.style.display        = isOpen ? 'inline' : 'none';
    header.style.borderBottom = isOpen ? 'none' : '';
}
</script>

@endif {{-- end superAdminNoSchool guard --}}