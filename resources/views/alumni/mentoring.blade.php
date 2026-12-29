@extends('alumni.layout')
@section('page_title', 'Mentoring')

@section('content')
@php
    $chosen = old('fields', $mentor?->fields ?? []);
    $hue    = fn ($n) => crc32((string) $n) % 360;
    $tone   = match ($mentor?->status) { 'approved' => 'ok', 'pending' => 'warn', null => null, default => 'bad' };
@endphp

<section class="ap-hero">
    <div class="flex flex-col md:flex-row md:items-end md:justify-between gap-5">
        <div>
            <div class="ap-eyebrow">Mentoring</div>
            <h1 class="ap-h1">Mentor a student</h1>
            <p class="ap-lede">Help current students at {{ $school->name }} with career and study choices. A short chat from someone who sat where they sit can change a lot.</p>
        </div>
        @if($mentor && $mentor->status === 'approved')
        <div class="grid grid-cols-3 gap-2 text-center md:w-80">
            @foreach([[$pending->count(), 'waiting'], [$active->count(), 'mentees'], [$mentor->max_mentees, 'at a time']] as [$n, $l])
            <div class="rounded-2xl bg-white/10 border border-white/10 py-3"><p class="text-2xl font-black tabular">{{ $n }}</p><p class="text-[11px] text-emerald-100">{{ $l }}</p></div>
            @endforeach
        </div>
        @endif
    </div>
</section>

@if($errors->has('request'))
<div class="ap-flash ap-flash-bad">
    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
    <span>{{ $errors->first('request') }}</span>
</div>
@endif

@if($mentor)
<div class="ap-flash ap-flash-{{ $tone }}">
    @if($tone === 'ok')
    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
    @elseif($tone === 'warn')
    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
    @else
    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
    @endif
    <span><strong>{{ $mentor->statusLabel() }}.</strong>
    @if($mentor->status === 'approved') Students can find you{{ $mentor->is_accepting ? '' : ', but you are not taking new requests' }}.
    @elseif($mentor->status === 'pending') The school checks every mentor profile before students can see it.
    @elseif($mentor->status === 'rejected') {{ $mentor->review_note }} You can edit your profile and save it to ask again.
    @else Please contact the school. @endif</span>
</div>
@endif

@if($pending->isNotEmpty())
<section class="ap-card" style="border-color:#f3dfb5">
    <div class="ap-card-h">
        <div><div class="ap-card-t">New requests</div><div class="ap-card-s">{{ $pending->count() }} {{ Str::plural('student', $pending->count()) }} waiting for your answer</div></div>
        <span class="ap-pill warn">{{ $pending->count() }}</span>
    </div>
    <div class="ap-card-b flex flex-col gap-3">
        @foreach($pending as $q)
        <div class="rounded-2xl border border-slate-200 p-4">
            <div class="flex items-start gap-3">
                <span class="ap-av" style="--h: {{ $hue($q->studentLabel()) }}">{{ mb_strtoupper(mb_substr($q->studentLabel(), 0, 1)) }}</span>
                <div class="min-w-0 flex-1">
                    <p class="ap-name">{{ $q->studentLabel() }}</p>
                    <p class="ap-meta"><span class="ap-pill blue" style="font-size:10.5px;padding:1px 8px">{{ $q->topic }}</span> · {{ $q->created_at->diffForHumans() }}</p>
                </div>
            </div>
            <p class="text-sm text-slate-700 mt-3 whitespace-pre-line rounded-xl bg-slate-50 px-3.5 py-3 leading-relaxed">{{ $q->message }}</p>
            <form method="POST" action="{{ route('alumni.mentoring.respond', [$school->slug, $q]) }}" class="mt-3 flex flex-col gap-2.5">
                @csrf
                <textarea name="reply" rows="2" maxlength="500" class="ap-field" placeholder="A short reply to the student (optional)"></textarea>
                <div class="flex gap-2">
                    <button name="decision" value="accept" class="ap-btn ap-btn-primary ap-btn-sm">
                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>Accept
                    </button>
                    <button name="decision" value="decline" class="ap-btn ap-btn-ghost ap-btn-sm">Decline</button>
                </div>
            </form>
        </div>
        @endforeach
        <p class="text-[11.5px] text-slate-500">When you accept, the student sees the contact details you chose to share below. You never see a student's phone number.</p>
    </div>
</section>
@endif

@if($active->isNotEmpty())
<section class="ap-card">
    <div class="ap-card-h"><div><div class="ap-card-t">Your mentees</div><div class="ap-card-s">Students you are mentoring now</div></div></div>
    <div class="ap-card-b" style="padding-top:6px">
        @foreach($active as $q)
        <div class="ap-row">
            <span class="ap-av" style="--h: {{ $hue($q->studentLabel()) }}">{{ mb_strtoupper(mb_substr($q->studentLabel(), 0, 1)) }}</span>
            <div class="min-w-0 flex-1">
                <p class="ap-name truncate">{{ $q->studentLabel() }}</p>
                <p class="ap-meta truncate">{{ $q->topic }} · since {{ $q->responded_at?->format('d M Y') }}</p>
            </div>
            <form method="POST" action="{{ route('alumni.mentoring.end', [$school->slug, $q]) }}" onsubmit="return confirm('End this mentorship?')">@csrf
                <button class="ap-btn-text danger">End</button>
            </form>
        </div>
        @endforeach
    </div>
</section>
@endif

<form method="POST" action="{{ route('alumni.mentoring.save', $school->slug) }}" class="ap-card"
      x-data="{ picked: {{ count($chosen) }} }">
    @csrf @method('PUT')
    <div class="ap-card-h">
        <div><div class="ap-card-t">{{ $mentor ? 'Your mentor profile' : 'Become a mentor' }}</div><div class="ap-card-s">This is what students see when they look for a mentor</div></div>
    </div>
    <div class="ap-card-b flex flex-col gap-5">
        <div>
            <div class="flex items-center justify-between gap-2 mb-2">
                <span class="ap-label" style="margin:0">Fields you can advise on (up to 5)</span>
                <span class="text-xs font-bold tabular" :class="picked > 5 ? 'text-red-600' : 'text-slate-400'" x-text="picked + ' of 5'">{{ count($chosen) }} of 5</span>
            </div>
            <div class="ap-chipset">
                @foreach($fields as $f)
                <label>
                    <input type="checkbox" name="fields[]" value="{{ $f }}" @checked(in_array($f, $chosen, true)) @change="picked += $event.target.checked ? 1 : -1">
                    <span>{{ $f }}</span>
                </label>
                @endforeach
            </div>
            @error('fields')<p class="ap-err">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="ap-label" for="m-head">Headline</label>
            <input id="m-head" type="text" name="headline" value="{{ old('headline', $mentor?->headline) }}" required maxlength="150" class="ap-field @error('headline') is-error @enderror" placeholder="e.g. Civil engineer — happy to talk about studying engineering at KNUST">
            @error('headline')<p class="ap-err">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="ap-label" for="m-about">About you <small>(optional)</small></label>
            <textarea id="m-about" name="about" rows="4" maxlength="2000" class="ap-field" placeholder="Your path since school, what you studied, what you can help with…">{{ old('about', $mentor?->about) }}</textarea>
        </div>
        <div class="grid sm:grid-cols-2 gap-5">
            <div>
                <label class="ap-label" for="m-max">Students at a time</label>
                <input id="m-max" type="number" name="max_mentees" min="1" max="10" value="{{ old('max_mentees', $mentor?->max_mentees ?? 3) }}" required class="ap-field" style="max-width:140px">
            </div>
            <label class="ap-switch sm:pt-6">
                <input type="checkbox" name="is_accepting" value="1" @checked(old('is_accepting', $mentor?->is_accepting ?? true))>
                <span class="ap-knob"></span>
                <span><span class="block text-sm font-bold text-slate-800">Taking new requests</span><span class="block text-xs text-slate-500">Turn off when you are busy</span></span>
            </label>
        </div>
        <div class="rounded-2xl bg-slate-50 border border-slate-100 p-4 flex flex-col gap-3.5">
            <span class="ap-label" style="margin:0">Share with students you accept</span>
            <label class="ap-switch">
                <input type="checkbox" name="share_email" value="1" @checked(old('share_email', $mentor?->share_email ?? true))>
                <span class="ap-knob"></span>
                <span><span class="block text-sm font-bold text-slate-800">My email</span><span class="block text-xs text-slate-500">{{ $alumni->email ?: 'Add one on your profile first' }}</span></span>
            </label>
            <label class="ap-switch">
                <input type="checkbox" name="share_phone" value="1" @checked(old('share_phone', $mentor?->share_phone))>
                <span class="ap-knob"></span>
                <span><span class="block text-sm font-bold text-slate-800">My phone</span><span class="block text-xs text-slate-500">{{ $alumni->phone_number ?: 'No phone on your profile' }}</span></span>
            </label>
            @error('share_email')<p class="ap-err">{{ $message }}</p>@enderror
        </div>
        <div class="flex items-center justify-between gap-4 flex-wrap border-t border-slate-100 pt-4">
            <p class="text-[11.5px] text-slate-500 max-w-md">Changing your fields, headline or about text sends your profile back to the school for a quick check.</p>
            <button class="ap-btn ap-btn-primary" :disabled="picked > 5">{{ $mentor ? 'Save' : 'Offer to mentor' }}</button>
        </div>
    </div>
</form>

@if($past->isNotEmpty())
<section class="ap-card">
    <div class="ap-card-h"><div><div class="ap-card-t">Past requests</div><div class="ap-card-s">The last {{ $past->count() }}</div></div></div>
    <div class="ap-card-b" style="padding-top:4px">
        @foreach($past as $q)
        <div class="ap-row" style="padding:9px 0">
            <p class="text-sm text-slate-700 flex-1 min-w-0 truncate">{{ $q->studentLabel() }} · {{ $q->topic }}</p>
            <span class="ap-pill mute">{{ $q->statusLabel() }}</span>
        </div>
        @endforeach
    </div>
</section>
@endif
@endsection
