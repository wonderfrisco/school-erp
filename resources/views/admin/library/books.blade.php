@extends('layouts.app')
@section('page_title','Book Catalog')
@section('breadcrumb')
    <a href="{{ route('admin.library.index') }}" class="hover:text-primary-600">Library</a>
    <span class="mx-2">/</span><span>Catalog</span>
@endsection
@section('content')
<div class="space-y-6">
    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-bold">Book Catalog</h1>
        <a href="{{ route('admin.library.index') }}" class="btn-secondary">← Back</a>
    </div>
    <div class="card py-3">
        <form method="GET" class="flex gap-3">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Search title, author, ISBN…" class="form-input flex-1">
            <button type="submit" class="btn-primary">Search</button>
        </form>
    </div>
    <div class="card p-0 overflow-hidden">
        <table class="school-table">
            <thead><tr><th>Title</th><th>Author</th><th>ISBN</th><th>Category</th><th class="text-center">Qty</th><th>Shelf</th></tr></thead>
            <tbody>
                @forelse($books as $book)
                <tr>
                    <td class="font-medium">{{ $book->title }}</td>
                    <td class="text-sm">{{ $book->author }}</td>
                    <td class="font-mono text-xs">{{ $book->isbn ?? '—' }}</td>
                    <td class="text-sm text-gray-500">{{ $book->category ?? '—' }}</td>
                    <td class="text-center font-semibold">{{ $book->quantity }}</td>
                    <td class="text-sm text-gray-500">{{ $book->shelf_location ?? '—' }}</td>
                </tr>
                @empty
                <tr><td colspan="6" class="text-center py-8 text-gray-400">No books in catalog.</td></tr>
                @endforelse
            </tbody>
        </table>
        @if($books->hasPages())<div class="px-6 py-4 border-t">{{ $books->withQueryString()->links() }}</div>@endif
    </div>
</div>
@endsection
