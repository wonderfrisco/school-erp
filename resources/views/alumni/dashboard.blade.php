@extends('alumni.layout')
@section('page_title', 'Home')

@section('content')
@php $first = strtok($alumni->full_name, ' '); @endphp

<div class="card flex items-center justify-between gap-4 flex-wrap">
    <div>
        <p class="text-xs font-semibold text-emerald-600 uppercase tracking-wide">Class of {{ $alumni->graduation_year }}</p>
        <h1 class="text-xl font-black text-slate-900 mt-0.5">Welcome, {{ $first }}</h1>
        <p class="text-sm text-slate-500 mt-0.5">{{ $alumni->program ?: 'Alumni' }} · {{ $alumni->index_number }}</p>
    </div>
    <div class="w-full sm:w-64">
        <div class="flex items-center justify-between text-xs mb-1">
            <span class="font-semibold text-slate-600">Profile complete</span>
            <span class="font-bold text-slate-900 tabular-nums">{{ $completeness }}%</span>
        </div>
        <div class="h-2 rounded-full bg-slate-100 overflow-hidden">
            <div class="h-full rounded-full bg-emerald-500" style="width: {{ $completeness }}%"></div>
        </div>
        @if($completeness < 100)
        <a href="{{ route('alumni.profile', $school->slug) }}" class="inline-block text-xs font-semibold text-emerald-600 hover:underline mt-2">Complete your profile →</a>
        @endif
    </div>
</div>

<div class="grid md:grid-cols-2 gap-5">
    <div class="card">
        <h2 class="text-sm font-bold text-slate-900 mb-3">Upcoming events</h2>
        @forelse($events as $event)
        <div class="flex gap-3 py-2.5 {{ !$loop->last ? 'border-b border-slate-50' : '' }}">
            <div class="w-12 flex-shrink-0 text-center rounded-xl bg-emerald-50 py-1.5">
                <p class="text-[10px] font-bold text-emerald-600 uppercase">{{ $event->event_date->format('M') }}</p>
                <p class="text-lg font-black text-emerald-700 leading-none">{{ $event->event_date->format('d') }}</p>
            </div>
            <div class="min-w-0">
                <p class="text-sm font-semibold text-slate-900">{{ $event->title }}</p>
                <p class="text-xs text-slate-400">
                    {{ $event->event_date->format('l') }}@if($event->event_time) · {{ \Carbon\Carbon::parse($event->event_time)->format('g:i A') }}@endif
                </p>
                @if($event->description)
                <p class="text-xs text-slate-500 mt-1 line-clamp-2">{{ $event->description }}</p>
                @endif
            </div>
        </div>
        @empty
        <p class="text-sm text-slate-400">No upcoming events right now.</p>
        @endforelse
    </div>

    <div class="card">
        <h2 class="text-sm font-bold text-slate-900 mb-3">Announcements</h2>
        @forelse($announcements as $a)
        <div class="py-2.5 {{ !$loop->last ? 'border-b border-slate-50' : '' }}" x-data="{ open: false }">
            <button type="button" class="w-full text-left" @click="open = !open">
                <p class="text-sm font-semibold text-slate-900">{{ $a->title }}</p>
                <p class="text-xs text-slate-400">{{ ($a->published_at ?? $a->created_at)?->format('d M Y') }}</p>
            </button>
            <p class="text-sm text-slate-600 mt-2 whitespace-pre-line" x-show="open" x-cloak>{{ $a->content }}</p>
        </div>
        @empty
        <p class="text-sm text-slate-400">No announcements right now.</p>
        @endforelse
    </div>
</div>
@endsection
