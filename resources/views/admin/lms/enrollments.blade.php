@extends('layouts.app')
@section('page_title', 'Enrollments')
@section('breadcrumb')<a href="{{ route('admin.lms.index') }}" style="color:var(--primary)">LMS</a><span class="mx-2">/</span><a href="{{ route('admin.lms.course', $course) }}" style="color:var(--primary)">{{ Str::limit($course->title, 20) }}</a><span class="mx-2">/</span><span>Enrollments</span>@endsection

@section('content')
<div class="space-y-5">

<div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px">
    <div>
        <h1 style="font-size:18px;font-weight:800;color:#111827">Enrollments — {{ $course->title }}</h1>
        <p style="font-size:12px;color:#9ca3af">{{ $enrollments->count() }} enrolled · {{ $course->class_?->name ?? 'All' }}</p>
    </div>
    <form method="POST" action="{{ route('admin.lms.enroll-all', $course) }}" style="display:inline">@csrf
        <button type="submit" class="btn-primary" style="font-size:11px;padding:6px 14px">Enroll All Class Students</button>
    </form>
</div>

{{-- Enrolled --}}
<div class="card" style="padding:0;overflow:hidden">
    <div style="padding:12px 20px;background:#f9fafb;border-bottom:1px solid #f3f4f6;display:flex;align-items:center;gap:8px">
        <span style="font-size:10px;font-weight:700;color:#6b7280;text-transform:uppercase;letter-spacing:0.5px">Enrolled ({{ $enrollments->count() }})</span>
    </div>
    @forelse($enrollments as $e)
    <div style="display:flex;align-items:center;gap:12px;padding:10px 20px;border-bottom:1px solid #f9fafb">
        <span style="width:32px;height:32px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:9px;font-weight:700;background:var(--primary-soft);color:var(--primary)">{{ strtoupper(substr($e->student?->full_name ?? '?', 0, 2)) }}</span>
        <div style="flex:1;min-width:0">
            <p style="font-size:12px;font-weight:600;color:#111827">{{ $e->student?->full_name }}</p>
            <p style="font-size:9px;color:#9ca3af">Enrolled {{ $e->enrolled_at?->diffForHumans() }}</p>
        </div>
        <div style="width:80px">
            <div style="height:4px;background:#f3f4f6;border-radius:20px;overflow:hidden">
                <div style="height:100%;border-radius:20px;background:var(--primary);width:{{ $e->progress_percent }}%"></div>
            </div>
        </div>
        <span style="font-size:10px;font-weight:700;color:var(--primary);min-width:32px;text-align:right">{{ $e->progress_percent }}%</span>
    </div>
    @empty
    <div style="padding:40px;text-align:center;font-size:12px;color:#9ca3af">No students enrolled yet.</div>
    @endforelse
</div>

</div>
@endsection
