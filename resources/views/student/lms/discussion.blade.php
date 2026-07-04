@extends('student.layout')
@section('page_title', $discussion->title)

@section('content')
<div style="display:flex;flex-direction:column;gap:12px">

{{-- Original post --}}
<div style="background:#fff;border:1px solid rgba(0,0,0,.07);border-radius:12px;padding:18px">
    <div style="display:flex;align-items:center;gap:8px;margin-bottom:8px">
        <div style="width:32px;height:32px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:9px;font-weight:700;background:var(--primary-soft, #ecfdf5);color:var(--primary, #059669)">{{ strtoupper(substr($discussion->author?->name ?? '?', 0, 2)) }}</div>
        <div>
            <p style="font-size:12px;font-weight:600;color:#111827">{{ $discussion->author?->name }}</p>
            <p style="font-size:9px;color:#9ca3af">{{ $discussion->created_at->format('d M Y H:i') }}</p>
        </div>
    </div>
    <h1 style="font-size:16px;font-weight:800;color:#111827;margin-bottom:8px">{{ $discussion->title }}</h1>
    <div style="font-size:13px;line-height:1.7;color:#374151">{!! nl2br(e($discussion->body)) !!}</div>
</div>

{{-- Replies --}}
<p style="font-size:12px;font-weight:700;color:#6b7280">{{ $replies->count() }} Replies</p>

@foreach($replies as $reply)
<div style="background:#fff;border:1px solid rgba(0,0,0,.07);border-radius:10px;padding:14px 16px;{{ $reply->is_best_answer ? 'border-left:3px solid var(--primary, #059669)' : '' }}">
    <div style="display:flex;align-items:center;gap:6px;margin-bottom:4px">
        <span style="font-size:11px;font-weight:600;color:#111827">{{ $reply->author?->name }}</span>
        <span style="font-size:9px;color:#9ca3af">{{ $reply->created_at->diffForHumans() }}</span>
        @if($reply->is_best_answer)<span style="font-size:8px;font-weight:700;padding:1px 6px;border-radius:8px;background:#ecfdf5;color:#059669">BEST</span>@endif
    </div>
    <div style="font-size:12px;line-height:1.6;color:#374151">{!! nl2br(e($reply->body)) !!}</div>

    {{-- Like button --}}
    <div x-data="replyLike({{ $reply->id }}, {{ (int) $reply->likes_count }}, {{ in_array($reply->id, $likedIds) ? 'true' : 'false' }})"
         style="margin-top:8px;display:flex;align-items:center;gap:10px">
        <button @click="toggle" :disabled="busy"
            :style="liked ? 'color:var(--primary,#059669);font-weight:700' : 'color:#9ca3af'"
            style="display:flex;align-items:center;gap:4px;font-size:10px;background:none;border:none;cursor:pointer;padding:0">
            <svg style="width:13px;height:13px" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M14 10h4.764a2 2 0 011.789 2.894l-3.5 7A2 2 0 0115.263 21h-4.017a2 2 0 01-1.789-1.106l-3.5-7A2 2 0 017.736 10H12V5a2 2 0 012-2h0a2 2 0 012 2v5z"/>
            </svg>
            <span x-text="count + (count === 1 ? ' like' : ' likes')"></span>
        </button>
    </div>

    @foreach($reply->children as $child)
    <div style="margin-top:10px;margin-left:16px;padding-left:12px;border-left:2px solid #f3f4f6">
        <div style="display:flex;align-items:center;gap:6px">
            <span style="font-size:10px;font-weight:600;color:#111827">{{ $child->author?->name }}</span>
            <span style="font-size:9px;color:#9ca3af">{{ $child->created_at->diffForHumans() }}</span>
        </div>
        <p style="font-size:11px;line-height:1.5;color:#374151;margin-top:2px">{!! nl2br(e($child->body)) !!}</p>
        <div x-data="replyLike({{ $child->id }}, {{ (int) $child->likes_count }}, {{ in_array($child->id, $likedIds) ? 'true' : 'false' }})"
             style="margin-top:4px">
            <button @click="toggle" :disabled="busy"
                :style="liked ? 'color:var(--primary,#059669);font-weight:700' : 'color:#9ca3af'"
                style="display:flex;align-items:center;gap:4px;font-size:10px;background:none;border:none;cursor:pointer;padding:0">
                <svg style="width:12px;height:12px" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M14 10h4.764a2 2 0 011.789 2.894l-3.5 7A2 2 0 0115.263 21h-4.017a2 2 0 01-1.789-1.106l-3.5-7A2 2 0 017.736 10H12V5a2 2 0 012-2h0a2 2 0 012 2v5z"/>
                </svg>
                <span x-text="count || ''"></span>
            </button>
        </div>
    </div>
    @endforeach
</div>
@endforeach

{{-- Reply form --}}
@if(!$discussion->is_locked)
<div style="background:#fff;border:1px solid rgba(0,0,0,.07);border-radius:10px;padding:14px 16px">
    <form method="POST" action="{{ route('student.lms.discussion.reply', $discussion) }}" style="display:flex;flex-direction:column;gap:8px">
        @csrf
        <textarea name="body" required rows="3" class="form-input" style="width:100%;font-size:12px" placeholder="Write a reply..."></textarea>
        <button type="submit" class="btn-primary" style="font-size:11px;padding:6px 16px;align-self:flex-start">Reply</button>
    </form>
</div>
@else
<div style="background:#f9fafb;border-radius:10px;padding:16px;text-align:center;font-size:12px;color:#9ca3af">This discussion is locked.</div>
@endif

</div>

<script>
function replyLike(replyId, initialCount, initialLiked) {
    return {
        count: initialCount,
        liked: initialLiked,
        busy:  false,
        toggle() {
            if (this.busy) return;
            this.busy = true;
            fetch('{{ url("student-portal/lms/replies") }}/' + replyId + '/like', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
                }
            })
            .then(r => r.json())
            .then(data => { this.liked = data.liked; this.count = data.count; })
            .catch(() => {})
            .finally(() => { this.busy = false; });
        }
    };
}
</script>
@endsection
