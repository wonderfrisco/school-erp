@extends('layouts.app')
@section('page_title', 'Inventory Purchases')
@section('breadcrumb')
    <a href="{{ route('admin.inventory.index') }}" class="hover:text-primary-600">Inventory</a>
    <span class="mx-2">/</span><span>Purchases</span>
@endsection

@section('content')
@php $currency = current_school()?->currency() ?? 'GHS'; @endphp
<div class="space-y-5" x-data="invPurchasesPage()" x-init="init()">

    {{-- Header --}}
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div class="flex items-center gap-3 sm:gap-4">
            <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-2xl flex items-center justify-center shadow-sm flex-shrink-0"
                 style="background:linear-gradient(135deg, var(--primary), color-mix(in srgb, var(--primary) 70%, white))">
                <svg class="w-5 h-5 sm:w-6 sm:h-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
            </div>
            <div>
                <h1 class="text-xl sm:text-2xl font-extrabold text-gray-900 dark:text-white leading-tight">Purchases</h1>
                <p class="text-xs sm:text-sm text-gray-400 mt-0.5">Every stock batch ever received, across all items</p>
            </div>
        </div>
        <button @click="exportData()" class="btn-secondary text-sm inline-flex items-center gap-1.5">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
            Export
        </button>
    </div>

    {{-- Stat cards --}}
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm p-4">
            <p class="text-2xl font-extrabold text-gray-900 dark:text-white">{{ number_format($stats['batches']) }}</p>
            <p class="text-xs text-gray-400 mt-0.5">Total Batches</p>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm p-4">
            <p class="text-2xl font-extrabold text-gray-900 dark:text-white">{{ number_format($stats['units']) }}</p>
            <p class="text-xs text-gray-400 mt-0.5">Units Received</p>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm p-4" style="border-left:3px solid var(--primary)">
            <p class="text-2xl font-extrabold text-gray-900 dark:text-white">{{ $currency }} {{ number_format($stats['total_spend'], 2) }}</p>
            <p class="text-xs text-gray-400 mt-0.5">Total Spend</p>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-2xl border {{ $stats['missing_cost'] > 0 ? 'border-red-100 dark:border-red-900/30' : 'border-gray-100 dark:border-white/[0.06]' }} shadow-sm p-4">
            <p class="text-2xl font-extrabold {{ $stats['missing_cost'] > 0 ? 'text-red-500' : 'text-gray-900 dark:text-white' }}">{{ $stats['missing_cost'] }}</p>
            <p class="text-xs text-gray-400 mt-0.5">Missing Cost Data</p>
        </div>
    </div>

    {{-- Filters --}}
    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm p-4">
        <div class="flex flex-wrap gap-3 items-center">
            <div class="relative flex-1 min-w-48">
                <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-3.5 h-3.5 text-gray-400 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                <input type="text" x-model="search" @input.debounce.350ms="applyFilters()"
                       placeholder="Search item, batch number, or supplier…"
                       class="form-input w-full text-sm" style="padding-left:2.25rem">
            </div>
            <div class="w-44 flex-shrink-0">
                <select x-model="vendorId" @change="applyFilters()" class="form-input w-full text-sm">
                    <option value="">All vendors</option>
                    @foreach($vendors as $v)<option value="{{ $v->id }}">{{ $v->name }}</option>@endforeach
                </select>
            </div>
            <div class="w-44 flex-shrink-0">
                <select x-model="categoryId" @change="applyFilters()" class="form-input w-full text-sm">
                    <option value="">All categories</option>
                    @foreach($categories as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach
                </select>
            </div>
            <div class="flex items-center gap-2 flex-shrink-0">
                <input type="date" x-model="from" @change="applyFilters()" class="form-input text-sm" style="width:9rem">
                <span class="text-xs text-gray-400">to</span>
                <input type="date" x-model="to" @change="applyFilters()" class="form-input text-sm" style="width:9rem">
            </div>
            <button x-show="search || vendorId || categoryId || from || to"
                    @click="search='';vendorId='';categoryId='';from='';to='';applyFilters()"
                    class="text-xs text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 flex-shrink-0">
                Clear
            </button>
        </div>
    </div>

    <div id="invPurchasesWrap">
        @include('admin.inventory._purchases-table', ['batches' => $batches])
    </div>
</div>

<script>
function invPurchasesPage() {
    const urlParams = new URLSearchParams(window.location.search);
    return {
        search:     urlParams.get('search') ?? '',
        vendorId:   urlParams.get('vendor_id') ?? '',
        categoryId: urlParams.get('category_id') ?? '',
        from:       urlParams.get('from') ?? '',
        to:         urlParams.get('to') ?? '',

        init() {
            window.invPurchasesPage = this;
            document.getElementById('invPurchasesWrap').addEventListener('click', (e) => {
                if (!(e.target instanceof Element)) return;
                const a = e.target.closest('a[href]');
                if (!a || !a.href.includes('{{ route('admin.inventory.purchases') }}')) return;
                e.preventDefault();
                this.fetchUrl(a.href);
            });
        },
        buildUrl() {
            const u = new URL('{{ route('admin.inventory.purchases') }}', window.location.origin);
            if (this.search)     u.searchParams.set('search', this.search);
            if (this.vendorId)   u.searchParams.set('vendor_id', this.vendorId);
            if (this.categoryId) u.searchParams.set('category_id', this.categoryId);
            if (this.from)       u.searchParams.set('from', this.from);
            if (this.to)         u.searchParams.set('to', this.to);
            return u.toString();
        },
        applyFilters() { this.fetchUrl(this.buildUrl()); },
        fetchUrl(url) {
            fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
                .then(r => r.json())
                .then(data => {
                    document.getElementById('invPurchasesWrap').innerHTML = data.html;
                    history.pushState(null, '', url);
                })
                .catch(() => window._toast('Could not load purchases.', 'error'));
        },
        exportData() {
            const u = new URL('{{ route('admin.inventory.purchases.export') }}', window.location.origin);
            if (this.search)     u.searchParams.set('search', this.search);
            if (this.vendorId)   u.searchParams.set('vendor_id', this.vendorId);
            if (this.categoryId) u.searchParams.set('category_id', this.categoryId);
            if (this.from)       u.searchParams.set('from', this.from);
            if (this.to)         u.searchParams.set('to', this.to);
            window.location = u.toString();
        },
    };
}
</script>
@endsection
