@extends('student.layout')
@section('page_title', 'My Library')

@section('content')
<div style="display:flex;flex-direction:column;gap:20px;max-width:720px">

    <div style="display:flex;align-items:center;justify-content:space-between">
        <h1 style="font-size:20px;font-weight:800;color:#111827">My Library</h1>
        <a href="{{ route('student.library.catalogue') }}" style="font-size:11px;font-weight:600;padding:6px 14px;border-radius:8px;background:var(--primary-soft);color:var(--primary);text-decoration:none">Browse Catalogue</a>
    </div>

    {{-- Stats --}}
    <div style="display:grid;grid-template-columns:repeat(3, 1fr);gap:10px">
        <div style="background:#fff;border:1px solid rgba(0,0,0,.06);border-radius:12px;padding:16px;text-align:center">
            <p style="font-size:24px;font-weight:900;color:var(--primary)">{{ $currentBooks->count() }}</p>
            <p style="font-size:10px;font-weight:600;color:#9ca3af">Currently Borrowed</p>
        </div>
        <div style="background:#fff;border:1px solid rgba(0,0,0,.06);border-radius:12px;padding:16px;text-align:center">
            <p style="font-size:24px;font-weight:900;color:#3b82f6">{{ $totalBorrowed }}</p>
            <p style="font-size:10px;font-weight:600;color:#9ca3af">Total Borrowed</p>
        </div>
        <div style="background:#fff;border:1px solid rgba(0,0,0,.06);border-radius:12px;padding:16px;text-align:center">
            <p style="font-size:24px;font-weight:900;color:{{ $unpaidFines > 0 ? '#ef4444' : '#059669' }}">{{ number_format($unpaidFines, 2) }}</p>
            <p style="font-size:10px;font-weight:600;color:#9ca3af">Unpaid Fines</p>
        </div>
    </div>

    {{-- Current Books --}}
    <div>
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:10px">
            <h2 style="font-size:14px;font-weight:700;color:#111827">Currently Borrowed</h2>
            <a href="{{ route('student.library.history') }}" style="font-size:10px;font-weight:600;color:var(--primary);text-decoration:none">View History &rarr;</a>
        </div>

        @forelse($currentBooks as $b)
        @php
            $isOverdue = $b->is_overdue;
            $daysLeft = now()->diffInDays($b->due_date, false);
        @endphp
        <div style="display:flex;align-items:center;gap:14px;background:#fff;border:1px solid rgba(0,0,0,.06);border-radius:12px;padding:14px 16px;margin-bottom:8px;border-left:4px solid {{ $isOverdue ? '#ef4444' : ($daysLeft <= 2 ? '#f59e0b' : 'var(--primary)') }}">
            <div style="width:40px;height:40px;border-radius:10px;background:{{ $isOverdue ? '#fef2f2' : '#eff6ff' }};display:flex;align-items:center;justify-content:center;flex-shrink:0">
                <svg style="width:18px;height:18px;color:{{ $isOverdue ? '#ef4444' : '#3b82f6' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
            </div>
            <div style="flex:1;min-width:0">
                <p style="font-size:13px;font-weight:700;color:#111827;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">{{ $b->book?->title ?? 'Unknown' }}</p>
                <p style="font-size:10px;color:#9ca3af;margin-top:2px">{{ $b->book?->author }} · Borrowed {{ $b->borrowed_date?->format('d M') }}</p>
            </div>
            <div style="text-align:right;flex-shrink:0">
                @if($isOverdue)
                <p style="font-size:11px;font-weight:700;color:#ef4444">{{ $b->days_overdue }}d overdue</p>
                @elseif($daysLeft <= 2)
                <p style="font-size:11px;font-weight:700;color:#f59e0b">Due in {{ $daysLeft }}d</p>
                @else
                <p style="font-size:11px;font-weight:600;color:#059669">Due {{ $b->due_date?->format('d M') }}</p>
                @endif
                @if($b->renewed_count > 0)
                <p style="font-size:8px;color:#9ca3af;margin-top:2px">Renewed {{ $b->renewed_count }}x</p>
                @endif
            </div>
        </div>
        @empty
        <div style="background:#fff;border:1px solid rgba(0,0,0,.06);border-radius:12px;padding:40px;text-align:center">
            <svg style="width:32px;height:32px;color:#e5e7eb;margin:0 auto 8px" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
            <p style="font-size:13px;font-weight:600;color:#6b7280">No books currently borrowed</p>
            <a href="{{ route('student.library.catalogue') }}" style="font-size:11px;color:var(--primary);text-decoration:none;margin-top:6px;display:inline-block">Browse the catalogue &rarr;</a>
        </div>
        @endforelse
    </div>
</div>
@endsection
