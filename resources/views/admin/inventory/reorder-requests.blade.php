@extends('layouts.app')
@section('page_title', 'Reorder Requests')
@section('breadcrumb')
    <a href="{{ route('admin.inventory.index') }}" class="hover:text-primary-600">Inventory</a>
    <span class="mx-2">/</span><span>Reorder Requests</span>
@endsection

@section('content')
@php
$statusConfig = [
    "pending"  => ["label"=>"Pending",  "bg"=>"bg-amber-100 dark:bg-amber-900/30",   "text"=>"text-amber-700 dark:text-amber-400"],
    "approved" => ["label"=>"Approved", "bg"=>"bg-blue-100 dark:bg-blue-900/30",     "text"=>"text-blue-700 dark:text-blue-400"],
    "received" => ["label"=>"Received", "bg"=>"bg-emerald-100 dark:bg-emerald-900/30","text"=>"text-emerald-700 dark:text-emerald-400"],
    "rejected" => ["label"=>"Rejected", "bg"=>"bg-gray-100 dark:bg-gray-700",        "text"=>"text-gray-500 dark:text-gray-400"],
];
$currentStatus = request("status","");
@endphp
<div class="space-y-5" x-data="invReorderPage()" x-init="init()">

    {{-- Header --}}
    <div class="flex items-center justify-between gap-4 flex-wrap">
        <div class="flex items-center gap-3 sm:gap-4">
            <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-2xl flex items-center justify-center shadow-sm flex-shrink-0" style="background:linear-gradient(135deg, var(--primary), color-mix(in srgb, var(--primary) 70%, white))">
                <svg class="w-5 h-5 sm:w-6 sm:h-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
            </div>
            <div>
                <h1 class="text-xl sm:text-2xl font-extrabold text-gray-900 dark:text-white leading-tight">Reorder Requests</h1>
                <p class="text-xs sm:text-sm text-gray-400 mt-0.5">Close the loop from "low stock" to "ordered"</p>
            </div>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('admin.inventory.reorder-requests.export', request()->only('status')) }}" class="btn-secondary text-sm inline-flex items-center gap-1.5">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                Export
            </a>
            @can("manage_inventory")
            <button type="button" @click="openAdd()" class="inline-flex items-center gap-1.5 text-sm font-bold px-4 py-2 rounded-xl text-white shadow-sm" style="background:linear-gradient(135deg, var(--primary), color-mix(in srgb, var(--primary) 80%, black))">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                New Request
            </button>
            @endcan
        </div>
    </div>

    {{-- Stats --}}
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
        <a href="{{ route('admin.inventory.reorder-requests', ['status'=>'pending']) }}" class="bg-white dark:bg-gray-800 rounded-2xl border {{ $currentStatus==='pending' ? 'border-amber-400 ring-1 ring-amber-300' : 'border-amber-100 dark:border-amber-900/30' }} shadow-sm p-4 hover:shadow-md transition-all">
            <p class="text-2xl font-extrabold text-amber-500">{{ $stats['pending'] }}</p>
            <p class="text-xs text-gray-400 mt-0.5">Pending Action</p>
        </a>
        <a href="{{ route('admin.inventory.reorder-requests', ['status'=>'approved']) }}" class="bg-white dark:bg-gray-800 rounded-2xl border {{ $currentStatus==='approved' ? 'border-blue-400 ring-1 ring-blue-300' : 'border-blue-100 dark:border-blue-900/30' }} shadow-sm p-4 hover:shadow-md transition-all">
            <p class="text-2xl font-extrabold text-blue-600">{{ $stats['approved'] }}</p>
            <p class="text-xs text-gray-400 mt-0.5">Approved (awaiting stock)</p>
        </a>
        <a href="{{ route('admin.inventory.reorder-requests', ['status'=>'received']) }}" class="bg-white dark:bg-gray-800 rounded-2xl border {{ $currentStatus==='received' ? 'border-emerald-400 ring-1 ring-emerald-300' : 'border-emerald-100 dark:border-emerald-900/30' }} shadow-sm p-4 hover:shadow-md transition-all">
            <p class="text-2xl font-extrabold text-emerald-600">{{ $stats['received'] }}</p>
            <p class="text-xs text-gray-400 mt-0.5">Received</p>
        </a>
        <a href="{{ route('admin.inventory.reorder-requests', ['status'=>'rejected']) }}" class="bg-white dark:bg-gray-800 rounded-2xl border {{ $currentStatus==='rejected' ? 'border-red-400 ring-1 ring-red-300' : 'border-gray-100 dark:border-white/[0.06]' }} shadow-sm p-4 hover:shadow-md transition-all">
            <p class="text-2xl font-extrabold text-red-500">{{ $stats['rejected'] }}</p>
            <p class="text-xs text-gray-400 mt-0.5">Rejected</p>
        </a>
    </div>

    {{-- Smart Suggestions --}}
    @if($suggestions->isNotEmpty())
    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-amber-100 dark:border-amber-900/30 shadow-sm p-5">
        <div class="flex items-center justify-between mb-3">
            <h3 class="text-sm font-bold text-gray-900 dark:text-white">Smart Suggestions</h3>
            <span class="text-[11px] text-gray-400">{{ $suggestions->count() }} low-stock item(s) without an open request</span>
        </div>
        <div class="space-y-2">
            @foreach($suggestions as $s)
            @php
                $urgencyClass = $s['urgency'] === 'critical' ? 'bg-red-50 dark:bg-red-900/10 border border-red-100 dark:border-red-900' : 'bg-amber-50 dark:bg-amber-900/10';
            @endphp
            <div class="flex items-center justify-between gap-3 px-3 py-2.5 rounded-xl {{ $urgencyClass }}">
                <div class="flex-1 min-w-0">
                    <div class="flex items-center gap-2">
                        <p class="text-sm font-semibold text-gray-900 dark:text-white">{{ $s['item']->name }}</p>
                        @if($s['urgency'] === 'critical')
                        <span class="text-[10px] font-bold px-1.5 py-0.5 rounded bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-400">CRITICAL</span>
                        @endif
                    </div>
                    <p class="text-[11px] text-gray-400 mt-0.5">
                        {{ $s['item']->stock_remaining }} {{ $s['item']->unit_of_measurement }} left · reorder at {{ $s['item']->reorder_level }}
                        @if($s['days_left'] !== null)
                         · <span class="{{ $s['days_left'] <= 3 ? 'text-red-500 font-bold' : 'text-amber-500' }}">~{{ $s['days_left'] }}d left</span>
                        @elseif($s['daily_rate'] > 0)
                         · <span class="text-red-500 font-bold">out of stock</span>
                        @endif
                    </p>
                </div>
                @can("manage_inventory")
                <button type="button" onclick="window.invReorderPage.openAdd({{ $s['item']->id }}, @js($s['item']->name), {{ $s['suggested_quantity'] }})"
                        class="text-[11px] font-bold px-3 py-1.5 rounded-lg {{ $s['urgency'] === 'critical' ? 'bg-red-500 hover:bg-red-600' : 'bg-amber-500 hover:bg-amber-600' }} text-white transition-colors flex-shrink-0">
                    Request {{ $s['suggested_quantity'] }} {{ $s['item']->unit_of_measurement }}
                </button>
                @endcan
            </div>
            @endforeach
        </div>
    </div>
    @endif

    {{-- Search + filter --}}
    <div class="flex flex-wrap gap-3 items-center">
        <form method="GET" action="{{ route('admin.inventory.reorder-requests') }}" class="flex gap-2 flex-1 min-w-48">
            @if($currentStatus)<input type="hidden" name="status" value="{{ $currentStatus }}">@endif
            <div class="relative flex-1">
                <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-3.5 h-3.5 text-gray-400 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                <input type="text" name="q" value="{{ request('q') }}" onchange="this.form.submit()" placeholder="Search by item name…" class="form-input w-full text-sm" style="padding-left:2.25rem">
            </div>
        </form>
        <div class="flex items-center bg-gray-100 dark:bg-gray-700 rounded-lg p-1 gap-1 flex-shrink-0">
            <a href="{{ route('admin.inventory.reorder-requests', array_filter(['q'=>request('q')])) }}"
               class="text-xs font-semibold px-3 py-1.5 rounded-md transition-all {{ !$currentStatus ? 'bg-white dark:bg-gray-600 shadow text-gray-900 dark:text-white' : 'text-gray-500' }}">All</a>
            @foreach(['pending'=>'Pending','approved'=>'Approved','received'=>'Received','rejected'=>'Rejected'] as $key=>$label)
            <a href="{{ route('admin.inventory.reorder-requests', array_filter(['status'=>$key,'q'=>request('q')])) }}"
               class="text-xs font-semibold px-3 py-1.5 rounded-md transition-all {{ $currentStatus===$key ? 'bg-white dark:bg-gray-600 shadow text-gray-900 dark:text-white' : 'text-gray-500' }}">{{ $label }}</a>
            @endforeach
        </div>
        @if($currentStatus || request('q'))
        <a href="{{ route('admin.inventory.reorder-requests') }}" class="text-xs text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 flex-shrink-0">Clear</a>
        @endif
    </div>

    {{-- Table --}}
    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="school-table">
                <thead>
                    <tr>
                        <th>Item</th>
                        <th class="text-center">Qty</th>
                        <th>Vendor</th>
                        <th>Requested By</th>
                        <th>Date</th>
                        <th>Status</th>
                        <th>Notes</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($requests as $r)
                    @php $sc = $statusConfig[$r->status] ?? $statusConfig['rejected']; @endphp
                    <tr>
                        <td>
                            <p class="font-semibold text-sm text-gray-900 dark:text-white">{{ $r->item?->name ?? '—' }}</p>
                            <p class="text-[11px] text-gray-400">{{ $r->item?->unit_of_measurement }}</p>
                        </td>
                        <td class="text-center font-bold text-gray-900 dark:text-white">{{ number_format($r->requested_quantity) }}</td>
                        <td class="text-sm text-gray-600 dark:text-gray-400">{{ $r->vendor?->name ?? '—' }}</td>
                        <td class="text-sm text-gray-600 dark:text-gray-400">{{ $r->requestedBy?->name ?? '—' }}</td>
                        <td>
                            <p class="text-xs text-gray-700 dark:text-gray-300 font-medium">{{ $r->created_at->format('d M Y') }}</p>
                            <p class="text-[11px] text-gray-400">{{ $r->created_at->diffForHumans() }}</p>
                        </td>
                        <td>
                            <span class="inline-flex items-center text-[11px] font-bold px-2 py-0.5 rounded-full {{ $sc['bg'] }} {{ $sc['text'] }}">
                                {{ $sc['label'] }}
                            </span>
                            @if($r->status === 'approved' && $r->approvedBy)
                            <p class="text-[10px] text-gray-400 mt-0.5">by {{ $r->approvedBy->name }}</p>
                            @endif
                        </td>
                        <td class="max-w-[180px]">
                            @if($r->notes)
                            <p class="text-xs text-gray-500 dark:text-gray-400 truncate" title="{{ $r->notes }}">{{ $r->notes }}</p>
                            @else
                            <span class="text-gray-300 dark:text-gray-600 text-xs">—</span>
                            @endif
                        </td>
                        <td class="text-right">
                            @if($r->status === 'pending')
                            @can("manage_inventory")
                            <div class="flex items-center justify-end gap-2">
                                <button type="button" onclick="window.invReorderPage.approve({{ $r->id }})"
                                        class="inline-flex items-center gap-1 text-[11px] font-bold px-2.5 py-1.5 rounded-lg bg-emerald-50 dark:bg-emerald-900/20 text-emerald-700 dark:text-emerald-400 hover:bg-emerald-100 transition-colors">
                                    <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                    Approve
                                </button>
                                <button type="button" onclick="window.invReorderPage.reject({{ $r->id }})"
                                        class="inline-flex items-center gap-1 text-[11px] font-bold px-2.5 py-1.5 rounded-lg bg-red-50 dark:bg-red-900/20 text-red-600 dark:text-red-400 hover:bg-red-100 transition-colors">
                                    <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                                    Reject
                                </button>
                            </div>
                            @endcan
                            @elseif($r->status === 'approved')
                            @can("receive_inventory")
                            <a href="{{ route('admin.inventory.batches', $r->item) }}"
                               class="inline-flex items-center gap-1 text-[11px] font-bold px-2.5 py-1.5 rounded-lg bg-blue-50 dark:bg-blue-900/20 text-blue-600 dark:text-blue-400 hover:bg-blue-100 transition-colors">
                                <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v12m0 0l-4-4m4 4l4-4M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2"/></svg>
                                Receive Stock
                            </a>
                            @endcan
                            @else
                            <span class="text-[11px] text-gray-300 dark:text-gray-600">—</span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="8" class="text-center py-12">
                        <svg class="w-10 h-10 text-gray-200 dark:text-gray-700 mx-auto mb-2" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                        <p class="text-sm text-gray-400">No reorder requests{{ $currentStatus ? ' with status "' . $currentStatus . '"' : '' }} yet.</p>
                    </td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($requests->hasPages())
        <div class="px-4 sm:px-6 py-4 border-t border-gray-100 dark:border-white/[0.06]">{{ $requests->links() }}</div>
        @endif
    </div>

    {{-- Add drawer --}}
    <div class="fixed inset-0 bg-black/50 backdrop-blur-sm z-50" x-show="open" x-cloak x-transition.opacity @click="open=false"></div>
    <div class="fixed inset-y-0 right-0 w-[90%] sm:w-[26rem] max-w-md bg-white dark:bg-gray-800 shadow-2xl flex flex-col z-50 rounded-l-2xl overflow-hidden"
         x-show="open" x-cloak
         x-transition:enter="transition ease-out duration-300" x-transition:enter-start="translate-x-full" x-transition:enter-end="translate-x-0"
         x-transition:leave="transition ease-in duration-200" x-transition:leave-start="translate-x-0" x-transition:leave-end="translate-x-full">
        <div class="h-1 flex-shrink-0" style="background:linear-gradient(to right, var(--primary), color-mix(in srgb, var(--primary) 60%, white))"></div>
        <div class="flex items-start gap-3 p-5 border-b border-gray-100 dark:border-white/[0.06] flex-shrink-0">
            <h3 class="text-sm font-bold text-gray-900 dark:text-white flex-1">New Reorder Request</h3>
            <button @click="open=false" class="w-7 h-7 rounded-lg flex items-center justify-center text-gray-400 hover:text-gray-600 hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors flex-shrink-0">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
        <div class="flex-1 overflow-y-auto p-5 space-y-4">
            <div class="space-y-1.5">
                <label class="text-xs font-semibold text-gray-600 dark:text-gray-300">Item <span class="text-red-500">*</span></label>
                <div class="relative" @click.away="itemOpen = false">
                    <div class="relative">
                        <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-3.5 h-3.5 text-gray-400 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        <input type="text" x-ref="itemInput" x-model="form.item_name"
                               @focus="itemOpen = true" @input="itemOpen = true; if (!$event.target.value) clearItem()"
                               placeholder="Search items by name…" class="form-input w-full text-sm" style="padding-left:2.25rem">
                        <button type="button" x-show="form.inventory_item_id" @click="clearItem()" class="absolute right-2.5 top-1/2 -translate-y-1/2 w-5 h-5 rounded-full flex items-center justify-center text-gray-400 hover:text-gray-700 hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors">
                            <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </div>
                    <div x-show="itemOpen && filteredItems.length > 0" x-cloak class="absolute top-full left-0 right-0 z-30 mt-1.5 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl shadow-xl overflow-hidden max-h-56 overflow-y-auto">
                        <template x-for="it in filteredItems" :key="it.id">
                            <button type="button" @click="selectItem(it)" class="w-full flex items-center justify-between gap-3 px-4 py-2.5 text-left transition-colors hover:bg-emerald-50 dark:hover:bg-emerald-900/20 border-b border-gray-100 dark:border-gray-700/40 last:border-0">
                                <span class="text-sm font-semibold text-gray-900 dark:text-white truncate" x-text="it.name"></span>
                                <span class="text-[11px] text-gray-400 flex-shrink-0" x-text="it.unit"></span>
                            </button>
                        </template>
                    </div>
                </div>
            </div>
            <div class="space-y-1.5">
                <label class="text-xs font-semibold text-gray-600 dark:text-gray-300">Quantity <span class="text-red-500">*</span></label>
                <div class="flex items-center gap-2">
                    <input type="number" x-model.number="form.requested_quantity" min="1" class="form-input flex-1 text-sm">
                    <span x-show="form.item_unit" x-text="form.item_unit" class="text-xs text-gray-400 flex-shrink-0"></span>
                </div>
            </div>
            <div class="space-y-1.5">
                <label class="text-xs font-semibold text-gray-600 dark:text-gray-300">Preferred Vendor</label>
                <select x-model="form.inventory_vendor_id" class="form-input w-full text-sm">
                    <option value="">Not specified</option>
                    @foreach($vendors as $v)<option value="{{ $v->id }}">{{ $v->name }}</option>@endforeach
                </select>
            </div>
            <div class="space-y-1.5">
                <label class="text-xs font-semibold text-gray-600 dark:text-gray-300">Notes</label>
                <textarea x-model="form.notes" rows="3" class="form-input w-full text-sm" placeholder="Urgency, supplier terms, expected delivery…"></textarea>
            </div>
        </div>
        <div class="flex gap-3 justify-end p-4 border-t border-gray-100 dark:border-white/[0.06] flex-shrink-0">
            <button type="button" @click="open=false" class="btn-secondary text-sm">Cancel</button>
            <button type="button" @click="submit()" :disabled="saving" class="btn-primary text-sm disabled:opacity-60">
                <span x-show="!saving">Create Request</span>
                <span x-show="saving">Saving…</span>
            </button>
        </div>
    </div>
</div>

<script>
function invReorderPage() {
    return {
        open: false,
        saving: false,
        itemOpen: false,
        items: @json($items),
        form: { inventory_item_id: '', item_name: '', item_unit: '', requested_quantity: '', inventory_vendor_id: '', notes: '' },
        init() { window.invReorderPage = this; },
        get filteredItems() {
            const q = (this.form.item_name || '').toLowerCase().trim();
            const list = q ? this.items.filter(i => i.name.toLowerCase().includes(q)) : this.items;
            return list.slice(0, 12);
        },
        selectItem(it) {
            this.form.inventory_item_id = it.id;
            this.form.item_name = it.name;
            this.form.item_unit = it.unit;
            this.itemOpen = false;
        },
        clearItem() {
            this.form.inventory_item_id = '';
            this.form.item_name = '';
            this.form.item_unit = '';
            this.$nextTick(() => this.$refs.itemInput.focus());
        },
        openAdd(itemId = '', itemName = '', qty = '') {
            const it = this.items.find(i => i.id == itemId);
            this.form = { inventory_item_id: itemId, item_name: itemName, item_unit: it?.unit ?? '', requested_quantity: qty, inventory_vendor_id: '', notes: '' };
            this.open = true;
        },
        submit() {
            if (!this.form.inventory_item_id || !this.form.requested_quantity) {
                window._toast('Item and quantity are required.', 'error'); return;
            }
            this.saving = true;
            fetch('{{ route('admin.inventory.reorder-requests.store') }}', {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                body: JSON.stringify({ inventory_item_id: this.form.inventory_item_id, requested_quantity: this.form.requested_quantity, inventory_vendor_id: this.form.inventory_vendor_id, notes: this.form.notes, _token: '{{ csrf_token() }}' }),
            })
                .then(async r => ({ ok: r.ok, data: await r.json() }))
                .then(({ ok, data }) => {
                    this.saving = false;
                    if (ok) { window._toast(data.message, 'success'); window.location.reload(); }
                    else { window._toast(data.message || Object.values(data.errors ?? {})[0]?.[0] || 'Could not save.', 'error'); }
                })
                .catch(() => { this.saving = false; window._toast('Could not save.', 'error'); });
        },
        approve(id) {
            fetch(`{{ url('admin/inventory/reorder-requests') }}/${id}/approve`, {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `_token={{ csrf_token() }}`,
            })
                .then(async r => ({ ok: r.ok, data: await r.json() }))
                .then(({ ok, data }) => { window._toast(data.message, ok ? 'success' : 'error'); if (ok) window.location.reload(); })
                .catch(() => window._toast('Could not approve.', 'error'));
        },
        reject(id) {
            window._showModal({ title: 'Reject Request', text: 'Reject this reorder request?', confirmText: 'Yes, Reject', danger: true }).then(ok => {
                if (!ok) return;
                fetch(`{{ url('admin/inventory/reorder-requests') }}/${id}/reject`, {
                    method: 'POST',
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: `_token={{ csrf_token() }}`,
                })
                    .then(async r => ({ ok: r.ok, data: await r.json() }))
                    .then(({ ok, data }) => { window._toast(data.message, ok ? 'success' : 'error'); if (ok) window.location.reload(); })
                    .catch(() => window._toast('Could not reject.', 'error'));
            });
        },
    };
}
</script>
@endsection