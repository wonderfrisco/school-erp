@extends('layouts.app')
@section('page_title','Inventory')
@section('content')
@php $currency = current_school()?->currency() ?? 'GHS'; @endphp

<div x-data="inventoryPage()" class="space-y-5">

    {{-- Header --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-3 sm:gap-4">
            <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-2xl flex items-center justify-center shadow-sm flex-shrink-0" style="background:linear-gradient(135deg, var(--primary), color-mix(in srgb, var(--primary) 70%, white))">
                <svg class="w-5 h-5 sm:w-6 sm:h-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
            </div>
            <div>
                <h1 class="text-xl sm:text-2xl font-extrabold text-gray-900 dark:text-white leading-tight">Inventory Management</h1>
                <p class="text-xs sm:text-sm text-gray-400 mt-0.5">Track all school assets, consumables, and perishable items.</p>
            </div>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('admin.inventory.expiry') }}" class="btn-secondary text-sm inline-flex items-center gap-1.5">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                Expiry Report
            </a>
            <a href="{{ route('admin.inventory.issuances') }}" class="btn-secondary text-sm inline-flex items-center gap-1.5">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                Issuances
            </a>
            @can('issue_inventory')
            <a href="{{ route('admin.inventory.bulk-issue') }}" class="btn-secondary text-sm inline-flex items-center gap-1.5">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                Bulk Issue
            </a>
            @endcan
            @can('receive_inventory')
            <button @click="$dispatch('open-categories')" class="btn-secondary text-sm inline-flex items-center gap-1.5">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/></svg>
                Categories
            </button>
            <button @click="$dispatch('open-add-item')" class="inline-flex items-center gap-1.5 text-sm font-bold px-4 py-2 rounded-xl text-white shadow-sm" style="background:linear-gradient(135deg, var(--primary), color-mix(in srgb, var(--primary) 80%, black))">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                Add Item
            </button>
            @endcan
        </div>
    </div>

    {{-- Smart alerts --}}
    @can('manage_inventory')
    @if($pendingReorderCount > 0 || $pendingApprovalCount > 0)
    <div class="flex flex-wrap gap-3">
        @if($pendingReorderCount > 0)
        <div class="flex-1 min-w-64 flex items-center gap-3 px-4 py-3 rounded-xl bg-amber-50 dark:bg-amber-900/20 border border-amber-100 dark:border-amber-900/40">
            <svg class="w-4 h-4 text-amber-500 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.732-.833-2.5 0L4.268 16.5c-.77.833.192 2.5 1.732 2.5z"/></svg>
            <p class="flex-1 text-xs font-semibold text-amber-700 dark:text-amber-400">{{ $pendingReorderCount }} item(s) low on stock without a reorder request yet.</p>
            <button type="button" onclick="window.inventoryPage.bulkReorder()" class="text-[11px] font-bold px-3 py-1.5 rounded-lg bg-amber-500 hover:bg-amber-600 text-white transition-colors flex-shrink-0">Reorder All</button>
        </div>
        @endif
        @if($pendingApprovalCount > 0)
        <a href="{{ route('admin.inventory.approvals') }}" class="flex-1 min-w-64 flex items-center gap-3 px-4 py-3 rounded-xl bg-blue-50 dark:bg-blue-900/20 border border-blue-100 dark:border-blue-900/40 hover:bg-blue-100 dark:hover:bg-blue-900/30 transition-colors">
            <svg class="w-4 h-4 text-blue-500 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <p class="flex-1 text-xs font-semibold text-blue-700 dark:text-blue-400">{{ $pendingApprovalCount }} issuance(s) awaiting approval.</p>
            <span class="text-[11px] font-bold text-blue-600 dark:text-blue-400 flex-shrink-0">Review →</span>
        </a>
        @endif
    </div>
    @endif
    @endcan

    {{-- Summary cards --}}
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="card flex items-center gap-4">
            <div class="w-10 h-10 rounded-xl bg-blue-100 dark:bg-blue-500/20 flex items-center justify-center flex-shrink-0">
                <svg class="w-5 h-5 text-blue-600 dark:text-blue-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
            </div>
            <div>
                <p class="text-2xl font-bold text-gray-900 dark:text-white">{{ $totalItems }}</p>
                <p class="text-xs text-gray-500 dark:text-gray-400">Total Items</p>
            </div>
        </div>

        <div class="card flex items-center gap-4">
            <div class="w-10 h-10 rounded-xl {{ $lowStock > 0 ? 'bg-red-100 dark:bg-red-500/20' : 'bg-gray-100 dark:bg-white/10' }} flex items-center justify-center flex-shrink-0">
                <svg class="w-5 h-5 {{ $lowStock > 0 ? 'text-red-600 dark:text-red-400' : 'text-gray-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
            </div>
            <div>
                <p class="text-2xl font-bold {{ $lowStock > 0 ? 'text-red-600 dark:text-red-400' : 'text-gray-900 dark:text-white' }}">{{ $lowStock }}</p>
                <p class="text-xs text-gray-500 dark:text-gray-400">Low Stock</p>
            </div>
        </div>

        <div class="card flex items-center gap-4">
            <div class="w-10 h-10 rounded-xl bg-purple-100 dark:bg-purple-500/20 flex items-center justify-center flex-shrink-0">
                <svg class="w-5 h-5 text-purple-600 dark:text-purple-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/></svg>
            </div>
            <div>
                <p class="text-2xl font-bold text-gray-900 dark:text-white">{{ $categories->count() }}</p>
                <p class="text-xs text-gray-500 dark:text-gray-400">Categories</p>
            </div>
        </div>

        <div class="card flex items-center gap-4">
            <div class="w-10 h-10 rounded-xl bg-green-100 dark:bg-green-500/20 flex items-center justify-center flex-shrink-0">
                <svg class="w-5 h-5 text-green-600 dark:text-green-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
            </div>
            <div class="flex-1 min-w-0">
                <p class="text-lg font-bold text-gray-900 dark:text-white">{{ school_currency() }} {{ number_format($totalValue, 2) }}</p>
                <p class="text-xs text-gray-500 dark:text-gray-400">Stock Value</p>
                @if($budgetInfo)
                <div class="w-full bg-gray-100 dark:bg-gray-700 rounded-full h-1 mt-1.5">
                    <div class="h-1 rounded-full" style="width:{{ $budgetInfo['pct'] }}%;background:{{ $budgetInfo['pct'] >= 90 ? '#ef4444' : 'var(--primary)' }}"></div>
                </div>
                <p class="text-[10px] text-gray-400 mt-0.5">{{ $budgetInfo['pct'] }}% of this period's budget used</p>
                @endif
            </div>
        </div>
    </div>

    {{-- Scan / search to issue --}}
    @can('issue_inventory')
    <div class="card p-3">
        <div class="flex flex-wrap gap-3 items-center">
            <svg class="w-4 h-4 text-gray-400 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-4v-1m0-13v4m0-4H9m3 0h3m-9 13h.01M5 8h2.01M5 5h2v2H5V5zm12 0h2v2h-2V5zM5 17h2v2H5v-2zm9-9h2v2h-2V8zm0 4h2v2h-2v-2zm-4-4h2v2h-2V8zm0 4h2v2h-2v-2z"/></svg>
            <input type="text" x-ref="skuInput" x-model="skuQuery" @keydown.enter.prevent="lookupSku()" placeholder="Scan or type SKU, then press Enter to issue…" class="form-input text-sm flex-1 min-w-48">
            <button type="button" @click="lookupSku()" class="btn-secondary text-sm">Find Item</button>
        </div>
    </div>
    @endcan

    {{-- Search / filter bar --}}
    <div class="card p-3">
        <div class="flex flex-wrap gap-3 items-center">
            <div class="relative flex-1 min-w-48">
                <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                <input type="text" x-model="search" placeholder="Search items…"
                       class="form-input text-sm w-full" style="padding-left:2.25rem">
            </div>
            <div class="w-48 flex-shrink-0">
                <select x-model="catFilter" class="form-input text-sm w-full">
                    <option value="">All categories</option>
                    @foreach($categories as $cat)
                    <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>
            <label class="flex items-center gap-2 text-sm text-gray-600 dark:text-gray-300 cursor-pointer select-none flex-shrink-0">
                <input type="checkbox" x-model="onlyLow" class="rounded border-gray-300 text-red-500">
                <span class="text-red-600 dark:text-red-400 font-medium">Low stock only</span>
            </label>
            <button x-show="search || catFilter || onlyLow" @click="search=''; catFilter=''; onlyLow=false"
                    class="text-xs text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 flex-shrink-0">
                Clear filters
            </button>
        </div>
    </div>

    {{-- No results message --}}
    <div x-show="visibleTotal === 0" x-cloak class="card text-center py-10">
        <svg class="w-10 h-10 text-gray-300 mx-auto mb-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
        <p class="text-gray-400 text-sm">No items match your filters.</p>
    </div>

    {{-- Categories + Items --}}
    <div class="space-y-4">
        @foreach($categories as $cat)
        @php
            $catItems = $items->where('inventory_category_id', $cat->id)->values();
        @endphp
        <div class="card p-0 overflow-hidden"
             x-show="catVisible({{ $cat->id }})"
             x-data="{ open: true }">

            {{-- Category header --}}
            <button type="button" @click="open = !open"
                    class="w-full flex items-center justify-between px-5 py-4 hover:bg-gray-50 dark:hover:bg-white/5 transition-colors">
                <div class="flex items-center gap-3">
                    <h2 class="text-base font-semibold text-gray-900 dark:text-white">{{ $cat->name }}</h2>
                    <span class="text-xs font-medium px-2 py-0.5 rounded-full bg-blue-100 dark:bg-blue-500/20 text-blue-700 dark:text-blue-300">
                        {{ $catItems->count() }} {{ Str::plural('item', $catItems->count()) }}
                    </span>
                    @if($catItems->filter(fn($i) => $i->is_low_stock)->count() > 0)
                    <span class="text-xs font-medium px-2 py-0.5 rounded-full bg-red-100 dark:bg-red-500/20 text-red-700 dark:text-red-300">
                        {{ $catItems->filter(fn($i) => $i->is_low_stock)->count() }} low stock
                    </span>
                    @endif
                </div>
                <svg class="w-5 h-5 text-gray-400 transition-transform duration-200" :class="open ? 'rotate-180' : ''"
                     fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                </svg>
            </button>

            {{-- Items table --}}
            <div x-show="open" x-collapse>
                @if($catItems->count())
                <div class="overflow-x-auto border-t border-gray-100 dark:border-white/10">
                    <table class="school-table">
                        <thead>
                            <tr>
                                <th>Item</th>
                                <th>Unit</th>
                                <th class="text-center">Stock Level</th>
                                <th class="text-center">Reorder At</th>
                                <th class="text-center">Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($catItems as $item)
                            @php
                                $maxStock = max($item->reorder_level * 2, $item->stock_remaining, 1);
                                $pct      = min(100, round($item->stock_remaining / $maxStock * 100));
                                $barColor = $item->stock_remaining === 0 ? 'bg-red-600' : ($item->is_low_stock ? 'bg-amber-500' : 'bg-green-500');
                            @endphp
                            <tr x-show="itemVisible('{{ addslashes($item->name) }}', {{ $cat->id }}, {{ $item->is_low_stock ? 'true' : 'false' }})">
                                <td>
                                    <p class="font-medium text-gray-900 dark:text-white">{{ $item->name }}</p>
                                    @if($item->sku)<p class="text-[10px] font-mono text-gray-400">{{ $item->sku }}</p>@endif
                                    @if($item->description)
                                    <p class="text-xs text-gray-400 mt-0.5">{{ Str::limit($item->description, 55) }}</p>
                                    @endif
                                    <div class="flex gap-1 mt-1 flex-wrap">
                                        @if($item->is_perishable)
                                        <span class="inline-flex items-center gap-1 text-xs px-1.5 py-0.5 rounded bg-amber-100 dark:bg-amber-500/20 text-amber-700 dark:text-amber-400">
                                            <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                            Perishable
                                        </span>
                                        @endif
                                        @if($item->stock_remaining === 0)
                                        <span class="text-xs px-1.5 py-0.5 rounded bg-red-100 dark:bg-red-500/20 text-red-700 dark:text-red-400 font-medium">Out of stock</span>
                                        @endif
                                        @if($item->is_low_stock && $item->days_remaining !== null)
                                        <span class="text-xs px-1.5 py-0.5 rounded {{ $item->days_remaining <= 7 ? 'bg-red-100 dark:bg-red-500/20 text-red-700 dark:text-red-400' : 'bg-amber-100 dark:bg-amber-500/20 text-amber-700 dark:text-amber-400' }} font-medium">
                                            ~{{ $item->days_remaining }}d left
                                        </span>
                                        @endif
                                    </div>
                                </td>
                                <td class="text-sm text-gray-500 dark:text-gray-400">{{ $item->unit_of_measurement }}</td>
                                <td class="text-center min-w-32">
                                    <span class="text-xl font-bold {{ $item->stock_remaining === 0 ? 'text-red-600' : ($item->is_low_stock ? 'text-amber-600' : 'text-green-600') }}">
                                        {{ $item->stock_remaining }}
                                    </span>
                                    <div class="w-full bg-gray-100 dark:bg-white/10 rounded-full h-1.5 mt-1.5 mx-auto max-w-24">
                                        <div class="h-1.5 rounded-full {{ $barColor }} transition-all" style="width: {{ $pct }}%"></div>
                                    </div>
                                </td>
                                <td class="text-center text-sm text-gray-500 dark:text-gray-400">{{ $item->reorder_level }}</td>
                                <td class="text-center">
                                    @if($item->stock_remaining === 0)
                                    <span class="inline-flex items-center gap-1 text-xs px-2 py-1 rounded-full bg-red-100 dark:bg-red-500/20 text-red-700 dark:text-red-400 font-medium">
                                        <span class="w-1.5 h-1.5 rounded-full bg-red-500 inline-block"></span> Out of Stock
                                    </span>
                                    @elseif($item->is_low_stock)
                                    <span class="inline-flex items-center gap-1 text-xs px-2 py-1 rounded-full bg-amber-100 dark:bg-amber-500/20 text-amber-700 dark:text-amber-400 font-medium">
                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500 inline-block"></span> Low Stock
                                    </span>
                                    @else
                                    <span class="inline-flex items-center gap-1 text-xs px-2 py-1 rounded-full bg-green-100 dark:bg-green-500/20 text-green-700 dark:text-green-400 font-medium">
                                        <span class="w-1.5 h-1.5 rounded-full bg-green-500 inline-block"></span> OK
                                    </span>
                                    @endif
                                </td>
                                <td>
                                    <div class="flex items-center gap-1.5">
                                        <a href="{{ route('admin.inventory.batches', $item) }}"
                                           class="inline-flex items-center gap-1 text-[11px] font-bold px-2.5 py-1.5 rounded-lg bg-gray-50 dark:bg-white/5 text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-white/10 transition-colors">
                                            <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 17V7m0 10a2 2 0 01-2 2H5a2 2 0 01-2-2V7a2 2 0 012-2h2a2 2 0 012 2m0 10a2 2 0 002 2h2a2 2 0 002-2M9 7a2 2 0 012-2h2a2 2 0 012 2m0 10V7m0 10a2 2 0 002 2h2a2 2 0 002-2V7a2 2 0 00-2-2h-2a2 2 0 00-2 2"/></svg>
                                            Batches
                                        </a>
                                        @can('receive_inventory')
                                        <button type="button"
                                                @click="$dispatch('open-receive', { id: {{ $item->id }}, name: @js($item->name), perishable: {{ $item->is_perishable ? 'true' : 'false' }}, unit: @js($item->unit_of_measurement) })"
                                                class="inline-flex items-center gap-1 text-[11px] font-bold px-2.5 py-1.5 rounded-lg bg-blue-50 dark:bg-blue-900/20 text-blue-600 dark:text-blue-400 hover:bg-blue-100 dark:hover:bg-blue-900/30 transition-colors">
                                            <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v12m0 0l-4-4m4 4l4-4M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2"/></svg>
                                            Receive
                                        </button>
                                        @endcan
                                        @can('issue_inventory')
                                        <button type="button"
                                                @click="$dispatch('open-issue', { id: {{ $item->id }}, name: @js($item->name), stock: {{ $item->stock_remaining }}, unit: @js($item->unit_of_measurement), unitCost: {{ $item->unit_cost ?? 0 }} })"
                                                class="inline-flex items-center gap-1 text-[11px] font-bold px-2.5 py-1.5 rounded-lg transition-colors {{ $item->stock_remaining === 0 ? 'bg-gray-50 dark:bg-white/5 text-gray-300 dark:text-gray-600 cursor-not-allowed' : 'text-white shadow-sm hover:opacity-90' }}"
                                                style="{{ $item->stock_remaining === 0 ? '' : 'background:linear-gradient(135deg, var(--primary), color-mix(in srgb, var(--primary) 80%, black))' }}"
                                                {{ $item->stock_remaining === 0 ? 'disabled' : '' }}>
                                            <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 20V8m0 0l-4 4m4-4l4 4M4 8V6a2 2 0 012-2h12a2 2 0 012 2v2"/></svg>
                                            Issue
                                        </button>
                                        @endcan
                                        @can('manage_inventory')
                                        <button type="button"
                                                @click="$dispatch('open-edit-item', {{ Illuminate\Support\Js::from(['id'=>$item->id,'name'=>$item->name,'inventory_category_id'=>$item->inventory_category_id,'unit_of_measurement'=>$item->unit_of_measurement,'reorder_level'=>$item->reorder_level,'is_perishable'=>(bool)$item->is_perishable,'is_active'=>(bool)$item->is_active,'description'=>$item->description]) }})"
                                                title="Edit item"
                                                class="w-7 h-7 rounded-lg flex items-center justify-center text-gray-400 hover:text-blue-600 hover:bg-blue-50 dark:hover:bg-blue-900/20 transition-colors">
                                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                        </button>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @else
                <div class="border-t border-gray-100 dark:border-white/10 py-8 text-center">
                    <svg class="w-8 h-8 text-gray-300 dark:text-gray-600 mx-auto mb-2" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                    <p class="text-sm text-gray-400 mb-2">No items in this category.</p>
                    @can('receive_inventory')
                    <button @click="$dispatch('open-add-item', { cat: {{ $cat->id }} })"
                            class="text-xs text-primary-600 dark:text-primary-400 hover:underline">+ Add first item</button>
                    @endcan
                </div>
                @endif
            </div>
        </div>
        @endforeach
    </div>

    {{-- Issuances today badge --}}
    @if($issuancesToday > 0)
    <div class="flex justify-end">
        <a href="{{ route('admin.inventory.issuances') }}"
           class="inline-flex items-center gap-2 text-sm text-green-700 dark:text-green-400 bg-green-50 dark:bg-green-900/20 px-3 py-1.5 rounded-xl hover:bg-green-100 dark:hover:bg-green-900/40 transition-colors">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
            {{ $issuancesToday }} {{ Str::plural('issuance', $issuancesToday) }} today
        </a>
    </div>
    @endif

</div>{{-- /x-data inventoryPage --}}

{{-- ── Categories Modal ───────────────────────────────────────────────── --}}
<div x-data="categoriesModal()"
     @open-categories.window="open = true"
     x-show="open" x-cloak
     class="fixed inset-0 z-50 flex items-center justify-center p-4">
    <div class="fixed inset-0 bg-black/50" @click="open = false"></div>
    <div class="relative bg-white dark:bg-gray-800 rounded-xl shadow-xl max-w-lg w-full p-6 z-10">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Inventory Categories</h3>
            <button @click="open = false" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        {{-- Existing categories list --}}
        <div class="mb-4 divide-y divide-gray-100 dark:divide-white/10 max-h-56 overflow-y-auto rounded-xl border border-gray-200 dark:border-white/10">
            <template x-for="cat in categories" :key="cat.id">
                <div class="flex items-center justify-between px-4 py-2.5 gap-2">
                    <div class="min-w-0">
                        <p class="text-sm font-medium text-gray-800 dark:text-gray-200 truncate" x-text="cat.name"></p>
                        <p class="text-xs text-gray-400">
                            <span x-text="cat.items_count"></span> <span x-text="cat.items_count === 1 ? 'item' : 'items'"></span>
                            &middot; <span x-text="cat.type === 'perishable' ? 'Perishable' : 'Non perishable'"></span>
                        </p>
                    </div>
                    <div class="flex items-center gap-1 flex-shrink-0">
                        <button type="button" @click="edit(cat)" title="Edit" class="w-7 h-7 rounded-lg flex items-center justify-center text-gray-400 hover:text-blue-600 hover:bg-blue-50 dark:hover:bg-blue-900/20 transition-colors">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                        </button>
                        <button type="button" @click="destroy(cat)" title="Delete" class="w-7 h-7 rounded-lg flex items-center justify-center text-gray-400 hover:text-red-600 hover:bg-red-50 dark:hover:bg-red-900/20 transition-colors">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6M9 7V4a1 1 0 011-1h4a1 1 0 011 1v3M4 7h16"/></svg>
                        </button>
                    </div>
                </div>
            </template>
            <p x-show="categories.length === 0" class="text-sm text-gray-400 text-center py-6">No categories yet — add one below.</p>
        </div>

        {{-- Add / edit category form --}}
        <div class="space-y-3">
            <p class="text-sm font-semibold text-gray-600 dark:text-gray-300" x-text="editingId ? 'Edit Category' : 'Add New Category'"></p>
            <div class="grid grid-cols-2 gap-3">
                <div class="col-span-2">
                    <label class="form-label">Category Name <span class="text-red-500">*</span></label>
                    <input type="text" x-model="form.name" required class="form-input w-full" placeholder="e.g. Stationery, Cleaning Supplies">
                </div>
                <div>
                    <label class="form-label">Type <span class="text-red-500">*</span></label>
                    <select x-model="form.type" required class="form-input w-full">
                        <option value="non_perishable">Non-Perishable</option>
                        <option value="perishable">Perishable</option>
                    </select>
                </div>
                <div>
                    <label class="form-label">Description <span class="text-gray-400 font-normal">(optional)</span></label>
                    <input type="text" x-model="form.description" class="form-input w-full" placeholder="Brief note…">
                </div>
            </div>
            <div class="flex gap-3 justify-end pt-1">
                <button type="button" x-show="editingId" @click="cancelEdit()" class="btn-secondary">Cancel Edit</button>
                <button type="button" x-show="!editingId" @click="open = false" class="btn-secondary">Close</button>
                <button type="button" @click="save()" :disabled="saving" class="btn-primary">
                    <span x-text="editingId ? 'Save Changes' : 'Add Category'"></span>
                </button>
            </div>
        </div>
    </div>
</div>

{{-- ── Add Item Modal ─────────────────────────────────────────────────── --}}
<div x-data="addItemModal()"
     @open-add-item.window="open = true; precat = ($event.detail?.cat ?? ''); catId = precat; perishable = false; $nextTick(() => onCategoryChange())"
     x-show="open" x-cloak
     class="fixed inset-0 z-50 flex items-center justify-center p-4">
    <div class="fixed inset-0 bg-black/50" @click="open = false"></div>
    <div class="relative bg-white dark:bg-gray-800 rounded-xl shadow-xl max-w-lg w-full p-6 z-10">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Add Inventory Item</h3>
            <button @click="open = false" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
        <form method="POST" action="{{ route('admin.inventory.items.store') }}" class="space-y-4">
            @csrf
            <div class="grid grid-cols-2 gap-4">
                <div class="col-span-2">
                    <label class="form-label">Item Name <span class="text-red-500">*</span></label>
                    <input type="text" name="name" required class="form-input w-full" placeholder="e.g. Exercise Books">
                </div>
                <div>
                    <label class="form-label">Category <span class="text-red-500">*</span></label>
                    <select name="inventory_category_id" x-model="catId" @change="onCategoryChange()" class="form-input w-full" required>
                        <option value="">Select category…</option>
                        @foreach($categories as $cat)
                        <option value="{{ $cat->id }}">{{ $cat->name }} ({{ $cat->type === 'perishable' ? 'Perishable' : 'Non-Perishable' }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label">Unit of Measure <span class="text-red-500">*</span></label>
                    <input type="text" name="unit_of_measurement" required class="form-input w-full" placeholder="e.g. pieces, kg, litres">
                </div>
                <div>
                    <label class="form-label">Reorder Level <span class="text-red-500">*</span></label>
                    <input type="number" name="reorder_level" required min="0" value="10" class="form-input w-full">
                </div>
                <div class="flex items-center gap-3 pt-5">
                    <label class="flex items-center gap-2 cursor-pointer text-sm text-gray-700 dark:text-gray-300 select-none">
                        <input type="checkbox" name="is_perishable" value="1" x-model="perishable" class="rounded border-gray-300 text-amber-500">
                        Perishable item <span class="text-gray-400 font-normal">(auto-set from category, you can override)</span>
                    </label>
                </div>
                <div class="col-span-2">
                    <label class="form-label">Description <span class="text-gray-400 font-normal">(optional)</span></label>
                    <textarea name="description" rows="2" class="form-input w-full resize-none" placeholder="Brief description…"></textarea>
                </div>
            </div>
            <div class="flex gap-3 justify-end pt-1">
                <button type="button" @click="open = false" class="btn-secondary">Cancel</button>
                <button type="submit" class="btn-primary">Add Item</button>
            </div>
        </form>
    </div>
</div>

{{-- ── Receive Stock Modal ─────────────────────────────────────────────── --}}
<div x-data="receiveModal()"
     @open-receive.window="open = true; item = $event.detail; qty = ''; unitCost = '0'; vendorId = ''"
     x-show="open" x-cloak
     class="fixed inset-0 z-50 flex items-center justify-center p-4">
    <div class="fixed inset-0 bg-black/50" @click="open = false"></div>
    <div class="relative bg-white dark:bg-gray-800 rounded-xl shadow-xl max-w-lg w-full p-6 z-10">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white">
                Receive Stock — <span class="text-primary-600 dark:text-primary-400" x-text="item.name"></span>
            </h3>
            <button @click="open = false" class="text-gray-400 hover:text-gray-600"><svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg></button>
        </div>
        <form method="POST" action="{{ route('admin.inventory.batch.store') }}" class="grid grid-cols-2 gap-3">
            @csrf
            <input type="hidden" name="inventory_item_id" :value="item.id">
            <div>
                <label class="form-label">Batch No. <span class="text-red-500">*</span></label>
                <input type="text" name="batch_number" required class="form-input w-full" placeholder="e.g. BATCH-001">
            </div>
            <div>
                <label class="form-label">Qty Received <span class="text-red-500">*</span></label>
                <input type="number" name="quantity_received" x-model="qty" required min="1" class="form-input w-full">
                <p class="text-xs text-gray-400 mt-0.5">In: <span x-text="item.unit"></span></p>
            </div>
            <div>
                <label class="form-label">Unit Cost ({{ school_currency() }})</label>
                <input type="number" name="unit_cost" x-model="unitCost" step="0.01" min="0" value="0" class="form-input w-full">
            </div>
            <div>
                <label class="form-label">Total Cost ({{ school_currency() }})</label>
                <input type="number" name="total_cost" :value="computedTotal" step="0.01" min="0" class="form-input w-full bg-gray-50 dark:bg-gray-700/50" readonly>
                <p class="text-xs text-gray-400 mt-0.5">Auto-calculated</p>
            </div>
            <div class="col-span-2">
                <label class="form-label">Vendor</label>
                <select name="inventory_vendor_id" x-model="vendorId" class="form-input w-full">
                    <option value="">Not in vendor list (use free-text below)</option>
                    @foreach($vendors as $v)<option value="{{ $v->id }}">{{ $v->name }}</option>@endforeach
                </select>
            </div>
            <div x-show="!vendorId" class="col-span-2 grid grid-cols-2 gap-3">
                <div>
                    <label class="form-label">Supplier Name</label>
                    <input type="text" name="supplier_name" class="form-input w-full" placeholder="Company name">
                </div>
                <div>
                    <label class="form-label">Supplier Contact</label>
                    <input type="text" name="supplier_contact" class="form-input w-full" placeholder="Phone or email">
                </div>
            </div>
            <div>
                <label class="form-label">Received Date <span class="text-red-500">*</span></label>
                <input type="date" name="received_date" required value="{{ today()->toDateString() }}" class="form-input w-full">
            </div>
            <div x-show="item.perishable">
                <label class="form-label">Expiry Date <span class="text-red-500">*</span></label>
                <input type="date" name="expiry_date" :required="item.perishable" class="form-input w-full">
            </div>
            <div class="col-span-2">
                <label class="form-label">Batch Notes</label>
                <input type="text" name="notes" class="form-input w-full" placeholder="Storage location, delivery condition, reference number…">
            </div>
            <div class="col-span-2 flex gap-3 justify-end pt-1">
                <button type="button" @click="open = false" class="btn-secondary">Cancel</button>
                <button type="submit" class="btn-primary">Record Batch</button>
            </div>
        </form>
    </div>
</div>

{{-- ── Edit Item Modal ─────────────────────────────────────────────────── --}}
<div x-data="editItemModal()"
     @open-edit-item.window="openWith($event.detail)"
     x-show="open" x-cloak
     class="fixed inset-0 z-50 flex items-center justify-center p-4">
    <div class="fixed inset-0 bg-black/50" @click="open = false"></div>
    <div class="relative bg-white dark:bg-gray-800 rounded-xl shadow-xl max-w-lg w-full p-6 z-10 space-y-4">
        <div class="flex items-center justify-between">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Edit Item</h3>
            <button @click="open = false" class="text-gray-400 hover:text-gray-600"><svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg></button>
        </div>
        <div class="grid grid-cols-2 gap-3">
            <div class="col-span-2">
                <label class="form-label">Item Name <span class="text-red-500">*</span></label>
                <input type="text" x-model="form.name" required class="form-input w-full">
            </div>
            <div>
                <label class="form-label">Category <span class="text-red-500">*</span></label>
                <select x-model="form.inventory_category_id" class="form-input w-full">
                    @foreach($categories as $cat)
                    <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="form-label">Unit of Measure <span class="text-red-500">*</span></label>
                <input type="text" x-model="form.unit_of_measurement" required class="form-input w-full">
            </div>
            <div>
                <label class="form-label">Reorder Level <span class="text-red-500">*</span></label>
                <input type="number" x-model.number="form.reorder_level" required min="0" class="form-input w-full">
            </div>
            <div class="flex items-center gap-3 pt-5">
                <label class="flex items-center gap-2 cursor-pointer text-sm text-gray-700 dark:text-gray-300 select-none">
                    <input type="checkbox" x-model="form.is_perishable" class="rounded border-gray-300 text-amber-500">
                    Perishable
                </label>
                <label class="flex items-center gap-2 cursor-pointer text-sm text-gray-700 dark:text-gray-300 select-none">
                    <input type="checkbox" x-model="form.is_active" class="rounded border-gray-300">
                    Active
                </label>
            </div>
            <div class="col-span-2">
                <label class="form-label">Description</label>
                <input type="text" x-model="form.description" class="form-input w-full" placeholder="Optional notes about this item">
            </div>
        </div>
        <div class="flex gap-3 justify-end pt-1">
            @can('manage_inventory')
            <button type="button" @click="destroy()"
                    class="text-sm font-semibold text-red-500 hover:text-red-700 mr-auto">Deactivate / Delete</button>
            @endcan
            <button type="button" @click="open = false" class="btn-secondary">Cancel</button>
            <button type="button" @click="submit()" :disabled="saving" class="btn-primary">
                <span x-show="!saving">Save Changes</span>
                <span x-show="saving">Saving…</span>
            </button>
        </div>
    </div>
</div>

{{-- ── Issue Stock Modal ───────────────────────────────────────────────── --}}
<div x-data="issueModal()"
     @open-issue.window="openWith($event.detail)"
     x-show="open" x-cloak
     class="fixed inset-0 z-50 flex items-center justify-center p-4">
    <div class="fixed inset-0 bg-black/50" @click="open = false"></div>
    <div class="relative bg-white dark:bg-gray-800 rounded-xl shadow-xl max-w-lg w-full p-6 z-10">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white">
                Issue Stock — <span class="text-primary-600 dark:text-primary-400" x-text="item.name"></span>
            </h3>
            <button @click="open = false" class="text-gray-400 hover:text-gray-600"><svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg></button>
        </div>
        <div class="mb-3 flex items-center gap-2 text-sm text-gray-500 dark:text-gray-400">
            <svg class="w-4 h-4 text-green-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
            Available: <strong class="text-gray-800 dark:text-gray-200" x-text="item.stock + ' ' + item.unit"></strong>
        </div>
        <div class="mb-3 px-3 py-2 rounded-lg bg-blue-50 dark:bg-blue-900/20 text-blue-700 dark:text-blue-400 text-xs font-semibold">
            Issuing to a whole class instead? <a href="{{ route('admin.inventory.bulk-issue') }}" class="underline">Use Bulk Issue →</a>
        </div>
        <div x-show="qty && item.unitCost > 0 && (qty * item.unitCost) >= {{ $issuanceThreshold }} && {{ $issuanceThreshold }} > 0" x-cloak
             class="mb-3 flex items-center gap-2 px-3 py-2 rounded-lg bg-amber-50 dark:bg-amber-900/20 text-amber-700 dark:text-amber-400 text-xs font-semibold">
            <svg class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.732-.833-2.5 0L4.268 16.5c-.77.833.192 2.5 1.732 2.5z"/></svg>
            <span>Estimated value <span x-text="(qty * item.unitCost).toFixed(2)"></span> {{ $currency }} — this will require approval before stock is deducted.</span>
        </div>
        <form method="POST" action="{{ route('admin.inventory.issue') }}" class="grid grid-cols-2 gap-3">
            @csrf
            <input type="hidden" name="inventory_item_id" :value="item.id">
            <input type="hidden" name="recipient_name" :value="recipientName">
            <input type="hidden" name="recipient_id" :value="recipientId">
            <div>
                <label class="form-label">Qty to Issue <span class="text-red-500">*</span></label>
                <input type="number" name="quantity_issued" x-model="qty" required min="1" :max="item.stock" class="form-input w-full">
            </div>
            <div>
                <label class="form-label">Issued Date <span class="text-red-500">*</span></label>
                <input type="date" name="issued_date" required value="{{ today()->toDateString() }}" class="form-input w-full">
            </div>
            <div class="col-span-2">
                <label class="form-label">Recipient Type <span class="text-red-500">*</span></label>
                <select name="recipient_type" x-model="recipientType" @change="recipientName=''; recipientId=''; recipientSearch=''" class="form-input w-full" required>
                    <option value="department">Department</option>
                    <option value="staff">Staff</option>
                    <option value="student">Student</option>
                </select>
            </div>

            <div class="col-span-2 space-y-1.5">
                <label class="form-label">Recipient <span class="text-red-500">*</span></label>

                <template x-if="recipientType === 'department'">
                    <select x-model="recipientName" class="form-input w-full" required>
                        <option value="">Select department…</option>
                        @foreach($departments as $dept)<option value="{{ $dept->name }}">{{ $dept->name }}</option>@endforeach
                    </select>
                </template>

                <template x-if="recipientType !== 'department'">
                    <div class="relative" @click.away="recipientOpen = false">
                        <div class="relative">
                            <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-3.5 h-3.5 text-gray-400 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                            <input type="text" x-model="recipientSearch"
                                   @focus="recipientOpen = true" @input.debounce.300ms="searchRecipients()"
                                   placeholder="Search by name…" class="form-input w-full text-sm" style="padding-left:2.25rem" required>
                        </div>
                        <div x-show="recipientOpen && recipientResults.length > 0" x-cloak class="absolute top-full left-0 right-0 z-30 mt-1.5 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl shadow-xl overflow-hidden max-h-48 overflow-y-auto">
                            <template x-for="r in recipientResults" :key="r.id">
                                <button type="button" @click="selectRecipient(r)" class="w-full flex items-center justify-between gap-3 px-4 py-2.5 text-left transition-colors hover:bg-emerald-50 dark:hover:bg-emerald-900/20 border-b border-gray-100 dark:border-gray-700/40 last:border-0">
                                    <span class="text-sm font-semibold text-gray-900 dark:text-white truncate" x-text="r.name"></span>
                                    <span class="text-[11px] text-gray-400 font-mono flex-shrink-0" x-text="r.sub"></span>
                                </button>
                            </template>
                        </div>
                    </div>
                </template>
            </div>

            <div class="col-span-2">
                <label class="form-label">Purpose</label>
                <input type="text" name="purpose" class="form-input w-full" placeholder="Reason for issuance…">
            </div>
            <div class="col-span-2 flex gap-3 justify-end pt-1">
                <button type="button" @click="open = false" class="btn-secondary">Cancel</button>
                <button type="submit" class="btn-primary">Issue Stock</button>
            </div>
        </form>
    </div>
</div>

@php
    $itemsJson = $items->map(fn($i) => [
        'id'  => $i->id,
        'name'=> $i->name,
        'sku' => $i->sku,
        'cat' => $i->inventory_category_id,
        'low' => (bool) $i->is_low_stock,
        'stock' => (int) $i->stock_remaining,
        'unit' => $i->unit_of_measurement,
        'perishable' => (bool) $i->is_perishable,
        'unitCost' => (float) ($i->unit_cost ?? 0),
    ])->values();
@endphp
<script>
function inventoryPage() {
    const items = @json($itemsJson);
    return {
        search: '',
        catFilter: '',
        onlyLow: false,
        skuQuery: '',
        init() { window.inventoryPage = this; },
        get visibleTotal() {
            return items.filter(i => this.itemVisible(i.name, i.cat, i.low)).length;
        },
        itemVisible(name, catId, isLow) {
            if (this.catFilter && this.catFilter != catId) return false;
            if (this.onlyLow && !isLow) return false;
            if (this.search && !name.toLowerCase().includes(this.search.toLowerCase())) return false;
            return true;
        },
        catVisible(catId) {
            if (this.catFilter && this.catFilter != catId) return false;
            return items.filter(i => i.cat === catId).some(i => this.itemVisible(i.name, i.cat, i.low));
        },
        lookupSku() {
            const term = this.skuQuery.trim();
            if (!term) return;
            const local = items.find(i => i.sku && i.sku.toLowerCase() === term.toLowerCase());
            if (local) {
                this.skuQuery = '';
                window.dispatchEvent(new CustomEvent('open-issue', { detail: { id: local.id, name: local.name, stock: local.stock, unit: local.unit, unitCost: local.unitCost } }));
                return;
            }
            fetch(`{{ route('admin.inventory.items.lookup-sku') }}?sku=${encodeURIComponent(term)}`, { headers: { 'Accept': 'application/json' } })
                .then(r => r.json())
                .then(data => {
                    if (data.found) {
                        this.skuQuery = '';
                        window.dispatchEvent(new CustomEvent('open-issue', { detail: { id: data.id, name: data.name, stock: data.stock, unit: data.unit, unitCost: 0 } }));
                    } else {
                        window._toast('No item found with that SKU.', 'error');
                    }
                })
                .catch(() => window._toast('Could not look up that SKU.', 'error'));
        },
        bulkReorder() {
            window._showModal({
                title: 'Reorder All Low-Stock Items',
                text: 'Create a pending reorder request for every low-stock item that doesn\'t already have one?',
                confirmText: 'Create Requests',
            }).then(ok => {
                if (!ok) return;
                fetch('{{ route('admin.inventory.reorder-requests.bulk-low-stock') }}', {
                    method: 'POST',
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: `_token={{ csrf_token() }}`,
                })
                    .then(async r => ({ ok: r.ok, data: await r.json() }))
                    .then(({ ok, data }) => {
                        window._toast(data.message, ok ? 'success' : 'error');
                        if (ok) window.location.href = '{{ route('admin.inventory.reorder-requests') }}';
                    })
                    .catch(() => window._toast('Could not create reorder requests.', 'error'));
            });
        },
    };
}

function receiveModal() {
    return {
        open: false,
        item: {},
        qty: '',
        unitCost: '0',
        vendorId: '',
        get computedTotal() {
            const q = parseFloat(this.qty) || 0;
            const c = parseFloat(this.unitCost) || 0;
            return (q * c).toFixed(2);
        }
    };
}

function editItemModal() {
    return {
        open: false, saving: false,
        form: { id: null, name: '', inventory_category_id: '', unit_of_measurement: '', reorder_level: 10, is_perishable: false, is_active: true, description: '' },
        openWith(data) { this.form = { ...data }; this.open = true; },
        submit() {
            if (!this.form.name.trim()) { window._toast('Name is required.', 'error'); return; }
            this.saving = true;
            fetch(`{{ url('admin/inventory/items') }}/${this.form.id}`, {
                method: 'PUT',
                headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                body: JSON.stringify({ ...this.form, _token: '{{ csrf_token() }}' }),
            })
                .then(async r => ({ ok: r.ok, data: await r.json() }))
                .then(({ ok, data }) => {
                    this.saving = false;
                    if (ok) { window._toast(data.message, 'success'); window.location.reload(); }
                    else { window._toast(data.message || Object.values(data.errors ?? {})[0]?.[0] || 'Could not save.', 'error'); }
                })
                .catch(() => { this.saving = false; window._toast('Could not save.', 'error'); });
        },
        destroy() {
            window._showModal({ title: 'Remove Item', text: 'Items with stock history will be deactivated. Items with no history will be permanently deleted.', confirmText: 'Proceed', danger: true })
                .then(ok => {
                    if (!ok) return;
                    fetch(`{{ url('admin/inventory/items') }}/${this.form.id}`, {
                        method: 'DELETE',
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'Content-Type': 'application/x-www-form-urlencoded' },
                        body: `_token={{ csrf_token() }}`,
                    })
                        .then(async r => ({ ok: r.ok, data: await r.json() }))
                        .then(({ ok, data }) => { window._toast(data.message, ok ? 'success' : 'error'); if (ok) window.location.reload(); })
                        .catch(() => window._toast('Could not remove.', 'error'));
                });
        },
    };
}

function addItemModal() {
    return {
        open: false, precat: '', catId: '', perishable: false,
        categories: @json($categoriesForJs),
        onCategoryChange() {
            const c = this.categories.find(x => x.id == this.catId);
            if (c) this.perishable = c.type === 'perishable';
        },
    };
}

function categoriesModal() {
    return {
        open: false,
        categories: @json($categoriesForJs),
        editingId: null,
        saving: false,
        form: { name: '', type: 'non_perishable', description: '' },
        edit(cat) {
            this.editingId = cat.id;
            this.form = { name: cat.name, type: cat.type, description: cat.description ?? '' };
        },
        cancelEdit() {
            this.editingId = null;
            this.form = { name: '', type: 'non_perishable', description: '' };
        },
        save() {
            if (!this.form.name.trim()) { window._toast('Category name is required.', 'error'); return; }
            this.saving = true;
            const url = this.editingId
                ? `{{ url('admin/inventory/categories') }}/${this.editingId}`
                : '{{ route('admin.inventory.categories.store') }}';
            fetch(url, {
                method: this.editingId ? 'PUT' : 'POST',
                headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                body: JSON.stringify({ ...this.form, _token: '{{ csrf_token() }}' }),
            })
                .then(async r => ({ ok: r.ok, data: await r.json() }))
                .then(({ ok, data }) => {
                    this.saving = false;
                    if (ok) { window._toast(data.message, 'success'); window.location.reload(); }
                    else { window._toast(data.message || 'Could not save category.', 'error'); }
                })
                .catch(() => { this.saving = false; window._toast('Could not save category.', 'error'); });
        },
        destroy(cat) {
            window._showModal({
                title: 'Delete Category',
                text: `Delete "${cat.name}"? This can't be undone.`,
                confirmText: 'Yes, Delete',
                danger: true,
            }).then(ok => {
                if (!ok) return;
                fetch(`{{ url('admin/inventory/categories') }}/${cat.id}`, {
                    method: 'DELETE',
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: `_token={{ csrf_token() }}`,
                })
                    .then(async r => ({ ok: r.ok, data: await r.json() }))
                    .then(({ ok, data }) => {
                        window._toast(data.message, ok ? 'success' : 'error');
                        if (ok) window.location.reload();
                    })
                    .catch(() => window._toast('Could not delete category.', 'error'));
            });
        },
    };
}

function issueModal() {
    return {
        open: false,
        item: {},
        qty: '',
        recipientType: 'department',
        recipientName: '',
        recipientId: '',
        recipientSearch: '',
        recipientOpen: false,
        recipientResults: [],
        openWith(detail) {
            this.open = true;
            this.item = detail;
            this.qty = '';
            this.recipientType = 'department';
            this.recipientName = '';
            this.recipientId = '';
            this.recipientSearch = '';
            this.recipientResults = [];
        },
        searchRecipients() {
            this.recipientOpen = true;
            this.recipientId = '';
            this.recipientName = this.recipientSearch;
            if (!this.recipientSearch.trim()) { this.recipientResults = []; return; }
            fetch(`{{ route('admin.inventory.recipients.search') }}?type=${this.recipientType}&q=${encodeURIComponent(this.recipientSearch)}`, { headers: { 'Accept': 'application/json' } })
                .then(r => r.json())
                .then(data => { this.recipientResults = data; })
                .catch(() => {});
        },
        selectRecipient(r) {
            this.recipientId = r.id;
            this.recipientName = r.name;
            this.recipientSearch = r.name + ' (' + r.sub + ')';
            this.recipientOpen = false;
            this.recipientResults = [];
        },
    };
}
</script>
@endsection
