@extends('student.layout')
@section('page_title', 'Elections')

@section('content')
<div class="space-y-8">

    <h1 class="text-xl font-bold text-gray-900 dark:text-white">Elections</h1>

    @if(!empty($notAdmitted))
    <div class="rounded-2xl bg-amber-50 border border-amber-200 px-5 py-4 flex items-start gap-3">
        <svg class="w-5 h-5 text-amber-500 flex-shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
        </svg>
        <div>
            <p class="text-sm font-semibold text-amber-800">Not available yet</p>
            <p class="text-sm text-amber-700 mt-0.5">Elections are only available to fully admitted students. Complete your admission process to participate.</p>
        </div>
    </div>
    @else

    @if(session('success'))
    <div class="rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-700">
        {{ session('success') }}
    </div>
    @endif

    {{-- ── Open elections ── --}}
    @if($open->isNotEmpty())
    <div>
        <div class="flex items-center gap-2 mb-3">
            <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 animate-pulse"></span>
            <h2 class="text-sm font-semibold text-gray-600 dark:text-slate-400 uppercase tracking-wide">Open Now</h2>
        </div>
        <div class="space-y-3">
            @foreach($open as $vote)
            @php
                $positionIds    = $vote->positions->pluck('id')->all();
                $votedCount     = count(array_intersect($positionIds, $myVotedPositionIds));
                $totalPositions = count($positionIds);
                $fullyVoted     = $totalPositions > 0 && $votedCount >= $totalPositions;
            @endphp
            <div class="bg-white dark:bg-slate-800/60 rounded-2xl border {{ $fullyVoted ? 'border-emerald-200' : 'border-gray-200 dark:border-slate-700/60' }} p-5
                        hover:shadow-sm transition-shadow">
                <div class="flex items-start justify-between gap-4">
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2 mb-1">
                            @if($fullyVoted)
                            <span class="inline-flex items-center gap-1 text-xs font-semibold text-emerald-700 bg-emerald-100 px-2 py-0.5 rounded-full">
                                <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                                </svg>
                                Voted
                            </span>
                            @else
                            <span class="inline-flex items-center gap-1 text-xs font-semibold text-emerald-600 bg-emerald-50 border border-emerald-200 px-2 py-0.5 rounded-full">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                                Open
                            </span>
                            @if($votedCount > 0)
                            <span class="text-xs text-amber-600 font-medium">{{ $votedCount }}/{{ $totalPositions }} positions voted</span>
                            @endif
                            @endif
                        </div>
                        <h2 class="text-base font-bold text-gray-900 dark:text-white">{{ $vote->name }}</h2>
                        @if($vote->description)
                        <p class="text-sm text-gray-500 dark:text-slate-400 mt-1 line-clamp-2">{{ $vote->description }}</p>
                        @endif
                        <p class="text-xs text-gray-400 dark:text-slate-500 mt-2">
                            Closes {{ $vote->scheduled_end_at->format('d M Y, H:i') }}
                        </p>
                    </div>
                    @if(!$fullyVoted)
                    <a href="{{ route('student.voting.show', $vote) }}"
                       class="flex-shrink-0 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold px-4 py-2.5 rounded-xl transition-colors">
                        Vote Now →
                    </a>
                    @else
                    <a href="{{ route('student.voting.voted', $vote) }}"
                       class="flex-shrink-0 text-emerald-600 text-sm font-medium hover:underline">
                        View receipt
                    </a>
                    @endif
                </div>
                @if($vote->positions->isNotEmpty())
                <div class="mt-3 flex flex-wrap gap-1.5">
                    @foreach($vote->positions as $pos)
                    <span class="text-xs px-2 py-0.5 rounded-full bg-gray-100 dark:bg-slate-700/50 text-gray-600 dark:text-slate-400 font-medium">
                        {{ $pos->name }}
                    </span>
                    @endforeach
                </div>
                @endif
            </div>
            @endforeach
        </div>
    </div>
    @endif

    {{-- ── Upcoming elections ── --}}
    @if($upcoming->isNotEmpty())
    <div>
        <div class="flex items-center gap-2 mb-3">
            <span class="w-2.5 h-2.5 rounded-full bg-amber-400"></span>
            <h2 class="text-sm font-semibold text-gray-600 dark:text-slate-400 uppercase tracking-wide">Upcoming</h2>
        </div>
        <div class="space-y-3">
            @foreach($upcoming as $vote)
            <div class="bg-white dark:bg-slate-800/60 rounded-2xl border border-dashed border-gray-200 dark:border-slate-700/60 p-5 opacity-75">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <span class="inline-flex items-center text-xs text-amber-600 bg-amber-50 border border-amber-200 font-semibold px-2 py-0.5 rounded-full mb-1">
                            Upcoming
                        </span>
                        <h2 class="text-base font-bold text-gray-900 dark:text-white">{{ $vote->name }}</h2>
                        @if($vote->description)
                        <p class="text-sm text-gray-400 dark:text-slate-500 mt-0.5 line-clamp-1">{{ $vote->description }}</p>
                        @endif
                        <p class="text-xs text-gray-400 dark:text-slate-500 mt-1.5">
                            Opens {{ $vote->scheduled_start_at->format('d M Y, H:i') }}
                            → Closes {{ $vote->scheduled_end_at->format('d M Y, H:i') }}
                        </p>
                    </div>
                    <span class="flex-shrink-0 text-xs text-gray-400 dark:text-slate-500 bg-gray-100 dark:bg-slate-700/50 px-3 py-1.5 rounded-lg">
                        {{ $vote->scheduled_start_at->diffForHumans() }}
                    </span>
                </div>
            </div>
            @endforeach
        </div>
    </div>
    @endif

    {{-- ── Published results ── --}}
    @if($published->isNotEmpty())
    <div>
        <div class="flex items-center gap-2 mb-3">
            <span class="w-2.5 h-2.5 rounded-full bg-blue-400"></span>
            <h2 class="text-sm font-semibold text-gray-600 dark:text-slate-400 uppercase tracking-wide">Results Available</h2>
        </div>
        <div class="space-y-3">
            @foreach($published as $vote)
            <div class="bg-white dark:bg-slate-800/60 rounded-2xl border border-gray-200 dark:border-slate-700/60 p-5">
                <div class="flex items-center justify-between gap-4">
                    <div>
                        <span class="text-xs text-blue-600 font-semibold bg-blue-50 px-2 py-0.5 rounded-full">Results Published</span>
                        <h2 class="text-base font-bold text-gray-900 dark:text-white mt-1">{{ $vote->name }}</h2>
                        <p class="text-xs text-gray-400 dark:text-slate-500 mt-0.5">Published {{ $vote->published_at->format('d M Y') }}</p>
                    </div>
                    <a href="{{ route('student.voting.results', $vote) }}"
                       class="flex-shrink-0 text-sm text-blue-600 font-medium hover:underline">
                        View Results →
                    </a>
                </div>
            </div>
            @endforeach
        </div>
    </div>
    @endif

    {{-- Empty state --}}
    @if($open->isEmpty() && $upcoming->isEmpty() && $published->isEmpty())
    <div class="bg-white dark:bg-slate-800/60 rounded-2xl border border-gray-200 dark:border-slate-700/60 p-14 text-center">
        <svg class="w-12 h-12 mx-auto mb-3 text-gray-300" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                  d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z"/>
        </svg>
        <p class="text-sm text-gray-400 dark:text-slate-500">No elections available at this time.</p>
    </div>
    @endif

    @endif {{-- notAdmitted --}}

</div>
@endsection
