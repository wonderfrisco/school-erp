@extends('layouts.app')
@section('page_title','Library')
@section('content')
<div class="space-y-6" x-data="{tab:'overview'}">
    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Library Management</h1>
        <div class="flex gap-2">
            <a href="{{ route('admin.library.overdue') }}" class="btn-secondary {{ $stats['overdue'] > 0 ? 'text-red-600 border-red-300' : '' }}">
                @if($stats['overdue'] > 0)⚠ @endif Overdue ({{ $stats['overdue'] }})
            </a>
        </div>
    </div>

    <div class="grid grid-cols-2 md:grid-cols-3 gap-4">
        <div class="card text-center"><p class="text-2xl font-bold text-blue-600">{{ number_format($stats['total_books']) }}</p><p class="text-xs text-gray-500 mt-1">Total Books</p></div>
        <div class="card text-center"><p class="text-2xl font-bold text-orange-600">{{ $stats['borrowed'] }}</p><p class="text-xs text-gray-500 mt-1">Currently Borrowed</p></div>
        <div class="card text-center"><p class="text-2xl font-bold text-red-600">{{ $stats['overdue'] }}</p><p class="text-xs text-gray-500 mt-1">Overdue</p></div>
    </div>

    <div class="card p-0 overflow-hidden">
        <div class="border-b border-gray-200 dark:border-gray-700 flex">
            @foreach(['overview'=>'Recent Activity','books'=>'Book Catalog','borrow'=>'Issue Book','return'=>'Return Book'] as $id=>$label)
            <button @click="tab='{{ $id }}'" :class="tab==='{{ $id }}'?'border-b-2 border-primary-600 text-primary-600':'text-gray-500'" class="px-5 py-3 text-sm font-medium whitespace-nowrap">{{ $label }}</button>
            @endforeach
        </div>

        {{-- Overview --}}
        <div x-show="tab==='overview'" class="overflow-x-auto">
            <table class="school-table">
                <thead><tr><th>Book</th><th>Borrower</th><th>Due Date</th><th>Status</th></tr></thead>
                <tbody>
                    @forelse($recentBorrowings as $b)
                    <tr>
                        <td><p class="font-medium">{{ $b->book?->title }}</p><p class="text-xs text-gray-400">{{ $b->book?->author }}</p></td>
                        <td class="text-sm">{{ $b->student?->full_name ?? $b->staff?->full_name }}</td>
                        <td class="text-sm {{ !$b->returned_date && $b->due_date < today() ? 'text-red-600 font-semibold' : '' }}">
                            {{ $b->due_date?->format('d/m/Y') }}
                        </td>
                        <td>
                            @if($b->returned_date) <span class="badge-green text-xs">Returned {{ $b->returned_date->format('d/m/Y') }}</span>
                            @elseif($b->due_date < today()) <span class="badge-red text-xs">Overdue</span>
                            @else <span class="badge-yellow text-xs">Active</span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="4" class="text-center py-6 text-gray-400">No borrowing activity yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Book Catalog --}}
        <div x-show="tab==='books'" x-cloak class="p-6">
            @can('manage_library')
            <div class="mb-4 p-4 bg-gray-50 dark:bg-gray-700/50 rounded-xl" x-data="{open:false}">
                <button @click="open=!open" class="text-sm font-medium text-primary-600">+ Add Book to Catalog</button>
                <div x-show="open" x-cloak class="mt-4">
                    <form method="POST" action="{{ route('admin.library.books.store') }}" class="grid grid-cols-2 gap-3">
                        @csrf
                        <div class="col-span-2"><label class="form-label">Title *</label><input type="text" name="title" required class="form-input w-full"></div>
                        <div><label class="form-label">Author *</label><input type="text" name="author" required class="form-input w-full"></div>
                        <div><label class="form-label">ISBN</label><input type="text" name="isbn" class="form-input w-full"></div>
                        <div><label class="form-label">Category</label><input type="text" name="category" class="form-input w-full" placeholder="e.g. Science, Literature"></div>
                        <div><label class="form-label">Qty *</label><input type="number" name="quantity" required min="1" value="1" class="form-input w-full"></div>
                        <div><label class="form-label">Shelf Location</label><input type="text" name="shelf_location" class="form-input w-full" placeholder="e.g. A1-S3"></div>
                        <div><label class="form-label">Publisher</label><input type="text" name="publisher" class="form-input w-full"></div>
                        <div><label class="form-label">Year Published</label><input type="number" name="year_published" min="1800" max="{{ date('Y') }}" class="form-input w-full"></div>
                        <div class="col-span-2 flex justify-end"><button type="submit" class="btn-primary">Add Book</button></div>
                    </form>
                </div>
            </div>
            @endcan
            <a href="{{ route('admin.library.books') }}" class="btn-secondary text-sm">View Full Catalog →</a>
        </div>

        {{-- Issue Book --}}
        <div x-show="tab==='borrow'" x-cloak class="p-6">
            @can('manage_library')
            <form method="POST" action="{{ route('admin.library.borrow') }}" class="grid grid-cols-2 gap-4">
                @csrf
                <div class="col-span-2"><label class="form-label">Book *</label>
                    <select name="book_id" required class="form-input w-full">
                        <option value="">Search book…</option>
                        @foreach(\App\Models\Book::where('quantity','>',0)->orderBy('title')->get() as $book)
                        <option value="{{ $book->id }}">{{ $book->title }} — {{ $book->author }}</option>
                        @endforeach
                    </select>
                </div>
                <div><label class="form-label">Borrower Type</label>
                    <select name="borrower_type" class="form-input w-full" x-model="borrowerType" x-data="{borrowerType:'student'}">
                        <option value="student">Student</option>
                        <option value="staff">Staff</option>
                    </select>
                </div>
                <div><label class="form-label">Borrower *</label>
                    <select name="borrower_id" required class="form-input w-full">
                        <option value="">Select…</option>
                        @foreach(\App\Models\Student::where('is_active',true)->orderBy('full_name')->get() as $s)
                        <option value="{{ $s->id }}">{{ $s->full_name }} ({{ $s->index_number }})</option>
                        @endforeach
                    </select>
                </div>
                <div><label class="form-label">Due Date *</label><input type="date" name="due_date" required min="{{ today()->addDay()->toDateString() }}" class="form-input w-full"></div>
                <div class="col-span-2 flex justify-end"><button type="submit" class="btn-primary">Issue Book</button></div>
            </form>
            @endcan
        </div>

        {{-- Return Book --}}
        <div x-show="tab==='return'" x-cloak class="p-6">
            @can('manage_library')
            <div class="space-y-3">
                @php $active = \App\Models\BookBorrowing::whereNull('returned_date')->with(['book','student','staff'])->orderBy('due_date')->take(20)->get(); @endphp
                @foreach($active as $b)
                <div class="flex items-center justify-between p-3 border border-gray-200 dark:border-gray-700 rounded-xl">
                    <div>
                        <p class="font-medium text-sm">{{ $b->book?->title }}</p>
                        <p class="text-xs text-gray-500">{{ $b->student?->full_name ?? $b->staff?->full_name }} — Due {{ $b->due_date?->format('d/m/Y') }}
                            @if($b->due_date < today()) <span class="text-red-600">(Overdue)</span>@endif
                        </p>
                    </div>
                    <form method="POST" action="{{ route('admin.library.return',$b) }}">
                        @csrf @method('PATCH')
                        <button type="submit" class="btn-success text-xs">Return</button>
                    </form>
                </div>
                @endforeach
                @if($active->isEmpty())<p class="text-sm text-gray-400 text-center py-6">No active borrowings.</p>@endif
            </div>
            @endcan
        </div>
    </div>
</div>
@endsection
