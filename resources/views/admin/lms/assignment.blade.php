@extends('layouts.app')
@section('page_title', $assignment->title)
@section('breadcrumb')<a href="{{ route('admin.lms.index') }}" style="color:var(--primary)">LMS</a><span class="mx-2">/</span><a href="{{ route('admin.lms.course', $assignment->course) }}" style="color:var(--primary)">{{ Str::limit($assignment->course?->title, 18) }}</a><span class="mx-2">/</span><span>{{ Str::limit($assignment->title, 20) }}</span>@endsection

@section('content')
<div class="space-y-5">

{{-- Header --}}
<div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px">
    <div>
        <h1 style="font-size:18px;font-weight:800;color:#111827">{{ $assignment->title }}</h1>
        <p style="font-size:11px;color:#9ca3af">{{ ucfirst($assignment->submission_type) }} · Max {{ $assignment->max_score }} pts{{ $assignment->due_date ? ' · Due ' . $assignment->due_date->format('d M Y H:i') : '' }}{{ $assignment->isOverdue() ? ' · OVERDUE' : '' }}</p>
    </div>
</div>

@if($assignment->instructions)
<div class="card">
    <p style="font-size:10px;font-weight:600;color:#6b7280;text-transform:uppercase;margin-bottom:8px">Instructions</p>
    <div style="font-size:13px;line-height:1.7;color:#374151">{!! nl2br(e($assignment->instructions)) !!}</div>
</div>
@endif

{{-- Stats --}}
<div class="card" style="padding:16px">
    <div style="display:flex;align-items:center;gap:20px;flex-wrap:wrap">
        <div style="display:flex;align-items:center;gap:10px">
            <span style="width:32px;height:32px;border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:10px;font-weight:900;background:var(--primary-soft);color:var(--primary)">{{ $assignment->submittedCount() }}</span>
            <div><p style="font-size:12px;font-weight:700;color:#111827">{{ $assignment->submittedCount() }}/{{ $enrolledCount }}</p><p style="font-size:9px;color:#9ca3af">Submitted</p></div>
        </div>
        <div style="display:flex;align-items:center;gap:10px">
            <span style="width:32px;height:32px;border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:10px;font-weight:900;background:#ecfdf5;color:#059669">{{ $assignment->gradedCount() }}</span>
            <div><p style="font-size:12px;font-weight:700;color:#111827">{{ $assignment->gradedCount() }}</p><p style="font-size:9px;color:#9ca3af">Graded</p></div>
        </div>
        @if($assignment->avgScore())
        <div style="display:flex;align-items:center;gap:10px">
            <span style="width:32px;height:32px;border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:10px;font-weight:900;background:#eff6ff;color:#3b82f6">{{ round($assignment->avgScore(), 1) }}</span>
            <div><p style="font-size:12px;font-weight:700;color:#111827">{{ round($assignment->avgScore(), 1) }}/{{ $assignment->max_score }}</p><p style="font-size:9px;color:#9ca3af">Avg Score</p></div>
        </div>
        @endif
    </div>
</div>

{{-- Submissions --}}
<div class="card" style="padding:0;overflow:hidden">
    <div style="padding:12px 20px;background:#f9fafb;border-bottom:1px solid #f3f4f6">
        <span style="font-size:10px;font-weight:700;color:#6b7280;text-transform:uppercase;letter-spacing:0.5px">Submissions ({{ $assignment->submissions->count() }})</span>
    </div>
    @forelse($assignment->submissions as $sub)
    <div style="padding:14px 20px;border-bottom:1px solid #f9fafb">
        <div style="display:flex;align-items:center;gap:12px;margin-bottom:10px">
            <span style="width:32px;height:32px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:9px;font-weight:700;background:var(--primary-soft);color:var(--primary)">{{ strtoupper(substr($sub->student?->full_name ?? '?', 0, 2)) }}</span>
            <div style="flex:1">
                <p style="font-size:12px;font-weight:600;color:#111827">{{ $sub->student?->full_name }}</p>
                <p style="font-size:9px;color:#9ca3af">{{ $sub->submitted_at?->diffForHumans() }}{{ $sub->is_late ? ' · LATE' : '' }}</p>
            </div>
            <span style="font-size:9px;font-weight:700;padding:3px 8px;border-radius:20px;{{ $sub->status === 'graded' ? 'background:#ecfdf5;color:#059669' : ($sub->status === 'resubmit_requested' ? 'background:#fef3c7;color:#d97706' : 'background:#eff6ff;color:#3b82f6') }}">{{ str_replace('_', ' ', $sub->status) }}</span>
        </div>

        {{-- Submission content --}}
        @if($sub->content)
        <div style="padding:10px 14px;background:#f9fafb;border-radius:8px;font-size:12px;color:#374151;margin-bottom:10px;max-height:120px;overflow-y:auto">{{ $sub->content }}</div>
        @endif
        @if($sub->file_path)
        <a href="{{ asset('storage/' . $sub->file_path) }}" target="_blank" style="font-size:11px;color:var(--primary);font-weight:600;text-decoration:none">Download File</a>
        @endif
        @if($sub->url)
        <a href="{{ $sub->url }}" target="_blank" style="font-size:11px;color:var(--primary);font-weight:600;text-decoration:none">{{ $sub->url }}</a>
        @endif

        {{-- Grade form --}}
        <form method="POST" action="{{ route('admin.lms.submissions.grade', $sub) }}" style="display:flex;align-items:end;gap:8px;margin-top:10px;padding-top:10px;border-top:1px solid #f3f4f6">
            @csrf
            <div style="width:80px">
                <label style="font-size:9px;font-weight:600;color:#6b7280;text-transform:uppercase">Score</label>
                <input type="number" name="score" value="{{ $sub->score }}" min="0" max="{{ $assignment->max_score }}" step="0.5" class="form-input" style="width:100%;margin-top:2px;font-size:12px;padding:6px 8px">
            </div>
            <div style="flex:1">
                <label style="font-size:9px;font-weight:600;color:#6b7280;text-transform:uppercase">Feedback</label>
                <input type="text" name="feedback" value="{{ $sub->feedback }}" class="form-input" style="width:100%;margin-top:2px;font-size:12px;padding:6px 8px" placeholder="Comments...">
            </div>
            <button type="submit" class="btn-primary" style="font-size:11px;padding:6px 14px">Grade</button>
            @if($assignment->allow_resubmission && $sub->status !== 'resubmit_requested')
            <form method="POST" action="{{ route('admin.lms.submissions.return', $sub) }}" style="display:inline">@csrf
                <button type="submit" style="font-size:11px;padding:6px 14px;background:#fef3c7;color:#d97706;border-radius:8px;border:none;cursor:pointer">Return</button>
            </form>
            @endif
        </form>
    </div>
    @empty
    <div style="padding:40px;text-align:center;font-size:12px;color:#9ca3af">No submissions yet.</div>
    @endforelse
</div>

</div>
@endsection
