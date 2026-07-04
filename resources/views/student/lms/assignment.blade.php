@extends('student.layout')
@section('page_title', $assignment->title)

@section('content')
<div style="display:flex;flex-direction:column;gap:20px;max-width:800px">

    {{-- Breadcrumb --}}
    <div style="display:flex;align-items:center;gap:6px;font-size:11px;color:#9ca3af">
        <a href="{{ route('student.lms') }}" style="color:var(--primary);text-decoration:none">My Courses</a>
        <span>/</span>
        <a href="{{ route('student.lms.course', $assignment->course) }}" style="color:var(--primary);text-decoration:none">{{ Str::limit($assignment->course->title, 25) }}</a>
        <span>/</span>
        <span style="color:#6b7280">{{ Str::limit($assignment->title, 30) }}</span>
    </div>

    {{-- Header Card --}}
    <div style="background:#fff;border:1px solid rgba(0,0,0,.07);border-radius:14px;overflow:hidden">
        <div style="height:4px;background:var(--primary, #059669)"></div>
        <div style="padding:20px 24px">
            <div style="display:flex;align-items:start;justify-content:space-between;gap:16px;flex-wrap:wrap">
                <div style="flex:1;min-width:200px">
                    <h1 style="font-size:20px;font-weight:800;color:#111827;margin-bottom:6px">{{ $assignment->title }}</h1>
                    <div style="display:flex;flex-wrap:wrap;align-items:center;gap:8px;font-size:11px;color:#9ca3af">
                        <span>{{ $assignment->course->teacher?->name ?? 'Unknown' }}</span>
                        <span style="width:3px;height:3px;border-radius:50%;background:#d1d5db"></span>
                        <span>{{ $assignment->max_score }} points</span>
                        <span style="width:3px;height:3px;border-radius:50%;background:#d1d5db"></span>
                        <span style="text-transform:capitalize">{{ str_replace('_', ' ', $assignment->submission_type) }} submission</span>
                    </div>
                </div>
                <div style="text-align:right">
                    @if($submission && $submission->status === 'graded')
                        <div style="font-size:32px;font-weight:900;color:{{ $submission->score >= ($assignment->max_score * 0.5) ? 'var(--primary, #059669)' : '#ef4444' }}">
                            {{ $submission->score }}<span style="font-size:16px;color:#9ca3af">/{{ $assignment->max_score }}</span>
                        </div>
                        <p style="font-size:10px;font-weight:600;color:{{ $submission->scorePct() >= 50 ? '#059669' : '#ef4444' }}">{{ $submission->scorePct() }}%</p>
                    @elseif($submission)
                        <span style="font-size:11px;font-weight:700;padding:6px 14px;border-radius:20px;background:#eff6ff;color:#3b82f6">Submitted</span>
                    @else
                        <span style="font-size:11px;font-weight:700;padding:6px 14px;border-radius:20px;background:#fffbeb;color:#d97706">Not submitted</span>
                    @endif
                </div>
            </div>

            {{-- Status badges --}}
            <div style="display:flex;flex-wrap:wrap;gap:6px;margin-top:14px">
                @if($assignment->due_date)
                <div style="display:flex;align-items:center;gap:4px;padding:4px 10px;border-radius:8px;font-size:10px;font-weight:600;{{ $assignment->isOverdue() ? 'background:#fef2f2;color:#ef4444' : 'background:#f3f4f6;color:#6b7280' }}">
                    <svg style="width:12px;height:12px" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    {{ $assignment->isOverdue() ? 'Overdue' : 'Due' }}: {{ $assignment->due_date->format('d M Y, h:i A') }}
                </div>
                @endif
                @if($submission && $submission->is_late)
                <span style="font-size:10px;font-weight:600;padding:4px 10px;border-radius:8px;background:#fef2f2;color:#ef4444">Late submission</span>
                @endif
                @if($assignment->allow_resubmission)
                <span style="font-size:10px;font-weight:600;padding:4px 10px;border-radius:8px;background:#ecfdf5;color:#059669">Resubmission allowed</span>
                @endif
                @if($assignment->allow_late)
                <span style="font-size:10px;font-weight:600;padding:4px 10px;border-radius:8px;background:#eff6ff;color:#3b82f6">Late submissions accepted</span>
                @endif
            </div>
        </div>
    </div>

    {{-- Instructions --}}
    @if($assignment->instructions)
    <div style="background:#fff;border:1px solid rgba(0,0,0,.07);border-radius:14px;padding:20px 24px">
        <h2 style="font-size:13px;font-weight:700;color:#111827;margin-bottom:10px;display:flex;align-items:center;gap:6px">
            <svg style="width:14px;height:14px;color:var(--primary)" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
            Instructions
        </h2>
        <div style="font-size:13px;color:#374151;line-height:1.7">{!! nl2br(e($assignment->instructions)) !!}</div>
    </div>
    @endif

    {{-- Class Stats (only if graded submissions exist and your submission is graded) --}}
    @if($classStats && $submission && $submission->status === 'graded')
    <div style="background:#fff;border:1px solid rgba(0,0,0,.07);border-radius:14px;padding:20px 24px">
        <h2 style="font-size:13px;font-weight:700;color:#111827;margin-bottom:14px">Class Performance</h2>
        <div style="display:grid;grid-template-columns:repeat(4, 1fr);gap:12px">
            <div style="text-align:center;padding:12px;background:#f9fafb;border-radius:10px">
                <p style="font-size:20px;font-weight:900;color:var(--primary)">{{ $submission->score }}</p>
                <p style="font-size:9px;color:#9ca3af;font-weight:600">Your Score</p>
            </div>
            <div style="text-align:center;padding:12px;background:#f9fafb;border-radius:10px">
                <p style="font-size:20px;font-weight:900;color:#3b82f6">{{ $classStats['avg'] }}</p>
                <p style="font-size:9px;color:#9ca3af;font-weight:600">Class Average</p>
            </div>
            <div style="text-align:center;padding:12px;background:#f9fafb;border-radius:10px">
                <p style="font-size:20px;font-weight:900;color:#059669">{{ $classStats['max'] }}</p>
                <p style="font-size:9px;color:#9ca3af;font-weight:600">Highest</p>
            </div>
            <div style="text-align:center;padding:12px;background:#f9fafb;border-radius:10px">
                <p style="font-size:20px;font-weight:900;color:#ef4444">{{ $classStats['min'] }}</p>
                <p style="font-size:9px;color:#9ca3af;font-weight:600">Lowest</p>
            </div>
        </div>
        {{-- Score position bar --}}
        @php $pct = $assignment->max_score > 0 ? round($submission->score / $assignment->max_score * 100) : 0; @endphp
        <div style="margin-top:14px">
            <div style="display:flex;justify-content:space-between;font-size:9px;color:#9ca3af;margin-bottom:4px">
                <span>0</span><span>{{ $assignment->max_score }}</span>
            </div>
            <div style="height:8px;background:#f3f4f6;border-radius:20px;position:relative;overflow:hidden">
                <div style="height:100%;border-radius:20px;background:var(--primary, #059669);width:{{ $pct }}%;transition:width .5s"></div>
            </div>
        </div>
    </div>
    @endif

    {{-- Feedback --}}
    @if($submission && $submission->status === 'graded' && $submission->feedback)
    <div style="background:#fff;border:1px solid rgba(0,0,0,.07);border-radius:14px;padding:20px 24px">
        <h2 style="font-size:13px;font-weight:700;color:#111827;margin-bottom:10px;display:flex;align-items:center;gap:6px">
            <svg style="width:14px;height:14px;color:#8b5cf6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M7 8h10M7 12h4m1 8l-4-4H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-3l-4 4z"/></svg>
            Teacher Feedback
        </h2>
        <div style="font-size:13px;color:#374151;line-height:1.7;padding:14px 18px;background:#faf5ff;border-radius:10px;border-left:3px solid #8b5cf6">{!! nl2br(e($submission->feedback)) !!}</div>
        @if($submission->graded_at)
        <p style="font-size:9px;color:#9ca3af;margin-top:8px">Graded on {{ $submission->graded_at->format('d M Y, h:i A') }} by {{ $submission->grader?->name ?? 'Teacher' }}</p>
        @endif
    </div>
    @endif

    {{-- Your Submission --}}
    @if($submission)
    <div style="background:#fff;border:1px solid rgba(0,0,0,.07);border-radius:14px;padding:20px 24px">
        <h2 style="font-size:13px;font-weight:700;color:#111827;margin-bottom:14px;display:flex;align-items:center;gap:6px">
            <svg style="width:14px;height:14px;color:var(--primary)" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
            Your Submission
        </h2>
        <div style="display:flex;align-items:center;gap:8px;margin-bottom:12px;font-size:10px">
            <span style="font-weight:600;padding:3px 8px;border-radius:6px;text-transform:capitalize;{{ $submission->status === 'graded' ? 'background:#ecfdf5;color:#059669' : ($submission->status === 'resubmit_requested' ? 'background:#fef2f2;color:#ef4444' : 'background:#eff6ff;color:#3b82f6') }}">{{ str_replace('_', ' ', $submission->status) }}</span>
            <span style="color:#9ca3af">Submitted {{ $submission->submitted_at->format('d M Y, h:i A') }}</span>
        </div>

        @if($submission->content)
        <div style="padding:14px 18px;background:#f9fafb;border-radius:10px;font-size:13px;color:#374151;line-height:1.7;white-space:pre-wrap">{!! nl2br(e($submission->content)) !!}</div>
        @endif

        @if($submission->file_path)
        <a href="{{ asset('storage/' . $submission->file_path) }}" target="_blank" style="display:inline-flex;align-items:center;gap:6px;padding:10px 16px;background:#f3f4f6;border-radius:10px;text-decoration:none;color:#374151;font-size:12px;font-weight:600;transition:background .2s" onmouseover="this.style.background='#e5e7eb'" onmouseout="this.style.background='#f3f4f6'">
            <svg style="width:16px;height:16px;color:var(--primary)" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
            Download submitted file
        </a>
        @endif

        @if($submission->url)
        <a href="{{ $submission->url }}" target="_blank" rel="noopener" style="display:inline-flex;align-items:center;gap:6px;padding:10px 16px;background:#eff6ff;border-radius:10px;text-decoration:none;color:#3b82f6;font-size:12px;font-weight:600">
            <svg style="width:16px;height:16px" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
            {{ Str::limit($submission->url, 50) }}
        </a>
        @endif
    </div>
    @endif

    {{-- Submit / Resubmit Form --}}
    @if($canSubmit || $canLateSubmit)
    <div style="background:#fff;border:1px solid rgba(0,0,0,.07);border-radius:14px;padding:20px 24px">
        <h2 style="font-size:13px;font-weight:700;color:#111827;margin-bottom:14px">
            {{ $submission ? 'Resubmit Assignment' : 'Submit Assignment' }}
        </h2>
        @if($canLateSubmit)
        <div style="padding:10px 14px;background:#fffbeb;border-radius:8px;font-size:11px;color:#d97706;margin-bottom:14px;display:flex;align-items:center;gap:6px">
            <svg style="width:14px;height:14px;flex-shrink:0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L4.082 16.5c-.77.833.192 2.5 1.732 2.5z"/></svg>
            This assignment is past its due date. Your submission will be marked as late.
        </div>
        @endif
        <form method="POST" action="{{ route('student.lms.assignment.submit', $assignment) }}" enctype="multipart/form-data" style="display:flex;flex-direction:column;gap:12px">
            @csrf
            @if($assignment->submission_type === 'text')
            <textarea name="content" rows="6" class="form-input" style="width:100%;font-size:13px;line-height:1.6" placeholder="Type your answer..." required>{{ old('content') }}</textarea>
            @endif
            @if($assignment->submission_type === 'file')
            <div style="border:2px dashed #e5e7eb;border-radius:12px;padding:30px;text-align:center;cursor:pointer;transition:border-color .2s" onmouseover="this.style.borderColor='var(--primary)'" onmouseout="this.style.borderColor='#e5e7eb'">
                <svg style="width:32px;height:32px;color:#d1d5db;margin:0 auto 8px" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"/></svg>
                <p style="font-size:12px;color:#6b7280;margin-bottom:6px">Choose file to upload</p>
                <p style="font-size:9px;color:#9ca3af">PDF, DOC, DOCX, TXT, JPG, PNG, PPTX, XLSX, ZIP</p>
                <input type="file" name="file" required style="margin-top:10px;font-size:12px">
            </div>
            @endif
            @if($assignment->submission_type === 'url')
            <input type="url" name="url" class="form-input" style="width:100%;font-size:13px" placeholder="https://..." required value="{{ old('url') }}">
            @endif
            <button type="submit" class="btn-primary" style="align-self:flex-start;padding:10px 24px;font-size:13px">
                {{ $submission ? 'Resubmit' : 'Submit Assignment' }}
            </button>
        </form>
    </div>
    @endif

    {{-- Submission History --}}
    @if($allSubmissions->count() > 1)
    <div style="background:#fff;border:1px solid rgba(0,0,0,.07);border-radius:14px;padding:20px 24px">
        <h2 style="font-size:13px;font-weight:700;color:#111827;margin-bottom:14px">Submission History</h2>
        <div style="display:flex;flex-direction:column;gap:8px">
            @foreach($allSubmissions as $sub)
            <div style="display:flex;align-items:center;justify-content:space-between;padding:10px 14px;background:#f9fafb;border-radius:8px;font-size:11px">
                <div style="display:flex;align-items:center;gap:8px">
                    <span style="font-weight:600;color:#374151">{{ $sub->submitted_at->format('d M Y, h:i A') }}</span>
                    @if($sub->is_late)<span style="font-size:9px;font-weight:600;color:#ef4444">(Late)</span>@endif
                </div>
                <span style="font-weight:600;padding:2px 8px;border-radius:6px;text-transform:capitalize;{{ $sub->status === 'graded' ? 'background:#ecfdf5;color:#059669' : 'background:#eff6ff;color:#3b82f6' }}">
                    {{ $sub->status === 'graded' ? $sub->score . '/' . $assignment->max_score : str_replace('_', ' ', $sub->status) }}
                </span>
            </div>
            @endforeach
        </div>
    </div>
    @endif

</div>
@endsection
