@extends('layouts.app')
@section('page_title', $discussion->title)
@section('breadcrumb')<a href="{{ route('admin.lms.index') }}" style="color:var(--primary)">LMS</a><span class="mx-2">/</span><a href="{{ route('admin.lms.discussions', $discussion->course_id) }}" style="color:var(--primary)">Discussions</a><span class="mx-2">/</span><span>{{ Str::limit($discussion->title, 25) }}</span>@endsection

@section('content')
<div class="space-y-5">

{{-- Original post --}}
<div class="card" style="padding:20px">
    <div style="display:flex;align-items:start;gap:12px">
        <div style="width:40px;height:40px;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:11px;font-weight:700;background:var(--primary-soft);color:var(--primary);flex-shrink:0">{{ strtoupper(substr($discussion->author?->name ?? '?', 0, 2)) }}</div>
        <div style="flex:1">
            <div style="display:flex;align-items:center;gap:6px;margin-bottom:4px">
                <h1 style="font-size:16px;font-weight:800;color:#111827">{{ $discussion->title }}</h1>
                @if($discussion->is_pinned)<span style="font-size:8px;font-weight:700;padding:2px 6px;border-radius:10px;background:#fef3c7;color:#d97706">PINNED</span>@endif
                @if($discussion->is_locked)<span style="font-size:8px;font-weight:700;padding:2px 6px;border-radius:10px;background:#f3f4f6;color:#6b7280">LOCKED</span>@endif
            </div>
            <p style="font-size:11px;color:#9ca3af;margin-bottom:12px">{{ $discussion->author?->name }} &middot; {{ $discussion->created_at->format('d M Y H:i') }}</p>
            <div style="font-size:13px;line-height:1.7;color:#374151">{!! nl2br(e($discussion->body)) !!}</div>
            <div style="display:flex;gap:6px;margin-top:12px">
                <form method="POST" action="{{ route('admin.lms.discussions.pin', $discussion) }}" style="display:inline">@csrf
                    <button type="submit" style="font-size:10px;padding:4px 10px;border-radius:6px;background:#f3f4f6;color:#6b7280;border:none;cursor:pointer">{{ $discussion->is_pinned ? 'Unpin' : 'Pin' }}</button>
                </form>
                <form method="POST" action="{{ route('admin.lms.discussions.lock', $discussion) }}" style="display:inline">@csrf
                    <button type="submit" style="font-size:10px;padding:4px 10px;border-radius:6px;background:#f3f4f6;color:#6b7280;border:none;cursor:pointer">{{ $discussion->is_locked ? 'Unlock' : 'Lock' }}</button>
                </form>
            </div>
        </div>
    </div>
</div>

{{-- Replies --}}
<h2 style="font-size:13px;font-weight:700;color:#6b7280">{{ $replies->count() }} Replies</h2>

@foreach($replies as $reply)
<div class="card" style="padding:16px;{{ $reply->is_best_answer ? 'border-left:3px solid var(--primary)' : '' }}">
    <div style="display:flex;align-items:start;gap:10px">
        <div style="width:32px;height:32px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:9px;font-weight:700;background:#f3f4f6;color:#6b7280;flex-shrink:0">{{ strtoupper(substr($reply->author?->name ?? '?', 0, 2)) }}</div>
        <div style="flex:1">
            <div style="display:flex;align-items:center;gap:6px;margin-bottom:4px">
                <span style="font-size:12px;font-weight:600;color:#111827">{{ $reply->author?->name }}</span>
                <span style="font-size:9px;color:#9ca3af">{{ $reply->created_at->diffForHumans() }}</span>
                @if($reply->is_best_answer)<span style="font-size:8px;font-weight:700;padding:2px 6px;border-radius:10px;background:#ecfdf5;color:#059669">BEST ANSWER</span>@endif
            </div>
            <div style="font-size:12px;line-height:1.6;color:#374151">{!! nl2br(e($reply->body)) !!}</div>
            @if(!$reply->is_best_answer)
            <form method="POST" action="{{ route('admin.lms.replies.best', $reply) }}" style="display:inline;margin-top:6px">@csrf
                <button type="submit" style="font-size:9px;padding:2px 8px;border-radius:6px;background:#ecfdf5;color:#059669;border:none;cursor:pointer;margin-top:6px">Mark as best</button>
            </form>
            @endif

            {{-- Nested replies --}}
            @foreach($reply->children as $child)
            <div style="margin-top:12px;margin-left:20px;padding-left:12px;border-left:2px solid #f3f4f6">
                <div style="display:flex;align-items:center;gap:6px;margin-bottom:2px">
                    <span style="font-size:11px;font-weight:600;color:#111827">{{ $child->author?->name }}</span>
                    <span style="font-size:9px;color:#9ca3af">{{ $child->created_at->diffForHumans() }}</span>
                </div>
                <div style="font-size:11px;line-height:1.5;color:#374151">{!! nl2br(e($child->body)) !!}</div>
            </div>
            @endforeach
        </div>
    </div>
</div>
@endforeach

{{-- Reply form --}}
@if(!$discussion->is_locked)
<div class="card" style="padding:16px">
    <form method="POST" action="{{ route('admin.lms.discussions.replies.store', $discussion) }}" style="display:flex;flex-direction:column;gap:10px">
        @csrf
        <textarea name="body" required rows="3" class="form-input" style="width:100%" placeholder="Write a reply..."></textarea>
        <div style="display:flex;justify-content:flex-end">
            <button type="submit" class="btn-primary" style="font-size:12px;padding:8px 20px">Reply</button>
        </div>
    </form>
</div>
@else
<div class="card" style="padding:20px;text-align:center;font-size:12px;color:#9ca3af">This discussion is locked. No new replies can be posted.</div>
@endif

</div>
@endsection
