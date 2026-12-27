@extends('layouts.app')
@section('page_title','Alumni Profile')
@section('breadcrumb')
    <a href="{{ route('admin.alumni.directory.index') }}" class="hover:text-primary-600">Alumni</a>
    <span class="mx-2">/</span><span>{{ $alumni->full_name }}</span>
@endsection
@section('content')
<div class="max-w-2xl space-y-6">
    @if($alumni->removal_requested_at)
    <div class="rounded-xl border border-red-200 bg-red-50 dark:bg-red-500/10 dark:border-red-500/25 px-4 py-3 text-sm text-red-800 dark:text-red-200">
        This alumnus asked for their data to be removed on {{ $alumni->removal_requested_at->format('d M Y') }}.
        Deleting the record also closes their portal login.
    </div>
    @endif
    <div class="flex items-center justify-between gap-3 flex-wrap">
        <div class="flex items-center gap-3">
            @if($alumni->profile_photo)
            <img src="{{ route('admin.alumni.directory.photo', $alumni) }}" alt="" class="w-12 h-12 rounded-xl object-cover">
            @endif
            <h1 class="text-xl font-bold">{{ $alumni->full_name }}</h1>
        </div>
        <div class="flex gap-2">
            @can('manage_alumni')
            <a href="{{ route('admin.alumni.directory.edit', $alumni) }}" class="btn-secondary">Edit</a>
            <form method="POST" action="{{ route('admin.alumni.directory.destroy', $alumni) }}"
                  onsubmit="return confirm('Delete this alumni record? This cannot be undone.')">
                @csrf @method('DELETE')
                <button type="submit" class="btn-secondary text-red-600 dark:text-red-400">Delete</button>
            </form>
            @endcan
            <a href="{{ route('admin.alumni.directory.index') }}" class="btn-secondary">← Back</a>
        </div>
    </div>
    <div class="card">
        <div class="grid grid-cols-2 gap-3">
            @foreach([
                ['Index Number',       $alumni->index_number ?: '—'],
                ['Graduation Year',    $alumni->graduation_year],
                ['Programme',          $alumni->program ?: '—'],
                ['House',              $alumni->house?->name ?: '—'],
                ['Phone',              $alumni->phone_number ?: '—'],
                ['Email',              $alumni->email ?: '—'],
                ['Work',               $alumni->workLabel() ?: '—'],
                ['Industry',           $alumni->industry ?: '—'],
                ['Location',           $alumni->locationLabel() ?: '—'],
                ['LinkedIn',           $alumni->linkedin_url ?: '—'],
                ['Status',             ucfirst($alumni->status ?? 'active')],
            ] as [$l, $v])
            <div class="p-3 bg-gray-50 dark:bg-gray-700/50 rounded-lg">
                <p class="text-xs text-gray-400">{{ $l }}</p>
                <p class="text-sm font-medium">{{ $v }}</p>
            </div>
            @endforeach
        </div>
        <div class="grid grid-cols-3 gap-3 mt-3">
            <div class="p-3 bg-gray-50 dark:bg-gray-700/50 rounded-lg">
                <p class="text-xs text-gray-400">Portal account</p>
                <p class="text-sm font-medium">{{ $alumni->user_id ? 'Yes' : 'Not yet' }}</p>
            </div>
            <div class="p-3 bg-gray-50 dark:bg-gray-700/50 rounded-lg">
                <p class="text-xs text-gray-400">Phone confirmed</p>
                <p class="text-sm font-medium">{{ $alumni->contact_verified_at ? $alumni->contact_verified_at->format('d M Y') : 'Not yet' }}</p>
            </div>
            <div class="p-3 bg-gray-50 dark:bg-gray-700/50 rounded-lg">
                <p class="text-xs text-gray-400">Last portal login</p>
                <p class="text-sm font-medium">{{ $alumni->last_login_at?->diffForHumans() ?? 'Never' }}</p>
            </div>
        </div>
        <p class="text-[11px] text-gray-400 mt-2">
            Added by: {{ ['graduation' => 'graduation', 'self_signup' => 'self sign-up', 'manual' => 'staff (manual)'][$alumni->signup_source] ?? 'unknown' }}.
            Numbers copied from school records stay unconfirmed until the alumnus logs in with an SMS code sent to them.
        </p>
        @if($alumni->bio)
        <p class="text-sm text-gray-600 dark:text-gray-300 mt-4 whitespace-pre-line">{{ $alumni->bio }}</p>
        @endif
        <p class="text-[11px] text-gray-400 mt-3">
            Alumni directory: {{ $alumni->directory_visible ? 'listed' : 'not listed' }}.
            @if($alumni->consent_at) Consent recorded {{ $alumni->consent_at->format('d M Y') }}. @endif
        </p>
        @if($alumni->student)
        <p class="text-xs text-gray-500 mt-4">
            Former student record:
            <a href="{{ route('admin.admission.show', $alumni->student) }}" class="text-primary-600 hover:underline">{{ $alumni->student->full_name }}</a>
        </p>
        @endif
    </div>

    @if($alumni->education->isNotEmpty())
    <div class="card">
        <h2 class="text-sm font-bold mb-3">Education after school</h2>
        @foreach($alumni->education as $edu)
        <div class="py-2 {{ !$loop->last ? 'border-b border-gray-100 dark:border-white/5' : '' }}">
            <p class="text-sm font-semibold">{{ $edu->institution }}</p>
            <p class="text-xs text-gray-500">{{ $edu->levelLabel() }}@if($edu->course) · {{ $edu->course }}@endif @if($edu->yearsLabel()) · {{ $edu->yearsLabel() }}@endif</p>
        </div>
        @endforeach
    </div>
    @endif

    @can('manage_alumni')
    @unless($alumni->isPending())
    <form method="GET" action="{{ route('admin.alumni.directory.merge.preview', $alumni) }}" class="card flex flex-wrap items-end gap-3">
        <div class="flex-1 min-w-56">
            <h2 class="text-sm font-bold">Duplicate record?</h2>
            <p class="text-xs text-gray-500 mb-2">Enter the index number of the other record for this person. You'll see both side by side before anything changes.</p>
            <input type="text" name="other" maxlength="50" required class="form-input" placeholder="Index number of the duplicate">
            @error('other')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
        </div>
        <button class="btn-secondary">Compare &amp; merge…</button>
    </form>
    @endunless
    @endcan
</div>
@endsection
