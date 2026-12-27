@extends('layouts.app')
@section('page_title','Opportunities')
@section('breadcrumb')
    <a href="{{ route('admin.alumni.overview') }}" class="hover:text-primary-600">Alumni</a>
    <span class="mx-2">/</span><span>Opportunities</span>
@endsection

@section('content')
<div class="space-y-5">
    <div class="flex items-start justify-between gap-4 flex-wrap">
        <div>
            <h1 class="text-xl font-bold text-gray-900 dark:text-white tracking-tight">Opportunities</h1>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">Jobs, internships and scholarships. Posts from alumni appear only after you approve them.</p>
        </div>
        <a href="{{ route('admin.alumni.opportunities.create') }}" class="btn-primary">Post an opportunity</a>
    </div>

    @if($errors->any())<div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ $errors->first() }}</div>@endif

    <div class="flex gap-1 border-b border-gray-200 dark:border-white/10">
        @foreach(['pending' => 'Waiting', 'approved' => 'Live / approved', 'rejected' => 'Rejected'] as $key => $label)
        <a href="{{ route('admin.alumni.opportunities.index', ['status' => $key]) }}"
           class="px-4 py-2 text-sm font-medium -mb-px {{ $status === $key ? 'border-b-2 border-primary-500 text-primary-600' : 'text-gray-500 hover:text-gray-700' }}">
            {{ $label }} @if(($counts[$key] ?? 0) > 0)<span class="ml-1 text-[11px] font-bold {{ $key === 'pending' ? 'text-amber-600' : 'text-gray-400' }}">{{ $counts[$key] }}</span>@endif
        </a>
        @endforeach
    </div>

    <div class="space-y-3">
        @forelse($opportunities as $o)
        <div class="card">
            <div class="flex items-start justify-between gap-4 flex-wrap">
                <div class="min-w-0 flex-1">
                    <p class="text-[10px] font-bold text-primary-600 uppercase tracking-wide">{{ $o->typeLabel() }} · {{ \App\Models\AlumniOpportunity::AUDIENCES[$o->audience] ?? $o->audience }}</p>
                    <p class="text-sm font-bold text-gray-900 dark:text-white mt-0.5">{{ $o->title }}</p>
                    <p class="text-xs text-gray-500">{{ $o->organisation }}@if($o->location) · {{ $o->location }}@endif
                        @if($o->deadline) · deadline {{ $o->deadline->format('d M Y') }} @if($o->isExpired())<span class="text-red-500 font-semibold">(passed)</span>@endif @endif</p>
                    <p class="text-xs text-gray-600 dark:text-gray-300 mt-2 whitespace-pre-line line-clamp-4">{{ $o->description }}</p>
                    @if($o->apply_url)<p class="text-xs mt-1"><a href="{{ $o->apply_url }}" target="_blank" rel="noopener noreferrer nofollow" class="text-primary-600 hover:underline break-all">{{ $o->apply_url }}</a></p>@endif
                    <p class="text-[11px] text-gray-400 mt-2">Posted by {{ $o->alumni ? $o->posterLabel() : ($o->poster?->name ?? 'staff') }} {{ $o->created_at->diffForHumans() }}
                        @if($o->reviewer) · reviewed by {{ $o->reviewer->name }}@endif @if($o->review_note) · “{{ $o->review_note }}”@endif</p>
                </div>
                <div class="flex flex-col gap-2 items-end" x-data="{ reject: false }">
                    <div class="flex gap-2">
                        @if($o->status !== 'approved')
                        <form method="POST" action="{{ route('admin.alumni.opportunities.review', $o) }}">@csrf
                            <input type="hidden" name="status" value="approved"><button class="btn-primary text-xs">Approve</button>
                        </form>
                        @endif
                        @if($o->status === 'pending')<button type="button" @click="reject = !reject" class="btn-secondary text-xs">Reject…</button>@endif
                        <a href="{{ route('admin.alumni.opportunities.edit', $o) }}" class="btn-secondary text-xs">Edit</a>
                        <form method="POST" action="{{ route('admin.alumni.opportunities.destroy', $o) }}" onsubmit="return confirm('Delete this opportunity?')">@csrf @method('DELETE')
                            <button class="btn-secondary text-xs text-red-600">Delete</button>
                        </form>
                    </div>
                    <form method="POST" action="{{ route('admin.alumni.opportunities.review', $o) }}" x-show="reject" x-cloak class="flex gap-2">@csrf
                        <input type="hidden" name="status" value="rejected">
                        <input type="text" name="note" required maxlength="255" class="form-input text-xs" placeholder="Reason (shown to the poster)">
                        <button class="btn-secondary text-xs">Send</button>
                    </form>
                </div>
            </div>
        </div>
        @empty
        <div class="card py-12 text-center text-sm text-gray-400">Nothing here.</div>
        @endforelse
        @if($opportunities->hasPages()){{ $opportunities->links() }}@endif
    </div>
</div>
@endsection
