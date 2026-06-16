@extends('layouts.app')
@section('page_title', 'Finance')
@section('breadcrumb')
    <span class="text-gray-700 dark:text-gray-300">Finance</span>
@endsection

@section('content')
@php
    $methods   = \App\Models\FinancePayment::PAYMENT_METHODS;
    $net       = $summary['total_income'] - $summary['total_expense'];
    $termsJson = $termsJson ?? '[]';

    // Quick insight counts computed in-view (cheap scalar queries)
    $voidedCount  = $selectedTerm
        ? \App\Models\FinancePayment::voided()->where('term_id', $selectedTerm->id)->count()
        : 0;
    $todayIncome  = $selectedTerm
        ? \App\Models\FinancePayment::active()->where('term_id', $selectedTerm->id)->whereDate('payment_date', today())->sum('amount')
        : 0;

    // Detect which drawer to auto-open after a failed form submission
    $openPaymentDrawer = $errors->any() && old('payer_name') !== null;
    $openExpenseDrawer = $errors->any() && old('description') !== null && old('payer_name') === null;
@endphp

<div class="space-y-5 flex-1 flex flex-col"
     x-data="{
         tab: '{{ request('tab', 'payments') }}',
         paymentOpen: {{ $openPaymentDrawer ? 'true' : 'false' }},
         expenseOpen: {{ $openExpenseDrawer ? 'true' : 'false' }},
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
             this.$nextTick(() => this.$refs.filterForm.submit());
         },
         selected: [],
         bulkVoidOpen: false,
         toggleAll(checked) {
             const boxes = document.querySelectorAll('.pay-cb');
             this.selected = checked ? [...boxes].map(b => b.value) : [];
         }
     }">

{{-- ═══════════════════════════════════════════════════════════
     HEADER
═══════════════════════════════════════════════════════════ --}}
@php
    $netPositive = $net >= 0;
    $netColor    = $netPositive ? '#059669' : '#ef4444';
@endphp

<div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm overflow-hidden">

    {{-- Top: title + KPI chips --}}
    <div class="px-6 pt-5 pb-4 flex flex-wrap items-start justify-between gap-4">
        <div class="flex items-center gap-4">
            <div class="w-12 h-12 rounded-2xl flex items-center justify-center shadow-sm flex-shrink-0"
                 style="background:linear-gradient(135deg,#059669,#10b981)">
                <svg class="w-6 h-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>
            <div>
                <h1 class="text-2xl font-extrabold text-gray-900 dark:text-white leading-tight">Finance</h1>
                <p class="text-sm text-gray-400 mt-0.5">
                    @if($selectedTerm){{ $selectedTerm->name }}, {{ $selectedTerm->academicYear?->name }}
                    @else Select a term to view data @endif
                </p>
            </div>
        </div>
        @if($selectedTerm)
        <div class="flex flex-wrap gap-3">
            <div class="text-center rounded-xl px-4 py-2.5"
                 style="background:rgba(5,150,105,0.08);border:1px solid rgba(5,150,105,0.15)">
                <p class="text-base font-bold text-gray-900 dark:text-white">{{ school_currency() }} {{ number_format($summary['total_income'], 2) }}</p>
                <p class="text-[10px] uppercase tracking-wider mt-0.5" style="color:#059669">Income</p>
            </div>
            <div class="text-center rounded-xl px-4 py-2.5"
                 style="background:rgba(239,68,68,0.08);border:1px solid rgba(239,68,68,0.15)">
                <p class="text-base font-bold text-gray-900 dark:text-white">{{ school_currency() }} {{ number_format($summary['total_expense'], 2) }}</p>
                <p class="text-[10px] uppercase tracking-wider mt-0.5" style="color:#ef4444">Expenses</p>
            </div>
            <div class="text-center rounded-xl px-4 py-2.5"
                 style="background:{{ $netPositive ? 'rgba(5,150,105,0.08)' : 'rgba(239,68,68,0.08)' }};border:1px solid {{ $netPositive ? 'rgba(5,150,105,0.15)' : 'rgba(239,68,68,0.15)' }}">
                <p class="text-base font-bold text-gray-900 dark:text-white">{{ school_currency() }} {{ number_format(abs($net), 2) }}</p>
                <p class="text-[10px] uppercase tracking-wider mt-0.5" style="color:{{ $netColor }}">{{ $netPositive ? 'Surplus' : 'Deficit' }}</p>
            </div>
        </div>
        @endif
    </div>

    {{-- Middle: year/term selectors + action buttons --}}
    <div class="px-6 py-3 flex flex-wrap items-center gap-3"
         style="background:rgba(5,150,105,0.04);border-top:1px solid rgba(5,150,105,0.08)">
        <form method="GET" x-ref="filterForm" class="flex gap-2 items-center flex-1 min-w-0">
            <input type="hidden" name="tab" x-bind:value="tab">
            <select name="year_id" x-model="yearId" @change="onYearChange()"
                    class="form-input text-sm py-1.5 flex-1 min-w-[130px]">
                @foreach($academicYears as $y)
                <option value="{{ $y->id }}">{{ $y->name }}</option>
                @endforeach
            </select>
            <select name="term_id" x-model="termId" @change="$refs.filterForm.submit()"
                    class="form-input text-sm py-1.5 flex-1 min-w-[110px]">
                <option value="">All Terms</option>
                <template x-for="t in filteredTerms" :key="t.id">
                    <option :value="t.id" x-text="t.name" :selected="String(t.id) === String(termId)"></option>
                </template>
            </select>
        </form>
        @can('manage_finance')
        <button @click="paymentOpen=true"
                class="inline-flex items-center gap-1.5 text-xs font-bold px-4 py-2 rounded-lg text-white shadow-sm transition-opacity hover:opacity-90 whitespace-nowrap"
                style="background:#059669">
            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
            </svg>
            Record Payment
        </button>
        <button @click="expenseOpen=true"
                class="inline-flex items-center gap-1.5 text-xs font-bold px-4 py-2 rounded-lg text-white shadow-sm transition-opacity hover:opacity-90 whitespace-nowrap"
                style="background:#ef4444">
            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M20 12H4"/>
            </svg>
            Record Expense
        </button>
        @endcan
    </div>

    {{-- Bottom: nav links --}}
    <div class="flex items-end overflow-x-auto px-2"
         style="border-top:1px solid rgba(128,128,128,0.1)">

        {{-- Ledger --}}
        @php $ledgerActive = request()->routeIs('admin.finance.student-ledger'); @endphp
        <a href="{{ route('admin.finance.student-ledger') }}"
           class="group flex items-center gap-2 px-4 py-3 text-[11px] font-semibold whitespace-nowrap transition-all duration-150 border-b-2 relative
                  {{ $ledgerActive
                     ? 'text-emerald-600 dark:text-emerald-400 border-emerald-500'
                     : 'text-gray-400 dark:text-gray-500 border-transparent hover:text-gray-700 dark:hover:text-gray-300' }}">
            <svg class="w-3.5 h-3.5 flex-shrink-0 transition-colors duration-150
                        {{ $ledgerActive ? 'text-emerald-500' : 'text-gray-400 group-hover:text-gray-600 dark:group-hover:text-gray-300' }}"
                 fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round"
                      d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
            </svg>
            Ledger
        </a>

        {{-- Reports --}}
        @php $reportsActive = request()->routeIs('admin.finance.reports'); @endphp
        <a href="{{ route('admin.finance.reports') }}"
           class="group flex items-center gap-2 px-4 py-3 text-[11px] font-semibold whitespace-nowrap transition-all duration-150 border-b-2
                  {{ $reportsActive
                     ? 'text-emerald-600 dark:text-emerald-400 border-emerald-500'
                     : 'text-gray-400 dark:text-gray-500 border-transparent hover:text-gray-700 dark:hover:text-gray-300' }}">
            <svg class="w-3.5 h-3.5 flex-shrink-0 transition-colors duration-150
                        {{ $reportsActive ? 'text-emerald-500' : 'text-gray-400 group-hover:text-gray-600 dark:group-hover:text-gray-300' }}"
                 fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round"
                      d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
            </svg>
            Reports
        </a>

        {{-- Categories --}}
        @php $catsActive = request()->routeIs('admin.finance.categories'); @endphp
        <a href="{{ route('admin.finance.categories') }}"
           class="group flex items-center gap-2 px-4 py-3 text-[11px] font-semibold whitespace-nowrap transition-all duration-150 border-b-2
                  {{ $catsActive
                     ? 'text-emerald-600 dark:text-emerald-400 border-emerald-500'
                     : 'text-gray-400 dark:text-gray-500 border-transparent hover:text-gray-700 dark:hover:text-gray-300' }}">
            <svg class="w-3.5 h-3.5 flex-shrink-0 transition-colors duration-150
                        {{ $catsActive ? 'text-emerald-500' : 'text-gray-400 group-hover:text-gray-600 dark:group-hover:text-gray-300' }}"
                 fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round"
                      d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A2 2 0 013 12V7a4 4 0 014-4z"/>
            </svg>
            Categories
        </a>

        {{-- Fee Schedules --}}
        @php $feesActive = request()->routeIs('admin.finance.fee-schedules*'); @endphp
        <a href="{{ route('admin.finance.fee-schedules') }}"
           class="group flex items-center gap-2 px-4 py-3 text-[11px] font-semibold whitespace-nowrap transition-all duration-150 border-b-2
                  {{ $feesActive
                     ? 'text-emerald-600 dark:text-emerald-400 border-emerald-500'
                     : 'text-gray-400 dark:text-gray-500 border-transparent hover:text-gray-700 dark:hover:text-gray-300' }}">
            <svg class="w-3.5 h-3.5 flex-shrink-0 transition-colors duration-150
                        {{ $feesActive ? 'text-emerald-500' : 'text-gray-400 group-hover:text-gray-600 dark:group-hover:text-gray-300' }}"
                 fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round"
                      d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
            </svg>
            Fee Schedules
        </a>

    </div>

</div>

{{-- Stat cards --}}
@if($selectedTerm)
<div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
    <div class="flex items-center gap-4 rounded-2xl px-5 py-4 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 shadow-sm">
        <div class="w-10 h-10 rounded-xl flex-shrink-0 flex items-center justify-center" style="background:#059669">
            <svg class="w-5 h-5 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 11l5-5m0 0l5 5m-5-5v12"/>
            </svg>
        </div>
        <div>
            <p class="text-xs font-semibold uppercase tracking-wider" style="color:#059669">Total Income</p>
            <p class="text-xl font-bold text-gray-900 dark:text-white">{{ school_currency() }} {{ number_format($summary['total_income'], 2) }}</p>
            <p class="text-xs mt-0.5 text-gray-400">{{ $payments->total() }} {{ Str::plural('payment', $payments->total()) }}</p>
        </div>
    </div>
    <div class="flex items-center gap-4 rounded-2xl px-5 py-4 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 shadow-sm">
        <div class="w-10 h-10 rounded-xl flex-shrink-0 flex items-center justify-center" style="background:#ef4444">
            <svg class="w-5 h-5 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 13l-5 5m0 0l-5-5m5 5V6"/>
            </svg>
        </div>
        <div>
            <p class="text-xs font-semibold uppercase tracking-wider" style="color:#ef4444">Total Expenses</p>
            <p class="text-xl font-bold text-gray-900 dark:text-white">{{ school_currency() }} {{ number_format($summary['total_expense'], 2) }}</p>
            <p class="text-xs mt-0.5 text-gray-400">{{ $expenses->total() }} {{ Str::plural('record', $expenses->total()) }}</p>
        </div>
    </div>
    <div class="flex items-center gap-4 rounded-2xl px-5 py-4 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 shadow-sm">
        <div class="w-10 h-10 rounded-xl flex-shrink-0 flex items-center justify-center" style="background:{{ $netColor }}">
            <svg class="w-5 h-5 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
            </svg>
        </div>
        <div>
            <p class="text-xs font-semibold uppercase tracking-wider" style="color:{{ $netColor }}">Net Balance</p>
            <p class="text-xl font-bold text-gray-900 dark:text-white">{{ school_currency() }} {{ number_format(abs($net), 2) }}</p>
            <p class="text-xs mt-0.5 text-gray-400">{{ $netPositive ? 'Surplus' : 'Deficit' }} this term</p>
        </div>
    </div>
</div>
@endif

{{-- ═══════════════════════════════════════════════════════════
     FLASH MESSAGES
═══════════════════════════════════════════════════════════ --}}
@if(session('success'))
<div class="rounded-xl bg-emerald-50 dark:bg-emerald-900/20 border border-emerald-200 dark:border-emerald-800 px-4 py-3 text-sm text-emerald-700 dark:text-emerald-400 flex items-center gap-2">
    <svg class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
    {{ session('success') }}
</div>
@endif
@if($errors->any())
<div class="rounded-xl bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 px-4 py-3 text-sm text-red-700 dark:text-red-400">
    {{ $errors->first() }}
</div>
@endif

{{-- ═══════════════════════════════════════════════════════════
     QUICK INSIGHTS STRIP
═══════════════════════════════════════════════════════════ --}}
@if($selectedTerm)
<div class="flex flex-wrap gap-3 items-center">
    <span class="text-xs text-gray-500 dark:text-gray-400 font-medium">Today:</span>
    @if($todayIncome > 0)
    <span class="inline-flex items-center gap-1 text-xs font-semibold text-emerald-700 bg-emerald-50 dark:bg-emerald-900/20 border border-emerald-200 dark:border-emerald-800 px-2.5 py-1 rounded-full">
        <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 11l5-5m0 0l5 5m-5-5v12"/></svg>
        {{ school_currency() }} {{ number_format($todayIncome, 2) }} collected
    </span>
    @else
    <span class="text-xs text-gray-400">No payments recorded today</span>
    @endif

    @if($voidedCount > 0)
    <span class="inline-flex items-center gap-1 text-xs font-semibold text-amber-700 bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800 px-2.5 py-1 rounded-full">
        <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/></svg>
        {{ $voidedCount }} {{ Str::plural('voided payment', $voidedCount) }} this term
    </span>
    @endif

    @if($net < 0)
    <span class="inline-flex items-center gap-1 text-xs font-semibold text-red-600 bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 px-2.5 py-1 rounded-full">
        <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
        Expenses exceed income
    </span>
    @endif
</div>
@endif

{{-- ═══════════════════════════════════════════════════════════
     TABS — Payments + Expenses
═══════════════════════════════════════════════════════════ --}}
<div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm overflow-hidden" style="flex:1 0 auto">

    {{-- Tab bar (also hosts the bulk action overlay) --}}
    <div class="relative flex items-center justify-between px-2 border-b border-gray-100 dark:border-white/[0.06]">

        <div class="flex">
            <button @click="tab='payments'"
                    class="relative flex items-center gap-2 px-5 py-3.5 text-sm font-semibold transition-colors"
                    :class="tab==='payments' ? 'text-emerald-600 dark:text-emerald-400' : 'text-gray-400 hover:text-gray-700 dark:hover:text-gray-200'">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 11l5-5m0 0l5 5m-5-5v12"/></svg>
                Payments
                <span class="text-[10px] font-bold px-1.5 py-0.5 rounded-full"
                      :class="tab==='payments' ? 'text-white' : 'bg-gray-100 dark:bg-gray-700 text-gray-400'"
                      :style="tab==='payments' ? 'background:#059669' : ''">{{ $payments->total() }}</span>
                <span class="absolute bottom-0 left-0 right-0 h-0.5 rounded-full"
                      :style="tab==='payments' ? 'background:#059669' : 'background:transparent'"></span>
            </button>
            <button @click="tab='expenses'; selected=[]"
                    class="relative flex items-center gap-2 px-5 py-3.5 text-sm font-semibold transition-colors"
                    :class="tab==='expenses' ? 'text-red-500' : 'text-gray-400 hover:text-gray-700 dark:hover:text-gray-200'">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 13l-5 5m0 0l-5-5m5 5V6"/></svg>
                Expenses
                <span class="text-[10px] font-bold px-1.5 py-0.5 rounded-full"
                      :class="tab==='expenses' ? 'text-white' : 'bg-gray-100 dark:bg-gray-700 text-gray-400'"
                      :style="tab==='expenses' ? 'background:#ef4444' : ''">{{ $expenses->total() }}</span>
                <span class="absolute bottom-0 left-0 right-0 h-0.5 rounded-full"
                      :style="tab==='expenses' ? 'background:#ef4444' : 'background:transparent'"></span>
            </button>
        </div>

        @if(request()->hasAny(['search','category_id','method','status']))
        <a href="{{ route('admin.finance.index') }}?term_id={{ $selectedTerm?->id }}&tab={{ request('tab','payments') }}"
           class="inline-flex items-center gap-1 text-[10px] font-semibold px-2.5 py-1 rounded-full mr-2
                  text-amber-700 bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-700 hover:bg-amber-100 transition-colors">
            <svg class="w-2.5 h-2.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            Clear filters
        </a>
        @endif

        @php
            $exportParams = array_filter([
                'term_id'     => $selectedTerm?->id,
                'search'      => request('search'),
                'category_id' => request('category_id'),
                'method'      => request('method'),
                'status'      => request('status'),
            ], fn($v) => $v !== null && $v !== '');
            $exportQs = $exportParams ? ('&' . http_build_query($exportParams)) : '';
        @endphp

        {{-- Bulk action bar: absolute overlay, opacity-toggled --}}
        <div :class="tab==='payments' && selected.length > 0
                         ? 'opacity-100 pointer-events-auto'
                         : 'opacity-0 pointer-events-none select-none'"
             class="absolute inset-0 z-10 flex items-center gap-3 px-4 transition-opacity duration-150 bg-emerald-50 dark:bg-gray-800 border-b border-emerald-300 dark:border-emerald-700">

            <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-bold text-white flex-shrink-0"
                  style="background:#059669">
                <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                <span x-text="selected.length + ' selected'"></span>
            </span>

            <button @click="selected = []; document.querySelectorAll('.pay-cb').forEach(cb => cb.checked = false)"
                    class="text-xs font-semibold text-gray-500 hover:text-gray-700 dark:hover:text-gray-300 transition-colors flex-shrink-0">
                Clear
            </button>

            <div class="flex-1"></div>

            @can('export_finance')
            <button @click="window.location = '{{ route('admin.finance.export.excel') }}?' + selected.map(id => 'ids[]=' + id).join('&') + '{{ $exportQs }}'"
                    class="inline-flex items-center gap-1.5 text-xs font-semibold px-3 py-1.5 rounded-lg border flex-shrink-0"
                    style="background:#f0fdf4;border-color:#bbf7d0;color:#059669">
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                Excel
            </button>
            <button @click="window.location = '{{ route('admin.finance.export.pdf') }}?' + selected.map(id => 'ids[]=' + id).join('&') + '{{ $exportQs }}'"
                    class="inline-flex items-center gap-1.5 text-xs font-semibold px-3 py-1.5 rounded-lg border flex-shrink-0"
                    style="background:#fff7ed;border-color:#fed7aa;color:#ea580c">
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                PDF
            </button>
            @endcan

            @can('manage_finance')
            <div class="w-px h-4 flex-shrink-0 bg-emerald-200 dark:bg-emerald-700"></div>
            <button @click="bulkVoidOpen = true"
                    class="inline-flex items-center gap-1.5 text-xs font-bold px-3 py-1.5 rounded-lg text-white hover:opacity-90 flex-shrink-0"
                    style="background:#ef4444">
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636"/></svg>
                Void Selected
            </button>
            @endcan

        </div>

    </div>{{-- end tab bar --}}

    {{-- ── PAYMENTS TAB ── --}}
    <div x-show="tab==='payments'">

        {{-- Filter bar — live --}}
        <form id="pay-filter-form" method="GET"
              class="px-4 py-2.5 flex items-center gap-2 overflow-x-auto border-b border-gray-100 dark:border-white/[0.05]">
            <input type="hidden" name="term_id" value="{{ $selectedTerm?->id }}">
            <input type="hidden" name="tab" value="payments">

            {{-- Search --}}
            <div class="relative flex-shrink-0 w-52">
                <svg id="pay-search-icon"
                     class="absolute left-2.5 top-1/2 -translate-y-1/2 w-3.5 h-3.5 text-gray-400 pointer-events-none"
                     fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0"/>
                </svg>
                <svg id="pay-search-spin" style="display:none"
                     class="absolute left-2.5 top-1/2 -translate-y-1/2 w-3.5 h-3.5 text-emerald-500 animate-spin pointer-events-none"
                     fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
                </svg>
                <input type="text" name="search" value="{{ request('search') }}"
                       placeholder="Search receipt, payer…"
                       class="form-input w-full text-sm py-1.5"
                       style="padding-left:2.25rem"
                       oninput="clearTimeout(window._payT);window._payT=setTimeout(()=>_lf('pay'),400)">
            </div>

            {{-- Category --}}
            <select name="category_id" class="form-input text-sm py-1.5 flex-shrink-0"
                    style="width:auto;min-width:130px"
                    onchange="_lf('pay')">
                <option value="">All categories</option>
                @foreach($categories->where('type','income') as $cat)
                <option value="{{ $cat->id }}" {{ request('category_id')==$cat->id?'selected':'' }}>{{ $cat->name }}</option>
                @endforeach
            </select>

            {{-- Method --}}
            <select name="method" class="form-input text-sm py-1.5 flex-shrink-0"
                    style="width:auto;min-width:115px"
                    onchange="_lf('pay')">
                <option value="">All methods</option>
                @foreach($methods as $val => $lbl)
                <option value="{{ $val }}" {{ request('method')==$val?'selected':'' }}>{{ $lbl }}</option>
                @endforeach
            </select>

            {{-- Status --}}
            <select name="status" class="form-input text-sm py-1.5 flex-shrink-0"
                    style="width:auto;min-width:90px"
                    onchange="_lf('pay')">
                <option value="">Active</option>
                <option value="voided" {{ request('status')==='voided'?'selected':'' }}>Voided</option>
            </select>

            @can('export_finance')
            <div class="flex items-center gap-1.5 ml-auto flex-shrink-0">
                <a href="{{ route('admin.finance.export.excel') }}?{{ http_build_query($exportParams) }}"
                   class="inline-flex items-center gap-1.5 text-xs font-semibold px-3 py-1.5 rounded-lg border shadow-sm flex-shrink-0"
                   style="background:#f0fdf4;border-color:#bbf7d0;color:#059669">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    Excel
                </a>
                <a href="{{ route('admin.finance.export.pdf') }}?{{ http_build_query($exportParams) }}"
                   class="inline-flex items-center gap-1.5 text-xs font-semibold px-3 py-1.5 rounded-lg border shadow-sm flex-shrink-0"
                   style="background:#fff7ed;border-color:#fed7aa;color:#ea580c">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                    PDF
                </a>
            </div>
            @endcan
        </form>

        {{-- Payments table --}}
        <div id="pay-results">
        <div class="overflow-x-auto">
            <table class="school-table">
                <thead>
                    <tr>
                        <th class="w-8 px-3">
                            <label class="inline-flex items-center justify-center w-4 h-4 cursor-pointer select-none">
                                <input type="checkbox" class="sr-only"
                                       x-ref="selectAllCb"
                                       @change="toggleAll($event.target.checked)"
                                       x-effect="
                                           const total = document.querySelectorAll('.pay-cb').length;
                                           $refs.selectAllCb.indeterminate = selected.length > 0 && selected.length < total;
                                           $refs.selectAllCb.checked = total > 0 && selected.length === total;
                                       ">
                                <span :class="
                                          selected.length > 0 && selected.length === document.querySelectorAll('.pay-cb').length
                                              ? 'border-emerald-500 bg-emerald-500'
                                              : selected.length > 0
                                                  ? 'border-emerald-400 bg-white dark:bg-gray-700'
                                                  : 'border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700'"
                                      class="relative w-4 h-4 rounded border-2 flex items-center justify-center transition-all duration-150 hover:border-emerald-400 overflow-hidden">
                                    {{-- Checkmark: all selected --}}
                                    <svg :class="selected.length > 0 && selected.length === document.querySelectorAll('.pay-cb').length
                                                     ? 'opacity-100 scale-100' : 'opacity-0 scale-50'"
                                         class="w-2.5 h-2.5 text-white transition-all duration-150 absolute"
                                         fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3.5">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                                    </svg>
                                    {{-- Dash: indeterminate --}}
                                    <span :class="selected.length > 0 && selected.length < document.querySelectorAll('.pay-cb').length
                                                      ? 'opacity-100 scale-100' : 'opacity-0 scale-50'"
                                          class="w-2 h-0.5 rounded-full bg-emerald-500 transition-all duration-150 absolute"></span>
                                </span>
                            </label>
                        </th>
                        <th>Receipt</th>
                        <th>Payer</th>
                        <th class="hidden md:table-cell">Student</th>
                        <th class="hidden lg:table-cell">Category</th>
                        <th class="hidden sm:table-cell">Method</th>
                        <th class="hidden sm:table-cell">Date</th>
                        <th class="text-right">Amount ({{ school_currency() }})</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($payments as $p)
                    <tr class="{{ $p->isVoided() ? 'opacity-50' : '' }} hover:bg-gray-50/60 dark:hover:bg-white/[0.02] transition-colors"
                        :class="selected.includes('{{ $p->id }}') ? 'bg-emerald-50/60 dark:bg-emerald-900/10' : ''">
                        <td class="px-3 w-8">
                            @if(!$p->isVoided())
                            <label class="inline-flex items-center justify-center w-4 h-4 cursor-pointer select-none">
                                <input type="checkbox" value="{{ $p->id }}"
                                       class="sr-only pay-cb"
                                       x-model="selected">
                                <span :class="selected.includes('{{ $p->id }}')
                                                  ? 'border-emerald-500 bg-emerald-500'
                                                  : 'border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700'"
                                      class="relative w-4 h-4 rounded border-2 flex items-center justify-center transition-all duration-150 hover:border-emerald-400 overflow-hidden">
                                    <svg :class="selected.includes('{{ $p->id }}') ? 'opacity-100 scale-100' : 'opacity-0 scale-50'"
                                         class="w-2.5 h-2.5 text-white transition-all duration-150 absolute"
                                         fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3.5">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                                    </svg>
                                </span>
                            </label>
                            @else
                            <span class="inline-flex w-4 h-4 rounded border-2 border-dashed border-gray-200 dark:border-gray-700"></span>
                            @endif
                        </td>
                        <td>
                            <div class="flex items-center gap-2">
                                <div class="w-7 h-7 rounded-lg flex items-center justify-center flex-shrink-0"
                                     style="background:{{ $p->isVoided() ? 'rgba(107,114,128,0.1)' : 'rgba(5,150,105,0.1)' }}">
                                    <svg class="w-3.5 h-3.5" style="color:{{ $p->isVoided() ? '#9ca3af' : '#059669' }}"
                                         fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                              d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                    </svg>
                                </div>
                                <div>
                                    <p class="font-mono text-xs font-semibold {{ $p->isVoided() ? 'line-through text-gray-400' : 'text-gray-800 dark:text-gray-200' }}">
                                        {{ $p->receipt_number }}
                                    </p>
                                    @if($p->isVoided())
                                    <span class="text-[9px] font-bold px-1.5 py-0.5 rounded-full text-red-500 bg-red-50 dark:bg-red-900/20">VOID</span>
                                    @endif
                                </div>
                            </div>
                        </td>
                        <td>
                            <p class="font-semibold text-gray-900 dark:text-white text-sm">{{ $p->payer_name }}</p>
                        </td>
                        <td class="text-xs text-gray-500 hidden md:table-cell">{{ $p->student?->full_name ?? '—' }}</td>
                        <td class="hidden lg:table-cell">
                            <span class="text-xs text-gray-500">{{ $p->category?->name ?? '—' }}</span>
                        </td>
                        <td class="hidden sm:table-cell">
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold"
                                  style="background:rgba(5,150,105,0.08);color:#059669">
                                {{ $p->method_label }}
                            </span>
                        </td>
                        <td class="text-xs text-gray-400 hidden sm:table-cell font-medium">
                            {{ $p->payment_date?->format('d M Y') }}
                        </td>
                        <td class="text-right">
                            <p class="font-bold text-sm {{ $p->isVoided() ? 'text-gray-400 line-through' : '' }}"
                               style="{{ $p->isVoided() ? '' : 'color:#059669' }}">
                                {{ number_format($p->amount, 2) }}
                            </p>
                        </td>
                        <td class="text-right">
                            <div x-data="{ menu: false, voidModal: false }" class="relative inline-block">

                                @if($p->isVoided())
                                {{-- Voided: just show who voided, no menu --}}
                                <span class="inline-flex items-center gap-1 text-[10px] font-semibold px-2 py-1 rounded-full"
                                      style="background:rgba(239,68,68,0.08);color:#ef4444"
                                      title="{{ $p->void_reason }}">
                                    <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636"/>
                                    </svg>
                                    Voided
                                </span>
                                @else

                                {{-- Three-dot trigger --}}
                                <button @click.stop="menu=!menu"
                                        class="w-8 h-8 rounded-lg flex items-center justify-center transition-colors
                                               text-gray-400 hover:text-gray-700 dark:hover:text-gray-200
                                               hover:bg-gray-100 dark:hover:bg-gray-700">
                                    <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24">
                                        <circle cx="12" cy="5" r="1.5"/><circle cx="12" cy="12" r="1.5"/><circle cx="12" cy="19" r="1.5"/>
                                    </svg>
                                </button>

                                {{-- Dropdown --}}
                                <div x-show="menu"
                                     x-cloak
                                     @click.outside="menu=false"
                                     x-transition:enter="transition ease-out duration-100"
                                     x-transition:enter-start="opacity-0 scale-95"
                                     x-transition:enter-end="opacity-100 scale-100"
                                     x-transition:leave="transition ease-in duration-75"
                                     x-transition:leave-start="opacity-100 scale-100"
                                     x-transition:leave-end="opacity-0 scale-95"
                                     class="absolute right-0 mt-1 w-44 z-30 rounded-xl shadow-lg overflow-hidden
                                            bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700"
                                     style="top:100%">

                                    {{-- Receipt --}}
                                    @if($p->receipt_path)
                                    <a href="{{ route('admin.finance.receipt', $p) }}" target="_blank"
                                       @click="menu=false"
                                       class="flex items-center gap-2.5 px-3.5 py-2.5 text-xs font-semibold
                                              text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700/50 transition-colors">
                                        <span class="w-6 h-6 rounded-md flex items-center justify-center flex-shrink-0"
                                              style="background:rgba(99,102,241,0.1)">
                                            <svg class="w-3.5 h-3.5" style="color:#6366f1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                      d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                            </svg>
                                        </span>
                                        View Receipt
                                    </a>
                                    @endif

                                    @can('manage_finance')
                                    {{-- Divider --}}
                                    @if($p->receipt_path)
                                    <div class="h-px bg-gray-100 dark:bg-gray-700 mx-3"></div>
                                    @endif

                                    {{-- Void --}}
                                    <button @click="menu=false; voidModal=true"
                                            class="w-full flex items-center gap-2.5 px-3.5 py-2.5 text-xs font-semibold
                                                   text-red-500 hover:bg-red-50 dark:hover:bg-red-900/20 transition-colors">
                                        <span class="w-6 h-6 rounded-md flex items-center justify-center flex-shrink-0"
                                              style="background:rgba(239,68,68,0.1)">
                                            <svg class="w-3.5 h-3.5 text-red-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                      d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/>
                                            </svg>
                                        </span>
                                        Void Payment
                                    </button>
                                    @endcan
                                </div>

                                @endif

                                {{-- Void confirmation modal --}}
                                @can('manage_finance')
                                <div x-show="voidModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
                                    <div class="fixed inset-0 bg-black/50" @click="voidModal=false"></div>
                                    <div class="relative bg-white dark:bg-gray-800 rounded-2xl shadow-xl max-w-md w-full p-6 z-10">
                                        <div class="flex items-center gap-3 mb-4">
                                            <div class="w-9 h-9 rounded-xl flex items-center justify-center flex-shrink-0"
                                                 style="background:rgba(239,68,68,0.1)">
                                                <svg class="w-5 h-5 text-red-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                          d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/>
                                                </svg>
                                            </div>
                                            <div>
                                                <h3 class="text-base font-bold text-gray-900 dark:text-white">Void Payment</h3>
                                                <p class="text-xs text-gray-400 font-mono">{{ $p->receipt_number }} &mdash; {{ school_currency() }} {{ number_format($p->amount, 2) }}</p>
                                            </div>
                                        </div>
                                        <form method="POST" action="{{ route('admin.finance.income.void', $p) }}">
                                            @csrf @method('PATCH')
                                            <div class="mb-4 space-y-1">
                                                <label class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">
                                                    Reason for voiding <span class="text-red-500">*</span>
                                                </label>
                                                <textarea name="void_reason" required rows="3" class="form-input w-full text-sm"
                                                          placeholder="State the reason this payment is being voided…"></textarea>
                                            </div>
                                            <div class="flex gap-3 justify-end">
                                                <button type="button" @click="voidModal=false" class="btn-secondary text-sm">Cancel</button>
                                                <button type="submit" class="btn-danger text-sm">Void Payment</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                                @endcan
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="9" class="py-16">
                            <div class="flex flex-col items-center gap-3 text-gray-400">
                                <div class="w-14 h-14 rounded-2xl flex items-center justify-center"
                                     style="background:rgba(5,150,105,0.06)">
                                    <svg class="w-7 h-7" style="color:#059669;opacity:0.4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                              d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                                    </svg>
                                </div>
                                <div class="text-center">
                                    <p class="text-sm font-medium text-gray-500 dark:text-gray-400">No payments found</p>
                                    @can('manage_finance')
                                    <button @click="paymentOpen=true"
                                            class="text-xs font-semibold mt-1.5 hover:underline"
                                            style="color:#059669">Record the first payment</button>
                                    @endcan
                                </div>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
                @if($payments->count() && request('status') !== 'voided')
                <tfoot>
                    <tr style="background:rgba(5,150,105,0.03)">
                        <td colspan="7" class="px-4 py-3 text-right text-xs font-bold text-gray-400 uppercase tracking-wider">
                            Page Total
                        </td>
                        <td class="px-4 py-3 text-right font-bold" style="color:#059669">
                            {{ number_format($payments->sum('amount'), 2) }}
                        </td>
                        <td></td>
                    </tr>
                </tfoot>
                @endif
            </table>
        </div>
        @if($payments->hasPages())
        <div class="px-6 py-4 border-t border-gray-100 dark:border-gray-700">
            {{ $payments->withQueryString()->links() }}
        </div>
        @endif
        </div>{{-- #pay-results --}}
    </div>

    {{-- ── EXPENSES TAB ── --}}
    <div x-show="tab==='expenses'" x-cloak>

        {{-- ── Filter bar — live ── --}}
        <form id="exp-filter-form" method="GET"
              class="px-4 py-2.5 flex items-center gap-2 overflow-x-auto border-b border-gray-100 dark:border-white/[0.05]">
            <input type="hidden" name="term_id" value="{{ $selectedTerm?->id }}">
            <input type="hidden" name="tab" value="expenses">
            {{-- preserve payment filters --}}
            @foreach(array_filter(['search'=>request('search'),'category_id'=>request('category_id'),'method'=>request('method'),'status'=>request('status')]) as $pk=>$pv)
            <input type="hidden" name="{{ $pk }}" value="{{ $pv }}">
            @endforeach

            {{-- Search --}}
            <div class="relative flex-shrink-0 w-52">
                <svg id="exp-search-icon"
                     class="absolute left-2.5 top-1/2 -translate-y-1/2 w-3.5 h-3.5 text-gray-400 pointer-events-none"
                     fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0"/>
                </svg>
                <svg id="exp-search-spin" style="display:none"
                     class="absolute left-2.5 top-1/2 -translate-y-1/2 w-3.5 h-3.5 text-red-400 animate-spin pointer-events-none"
                     fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
                </svg>
                <input type="text" name="exp_search" value="{{ request('exp_search') }}"
                       placeholder="Search description…"
                       class="form-input w-full text-sm py-1.5"
                       style="padding-left:2.25rem"
                       oninput="clearTimeout(window._expT);window._expT=setTimeout(()=>_lf('exp'),400)">
            </div>

            {{-- Category --}}
            <select name="exp_cat" class="form-input text-sm py-1.5 flex-shrink-0"
                    style="width:auto;min-width:130px"
                    onchange="_lf('exp')">
                <option value="">All categories</option>
                @foreach($categories->where('type','expense') as $cat)
                <option value="{{ $cat->id }}" {{ request('exp_cat')==$cat->id?'selected':'' }}>{{ $cat->name }}</option>
                @endforeach
            </select>

            {{-- Method --}}
            <select name="exp_method" class="form-input text-sm py-1.5 flex-shrink-0"
                    style="width:auto;min-width:115px"
                    onchange="_lf('exp')">
                <option value="">All methods</option>
                @foreach($methods as $val => $lbl)
                <option value="{{ $val }}" {{ request('exp_method')===$val?'selected':'' }}>{{ $lbl }}</option>
                @endforeach
            </select>

            {{-- Clear filters --}}
            @if(request()->hasAny(['exp_search','exp_cat','exp_method']))
            <a href="{{ route('admin.finance.index') }}?term_id={{ $selectedTerm?->id }}&tab=expenses"
               class="inline-flex items-center gap-1 text-[10px] font-semibold px-2.5 py-1 rounded-full
                      text-amber-700 bg-amber-50 border border-amber-200 hover:bg-amber-100 transition-colors flex-shrink-0">
                <svg class="w-2.5 h-2.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
                Clear
            </a>
            @endif

            @can('export_finance')
            @php
                $expExportParams = array_filter([
                    'term_id'    => $selectedTerm?->id,
                    'exp_search' => request('exp_search'),
                    'exp_cat'    => request('exp_cat'),
                    'exp_method' => request('exp_method'),
                ], fn($v) => $v !== null && $v !== '');
            @endphp
            <div class="flex items-center gap-1.5 ml-auto flex-shrink-0">
                <a href="{{ route('admin.finance.export.expenses.excel') }}?{{ http_build_query($expExportParams) }}"
                   class="inline-flex items-center gap-1.5 text-xs font-semibold px-3 py-1.5 rounded-lg border shadow-sm flex-shrink-0"
                   style="background:#fff1f2;border-color:#fecaca;color:#dc2626">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                    Excel
                </a>
                <a href="{{ route('admin.finance.export.expenses.pdf') }}?{{ http_build_query($expExportParams) }}"
                   class="inline-flex items-center gap-1.5 text-xs font-semibold px-3 py-1.5 rounded-lg border shadow-sm flex-shrink-0"
                   style="background:#fff7ed;border-color:#fed7aa;color:#ea580c">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                    </svg>
                    PDF
                </a>
            </div>
            @endcan
        </form>

        <div id="exp-results">
        {{-- ── Category breakdown mini-bars ── --}}
        @if($expenseByCategory->isNotEmpty())
        @php $maxExp = $expenseByCategory->max('total'); @endphp
        <div class="px-5 py-3 border-b border-gray-100 dark:border-white/[0.05]"
             style="background:rgba(239,68,68,0.02)">
            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-2.5">Spend by Category (this term)</p>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-x-6 gap-y-2.5">
                @foreach($expenseByCategory as $cat)
                @php $pct = $maxExp > 0 ? round(($cat['total'] / $maxExp) * 100) : 0; @endphp
                <div>
                    <div class="flex items-center justify-between mb-1">
                        <span class="text-[11px] font-semibold text-gray-600 dark:text-gray-300 truncate pr-2">{{ $cat['name'] }}</span>
                        <span class="text-[11px] font-bold text-red-500 flex-shrink-0">{{ school_currency() }} {{ number_format($cat['total'], 2) }}</span>
                    </div>
                    <div class="h-1.5 rounded-full overflow-hidden" style="background:rgba(239,68,68,0.1)">
                        <div class="h-full rounded-full transition-all duration-500"
                             style="width:{{ $pct }}%;background:linear-gradient(90deg,#ef4444,#f97316)"></div>
                    </div>
                </div>
                @endforeach
            </div>
        </div>
        @endif

        {{-- ── Expenses table ── --}}
        <div class="overflow-x-auto">
            <table class="school-table">
                <thead>
                    <tr>
                        <th>Expense</th>
                        <th class="hidden md:table-cell">Category</th>
                        <th class="hidden sm:table-cell">Method</th>
                        <th class="hidden sm:table-cell">Date</th>
                        <th class="text-right">Amount ({{ school_currency() }})</th>
                        <th class="hidden lg:table-cell">Recorded By</th>
                        @can('manage_finance')<th class="text-right w-10"></th>@endcan
                    </tr>
                </thead>
                <tbody>
                    @forelse($expenses as $e)
                    <tr class="hover:bg-red-50/30 dark:hover:bg-red-900/5 transition-colors group">

                        {{-- Description + attachment --}}
                        <td class="max-w-xs">
                            <div class="flex items-start gap-3">
                                <div class="w-8 h-8 rounded-xl flex items-center justify-center flex-shrink-0 mt-0.5"
                                     style="background:rgba(239,68,68,0.08)">
                                    <svg class="w-4 h-4 text-red-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                              d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/>
                                    </svg>
                                </div>
                                <div class="min-w-0">
                                    <p class="font-semibold text-gray-900 dark:text-white text-sm leading-snug">
                                        {{ Str::limit($e->description, 60) }}
                                    </p>
                                    <div class="flex items-center gap-2 mt-0.5 md:hidden">
                                        <span class="text-[10px] font-semibold px-1.5 py-0.5 rounded-full"
                                              style="background:rgba(239,68,68,0.08);color:#ef4444">
                                            {{ $e->category?->name ?? '—' }}
                                        </span>
                                    </div>
                                    @if($e->attachment)
                                    <a href="{{ Storage::url($e->attachment) }}" target="_blank"
                                       class="inline-flex items-center gap-1 text-[10px] font-semibold mt-0.5"
                                       style="color:#6366f1">
                                        <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                  d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"/>
                                        </svg>
                                        Attachment
                                    </a>
                                    @endif
                                </div>
                            </div>
                        </td>

                        {{-- Category chip --}}
                        <td class="hidden md:table-cell">
                            <span class="inline-flex items-center gap-1 text-[10px] font-bold px-2 py-1 rounded-lg"
                                  style="background:rgba(239,68,68,0.07);color:#dc2626">
                                {{ $e->category?->name ?? '—' }}
                            </span>
                        </td>

                        {{-- Method --}}
                        <td class="hidden sm:table-cell">
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold"
                                  style="background:rgba(107,114,128,0.08);color:#6b7280">
                                {{ $e->method_label }}
                            </span>
                        </td>

                        {{-- Date --}}
                        <td class="hidden sm:table-cell">
                            <div class="text-xs font-semibold text-gray-700 dark:text-gray-300">
                                {{ $e->expense_date?->format('d M Y') }}
                            </div>
                            <div class="text-[10px] text-gray-400 mt-0.5">
                                {{ $e->expense_date?->diffForHumans() }}
                            </div>
                        </td>

                        {{-- Amount --}}
                        <td class="text-right">
                            <p class="font-extrabold text-sm text-red-500">
                                {{ number_format($e->amount, 2) }}
                            </p>
                        </td>

                        {{-- Recorded by --}}
                        <td class="hidden lg:table-cell">
                            <div class="flex items-center gap-2">
                                <div class="w-6 h-6 rounded-full flex items-center justify-center flex-shrink-0 text-[10px] font-bold text-white"
                                     style="background:linear-gradient(135deg,#6366f1,#8b5cf6)">
                                    {{ strtoupper(substr($e->recordedBy?->name ?? '?', 0, 1)) }}
                                </div>
                                <span class="text-xs text-gray-500 dark:text-gray-400">
                                    {{ $e->recordedBy?->name ?? '—' }}
                                </span>
                            </div>
                        </td>

                        {{-- Actions three-dot menu --}}
                        @can('manage_finance')
                        <td class="text-right w-10"
                            x-data="{ menu: false, editing: false }">

                            <button @click.stop="menu=!menu"
                                    class="w-8 h-8 rounded-lg flex items-center justify-center transition-colors
                                           text-gray-400 hover:text-gray-700 dark:hover:text-gray-200
                                           hover:bg-gray-100 dark:hover:bg-gray-700
                                           opacity-0 group-hover:opacity-100">
                                <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24">
                                    <circle cx="12" cy="5" r="1.5"/><circle cx="12" cy="12" r="1.5"/><circle cx="12" cy="19" r="1.5"/>
                                </svg>
                            </button>

                            {{-- Dropdown --}}
                            <div x-show="menu" x-cloak @click.outside="menu=false"
                                 x-transition:enter="transition ease-out duration-100"
                                 x-transition:enter-start="opacity-0 scale-95"
                                 x-transition:enter-end="opacity-100 scale-100"
                                 x-transition:leave="transition ease-in duration-75"
                                 x-transition:leave-start="opacity-100 scale-100"
                                 x-transition:leave-end="opacity-0 scale-95"
                                 class="absolute right-0 mt-1 w-40 z-30 rounded-xl shadow-lg overflow-hidden
                                        bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700"
                                 style="top:100%">

                                {{-- Attachment --}}
                                @if($e->attachment)
                                <a href="{{ Storage::url($e->attachment) }}" target="_blank"
                                   @click="menu=false"
                                   class="flex items-center gap-2.5 px-3.5 py-2.5 text-xs font-semibold
                                          text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700/50 transition-colors">
                                    <span class="w-6 h-6 rounded-md flex items-center justify-center flex-shrink-0"
                                          style="background:rgba(99,102,241,0.1)">
                                        <svg class="w-3.5 h-3.5" style="color:#6366f1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                  d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"/>
                                        </svg>
                                    </span>
                                    Attachment
                                </a>
                                <div class="h-px bg-gray-100 dark:bg-gray-700 mx-3"></div>
                                @endif

                                <button @click="menu=false; editing=true"
                                        class="w-full flex items-center gap-2.5 px-3.5 py-2.5 text-xs font-semibold
                                               text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700/50 transition-colors">
                                    <span class="w-6 h-6 rounded-md flex items-center justify-center flex-shrink-0"
                                          style="background:rgba(107,114,128,0.1)">
                                        <svg class="w-3.5 h-3.5 text-gray-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                  d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/>
                                        </svg>
                                    </span>
                                    Edit
                                </button>

                                <div class="h-px bg-gray-100 dark:bg-gray-700 mx-3"></div>

                                <form method="POST" action="{{ route('admin.finance.expense.destroy', $e) }}">
                                    @csrf @method('DELETE')
                                    <button type="button"
                                            @click="menu=false"
                                            onclick="swalSubmit(this,'Delete Expense','Delete this {{ school_currency() }} {{ number_format($e->amount,2) }} expense?','Yes, Delete',true)"
                                            class="w-full flex items-center gap-2.5 px-3.5 py-2.5 text-xs font-semibold
                                                   text-red-500 hover:bg-red-50 dark:hover:bg-red-900/20 transition-colors">
                                        <span class="w-6 h-6 rounded-md flex items-center justify-center flex-shrink-0"
                                              style="background:rgba(239,68,68,0.1)">
                                            <svg class="w-3.5 h-3.5 text-red-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                      d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                            </svg>
                                        </span>
                                        Delete
                                    </button>
                                </form>
                            </div>

                            {{-- Edit expense modal --}}
                            <div x-show="editing" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
                                <div class="fixed inset-0 bg-black/50 backdrop-blur-sm" @click="editing=false"></div>
                                <div class="relative bg-white dark:bg-gray-800 rounded-2xl shadow-2xl max-w-lg w-full z-10 overflow-hidden">

                                    {{-- Modal header --}}
                                    <div class="px-6 py-4 flex items-center gap-3"
                                         style="background:linear-gradient(90deg,#dc2626,#f97316)">
                                        <div class="w-8 h-8 rounded-xl flex items-center justify-center flex-shrink-0"
                                             style="background:rgba(255,255,255,0.15)">
                                            <svg class="w-4 h-4 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                      d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/>
                                            </svg>
                                        </div>
                                        <div class="flex-1">
                                            <h3 class="text-sm font-bold text-white">Edit Expense</h3>
                                            <p class="text-[11px] text-red-100 mt-0.5">{{ Str::limit($e->description, 45) }}</p>
                                        </div>
                                        <button type="button" @click="editing=false"
                                                class="w-8 h-8 rounded-xl flex items-center justify-center hover:bg-white/20 text-white transition-colors">
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                        </button>
                                    </div>

                                    {{-- Modal body --}}
                                    <form method="POST" action="{{ route('admin.finance.expense.update', $e) }}"
                                          enctype="multipart/form-data" class="p-6 space-y-4">
                                        @csrf @method('PUT')
                                        <div class="grid grid-cols-2 gap-3">
                                            <div class="col-span-2 space-y-1">
                                                <label class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Description <span class="text-red-500">*</span></label>
                                                <textarea name="description" rows="2" required class="form-input w-full text-sm">{{ $e->description }}</textarea>
                                            </div>
                                            <div class="space-y-1">
                                                <label class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Category <span class="text-red-500">*</span></label>
                                                <select name="finance_category_id" required class="form-input w-full text-sm">
                                                    @foreach($categories->where('type','expense') as $cat)
                                                    <option value="{{ $cat->id }}" {{ $e->finance_category_id==$cat->id?'selected':'' }}>{{ $cat->name }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="space-y-1">
                                                <label class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Amount <span class="text-red-500">*</span></label>
                                                <div class="relative">
                                                    <span class="absolute left-3 top-1/2 -translate-y-1/2 text-[11px] font-bold text-gray-400 pointer-events-none">{{ school_currency() }}</span>
                                                    <input type="number" name="amount" value="{{ $e->amount }}"
                                                           step="0.01" min="0.01" required class="form-input w-full text-sm" style="padding-left:2.75rem">
                                                </div>
                                            </div>
                                            <div class="space-y-1">
                                                <label class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Method <span class="text-red-500">*</span></label>
                                                <select name="payment_method" required class="form-input w-full text-sm">
                                                    @foreach($methods as $val => $lbl)
                                                    <option value="{{ $val }}" {{ $e->payment_method===$val?'selected':'' }}>{{ $lbl }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="space-y-1">
                                                <label class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Date <span class="text-red-500">*</span></label>
                                                <input type="date" name="expense_date"
                                                       value="{{ $e->expense_date?->format('Y-m-d') }}"
                                                       required class="form-input w-full text-sm">
                                            </div>
                                            <div class="col-span-2 space-y-1">
                                                <label class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Replace Attachment</label>
                                                <input type="file" name="attachment" accept=".pdf,.jpg,.jpeg,.png" class="form-input w-full text-sm">
                                            </div>
                                        </div>
                                        <div class="flex gap-3 justify-end pt-2 border-t border-gray-100 dark:border-gray-700">
                                            <button type="button" @click="editing=false" class="btn-secondary text-sm">Cancel</button>
                                            <button type="submit"
                                                    class="inline-flex items-center gap-1.5 text-sm font-bold px-4 py-2 rounded-lg text-white shadow-sm"
                                                    style="background:linear-gradient(90deg,#dc2626,#f97316)">
                                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                                Save Changes
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>

                        </td>
                        @endcan
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="py-16">
                            <div class="flex flex-col items-center gap-3 text-gray-400">
                                <div class="w-14 h-14 rounded-2xl flex items-center justify-center"
                                     style="background:rgba(239,68,68,0.06)">
                                    <svg class="w-7 h-7 text-red-300" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                              d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/>
                                    </svg>
                                </div>
                                <div class="text-center">
                                    <p class="text-sm font-medium text-gray-500 dark:text-gray-400">No expenses recorded</p>
                                    @if(request()->hasAny(['exp_search','exp_cat','exp_method']))
                                    <p class="text-xs text-gray-400 mt-1">Try adjusting your filters</p>
                                    @else
                                    @can('manage_finance')
                                    <button @click="expenseOpen=true"
                                            class="text-xs font-semibold mt-1.5 text-red-500 hover:underline">
                                        Record the first expense
                                    </button>
                                    @endcan
                                    @endif
                                </div>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
                @if($expenses->count())
                <tfoot>
                    <tr style="background:rgba(239,68,68,0.03)">
                        <td colspan="4" class="px-4 py-3">
                            <div class="flex items-center gap-2">
                                <span class="text-xs font-bold text-gray-400 uppercase tracking-wider">Page Total</span>
                                <span class="text-[10px] text-gray-300 dark:text-gray-600">&mdash;</span>
                                <span class="text-[10px] text-gray-400">{{ $expenses->count() }} of {{ $expenses->total() }} expense{{ $expenses->total() != 1 ? 's' : '' }}</span>
                            </div>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <p class="font-extrabold text-sm text-red-500">{{ number_format($expenses->sum('amount'), 2) }}</p>
                            <p class="text-[10px] text-gray-400 mt-0.5">page subtotal</p>
                        </td>
                        <td colspan="2"></td>
                    </tr>
                </tfoot>
                @endif
            </table>
        </div>
        @if($expenses->hasPages())
        <div class="px-6 py-4 border-t border-gray-100 dark:border-gray-700">
            {{ $expenses->appends(['tab'=>'expenses'])->links() }}
        </div>
        @endif
        </div>{{-- #exp-results --}}
    </div>

</div>{{-- end tabs card --}}

{{-- ═══════════════════════════════════════════════════════════
     RECORD PAYMENT — SLIDE-OVER DRAWER
═══════════════════════════════════════════════════════════ --}}
@can('manage_finance')
@php
    $oldStudentId      = old('student_id');
    $oldStudent        = $oldStudentId ? $students->firstWhere('id', $oldStudentId) : null;
    $oldStudentDisplay = $oldStudent
        ? $oldStudent->full_name . ' (' . $oldStudent->index_number . ')'
        : '';
    $studentsJson = $students->map(fn($s) => [
        'id'    => $s->id,
        'name'  => $s->full_name,
        'index' => $s->index_number,
    ])->toJson();
@endphp
<div x-show="paymentOpen" x-cloak class="fixed inset-0 z-50 flex justify-end">
    {{-- Backdrop --}}
    <div class="fixed inset-0 bg-black/50 backdrop-blur-sm" @click="paymentOpen=false"></div>

    {{-- Slide-over panel --}}
    <div class="relative z-10 w-full max-w-md h-full bg-white dark:bg-gray-900 shadow-2xl flex flex-col"
         x-transition:enter="transition ease-out duration-300"
         x-transition:enter-start="transform translate-x-full"
         x-transition:enter-end="transform translate-x-0"
         x-transition:leave="transition ease-in duration-200"
         x-transition:leave-start="transform translate-x-0"
         x-transition:leave-end="transform translate-x-full">

        {{-- Header --}}
        <div class="flex-shrink-0 px-6 py-5" style="background:linear-gradient(135deg,#059669,#0ea5e9)">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-2xl flex items-center justify-center flex-shrink-0"
                         style="background:rgba(255,255,255,0.15)">
                        <svg class="w-5 h-5 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                    <div>
                        <h2 class="text-base font-bold text-white">Record Payment</h2>
                        @if($selectedTerm)
                        <p class="text-xs text-white/60 mt-0.5">{{ $selectedTerm->name }} &mdash; {{ $selectedTerm->academicYear?->name }}</p>
                        @endif
                    </div>
                </div>
                <button @click="paymentOpen=false"
                        class="w-8 h-8 rounded-xl flex items-center justify-center hover:bg-white/20 text-white transition-colors">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>
        </div>

        {{-- Scrollable form body --}}
        <div class="flex-1 overflow-y-auto">
            <form method="POST" action="{{ route('admin.finance.income.store') }}"
                  @submit="submitting = true"
                  x-data="{
                      submitting: false,
                      studentId: '{{ $oldStudentId }}',
                      studentSearch: '{{ $oldStudentDisplay }}',
                      studentOpen: false,
                      allStudents: {{ $studentsJson }},
                      get filteredStudents() {
                          const q = this.studentSearch.toLowerCase().trim();
                          const list = q
                              ? this.allStudents.filter(s =>
                                    s.name.toLowerCase().includes(q) ||
                                    (s.index && s.index.toLowerCase().includes(q))
                                )
                              : this.allStudents;
                          return list.slice(0, 12);
                      },
                      selectStudent(s) {
                          this.studentId     = s.id;
                          this.studentSearch = s.name + ' (' + s.index + ')';
                          this.studentOpen   = false;
                      },
                      clearStudent() {
                          this.studentId     = '';
                          this.studentSearch = '';
                          this.$nextTick(() => this.$refs.studentInput.focus());
                      }
                  }">
                @csrf
                <input type="hidden" name="term_id"          value="{{ $selectedTerm?->id }}">
                <input type="hidden" name="academic_year_id" value="{{ $selectedTerm?->academic_year_id }}">
                <input type="hidden" name="student_id"       :value="studentId">

                <div class="p-6 space-y-6">

                    {{-- ── Section: Payment details ── --}}
                    <div class="space-y-4">
                        <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Payment Details</p>

                        {{-- Category --}}
                        <div class="space-y-1.5">
                            <label class="text-xs font-semibold text-gray-600 dark:text-gray-300">
                                Category <span class="text-red-500">*</span>
                            </label>
                            <select name="finance_category_id" required class="form-input w-full text-sm">
                                <option value="">Select category…</option>
                                @foreach($categories->where('type','income') as $cat)
                                <option value="{{ $cat->id }}" {{ old('finance_category_id')==$cat->id?'selected':'' }}>
                                    {{ $cat->name }}
                                </option>
                                @endforeach
                            </select>
                            @error('finance_category_id')
                            <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- Amount + Date --}}
                        <div class="grid grid-cols-2 gap-3">
                            <div class="space-y-1.5">
                                <label class="text-xs font-semibold text-gray-600 dark:text-gray-300">
                                    Amount <span class="text-red-500">*</span>
                                </label>
                                <div class="relative">
                                    <span class="absolute left-3 top-1/2 -translate-y-1/2 text-[11px] font-bold text-gray-400 pointer-events-none select-none">
                                        {{ school_currency() }}
                                    </span>
                                    <input type="number" name="amount" required step="0.01" min="0.01"
                                           class="form-input w-full text-sm" placeholder="0.00"
                                           style="padding-left:2.75rem"
                                           value="{{ old('amount') }}">
                                </div>
                                @error('amount')<p class="text-xs text-red-500 mt-1">{{ $message }}</p>@enderror
                            </div>
                            <div class="space-y-1.5">
                                <label class="text-xs font-semibold text-gray-600 dark:text-gray-300">
                                    Date <span class="text-red-500">*</span>
                                </label>
                                <input type="date" name="payment_date" required class="form-input w-full text-sm"
                                       value="{{ old('payment_date', today()->toDateString()) }}"
                                       max="{{ today()->toDateString() }}">
                            </div>
                        </div>

                        {{-- Payment method --}}
                        <div class="space-y-1.5">
                            <label class="text-xs font-semibold text-gray-600 dark:text-gray-300">
                                Payment Method <span class="text-red-500">*</span>
                            </label>
                            <select name="payment_method" required class="form-input w-full text-sm">
                                @foreach($methods as $val => $lbl)
                                <option value="{{ $val }}" {{ old('payment_method')===$val?'selected':'' }}>{{ $lbl }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="border-t border-dashed border-gray-100 dark:border-gray-700/60"></div>

                    {{-- ── Section: Payer info ── --}}
                    <div class="space-y-4">
                        <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Payer Information</p>

                        {{-- Payer name --}}
                        <div class="space-y-1.5">
                            <label class="text-xs font-semibold text-gray-600 dark:text-gray-300">
                                Payer Name <span class="text-red-500">*</span>
                            </label>
                            <div class="relative">
                                <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-3.5 h-3.5 text-gray-400 pointer-events-none"
                                     fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                          d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                                </svg>
                                <input type="text" name="payer_name" required class="form-input w-full text-sm"
                                       style="padding-left:2.25rem"
                                       placeholder="Full name of payer" value="{{ old('payer_name') }}">
                            </div>
                            @error('payer_name')<p class="text-xs text-red-500 mt-1">{{ $message }}</p>@enderror
                        </div>

                        {{-- Student (searchable combobox) --}}
                        <div class="space-y-1.5">
                            <label class="text-xs font-semibold text-gray-600 dark:text-gray-300">
                                Student
                                <span class="text-[10px] font-normal text-gray-400 ml-1">(optional)</span>
                            </label>
                            <div class="relative" @click.away="studentOpen = false">
                                {{-- Search input --}}
                                <div class="relative">
                                    <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-3.5 h-3.5 text-gray-400 pointer-events-none"
                                         fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                                    </svg>
                                    <input type="text"
                                           x-ref="studentInput"
                                           x-model="studentSearch"
                                           @focus="studentOpen = true"
                                           @input="studentOpen = true; if (!$event.target.value) clearStudent()"
                                           placeholder="Search by name or index number…"
                                           class="form-input w-full text-sm"
                                           style="padding-left:2.25rem;padding-right:2rem"
                                           autocomplete="off">
                                    <button type="button"
                                            x-show="studentId"
                                            @click="clearStudent()"
                                            class="absolute right-2.5 top-1/2 -translate-y-1/2 w-5 h-5 rounded-full
                                                   flex items-center justify-center text-gray-400
                                                   hover:text-gray-700 hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors">
                                        <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                                        </svg>
                                    </button>
                                </div>

                                {{-- Results dropdown --}}
                                <div x-show="studentOpen && filteredStudents.length > 0" x-cloak
                                     class="absolute top-full left-0 right-0 z-30 mt-1.5 bg-white dark:bg-gray-800
                                            border border-gray-200 dark:border-gray-700 rounded-xl shadow-xl
                                            overflow-hidden max-h-56 overflow-y-auto">
                                    <template x-for="s in filteredStudents" :key="s.id">
                                        <button type="button"
                                                @click="selectStudent(s)"
                                                class="w-full flex items-center gap-3 px-4 py-2.5 text-left transition-colors
                                                       hover:bg-emerald-50 dark:hover:bg-emerald-900/20
                                                       border-b border-gray-100 dark:border-gray-700/40 last:border-0">
                                            <div class="w-7 h-7 rounded-full flex items-center justify-center flex-shrink-0
                                                        text-[11px] font-bold text-white"
                                                 style="background:linear-gradient(135deg,#059669,#10b981)"
                                                 x-text="s.name.charAt(0).toUpperCase()"></div>
                                            <div class="flex-1 min-w-0">
                                                <p class="text-sm font-semibold text-gray-900 dark:text-white truncate" x-text="s.name"></p>
                                                <p class="text-[11px] text-gray-400 font-mono" x-text="s.index"></p>
                                            </div>
                                            <svg x-show="String(studentId) === String(s.id)"
                                                 class="w-4 h-4 flex-shrink-0 text-emerald-500"
                                                 fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                                            </svg>
                                        </button>
                                    </template>
                                </div>

                                {{-- No results --}}
                                <div x-show="studentOpen && studentSearch.trim().length > 0 && filteredStudents.length === 0" x-cloak
                                     class="absolute top-full left-0 right-0 z-30 mt-1.5 bg-white dark:bg-gray-800
                                            border border-gray-200 dark:border-gray-700 rounded-xl shadow-xl p-4 text-center">
                                    <p class="text-xs text-gray-400">No students match "<span class="font-medium text-gray-600 dark:text-gray-300" x-text="studentSearch"></span>"</p>
                                </div>

                                {{-- Selected student pill --}}
                                <div x-show="studentId" x-cloak class="mt-2">
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-[11px] font-semibold"
                                          style="background:rgba(5,150,105,0.1);color:#059669">
                                        <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                  d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                                        </svg>
                                        <span x-text="studentSearch"></span>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="border-t border-dashed border-gray-100 dark:border-gray-700/60"></div>

                    {{-- ── Section: Notes ── --}}
                    <div class="space-y-1.5">
                        <label class="text-xs font-semibold text-gray-600 dark:text-gray-300">
                            Notes
                            <span class="text-[10px] font-normal text-gray-400 ml-1">(optional)</span>
                        </label>
                        <textarea name="notes" rows="2" class="form-input w-full text-sm resize-none"
                                  placeholder="Optional notes…">{{ old('notes') }}</textarea>
                    </div>

                    {{-- Submit --}}
                    <div>
                        <button type="submit"
                                :disabled="submitting"
                                class="w-full inline-flex items-center justify-center gap-2 px-4 py-3 rounded-xl
                                       text-sm font-bold text-white shadow-sm transition-opacity
                                       disabled:opacity-60 disabled:cursor-not-allowed"
                                style="background:linear-gradient(135deg,#059669,#0ea5e9)">
                            <svg x-show="submitting" class="w-4 h-4 animate-spin flex-shrink-0" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
                            </svg>
                            <svg x-show="!submitting" class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                      d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            <span x-text="submitting ? 'Processing…' : 'Record Payment & Generate Receipt'"></span>
                        </button>
                    </div>

                </div>{{-- /p-6 --}}
            </form>
        </div>
    </div>
</div>

{{-- ═══════════════════════════════════════════════════════════
     RECORD EXPENSE — SLIDE-OVER DRAWER
═══════════════════════════════════════════════════════════ --}}
<div x-show="expenseOpen" x-cloak class="fixed inset-0 z-50 flex justify-end">
    {{-- Backdrop --}}
    <div class="fixed inset-0 bg-black/40 transition-opacity" @click="expenseOpen=false"></div>

    {{-- Panel --}}
    <div class="relative z-10 w-full max-w-lg h-full bg-white dark:bg-gray-900 shadow-2xl flex flex-col"
         x-transition:enter="transition ease-out duration-300"
         x-transition:enter-start="transform translate-x-full"
         x-transition:enter-end="transform translate-x-0"
         x-transition:leave="transition ease-in duration-200"
         x-transition:leave-start="transform translate-x-0"
         x-transition:leave-end="transform translate-x-full">

        {{-- Drawer header --}}
        <div class="flex items-center justify-between px-6 py-4 border-b border-gray-100 dark:border-gray-700 flex-shrink-0"
             style="background:linear-gradient(90deg,#dc2626,#f97316)">
            <div>
                <h2 class="text-base font-bold text-white">Record Expense</h2>
                @if($selectedTerm)
                <p class="text-xs text-red-100 mt-0.5">{{ $selectedTerm->name }}, {{ $selectedTerm->academicYear?->name }}</p>
                @endif
            </div>
            <button @click="expenseOpen=false"
                    class="w-8 h-8 rounded-full flex items-center justify-center hover:bg-white/20 text-white transition-colors">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        {{-- Scrollable body --}}
        <div class="flex-1 overflow-y-auto p-6">
            <form method="POST" action="{{ route('admin.finance.expense.store') }}"
                  enctype="multipart/form-data" class="space-y-4">
                @csrf
                <input type="hidden" name="term_id"          value="{{ $selectedTerm?->id }}">
                <input type="hidden" name="academic_year_id" value="{{ $selectedTerm?->academic_year_id }}">

                <div>
                    <label class="form-label">Category <span class="text-red-500">*</span></label>
                    <select name="finance_category_id" required class="form-input w-full">
                        <option value="">Select…</option>
                        @foreach($categories->where('type','expense') as $cat)
                        <option value="{{ $cat->id }}" {{ old('finance_category_id')==$cat->id?'selected':'' }}>{{ $cat->name }}</option>
                        @endforeach
                    </select>
                    @error('finance_category_id')<p class="text-xs text-red-500 mt-1">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label class="form-label">Description <span class="text-red-500">*</span></label>
                    <textarea name="description" required rows="3" class="form-input w-full"
                              placeholder="Describe the expense…">{{ old('description') }}</textarea>
                    @error('description')<p class="text-xs text-red-500 mt-1">{{ $message }}</p>@enderror
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="form-label">Amount ({{ school_currency() }}) <span class="text-red-500">*</span></label>
                        <input type="number" name="amount" required step="0.01" min="0.01"
                               class="form-input w-full" placeholder="0.00" value="{{ old('amount') }}">
                        @error('amount')<p class="text-xs text-red-500 mt-1">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="form-label">Expense Date <span class="text-red-500">*</span></label>
                        <input type="date" name="expense_date" required class="form-input w-full"
                               value="{{ old('expense_date', today()->toDateString()) }}" max="{{ today()->toDateString() }}">
                    </div>
                </div>

                <div>
                    <label class="form-label">Payment Method <span class="text-red-500">*</span></label>
                    <select name="payment_method" required class="form-input w-full">
                        @foreach($methods as $val => $lbl)
                        <option value="{{ $val }}" {{ old('payment_method')===$val?'selected':'' }}>{{ $lbl }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="form-label">
                        Attachment
                        <span class="text-xs text-gray-400 font-normal">(PDF / JPG / PNG, max 5MB)</span>
                    </label>
                    <input type="file" name="attachment" accept=".pdf,.jpg,.jpeg,.png" class="form-input w-full">
                </div>

                <div class="pt-2">
                    <button type="submit" class="btn-danger w-full justify-center text-sm py-2.5">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        Record Expense
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endcan

{{-- ═══════════════════════════════════════════════════════════
     BULK VOID MODAL
═══════════════════════════════════════════════════════════ --}}
@can('manage_finance')
<div x-show="bulkVoidOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
    <div class="fixed inset-0 bg-black/50" @click="bulkVoidOpen = false"></div>
    <div class="relative bg-white dark:bg-gray-800 rounded-2xl shadow-xl max-w-md w-full p-6 z-10">

        <div class="flex items-center gap-3 mb-4">
            <div class="w-10 h-10 rounded-xl flex items-center justify-center flex-shrink-0"
                 style="background:rgba(239,68,68,0.1)">
                <svg class="w-5 h-5 text-red-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/>
                </svg>
            </div>
            <div>
                <h3 class="text-base font-bold text-gray-900 dark:text-white">Void Selected Payments</h3>
                <p class="text-xs text-gray-400 mt-0.5"
                   x-text="`${selected.length} payment${selected.length !== 1 ? 's' : ''} will be permanently voided`"></p>
            </div>
        </div>

        <div class="mb-4 p-3 rounded-xl text-xs font-medium text-amber-700 bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800">
            This action cannot be undone. Voided payments remain visible but are excluded from income totals.
        </div>

        <form method="POST" action="{{ route('admin.finance.income.bulk-void') }}"
              @submit="
                  const c = document.getElementById('bulk-void-ids');
                  c.innerHTML = '';
                  selected.forEach(id => {
                      const inp = document.createElement('input');
                      inp.type = 'hidden'; inp.name = 'ids[]'; inp.value = id;
                      c.appendChild(inp);
                  });
              ">
            @csrf
            @method('PATCH')
            <div id="bulk-void-ids"></div>

            <div class="mb-4 space-y-1">
                <label class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">
                    Reason for voiding <span class="text-red-500">*</span>
                </label>
                <textarea name="void_reason" required rows="3" class="form-input w-full text-sm"
                          placeholder="State the reason these payments are being voided…"></textarea>
            </div>

            <div class="flex gap-3 justify-end">
                <button type="button" @click="bulkVoidOpen = false" class="btn-secondary text-sm">
                    Cancel
                </button>
                <button type="submit" class="btn-danger text-sm">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636"/>
                    </svg>
                    <span x-text="`Void ${selected.length} Payment${selected.length !== 1 ? 's' : ''}`"></span>
                </button>
            </div>
        </form>
    </div>
</div>
@endcan

</div>{{-- end x-data --}}

@push('scripts')
<script>
(function () {
    // _lf('pay') or _lf('exp') — fetch filtered results without a page reload
    window._lf = async function (ns) {
        const formId    = ns === 'pay' ? 'pay-filter-form' : 'exp-filter-form';
        const resultsId = ns === 'pay' ? 'pay-results'     : 'exp-results';
        const iconId    = ns === 'pay' ? 'pay-search-icon' : 'exp-search-icon';
        const spinId    = ns === 'pay' ? 'pay-search-spin' : 'exp-search-spin';

        const form    = document.getElementById(formId);
        const results = document.getElementById(resultsId);
        if (!form || !results) return;

        // Show spinner
        const icon = document.getElementById(iconId);
        const spin = document.getElementById(spinId);
        if (icon) icon.style.display = 'none';
        if (spin) spin.style.display = '';
        results.style.opacity = '0.45';
        results.style.pointerEvents = 'none';

        try {
            const params = new URLSearchParams(new FormData(form));
            const url    = window.location.pathname + '?' + params.toString();

            const resp = await fetch(url, {
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html' }
            });
            const html = await resp.text();
            const doc  = new DOMParser().parseFromString(html, 'text/html');
            const fresh = doc.getElementById(resultsId);

            if (fresh) {
                results.innerHTML = fresh.innerHTML;
                // Re-init Alpine for newly injected elements
                if (window.Alpine) Alpine.initTree(results);
            }

            // Update browser URL without reload
            history.replaceState({}, '', url);
        } catch (e) {
            console.error('Live filter fetch failed', e);
        } finally {
            if (icon) icon.style.display = '';
            if (spin) spin.style.display = 'none';
            results.style.opacity = '';
            results.style.pointerEvents = '';
        }
    };
})();
</script>
@endpush
@endsection
