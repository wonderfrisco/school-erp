@extends('layouts.app')
@section('page_title','Inventory')
@section('content')

<div x-data="inventoryPage()" class="space-y-6">

    {{-- Header --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Inventory Management</h1>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">Track all school assets, consumables, and perishable items.</p>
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
            @can('receive_inventory')
            <button @click="$dispatch('open-categories')" class="btn-secondary text-sm inline-flex items-center gap-1.5">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/></svg>
                Categories
            </button>
            <button @click="$dispatch('open-add-item')" class="btn-primary text-sm inline-flex items-center gap-1.5">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                Add Item
            </button>
            @endcan
        </div>
    </div>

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
            <div>
                <p class="text-lg font-bold text-gray-900 dark:text-white">{{ school_currency() }} {{ number_format($totalValue, 2) }}</p>
                <p class="text-xs text-gray-500 dark:text-gray-400">Stock Value</p>
            </div>
        </div>
    </div>

    {{-- Search / filter bar --}}
    <div class="card p-3">
        <div class="flex flex-wrap gap-3 items-center">
            <div class="relative flex-1 min-w-48">
                <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                <input type="text" x-model="search" placeholder="Search items…"
                       class="form-input pl-9 text-sm w-full">
            </div>
            <select x-model="catFilter" class="form-input text-sm w-auto">
                <option value="">All categories</option>
                @foreach($categories as $cat)
                <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                @endforeach
            </select>
            <label class="flex items-center gap-2 text-sm text-gray-600 dark:text-gray-300 cursor-pointer select-none">
                <input type="checkbox" x-model="onlyLow" class="rounded border-gray-300 text-red-500">
                <span class="text-red-600 dark:text-red-400 font-medium">Low stock only</span>
            </label>
            <button x-show="search || catFilter || onlyLow" @click="search=''; catFilter=''; onlyLow=false"
                    class="text-xs text-gray-400 hover:text-gray-600 dark:hover:text-gray-200">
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
                                    @if($item->description)
                                    <p class="text-xs text-gray-400 mt-0.5">{{ Str::limit($item->description, 55) }}</p>
                                    @endif
                                    <div class="flex gap-1 mt-1">
                                        @if($item->is_perishable)
                                        <span class="inline-flex items-center gap-1 text-xs px-1.5 py-0.5 rounded bg-amber-100 dark:bg-amber-500/20 text-amber-700 dark:text-amber-400">
                                            <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                            Perishable
                                        </span>
                                        @endif
                                        @if($item->stock_remaining === 0)
                                        <span class="text-xs px-1.5 py-0.5 rounded bg-red-100 dark:bg-red-500/20 text-red-700 dark:text-red-400 font-medium">Out of stock</span>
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
                                    <div class="flex items-center gap-2">
                                        <a href="{{ route('admin.inventory.batches', $item) }}"
                                           class="text-xs text-primary-600 dark:text-primary-400 hover:underline">Batches</a>
                                        @can('receive_inventory')
                                        <button type="button"
                                                @click="$dispatch('open-receive', { id: {{ $item->id }}, name: @js($item->name), perishable: {{ $item->is_perishable ? 'true' : 'false' }}, unit: @js($item->unit_of_measurement) })"
                                                class="text-xs text-blue-600 dark:text-blue-400 hover:underline">
                                            Receive
                                        </button>
                                        @endcan
                                        @can('issue_inventory')
                                        <button type="button"
                                                @click="$dispatch('open-issue', { id: {{ $item->id }}, name: @js($item->name), stock: {{ $item->stock_remaining }}, unit: @js($item->unit_of_measurement) })"
                                                class="text-xs text-gray-500 dark:text-gray-400 hover:underline {{ $item->stock_remaining === 0 ? 'opacity-40 cursor-not-allowed' : '' }}"
                                                {{ $item->stock_remaining === 0 ? 'disabled' : '' }}>
                                            Issue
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
<div x-data="{ open: false }"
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
            @forelse($categories as $cat)
            <div class="flex items-center justify-between px-4 py-2.5">
                <div>
                    <p class="text-sm font-medium text-gray-800 dark:text-gray-200">{{ $cat->name }}</p>
                    <p class="text-xs text-gray-400">{{ $cat->items_count }} {{ Str::plural('item', $cat->items_count) }}
                        &middot; {{ ucfirst(str_replace('_', ' ', $cat->type)) }}
                    </p>
                </div>
            </div>
            @empty
            <p class="text-sm text-gray-400 text-center py-6">No categories yet — add one below.</p>
            @endforelse
        </div>

        {{-- Add new category form --}}
        <form method="POST" action="{{ route('admin.inventory.categories.store') }}" class="space-y-3">
            @csrf
            <p class="text-sm font-semibold text-gray-600 dark:text-gray-300">Add New Category</p>
            <div class="grid grid-cols-2 gap-3">
                <div class="col-span-2">
                    <label class="form-label">Category Name <span class="text-red-500">*</span></label>
                    <input type="text" name="name" required class="form-input w-full" placeholder="e.g. Stationery, Cleaning Supplies">
                </div>
                <div>
                    <label class="form-label">Type <span class="text-red-500">*</span></label>
                    <select name="type" required class="form-input w-full">
                        <option value="non_perishable">Non-Perishable</option>
                        <option value="perishable">Perishable</option>
                    </select>
                </div>
                <div>
                    <label class="form-label">Description <span class="text-gray-400 font-normal">(optional)</span></label>
                    <input type="text" name="description" class="form-input w-full" placeholder="Brief note…">
                </div>
            </div>
            <div class="flex gap-3 justify-end pt-1">
                <button type="button" @click="open = false" class="btn-secondary">Close</button>
                <button type="submit" class="btn-primary">Add Category</button>
            </div>
        </form>
    </div>
</div>

{{-- ── Add Item Modal ─────────────────────────────────────────────────── --}}
<div x-data="{ open: false, precat: '' }"
     @open-add-item.window="open = true; precat = ($event.detail?.cat ?? '')"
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
                    <select name="inventory_category_id" :value="precat" class="form-input w-full" required>
                        <option value="">Select category…</option>
                        @foreach($categories as $cat)
                        <option value="{{ $cat->id }}" :selected="precat == '{{ $cat->id }}'">{{ $cat->name }}</option>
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
                        <input type="checkbox" name="is_perishable" value="1" class="rounded border-gray-300 text-amber-500">
                        Perishable item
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
     @open-receive.window="open = true; item = $event.detail; qty = ''; unitCost = ''; totalCostManual = ''"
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
            <div>
                <label class="form-label">Supplier</label>
                <input type="text" name="supplier_name" class="form-input w-full">
            </div>
            <div>
                <label class="form-label">Received Date <span class="text-red-500">*</span></label>
                <input type="date" name="received_date" required value="{{ today()->toDateString() }}" class="form-input w-full">
            </div>
            <div x-show="item.perishable" class="col-span-2">
                <label class="form-label">Expiry Date <span class="text-red-500">*</span></label>
                <input type="date" name="expiry_date" :required="item.perishable" class="form-input w-full">
            </div>
            <div class="col-span-2 flex gap-3 justify-end pt-1">
                <button type="button" @click="open = false" class="btn-secondary">Cancel</button>
                <button type="submit" class="btn-primary">Record Batch</button>
            </div>
        </form>
    </div>
</div>

{{-- ── Issue Stock Modal ───────────────────────────────────────────────── --}}
<div x-data="{ open: false, item: {} }"
     @open-issue.window="open = true; item = $event.detail"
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
        <form method="POST" action="{{ route('admin.inventory.issue') }}" class="grid grid-cols-2 gap-3">
            @csrf
            <input type="hidden" name="inventory_item_id" :value="item.id">
            <div>
                <label class="form-label">Qty to Issue <span class="text-red-500">*</span></label>
                <input type="number" name="quantity_issued" required min="1" :max="item.stock" class="form-input w-full">
            </div>
            <div>
                <label class="form-label">Issued Date <span class="text-red-500">*</span></label>
                <input type="date" name="issued_date" required value="{{ today()->toDateString() }}" class="form-input w-full">
            </div>
            <div>
                <label class="form-label">Recipient Name <span class="text-red-500">*</span></label>
                <input type="text" name="recipient_name" required class="form-input w-full">
            </div>
            <div>
                <label class="form-label">Recipient Type <span class="text-red-500">*</span></label>
                <select name="recipient_type" class="form-input w-full" required>
                    <option value="department">Department</option>
                    <option value="staff">Staff</option>
                    <option value="student">Student</option>
                </select>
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
        'cat' => $i->inventory_category_id,
        'low' => (bool) $i->is_low_stock,
    ])->values();
@endphp
<script>
function inventoryPage() {
    const items = @json($itemsJson);
    return {
        search: '',
        catFilter: '',
        onlyLow: false,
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
        }
    };
}

function receiveModal() {
    return {
        open: false,
        item: {},
        qty: '',
        unitCost: '',
        get computedTotal() {
            const q = parseFloat(this.qty) || 0;
            const c = parseFloat(this.unitCost) || 0;
            return (q * c).toFixed(2);
        }
    };
}
</script>
@endsection
