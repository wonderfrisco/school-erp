@php $currency = current_school()?->currency() ?? 'GHS'; @endphp
<div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="school-table">
            <thead>
                <tr>
                    <th>Borrower</th>
                    <th>Book</th>
                    <th>Due Date</th>
                    <th class="text-right">Fine</th>
                    @if($tab === 'waived')<th>Reason</th>@endif
                    @if($tab === 'unpaid')<th class="text-right">Actions</th>@endif
                </tr>
            </thead>
            <tbody>
                @forelse($rows as $r)
                <tr data-fine-row="{{ $r->id }}">
                    <td>
                        <p class="text-sm font-medium text-gray-900 dark:text-white">{{ $r->student?->full_name ?? $r->staff?->full_name ?? '—' }}</p>
                        <span class="text-[10px] font-bold px-1.5 py-0.5 rounded-full {{ $r->borrower_type === 'staff' ? 'bg-purple-100 text-purple-700 dark:bg-purple-900/30 dark:text-purple-400' : 'bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-400' }}">{{ ucfirst($r->borrower_type) }}</span>
                    </td>
                    <td class="text-sm text-gray-600 dark:text-gray-300">{{ $r->book?->title ?? '—' }}</td>
                    <td class="text-xs text-gray-400">{{ $r->due_date?->format('d M Y') }}</td>
                    <td class="text-right font-bold {{ $tab === 'unpaid' ? 'text-red-500' : ($tab === 'collected' ? 'text-emerald-600' : 'text-amber-500') }}">{{ $currency }} {{ number_format($r->fine_amount, 2) }}</td>
                    @if($tab === 'waived')
                    <td class="text-xs text-gray-500 dark:text-gray-400">{{ $r->fine_waiver_reason ?? '—' }}</td>
                    @endif
                    @if($tab === 'unpaid')
                    <td class="text-right">
                        <div class="flex items-center justify-end gap-1.5">
                            <button type="button" onclick="window.finesPage && window.finesPage.payOne({{ $r->id }})"
                                    class="text-[11px] font-bold px-3 py-1.5 rounded-lg bg-emerald-50 dark:bg-emerald-900/20 text-emerald-600 dark:text-emerald-400 hover:bg-emerald-100 dark:hover:bg-emerald-900/30 transition-colors">
                                Pay
                            </button>
                            @can('manage_fines')
                            <button type="button" onclick="window.finesPage && window.finesPage.waiveOne({{ $r->id }})"
                                    class="text-[11px] font-bold px-3 py-1.5 rounded-lg bg-amber-50 dark:bg-amber-900/20 text-amber-600 dark:text-amber-400 hover:bg-amber-100 dark:hover:bg-amber-900/30 transition-colors">
                                Waive
                            </button>
                            @endcan
                        </div>
                    </td>
                    @endif
                </tr>
                @empty
                <tr><td colspan="6" class="text-center py-10 text-gray-400 text-sm">No {{ $tab }} fines</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($rows->hasPages())
    <div class="px-4 sm:px-6 py-4 border-t border-gray-100 dark:border-white/[0.06]">{{ $rows->links() }}</div>
    @endif
</div>
