@extends('layouts.app')
@section('page_title', 'Create Assignment')
@section('breadcrumb')<a href="{{ route('admin.lms.index') }}" style="color:var(--primary)">LMS</a><span class="mx-2">/</span><a href="{{ route('admin.lms.course', $course) }}" style="color:var(--primary)">{{ Str::limit($course->title, 20) }}</a><span class="mx-2">/</span><span>New Assignment</span>@endsection

@section('content')
<div style="max-width:650px">
<div class="card" style="padding:0;overflow:hidden">
    <div style="padding:16px 24px;background:linear-gradient(90deg, var(--primary), #1d4ed8)">
        <h2 style="font-size:14px;font-weight:700;color:#fff">Create Assignment</h2>
        <p style="font-size:10px;color:rgba(255,255,255,.7)">{{ $course->title }}</p>
    </div>
    <form method="POST" action="{{ route('admin.lms.assignments.store', $course) }}" style="padding:24px;display:flex;flex-direction:column;gap:16px">
        @csrf
        <div>
            <label style="font-size:10px;font-weight:600;color:#6b7280;text-transform:uppercase">Title <span style="color:#ef4444">*</span></label>
            <input type="text" name="title" required class="form-input" style="width:100%;margin-top:4px;font-size:14px" placeholder="e.g. Essay on Climate Change">
        </div>
        <div>
            <label style="font-size:10px;font-weight:600;color:#6b7280;text-transform:uppercase">Instructions</label>
            <textarea name="instructions" rows="5" class="form-input" style="width:100%;margin-top:4px" placeholder="Detailed instructions for students..."></textarea>
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:12px">
            <div>
                <label style="font-size:10px;font-weight:600;color:#6b7280;text-transform:uppercase">Submission Type</label>
                <select name="submission_type" class="form-input" style="width:100%;margin-top:4px">
                    <option value="file">File Upload</option>
                    <option value="text">Text Entry</option>
                    <option value="url">URL Link</option>
                </select>
            </div>
            <div>
                <label style="font-size:10px;font-weight:600;color:#6b7280;text-transform:uppercase">Max Score</label>
                <input type="number" name="max_score" value="100" min="1" class="form-input" style="width:100%;margin-top:4px">
            </div>
            <div>
                <label style="font-size:10px;font-weight:600;color:#6b7280;text-transform:uppercase">Due Date</label>
                <input type="datetime-local" name="due_date" class="form-input" style="width:100%;margin-top:4px">
            </div>
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
            <div>
                <label style="font-size:10px;font-weight:600;color:#6b7280;text-transform:uppercase">Module (optional)</label>
                <select name="module_id" class="form-input" style="width:100%;margin-top:4px">
                    <option value="">No module</option>
                    @foreach($modules as $m)<option value="{{ $m->id }}">{{ $m->title }}</option>@endforeach
                </select>
            </div>
            <div>
                <label style="font-size:10px;font-weight:600;color:#6b7280;text-transform:uppercase">Late Penalty (%/day)</label>
                <input type="number" name="late_penalty_per_day" value="0" min="0" step="0.5" class="form-input" style="width:100%;margin-top:4px">
            </div>
        </div>
        <div style="display:flex;gap:16px">
            <label style="display:flex;align-items:center;gap:6px;font-size:12px;cursor:pointer">
                <input type="checkbox" name="allow_late" value="1" checked style="accent-color:var(--primary)"> Allow late submissions
            </label>
            <label style="display:flex;align-items:center;gap:6px;font-size:12px;cursor:pointer">
                <input type="checkbox" name="allow_resubmission" value="1" style="accent-color:var(--primary)"> Allow resubmission
            </label>
        </div>
        <div style="display:flex;gap:8px;padding-top:8px">
            <button type="submit" class="btn-primary" style="flex:1;justify-content:center">Create Assignment</button>
            <a href="{{ route('admin.lms.course', $course) }}" style="padding:8px 16px;font-size:13px;color:#6b7280;background:#f3f4f6;border-radius:8px;text-decoration:none;display:flex;align-items:center">Cancel</a>
        </div>
    </form>
</div>
</div>
@endsection
