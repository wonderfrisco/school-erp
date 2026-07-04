@extends('student.layout')
@section('page_title', $lesson->title)

@section('content')
<div style="display:flex;flex-direction:column;gap:16px">

<div style="display:flex;align-items:center;justify-content:space-between;gap:12px">
    <div>
        <p style="font-size:10px;color:#9ca3af">{{ $lesson->module?->course?->title }} / {{ $lesson->module?->title }}</p>
        <h1 style="font-size:18px;font-weight:800;color:#111827;margin-top:2px">{{ $lesson->title }}</h1>
    </div>
    <div style="display:flex;align-items:center;gap:6px">
        <form method="POST" action="{{ route('student.lms.bookmark', $lesson) }}" style="display:inline">@csrf
            <button type="submit" style="width:32px;height:32px;border-radius:8px;display:flex;align-items:center;justify-content:center;border:none;cursor:pointer;{{ $bookmark ? 'background:#fef3c7;color:#d97706' : 'background:#f3f4f6;color:#9ca3af' }}">
                <svg style="width:16px;height:16px" fill="{{ $bookmark ? 'currentColor' : 'none' }}" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 5a2 2 0 012-2h10a2 2 0 012 2v16l-7-3.5L5 21V5z"/></svg>
            </button>
        </form>
        @if($progress->status !== 'completed')
        <form method="POST" action="{{ route('student.lms.lesson.complete', $lesson) }}" style="display:inline">@csrf
            <button type="submit" class="btn-primary" style="font-size:11px;padding:6px 14px;gap:4px">
                <svg style="width:12px;height:12px" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                Mark Complete
            </button>
        </form>
        @else
        <span style="font-size:10px;font-weight:700;padding:6px 12px;border-radius:8px;background:#ecfdf5;color:#059669">Completed</span>
        @endif
    </div>
</div>

{{-- Content --}}
<div style="background:#fff;border:1px solid rgba(0,0,0,.07);border-radius:12px;padding:24px">
    @if($lesson->type === 'text' || $lesson->type === 'slides')
        <div style="font-size:14px;line-height:1.8;color:#374151">{!! $lesson->content !!}</div>
    @elseif($lesson->type === 'video' && $lesson->video_url)
        @php $videoId = null; if (preg_match('/(?:youtube\.com\/(?:watch\?v=|embed\/)|youtu\.be\/)([a-zA-Z0-9_-]{11})/', $lesson->video_url, $m)) $videoId = $m[1]; @endphp
        @if($videoId)
        <div style="position:relative;padding-bottom:56.25%;height:0;overflow:hidden;border-radius:12px">
            <div id="yt-player" style="position:absolute;top:0;left:0;width:100%;height:100%"></div>
        </div>
        @else
        <a href="{{ $lesson->video_url }}" target="_blank" style="color:var(--primary, #059669);font-weight:600">Open Video</a>
        @endif
    @elseif($lesson->type === 'pdf' && $lesson->file_path)
        <embed src="{{ asset('storage/' . $lesson->file_path) }}" type="application/pdf" style="width:100%;height:500px;border-radius:8px">
    @elseif($lesson->type === 'audio' && $lesson->file_path)
        <audio controls style="width:100%"><source src="{{ asset('storage/' . $lesson->file_path) }}"></audio>
    @elseif($lesson->type === 'link' && $lesson->external_url)
        <a href="{{ $lesson->external_url }}" target="_blank" style="display:flex;align-items:center;gap:8px;padding:14px;border:1px solid #e5e7eb;border-radius:10px;text-decoration:none;color:var(--primary, #059669);font-weight:600;font-size:13px">
            <svg style="width:18px;height:18px" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
            Open External Resource
        </a>
    @endif
</div>

{{-- Attachments --}}
@if($lesson->attachments->isNotEmpty())
<div style="background:#fff;border:1px solid rgba(0,0,0,.07);border-radius:12px;overflow:hidden">
    <div style="padding:10px 18px;background:#f9fafb;border-bottom:1px solid #f3f4f6;font-size:11px;font-weight:700;color:#6b7280;text-transform:uppercase">Downloads</div>
    @foreach($lesson->attachments as $att)
    <a href="{{ asset('storage/' . $att->file_path) }}" target="_blank" style="display:flex;align-items:center;gap:8px;padding:10px 18px;border-bottom:1px solid #f9fafb;text-decoration:none;font-size:12px;color:#374151;transition:background .15s" onmouseover="this.style.background='#f9fafb'" onmouseout="this.style.background=''">
        <svg style="width:14px;height:14px;color:#6b7280" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3M4 15v2a2 2 0 002 2h12a2 2 0 002-2v-2"/></svg>
        <span style="flex:1;font-weight:500">{{ $att->file_name }}</span>
        <span style="font-size:10px;color:#9ca3af">{{ $att->sizeFormatted() }}</span>
    </a>
    @endforeach
</div>
@endif

{{-- Notes --}}
<div style="background:#fff;border:1px solid rgba(0,0,0,.07);border-radius:12px;padding:16px">
    <form method="POST" action="{{ route('student.lms.note', $lesson) }}">
        @csrf
        <label style="font-size:10px;font-weight:600;color:#6b7280;text-transform:uppercase">My Notes</label>
        <textarea name="content" rows="4" class="form-input" style="width:100%;margin-top:6px;font-size:12px" placeholder="Take notes on this lesson...">{{ $note?->content }}</textarea>
        <button type="submit" style="margin-top:6px;font-size:10px;font-weight:600;padding:4px 12px;border-radius:6px;background:var(--primary-soft, #ecfdf5);color:var(--primary, #059669);border:none;cursor:pointer">Save Note</button>
    </form>
</div>

</div>

{{-- Time tracking heartbeat + YouTube progress (G-05) --}}
<script>
(function() {
    var heartbeatUrl = '{{ route('student.lms.lesson.heartbeat', $lesson) }}';
    var csrfToken   = document.querySelector('meta[name="csrf-token"]') ? document.querySelector('meta[name="csrf-token"]').content : '{{ csrf_token() }}';
    var videoPct    = 0;

    function ping() {
        fetch(heartbeatUrl, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken },
            body: JSON.stringify({ seconds: 30, video_percent: videoPct })
        }).catch(function(){});
    }

    setInterval(ping, 30000);

    @if($videoId ?? null)
    // YouTube IFrame API
    window.onYouTubeIframeAPIReady = function() {
        new YT.Player('yt-player', {
            videoId: '{{ $videoId }}',
            playerVars: { rel: 0, modestbranding: 1 },
            events: {
                onStateChange: function(e) {
                    if (e.data === YT.PlayerState.PLAYING) {
                        var poll = setInterval(function() {
                            var dur = e.target.getDuration();
                            if (dur > 0) {
                                var pct = Math.round(e.target.getCurrentTime() / dur * 100);
                                if (pct > videoPct) videoPct = pct;
                            }
                            if (e.target.getPlayerState() !== YT.PlayerState.PLAYING) clearInterval(poll);
                        }, 5000);
                    }
                }
            }
        });
    };
    var tag = document.createElement('script');
    tag.src = 'https://www.youtube.com/iframe_api';
    document.head.appendChild(tag);
    @endif
})();
</script>
@endsection
