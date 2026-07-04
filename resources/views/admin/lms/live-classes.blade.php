@extends('layouts.app')
@section('page_title', 'Live Classes')
@section('breadcrumb')<a href="{{ route('admin.lms.index') }}" style="color:var(--primary)">LMS</a><span class="mx-2">/</span><a href="{{ route('admin.lms.course', $course) }}" style="color:var(--primary)">{{ Str::limit($course->title, 18) }}</a><span class="mx-2">/</span><span>Live</span>@endsection

@section('content')
<div class="space-y-5" x-data="{ showAdd: false }">

<div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px">
    <div>
        <h1 style="font-size:18px;font-weight:800;color:#111827">Live Classes</h1>
        <p style="font-size:11px;color:#9ca3af">{{ $course->title }} &middot; {{ $classes->count() }} sessions</p>
    </div>
    <button @click="showAdd = true" class="btn-primary" style="font-size:11px;padding:6px 14px;gap:4px">+ Schedule</button>
</div>

@forelse($classes as $lc)
<div class="card" style="padding:16px">
    <div style="display:flex;align-items:center;gap:14px">
        <div style="width:44px;height:44px;border-radius:12px;display:flex;flex-direction:column;align-items:center;justify-content:center;font-weight:900;flex-shrink:0;{{ $lc->isLive() ? 'background:#ef4444;color:#fff' : ($lc->isUpcoming() ? 'background:var(--primary);color:#fff' : 'background:#f3f4f6;color:#6b7280') }}">
            <span style="font-size:14px;line-height:1">{{ $lc->scheduled_at->format('d') }}</span>
            <span style="font-size:7px;text-transform:uppercase">{{ $lc->scheduled_at->format('M') }}</span>
        </div>
        <div style="flex:1">
            <div style="display:flex;align-items:center;gap:6px">
                <p style="font-size:13px;font-weight:700;color:#111827">{{ $lc->title }}</p>
                @if($lc->isLive())<span style="font-size:8px;font-weight:700;padding:2px 8px;border-radius:10px;background:#fef2f2;color:#ef4444;animation:pulse 2s infinite">LIVE NOW</span>@endif
                <span style="font-size:8px;font-weight:700;padding:2px 6px;border-radius:10px;background:#f3f4f6;color:#6b7280;text-transform:uppercase">{{ \App\Models\LmsLiveClass::PLATFORMS[$lc->platform] ?? $lc->platform }}</span>
            </div>
            <p style="font-size:10px;color:#9ca3af;margin-top:2px">{{ $lc->scheduled_at->format('l, d M Y H:i') }} &middot; {{ $lc->duration_minutes }} min &middot; {{ $lc->attendance_count ?? 0 }} attended</p>
        </div>
        <div style="display:flex;align-items:center;gap:6px">
            @if($lc->meeting_url)
            <a href="{{ $lc->meeting_url }}" target="_blank" style="font-size:10px;font-weight:600;padding:6px 14px;border-radius:8px;text-decoration:none;{{ $lc->isLive() ? 'background:#ef4444;color:#fff' : 'background:var(--primary-soft);color:var(--primary)' }}">{{ $lc->isLive() ? 'Join Now' : 'Open Link' }}</a>
            @endif
            @if($lc->recording_url)
            <a href="{{ $lc->recording_url }}" target="_blank" style="font-size:10px;font-weight:600;padding:6px 14px;border-radius:8px;background:#eff6ff;color:#3b82f6;text-decoration:none">Recording</a>
            @endif
        </div>
    </div>
</div>
@empty
<div class="card" style="padding:50px;text-align:center;font-size:12px;color:#9ca3af">No live classes scheduled yet.</div>
@endforelse

{{-- Schedule Modal --}}
<div x-show="showAdd" x-cloak style="position:fixed;inset:0;z-index:50;display:flex;align-items:center;justify-content:center;padding:16px">
    <div style="position:fixed;inset:0;background:rgba(0,0,0,.5);backdrop-filter:blur(4px)" @click="showAdd = false"></div>
    <div style="position:relative;background:#fff;border-radius:16px;box-shadow:0 25px 50px rgba(0,0,0,.25);max-width:500px;width:100%;z-index:10;overflow:hidden" @click.stop>
        <div style="padding:16px 24px;background:linear-gradient(90deg, var(--primary), #1d4ed8)"><h3 style="font-size:14px;font-weight:700;color:#fff">Schedule Live Class</h3></div>
        <form method="POST" action="{{ route('admin.lms.live-classes.store', $course) }}" style="padding:24px;display:flex;flex-direction:column;gap:14px">
            @csrf
            <div>
                <label style="font-size:10px;font-weight:600;color:#6b7280;text-transform:uppercase">Title <span style="color:#ef4444">*</span></label>
                <input type="text" name="title" required class="form-input" style="width:100%;margin-top:4px" placeholder="e.g. Chapter 5 Review Session">
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px">
                <div>
                    <label style="font-size:10px;font-weight:600;color:#6b7280;text-transform:uppercase">Date & Time</label>
                    <input type="datetime-local" name="scheduled_at" required class="form-input" style="width:100%;margin-top:4px">
                </div>
                <div>
                    <label style="font-size:10px;font-weight:600;color:#6b7280;text-transform:uppercase">Duration (min)</label>
                    <input type="number" name="duration_minutes" value="60" min="10" class="form-input" style="width:100%;margin-top:4px">
                </div>
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px">
                <div>
                    <label style="font-size:10px;font-weight:600;color:#6b7280;text-transform:uppercase">Platform</label>
                    <select name="platform" class="form-input" style="width:100%;margin-top:4px">
                        @foreach(\App\Models\LmsLiveClass::PLATFORMS as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach
                    </select>
                </div>
                <div>
                    <label style="font-size:10px;font-weight:600;color:#6b7280;text-transform:uppercase">Meeting URL</label>
                    <input type="url" name="meeting_url" class="form-input" style="width:100%;margin-top:4px" placeholder="Auto-generated for Jitsi">
                </div>
            </div>
            <div>
                <label style="font-size:10px;font-weight:600;color:#6b7280;text-transform:uppercase">Description</label>
                <textarea name="description" rows="2" class="form-input" style="width:100%;margin-top:4px" placeholder="What will be covered..."></textarea>
            </div>
            <div style="display:flex;gap:8px">
                <button type="submit" class="btn-primary" style="flex:1;justify-content:center">Schedule</button>
                <button type="button" @click="showAdd = false" style="padding:8px 16px;font-size:13px;color:#6b7280;background:#f3f4f6;border-radius:8px;border:none;cursor:pointer">Cancel</button>
            </div>
        </form>
    </div>
</div>

</div>
<style>@keyframes pulse { 0%,100% { opacity:1 } 50% { opacity:.5 } }</style>
@endsection
