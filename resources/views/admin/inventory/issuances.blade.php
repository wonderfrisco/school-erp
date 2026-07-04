@extends('layouts.app')
@section('page_title', 'Issuance Log')
@section('breadcrumb')
    <a href="{{ route('admin.inventory.index') }}" class="hover:text-primary-600">Inventory</a>
    <span class="mx-2">/</span><span>Issuances</span>
@endsection

@section('content')
<div class="space-y-5" x-data="issuancesPage()">

    {{-- Header --}}
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div class="flex items-center gap-3 sm:gap-4">
            <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-2xl flex items-center justify-center shadow-sm flex-shrink-0"
                 style="background:linear-gradient(135deg, var(--primary), color-mix(in srgb, var(--primary) 70%, white))">
                <svg class="w-5 h-5 sm:w-6 sm:h-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                </svg>
            </div>
            <div>
                <h1 class="text-xl sm:text-2xl font-extrabold text-gray-900 dark:text-white leading-tight">Issuance Log</h1>
                <p class="text-xs sm:text-sm text-gray-400 mt-0.5">Full history of all stock issued from inventory</p>
            </div>
        </div>
        <div class="flex gap-2 flex-wrap">
            <a href="{{ route('admin.inventory.bulk-issue') }}" class="btn-secondary text-sm inline-flex items-center gap-1.5">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                Bulk Issue
            </a>
            <button @click="exportData()" class="btn-secondary text-sm inline-flex items-center gap-1.5">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                Export
            </button>
        </div>
    </div>

    {{-- Stats --}}
    <div class="grid grid-cols-2 sm:grid-cols-5 gap-3">
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm p-4">
            <p class="text-2xl font-extrabold text-gray-900 dark:text-white">{{ number_format($stats['total']) }}</p>
            <p class="text-xs text-gray-400 mt-0.5">Total Records</p>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm p-4">
            <p class="text-2xl font-extrabold text-emerald-600 dark:text-emerald-400">{{ number_format($stats['approved']) }}</p>
            <p class="text-xs text-gray-400 mt-0.5">Approved</p>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm p-4">
            <p class="text-2xl font-extrabold text-amber-500">{{ number_format($stats['pending']) }}</p>
            <p class="text-xs text-gray-400 mt-0.5">Pending Approval</p>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm p-4">
            <p class="text-2xl font-extrabold text-red-500">{{ number_format($stats['rejected']) }}</p>
            <p class="text-xs text-gray-400 mt-0.5">Rejected</p>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm p-4 col-span-2 sm:col-span-1" style="border-left:3px solid var(--primary)">
            <p class="text-2xl font-extrabold text-gray-900 dark:text-white">{{ number_format($stats['qty']) }}</p>
            <p class="text-xs text-gray-400 mt-0.5">Units Issued (approved)</p>
        </div>
    </div>

    {{-- Filters --}}
    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm p-4">
        <div class="flex flex-wrap gap-3 items-center">
            <div class="relative flex-1 min-w-48">
                <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                <input type="text" x-model="search" @input.debounce.350ms="load()" placeholder="Search recipient or item…"
                       class="form-input w-full text-sm" style="padding-left:2.25rem">
            </div>
            <div class="w-40 flex-shrink-0">
                <select x-model="filterStatus" @change="load()" class="form-input w-full text-sm">
                    <option value="">All statuses</option>
                    <option value="approved">Approved</option>
                    <option value="pending">Pending</option>
                    <option value="rejected">Rejected</option>
                </select>
            </div>
            <div class="w-40 flex-shrink-0">
                <select x-model="filterType" @change="load()" class="form-input w-full text-sm">
                    <option value="">All types</option>
                    <option value="student">Student</option>
                    <option value="staff">Staff</option>
                    <option value="department">Department</option>
                </select>
            </div>
            <div class="w-44 flex-shrink-0">
                <select x-model="filterItem" @change="load()" class="form-input w-full text-sm">
                    <option value="">All items</option>
                    @foreach($items as $it)<option value="{{ $it->id }}">{{ $it->name }}</option>@endforeach
                </select>
            </div>
            <div class="flex items-center gap-2 flex-shrink-0">
                <input type="date" x-model="filterFrom" @change="load()" class="form-input text-sm" style="width:9rem">
                <span class="text-gray-400 text-xs">to</span>
                <input type="date" x-model="filterTo" @change="load()" class="form-input text-sm" style="width:9rem">
            </div>
            <button x-show="search || filterStatus || filterType || filterItem || filterFrom || filterTo"
                    @click="search='';filterStatus='';filterType='';filterItem='';filterFrom='';filterTo='';load()"
                    class="text-xs text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 flex-shrink-0">
                Clear
            </button>
        </div>
    </div>

    {{-- Table --}}
    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm overflow-hidden">
        <div x-show="loading" class="py-12 flex justify-center">
            <svg class="animate-spin w-6 h-6 text-gray-300" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/></svg>
        </div>
        <div id="issuances-wrap" x-show="!loading">
            @include('admin.inventory._issuances-table')
        </div>
    </div>

</div>

<script>
function issuancesPage() {
    return {
        search: '{{ request('q') }}',
        filterStatus: '{{ request('status') }}',
        filterType: '{{ request('type') }}',
        filterItem: '{{ request('item_id') }}',
        filterFrom: '{{ request('from') }}',
        filterTo: '{{ request('to') }}',
        loading: false,

        load() {
            this.loading = true;
            const params = new URLSearchParams();
            if (this.search)       params.set('q', this.search);
            if (this.filterStatus) params.set('status', this.filterStatus);
            if (this.filterType)   params.set('type', this.filterType);
            if (this.filterItem)   params.set('item_id', this.filterItem);
            if (this.filterFrom)   params.set('from', this.filterFrom);
            if (this.filterTo)     params.set('to', this.filterTo);
            fetch('{{ route('admin.inventory.issuances') }}?' + params.toString(), {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            })
                .then(r => r.json())
                .then(data => {
                    document.getElementById('issuances-wrap').innerHTML = data.html;
                    history.replaceState(null, '', '{{ route('admin.inventory.issuances') }}?' + params.toString());
                })
                .finally(() => { this.loading = false; });
        },

        exportData() {
            const params = new URLSearchParams();
            if (this.search)       params.set('q', this.search);
            if (this.filterStatus) params.set('status', this.filterStatus);
            if (this.filterType)   params.set('type', this.filterType);
            if (this.filterItem)   params.set('item_id', this.filterItem);
            if (this.filterFrom)   params.set('from', this.filterFrom);
            if (this.filterTo)     params.set('to', this.filterTo);
            window.location = '{{ route('admin.inventory.issuances.export') }}?' + params.toString();
        },
    };
}
</script>
@endsection
