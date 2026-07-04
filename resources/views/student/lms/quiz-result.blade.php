@extends('student.layout')
@section('page_title', 'Quiz Result')

@section('content')
<div style="max-width:700px;margin:0 auto;display:flex;flex-direction:column;gap:16px">

{{-- Score card --}}
<div style="background:#fff;border:1px solid rgba(0,0,0,.07);border-radius:16px;padding:30px;text-align:center">
    <div style="width:80px;height:80px;border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 12px;font-size:24px;font-weight:900;{{ $attempt->percentage >= 50 ? 'background:#ecfdf5;color:#059669' : 'background:#fef2f2;color:#ef4444' }}">{{ $attempt->percentage }}%</div>
    <h1 style="font-size:18px;font-weight:800;color:#111827">{{ $attempt->percentage >= 50 ? 'Well Done!' : 'Keep Trying!' }}</h1>
    <p style="font-size:12px;color:#9ca3af;margin-top:4px">{{ $attempt->score }}/{{ $attempt->max_score }} points · {{ $attempt->time_taken_seconds ? round($attempt->time_taken_seconds / 60) . ' min' : '' }} · Attempt {{ $attempt->attempt_number }}</p>
</div>

{{-- Review answers --}}
@if($attempt->quiz?->show_answers_after)
<h2 style="font-size:14px;font-weight:700;color:#111827">Review Answers</h2>
@foreach($attempt->quiz->questions as $i => $q)
@php $ans = $attempt->answers->where('question_id', $q->id)->first(); @endphp
<div style="background:#fff;border:1px solid rgba(0,0,0,.07);border-radius:12px;padding:16px;{{ $ans?->is_correct ? 'border-left:3px solid #10b981' : 'border-left:3px solid #ef4444' }}">
    <div style="display:flex;align-items:center;gap:8px;margin-bottom:6px">
        <span style="width:24px;height:24px;border-radius:6px;display:flex;align-items:center;justify-content:center;font-size:10px;font-weight:900;{{ $ans?->is_correct ? 'background:#ecfdf5;color:#059669' : 'background:#fef2f2;color:#ef4444' }}">{{ $i + 1 }}</span>
        <p style="font-size:12px;font-weight:600;color:#111827;flex:1">{!! nl2br(e($q->question_text)) !!}</p>
        <span style="font-size:9px;font-weight:700;{{ $ans?->is_correct ? 'color:#059669' : 'color:#ef4444' }}">{{ $ans?->points_earned ?? 0 }}/{{ $q->points }}</span>
    </div>
    <div style="padding-left:32px;font-size:11px">
        <p style="color:#6b7280">Your answer: <strong>{{ is_array($ans?->answer) ? implode(', ', $ans->answer) : ($ans?->answer ?? '—') }}</strong></p>
        @if(!$ans?->is_correct && $q->correct_answer)
        <p style="color:#059669;margin-top:2px">Correct: <strong>{{ is_array($q->correct_answer) ? implode(', ', $q->correct_answer) : $q->correct_answer }}</strong></p>
        @endif
        @if($q->explanation)<p style="color:#9ca3af;margin-top:4px;font-style:italic">{{ $q->explanation }}</p>@endif
    </div>
</div>
@endforeach
@endif

<a href="{{ route('student.lms.course', $attempt->quiz?->course_id) }}" class="btn-primary" style="justify-content:center;text-decoration:none">Back to Course</a>

</div>
@endsection
