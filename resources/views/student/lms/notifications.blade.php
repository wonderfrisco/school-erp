@extends('student.layout')
@section('page_title', 'LMS Notifications')

@section('content')
<div style="display:flex;flex-direction:column;gap:12px">
    <h1 style="font-size:18px;font-weight:800;color:#111827">Notifications</h1>

    @forelse($notifications as $n)
    <div style="background:#fff;border:1px solid rgba(0,0,0,.07);border-radius:10px;padding:12px 16px;display:flex;align-items:center;gap:10px;{{ !$n->is_read ? 'border-left:3px solid var(--primary, #059669)' : '' }}">
        <div style="width:8px;height:8px;border-radius:50%;flex-shrink:0;{{ !$n->is_read ? 'background:var(--primary, #059669)' : 'background:#d1d5db' }}"></div>
        <div style="flex:1">
            <p style="font-size:12px;font-weight:600;color:#111827">{{ $n->title }}</p>
            @if($n->message)<p style="font-size:10px;color:#6b7280;margin-top:2px">{{ $n->message }}</p>@endif
            <p style="font-size:9px;color:#9ca3af;margin-top:2px">{{ $n->created_at->diffForHumans() }}</p>
        </div>
    </div>
    @empty
    <div style="background:#fff;border:1px solid rgba(0,0,0,.07);border-radius:12px;padding:40px;text-align:center;font-size:12px;color:#9ca3af">No notifications</div>
    @endforelse

    @if($notifications->hasPages())<div style="margin-top:8px">{{ $notifications->links() }}</div>@endif
</div>
@endsection
