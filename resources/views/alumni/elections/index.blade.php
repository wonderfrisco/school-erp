@extends('alumni.layout')
@section('page_title', 'Elections')

@section('content')
<div class="ap-ph">
    <div>
        <div class="ap-eyebrow">Have your say</div>
        <h1 class="ap-h1">Elections</h1>
        <p class="ap-lede">Association elections open to alumni. Your vote is secret; the association only sees totals.</p>
    </div>
</div>

<div class="flex flex-col gap-3">
    @forelse($open as $v)
    @php $voted = in_array($v->id, $votedIds, true); @endphp
    <a href="{{ route('alumni.elections.show', [$school->slug, $v]) }}" class="ap-card group flex items-center gap-4 hover:border-emerald-200 transition" style="padding:18px">
        <span class="w-12 h-12 rounded-2xl flex items-center justify-center {{ $voted ? 'bg-slate-100 text-slate-500' : 'bg-emerald-50 text-emerald-700' }}">
            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
        </span>
        <div class="min-w-0 flex-1">
            <p class="flex items-center gap-1.5 text-[11px] font-extrabold uppercase tracking-wider text-emerald-700">
                <span class="relative flex w-2 h-2"><span class="absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75 animate-ping"></span><span class="relative inline-flex rounded-full w-2 h-2 bg-emerald-500"></span></span>
                Voting open
            </p>
            <p class="ap-name group-hover:text-emerald-800" style="font-size:15.5px">{{ $v->name }}</p>
            <p class="ap-meta">{{ $v->positions_count }} {{ Str::plural('position', $v->positions_count) }}@if($v->scheduled_end_at) · closes {{ $v->scheduled_end_at->format('d M Y, g:i A') }}@endif</p>
        </div>
        @if($voted)
            <span class="ap-pill mute">Voted ✓</span>
        @else
            <span class="ap-btn ap-btn-primary ap-btn-sm">Vote →</span>
        @endif
    </a>
    @empty
    <div class="ap-card">
        <div class="ap-empty">
            <div class="ap-empty-ic"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg></div>
            <b>No elections are open right now.</b>
            You will get a message when voting opens.
        </div>
    </div>
    @endforelse
</div>

<div class="grid md:grid-cols-2 gap-5">
    @if($upcoming->isNotEmpty())
    <section class="ap-card">
        <div class="ap-card-h"><div><div class="ap-card-t">Coming up</div><div class="ap-card-s">Elections that open soon</div></div></div>
        <div class="ap-card-b" style="padding-top:6px">
            @foreach($upcoming as $v)
            <div class="ap-row">
                <div class="ap-cal"><i>{{ $v->scheduled_start_at->format('M') }}</i><b>{{ $v->scheduled_start_at->format('j') }}</b></div>
                <div class="min-w-0"><p class="ap-name">{{ $v->name }}</p><p class="ap-meta">opens {{ $v->scheduled_start_at->format('d M Y, g:i A') }}</p></div>
            </div>
            @endforeach
        </div>
    </section>
    @endif

    @if($published->isNotEmpty())
    <section class="ap-card">
        <div class="ap-card-h"><div><div class="ap-card-t">Results</div><div class="ap-card-s">Published results of past elections</div></div></div>
        <div class="ap-card-b" style="padding-top:6px">
            @foreach($published as $v)
            <a href="{{ route('alumni.elections.results', [$school->slug, $v]) }}" class="ap-row group">
                <span class="w-9 h-9 rounded-xl bg-amber-50 text-amber-700 flex items-center justify-center"><svg class="w-4.5 h-4.5" style="width:18px;height:18px" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg></span>
                <span class="flex-1 min-w-0 ap-name truncate group-hover:text-emerald-800">{{ $v->name }}</span>
                <span class="ap-meta">{{ $v->published_at->format('d M Y') }}</span>
            </a>
            @endforeach
        </div>
    </section>
    @endif
</div>
@endsection
