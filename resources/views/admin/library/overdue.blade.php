@extends('layouts.app')
@section('page_title','Overdue Books')
@section('breadcrumb')
    <a href="{{ route('admin.library.index') }}" class="hover:text-primary-600">Library</a>
    <span class="mx-2">/</span><span>Overdue</span>
@endsection
@section('content')
<div class="space-y-5" x-data="overduePage()" x-init="init()">

    <div class="flex items-center justify-between gap-4 flex-wrap">
        <div class="flex items-center gap-3 sm:gap-4">
            <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-2xl flex items-center justify-center shadow-sm flex-shrink-0" style="background:linear-gradient(135deg, var(--primary), color-mix(in srgb, var(--primary) 70%, white))">
                <svg class="w-5 h-5 sm:w-6 sm:h-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
            <div>
                <h1 class="text-xl sm:text-2xl font-extrabold text-gray-900 dark:text-white leading-tight">Overdue Books</h1>
                <p class="text-xs sm:text-sm text-gray-400 mt-0.5">{{ $overdue->total() }} book(s) past due date</p>
            </div>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('admin.library.overdue.export') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold px-3.5 py-2 rounded-xl bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 text-gray-600 dark:text-gray-300 hover:border-gray-300 transition-colors shadow-sm">
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                Export
            </a>
            <a href="{{ route('admin.library.clearance.print', ['type' => 'owing']) }}" target="_blank" class="inline-flex items-center gap-1.5 text-sm font-semibold px-3.5 py-2 rounded-xl bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 text-gray-600 dark:text-gray-300 hover:border-gray-300 transition-colors shadow-sm">Print recall list</a>
            @can('issue_books')
            @if(config('school-erp.scheduler.message_parents'))
            <button type="button" @click="notifyAll()" :disabled="notifying" class="inline-flex items-center gap-1.5 text-sm font-bold px-4 py-2 rounded-xl text-white shadow-sm disabled:opacity-60" style="background:linear-gradient(135deg, var(--primary), color-mix(in srgb, var(--primary) 70%, white))">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
                <span x-show="!notifying">Text parents</span>
                <span x-show="notifying">Sending…</span>
            </button>
            @else
            <span title="Texts and emails to parents are switched off for this school." class="inline-flex items-center gap-1.5 text-xs font-semibold px-3 py-2 rounded-xl bg-gray-100 dark:bg-white/5 text-gray-400 cursor-not-allowed">Parent texts off</span>
            @endif
            @endcan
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

    <div id="overdueListWrap">
        @include('admin.library._overdue-list', ['overdue' => $overdue])
    </div>
</div>

<script>
function overduePage() {
    return {
        search: @json(request('search', '')),
        notifying: false,

        init() {
            window.overduePage = this;
            document.getElementById('overdueListWrap').addEventListener('click', (e) => {
                if (!(e.target instanceof Element)) return;
                const a = e.target.closest('a[href]');
                if (!a || !a.href.includes('{{ route('admin.library.overdue') }}')) return;
                e.preventDefault();
                this.fetchUrl(a.href);
            });
        },
        applyFilters() {
            const u = new URL('{{ route('admin.library.overdue') }}', window.location.origin);
            if (this.search) u.searchParams.set('search', this.search);
            this.fetchUrl(u.toString());
        },
        fetchUrl(url, push = true) {
            fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
                .then(r => r.json())
                .then(data => {
                    document.getElementById('overdueListWrap').innerHTML = data.html;
                    if (push) history.pushState(null, '', url);
                })
                .catch(() => window._toast('Could not load list.', 'error'));
        },
        refresh() {
            this.applyFilters();
        },
        async notifyAll() {
            const ok = await window._showModal({
                title: 'Text and email parents?',
                text: 'This sends an overdue notice to the parents/guardians of every student with an overdue book (up to 50 loans, each only once). Messages cost SMS credit and cannot be recalled.',
                confirmText: 'Yes, send notices',
                danger: true,
            });
            if (!ok) return;
            this.notifying = true;
            fetch('{{ route('admin.library.overdue.notify') }}', {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `_token={{ csrf_token() }}&confirm=1`,
            })
                .then(async r => ({ ok: r.ok, data: await r.json() }))
                .then(({ ok, data }) => {
                    this.notifying = false;
                    window._toast(data.message, ok ? 'success' : 'error');
                    if (ok) this.refresh();
                })
                .catch(() => { this.notifying = false; window._toast('Could not send notifications.', 'error'); });
        },
        returnOne(id, btnEl = null) {
            const originalHtml = btnEl?.innerHTML;
            if (btnEl) { btnEl.disabled = true; btnEl.textContent = 'Returning…'; }
            fetch(`{{ url('admin/library') }}/${id}/return`, {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `_method=PATCH&_token={{ csrf_token() }}`,
            })
                .then(async r => ({ ok: r.ok, data: await r.json() }))
                .then(({ ok, data }) => {
                    window._toast(data.message, ok ? 'success' : 'error');
                    if (!ok && btnEl) { btnEl.disabled = false; btnEl.innerHTML = originalHtml; }
                    if (ok) this.refresh();
                })
                .catch(() => {
                    window._toast('Could not return book.', 'error');
                    if (btnEl) { btnEl.disabled = false; btnEl.innerHTML = originalHtml; }
                });
        },
        waiveOne(id) {
            const reason = prompt('Reason for waiving this fine:');
            if (!reason) return;
            fetch(`{{ url('admin/library') }}/${id}/waive-fine`, {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'Content-Type': 'application/json' },
                body: JSON.stringify({ reason, _token: '{{ csrf_token() }}' }),
            })
                .then(async r => ({ ok: r.ok, data: await r.json() }))
                .then(({ ok, data }) => {
                    window._toast(data.message || data.errors?.reason?.[0] || 'Could not waive fine.', ok ? 'success' : 'error');
                    if (ok) this.refresh();
                })
                .catch(() => window._toast('Could not waive fine.', 'error'));
        },
    };
}
</script>
@endsection
