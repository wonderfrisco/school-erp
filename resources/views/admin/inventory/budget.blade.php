@extends('layouts.app')
@section('page_title', 'Inventory Budget')
@section('breadcrumb')
    <a href="{{ route('admin.inventory.index') }}" class="hover:text-primary-600">Inventory</a>
    <span class="mx-2">/</span><span>Budget</span>
@endsection

@section('content')
@php
$statusConfig = [
    'active'    => ['label'=>'Active',    'bg'=>'bg-emerald-100 dark:bg-emerald-900/30', 'text'=>'text-emerald-700 dark:text-emerald-400', 'border'=>'border-emerald-200 dark:border-emerald-800'],
    'overspent' => ['label'=>'Overspent', 'bg'=>'bg-red-100 dark:bg-red-900/30',         'text'=>'text-red-700 dark:text-red-400',         'border'=>'border-red-300 dark:border-red-800'],
    'upcoming'  => ['label'=>'Upcoming',  'bg'=>'bg-blue-50 dark:bg-blue-900/20',         'text'=>'text-blue-600 dark:text-blue-400',       'border'=>'border-gray-100 dark:border-white/[0.06]'],
    'past'      => ['label'=>'Past',      'bg'=>'bg-gray-100 dark:bg-gray-700',            'text'=>'text-gray-500 dark:text-gray-400',       'border'=>'border-gray-100 dark:border-white/[0.06]'],
    'no_period' => ['label'=>'No Period', 'bg'=>'bg-gray-100 dark:bg-gray-700',            'text'=>'text-gray-500 dark:text-gray-400',       'border'=>'border-gray-100 dark:border-white/[0.06]'],
];
@endphp
<div class="space-y-5" x-data="invBudgetPage()" x-init="init()">

    {{-- Header --}}
    <div class="flex items-center justify-between gap-4 flex-wrap">
        <div class="flex items-center gap-3 sm:gap-4">
            <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-2xl flex items-center justify-center shadow-sm flex-shrink-0" style="background:linear-gradient(135deg, var(--primary), color-mix(in srgb, var(--primary) 70%, white))">
                <svg class="w-5 h-5 sm:w-6 sm:h-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
            <div>
                <h1 class="text-xl sm:text-2xl font-extrabold text-gray-900 dark:text-white leading-tight">Inventory Budget</h1>
                <p class="text-xs sm:text-sm text-gray-400 mt-0.5">Purchase spend tracked against allocation</p>
            </div>
        </div>
        <div class="flex gap-2">
            @if($budgets->isNotEmpty())
            <a href="{{ route('admin.inventory.budget.export') }}" class="btn-secondary text-sm inline-flex items-center gap-1.5">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                Export
            </a>
            @endif
            <button type="button" @click="openAdd()" class="inline-flex items-center gap-1.5 text-sm font-bold px-4 py-2 rounded-xl text-white shadow-sm" style="background:linear-gradient(135deg, var(--primary), color-mix(in srgb, var(--primary) 80%, black))">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                Add Allocation
            </button>
        </div>
    </div>

    {{-- Overspent alert --}}
    @if($totals['overspent_count'] > 0)
    <div class="flex items-center gap-2.5 px-4 py-3 rounded-xl bg-red-50 dark:bg-red-900/10 border border-red-200 dark:border-red-900/40">
        <svg class="w-4 h-4 text-red-500 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
        <p class="text-xs font-semibold text-red-700 dark:text-red-400">{{ $totals['overspent_count'] }} budget allocation(s) are overspent — review purchases to understand where the overrun occurred.</p>
    </div>
    @endif

    {{-- Summary stats + aggregate progress --}}
    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm p-5 space-y-4">
        <div class="grid grid-cols-3 gap-4">
            <div>
                <p class="text-[11px] font-semibold text-gray-400 uppercase tracking-wide">Total Allocated</p>
                <p class="text-2xl font-black mt-1" style="color:var(--primary)">{{ $currency }} {{ number_format($totals['allocated'], 2) }}</p>
                <p class="text-[11px] text-gray-400">across {{ $budgets->count() }} allocation{{ $budgets->count() !== 1 ? 's' : '' }}</p>
            </div>
            <div>
                <p class="text-[11px] font-semibold text-gray-400 uppercase tracking-wide">Total Spent</p>
                <p class="text-2xl font-black text-gray-900 dark:text-white mt-1">{{ $currency }} {{ number_format($totals['spent'], 2) }}</p>
                <p class="text-[11px] text-gray-400">{{ $totals['pct'] }}% utilisation</p>
            </div>
            <div>
                <p class="text-[11px] font-semibold text-gray-400 uppercase tracking-wide">Total Remaining</p>
                <p class="text-2xl font-black {{ $totals['remaining'] <= 0 ? 'text-red-500' : 'text-emerald-600 dark:text-emerald-400' }} mt-1">{{ $currency }} {{ number_format($totals['remaining'], 2) }}</p>
                <p class="text-[11px] text-gray-400">{{ 100 - $totals['pct'] }}% of total budget</p>
            </div>
        </div>
        {{-- Aggregate progress bar --}}
        <div class="space-y-1.5">
            <div class="flex justify-between text-[11px] text-gray-400">
                <span>Cumulative spend across all allocations</span>
                <span class="font-bold {{ $totals['pct'] >= 90 ? 'text-red-500' : ($totals['pct'] >= 70 ? 'text-amber-500' : 'text-gray-600 dark:text-gray-300') }}">{{ $totals['pct'] }}%</span>
            </div>
            <div class="h-3 bg-gray-100 dark:bg-gray-700 rounded-full overflow-hidden">
                <div class="h-full rounded-full transition-all"
                     style="width:{{ $totals['pct'] }}%;background:{{ $totals['pct'] >= 90 ? '#ef4444' : ($totals['pct'] >= 70 ? '#f59e0b' : 'var(--primary)') }}"></div>
            </div>
        </div>
    </div>

    {{-- Budget cards --}}
    @if($budgets->isEmpty())
    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm p-12 text-center">
        <svg class="w-12 h-12 text-gray-200 dark:text-gray-700 mx-auto mb-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        <p class="text-sm font-semibold text-gray-500">No budget allocations yet</p>
        <p class="text-xs text-gray-400 mt-1">Add an allocation to track how much is spent on inventory purchases within a given period or academic year.</p>
        <button type="button" @click="openAdd()" class="mt-4 inline-flex items-center gap-1.5 text-sm font-bold px-4 py-2 rounded-xl text-white shadow-sm" style="background:var(--primary)">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
            Add First Allocation
        </button>
    </div>
    @else
    <div class="grid gap-4" style="grid-template-columns:repeat(auto-fill, minmax(300px, 1fr))">
        @foreach($budgets as $b)
        @php
            $sc = $statusConfig[$b->_status];
            $barColor = $b->_pct >= 100 ? '#ef4444' : ($b->_pct >= 90 ? '#ef4444' : ($b->_pct >= 70 ? '#f59e0b' : 'var(--primary))'));
            [$pStart, $pEnd] = $b->periodRange();
            $editPayload = ['id'=>$b->id,'academic_year_id'=>$b->academic_year_id,'allocated_amount'=>$b->allocated_amount,'notes'=>$b->notes,'period_start'=>$b->period_start?->format('Y-m-d'),'period_end'=>$b->period_end?->format('Y-m-d')];
        @endphp
        <div class="bg-white dark:bg-gray-800 rounded-2xl border {{ $sc['border'] }} shadow-sm p-5 space-y-4 flex flex-col">
            {{-- Card header --}}
            <div class="flex items-start justify-between gap-2">
                <div class="min-w-0">
                    <div class="flex items-center gap-2 flex-wrap">
                        <p class="text-sm font-bold text-gray-900 dark:text-white truncate">{{ $b->academicYear?->name ?? 'General Allocation' }}</p>
                        <span class="inline-flex text-[10px] font-bold px-2 py-0.5 rounded-full {{ $sc['bg'] }} {{ $sc['text'] }}">{{ $sc['label'] }}</span>
                    </div>
                    @if($pStart && $pEnd)
                    <p class="text-[11px] text-gray-400 mt-0.5">{{ $pStart->format('d M Y') }} – {{ $pEnd->format('d M Y') }}</p>
                    @endif
                </div>
                <div class="flex items-center gap-1 flex-shrink-0">
                    <button type="button" onclick="window.invBudgetPage.openEdit({{ Illuminate\Support\Js::from($editPayload) }})" title="Edit" class="w-7 h-7 rounded-lg flex items-center justify-center text-gray-400 hover:text-blue-600 hover:bg-blue-50 dark:hover:bg-blue-900/20 transition-colors">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                    </button>
                    <button type="button" onclick="window.invBudgetPage.deleteBudget({{ $b->id }})" title="Delete" class="w-7 h-7 rounded-lg flex items-center justify-center text-gray-400 hover:text-red-600 hover:bg-red-50 dark:hover:bg-red-900/20 transition-colors">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                    </button>
                </div>
            </div>

            {{-- Allocated + progress --}}
            <div>
                <div class="flex items-baseline justify-between mb-2">
                    <span class="text-2xl font-black" style="color:var(--primary)">{{ $currency }} {{ number_format($b->allocated_amount, 2) }}</span>
                    <span class="text-sm font-bold {{ $b->_pct >= 90 ? 'text-red-500' : 'text-gray-500' }}">{{ $b->_pct }}%</span>
                </div>
                <div class="h-2.5 bg-gray-100 dark:bg-gray-700 rounded-full overflow-hidden">
                    <div class="h-full rounded-full transition-all" style="background:{{ $barColor }};width:{{ $b->_pct }}%"></div>
                </div>
            </div>

            {{-- Spent / Remaining --}}
            <div class="grid grid-cols-2 gap-3 text-sm">
                <div class="bg-gray-50 dark:bg-gray-700/40 rounded-xl p-3">
                    <p class="text-[10px] font-semibold text-gray-400 uppercase tracking-wide">Spent</p>
                    <p class="font-bold text-gray-900 dark:text-white mt-0.5">{{ $currency }} {{ number_format($b->_spent, 2) }}</p>
                </div>
                <div class="bg-gray-50 dark:bg-gray-700/40 rounded-xl p-3">
                    <p class="text-[10px] font-semibold text-gray-400 uppercase tracking-wide">Remaining</p>
                    <p class="font-bold {{ $b->_remaining <= 0 ? 'text-red-500' : 'text-emerald-600 dark:text-emerald-400' }} mt-0.5">{{ $currency }} {{ number_format($b->_remaining, 2) }}</p>
                </div>
            </div>

            {{-- Burn rate (active budgets only) --}}
            @if($b->_status === 'active' && $b->_daily_rate !== null)
            <div class="flex items-center justify-between text-[11px] pt-1 border-t border-gray-100 dark:border-white/[0.05]">
                <span class="text-gray-400">{{ $currency }} {{ number_format($b->_daily_rate, 2) }}/day · {{ $b->_days_left }}d remaining</span>
                @if($b->_est_exhaust !== null)
                <span class="{{ $b->_est_exhaust <= 14 ? 'text-red-500 font-bold' : 'text-gray-400' }}">
                    {{ $b->_est_exhaust > 0 ? '~' . $b->_est_exhaust . 'd until exhausted' : 'Budget exhausted' }}
                </span>
                @endif
            </div>
            @endif

            {{-- Category spend breakdown --}}
            @if($b->_cat_breakdown->isNotEmpty())
            <div class="space-y-1.5 pt-1 border-t border-gray-100 dark:border-white/[0.05]">
                <p class="text-[10px] font-semibold text-gray-400 uppercase tracking-wide">Spend by Category</p>
                @foreach($b->_cat_breakdown as $catName => $catSpent)
                @php $catPct = $b->_spent > 0 ? round($catSpent / $b->_spent * 100) : 0; @endphp
                <div class="flex items-center gap-2">
                    <span class="text-[11px] text-gray-500 dark:text-gray-400 truncate flex-1">{{ $catName }}</span>
                    <div class="w-16 h-1 bg-gray-100 dark:bg-gray-700 rounded-full overflow-hidden flex-shrink-0">
                        <div class="h-full rounded-full" style="width:{{ $catPct }}%;background:var(--primary)"></div>
                    </div>
                    <span class="text-[10px] font-semibold text-gray-500 flex-shrink-0 w-8 text-right">{{ $catPct }}%</span>
                </div>
                @endforeach
            </div>
            @endif

            {{-- Notes --}}
            @if($b->notes)<p class="text-[11px] text-gray-400 italic">{{ $b->notes }}</p>@endif

            {{-- View purchases CTA --}}
            @if($pStart && $pEnd)
            <a href="{{ route('admin.inventory.purchases', ['from'=>$pStart->format('Y-m-d'),'to'=>$pEnd->format('Y-m-d')]) }}"
               class="mt-auto inline-flex items-center gap-1.5 text-xs font-bold px-3 py-2 rounded-lg transition-colors"
               style="background:color-mix(in srgb, var(--primary) 10%, white);color:var(--primary)">
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                View purchases in this period
            </a>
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
                <p class="text-[11px] text-gray-400 col-span-2">Required for General allocations so spend tracking has a clear window.</p>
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
function invBudgetPage() {
    return {
        open: false,
        saving: false,
        editingId: null,
        form: { academic_year_id: '', allocated_amount: '', period_start: '', period_end: '', notes: '' },
        init() { window.invBudgetPage = this; },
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
                ? `{{ url('admin/inventory/budget') }}/${this.editingId}`
                : '{{ route('admin.inventory.budget.store') }}';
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
                fetch(`{{ url('admin/inventory/budget') }}/${id}`, {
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
