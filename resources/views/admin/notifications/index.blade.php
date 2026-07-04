@extends('layouts.app')
@section('page_title', 'Notifications')

@section('content')
<div class="space-y-5">

{{-- Header --}}
<div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px">
    <div>
        <h1 style="font-size:20px;font-weight:800;color:#111827">Notifications</h1>
        <p style="font-size:12px;color:#9ca3af">{{ $unreadCount }} unread notification{{ $unreadCount !== 1 ? 's' : '' }}</p>
    </div>
    <div style="display:flex;align-items:center;gap:6px">
        @if($unreadCount > 0)
        <form method="POST" action="{{ route('admin.notifications.mark-all') }}" style="display:inline">@csrf
            <button type="submit" style="font-size:11px;font-weight:600;padding:6px 14px;border-radius:8px;background:#eff6ff;color:#3b82f6;border:none;cursor:pointer">Mark all read</button>
        </form>
        @endif
        @if($notifications->total() > 0)
        <form method="POST" action="{{ route('admin.notifications.clear-all') }}" style="display:inline">@csrf
            <button type="submit" style="font-size:11px;font-weight:600;padding:6px 14px;border-radius:8px;background:#fef2f2;color:#ef4444;border:none;cursor:pointer" onclick="return confirm('Clear all notifications?')">Clear all</button>
        </form>
        @endif
    </div>
</div>

{{-- Filters --}}
<div class="card" style="padding:14px 18px">
    <form method="GET" style="display:flex;flex-wrap:wrap;align-items:center;gap:10px">
        <select name="module" class="form-input" style="width:auto;font-size:12px">
            <option value="">All Modules</option>
            @foreach(['finance','academics','attendance','discipline','lms','pta','system','settings','timetable','health','inventory'] as $m)
            <option value="{{ $m }}" {{ request('module') === $m ? 'selected' : '' }}>{{ ucfirst($m) }}</option>
            @endforeach
        </select>
        <select name="priority" class="form-input" style="width:auto;font-size:12px">
            <option value="">All Priorities</option>
            <option value="info" {{ request('priority') === 'info' ? 'selected' : '' }}>Info</option>
            <option value="success" {{ request('priority') === 'success' ? 'selected' : '' }}>Success</option>
            <option value="warning" {{ request('priority') === 'warning' ? 'selected' : '' }}>Warning</option>
            <option value="danger" {{ request('priority') === 'danger' ? 'selected' : '' }}>Danger</option>
        </select>
        <select name="status" class="form-input" style="width:auto;font-size:12px">
            <option value="">All</option>
            <option value="unread" {{ request('status') === 'unread' ? 'selected' : '' }}>Unread</option>
            <option value="read" {{ request('status') === 'read' ? 'selected' : '' }}>Read</option>
        </select>
        <button type="submit" class="btn-primary" style="font-size:11px;padding:6px 14px">Filter</button>
        <a href="{{ route('admin.notifications.index') }}" style="font-size:11px;padding:6px 14px;border-radius:8px;background:#f3f4f6;color:#6b7280;text-decoration:none">Clear</a>
    </form>
</div>

{{-- Notification List --}}
<div class="card" style="padding:0;overflow:hidden">
    @forelse($notifications as $n)
    @php
        $data = $n->data;
        $priority = $data['priority'] ?? 'info';
        $pColors = ['danger' => 'bg-red-100 text-red-600', 'warning' => 'bg-amber-100 text-amber-600', 'success' => 'bg-emerald-100 text-emerald-600', 'info' => 'bg-blue-100 text-blue-600'];
        $pBorders = ['danger' => 'border-l-red-500', 'warning' => 'border-l-amber-500', 'success' => 'border-l-emerald-500', 'info' => 'border-l-blue-500'];
    @endphp
    <div class="flex items-start gap-4 px-5 py-4 border-b border-gray-50 dark:border-white/3 border-l-4 {{ $pBorders[$priority] ?? 'border-l-blue-500' }} {{ !$n->read_at ? 'bg-blue-50/40 dark:bg-blue-500/5' : '' }}">
        <div class="w-9 h-9 rounded-full flex items-center justify-center flex-shrink-0 {{ $pColors[$priority] ?? 'bg-blue-100 text-blue-600' }}">
            @switch($data['icon'] ?? $priority)
                @case('currency')
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    @break
                @case('academic')
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 14l9-5-9-5-9 5 9 5zm0 0l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z"/></svg>
                    @break
                @case('shield')
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                    @break
                @case('cog')
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.066 2.573c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.573 1.066c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.066-2.573c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    @break
                @case('system')
                @case('danger')
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L4.082 16.5c-.77.833.192 2.5 1.732 2.5z"/></svg>
                    @break
                @case('warning')
                @case('alert')
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    @break
                @case('success')
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    @break
                @default
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            @endswitch
        </div>
        <div class="flex-1 min-w-0">
            <div class="flex items-center gap-2">
                <p class="text-sm font-semibold text-gray-900 dark:text-white">{{ $data['title'] ?? 'Notification' }}</p>
                @if(!$n->read_at)<span class="w-2 h-2 rounded-full bg-blue-500 flex-shrink-0"></span>@endif
            </div>
            <p class="text-xs text-gray-600 dark:text-gray-400 mt-1 leading-relaxed">{{ $data['message'] ?? '' }}</p>
            <div class="flex items-center gap-3 mt-2">
                @if(!empty($data['module']))
                <span class="text-[9px] font-bold uppercase px-1.5 py-0.5 rounded bg-gray-100 dark:bg-white/10 text-gray-500">{{ $data['module'] }}</span>
                @endif
                <span class="text-[10px] text-gray-400">{{ $n->created_at->diffForHumans() }}</span>
                <span class="text-[10px] text-gray-300">{{ $n->created_at->format('d M Y, H:i') }}</span>
            </div>
        </div>
        <div class="flex items-center gap-1 flex-shrink-0">
            @if(!$n->read_at)
            <form method="POST" action="{{ route('admin.notifications.read', $n->id) }}" style="display:inline">@csrf
                <button type="submit" title="Mark read" style="padding:4px;border:none;background:none;cursor:pointer;color:#9ca3af" onmouseover="this.style.color='#3b82f6'" onmouseout="this.style.color='#9ca3af'">
                    <svg style="width:14px;height:14px" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                </button>
            </form>
            @endif
            <form method="POST" action="{{ route('admin.notifications.destroy', $n->id) }}" style="display:inline">@csrf @method('DELETE')
                <button type="submit" title="Delete" style="padding:4px;border:none;background:none;cursor:pointer;color:#d1d5db" onmouseover="this.style.color='#ef4444'" onmouseout="this.style.color='#d1d5db'">
                    <svg style="width:14px;height:14px" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </form>
        </div>
    </div>
    @empty
    <div style="padding:60px;text-align:center">
        <svg style="width:40px;height:40px;color:#e5e7eb;margin:0 auto 12px" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
        <p style="font-size:14px;font-weight:600;color:#6b7280">No notifications</p>
        <p style="font-size:12px;color:#9ca3af;margin-top:4px">You're all caught up!</p>
    </div>
    @endforelse
</div>

@if($notifications->hasPages())
<div class="mt-4">{{ $notifications->links() }}</div>
@endif

</div>
@endsection
