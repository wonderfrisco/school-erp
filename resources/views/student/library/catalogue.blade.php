@extends('student.layout')
@section('page_title', 'Library Catalogue')

@section('content')
<div style="display:flex;flex-direction:column;gap:16px;max-width:720px">

    <div style="display:flex;align-items:center;justify-content:space-between">
        <h1 style="font-size:20px;font-weight:800;color:#111827">Library Catalogue</h1>
        <a href="{{ route('student.library') }}" style="font-size:11px;font-weight:600;color:#6b7280;text-decoration:none">&larr; My Library</a>
    </div>

    {{-- Search --}}
    <div style="background:#fff;border:1px solid rgba(0,0,0,.06);border-radius:12px;padding:12px 16px">
        <form method="GET" style="display:flex;gap:8px">
            <div style="position:relative;flex:1">
                <svg style="position:absolute;left:10px;top:50%;transform:translateY(-50%);width:14px;height:14px;color:#9ca3af;pointer-events:none" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                <input type="text" name="search" value="{{ request('search') }}" class="form-input" style="width:100%;padding:8px 10px 8px 32px;font-size:12px;border-radius:8px" placeholder="Search by title, author, or category...">
            </div>
            <select name="category" class="form-input" style="width:auto;font-size:12px;padding:8px 10px;border-radius:8px">
                <option value="">All Categories</option>
                @foreach($categories as $cat)<option value="{{ $cat }}" {{ request('category') === $cat ? 'selected' : '' }}>{{ $cat }}</option>@endforeach
            </select>
            <button type="submit" class="btn-primary" style="font-size:11px;padding:8px 14px">Search</button>
        </form>
    </div>

    {{-- Books --}}
    <div style="display:grid;grid-template-columns:repeat(auto-fill, minmax(200px, 1fr));gap:10px">
        @forelse($books as $book)
        @php $avail = $book->available_copies; @endphp
        <div style="background:#fff;border:1px solid rgba(0,0,0,.06);border-radius:12px;padding:16px;display:flex;flex-direction:column;gap:8px">
            <div style="display:flex;align-items:start;justify-content:space-between">
                <div style="width:36px;height:36px;border-radius:8px;background:#eff6ff;display:flex;align-items:center;justify-content:center;flex-shrink:0">
                    <svg style="width:16px;height:16px;color:#3b82f6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                </div>
                <span style="font-size:9px;font-weight:700;padding:2px 6px;border-radius:6px;{{ $avail > 0 ? 'background:#ecfdf5;color:#059669' : 'background:#fef2f2;color:#ef4444' }}">{{ $avail > 0 ? $avail . ' available' : 'All out' }}</span>
            </div>
            <div>
                <p style="font-size:13px;font-weight:700;color:#111827;line-height:1.3">{{ $book->title }}</p>
                <p style="font-size:10px;color:#6b7280;margin-top:2px">{{ $book->author }}</p>
            </div>
            <div style="display:flex;gap:6px;flex-wrap:wrap;margin-top:auto">
                @if($book->category)<span style="font-size:8px;font-weight:600;padding:2px 6px;border-radius:4px;background:#f3f4f6;color:#6b7280">{{ $book->category }}</span>@endif
                @if($book->shelf_location)<span style="font-size:8px;font-weight:600;padding:2px 6px;border-radius:4px;background:#eff6ff;color:#3b82f6">{{ $book->shelf_location }}</span>@endif
            </div>
        </div>
        @empty
        <div style="grid-column:1/-1;background:#fff;border:1px solid rgba(0,0,0,.06);border-radius:12px;padding:40px;text-align:center">
            <p style="font-size:13px;font-weight:600;color:#6b7280">No books found</p>
        </div>
        @endforelse
    </div>

    @if($books->hasPages())<div>{{ $books->links() }}</div>@endif
</div>
@endsection
