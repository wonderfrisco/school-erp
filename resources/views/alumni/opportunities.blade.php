@extends('alumni.layout')
@section('page_title', 'Opportunities')

@section('content')
<div class="flex items-start justify-between gap-3 flex-wrap">
    <div>
        <h1 class="text-xl font-black text-slate-900">Opportunities</h1>
        <p class="text-sm text-slate-500">Jobs, internships and scholarships shared by alumni and the school.</p>
    </div>
</div>

<div class="flex gap-2 flex-wrap">
    <a href="{{ route('alumni.opportunities', $school->slug) }}" class="px-3 py-1.5 rounded-full text-xs font-semibold {{ !$type ? 'bg-emerald-600 text-white' : 'bg-white border border-slate-200 text-slate-600' }}">All</a>
    @foreach(\App\Models\AlumniOpportunity::TYPES as $key => $label)
    <a href="{{ route('alumni.opportunities', [$school->slug, 'type' => $key]) }}" class="px-3 py-1.5 rounded-full text-xs font-semibold {{ $type === $key ? 'bg-emerald-600 text-white' : 'bg-white border border-slate-200 text-slate-600' }}">{{ $label }}</a>
    @endforeach
</div>

<div class="space-y-3">
    @forelse($opportunities as $o)
    @include('alumni._opportunity', ['o' => $o])
    @empty
    <div class="card text-center py-10 text-sm text-slate-400">Nothing posted right now.</div>
    @endforelse
    {{ $opportunities->links() }}
</div>

<form method="POST" action="{{ route('alumni.opportunities.store', $school->slug) }}" class="card space-y-4" x-data="{ open: {{ $errors->any() ? 'true' : 'false' }} }">
    @csrf
    <button type="button" @click="open = !open" class="w-full flex items-center justify-between text-left">
        <span>
            <span class="block text-sm font-bold text-slate-900">Share an opportunity</span>
            <span class="block text-xs text-slate-400">Know of a vacancy, internship or scholarship? The school checks posts before they appear.</span>
        </span>
        <span class="text-emerald-600 text-sm font-semibold" x-text="open ? 'Close' : 'Post'"></span>
    </button>
    <div x-show="open" x-cloak class="space-y-4">
        @include('admin.alumni.opportunities._fields', ['o' => new \App\Models\AlumniOpportunity(['type' => 'job', 'audience' => 'both']), 'input' => 'field', 'label' => 'label'])
        <button class="btn-primary">Submit for approval</button>
    </div>
</form>

@if($mine->isNotEmpty())
<div class="card">
    <h2 class="text-sm font-bold text-slate-900 mb-3">Your posts</h2>
    @foreach($mine as $o)
    <div class="flex items-center justify-between gap-3 py-2 {{ !$loop->last ? 'border-b border-slate-50' : '' }}">
        <div class="min-w-0">
            <p class="text-sm font-semibold text-slate-900 truncate">{{ $o->title }}</p>
            <p class="text-xs {{ $o->status === 'approved' ? 'text-emerald-600' : ($o->status === 'pending' ? 'text-amber-600' : 'text-red-600') }}">
                {{ ['pending' => 'Waiting for approval', 'approved' => $o->isExpired() ? 'Deadline passed' : 'Live', 'rejected' => 'Not approved'][$o->status] ?? $o->status }}
                @if($o->status === 'rejected' && $o->review_note) — {{ $o->review_note }}@endif
            </p>
        </div>
        <form method="POST" action="{{ route('alumni.opportunities.destroy', [$school->slug, $o]) }}" onsubmit="return confirm('Remove this post?')">@csrf @method('DELETE')
            <button class="text-xs text-slate-500 hover:text-red-600">Remove</button>
        </form>
    </div>
    @endforeach
</div>
@endif
@endsection
