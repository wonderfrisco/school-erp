@extends('layouts.app')
@section('page_title', 'School Holidays')

@section('breadcrumb')
    <a href="{{ route('admin.attendance.index') }}" class="hover:text-primary-600">Attendance</a>
    <span class="mx-2">/</span>
    <span>Holidays</span>
@endsection

@section('content')
<div class="space-y-6"
     x-data="{
         yearId: '{{ $yearId }}',
         termId: '{{ $termId }}',
         allTerms: {{ $termsJson }},
         get filteredTerms() {
             if (!this.yearId) return this.allTerms;
             return this.allTerms.filter(t => String(t.year_id) === String(this.yearId));
         },
         onYearChange() {
             const match = this.filteredTerms.find(t => t.active) ?? this.filteredTerms[0];
             this.termId = match ? String(match.id) : '';
             this.$nextTick(() => this.$refs.filterForm.submit());
         }
     }">

{{-- ── Header ── --}}
<div class="flex flex-wrap items-start justify-between gap-4">
    <div class="flex items-center gap-4">
        <div class="w-12 h-12 rounded-2xl flex items-center justify-center shadow-sm flex-shrink-0"
             style="background:linear-gradient(135deg,#0891b2,#0ea5e9)">
            <svg class="w-6 h-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
            </svg>
        </div>
        <div>
            <h1 class="text-2xl font-extrabold text-gray-900 dark:text-white leading-tight">School Holidays</h1>
            <p class="text-sm text-gray-400 mt-0.5">Holidays are excluded from the attendance denominator.</p>
        </div>
    </div>
    <a href="{{ route('admin.attendance.index') }}"
       class="inline-flex items-center gap-1.5 text-xs font-semibold px-3.5 py-2 rounded-xl
              bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700
              text-gray-500 dark:text-gray-400 hover:border-gray-300 transition-colors shadow-sm">
        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
        </svg>
        Attendance
    </a>
</div>

{{-- ── Filter card ── --}}
<div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm overflow-hidden">
    <div class="h-1" style="background:linear-gradient(to right,#0891b2,#0ea5e9)"></div>
    <form method="GET" x-ref="filterForm" class="p-5">
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="space-y-1">
                <label class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Academic Year</label>
                <select name="year_id" class="form-input w-full text-sm"
                        x-model="yearId" @change="onYearChange()">
                    <option value="">All Years</option>
                    @foreach($academicYears as $y)
                    <option value="{{ $y->id }}" {{ $yearId == $y->id ? 'selected' : '' }}>{{ $y->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="space-y-1">
                <label class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Term</label>
                <select name="term_id" class="form-input w-full text-sm"
                        x-model="termId" @change="$refs.filterForm.submit()">
                    <option value="">Select term…</option>
                    <template x-for="t in filteredTerms" :key="t.id">
                        <option :value="t.id" x-text="t.name" :selected="String(t.id) === String(termId)"></option>
                    </template>
                </select>
            </div>
            @if($term)
            <div class="flex items-end">
                <div class="flex items-center gap-3 px-4 py-2.5 rounded-xl w-full
                            bg-cyan-50 dark:bg-cyan-900/20 border border-cyan-200 dark:border-cyan-800">
                    <div class="w-8 h-8 rounded-lg flex items-center justify-center flex-shrink-0"
                         style="background:rgba(8,145,178,.15)">
                        <svg class="w-4 h-4" style="color:#0891b2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                        </svg>
                    </div>
                    <div>
                        <p class="text-lg font-extrabold leading-tight" style="color:#0891b2">{{ $holidays->count() }}</p>
                        <p class="text-[10px] text-gray-500 dark:text-gray-400 font-medium">
                            {{ Str::plural('Holiday', $holidays->count()) }} this term
                        </p>
                    </div>
                </div>
            </div>
            @endif
        </div>
    </form>
</div>

@if(!$term)
{{-- ── No term selected ── --}}
<div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm overflow-hidden">
    <div class="flex flex-col items-center justify-center py-16">
        <div class="w-14 h-14 rounded-2xl flex items-center justify-center mb-3" style="background:rgba(8,145,178,.08)">
            <svg class="w-7 h-7" style="color:#0891b2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                      d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
            </svg>
        </div>
        <p class="text-sm font-medium text-gray-600 dark:text-gray-400">Select a term to manage holidays</p>
        <p class="text-xs text-gray-400 mt-1">Use the filters above to choose an academic year and term</p>
    </div>
</div>
@else

{{-- ── Content grid ── --}}
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

    {{-- Add holiday form --}}
    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm overflow-hidden">
        <div class="h-1" style="background:linear-gradient(to right,#0891b2,#0ea5e9)"></div>
        <div class="p-5">
            <div class="flex items-center gap-2 mb-5">
                <div class="w-7 h-7 rounded-lg flex items-center justify-center" style="background:rgba(8,145,178,.1)">
                    <svg class="w-3.5 h-3.5" style="color:#0891b2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                    </svg>
                </div>
                <h2 class="text-sm font-bold text-gray-800 dark:text-white">Add Holiday</h2>
            </div>

            @if(session('success'))
            <div class="flex items-center gap-2 px-3 py-2.5 rounded-xl mb-4
                        bg-emerald-50 dark:bg-emerald-900/20 border border-emerald-200 dark:border-emerald-800
                        text-emerald-700 dark:text-emerald-400 text-sm font-medium">
                <svg class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                </svg>
                {{ session('success') }}
            </div>
            @endif

            <form method="POST" action="{{ route('admin.attendance.holidays.store') }}" class="space-y-4">
                @csrf
                <input type="hidden" name="term_id" value="{{ $term->id }}">

                <div class="space-y-1">
                    <label class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">
                        Date <span class="text-red-500">*</span>
                    </label>
                    <input type="date" name="date" class="form-input w-full text-sm" required
                           min="{{ $term->start_date?->toDateString() }}"
                           max="{{ $term->end_date?->toDateString() }}">
                    @error('date')<p class="text-xs text-red-500 mt-1">{{ $message }}</p>@enderror
                </div>

                <div class="space-y-1">
                    <label class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">
                        Name <span class="text-red-500">*</span>
                    </label>
                    <input type="text" name="name" class="form-input w-full text-sm"
                           placeholder="e.g. Independence Day" required>
                    @error('name')<p class="text-xs text-red-500 mt-1">{{ $message }}</p>@enderror
                </div>

                @if($term->start_date && $term->end_date)
                <p class="text-[10px] text-gray-400">
                    Term range: {{ $term->start_date->format('d M Y') }} — {{ $term->end_date->format('d M Y') }}
                </p>
                @endif

                <button type="submit"
                        class="w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl
                               text-sm font-bold text-white shadow-sm transition-opacity"
                        style="background:linear-gradient(135deg,#0891b2,#0ea5e9)"
                        onmouseover="this.style.opacity='.9'" onmouseout="this.style.opacity='1'">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                    </svg>
                    Add Holiday
                </button>
            </form>
        </div>
    </div>

    {{-- Holiday list --}}
    <div class="lg:col-span-2 bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm overflow-hidden">
        <div class="h-1" style="background:linear-gradient(to right,#0891b2,#0ea5e9)"></div>
        <div class="px-5 py-4 border-b border-gray-100 dark:border-white/[0.06] flex items-center justify-between">
            <div>
                <h2 class="text-sm font-bold text-gray-800 dark:text-white">
                    {{ $term->name }} &mdash; {{ $term->academicYear?->name }}
                </h2>
                @if($term->start_date && $term->end_date)
                <p class="text-xs text-gray-400 mt-0.5">
                    {{ $term->start_date->format('d M') }} – {{ $term->end_date->format('d M Y') }}
                </p>
                @endif
            </div>
            <span class="text-xs font-semibold px-2.5 py-1 rounded-full"
                  style="background:rgba(8,145,178,.1);color:#0891b2">
                {{ $holidays->count() }} {{ Str::plural('holiday', $holidays->count()) }}
            </span>
        </div>

        @if($holidays->isEmpty())
        <div class="flex flex-col items-center justify-center py-14">
            <div class="w-12 h-12 rounded-2xl flex items-center justify-center mb-3" style="background:rgba(8,145,178,.06)">
                <svg class="w-6 h-6" style="color:#0891b2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                          d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                </svg>
            </div>
            <p class="text-sm font-medium text-gray-500 dark:text-gray-400">No holidays recorded for this term</p>
            <p class="text-xs text-gray-400 mt-1">Use the form to add school holidays</p>
        </div>
        @else
        <div class="divide-y divide-gray-50 dark:divide-white/[0.04]">
            @foreach($holidays as $holiday)
            @php
                $isWeekend = $holiday->date->isWeekend();
            @endphp
            <div class="flex items-center gap-4 px-5 py-3.5 hover:bg-gray-50 dark:hover:bg-white/[0.02] transition-colors">
                {{-- Calendar icon with day number --}}
                <div class="w-10 h-10 rounded-xl flex flex-col items-center justify-center flex-shrink-0 border"
                     style="background:rgba(8,145,178,.08);border-color:rgba(8,145,178,.2)">
                    <span class="text-[9px] font-bold uppercase leading-none" style="color:#0891b2">
                        {{ $holiday->date->format('M') }}
                    </span>
                    <span class="text-base font-extrabold leading-tight" style="color:#0891b2">
                        {{ $holiday->date->format('d') }}
                    </span>
                </div>

                <div class="flex-1 min-w-0">
                    <div class="flex items-center gap-2 flex-wrap">
                        <p class="text-sm font-semibold text-gray-900 dark:text-white">{{ $holiday->name }}</p>
                        @if($isWeekend)
                        <span class="text-[10px] font-bold px-1.5 py-0.5 rounded-full
                                     bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400">
                            Weekend
                        </span>
                        @endif
                    </div>
                    <p class="text-xs text-gray-400 mt-0.5">{{ $holiday->date->format('l, d F Y') }}</p>
                </div>

                <form method="POST" action="{{ route('admin.attendance.holidays.destroy', $holiday) }}">
                    @csrf @method('DELETE')
                    <button type="button"
                            class="inline-flex items-center gap-1 text-xs font-semibold px-2.5 py-1.5 rounded-lg
                                   text-red-500 hover:bg-red-50 dark:hover:bg-red-900/20 transition-colors"
                            onclick="swalSubmit(this,'Remove Holiday','Remove <strong>{{ $holiday->name }}</strong> from this term?','Yes, Remove',true)">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                        </svg>
                        Remove
                    </button>
                </form>
            </div>
            @endforeach
        </div>
        @endif
    </div>

</div>
@endif

</div>
@endsection
