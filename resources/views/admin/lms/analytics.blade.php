@extends('layouts.app')
@section('page_title', 'LMS Analytics')
@section('breadcrumb')<a href="{{ route('admin.lms.index') }}" style="color:var(--primary)">LMS</a><span class="mx-2">/</span><span>Analytics</span>@endsection

@section('content')
<div class="space-y-5">

<div style="display:flex;align-items:center;gap:14px">
    <div style="width:48px;height:48px;border-radius:16px;display:flex;align-items:center;justify-content:center;background:linear-gradient(135deg, var(--primary), #1d4ed8)">
        <svg style="width:24px;height:24px;color:#fff" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
    </div>
    <div>
        <h1 style="font-size:20px;font-weight:800;color:#111827">LMS Analytics</h1>
        <p style="font-size:12px;color:#9ca3af">Platform-wide engagement and performance metrics</p>
    </div>
</div>

{{-- KPIs --}}
<div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(150px, 1fr));gap:12px">
    <div class="card" style="padding:16px;text-align:center;position:relative;overflow:hidden"><div style="position:absolute;top:0;left:0;width:100%;height:3px;background:var(--primary)"></div>
        <p style="font-size:24px;font-weight:900;color:#111827">{{ $courses->count() }}</p><p style="font-size:10px;color:#9ca3af;margin-top:4px">Courses</p></div>
    <div class="card" style="padding:16px;text-align:center;position:relative;overflow:hidden"><div style="position:absolute;top:0;left:0;width:100%;height:3px;background:#3b82f6"></div>
        <p style="font-size:24px;font-weight:900;color:#3b82f6">{{ $totalStudents }}</p><p style="font-size:10px;color:#9ca3af;margin-top:4px">Students</p></div>
    <div class="card" style="padding:16px;text-align:center;position:relative;overflow:hidden"><div style="position:absolute;top:0;left:0;width:100%;height:3px;background:#8b5cf6"></div>
        <p style="font-size:24px;font-weight:900;color:#8b5cf6">{{ $totalLessons }}</p><p style="font-size:10px;color:#9ca3af;margin-top:4px">Lessons</p></div>
    <div class="card" style="padding:16px;text-align:center;position:relative;overflow:hidden"><div style="position:absolute;top:0;left:0;width:100%;height:3px;background:#10b981"></div>
        <p style="font-size:24px;font-weight:900;color:#059669">{{ round($avgCompletion) }}%</p><p style="font-size:10px;color:#9ca3af;margin-top:4px">Avg Completion</p></div>
    <div class="card" style="padding:16px;text-align:center;position:relative;overflow:hidden"><div style="position:absolute;top:0;left:0;width:100%;height:3px;background:#f59e0b"></div>
        <p style="font-size:24px;font-weight:900;color:#d97706">{{ round($quizAvg) }}%</p><p style="font-size:10px;color:#9ca3af;margin-top:4px">Avg Quiz Score</p></div>
</div>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:16px">
    {{-- Submission stats --}}
    <div class="card" style="padding:20px">
        <h3 style="font-size:13px;font-weight:700;color:#111827;margin-bottom:12px">Assignment Submissions</h3>
        @foreach(['submitted' => ['Pending', '#3b82f6'], 'graded' => ['Graded', '#059669'], 'returned' => ['Returned', '#d97706'], 'resubmit_requested' => ['Resubmit', '#ef4444']] as $key => [$label, $color])
        @php $cnt = $submissionStats[$key] ?? 0; $total = array_sum($submissionStats->toArray()); $pct = $total > 0 ? round($cnt / $total * 100) : 0; @endphp
        <div style="display:flex;align-items:center;gap:10px;margin-bottom:8px">
            <span style="font-size:11px;color:#6b7280;width:70px">{{ $label }}</span>
            <div style="flex:1;height:6px;background:#f3f4f6;border-radius:20px;overflow:hidden"><div style="height:100%;border-radius:20px;width:{{ $pct }}%;background:{{ $color }}"></div></div>
            <span style="font-size:11px;font-weight:700;color:#111827;min-width:24px;text-align:right">{{ $cnt }}</span>
        </div>
        @endforeach
    </div>

    {{-- Top courses --}}
    <div class="card" style="padding:0;overflow:hidden">
        <div style="padding:14px 20px;background:#f9fafb;border-bottom:1px solid #f3f4f6">
            <h3 style="font-size:11px;font-weight:700;color:#6b7280;text-transform:uppercase;letter-spacing:0.5px">Top Courses by Enrollment</h3>
        </div>
        @foreach($topCourses as $c)
        <div style="display:flex;align-items:center;gap:10px;padding:10px 20px;border-bottom:1px solid #f9fafb">
            <div style="flex:1;min-width:0">
                <p style="font-size:12px;font-weight:600;color:#111827;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">{{ $c->title }}</p>
                <p style="font-size:9px;color:#9ca3af">{{ $c->teacher?->name }}</p>
            </div>
            <span style="font-size:12px;font-weight:700;color:var(--primary)">{{ $c->enrollments_count }}</span>
        </div>
        @endforeach
    </div>
</div>

</div>
@endsection
