@extends('student.layout')
@section('page_title', 'My Courses')

@section('content')
<div style="display:flex;flex-direction:column;gap:20px">
    <div style="display:flex;align-items:center;justify-content:space-between">
        <h1 style="font-size:20px;font-weight:800;color:#111827">My Courses</h1>
        <div style="display:flex;align-items:center;gap:8px">
            @if($streak && $streak->current_streak > 0)
            <span style="font-size:11px;font-weight:700;color:#f59e0b">{{ $streak->current_streak }}d 🔥</span>
            @endif
            <a href="{{ route('student.lms.bookmarks') }}" style="font-size:10px;font-weight:600;padding:4px 10px;border-radius:20px;background:#fef3c7;color:#d97706;text-decoration:none">Bookmarks</a>
            @if($notifications > 0)
            <a href="{{ route('student.lms.notifications') }}" style="font-size:10px;font-weight:600;padding:4px 10px;border-radius:20px;background:#fef2f2;color:#ef4444;text-decoration:none">{{ $notifications }} new</a>
            @endif
        </div>
    </div>

    {{-- Continue where you left off --}}
    @if($continueLesson)
    <a href="{{ route('student.lms.lesson', $continueLesson) }}" style="display:block;background:linear-gradient(135deg, var(--primary, #059669), #1d4ed8);border-radius:12px;padding:16px 20px;text-decoration:none;transition:all .2s" onmouseover="this.style.transform='translateY(-2px)'" onmouseout="this.style.transform=''">
        <p style="font-size:10px;color:rgba(255,255,255,.7);margin-bottom:4px">Continue Learning</p>
        <p style="font-size:14px;font-weight:700;color:#fff">{{ $continueLesson->title }}</p>
        <p style="font-size:10px;color:rgba(255,255,255,.6);margin-top:4px">{{ $continueLesson->module?->course?->title }} · {{ $continueLesson->module?->title }}</p>
    </a>
    @endif

    @forelse($enrollments as $e)
    @php $c = $e->course; @endphp
    <a href="{{ route('student.lms.course', $c) }}" style="display:block;background:#fff;border:1px solid rgba(0,0,0,.07);border-radius:12px;overflow:hidden;text-decoration:none;transition:all .2s" onmouseover="this.style.transform='translateY(-2px)';this.style.boxShadow='0 4px 12px rgba(0,0,0,.08)'" onmouseout="this.style.transform='';this.style.boxShadow=''">
        <div style="height:4px;background:var(--primary, #059669)"></div>
        <div style="padding:16px 20px">
            <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:10px">
                <div>
                    <p style="font-size:14px;font-weight:700;color:#111827">{{ $c->title }}</p>
                    <p style="font-size:10px;color:#9ca3af;margin-top:2px">{{ $c->teacher?->name }} · {{ $c->subject?->name ?? 'General' }}</p>
                </div>
                <span style="font-size:18px;font-weight:900;color:var(--primary, #059669)">{{ $e->progress_percent }}%</span>
            </div>
            <div style="height:6px;background:#f3f4f6;border-radius:20px;overflow:hidden">
                <div style="height:100%;border-radius:20px;background:var(--primary, #059669);width:{{ $e->progress_percent }}%;transition:width .3s"></div>
            </div>
            <div style="display:flex;align-items:center;gap:12px;margin-top:8px;font-size:10px;color:#9ca3af">
                <span>{{ $c->lessonsCount() }} lessons</span>
                <span>{{ $c->modules->count() }} modules</span>
                @if($e->completed_at)
                <span style="color:#059669;font-weight:600">Completed</span>
                <a href="{{ route('student.lms.certificate', $c) }}" onclick="event.stopPropagation()" style="color:var(--primary);font-weight:600;text-decoration:none;display:inline-flex;align-items:center;gap:2px">
                    <svg style="width:10px;height:10px" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    Certificate
                </a>
                @endif
            </div>
        </div>
    </a>
    @empty
    <div style="background:#fff;border:1px solid rgba(0,0,0,.07);border-radius:12px;padding:60px;text-align:center">
        <p style="font-size:14px;font-weight:700;color:#111827">No courses yet</p>
        <p style="font-size:12px;color:#9ca3af;margin-top:4px">Your teachers will enroll you when courses are available.</p>
    </div>
    @endforelse
</div>
@endsection
