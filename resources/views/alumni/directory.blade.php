@extends('alumni.layout')
@section('page_title', 'Alumni Directory')

@section('content')
<div>
    <h1 class="text-xl font-black text-slate-900">Alumni Directory</h1>
    <p class="text-sm text-slate-500">Alumni of {{ $school->name }} who chose to be listed. Each person decides what is shown.</p>
</div>

@unless($alumni->directory_visible)
<div class="rounded-xl border border-sky-200 bg-sky-50 px-4 py-3 text-sm text-sky-800">
    You are not listed yet, so others can't find you.
    <a href="{{ route('alumni.profile', $school->slug) }}" class="font-semibold underline">Change this in your privacy settings</a>.
</div>
@endunless

<form method="GET" class="card grid sm:grid-cols-4 gap-3">
    <input type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Name, employer or job…" class="field sm:col-span-4">
    <select name="year" class="field">
        <option value="">All years</option>
        @foreach($years as $year)
        <option value="{{ $year }}" @selected(($filters['year'] ?? '') == $year)>Class of {{ $year }}</option>
        @endforeach
    </select>
    <select name="industry" class="field">
        <option value="">All industries</option>
        @foreach($industries as $industry)
        <option value="{{ $industry }}" @selected(($filters['industry'] ?? '') === $industry)>{{ $industry }}</option>
        @endforeach
    </select>
    <select name="region_id" class="field">
        <option value="">All regions</option>
        @foreach($regions as $region)
        <option value="{{ $region->id }}" @selected((int) ($filters['region_id'] ?? 0) === $region->id)>{{ $region->name }}</option>
        @endforeach
    </select>
    <div class="flex gap-2">
        <button type="submit" class="btn-primary flex-1">Search</button>
        @if(array_filter($filters))
        <a href="{{ route('alumni.directory', $school->slug) }}" class="btn-secondary">Clear</a>
        @endif
    </div>
</form>

<p class="text-sm text-slate-500">{{ number_format($people->total()) }} {{ \Illuminate\Support\Str::plural('person', $people->total()) }}</p>

<div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
    @forelse($people as $p)
    <div class="card flex gap-3">
        <div class="flex-shrink-0">
            @if($p->profile_photo && $p->shows('show_photo'))
            <img src="{{ route('alumni.photo', [$school->slug, $p]) }}" alt="" loading="lazy" class="w-14 h-14 rounded-2xl object-cover">
            @else
            <div class="w-14 h-14 rounded-2xl bg-emerald-50 text-emerald-700 flex items-center justify-center text-lg font-black">
                {{ strtoupper(substr($p->full_name, 0, 1)) }}
            </div>
            @endif
        </div>
        <div class="min-w-0 text-sm">
            <p class="font-bold text-slate-900 truncate">{{ $p->full_name }}@if($p->id === $alumni->id) <span class="text-[10px] font-semibold text-emerald-600">(you)</span>@endif</p>
            <p class="text-xs text-slate-500">Class of {{ $p->graduation_year }}@if($p->program) · {{ $p->program }}@endif</p>

            @if($p->shows('show_work') && $p->workLabel())
            <p class="text-xs text-slate-700 mt-1.5">{{ $p->workLabel() }}</p>
            @endif
            @if($p->shows('show_work') && $p->industry)
            <span class="inline-block mt-1 text-[10px] font-semibold px-2 py-0.5 rounded-full bg-slate-100 text-slate-600">{{ $p->industry }}</span>
            @endif
            @if($p->shows('show_location') && $p->locationLabel())
            <p class="text-xs text-slate-500 mt-1">{{ $p->locationLabel() }}</p>
            @endif

            <div class="flex flex-wrap gap-x-3 gap-y-1 mt-2 text-xs">
                @if($p->shows('show_phone') && $p->phone_number)
                <a href="tel:{{ $p->phone_number }}" class="text-emerald-600 hover:underline">{{ $p->phone_number }}</a>
                @endif
                @if($p->shows('show_email') && $p->email)
                <a href="mailto:{{ $p->email }}" class="text-emerald-600 hover:underline">{{ $p->email }}</a>
                @endif
                @if($p->shows('show_work') && $p->linkedin_url)
                <a href="{{ $p->linkedin_url }}" target="_blank" rel="noopener noreferrer" class="text-emerald-600 hover:underline">LinkedIn</a>
                @endif
            </div>
        </div>
    </div>
    @empty
    <div class="card sm:col-span-2 lg:col-span-3 text-center py-12">
        <p class="text-sm font-semibold text-slate-700">No one found</p>
        <p class="text-xs text-slate-400 mt-1">Try other filters. Only alumni who chose to be listed appear here.</p>
    </div>
    @endforelse
</div>

@if($people->hasPages())
<div>{{ $people->links() }}</div>
@endif
@endsection
