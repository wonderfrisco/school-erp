@extends('layouts.app')
@section('page_title', $lesson->title)
@section('breadcrumb')<a href="{{ route('admin.lms.index') }}" style="color:var(--primary)">LMS</a><span class="mx-2">/</span><a href="{{ route('admin.lms.course', $lesson->module->course_id) }}" style="color:var(--primary)">{{ Str::limit($lesson->module->course?->title ?? '', 20) }}</a><span class="mx-2">/</span><span>{{ Str::limit($lesson->title, 25) }}</span>@endsection

@section('content')
<div class="space-y-5">

{{-- Header --}}
<div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px">
    <div style="display:flex;align-items:center;gap:12px">
        <div style="width:40px;height:40px;border-radius:12px;display:flex;align-items:center;justify-content:center;background:var(--primary-soft)">
            <svg style="width:20px;height:20px;color:var(--primary)" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $lesson->typeIcon() }}"/></svg>
        </div>
        <div>
            <h1 style="font-size:18px;font-weight:800;color:#111827">{{ $lesson->title }}</h1>
            <p style="font-size:11px;color:#9ca3af">{{ \App\Models\LmsLesson::TYPES[$lesson->type] ?? $lesson->type }} · {{ $lesson->module?->title }}{{ $lesson->duration_minutes ? ' · ' . $lesson->duration_minutes . ' min' : '' }}</p>
        </div>
    </div>
    <div style="display:flex;align-items:center;gap:6px">
        @if(!$lesson->is_published)<span style="font-size:9px;font-weight:700;padding:4px 10px;border-radius:20px;background:#fffbeb;color:#d97706">DRAFT</span>@endif
        <a href="{{ route('admin.lms.course', $lesson->module->course_id) }}" style="font-size:11px;padding:6px 14px;background:#f3f4f6;color:#6b7280;border-radius:8px;text-decoration:none">Back to Course</a>
    </div>
</div>

{{-- Content --}}
<div class="card">
    @if($lesson->type === 'text' || $lesson->type === 'slides')
        <div style="font-size:14px;line-height:1.8;color:#374151">{!! $lesson->content !!}</div>

    @elseif($lesson->type === 'video' && $lesson->video_url)
        @php
            $videoId = null;
            if (preg_match('/(?:youtube\.com\/(?:watch\?v=|embed\/)|youtu\.be\/)([a-zA-Z0-9_-]{11})/', $lesson->video_url, $m)) $videoId = $m[1];
        @endphp
        @if($videoId)
        <div style="position:relative;padding-bottom:56.25%;height:0;overflow:hidden;border-radius:12px">
            <iframe src="https://www.youtube.com/embed/{{ $videoId }}" style="position:absolute;top:0;left:0;width:100%;height:100%;border:none" allowfullscreen></iframe>
        </div>
        @else
        <a href="{{ $lesson->video_url }}" target="_blank" style="color:var(--primary);font-weight:600">Open Video</a>
        @endif

    @elseif($lesson->type === 'pdf' && $lesson->file_path)
        <embed src="{{ asset('storage/' . $lesson->file_path) }}" type="application/pdf" style="width:100%;height:600px;border-radius:8px">

    @elseif($lesson->type === 'audio' && $lesson->file_path)
        <audio controls style="width:100%"><source src="{{ asset('storage/' . $lesson->file_path) }}"></audio>

    @elseif($lesson->type === 'link' && $lesson->external_url)
        <a href="{{ $lesson->external_url }}" target="_blank" style="display:flex;align-items:center;gap:8px;padding:16px;border:1px solid #e5e7eb;border-radius:12px;text-decoration:none;color:var(--primary);font-weight:600">
            <svg style="width:20px;height:20px" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
            {{ $lesson->external_url }}
        </a>
    @endif
</div>

{{-- Attachments --}}
@if($lesson->attachments->isNotEmpty())
<div class="card" style="padding:0;overflow:hidden">
    <div style="padding:12px 20px;background:#f9fafb;border-bottom:1px solid #f3f4f6">
        <h3 style="font-size:11px;font-weight:700;color:#6b7280;text-transform:uppercase;letter-spacing:0.5px">Attachments ({{ $lesson->attachments->count() }})</h3>
    </div>
    @foreach($lesson->attachments as $att)
    <a href="{{ asset('storage/' . $att->file_path) }}" target="_blank" style="display:flex;align-items:center;gap:10px;padding:10px 20px;border-bottom:1px solid #f9fafb;text-decoration:none;transition:background .15s" onmouseover="this.style.background='#f9fafb'" onmouseout="this.style.background=''">
        <svg style="width:16px;height:16px;color:#6b7280" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
        <span style="flex:1;font-size:12px;font-weight:500;color:#374151">{{ $att->file_name }}</span>
        <span style="font-size:10px;color:#9ca3af">{{ $att->sizeFormatted() }}</span>
    </a>
    @endforeach
</div>
@endif

</div>
@endsection
