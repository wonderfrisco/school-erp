@extends('student.layout')
@section('page_title', 'My Fees')

@section('content')
@php
    $termsByYear    = $terms->groupBy('academic_year_id');
    $selectedYearId = $selectedTerm?->academic_year_id ?? $terms->first()?->academic_year_id;
    $termMap        = $termsByYear->map(fn($ts) =>
        $ts->map(fn($t) => ['id' => $t->id, 'name' => $t->name])->values()
    );
    $balance  = $selectedTerm ? ($totalBilled - $totalPaid) : 0;
    $paidPct  = $totalBilled > 0 ? min(100, round(($totalPaid / $totalBilled) * 100)) : 0;
    $cleared  = $totalBilled > 0 && $balance <= 0;
    $currency = school_currency();
@endphp

<div class="space-y-5" x-data="feesSelector({{ Js::from($termMap) }}, {{ $selectedYearId ?? 'null' }}, {{ $selectedTerm?->id ?? 'null' }})">

    {{-- ── Navigation ─────────────────────────────────────────── --}}
    <form id="fees-form" method="GET">
        <input type="hidden" name="term_id" :value="selectedTermId">
        <div class="flex items-center justify-between gap-3 flex-wrap">
            <h1 class="text-xl font-bold text-gray-900 dark:text-white">My Fees</h1>
            <div class="flex items-center gap-2">
                {{-- Academic Year --}}
                <select x-model="selectedYear" @change="changeYear($event.target.value)"
                        class="text-sm border border-gray-200 dark:border-slate-600 rounded-xl px-3 py-2 bg-white dark:bg-slate-800 text-gray-700 dark:text-slate-300 dark:text-slate-200 focus:outline-none focus:ring-2 focus:ring-green-500">
                    @foreach($termsByYear as $yearId => $yearTerms)
                    <option value="{{ $yearId }}">{{ $yearTerms->first()->academicYear?->name ?? 'Unknown Year' }}</option>
                    @endforeach
                </select>
                {{-- Term --}}
                <select @change="selectTerm(parseInt($event.target.value))"
                        class="text-sm border border-gray-200 dark:border-slate-600 rounded-xl px-3 py-2 bg-white dark:bg-slate-800 text-gray-700 dark:text-slate-300 dark:text-slate-200 focus:outline-none focus:ring-2 focus:ring-green-500">
                    <template x-for="t in terms" :key="t.id">
                        <option :value="t.id" :selected="t.id === selectedTermId" x-text="t.name"></option>
                    </template>
                </select>
            </div>
        </div>
    </form>

    @if(!$selectedTerm)
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-200 dark:border-slate-700/60 p-10 text-center">
        <p class="text-sm text-gray-400 dark:text-slate-500">Select a term to view fee details.</p>
    </div>
    @else

    @php $balance = $totalBilled - $totalPaid; $paidPct = $totalBilled > 0 ? min(100, round(($totalPaid / $totalBilled) * 100)) : 0; $cleared = $totalBilled > 0 && $balance <= 0; @endphp

    {{-- ── Summary card ────────────────────────────────────────── --}}
    @php
        $borderColor  = $cleared ? 'border-emerald-400' : ($totalBilled > 0 ? 'border-amber-400' : 'border-gray-300');
        $statusColor  = $cleared ? 'text-emerald-600 bg-emerald-50' : ($totalBilled > 0 ? 'text-amber-600 dark:text-amber-400 bg-amber-50' : 'text-gray-500 dark:text-slate-400 bg-gray-100 dark:bg-slate-700/50');
        $amountColor  = $cleared ? 'text-emerald-600' : ($balance > 0 ? 'text-amber-600 dark:text-amber-400' : 'text-gray-900 dark:text-white');
        $barColor     = $cleared ? 'bg-emerald-500' : 'bg-amber-400';
    @endphp
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-200 dark:border-slate-700/60 border-l-4 {{ $borderColor }} overflow-hidden">
        <div class="p-5">
            {{-- Top row: term info + status badge --}}
            <div class="flex items-center justify-between mb-4">
                <p class="text-xs text-gray-400 dark:text-slate-500 font-medium">
                    {{ $selectedTerm->academicYear?->name }} &middot; {{ $selectedTerm->name }}
                </p>
                @if($cleared)
                <span class="flex items-center gap-1.5 text-xs font-bold {{ $statusColor }} px-2.5 py-1 rounded-full">
                    <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                    Fully Paid
                </span>
                @elseif($totalBilled > 0)
                <span class="flex items-center gap-1.5 text-xs font-bold {{ $statusColor }} px-2.5 py-1 rounded-full">
                    <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span>
                    Outstanding
                </span>
                @else
                <span class="text-xs font-semibold {{ $statusColor }} px-2.5 py-1 rounded-full">No Fees Set</span>
                @endif
            </div>

            {{-- Main balance figure --}}
            <p class="text-3xl font-black {{ $amountColor }} tracking-tight leading-none">
                {{ $currency }} {{ number_format(abs($balance), 2) }}
            </p>
            <p class="text-xs text-gray-400 dark:text-slate-500 mt-1 mb-5">
                {{ $balance > 0 ? 'Outstanding balance' : ($balance < 0 ? 'Credit / overpaid' : 'All fees cleared') }}
            </p>

            {{-- Progress bar --}}
            @if($totalBilled > 0)
            <div class="mb-5">
                <div class="flex justify-between text-[11px] text-gray-400 dark:text-slate-500 mb-1.5">
                    <span>{{ $paidPct }}% paid</span>
                    <span>{{ 100 - $paidPct }}% remaining</span>
                </div>
                <div class="h-2 bg-gray-100 dark:bg-slate-700/50 rounded-full overflow-hidden">
                    <div class="h-full {{ $barColor }} rounded-full transition-all duration-500"
                         style="width: {{ $paidPct }}%"></div>
                </div>
            </div>
            @endif

            {{-- Three stat chips --}}
            <div class="grid grid-cols-3 gap-3">
                <div class="bg-gray-50 dark:bg-slate-800/30 rounded-xl p-3 text-center">
                    <p class="text-sm font-bold text-gray-900 dark:text-white">{{ number_format($totalBilled, 2) }}</p>
                    <p class="text-[10px] text-gray-400 dark:text-slate-500 mt-0.5 uppercase tracking-wide">Billed</p>
                </div>
                <div class="bg-emerald-50 rounded-xl p-3 text-center">
                    <p class="text-sm font-bold text-emerald-700">{{ number_format($totalPaid, 2) }}</p>
                    <p class="text-[10px] text-emerald-500 mt-0.5 uppercase tracking-wide">Paid</p>
                </div>
                <div class="{{ $balance > 0 ? 'bg-amber-50' : 'bg-gray-50' }} rounded-xl p-3 text-center">
                    <p class="text-sm font-bold {{ $balance > 0 ? 'text-amber-700' : 'text-gray-500 dark:text-slate-400' }}">{{ number_format(abs($balance), 2) }}</p>
                    <p class="text-[10px] {{ $balance > 0 ? 'text-amber-400' : 'text-gray-400 dark:text-slate-500' }} mt-0.5 uppercase tracking-wide">{{ $balance < 0 ? 'Credit' : 'Balance' }}</p>
                </div>
            </div>
        </div>
    </div>

    {{-- ── Alert banner ────────────────────────────────────────── --}}
    @if($balance > 0)
    <div class="flex items-start gap-3 bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-500/30 rounded-2xl px-4 py-3.5">
        <svg class="w-4 h-4 text-amber-500 flex-shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        <p class="text-sm text-amber-800 dark:text-amber-300">
            You have an outstanding balance of <strong>{{ $currency }} {{ number_format($balance, 2) }}</strong>.
            Please visit the finance office to settle your fees.
        </p>
    </div>
    @elseif($cleared)
    <div class="flex items-start gap-3 bg-emerald-50 border border-emerald-200 rounded-2xl px-4 py-3.5">
        <svg class="w-4 h-4 text-emerald-500 flex-shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z"/></svg>
        <p class="text-sm text-emerald-800">All fees for <strong>{{ $selectedTerm->name }}</strong> have been settled. Thank you!</p>
    </div>
    @endif

    @include('partials.pta-dues', ['ptaAudience' => 'student'])

    {{-- ── Payment Plan Timeline ─────────────────────────────────── --}}
    @if(isset($activePlan) && $activePlan)
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-200 dark:border-slate-700/60 overflow-hidden">
        <div class="px-5 py-4 border-b border-gray-100 dark:border-slate-700/60 flex items-center justify-between">
            <div>
                <p class="text-sm font-bold text-gray-900 dark:text-white">Payment Plan</p>
                <p class="text-xs text-gray-400 dark:text-slate-500 mt-0.5">
                    {{ $activePlan->tranches->count() }} instalment(s) &middot;
                    {{ $currency }} {{ number_format($activePlan->paid_amount, 2) }} of {{ $currency }} {{ number_format($activePlan->total_amount, 2) }} paid
                </p>
            </div>
            <span class="text-xs font-bold text-amber-700 bg-amber-50 dark:bg-amber-900/30 dark:text-amber-400 px-2.5 py-1 rounded-full">Active Plan</span>
        </div>

        {{-- Progress bar --}}
        <div class="px-5 pt-4 pb-2">
            <div class="flex justify-between text-[11px] text-gray-400 dark:text-slate-500 mb-1.5">
                <span>{{ $activePlan->progressPercent() }}% paid</span>
                <span>{{ $currency }} {{ number_format($activePlan->outstandingAmount(), 2) }} remaining</span>
            </div>
            <div class="h-2 bg-gray-100 dark:bg-slate-700/50 rounded-full overflow-hidden">
                <div class="h-full {{ $activePlan->progressPercent() >= 100 ? 'bg-emerald-500' : 'bg-amber-400' }} rounded-full"
                     style="width:{{ $activePlan->progressPercent() }}%"></div>
            </div>
        </div>

        {{-- Tranche list --}}
        <div class="px-5 pb-4 pt-3 space-y-2">
            @foreach($activePlan->tranches as $tranche)
            @php $badge = $tranche->statusBadge(); @endphp
            <div class="flex items-center gap-3">
                <div class="w-7 h-7 rounded-full flex items-center justify-center text-[10px] font-bold flex-shrink-0"
                     style="background:{{ $badge['bg'] }};color:{{ $badge['color'] }}">
                    {{ $tranche->isPaid() ? '✓' : ($tranche->isWaived() ? '⊘' : $tranche->tranche_number) }}
                </div>
                <div class="flex-1 min-w-0">
                    <div class="flex items-center justify-between gap-2">
                        <p class="text-xs font-semibold text-gray-900 dark:text-white">
                            {{ $currency }} {{ number_format($tranche->amount, 2) }}
                        </p>
                        <span class="text-[10px] font-bold px-2 py-0.5 rounded-full"
                              style="background:{{ $badge['bg'] }};color:{{ $badge['color'] }}">
                            {{ $badge['label'] }}
                        </span>
                    </div>
                    <p class="text-[11px] text-gray-400 dark:text-slate-500">
                        Due {{ $tranche->due_date->format('d M Y') }}
                        @if($tranche->isPaid()) &middot; Paid {{ $tranche->paid_at?->format('d M Y') }}@endif
                    </p>
                </div>
            </div>
            @endforeach
        </div>
    </div>
    @endif

    {{-- ── Pay Online ─────────────────────────────────────────────── --}}
    @if($balance > 0)
    @php
        $gwName    = match($gateway ?? 'paystack') { 'hubtel' => 'Hubtel', 'flutterwave' => 'Flutterwave', default => 'Paystack' };
        $feeItems  = $feeBreakdown['items'] ?? [];
        $unpaidItems = array_filter($feeItems, fn($i) => $i['remaining'] > 0);
    @endphp
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-200 dark:border-slate-700/60 overflow-hidden"
         x-data="feePayForm({{ Js::from(array_values($unpaidItems)) }}, {{ $balance }})">
        <div class="px-5 py-4 border-b border-gray-100 dark:border-slate-700/60 flex items-center justify-between">
            <div>
                <p class="text-sm font-bold text-gray-900 dark:text-white">Pay Online</p>
                <p class="text-xs text-gray-400 dark:text-slate-500 mt-0.5">Pay your fees securely via {{ $gwName }}</p>
            </div>
            <button type="button" @click="showForm = !showForm"
                    x-show="!showForm"
                    class="flex items-center gap-1.5 bg-green-600 hover:bg-green-700 text-white text-xs font-bold px-4 py-2 rounded-xl transition-colors">
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                Pay Now
            </button>
        </div>

        <form method="POST" action="{{ route('student.fees.pay') }}"
              x-show="showForm" x-cloak x-transition
              @submit="paying = true"
              class="p-5 space-y-4">
            @csrf
            <input type="hidden" name="term_id" value="{{ $selectedTerm->id }}">
            <input type="hidden" name="fee_category_id" :value="selectedCat === 'all' ? '' : selectedCat">

            {{-- Category selector --}}
            <div>
                <label class="block text-xs font-semibold text-gray-600 dark:text-slate-400 mb-2">What are you paying for?</label>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                    {{-- Pay Full / General option --}}
                    <button type="button" @click="selectCategory('all')"
                            class="relative flex items-center gap-3 p-3 rounded-xl border-2 text-left transition-all"
                            :class="selectedCat === 'all'
                                ? 'border-green-500 bg-green-50 dark:bg-green-900/20'
                                : 'border-gray-200 dark:border-slate-600 hover:border-gray-300 dark:hover:border-slate-500'">
                        <div class="w-9 h-9 rounded-lg flex items-center justify-center flex-shrink-0"
                             :class="selectedCat === 'all' ? 'bg-green-100 dark:bg-green-800/40' : 'bg-gray-100 dark:bg-slate-700/50'">
                            <svg class="w-4 h-4" :class="selectedCat === 'all' ? 'text-green-600 dark:text-green-400' : 'text-gray-400 dark:text-slate-500'" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/>
                            </svg>
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-bold" :class="selectedCat === 'all' ? 'text-green-800 dark:text-green-300' : 'text-gray-700 dark:text-slate-300'">
                                Pay Full Balance
                            </p>
                            <p class="text-[11px]" :class="selectedCat === 'all' ? 'text-green-600 dark:text-green-400' : 'text-gray-400 dark:text-slate-500'">
                                {{ $currency }} {{ number_format($balance, 2) }} total outstanding
                            </p>
                        </div>
                        <div class="w-4 h-4 rounded-full border-2 flex items-center justify-center flex-shrink-0"
                             :class="selectedCat === 'all' ? 'border-green-500 bg-green-500' : 'border-gray-300 dark:border-slate-500'">
                            <svg x-show="selectedCat === 'all'" x-cloak class="w-2.5 h-2.5 text-white" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                        </div>
                    </button>

                    {{-- Per-category options --}}
                    <template x-for="item in items" :key="item.fee_category_id">
                        <button type="button" @click="selectCategory(item.fee_category_id)"
                                class="relative flex items-center gap-3 p-3 rounded-xl border-2 text-left transition-all"
                                :class="selectedCat == item.fee_category_id
                                    ? 'border-green-500 bg-green-50 dark:bg-green-900/20'
                                    : 'border-gray-200 dark:border-slate-600 hover:border-gray-300 dark:hover:border-slate-500'">
                            <div class="w-9 h-9 rounded-lg flex items-center justify-center flex-shrink-0"
                                 :class="selectedCat == item.fee_category_id ? 'bg-green-100 dark:bg-green-800/40' : (item.is_compulsory ? 'bg-red-50 dark:bg-red-900/20' : 'bg-gray-100 dark:bg-slate-700/50')">
                                <svg class="w-4 h-4" :class="selectedCat == item.fee_category_id ? 'text-green-600 dark:text-green-400' : (item.is_compulsory ? 'text-red-500' : 'text-gray-400 dark:text-slate-500')" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/>
                                </svg>
                            </div>
                            <div class="flex-1 min-w-0">
                                <p class="text-sm font-bold" :class="selectedCat == item.fee_category_id ? 'text-green-800 dark:text-green-300' : 'text-gray-700 dark:text-slate-300'" x-text="item.name"></p>
                                <p class="text-[11px]" :class="selectedCat == item.fee_category_id ? 'text-green-600 dark:text-green-400' : 'text-gray-400 dark:text-slate-500'">
                                    <span x-text="'{{ $currency }} ' + item.remaining.toFixed(2) + ' remaining'"></span>
                                    <span x-show="item.paid > 0" class="ml-1 opacity-60" x-text="'(' + item.paid.toFixed(2) + ' paid)'"></span>
                                </p>
                            </div>
                            <div class="flex flex-col items-end gap-1 flex-shrink-0">
                                <div class="w-4 h-4 rounded-full border-2 flex items-center justify-center"
                                     :class="selectedCat == item.fee_category_id ? 'border-green-500 bg-green-500' : 'border-gray-300 dark:border-slate-500'">
                                    <svg x-show="selectedCat == item.fee_category_id" x-cloak class="w-2.5 h-2.5 text-white" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                                </div>
                                <span x-show="item.is_compulsory" class="text-[9px] font-bold text-red-500 uppercase">Required</span>
                            </div>
                        </button>
                    </template>
                </div>
            </div>

            {{-- Amount + Email row --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-slate-400 mb-1.5">Amount ({{ $currency }})</label>
                    <input type="number" name="amount" x-model.number="payAmount"
                           min="1" :max="maxAmount" step="0.01" required
                           class="w-full h-11 px-3 border border-gray-200 dark:border-slate-600 rounded-xl bg-white dark:bg-slate-800 text-gray-900 dark:text-white text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-green-500">
                    <p class="text-[11px] text-gray-400 dark:text-slate-500 mt-1">
                        Max: <span x-text="'{{ $currency }} ' + maxAmount.toFixed(2)"></span>
                        <span x-show="selectedCat !== 'all' && payAmount > selectedRemaining" class="text-blue-500 font-medium ml-1">
                            — excess will be applied to other fees
                        </span>
                    </p>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-slate-400 mb-1.5">Email Address</label>
                    <input type="email" name="email" value="{{ $student->email ?? auth('student_portal')->user()?->email ?? '' }}" required
                           class="w-full h-11 px-3 border border-gray-200 dark:border-slate-600 rounded-xl bg-white dark:bg-slate-800 text-gray-900 dark:text-white text-sm focus:outline-none focus:ring-2 focus:ring-green-500"
                           placeholder="your@email.com">
                </div>
            </div>

            {{-- Allocation preview --}}
            <div x-show="payAmount > 0 && allocationPreview.length > 0" x-cloak
                 class="bg-gray-50 dark:bg-slate-800/40 rounded-xl p-3 space-y-1.5">
                <p class="text-[11px] font-bold text-gray-500 dark:text-slate-400 uppercase tracking-wide mb-1">Payment will be applied to:</p>
                <template x-for="a in allocationPreview" :key="a.name">
                    <div class="flex items-center justify-between text-xs">
                        <div class="flex items-center gap-2">
                            <svg class="w-3 h-3 text-green-500" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                            <span class="font-medium text-gray-700 dark:text-slate-300" x-text="a.name"></span>
                        </div>
                        <span class="font-bold text-gray-900 dark:text-white" x-text="'{{ $currency }} ' + a.amount.toFixed(2)"></span>
                    </div>
                </template>
            </div>

            {{-- Submit --}}
            <div class="flex items-center gap-3 pt-1">
                <button type="submit" :disabled="paying || payAmount < 1"
                        class="flex items-center gap-2 bg-green-600 hover:bg-green-700 disabled:opacity-50 disabled:cursor-not-allowed text-white text-sm font-bold px-6 py-2.5 rounded-xl transition-colors">
                    <svg x-show="!paying" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                    <svg x-show="paying" x-cloak class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/></svg>
                    <span x-text="paying ? 'Connecting to {{ $gwName }}…' : 'Pay {{ $currency }} ' + parseFloat(payAmount).toFixed(2) + ' via {{ $gwName }}'"></span>
                </button>
                <button type="button" @click="showForm = false"
                        class="text-xs text-gray-400 dark:text-slate-500 hover:text-gray-600 dark:hover:text-slate-300">Cancel</button>
            </div>

            <p class="text-[11px] text-gray-400 dark:text-slate-500 flex items-center gap-1.5">
                <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                Secured by {{ $gwName }}. You will be redirected to complete payment.
            </p>
        </form>
    </div>
    @endif

    {{-- ── Fee Schedule ────────────────────────────────────────── --}}
    @if($schedules->isNotEmpty())
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-200 dark:border-slate-700/60 overflow-hidden">
        <div class="px-5 py-4 border-b border-gray-100 dark:border-slate-700/60 flex items-center justify-between">
            <div>
                <p class="text-sm font-bold text-gray-900 dark:text-white">Fee Schedule</p>
                <p class="text-xs text-gray-400 dark:text-slate-500 mt-0.5">What you are billed for {{ $selectedTerm->name }}</p>
            </div>
            <span class="text-xs font-semibold text-gray-500 dark:text-slate-400 bg-gray-100 dark:bg-slate-700/50 px-2.5 py-1 rounded-full">
                {{ $schedules->count() }} {{ Str::plural('item', $schedules->count()) }}
            </span>
        </div>
        <div class="divide-y divide-gray-50 dark:divide-slate-700/50">
            @foreach($schedules as $sch)
            <div class="flex items-center gap-4 px-5 py-3.5">
                <div class="w-8 h-8 rounded-xl flex items-center justify-center flex-shrink-0
                    {{ $sch->feeCategory?->is_compulsory ? 'bg-red-50' : 'bg-gray-100 dark:bg-slate-700/50' }}">
                    <svg class="w-4 h-4 {{ $sch->feeCategory?->is_compulsory ? 'text-red-500' : 'text-gray-400 dark:text-slate-500' }}"
                         fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/>
                    </svg>
                </div>
                <div class="flex-1 min-w-0">
                    <p class="text-sm font-semibold text-gray-900 dark:text-white">{{ $sch->feeCategory?->name }}</p>
                    <p class="text-[11px] text-gray-400 dark:text-slate-500 mt-0.5">
                        Due: {{ $sch->due_date?->format('d M Y') ?? 'No due date' }}
                        @if($sch->due_date && $sch->due_date->isPast() && $balance > 0)
                        <span class="text-red-500 font-medium">&middot; Overdue</span>
                        @endif
                    </p>
                </div>
                <div class="text-right flex-shrink-0">
                    <p class="text-sm font-bold text-gray-900 dark:text-white">{{ $currency }} {{ number_format($sch->amount, 2) }}</p>
                    @if($sch->feeCategory?->is_compulsory)
                    <span class="text-[10px] font-bold text-red-600 bg-red-50 dark:bg-red-900/20 px-1.5 py-0.5 rounded">Compulsory</span>
                    @else
                    <span class="text-[10px] font-semibold text-gray-400 dark:text-slate-500 bg-gray-100 dark:bg-slate-700/50 px-1.5 py-0.5 rounded">Optional</span>
                    @endif
                </div>
            </div>
            @endforeach
        </div>
        <div class="flex items-center justify-between px-5 py-3.5 bg-gray-50 dark:bg-slate-800/30 border-t border-gray-100 dark:border-slate-700/60">
            <p class="text-sm font-bold text-gray-700 dark:text-slate-300">Total Billed</p>
            <p class="text-sm font-bold text-gray-900 dark:text-white">{{ $currency }} {{ number_format($totalBilled, 2) }}</p>
        </div>
    </div>
    @elseif($student->class_id)
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-200 dark:border-slate-700/60 p-10 text-center">
        <svg class="w-10 h-10 text-gray-200 mx-auto mb-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
        <p class="text-sm font-medium text-gray-400 dark:text-slate-500">No fee schedule set for {{ $selectedTerm->name }} yet.</p>
    </div>
    @else
    <div class="flex items-start gap-3 bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-500/30 rounded-2xl px-4 py-3.5">
        <svg class="w-4 h-4 text-amber-500 flex-shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        <p class="text-sm text-amber-800 dark:text-amber-300">You have not been assigned to a class yet. Fee information will be available once you are fully admitted.</p>
    </div>
    @endif

    {{-- ── Payment History ─────────────────────────────────────── --}}
    @php $allPaymentCount = $payments->count() + ($onlinePayments ?? collect())->count(); @endphp
    @if($allPaymentCount > 0)
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-200 dark:border-slate-700/60 overflow-hidden">
        <div class="px-5 py-4 border-b border-gray-100 dark:border-slate-700/60 flex items-center justify-between">
            <div>
                <p class="text-sm font-bold text-gray-900 dark:text-white">Payment History</p>
                <p class="text-xs text-gray-400 dark:text-slate-500 mt-0.5">All payments for {{ $selectedTerm->name }}</p>
            </div>
            <span class="text-xs font-semibold text-emerald-700 bg-emerald-50 dark:bg-emerald-900/30 dark:text-emerald-400 px-2.5 py-1 rounded-full">
                {{ $allPaymentCount }} {{ Str::plural('payment', $allPaymentCount) }}
            </span>
        </div>
        <div class="divide-y divide-gray-50 dark:divide-slate-700/50">
            {{-- Online payments --}}
            @foreach(($onlinePayments ?? collect()) as $op)
            <div class="flex items-center gap-4 px-5 py-3.5">
                <div class="w-9 h-9 rounded-xl bg-blue-50 dark:bg-blue-900/30 flex items-center justify-center flex-shrink-0">
                    <svg class="w-4 h-4 text-blue-600 dark:text-blue-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/>
                    </svg>
                </div>
                <div class="flex-1 min-w-0">
                    <p class="text-sm font-semibold text-gray-900 dark:text-white">
                        Online Payment
                        <span class="text-[10px] font-medium text-blue-600 dark:text-blue-400 bg-blue-50 dark:bg-blue-900/30 px-1.5 py-0.5 rounded ml-1">{{ ucfirst($op->gateway) }}</span>
                    </p>
                    <div class="flex items-center gap-2 mt-0.5">
                        <p class="text-[11px] text-gray-400 dark:text-slate-500">{{ $op->paid_at->format('d M Y, H:i') }}</p>
                        @if($op->receipt_number)
                        <span class="text-[10px] text-gray-300 dark:text-slate-600">&middot;</span>
                        <p class="text-[11px] font-mono text-gray-400 dark:text-slate-500">{{ $op->receipt_number }}</p>
                        @endif
                    </div>
                </div>
                <p class="text-sm font-bold text-emerald-600 dark:text-emerald-400 flex-shrink-0">
                    +{{ $currency }} {{ number_format($op->amount, 2) }}
                </p>
            </div>
            @endforeach

            {{-- Manual/office payments --}}
            @foreach($payments as $pay)
            <div class="flex items-center gap-4 px-5 py-3.5">
                <div class="w-9 h-9 rounded-xl bg-emerald-50 dark:bg-emerald-900/30 flex items-center justify-center flex-shrink-0">
                    <svg class="w-4 h-4 text-emerald-600 dark:text-emerald-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                    </svg>
                </div>
                <div class="flex-1 min-w-0">
                    <p class="text-sm font-semibold text-gray-900 dark:text-white">
                        {{ $pay->category?->name ?? 'Payment' }}
                    </p>
                    <div class="flex items-center gap-2 mt-0.5">
                        <p class="text-[11px] text-gray-400 dark:text-slate-500">{{ $pay->payment_date->format('d M Y') }}</p>
                        @if($pay->receipt_number)
                        <span class="text-[10px] text-gray-300 dark:text-slate-600">&middot;</span>
                        <p class="text-[11px] font-mono text-gray-400 dark:text-slate-500">{{ $pay->receipt_number }}</p>
                        @endif
                        @if($pay->payment_method)
                        <span class="text-[10px] text-gray-300 dark:text-slate-600">&middot;</span>
                        <p class="text-[11px] text-gray-400 dark:text-slate-500 capitalize">{{ str_replace('_', ' ', $pay->payment_method) }}</p>
                        @endif
                    </div>
                </div>
                <p class="text-sm font-bold text-emerald-600 dark:text-emerald-400 flex-shrink-0">
                    +{{ $currency }} {{ number_format($pay->amount, 2) }}
                </p>
            </div>
            @endforeach
        </div>
        <div class="flex items-center justify-between px-5 py-3.5 bg-emerald-50 dark:bg-emerald-900/20 border-t border-emerald-100 dark:border-emerald-500/20">
            <p class="text-sm font-bold text-emerald-800 dark:text-emerald-300">Total Paid</p>
            <p class="text-sm font-bold text-emerald-700 dark:text-emerald-400">{{ $currency }} {{ number_format($totalPaid, 2) }}</p>
        </div>
    </div>
    @endif

    @endif {{-- selectedTerm --}}
</div>
@endsection

@push('scripts')
<script>
function feesSelector(termsByYear, selectedYear, selectedTermId) {
    return {
        termsByYear,
        selectedYear: String(selectedYear ?? Object.keys(termsByYear)[0] ?? ''),
        selectedTermId,
        get terms() { return this.termsByYear[this.selectedYear] ?? []; },
        changeYear(yearId) {
            this.selectedYear = String(yearId);
            const ts = this.termsByYear[yearId] ?? [];
            this.selectedTermId = ts.length ? ts[0].id : null;
            this.$nextTick(() => document.getElementById('fees-form').submit());
        },
        selectTerm(termId) {
            this.selectedTermId = parseInt(termId);
            this.$nextTick(() => document.getElementById('fees-form').submit());
        },
    };
}

function feePayForm(items, totalBalance) {
    return {
        items,
        totalBalance,
        selectedCat: 'all',
        payAmount: totalBalance,
        paying: false,
        showForm: false,

        get selectedRemaining() {
            if (this.selectedCat === 'all') return this.totalBalance;
            const item = this.items.find(i => i.fee_category_id == this.selectedCat);
            return item ? item.remaining : 0;
        },

        get maxAmount() {
            return this.totalBalance;
        },

        selectCategory(catId) {
            this.selectedCat = catId;
            if (catId === 'all') {
                this.payAmount = this.totalBalance;
            } else {
                const item = this.items.find(i => i.fee_category_id == catId);
                this.payAmount = item ? item.remaining : 0;
            }
        },

        get allocationPreview() {
            let amount = this.payAmount;
            if (amount <= 0) return [];

            let ordered = [...this.items].filter(i => i.remaining > 0);

            if (this.selectedCat !== 'all') {
                ordered.sort((a, b) => {
                    const aFirst = a.fee_category_id == this.selectedCat ? 0 : 1;
                    const bFirst = b.fee_category_id == this.selectedCat ? 0 : 1;
                    if (aFirst !== bFirst) return aFirst - bFirst;
                    if (a.is_compulsory !== b.is_compulsory) return b.is_compulsory - a.is_compulsory;
                    return a.remaining - b.remaining;
                });
            }

            const result = [];
            for (const item of ordered) {
                if (amount <= 0) break;
                const alloc = Math.min(item.remaining, amount);
                result.push({ name: item.name, amount: alloc });
                amount -= alloc;
            }
            return result;
        },
    };
}
</script>
@endpush
