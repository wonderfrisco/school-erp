@extends('layouts.app')
@section('page_title', 'Issuance Approvals')
@section('breadcrumb')
    <a href="{{ route('admin.inventory.index') }}" class="hover:text-primary-600">Inventory</a>
    <span class="mx-2">/</span><span>Approvals</span>
@endsection

@section('content')
@php
$typeBadge = [
    'student'    => 'bg-blue-50 dark:bg-blue-900/20 text-blue-700 dark:text-blue-400',
    'staff'      => 'bg-purple-50 dark:bg-purple-900/20 text-purple-700 dark:text-purple-400',
    'department' => 'bg-teal-50 dark:bg-teal-900/20 text-teal-700 dark:text-teal-400',
];
@endphp
<div class="space-y-5" x-data="invApprovalsPage()" x-init="init()">

    {{-- Header --}}
    <div class="flex items-center justify-between gap-4 flex-wrap">
        <div class="flex items-center gap-3 sm:gap-4">
            <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-2xl flex items-center justify-center shadow-sm flex-shrink-0" style="background:linear-gradient(135deg, var(--primary), color-mix(in srgb, var(--primary) 70%, white))">
                <svg class="w-5 h-5 sm:w-6 sm:h-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
            <div>
                <h1 class="text-xl sm:text-2xl font-extrabold text-gray-900 dark:text-white leading-tight">Issuance Approvals</h1>
                <p class="text-xs sm:text-sm text-gray-400 mt-0.5">High-value issuances awaiting sign-off before stock is deducted</p>
            </div>
        </div>
        @if(count($pending) > 1)
        <button type="button" @click="approveAll()"
                class="inline-flex items-center gap-1.5 text-sm font-bold px-4 py-2 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white shadow-sm transition-colors">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
            Approve All ({{ count($pending) }})
        </button>
        @endif
    </div>

    {{-- Stats --}}
    @if($stats['count'] > 0)
    <div class="grid grid-cols-3 gap-3">
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-amber-100 dark:border-amber-900/30 shadow-sm p-4">
            <p class="text-2xl font-extrabold text-amber-500">{{ $stats['count'] }}</p>
            <p class="text-xs text-gray-400 mt-0.5">Awaiting Approval</p>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm p-4" style="border-left:3px solid #f97316">
            <p class="text-2xl font-extrabold text-gray-900 dark:text-white">{{ $currency }} {{ number_format($stats['total_value'], 2) }}</p>
            <p class="text-xs text-gray-400 mt-0.5">Total Estimated Value</p>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-2xl border {{ $stats['oldest_days'] >= 2 ? 'border-red-100 dark:border-red-900/30' : 'border-gray-100 dark:border-white/[0.06]' }} shadow-sm p-4">
            <p class="text-2xl font-extrabold {{ $stats['oldest_days'] >= 2 ? 'text-red-500' : 'text-gray-900 dark:text-white' }}">{{ $stats['oldest_days'] }}d</p>
            <p class="text-xs text-gray-400 mt-0.5">Oldest Request Age</p>
        </div>
    </div>
    @endif

    {{-- Pending table --}}
    @if($pending->isEmpty())
    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm p-12 text-center">
        <svg class="w-12 h-12 text-emerald-300 mx-auto mb-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        <p class="text-sm font-semibold text-gray-500">Nothing pending approval right now.</p>
        <p class="text-xs text-gray-400 mt-1">All issuances are within the auto-approval threshold.</p>
    </div>
    @else
    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm overflow-hidden">
        <div class="flex items-center justify-between px-5 py-3.5 border-b border-gray-100 dark:border-white/[0.06] bg-amber-50 dark:bg-amber-900/10">
            <p class="text-sm font-bold text-amber-700 dark:text-amber-400">
                {{ $stats['count'] }} issuance{{ $stats['count'] !== 1 ? 's' : '' }} pending &mdash; {{ $currency }} {{ number_format($stats['total_value'], 2) }} total
            </p>
            <label class="flex items-center gap-2 text-xs text-gray-500 cursor-pointer select-none">
                <input type="checkbox" @change="toggleSelectAll($event.target.checked)" class="rounded border-gray-300">
                Select all
            </label>
        </div>
        <div class="overflow-x-auto">
            <table class="school-table">
                <thead>
                    <tr>
                        <th class="w-8"></th>
                        <th>Item</th>
                        <th class="text-center">Qty</th>
                        <th class="text-right">Est. Value</th>
                        <th>Recipient</th>
                        <th>Purpose</th>
                        <th>Requested By</th>
                        <th>Date</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($pending as $p)
                    <tr :class="selected.has({{ $p->id }}) ? 'bg-amber-50/50 dark:bg-amber-900/5' : ''">
                        <td>
                            <input type="checkbox" :checked="selected.has({{ $p->id }})"
                                   @change="toggleSelect({{ $p->id }}, $event.target.checked)"
                                   class="rounded border-gray-300">
                        </td>
                        <td>
                            <p class="font-semibold text-sm text-gray-900 dark:text-white">{{ $p->item?->name ?? '—' }}</p>
                            <p class="text-[11px] text-gray-400">{{ $p->item?->unit_of_measurement }}</p>
                        </td>
                        <td class="text-center font-bold text-gray-900 dark:text-white">{{ number_format($p->quantity_issued) }}</td>
                        <td class="text-right">
                            <span class="font-bold text-amber-600 dark:text-amber-400">{{ $currency }} {{ number_format($p->estimated_value, 2) }}</span>
                        </td>
                        <td>
                            <p class="text-sm font-medium text-gray-800 dark:text-gray-200">{{ $p->recipient_name }}</p>
                            <span class="inline-flex text-[10px] font-bold px-1.5 py-0.5 rounded-full mt-0.5 {{ $typeBadge[$p->recipient_type] ?? 'bg-gray-50 text-gray-500' }}">
                                {{ ucfirst($p->recipient_type) }}
                            </span>
                        </td>
                        <td class="max-w-[160px]">
                            @if($p->purpose)
                            <p class="text-xs text-gray-500 dark:text-gray-400 truncate" title="{{ $p->purpose }}">{{ $p->purpose }}</p>
                            @else
                            <span class="text-gray-300 dark:text-gray-600 text-xs">—</span>
                            @endif
                        </td>
                        <td class="text-sm text-gray-600 dark:text-gray-400">{{ $p->issuedBy?->name ?? '—' }}</td>
                        <td>
                            <p class="text-xs font-medium text-gray-700 dark:text-gray-300">{{ $p->issued_date->format('d M Y') }}</p>
                            <p class="text-[11px] text-gray-400">{{ $p->created_at->diffForHumans() }}</p>
                        </td>
                        <td class="text-right">
                            <div class="flex items-center justify-end gap-1.5">
                                <button type="button" onclick="window.invApprovalsPage.approve({{ $p->id }})"
                                        class="inline-flex items-center gap-1 text-[11px] font-bold px-2.5 py-1.5 rounded-lg bg-emerald-50 dark:bg-emerald-900/20 text-emerald-700 dark:text-emerald-400 hover:bg-emerald-100 transition-colors">
                                    <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                    Approve
                                </button>
                                <button type="button" onclick="window.invApprovalsPage.openReject({{ $p->id }}, {{ Illuminate\Support\Js::from($p->item?->name ?? '') }})"
                                        class="inline-flex items-center gap-1 text-[11px] font-bold px-2.5 py-1.5 rounded-lg bg-red-50 dark:bg-red-900/20 text-red-600 dark:text-red-400 hover:bg-red-100 transition-colors">
                                    <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                                    Reject
                                </button>
                            </div>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div x-show="selected.size > 0" x-cloak
             class="px-5 py-3 border-t border-gray-100 dark:border-white/[0.06] bg-amber-50/50 dark:bg-amber-900/5 flex items-center gap-3">
            <span class="text-xs font-semibold text-amber-700 dark:text-amber-400" x-text="selected.size + ' selected'"></span>
            <button @click="approveSelected()"
                    class="text-xs font-bold px-3 py-1.5 rounded-lg bg-emerald-500 hover:bg-emerald-600 text-white transition-colors">
                Approve Selected
            </button>
        </div>
    </div>
    @endif

    {{-- Rejection reason modal --}}
    <div x-show="rejectOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div class="fixed inset-0 bg-black/50" @click="rejectOpen=false"></div>
        <div class="relative bg-white dark:bg-gray-800 rounded-2xl shadow-2xl max-w-md w-full p-6 z-10">
            <h3 class="text-base font-bold text-gray-900 dark:text-white mb-1">Reject Issuance</h3>
            <p class="text-xs text-gray-400 mb-4">Rejecting: <span class="font-semibold text-gray-700 dark:text-gray-300" x-text="rejectItemName"></span></p>
            <label class="text-xs font-semibold text-gray-600 dark:text-gray-300 block mb-1.5">Reason <span class="text-red-500">*</span></label>
            <textarea x-model="rejectReason" x-ref="rejectTextarea" rows="3"
                      placeholder="Explain why this issuance is being rejected…"
                      class="form-input w-full text-sm mb-4"></textarea>
            <div class="flex gap-3 justify-end">
                <button @click="rejectOpen=false" class="btn-secondary text-sm">Cancel</button>
                <button @click="confirmReject()" :disabled="!rejectReason.trim()"
                        class="text-sm font-bold px-4 py-2 rounded-xl bg-red-500 hover:bg-red-600 text-white disabled:opacity-50 transition-colors">
                    Confirm Rejection
                </button>
            </div>
        </div>
    </div>

    {{-- Recent history --}}
    @if($recent->isNotEmpty())
    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm overflow-hidden">
        <div class="px-5 py-3.5 border-b border-gray-100 dark:border-white/[0.06]">
            <h3 class="text-sm font-bold text-gray-900 dark:text-white">Recently Processed</h3>
        </div>
        <div class="divide-y divide-gray-100 dark:divide-white/[0.05]">
            @foreach($recent as $r)
            <div class="flex items-center gap-4 px-5 py-3">
                <div class="flex-1 min-w-0">
                    <p class="text-sm font-semibold text-gray-800 dark:text-gray-200 truncate">{{ $r->item?->name }}</p>
                    <p class="text-[11px] text-gray-400">
                        {{ $r->recipient_name }} &middot; {{ number_format($r->quantity_issued) }} {{ $r->item?->unit_of_measurement }}
                        &middot; {{ $currency }} {{ number_format($r->estimated_value, 2) }}
                    </p>
                    @if($r->status === 'rejected' && $r->rejection_notes)
                    <p class="text-[11px] text-red-400 mt-0.5 italic truncate" title="{{ $r->rejection_notes }}">
                        Reason: {{ $r->rejection_notes }}
                    </p>
                    @endif
                </div>
                <div class="text-right flex-shrink-0">
                    <span class="inline-flex text-[11px] font-bold px-2 py-0.5 rounded-full {{ $r->status === 'approved' ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400' : 'bg-red-100 text-red-600 dark:bg-red-900/30 dark:text-red-400' }}">
                        {{ ucfirst($r->status) }}
                    </span>
                    <p class="text-[10px] text-gray-400 mt-0.5">
                        by {{ $r->status === 'approved' ? ($r->approvedBy?->name ?? '—') : ($r->rejectedBy?->name ?? '—') }}
                    </p>
                    <p class="text-[10px] text-gray-300 dark:text-gray-600">{{ $r->updated_at->diffForHumans() }}</p>
                </div>
            </div>
            @endforeach
        </div>
    </div>
    @endif
</div>

<script>
function invApprovalsPage() {
    return {
        selected: new Set(),
        rejectOpen: false,
        rejectId: null,
        rejectItemName: '',
        rejectReason: '',

        init() { window.invApprovalsPage = this; },

        toggleSelect(id, checked) { if (checked) this.selected.add(id); else this.selected.delete(id); },
        toggleSelectAll(checked) {
            const ids = @json($pending->pluck('id')->values());
            this.selected = checked ? new Set(ids) : new Set();
        },

        approve(id) {
            fetch(`{{ url('admin/inventory/issuances') }}/${id}/approve`, {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `_token={{ csrf_token() }}`,
            })
                .then(async r => ({ ok: r.ok, data: await r.json() }))
                .then(({ ok, data }) => { window._toast(data.message, ok ? 'success' : 'error'); if (ok) window.location.reload(); })
                .catch(() => window._toast('Could not approve.', 'error'));
        },

        approveSelected() {
            if (!this.selected.size) return;
            window._showModal({
                title: 'Approve ' + this.selected.size + ' issuance(s)',
                text: 'Stock will be deducted for all selected issuances.',
                confirmText: 'Yes, Approve',
            }).then(ok => {
                if (!ok) return;
                fetch('{{ route('admin.inventory.issuances.bulk-approve') }}', {
                    method: 'POST',
                    headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    body: JSON.stringify({ ids: Array.from(this.selected), _token: '{{ csrf_token() }}' }),
                })
                    .then(async r => ({ ok: r.ok, data: await r.json() }))
                    .then(({ ok, data }) => { window._toast(data.message, ok ? 'success' : 'error'); if (ok) window.location.reload(); })
                    .catch(() => window._toast('Could not approve.', 'error'));
            });
        },

        approveAll() {
            const ids = @json($pending->pluck('id')->values());
            window._showModal({
                title: 'Approve All {{ count($pending) }} Issuance(s)',
                text: 'Stock will be deducted for all pending issuances immediately.',
                confirmText: 'Yes, Approve All',
            }).then(ok => {
                if (!ok) return;
                fetch('{{ route('admin.inventory.issuances.bulk-approve') }}', {
                    method: 'POST',
                    headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    body: JSON.stringify({ ids, _token: '{{ csrf_token() }}' }),
                })
                    .then(async r => ({ ok: r.ok, data: await r.json() }))
                    .then(({ ok, data }) => { window._toast(data.message, ok ? 'success' : 'error'); if (ok) window.location.reload(); })
                    .catch(() => window._toast('Could not approve.', 'error'));
            });
        },

        openReject(id, itemName) {
            this.rejectId = id;
            this.rejectItemName = itemName;
            this.rejectReason = '';
            this.rejectOpen = true;
            this.$nextTick(() => this.$refs.rejectTextarea?.focus());
        },

        confirmReject() {
            if (!this.rejectReason.trim()) return;
            this.rejectOpen = false;
            fetch(`{{ url('admin/inventory/issuances') }}/${this.rejectId}/reject`, {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'Content-Type': 'application/x-www-form-urlencoded' },
                body: new URLSearchParams({ _token: '{{ csrf_token() }}', reason: this.rejectReason }).toString(),
            })
                .then(async r => ({ ok: r.ok, data: await r.json() }))
                .then(({ ok, data }) => { window._toast(data.message, ok ? 'success' : 'error'); if (ok) window.location.reload(); })
                .catch(() => window._toast('Could not reject.', 'error'));
        },
    };
}
</script>
@endsection
