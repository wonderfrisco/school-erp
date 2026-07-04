@extends('layouts.app')
@section('page_title', $student->full_name . ' — Library History')
@section('breadcrumb')<a href="{{ route('admin.library.index') }}" style="color:var(--primary)">Library</a><span class="mx-2">/</span><span>{{ $student->full_name }}</span>@endsection

@section('content')
<div class="space-y-5">

<div style="display:flex;align-items:center;justify-content:space-between">
    <div>
        <h1 style="font-size:20px;font-weight:800;color:#111827">{{ $student->full_name }}</h1>
        <p style="font-size:12px;color:#9ca3af">{{ $student->class?->name }} · Library Borrowing History</p>
    </div>
    <a href="{{ route('admin.library.index') }}" style="font-size:11px;font-weight:600;color:#6b7280;text-decoration:none">&larr; Back</a>
</div>

{{-- Stats --}}
<div style="display:grid;grid-template-columns:repeat(auto-fill, minmax(130px, 1fr));gap:10px">
    @foreach([
        ['Total Borrowed', $history['totalBorrowed'], 'var(--primary)'],
        ['Currently Out', $history['currentlyBorrowed'], '#3b82f6'],
        ['Late Returns', $history['lateReturns'], '#f59e0b'],
        ['Total Fines', number_format($history['totalFines'], 2), '#ef4444'],
        ['Unpaid Fines', number_format($history['unpaidFines'], 2), '#ef4444'],
    ] as [$label, $value, $color])
    <div class="card" style="padding:14px;text-align:center">
        <p style="font-size:22px;font-weight:900;color:{{ $color }}">{{ $value }}</p>
        <p style="font-size:9px;font-weight:600;color:#9ca3af">{{ $label }}</p>
    </div>
    @endforeach
</div>

{{-- History --}}
<div class="card" style="padding:0;overflow:hidden">
    <table class="school-table">
        <thead><tr><th>Book</th><th>Borrowed</th><th>Due</th><th>Returned</th><th>Fine</th><th>Status</th></tr></thead>
        <tbody>
            @forelse($history['borrows'] as $b)
            <tr>
                <td style="font-weight:600">{{ $b->book?->title ?? '—' }}</td>
                <td style="font-size:11px">{{ $b->borrowed_date?->format('d M Y') }}</td>
                <td style="font-size:11px">{{ $b->due_date?->format('d M Y') }}</td>
                <td style="font-size:11px">{{ $b->returned_date?->format('d M Y') ?? '—' }}</td>
                <td>
                    @if($b->fine_amount > 0)
                    <span style="font-weight:700;color:{{ $b->fine_paid || $b->fine_waived ? '#059669' : '#ef4444' }}">{{ number_format($b->fine_amount, 2) }}</span>
                    @if($b->fine_waived)<span style="font-size:8px;color:#9ca3af"> (waived)</span>@endif
                    @if($b->fine_paid)<span style="font-size:8px;color:#059669"> (paid)</span>@endif
                    @else — @endif
                </td>
                <td>
                    @if(!$b->returned_date && $b->is_overdue)
                    <span style="font-size:10px;font-weight:600;padding:2px 6px;border-radius:6px;background:#fef2f2;color:#ef4444">Overdue</span>
                    @elseif(!$b->returned_date)
                    <span style="font-size:10px;font-weight:600;padding:2px 6px;border-radius:6px;background:#eff6ff;color:#3b82f6">Borrowed</span>
                    @else
                    <span style="font-size:10px;font-weight:600;padding:2px 6px;border-radius:6px;background:#ecfdf5;color:#059669">Returned</span>
                    @endif
                </td>
            </tr>
            @empty
            <tr><td colspan="6" style="text-align:center;padding:30px;color:#9ca3af">No borrowing history</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
</div>
@endsection
