@php
$typeBadge = [
    'student'    => 'bg-blue-50 dark:bg-blue-900/20 text-blue-700 dark:text-blue-400',
    'staff'      => 'bg-purple-50 dark:bg-purple-900/20 text-purple-700 dark:text-purple-400',
    'department' => 'bg-teal-50 dark:bg-teal-900/20 text-teal-700 dark:text-teal-400',
];
$statusBadge = [
    'approved' => 'bg-emerald-50 dark:bg-emerald-900/20 text-emerald-700 dark:text-emerald-400',
    'pending'  => 'bg-amber-50 dark:bg-amber-900/20 text-amber-700 dark:text-amber-400',
    'rejected' => 'bg-red-50 dark:bg-red-900/20 text-red-700 dark:text-red-400',
];
@endphp
<table class="school-table">
    <thead>
        <tr>
            <th>Item</th>
            <th>Recipient</th>
            <th>Type</th>
            <th class="text-center">Qty</th>
            <th>Status</th>
            <th>Batch</th>
            <th>Purpose</th>
            <th>Date</th>
            <th>Issued By</th>
        </tr>
    </thead>
    <tbody>
        @forelse($issuances as $iss)
        <tr class="group">
            <td>
                <p class="font-semibold text-gray-900 dark:text-white text-sm">{{ $iss->item?->name ?? '—' }}</p>
                <p class="text-[11px] text-gray-400">{{ $iss->item?->unit_of_measurement }}</p>
            </td>
            <td>
                <p class="text-sm font-medium text-gray-800 dark:text-gray-200">{{ $iss->recipient_name }}</p>
            </td>
            <td>
                <span class="inline-flex items-center text-[11px] font-bold px-2 py-0.5 rounded-full {{ $typeBadge[$iss->recipient_type] ?? 'bg-gray-50 text-gray-500' }}">
                    {{ ucfirst($iss->recipient_type) }}
                </span>
            </td>
            <td class="text-center">
                <span class="font-bold text-gray-900 dark:text-white">{{ $iss->quantity_issued }}</span>
            </td>
            <td>
                <span class="inline-flex items-center gap-1 text-[11px] font-bold px-2 py-0.5 rounded-full {{ $statusBadge[$iss->status] ?? 'bg-gray-50 text-gray-500' }}">
                    @if($iss->status === 'approved')
                        <svg class="w-2.5 h-2.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                    @elseif($iss->status === 'pending')
                        <svg class="w-2.5 h-2.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    @else
                        <svg class="w-2.5 h-2.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    @endif
                    {{ ucfirst($iss->status) }}
                </span>
                @if($iss->status === 'approved' && $iss->approvedBy)
                <p class="text-[10px] text-gray-400 mt-0.5">by {{ $iss->approvedBy->name }}</p>
                @endif
            </td>
            <td>
                @if($iss->batch)
                    <a href="{{ route('admin.inventory.batches', $iss->item) }}" class="text-xs font-mono text-primary-600 dark:text-primary-400 hover:underline">
                        {{ $iss->batch->batch_number }}
                    </a>
                @elseif($iss->status === 'pending')
                    <span class="text-[11px] text-amber-500 italic">Awaiting</span>
                @else
                    <span class="text-gray-300 dark:text-gray-600">—</span>
                @endif
            </td>
            <td class="max-w-[180px]">
                @if($iss->purpose)
                    <p class="text-sm text-gray-600 dark:text-gray-400 truncate" title="{{ $iss->purpose }}">{{ $iss->purpose }}</p>
                @else
                    <span class="text-gray-300 dark:text-gray-600">—</span>
                @endif
            </td>
            <td class="text-sm text-gray-600 dark:text-gray-400 whitespace-nowrap">{{ $iss->issued_date?->format('d/m/Y') }}</td>
            <td class="text-sm text-gray-500 dark:text-gray-400">{{ $iss->issuedBy?->name }}</td>
        </tr>
        @empty
        <tr>
            <td colspan="9" class="text-center py-12">
                <div class="flex flex-col items-center gap-2">
                    <svg class="w-10 h-10 text-gray-200 dark:text-gray-700" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                    <p class="text-sm text-gray-400">No issuances match your filters.</p>
                </div>
            </td>
        </tr>
        @endforelse
    </tbody>
</table>
@if($issuances->hasPages())
<div class="px-6 py-4 border-t border-gray-100 dark:border-white/[0.06]">{{ $issuances->links() }}</div>
@endif
