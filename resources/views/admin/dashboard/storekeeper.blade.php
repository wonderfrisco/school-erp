@extends('layouts.app')
@section('page_title', 'Store Dashboard')
@section('content')
@php $currency = current_school()?->currency() ?? 'GHS'; @endphp
<div class="space-y-5">
@include('admin.dashboard._role-switcher')

{{-- Header --}}
<div class="flex items-center justify-between gap-4 flex-wrap">
    <div>
        <h1 class="text-xl sm:text-2xl font-extrabold text-gray-900 dark:text-white">Inventory Dashboard</h1>
        <p class="text-xs text-gray-400 mt-0.5">{{ now()->format('l, d F Y') }}</p>
    </div>
    <div class="flex gap-2">
        <a href="{{ route('admin.inventory.approvals') }}" class="btn-secondary text-xs inline-flex items-center gap-1.5">
            Approvals
            @if($pendingApprovals > 0)<span class="ml-1 text-[10px] font-bold px-1.5 py-0.5 rounded-full bg-red-500 text-white">{{ $pendingApprovals }}</span>@endif
        </a>
        <a href="{{ route('admin.inventory.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold px-3 py-2 rounded-xl text-white" style="background:var(--primary)">
            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
            Manage Inventory
        </a>
    </div>
</div>

{{-- Action alerts --}}
@if($pendingApprovals > 0 || $pendingReorders > 0 || $expiringBatches->isNotEmpty())
<div class="flex flex-wrap gap-2">
    @if($pendingApprovals > 0)
    <a href="{{ route('admin.inventory.approvals') }}" class="flex items-center gap-2 px-3 py-2 rounded-xl bg-red-50 dark:bg-red-900/10 border border-red-200 dark:border-red-900/40 text-xs font-semibold text-red-700 dark:text-red-400 hover:bg-red-100 transition-colors">
        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
        {{ $pendingApprovals }} issuance{{ $pendingApprovals !== 1 ? 's' : '' }} awaiting approval →
    </a>
    @endif
    @if($pendingReorders > 0)
    <a href="{{ route('admin.inventory.reorder-requests') }}" class="flex items-center gap-2 px-3 py-2 rounded-xl bg-amber-50 dark:bg-amber-900/10 border border-amber-200 dark:border-amber-900/40 text-xs font-semibold text-amber-700 dark:text-amber-400 hover:bg-amber-100 transition-colors">
        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
        {{ $pendingReorders }} reorder request{{ $pendingReorders !== 1 ? 's' : '' }} pending →
    </a>
    @endif
    @if($expiringBatches->isNotEmpty())
    <a href="{{ route('admin.inventory.expiry') }}" class="flex items-center gap-2 px-3 py-2 rounded-xl bg-orange-50 dark:bg-orange-900/10 border border-orange-200 dark:border-orange-900/40 text-xs font-semibold text-orange-700 dark:text-orange-400 hover:bg-orange-100 transition-colors">
        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        {{ $expiringBatches->count() }} batch{{ $expiringBatches->count() !== 1 ? 'es' : '' }} expiring within 30 days →
    </a>
    @endif
</div>
@endif

{{-- KPI cards --}}
<div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
    {{-- Active Items --}}
    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm p-4 flex items-start gap-3" style="border-top:3px solid var(--primary)">
        <div class="w-9 h-9 rounded-xl flex items-center justify-center flex-shrink-0 mt-0.5" style="background:color-mix(in srgb, var(--primary) 12%, white)">
            <svg class="w-4.5 h-4.5" style="color:var(--primary)" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
        </div>
        <div>
            <p class="text-2xl font-black text-gray-900 dark:text-white leading-none">{{ $totalItems }}</p>
            <p class="text-[10px] text-gray-400 mt-1">Active Items</p>
        </div>
    </div>

    {{-- Low Stock --}}
    <a href="{{ route('admin.inventory.low-stock') }}" class="bg-white dark:bg-gray-800 rounded-2xl border {{ $lowStock > 0 ? 'border-amber-200 dark:border-amber-900/40' : 'border-gray-100 dark:border-white/[0.06]' }} shadow-sm p-4 flex items-start gap-3 hover:shadow-md transition-all" style="border-top:3px solid #f59e0b">
        <div class="w-9 h-9 rounded-xl flex items-center justify-center flex-shrink-0 mt-0.5 bg-amber-50 dark:bg-amber-900/20">
            <svg class="w-4.5 h-4.5 text-amber-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
        </div>
        <div>
            <p class="text-2xl font-black text-amber-500 leading-none">{{ $lowStock }}</p>
            <p class="text-[10px] text-gray-400 mt-1">Low Stock</p>
        </div>
    </a>

    {{-- Out of Stock --}}
    <a href="{{ route('admin.inventory.low-stock') }}" class="bg-white dark:bg-gray-800 rounded-2xl border {{ $outOfStock > 0 ? 'border-red-200 dark:border-red-900/40' : 'border-gray-100 dark:border-white/[0.06]' }} shadow-sm p-4 flex items-start gap-3 hover:shadow-md transition-all" style="border-top:3px solid #ef4444">
        <div class="w-9 h-9 rounded-xl flex items-center justify-center flex-shrink-0 mt-0.5 {{ $outOfStock > 0 ? 'bg-red-50 dark:bg-red-900/20' : 'bg-gray-50 dark:bg-gray-700/40' }}">
            <svg class="w-4.5 h-4.5 {{ $outOfStock > 0 ? 'text-red-500' : 'text-gray-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/></svg>
        </div>
        <div>
            <p class="text-2xl font-black {{ $outOfStock > 0 ? 'text-red-500' : 'text-gray-400' }} leading-none">{{ $outOfStock }}</p>
            <p class="text-[10px] text-gray-400 mt-1">Out of Stock</p>
        </div>
    </a>

    {{-- Stock Value --}}
    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm p-4 flex items-start gap-3" style="border-top:3px solid #2563eb">
        <div class="w-9 h-9 rounded-xl flex items-center justify-center flex-shrink-0 mt-0.5 bg-blue-50 dark:bg-blue-900/20">
            <svg class="w-4.5 h-4.5 text-blue-600 dark:text-blue-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        </div>
        <div class="min-w-0">
            <p class="text-lg font-black text-blue-600 dark:text-blue-400 leading-none truncate">{{ $currency }} {{ number_format($totalValue, 0) }}</p>
            <p class="text-[10px] text-gray-400 mt-1">Stock Value</p>
        </div>
    </div>

    {{-- Received Today --}}
    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm p-4 flex items-start gap-3" style="border-top:3px solid #059669">
        <div class="w-9 h-9 rounded-xl flex items-center justify-center flex-shrink-0 mt-0.5 bg-emerald-50 dark:bg-emerald-900/20">
            <svg class="w-4.5 h-4.5 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v12m0 0l-4-4m4 4l4-4M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2"/></svg>
        </div>
        <div>
            <p class="text-2xl font-black text-emerald-600 leading-none">{{ number_format($todayReceived) }}</p>
            <p class="text-[10px] text-gray-400 mt-1">Received Today</p>
        </div>
    </div>

    {{-- Issued Today --}}
    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm p-4 flex items-start gap-3" style="border-top:3px solid #7c3aed">
        <div class="w-9 h-9 rounded-xl flex items-center justify-center flex-shrink-0 mt-0.5 bg-purple-50 dark:bg-purple-900/20">
            <svg class="w-4.5 h-4.5 text-purple-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 20V8m0 0l-4 4m4-4l4 4M4 8V6a2 2 0 012-2h12a2 2 0 012 2v2"/></svg>
        </div>
        <div>
            <p class="text-2xl font-black text-purple-600 leading-none">{{ number_format($todayIssued) }}</p>
            <p class="text-[10px] text-gray-400 mt-1">Issued Today</p>
        </div>
    </div>
</div>

{{-- Budget bar --}}
@if($budgetInfo)
<div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm p-4">
    <div class="flex items-center justify-between mb-2">
        <div>
            <span class="text-xs font-bold text-gray-700 dark:text-gray-300">Active Budget: {{ $budgetInfo['label'] }}</span>
            <span class="ml-2 text-[11px] text-gray-400">{{ $currency }} {{ number_format($budgetInfo['spent'], 2) }} spent of {{ $currency }} {{ number_format($budgetInfo['allocated'], 2) }}</span>
        </div>
        <span class="text-xs font-bold {{ $budgetInfo['pct'] >= 90 ? 'text-red-500' : ($budgetInfo['pct'] >= 70 ? 'text-amber-500' : 'text-gray-600 dark:text-gray-300') }}">{{ $budgetInfo['pct'] }}%</span>
    </div>
    <div class="h-2 bg-gray-100 dark:bg-gray-700 rounded-full overflow-hidden">
        <div class="h-full rounded-full transition-all" style="width:{{ $budgetInfo['pct'] }}%;background:{{ $budgetInfo['pct'] >= 90 ? '#ef4444' : ($budgetInfo['pct'] >= 70 ? '#f59e0b' : 'var(--primary)') }}"></div>
    </div>
</div>
@endif

{{-- Row 1: Charts --}}
<div class="grid grid-cols-1 lg:grid-cols-3 gap-5">

    {{-- 6-month issuance trend --}}
    <div class="lg:col-span-2 bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm p-5">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-sm font-bold text-gray-900 dark:text-white">Issuance Trend (6 months)</h3>
            <a href="{{ route('admin.inventory.issuances') }}" class="text-[11px] font-semibold hover:underline" style="color:var(--primary)">View all →</a>
        </div>
        <div style="height:200px"><canvas id="monthlyTrendChart"></canvas></div>
    </div>

    {{-- Stock health doughnut --}}
    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm p-5">
        <h3 class="text-sm font-bold text-gray-900 dark:text-white mb-4">Stock Health</h3>
        <div style="height:160px"><canvas id="stockHealthChart"></canvas></div>
        <div class="flex justify-center gap-4 mt-3 text-[11px] text-gray-500">
            <span class="flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-full bg-emerald-500 inline-block"></span>Healthy ({{ $totalItems - $lowStock - $outOfStock }})</span>
            <span class="flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-full bg-amber-500 inline-block"></span>Low ({{ $lowStock }})</span>
            <span class="flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-full bg-red-500 inline-block"></span>Out ({{ $outOfStock }})</span>
        </div>
    </div>
</div>

{{-- Row 2: More charts --}}
<div class="grid grid-cols-1 lg:grid-cols-3 gap-5">

    {{-- Top 5 consumed --}}
    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm p-5">
        <h3 class="text-sm font-bold text-gray-900 dark:text-white mb-4">Top Consumed (90 days)</h3>
        @if($topConsumed->isNotEmpty())
        <div style="height:180px"><canvas id="topConsumedChart"></canvas></div>
        @else
        <div class="flex items-center justify-center h-32 text-xs text-gray-400">No issuance data yet</div>
        @endif
    </div>

    {{-- Weekly activity bar --}}
    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm p-5">
        <h3 class="text-sm font-bold text-gray-900 dark:text-white mb-4">This Week's Issuances</h3>
        <div style="height:180px"><canvas id="weeklyChart"></canvas></div>
    </div>

    {{-- Stock by category --}}
    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm p-5">
        <h3 class="text-sm font-bold text-gray-900 dark:text-white mb-4">Stock Value by Category</h3>
        @if($stockByCategory->isNotEmpty())
        <div style="height:180px"><canvas id="catValueChart"></canvas></div>
        @else
        <div class="flex items-center justify-center h-32 text-xs text-gray-400">No stock value data</div>
        @endif
    </div>
</div>

{{-- Row 3: Lists --}}
<div class="grid grid-cols-1 lg:grid-cols-3 gap-5">

    {{-- Low + Out of Stock --}}
    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm overflow-hidden">
        <div class="px-5 py-3.5 border-b border-gray-100 dark:border-white/[0.06] flex items-center justify-between">
            <h3 class="text-xs font-bold text-gray-700 dark:text-gray-300 uppercase tracking-wider">Stock Alerts</h3>
            <a href="{{ route('admin.inventory.low-stock') }}" class="text-[11px] font-semibold hover:underline" style="color:var(--primary)">View all →</a>
        </div>
        @forelse($outOfStockItems->merge($lowStockItems)->take(8) as $item)
        <div class="px-5 py-2.5 flex items-center justify-between border-b border-gray-50 dark:border-gray-700/50">
            <div class="min-w-0">
                <p class="text-xs font-semibold text-gray-700 dark:text-gray-300 truncate">{{ $item->name }}</p>
                <p class="text-[10px] text-gray-400">Reorder at {{ $item->reorder_level }} {{ $item->unit_of_measurement }}</p>
            </div>
            <span class="ml-3 text-sm font-black flex-shrink-0 {{ $item->stock <= 0 ? 'text-red-500' : 'text-amber-500' }}">
                {{ number_format($item->stock) }}
            </span>
        </div>
        @empty
        <div class="py-8 text-center text-xs text-gray-400">
            <svg class="w-8 h-8 text-emerald-300 mx-auto mb-1" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            All stock levels healthy
        </div>
        @endforelse
    </div>

    {{-- Expiring soon --}}
    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm overflow-hidden">
        <div class="px-5 py-3.5 border-b border-gray-100 dark:border-white/[0.06] flex items-center justify-between">
            <h3 class="text-xs font-bold text-gray-700 dark:text-gray-300 uppercase tracking-wider">Expiring Soon</h3>
            <a href="{{ route('admin.inventory.expiry') }}" class="text-[11px] font-semibold hover:underline" style="color:var(--primary)">View all →</a>
        </div>
        @forelse($expiringBatches as $eb)
        <div class="px-5 py-2.5 flex items-center justify-between border-b border-gray-50 dark:border-gray-700/50">
            <div class="min-w-0">
                <p class="text-xs font-semibold text-gray-700 dark:text-gray-300 truncate">{{ $eb['name'] }}</p>
                <p class="text-[10px] text-gray-400">{{ number_format($eb['qty']) }} units remaining</p>
            </div>
            <span class="ml-3 text-[11px] font-bold flex-shrink-0 {{ $eb['days'] <= 7 ? 'text-red-500' : 'text-orange-500' }}">
                {{ $eb['days'] }}d left
            </span>
        </div>
        @empty
        <div class="py-8 text-center text-xs text-gray-400">No batches expiring within 30 days</div>
        @endforelse
    </div>

    {{-- Recent issuances --}}
    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm overflow-hidden">
        <div class="px-5 py-3.5 border-b border-gray-100 dark:border-white/[0.06] flex items-center justify-between">
            <h3 class="text-xs font-bold text-gray-700 dark:text-gray-300 uppercase tracking-wider">Recent Issuances</h3>
            <a href="{{ route('admin.inventory.issuances') }}" class="text-[11px] font-semibold hover:underline" style="color:var(--primary)">View all →</a>
        </div>
        @forelse($recentIssues as $iss)
        <div class="px-5 py-2.5 flex items-center gap-3 border-b border-gray-50 dark:border-gray-700/50">
            <div class="flex-1 min-w-0">
                <p class="text-xs font-semibold text-gray-700 dark:text-gray-300 truncate">{{ $iss->item?->name ?? '—' }}</p>
                <p class="text-[10px] text-gray-400">{{ $iss->issuedBy?->name ?? '—' }} &middot; {{ $iss->issued_date?->diffForHumans() }}</p>
            </div>
            <span class="text-xs font-bold text-gray-500 flex-shrink-0">×{{ number_format($iss->quantity_issued) }}</span>
        </div>
        @empty
        <div class="py-8 text-center text-xs text-gray-400">No recent issuances</div>
        @endforelse
    </div>
</div>

{{-- Quick actions --}}
<div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
    <a href="{{ route('admin.inventory.bulk-issue') }}" class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm p-4 flex items-center gap-3 hover:shadow-md transition-all group">
        <div class="w-9 h-9 rounded-xl flex items-center justify-center flex-shrink-0" style="background:color-mix(in srgb, var(--primary) 12%, white)">
            <svg class="w-5 h-5" style="color:var(--primary)" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
        </div>
        <div><p class="text-xs font-bold text-gray-800 dark:text-gray-200">Bulk Issue</p><p class="text-[10px] text-gray-400">Issue to a class</p></div>
    </a>
    <a href="{{ route('admin.inventory.reorder-requests') }}" class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm p-4 flex items-center gap-3 hover:shadow-md transition-all">
        <div class="w-9 h-9 rounded-xl flex items-center justify-center flex-shrink-0 bg-amber-50 dark:bg-amber-900/20">
            <svg class="w-5 h-5 text-amber-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
        </div>
        <div><p class="text-xs font-bold text-gray-800 dark:text-gray-200">Reorder</p><p class="text-[10px] text-gray-400">{{ $pendingReorders }} pending</p></div>
    </a>
    <a href="{{ route('admin.inventory.stock-audits') }}" class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm p-4 flex items-center gap-3 hover:shadow-md transition-all">
        <div class="w-9 h-9 rounded-xl flex items-center justify-center flex-shrink-0 bg-purple-50 dark:bg-purple-900/20">
            <svg class="w-5 h-5 text-purple-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
        </div>
        <div><p class="text-xs font-bold text-gray-800 dark:text-gray-200">Stock Audit</p><p class="text-[10px] text-gray-400">Physical count</p></div>
    </a>
    <a href="{{ route('admin.inventory.purchases') }}" class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm p-4 flex items-center gap-3 hover:shadow-md transition-all">
        <div class="w-9 h-9 rounded-xl flex items-center justify-center flex-shrink-0 bg-blue-50 dark:bg-blue-900/20">
            <svg class="w-5 h-5 text-blue-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
        </div>
        <div><p class="text-xs font-bold text-gray-800 dark:text-gray-200">Purchases</p><p class="text-[10px] text-gray-400">Batch history</p></div>
    </a>
</div>

</div>

<script>
(function() {
    const primary = getComputedStyle(document.documentElement).getPropertyValue('--primary').trim() || '#059669';
    const isDark  = document.documentElement.classList.contains('dark');
    const gridColor = isDark ? 'rgba(255,255,255,0.06)' : 'rgba(0,0,0,0.05)';
    const textColor = isDark ? '#9ca3af' : '#6b7280';

    const defaults = {
        plugins: { legend: { display: false } },
        scales: {
            x: { grid: { color: gridColor }, ticks: { color: textColor, font: { size: 10 } } },
            y: { grid: { color: gridColor }, ticks: { color: textColor, font: { size: 10 } } },
        },
        responsive: true, maintainAspectRatio: false,
    };

    // 1. Monthly trend (line)
    new Chart(document.getElementById('monthlyTrendChart'), {
        type: 'line',
        data: {
            labels: @json($monthlyTrend->keys()->map(fn($m) => \Carbon\Carbon::createFromFormat('Y-m', $m)->format('M Y'))->values()),
            datasets: [{
                label: 'Units Issued',
                data: @json($monthlyTrend->values()),
                borderColor: primary,
                backgroundColor: primary + '20',
                fill: true, tension: 0.4, pointRadius: 4,
                pointBackgroundColor: primary, borderWidth: 2,
            }],
        },
        options: { ...defaults, plugins: { legend: { display: false }, tooltip: { callbacks: { label: ctx => ' ' + ctx.parsed.y + ' units issued' } } } },
    });

    // 2. Stock health doughnut
    const healthy = {{ max(0, $totalItems - $lowStock - $outOfStock) }};
    new Chart(document.getElementById('stockHealthChart'), {
        type: 'doughnut',
        data: {
            labels: ['Healthy', 'Low Stock', 'Out of Stock'],
            datasets: [{ data: [healthy, {{ $lowStock }}, {{ $outOfStock }}], backgroundColor: ['#10b981','#f59e0b','#ef4444'], borderWidth: 0, hoverOffset: 4 }],
        },
        options: { responsive: true, maintainAspectRatio: false, cutout: '70%', plugins: { legend: { display: false } } },
    });

    // 3. Top consumed horizontal bar
    @if($topConsumed->isNotEmpty())
    new Chart(document.getElementById('topConsumedChart'), {
        type: 'bar',
        data: {
            labels: @json($topConsumed->pluck('name')),
            datasets: [{ label: 'Units', data: @json($topConsumed->pluck('total')), backgroundColor: primary + 'cc', borderRadius: 4 }],
        },
        options: { ...defaults, indexAxis: 'y', plugins: { legend: { display: false } }, scales: { x: { ...defaults.scales.x }, y: { ...defaults.scales.y, ticks: { color: textColor, font: { size: 9 } } } } },
    });
    @endif

    // 4. Weekly bar
    new Chart(document.getElementById('weeklyChart'), {
        type: 'bar',
        data: {
            labels: @json($weeklyTrend->keys()),
            datasets: [{ label: 'Units Issued', data: @json($weeklyTrend->values()), backgroundColor: primary + 'aa', borderRadius: 4 }],
        },
        options: { ...defaults, plugins: { legend: { display: false } } },
    });

    // 5. Category value doughnut
    @if($stockByCategory->isNotEmpty())
    const catColors = ['#3b82f6','#8b5cf6','#f59e0b','#10b981','#ef4444','#06b6d4','#f97316','#6366f1'];
    new Chart(document.getElementById('catValueChart'), {
        type: 'doughnut',
        data: {
            labels: @json($stockByCategory->pluck('name')),
            datasets: [{ data: @json($stockByCategory->pluck('value')), backgroundColor: catColors, borderWidth: 0, hoverOffset: 4 }],
        },
        options: {
            responsive: true, maintainAspectRatio: false, cutout: '60%',
            plugins: {
                legend: { display: true, position: 'right', labels: { boxWidth: 10, font: { size: 9 }, color: textColor } },
                tooltip: { callbacks: { label: ctx => ' ' + ctx.label + ': {{ $currency }} ' + ctx.parsed.toFixed(2) } },
            }
        },
    });
    @endif
})();
</script>
@endsection
