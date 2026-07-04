@extends('layouts.app')
@section('page_title', 'Return Book')
@section('breadcrumb')
    <a href="{{ route('admin.library.index') }}" class="hover:text-primary-600">Library</a>
    <span class="mx-2">/</span><span>Return Book</span>
@endsection

@php
    $overdueNowJs = $overdueNow->map(fn($ob) => [
        'title' => $ob->book?->title ?? '—',
        'borrower' => $ob->student?->full_name ?? $ob->staff?->full_name ?? '—',
        'days' => $ob->due_date->diffInDays(today(), true),
    ])->values();
@endphp
@section('content')
<div class="space-y-5" x-data="returnBookPage()" x-init="init()">

    <div class="flex items-center justify-between gap-4 flex-wrap">
        <div class="flex items-center gap-3 sm:gap-4">
            <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-2xl flex items-center justify-center shadow-sm flex-shrink-0" style="background:linear-gradient(135deg, var(--primary), color-mix(in srgb, var(--primary) 70%, black))">
                <svg class="w-5 h-5 sm:w-6 sm:h-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
            <div>
                <h1 class="text-xl sm:text-2xl font-extrabold text-gray-900 dark:text-white leading-tight">Return Book</h1>
                <p class="text-xs sm:text-sm text-gray-400 mt-0.5">{{ $active->total() }} book(s) currently borrowed</p>
            </div>
        </div>
        <a href="{{ route('admin.library.return.export') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold px-3.5 py-2 rounded-xl bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 text-gray-600 dark:text-gray-300 hover:border-gray-300 transition-colors shadow-sm">
            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
            Export Today's Returns
        </a>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
    <div class="lg:col-span-2 space-y-5">

        {{-- Barcode scan --}}
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm overflow-hidden">
            <div class="h-1" style="background:var(--primary)"></div>
            <div class="p-5">
                <div class="flex items-center gap-2 mb-3">
                    <div class="w-7 h-7 rounded-lg flex items-center justify-center flex-shrink-0" style="background:color-mix(in srgb, var(--primary) 10%, white)">
                        <svg class="w-3.5 h-3.5" style="color:var(--primary)" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 7V5a1 1 0 011-1h2M4 7v10m0-10h16M4 17v2a1 1 0 001 1h2m13-3v3a1 1 0 01-1 1h-2M20 7V5a1 1 0 00-1-1h-2M9 5v14m6-14v14"/></svg>
                    </div>
                    <label class="text-[11px] font-bold text-gray-500 dark:text-gray-400 uppercase tracking-widest">Scan or Type Barcode</label>
                </div>
                <div class="relative">
                    <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 7V5a1 1 0 011-1h2M4 7v10m0-10h16M4 17v2a1 1 0 001 1h2m13-3v3a1 1 0 01-1 1h-2M20 7V5a1 1 0 00-1-1h-2M9 5v14m6-14v14"/></svg>
                    <input type="text" x-ref="barcodeInput" x-model="barcodeValue" @keydown.enter.prevent="lookupBarcode()"
                           placeholder="Focus here and scan, or type the book barcode and press Enter…" autofocus
                           class="form-input w-full text-sm" style="padding-left:2.5rem">
                </div>
                <div x-show="barcodeLookup.checking" x-cloak class="text-[11px] text-gray-400 mt-2 flex items-center gap-1.5">
                    <svg class="w-3 h-3 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path></svg>
                    Looking up…
                </div>
                <div x-show="barcodeLookup.notFound" x-cloak class="flex items-center gap-2 text-[11px] font-semibold text-red-500 mt-2 bg-red-50 dark:bg-red-900/20 rounded-lg px-3 py-2">
                    <svg class="w-3.5 h-3.5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86l-8.18 14a1 1 0 00.86 1.5h16.38a1 1 0 00.86-1.5l-8.18-14a1 1 0 00-1.74 0z"/></svg>
                    No active borrowing found for that barcode.
                </div>
                <div x-show="barcodeLookup.result" x-cloak class="mt-3 flex items-center gap-3 bg-emerald-50 dark:bg-emerald-900/20 rounded-xl px-4 py-3 ring-1 ring-emerald-100 dark:ring-emerald-800/40">
                    <div class="w-8 h-8 rounded-lg bg-white dark:bg-gray-800 flex items-center justify-center flex-shrink-0 shadow-sm">
                        <svg class="w-4 h-4 text-emerald-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253"/></svg>
                    </div>
                    <div class="flex-1 min-w-0" x-show="barcodeLookup.result">
                        <p class="text-sm font-semibold text-gray-900 dark:text-white" x-text="barcodeLookup.result?.book_title"></p>
                        <p class="text-[11px] text-gray-500 dark:text-gray-400" x-text="barcodeLookup.result?.borrower + ' · Due ' + barcodeLookup.result?.due_date + (barcodeLookup.result?.is_overdue ? ' (Overdue, fine ' + barcodeLookup.result?.fine_preview + ')' : '')"></p>
                    </div>
                    <button type="button" @click="returnOne(barcodeLookup.result.id)" class="text-xs font-bold px-4 py-2 rounded-lg bg-emerald-500 text-white hover:bg-emerald-600 transition-colors flex-shrink-0 shadow-sm">Confirm Return</button>
                </div>
            </div>
        </div>

        {{-- Search --}}
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm p-4">
            <div class="relative">
                <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-3.5 h-3.5 text-gray-400 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                <input type="text" x-model="search" @input.debounce.350ms="applyFilters()"
                       placeholder="Search by book title, barcode, or borrower name…" class="form-input w-full text-sm" style="padding-left:2.25rem">
            </div>
        </div>

        {{-- Bulk action bar --}}
        <div x-show="selectedIds.size > 0" x-cloak class="flex flex-wrap items-center gap-3 bg-emerald-50 dark:bg-emerald-900/20 border border-emerald-100 dark:border-emerald-800/40 rounded-2xl px-4 py-3">
            <span class="text-sm font-bold text-emerald-700 dark:text-emerald-300" x-text="selectedIds.size + ' selected'"></span>
            <div class="flex items-center gap-2">
                <select x-model="bulkCondition" class="form-input text-sm py-1.5 w-40">
                    <option value="">Condition…</option>
                    <option value="good">Good</option>
                    <option value="fair">Fair</option>
                    <option value="damaged">Damaged</option>
                    <option value="lost">Lost</option>
                </select>
                <button type="button" @click="bulkReturn()" :disabled="bulkReturning" class="inline-flex items-center gap-1.5 text-sm font-bold px-3.5 py-2 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white shadow-sm transition-colors disabled:opacity-60">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                    <span x-show="!bulkReturning">Return Selected</span>
                    <span x-show="bulkReturning">Returning…</span>
                </button>
            </div>
            <button type="button" @click="clearSelection()" class="text-sm font-semibold text-gray-500 hover:text-gray-700 dark:text-gray-400 ml-auto">Clear selection</button>
        </div>

        <div id="returnListWrap">
            @include('admin.library._return-list', ['active' => $active])
        </div>
    </div>

    {{-- Sidebar --}}
    <div class="space-y-5">
        <div class="grid grid-cols-2 gap-3">
            <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm p-4 text-center transition-shadow" :class="overdueCount > 0 ? 'ring-1 ring-red-200 dark:ring-red-900/40' : ''">
                <div class="w-9 h-9 rounded-xl flex items-center justify-center mx-auto mb-2" style="background:rgba(239,68,68,0.1)">
                    <svg class="w-4 h-4 text-red-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
                <p class="text-2xl font-black text-red-500 leading-none" x-text="overdueCount"></p>
                <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest mt-1.5">Overdue Now</p>
            </div>
            <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm p-4 text-center">
                <div class="w-9 h-9 rounded-xl flex items-center justify-center mx-auto mb-2" style="background:color-mix(in srgb, var(--primary) 10%, white)">
                    <svg class="w-4 h-4 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
                <p class="text-2xl font-black text-emerald-500 leading-none" x-text="returnedTodayCount"></p>
                <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest mt-1.5">Returned Today</p>
            </div>
        </div>

        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm overflow-hidden">
            <div class="h-1" style="background:linear-gradient(to right,#ef4444,#f87171)"></div>
            <div class="p-5">
                <div class="flex items-center gap-2 mb-1">
                    <span class="w-2 h-2 rounded-full" :class="overdueCount > 0 ? 'bg-red-500 animate-pulse' : 'bg-gray-300 dark:bg-gray-600'"></span>
                    <h3 class="text-xs font-bold text-gray-900 dark:text-white">Overdue Now</h3>
                </div>
                <p class="text-[11px] text-gray-400 mb-3">Most urgent — oldest due date first</p>
                <div class="space-y-2">
                    <template x-if="overdueNow.length === 0">
                        <p class="text-xs text-gray-400 text-center py-4">No overdue books 🎉</p>
                    </template>
                    <template x-for="(ob, i) in overdueNow" :key="ob.title + ob.borrower + i">
                        <div class="flex items-center justify-between gap-2 py-1.5" :class="i < overdueNow.length - 1 ? 'border-b border-gray-50 dark:border-white/[0.03]' : ''">
                            <div class="min-w-0">
                                <p class="text-xs font-semibold text-gray-900 dark:text-white truncate" x-text="ob.title"></p>
                                <p class="text-[10px] text-gray-400" x-text="ob.borrower"></p>
                            </div>
                            <span class="text-[10px] font-bold text-red-500 flex-shrink-0 bg-red-50 dark:bg-red-900/20 px-2 py-0.5 rounded-full" x-text="ob.days + 'd'"></span>
                        </div>
                    </template>
                </div>
                <a href="{{ route('admin.library.overdue') }}" x-show="overdueCount > 0" x-cloak class="block text-center text-[11px] font-semibold text-primary-600 hover:underline mt-3">View all overdue →</a>
            </div>
        </div>
    </div>
    </div>
</div>

<script>
function returnBookPage() {
    return {
        search: @json(request('search', '')),
        page: {{ $active->currentPage() }},
        barcodeValue: '',
        barcodeLookup: { checking: false, notFound: false, result: null },
        overdueCount: {{ $overdueCount }},
        returnedTodayCount: {{ $returnedTodayCount }},
        overdueNow: @json($overdueNowJs),
        selectedIds: new Set(),
        bulkCondition: '',
        bulkReturning: false,

        init() {
            window.returnBookPage = this;
            document.getElementById('returnListWrap').addEventListener('click', (e) => {
                if (!(e.target instanceof Element)) return;
                const a = e.target.closest('a[href]');
                if (!a || !a.href.includes('{{ route('admin.library.return-form') }}')) return;
                e.preventDefault();
                this.fetchUrl(a.href);
            });
        },
        toggleSelect(id, checked) {
            if (checked) this.selectedIds.add(id); else this.selectedIds.delete(id);
            this.selectedIds = new Set(this.selectedIds);
        },
        syncCheckboxes() {
            document.querySelectorAll('[data-return-checkbox]').forEach(el => {
                el.checked = this.selectedIds.has(parseInt(el.dataset.returnCheckbox));
            });
        },
        clearSelection() {
            this.selectedIds = new Set();
            this.syncCheckboxes();
        },
        bulkReturn() {
            const ids = [...this.selectedIds];
            if (!ids.length) return;
            this.bulkReturning = true;
            fetch('{{ route('admin.library.return.bulk') }}', {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'Content-Type': 'application/json' },
                body: JSON.stringify({ ids, condition_at_return: this.bulkCondition || null, _token: '{{ csrf_token() }}' }),
            })
                .then(async r => ({ ok: r.ok, data: await r.json() }))
                .then(({ ok, data }) => {
                    this.bulkReturning = false;
                    window._toast(data.message, ok ? 'success' : 'error');
                    this.bulkCondition = '';
                    this.clearSelection();
                    if (ok) this.refresh();
                })
                .catch(() => { this.bulkReturning = false; window._toast('Could not return selected books.', 'error'); });
        },
        applyFilters() {
            const u = new URL('{{ route('admin.library.return-form') }}', window.location.origin);
            if (this.search) u.searchParams.set('search', this.search);
            this.fetchUrl(u.toString());
        },
        fetchUrl(url, push = true) {
            fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
                .then(r => r.json())
                .then(data => {
                    document.getElementById('returnListWrap').innerHTML = data.html;
                    this.overdueCount = data.overdue_count;
                    this.returnedTodayCount = data.returned_today_count;
                    this.overdueNow = data.overdue_now;
                    this.syncCheckboxes();
                    if (push) history.pushState(null, '', url);
                })
                .catch(() => window._toast('Could not load list.', 'error'));
        },
        refresh() {
            this.applyFilters();
        },
        lookupBarcode() {
            const barcode = this.barcodeValue.trim();
            if (!barcode) return;
            this.barcodeLookup = { checking: true, notFound: false, result: null };
            fetch(`{{ route('admin.library.return.lookup-barcode') }}?barcode=${encodeURIComponent(barcode)}`, { headers: { 'Accept': 'application/json' } })
                .then(r => r.json())
                .then(data => {
                    this.barcodeLookup.checking = false;
                    if (data.found) {
                        this.barcodeLookup.result = data.borrowing;
                    } else {
                        this.barcodeLookup.notFound = true;
                    }
                })
                .catch(() => { this.barcodeLookup.checking = false; window._toast('Barcode lookup failed.', 'error'); });
        },
        returnOne(id, btnEl = null) {
            const row = document.querySelector(`[data-borrowing-row="${id}"]`);
            const condition = row?.querySelector('[data-condition-select]')?.value || '';
            const originalBtnHtml = btnEl?.innerHTML;
            if (btnEl) { btnEl.disabled = true; btnEl.textContent = 'Returning…'; }

            const fd = new FormData();
            fd.append('_method', 'PATCH');
            fd.append('_token', '{{ csrf_token() }}');
            if (condition) fd.append('condition_at_return', condition);

            fetch(`{{ url('admin/library') }}/${id}/return`, {
                method: 'POST', body: fd,
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            })
                .then(async r => ({ ok: r.ok, data: await r.json() }))
                .then(({ ok, data }) => {
                    if (!ok) {
                        window._toast(data.message || 'Could not return book.', 'error');
                        if (btnEl) { btnEl.disabled = false; btnEl.innerHTML = originalBtnHtml; }
                        this.refresh();
                        return;
                    }
                    this.barcodeLookup = { checking: false, notFound: false, result: null };
                    this.barcodeValue = '';
                    this.$nextTick(() => this.$refs.barcodeInput?.focus());
                    this.showUndoToast(data.message, id);
                    this.refresh();
                })
                .catch(() => {
                    window._toast('Could not return book.', 'error');
                    if (btnEl) { btnEl.disabled = false; btnEl.innerHTML = originalBtnHtml; }
                });
        },
        showUndoToast(message, borrowingId) {
            const t = document.createElement('div');
            t.style.cssText = 'position:fixed;top:1.25rem;right:1.25rem;z-index:99999;max-width:24rem;padding:.75rem 1.25rem;border-radius:.875rem;background:#16a34a;color:#fff;font-size:.8125rem;font-weight:600;box-shadow:0 8px 24px -4px rgba(0,0,0,.25);display:flex;align-items:center;gap:.75rem';
            const span = document.createElement('span');
            span.textContent = message;
            const undoBtn = document.createElement('button');
            undoBtn.textContent = 'Undo';
            undoBtn.style.cssText = 'text-decoration:underline;font-weight:800;flex-shrink:0;background:none;border:none;color:#fff;cursor:pointer';
            undoBtn.onclick = () => {
                fetch(`{{ url('admin/library') }}/${borrowingId}/return/undo`, {
                    method: 'POST',
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: `_token={{ csrf_token() }}`,
                })
                    .then(async r => ({ ok: r.ok, data: await r.json() }))
                    .then(({ ok, data }) => {
                        window._toast(data.message, ok ? 'success' : 'error');
                        if (ok) this.refresh();
                    });
                t.remove();
            };
            t.appendChild(span);
            t.appendChild(undoBtn);
            document.body.appendChild(t);
            setTimeout(() => t.remove(), 60000);
        },
    };
}
</script>
@endsection
