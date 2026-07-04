<div class="space-y-2">
    @forelse($active as $b)
    @php $isOverdue = $b->due_date < today(); @endphp
    <div class="flex items-center gap-3 bg-white dark:bg-gray-800 border border-gray-100 dark:border-white/[0.06] shadow-sm hover:shadow-md rounded-xl px-4 py-3 transition-shadow {{ $isOverdue ? 'border-l-4 border-l-red-500' : '' }}" data-borrowing-row="{{ $b->id }}">
        <input type="checkbox" data-return-checkbox="{{ $b->id }}" onchange="window.returnBookPage && window.returnBookPage.toggleSelect({{ $b->id }}, this.checked)" class="rounded border-gray-300 flex-shrink-0">
        <div class="w-9 h-9 rounded-lg flex items-center justify-center flex-shrink-0 {{ $isOverdue ? 'bg-red-50 dark:bg-red-900/20' : 'bg-blue-50 dark:bg-blue-900/20' }}">
            <svg class="w-4 h-4 {{ $isOverdue ? 'text-red-500' : 'text-blue-500' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253"/></svg>
        </div>
        <div class="flex-1 min-w-0">
            <p class="text-sm font-semibold text-gray-900 dark:text-white truncate">{{ $b->book?->title ?? '—' }}</p>
            <p class="text-[11px] text-gray-400 mt-0.5">
                {{ $b->student?->full_name ?? $b->staff?->full_name ?? '—' }} · Due {{ $b->due_date?->format('d M Y') }}
                @if($isOverdue)<span class="text-red-500 font-semibold"> (Overdue)</span>@endif
                @if($b->book?->barcode)<span class="font-mono text-gray-300 dark:text-gray-600"> · {{ $b->book->barcode }}</span>@endif
            </p>
        </div>
        <div class="w-32 flex-shrink-0">
            <select class="form-input text-xs py-1.5" data-condition-select>
                <option value="">Condition…</option>
                <option value="good">Good</option>
                <option value="fair">Fair</option>
                <option value="damaged">Damaged</option>
                <option value="lost">Lost</option>
            </select>
        </div>
        <button type="button"
                onclick="window.returnBookPage && window.returnBookPage.returnOne({{ $b->id }}, this)"
                class="inline-flex items-center gap-1.5 text-xs font-bold px-4 py-2 rounded-lg bg-emerald-500 hover:bg-emerald-600 text-white shadow-sm transition-colors disabled:opacity-50 flex-shrink-0 whitespace-nowrap">
            <svg class="w-3.5 h-3.5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
            Return
        </button>
    </div>
    @empty
    <div class="bg-white dark:bg-gray-800 border border-gray-100 dark:border-white/[0.06] rounded-2xl p-12 text-center">
        <div class="w-12 h-12 rounded-2xl flex items-center justify-center mx-auto mb-3 bg-emerald-50">
            <svg class="w-6 h-6 text-emerald-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        </div>
        <p class="text-sm font-semibold text-gray-600 dark:text-gray-300">No active borrowings</p>
        <p class="text-xs text-gray-400 mt-1">Everything's been returned.</p>
    </div>
    @endforelse
</div>
@if($active->hasPages())
<div class="mt-4">{{ $active->links() }}</div>
@endif
