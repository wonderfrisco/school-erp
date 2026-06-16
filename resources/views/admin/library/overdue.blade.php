@extends('layouts.app')
@section('page_title','Overdue Books')
@section('breadcrumb')
    <a href="{{ route('admin.library.index') }}" class="hover:text-primary-600">Library</a>
    <span class="mx-2">/</span><span>Overdue</span>
@endsection
@section('content')
<div class="space-y-6">
    <h1 class="text-2xl font-bold text-red-600">Overdue Books</h1>
    <div class="card p-0 overflow-hidden">
        <table class="school-table">
            <thead><tr><th>Book</th><th>Borrower</th><th>Due Date</th><th class="text-center">Days Overdue</th><th class="text-right">Fine ({{ school_currency() }})</th><th>Actions</th></tr></thead>
            <tbody>
                @forelse($overdue as $b)
                <tr>
                    <td><p class="font-medium">{{ $b->book?->title }}</p></td>
                    <td class="text-sm">{{ $b->student?->full_name ?? $b->staff?->full_name }}</td>
                    <td class="text-sm text-red-600 font-medium">{{ $b->due_date?->format('d/m/Y') }}</td>
                    <td class="text-center font-bold text-red-600">{{ $b->days_overdue }}</td>
                    <td class="text-right font-semibold text-orange-600">{{ number_format($b->current_fine, 2) }}</td>
                    <td>
                        <form method="POST" action="{{ route('admin.library.return',$b) }}">
                            @csrf @method('PATCH')
                            <button type="submit" class="btn-success text-xs">Return & Collect Fine</button>
                        </form>
                    </td>
                </tr>
                @empty
                <tr><td colspan="6" class="text-center py-8 text-gray-400">✓ No overdue books.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
