@extends('layouts.app')
@section('page_title', 'Add Lesson')
@section('breadcrumb')<a href="{{ route('admin.lms.index') }}" style="color:var(--primary)">LMS</a><span class="mx-2">/</span><a href="{{ route('admin.lms.course', $module->course_id) }}" style="color:var(--primary)">{{ Str::limit($module->course?->title ?? '', 20) }}</a><span class="mx-2">/</span><span>New Lesson</span>@endsection

@section('content')
<div style="max-width:700px" x-data="{ type: 'text' }">
<div class="card" style="padding:0;overflow:hidden">
    <div style="padding:16px 24px;background:linear-gradient(90deg, var(--primary), #1d4ed8)">
        <h2 style="font-size:14px;font-weight:700;color:#fff">Add Lesson to "{{ $module->title }}"</h2>
    </div>
    <form method="POST" action="{{ route('admin.lms.lessons.store', $module) }}" enctype="multipart/form-data" style="padding:24px;display:flex;flex-direction:column;gap:16px">
        @csrf
        <div>
            <label style="font-size:10px;font-weight:600;color:#6b7280;text-transform:uppercase">Lesson Title <span style="color:#ef4444">*</span></label>
            <input type="text" name="title" required class="form-input" style="width:100%;margin-top:4px;font-size:14px" placeholder="e.g. Introduction to Algebra">
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
            <div>
                <label style="font-size:10px;font-weight:600;color:#6b7280;text-transform:uppercase">Lesson Type <span style="color:#ef4444">*</span></label>
                <select name="type" x-model="type" class="form-input" style="width:100%;margin-top:4px">
                    @foreach(\App\Models\LmsLesson::TYPES as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach
                </select>
            </div>
            <div>
                <label style="font-size:10px;font-weight:600;color:#6b7280;text-transform:uppercase">Duration (min)</label>
                <input type="number" name="duration_minutes" min="1" class="form-input" style="width:100%;margin-top:4px" placeholder="e.g. 30">
            </div>
        </div>

        {{-- Text content --}}
        <div x-show="type === 'text' || type === 'slides'">
            <label style="font-size:10px;font-weight:600;color:#6b7280;text-transform:uppercase">Content</label>
            <textarea name="content" rows="12" class="form-input" style="width:100%;margin-top:4px;font-family:monospace;font-size:13px" placeholder="Write your lesson content here... HTML is supported."></textarea>
        </div>

        {{-- Video URL --}}
        <div x-show="type === 'video'" x-cloak>
            <label style="font-size:10px;font-weight:600;color:#6b7280;text-transform:uppercase">Video URL</label>
            <input type="url" name="video_url" class="form-input" style="width:100%;margin-top:4px" placeholder="https://www.youtube.com/watch?v=...">
            <p style="font-size:9px;color:#9ca3af;margin-top:4px">YouTube, Vimeo, or any embeddable video URL</p>
        </div>

        {{-- File upload (PDF, audio) --}}
        <div x-show="type === 'pdf' || type === 'audio'" x-cloak>
            <label style="font-size:10px;font-weight:600;color:#6b7280;text-transform:uppercase">Upload File</label>
            <input type="file" name="file" class="form-input" style="width:100%;margin-top:4px">
            <p style="font-size:9px;color:#9ca3af;margin-top:4px">Max 50MB. PDF, DOC, MP3, MP4, etc.</p>
        </div>

        {{-- External link --}}
        <div x-show="type === 'link'" x-cloak>
            <label style="font-size:10px;font-weight:600;color:#6b7280;text-transform:uppercase">External URL</label>
            <input type="url" name="external_url" class="form-input" style="width:100%;margin-top:4px" placeholder="https://www.khanacademy.org/...">
        </div>

        {{-- Attachments --}}
        <div>
            <label style="font-size:10px;font-weight:600;color:#6b7280;text-transform:uppercase">Attachments (optional)</label>
            <input type="file" name="attachments[]" multiple class="form-input" style="width:100%;margin-top:4px">
            <p style="font-size:9px;color:#9ca3af;margin-top:4px">Supplementary files students can download</p>
        </div>

        <div style="display:flex;gap:8px;padding-top:8px">
            <button type="submit" class="btn-primary" style="flex:1;justify-content:center">Create Lesson</button>
            <a href="{{ route('admin.lms.course', $module->course_id) }}" style="padding:8px 16px;font-size:13px;color:#6b7280;background:#f3f4f6;border-radius:8px;text-decoration:none;display:flex;align-items:center">Cancel</a>
        </div>
    </form>
</div>
</div>
@endsection
