@extends('layouts.app')
@section('page_title', 'Student Fee Ledger')
@section('breadcrumb')
    <a href="{{ route('admin.finance.index') }}" class="hover:text-primary-600">Finance</a>
    <span class="mx-2">/</span><span>Student Ledger</span>
@endsection

@push('styles')
<style>
@media print {
    nav, aside, header, .no-print, [x-cloak] { display: none !important; }
    body { background: white !important; }
    .card { box-shadow: none !important; border: 1px solid #e5e7eb !important; }
    .print-break { page-break-before: always; }
}
</style>
@endpush

@section('content')
@php
    $selectedClass = $selectedClassId
        ? $classes->firstWhere('id', $selectedClassId)
        : null;
@endphp

<div class="space-y-5"
     x-data="{
         yearId: '{{ $yearId }}',
         termId: '{{ $selectedTerm?->id ?? '' }}',
         allTerms: {{ $termsJson }},
         get filteredTerms() {
             if (!this.yearId) return this.allTerms;
             return this.allTerms.filter(t => String(t.year_id) === String(this.yearId));
         },
         onYearChange() {
             this.termId = '';
             this.$nextTick(() => this.$refs.filterForm.submit());
         }
     }">

{{-- ── Gradient header ── --}}
<div class="flex flex-wrap items-start justify-between gap-4 no-print">
    <div class="flex items-center gap-4">
        <div class="w-12 h-12 rounded-2xl flex items-center justify-center shadow-sm flex-shrink-0"
             style="background:linear-gradient(135deg,#0d9488,#14b8a6)">
            <svg class="w-6 h-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
            </svg>
        </div>
        <div>
            <h1 class="text-2xl font-extrabold text-gray-900 dark:text-white leading-tight">Student Fee Ledger</h1>
            <p class="text-sm text-gray-400 mt-0.5">
                @if($selectedTerm && $selectedClass)
                    {{ $selectedClass->name }} &mdash; {{ $selectedTerm->name }}, {{ $selectedTerm->academicYear?->name }}
                @elseif($selectedTerm)
                    {{ $selectedTerm->name }}, {{ $selectedTerm->academicYear?->name }} &mdash; Select a class below
                @elseif($allTermsMode && $selectedYear)
                    All Terms &mdash; {{ $selectedYear->name }}
                @else
                    Select a term and class to view outstanding fees
                @endif
            </p>
        </div>
    </div>
    <div class="flex gap-2 items-center">
        @if($selectedTerm && $selectedClassId && $ledger->isNotEmpty())
        <a href="{{ request()->fullUrlWithQuery(['export' => 'csv']) }}"
           class="inline-flex items-center gap-1.5 text-xs font-semibold px-3.5 py-2 rounded-xl
                  bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700
                  text-gray-500 hover:border-gray-300 transition-colors shadow-sm no-print">
            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
            </svg>
            Export CSV
        </a>
        <button onclick="window.print()"
                class="inline-flex items-center gap-1.5 text-xs font-semibold px-3.5 py-2 rounded-xl
                       bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700
                       text-gray-500 hover:border-gray-300 transition-colors shadow-sm no-print">
            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
            </svg>
            Print
        </button>
        @endif
        <a href="{{ route('admin.finance.index') }}"
           class="inline-flex items-center gap-1.5 text-xs font-semibold px-3.5 py-2 rounded-xl
                  bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700
                  text-gray-500 dark:text-gray-400 hover:border-gray-300 transition-colors shadow-sm no-print">
            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
            </svg>
            Finance
        </a>
    </div>
</div>

{{-- ── Filter card ── --}}
<div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm overflow-hidden no-print">
    <div class="h-1" style="background:linear-gradient(to right,#0d9488,#14b8a6)"></div>
    <form method="GET" x-ref="filterForm" class="p-4">
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <div class="space-y-1">
                <label class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Academic Year</label>
                <select name="year_id" x-model="yearId" @change="onYearChange()" class="form-input w-full text-sm">
                    @foreach($academicYears as $y)
                    <option value="{{ $y->id }}">{{ $y->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="space-y-1">
                <label class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Term</label>
                <select name="term_id" x-model="termId" @change="$refs.filterForm.submit()" class="form-input w-full text-sm">
                    <option value="">All Terms</option>
                    <template x-for="t in filteredTerms" :key="t.id">
                        <option :value="t.id" x-text="t.name" :selected="String(t.id) === String(termId)"></option>
                    </template>
                </select>
            </div>
            <div class="space-y-1">
                <label class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Class</label>
                <div class="flex items-center gap-2">
                    <select name="class_id" class="form-input flex-1 text-sm" onchange="this.form.submit()">
                        <option value="">All classes…</option>
                        @foreach($classes as $cls)
                        <option value="{{ $cls->id }}" {{ $selectedClassId == $cls->id ? 'selected' : '' }}>{{ $cls->name }}</option>
                        @endforeach
                    </select>
                    @if($selectedClassId)
                    <a href="{{ route('admin.finance.student-ledger') }}?year_id={{ $yearId }}&term_id={{ $selectedTerm?->id ?? '' }}"
                       class="text-xs font-medium whitespace-nowrap" style="color:#0d9488">All →</a>
                    @endif
                </div>
            </div>
        </div>
        @if($selectedClassId)
        <input type="hidden" name="payment_status" value="{{ $statusFilter }}">
        @endif
    </form>
</div>

{{-- ══════════════════════════════════════════════════════════
     STATE: Term selected, no class — class overview cards
══════════════════════════════════════════════════════════ --}}
@if(($selectedTerm || $allTermsMode) && !$selectedClassId)

    @if($classOverview->isNotEmpty())
    {{-- ── Overall progress summary ── --}}
    @php
        $overallStudents  = $classOverview->sum('students');
        $overallBilled    = $classOverview->sum('billed');
        $overallPaid      = $classOverview->sum('paid');
        $overallBalance   = $classOverview->sum('balance');
        $overallRate      = $overallBilled > 0 ? min(100, round(($overallPaid / $overallBilled) * 100)) : 0;
        $overallDefaulters = $classOverview->sum(fn($r) => $r['balance'] > 0 ? $r['students'] : 0);
        $rateColor        = $overallRate >= 80 ? '#059669' : ($overallRate >= 50 ? '#f59e0b' : '#ef4444');
        $rateGrad         = $overallRate >= 80
            ? 'linear-gradient(90deg,#059669,#10b981)'
            : ($overallRate >= 50 ? 'linear-gradient(90deg,#d97706,#f59e0b)' : 'linear-gradient(90deg,#dc2626,#ef4444)');
    @endphp
    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm overflow-hidden">
        <div class="h-1" style="background:{{ $rateGrad }}"></div>
        <div class="px-6 py-5">

            {{-- Top row: label + rate badge --}}
            <div class="flex items-center justify-between mb-4">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-xl flex items-center justify-center flex-shrink-0"
                         style="background:rgba(13,148,136,0.1)">
                        <svg class="w-4 h-4" style="color:#0d9488" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                        </svg>
                    </div>
                    <div>
                        <p class="text-sm font-bold text-gray-900 dark:text-white">Overall Collection Progress</p>
                        <p class="text-[11px] text-gray-400 mt-0.5">
                            @if($allTermsMode)
                                All Terms &mdash; {{ $selectedYear?->name }}
                            @else
                                {{ $selectedTerm->name }}, {{ $selectedTerm->academicYear?->name }}
                            @endif
                            &mdash; {{ $classOverview->count() }} {{ Str::plural('class', $classOverview->count()) }}
                        </p>
                    </div>
                </div>
                <div class="text-right flex-shrink-0">
                    <p class="text-3xl font-extrabold" style="color:{{ $rateColor }}">{{ $overallRate }}%</p>
                    <p class="text-[10px] font-semibold text-gray-400 uppercase tracking-wider mt-0.5">collected</p>
                </div>
            </div>

            {{-- Progress bar --}}
            <div class="w-full rounded-full h-3 mb-5" style="background:rgba(0,0,0,0.06)">
                <div class="h-3 rounded-full transition-all duration-700"
                     style="width:{{ $overallRate }}%;background:{{ $rateGrad }}"></div>
            </div>

            {{-- Stat chips --}}
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                <div class="rounded-xl px-4 py-3" style="background:rgba(13,148,136,0.06);border:1px solid rgba(13,148,136,0.12)">
                    <p class="text-[10px] font-bold uppercase tracking-wider mb-1" style="color:#0d9488">Students</p>
                    <p class="text-lg font-extrabold text-gray-900 dark:text-white">{{ number_format($overallStudents) }}</p>
                    @if($overallDefaulters > 0)
                    <p class="text-[11px] text-gray-400 mt-0.5">
                        <span style="color:#ef4444" class="font-semibold">{{ number_format($overallDefaulters) }}</span> with balance
                    </p>
                    @else
                    <p class="text-[11px] font-semibold mt-0.5" style="color:#059669">All cleared</p>
                    @endif
                </div>
                <div class="rounded-xl px-4 py-3" style="background:rgba(99,102,241,0.06);border:1px solid rgba(99,102,241,0.12)">
                    <p class="text-[10px] font-bold uppercase tracking-wider mb-1" style="color:#6366f1">Total Billed</p>
                    <p class="text-lg font-extrabold text-gray-900 dark:text-white">{{ school_currency() }} {{ number_format($overallBilled, 2) }}</p>
                    <p class="text-[11px] text-gray-400 mt-0.5">expected revenue</p>
                </div>
                <div class="rounded-xl px-4 py-3" style="background:rgba(5,150,105,0.06);border:1px solid rgba(5,150,105,0.12)">
                    <p class="text-[10px] font-bold uppercase tracking-wider mb-1" style="color:#059669">Collected</p>
                    <p class="text-lg font-extrabold text-gray-900 dark:text-white">{{ school_currency() }} {{ number_format($overallPaid, 2) }}</p>
                    <p class="text-[11px] text-gray-400 mt-0.5">{{ $overallRate }}% of billed</p>
                </div>
                <div class="rounded-xl px-4 py-3" style="background:rgba(239,68,68,0.06);border:1px solid rgba(239,68,68,0.12)">
                    <p class="text-[10px] font-bold uppercase tracking-wider mb-1" style="color:#ef4444">Outstanding</p>
                    <p class="text-lg font-extrabold text-gray-900 dark:text-white">{{ school_currency() }} {{ number_format($overallBalance, 2) }}</p>
                    <p class="text-[11px] text-gray-400 mt-0.5">{{ $overallBilled > 0 ? (100 - $overallRate) : 0 }}% uncollected</p>
                </div>
            </div>

        </div>
    </div>

    @php
        $bandGroups = $classOverview
            ->groupBy(fn($r) => $r['class']->bandKey())
            ->sortBy(fn($g) => $g->first()['class']->bandOrder());
    @endphp

    {{-- Band filter tabs --}}
    <div x-data="{ activeBand: 'all' }" class="space-y-5">
    <div class="flex items-center gap-2 flex-wrap">
        <span class="text-[10px] font-bold text-gray-400 uppercase tracking-widest mr-1">Level:</span>
        <button @click="activeBand = 'all'"
                :class="activeBand === 'all'
                    ? 'bg-primary-600 text-white shadow-sm'
                    : 'bg-white dark:bg-gray-800 text-gray-600 dark:text-gray-300 border border-gray-200 dark:border-gray-700 hover:border-gray-300'"
                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-semibold transition-all">
            All
            <span class="opacity-75">{{ $overallStudents }}</span>
        </button>
        @foreach($bandGroups as $bk => $br)
        <button @click="activeBand = '{{ $bk }}'"
                :class="activeBand === '{{ $bk }}'
                    ? 'bg-primary-600 text-white shadow-sm'
                    : 'bg-white dark:bg-gray-800 text-gray-600 dark:text-gray-300 border border-gray-200 dark:border-gray-700 hover:border-gray-300'"
                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-semibold transition-all">
            {{ $br->first()['class']->bandLabel() }}
            <span class="opacity-75">{{ $br->sum('students') }}</span>
        </button>
        @endforeach
    </div>

    @foreach($bandGroups as $bandKey => $bandRows)
    @php
        $bandLabel     = $bandRows->first()['class']->bandLabel();
        $bandStudents  = $bandRows->sum('students');
        $bandBilled    = $bandRows->sum('billed');
        $bandPaid      = $bandRows->sum('paid');
        $bandRate      = $bandBilled > 0 ? min(100, round(($bandPaid / $bandBilled) * 100)) : 0;
        $bandRateColor = $bandRate >= 80 ? '#059669' : ($bandRate >= 50 ? '#f59e0b' : '#ef4444');
    @endphp

    <div class="space-y-3" x-show="activeBand === 'all' || activeBand === '{{ $bandKey }}'">
        {{-- Band heading --}}
        <div class="flex items-center gap-3">
            <div class="flex items-center gap-2">
                <span class="text-sm font-extrabold text-gray-700 dark:text-gray-200 tracking-wide">{{ $bandLabel }}</span>
                <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-gray-100 dark:bg-gray-700 text-gray-500 dark:text-gray-400">
                    {{ $bandRows->count() }} {{ Str::plural('class', $bandRows->count()) }}
                </span>
                <span class="text-[10px] font-bold px-2 py-0.5 rounded-full"
                      style="background:{{ $bandRateColor }}1a;color:{{ $bandRateColor }}">
                    {{ $bandRate }}%
                </span>
            </div>
            <div class="flex-1 h-px bg-gray-200 dark:bg-gray-700"></div>
            <span class="text-[10px] text-gray-400 whitespace-nowrap">{{ number_format($bandStudents) }} students</span>
        </div>

        {{-- Class cards for this band --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-3">
            @foreach($bandRows as $row)
            @php
                $rate     = $row['rate'];
                $barColor = $rate >= 80 ? '#059669' : ($rate >= 50 ? '#f59e0b' : '#ef4444');
                $classCardUrl = route('admin.finance.student-ledger') . '?year_id=' . $yearId
                    . ($allTermsMode ? '&term_id=' : '&term_id=' . $selectedTerm?->id)
                    . '&class_id=' . $row['class']->id;
            @endphp
            <a href="{{ $classCardUrl }}"
               class="card p-4 block hover:shadow-md transition-shadow group">
                <div class="flex items-start justify-between mb-3">
                    <div>
                        <p class="text-sm font-bold text-gray-900 dark:text-white group-hover:text-primary-600 transition-colors">
                            {{ $row['class']->name }}
                        </p>
                        <p class="text-xs text-gray-400 mt-0.5">{{ $row['students'] }} {{ Str::plural('student', $row['students']) }}</p>
                    </div>
                    <span class="text-xs font-bold px-2 py-0.5 rounded-full"
                          style="background:{{ $barColor }}1a;color:{{ $barColor }}">
                        {{ $rate }}%
                    </span>
                </div>

                <div class="w-full rounded-full h-1.5 mb-3" style="background:rgba(0,0,0,0.07)">
                    <div class="h-1.5 rounded-full transition-all" style="width:{{ $rate }}%;background:{{ $barColor }}"></div>
                </div>

                <div class="grid grid-cols-2 gap-2 text-xs">
                    <div>
                        <p class="text-gray-400">Billed</p>
                        <p class="font-semibold text-gray-700 dark:text-gray-300">{{ school_currency() }} {{ number_format($row['billed'], 2) }}</p>
                    </div>
                    <div>
                        <p class="text-gray-400">Collected</p>
                        <p class="font-semibold" style="color:#059669">{{ school_currency() }} {{ number_format($row['paid'], 2) }}</p>
                    </div>
                    @if($row['balance'] > 0)
                    <div class="col-span-2 pt-1.5" style="border-top:1px solid rgba(239,68,68,0.15)">
                        <p class="text-gray-400">Outstanding</p>
                        <p class="font-bold" style="color:#ef4444">{{ school_currency() }} {{ number_format($row['balance'], 2) }}</p>
                    </div>
                    @endif
                </div>
            </a>
            @endforeach
        </div>
    </div>
    @endforeach
    </div>{{-- /x-data activeBand --}}
    @else
    <div class="card text-center py-14 text-gray-400">
        <svg class="w-10 h-10 mx-auto mb-3 opacity-40" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 11h.01M12 11h.01M15 11h.01M4 19h16a2 2 0 002-2V7a2 2 0 00-2-2H4a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
        <p class="text-sm font-medium">No class data for {{ $selectedTerm?->name ?? 'this period' }}</p>
        <p class="text-xs mt-1">Set up fee schedules or enrol students to see collection data.</p>
        @if($selectedTerm)
        <a href="{{ route('admin.finance.fee-schedules') }}?term_id={{ $selectedTerm->id }}"
           class="text-xs text-primary-600 hover:underline mt-2 inline-block">Set up fee schedules →</a>
        @endif
    </div>
    @endif

{{-- ══════════════════════════════════════════════════════════
     STATE: Class selected — ledger
══════════════════════════════════════════════════════════ --}}
@elseif($selectedTerm && $selectedClassId)

    {{-- Summary stat strip --}}
    <div class="grid grid-cols-2 sm:grid-cols-5 gap-3">
        <div class="card text-center py-3 px-2">
            <p class="text-xl font-bold text-gray-900 dark:text-white">{{ $summary['students'] }}</p>
            <p class="text-xs text-gray-400 mt-0.5">Students</p>
        </div>
        <div class="card text-center py-3 px-2">
            <p class="text-base font-bold text-gray-900 dark:text-white">{{ school_currency() }} {{ number_format($summary['billed'], 2) }}</p>
            <p class="text-xs text-gray-400 mt-0.5">Total Billed</p>
        </div>
        <div class="card text-center py-3 px-2">
            <p class="text-base font-bold" style="color:#059669">{{ school_currency() }} {{ number_format($summary['paid'], 2) }}</p>
            <p class="text-xs text-gray-400 mt-0.5">Collected</p>
        </div>
        <div class="card text-center py-3 px-2">
            <p class="text-base font-bold {{ $summary['balance'] > 0 ? 'text-red-500' : 'text-emerald-600' }}">
                {{ school_currency() }} {{ number_format($summary['balance'], 2) }}
            </p>
            <p class="text-xs text-gray-400 mt-0.5">Outstanding</p>
        </div>
        <div class="card text-center py-3 px-2 sm:col-span-1 col-span-2">
            @php $rate = $summary['rate']; $rateColor = $rate >= 80 ? '#059669' : ($rate >= 50 ? '#f59e0b' : '#ef4444'); @endphp
            <p class="text-xl font-bold" style="color:{{ $rateColor }}">{{ $rate }}%</p>
            <p class="text-xs text-gray-400 mt-0.5">Collection Rate</p>
            <div class="w-full rounded-full h-1 mt-1.5" style="background:rgba(0,0,0,0.07)">
                <div class="h-1 rounded-full" style="width:{{ $rate }}%;background:{{ $rateColor }}"></div>
            </div>
        </div>
    </div>

    {{-- Fee breakdown --}}
    @if($feeBreakdown->isNotEmpty())
    <div class="card py-3 px-4">
        <p class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-2">Fee Breakdown</p>
        <div class="flex flex-wrap gap-2">
            @foreach($feeBreakdown as $sch)
            <div class="flex items-center gap-1.5 text-xs px-3 py-1.5 rounded-lg"
                 style="background:rgba(5,150,105,0.07);border:1px solid rgba(5,150,105,0.15)">
                <span class="font-medium text-gray-700 dark:text-gray-300">{{ $sch->feeCategory?->name }}</span>
                @if(!$sch->class_id)
                <span class="text-[10px] font-bold px-1.5 py-0.5 rounded-full"
                      style="background:rgba(99,102,241,0.1);color:#6366f1">All classes</span>
                @endif
                <span class="font-bold text-gray-900 dark:text-white">{{ school_currency() }} {{ number_format($sch->amount, 2) }}</span>
            </div>
            @endforeach
        </div>
    </div>
    @endif

    {{-- Status filter tabs + table --}}
    <div class="card p-0 overflow-hidden">

        {{-- Status tabs --}}
        <div class="flex items-center border-b border-gray-100 dark:border-white/[0.06] no-print" style="gap:0">
            @foreach([
                ['all',     'All',      $statusCounts['all'],     '#6366f1'],
                ['unpaid',  'Unpaid',   $statusCounts['unpaid'],  '#ef4444'],
                ['partial', 'Partial',  $statusCounts['partial'], '#f59e0b'],
                ['paid',    'Paid',     $statusCounts['paid'],    '#059669'],
            ] as [$key, $label, $count, $color])
            <a href="{{ request()->fullUrlWithQuery(['payment_status' => $key]) }}"
               class="flex items-center gap-1.5 px-5 py-3 text-sm font-semibold transition-colors whitespace-nowrap
                      {{ $statusFilter === $key ? 'border-b-2' : 'border-b-2 border-transparent text-gray-400 hover:text-gray-700 dark:hover:text-gray-200' }}"
               style="{{ $statusFilter === $key ? "border-color:{$color};color:{$color}" : '' }}">
                {{ $label }}
                <span class="text-[10px] font-bold px-1.5 py-0.5 rounded-full"
                      style="{{ $statusFilter === $key ? "background:{$color}1a;color:{$color}" : 'background:rgba(0,0,0,0.05);color:#9ca3af' }}">
                    {{ $count }}
                </span>
            </a>
            @endforeach
        </div>

        {{-- Ledger table --}}
        @if($ledger->isNotEmpty())
        <div class="overflow-x-auto">
            <table class="school-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Student</th>
                        <th class="text-right">Billed</th>
                        <th class="text-right">Paid</th>
                        <th class="text-right">Balance</th>
                        <th class="hidden sm:table-cell">Collection</th>
                        <th class="text-center">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($ledger as $i => $row)
                    @php
                        $pct      = $row['billed'] > 0 ? min(100, round(($row['paid'] / $row['billed']) * 100)) : 0;
                        $barColor = $pct >= 100 ? '#059669' : ($pct >= 50 ? '#f59e0b' : '#ef4444');
                    @endphp
                    <tr class="hover:bg-gray-50/60 dark:hover:bg-white/[0.02] transition-colors">
                        <td class="w-8 text-xs text-gray-400 font-medium">{{ $i + 1 }}</td>
                        <td>
                            <p class="font-semibold text-gray-900 dark:text-white text-sm">{{ $row['student']->full_name }}</p>
                            <p class="text-[10px] text-gray-400 font-mono">{{ $row['student']->index_number }}</p>
                        </td>
                        <td class="text-right text-sm text-gray-600 dark:text-gray-400">{{ number_format($row['billed'], 2) }}</td>
                        <td class="text-right text-sm font-medium" style="color:#059669">{{ number_format($row['paid'], 2) }}</td>
                        <td class="text-right text-sm font-bold {{ $row['balance'] > 0 ? 'text-red-500' : 'text-emerald-600' }}">
                            {{ number_format($row['balance'], 2) }}
                        </td>
                        <td class="hidden sm:table-cell" style="min-width:110px">
                            <div class="flex items-center gap-2">
                                <div class="flex-1 h-1.5 rounded-full" style="background:rgba(0,0,0,0.07)">
                                    <div class="h-1.5 rounded-full transition-all" style="width:{{ $pct }}%;background:{{ $barColor }}"></div>
                                </div>
                                <span class="text-[10px] font-bold w-8 text-right" style="color:{{ $barColor }}">{{ $pct }}%</span>
                            </div>
                        </td>
                        <td class="text-center">
                            @if($row['balance'] <= 0)
                            <span class="badge-green text-xs">Paid</span>
                            @elseif($row['paid'] > 0)
                            <span class="badge-yellow text-xs">Partial</span>
                            @else
                            <span class="badge-red text-xs">Unpaid</span>
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr style="background:rgba(0,0,0,0.025)">
                        <td colspan="2" class="font-bold text-xs uppercase tracking-wider text-gray-500">
                            {{ $ledger->count() }} {{ Str::plural('student', $ledger->count()) }}
                        </td>
                        <td class="text-right font-bold text-gray-900 dark:text-white text-sm">{{ number_format($ledger->sum('billed'), 2) }}</td>
                        <td class="text-right font-bold text-sm" style="color:#059669">{{ number_format($ledger->sum('paid'), 2) }}</td>
                        <td class="text-right font-bold text-sm text-red-500">{{ number_format($ledger->sum('balance'), 2) }}</td>
                        <td class="hidden sm:table-cell"></td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
        </div>
        @else
        <div class="text-center py-12 text-gray-400">
            <svg class="w-8 h-8 mx-auto mb-2 opacity-40" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
            <p class="text-sm">No {{ $statusFilter !== 'all' ? $statusFilter : '' }} students found for this class and term.</p>
            @if($statusFilter !== 'all')
            <a href="{{ request()->fullUrlWithQuery(['payment_status' => 'all']) }}"
               class="text-xs text-primary-600 hover:underline mt-1 inline-block">Show all students</a>
            @endif
        </div>
        @endif
    </div>

{{-- ══════════════════════════════════════════════════════════
     STATE: No term selected
══════════════════════════════════════════════════════════ --}}
@else
<div class="card text-center py-16 text-gray-400">
    <svg class="w-12 h-12 mx-auto mb-3 opacity-30" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
    <p class="text-sm font-medium">Select an academic year and term to get started</p>
    <p class="text-xs mt-1">You'll see a summary of all classes with collection rates.</p>
</div>
@endif

</div>
@endsection
