@extends('student.layout')
@section('page_title', $course->title)

@section('content')
<div style="display:flex;flex-direction:column;gap:16px">

<div>
    <div style="display:flex;align-items:center;justify-content:space-between">
        <h1 style="font-size:18px;font-weight:800;color:#111827">{{ $course->title }}</h1>
        <div style="display:flex;align-items:center;gap:6px">
            @if($enrollment->progress_percent >= 100)
            <a href="{{ route('student.lms.certificate', $course) }}" style="font-size:10px;font-weight:600;padding:4px 12px;border-radius:8px;background:#ecfdf5;color:#059669;text-decoration:none;display:inline-flex;align-items:center;gap:4px">
                <svg style="width:12px;height:12px" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z"/></svg>
                Certificate
            </a>
            @endif
            <a href="{{ route('student.lms.discussions', $course) }}" style="font-size:10px;font-weight:600;padding:4px 12px;border-radius:8px;background:#faf5ff;color:#8b5cf6;text-decoration:none">Discussions</a>
        </div>
    </div>
    <p style="font-size:11px;color:#9ca3af;margin-top:4px">{{ $course->teacher?->name }} · Progress: {{ $enrollment->progress_percent }}%</p>
    <div style="height:6px;background:#f3f4f6;border-radius:20px;overflow:hidden;margin-top:8px">
        <div style="height:100%;border-radius:20px;background:var(--primary, #059669);width:{{ $enrollment->progress_percent }}%"></div>
    </div>
</div>

{{-- Announcements --}}
@if($announcements->isNotEmpty())
@foreach($announcements as $ann)
<div style="background:#eff6ff;border:1px solid #bfdbfe;border-radius:12px;padding:12px 16px">
    <div style="display:flex;align-items:center;gap:6px;margin-bottom:4px">
        <svg style="width:14px;height:14px;color:#3b82f6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z"/></svg>
        <span style="font-size:11px;font-weight:700;color:#1d4ed8">{{ $ann->title }}</span>
        <span style="font-size:9px;color:#93c5fd;margin-left:auto">{{ $ann->created_at->diffForHumans() }}</span>
    </div>
    <p style="font-size:11px;color:#1e40af;line-height:1.5">{{ Str::limit($ann->body, 200) }}</p>
</div>
@endforeach
@endif

{{-- Live classes --}}
@if($liveClasses->isNotEmpty())
@foreach($liveClasses as $lc)
<div style="background:#fff;border:1px solid rgba(0,0,0,.07);border-radius:12px;padding:14px 18px;display:flex;align-items:center;gap:12px;{{ $lc->isLive() ? 'border-color:#ef4444;border-width:2px' : '' }}">
    <div style="width:10px;height:10px;border-radius:50%;flex-shrink:0;{{ $lc->isLive() ? 'background:#ef4444;animation:pulse 2s infinite' : 'background:var(--primary, #059669)' }}"></div>
    <div style="flex:1">
        <p style="font-size:12px;font-weight:600;color:#111827">{{ $lc->title }}</p>
        <p style="font-size:10px;color:#9ca3af">{{ $lc->scheduled_at->format('d M H:i') }} · {{ $lc->duration_minutes }} min</p>
    </div>
    @if($lc->meeting_url && ($lc->isLive() || $lc->isUpcoming()))
    <a href="{{ route('student.lms.live.join', $lc) }}" style="font-size:11px;font-weight:600;padding:6px 16px;border-radius:8px;text-decoration:none;{{ $lc->isLive() ? 'background:#ef4444;color:#fff' : 'background:var(--primary, #059669);color:#fff' }}">{{ $lc->isLive() ? 'Join Now' : 'Join' }}</a>
    @endif
</div>
@endforeach
@endif

{{-- Modules + Lessons --}}
@foreach($course->modules as $mod)
<div style="background:#fff;border:1px solid rgba(0,0,0,.07);border-radius:12px;overflow:hidden">
    <div style="padding:12px 18px;background:#f9fafb;border-bottom:1px solid #f3f4f6;display:flex;align-items:center;gap:8px">
        <span style="width:24px;height:24px;border-radius:6px;display:flex;align-items:center;justify-content:center;font-size:10px;font-weight:900;background:var(--primary-soft, #ecfdf5);color:var(--primary, #059669)">{{ $mod->sort_order }}</span>
        <p style="font-size:12px;font-weight:700;color:#111827">{{ $mod->title }}</p>
    </div>
    @foreach($mod->lessons as $lesson)
    @php $status = $progressMap[$lesson->id] ?? 'not_started'; @endphp
    <a href="{{ route('student.lms.lesson', $lesson) }}" style="display:flex;align-items:center;gap:10px;padding:10px 18px;border-bottom:1px solid #f9fafb;text-decoration:none;transition:background .15s" onmouseover="this.style.background='#f9fafb'" onmouseout="this.style.background=''">
        <div style="width:20px;height:20px;border-radius:50%;display:flex;align-items:center;justify-content:center;flex-shrink:0;{{ $status === 'completed' ? 'background:#059669;color:#fff' : ($status === 'in_progress' ? 'background:#fef3c7;color:#d97706' : 'border:2px solid #d1d5db') }}">
            @if($status === 'completed')<svg style="width:10px;height:10px" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>@endif
        </div>
        <div style="flex:1">
            <p style="font-size:12px;font-weight:500;color:#111827">{{ $lesson->title }}</p>
            <p style="font-size:9px;color:#9ca3af">{{ \App\Models\LmsLesson::TYPES[$lesson->type] ?? $lesson->type }}{{ $lesson->duration_minutes ? ' · ' . $lesson->duration_minutes . ' min' : '' }}</p>
        </div>
        <svg style="width:12px;height:12px;color:#d1d5db" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
    </a>
    @endforeach
</div>
@endforeach

{{-- Assignments --}}
@if($assignments->isNotEmpty())
<h2 style="font-size:14px;font-weight:700;color:#111827;margin-top:4px">Assignments</h2>
@foreach($assignments as $a)
@php $sub = \App\Models\LmsSubmission::where('assignment_id', $a->id)->where('student_id', $student->id)->first(); @endphp
<a href="{{ route('student.lms.assignment', $a) }}" style="display:flex;align-items:center;gap:10px;background:#fff;border:1px solid rgba(0,0,0,.07);border-radius:12px;padding:14px 18px;text-decoration:none;transition:all .2s" onmouseover="this.style.transform='translateY(-1px)';this.style.boxShadow='0 4px 12px rgba(0,0,0,.06)'" onmouseout="this.style.transform='';this.style.boxShadow=''">
    <svg style="width:16px;height:16px;color:var(--primary, #059669);flex-shrink:0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
    <div style="flex:1">
        <p style="font-size:12px;font-weight:600;color:#111827">{{ $a->title }}</p>
        <p style="font-size:9px;color:#9ca3af">{{ $a->max_score }} pts{{ $a->due_date ? ' · Due ' . $a->due_date->format('d M') : '' }}</p>
    </div>
    @if($sub)
    <span style="font-size:8px;font-weight:700;padding:2px 6px;border-radius:10px;{{ $sub->status === 'graded' ? 'background:#ecfdf5;color:#059669' : 'background:#eff6ff;color:#3b82f6' }}">{{ $sub->status === 'graded' ? $sub->score . '/' . $a->max_score : 'Submitted' }}</span>
    @else
    <svg style="width:14px;height:14px;color:#d1d5db" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
    @endif
</a>
@endforeach
@endif

{{-- Quizzes --}}
@if($quizzes->isNotEmpty())
<h2 style="font-size:14px;font-weight:700;color:#111827;margin-top:4px">Quizzes</h2>
@foreach($quizzes as $qz)
@php $best = $qz->bestScore($student->id); $canAttempt = $qz->canAttempt($student->id); @endphp
<div style="background:#fff;border:1px solid rgba(0,0,0,.07);border-radius:12px;padding:14px 18px;display:flex;align-items:center;gap:10px">
    <svg style="width:16px;height:16px;color:#8b5cf6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
    <div style="flex:1">
        <p style="font-size:12px;font-weight:600;color:#111827">{{ $qz->title }}</p>
        <p style="font-size:9px;color:#9ca3af">{{ $qz->questions()->count() }} questions · {{ $qz->time_limit_minutes ? $qz->time_limit_minutes . ' min' : 'No limit' }} · {{ $qz->studentAttempts($student->id) }}/{{ $qz->attempts_allowed }} attempts</p>
    </div>
    @if($best !== null)<span style="font-size:12px;font-weight:800;color:{{ $best >= 50 ? '#059669' : '#ef4444' }}">{{ $best }}%</span>@endif
    @if($canAttempt && $qz->isAvailable())
    <form method="POST" action="{{ route('student.lms.quiz.start', $qz) }}" style="display:inline">@csrf
        <button type="submit" class="btn-primary" style="font-size:10px;padding:5px 12px">{{ $best !== null ? 'Retry' : 'Start' }}</button>
    </form>
    @endif
</div>
@endforeach
@endif

</div>
<style>@keyframes pulse { 0%,100% { opacity:1 } 50% { opacity:.5 } }</style>
@endsection
