@extends('layouts.app')
@section('page_title', $course->title)
@section('breadcrumb')<a href="{{ route('admin.lms.index') }}" style="color:var(--primary)">LMS</a><span class="mx-2">/</span><span>{{ Str::limit($course->title, 30) }}</span>@endsection

@section('content')
<div class="space-y-5" x-data="{ showModule: false, editCourse: false }">

{{-- Header --}}
<div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:16px">
    <div>
        <h1 style="font-size:20px;font-weight:800;color:#111827">{{ $course->title }}</h1>
        <p style="font-size:12px;color:#9ca3af;margin-top:4px">{{ $course->class_?->name ?? 'All' }} · {{ $course->subject?->name ?? 'General' }} · {{ $course->teacher?->name }}</p>
    </div>
    <div style="display:flex;align-items:center;gap:8px">
        <span style="font-size:9px;font-weight:700;padding:4px 10px;border-radius:20px;text-transform:uppercase;{{ $course->status === 'published' ? 'background:#ecfdf5;color:#059669' : 'background:#fffbeb;color:#d97706' }}">{{ $course->status }}</span>
        <form method="POST" action="{{ route('admin.lms.courses.update', $course) }}" style="display:inline">@csrf @method('PUT')
            <input type="hidden" name="title" value="{{ $course->title }}">
            <input type="hidden" name="description" value="{{ $course->description }}">
            @if($course->status === 'draft')
            <button type="submit" name="status" value="published" class="btn-primary" style="font-size:11px;padding:6px 14px">Publish</button>
            @else
            <button type="submit" name="status" value="draft" style="font-size:11px;padding:6px 14px;background:#f3f4f6;color:#6b7280;border-radius:8px;border:none;cursor:pointer">Unpublish</button>
            @endif
        </form>
        <form method="POST" action="{{ route('admin.lms.courses.clone', $course) }}" style="display:inline">@csrf
            <button type="submit" style="font-size:11px;padding:6px 14px;background:#f3f4f6;color:#6b7280;border-radius:8px;border:none;cursor:pointer">Clone</button>
        </form>
        <form method="POST" action="{{ route('admin.lms.courses.copy-term', $course) }}" style="display:inline">@csrf
            <button type="submit" style="font-size:11px;padding:6px 14px;background:#fef3c7;color:#d97706;border-radius:8px;border:none;cursor:pointer">Copy to Term</button>
        </form>
        <a href="{{ route('admin.lms.enrollments', $course) }}" style="font-size:11px;padding:6px 14px;background:#eff6ff;color:#3b82f6;border-radius:8px;text-decoration:none">{{ $enrolledCount }} Students</a>
        <a href="{{ route('admin.lms.discussions', $course) }}" style="font-size:11px;padding:6px 14px;background:#faf5ff;color:#8b5cf6;border-radius:8px;text-decoration:none">Discussions</a>
        <a href="{{ route('admin.lms.progress', $course) }}" style="font-size:11px;padding:6px 14px;background:#ecfdf5;color:#059669;border-radius:8px;text-decoration:none">Progress</a>
    </div>
</div>

{{-- Stats --}}
<div class="card" style="padding:16px">
    <div style="display:flex;align-items:center;gap:20px;flex-wrap:wrap">
        <div style="display:flex;align-items:center;gap:10px">
            <span style="width:32px;height:32px;border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:10px;font-weight:900;background:var(--primary-soft);color:var(--primary)">{{ $course->modules->count() }}</span>
            <div><p style="font-size:12px;font-weight:700;color:#111827">{{ $course->modules->count() }}</p><p style="font-size:9px;color:#9ca3af">Modules</p></div>
        </div>
        <div style="display:flex;align-items:center;gap:10px">
            <span style="width:32px;height:32px;border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:10px;font-weight:900;background:#eff6ff;color:#3b82f6">{{ $course->lessonsCount() }}</span>
            <div><p style="font-size:12px;font-weight:700;color:#111827">{{ $course->lessonsCount() }}</p><p style="font-size:9px;color:#9ca3af">Lessons</p></div>
        </div>
        <div style="display:flex;align-items:center;gap:10px">
            <span style="width:32px;height:32px;border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:10px;font-weight:900;background:#faf5ff;color:#8b5cf6">{{ $enrolledCount }}</span>
            <div><p style="font-size:12px;font-weight:700;color:#111827">{{ $enrolledCount }}</p><p style="font-size:9px;color:#9ca3af">Students</p></div>
        </div>
        <div style="display:flex;align-items:center;gap:10px">
            <span style="width:32px;height:32px;border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:10px;font-weight:900;{{ $avgProgress >= 50 ? 'background:#ecfdf5;color:#059669' : 'background:#fffbeb;color:#d97706' }}">{{ $avgProgress }}%</span>
            <div><p style="font-size:12px;font-weight:700;color:#111827">{{ $avgProgress }}%</p><p style="font-size:9px;color:#9ca3af">Avg Progress</p></div>
        </div>
    </div>
</div>

{{-- Modules + Lessons --}}
<div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:4px">
    <h2 style="font-size:14px;font-weight:700;color:#111827">Course Content</h2>
    <button @click="showModule = true" class="btn-primary" style="font-size:11px;padding:6px 14px;gap:4px">
        <svg style="width:12px;height:12px" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
        Add Module
    </button>
</div>

@forelse($course->modules as $mod)
<div class="card" style="padding:0;overflow:hidden">
    <div style="padding:14px 20px;display:flex;align-items:center;justify-content:space-between;background:#f9fafb;border-bottom:1px solid #f3f4f6">
        <div style="display:flex;align-items:center;gap:10px">
            <span style="width:28px;height:28px;border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:11px;font-weight:900;background:var(--primary-soft);color:var(--primary)">{{ $mod->sort_order }}</span>
            <div>
                <p style="font-size:13px;font-weight:700;color:#111827">{{ $mod->title }}</p>
                @if($mod->description)<p style="font-size:10px;color:#9ca3af">{{ $mod->description }}</p>@endif
            </div>
        </div>
        <div style="display:flex;align-items:center;gap:6px">
            <span style="font-size:9px;color:#9ca3af">{{ $mod->lessons->count() }} lessons</span>
            <a href="{{ route('admin.lms.lessons.create', $mod) }}" style="font-size:10px;font-weight:600;padding:4px 10px;border-radius:6px;background:var(--primary-soft);color:var(--primary);text-decoration:none">+ Lesson</a>
        </div>
    </div>

    @forelse($mod->lessons as $lesson)
    <a href="{{ route('admin.lms.lessons.show', $lesson) }}" style="display:flex;align-items:center;gap:12px;padding:12px 20px;border-bottom:1px solid #f9fafb;text-decoration:none;transition:background .15s" onmouseover="this.style.background='#f9fafb'" onmouseout="this.style.background=''">
        <svg style="width:16px;height:16px;color:{{ $lesson->is_published ? 'var(--primary)' : '#d1d5db' }};flex-shrink:0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $lesson->typeIcon() }}"/></svg>
        <div style="flex:1;min-width:0">
            <p style="font-size:12px;font-weight:600;color:#111827">{{ $lesson->title }}</p>
            <p style="font-size:9px;color:#9ca3af">{{ \App\Models\LmsLesson::TYPES[$lesson->type] ?? $lesson->type }}{{ $lesson->duration_minutes ? ' · ' . $lesson->duration_minutes . ' min' : '' }}</p>
        </div>
        @if(!$lesson->is_published)<span style="font-size:8px;font-weight:700;padding:2px 6px;border-radius:10px;background:#fffbeb;color:#d97706">DRAFT</span>@endif
        <svg style="width:14px;height:14px;color:#d1d5db" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
    </a>
    @empty
    <div style="padding:24px;text-align:center;font-size:12px;color:#9ca3af">No lessons yet. <a href="{{ route('admin.lms.lessons.create', $mod) }}" style="color:var(--primary);font-weight:600">Add one</a></div>
    @endforelse
</div>
@empty
<div class="card" style="padding:40px;text-align:center">
    <p style="font-size:12px;color:#9ca3af">No modules yet. Add your first module to start building the course.</p>
</div>
@endforelse

{{-- Assignments --}}
<div style="display:flex;align-items:center;justify-content:space-between;margin-top:8px;margin-bottom:4px">
    <h2 style="font-size:14px;font-weight:700;color:#111827">Assignments ({{ $course->assignments->count() }})</h2>
    <a href="{{ route('admin.lms.assignments.create', $course) }}" class="btn-primary" style="font-size:11px;padding:6px 14px;gap:4px;text-decoration:none">+ Assignment</a>
</div>
@forelse($course->assignments as $a)
<a href="{{ route('admin.lms.assignments.show', $a) }}" class="card" style="padding:14px 20px;display:flex;align-items:center;gap:12px;text-decoration:none;transition:background .15s" onmouseover="this.style.background='#f9fafb'" onmouseout="this.style.background=''">
    <svg style="width:18px;height:18px;color:var(--primary);flex-shrink:0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
    <div style="flex:1">
        <p style="font-size:12px;font-weight:600;color:#111827">{{ $a->title }}</p>
        <p style="font-size:9px;color:#9ca3af">{{ ucfirst($a->submission_type) }} · {{ $a->max_score }} pts{{ $a->due_date ? ' · Due ' . $a->due_date->format('d M') : '' }} · {{ $a->submittedCount() }} submitted</p>
    </div>
    <svg style="width:14px;height:14px;color:#d1d5db" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
</a>
@empty
<div class="card" style="padding:20px;text-align:center;font-size:12px;color:#9ca3af">No assignments yet.</div>
@endforelse

{{-- Quizzes --}}
<div style="display:flex;align-items:center;justify-content:space-between;margin-top:8px;margin-bottom:4px">
    <h2 style="font-size:14px;font-weight:700;color:#111827">Quizzes ({{ $course->quizzes->count() }})</h2>
    <a href="{{ route('admin.lms.quizzes.create', $course) }}" class="btn-primary" style="font-size:11px;padding:6px 14px;gap:4px;text-decoration:none">+ Quiz</a>
</div>
@forelse($course->quizzes as $qz)
<a href="{{ route('admin.lms.quiz', $qz) }}" class="card" style="padding:14px 20px;display:flex;align-items:center;gap:12px;text-decoration:none;transition:background .15s" onmouseover="this.style.background='#f9fafb'" onmouseout="this.style.background=''">
    <svg style="width:18px;height:18px;color:#8b5cf6;flex-shrink:0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
    <div style="flex:1">
        <p style="font-size:12px;font-weight:600;color:#111827">{{ $qz->title }}</p>
        <p style="font-size:9px;color:#9ca3af">{{ $qz->questions()->count() }} questions · {{ $qz->time_limit_minutes ? $qz->time_limit_minutes . ' min' : 'No limit' }} · {{ $qz->attempts()->count() }} attempts</p>
    </div>
    @if(!$qz->is_published)<span style="font-size:8px;font-weight:700;padding:2px 6px;border-radius:10px;background:#fffbeb;color:#d97706">DRAFT</span>@endif
    <svg style="width:14px;height:14px;color:#d1d5db" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
</a>
@empty
<div class="card" style="padding:20px;text-align:center;font-size:12px;color:#9ca3af">No quizzes yet.</div>
@endforelse

{{-- Add Module Modal --}}
<div x-show="showModule" x-cloak style="position:fixed;inset:0;z-index:50;display:flex;align-items:center;justify-content:center;padding:16px">
    <div style="position:fixed;inset:0;background:rgba(0,0,0,.5);backdrop-filter:blur(4px)" @click="showModule = false"></div>
    <div style="position:relative;background:#fff;border-radius:16px;box-shadow:0 25px 50px -12px rgba(0,0,0,.25);max-width:400px;width:100%;z-index:10;overflow:hidden" @click.stop>
        <div style="padding:16px 24px;background:linear-gradient(90deg, var(--primary), #1d4ed8)"><h3 style="font-size:14px;font-weight:700;color:#fff">Add Module</h3></div>
        <form method="POST" action="{{ route('admin.lms.modules.store', $course) }}" style="padding:24px;display:flex;flex-direction:column;gap:16px">
            @csrf
            <div>
                <label style="font-size:10px;font-weight:600;color:#6b7280;text-transform:uppercase">Title <span style="color:#ef4444">*</span></label>
                <input type="text" name="title" required class="form-input" style="width:100%;margin-top:4px" placeholder="e.g. Module 1: Introduction">
            </div>
            <div>
                <label style="font-size:10px;font-weight:600;color:#6b7280;text-transform:uppercase">Description</label>
                <textarea name="description" rows="2" class="form-input" style="width:100%;margin-top:4px" placeholder="What this module covers..."></textarea>
            </div>
            <div style="display:flex;gap:8px">
                <button type="submit" class="btn-primary" style="flex:1;justify-content:center">Add Module</button>
                <button type="button" @click="showModule = false" style="padding:8px 16px;font-size:13px;color:#6b7280;background:#f3f4f6;border-radius:8px;border:none;cursor:pointer">Cancel</button>
            </div>
        </form>
    </div>
</div>

</div>
@endsection
