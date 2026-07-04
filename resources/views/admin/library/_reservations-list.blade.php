<div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="school-table">
            <thead>
                <tr>
                    <th>Book</th>
                    <th>Student</th>
                    <th>Status</th>
                    <th>Requested</th>
                    <th>Expires</th>
                    <th class="text-right">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($reservations as $r)
                @php $expiringSoon = $r->expires_at && now()->diffInHours($r->expires_at, true) <= 24 && $r->status === 'ready'; @endphp
                <tr data-reservation-row="{{ $r->id }}">
                    <td class="font-medium text-sm">{{ $r->book?->title ?? '—' }}</td>
                    <td class="text-sm">{{ $r->student?->full_name ?? '—' }}</td>
                    <td>
                        @if($r->status === 'ready')
                        <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400">Ready for Pickup</span>
                        @else
                        <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400">
                            Waiting @if($r->queue_position) · #{{ $r->queue_position }} in line @endif
                        </span>
                        @endif
                    </td>
                    <td class="text-xs text-gray-400">{{ $r->created_at?->format('d M Y') }}</td>
                    <td class="text-xs {{ $expiringSoon ? 'text-red-500 font-bold' : 'text-gray-400' }}">
                        {{ $r->expires_at?->format('d M Y, h:i A') ?? '—' }}
                        @if($expiringSoon)<span class="block">Expiring soon</span>@endif
                    </td>
                    <td class="text-right">
                        <div class="flex items-center justify-end gap-1.5">
                            @if($r->status === 'ready')
                            <button type="button" onclick="window.reservationsPage && window.reservationsPage.fulfillOne({{ $r->id }})"
                                    class="text-[11px] font-bold px-3 py-1.5 rounded-lg bg-emerald-500 hover:bg-emerald-600 text-white shadow-sm transition-colors">
                                Issue Book
                            </button>
                            @endif
                            <button type="button" onclick="window.reservationsPage && window.reservationsPage.cancelOne({{ $r->id }})"
                                    class="text-[11px] font-bold px-3 py-1.5 rounded-lg bg-red-50 dark:bg-red-900/20 text-red-600 dark:text-red-400 hover:bg-red-100 dark:hover:bg-red-900/30 transition-colors">
                                Cancel
                            </button>
                        </div>
                    </td>
                </tr>
                @empty
                <tr><td colspan="6" class="text-center py-10 text-gray-400 text-sm">No active reservations</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($reservations->hasPages())
    <div class="px-4 sm:px-6 py-4 border-t border-gray-100 dark:border-white/[0.06]">{{ $reservations->links() }}</div>
    @endif
</div>
