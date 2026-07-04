@extends('layouts.app')
@section('page_title', 'Create Quiz')
@section('breadcrumb')<a href="{{ route('admin.lms.index') }}" style="color:var(--primary)">LMS</a><span class="mx-2">/</span><a href="{{ route('admin.lms.course', $course) }}" style="color:var(--primary)">{{ Str::limit($course->title, 20) }}</a><span class="mx-2">/</span><span>New Quiz</span>@endsection

@section('content')
<div style="max-width:600px">
<div class="card" style="padding:0;overflow:hidden">
    <div style="padding:16px 24px;background:linear-gradient(90deg, var(--primary), #1d4ed8)">
        <h2 style="font-size:14px;font-weight:700;color:#fff">Create Quiz</h2>
        <p style="font-size:10px;color:rgba(255,255,255,.7)">{{ $course->title }}</p>
    </div>
    <form method="POST" action="{{ route('admin.lms.quizzes.store', $course) }}" style="padding:24px;display:flex;flex-direction:column;gap:16px">
        @csrf
        <div>
            <label style="font-size:10px;font-weight:600;color:#6b7280;text-transform:uppercase">Quiz Title <span style="color:#ef4444">*</span></label>
            <input type="text" name="title" required class="form-input" style="width:100%;margin-top:4px;font-size:14px" placeholder="e.g. Chapter 3 Quiz">
        </div>
        <div>
            <label style="font-size:10px;font-weight:600;color:#6b7280;text-transform:uppercase">Instructions</label>
            <textarea name="instructions" rows="3" class="form-input" style="width:100%;margin-top:4px" placeholder="Read each question carefully..."></textarea>
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:12px">
            <div>
                <label style="font-size:10px;font-weight:600;color:#6b7280;text-transform:uppercase">Time Limit (min)</label>
                <input type="number" name="time_limit_minutes" min="1" class="form-input" style="width:100%;margin-top:4px" placeholder="30">
            </div>
            <div>
                <label style="font-size:10px;font-weight:600;color:#6b7280;text-transform:uppercase">Attempts</label>
                <input type="number" name="attempts_allowed" value="1" min="1" class="form-input" style="width:100%;margin-top:4px">
            </div>
            <div>
                <label style="font-size:10px;font-weight:600;color:#6b7280;text-transform:uppercase">Module</label>
                <select name="module_id" class="form-input" style="width:100%;margin-top:4px">
                    <option value="">None</option>
                    @foreach($modules as $m)<option value="{{ $m->id }}">{{ $m->title }}</option>@endforeach
                </select>
            </div>
        </div>
        <div style="display:flex;gap:16px;flex-wrap:wrap">
            <label style="display:flex;align-items:center;gap:6px;font-size:12px;cursor:pointer"><input type="checkbox" name="shuffle_questions" value="1" style="accent-color:var(--primary)"> Shuffle questions</label>
            <label style="display:flex;align-items:center;gap:6px;font-size:12px;cursor:pointer"><input type="checkbox" name="shuffle_answers" value="1" style="accent-color:var(--primary)"> Shuffle answers</label>
            <label style="display:flex;align-items:center;gap:6px;font-size:12px;cursor:pointer"><input type="checkbox" name="show_answers_after" value="1" checked style="accent-color:var(--primary)"> Show answers after</label>
        </div>
        <div style="display:flex;gap:8px;padding-top:8px">
            <button type="submit" class="btn-primary" style="flex:1;justify-content:center">Create Quiz</button>
            <a href="{{ route('admin.lms.course', $course) }}" style="padding:8px 16px;font-size:13px;color:#6b7280;background:#f3f4f6;border-radius:8px;text-decoration:none;display:flex;align-items:center">Cancel</a>
        </div>
    </form>
</div>
</div>
@endsection
