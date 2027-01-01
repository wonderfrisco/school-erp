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

    {{-- Take payment --}}
    <div class="fixed inset-0 bg-black/50 z-50 flex items-center justify-center p-4" x-show="pay.open" x-cloak @keydown.escape.window="pay.open=false">
        <div class="bg-white dark:bg-gray-800 rounded-2xl w-full max-w-sm p-5 space-y-3" @click.outside="pay.open=false">
            <div>
                <p class="text-sm font-bold text-gray-900 dark:text-white">Take fine payment</p>
                <p class="text-xs text-gray-400"><span x-text="pay.name"></span> · <b x-text="'{{ $currency }} ' + Number(pay.amount).toFixed(2)"></b></p>
            </div>
            <div class="space-y-1">
                <label class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Paid by</label>
                <select x-model="pay.method" class="form-input w-full text-sm">
                    @foreach(\App\Models\BookBorrowing::FINE_METHODS as $k => $label)<option value="{{ $k }}">{{ $label }}</option>@endforeach
                </select>
            </div>
            <div class="space-y-1" x-show="pay.method !== 'cash'">
                <label class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Reference (MoMo ID / cheque no.)</label>
                <input type="text" x-model="pay.reference" maxlength="100" class="form-input w-full text-sm">
            </div>
            <div class="space-y-1">
                <label class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Note (optional)</label>
                <input type="text" x-model="pay.note" maxlength="200" class="form-input w-full text-sm">
            </div>
            <label class="flex items-center gap-2 text-xs text-gray-600 dark:text-gray-300"><input type="checkbox" x-model="pay.print" class="rounded"> Open the receipt to print</label>
            <div class="flex justify-end gap-2 pt-1">
                <button type="button" @click="pay.open=false" class="btn-secondary text-sm">Cancel</button>
                <button type="button" @click="confirmPay()" :disabled="pay.busy" class="btn-primary text-sm disabled:opacity-50">Record payment</button>
            </div>
        </div>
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
        pay: { open: false, busy: false, id: null, name: '', amount: 0, method: 'cash', reference: '', note: '', print: true },
        payOne(id, name = '', amount = 0) {
            this.pay = { ...this.pay, open: true, busy: false, id, name, amount, method: 'cash', reference: '', note: '' };
        },
        confirmPay() {
            this.pay.busy = true;
            const win = this.pay.print ? window.open('', '_blank') : null;   // open now so the browser doesn't block it
            fetch(`{{ url('admin/library') }}/${this.pay.id}/pay-fine`, {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                body: JSON.stringify({ method: this.pay.method, reference: this.pay.reference, note: this.pay.note }),
            })
                .then(async r => ({ ok: r.ok, data: await r.json() }))
                .then(({ ok, data }) => {
                    this.pay.busy = false;
                    window._toast(data.message || Object.values(data.errors ?? {})[0]?.[0] || 'Could not record the payment.', ok ? 'success' : 'error');
                    if (ok) { this.pay.open = false; this.refresh(); if (win && data.receipt_url) win.location = data.receipt_url; else win?.close(); }
                    else win?.close();
                })
                .catch(() => { this.pay.busy = false; win?.close(); window._toast('Could not record the payment.', 'error'); });
        },
        reverseOne(id, receipt) {
            const reason = prompt(`Reverse payment ${receipt || ''}? The receipt is voided and the fine is owed again.\n\nReason:`);
            if (!reason) return;
            fetch(`{{ url('admin/library') }}/${id}/reverse-fine`, {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                body: JSON.stringify({ reason }),
            })
                .then(async r => ({ ok: r.ok, data: await r.json() }))
                .then(({ ok, data }) => { window._toast(data.message || 'Could not reverse.', ok ? 'success' : 'error'); if (ok) this.refresh(); })
                .catch(() => window._toast('Could not reverse the payment.', 'error'));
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
