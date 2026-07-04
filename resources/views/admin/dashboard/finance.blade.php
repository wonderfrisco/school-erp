@extends('layouts.app')
@section('page_title', 'Finance Dashboard')
@section('content')
@php $firstName = explode(' ', auth()->user()->name)[0]; $currency = school_money(0) ? substr(school_money(0), 0, strpos(school_money(0), '0')) : 'GHS '; @endphp
@php
    $fCategories = \App\Models\FinanceCategory::where('type', 'income')->orderBy('name')->get();
    $eCategories = \App\Models\FinanceCategory::where('type', 'expense')->orderBy('name')->get();
    $activeTerm = \App\Models\Term::where('is_active', true)->first();
    $paymentMethods = \App\Models\FinancePayment::PAYMENT_METHODS ?? ['cash'=>'Cash','bank_transfer'=>'Bank Transfer','mobile_money'=>'Mobile Money','cheque'=>'Cheque'];
@endphp
<div class="space-y-5" x-data="{ payOpen: false, expOpen: false }">
@include('admin.dashboard._role-switcher')

<div class="flex items-center justify-between gap-4">
    <div>
        <h1 class="text-xl font-bold text-gray-900 dark:text-white">Finance Dashboard</h1>
        <p class="text-xs text-gray-400 mt-0.5">{{ $term?->name ?? 'No active term' }} &middot; {{ now()->format('d F Y') }}</p>
    </div>
    <div style="display:flex;gap:8px">
        @can('manage_finance')
        <button @click="payOpen = true" style="display:inline-flex;align-items:center;gap:6px;padding:8px 16px;font-size:12px;font-weight:700;color:#fff;background:#059669;border:none;border-radius:10px;cursor:pointer;transition:all .2s;box-shadow:0 2px 8px rgba(5,150,105,.25)" onmouseover="this.style.transform='translateY(-1px)'" onmouseout="this.style.transform=''">
            <svg style="width:14px;height:14px" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
            Record Payment
        </button>
        @endcan
        @canany(['manage_expenses', 'manage_finance'])
        <button @click="expOpen = true" style="display:inline-flex;align-items:center;gap:6px;padding:8px 16px;font-size:12px;font-weight:700;color:#fff;background:#ef4444;border:none;border-radius:10px;cursor:pointer;transition:all .2s;box-shadow:0 2px 8px rgba(239,68,68,.25)" onmouseover="this.style.transform='translateY(-1px)'" onmouseout="this.style.transform=''">
            <svg style="width:14px;height:14px" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M20 12H4"/></svg>
            Record Expense
        </button>
        @endcan
    </div>
</div>

{{-- KPIs --}}
<div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
    {{-- Term Income --}}
    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm p-4 flex items-start gap-3" style="border-top:3px solid #10b981">
        <div class="w-9 h-9 rounded-xl flex items-center justify-center flex-shrink-0 mt-0.5 bg-emerald-50 dark:bg-emerald-900/20">
            <svg class="w-4.5 h-4.5 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        </div>
        <div class="min-w-0">
            <p class="text-lg font-black text-emerald-600 leading-none truncate">{{ school_money($income) }}</p>
            <p class="text-[10px] text-gray-400 mt-1">Term Income</p>
        </div>
    </div>
    {{-- Term Expenses --}}
    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm p-4 flex items-start gap-3" style="border-top:3px solid #ef4444">
        <div class="w-9 h-9 rounded-xl flex items-center justify-center flex-shrink-0 mt-0.5 bg-red-50 dark:bg-red-900/20">
            <svg class="w-4.5 h-4.5 text-red-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
        </div>
        <div class="min-w-0">
            <p class="text-lg font-black text-red-500 leading-none truncate">{{ school_money($expense) }}</p>
            <p class="text-[10px] text-gray-400 mt-1">Term Expenses</p>
        </div>
    </div>
    {{-- Today --}}
    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm p-4 flex items-start gap-3" style="border-top:3px solid var(--primary)">
        <div class="w-9 h-9 rounded-xl flex items-center justify-center flex-shrink-0 mt-0.5" style="background:color-mix(in srgb, var(--primary) 12%, white)">
            <svg class="w-4.5 h-4.5" style="color:var(--primary)" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
        </div>
        <div class="min-w-0">
            <p class="text-lg font-black leading-none truncate" style="color:var(--primary)">{{ school_money($todayCollected) }}</p>
            <p class="text-[10px] text-gray-400 mt-1">Today ({{ $todayCount }} payments)</p>
        </div>
    </div>
    {{-- Net Balance --}}
    @php $netPositive = ($income - $expense) >= 0; @endphp
    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm p-4 flex items-start gap-3" style="border-top:3px solid {{ $netPositive ? '#2563eb' : '#ef4444' }}">
        <div class="w-9 h-9 rounded-xl flex items-center justify-center flex-shrink-0 mt-0.5 {{ $netPositive ? 'bg-blue-50 dark:bg-blue-900/20' : 'bg-red-50 dark:bg-red-900/20' }}">
            <svg class="w-4.5 h-4.5 {{ $netPositive ? 'text-blue-600' : 'text-red-500' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $netPositive ? 'M13 7h8m0 0v8m0-8l-8 8-4-4-6 6' : 'M13 17h8m0 0V9m0 8l-8-8-4 4-6-6' }}"/></svg>
        </div>
        <div class="min-w-0">
            <p class="text-lg font-black leading-none truncate {{ $netPositive ? 'text-blue-600 dark:text-blue-400' : 'text-red-500' }}">{{ school_money($income - $expense) }}</p>
            <p class="text-[10px] text-gray-400 mt-1">Net Balance</p>
        </div>
    </div>
</div>

{{-- Collection Rate --}}
@if($collectionRate > 0)
<div class="card p-4">
    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:8px">
        <span style="font-size:11px;font-weight:700;color:#6b7280">Fee Collection Rate</span>
        <span style="font-size:14px;font-weight:900;color:{{ $collectionRate >= 70 ? '#059669' : ($collectionRate >= 40 ? '#f59e0b' : '#ef4444') }}">{{ $collectionRate }}%</span>
    </div>
    <div style="height:8px;background:#f3f4f6;border-radius:20px;overflow:hidden">
        <div style="height:100%;border-radius:20px;background:{{ $collectionRate >= 70 ? '#059669' : ($collectionRate >= 40 ? '#f59e0b' : '#ef4444') }};width:{{ min(100, $collectionRate) }}%;transition:width .5s"></div>
    </div>
</div>
@endif

<div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
    {{-- Revenue vs Expenses Chart --}}
    <div class="card p-5">
        <h3 class="text-sm font-bold text-gray-900 dark:text-white mb-4">Revenue vs Expenses (6 months)</h3>
        <div style="height:220px"><canvas id="revenueChart"></canvas></div>
    </div>

    {{-- Income by Category (Doughnut) --}}
    <div class="card p-5">
        <h3 class="text-sm font-bold text-gray-900 dark:text-white mb-4">Income by Category</h3>
        @if(!empty($incomeByCategory))
        <div style="height:220px"><canvas id="categoryChart"></canvas></div>
        @else
        <div style="height:220px;display:flex;align-items:center;justify-content:center;color:#9ca3af;font-size:12px">No category data</div>
        @endif
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
    {{-- Daily Collection Trend --}}
    <div class="card p-5 lg:col-span-2">
        <h3 class="text-sm font-bold text-gray-900 dark:text-white mb-4">Daily Collections (14 days)</h3>
        @if(!empty($dailyIncome))
        <div style="height:180px"><canvas id="dailyChart"></canvas></div>
        @else
        <div style="height:180px;display:flex;align-items:center;justify-content:center;color:#9ca3af;font-size:12px">No daily data</div>
        @endif
    </div>

    {{-- Payment Methods --}}
    <div class="card p-5">
        <h3 class="text-sm font-bold text-gray-900 dark:text-white mb-4">Payment Methods</h3>
        @if(!empty($paymentMethods))
        <div style="height:180px"><canvas id="methodChart"></canvas></div>
        @else
        <div style="height:180px;display:flex;align-items:center;justify-content:center;color:#9ca3af;font-size:12px">No method data</div>
        @endif
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
    {{-- Top Debtors --}}
    <div class="card p-0 overflow-hidden">
        <div class="px-5 py-3 bg-gray-50 dark:bg-gray-700/30 border-b border-gray-100 dark:border-gray-700">
            <h3 class="text-xs font-bold text-gray-500 uppercase tracking-wider">Top Debtors</h3>
        </div>
        @if(count($topDebtors) > 0)
        <div class="divide-y divide-gray-50 dark:divide-gray-700/50 max-h-60 overflow-y-auto">
            @foreach($topDebtors as $d)
            <div class="px-5 py-2.5 flex items-center justify-between text-xs">
                <span class="font-medium text-gray-700 dark:text-gray-300">{{ $d['name'] }}</span>
                <span class="font-bold text-red-500">{{ school_money($d['owed']) }}</span>
            </div>
            @endforeach
        </div>
        @else
        <div class="py-8 text-center text-xs text-gray-400">No debtors found</div>
        @endif
    </div>

    {{-- Quick Links --}}
    <div class="card p-5">
        <h3 class="text-xs font-bold text-gray-500 uppercase tracking-wider mb-3">Quick Links</h3>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px">
            @foreach([
                ['Finance', route('admin.finance.index'), '#059669', 'M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z'],
                ['Reports', route('admin.finance.reports'), '#3b82f6', 'M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z'],
                ['Fee Schedules', route('admin.finance.fee-schedules'), '#8b5cf6', 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2'],
                ['Student Ledger', route('admin.finance.student-ledger'), '#f59e0b', 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z'],
            ] as [$label, $url, $color, $path])
            <a href="{{ $url }}" style="display:flex;align-items:center;gap:8px;padding:10px 12px;border-radius:10px;text-decoration:none;color:#374151;font-size:11px;font-weight:600;transition:background .12s;border:1px solid #f3f4f6" onmouseover="this.style.background='#f9fafb'" onmouseout="this.style.background=''">
                <svg style="width:14px;height:14px;color:{{ $color }};flex-shrink:0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $path }}"/></svg>
                {{ $label }}
            </a>
            @endforeach
        </div>
    </div>
</div>

{{-- ═══ RECORD PAYMENT DRAWER ═══ --}}
<div class="fin-backdrop" :class="payOpen ? 'active' : ''" @click="payOpen = false"></div>
<div class="fin-drawer" :class="payOpen ? 'fin-drawer-open' : ''">
        <div style="padding:20px 24px;background:linear-gradient(135deg,#059669,#0ea5e9);flex-shrink:0">
            <div style="display:flex;align-items:center;justify-content:space-between">
                <div style="display:flex;align-items:center;gap:12px">
                    <div style="width:40px;height:40px;border-radius:12px;background:rgba(255,255,255,.15);display:flex;align-items:center;justify-content:center">
                        <svg style="width:20px;height:20px;color:#fff" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </div>
                    <div>
                        <h2 style="font-size:16px;font-weight:800;color:#fff">Record Payment</h2>
                        <p style="font-size:10px;color:rgba(255,255,255,.7);margin-top:2px">{{ $activeTerm?->name ?? 'Current Term' }} — {{ \App\Models\AcademicYear::current()?->name ?? '' }}</p>
                    </div>
                </div>
                <button @click="payOpen = false" style="width:32px;height:32px;border-radius:10px;background:rgba(255,255,255,.15);border:none;cursor:pointer;display:flex;align-items:center;justify-content:center;color:#fff;transition:background .15s" onmouseover="this.style.background='rgba(255,255,255,.25)'" onmouseout="this.style.background='rgba(255,255,255,.15)'"><svg style="width:16px;height:16px" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg></button>
            </div>
        </div>
        <div style="flex:1;overflow-y:auto;padding:24px">
            <form method="POST" action="{{ route('admin.finance.income.store') }}" style="display:flex;flex-direction:column;gap:16px">
                @csrf
                <input type="hidden" name="term_id" value="{{ $activeTerm?->id }}">
                <input type="hidden" name="academic_year_id" value="{{ $activeTerm?->academic_year_id }}">
                <div>
                    <label style="font-size:11px;font-weight:700;color:#374151;display:block;margin-bottom:6px">Category <span style="color:#ef4444">*</span></label>
                    <select name="finance_category_id" required class="form-input" style="width:100%;padding:10px 14px;border-radius:10px;font-size:13px">
                        <option value="">Select category...</option>
                        @foreach($fCategories as $fc)<option value="{{ $fc->id }}">{{ $fc->name }}</option>@endforeach
                    </select>
                </div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
                    <div>
                        <label style="font-size:11px;font-weight:700;color:#374151;display:block;margin-bottom:6px">Amount <span style="color:#ef4444">*</span></label>
                        <input type="number" name="amount" step="0.01" min="0.01" required class="form-input" style="width:100%;padding:10px 14px;border-radius:10px;font-size:13px" placeholder="0.00">
                    </div>
                    <div>
                        <label style="font-size:11px;font-weight:700;color:#374151;display:block;margin-bottom:6px">Date <span style="color:#ef4444">*</span></label>
                        <input type="date" name="payment_date" value="{{ date('Y-m-d') }}" required class="form-input" style="width:100%;padding:10px 14px;border-radius:10px;font-size:13px">
                    </div>
                </div>
                <div>
                    <label style="font-size:11px;font-weight:700;color:#374151;display:block;margin-bottom:6px">Payment Method <span style="color:#ef4444">*</span></label>
                    <select name="payment_method" required class="form-input" style="width:100%;padding:10px 14px;border-radius:10px;font-size:13px">
                        @foreach($paymentMethods as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach
                    </select>
                </div>
                <div>
                    <label style="font-size:11px;font-weight:700;color:#374151;display:block;margin-bottom:6px">Payer Name <span style="color:#ef4444">*</span></label>
                    <input type="text" name="payer_name" required class="form-input" style="width:100%;padding:10px 14px;border-radius:10px;font-size:13px" placeholder="Full name of payer">
                </div>
                <div>
                    <label style="font-size:11px;font-weight:700;color:#374151;display:block;margin-bottom:6px">Notes</label>
                    <textarea name="notes" rows="2" class="form-input" style="width:100%;padding:10px 14px;border-radius:10px;font-size:13px;resize:vertical" placeholder="Optional notes..."></textarea>
                </div>
                <button type="submit" class="btn-primary" style="width:100%;padding:13px;font-size:14px;justify-content:center;border-radius:12px;margin-top:8px;gap:8px">
                    <svg style="width:16px;height:16px" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4"/></svg>
                    Record Payment
                </button>
            </form>
        </div>
    </div>

{{-- ═══ RECORD EXPENSE DRAWER ═══ --}}
<div class="fin-backdrop" :class="expOpen ? 'active' : ''" @click="expOpen = false"></div>
<div class="fin-drawer" :class="expOpen ? 'fin-drawer-open' : ''">
        <div style="padding:20px 24px;background:linear-gradient(135deg,#ef4444,#f97316);flex-shrink:0">
            <div style="display:flex;align-items:center;justify-content:space-between">
                <div style="display:flex;align-items:center;gap:12px">
                    <div style="width:40px;height:40px;border-radius:12px;background:rgba(255,255,255,.15);display:flex;align-items:center;justify-content:center">
                        <svg style="width:20px;height:20px;color:#fff" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M20 12H4"/></svg>
                    </div>
                    <div>
                        <h2 style="font-size:16px;font-weight:800;color:#fff">Record Expense</h2>
                        <p style="font-size:10px;color:rgba(255,255,255,.7);margin-top:2px">{{ $activeTerm?->name ?? 'Current Term' }}</p>
                    </div>
                </div>
                <button @click="expOpen = false" style="width:32px;height:32px;border-radius:10px;background:rgba(255,255,255,.15);border:none;cursor:pointer;display:flex;align-items:center;justify-content:center;color:#fff;transition:background .15s" onmouseover="this.style.background='rgba(255,255,255,.25)'" onmouseout="this.style.background='rgba(255,255,255,.15)'"><svg style="width:16px;height:16px" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg></button>
            </div>
        </div>
        <div style="flex:1;overflow-y:auto;padding:24px">
            <form method="POST" action="{{ route('admin.finance.expense.store') }}" style="display:flex;flex-direction:column;gap:16px">
                @csrf
                <div>
                    <label style="font-size:11px;font-weight:700;color:#374151;display:block;margin-bottom:6px">Category <span style="color:#ef4444">*</span></label>
                    <select name="finance_category_id" required class="form-input" style="width:100%;padding:10px 14px;border-radius:10px;font-size:13px">
                        <option value="">Select category...</option>
                        @foreach($eCategories as $ec)<option value="{{ $ec->id }}">{{ $ec->name }}</option>@endforeach
                    </select>
                </div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
                    <div>
                        <label style="font-size:11px;font-weight:700;color:#374151;display:block;margin-bottom:6px">Amount <span style="color:#ef4444">*</span></label>
                        <input type="number" name="amount" step="0.01" min="0.01" required class="form-input" style="width:100%;padding:10px 14px;border-radius:10px;font-size:13px" placeholder="0.00">
                    </div>
                    <div>
                        <label style="font-size:11px;font-weight:700;color:#374151;display:block;margin-bottom:6px">Date <span style="color:#ef4444">*</span></label>
                        <input type="date" name="expense_date" value="{{ date('Y-m-d') }}" required class="form-input" style="width:100%;padding:10px 14px;border-radius:10px;font-size:13px">
                    </div>
                </div>
                <div>
                    <label style="font-size:11px;font-weight:700;color:#374151;display:block;margin-bottom:6px">Payment Method <span style="color:#ef4444">*</span></label>
                    <select name="payment_method" required class="form-input" style="width:100%;padding:10px 14px;border-radius:10px;font-size:13px">
                        @foreach($paymentMethods as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach
                    </select>
                </div>
                <div>
                    <label style="font-size:11px;font-weight:700;color:#374151;display:block;margin-bottom:6px">Description <span style="color:#ef4444">*</span></label>
                    <input type="text" name="description" required class="form-input" style="width:100%;padding:10px 14px;border-radius:10px;font-size:13px" placeholder="What was the expense for?">
                </div>
                <div>
                    <label style="font-size:11px;font-weight:700;color:#374151;display:block;margin-bottom:6px">Vendor / Supplier</label>
                    <input type="text" name="vendor" class="form-input" style="width:100%;padding:10px 14px;border-radius:10px;font-size:13px" placeholder="Optional...">
                </div>
                <div>
                    <label style="font-size:11px;font-weight:700;color:#374151;display:block;margin-bottom:6px">Notes</label>
                    <textarea name="notes" rows="2" class="form-input" style="width:100%;padding:10px 14px;border-radius:10px;font-size:13px;resize:vertical" placeholder="Optional notes..."></textarea>
                </div>
                <button type="submit" style="width:100%;padding:13px;font-size:14px;font-weight:700;color:#fff;background:#ef4444;border:none;border-radius:12px;cursor:pointer;display:flex;align-items:center;justify-content:center;gap:8px;margin-top:8px;transition:all .2s;box-shadow:0 4px 14px rgba(239,68,68,.25)" onmouseover="this.style.transform='translateY(-1px)'" onmouseout="this.style.transform=''">
                    <svg style="width:16px;height:16px" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4"/></svg>
                    Record Expense
                </button>
            </form>
        </div>
    </div>

</div>

@push('styles')
<style>
.fin-backdrop {
    position:fixed;inset:0;z-index:50;
    background:rgba(0,0,0,.45);
    backdrop-filter:blur(6px);-webkit-backdrop-filter:blur(6px);
    opacity:0;visibility:hidden;
    transition:opacity .3s ease,visibility .3s ease;
}
.fin-backdrop.active { opacity:1;visibility:visible; }
.fin-drawer {
    position:fixed;top:0;right:0;bottom:0;z-index:51;
    width:100%;max-width:420px;
    background:#fff;
    box-shadow:-8px 0 30px rgba(0,0,0,.15);
    display:flex;flex-direction:column;
    transform:translateX(100%);
    transition:transform .3s cubic-bezier(.4,0,.2,1);
}
.fin-drawer.fin-drawer-open { transform:translateX(0); }
.dark .fin-drawer { background:#1e293b; }
</style>
@endpush
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const pc = '{{ school_primary_color() }}';
    const months = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
    const chartOpts = { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom', labels: { boxWidth: 10, font: { size: 10 }, padding: 12 } } } };

    // Revenue vs Expenses
    const incData = @json($monthlyIncome);
    const expData = @json($monthlyExpense);
    const labels = Object.keys(incData).map(m => months[m-1] || m);
    new Chart(document.getElementById('revenueChart'), {
        type: 'bar', data: {
            labels: labels,
            datasets: [
                { label: 'Income', data: Object.values(incData), backgroundColor: pc, borderRadius: 6, barThickness: 18 },
                { label: 'Expenses', data: labels.map((_, i) => Object.values(expData)[i] || 0), backgroundColor: '#ef4444', borderRadius: 6, barThickness: 18 },
            ]
        }, options: { ...chartOpts, scales: { y: { beginAtZero: true, grid: { color: 'rgba(0,0,0,0.04)' } }, x: { grid: { display: false } } } }
    });

    // Income by Category (Doughnut)
    var catEl = document.getElementById('categoryChart');
    if (catEl) {
        const catData = @json($incomeByCategory);
        const catColors = [pc, '#3b82f6', '#f59e0b', '#8b5cf6', '#06b6d4', '#f97316'];
        new Chart(catEl, {
            type: 'doughnut', data: {
                labels: Object.keys(catData),
                datasets: [{ data: Object.values(catData), backgroundColor: catColors, borderWidth: 0, hoverOffset: 6 }]
            }, options: { ...chartOpts, cutout: '65%' }
        });
    }

    // Daily Collections (Line)
    var dayEl = document.getElementById('dailyChart');
    if (dayEl) {
        const dayData = @json($dailyIncome);
        const dayLabels = Object.keys(dayData).map(d => { var p = d.split('-'); return parseInt(p[2]) + ' ' + months[parseInt(p[1])-1]; });
        new Chart(dayEl, {
            type: 'line', data: {
                labels: dayLabels,
                datasets: [{ label: 'Collections', data: Object.values(dayData), borderColor: pc, backgroundColor: pc + '15', fill: true, tension: .4, pointRadius: 3, pointBackgroundColor: pc, borderWidth: 2 }]
            }, options: { ...chartOpts, scales: { y: { beginAtZero: true, grid: { color: 'rgba(0,0,0,0.04)' } }, x: { grid: { display: false }, ticks: { font: { size: 9 } } } } }
        });
    }

    // Payment Methods (Pie)
    var methEl = document.getElementById('methodChart');
    if (methEl) {
        const methData = @json($paymentMethods);
        const methColors = ['#059669', '#3b82f6', '#f59e0b', '#8b5cf6', '#ef4444'];
        const methLabels = Object.keys(methData).map(m => m.replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase()));
        new Chart(methEl, {
            type: 'pie', data: {
                labels: methLabels,
                datasets: [{ data: Object.values(methData), backgroundColor: methColors, borderWidth: 0, hoverOffset: 6 }]
            }, options: { ...chartOpts }
        });
    }
});
</script>
@endpush
@endsection
