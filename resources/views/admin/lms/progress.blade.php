@extends('layouts.app')
@section('page_title', 'Progress')
@section('breadcrumb')<a href="{{ route('admin.lms.index') }}" style="color:var(--primary)">LMS</a><span class="mx-2">/</span><a href="{{ route('admin.lms.course', $course) }}" style="color:var(--primary)">{{ Str::limit($course->title, 20) }}</a><span class="mx-2">/</span><span>Progress</span>@endsection

@section('content')
<div class="space-y-5">

<div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px">
    <div>
        <h1 style="font-size:18px;font-weight:800;color:#111827">Student Progress</h1>
        <p style="font-size:11px;color:#9ca3af">{{ $course->title }} &middot; {{ count($studentProgress) }} students &middot; {{ $totalLessons }} lessons</p>
    </div>
</div>

{{-- Stats --}}
<div class="card" style="padding:16px">
    <div style="display:flex;align-items:center;gap:20px;flex-wrap:wrap">
        <div style="display:flex;align-items:center;gap:10px">
            <span style="width:32px;height:32px;border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:10px;font-weight:900;background:var(--primary-soft);color:var(--primary)">{{ $avgProgress }}%</span>
            <div><p style="font-size:12px;font-weight:700;color:#111827">{{ $avgProgress }}%</p><p style="font-size:9px;color:#9ca3af">Avg Progress</p></div>
        </div>
        <div style="width:1px;height:24px;background:#e5e7eb"></div>
        <div style="display:flex;align-items:center;gap:10px">
            <span style="width:32px;height:32px;border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:10px;font-weight:900;background:#eff6ff;color:#3b82f6">{{ $totalLessons }}</span>
            <div><p style="font-size:12px;font-weight:700;color:#111827">{{ $totalLessons }}</p><p style="font-size:9px;color:#9ca3af">Total Lessons</p></div>
        </div>
        @if($atRiskCount > 0)
        <div style="display:flex;align-items:center;gap:10px">
            <span style="width:32px;height:32px;border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:10px;font-weight:900;background:#fef2f2;color:#ef4444">{{ $atRiskCount }}</span>
            <div><p style="font-size:12px;font-weight:700;color:#ef4444">{{ $atRiskCount }}</p><p style="font-size:9px;color:#9ca3af">At Risk (7d+ inactive)</p></div>
        </div>
        @endif
    </div>
</div>

{{-- Student progress table --}}
<div class="card" style="padding:0;overflow:hidden">
    <div style="padding:12px 20px;background:#f9fafb;border-bottom:1px solid #f3f4f6;display:grid;grid-template-columns:3fr 1fr 1fr 1fr 1fr 2fr;gap:8px;font-size:10px;font-weight:700;color:#6b7280;text-transform:uppercase;letter-spacing:0.5px">
        <span>Student</span><span style="text-align:center">Completed</span><span style="text-align:center">Time</span><span style="text-align:center">Streak</span><span style="text-align:center">Status</span><span>Progress</span>
    </div>
    @forelse($studentProgress as $sp)
    <div style="display:grid;grid-template-columns:3fr 1fr 1fr 1fr 1fr 2fr;gap:8px;align-items:center;padding:12px 20px;border-bottom:1px solid #f9fafb;{{ $sp['at_risk'] ? 'background:#fef2f2' : '' }}">
        <div style="display:flex;align-items:center;gap:10px">
            <span style="width:30px;height:30px;border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:9px;font-weight:700;flex-shrink:0;{{ $sp['at_risk'] ? 'background:#fef2f2;color:#ef4444' : 'background:var(--primary-soft);color:var(--primary)' }}">{{ strtoupper(substr($sp['student']?->full_name ?? '?', 0, 2)) }}</span>
            <div>
                <p style="font-size:12px;font-weight:600;color:#111827">{{ $sp['student']?->full_name }}</p>
                <p style="font-size:9px;color:#9ca3af">{{ $sp['last_active'] ? 'Active ' . $sp['last_active']->diffForHumans() : 'Never' }}</p>
            </div>
        </div>
        <p style="text-align:center;font-size:12px;font-weight:700;color:#111827">{{ $sp['completed'] }}/{{ $sp['total'] }}</p>
        <p style="text-align:center;font-size:11px;color:#6b7280">{{ $sp['time_seconds'] >= 3600 ? round($sp['time_seconds']/3600, 1) . 'h' : round($sp['time_seconds']/60) . 'm' }}</p>
        <div style="text-align:center">
            @if($sp['streak'] > 0)
            <span style="font-size:11px;font-weight:700;color:#f59e0b">{{ $sp['streak'] }}d 🔥</span>
            @else
            <span style="font-size:11px;color:#d1d5db">—</span>
            @endif
        </div>
        <div style="text-align:center">
            @if($sp['at_risk'])
            <span style="font-size:8px;font-weight:700;padding:2px 6px;border-radius:10px;background:#fef2f2;color:#ef4444">AT RISK</span>
            @elseif($sp['pct'] >= 100)
            <span style="font-size:8px;font-weight:700;padding:2px 6px;border-radius:10px;background:#ecfdf5;color:#059669">COMPLETE</span>
            @elseif($sp['pct'] > 0)
            <span style="font-size:8px;font-weight:700;padding:2px 6px;border-radius:10px;background:#eff6ff;color:#3b82f6">IN PROGRESS</span>
            @else
            <span style="font-size:8px;font-weight:700;padding:2px 6px;border-radius:10px;background:#f3f4f6;color:#9ca3af">NOT STARTED</span>
            @endif
        </div>
        <div style="display:flex;align-items:center;gap:6px">
            <div style="flex:1;height:4px;background:#f3f4f6;border-radius:20px;overflow:hidden">
                <div style="height:100%;border-radius:20px;width:{{ $sp['pct'] }}%;background:{{ $sp['pct'] >= 100 ? '#10b981' : ($sp['at_risk'] ? '#ef4444' : 'var(--primary)') }}"></div>
            </div>
            <span style="font-size:10px;font-weight:700;min-width:28px;text-align:right;color:{{ $sp['pct'] >= 100 ? '#059669' : ($sp['at_risk'] ? '#ef4444' : 'var(--primary)') }}">{{ $sp['pct'] }}%</span>
        </div>
    </div>
    @empty
    <div style="padding:40px;text-align:center;font-size:12px;color:#9ca3af">No enrolled students.</div>
    @endforelse
</div>

</div>
@endsection
