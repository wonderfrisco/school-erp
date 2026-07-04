@extends('layouts.app')
@section('page_title', 'Quiz Results')
@section('breadcrumb')<a href="{{ route('admin.lms.index') }}" style="color:var(--primary)">LMS</a><span class="mx-2">/</span><a href="{{ route('admin.lms.quiz', $quiz) }}" style="color:var(--primary)">{{ Str::limit($quiz->title, 20) }}</a><span class="mx-2">/</span><span>Results</span>@endsection

@section('content')
<div class="space-y-5">

<div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px">
    <div>
        <h1 style="font-size:18px;font-weight:800;color:#111827">{{ $quiz->title }} — Results</h1>
        <p style="font-size:11px;color:#9ca3af">{{ $attempts->count() }} attempts · {{ $quiz->questions->count() }} questions</p>
    </div>
    <form method="POST" action="{{ route('admin.lms.quizzes.sync-grades', $quiz) }}" style="display:inline">@csrf
        <button type="submit" class="btn-primary" style="font-size:11px;padding:6px 14px">Sync to Gradebook</button>
    </form>
</div>

{{-- Stats --}}
@if($attempts->isNotEmpty())
@php $avgPct = round($attempts->avg('percentage'), 1); $highest = $attempts->max('percentage'); $lowest = $attempts->min('percentage'); $passCount = $attempts->where('percentage', '>=', 50)->count(); @endphp
<div class="card" style="padding:16px">
    <div style="display:flex;align-items:center;gap:20px;flex-wrap:wrap">
        <div style="display:flex;align-items:center;gap:10px">
            <span style="width:32px;height:32px;border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:10px;font-weight:900;background:var(--primary-soft);color:var(--primary)">{{ $avgPct }}%</span>
            <div><p style="font-size:12px;font-weight:700;color:#111827">{{ $avgPct }}%</p><p style="font-size:9px;color:#9ca3af">Average</p></div>
        </div>
        <div style="display:flex;align-items:center;gap:10px">
            <span style="width:32px;height:32px;border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:10px;font-weight:900;background:#ecfdf5;color:#059669">{{ $highest }}%</span>
            <div><p style="font-size:12px;font-weight:700;color:#059669">{{ $highest }}%</p><p style="font-size:9px;color:#9ca3af">Highest</p></div>
        </div>
        <div style="display:flex;align-items:center;gap:10px">
            <span style="width:32px;height:32px;border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:10px;font-weight:900;background:#fef2f2;color:#ef4444">{{ $lowest }}%</span>
            <div><p style="font-size:12px;font-weight:700;color:#ef4444">{{ $lowest }}%</p><p style="font-size:9px;color:#9ca3af">Lowest</p></div>
        </div>
        <div style="display:flex;align-items:center;gap:10px">
            <span style="width:32px;height:32px;border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:10px;font-weight:900;background:#eff6ff;color:#3b82f6">{{ $passCount }}</span>
            <div><p style="font-size:12px;font-weight:700;color:#111827">{{ $passCount }}/{{ $attempts->count() }}</p><p style="font-size:9px;color:#9ca3af">Passed (≥50%)</p></div>
        </div>
    </div>
</div>
@endif

{{-- Student Results --}}
<div class="card" style="padding:0;overflow:hidden">
    <div style="padding:12px 20px;background:#f9fafb;border-bottom:1px solid #f3f4f6;display:grid;grid-template-columns:3fr 1fr 1fr 1fr 2fr;gap:8px;font-size:10px;font-weight:700;color:#6b7280;text-transform:uppercase;letter-spacing:0.5px">
        <span>Student</span><span style="text-align:center">Score</span><span style="text-align:center">%</span><span style="text-align:center">Time</span><span>Progress</span>
    </div>
    @forelse($attempts as $att)
    <div style="display:grid;grid-template-columns:3fr 1fr 1fr 1fr 2fr;gap:8px;align-items:center;padding:12px 20px;border-bottom:1px solid #f9fafb">
        <div style="display:flex;align-items:center;gap:8px">
            <span style="width:28px;height:28px;border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:8px;font-weight:700;background:var(--primary-soft);color:var(--primary)">{{ strtoupper(substr($att->student?->full_name ?? '?', 0, 2)) }}</span>
            <div>
                <p style="font-size:12px;font-weight:600;color:#111827">{{ $att->student?->full_name }}</p>
                <p style="font-size:9px;color:#9ca3af">{{ $att->finished_at?->diffForHumans() }}{{ $att->is_auto_submitted ? ' · Auto' : '' }}</p>
            </div>
        </div>
        <p style="text-align:center;font-size:12px;font-weight:700;color:#111827">{{ $att->score }}/{{ $att->max_score }}</p>
        <p style="text-align:center;font-size:12px;font-weight:700;{{ $att->percentage >= 50 ? 'color:#059669' : 'color:#ef4444' }}">{{ $att->percentage }}%</p>
        <p style="text-align:center;font-size:11px;color:#6b7280">{{ $att->time_taken_seconds ? round($att->time_taken_seconds / 60) . 'm' : '—' }}</p>
        <div style="display:flex;align-items:center;gap:6px">
            <div style="flex:1;height:4px;background:#f3f4f6;border-radius:20px;overflow:hidden">
                <div style="height:100%;border-radius:20px;width:{{ $att->percentage }}%;background:{{ $att->percentage >= 50 ? 'var(--primary)' : '#ef4444' }}"></div>
            </div>
        </div>
    </div>
    @empty
    <div style="padding:40px;text-align:center;font-size:12px;color:#9ca3af">No attempts yet.</div>
    @endforelse
</div>

{{-- Question Analytics --}}
@if(!empty($questionStats))
<div class="card" style="padding:0;overflow:hidden">
    <div style="padding:12px 20px;background:#f9fafb;border-bottom:1px solid #f3f4f6">
        <span style="font-size:10px;font-weight:700;color:#6b7280;text-transform:uppercase;letter-spacing:0.5px">Question Analysis</span>
    </div>
    @foreach($quiz->questions as $i => $q)
    @php $qs = $questionStats[$q->id] ?? ['total' => 0, 'correct' => 0, 'pct' => 0]; @endphp
    <div style="display:flex;align-items:center;gap:12px;padding:10px 20px;border-bottom:1px solid #f9fafb">
        <span style="width:24px;height:24px;border-radius:6px;display:flex;align-items:center;justify-content:center;font-size:10px;font-weight:900;background:var(--primary-soft);color:var(--primary)">{{ $i + 1 }}</span>
        <p style="flex:1;font-size:11px;color:#374151;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">{{ Str::limit($q->question_text, 60) }}</p>
        <div style="width:60px;height:4px;background:#f3f4f6;border-radius:20px;overflow:hidden">
            <div style="height:100%;border-radius:20px;width:{{ $qs['pct'] }}%;background:{{ $qs['pct'] >= 70 ? '#10b981' : ($qs['pct'] >= 40 ? '#f59e0b' : '#ef4444') }}"></div>
        </div>
        <span style="font-size:10px;font-weight:700;min-width:40px;text-align:right;{{ $qs['pct'] >= 70 ? 'color:#059669' : ($qs['pct'] >= 40 ? 'color:#d97706' : 'color:#ef4444') }}">{{ $qs['pct'] }}%</span>
        <span style="font-size:9px;color:#9ca3af;min-width:30px">{{ $qs['correct'] }}/{{ $qs['total'] }}</span>
    </div>
    @endforeach
</div>
@endif

</div>
@endsection
