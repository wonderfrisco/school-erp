<div class="space-y-2">
    @forelse($overdue as $b)
    @php
        $tier = $b->days_overdue >= 30 ? 'severe' : ($b->days_overdue >= 7 ? 'moderate' : 'mild');
        $tierClasses = [
            'severe' => 'border-l-4 border-l-red-600',
            'moderate' => 'border-l-4 border-l-orange-400',
            'mild' => 'border-l-4 border-l-amber-300',
        ][$tier];
        $daysBadge = [
            'severe' => 'bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-400',
            'moderate' => 'bg-orange-100 text-orange-700 dark:bg-orange-900/30 dark:text-orange-400',
            'mild' => 'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400',
        ][$tier];
    @endphp
    <div class="flex items-center gap-3 bg-white dark:bg-gray-800 border border-gray-100 dark:border-white/[0.06] shadow-sm hover:shadow-md rounded-xl px-4 py-3 transition-shadow {{ $tierClasses }}" data-borrowing-row="{{ $b->id }}">
        <div class="w-9 h-9 rounded-lg flex items-center justify-center flex-shrink-0 bg-red-50 dark:bg-red-900/20">
            <svg class="w-4 h-4 text-red-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        </div>
        <div class="flex-1 min-w-0">
            <p class="text-sm font-semibold text-gray-900 dark:text-white truncate">{{ $b->book?->title ?? '—' }}</p>
            <p class="text-[11px] text-gray-400 mt-0.5">
                {{ $b->student?->full_name ?? $b->staff?->full_name ?? '—' }} · Due {{ $b->due_date?->format('d M Y') }}
                @if($b->book?->barcode)<span class="font-mono text-gray-300 dark:text-gray-600"> · {{ $b->book->barcode }}</span>@endif
                @if($b->overdue_sms_sent_at)
                <span class="inline-flex items-center gap-0.5 text-emerald-600 dark:text-emerald-400 font-semibold ml-1">
                    <svg class="w-2.5 h-2.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                    Notified
                </span>
                @endif
            </p>
        </div>
        <span class="text-[10px] font-bold px-2 py-0.5 rounded-full flex-shrink-0 {{ $daysBadge }}">{{ $b->days_overdue }}d overdue</span>
        <span class="text-xs font-semibold text-gray-600 dark:text-gray-300 flex-shrink-0 w-20 text-right">{{ school_currency() }} {{ number_format($b->current_fine, 2) }}</span>
        <div class="flex items-center gap-1 flex-shrink-0">
            @can('manage_books')
            <button type="button" title="Waive Fine" onclick="window.overduePage && window.overduePage.waiveOne({{ $b->id }})"
                    class="w-8 h-8 rounded-lg flex items-center justify-center text-gray-400 hover:text-amber-600 hover:bg-amber-50 dark:hover:bg-amber-900/20 transition-colors">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </button>
            @endcan
            @can('issue_books')
            <button type="button" onclick="window.overduePage && window.overduePage.returnOne({{ $b->id }}, this)"
                    class="inline-flex items-center gap-1.5 text-xs font-bold px-3.5 py-2 rounded-lg bg-emerald-500 hover:bg-emerald-600 text-white shadow-sm transition-colors disabled:opacity-50 whitespace-nowrap">
                <svg class="w-3.5 h-3.5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                Return
            </button>
            @endcan
        </div>
    </div>
    @empty
    <div class="bg-white dark:bg-gray-800 border border-gray-100 dark:border-white/[0.06] rounded-2xl p-12 text-center">
        <div class="w-12 h-12 rounded-2xl flex items-center justify-center mx-auto mb-3 bg-emerald-50">
            <svg class="w-6 h-6 text-emerald-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        </div>
        <p class="text-sm font-semibold text-gray-600 dark:text-gray-300">No overdue books</p>
        <p class="text-xs text-gray-400 mt-1">Everything's on time. 🎉</p>
    </div>
    @endforelse
</div>
@if($overdue->hasPages())
<div class="mt-4">{{ $overdue->links() }}</div>
@endif
