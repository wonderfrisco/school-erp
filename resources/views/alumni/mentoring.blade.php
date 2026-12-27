@extends('alumni.layout')
@section('page_title', 'Mentoring')

@section('content')
<div>
    <h1 class="text-xl font-black text-slate-900">Mentor a student</h1>
    <p class="text-sm text-slate-500">Help current students at {{ $school->name }} with career and study choices.</p>
</div>

@if($errors->has('request'))
<div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{{ $errors->first('request') }}</div>
@endif

@if($mentor)
<div class="rounded-xl border px-4 py-3 text-sm
    {{ $mentor->status === 'approved' ? 'border-emerald-200 bg-emerald-50 text-emerald-800' : ($mentor->status === 'pending' ? 'border-amber-200 bg-amber-50 text-amber-800' : 'border-red-200 bg-red-50 text-red-800') }}">
    <strong>{{ $mentor->statusLabel() }}.</strong>
    @if($mentor->status === 'approved') Students can find you{{ $mentor->is_accepting ? '' : ', but you are not taking new requests' }}.
    @elseif($mentor->status === 'pending') The school checks every mentor profile before students can see it.
    @elseif($mentor->status === 'rejected') {{ $mentor->review_note }} You can edit your profile and save it to ask again.
    @else Please contact the school. @endif
</div>
@endif

@if($pending->isNotEmpty())
<div class="card">
    <h2 class="text-sm font-bold text-slate-900 mb-3">New requests</h2>
    @foreach($pending as $q)
    <div class="py-3 {{ !$loop->last ? 'border-b border-slate-50' : '' }}" x-data="{ open: false }">
        <p class="text-sm font-semibold text-slate-900">{{ $q->studentLabel() }} <span class="text-xs font-normal text-slate-400">· {{ $q->topic }} · {{ $q->created_at->diffForHumans() }}</span></p>
        <p class="text-sm text-slate-600 mt-1 whitespace-pre-line">{{ $q->message }}</p>
        <form method="POST" action="{{ route('alumni.mentoring.respond', [$school->slug, $q]) }}" class="mt-2 space-y-2">
            @csrf
            <textarea name="reply" rows="2" maxlength="500" class="field" placeholder="A short reply to the student (optional)"></textarea>
            <div class="flex gap-2">
                <button name="decision" value="accept" class="btn-primary">Accept</button>
                <button name="decision" value="decline" class="btn-secondary">Decline</button>
            </div>
        </form>
    </div>
    @endforeach
    <p class="text-[11px] text-slate-400 mt-2">When you accept, the student sees the contact details you chose to share below. You never see a student's phone number.</p>
</div>
@endif

@if($active->isNotEmpty())
<div class="card">
    <h2 class="text-sm font-bold text-slate-900 mb-3">Your mentees</h2>
    @foreach($active as $q)
    <div class="flex items-center justify-between gap-3 py-2 {{ !$loop->last ? 'border-b border-slate-50' : '' }}">
        <div>
            <p class="text-sm font-semibold text-slate-900">{{ $q->studentLabel() }}</p>
            <p class="text-xs text-slate-400">{{ $q->topic }} · since {{ $q->responded_at?->format('d M Y') }}</p>
        </div>
        <form method="POST" action="{{ route('alumni.mentoring.end', [$school->slug, $q]) }}" onsubmit="return confirm('End this mentorship?')">@csrf
            <button class="text-xs text-slate-500 hover:text-red-600">End</button>
        </form>
    </div>
    @endforeach
</div>
@endif

<form method="POST" action="{{ route('alumni.mentoring.save', $school->slug) }}" class="card space-y-4">
    @csrf @method('PUT')
    <h2 class="text-sm font-bold text-slate-900">{{ $mentor ? 'Your mentor profile' : 'Become a mentor' }}</h2>
    @php $chosen = old('fields', $mentor?->fields ?? []); @endphp
    <div>
        <span class="label">Fields you can advise on (up to 5)</span>
        <div class="grid sm:grid-cols-3 gap-1.5">
            @foreach($fields as $f)
            <label class="flex items-center gap-2 text-sm text-slate-700">
                <input type="checkbox" name="fields[]" value="{{ $f }}" @checked(in_array($f, $chosen, true)) class="rounded border-slate-300"> {{ $f }}
            </label>
            @endforeach
        </div>
        @error('fields')<p class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
    </div>
    <div>
        <label class="label">Headline</label>
        <input type="text" name="headline" value="{{ old('headline', $mentor?->headline) }}" required maxlength="150" class="field" placeholder="e.g. Civil engineer — happy to talk about studying engineering at KNUST">
        @error('headline')<p class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
    </div>
    <div>
        <label class="label">About you <span class="font-normal text-slate-400">(optional)</span></label>
        <textarea name="about" rows="4" maxlength="2000" class="field">{{ old('about', $mentor?->about) }}</textarea>
    </div>
    <div class="grid sm:grid-cols-2 gap-4">
        <div>
            <label class="label">Students at a time</label>
            <input type="number" name="max_mentees" min="1" max="10" value="{{ old('max_mentees', $mentor?->max_mentees ?? 3) }}" required class="field">
        </div>
        <div class="space-y-1.5 pt-5">
            <label class="flex items-center gap-2 text-sm text-slate-700">
                <input type="checkbox" name="is_accepting" value="1" @checked(old('is_accepting', $mentor?->is_accepting ?? true)) class="rounded border-slate-300"> Taking new requests
            </label>
        </div>
    </div>
    <div>
        <span class="label">Share with students you accept</span>
        <label class="flex items-center gap-2 text-sm text-slate-700">
            <input type="checkbox" name="share_email" value="1" @checked(old('share_email', $mentor?->share_email ?? true)) class="rounded border-slate-300">
            My email {{ $alumni->email ? "({$alumni->email})" : '— add one on your profile first' }}
        </label>
        <label class="flex items-center gap-2 text-sm text-slate-700 mt-1">
            <input type="checkbox" name="share_phone" value="1" @checked(old('share_phone', $mentor?->share_phone)) class="rounded border-slate-300">
            My phone {{ $alumni->phone_number ? "({$alumni->phone_number})" : '' }}
        </label>
        @error('share_email')<p class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
    </div>
    <p class="text-[11px] text-slate-400">Changing your fields, headline or about text sends your profile back to the school for a quick check.</p>
    <button class="btn-primary">{{ $mentor ? 'Save' : 'Offer to mentor' }}</button>
</form>

@if($past->isNotEmpty())
<div class="card">
    <h2 class="text-sm font-bold text-slate-900 mb-3">Past requests</h2>
    @foreach($past as $q)
    <p class="text-sm text-slate-600 py-1">{{ $q->studentLabel() }} · {{ $q->topic }} · <span class="text-slate-400">{{ $q->statusLabel() }}</span></p>
    @endforeach
</div>
@endif
@endsection
