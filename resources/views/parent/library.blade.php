@extends('parent.layout')
@section('page_title', 'Ward Library')

@section('content')
@php $currency = current_school()?->currency() ?? 'GHS'; @endphp
<div class="space-y-5 max-w-3xl">

    <div>
        <h1 style="font-size:18px;font-weight:800;color:#111827">Library</h1>
        <p style="font-size:11px;color:#9ca3af">{{ $student->full_name }} · {{ $student->class?->name }}</p>
    </div>

    {{-- Fines Alert --}}
    @if($unpaidFines > 0)
    <div style="padding:12px 16px;background:#fef2f2;border:1px solid #fecaca;border-radius:10px;display:flex;align-items:center;gap:10px">
        <svg style="width:18px;height:18px;color:#ef4444;flex-shrink:0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L4.082 16.5c-.77.833.192 2.5 1.732 2.5z"/></svg>
        <div>
            <p style="font-size:12px;font-weight:700;color:#dc2626">Unpaid Library Fines: {{ $currency }} {{ number_format($unpaidFines, 2) }}</p>
            <p style="font-size:10px;color:#ef4444;margin-top:2px">Your ward has outstanding library fines. Please contact the school.</p>
        </div>
    </div>
    @endif

    {{-- Currently Borrowed --}}
    <div class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden">
        <div class="px-5 py-3.5 border-b border-slate-50">
            <h3 class="text-xs font-bold text-slate-400 uppercase tracking-widest">Currently Borrowed ({{ $currentBooks->count() }})</h3>
        </div>
        @forelse($currentBooks as $b)
        @php $isOverdue = $b->is_overdue; @endphp
        <div class="flex items-center gap-3 px-5 py-3 border-b border-slate-50 last:border-0">
            <div style="width:32px;height:32px;border-radius:8px;display:flex;align-items:center;justify-content:center;flex-shrink:0;{{ $isOverdue ? 'background:#fef2f2' : 'background:#eff6ff' }}">
                <svg style="width:14px;height:14px;color:{{ $isOverdue ? '#ef4444' : '#3b82f6' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253"/></svg>
            </div>
            <div class="flex-1 min-w-0">
                <p class="text-sm font-semibold text-slate-900 truncate">{{ $b->book?->title ?? '—' }}</p>
                <p class="text-[10px] text-slate-400">{{ $b->book?->author }} · Due {{ $b->due_date?->format('d M Y') }}</p>
            </div>
            @if($isOverdue)
            <span class="text-[10px] font-bold px-2 py-0.5 rounded-lg bg-red-50 text-red-600">{{ $b->days_overdue }}d overdue</span>
            @else
            <span class="text-[10px] font-bold px-2 py-0.5 rounded-lg bg-blue-50 text-blue-600">Active</span>
            @endif
        </div>
        @empty
        <div class="px-5 py-8 text-center text-xs text-slate-400">No books currently borrowed</div>
        @endforelse
    </div>

    {{-- History --}}
    <div class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden">
        <div class="px-5 py-3.5 border-b border-slate-50">
            <h3 class="text-xs font-bold text-slate-400 uppercase tracking-widest">Recent History</h3>
        </div>
        @forelse($history->take(10) as $b)
        <div class="flex items-center gap-3 px-5 py-2.5 border-b border-slate-50 last:border-0 text-xs">
            <span class="font-semibold text-slate-700 flex-1 truncate">{{ $b->book?->title ?? '—' }}</span>
            <span class="text-slate-400">{{ $b->borrowed_date?->format('d M') }}</span>
            @if($b->returned_date)
            <span class="font-semibold text-emerald-600 text-[10px]">Returned</span>
            @elseif($b->is_overdue)
            <span class="font-semibold text-red-500 text-[10px]">Overdue</span>
            @else
            <span class="font-semibold text-blue-500 text-[10px]">Borrowed</span>
            @endif
        </div>
        @empty
        <div class="px-5 py-6 text-center text-xs text-slate-400">No borrowing history</div>
        @endforelse
    </div>
</div>
@endsection
