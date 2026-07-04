@extends('layouts.app')
@section('page_title', 'Low Stock Alert')
@section('breadcrumb')
    <a href="{{ route('admin.inventory.index') }}" class="hover:text-primary-600">Inventory</a>
    <span class="mx-2">/</span><span>Low Stock</span>
@endsection

@section('content')
@php
$urgencyConfig = [
    'critical' => ['label'=>'Critical','bg'=>'bg-red-100 dark:bg-red-900/20','text'=>'text-red-700 dark:text-red-400','dot'=>'bg-red-500','border'=>'border-red-200 dark:border-red-800'],
    'out'      => ['label'=>'Out of Stock','bg'=>'bg-red-50 dark:bg-red-900/10','text'=>'text-red-600 dark:text-red-400','dot'=>'bg-red-400','border'=>'border-red-100 dark:border-red-900'],
    'urgent'   => ['label'=>'Urgent','bg'=>'bg-amber-50 dark:bg-amber-900/10','text'=>'text-amber-700 dark:text-amber-400','dot'=>'bg-amber-500','border'=>'border-amber-100 dark:border-amber-900'],
    'low'      => ['label'=>'Low','bg'=>'bg-yellow-50 dark:bg-yellow-900/10','text'=>'text-yellow-700 dark:text-yellow-500','dot'=>'bg-yellow-400','border'=>'border-yellow-100 dark:border-yellow-900'],
];
@endphp

<div class="space-y-5">

    {{-- Header --}}
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div class="flex items-center gap-3 sm:gap-4">
            <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-2xl flex items-center justify-center shadow-sm flex-shrink-0 bg-red-500">
                <svg class="w-5 h-5 sm:w-6 sm:h-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                </svg>
            </div>
            <div>
                <h1 class="text-xl sm:text-2xl font-extrabold text-gray-900 dark:text-white leading-tight">Low Stock Alert</h1>
                <p class="text-xs sm:text-sm text-gray-400 mt-0.5">{{ $stats['total'] }} item(s) below reorder level — sorted by urgency</p>
            </div>
        </div>
        <div class="flex gap-2 flex-wrap">
            @can('manage_inventory')
            <a href="{{ route('admin.inventory.reorder-requests') }}" class="btn-secondary text-sm inline-flex items-center gap-1.5">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                Reorder Requests
            </a>
            @endcan
            <a href="{{ route('admin.inventory.low-stock.export', request()->only('category_id')) }}" class="btn-secondary text-sm inline-flex items-center gap-1.5">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                Export
            </a>
        </div>
    </div>

    {{-- Stats --}}
    <div class="grid grid-cols-2 sm:grid-cols-5 gap-3">
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm p-4">
            <p class="text-2xl font-extrabold text-gray-900 dark:text-white">{{ $stats['total'] }}</p>
            <p class="text-xs text-gray-400 mt-0.5">Below Reorder Level</p>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-red-100 dark:border-red-900/30 shadow-sm p-4">
            <p class="text-2xl font-extrabold text-red-600">{{ $stats['critical'] }}</p>
            <p class="text-xs text-gray-400 mt-0.5">Critical (consuming)</p>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-red-100 dark:border-red-900/30 shadow-sm p-4">
            <p class="text-2xl font-extrabold text-red-400">{{ $stats['out'] }}</p>
            <p class="text-xs text-gray-400 mt-0.5">Out of Stock</p>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-amber-100 dark:border-amber-900/30 shadow-sm p-4">
            <p class="text-2xl font-extrabold text-amber-500">{{ $stats['urgent'] }}</p>
            <p class="text-xs text-gray-400 mt-0.5">Urgent (&lt;25% left)</p>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm p-4 col-span-2 sm:col-span-1" style="border-left:3px solid var(--primary)">
            <p class="text-2xl font-extrabold" style="color:var(--primary)">{{ $stats['pending_reorders'] }}</p>
            <p class="text-xs text-gray-400 mt-0.5">Reorders Pending</p>
        </div>
    </div>

    {{-- Category filter --}}
    <form method="GET" action="{{ route('admin.inventory.low-stock') }}" class="flex flex-wrap gap-2 items-center">
        <select name="category_id" onchange="this.form.submit()" class="form-input text-sm" style="width:auto">
            <option value="">All categories</option>
            @foreach($categories as $cat)
            <option value="{{ $cat->id }}" {{ $catId == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
            @endforeach
        </select>
        @if($catId)
        <a href="{{ route('admin.inventory.low-stock') }}" class="text-xs text-gray-400 hover:text-gray-600">Clear filter</a>
        @endif
    </form>

    {{-- Table --}}
    @if($items->isEmpty())
    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm p-12 text-center">
        <svg class="w-12 h-12 text-emerald-300 mx-auto mb-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        <p class="text-sm font-semibold text-gray-500">All items are adequately stocked{{ $catId ? ' in this category' : '' }}.</p>
    </div>
    @else
    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm overflow-hidden">
        <table class="school-table">
            <thead>
                <tr>
                    <th>Item</th>
                    <th>Category</th>
                    <th class="text-center">In Stock</th>
                    <th class="text-center">Reorder At</th>
                    <th class="text-center">Shortage</th>
                    <th class="text-center">Days Left</th>
                    <th>Reorder Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach($items as $item)
                @php $uc = $urgencyConfig[$item->urgency]; @endphp
                <tr class="{{ $item->urgency === 'critical' ? 'bg-red-50/40 dark:bg-red-900/5' : '' }}">
                    <td>
                        <div class="flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full flex-shrink-0 {{ $uc['dot'] }}"></span>
                            <div>
                                <p class="font-semibold text-gray-900 dark:text-white text-sm">{{ $item->name }}</p>
                                <p class="text-[11px] text-gray-400">{{ $item->unit_of_measurement }}</p>
                            </div>
                        </div>
                    </td>
                    <td class="text-sm text-gray-500 dark:text-gray-400">{{ $item->category?->name }}</td>
                    <td class="text-center">
                        <span class="text-lg font-extrabold {{ $item->stock_remaining <= 0 ? 'text-red-600' : 'text-amber-500' }}">
                            {{ $item->stock_remaining }}
                        </span>
                    </td>
                    <td class="text-center text-sm text-gray-500 dark:text-gray-400">{{ $item->reorder_level }}</td>
                    <td class="text-center">
                        <span class="inline-flex items-center text-[11px] font-bold px-2 py-0.5 rounded-full {{ $uc['bg'] }} {{ $uc['text'] }}">
                            +{{ max(0, $item->reorder_level - $item->stock_remaining) }} needed
                        </span>
                    </td>
                    <td class="text-center">
                        @if($item->stock_remaining <= 0)
                            <span class="text-[11px] font-bold text-red-600">Out of stock</span>
                            @if($item->daily_rate > 0)
                            <p class="text-[10px] text-red-400">{{ $item->daily_rate }}/day consumed</p>
                            @endif
                        @elseif($item->days_out !== null)
                            <span class="text-[11px] font-bold {{ $item->days_out <= 7 ? 'text-red-600' : ($item->days_out <= 30 ? 'text-amber-600' : 'text-gray-600') }}">
                                ~{{ $item->days_out }}d left
                            </span>
                            <p class="text-[10px] text-gray-400">{{ $item->daily_rate }}/day</p>
                        @else
                            <span class="text-[11px] text-gray-300 dark:text-gray-600">No consumption</span>
                        @endif
                    </td>
                    <td>
                        @if($item->pending_reorder)
                            <span class="inline-flex items-center gap-1 text-[11px] font-bold px-2 py-0.5 rounded-full" style="background:color-mix(in srgb, var(--primary) 12%, white);color:var(--primary)">
                                <svg class="w-2.5 h-2.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                Requested ({{ $item->pending_reorder->requested_quantity }})
                            </span>
                        @else
                            @can('manage_inventory')
                            <a href="{{ route('admin.inventory.reorder-requests') }}?item_id={{ $item->id }}"
                               class="text-[11px] font-semibold text-amber-600 dark:text-amber-400 hover:underline">
                                + Request Reorder
                            </a>
                            @else
                            <span class="text-[11px] text-gray-300 dark:text-gray-600">—</span>
                            @endcan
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
                            <a href="{{ route('admin.inventory.index') }}#receive-{{ $item->id }}"
                               class="inline-flex items-center gap-1 text-[11px] font-bold px-2.5 py-1.5 rounded-lg bg-blue-50 dark:bg-blue-900/20 text-blue-600 dark:text-blue-400 hover:bg-blue-100 dark:hover:bg-blue-900/30 transition-colors">
                                <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v12m0 0l-4-4m4 4l4-4M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2"/></svg>
                                Receive
                            </a>
                            @endcan
                        </div>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @endif
</div>
@endsection
