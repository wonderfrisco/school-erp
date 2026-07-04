@extends('layouts.app')
@section('page_title', 'Medication Stock')
@section('breadcrumb')
<a href="{{ route('admin.health.index') }}" class="hover:text-emerald-600">Health</a>
<span class="mx-2">/</span><span>Stock</span>
@endsection

@section('content')
@php
    $catColors = [
        'analgesic'     => ['bg-blue-50 text-blue-700 dark:bg-blue-900/20 dark:text-blue-400',      'blue'],
        'antibiotic'    => ['bg-violet-50 text-violet-700 dark:bg-violet-900/20 dark:text-violet-400','violet'],
        'antiseptic'    => ['bg-teal-50 text-teal-700 dark:bg-teal-900/20 dark:text-teal-400',      'teal'],
        'antihistamine' => ['bg-pink-50 text-pink-700 dark:bg-pink-900/20 dark:text-pink-400',      'pink'],
        'first_aid'     => ['bg-red-50 text-red-700 dark:bg-red-900/20 dark:text-red-400',          'red'],
        'ors'           => ['bg-cyan-50 text-cyan-700 dark:bg-cyan-900/20 dark:text-cyan-400',      'cyan'],
        'vitamin'       => ['bg-amber-50 text-amber-700 dark:bg-amber-900/20 dark:text-amber-400',  'amber'],
        'general'       => ['bg-gray-100 text-gray-600 dark:bg-gray-700/50 dark:text-gray-400',     'gray'],
    ];
@endphp
<div class="space-y-5">

{{-- Header --}}
<div class="flex flex-wrap items-center justify-between gap-4">
    <div class="flex items-center gap-4">
        <div class="w-11 h-11 rounded-2xl flex items-center justify-center flex-shrink-0" style="background:linear-gradient(135deg,#10b981,#059669)">
            <svg class="w-5 h-5 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
        </div>
        <div>
            <h1 class="text-xl font-extrabold text-gray-900 dark:text-white">Medication Stock</h1>
            <p class="text-xs text-gray-400">Clinic inventory &middot; {{ $totalItems }} items tracked</p>
        </div>
    </div>
    <div class="flex items-center gap-2">
        @php $stockExportParams = array_filter(['category' => request('category'), 'stock' => request('stock')], fn($v) => $v); @endphp
        <a href="{{ route('admin.health.stock.export.excel') }}?{{ http_build_query($stockExportParams) }}"
           class="inline-flex items-center gap-1 text-[10px] font-semibold px-2.5 py-1.5 rounded-lg border shadow-sm" style="background:#f0fdf4;border-color:#bbf7d0;color:#059669">
            <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>Excel</a>
        @can('manage_health')
        <button type="button" onclick="document.getElementById('add-stock-modal').classList.remove('hidden')"
                class="inline-flex items-center gap-1.5 text-xs font-semibold px-4 py-2 rounded-xl text-white shadow-sm" style="background:linear-gradient(135deg,#10b981,#059669)">
            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
            Add Item
        </button>
        @endcan
    </div>
</div>

{{-- Stats --}}
<div class="grid grid-cols-2 md:grid-cols-4 gap-3">
    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-3.5">
        <div class="flex items-center gap-2.5">
            <div class="w-8 h-8 rounded-lg bg-emerald-50 dark:bg-emerald-900/20 flex items-center justify-center">
                <svg class="w-4 h-4 text-emerald-600 dark:text-emerald-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
            </div>
            <div>
                <p class="text-lg font-black text-gray-900 dark:text-white leading-none">{{ $totalItems }}</p>
                <p class="text-[10px] text-gray-400 mt-0.5">Total Items</p>
            </div>
        </div>
    </div>
    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-3.5">
        <div class="flex items-center gap-2.5">
            <div class="w-8 h-8 rounded-lg {{ $lowStockCount > 0 ? 'bg-amber-50 dark:bg-amber-900/20' : 'bg-emerald-50 dark:bg-emerald-900/20' }} flex items-center justify-center">
                <svg class="w-4 h-4 {{ $lowStockCount > 0 ? 'text-amber-500' : 'text-emerald-600' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
            </div>
            <div>
                <p class="text-lg font-black {{ $lowStockCount > 0 ? 'text-amber-500' : 'text-emerald-600' }} leading-none">{{ $lowStockCount }}</p>
                <p class="text-[10px] text-gray-400 mt-0.5">Low Stock</p>
            </div>
        </div>
    </div>
    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-3.5">
        <div class="flex items-center gap-2.5">
            <div class="w-8 h-8 rounded-lg {{ $expiredCount > 0 ? 'bg-red-50 dark:bg-red-900/20' : 'bg-emerald-50 dark:bg-emerald-900/20' }} flex items-center justify-center">
                <svg class="w-4 h-4 {{ $expiredCount > 0 ? 'text-red-500' : 'text-emerald-600' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
            <div>
                <p class="text-lg font-black {{ $expiredCount > 0 ? 'text-red-500' : 'text-emerald-600' }} leading-none">{{ $expiredCount }}</p>
                <p class="text-[10px] text-gray-400 mt-0.5">Expired</p>
            </div>
        </div>
    </div>
    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-3.5">
        <div class="flex items-center gap-2.5">
            <div class="w-8 h-8 rounded-lg bg-indigo-50 dark:bg-indigo-900/20 flex items-center justify-center">
                <svg class="w-4 h-4 text-indigo-600 dark:text-indigo-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
            <div>
                <p class="text-lg font-black text-gray-900 dark:text-white leading-none">{{ school_currency() }} {{ number_format($totalValue, 0) }}</p>
                <p class="text-[10px] text-gray-400 mt-0.5">Stock Value</p>
            </div>
        </div>
    </div>
</div>

{{-- Main card --}}
<div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm"
     x-data="{
         search: '{{ addslashes(request('search', '')) }}',
         category: '{{ request('category', '') }}',
         stock: '{{ request('stock', '') }}',
         get hasFilters() { return this.search || this.category || this.stock; },
         clear() { this.search = ''; this.category = ''; this.stock = ''; },
     }">

    {{-- Live filters --}}
    <div class="p-3 flex items-center gap-2 border-b border-gray-100 dark:border-gray-700 flex-wrap">
        <div class="relative flex-1 min-w-[200px]">
            <svg class="w-3.5 h-3.5 text-gray-300 dark:text-gray-600 absolute left-3 top-1/2 -translate-y-1/2" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
            <input type="text" x-model="search" placeholder="Search medication name..."
                   class="w-full h-9 pl-9 pr-8 text-xs border border-gray-200 dark:border-gray-600 rounded-lg bg-gray-50 dark:bg-gray-900/50 text-gray-700 dark:text-gray-300 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:bg-white dark:focus:bg-gray-800">
            <button x-show="search" x-cloak @click="search=''" class="absolute right-2.5 top-1/2 -translate-y-1/2 text-gray-300 hover:text-gray-500">
                <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
        <select x-model="category"
                class="h-9 text-[11px] border rounded-lg px-2.5 focus:outline-none focus:ring-2 focus:ring-emerald-500 transition-colors"
                :class="category ? 'border-emerald-300 dark:border-emerald-600 bg-emerald-50 dark:bg-emerald-900/20 text-emerald-700 dark:text-emerald-400 font-semibold' : 'border-gray-200 dark:border-gray-600 bg-white dark:bg-gray-900/50 text-gray-500 dark:text-gray-400'">
            <option value="">All Categories</option>
            @foreach(\App\Models\ClinicMedication::CATEGORIES as $k => $v)
            <option value="{{ $k }}">{{ $v }}</option>
            @endforeach
        </select>
        <select x-model="stock"
                class="h-9 text-[11px] border rounded-lg px-2.5 focus:outline-none focus:ring-2 focus:ring-emerald-500 transition-colors"
                :class="stock ? 'border-amber-300 dark:border-amber-600 bg-amber-50 dark:bg-amber-900/20 text-amber-700 dark:text-amber-400 font-semibold' : 'border-gray-200 dark:border-gray-600 bg-white dark:bg-gray-900/50 text-gray-500 dark:text-gray-400'">
            <option value="">All Stock</option>
            <option value="low">Low Stock</option>
            <option value="expired">Expired</option>
        </select>
        <button x-show="hasFilters" x-cloak @click="clear()" class="h-9 flex items-center px-2 text-gray-400 hover:text-red-500 transition-colors" title="Clear">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>
        <span x-show="search || category || stock" x-cloak class="text-[10px] text-gray-300 dark:text-gray-600">
            <span x-text="$refs.stockList?.querySelectorAll('[data-med]').length ?? 0"></span> results
        </span>
    </div>


    {{-- Medication cards / list --}}
    @if($medications->isEmpty())
    <div class="py-16 text-center">
        <div class="w-16 h-16 mx-auto mb-4 rounded-2xl bg-emerald-50 dark:bg-emerald-900/20 flex items-center justify-center">
            <svg class="w-8 h-8 text-emerald-300 dark:text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
        </div>
        <p class="text-sm font-semibold text-gray-500 dark:text-gray-400">No medications in stock</p>
        <p class="text-xs text-gray-400 dark:text-gray-500 mt-1">Click "Add Item" to add your first medication.</p>
    </div>
    @else
    <div class="divide-y divide-gray-50 dark:divide-gray-700/50" x-ref="stockList">
        @foreach($medications as $med)
        @php
            $cc = $catColors[$med->category] ?? $catColors['general'];
            $stockPct = $med->reorder_level > 0 ? min(100, round(($med->quantity_in_stock / max($med->reorder_level * 3, 1)) * 100)) : 100;
            $stockColor = $med->isExpired() ? 'bg-red-500' : ($med->isLowStock() ? 'bg-amber-400' : 'bg-emerald-500');
            $rowBg = $med->isExpired() ? 'bg-red-50/40 dark:bg-red-900/5' : ($med->isLowStock() ? 'bg-amber-50/40 dark:bg-amber-900/5' : '');
        @endphp
        <div class="flex items-center gap-4 px-4 py-3 {{ $rowBg }} hover:bg-gray-50/60 dark:hover:bg-white/[0.02] transition-colors group"
             data-med data-name="{{ strtolower($med->name) }}" data-cat="{{ $med->category }}" data-stock="{{ $med->isLowStock() ? 'low' : '' }}{{ $med->isExpired() ? 'expired' : '' }}"
             x-show="(!search || '{{ strtolower(addslashes($med->name)) }}'.includes(search.toLowerCase())) && (!category || '{{ $med->category }}' === category) && (!stock || (stock === 'low' && {{ $med->isLowStock() ? 'true' : 'false' }}) || (stock === 'expired' && {{ $med->isExpired() ? 'true' : 'false' }}))"
             x-data="{ menuOpen: false }" @open-stock-menu.window="if($event.detail !== '{{ $med->id }}') menuOpen=false">

            {{-- Icon --}}
            <div class="w-10 h-10 rounded-xl {{ $cc[0] }} flex items-center justify-center flex-shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
            </div>

            {{-- Name + meta --}}
            <div class="flex-1 min-w-0">
                <div class="flex items-center gap-2 mb-0.5">
                    <p class="text-sm font-bold text-gray-900 dark:text-white truncate">{{ $med->name }}</p>
                    <span class="text-[9px] font-semibold px-1.5 py-0.5 rounded {{ $cc[0] }}">{{ \App\Models\ClinicMedication::CATEGORIES[$med->category] ?? $med->category }}</span>
                    @if($med->isExpired())
                    <span class="text-[9px] font-bold px-1.5 py-0.5 rounded bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-400 animate-pulse">EXPIRED</span>
                    @elseif($med->isLowStock())
                    <span class="text-[9px] font-bold px-1.5 py-0.5 rounded bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400">LOW</span>
                    @endif
                </div>
                <div class="flex items-center gap-3 text-[10px] text-gray-400">
                    <span>{{ ucfirst($med->unit) }}</span>
                    @if($med->batch_number)<span>&middot; Batch: {{ $med->batch_number }}</span>@endif
                    @if($med->supplier)<span>&middot; {{ $med->supplier }}</span>@endif
                    @if($med->expiry_date)
                    <span class="{{ $med->isExpired() ? 'text-red-500 font-semibold' : ($med->isExpiringSoon() ? 'text-amber-500' : '') }}">&middot; Exp: {{ $med->expiry_date->format('M Y') }}
                        @if($med->isExpiringSoon() && !$med->isExpired()) ({{ $med->expiry_date->diffForHumans() }}) @endif
                    </span>
                    @endif
                </div>
            </div>

            {{-- Stock level visual --}}
            <div class="w-32 flex-shrink-0 hidden md:block">
                <div class="flex items-center justify-between text-[10px] mb-1">
                    <span class="font-bold {{ $med->isLowStock() ? 'text-amber-600' : ($med->quantity_in_stock > 0 ? 'text-emerald-600' : 'text-red-500') }}">{{ $med->quantity_in_stock }}</span>
                    <span class="text-gray-300 dark:text-gray-600">/ {{ $med->reorder_level * 3 }}</span>
                </div>
                <div class="h-1.5 bg-gray-100 dark:bg-gray-700 rounded-full overflow-hidden">
                    <div class="h-full {{ $stockColor }} rounded-full transition-all" style="width:{{ $stockPct }}%"></div>
                </div>
                <p class="text-[9px] text-gray-300 dark:text-gray-600 mt-0.5">Reorder at {{ $med->reorder_level }}</p>
            </div>

            {{-- Quantity (mobile) --}}
            <div class="md:hidden text-center flex-shrink-0">
                <p class="text-lg font-black {{ $med->isLowStock() ? 'text-amber-600' : ($med->quantity_in_stock > 0 ? 'text-emerald-600' : 'text-red-500') }}">{{ $med->quantity_in_stock }}</p>
                <p class="text-[9px] text-gray-400">{{ $med->unit }}</p>
            </div>

            {{-- Unit cost --}}
            @if($med->unit_cost)
            <div class="text-right flex-shrink-0 hidden lg:block">
                <p class="text-xs font-semibold text-gray-600 dark:text-gray-400">{{ school_currency() }} {{ number_format($med->unit_cost, 2) }}</p>
                <p class="text-[9px] text-gray-300 dark:text-gray-600">per {{ $med->unit }}</p>
            </div>
            @endif

            {{-- Actions --}}
            <div class="relative flex-shrink-0">
                <button @click.stop="menuOpen=!menuOpen; if(menuOpen) $dispatch('open-stock-menu', '{{ $med->id }}')"
                        class="w-8 h-8 rounded-lg flex items-center justify-center text-gray-400 hover:text-gray-600 hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors">
                    <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20"><path d="M10 6a2 2 0 110-4 2 2 0 010 4zM10 12a2 2 0 110-4 2 2 0 010 4zM10 18a2 2 0 110-4 2 2 0 010 4z"/></svg>
                </button>
                <div x-show="menuOpen" x-cloak @click.outside="menuOpen=false"
                     x-transition:enter="transition ease-out duration-100" x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
                     class="absolute right-0 top-9 z-50 bg-white dark:bg-gray-800 rounded-xl shadow-xl border border-gray-100 dark:border-gray-700 py-1 w-44">
                    <a href="{{ route('admin.health.stock.history', $med) }}" class="flex items-center gap-2 px-3 py-2 text-xs font-medium text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700">
                        <svg class="w-3.5 h-3.5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        Movement History
                    </a>
                    @can('manage_health')
                    <button @click="menuOpen=false; document.getElementById('adjust-med-id').value={{ $med->id }}; document.getElementById('adjust-med-name').textContent='{{ $med->name }}'; document.getElementById('adjust-modal').classList.remove('hidden')"
                            class="w-full flex items-center gap-2 px-3 py-2 text-xs font-medium text-emerald-600 dark:text-emerald-400 hover:bg-emerald-50 dark:hover:bg-emerald-900/20">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/></svg>
                        Adjust Stock
                    </button>
                    @endcan
                </div>
            </div>
        </div>
        @endforeach
    </div>
    @endif

    @if($medications->hasPages())
    <div class="p-3 border-t border-gray-100 dark:border-gray-700">{{ $medications->links() }}</div>
    @endif
</div>

{{-- Add Medication Modal --}}
<div id="add-stock-modal" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4">
    <div class="fixed inset-0 bg-black/50 backdrop-blur-sm" onclick="this.parentElement.classList.add('hidden')"></div>
    <div class="relative bg-white dark:bg-gray-800 rounded-2xl shadow-2xl max-w-lg w-full z-10 overflow-hidden max-h-[90vh] overflow-y-auto">
        <div class="px-6 py-4 flex items-center justify-between sticky top-0 z-10" style="background:linear-gradient(90deg,#059669,#10b981)">
            <h3 class="text-sm font-bold text-white">Add Medication to Inventory</h3>
            <button onclick="this.closest('#add-stock-modal').classList.add('hidden')" class="text-white/70 hover:text-white"><svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg></button>
        </div>
        <form method="POST" action="{{ route('admin.health.stock.store') }}" class="p-6 space-y-4">
            @csrf
            <div class="grid grid-cols-2 gap-3">
                <div class="col-span-2"><label class="form-label">Medication Name <span class="text-red-500">*</span></label><input type="text" name="name" required class="form-input w-full text-sm" placeholder="e.g. Paracetamol 500mg"></div>
                <div><label class="form-label">Category <span class="text-red-500">*</span></label><select name="category" required class="form-input w-full text-sm">@foreach(\App\Models\ClinicMedication::CATEGORIES as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select></div>
                <div><label class="form-label">Unit <span class="text-red-500">*</span></label><select name="unit" required class="form-input w-full text-sm">@foreach(\App\Models\ClinicMedication::UNITS as $u)<option value="{{ $u }}">{{ ucfirst($u) }}</option>@endforeach</select></div>
                <div><label class="form-label">Initial Quantity <span class="text-red-500">*</span></label><input type="number" name="quantity_in_stock" required min="0" class="form-input w-full text-sm" value="0"></div>
                <div><label class="form-label">Reorder Level</label><input type="number" name="reorder_level" min="0" class="form-input w-full text-sm" value="10"></div>
                <div><label class="form-label">Expiry Date</label><input type="date" name="expiry_date" class="form-input w-full text-sm"></div>
                <div><label class="form-label">Batch Number</label><input type="text" name="batch_number" class="form-input w-full text-sm"></div>
                <div><label class="form-label">Supplier</label><input type="text" name="supplier" class="form-input w-full text-sm"></div>
                <div><label class="form-label">Unit Cost ({{ school_currency() }})</label><input type="number" name="unit_cost" step="0.01" min="0" class="form-input w-full text-sm"></div>
                <div class="col-span-2"><label class="form-label">Notes</label><textarea name="notes" rows="2" class="form-input w-full text-sm" placeholder="Any additional notes..."></textarea></div>
            </div>
            <button type="submit" class="btn-primary w-full">Add to Inventory</button>
        </form>
    </div>
</div>

{{-- Adjust Stock Modal --}}
<div id="adjust-modal" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4">
    <div class="fixed inset-0 bg-black/50 backdrop-blur-sm" onclick="this.parentElement.classList.add('hidden')"></div>
    <div class="relative bg-white dark:bg-gray-800 rounded-2xl shadow-2xl max-w-sm w-full z-10 overflow-hidden">
        <div class="px-6 py-4" style="background:linear-gradient(90deg,#059669,#10b981)">
            <h3 class="text-sm font-bold text-white">Adjust Stock: <span id="adjust-med-name"></span></h3>
        </div>
        <form method="POST" id="adjust-form" class="p-6 space-y-4">
            @csrf @method('PATCH')
            <input type="hidden" id="adjust-med-id" name="medication_id">
            <div>
                <label class="form-label">Movement Type <span class="text-red-500">*</span></label>
                <select name="type" class="form-input w-full text-sm">
                    <option value="in">Stock In (+)</option>
                    <option value="out">Stock Out (-)</option>
                    <option value="adjustment">Adjustment</option>
                    <option value="expired">Mark Expired</option>
                </select>
            </div>
            <div><label class="form-label">Quantity <span class="text-red-500">*</span></label><input type="number" name="quantity" required min="1" class="form-input w-full text-sm"></div>
            <div><label class="form-label">Reason <span class="text-red-500">*</span></label><input type="text" name="reason" required class="form-input w-full text-sm" placeholder="e.g. New delivery, Expired batch..."></div>
            <button type="submit" class="btn-primary w-full">Update Stock</button>
        </form>
    </div>
</div>

</div>

@push('scripts')
<script>
document.getElementById('adjust-form').addEventListener('submit', function(e) {
    const medId = document.getElementById('adjust-med-id').value;
    this.action = '{{ url("admin/health/stock") }}/' + medId + '/adjust';
});
</script>
@endpush
@endsection
