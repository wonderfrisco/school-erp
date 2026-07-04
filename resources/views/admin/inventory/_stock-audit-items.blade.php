@php
$checkedCount = $items->whereNotNull('found_quantity')->count();
$totalCount   = $items->count();
$missingCount = $items->where('condition', 'missing')->count();
$damagedCount = $items->where('condition', 'damaged')->count();
$pct = $totalCount > 0 ? (int) round($checkedCount / $totalCount * 100) : 0;
@endphp

{{-- Progress summary bar --}}
<div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm p-5 space-y-3">
    <div class="flex items-center justify-between">
        <div class="flex items-center gap-4 text-sm">
            <span class="font-bold text-gray-900 dark:text-white">{{ $checkedCount }}/{{ $totalCount }} checked</span>
            @if($missingCount > 0)<span class="font-bold text-red-500">{{ $missingCount }} missing</span>@endif
            @if($damagedCount > 0)<span class="font-bold text-amber-500">{{ $damagedCount }} damaged</span>@endif
            @if($checkedCount === $totalCount && $totalCount > 0)<span class="text-emerald-600 font-bold">✓ All items checked</span>@endif
        </div>
        <span class="text-sm font-bold text-gray-500">{{ $pct }}%</span>
    </div>
    <div class="h-2.5 bg-gray-100 dark:bg-gray-700 rounded-full overflow-hidden">
        <div class="h-full rounded-full transition-all duration-500"
             style="width:{{ $pct }}%;background:linear-gradient(90deg, var(--primary), color-mix(in srgb, var(--primary) 70%, white))"></div>
    </div>
    @if($totalCount > $checkedCount && $stockAudit->status === 'in_progress')
    <p class="text-[11px] text-gray-400">{{ $totalCount - $checkedCount }} item(s) still unchecked — click a row to record the count.</p>
    @endif
</div>

{{-- Items table --}}
<div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="school-table">
            <thead>
                <tr>
                    <th>Item</th>
                    <th class="text-center">Expected</th>
                    <th class="text-center">Found</th>
                    <th>Condition</th>
                    <th>Notes</th>
                    <th>Status</th>
                    @if($stockAudit->status === 'in_progress')<th class="text-right">Action</th>@endif
                </tr>
            </thead>
            <tbody>
                @forelse($items as $auditItem)
                @php
                    $isUnchecked = $auditItem->found_quantity === null;
                    $discrepancy = !$isUnchecked && $auditItem->found_quantity < $auditItem->expected_quantity;
                    $rowBg = $isUnchecked ? '' : match($auditItem->condition) {
                        'good'    => 'bg-emerald-50/40 dark:bg-emerald-900/5',
                        'damaged' => 'bg-amber-50/40 dark:bg-amber-900/5',
                        'missing' => 'bg-red-50/40 dark:bg-red-900/5',
                        default   => '',
                    };
                @endphp
                <tr class="{{ $rowBg }} transition-colors"
                    x-data="{
                        e: {{ $isUnchecked && $stockAudit->status === 'in_progress' ? 'true' : 'false' }},
                        found: '{{ $auditItem->found_quantity ?? $auditItem->expected_quantity }}',
                        cond: '{{ $auditItem->condition ?? 'good' }}',
                        notes: '{{ addslashes($auditItem->notes ?? '') }}',
                        saving: false,
                        save() {
                            this.saving = true;
                            fetch('{{ url('admin/inventory/stock-audit-items/'.$auditItem->id) }}', {
                                method: 'PUT',
                                headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                                body: JSON.stringify({ found_quantity: this.found, condition: this.cond, notes: this.notes, _token: '{{ csrf_token() }}' }),
                            })
                                .then(async r => ({ ok: r.ok, data: await r.json() }))
                                .then(({ ok, data }) => {
                                    this.saving = false;
                                    if (ok) { this.e = false; window._auditRefresh?.(); window._toast('Saved.', 'success'); }
                                    else { window._toast(data.message || 'Could not save.', 'error'); }
                                })
                                .catch(() => { this.saving = false; window._toast('Could not save.', 'error'); });
                        },
                        allGood() { this.found = '{{ $auditItem->expected_quantity }}'; this.cond = 'good'; this.save(); },
                    }">
                    <td>
                        <p class="font-semibold text-sm text-gray-900 dark:text-white">{{ $auditItem->item?->name ?? '—' }}</p>
                        <p class="text-[11px] text-gray-400">{{ $auditItem->item?->unit_of_measurement }}</p>
                    </td>
                    <td class="text-center font-semibold text-gray-700 dark:text-gray-300">{{ number_format($auditItem->expected_quantity) }}</td>
                    <td class="text-center">
                        <span x-show="!e" class="font-bold {{ $isUnchecked ? 'text-gray-400' : ($discrepancy ? 'text-amber-600' : 'text-emerald-600') }}">
                            {{ $isUnchecked ? '—' : number_format($auditItem->found_quantity) }}
                            @if($discrepancy)<span class="text-[10px] text-red-500 block">-{{ $auditItem->expected_quantity - $auditItem->found_quantity }}</span>@endif
                        </span>
                        <input x-show="e" x-cloak type="number" x-model="found" min="0" @keydown.enter.prevent="save()"
                               class="form-input text-sm text-center" style="width:80px">
                    </td>
                    <td>
                        <span x-show="!e">
                            @if($auditItem->condition === 'good')
                            <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400">Good</span>
                            @elseif($auditItem->condition === 'damaged')
                            <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400">Damaged</span>
                            @elseif($auditItem->condition === 'missing')
                            <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-400">Missing</span>
                            @else <span class="text-gray-400 text-xs">—</span> @endif
                        </span>
                        {{-- Segmented condition control --}}
                        <div x-show="e" x-cloak class="flex items-center gap-1">
                            <button type="button" @click="cond='good'"
                                    :class="cond==='good' ? 'bg-emerald-500 text-white' : 'bg-gray-100 dark:bg-gray-700 text-gray-500 hover:bg-emerald-50'"
                                    class="text-[10px] font-bold px-2 py-1 rounded-l-lg border border-r-0 border-gray-200 dark:border-gray-600 transition-colors">Good</button>
                            <button type="button" @click="cond='damaged'"
                                    :class="cond==='damaged' ? 'bg-amber-500 text-white' : 'bg-gray-100 dark:bg-gray-700 text-gray-500 hover:bg-amber-50'"
                                    class="text-[10px] font-bold px-2 py-1 border border-r-0 border-gray-200 dark:border-gray-600 transition-colors">Dmgd</button>
                            <button type="button" @click="cond='missing'"
                                    :class="cond==='missing' ? 'bg-red-500 text-white' : 'bg-gray-100 dark:bg-gray-700 text-gray-500 hover:bg-red-50'"
                                    class="text-[10px] font-bold px-2 py-1 rounded-r-lg border border-gray-200 dark:border-gray-600 transition-colors">Miss</button>
                        </div>
                    </td>
                    <td class="max-w-[180px]">
                        <span x-show="!e" class="text-xs text-gray-500 dark:text-gray-400">{{ $auditItem->notes ?? '—' }}</span>
                        <input x-show="e" x-cloak type="text" x-model="notes" @keydown.enter.prevent="save()" placeholder="Notes…" class="form-input text-sm w-full">
                    </td>
                    <td>
                        @if($isUnchecked)
                        <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-gray-100 text-gray-500 dark:bg-gray-700 dark:text-gray-400">Unchecked</span>
                        @else
                        <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400">✓ Checked</span>
                        @endif
                    </td>
                    @if($stockAudit->status === 'in_progress')
                    <td class="text-right">
                        <div class="flex items-center justify-end gap-1.5">
                            <button x-show="!e" @click="e=true"
                                    class="text-[11px] font-bold px-2.5 py-1.5 rounded-lg bg-gray-50 dark:bg-white/5 text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-white/10 transition-colors">
                                Edit
                            </button>
                            <button x-show="e" x-cloak @click="allGood()"
                                    title="Set as expected quantity, good condition"
                                    class="text-[11px] font-bold px-2 py-1.5 rounded-lg bg-emerald-50 dark:bg-emerald-900/20 text-emerald-700 dark:text-emerald-400 hover:bg-emerald-100 transition-colors">
                                ✓ All Good
                            </button>
                            <button x-show="e" x-cloak @click="save()" :disabled="saving"
                                    class="text-[11px] font-bold px-2.5 py-1.5 rounded-lg text-white disabled:opacity-50 transition-colors"
                                    style="background:var(--primary)">
                                <span x-show="!saving">Save</span>
                                <span x-show="saving">…</span>
                            </button>
                            <button x-show="e" x-cloak @click="e=false"
                                    class="text-[11px] text-gray-400 hover:text-gray-600 transition-colors">
                                ×
                            </button>
                        </div>
                    </td>
                    @endif
                </tr>
                @empty
                <tr><td colspan="7" class="text-center py-10 text-gray-400 text-sm">No items match this filter.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
