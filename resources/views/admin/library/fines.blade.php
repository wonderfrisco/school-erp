@extends('layouts.app')
@section('page_title', 'Library Fines')
@section('breadcrumb')
    <a href="{{ route('admin.library.index') }}" class="hover:text-primary-600">Library</a>
    <span class="mx-2">/</span><span>Fines</span>
@endsection

@section('content')
@php $currency = current_school()?->currency() ?? 'GHS'; @endphp
<div class="space-y-5" x-data="finesPage()" x-init="init()">

    <div class="flex items-center gap-3 sm:gap-4">
        <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-2xl flex items-center justify-center shadow-sm flex-shrink-0" style="background:linear-gradient(135deg, var(--primary), color-mix(in srgb, var(--primary) 70%, white))">
            <svg class="w-5 h-5 sm:w-6 sm:h-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        </div>
        <div>
            <h1 class="text-xl sm:text-2xl font-extrabold text-gray-900 dark:text-white leading-tight">Library Fines</h1>
            <p class="text-xs sm:text-sm text-gray-400 mt-0.5">Track unpaid, collected, and waived fines</p>
        </div>
    </div>

    {{-- Stat cards (click to switch tab) --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
        <button type="button" @click="switchTab('unpaid')" class="bg-white dark:bg-gray-800 rounded-2xl border shadow-sm p-4 text-center transition-all" :class="tab === 'unpaid' ? 'ring-2 ring-red-300 dark:ring-red-700 border-transparent' : 'border-gray-100 dark:border-white/[0.06] hover:border-gray-200'">
            <p class="text-2xl font-black text-red-500" x-text="'{{ $currency }} ' + totalUnpaid.toFixed(2)"></p>
            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest mt-1">Unpaid</p>
        </button>
        <button type="button" @click="switchTab('collected')" class="bg-white dark:bg-gray-800 rounded-2xl border shadow-sm p-4 text-center transition-all" :class="tab === 'collected' ? 'ring-2 ring-emerald-300 dark:ring-emerald-700 border-transparent' : 'border-gray-100 dark:border-white/[0.06] hover:border-gray-200'">
            <p class="text-2xl font-black text-emerald-600" x-text="'{{ $currency }} ' + totalCollected.toFixed(2)"></p>
            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest mt-1">Collected</p>
        </button>
        <button type="button" @click="switchTab('waived')" class="bg-white dark:bg-gray-800 rounded-2xl border shadow-sm p-4 text-center transition-all" :class="tab === 'waived' ? 'ring-2 ring-amber-300 dark:ring-amber-700 border-transparent' : 'border-gray-100 dark:border-white/[0.06] hover:border-gray-200'">
            <p class="text-2xl font-black text-amber-500" x-text="'{{ $currency }} ' + totalWaived.toFixed(2)"></p>
            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest mt-1">Waived</p>
        </button>
    </div>

    {{-- Tabs + search + export --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-1 bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-white/[0.06] p-1">
            <template x-for="t in ['unpaid', 'collected', 'waived']" :key="t">
                <button type="button" @click="switchTab(t)" class="text-xs font-bold px-3.5 py-1.5 rounded-lg transition-colors capitalize"
                        :class="tab === t ? 'text-white' : 'text-gray-500 dark:text-gray-400 hover:text-gray-700'"
                        :style="tab === t ? 'background:var(--primary)' : ''" x-text="t"></button>
            </template>
        </div>
        <div class="flex items-center gap-2 flex-1 sm:flex-none sm:max-w-xs">
            <input type="text" x-model="search" @input.debounce.350ms="applyFilters()" placeholder="Search book or borrower…" class="form-input text-sm w-full">
            <a :href="exportUrl" class="btn-secondary text-sm whitespace-nowrap">Export</a>
        </div>
    </div>

    <div id="finesTableWrap">
        @include('admin.library._fines-table', ['rows' => $rows, 'tab' => $tab])
    </div>
</div>

<script>
function finesPage() {
    return {
        tab: @json($tab),
        search: @json(request('search', '')),
        totalUnpaid: {{ $totalUnpaid }},
        totalCollected: {{ $totalCollected }},
        totalWaived: {{ $totalWaived }},

        init() {
            window.finesPage = this;
            document.getElementById('finesTableWrap').addEventListener('click', (e) => {
                if (!(e.target instanceof Element)) return;
                const a = e.target.closest('a[href]');
                if (!a || !a.href.includes('{{ route('admin.library.fines') }}')) return;
                e.preventDefault();
                this.fetchUrl(a.href);
            });
        },
        get exportUrl() {
            return `{{ route('admin.library.fines.export') }}?tab=${this.tab}`;
        },
        switchTab(t) {
            this.tab = t;
            this.applyFilters();
        },
        applyFilters() {
            const u = new URL('{{ route('admin.library.fines') }}', window.location.origin);
            u.searchParams.set('tab', this.tab);
            if (this.search) u.searchParams.set('search', this.search);
            this.fetchUrl(u.toString());
        },
        fetchUrl(url, push = true) {
            fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
                .then(r => r.json())
                .then(data => {
                    document.getElementById('finesTableWrap').innerHTML = data.html;
                    this.totalUnpaid = data.total_unpaid;
                    this.totalCollected = data.total_collected;
                    this.totalWaived = data.total_waived;
                    if (push) history.pushState(null, '', url);
                })
                .catch(() => window._toast('Could not load fines.', 'error'));
        },
        refresh() {
            this.applyFilters();
        },
        payOne(id) {
            fetch(`{{ url('admin/library') }}/${id}/pay-fine`, {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `_token={{ csrf_token() }}`,
            })
                .then(async r => ({ ok: r.ok, data: await r.json() }))
                .then(({ ok, data }) => {
                    window._toast(data.message, ok ? 'success' : 'error');
                    if (ok) this.refresh();
                })
                .catch(() => window._toast('Could not mark fine as paid.', 'error'));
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
