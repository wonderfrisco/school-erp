@extends('layouts.app')
@section('page_title','Inventory Batches')
@section('breadcrumb')
    <a href="{{ route('admin.inventory.index') }}" class="hover:text-primary-600">Inventory</a>
    <span class="mx-2">/</span><span>{{ $item->name }}</span>
@endsection
@section('content')
@php $currency = current_school()?->currency() ?? 'GHS'; @endphp
<div class="space-y-5" x-data="batchesPage()" x-init="init()">

    {{-- Header --}}
    <div class="flex items-center justify-between gap-3 flex-wrap">
        <div>
            <div class="flex items-center gap-2 flex-wrap">
                <h1 class="text-xl sm:text-2xl font-extrabold text-gray-900 dark:text-white">{{ $item->name }}</h1>
                @if(!$item->is_active)
                <span class="text-[11px] font-bold px-2 py-0.5 rounded-full bg-gray-100 text-gray-500 dark:bg-gray-700 dark:text-gray-400">Inactive</span>
                @endif
            </div>
            <p class="text-sm text-gray-500 mt-0.5">
                {{ $item->unit_of_measurement }}
                &bull; SKU: <span class="font-mono font-semibold">{{ $item->sku }}</span>
                &bull; Reorder at {{ $item->reorder_level }}
                @if($totalAdjusted != 0)
                &bull; <span class="{{ $totalAdjusted < 0 ? 'text-red-500' : 'text-emerald-600' }} font-semibold">{{ $totalAdjusted > 0 ? '+' : '' }}{{ $totalAdjusted }} adjusted total</span>
                @endif
            </p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('admin.inventory.batches', ['item' => $item, 'all' => $showAll ? '0' : '1']) }}"
               class="btn-secondary text-sm">{{ $showAll ? 'Active only' : 'Show all' }}</a>
            <a href="{{ route('admin.inventory.index') }}" class="btn-secondary text-sm">Back to Items</a>
        </div>
    </div>

    {{-- Batch table --}}
    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm overflow-hidden">
        <div class="px-5 py-3.5 border-b border-gray-100 dark:border-white/[0.06] bg-gray-50 dark:bg-gray-700/30">
            <h2 class="text-sm font-bold text-gray-900 dark:text-white">
                Stock Batches
                @if(!$showAll)<span class="text-[11px] text-gray-400 font-normal ml-1">(showing active + recent)</span>@endif
            </h2>
        </div>
        <div class="overflow-x-auto">
            <table class="school-table">
                <thead>
                    <tr>
                        <th>Batch No.</th><th>Received</th><th>Supplier</th>
                        <th class="text-right">Unit Cost</th>
                        <th class="text-center">Qty In</th>
                        <th class="text-center">Remaining</th>
                        <th>Expiry</th><th>Notes</th><th>Status</th>
                        @can('manage_inventory')<th class="text-right">Adjust</th>@endcan
                    </tr>
                </thead>
                <tbody>
                    @forelse($batches as $batch)
                    @php
                        $daysLeft = $batch->expiry_date ? today()->diffInDays($batch->expiry_date, false) : null;
                        $expired  = $daysLeft !== null && $daysLeft < 0;
                        $expiring = $daysLeft !== null && $daysLeft >= 0 && $daysLeft <= 30;
                        $utilPct  = $batch->quantity_received > 0 ? round($batch->quantity_remaining / $batch->quantity_received * 100) : 0;
                    @endphp
                    <tr class="{{ $batch->quantity_remaining <= 0 ? 'opacity-50' : '' }} {{ $expired && $batch->quantity_remaining > 0 ? 'bg-red-50/40 dark:bg-red-900/5' : '' }}">
                        <td class="font-mono text-sm font-bold text-gray-800 dark:text-gray-200">{{ $batch->batch_number }}</td>
                        <td>
                            <p class="text-sm text-gray-700 dark:text-gray-300">{{ $batch->received_date?->format('d M Y') }}</p>
                        </td>
                        <td class="text-sm text-gray-500 dark:text-gray-400">
                            <p>{{ $batch->vendor?->name ?? $batch->supplier_name ?? '—' }}</p>
                            @if($batch->supplier_contact)<p class="text-[11px] text-gray-400">{{ $batch->supplier_contact }}</p>@endif
                        </td>
                        <td class="text-right text-sm text-gray-600 dark:text-gray-400">{{ $currency }} {{ number_format($batch->unit_cost, 2) }}</td>
                        <td class="text-center font-semibold text-gray-800 dark:text-gray-200">{{ number_format($batch->quantity_received) }}</td>
                        <td class="text-center">
                            <span class="font-bold {{ $batch->quantity_remaining <= 0 ? 'text-gray-400' : 'text-emerald-600 dark:text-emerald-400' }}">
                                {{ number_format($batch->quantity_remaining) }}
                            </span>
                            <div class="w-10 mx-auto mt-1 h-1 bg-gray-100 dark:bg-gray-700 rounded-full overflow-hidden">
                                <div class="h-full rounded-full {{ $utilPct <= 20 ? 'bg-red-400' : ($utilPct <= 50 ? 'bg-amber-400' : 'bg-emerald-400') }}" style="width:{{ $utilPct }}%"></div>
                            </div>
                        </td>
                        <td class="text-sm">
                            @if($batch->expiry_date)
                                <span class="{{ $expired ? 'text-red-600 font-bold' : ($expiring ? 'text-orange-500 font-medium' : 'text-gray-600 dark:text-gray-400') }}">
                                    {{ $batch->expiry_date->format('d M Y') }}
                                    @if($expired)<span class="block text-[10px]">{{ abs((int)$daysLeft) }}d ago</span>
                                    @elseif($expiring)<span class="block text-[10px]">{{ (int)$daysLeft }}d left</span>@endif
                                </span>
                            @else<span class="text-gray-300 dark:text-gray-600">—</span>@endif
                        </td>
                        <td class="max-w-[140px]">
                            @if($batch->notes)
                            <p class="text-xs text-gray-500 dark:text-gray-400 truncate" title="{{ $batch->notes }}">{{ $batch->notes }}</p>
                            @else<span class="text-gray-300 dark:text-gray-600 text-xs">—</span>@endif
                        </td>
                        <td>
                            @if($batch->quantity_remaining <= 0)<span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-gray-100 text-gray-500 dark:bg-gray-700 dark:text-gray-400">Exhausted</span>
                            @elseif($expired)<span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-400">Expired</span>
                            @elseif($expiring)<span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400">Expiring</span>
                            @else<span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400">Active</span>@endif
                        </td>
                        @can('manage_inventory')
                        <td class="text-right">
                            <button type="button"
                                    @click="openAdjust({{ $batch->id }}, '{{ addslashes($batch->batch_number) }}', {{ $batch->quantity_remaining }})"
                                    class="text-[11px] font-bold px-2.5 py-1.5 rounded-lg bg-gray-50 dark:bg-white/5 text-gray-600 dark:text-gray-300 hover:bg-amber-50 hover:text-amber-700 dark:hover:bg-amber-900/20 dark:hover:text-amber-400 transition-colors">
                                Adjust
                            </button>
                        </td>
                        @endcan
                    </tr>
                    @empty
                    <tr><td colspan="10" class="text-center py-10 text-gray-400">No batches {{ $showAll ? '' : 'with remaining stock ' }}yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($batches->hasPages())
        <div class="px-6 py-4 border-t border-gray-100 dark:border-white/[0.06]">{{ $batches->links() }}</div>
        @endif
    </div>

    {{-- Adjustment history --}}
    @if($adjustments->isNotEmpty())
    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm overflow-hidden">
        <div class="px-5 py-3.5 border-b border-gray-100 dark:border-white/[0.06]">
            <h3 class="text-sm font-bold text-gray-900 dark:text-white">Adjustment Log</h3>
        </div>
        <table class="school-table">
            <thead>
                <tr><th>Date</th><th>Batch</th><th>Type</th><th class="text-center">Delta</th><th>Before → After</th><th>Reason</th><th>By</th></tr>
            </thead>
            <tbody>
                @foreach($adjustments as $adj)
                <tr>
                    <td class="text-xs text-gray-500">{{ $adj->created_at->format('d M Y H:i') }}</td>
                    <td class="font-mono text-xs text-gray-500">{{ $adj->batch?->batch_number }}</td>
                    <td>
                        <span class="text-[10px] font-bold px-2 py-0.5 rounded-full {{ $adj->type === 'write_off' ? 'bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-400' : ($adj->type === 'found' ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400' : 'bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-400') }}">
                            {{ $adj->type_label }}
                        </span>
                    </td>
                    <td class="text-center font-bold {{ $adj->quantity_delta < 0 ? 'text-red-500' : 'text-emerald-600' }}">
                        {{ $adj->quantity_delta > 0 ? '+' : '' }}{{ $adj->quantity_delta }}
                    </td>
                    <td class="text-xs text-gray-500">{{ $adj->quantity_before }} → {{ $adj->quantity_after }}</td>
                    <td class="text-xs text-gray-600 dark:text-gray-400 max-w-[200px] truncate" title="{{ $adj->reason }}">{{ $adj->reason }}</td>
                    <td class="text-xs text-gray-500">{{ $adj->adjustedBy?->name }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @endif

    {{-- Adjust Batch Modal --}}
    <div x-show="adjustOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div class="fixed inset-0 bg-black/50" @click="adjustOpen=false"></div>
        <div class="relative bg-white dark:bg-gray-800 rounded-2xl shadow-2xl max-w-md w-full p-6 z-10 space-y-4">
            <div>
                <h3 class="text-base font-bold text-gray-900 dark:text-white">Stock Adjustment</h3>
                <p class="text-xs text-gray-400 mt-0.5">
                    Batch: <span class="font-mono font-semibold" x-text="batchNo"></span>
                    &bull; Current: <span class="font-bold" x-text="current"></span> units
                </p>
            </div>

            <div>
                <label class="text-xs font-semibold text-gray-600 dark:text-gray-300 block mb-2">Type <span class="text-red-500">*</span></label>
                <div class="grid grid-cols-3 gap-2">
                    <button @click="type='write_off'"
                            :class="type==='write_off' ? 'bg-red-500 text-white border-red-500' : 'bg-white dark:bg-gray-700 text-gray-600 dark:text-gray-300 border-gray-200 dark:border-gray-600'"
                            class="text-[11px] font-bold py-2.5 px-2 rounded-lg border-2 transition-all text-center">
                        Write-Off<br><span class="font-normal opacity-70 text-[10px]">Damage/Loss</span>
                    </button>
                    <button @click="type='correction'"
                            :class="type==='correction' ? 'bg-blue-500 text-white border-blue-500' : 'bg-white dark:bg-gray-700 text-gray-600 dark:text-gray-300 border-gray-200 dark:border-gray-600'"
                            class="text-[11px] font-bold py-2.5 px-2 rounded-lg border-2 transition-all text-center">
                        Correction<br><span class="font-normal opacity-70 text-[10px]">Fix error</span>
                    </button>
                    <button @click="type='found'"
                            :class="type==='found' ? 'bg-emerald-500 text-white border-emerald-500' : 'bg-white dark:bg-gray-700 text-gray-600 dark:text-gray-300 border-gray-200 dark:border-gray-600'"
                            class="text-[11px] font-bold py-2.5 px-2 rounded-lg border-2 transition-all text-center">
                        Found Stock<br><span class="font-normal opacity-70 text-[10px]">Add qty</span>
                    </button>
                </div>
            </div>

            <div>
                <label class="text-xs font-semibold text-gray-600 dark:text-gray-300 block mb-1.5">
                    Quantity Change <span class="text-red-500">*</span>
                    <span class="font-normal text-gray-400">(negative = reduce, positive = add)</span>
                </label>
                <input type="number" x-model.number="delta" class="form-input w-full text-sm"
                       :placeholder="type === 'found' ? '+5' : '-3'">
                <p class="text-[11px] mt-1" :class="(current + (delta || 0)) < 0 ? 'text-red-500 font-bold' : 'text-gray-400'">
                    New quantity: <b x-text="Math.max(0, current + (delta || 0))"></b>
                    <span x-show="(current + (delta || 0)) < 0" class="text-red-500 ml-1">Cannot go below 0</span>
                </p>
            </div>

            <div>
                <label class="text-xs font-semibold text-gray-600 dark:text-gray-300 block mb-1.5">Reason <span class="text-red-500">*</span></label>
                <textarea x-model="reason" rows="2" class="form-input w-full text-sm"
                          placeholder="e.g. 3 units found damaged during inspection on 29 Jun 2026"></textarea>
            </div>

            <div class="flex gap-3 justify-end pt-1">
                <button @click="adjustOpen=false" class="btn-secondary text-sm">Cancel</button>
                <button @click="submit()"
                        :disabled="!type || !delta || !reason.trim() || saving || (current + (delta || 0)) < 0"
                        class="text-sm font-bold px-4 py-2 rounded-xl text-white disabled:opacity-50 transition-colors"
                        :style="`background:${type==='write_off'?'#ef4444':type==='found'?'#059669':'#2563eb'}`">
                    <span x-show="!saving">Apply Adjustment</span>
                    <span x-show="saving">Saving…</span>
                </button>
            </div>
        </div>
    </div>
</div>

<script>
function batchesPage() {
    return {
        adjustOpen: false, batchId: null, batchNo: '', current: 0,
        type: 'write_off', delta: null, reason: '', saving: false,
        init() {},
        openAdjust(id, no, qty) {
            this.batchId = id; this.batchNo = no; this.current = qty;
            this.type = 'write_off'; this.delta = null; this.reason = '';
            this.adjustOpen = true;
        },
        submit() {
            if (!this.type || !this.delta || !this.reason.trim() || (this.current + this.delta) < 0) return;
            this.saving = true;
            fetch(`{{ url('admin/inventory/batches') }}/${this.batchId}/adjust`, {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                body: JSON.stringify({ type: this.type, quantity_delta: this.delta, reason: this.reason, _token: '{{ csrf_token() }}' }),
            })
                .then(async r => ({ ok: r.ok, data: await r.json() }))
                .then(({ ok, data }) => {
                    this.saving = false;
                    window._toast(data.message, ok ? 'success' : 'error');
                    if (ok) { this.adjustOpen = false; window.location.reload(); }
                })
                .catch(() => { this.saving = false; window._toast('Could not adjust.', 'error'); });
        },
    };
}
</script>
@endsection
