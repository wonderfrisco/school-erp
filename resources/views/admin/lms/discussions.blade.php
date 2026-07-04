@extends('layouts.app')
@section('page_title', 'Discussions')
@section('breadcrumb')<a href="{{ route('admin.lms.index') }}" style="color:var(--primary)">LMS</a><span class="mx-2">/</span><a href="{{ route('admin.lms.course', $course) }}" style="color:var(--primary)">{{ Str::limit($course->title, 20) }}</a><span class="mx-2">/</span><span>Discussions</span>@endsection

@section('content')
<div class="space-y-5" x-data="{ showNew: false }">

<div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px">
    <div>
        <h1 style="font-size:18px;font-weight:800;color:#111827">Discussions</h1>
        <p style="font-size:11px;color:#9ca3af">{{ $course->title }} &middot; {{ $discussions->total() }} topics</p>
    </div>
    <button @click="showNew = true" class="btn-primary" style="font-size:11px;padding:6px 14px;gap:4px">+ New Topic</button>
</div>

{{-- Discussion list --}}
<div class="card" style="padding:0;overflow:hidden">
    @forelse($discussions as $d)
    <a href="{{ route('admin.lms.discussions.show', $d) }}" style="display:flex;align-items:center;gap:14px;padding:14px 20px;border-bottom:1px solid #f9fafb;text-decoration:none;transition:background .15s" onmouseover="this.style.background='#f9fafb'" onmouseout="this.style.background=''">
        <div style="width:36px;height:36px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:9px;font-weight:700;flex-shrink:0;{{ $d->is_announcement ? 'background:#eff6ff;color:#3b82f6' : 'background:var(--primary-soft);color:var(--primary)' }}">
            @if($d->is_announcement)<svg style="width:16px;height:16px" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z"/></svg>
            @else{{ strtoupper(substr($d->author?->name ?? '?', 0, 2)) }}@endif
        </div>
        <div style="flex:1;min-width:0">
            <div style="display:flex;align-items:center;gap:6px;margin-bottom:2px">
                @if($d->is_pinned)<span style="font-size:8px;font-weight:700;padding:1px 5px;border-radius:8px;background:#fef3c7;color:#d97706">PINNED</span>@endif
                @if($d->is_locked)<span style="font-size:8px;font-weight:700;padding:1px 5px;border-radius:8px;background:#f3f4f6;color:#6b7280">LOCKED</span>@endif
                @if($d->is_announcement)<span style="font-size:8px;font-weight:700;padding:1px 5px;border-radius:8px;background:#eff6ff;color:#3b82f6">ANNOUNCEMENT</span>@endif
            </div>
            <p style="font-size:13px;font-weight:600;color:#111827;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">{{ $d->title }}</p>
            <p style="font-size:10px;color:#9ca3af;margin-top:2px">{{ $d->author?->name }} &middot; {{ $d->created_at->diffForHumans() }}</p>
        </div>
        <div style="text-align:right;flex-shrink:0">
            <p style="font-size:14px;font-weight:800;color:var(--primary)">{{ $d->replies_count }}</p>
            <p style="font-size:9px;color:#9ca3af">replies</p>
        </div>
        <svg style="width:14px;height:14px;color:#d1d5db;flex-shrink:0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
    </a>
    @empty
    <div style="padding:50px;text-align:center;font-size:12px;color:#9ca3af">No discussions yet. Start a conversation!</div>
    @endforelse
    @if($discussions->hasPages())<div style="padding:12px 20px;border-top:1px solid #f3f4f6">{{ $discussions->links() }}</div>@endif
</div>

{{-- New Topic Modal --}}
<div x-show="showNew" x-cloak style="position:fixed;inset:0;z-index:50;display:flex;align-items:center;justify-content:center;padding:16px">
    <div style="position:fixed;inset:0;background:rgba(0,0,0,.5);backdrop-filter:blur(4px)" @click="showNew = false"></div>
    <div style="position:relative;background:#fff;border-radius:16px;box-shadow:0 25px 50px rgba(0,0,0,.25);max-width:500px;width:100%;z-index:10;overflow:hidden" @click.stop>
        <div style="padding:16px 24px;background:linear-gradient(90deg, var(--primary), #1d4ed8)"><h3 style="font-size:14px;font-weight:700;color:#fff">New Discussion</h3></div>
        <form method="POST" action="{{ route('admin.lms.discussions.store', $course) }}" style="padding:24px;display:flex;flex-direction:column;gap:14px">
            @csrf
            <div>
                <label style="font-size:10px;font-weight:600;color:#6b7280;text-transform:uppercase">Title <span style="color:#ef4444">*</span></label>
                <input type="text" name="title" required class="form-input" style="width:100%;margin-top:4px" placeholder="Discussion topic...">
            </div>
            <div>
                <label style="font-size:10px;font-weight:600;color:#6b7280;text-transform:uppercase">Body <span style="color:#ef4444">*</span></label>
                <textarea name="body" required rows="5" class="form-input" style="width:100%;margin-top:4px" placeholder="Share your thoughts..."></textarea>
            </div>
            <div style="display:flex;gap:16px">
                <label style="display:flex;align-items:center;gap:6px;font-size:12px;cursor:pointer"><input type="checkbox" name="is_pinned" value="1" style="accent-color:var(--primary)"> Pin to top</label>
                <label style="display:flex;align-items:center;gap:6px;font-size:12px;cursor:pointer"><input type="checkbox" name="is_announcement" value="1" style="accent-color:var(--primary)"> Announcement</label>
            </div>
            <div style="display:flex;gap:8px">
                <button type="submit" class="btn-primary" style="flex:1;justify-content:center">Post</button>
                <button type="button" @click="showNew = false" style="padding:8px 16px;font-size:13px;color:#6b7280;background:#f3f4f6;border-radius:8px;border:none;cursor:pointer">Cancel</button>
            </div>
        </form>
    </div>
</div>

</div>
@endsection
