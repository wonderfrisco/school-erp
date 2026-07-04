@extends('student.layout')
@section('page_title', 'Discussions')

@section('content')
<div style="display:flex;flex-direction:column;gap:12px">
    <div style="display:flex;align-items:center;justify-content:space-between">
        <h1 style="font-size:18px;font-weight:800;color:#111827">Discussions</h1>
        <a href="{{ route('student.lms.course', $course) }}" style="font-size:11px;color:#9ca3af;text-decoration:none">Back to Course</a>
    </div>

    @if($allowNewTopics)
    <div x-data="{ open: false }">
        <button @click="open = !open" style="width:100%;display:flex;align-items:center;justify-content:center;gap:6px;padding:10px;background:var(--primary-soft, #ecfdf5);color:var(--primary, #059669);border:1.5px dashed var(--primary, #059669);border-radius:10px;font-size:12px;font-weight:600;cursor:pointer">
            <svg style="width:14px;height:14px" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
            Start a New Topic
        </button>
        <div x-show="open" x-transition style="background:#fff;border:1px solid rgba(0,0,0,.07);border-radius:10px;padding:16px;margin-top:8px">
            <form method="POST" action="{{ route('student.lms.discussions.store', $course) }}" style="display:flex;flex-direction:column;gap:10px">
                @csrf
                <div>
                    <label style="font-size:10px;font-weight:600;color:#6b7280;text-transform:uppercase">Topic Title</label>
                    <input type="text" name="title" required maxlength="200" class="form-input" style="width:100%;margin-top:4px;font-size:13px" placeholder="What's your question or topic?">
                </div>
                <div>
                    <label style="font-size:10px;font-weight:600;color:#6b7280;text-transform:uppercase">Details</label>
                    <textarea name="body" required rows="4" class="form-input" style="width:100%;margin-top:4px;font-size:13px" placeholder="Describe your topic in detail..."></textarea>
                </div>
                <div style="display:flex;gap:8px;justify-content:flex-end">
                    <button type="button" @click="open = false" style="font-size:11px;padding:6px 14px;border-radius:6px;background:#f3f4f6;color:#374151;border:none;cursor:pointer">Cancel</button>
                    <button type="submit" style="font-size:11px;padding:6px 14px;border-radius:6px;background:var(--primary, #059669);color:#fff;border:none;cursor:pointer;font-weight:600">Post Topic</button>
                </div>
            </form>
        </div>
    </div>
    @endif

    @forelse($discussions as $d)
    <a href="{{ route('student.lms.discussion', $d) }}" style="display:block;background:#fff;border:1px solid rgba(0,0,0,.07);border-radius:10px;padding:14px 16px;text-decoration:none;transition:all .15s" onmouseover="this.style.borderColor='var(--primary, #059669)'" onmouseout="this.style.borderColor='rgba(0,0,0,.07)'">
        <div style="display:flex;align-items:center;gap:6px;margin-bottom:4px">
            @if($d->is_pinned)<span style="font-size:8px;font-weight:700;padding:1px 5px;border-radius:8px;background:#fef3c7;color:#d97706">PINNED</span>@endif
            @if($d->is_announcement)<span style="font-size:8px;font-weight:700;padding:1px 5px;border-radius:8px;background:#eff6ff;color:#3b82f6">ANNOUNCEMENT</span>@endif
        </div>
        <p style="font-size:13px;font-weight:600;color:#111827">{{ $d->title }}</p>
        <p style="font-size:10px;color:#9ca3af;margin-top:4px">{{ $d->author?->name }} · {{ $d->created_at->diffForHumans() }} · {{ $d->replies_count }} replies</p>
    </a>
    @empty
    <div style="background:#fff;border:1px solid rgba(0,0,0,.07);border-radius:12px;padding:40px;text-align:center;font-size:12px;color:#9ca3af">No discussions in this course yet.</div>
    @endforelse
</div>
@endsection
