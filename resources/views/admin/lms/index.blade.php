@extends('layouts.app')
@section('page_title', 'Learning Platform')
@section('breadcrumb')<span>LMS</span>@endsection

@section('content')
<div class="space-y-5">

<div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:16px">
    <div style="display:flex;align-items:center;gap:16px">
        <div style="width:48px;height:48px;border-radius:16px;display:flex;align-items:center;justify-content:center;background:linear-gradient(135deg, var(--primary), #1d4ed8)">
            <svg style="width:24px;height:24px;color:#fff" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
        </div>
        <div>
            <h1 style="font-size:20px;font-weight:800;color:#111827">Learning Platform</h1>
            <p style="font-size:12px;color:#9ca3af;margin-top:2px">Courses, lessons, assignments, and quizzes</p>
        </div>
    </div>
    <a href="{{ route('admin.lms.create') }}" class="btn-primary" style="font-size:12px;gap:6px">
        <svg style="width:14px;height:14px" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
        New Course
    </a>
</div>

{{-- Stats --}}
<div class="card" style="padding:16px">
    <div style="display:flex;align-items:center;gap:20px;flex-wrap:wrap">
        <div style="display:flex;align-items:center;gap:10px">
            <span style="width:32px;height:32px;border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:10px;font-weight:900;background:var(--primary-soft);color:var(--primary)">{{ $totalCourses }}</span>
            <div><p style="font-size:12px;font-weight:700;color:#111827">{{ $totalCourses }}</p><p style="font-size:9px;color:#9ca3af">Courses</p></div>
        </div>
        <div style="width:1px;height:24px;background:#e5e7eb"></div>
        <div style="display:flex;align-items:center;gap:10px">
            <span style="width:32px;height:32px;border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:10px;font-weight:900;background:#ecfdf5;color:#059669">{{ $published }}</span>
            <div><p style="font-size:12px;font-weight:700;color:#111827">{{ $published }}</p><p style="font-size:9px;color:#9ca3af">Published</p></div>
        </div>
        <div style="display:flex;align-items:center;gap:10px">
            <span style="width:32px;height:32px;border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:10px;font-weight:900;background:#eff6ff;color:#3b82f6">{{ $totalLessons }}</span>
            <div><p style="font-size:12px;font-weight:700;color:#111827">{{ $totalLessons }}</p><p style="font-size:9px;color:#9ca3af">Lessons</p></div>
        </div>
        <div style="display:flex;align-items:center;gap:10px">
            <span style="width:32px;height:32px;border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:10px;font-weight:900;background:#faf5ff;color:#8b5cf6">{{ $totalEnrollments }}</span>
            <div><p style="font-size:12px;font-weight:700;color:#111827">{{ $totalEnrollments }}</p><p style="font-size:9px;color:#9ca3af">Enrollments</p></div>
        </div>
    </div>
</div>

{{-- Courses Grid --}}
@if($courses->isEmpty())
<div class="card" style="padding:60px;text-align:center">
    <div style="width:64px;height:64px;border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 16px;background:var(--primary-soft)">
        <svg style="width:32px;height:32px;color:var(--primary)" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
    </div>
    <p style="font-size:14px;font-weight:700;color:#111827">No courses yet</p>
    <p style="font-size:12px;color:#9ca3af;margin-top:4px">Create your first course to get started.</p>
</div>
@else
<div style="display:grid;grid-template-columns:repeat(auto-fill, minmax(300px, 1fr));gap:16px">
    @foreach($courses as $c)
    <a href="{{ route('admin.lms.course', $c) }}" class="card" style="padding:0;overflow:hidden;text-decoration:none;transition:all .2s;display:block">
        <div style="height:4px;background:{{ $c->status === 'published' ? 'var(--primary)' : ($c->status === 'archived' ? '#9ca3af' : '#f59e0b') }}"></div>
        <div style="padding:20px">
            <div style="display:flex;align-items:start;justify-content:space-between;gap:8px;margin-bottom:12px">
                <div>
                    <p style="font-size:14px;font-weight:700;color:#111827;line-height:1.3">{{ $c->title }}</p>
                    <p style="font-size:10px;color:#9ca3af;margin-top:4px">{{ $c->class_?->name ?? 'No class' }} · {{ $c->subject?->name ?? 'General' }}</p>
                </div>
                <span style="font-size:8px;font-weight:700;padding:2px 8px;border-radius:20px;text-transform:uppercase;letter-spacing:0.5px;white-space:nowrap;{{ $c->status === 'published' ? 'background:#ecfdf5;color:#059669' : ($c->status === 'archived' ? 'background:#f3f4f6;color:#6b7280' : 'background:#fffbeb;color:#d97706') }}">{{ $c->status }}</span>
            </div>
            <div style="display:flex;align-items:center;gap:8px;margin-bottom:12px">
                <span style="width:24px;height:24px;border-radius:6px;display:flex;align-items:center;justify-content:center;font-size:8px;font-weight:700;background:var(--primary-soft);color:var(--primary)">{{ strtoupper(substr($c->teacher?->name ?? '?', 0, 2)) }}</span>
                <span style="font-size:11px;color:#6b7280">{{ $c->teacher?->name }}</span>
            </div>
            <div style="display:flex;align-items:center;gap:16px;font-size:10px;color:#9ca3af">
                <span>{{ $c->modules_count }} modules</span>
                <span>{{ $lessonCounts[$c->id] ?? 0 }} lessons</span>
                <span>{{ $c->enrollments_count }} students</span>
            </div>
            @if($c->enrollments_count > 0)
            @php $avg = $c->avgProgress(); @endphp
            <div style="display:flex;align-items:center;gap:8px;margin-top:10px">
                <div style="flex:1;height:4px;background:#f3f4f6;border-radius:20px;overflow:hidden">
                    <div style="height:100%;border-radius:20px;background:var(--primary);width:{{ $avg }}%"></div>
                </div>
                <span style="font-size:10px;font-weight:700;color:var(--primary)">{{ $avg }}%</span>
            </div>
            @endif
        </div>
    </a>
    @endforeach
</div>
@endif

</div>
@endsection
