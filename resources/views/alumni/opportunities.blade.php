@extends('alumni.layout')
@section('page_title', 'Opportunities')

@section('content')
@php
    $types = \App\Models\AlumniOpportunity::TYPES;
    $ic = [
        'job'          => 'M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z',
        'internship'   => 'M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z',
        'attachment'   => 'M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4',
        'scholarship'  => 'M12 14l9-5-9-5-9 5 9 5zm0 0l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z',
        'volunteering' => 'M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z',
    ];
    $tint = ['job' => 'bg-emerald-50 text-emerald-700', 'internship' => 'bg-blue-50 text-blue-700', 'attachment' => 'bg-slate-100 text-slate-700', 'scholarship' => 'bg-amber-50 text-amber-700', 'volunteering' => 'bg-rose-50 text-rose-700'];
@endphp

<div class="ap-ph">
    <div>
        <div class="ap-eyebrow">Opportunities</div>
        <h1 class="ap-h1">Opportunities</h1>
        <p class="ap-lede">Jobs, internships and scholarships shared by alumni and the school.</p>
    </div>
    <a href="#share" class="ap-btn ap-btn-primary" @click="$dispatch('open-share')">
        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>Share one
    </a>
</div>

<nav class="flex gap-2 overflow-x-auto pb-1 -mb-1" style="scrollbar-width:none" aria-label="Opportunity types">
    <a href="{{ route('alumni.opportunities', $school->slug) }}" class="ap-btn ap-btn-sm {{ !$type ? 'ap-btn-primary' : 'ap-btn-ghost' }}" style="border-radius:99px">All</a>
    @foreach($types as $key => $label)
    <a href="{{ route('alumni.opportunities', [$school->slug, 'type' => $key]) }}" class="ap-btn ap-btn-sm {{ $type === $key ? 'ap-btn-primary' : 'ap-btn-ghost' }}" style="border-radius:99px">{{ $label }}</a>
    @endforeach
</nav>

<div class="flex flex-col gap-3">
    @forelse($opportunities as $o)
    @php
        $left = $o->deadline ? (int) today()->diffInDays($o->deadline, false) : null;
    @endphp
    <article class="ap-card" style="padding:18px" x-data="{ more: false }">
        <div class="flex gap-4">
            <span class="hidden sm:flex w-12 h-12 rounded-2xl items-center justify-center {{ $tint[$o->type] ?? 'bg-slate-100 text-slate-700' }}">
                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $ic[$o->type] ?? $ic['job'] }}"/></svg>
            </span>
            <div class="min-w-0 flex-1">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-[11px] font-extrabold uppercase tracking-wider text-emerald-700">{{ $o->typeLabel() }}</p>
                        <h2 class="ap-name mt-0.5" style="font-size:15.5px">{{ $o->title }}</h2>
                        <p class="ap-meta">{{ $o->organisation }}@if($o->location) · {{ $o->location }}@endif</p>
                    </div>
                    @if($left !== null)
                    <span class="ap-pill {{ $left <= 7 ? 'bad' : 'mute' }} flex-shrink-0">{{ $left === 0 ? 'Closes today' : ($left <= 7 ? $left.' '.Str::plural('day', $left).' left' : 'apply by '.$o->deadline->format('d M Y')) }}</span>
                    @endif
                </div>
                <p class="text-[13.5px] text-slate-600 mt-2.5 whitespace-pre-line leading-relaxed" :class="more ? '' : 'line-clamp-3'">{{ $o->description }}</p>
                @if($o->how_to_apply)
                <div x-show="more" x-cloak class="mt-3 rounded-xl bg-slate-50 px-3.5 py-3">
                    <p class="text-xs font-bold text-slate-700">How to apply</p>
                    <p class="text-[13px] text-slate-600 whitespace-pre-line mt-1">{{ $o->how_to_apply }}</p>
                </div>
                @endif
                <div class="flex items-center justify-between gap-3 mt-3.5 flex-wrap">
                    <p class="text-[11.5px] text-slate-400">Shared by {{ $o->posterLabel() }}@if($o->deadline) · apply by {{ $o->deadline->format('d M Y') }}@endif</p>
                    <div class="flex gap-2 items-center">
                        <button type="button" @click="more = !more" class="ap-btn-text" x-text="more ? 'Less' : 'More'">More</button>
                        @if($o->apply_url)
                        <a href="{{ $o->apply_url }}" target="_blank" rel="noopener noreferrer nofollow" class="ap-btn ap-btn-primary ap-btn-sm">Apply
                            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg></a>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </article>
    @empty
    <div class="ap-card">
        <div class="ap-empty">
            <div class="ap-empty-ic"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $ic['job'] }}"/></svg></div>
            <b>Nothing posted right now.</b>
            @if($type) Try <a href="{{ route('alumni.opportunities', $school->slug) }}" class="ap-link">all types</a>, or share one below. @else Know of one? Share it below. @endif
        </div>
    </div>
    @endforelse
    @if($opportunities->hasPages())<div>{{ $opportunities->links() }}</div>@endif
</div>

<form id="share" method="POST" action="{{ route('alumni.opportunities.store', $school->slug) }}" class="ap-card scroll-mt-32"
      x-data="{ open: {{ $errors->any() ? 'true' : 'false' }} }" @open-share.window="open = true">
    @csrf
    <button type="button" @click="open = !open" class="w-full flex items-center justify-between gap-4 text-left p-5" :aria-expanded="open">
        <span class="flex items-center gap-3.5">
            <span class="w-11 h-11 rounded-2xl bg-emerald-50 text-emerald-700 flex items-center justify-center"><svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8.684 13.342C8.886 12.938 9 12.482 9 12c0-.482-.114-.938-.316-1.342m0 2.684a3 3 0 110-2.684m0 2.684l6.632 3.316m-6.632-6l6.632-3.316m0 0a3 3 0 105.367-2.684 3 3 0 00-5.367 2.684zm0 9.316a3 3 0 105.368 2.684 3 3 0 00-5.368-2.684z"/></svg></span>
            <span>
                <span class="block ap-card-t">Share an opportunity</span>
                <span class="block ap-card-s">Know of a vacancy, internship or scholarship? The school checks posts before they appear.</span>
            </span>
        </span>
        <span class="ap-btn ap-btn-ghost ap-btn-sm" x-text="open ? 'Close' : 'Post'">Post</span>
    </button>
    <div x-show="open" x-cloak class="px-5 pb-5 flex flex-col gap-4 border-t border-slate-100 pt-5">
        @include('admin.alumni.opportunities._fields', ['o' => new \App\Models\AlumniOpportunity(['type' => 'job', 'audience' => 'both']), 'input' => 'field', 'label' => 'label'])
        <div class="flex justify-end"><button class="ap-btn ap-btn-primary">Submit for approval</button></div>
    </div>
</form>

@if($mine->isNotEmpty())
<section class="ap-card">
    <div class="ap-card-h"><div><div class="ap-card-t">Your posts</div><div class="ap-card-s">Opportunities you have shared</div></div></div>
    <div class="ap-card-b" style="padding-top:6px">
        @foreach($mine as $o)
        @php
            [$st, $tn] = match ($o->status) {
                'pending'  => ['Waiting for approval', 'warn'],
                'approved' => $o->isExpired() ? ['Deadline passed', 'mute'] : ['Live', 'ok'],
                'rejected' => ['Not approved', 'bad'],
                default    => [$o->status, 'mute'],
            };
        @endphp
        <div class="ap-row">
            <div class="min-w-0 flex-1">
                <p class="ap-name truncate">{{ $o->title }}</p>
                <p class="ap-meta"><span class="ap-pill {{ $tn }}" style="font-size:10.5px;padding:1px 8px">{{ $st }}</span>
                    @if($o->status === 'rejected' && $o->review_note) <span class="text-slate-500">— {{ $o->review_note }}</span>@endif</p>
            </div>
            <form method="POST" action="{{ route('alumni.opportunities.destroy', [$school->slug, $o]) }}" onsubmit="return confirm('Remove this post?')">@csrf @method('DELETE')
                <button class="ap-btn-text danger">Remove</button>
            </form>
        </div>
        @endforeach
    </div>
</section>
@endif
@endsection
