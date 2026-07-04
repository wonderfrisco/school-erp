@extends('layouts.app')
@section('page_title', 'Expiry Report')
@section('breadcrumb')
    <a href="{{ route('admin.inventory.index') }}" class="hover:text-primary-600">Inventory</a>
    <span class="mx-2">/</span><span>Expiry Report</span>
@endsection
@section('content')
@php
$statusConfig = [
    "expired"  => ["label"=>"Expired",  "bg"=>"bg-red-100 dark:bg-red-900/20",      "text"=>"text-red-700 dark:text-red-400",     "dot"=>"bg-red-500"],
    "critical" => ["label"=>"Critical", "bg"=>"bg-red-50 dark:bg-red-900/10",       "text"=>"text-red-600 dark:text-red-400",     "dot"=>"bg-red-400"],
    "warning"  => ["label"=>"Warning",  "bg"=>"bg-amber-50 dark:bg-amber-900/10",   "text"=>"text-amber-700 dark:text-amber-400", "dot"=>"bg-amber-500"],
    "ok"       => ["label"=>"OK",       "bg"=>"bg-emerald-50 dark:bg-emerald-900/10","text"=>"text-emerald-700 dark:text-emerald-400","dot"=>"bg-emerald-400"],
];
$currentParams = array_filter(request()->only(["status","category_id","days"]));
@endphp
<div class="space-y-5" x-data="{ view: `grouped` }">
    {{-- Header --}}
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div class="flex items-center gap-3 sm:gap-4">
            <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-2xl flex items-center justify-center shadow-sm flex-shrink-0 bg-orange-500">
                <svg class="w-5 h-5 sm:w-6 sm:h-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
            <div>
                <h1 class="text-xl sm:text-2xl font-extrabold text-gray-900 dark:text-white leading-tight">Expiry Report</h1>
                <p class="text-xs sm:text-sm text-gray-400 mt-0.5">@if($filterStatus==="all") All batches with expiry dates @else Batches expiring within {{ $filterDays }} days @endif</p>
            </div>
        </div>
        <div class="flex gap-2">
            <a href="{{ route("admin.inventory.expiry", array_merge($currentParams, ["status"=>"all"])) }}" class="btn-secondary text-sm inline-flex items-center gap-1.5">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 10h16M4 14h16M4 18h16"/></svg> Show All
            </a>
            <a href="{{ route("admin.inventory.expiry.export", $currentParams) }}" class="btn-secondary text-sm inline-flex items-center gap-1.5">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg> Export
            </a>
        </div>
    </div>
    {{-- Stats --}}
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
        <a href="{{ route("admin.inventory.expiry", array_merge($currentParams, ["status"=>"expired"])) }}" class="bg-white dark:bg-gray-800 rounded-2xl border {{ $filterStatus==="expired" ? "border-red-400 ring-1 ring-red-300" : "border-red-100 dark:border-red-900/30" }} shadow-sm p-4 hover:shadow-md transition-all">
            <p class="text-2xl font-extrabold text-red-600">{{ $stats["expired"] }}</p><p class="text-xs text-gray-400 mt-0.5">Expired (write off)</p>
        </a>
        <a href="{{ route("admin.inventory.expiry", array_merge($currentParams, ["status"=>"critical"])) }}" class="bg-white dark:bg-gray-800 rounded-2xl border {{ $filterStatus==="critical" ? "border-red-400 ring-1 ring-red-300" : "border-red-100 dark:border-red-900/30" }} shadow-sm p-4 hover:shadow-md transition-all">
            <p class="text-2xl font-extrabold text-red-500">{{ $stats["critical"] }}</p><p class="text-xs text-gray-400 mt-0.5">Critical (7 days)</p>
        </a>
        <a href="{{ route("admin.inventory.expiry", array_merge($currentParams, ["status"=>"warning"])) }}" class="bg-white dark:bg-gray-800 rounded-2xl border {{ $filterStatus==="warning" ? "border-amber-400 ring-1 ring-amber-300" : "border-amber-100 dark:border-amber-900/30" }} shadow-sm p-4 hover:shadow-md transition-all">
            <p class="text-2xl font-extrabold text-amber-500">{{ $stats["warning"] }}</p><p class="text-xs text-gray-400 mt-0.5">Warning (30 days)</p>
        </a>
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm p-4" style="border-left:3px solid #f97316">
            <p class="text-2xl font-extrabold text-gray-900 dark:text-white">{{ $currency }} {{ number_format($stats["total_value"],2) }}</p><p class="text-xs text-gray-400 mt-0.5">Value at Risk</p>
        </div>
    </div>
    {{-- Filters --}}
    <div class="flex flex-wrap gap-3 items-center">
        <form method="GET" action="{{ route("admin.inventory.expiry") }}" class="flex flex-wrap gap-2 items-center">
            @if($filterStatus)<input type="hidden" name="status" value="{{ $filterStatus }}">@endif
            <div class="w-44 flex-shrink-0">
                <select name="category_id" onchange="this.form.submit()" class="form-input w-full text-sm">
                    <option value="">All categories</option>
                    @foreach($categories as $cat)<option value="{{ $cat->id }}" {{ $filterCat==$cat->id ? "selected" : "" }}>{{ $cat->name }}</option>@endforeach
                </select>
            </div>
            <div class="w-40 flex-shrink-0">
                <select name="days" onchange="this.form.submit()" class="form-input w-full text-sm">
                    <option value="7" {{ $filterDays==7 ? "selected" : "" }}>Next 7 days</option>
                    <option value="14" {{ $filterDays==14 ? "selected" : "" }}>Next 14 days</option>
                    <option value="30" {{ $filterDays==30 ? "selected" : "" }}>Next 30 days</option>
                    <option value="60" {{ $filterDays==60 ? "selected" : "" }}>Next 60 days</option>
                    <option value="90" {{ $filterDays==90 ? "selected" : "" }}>Next 90 days</option>
                </select>
            </div>
            @if($filterStatus || $filterCat)<a href="{{ route("admin.inventory.expiry") }}" class="text-xs text-gray-400 hover:text-gray-600">Clear</a>@endif
        </form>
        <div class="ml-auto flex items-center bg-gray-100 dark:bg-gray-700 rounded-lg p-1 gap-1">
            <button @click="view=`grouped`" :class="view===`grouped` ? `bg-white dark:bg-gray-600 shadow text-gray-900 dark:text-white` : `text-gray-500`" class="text-xs font-semibold px-3 py-1.5 rounded-md transition-all">By Item</button>
            <button @click="view=`batches`" :class="view===`batches` ? `bg-white dark:bg-gray-600 shadow text-gray-900 dark:text-white` : `text-gray-500`" class="text-xs font-semibold px-3 py-1.5 rounded-md transition-all">All Batches</button>
        </div>
    </div>
    {{-- Empty --}}
    @if($grouped->isEmpty())
    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm p-12 text-center">
        <svg class="w-12 h-12 text-emerald-300 mx-auto mb-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        <p class="text-sm font-semibold text-gray-500">No batches expiring within {{ $filterDays }} days.</p>
        <a href="{{ route("admin.inventory.expiry", ["status"=>"all"]) }}" class="text-xs hover:underline mt-1 block" style="color:var(--primary)">Show all expiry dates</a>
    </div>
    @else
    {{-- Grouped by item --}}
    <div x-show="view===`grouped`" class="space-y-3">
        @foreach($grouped as $group)
        @php $sc = $statusConfig[$group["worst_status"]]; @endphp
        <div class="bg-white dark:bg-gray-800 rounded-2xl border {{ in_array($group["worst_status"],["expired","critical"]) ? "border-red-200 dark:border-red-900" : "border-gray-100 dark:border-white/[0.06]" }} shadow-sm overflow-hidden">
            <div class="flex flex-wrap items-center justify-between gap-3 px-5 py-3.5 {{ in_array($group["worst_status"],["expired","critical"]) ? "bg-red-50 dark:bg-red-900/10" : "bg-gray-50 dark:bg-gray-700/30" }}">
                <div class="flex items-center gap-3 min-w-0">
                    <span class="w-2.5 h-2.5 rounded-full flex-shrink-0 {{ $sc["dot"] }}"></span>
                    <div><p class="font-bold text-gray-900 dark:text-white text-sm truncate">{{ $group["item"]?->name }}</p><p class="text-[11px] text-gray-400">{{ $group["item"]?->category?->name }} &middot; {{ $group["item"]?->unit_of_measurement }}</p></div>
                </div>
                <div class="flex items-center gap-4 flex-shrink-0">
                    <div class="text-right"><p class="text-sm font-bold text-gray-900 dark:text-white">{{ number_format($group["total_qty"]) }} units</p><p class="text-[11px] text-gray-400">{{ $group["batches"]->count() }} batch{{ $group["batches"]->count()!==1 ? "es" : "" }}</p></div>
                    @if($group["total_value"] > 0)<div class="text-right"><p class="text-sm font-bold text-orange-600">{{ $currency }} {{ number_format($group["total_value"],2) }}</p><p class="text-[11px] text-gray-400">value at risk</p></div>@endif
                    @can("issue_inventory")
                    <a href="{{ route("admin.inventory.index") }}" class="inline-flex items-center gap-1 text-[11px] font-bold px-2.5 py-1.5 rounded-lg text-white shadow-sm" style="background:linear-gradient(135deg, var(--primary), color-mix(in srgb, var(--primary) 80%, black))">
                        <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 20V8m0 0l-4 4m4-4l4 4M4 8V6a2 2 0 012-2h12a2 2 0 012 2v2"/></svg> Issue Stock
                    </a>
                    @endcan
                </div>
            </div>
            <table class="w-full text-sm"><tbody class="divide-y divide-gray-100 dark:divide-white/[0.04]">
                @foreach($group["batches"] as $batch)
                @php $bc = $statusConfig[$batch->status]; @endphp
                <tr class="hover:bg-gray-50/50 dark:hover:bg-gray-700/20">
                    <td class="px-5 py-2.5 font-mono text-xs text-gray-500">{{ $batch->batch_number }}</td>
                    <td class="px-3 py-2.5 text-center font-semibold text-gray-800 dark:text-gray-200">{{ number_format($batch->quantity_remaining) }}</td>
                    <td class="px-3 py-2.5 text-sm {{ in_array($batch->status,["expired","critical"]) ? "font-semibold text-red-600" : ($batch->status==="warning" ? "font-medium text-amber-600" : "text-gray-600 dark:text-gray-400") }}">{{ $batch->expiry_date?->format("d/m/Y") }}</td>
                    <td class="px-3 py-2.5 text-xs">@if($batch->days_left <= 0)<span class="font-bold text-red-600">Expired {{ abs($batch->days_left) }}d ago</span>@else<span class="{{ $batch->days_left<=7 ? "font-bold text-red-600" : ($batch->days_left<=30 ? "font-semibold text-amber-600" : "text-gray-500") }}">{{ $batch->days_left }}d left</span>@endif</td>
                    <td class="px-3 py-2.5"><span class="inline-flex text-[11px] font-bold px-2 py-0.5 rounded-full {{ $bc["bg"] }} {{ $bc["text"] }}">{{ $bc["label"] }}</span></td>
                    <td class="px-5 py-2.5 text-xs text-right {{ $batch->value_at_risk>0 ? "text-orange-600 font-semibold" : "text-gray-300 dark:text-gray-600" }}">{{ $batch->value_at_risk>0 ? $currency." ".number_format($batch->value_at_risk,2) : "" }}</td>
                </tr>
                @endforeach
            </tbody></table>
        </div>
        @endforeach
    </div>
    {{-- All batches --}}
    <div x-show="view===`batches`" x-cloak class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm overflow-hidden">
        <table class="school-table">
            <thead><tr><th>Item</th><th>Category</th><th>Batch</th><th class="text-center">Qty</th><th>Expiry Date</th><th class="text-center">Days Left</th><th>Value at Risk</th><th>Status</th></tr></thead>
            <tbody>
                @foreach($batches as $batch)
                @php $bc = $statusConfig[$batch->status]; @endphp
                <tr class="{{ $batch->status==="expired" ? "bg-red-50/40 dark:bg-red-900/5" : "" }}">
                    <td><p class="font-semibold text-sm text-gray-900 dark:text-white">{{ $batch->item?->name }}</p><p class="text-[11px] text-gray-400">{{ $batch->item?->unit_of_measurement }}</p></td>
                    <td class="text-sm text-gray-500">{{ $batch->item?->category?->name }}</td>
                    <td class="font-mono text-xs text-gray-500">{{ $batch->batch_number }}</td>
                    <td class="text-center font-bold text-gray-900 dark:text-white">{{ number_format($batch->quantity_remaining) }}</td>
                    <td class="text-sm {{ in_array($batch->status,["expired","critical"]) ? "font-semibold text-red-600" : ($batch->status==="warning" ? "font-medium text-amber-600" : "text-gray-600 dark:text-gray-400") }}">{{ $batch->expiry_date?->format("d/m/Y") }}</td>
                    <td class="text-center">@if($batch->days_left<=0)<span class="text-[11px] font-bold text-red-600">{{ abs($batch->days_left) }}d ago</span>@else<span class="text-[11px] font-bold {{ $batch->days_left<=7 ? "text-red-600" : ($batch->days_left<=30 ? "text-amber-600" : "text-gray-500") }}">{{ $batch->days_left }}d</span>@endif</td>
                    <td class="text-sm {{ $batch->value_at_risk>0 ? "font-semibold text-orange-600" : "text-gray-300 dark:text-gray-600" }}">{{ $batch->value_at_risk>0 ? $currency." ".number_format($batch->value_at_risk,2) : "&#8212;" }}</td>
                    <td><span class="inline-flex text-[11px] font-bold px-2 py-0.5 rounded-full {{ $bc["bg"] }} {{ $bc["text"] }}">{{ $bc["label"] }}</span></td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @endif
</div>
@endsection