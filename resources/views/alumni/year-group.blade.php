@extends('alumni.layout')
@section('page_title', 'My Year Group')

@section('content')
@php
    $hue  = fn ($n) => crc32((string) $n) % 360;
    $init = fn ($n) => collect(preg_split('/\s+/', trim((string) $n)))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
@endphp

<section class="ap-hero">
    <div class="flex flex-col md:flex-row md:items-end md:justify-between gap-5">
        <div>
            <div class="ap-eyebrow">{{ $association }}</div>
            <h1 class="ap-h1">Class of {{ $alumni->graduation_year }}</h1>
            @if($group->name)<p class="text-lg font-bold text-emerald-100 mt-1">{{ $group->name }}</p>@endif
            <p class="ap-lede">{{ number_format($memberCount) }} {{ Str::plural('member', $memberCount) }} · {{ number_format($classmates->count()) }} listed in the directory</p>
        </div>
        <div class="flex flex-wrap gap-2">
            @if($group->whatsapp_link)
            <a href="{{ $group->whatsapp_link }}" target="_blank" rel="noopener noreferrer" class="ap-btn ap-btn-wa">
                <svg viewBox="0 0 24 24" fill="currentColor"><path d="M17.5 14.4c-.3-.1-1.8-.9-2-1-.3-.1-.5-.1-.7.1-.2.3-.8 1-.9 1.2-.2.2-.3.2-.6.1-.3-.1-1.3-.5-2.4-1.5-.9-.8-1.5-1.8-1.7-2.1-.2-.3 0-.5.1-.6l.4-.5c.2-.2.2-.3.3-.5.1-.2 0-.4 0-.5l-.9-2.2c-.2-.6-.5-.5-.7-.5h-.6c-.2 0-.5.1-.8.4-.3.3-1 1-1 2.5s1.1 2.9 1.2 3.1c.1.2 2.1 3.2 5.1 4.5.7.3 1.3.5 1.7.6.7.2 1.4.2 1.9.1.6-.1 1.8-.7 2-1.4.2-.7.2-1.3.2-1.4-.1-.1-.3-.2-.6-.3zM12 2a10 10 0 00-8.6 15.1L2 22l5-1.3A10 10 0 1012 2z"/></svg>
                Join the year group WhatsApp
            </a>
            @endif
            <a href="{{ route('alumni.directory', [$school->slug, 'year' => $alumni->graduation_year]) }}" class="ap-btn" style="background:rgba(255,255,255,.12);color:#fff;border-color:rgba(255,255,255,.2)">Open in directory</a>
        </div>
    </div>
    @if($group->description)
    <p class="text-sm text-emerald-50 mt-5 whitespace-pre-line max-w-2xl leading-relaxed">{{ $group->description }}</p>
    @endif
</section>

<div class="grid md:grid-cols-2 gap-5">
    @foreach([['Year group leaders', 'Leading the Class of '.$alumni->graduation_year, $leaders, 'No leaders listed yet.', false], ['Association executives', 'Leading the whole association', $officers, 'No executives listed yet.', true]] as [$title, $sub, $list, $none, $showYear])
    <section class="ap-card">
        <div class="ap-card-h"><div><div class="ap-card-t">{{ $title }}</div><div class="ap-card-s">{{ $sub }}</div></div></div>
        <div class="ap-card-b" style="padding-top:6px">
            @forelse($list as $l)
            <div class="ap-row">
                @if($l->alumni?->profile_photo && $l->alumni->shows('show_photo'))
                    <img src="{{ route('alumni.photo', [$school->slug, $l->alumni]) }}" alt="" loading="lazy" class="ap-av">
                @else
                    <span class="ap-av" style="--h: {{ $hue($l->alumni?->full_name) }}">{{ $init($l->alumni?->full_name) }}</span>
                @endif
                <div class="min-w-0 flex-1">
                    <p class="ap-name truncate">{{ $l->alumni?->full_name }}</p>
                    <p class="ap-meta truncate">{{ $l->position }}@if($showYear && $l->alumni) · Class of {{ $l->alumni->graduation_year }}@endif</p>
                </div>
            </div>
            @empty
            <div class="ap-empty" style="padding:20px 10px">{{ $none }}</div>
            @endforelse
        </div>
    </section>
    @endforeach
</div>

<section class="ap-card" x-data="{ q: '' }">
    <div class="ap-card-h flex-wrap">
        <div><div class="ap-card-t">Classmates in the directory</div><div class="ap-card-s">Only classmates who chose to be listed appear here</div></div>
        <a href="{{ route('alumni.directory', [$school->slug, 'year' => $alumni->graduation_year]) }}" class="ap-link">See all →</a>
    </div>
    <div class="ap-card-b">
        @if($classmates->count() > 6)
        <div class="relative mb-4">
            <svg class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11A6 6 0 115 11a6 6 0 0112 0z"/></svg>
            <input type="search" x-model="q" placeholder="Filter by name or work" class="ap-field" style="padding-left:38px">
        </div>
        @endif
        @if($classmates->isNotEmpty())
        <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-2.5">
            @foreach($classmates as $p)
            @php $work = $p->shows('show_work') ? $p->workLabel() : null; @endphp
            <div class="flex items-center gap-3 rounded-2xl border border-slate-100 bg-slate-50/60 p-3"
                 x-show="!q || {{ Js::from(mb_strtolower($p->full_name.' '.$work)) }}.includes(q.toLowerCase())">
                @if($p->profile_photo && $p->shows('show_photo'))
                    <img src="{{ route('alumni.photo', [$school->slug, $p]) }}" alt="" loading="lazy" class="ap-av">
                @else
                    <span class="ap-av" style="--h: {{ $hue($p->full_name) }}">{{ $init($p->full_name) }}</span>
                @endif
                <div class="min-w-0">
                    <p class="ap-name truncate">{{ $p->full_name }}</p>
                    <p class="ap-meta truncate">{{ $work ?: ($p->shows('show_location') ? $p->locationLabel() : null) ?: 'Class of '.$p->graduation_year }}</p>
                </div>
            </div>
            @endforeach
        </div>
        @else
        <div class="ap-empty">
            <div class="ap-empty-ic"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg></div>
            <b>No classmates listed yet</b>
            None of your classmates have chosen to be listed yet. You can list yourself on <a href="{{ route('alumni.profile', $school->slug) }}" class="ap-link">your profile</a>.
        </div>
        @endif
    </div>
</section>
@endsection
