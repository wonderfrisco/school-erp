@extends('layouts.app')
@section('page_title', 'Create Course')
@section('breadcrumb')<a href="{{ route('admin.lms.index') }}" style="color:var(--primary)">LMS</a><span class="mx-2">/</span><span>New Course</span>@endsection

@section('content')
<div style="max-width:600px">
<div class="card" style="padding:0;overflow:hidden">
    <div style="padding:20px 24px;background:linear-gradient(90deg, var(--primary), #1d4ed8)">
        <h2 style="font-size:14px;font-weight:700;color:#fff">Create New Course</h2>
    </div>
    <form method="POST" action="{{ route('admin.lms.courses.store') }}" style="padding:24px;display:flex;flex-direction:column;gap:16px">
        @csrf
        <div>
            <label style="font-size:10px;font-weight:600;color:#6b7280;text-transform:uppercase;letter-spacing:0.5px">Course Title <span style="color:#ef4444">*</span></label>
            <input type="text" name="title" required class="form-input" style="width:100%;margin-top:4px;font-size:14px" placeholder="e.g. Mathematics Term 1">
        </div>
        <div>
            <label style="font-size:10px;font-weight:600;color:#6b7280;text-transform:uppercase;letter-spacing:0.5px">Description</label>
            <textarea name="description" rows="3" class="form-input" style="width:100%;margin-top:4px" placeholder="What will students learn?"></textarea>
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
            <div>
                <label style="font-size:10px;font-weight:600;color:#6b7280;text-transform:uppercase;letter-spacing:0.5px">Class</label>
                <select name="class_id" class="form-input" style="width:100%;margin-top:4px">
                    <option value="">All classes</option>
                    @foreach($classes as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach
                </select>
            </div>
            <div>
                <label style="font-size:10px;font-weight:600;color:#6b7280;text-transform:uppercase;letter-spacing:0.5px">Subject</label>
                <select name="subject_id" class="form-input" style="width:100%;margin-top:4px">
                    <option value="">General</option>
                    @foreach($subjects as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach
                </select>
            </div>
        </div>
        <div>
            <label style="font-size:10px;font-weight:600;color:#6b7280;text-transform:uppercase;letter-spacing:0.5px">Teacher <span style="color:#ef4444">*</span></label>
            <select name="teacher_id" required class="form-input" style="width:100%;margin-top:4px">
                <option value="">Select teacher...</option>
                @foreach($teachers as $t)<option value="{{ $t->id }}" {{ $t->id === auth()->id() ? 'selected' : '' }}>{{ $t->name }}</option>@endforeach
            </select>
        </div>
        <div style="display:flex;gap:8px;padding-top:8px">
            <button type="submit" class="btn-primary" style="flex:1;justify-content:center">Create Course</button>
            <a href="{{ route('admin.lms.index') }}" style="padding:8px 16px;font-size:13px;color:#6b7280;background:#f3f4f6;border-radius:8px;text-decoration:none;display:flex;align-items:center">Cancel</a>
        </div>
    </form>
</div>
</div>
@endsection
