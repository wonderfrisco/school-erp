@extends('alumni.layout')
@section('page_title', 'Home')

@section('content')
@php
    $cur   = school_currency();
    $first = strtok($alumni->full_name, ' ');
    $hour  = (int) now()->format('G');
    $greet = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
    $todo  = [];
    if ($owed > 0) {
        $todo[] = ['bad', 'M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2z',
            'You owe '.$cur.' '.number_format($owed, 2).' in dues', $owing->count() === 1 ? $owing->first()->title : $owing->count().' dues outstanding', route('alumni.dues', $school->slug), 'Pay'];
    }
    foreach ($toVote as $v) {
        $todo[] = ['blue', 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4',
            'Voting is open: '.$v->name, $v->scheduled_end_at ? 'Closes '.$v->scheduled_end_at->format('j M, g:i A') : 'Have your say', route('alumni.elections.show', [$school->slug, $v]), 'Vote'];
    }
    if ($mentorWaiting) {
        $todo[] = ['warn', 'M12 14l9-5-9-5-9 5 9 5zm0 0l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z',
            $mentorWaiting.' '.Str::plural('student', $mentorWaiting).' asked you to mentor them', 'They are waiting for your answer', route('alumni.mentoring', $school->slug), 'Reply'];
    }
    if (! $alumni->isContactVerified()) {
        $todo[] = ['warn', 'M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z',
            'Confirm your phone number', 'So the association can reach you', route('alumni.profile', $school->slug), 'Confirm'];
    }
    if (! $alumni->directory_visible) {
        $todo[] = ['mute', 'M15 12a3 3 0 11-6 0 3 3 0 016 0z M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z',
            "Classmates can't find you yet", 'List yourself in the alumni directory', route('alumni.profile', $school->slug).'#privacy', 'Choose'];
    }
    $tone = ['bad' => 'bg-orange-50 text-orange-700', 'blue' => 'bg-blue-50 text-blue-700', 'warn' => 'bg-amber-50 text-amber-700', 'mute' => 'bg-slate-100 text-slate-600'];
@endphp

{{-- ── Hero ── --}}
<section class="ap-hero">
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-6">
        <div class="flex items-center gap-4 min-w-0">
            @if($alumni->profile_photo)
                <img src="{{ route('alumni.photo', [$school->slug, $alumni]) }}" alt="" class="ap-av xl ring-4 ring-white/20">
            @else
                <span class="ap-av xl ring-4 ring-white/20" style="--h: {{ crc32((string) $alumni->full_name) % 360 }}">{{ collect(preg_split('/\s+/', trim($alumni->full_name)))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('') }}</span>
            @endif
            <div class="min-w-0">
                <div class="ap-eyebrow">{{ $greet }} · Class of {{ $alumni->graduation_year }}@if($alumni->program) · {{ $alumni->program }}@endif</div>
                <h1 class="ap-h1">Welcome, {{ $first }}</h1>
                <p class="ap-lede">
                    @if($classmates)
                        {{ number_format($classmates) }} {{ Str::plural('classmate', $classmates) }} on record, {{ number_format($classOnPortal) }} already on the portal.
                    @else
                        Welcome to the {{ $school->name }} alumni network.
                    @endif
                </p>
            </div>
        </div>
        <div class="flex items-center gap-4 rounded-2xl bg-white/10 px-4 py-3 backdrop-blur md:w-72 border border-white/10">
            <div class="ap-ring" style="--p: {{ $completeness }}; background: conic-gradient(#6ee7b7 calc(var(--p)*1%), rgba(255,255,255,.18) 0)">
                <span style="color:#064e3b">{{ $completeness }}%</span>
            </div>
            <div class="min-w-0">
                <p class="text-sm font-bold">Profile complete</p>
                @if($missing->isNotEmpty())
                    <p class="text-xs text-emerald-100 mt-0.5 line-clamp-2">Next: {{ $missing->take(2)->implode(', ') }}</p>
                    <a href="{{ route('alumni.profile', $school->slug) }}" class="inline-block mt-1.5 text-xs font-bold text-white underline underline-offset-2">Complete it →</a>
                @else
                    <p class="text-xs text-emerald-100 mt-0.5">All done. Thank you!</p>
                @endif
            </div>
        </div>
    </div>
    <div class="flex flex-wrap gap-2 mt-6">
        <a href="{{ route('alumni.year-group', $school->slug) }}" class="ap-btn ap-btn-sm" style="background:#fff;color:#065f46">My class</a>
        @if($group->whatsapp_link)
            <a href="{{ $group->whatsapp_link }}" target="_blank" rel="noopener noreferrer" class="ap-btn ap-btn-sm ap-btn-wa">Class WhatsApp</a>
        @endif
        <a href="{{ route('alumni.directory', $school->slug) }}" class="ap-btn ap-btn-sm" style="background:rgba(255,255,255,.12);color:#fff;border-color:rgba(255,255,255,.2)">Find alumni</a>
        <a href="{{ route('alumni.giving', $school->slug) }}" class="ap-btn ap-btn-sm" style="background:rgba(255,255,255,.12);color:#fff;border-color:rgba(255,255,255,.2)">Give back</a>
    </div>
</section>

{{-- ── For you ── --}}
@if($todo)
<section class="ap-card">
    <div class="ap-card-h"><div><div class="ap-card-t">For you</div><div class="ap-card-s">{{ count($todo) }} {{ Str::plural('thing', count($todo)) }} {{ count($todo) === 1 ? 'needs' : 'need' }} you</div></div></div>
    <div class="ap-card-b" style="padding-top:6px">
        @foreach($todo as [$t, $icon, $title, $sub, $href, $cta])
        <a href="{{ $href }}" class="ap-row group">
            <span class="w-10 h-10 rounded-xl flex items-center justify-center {{ $tone[$t] }}"><svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}"/></svg></span>
            <span class="flex-1 min-w-0"><span class="block ap-name group-hover:text-emerald-800">{{ $title }}</span><span class="block ap-meta truncate">{{ $sub }}</span></span>
            <span class="ap-btn ap-btn-ghost ap-btn-sm">{{ $cta }}</span>
        </a>
        @endforeach
    </div>
</section>
@endif

<div class="grid lg:grid-cols-3 gap-5">
    <div class="lg:col-span-2 flex flex-col gap-5">
        {{-- Events --}}
        <section class="ap-card">
            <div class="ap-card-h"><div><div class="ap-card-t">Coming up</div><div class="ap-card-s">Events for alumni</div></div></div>
            <div class="ap-card-b" style="padding-top:6px">
                @forelse($events as $event)
                <div class="ap-row" style="align-items:flex-start">
                    <div class="ap-cal"><i>{{ $event->event_date->format('M') }}</i><b>{{ $event->event_date->format('j') }}</b></div>
                    <div class="min-w-0 flex-1">
                        <p class="ap-name">{{ $event->title }}</p>
                        <p class="ap-meta">{{ $event->event_date->format('l') }}@if($event->event_time) · {{ \Carbon\Carbon::parse($event->event_time)->format('g:i A') }}@endif · {{ $event->event_date->isToday() ? 'today' : $event->event_date->diffForHumans(['parts' => 1]) }}</p>
                        @if($event->description)<p class="text-[13px] text-slate-600 mt-1 line-clamp-2">{{ $event->description }}</p>@endif
                    </div>
                </div>
                @empty
                <div class="ap-empty" style="padding:22px 10px">No events coming up right now.</div>
                @endforelse
            </div>
        </section>

        {{-- Announcements --}}
        <section class="ap-card">
            <div class="ap-card-h"><div><div class="ap-card-t">News from school</div><div class="ap-card-s">Tap one to read it</div></div></div>
            <div class="ap-card-b" style="padding-top:6px">
                @forelse($announcements as $a)
                <div class="ap-row" style="display:block" x-data="{ open: {{ $loop->first ? 'true' : 'false' }} }">
                    <button type="button" class="w-full text-left flex items-start justify-between gap-3" @click="open = !open" :aria-expanded="open">
                        <span><span class="block ap-name">{{ $a->title }}</span><span class="block ap-meta">{{ ($a->published_at ?? $a->created_at)?->format('j M Y') }}</span></span>
                        <svg class="w-4 h-4 text-slate-400 mt-1 transition-transform" :class="open && 'rotate-180'" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                    </button>
                    <p class="text-sm text-slate-600 mt-2 whitespace-pre-line leading-relaxed" x-show="open" x-cloak>{{ $a->content }}</p>
                </div>
                @empty
                <div class="ap-empty" style="padding:22px 10px">No news right now.</div>
                @endforelse
            </div>
        </section>
    </div>

    <div class="flex flex-col gap-5">
        {{-- Featured appeal --}}
        @if($project)
        <section class="ap-card overflow-hidden">
            <div class="h-1.5 bg-gradient-to-r from-amber-400 via-emerald-500 to-teal-500"></div>
            <div class="ap-card-h"><div><div class="ap-eyebrow" style="color:var(--ap-gold)">Give back</div><div class="ap-card-t mt-1">{{ $project->title }}</div></div></div>
            <div class="ap-card-b">
                @if($project->summary)<p class="text-[13px] text-slate-600 line-clamp-2 mb-3">{{ $project->summary }}</p>@endif
                <div class="ap-bar"><span style="width: {{ $project->progress() }}%"></span></div>
                <div class="flex justify-between text-xs mt-2 tabular">
                    <span><b class="text-slate-900">{{ $cur }} {{ number_format($project->raised(), 0) }}</b> raised</span>
                    <span class="text-slate-500">{{ $project->progress() }}% of {{ $cur }} {{ number_format($project->target_amount, 0) }}</span>
                </div>
                <a href="{{ route('alumni.giving.show', [$school->slug, $project]) }}" class="ap-btn ap-btn-primary w-full mt-4">Give to this project</a>
            </div>
        </section>
        @endif

        {{-- Opportunities --}}
        <section class="ap-card">
            <div class="ap-card-h">
                <div><div class="ap-card-t">Opportunities</div><div class="ap-card-s">Shared by alumni and the school</div></div>
                <a href="{{ route('alumni.opportunities', $school->slug) }}" class="ap-link">All →</a>
            </div>
            <div class="ap-card-b" style="padding-top:6px">
                @forelse($opportunities as $o)
                <a href="{{ route('alumni.opportunities', [$school->slug, 'type' => $o->type]) }}" class="ap-row group" style="align-items:flex-start">
                    <span class="min-w-0 flex-1"><span class="block text-[10.5px] font-extrabold uppercase tracking-wider text-emerald-700">{{ $o->typeLabel() }}</span><span class="block ap-name group-hover:text-emerald-800 line-clamp-2" style="font-size:13.5px">{{ $o->title }}</span><span class="block ap-meta truncate">{{ $o->organisation }}@if($o->deadline) · by {{ $o->deadline->format('j M') }}@endif</span></span>
                </a>
                @empty
                <div class="ap-empty" style="padding:18px 6px">Nothing posted right now. <a href="{{ route('alumni.opportunities', $school->slug) }}" class="ap-link">Share one</a></div>
                @endforelse
            </div>
        </section>

        {{-- Quick links --}}
        <section class="ap-card">
            <div class="ap-card-b grid grid-cols-2 gap-2" style="padding-top:16px">
                @foreach([
                    ['alumni.mentoring', 'Mentor a student', 'M12 14l9-5-9-5-9 5 9 5z'],
                    ['alumni.dues', 'My dues', 'M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2z'],
                    ['alumni.elections', 'Elections', 'M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z'],
                    ['alumni.profile', 'My profile', 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z'],
                ] as [$rt, $label, $icon])
                <a href="{{ route($rt, $school->slug) }}" class="flex items-center gap-2 rounded-xl border border-slate-100 bg-slate-50/70 px-3 py-3 text-[13px] font-semibold text-slate-700 hover:border-emerald-200 hover:bg-emerald-50 hover:text-emerald-800">
                    <svg class="w-4 h-4 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}"/></svg>{{ $label }}
                </a>
                @endforeach
            </div>
        </section>
    </div>
</div>
@endsection
