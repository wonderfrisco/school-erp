@extends('student.layout')
@section('page_title', 'My Bookmarks')

@section('content')
<div style="display:flex;flex-direction:column;gap:12px">
    <h1 style="font-size:18px;font-weight:800;color:#111827">My Bookmarks</h1>

    @forelse($bookmarks as $b)
    <a href="{{ route('student.lms.lesson', $b->lesson) }}" style="display:flex;align-items:center;gap:12px;background:#fff;border:1px solid rgba(0,0,0,.07);border-radius:10px;padding:12px 16px;text-decoration:none;transition:all .15s" onmouseover="this.style.borderColor='var(--primary, #059669)'" onmouseout="this.style.borderColor='rgba(0,0,0,.07)'">
        <svg style="width:16px;height:16px;color:#d97706;flex-shrink:0" fill="currentColor" viewBox="0 0 24 24" stroke="currentColor" stroke-width="0"><path d="M5 5a2 2 0 012-2h10a2 2 0 012 2v16l-7-3.5L5 21V5z"/></svg>
        <div style="flex:1;min-width:0">
            <p style="font-size:12px;font-weight:600;color:#111827">{{ $b->lesson?->title }}</p>
            <p style="font-size:9px;color:#9ca3af">{{ $b->lesson?->module?->course?->title }} · {{ $b->lesson?->module?->title }} · {{ \App\Models\LmsLesson::TYPES[$b->lesson?->type] ?? '' }}</p>
        </div>
        <span style="font-size:9px;color:#9ca3af">{{ $b->created_at->diffForHumans() }}</span>
    </a>
    @empty
    <div style="background:#fff;border:1px solid rgba(0,0,0,.07);border-radius:12px;padding:40px;text-align:center;font-size:12px;color:#9ca3af">No bookmarks yet. Bookmark lessons while studying to find them quickly here.</div>
    @endforelse
</div>
@endsection
