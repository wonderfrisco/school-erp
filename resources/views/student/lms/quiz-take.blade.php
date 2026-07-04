@extends('student.layout')
@section('page_title', 'Taking Quiz')

@section('content')
<div style="max-width:700px;margin:0 auto" x-data="{ timeLeft: {{ $attempt->timeRemaining() ?? 0 }} }" x-init="
    @if($quiz->time_limit_minutes)
    if(timeLeft > 0) { let t = setInterval(() => { timeLeft--; if(timeLeft <= 0) { clearInterval(t); document.getElementById('quizForm').submit(); } }, 1000) }
    @endif
    // Refresh CSRF token every 15 minutes for long quizzes
    setInterval(() => {
        fetch('/', { method: 'HEAD', credentials: 'same-origin' }).catch(() => {});
    }, 900000);
">

<div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:20px">
    <div>
        <h1 style="font-size:18px;font-weight:800;color:#111827">{{ $quiz->title }}</h1>
        <p style="font-size:11px;color:#9ca3af">{{ $questions->count() }} questions · Attempt {{ $attempt->attempt_number }}</p>
    </div>
    @if($quiz->time_limit_minutes)
    <div style="padding:8px 16px;border-radius:10px;font-weight:800;font-size:14px" :style="timeLeft < 60 ? 'background:#fef2f2;color:#ef4444' : 'background:#f3f4f6;color:#111827'">
        <span x-text="Math.floor(timeLeft/60) + ':' + String(timeLeft%60).padStart(2,'0')"></span>
    </div>
    @endif
</div>

@if($quiz->instructions)
<div style="padding:12px 16px;background:#eff6ff;border-radius:10px;font-size:12px;color:#3b82f6;margin-bottom:16px">{{ $quiz->instructions }}</div>
@endif

<form method="POST" action="{{ route('student.lms.quiz.submit', $attempt) }}" id="quizForm" style="display:flex;flex-direction:column;gap:16px">
    @csrf

    @foreach($questions as $i => $q)
    <div style="background:#fff;border:1px solid rgba(0,0,0,.07);border-radius:12px;padding:18px">
        <div style="display:flex;align-items:start;gap:10px;margin-bottom:12px">
            <span style="width:28px;height:28px;border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:11px;font-weight:900;background:var(--primary-soft, #ecfdf5);color:var(--primary, #059669);flex-shrink:0">{{ $i + 1 }}</span>
            <div>
                <p style="font-size:13px;font-weight:600;color:#111827;line-height:1.5">{!! nl2br(e($q->question_text)) !!}</p>
                <p style="font-size:9px;color:#9ca3af;margin-top:4px">{{ $q->points }} point{{ $q->points > 1 ? 's' : '' }}</p>
            </div>
        </div>

        @if($q->type === 'mcq_single' || $q->type === 'true_false')
            @php $opts = $q->type === 'true_false' ? ['True', 'False'] : ($q->options ?? []); @endphp
            @if($quiz->shuffle_answers && $q->type !== 'true_false') @php shuffle($opts); @endphp @endif
            <div style="display:flex;flex-direction:column;gap:6px;padding-left:38px">
                @foreach($opts as $opt)
                <label style="display:flex;align-items:center;gap:8px;padding:8px 12px;border:1px solid #e5e7eb;border-radius:8px;cursor:pointer;font-size:12px;color:#374151;transition:all .15s" onmouseover="this.style.borderColor='var(--primary, #059669)'" onmouseout="this.style.borderColor='#e5e7eb'">
                    <input type="radio" name="q_{{ $q->id }}" value="{{ $opt }}" style="accent-color:var(--primary, #059669)"> {{ $opt }}
                </label>
                @endforeach
            </div>

        @elseif($q->type === 'mcq_multi')
            @php $opts = $q->options ?? []; if($quiz->shuffle_answers) shuffle($opts); @endphp
            <div style="display:flex;flex-direction:column;gap:6px;padding-left:38px">
                @foreach($opts as $opt)
                <label style="display:flex;align-items:center;gap:8px;padding:8px 12px;border:1px solid #e5e7eb;border-radius:8px;cursor:pointer;font-size:12px;color:#374151">
                    <input type="checkbox" name="q_{{ $q->id }}[]" value="{{ $opt }}" style="accent-color:var(--primary, #059669)"> {{ $opt }}
                </label>
                @endforeach
            </div>

        @elseif($q->type === 'short_answer' || $q->type === 'fill_blank')
            <div style="padding-left:38px">
                <input type="text" name="q_{{ $q->id }}" class="form-input" style="width:100%;font-size:13px" placeholder="Type your answer...">
            </div>

        @elseif($q->type === 'essay')
            <div style="padding-left:38px">
                <textarea name="q_{{ $q->id }}" rows="5" class="form-input" style="width:100%;font-size:12px" placeholder="Write your essay..."></textarea>
            </div>
        @endif
    </div>
    @endforeach

    <button type="submit" class="btn-primary" style="justify-content:center;padding:12px;font-size:14px" onclick="return confirm('Submit your quiz? You cannot change answers after submitting.')">Submit Quiz</button>
</form>

</div>
@endsection
