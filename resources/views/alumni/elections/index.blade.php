@extends('alumni.layout')
@section('page_title', 'Elections')

@section('content')
<div>
    <h1 class="text-xl font-black text-slate-900">Elections</h1>
    <p class="text-sm text-slate-500">Association elections open to alumni.</p>
</div>

<div class="space-y-3">
    @forelse($open as $v)
    <a href="{{ route('alumni.elections.show', [$school->slug, $v]) }}" class="card flex items-center justify-between gap-4 hover:border-emerald-200">
        <div>
            <p class="text-[10px] font-bold uppercase tracking-wide text-emerald-600">Voting open</p>
            <p class="text-sm font-bold text-slate-900">{{ $v->name }}</p>
            <p class="text-xs text-slate-400">{{ $v->positions_count }} {{ Str::plural('position', $v->positions_count) }}@if($v->scheduled_end_at) · closes {{ $v->scheduled_end_at->format('d M Y, g:i A') }}@endif</p>
        </div>
        <span class="text-sm font-semibold {{ in_array($v->id, $votedIds, true) ? 'text-slate-400' : 'text-emerald-600' }}">{{ in_array($v->id, $votedIds, true) ? 'Voted ✓' : 'Vote →' }}</span>
    </a>
    @empty
    <div class="card text-center py-8 text-sm text-slate-400">No elections are open right now.</div>
    @endforelse
</div>

@if($upcoming->isNotEmpty())
<div class="card">
    <h2 class="text-sm font-bold text-slate-900 mb-2">Coming up</h2>
    @foreach($upcoming as $v)
    <p class="text-sm text-slate-600 py-1">{{ $v->name }} <span class="text-xs text-slate-400">· opens {{ $v->scheduled_start_at->format('d M Y, g:i A') }}</span></p>
    @endforeach
</div>
@endif

@if($published->isNotEmpty())
<div class="card">
    <h2 class="text-sm font-bold text-slate-900 mb-2">Results</h2>
    @foreach($published as $v)
    <a href="{{ route('alumni.elections.results', [$school->slug, $v]) }}" class="flex justify-between py-1.5 text-sm text-slate-700 hover:text-emerald-700">
        <span>{{ $v->name }}</span><span class="text-xs text-slate-400">{{ $v->published_at->format('d M Y') }}</span>
    </a>
    @endforeach
</div>
@endif
@endsection
