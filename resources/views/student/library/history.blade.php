@extends('student.layout')
@section('page_title', 'Borrowing History')

@section('content')
<div style="display:flex;flex-direction:column;gap:16px;max-width:720px">

    <div style="display:flex;align-items:center;justify-content:space-between">
        <h1 style="font-size:20px;font-weight:800;color:#111827">Borrowing History</h1>
        <a href="{{ route('student.library') }}" style="font-size:11px;font-weight:600;color:#6b7280;text-decoration:none">&larr; My Library</a>
    </div>

    @forelse($borrows as $b)
    <div style="display:flex;align-items:center;gap:12px;background:#fff;border:1px solid rgba(0,0,0,.06);border-radius:12px;padding:12px 16px">
        <div style="width:36px;height:36px;border-radius:8px;display:flex;align-items:center;justify-content:center;flex-shrink:0;{{ $b->returned_date ? 'background:#ecfdf5' : ($b->is_overdue ? 'background:#fef2f2' : 'background:#eff6ff') }}">
            @if($b->returned_date)
            <svg style="width:16px;height:16px;color:#059669" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4"/></svg>
            @elseif($b->is_overdue)
            <svg style="width:16px;height:16px;color:#ef4444" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            @else
            <svg style="width:16px;height:16px;color:#3b82f6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253"/></svg>
            @endif
        </div>
        <div style="flex:1;min-width:0">
            <p style="font-size:13px;font-weight:600;color:#111827;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">{{ $b->book?->title ?? 'Unknown' }}</p>
            <p style="font-size:10px;color:#9ca3af">{{ $b->borrowed_date?->format('d M Y') }} → {{ $b->returned_date?->format('d M Y') ?? 'Not returned' }}</p>
        </div>
        <div style="text-align:right;flex-shrink:0">
            @if($b->returned_date)
            <span style="font-size:9px;font-weight:600;padding:2px 6px;border-radius:6px;background:#ecfdf5;color:#059669">Returned</span>
            @elseif($b->is_overdue)
            <span style="font-size:9px;font-weight:600;padding:2px 6px;border-radius:6px;background:#fef2f2;color:#ef4444">Overdue</span>
            @else
            <span style="font-size:9px;font-weight:600;padding:2px 6px;border-radius:6px;background:#eff6ff;color:#3b82f6">Borrowed</span>
            @endif
            @if($b->fine_amount > 0)
            <p style="font-size:9px;font-weight:600;color:{{ $b->fine_paid || $b->fine_waived ? '#059669' : '#ef4444' }};margin-top:2px">Fine: {{ number_format($b->fine_amount, 2) }}</p>
            @endif
        </div>
    </div>
    @empty
    <div style="background:#fff;border:1px solid rgba(0,0,0,.06);border-radius:12px;padding:40px;text-align:center">
        <p style="font-size:13px;font-weight:600;color:#6b7280">No borrowing history yet</p>
    </div>
    @endforelse

    @if($borrows->hasPages())<div style="margin-top:8px">{{ $borrows->links() }}</div>@endif
</div>
@endsection
