@extends('alumni.layout')
@section('page_title', 'My Year Group')

@section('content')
<div class="card">
    <p class="text-xs font-semibold text-emerald-600 uppercase tracking-wide">{{ $association }}</p>
    <h1 class="text-xl font-black text-slate-900 mt-0.5">Class of {{ $alumni->graduation_year }}@if($group->name) <span class="text-slate-400 font-semibold">· {{ $group->name }}</span>@endif</h1>
    <p class="text-sm text-slate-500 mt-0.5">{{ number_format($memberCount) }} {{ Str::plural('member', $memberCount) }}</p>
    @if($group->description)<p class="text-sm text-slate-600 mt-3 whitespace-pre-line">{{ $group->description }}</p>@endif
    @if($group->whatsapp_link)
    <a href="{{ $group->whatsapp_link }}" target="_blank" rel="noopener noreferrer" class="btn-primary mt-4">Join the year group WhatsApp</a>
    @endif
</div>

<div class="grid md:grid-cols-2 gap-5">
    <div class="card">
        <h2 class="text-sm font-bold text-slate-900 mb-3">Year group leaders</h2>
        @forelse($leaders as $l)
        <div class="py-2 {{ !$loop->last ? 'border-b border-slate-50' : '' }}">
            <p class="text-sm font-semibold text-slate-900">{{ $l->alumni?->full_name }}</p>
            <p class="text-xs text-slate-400">{{ $l->position }}</p>
        </div>
        @empty
        <p class="text-sm text-slate-400">No leaders listed yet.</p>
        @endforelse
    </div>
    <div class="card">
        <h2 class="text-sm font-bold text-slate-900 mb-3">Association executives</h2>
        @forelse($officers as $o)
        <div class="py-2 {{ !$loop->last ? 'border-b border-slate-50' : '' }}">
            <p class="text-sm font-semibold text-slate-900">{{ $o->alumni?->full_name }} <span class="text-xs font-normal text-slate-400">· Class of {{ $o->alumni?->graduation_year }}</span></p>
            <p class="text-xs text-slate-400">{{ $o->position }}</p>
        </div>
        @empty
        <p class="text-sm text-slate-400">No executives listed yet.</p>
        @endforelse
    </div>
</div>

<div class="card">
    <div class="flex items-center justify-between mb-3">
        <h2 class="text-sm font-bold text-slate-900">Classmates in the directory</h2>
        <a href="{{ route('alumni.directory', [$school->slug, 'year' => $alumni->graduation_year]) }}" class="text-xs font-semibold text-emerald-600 hover:underline">See all →</a>
    </div>
    @forelse($classmates as $p)
    <div class="flex items-center gap-3 py-2 {{ !$loop->last ? 'border-b border-slate-50' : '' }}">
        @if($p->profile_photo && $p->shows('show_photo'))
        <img src="{{ route('alumni.photo', [$school->slug, $p]) }}" alt="" loading="lazy" class="w-9 h-9 rounded-xl object-cover">
        @else
        <div class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-700 flex items-center justify-center text-xs font-bold">{{ strtoupper(substr($p->full_name, 0, 1)) }}</div>
        @endif
        <div class="min-w-0">
            <p class="text-sm font-semibold text-slate-900 truncate">{{ $p->full_name }}</p>
            @if($p->shows('show_work') && $p->workLabel())<p class="text-xs text-slate-400 truncate">{{ $p->workLabel() }}</p>@endif
        </div>
    </div>
    @empty
    <p class="text-sm text-slate-400">None of your classmates have chosen to be listed yet. You can list yourself on <a href="{{ route('alumni.profile', $school->slug) }}" class="text-emerald-600 hover:underline">your profile</a>.</p>
    @endforelse
</div>
@endsection
