@extends('alumni.layout')
@section('page_title', 'Alumni Directory')

@section('content')
@php
    $hue  = fn ($n) => crc32((string) $n) % 360;
    $init = fn ($n) => collect(preg_split('/\s+/', trim((string) $n)))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
    $wa   = function ($phone) {
        $d = preg_replace('/\D/', '', (string) $phone);
        if (str_starts_with($d, '0') && strlen($d) === 10) $d = '233'.substr($d, 1);
        return strlen($d) >= 11 ? 'https://wa.me/'.$d : null;
    };
    $active = collect($filters)->filter()->count();
@endphp

<div class="ap-ph">
    <div>
        <div class="ap-eyebrow">Find alumni</div>
        <h1 class="ap-h1">Alumni Directory</h1>
        <p class="ap-lede">Alumni of {{ $school->name }} who chose to be listed. Each person decides what is shown.</p>
    </div>
</div>

@unless($alumni->directory_visible)
<div class="ap-flash ap-flash-info">
    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
    <span>You are not listed yet, so others can't find you.
    <a href="{{ route('alumni.profile', $school->slug) }}#privacy" class="font-bold underline">Change this in your privacy settings</a>.</span>
</div>
@endunless

<form method="GET" class="ap-card" style="padding:14px">
    <div class="flex flex-col lg:flex-row gap-2.5">
        <div class="relative flex-1">
            <svg class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11A6 6 0 115 11a6 6 0 0112 0z"/></svg>
            <input type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Name, employer or job…" class="ap-field" style="padding-left:38px">
        </div>
        <div class="grid grid-cols-3 gap-2.5 lg:w-[480px]">
            <select name="year" class="ap-field" onchange="this.form.submit()">
                <option value="">All years</option>
                @foreach($years as $year)
                <option value="{{ $year }}" @selected(($filters['year'] ?? '') == $year)>Class of {{ $year }}</option>
                @endforeach
            </select>
            <select name="industry" class="ap-field" onchange="this.form.submit()">
                <option value="">All industries</option>
                @foreach($industries as $industry)
                <option value="{{ $industry }}" @selected(($filters['industry'] ?? '') === $industry)>{{ $industry }}</option>
                @endforeach
            </select>
            <select name="region_id" class="ap-field" onchange="this.form.submit()">
                <option value="">All regions</option>
                @foreach($regions as $region)
                <option value="{{ $region->id }}" @selected((int) ($filters['region_id'] ?? 0) === $region->id)>{{ $region->name }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="ap-btn ap-btn-primary">Search</button>
    </div>
</form>

<div class="flex items-center justify-between gap-3 -mb-1">
    <p class="text-sm text-slate-500"><b class="text-slate-900">{{ number_format($people->total()) }}</b> {{ Str::plural('person', $people->total()) }}@if($active) matching your search @endif</p>
    @if($active)
    <a href="{{ route('alumni.directory', $school->slug) }}" class="ap-link">Clear {{ $active }} {{ Str::plural('filter', $active) }}</a>
    @endif
</div>

<div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
    @forelse($people as $p)
    @php
        $work  = $p->shows('show_work') ? $p->workLabel() : null;
        $place = $p->shows('show_location') ? $p->locationLabel() : null;
        $phone = $p->shows('show_phone') ? $p->phone_number : null;
        $email = $p->shows('show_email') ? $p->email : null;
        $li    = $p->shows('show_work') ? $p->linkedin_url : null;
    @endphp
    <article class="ap-card flex flex-col" style="padding:18px">
        <div class="flex gap-3.5">
            @if($p->profile_photo && $p->shows('show_photo'))
                <img src="{{ route('alumni.photo', [$school->slug, $p]) }}" alt="" loading="lazy" class="ap-av lg">
            @else
                <span class="ap-av lg" style="--h: {{ $hue($p->full_name) }}">{{ $init($p->full_name) }}</span>
            @endif
            <div class="min-w-0 flex-1">
                <p class="ap-name truncate" style="font-size:15px">{{ $p->full_name }}@if($p->id === $alumni->id) <span class="ap-pill ok" style="font-size:10px;padding:1px 7px">(you)</span>@endif</p>
                <p class="ap-meta">Class of {{ $p->graduation_year }}@if($p->program) · {{ $p->program }}@endif</p>
                @if($p->shows('show_work') && $p->industry)
                <span class="ap-pill mute mt-1.5" style="font-size:10.5px">{{ $p->industry }}</span>
                @endif
            </div>
        </div>

        @if($work || $place)
        <div class="mt-3.5 space-y-1.5 text-[13px] text-slate-600">
            @if($work)
            <p class="flex gap-2"><svg class="w-4 h-4 text-slate-400 mt-px" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg><span class="min-w-0">{{ $work }}</span></p>
            @endif
            @if($place)
            <p class="flex gap-2"><svg class="w-4 h-4 text-slate-400 mt-px" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a2 2 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg><span class="min-w-0">{{ $place }}</span></p>
            @endif
        </div>
        @endif

        @if($phone || $email || $li)
        <div class="flex flex-wrap gap-1.5 mt-auto pt-4">
            @if($phone)
            <a href="tel:{{ $phone }}" class="ap-btn ap-btn-ghost ap-btn-sm" title="{{ $phone }}">
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>{{ $phone }}
            </a>
            @if($wa($phone))
            <a href="{{ $wa($phone) }}" target="_blank" rel="noopener noreferrer" class="ap-btn ap-btn-ghost ap-btn-sm" style="color:#178c46">WhatsApp</a>
            @endif
            @endif
            @if($email)
            <a href="mailto:{{ $email }}" class="ap-btn ap-btn-ghost ap-btn-sm min-w-0" title="{{ $email }}">
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg><span class="truncate">{{ $email }}</span>
            </a>
            @endif
            @if($li)
            <a href="{{ $li }}" target="_blank" rel="noopener noreferrer" class="ap-btn ap-btn-ghost ap-btn-sm" style="color:#0a66c2">LinkedIn</a>
            @endif
        </div>
        @endif
    </article>
    @empty
    <div class="ap-card sm:col-span-2 lg:col-span-3">
        <div class="ap-empty">
            <div class="ap-empty-ic"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11A6 6 0 115 11a6 6 0 0112 0z"/></svg></div>
            <b>No one found</b>
            Try other filters. Only alumni who chose to be listed appear here.
        </div>
    </div>
    @endforelse
</div>

@if($people->hasPages())
<div>{{ $people->links() }}</div>
@endif
@endsection
