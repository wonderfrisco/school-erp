@extends('layouts.app')
@section('page_title', 'Fee Schedules')
@section('breadcrumb')
    <a href="{{ route('admin.finance.index') }}" class="hover:text-primary-600">Finance</a>
    <span class="mx-2">/</span><span>Fee Schedules</span>
@endsection

@section('content')
<div class="space-y-6">

{{-- ── Gradient header ── --}}
<div class="flex flex-wrap items-start justify-between gap-4">
    <div class="flex items-center gap-4">
        <div class="w-12 h-12 rounded-2xl flex items-center justify-center shadow-sm flex-shrink-0"
             style="background:linear-gradient(135deg,#7c3aed,#a78bfa)">
            <svg class="w-6 h-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 11h.01M12 11h.01M15 11h.01M4 19h16a2 2 0 002-2V7a2 2 0 00-2-2H4a2 2 0 00-2 2v10a2 2 0 002 2z"/>
            </svg>
        </div>
        <div>
            <h1 class="text-2xl font-extrabold text-gray-900 dark:text-white leading-tight">Fee Schedules</h1>
            <p class="text-sm text-gray-400 mt-0.5">Define fees per class per term.</p>
        </div>
    </div>
    <div class="flex items-center gap-2">
        <a href="{{ route('admin.finance.fee-categories') }}"
           class="inline-flex items-center gap-1.5 text-xs font-semibold px-3.5 py-2 rounded-xl
                  bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700
                  text-gray-500 dark:text-gray-400 hover:border-gray-300 transition-colors shadow-sm">
            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
            </svg>
            Manage Fee Types
        </a>
    </div>
</div>

{{-- Flash messages --}}
@if(session('success'))
<div class="flex items-center gap-2 px-4 py-3 rounded-xl
            bg-emerald-50 dark:bg-emerald-900/20 border border-emerald-200 dark:border-emerald-800
            text-emerald-700 dark:text-emerald-400 text-sm font-medium">
    <svg class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
    </svg>
    {{ session('success') }}
</div>
@endif
@if($errors->any())
<div class="px-4 py-3 rounded-xl bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 text-sm text-red-700 dark:text-red-400">
    {{ $errors->first() }}
</div>
@endif

{{-- ── Year / Term filter ── --}}
<div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm overflow-hidden">
    <div class="h-1" style="background:linear-gradient(to right,#7c3aed,#a78bfa)"></div>
    <form method="GET" class="p-5"
          x-data="{
              yearId: '{{ $yearId }}',
              termId: '{{ $selectedTerm?->id }}',
              allTerms: {{ $termsJson }},
              get filteredTerms() {
                  if (!this.yearId) return this.allTerms;
                  return this.allTerms.filter(t => String(t.year_id) === String(this.yearId));
              },
              onYearChange() {
                  const match = this.filteredTerms.find(t => t.active) ?? this.filteredTerms[0];
                  this.termId = match ? String(match.id) : '';
                  this.$nextTick(() => this.$refs.form.submit());
              }
          }" x-ref="form">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div class="space-y-1">
                <label class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Academic Year</label>
                <select name="year_id" class="form-input w-full text-sm"
                        x-model="yearId" @change="onYearChange()">
                    @foreach($academicYears as $y)
                    <option value="{{ $y->id }}">{{ $y->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="space-y-1">
                <label class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Term</label>
                <select name="term_id" class="form-input w-full text-sm"
                        x-model="termId" @change="$refs.form.submit()">
                    <option value="">Select term…</option>
                    <template x-for="t in filteredTerms" :key="t.id">
                        <option :value="t.id" x-text="t.name" :selected="String(t.id) === String(termId)"></option>
                    </template>
                </select>
            </div>
        </div>
    </form>
</div>

@if($selectedTerm)

{{-- ── Add + Copy actions ── --}}
@can('manage_finance')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-4">

    {{-- Add schedule --}}
    <div class="lg:col-span-2 bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm overflow-hidden"
         x-data="{ open: false }">
        <div class="h-1" style="background:linear-gradient(to right,#7c3aed,#a78bfa)"></div>
        <div class="p-5">
            <button @click="open = !open"
                    class="flex items-center gap-2 text-sm font-bold w-full"
                    style="color:#7c3aed">
                <div class="w-6 h-6 rounded-lg flex items-center justify-center flex-shrink-0"
                     style="background:rgba(124,58,237,0.1)">
                    <svg class="w-3.5 h-3.5" style="color:#7c3aed" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
                    </svg>
                </div>
                Add Fee Schedule
                <svg class="w-4 h-4 ml-auto transition-transform" :class="open ? 'rotate-180' : ''"
                     style="color:#7c3aed" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                </svg>
            </button>
            <div x-show="open" x-cloak class="mt-4 pt-4" style="border-top:1px solid rgba(124,58,237,0.12)">
                <form method="POST" action="{{ route('admin.finance.fee-schedules.store') }}"
                      class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    @csrf
                    <input type="hidden" name="term_id"          value="{{ $selectedTerm->id }}">
                    <input type="hidden" name="academic_year_id" value="{{ $selectedTerm->academic_year_id }}">
                    <div class="space-y-1">
                        <label class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">
                            Fee Type <span class="text-red-500">*</span>
                        </label>
                        <select name="fee_category_id" required class="form-input w-full text-sm">
                            <option value="">Select type…</option>
                            @foreach($feeCategories as $cat)
                            <option value="{{ $cat->id }}">{{ $cat->name }}{{ $cat->is_compulsory ? ' ★' : '' }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="space-y-1">
                        <label class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">
                            Class <span class="text-gray-400 font-normal normal-case">(blank = all classes)</span>
                        </label>
                        <select name="class_id" class="form-input w-full text-sm">
                            <option value="">All Classes</option>
                            @foreach($classes as $cls)
                            <option value="{{ $cls->id }}">{{ $cls->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="space-y-1">
                        <label class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">
                            Amount ({{ school_currency() }}) <span class="text-red-500">*</span>
                        </label>
                        <input type="number" name="amount" step="0.01" min="0.01" required
                               placeholder="0.00" class="form-input w-full text-sm">
                    </div>
                    <div class="space-y-1">
                        <label class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Due Date</label>
                        <input type="date" name="due_date" class="form-input w-full text-sm">
                    </div>
                    <div class="sm:col-span-2 flex gap-2 justify-end pt-1">
                        <button type="button" @click="open=false" class="btn-secondary text-sm">Cancel</button>
                        <button type="submit"
                                class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-sm font-bold text-white"
                                style="background:linear-gradient(135deg,#7c3aed,#a78bfa)">
                            Add Schedule
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Copy from another term --}}
    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm overflow-hidden"
         x-data="{
             open: false,
             allTerms: {{ $termsJson }},
             currentTermId: {{ $selectedTerm->id }},
             yearId: '',
             termId: '',
             get filteredTerms() {
                 if (!this.yearId) return [];
                 return this.allTerms.filter(t =>
                     t.id !== this.currentTermId &&
                     String(t.year_id) === String(this.yearId)
                 );
             }
         }">
        <div class="h-1" style="background:linear-gradient(to right,#6366f1,#818cf8)"></div>
        <div class="p-5">
            <button @click="open = !open"
                    class="flex items-center gap-2 text-sm font-bold w-full"
                    style="color:#6366f1">
                <div class="w-6 h-6 rounded-lg flex items-center justify-center flex-shrink-0"
                     style="background:rgba(99,102,241,0.1)">
                    <svg class="w-3.5 h-3.5" style="color:#6366f1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/>
                    </svg>
                </div>
                Copy from Term
                <svg class="w-4 h-4 ml-auto transition-transform" :class="open ? 'rotate-180' : ''"
                     style="color:#6366f1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                </svg>
            </button>
            <div x-show="open" x-cloak class="mt-4 pt-4 space-y-3" style="border-top:1px solid rgba(99,102,241,0.12)">
                <p class="text-xs text-gray-500 dark:text-gray-400">
                    Copy all fee schedules from a previous term into
                    <strong class="text-gray-700 dark:text-gray-300">{{ $selectedTerm->name }}</strong>.
                    Existing entries are skipped.
                </p>
                <form method="POST" action="{{ route('admin.finance.fee-schedules.copy') }}">
                    @csrf
                    <input type="hidden" name="to_term_id" value="{{ $selectedTerm->id }}">
                    <div class="space-y-3 mb-4">
                        {{-- Academic Year --}}
                        <div class="space-y-1">
                            <label class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Academic Year</label>
                            <select x-model="yearId" @change="termId = ''" class="form-input w-full text-sm">
                                <option value="">Select academic year…</option>
                                @foreach($academicYears as $y)
                                <option value="{{ $y->id }}">{{ $y->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        {{-- Term (filtered by year) --}}
                        <div class="space-y-1">
                            <label class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Term</label>
                            <select name="from_term_id" x-model="termId" required
                                    class="form-input w-full text-sm"
                                    :disabled="!yearId || filteredTerms.length === 0">
                                <option value="" x-text="!yearId ? 'Select a year first…' : (filteredTerms.length === 0 ? 'No terms in this year' : 'Select term…')"></option>
                                <template x-for="t in filteredTerms" :key="t.id">
                                    <option :value="t.id" x-text="t.name"></option>
                                </template>
                            </select>
                        </div>
                    </div>
                    <button type="submit"
                            :disabled="!termId"
                            class="w-full inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-xl
                                   text-sm font-bold text-white transition-opacity"
                            :class="termId ? 'opacity-100' : 'opacity-40 cursor-not-allowed'"
                            style="background:linear-gradient(135deg,#6366f1,#818cf8)">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/>
                        </svg>
                        Copy Schedules
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
@endcan

{{-- ── Schedules table ── --}}
@if($schedules->isNotEmpty())
<div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm overflow-hidden">
    <div class="h-1" style="background:linear-gradient(to right,#7c3aed,#a78bfa)"></div>
    <div class="px-5 py-3.5 border-b border-gray-100 dark:border-white/[0.06] flex items-center justify-between">
        <div>
            <h2 class="text-sm font-bold text-gray-900 dark:text-white">
                {{ $selectedTerm->name }} &mdash; {{ $selectedTerm->academicYear?->name }}
            </h2>
            @if($selectedTerm->start_date && $selectedTerm->end_date)
            <p class="text-xs text-gray-400 mt-0.5">
                {{ $selectedTerm->start_date->format('d M') }} – {{ $selectedTerm->end_date->format('d M Y') }}
            </p>
            @endif
        </div>
        <div class="text-right">
            <p class="text-xs font-semibold text-gray-500">
                {{ $schedules->count() }} {{ Str::plural('entry', $schedules->count()) }}
            </p>
            <p class="text-sm font-bold" style="color:#7c3aed">
                {{ school_currency() }} {{ number_format($schedules->sum('amount'), 2) }}
            </p>
        </div>
    </div>
    <div class="overflow-x-auto">
        <table class="school-table">
            <thead>
                <tr>
                    <th>Fee Type</th>
                    <th>Class</th>
                    <th class="text-right">Amount ({{ school_currency() }})</th>
                    <th class="text-center hidden sm:table-cell">Due Date</th>
                    @can('manage_finance')<th class="text-right">Actions</th>@endcan
                </tr>
            </thead>
            <tbody>
                @foreach($schedules as $sch)
                <tr x-data="{ editing: false }" class="hover:bg-gray-50/60 dark:hover:bg-white/[0.02] transition-colors">
                    <td>
                        <p class="font-semibold text-gray-900 dark:text-white text-sm">
                            {{ $sch->feeCategory?->name }}
                        </p>
                        @if($sch->feeCategory?->is_compulsory)
                        <span class="text-[10px] font-bold px-1.5 py-0.5 rounded-full"
                              style="background:rgba(5,150,105,0.1);color:#059669">Compulsory</span>
                        @else
                        <span class="text-[10px] font-bold px-1.5 py-0.5 rounded-full bg-gray-100 dark:bg-gray-700 text-gray-400">Optional</span>
                        @endif
                    </td>
                    <td>
                        @if($sch->class)
                        <span class="text-sm text-gray-600 dark:text-gray-400">{{ $sch->class->name }}</span>
                        @else
                        <span class="text-[10px] font-bold px-2 py-0.5 rounded-full"
                              style="background:rgba(99,102,241,0.1);color:#6366f1">All Classes</span>
                        @endif
                    </td>
                    <td class="text-right">
                        <span class="font-bold text-gray-900 dark:text-white" x-show="!editing">
                            {{ number_format($sch->amount, 2) }}
                        </span>
                        <div x-show="editing" x-cloak>
                            <form method="POST" action="{{ route('admin.finance.fee-schedules.update', $sch) }}"
                                  class="flex gap-1 justify-end items-center flex-wrap">
                                @csrf @method('PUT')
                                <input type="number" name="amount" value="{{ $sch->amount }}"
                                       step="0.01" required class="form-input text-xs w-24 text-right">
                                <input type="date" name="due_date" value="{{ $sch->due_date?->format('Y-m-d') }}"
                                       class="form-input text-xs w-32">
                                <button type="submit" class="btn-primary text-xs">Save</button>
                                <button type="button" @click="editing=false" class="btn-secondary text-xs">Cancel</button>
                            </form>
                        </div>
                    </td>
                    <td class="text-center text-xs text-gray-400 hidden sm:table-cell">
                        {{ $sch->due_date?->format('d M Y') ?? '—' }}
                    </td>
                    @can('manage_finance')
                    <td class="text-right">
                        <div class="flex items-center justify-end gap-0.5" x-show="!editing">
                            <button @click="editing=true" title="Edit amount / due date"
                                    class="w-7 h-7 rounded-lg flex items-center justify-center text-gray-400
                                           hover:text-blue-600 hover:bg-blue-50 dark:hover:bg-blue-900/20 transition-colors">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                          d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/>
                                </svg>
                            </button>
                            <form method="POST" action="{{ route('admin.finance.fee-schedules.destroy', $sch) }}" class="contents">
                                @csrf @method('DELETE')
                                <button type="button" title="Remove from schedule"
                                        onclick="swalSubmit(this,'Remove Fee','Remove {{ addslashes($sch->feeCategory?->name) }} from schedule?','Yes, Remove',true)"
                                        class="w-7 h-7 rounded-lg flex items-center justify-center text-gray-400
                                               hover:text-red-600 hover:bg-red-50 dark:hover:bg-red-900/20 transition-colors">
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                              d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                    </svg>
                                </button>
                            </form>
                        </div>
                    </td>
                    @endcan
                </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr style="background:rgba(124,58,237,0.04)">
                    <td colspan="2" class="font-bold text-xs uppercase tracking-wider text-gray-400">
                        {{ $schedules->count() }} {{ Str::plural('entry', $schedules->count()) }}
                    </td>
                    <td class="text-right font-bold text-sm" style="color:#7c3aed">
                        {{ school_currency() }} {{ number_format($schedules->sum('amount'), 2) }}
                    </td>
                    <td class="hidden sm:table-cell"></td>
                    @can('manage_finance')<td></td>@endcan
                </tr>
            </tfoot>
        </table>
    </div>
</div>
@else
<div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm p-0 overflow-hidden">
    <div class="h-1" style="background:linear-gradient(to right,#7c3aed,#a78bfa)"></div>
    <div class="flex flex-col items-center justify-center py-16">
        <div class="w-14 h-14 rounded-2xl flex items-center justify-center mb-3"
             style="background:rgba(124,58,237,0.07)">
            <svg class="w-7 h-7" style="color:#7c3aed;opacity:0.4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                      d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 11h.01M12 11h.01M15 11h.01M4 19h16a2 2 0 002-2V7a2 2 0 00-2-2H4a2 2 0 00-2 2v10a2 2 0 002 2z"/>
            </svg>
        </div>
        <p class="text-sm font-medium text-gray-600 dark:text-gray-400">
            No fee schedules for {{ $selectedTerm->name }}
        </p>
        <p class="text-xs text-gray-400 mt-1">Add one above or copy from a previous term.</p>
    </div>
</div>
@endif

@else
{{-- No term selected --}}
<div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm overflow-hidden">
    <div class="h-1" style="background:linear-gradient(to right,#7c3aed,#a78bfa)"></div>
    <div class="flex flex-col items-center justify-center py-16">
        <div class="w-14 h-14 rounded-2xl flex items-center justify-center mb-3"
             style="background:rgba(124,58,237,0.07)">
            <svg class="w-7 h-7" style="color:#7c3aed;opacity:0.4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                      d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
            </svg>
        </div>
        <p class="text-sm font-medium text-gray-600 dark:text-gray-400">Select a term to view fee schedules</p>
        <p class="text-xs text-gray-400 mt-1">Use the filter above to choose an academic year and term.</p>
    </div>
</div>
@endif

</div>
@endsection
