@php $currency = current_school()?->currency() ?? 'GHS'; @endphp
<div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="school-table">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Item</th>
                    <th>Category</th>
                    <th>Batch No.</th>
                    <th>Vendor / Supplier</th>
                    <th class="text-center">Received</th>
                    <th class="text-center">Remaining</th>
                    <th class="text-right">Unit Cost</th>
                    <th class="text-right">Total Cost</th>
                </tr>
            </thead>
            <tbody>
                @forelse($batches as $b)
                @php
                    $utilPct = $b->quantity_received > 0 ? round($b->quantity_remaining / $b->quantity_received * 100) : 0;
                    $missingCost = (float)$b->unit_cost === 0.0 && (float)$b->total_cost === 0.0;
                @endphp
                <tr>
                    <td class="text-xs text-gray-500 dark:text-gray-400 whitespace-nowrap">{{ $b->received_date?->format('d M Y') }}</td>
                    <td>
                        <p class="font-semibold text-sm text-gray-900 dark:text-white">{{ $b->item?->name ?? '—' }}</p>
                        <p class="text-[11px] text-gray-400">{{ $b->item?->unit_of_measurement }}</p>
                    </td>
                    <td class="text-xs text-gray-500 dark:text-gray-400">{{ $b->item?->category?->name ?? '—' }}</td>
                    <td class="font-mono text-xs text-gray-500 dark:text-gray-400">{{ $b->batch_number }}</td>
                    <td class="text-xs text-gray-600 dark:text-gray-400">
                        @if($b->vendor)
                            <span class="font-medium text-gray-800 dark:text-gray-200">{{ $b->vendor->name }}</span>
                        @elseif($b->supplier_name)
                            {{ $b->supplier_name }}
                        @else
                            <span class="text-gray-300 dark:text-gray-600">—</span>
                        @endif
                    </td>
                    <td class="text-center font-semibold text-gray-900 dark:text-white">{{ number_format($b->quantity_received) }}</td>
                    <td class="text-center">
                        <div class="flex flex-col items-center gap-1">
                            <span class="text-sm font-semibold {{ $b->quantity_remaining <= 0 ? 'text-gray-400' : 'text-gray-800 dark:text-gray-200' }}">
                                {{ number_format($b->quantity_remaining) }}
                            </span>
                            <div class="w-16 h-1 bg-gray-100 dark:bg-gray-700 rounded-full overflow-hidden">
                                <div class="h-full rounded-full {{ $utilPct <= 20 ? 'bg-red-400' : ($utilPct <= 50 ? 'bg-amber-400' : 'bg-emerald-400') }}"
                                     style="width:{{ $utilPct }}%"></div>
                            </div>
                            <span class="text-[10px] text-gray-400">{{ $utilPct }}% left</span>
                        </div>
                    </td>
                    <td class="text-right text-xs text-gray-600 dark:text-gray-400">
                        @if($missingCost)
                            <span class="text-[11px] font-semibold text-red-400 italic">No cost data</span>
                        @else
                            {{ $currency }} {{ number_format((float)$b->unit_cost, 2) }}
                        @endif
                    </td>
                    <td class="text-right font-semibold">
                        @if($missingCost)
                            <span class="text-red-400 text-xs italic">—</span>
                        @else
                            <span style="color:var(--primary)">{{ $currency }} {{ number_format((float)$b->total_cost, 2) }}</span>
                        @endif
                    </td>
                </tr>
                @empty
                <tr><td colspan="9" class="text-center py-12">
                    <svg class="w-10 h-10 text-gray-200 dark:text-gray-700 mx-auto mb-2" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                    <p class="text-sm text-gray-400">No purchases match this filter.</p>
                </td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($batches->hasPages())
    <div class="px-4 sm:px-6 py-4 border-t border-gray-100 dark:border-white/[0.06]">{{ $batches->links() }}</div>
    @endif
</div>
