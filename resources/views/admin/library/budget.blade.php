@extends('layouts.app')
@section('page_title', 'Library Budget')
@section('breadcrumb')
    <a href="{{ route('admin.library.index') }}" class="hover:text-primary-600">Library</a>
    <span class="mx-2">/</span><span>Budget</span>
@endsection

@section('content')
@php $currency = current_school()?->currency() ?? 'GHS'; @endphp
<div class="space-y-5" x-data="budgetPage()" x-init="init()">

    <div class="flex items-center justify-between gap-4 flex-wrap">
        <div class="flex items-center gap-3 sm:gap-4">
            <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-2xl flex items-center justify-center shadow-sm flex-shrink-0" style="background:linear-gradient(135deg, var(--primary), color-mix(in srgb, var(--primary) 70%, white))">
                <svg class="w-5 h-5 sm:w-6 sm:h-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
            <div>
                <h1 class="text-xl sm:text-2xl font-extrabold text-gray-900 dark:text-white leading-tight">Library Budget</h1>
                <p class="text-xs sm:text-sm text-gray-400 mt-0.5">Acquisition spend tracked against allocation</p>
            </div>
        </div>
        <button type="button" @click="openAdd()" class="inline-flex items-center gap-1.5 text-sm font-bold px-4 py-2 rounded-xl text-white shadow-sm" style="background:linear-gradient(135deg, var(--primary), color-mix(in srgb, var(--primary) 80%, black))">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
            Add Allocation
        </button>
    </div>

    {{-- Rollup totals --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm p-4">
            <p class="text-[11px] font-semibold text-gray-400 uppercase tracking-wide">Total Allocated</p>
            <p class="text-xl font-black mt-1" style="color:var(--primary)">{{ $currency }} {{ number_format($totals['allocated'], 2) }}</p>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm p-4">
            <p class="text-[11px] font-semibold text-gray-400 uppercase tracking-wide">Total Spent</p>
            <p class="text-xl font-black text-gray-900 dark:text-white mt-1">{{ $currency }} {{ number_format($totals['spent'], 2) }}</p>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm p-4">
            <p class="text-[11px] font-semibold text-gray-400 uppercase tracking-wide">Total Remaining</p>
            <p class="text-xl font-black text-emerald-600 dark:text-emerald-400 mt-1">{{ $currency }} {{ number_format($totals['remaining'], 2) }}</p>
        </div>
    </div>

    @if($budgets->isEmpty())
    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm p-10 text-center">
        <p class="text-sm font-semibold text-gray-500 dark:text-gray-400">No budget allocations yet</p>
    </div>
    @else
    <div class="grid gap-3" style="grid-template-columns:repeat(auto-fill, minmax(280px, 1fr))">
        @foreach($budgets as $b)
        @php
            $spent = $b->spent(); $remaining = $b->remaining();
            $pct = $b->allocated_amount > 0 ? min(100, round($spent / $b->allocated_amount * 100)) : 0;
            [$pStart, $pEnd] = $b->periodRange();
            $barColor = $pct >= 90 ? '#ef4444' : ($pct >= 70 ? '#f59e0b' : 'var(--primary)');
            $editPayload = [
                'id' => $b->id,
                'academic_year_id' => $b->academic_year_id,
                'allocated_amount' => $b->allocated_amount,
                'notes' => $b->notes,
                'period_start' => $b->period_start?->format('Y-m-d'),
                'period_end' => $b->period_end?->format('Y-m-d'),
            ];
        @endphp
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm p-4">
            <div class="flex items-start justify-between gap-2">
                <div>
                    <p class="text-xs font-bold text-gray-900 dark:text-white">{{ $b->academicYear?->name ?? 'General' }}</p>
                    @if($pStart && $pEnd)
                    <p class="text-[10px] text-gray-400 mt-0.5">{{ \Illuminate\Support\Carbon::parse($pStart)->format('d M Y') }} – {{ \Illuminate\Support\Carbon::parse($pEnd)->format('d M Y') }}</p>
                    @endif
                </div>
                <div class="flex items-center gap-1 flex-shrink-0">
                    <button type="button" onclick="window.budgetPage.openEdit({{ Illuminate\Support\Js::from($editPayload) }})" class="w-6 h-6 rounded-lg flex items-center justify-center text-gray-400 hover:text-blue-600 hover:bg-blue-50 dark:hover:bg-blue-900/20 transition-colors">
                        <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                    </button>
                    <button type="button" onclick="window.budgetPage.deleteBudget({{ $b->id }})" class="w-6 h-6 rounded-lg flex items-center justify-center text-gray-400 hover:text-red-600 hover:bg-red-50 dark:hover:bg-red-900/20 transition-colors">
                        <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                    </button>
                </div>
            </div>
            <p class="text-xl font-black mt-2" style="color:var(--primary)">{{ $currency }} {{ number_format($b->allocated_amount, 2) }}</p>
            <div class="h-2 bg-gray-100 dark:bg-gray-700 rounded-full overflow-hidden mt-2.5">
                <div class="h-full rounded-full" style="background:{{ $barColor }};width:{{ $pct }}%"></div>
            </div>
            <div class="flex items-center justify-between mt-2 text-[11px] text-gray-400">
                <span>Spent: <b class="text-gray-700 dark:text-gray-300">{{ $currency }} {{ number_format($spent, 2) }}</b></span>
                <span>Remaining: <b class="text-emerald-600 dark:text-emerald-400">{{ $currency }} {{ number_format($remaining, 2) }}</b></span>
            </div>
            @if($b->notes)<p class="text-[11px] text-gray-400 mt-2">{{ $b->notes }}</p>@endif
            @if($pStart && $pEnd)
            <a href="{{ route('admin.library.accession-register') }}?from={{ \Illuminate\Support\Carbon::parse($pStart)->format('Y-m-d') }}&to={{ \Illuminate\Support\Carbon::parse($pEnd)->format('Y-m-d') }}" class="text-[11px] font-bold mt-2.5 inline-block" style="color:var(--primary)">View purchases in this period →</a>
            @endif
        </div>
        @endforeach
    </div>
    @endif

    {{-- Add/Edit drawer --}}
    <div class="fixed inset-0 bg-black/50 backdrop-blur-sm z-50" x-show="open" x-cloak x-transition.opacity @click="open=false"></div>
    <div class="fixed inset-y-0 right-0 w-[90%] sm:w-[26rem] max-w-md bg-white dark:bg-gray-800 shadow-2xl flex flex-col z-50 rounded-l-2xl overflow-hidden"
         x-show="open" x-cloak
         x-transition:enter="transition ease-out duration-300" x-transition:enter-start="translate-x-full" x-transition:enter-end="translate-x-0"
         x-transition:leave="transition ease-in duration-200" x-transition:leave-start="translate-x-0" x-transition:leave-end="translate-x-full">
        <div class="h-1 flex-shrink-0" style="background:linear-gradient(to right, var(--primary), color-mix(in srgb, var(--primary) 60%, white))"></div>
        <div class="flex items-start gap-3 p-5 border-b border-gray-100 dark:border-white/[0.06] flex-shrink-0">
            <h3 class="text-sm font-bold text-gray-900 dark:text-white flex-1" x-text="editingId ? 'Edit Budget Allocation' : 'Add Budget Allocation'"></h3>
            <button @click="open=false" class="w-7 h-7 rounded-lg flex items-center justify-center text-gray-400 hover:text-gray-600 hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors flex-shrink-0">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
        <div class="flex-1 overflow-y-auto p-5 space-y-4">
            <div class="space-y-1.5">
                <label class="text-xs font-semibold text-gray-600 dark:text-gray-300">Academic Year</label>
                <select x-model="form.academic_year_id" class="form-input w-full text-sm">
                    <option value="">General (no specific year)</option>
                    @foreach($years as $y)<option value="{{ $y->id }}">{{ $y->name }}</option>@endforeach
                </select>
            </div>
            <div x-show="!form.academic_year_id" x-cloak class="grid grid-cols-2 gap-3">
                <div class="space-y-1.5">
                    <label class="text-xs font-semibold text-gray-600 dark:text-gray-300">Period Start <span class="text-red-500">*</span></label>
                    <input type="date" x-model="form.period_start" class="form-input w-full text-sm">
                </div>
                <div class="space-y-1.5">
                    <label class="text-xs font-semibold text-gray-600 dark:text-gray-300">Period End <span class="text-red-500">*</span></label>
                    <input type="date" x-model="form.period_end" class="form-input w-full text-sm">
                </div>
                <p class="text-[11px] text-gray-400 col-span-2">Required for General allocations so spend tracking has a clear window — otherwise it would double-count against other General allocations.</p>
            </div>
            <div class="space-y-1.5">
                <label class="text-xs font-semibold text-gray-600 dark:text-gray-300">Amount <span class="text-red-500">*</span></label>
                <input type="number" x-model.number="form.allocated_amount" step="0.01" min="0" class="form-input w-full text-sm" placeholder="0.00">
            </div>
            <div class="space-y-1.5">
                <label class="text-xs font-semibold text-gray-600 dark:text-gray-300">Notes</label>
                <textarea x-model="form.notes" rows="2" class="form-input w-full text-sm"></textarea>
            </div>
        </div>
        <div class="flex gap-3 justify-end p-4 border-t border-gray-100 dark:border-white/[0.06] flex-shrink-0">
            <button type="button" @click="open=false" class="btn-secondary text-sm">Cancel</button>
            <button type="button" @click="submit()" :disabled="saving" class="btn-primary text-sm disabled:opacity-60">
                <span x-show="!saving" x-text="editingId ? 'Save Changes' : 'Add'"></span>
                <span x-show="saving">Saving…</span>
            </button>
        </div>
    </div>
</div>

<script>
function budgetPage() {
    return {
        open: false,
        saving: false,
        editingId: null,
        form: { academic_year_id: '', allocated_amount: '', period_start: '', period_end: '', notes: '' },
        init() { window.budgetPage = this; },
        openAdd() {
            this.editingId = null;
            this.form = { academic_year_id: '', allocated_amount: '', period_start: '', period_end: '', notes: '' };
            this.open = true;
        },
        openEdit(b) {
            this.editingId = b.id;
            this.form = {
                academic_year_id: b.academic_year_id ?? '',
                allocated_amount: b.allocated_amount,
                period_start: b.period_start ?? '',
                period_end: b.period_end ?? '',
                notes: b.notes ?? '',
            };
            this.open = true;
        },
        submit() {
            this.saving = true;
            const url = this.editingId
                ? `{{ url('admin/library/budget') }}/${this.editingId}`
                : '{{ route('admin.library.budget.store') }}';
            fetch(url, {
                method: this.editingId ? 'PUT' : 'POST',
                headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                body: JSON.stringify({ ...this.form, _token: '{{ csrf_token() }}' }),
            })
                .then(async r => ({ ok: r.ok, data: await r.json() }))
                .then(({ ok, data }) => {
                    this.saving = false;
                    if (ok) {
                        window._toast(data.message, 'success');
                        window.location.reload();
                    } else {
                        window._toast(data.message || Object.values(data.errors ?? {})[0]?.[0] || 'Could not save.', 'error');
                    }
                })
                .catch(() => { this.saving = false; window._toast('Could not save.', 'error'); });
        },
        deleteBudget(id) {
            window._showModal({
                title: 'Remove Allocation',
                text: 'Remove this budget allocation? This cannot be undone.',
                confirmText: 'Yes, Remove',
                danger: true,
            }).then(ok => {
                if (!ok) return;
                fetch(`{{ url('admin/library/budget') }}/${id}`, {
                    method: 'DELETE',
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: `_token={{ csrf_token() }}`,
                })
                    .then(async r => ({ ok: r.ok, data: await r.json() }))
                    .then(({ ok, data }) => {
                        window._toast(data.message, ok ? 'success' : 'error');
                        if (ok) window.location.reload();
                    })
                    .catch(() => window._toast('Could not remove allocation.', 'error'));
            });
        },
    };
}
</script>
@endsection
