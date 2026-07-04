@extends('layouts.app')
@section('page_title', 'Bulk Issue')
@section('breadcrumb')
    <a href="{{ route('admin.inventory.index') }}" class="hover:text-primary-600">Inventory</a>
    <span class="mx-2">/</span><span>Bulk Issue</span>
@endsection

@section('content')
<div class="space-y-5" x-data="invBulkIssuePage()" x-init="init()">

    {{-- Header --}}
    <div class="flex items-center gap-3 sm:gap-4">
        <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-2xl flex items-center justify-center shadow-sm flex-shrink-0" style="background:linear-gradient(135deg, var(--primary), color-mix(in srgb, var(--primary) 70%, white))">
            <svg class="w-5 h-5 sm:w-6 sm:h-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
        </div>
        <div>
            <h1 class="text-xl sm:text-2xl font-extrabold text-gray-900 dark:text-white leading-tight">Bulk Issue</h1>
            <p class="text-xs sm:text-sm text-gray-400 mt-0.5">Issue the same item to an entire class at once</p>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
    <div class="lg:col-span-2 space-y-4">

        {{-- ── Step 1: Item ── --}}
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm" style="overflow:visible">
            <div class="flex items-center gap-3 px-5 py-3.5 border-b border-gray-100 dark:border-white/[0.06]">
                <span class="w-6 h-6 rounded-full flex items-center justify-center text-white text-[11px] font-bold flex-shrink-0" style="background:var(--primary)">1</span>
                <h3 class="text-sm font-bold text-gray-800 dark:text-white">Select Item</h3>
                <span x-show="itemId" class="ml-auto text-[11px] font-semibold px-2 py-0.5 rounded-full bg-emerald-50 dark:bg-emerald-900/20 text-emerald-700 dark:text-emerald-400" x-text="itemSearch"></span>
            </div>
            <div class="p-5">
                <div class="relative" @click.away="itemOpen = false">
                    <div class="relative">
                        <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-3.5 h-3.5 text-gray-400 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        <input type="text" x-ref="itemInput" x-model="itemSearch"
                               @focus="itemOpen = true" @input="itemOpen = true; if (!$event.target.value) clearItem()"
                               placeholder="Search catalogue by name…" class="form-input w-full text-sm" style="padding-left:2.25rem">
                        <button type="button" x-show="itemId" @click="clearItem()" class="absolute right-2.5 top-1/2 -translate-y-1/2 w-5 h-5 rounded-full flex items-center justify-center text-gray-400 hover:text-gray-700 hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors">
                            <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </div>
                    <div x-show="itemOpen && filteredItems.length > 0" x-cloak class="absolute top-full left-0 right-0 z-50 mt-1.5 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl shadow-xl overflow-hidden max-h-64 overflow-y-auto">
                        <template x-for="it in filteredItems" :key="it.id">
                            <button type="button" @click="selectItem(it)" class="w-full flex items-center justify-between gap-3 px-4 py-2.5 text-left transition-colors hover:bg-emerald-50 dark:hover:bg-emerald-900/20 border-b border-gray-100 dark:border-gray-700/40 last:border-0">
                                <div class="min-w-0">
                                    <p class="text-sm font-semibold text-gray-900 dark:text-white truncate" x-text="it.name"></p>
                                    <p class="text-[11px] text-gray-400" x-text="it.unit"></p>
                                </div>
                                <span class="text-[11px] font-bold flex-shrink-0 px-2 py-0.5 rounded-full"
                                      :class="it.stock === 0 ? 'bg-red-50 text-red-500' : it.stock <= 10 ? 'bg-amber-50 text-amber-600' : 'bg-emerald-50 text-emerald-700'"
                                      x-text="it.stock + ' in stock'"></span>
                            </button>
                        </template>
                    </div>
                </div>
                {{-- Stock warning when item has no stock --}}
                <p x-show="itemId && selectedItem && selectedItem.stock === 0" x-cloak
                   class="mt-2.5 text-xs font-semibold text-red-500 flex items-center gap-1.5">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                    This item is out of stock — receive more stock before issuing.
                </p>
            </div>
        </div>

        {{-- ── Step 2: Class & Date ── --}}
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm overflow-hidden">
            <div class="flex items-center gap-3 px-5 py-3.5 border-b border-gray-100 dark:border-white/[0.06]">
                <span class="w-6 h-6 rounded-full flex items-center justify-center text-white text-[11px] font-bold flex-shrink-0" style="background:var(--primary)">2</span>
                <h3 class="text-sm font-bold text-gray-800 dark:text-white">Class, Year & Date</h3>
            </div>
            <div class="p-5 grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="space-y-1.5">
                    <label class="text-xs font-semibold text-gray-600 dark:text-gray-300">Class <span class="text-red-500">*</span></label>
                    <select x-model="classId" @change="onClassChange()" class="form-input w-full text-sm">
                        <option value="">Select class…</option>
                        @foreach($classes as $c)
                        <option value="{{ $c['id'] }}">{{ $c['name'] }} ({{ $c['size'] }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="space-y-1.5">
                    <label class="text-xs font-semibold text-gray-600 dark:text-gray-300">Academic Year</label>
                    <select x-model="academicYearId" @change="loadRoster()" class="form-input w-full text-sm">
                        @foreach($years as $y)<option value="{{ $y->id }}">{{ $y->name }}{{ $y->id === $activeYearId ? ' (current)' : '' }}</option>@endforeach
                    </select>
                </div>
                <div class="space-y-1.5">
                    <label class="text-xs font-semibold text-gray-600 dark:text-gray-300">Issued Date <span class="text-red-500">*</span></label>
                    <input type="date" x-model="issuedDate" class="form-input w-full text-sm">
                </div>
            </div>
        </div>

        {{-- ── Step 3: Qty & Purpose ── --}}
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm overflow-hidden">
            <div class="flex items-center gap-3 px-5 py-3.5 border-b border-gray-100 dark:border-white/[0.06]">
                <span class="w-6 h-6 rounded-full flex items-center justify-center text-white text-[11px] font-bold flex-shrink-0" style="background:var(--primary)">3</span>
                <h3 class="text-sm font-bold text-gray-800 dark:text-white">Quantity & Purpose</h3>
            </div>
            <div class="p-5 grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="space-y-1.5">
                    <label class="text-xs font-semibold text-gray-600 dark:text-gray-300">Quantity Per Student <span class="text-red-500">*</span></label>
                    <input type="number" x-model.number="qtyPerStudent" min="1" class="form-input w-full text-sm">
                    {{-- Inline sufficiency warning --}}
                    <p x-show="itemAvailable !== null && totalNeeded > itemAvailable && totalNeeded > 0" x-cloak
                       class="text-[11px] font-semibold text-red-500">
                        Need <span x-text="totalNeeded"></span> — only <span x-text="itemAvailable"></span> available.
                        Short by <span x-text="totalNeeded - itemAvailable"></span> <span x-text="itemUnit"></span>.
                    </p>
                    <p x-show="itemAvailable !== null && totalNeeded > 0 && totalNeeded <= itemAvailable" x-cloak
                       class="text-[11px] font-semibold text-emerald-600">
                        ✓ Enough stock — <span x-text="itemAvailable - totalNeeded"></span> <span x-text="itemUnit"></span> remaining after issue.
                    </p>
                </div>
                <div class="space-y-1.5">
                    <label class="text-xs font-semibold text-gray-600 dark:text-gray-300">Purpose</label>
                    <input type="text" x-model="purpose" placeholder="e.g. Term 1 exercise book distribution" class="form-input w-full text-sm">
                </div>
            </div>
        </div>

        {{-- ── Step 4: Roster ── --}}
        <div x-show="classId && itemId" x-cloak class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm overflow-hidden">
            <div class="flex items-center justify-between gap-3 px-5 py-3.5 border-b border-gray-100 dark:border-white/[0.06]">
                <div class="flex items-center gap-3">
                    <span class="w-6 h-6 rounded-full flex items-center justify-center text-white text-[11px] font-bold flex-shrink-0" style="background:var(--primary)">4</span>
                    <div>
                        <h3 class="text-sm font-bold text-gray-800 dark:text-white">Class Roster</h3>
                        <p class="text-[11px] text-gray-400 mt-0.5" x-show="!loadingRoster && roster.length > 0">
                            <span class="text-emerald-600 font-semibold" x-text="eligibleCount"></span> eligible ·
                            <span x-show="flaggedCount > 0" class="text-amber-500 font-semibold" x-text="flaggedCount + ' already received'"></span>
                            <span x-show="flaggedCount === 0" class="text-gray-400">no duplicates</span>
                        </p>
                    </div>
                </div>
                <div class="flex items-center gap-3">
                    {{-- Roster search --}}
                    <div x-show="!loadingRoster && roster.length > 0" class="relative">
                        <svg class="absolute left-2.5 top-1/2 -translate-y-1/2 w-3 h-3 text-gray-400 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        <input type="text" x-model="rosterSearch" placeholder="Filter students…"
                               class="form-input text-xs" style="padding-left:1.75rem;width:9rem">
                    </div>
                    <button type="button" x-show="!loadingRoster && roster.length > 0" @click="toggleSelectAll()"
                            class="text-xs font-semibold flex-shrink-0" style="color:var(--primary)">
                        <span x-text="allSelected ? 'Deselect all' : 'Select all'"></span>
                    </button>
                </div>
            </div>

            <div x-show="loadingRoster" class="py-10 flex flex-col items-center gap-2 text-gray-400">
                <svg class="animate-spin w-5 h-5" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/></svg>
                <span class="text-sm">Loading roster…</span>
            </div>
            <div x-show="!loadingRoster && roster.length === 0" class="py-10 text-center text-sm text-gray-400">No active students in this class.</div>

            <div x-show="!loadingRoster && roster.length > 0" class="max-h-72 overflow-y-auto divide-y divide-gray-100 dark:divide-white/[0.06]">
                <template x-for="s in filteredRoster" :key="s.id">
                    <label class="flex items-center gap-3 px-5 py-2.5 cursor-pointer hover:bg-gray-50 dark:hover:bg-gray-700/30 transition-colors">
                        <input type="checkbox" :checked="selectedIds.has(s.id)" @change="toggleSelect(s.id, $event.target.checked)" class="rounded border-gray-300 flex-shrink-0">
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-medium text-gray-900 dark:text-white truncate" x-text="s.name"></p>
                            <p class="text-[11px] text-gray-400 font-mono" x-text="s.index"></p>
                        </div>
                        <span x-show="s.already_received" class="text-[10px] font-semibold px-2 py-0.5 rounded-full bg-amber-50 dark:bg-amber-900/20 text-amber-600 dark:text-amber-400 flex-shrink-0">Already received</span>
                    </label>
                </template>
                <div x-show="filteredRoster.length === 0 && rosterSearch" class="py-6 text-center text-sm text-gray-400">No students match your search.</div>
            </div>

            <div class="px-5 py-4 border-t border-gray-100 dark:border-white/[0.06] flex items-center justify-between gap-4">
                <p class="text-xs text-gray-500 dark:text-gray-400">
                    <span class="font-semibold text-gray-800 dark:text-white" x-text="selectedIds.size"></span> selected ·
                    <span class="font-semibold" x-text="totalNeeded"></span> <span x-text="itemUnit"></span> needed
                </p>
                <button type="button" @click="submitIssue()"
                        :disabled="issuing || selectedIds.size === 0 || (itemAvailable !== null && totalNeeded > itemAvailable)"
                        class="text-sm font-bold px-6 py-2.5 rounded-xl text-white shadow-sm transition-all disabled:opacity-50"
                        style="background:linear-gradient(135deg, var(--primary), color-mix(in srgb, var(--primary) 80%, black))">
                    <span x-show="!issuing">Issue to <span x-text="selectedIds.size"></span> Student<span x-show="selectedIds.size !== 1">s</span></span>
                    <span x-show="issuing" class="flex items-center gap-2">
                        <svg class="animate-spin w-4 h-4" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/></svg>
                        Issuing…
                    </span>
                </button>
            </div>
        </div>

        {{-- Results flash --}}
        <div x-show="result" x-cloak class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm overflow-hidden">
            <div class="h-1 bg-emerald-500"></div>
            <div class="p-5 space-y-4">
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-full bg-emerald-100 dark:bg-emerald-900/30 flex items-center justify-center flex-shrink-0">
                        <svg class="w-5 h-5 text-emerald-600 dark:text-emerald-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                    </div>
                    <div>
                        <p class="text-sm font-bold text-gray-900 dark:text-white"><span x-text="result?.issued"></span> student(s) issued successfully</p>
                        <p class="text-[11px] text-gray-400" x-show="result?.errors?.length"><span x-text="result?.errors?.length"></span> skipped due to stock</p>
                    </div>
                </div>
                <div x-show="result?.errors?.length" class="space-y-1.5 max-h-32 overflow-y-auto">
                    <template x-for="err in (result?.errors ?? [])" :key="err">
                        <div class="text-xs px-3 py-2 rounded-lg bg-red-50 dark:bg-red-900/10 text-red-600 dark:text-red-400" x-text="err"></div>
                    </template>
                </div>
                <button type="button" @click="reset()" class="btn-secondary text-sm w-full justify-center">Issue Another Item</button>
            </div>
        </div>
    </div>

    {{-- ── Sidebar ── --}}
    <div class="space-y-4">

        {{-- Live context panel --}}
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm overflow-hidden">
            <div class="px-5 py-3.5 border-b border-gray-100 dark:border-white/[0.06]">
                <h3 class="text-sm font-bold text-gray-800 dark:text-white">Session Summary</h3>
            </div>
            <div class="p-5 space-y-4 text-sm">
                {{-- No item selected --}}
                <div x-show="!itemId" class="text-xs text-gray-400 text-center py-3">
                    Select an item to see stock context.
                </div>
                {{-- Item context --}}
                <template x-if="itemId && selectedItem">
                    <div class="space-y-3">
                        <div class="flex justify-between items-start">
                            <span class="text-xs text-gray-500">Item</span>
                            <span class="text-xs font-bold text-gray-900 dark:text-white text-right max-w-[60%]" x-text="selectedItem.name"></span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="text-xs text-gray-500">Stock Available</span>
                            <span class="text-xs font-bold" :class="selectedItem.stock === 0 ? 'text-red-500' : selectedItem.stock <= 20 ? 'text-amber-500' : 'text-emerald-600'"
                                  x-text="selectedItem.stock + ' ' + selectedItem.unit"></span>
                        </div>
                        <template x-if="classId && !loadingRoster">
                            <div class="space-y-2 pt-2 border-t border-gray-100 dark:border-white/[0.05]">
                                <div class="flex justify-between">
                                    <span class="text-xs text-gray-500">Class size</span>
                                    <span class="text-xs font-bold text-gray-800 dark:text-gray-200" x-text="roster.length + ' students'"></span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-xs text-gray-500">Eligible (not yet received)</span>
                                    <span class="text-xs font-bold text-emerald-600" x-text="eligibleCount"></span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-xs text-gray-500">Already received</span>
                                    <span class="text-xs font-bold text-amber-500" x-text="flaggedCount"></span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-xs text-gray-500">Qty needed (selected)</span>
                                    <span class="text-xs font-bold" :class="totalNeeded > (selectedItem?.stock ?? 0) ? 'text-red-500' : 'text-gray-800 dark:text-gray-200'" x-text="totalNeeded + ' ' + itemUnit"></span>
                                </div>
                                {{-- Mini progress bar --}}
                                <div class="pt-1">
                                    <div class="flex justify-between text-[10px] text-gray-400 mb-1">
                                        <span>Stock usage</span>
                                        <span x-text="selectedItem.stock > 0 ? Math.min(100, Math.round(totalNeeded / selectedItem.stock * 100)) + '%' : '—'"></span>
                                    </div>
                                    <div class="h-1.5 bg-gray-100 dark:bg-gray-700 rounded-full overflow-hidden">
                                        <div class="h-full rounded-full transition-all"
                                             :style="'width:' + (selectedItem.stock > 0 ? Math.min(100, Math.round(totalNeeded / selectedItem.stock * 100)) : 0) + '%;background:' + (totalNeeded > selectedItem.stock ? '#ef4444' : 'var(--primary)')"></div>
                                    </div>
                                </div>
                            </div>
                        </template>
                    </div>
                </template>
            </div>
        </div>

        {{-- Session history --}}
        <div x-show="history.length > 0" x-cloak class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm overflow-hidden">
            <div class="flex items-center justify-between px-5 py-3.5 border-b border-gray-100 dark:border-white/[0.06]">
                <h3 class="text-sm font-bold text-gray-800 dark:text-white">This Session</h3>
                <span class="text-[11px] font-bold px-2 py-0.5 rounded-full bg-emerald-50 dark:bg-emerald-900/20 text-emerald-700 dark:text-emerald-400" x-text="history.length + ' run' + (history.length !== 1 ? 's' : '')"></span>
            </div>
            <div class="divide-y divide-gray-100 dark:divide-white/[0.05] max-h-56 overflow-y-auto">
                <template x-for="h in history" :key="h.id">
                    <div class="px-5 py-3">
                        <p class="text-xs font-semibold text-gray-800 dark:text-white truncate" x-text="h.item"></p>
                        <p class="text-[11px] text-gray-400 mt-0.5" x-text="h.class + ' · ' + h.count + ' students · ' + h.qty + ' ' + h.unit + ' each'"></p>
                    </div>
                </template>
            </div>
            <div class="px-5 py-3 border-t border-gray-100 dark:border-white/[0.06]">
                <p class="text-xs text-gray-500">Total issued this session:
                    <span class="font-bold text-gray-900 dark:text-white" x-text="history.reduce((s, h) => s + h.count * h.qty, 0)"></span> units
                </p>
            </div>
        </div>

        {{-- How it works (static helper) --}}
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm p-5 space-y-3">
            <h3 class="text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">How It Works</h3>
            <ol class="space-y-2.5 text-xs text-gray-500 dark:text-gray-400">
                <li class="flex gap-2"><span class="flex-shrink-0 w-5 h-5 rounded-full bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300 font-bold flex items-center justify-center text-[10px]">1</span>Pick an item — stock levels shown in the dropdown.</li>
                <li class="flex gap-2"><span class="flex-shrink-0 w-5 h-5 rounded-full bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300 font-bold flex items-center justify-center text-[10px]">2</span>Pick a class and date for the distribution run.</li>
                <li class="flex gap-2"><span class="flex-shrink-0 w-5 h-5 rounded-full bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300 font-bold flex items-center justify-center text-[10px]">3</span>Set quantity per student — stock sufficiency is checked live.</li>
                <li class="flex gap-2"><span class="flex-shrink-0 w-5 h-5 rounded-full bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300 font-bold flex items-center justify-center text-[10px]">4</span>Review the roster, deselect anyone who already received it, then issue.</li>
            </ol>
        </div>
    </div>
    </div>
</div>

<script>
function invBulkIssuePage() {
    const today = new Date().toISOString().slice(0, 10);
    return {
        items: @json($items),
        classes: @json($classes),
        itemId: '', itemSearch: '', itemOpen: false, itemUnit: '', selectedItem: null,
        classId: '',
        academicYearId: '{{ $activeYearId }}',
        qtyPerStudent: 1,
        issuedDate: today,
        purpose: '',
        roster: [], rosterSearch: '', loadingRoster: false, itemAvailable: null,
        selectedIds: new Set(),
        issuing: false,
        result: null,
        history: [],

        init() { window.invBulkIssuePage = this; },

        get filteredItems() {
            const q = this.itemSearch.toLowerCase().trim();
            const list = q ? this.items.filter(i => i.name.toLowerCase().includes(q)) : this.items;
            return list.slice(0, 14);
        },
        get filteredRoster() {
            if (!this.rosterSearch.trim()) return this.roster;
            const q = this.rosterSearch.toLowerCase();
            return this.roster.filter(s => s.name.toLowerCase().includes(q) || s.index.toLowerCase().includes(q));
        },
        get totalNeeded() { return (parseInt(this.qtyPerStudent) || 0) * this.selectedIds.size; },
        get allSelected() { return this.roster.length > 0 && this.roster.every(s => this.selectedIds.has(s.id)); },
        get eligibleCount() { return this.roster.filter(s => !s.already_received).length; },
        get flaggedCount() { return this.roster.filter(s => s.already_received).length; },

        selectItem(it) {
            this.itemId = it.id; this.itemSearch = it.name; this.itemUnit = it.unit; this.selectedItem = it;
            this.itemOpen = false;
            this.loadRoster();
        },
        clearItem() {
            this.itemId = ''; this.itemSearch = ''; this.itemUnit = ''; this.selectedItem = null;
            this.roster = []; this.selectedIds = new Set(); this.itemAvailable = null;
            this.$nextTick(() => this.$refs.itemInput.focus());
        },
        onClassChange() { this.rosterSearch = ''; this.loadRoster(); },
        loadRoster() {
            if (!this.itemId || !this.classId) return;
            this.loadingRoster = true;
            this.roster = []; this.selectedIds = new Set(); this.rosterSearch = '';
            fetch('{{ route('admin.inventory.bulk-issue.preview') }}', {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                body: JSON.stringify({ inventory_item_id: this.itemId, class_id: this.classId, academic_year_id: this.academicYearId, _token: '{{ csrf_token() }}' }),
            })
                .then(r => r.json())
                .then(data => {
                    this.roster = data.students;
                    this.itemAvailable = data.item.available;
                    this.itemUnit = data.item.unit;
                    if (this.selectedItem) { this.selectedItem = { ...this.selectedItem, stock: data.item.available }; }
                    this.selectedIds = new Set(data.students.filter(s => !s.already_received).map(s => s.id));
                    this.loadingRoster = false;
                })
                .catch(() => { this.loadingRoster = false; window._toast('Could not load class roster.', 'error'); });
        },
        toggleSelect(id, checked) { if (checked) this.selectedIds.add(id); else this.selectedIds.delete(id); },
        toggleSelectAll() { this.selectedIds = this.allSelected ? new Set() : new Set(this.roster.map(s => s.id)); },
        submitIssue() {
            if (this.selectedIds.size === 0) return;
            this.issuing = true;
            const className = this.classes.find(c => c.id == this.classId)?.name ?? '';
            fetch('{{ route('admin.inventory.bulk-issue.store') }}', {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                body: JSON.stringify({
                    inventory_item_id: this.itemId,
                    class_id: this.classId,
                    quantity_per_student: this.qtyPerStudent,
                    issued_date: this.issuedDate,
                    purpose: this.purpose,
                    student_ids: Array.from(this.selectedIds),
                    _token: '{{ csrf_token() }}',
                }),
            })
                .then(async r => ({ ok: r.ok, data: await r.json() }))
                .then(({ ok, data }) => {
                    this.issuing = false;
                    if (ok) {
                        this.result = data;
                        if (data.issued > 0) {
                            this.history.unshift({ id: Date.now(), item: this.itemSearch, class: className, count: data.issued, qty: this.qtyPerStudent, unit: this.itemUnit });
                            if (this.selectedItem) this.selectedItem = { ...this.selectedItem, stock: Math.max(0, (this.selectedItem.stock ?? 0) - data.issued * this.qtyPerStudent) };
                        }
                        window._toast(data.message, 'success');
                    } else { window._toast(data.message || Object.values(data.errors ?? {})[0]?.[0] || 'Could not issue items.', 'error'); }
                })
                .catch(() => { this.issuing = false; window._toast('Could not issue items.', 'error'); });
        },
        reset() {
            this.result = null;
            this.itemId = ''; this.itemSearch = ''; this.itemUnit = ''; this.selectedItem = null;
            this.classId = ''; this.purpose = ''; this.rosterSearch = '';
            this.roster = []; this.selectedIds = new Set(); this.itemAvailable = null;
        },
    };
}
</script>
@endsection
