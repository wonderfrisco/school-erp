@extends('layouts.app')
@section('page_title', 'Content Calendar')
@section('breadcrumb')<a href="{{ route('admin.lms.index') }}" style="color:var(--primary)">LMS</a><span class="mx-2">/</span><span>Calendar</span>@endsection

@section('content')
<div class="space-y-5">

<div style="display:flex;align-items:center;justify-content:space-between;gap:12px">
    <div style="display:flex;align-items:center;gap:14px">
        <div style="width:48px;height:48px;border-radius:16px;display:flex;align-items:center;justify-content:center;background:linear-gradient(135deg, var(--primary), #1d4ed8)">
            <svg style="width:24px;height:24px;color:#fff" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
        </div>
        <div>
            <h1 style="font-size:20px;font-weight:800;color:#111827">Content Calendar</h1>
            <p style="font-size:12px;color:#9ca3af">Assignments and quiz deadlines across all courses</p>
        </div>
    </div>
</div>

@if($events->isEmpty())
<div class="card" style="padding:60px;text-align:center">
    <p style="font-size:14px;font-weight:700;color:#111827">No upcoming deadlines</p>
    <p style="font-size:12px;color:#9ca3af;margin-top:4px">Create assignments or quizzes with due dates to see them here.</p>
</div>
@else
@php $grouped = $events->groupBy('date'); @endphp
@foreach($grouped as $date => $dayEvents)
<div>
    <div style="display:flex;align-items:center;gap:10px;margin-bottom:8px">
        <div style="width:40px;height:40px;border-radius:10px;display:flex;flex-direction:column;align-items:center;justify-content:center;font-weight:900;{{ \Carbon\Carbon::parse($date)->isToday() ? 'background:var(--primary);color:#fff' : 'background:#f3f4f6;color:#6b7280' }}">
            <span style="font-size:14px;line-height:1">{{ \Carbon\Carbon::parse($date)->format('d') }}</span>
            <span style="font-size:8px;text-transform:uppercase">{{ \Carbon\Carbon::parse($date)->format('M') }}</span>
        </div>
        <div>
            <p style="font-size:13px;font-weight:700;color:#111827">{{ \Carbon\Carbon::parse($date)->format('l') }}</p>
            <p style="font-size:10px;color:#9ca3af">{{ \Carbon\Carbon::parse($date)->format('d F Y') }}{{ \Carbon\Carbon::parse($date)->isToday() ? ' · Today' : '' }}</p>
        </div>
    </div>
    <div style="display:flex;flex-direction:column;gap:6px;margin-left:20px;padding-left:20px;border-left:2px solid #f3f4f6">
        @foreach($dayEvents as $ev)
        <a href="{{ $ev['url'] }}" class="card" style="padding:12px 16px;display:flex;align-items:center;gap:10px;text-decoration:none;transition:all .15s" onmouseover="this.style.transform='translateX(4px)'" onmouseout="this.style.transform=''">
            <div style="width:8px;height:8px;border-radius:50%;flex-shrink:0;background:{{ $ev['type'] === 'assignment' ? 'var(--primary)' : '#8b5cf6' }}"></div>
            <div style="flex:1">
                <p style="font-size:12px;font-weight:600;color:#111827">{{ $ev['title'] }}</p>
                <p style="font-size:10px;color:#9ca3af">{{ $ev['course'] }}</p>
            </div>
            <span style="font-size:8px;font-weight:700;padding:2px 8px;border-radius:10px;text-transform:uppercase;{{ $ev['type'] === 'assignment' ? 'background:#ecfdf5;color:#059669' : 'background:#faf5ff;color:#8b5cf6' }}">{{ $ev['type'] }}</span>
        </a>
        @endforeach
    </div>
</div>
@endforeach
@endif

</div>
@endsection
