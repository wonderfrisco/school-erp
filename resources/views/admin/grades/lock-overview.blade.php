@extends('layouts.app')
@section('page_title', 'Lock Overview')

@section('breadcrumb')
    <a href="{{ route('admin.grades.index') }}" class="hover:text-emerald-600">Grades</a>
    <span class="mx-2">/</span>
    <span class="text-gray-700 dark:text-gray-300">Lock Overview</span>
@endsection

@section('content')
<div class="space-y-5"
     x-data="{
         selected: [],                              {{-- array of 'classId:subjectId' strings --}}
         showUnlockBar: false,
         unlockJustification: '',

         toggle(key) {
             const i = this.selected.indexOf(key);
             i === -1 ? this.selected.push(key) : this.selected.splice(i, 1);
         },
         isSelected(key) { return this.selected.includes(key); },

         toggleClass(keys) {
             const allIn = keys.every(k => this.selected.includes(k));
             if (allIn) {
                 this.selected = this.selected.filter(k => !keys.includes(k));
             } else {
                 keys.forEach(k => { if (!this.selected.includes(k)) this.selected.push(k); });
             }
         },
         allClassSelected(keys) { return keys.length > 0 && keys.every(k => this.selected.includes(k)); },
         someClassSelected(keys) { return keys.some(k => this.selected.includes(k)) && !this.allClassSelected(keys); },

         get lockableSelected() { return this.selected.filter(k => !k.startsWith('locked:')); },
         get unlockableSelected() { return this.selected.filter(k => k.startsWith('locked:')); },

         // Build a plain array of {class_id, subject_id} objects from selected keys
         buildPairs(keys) {
             return keys.map(k => {
                 const parts = k.replace(/^locked:/, '').split(':');
                 return { class_id: parseInt(parts[0]), subject_id: parseInt(parts[1]) };
             });
         },

         submitLock() {
             const keys = this.lockableSelected;
             if (!keys.length) return;
             _showModal({
                 title: 'Lock ' + keys.length + ' subject' + (keys.length !== 1 ? 's' : '') + '?',
                 text: 'Locked grades cannot be edited without headmaster approval.',
                 confirmText: 'Yes, lock',
             }).then(ok => {
                 if (!ok) return;
                 // Encode as JSON — no dynamic field-name indexing needed
                 document.getElementById('lock-selections-json').value
                     = JSON.stringify(this.buildPairs(keys));
                 document.getElementById('bulk-lock-form').submit();
             });
         },

         submitUnlock() {
             const keys = this.unlockableSelected;
             if (!keys.length) return;
             if (this.unlockJustification.trim().length < 10) {
                 alert('Please provide a reason of at least 10 characters.');
                 return;
             }
             document.getElementById('unlock-selections-json').value
                 = JSON.stringify(this.buildPairs(keys));
             document.getElementById('unlock-justification-hidden').value
                 = this.unlockJustification;
             document.getElementById('bulk-unlock-form').submit();
         },

         clearAll() { this.selected = []; this.showUnlockBar = false; },
     }">

    {{-- Bulk-action forms — selection encoded as JSON in a single field --}}
    <form id="bulk-lock-form" method="POST" action="{{ route('admin.grades.lock') }}" class="hidden">
        @csrf
        <input type="hidden" name="term_id"          value="{{ $termId }}">
        <input type="hidden" name="academic_year_id" value="{{ $yearId }}">
        <input type="hidden" name="_bulk"             value="1">
        <input type="hidden" name="selections_json"  id="lock-selections-json"   value="">
    </form>
    <form id="bulk-unlock-form" method="POST" action="{{ route('admin.grades.unlock') }}" class="hidden">
        @csrf
        <input type="hidden" name="term_id"          value="{{ $termId }}">
        <input type="hidden" name="academic_year_id" value="{{ $yearId }}">
        <input type="hidden" name="justification"    id="unlock-justification-hidden" value="">
        <input type="hidden" name="_bulk"             value="1">
        <input type="hidden" name="selections_json"  id="unlock-selections-json" value="">
    </form>

    {{-- Header --}}
    <div class="flex items-start justify-between gap-3 flex-wrap">
        <div>
            <h1 class="text-xl font-bold text-gray-900 dark:text-white">Lock Overview</h1>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">
                Select subjects to lock or unlock in bulk. Click a class row to expand it.
            </p>
        </div>
    </div>

    {{-- Flash --}}
    @if(session('success'))
    <div x-data="{v:true}" x-show="v" x-init="setTimeout(()=>v=false,4000)"
         class="rounded-xl bg-emerald-50 dark:bg-emerald-900/20 border border-emerald-200 dark:border-emerald-800 px-4 py-3 text-sm text-emerald-700 dark:text-emerald-400 flex items-center gap-2">
        <svg class="w-4 h-4 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
        {{ session('success') }}
    </div>
    @endif
    @if($errors->any())
    <div class="rounded-xl bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 px-4 py-3 text-sm text-red-700 dark:text-red-400">
        {{ $errors->first() }}
    </div>
    @endif

    {{-- Filters --}}
    <div class="card">
        <form method="GET" class="flex flex-wrap gap-4 items-end">
            <div class="flex-1 min-w-40">
                <label class="form-label">Term</label>
                <select name="term_id" class="form-input w-full" onchange="this.form.submit()">
                    <option value="">Select term</option>
                    @foreach($terms as $t)
                    <option value="{{ $t->id }}" {{ $termId == $t->id ? 'selected' : '' }}>
                        {{ $t->name }} — {{ $t->academicYear->name ?? '' }}
                    </option>
                    @endforeach
                </select>
            </div>
            <div class="flex-1 min-w-40">
                <label class="form-label">Academic Year</label>
                <select name="year_id" class="form-input w-full" onchange="this.form.submit()">
                    <option value="">Select year</option>
                    @foreach($years as $y)
                    <option value="{{ $y->id }}" {{ $yearId == $y->id ? 'selected' : '' }}>{{ $y->name }}</option>
                    @endforeach
                </select>
            </div>
        </form>
    </div>

    @if(!$termId || !$yearId)
    <div class="card text-center py-14">
        <svg class="w-10 h-10 text-gray-200 dark:text-gray-700 mx-auto mb-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/>
        </svg>
        <p class="text-sm text-gray-400">Select a term and academic year to view lock status.</p>
    </div>

    @elseif($gradeData->isEmpty())
    <div class="card text-center py-14">
        <svg class="w-10 h-10 text-gray-200 dark:text-gray-700 mx-auto mb-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
        </svg>
        <p class="text-sm font-semibold text-gray-600 dark:text-gray-400">No grades found</p>
        <p class="text-xs text-gray-400 mt-1">No grades have been entered for this term and year yet.</p>
    </div>

    @else

    {{-- Summary stats --}}
    @php
        $allRows     = $gradeData->flatten(1);
        $totalSubj   = $allRows->count();
        $lockedSubj  = $allRows->filter(fn($r) => (int)$r->total > 0 && (int)$r->locked_count >= (int)$r->total)->count();
        $partialSubj = $allRows->filter(fn($r) => (int)$r->locked_count > 0 && (int)$r->locked_count < (int)$r->total)->count();
        $openSubj    = $allRows->filter(fn($r) => (int)$r->locked_count === 0)->count();
    @endphp
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
        <div class="card text-center py-4 border border-gray-100 dark:border-white/8">
            <p class="text-3xl font-extrabold text-gray-900 dark:text-white">{{ $totalSubj }}</p>
            <p class="text-xs font-semibold text-gray-400 uppercase tracking-wide mt-1">Total</p>
        </div>
        <div class="rounded-2xl bg-emerald-50 dark:bg-emerald-500/10 border border-emerald-100 dark:border-emerald-500/20 p-4 text-center">
            <p class="text-3xl font-extrabold text-emerald-700 dark:text-emerald-400">{{ $lockedSubj }}</p>
            <p class="text-xs font-semibold text-gray-400 uppercase tracking-wide mt-1">Locked</p>
        </div>
        <div class="rounded-2xl bg-amber-50 dark:bg-amber-500/10 border border-amber-100 dark:border-amber-500/20 p-4 text-center">
            <p class="text-3xl font-extrabold text-amber-700 dark:text-amber-400">{{ $partialSubj }}</p>
            <p class="text-xs font-semibold text-gray-400 uppercase tracking-wide mt-1">Partial</p>
        </div>
        <div class="rounded-2xl bg-red-50 dark:bg-red-500/10 border border-red-100 dark:border-red-500/20 p-4 text-center">
            <p class="text-3xl font-extrabold text-red-600 dark:text-red-400">{{ $openSubj }}</p>
            <p class="text-xs font-semibold text-gray-400 uppercase tracking-wide mt-1">Open</p>
        </div>
    </div>

    {{-- Per-class cards — COLLAPSED BY DEFAULT --}}
    @foreach($gradeData as $classId => $classRows)
    @php
        $className   = $classRows->first()->class?->name ?? 'Unknown Class';
        $classLocked = $classRows->every(fn($r) => (int)$r->total > 0 && (int)$r->locked_count >= (int)$r->total);
        $classOpen   = $classRows->every(fn($r) => (int)$r->locked_count === 0);
        // Keys for this class: open subjects use 'classId:subjectId', locked use 'locked:classId:subjectId'
        $classKeys = $classRows->map(fn($r) => (int)$r->locked_count >= (int)$r->total && (int)$r->total > 0
            ? "locked:{$classId}:{$r->subject_id}"
            : "{$classId}:{$r->subject_id}"
        )->values()->toArray();
    @endphp
    <div x-data="{ open: false }" class="card p-0 overflow-hidden">

        {{-- Class header (click to expand) --}}
        <div class="px-5 py-3.5 flex items-center gap-3 border-b border-gray-100 dark:border-white/5
                    {{ !$classOpen || !$classLocked ? 'hover:bg-gray-50 dark:hover:bg-white/[0.02]' : '' }} transition-colors">

            {{-- Select-all checkbox for this class --}}
            <input type="checkbox"
                   :checked="allClassSelected({{ json_encode($classKeys) }})"
                   :indeterminate="someClassSelected({{ json_encode($classKeys) }})"
                   @click.stop="toggleClass({{ json_encode($classKeys) }})"
                   class="w-4 h-4 rounded accent-emerald-600 cursor-pointer flex-shrink-0">

            {{-- Expand toggle --}}
            <button @click="open = !open" type="button"
                    class="flex items-center gap-2.5 flex-1 text-left min-w-0">
                <svg :class="open ? 'rotate-90' : ''"
                     class="w-4 h-4 text-gray-400 transition-transform duration-150 flex-shrink-0"
                     fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                </svg>
                <span class="font-bold text-gray-900 dark:text-white text-sm">{{ $className }}</span>
                <span class="text-xs text-gray-400 flex-shrink-0">{{ $classRows->count() }} subject{{ $classRows->count() !== 1 ? 's' : '' }}</span>
            </button>

            {{-- Status badge + Lock All --}}
            <div class="flex items-center gap-2 flex-shrink-0 ml-auto">
                @if($classLocked)
                <span class="inline-flex items-center gap-1 text-[11px] font-bold px-2.5 py-1 rounded-full bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-400">
                    <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M5 9V7a5 5 0 0110 0v2a2 2 0 012 2v5a2 2 0 01-2 2H5a2 2 0 01-2-2v-5a2 2 0 012-2zm8-2v2H7V7a3 3 0 016 0z" clip-rule="evenodd"/></svg>
                    All Locked
                </span>
                @elseif($classOpen)
                <span class="text-[11px] font-bold px-2.5 py-1 rounded-full bg-red-100 text-red-700 dark:bg-red-500/15 dark:text-red-400">All Open</span>
                @else
                <span class="text-[11px] font-bold px-2.5 py-1 rounded-full bg-amber-100 text-amber-700 dark:bg-amber-500/15 dark:text-amber-400">Partial</span>
                @endif

                @if(!$classLocked)
                <form id="lock-class-{{ $classId }}" method="POST" action="{{ route('admin.grades.lock') }}" class="flex-shrink-0">
                    @csrf
                    <input type="hidden" name="class_id"         value="{{ $classId }}">
                    <input type="hidden" name="term_id"          value="{{ $termId }}">
                    <input type="hidden" name="academic_year_id" value="{{ $yearId }}">
                    <button type="button"
                            @click.stop="_showModal({title:'Lock all grades?',html:'Lock <strong>all subjects</strong> for <strong>{{ addslashes($className) }}</strong>?<br><small class=\'text-gray-500\'>Grades cannot be edited without headmaster approval.</small>',confirmText:'Yes, lock all'}).then(ok=>{if(ok)document.getElementById('lock-class-{{ $classId }}').submit()})"
                            class="inline-flex items-center gap-1 text-xs font-semibold px-3 py-1.5 rounded-lg
                                   bg-emerald-600 hover:bg-emerald-700 text-white transition-colors">
                        <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M5 9V7a5 5 0 0110 0v2a2 2 0 012 2v5a2 2 0 01-2 2H5a2 2 0 01-2-2v-5a2 2 0 012-2zm8-2v2H7V7a3 3 0 016 0z" clip-rule="evenodd"/></svg>
                        Lock All
                    </button>
                </form>
                @endif
            </div>
        </div>

        {{-- Subject rows (collapsed by default) --}}
        <div x-show="open" x-collapse>
            <table class="w-full text-sm">
                <thead class="bg-gray-50/70 dark:bg-white/[0.02] border-b border-gray-100 dark:border-white/5">
                    <tr>
                        <th class="px-5 py-2.5 w-8"></th>
                        <th class="px-4 py-2.5 text-left text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Subject</th>
                        <th class="px-4 py-2.5 text-center text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Total</th>
                        <th class="px-4 py-2.5 text-center text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Locked</th>
                        <th class="px-4 py-2.5 text-center text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Status</th>
                        <th class="px-5 py-2.5 text-right text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50 dark:divide-white/[0.04]">
                    @foreach($classRows as $row)
                    @php
                        $rowTotal      = (int)$row->total;
                        $rowLocked     = (int)$row->locked_count;
                        $isFullyLocked = $rowTotal > 0 && $rowLocked >= $rowTotal;
                        $isPartial     = $rowLocked > 0 && !$isFullyLocked;
                        // Key format differs by lock state so the selection bar knows what action to offer
                        $rowKey        = $isFullyLocked
                            ? "locked:{$classId}:{$row->subject_id}"
                            : "{$classId}:{$row->subject_id}";
                    @endphp
                    <tr class="transition-colors"
                        :class="isSelected('{{ $rowKey }}')
                            ? 'bg-emerald-50/60 dark:bg-emerald-500/5'
                            : 'hover:bg-gray-50/40 dark:hover:bg-white/[0.02]'">

                        {{-- Row checkbox --}}
                        <td class="px-5 py-3 w-8">
                            <input type="checkbox"
                                   :checked="isSelected('{{ $rowKey }}')"
                                   @change="toggle('{{ $rowKey }}')"
                                   class="w-4 h-4 rounded accent-emerald-600 cursor-pointer">
                        </td>

                        <td class="px-4 py-3 font-medium text-gray-800 dark:text-gray-200">
                            {{ $row->subject?->name ?? '—' }}
                        </td>
                        <td class="px-4 py-3 text-center text-gray-600 dark:text-gray-400">{{ $rowTotal }}</td>
                        <td class="px-4 py-3 text-center font-semibold {{ $rowLocked > 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-gray-300 dark:text-gray-600' }}">
                            {{ $rowLocked }}
                        </td>
                        <td class="px-4 py-3 text-center">
                            @if($isFullyLocked)
                            <span class="text-[10px] font-bold px-2.5 py-1 rounded-full bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-400">Locked</span>
                            @elseif($isPartial)
                            <span class="text-[10px] font-bold px-2.5 py-1 rounded-full bg-amber-100 text-amber-700 dark:bg-amber-500/15 dark:text-amber-400">Partial</span>
                            @else
                            <span class="text-[10px] font-bold px-2.5 py-1 rounded-full bg-red-100 text-red-700 dark:bg-red-500/15 dark:text-red-400">Open</span>
                            @endif
                        </td>

                        {{-- Per-row quick action (single subject) --}}
                        <td class="px-5 py-3 text-right">
                            @if($isFullyLocked)
                            <div x-data="{ show: false }">
                                <button @click.stop="show = !show" type="button"
                                        class="inline-flex items-center gap-1 text-xs font-semibold px-3 py-1.5 rounded-lg
                                               border border-amber-300 dark:border-amber-500/40 text-amber-700 dark:text-amber-400
                                               hover:bg-amber-50 dark:hover:bg-amber-500/10 transition-colors">
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 11V7a4 4 0 118 0m-4 8v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2z"/></svg>
                                    Unlock
                                </button>
                                <div x-show="show" x-collapse x-cloak class="mt-2 text-left">
                                    <form method="POST" action="{{ route('admin.grades.unlock') }}" class="space-y-2">
                                        @csrf
                                        <input type="hidden" name="class_id"         value="{{ $classId }}">
                                        <input type="hidden" name="term_id"          value="{{ $termId }}">
                                        <input type="hidden" name="academic_year_id" value="{{ $yearId }}">
                                        <input type="hidden" name="subject_ids[]"    value="{{ $row->subject_id }}">
                                        <textarea name="justification" rows="2" minlength="10" required
                                                  class="form-input w-full text-xs resize-none"
                                                  placeholder="Reason for unlocking (min 10 chars)…"></textarea>
                                        <div class="flex gap-2">
                                            <button type="submit"
                                                    class="inline-flex items-center gap-1 text-xs font-semibold px-3 py-1.5 rounded-lg bg-amber-600 hover:bg-amber-700 text-white transition-colors">
                                                Confirm Unlock
                                            </button>
                                            <button type="button" @click="show = false"
                                                    class="text-xs text-gray-500 hover:text-gray-700 px-2">Cancel</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                            @else
                            <form id="lock-row-{{ $classId }}-{{ $row->subject_id }}"
                                  method="POST" action="{{ route('admin.grades.lock') }}" class="inline">
                                @csrf
                                <input type="hidden" name="class_id"         value="{{ $classId }}">
                                <input type="hidden" name="term_id"          value="{{ $termId }}">
                                <input type="hidden" name="academic_year_id" value="{{ $yearId }}">
                                <input type="hidden" name="subject_ids[]"    value="{{ $row->subject_id }}">
                                <button type="button"
                                        @click.stop="_showModal({title:'Lock grades?',html:'Lock <strong>{{ addslashes($row->subject?->name ?? '') }}</strong> in <strong>{{ addslashes($className) }}</strong>?<br><small class=\'text-gray-500\'>Grades cannot be edited without headmaster approval.</small>',confirmText:'Yes, lock'}).then(ok=>{if(ok)document.getElementById('lock-row-{{ $classId }}-{{ $row->subject_id }}').submit()})"
                                        class="inline-flex items-center gap-1 text-xs font-semibold px-3 py-1.5 rounded-lg
                                               bg-emerald-50 hover:bg-emerald-100 dark:bg-emerald-500/10 dark:hover:bg-emerald-500/20
                                               text-emerald-700 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-500/30
                                               transition-colors">
                                    <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M5 9V7a5 5 0 0110 0v2a2 2 0 012 2v5a2 2 0 01-2 2H5a2 2 0 01-2-2v-5a2 2 0 012-2zm8-2v2H7V7a3 3 0 016 0z" clip-rule="evenodd"/></svg>
                                    Lock
                                </button>
                            </form>
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @endforeach

    @endif

    {{-- ── Sticky bulk-action bar — appears when rows are selected ── --}}
    <div x-show="selected.length > 0" x-cloak
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 translate-y-3"
         x-transition:enter-end="opacity-100 translate-y-0"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100 translate-y-0"
         x-transition:leave-end="opacity-0 translate-y-3"
         class="fixed bottom-6 left-1/2 -translate-x-1/2 z-50
                bg-white dark:bg-gray-800 border border-gray-200 dark:border-white/10
                rounded-2xl shadow-2xl px-5 py-3.5
                flex flex-wrap items-center gap-4 min-w-80 max-w-xl">

        {{-- Count --}}
        <p class="text-sm text-gray-700 dark:text-gray-300 flex-shrink-0">
            <span class="font-bold text-emerald-600 dark:text-emerald-400" x-text="selected.length"></span>
            <span x-text="selected.length === 1 ? ' subject selected' : ' subjects selected'"></span>
        </p>

        <div class="flex flex-wrap items-end gap-3 flex-1">
            {{-- Lock selected (only shown if any lockable items selected) --}}
            <template x-if="lockableSelected.length > 0">
                <button @click="submitLock()" type="button"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-semibold
                               bg-emerald-600 hover:bg-emerald-700 text-white transition-colors flex-shrink-0">
                    <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M5 9V7a5 5 0 0110 0v2a2 2 0 012 2v5a2 2 0 01-2 2H5a2 2 0 01-2-2v-5a2 2 0 012-2zm8-2v2H7V7a3 3 0 016 0z" clip-rule="evenodd"/></svg>
                    Lock (<span x-text="lockableSelected.length"></span>)
                </button>
            </template>

            {{-- Unlock selected (only shown if any locked items selected) --}}
            <template x-if="unlockableSelected.length > 0">
                <div class="flex flex-col gap-1.5 flex-1 min-w-48">
                    <textarea x-model="unlockJustification" rows="2" maxlength="500"
                              class="form-input text-xs resize-none w-full"
                              placeholder="Unlock reason (min 10 chars)…"
                              @click.stop></textarea>
                    <button @click="submitUnlock()" type="button"
                            :disabled="unlockJustification.trim().length < 10"
                            class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-semibold
                                   bg-amber-600 hover:bg-amber-700 disabled:opacity-40 disabled:cursor-not-allowed text-white transition-colors">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 11V7a4 4 0 118 0m-4 8v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2z"/></svg>
                        Unlock (<span x-text="unlockableSelected.length"></span>)
                    </button>
                </div>
            </template>
        </div>

        {{-- Clear --}}
        <button @click="clearAll()" type="button"
                class="text-xs text-gray-400 hover:text-gray-600 dark:hover:text-gray-300 transition-colors flex-shrink-0">
            &times; Clear
        </button>
    </div>

</div>
@endsection
