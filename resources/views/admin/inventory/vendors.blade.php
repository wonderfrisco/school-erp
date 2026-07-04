@extends('layouts.app')
@section('page_title', 'Inventory Vendors')
@section('breadcrumb')
    <a href="{{ route('admin.inventory.index') }}" class="hover:text-primary-600">Inventory</a>
    <span class="mx-2">/</span><span>Vendors</span>
@endsection

@section('content')
<div class="space-y-5" x-data="invVendorsPage()" x-init="init()">

    {{-- Header --}}
    <div class="flex items-center justify-between gap-4 flex-wrap">
        <div class="flex items-center gap-3 sm:gap-4">
            <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-2xl flex items-center justify-center shadow-sm flex-shrink-0" style="background:linear-gradient(135deg, var(--primary), color-mix(in srgb, var(--primary) 70%, white))">
                {{-- Storefront icon --}}
                <svg class="w-5 h-5 sm:w-6 sm:h-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 6l1.5-3h15L21 6M3 6h18M3 6v14a1 1 0 001 1h5v-5h6v5h5a1 1 0 001-1V6"/>
                </svg>
            </div>
            <div>
                <h1 class="text-xl sm:text-2xl font-extrabold text-gray-900 dark:text-white leading-tight">Vendors</h1>
                <p class="text-xs sm:text-sm text-gray-400 mt-0.5">{{ $stats['active'] }} active · {{ $stats['inactive'] }} inactive supplier{{ $stats['total'] !== 1 ? 's' : '' }}</p>
            </div>
        </div>
        <button type="button" @click="openAdd()" class="inline-flex items-center gap-1.5 text-sm font-bold px-4 py-2 rounded-xl text-white shadow-sm" style="background:linear-gradient(135deg, var(--primary), color-mix(in srgb, var(--primary) 80%, black))">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
            Add Vendor
        </button>
    </div>

    {{-- Stat cards --}}
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm p-4">
            <p class="text-2xl font-extrabold text-gray-900 dark:text-white">{{ $stats['total'] }}</p>
            <p class="text-xs text-gray-400 mt-0.5">Total Vendors</p>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-emerald-100 dark:border-emerald-900/30 shadow-sm p-4">
            <p class="text-2xl font-extrabold text-emerald-600">{{ $stats['active'] }}</p>
            <p class="text-xs text-gray-400 mt-0.5">Active</p>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm p-4">
            <p class="text-2xl font-extrabold text-gray-400">{{ $stats['inactive'] }}</p>
            <p class="text-xs text-gray-400 mt-0.5">Inactive</p>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm p-4" style="border-left:3px solid var(--primary)">
            <p class="text-2xl font-extrabold text-gray-900 dark:text-white">{{ $currency }} {{ number_format($stats['total_spend'], 2) }}</p>
            <p class="text-xs text-gray-400 mt-0.5">Total Spend</p>
        </div>
    </div>

    {{-- Search + filter --}}
    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm p-4">
        <div class="flex flex-wrap gap-3 items-center">
            <div class="relative flex-1 min-w-48">
                <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-3.5 h-3.5 text-gray-400 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                <input type="text" x-model="search" @input.debounce.300ms="filterVendors()" placeholder="Search by name…"
                       class="form-input w-full text-sm" style="padding-left:2.25rem">
            </div>
            <div class="flex items-center bg-gray-100 dark:bg-gray-700 rounded-lg p-1 gap-1 flex-shrink-0">
                <button @click="statusFilter='all'; filterVendors()"
                        :class="statusFilter==='all' ? 'bg-white dark:bg-gray-600 shadow text-gray-900 dark:text-white' : 'text-gray-500'"
                        class="text-xs font-semibold px-3 py-1.5 rounded-md transition-all">All</button>
                <button @click="statusFilter='active'; filterVendors()"
                        :class="statusFilter==='active' ? 'bg-white dark:bg-gray-600 shadow text-emerald-700 dark:text-emerald-400' : 'text-gray-500'"
                        class="text-xs font-semibold px-3 py-1.5 rounded-md transition-all">Active</button>
                <button @click="statusFilter='inactive'; filterVendors()"
                        :class="statusFilter==='inactive' ? 'bg-white dark:bg-gray-600 shadow text-gray-700 dark:text-gray-300' : 'text-gray-500'"
                        class="text-xs font-semibold px-3 py-1.5 rounded-md transition-all">Inactive</button>
            </div>
        </div>
    </div>

    {{-- Table --}}
    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="school-table">
                <thead>
                    <tr>
                        <th>Vendor</th>
                        <th>Contact</th>
                        <th>Email</th>
                        <th class="text-center">Items</th>
                        <th class="text-center">Batches</th>
                        <th>Last Delivery</th>
                        <th class="text-right">Total Spend</th>
                        <th>Status</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($vendors as $v)
                    @php
                        $editPayload = $v->only(['id','name','contact_person','phone','email','address','notes','is_active']);
                        $lastDelivery = $v->batches_max_received_date ? \Carbon\Carbon::parse($v->batches_max_received_date) : null;
                    @endphp
                    <tr x-show="vendorVisible({{ Illuminate\Support\Js::from(['name' => $v->name, 'active' => $v->is_active]) }})">
                        <td>
                            <p class="font-bold text-sm text-gray-900 dark:text-white">{{ $v->name }}</p>
                            @if($v->address)
                            <p class="text-[11px] text-gray-400 mt-0.5 truncate max-w-[180px]" title="{{ $v->address }}">
                                <svg class="inline w-3 h-3 mr-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                {{ $v->address }}
                            </p>
                            @endif
                        </td>
                        <td class="text-sm">
                            @if($v->contact_person)
                            <p class="text-gray-800 dark:text-gray-200 font-medium">{{ $v->contact_person }}</p>
                            @endif
                            @if($v->phone)
                            <a href="tel:{{ $v->phone }}" class="text-[11px] text-primary-600 dark:text-primary-400 hover:underline flex items-center gap-1 mt-0.5">
                                <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                                {{ $v->phone }}
                            </a>
                            @endif
                        </td>
                        <td>
                            @if($v->email)
                            <a href="mailto:{{ $v->email }}" class="text-[11px] text-primary-600 dark:text-primary-400 hover:underline flex items-center gap-1">
                                <svg class="w-3 h-3 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                                {{ $v->email }}
                            </a>
                            @else
                            <span class="text-gray-300 dark:text-gray-600 text-xs">—</span>
                            @endif
                        </td>
                        <td class="text-center">
                            <span class="text-sm font-bold text-gray-800 dark:text-gray-200">{{ $v->items_count }}</span>
                            <p class="text-[10px] text-gray-400">item{{ $v->items_count !== 1 ? 's' : '' }}</p>
                        </td>
                        <td class="text-center">
                            <a href="{{ route('admin.inventory.purchases', ['vendor_id' => $v->id]) }}"
                               class="text-sm font-bold hover:underline" style="color:var(--primary)">{{ $v->batches_count }}</a>
                            <p class="text-[10px] text-gray-400">batch{{ $v->batches_count !== 1 ? 'es' : '' }}</p>
                        </td>
                        <td class="text-sm">
                            @if($lastDelivery)
                            <p class="text-gray-800 dark:text-gray-200 font-medium">{{ $lastDelivery->format('d M Y') }}</p>
                            <p class="text-[11px] text-gray-400">{{ $lastDelivery->diffForHumans() }}</p>
                            @else
                            <span class="text-gray-300 dark:text-gray-600 text-xs">No deliveries</span>
                            @endif
                        </td>
                        <td class="text-right">
                            <span class="font-bold text-sm" style="color:var(--primary)">
                                {{ $currency }} {{ number_format($v->batches_sum_total_cost ?? 0, 2) }}
                            </span>
                        </td>
                        <td>
                            <button type="button"
                                    onclick="window.invVendorsPage.toggleStatus({{ $v->id }}, {{ $v->is_active ? 'true' : 'false' }})"
                                    title="{{ $v->is_active ? 'Click to deactivate' : 'Click to activate' }}"
                                    class="inline-flex items-center gap-1 text-[11px] font-bold px-2 py-1 rounded-full transition-colors {{ $v->is_active ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400 hover:bg-emerald-200' : 'bg-gray-100 text-gray-500 dark:bg-gray-700 dark:text-gray-400 hover:bg-gray-200' }}">
                                <span class="w-1.5 h-1.5 rounded-full {{ $v->is_active ? 'bg-emerald-500' : 'bg-gray-400' }}"></span>
                                {{ $v->is_active ? 'Active' : 'Inactive' }}
                            </button>
                        </td>
                        <td class="text-right">
                            <div class="flex items-center justify-end gap-1.5">
                                <button type="button" onclick="window.invVendorsPage.openEdit({{ Illuminate\Support\Js::from($editPayload) }})"
                                        title="Edit" class="w-7 h-7 rounded-lg flex items-center justify-center text-gray-400 hover:text-blue-600 hover:bg-blue-50 dark:hover:bg-blue-900/20 transition-colors">
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                </button>
                                <button type="button" onclick="window.invVendorsPage.deleteVendor({{ $v->id }})"
                                        title="Delete" class="w-7 h-7 rounded-lg flex items-center justify-center text-gray-400 hover:text-red-600 hover:bg-red-50 dark:hover:bg-red-900/20 transition-colors">
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                </button>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="9" class="text-center py-12">
                        <svg class="w-10 h-10 text-gray-200 dark:text-gray-700 mx-auto mb-2" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                        <p class="text-sm text-gray-400">No vendors yet — add your first supplier.</p>
                    </td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Add/Edit drawer --}}
    <div class="fixed inset-0 bg-black/50 backdrop-blur-sm z-50" x-show="open" x-cloak x-transition.opacity @click="open=false"></div>
    <div class="fixed inset-y-0 right-0 w-[90%] sm:w-[26rem] max-w-md bg-white dark:bg-gray-800 shadow-2xl flex flex-col z-50 rounded-l-2xl overflow-hidden"
         x-show="open" x-cloak
         x-transition:enter="transition ease-out duration-300" x-transition:enter-start="translate-x-full" x-transition:enter-end="translate-x-0"
         x-transition:leave="transition ease-in duration-200" x-transition:leave-start="translate-x-0" x-transition:leave-end="translate-x-full">
        <div class="h-1 flex-shrink-0" style="background:linear-gradient(to right, var(--primary), color-mix(in srgb, var(--primary) 60%, white))"></div>
        <div class="flex items-start gap-3 p-5 border-b border-gray-100 dark:border-white/[0.06] flex-shrink-0">
            <h3 class="text-sm font-bold text-gray-900 dark:text-white flex-1" x-text="editingId ? 'Edit Vendor' : 'Add Vendor'"></h3>
            <button @click="open=false" class="w-7 h-7 rounded-lg flex items-center justify-center text-gray-400 hover:text-gray-600 hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors flex-shrink-0">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
        <div class="flex-1 overflow-y-auto p-5 space-y-4">
            <div class="space-y-1.5">
                <label class="text-xs font-semibold text-gray-600 dark:text-gray-300">Vendor Name <span class="text-red-500">*</span></label>
                <input type="text" x-model="form.name" class="form-input w-full text-sm" placeholder="e.g. Wondatek Supplies">
            </div>
            <div class="space-y-1.5">
                <label class="text-xs font-semibold text-gray-600 dark:text-gray-300">Contact Person</label>
                <input type="text" x-model="form.contact_person" class="form-input w-full text-sm" placeholder="Full name">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div class="space-y-1.5">
                    <label class="text-xs font-semibold text-gray-600 dark:text-gray-300">Phone</label>
                    <input type="tel" x-model="form.phone" class="form-input w-full text-sm" placeholder="0XX XXX XXXX">
                </div>
                <div class="space-y-1.5">
                    <label class="text-xs font-semibold text-gray-600 dark:text-gray-300">Email</label>
                    <input type="email" x-model="form.email" class="form-input w-full text-sm" placeholder="vendor@example.com">
                </div>
            </div>
            <div class="space-y-1.5">
                <label class="text-xs font-semibold text-gray-600 dark:text-gray-300">Address</label>
                <input type="text" x-model="form.address" class="form-input w-full text-sm" placeholder="Street, city…">
            </div>
            <div class="space-y-1.5">
                <label class="text-xs font-semibold text-gray-600 dark:text-gray-300">Notes</label>
                <textarea x-model="form.notes" rows="2" class="form-input w-full text-sm" placeholder="Payment terms, lead time, etc."></textarea>
            </div>
            <div x-show="editingId" class="flex items-center gap-2 pt-1">
                <input type="checkbox" x-model="form.is_active" id="vendorActive" class="rounded border-gray-300">
                <label for="vendorActive" class="text-xs font-semibold text-gray-600 dark:text-gray-300 cursor-pointer">Active vendor</label>
            </div>
        </div>
        <div class="flex gap-3 justify-end p-4 border-t border-gray-100 dark:border-white/[0.06] flex-shrink-0">
            <button type="button" @click="open=false" class="btn-secondary text-sm">Cancel</button>
            <button type="button" @click="submit()" :disabled="saving" class="btn-primary text-sm disabled:opacity-60">
                <span x-show="!saving" x-text="editingId ? 'Save Changes' : 'Add Vendor'"></span>
                <span x-show="saving">Saving…</span>
            </button>
        </div>
    </div>
</div>

<script>
function invVendorsPage() {
    return {
        open: false,
        saving: false,
        editingId: null,
        search: '',
        statusFilter: 'all',
        form: { name: '', contact_person: '', phone: '', email: '', address: '', notes: '', is_active: true },

        init() { window.invVendorsPage = this; },

        vendorVisible(v) {
            const matchSearch = !this.search || v.name.toLowerCase().includes(this.search.toLowerCase());
            const matchStatus = this.statusFilter === 'all'
                || (this.statusFilter === 'active' && v.active)
                || (this.statusFilter === 'inactive' && !v.active);
            return matchSearch && matchStatus;
        },
        filterVendors() { /* reactivity triggers x-show re-eval */ },

        openAdd() {
            this.editingId = null;
            this.form = { name: '', contact_person: '', phone: '', email: '', address: '', notes: '', is_active: true };
            this.open = true;
        },
        openEdit(v) {
            this.editingId = v.id;
            this.form = { ...v };
            this.open = true;
        },
        submit() {
            if (!this.form.name.trim()) { window._toast('Vendor name is required.', 'error'); return; }
            this.saving = true;
            const url = this.editingId
                ? `{{ url('admin/inventory/vendors') }}/${this.editingId}`
                : '{{ route('admin.inventory.vendors.store') }}';
            fetch(url, {
                method: this.editingId ? 'PUT' : 'POST',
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
        toggleStatus(id, currentlyActive) {
            fetch(`{{ url('admin/inventory/vendors') }}/${id}/toggle`, {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `_token={{ csrf_token() }}`,
            })
                .then(async r => ({ ok: r.ok, data: await r.json() }))
                .then(({ ok, data }) => {
                    window._toast(data.message, ok ? 'success' : 'error');
                    if (ok) window.location.reload();
                })
                .catch(() => window._toast('Could not toggle status.', 'error'));
        },
        deleteVendor(id) {
            window._showModal({
                title: 'Remove Vendor',
                text: 'Remove this vendor? Vendors with received batches on record cannot be removed.',
                confirmText: 'Yes, Remove',
                danger: true,
            }).then(ok => {
                if (!ok) return;
                fetch(`{{ url('admin/inventory/vendors') }}/${id}`, {
                    method: 'DELETE',
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: `_token={{ csrf_token() }}`,
                })
                    .then(async r => ({ ok: r.ok, data: await r.json() }))
                    .then(({ ok, data }) => {
                        window._toast(data.message, ok ? 'success' : 'error');
                        if (ok) window.location.reload();
                    })
                    .catch(() => window._toast('Could not remove vendor.', 'error'));
            });
        },
    };
}
</script>
@endsection
