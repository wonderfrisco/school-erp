@extends('parent.layout')
@section('page_title', 'Vote Confirmed')

@section('content')
<div class="max-w-lg mx-auto space-y-6">

    {{-- Confirmation hero --}}
    <div class="bg-emerald-50 dark:bg-emerald-900/20 border border-emerald-200 rounded-2xl p-8 text-center shadow-sm">
        <div class="w-16 h-16 rounded-full bg-emerald-100 flex items-center justify-center mx-auto mb-4">
            <svg class="w-8 h-8 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
            </svg>
        </div>
        <h1 class="text-xl font-bold text-emerald-800 mb-1">Your vote has been recorded!</h1>
        <p class="text-sm text-emerald-600">{{ $vote->name }}</p>
        <p class="text-xs text-emerald-500 mt-2">Voted on {{ now()->format('d M Y \a\t H:i') }}</p>
    </div>

    {{-- Voting receipt --}}
    <div class="bg-white dark:bg-slate-800/60 rounded-2xl border border-gray-200 dark:border-slate-700/60 divide-y divide-gray-100 dark:divide-slate-700/50 shadow-sm">
        <div class="px-5 py-4">
            <h2 class="text-sm font-bold text-gray-700 dark:text-slate-300 uppercase tracking-wide">Voting Receipt</h2>
        </div>

        @foreach($positions as $position)
        @php $result = $myResults->get($position->id); @endphp
        <div class="px-5 py-4 flex items-center gap-4">
            <div class="flex-1 min-w-0">
                <p class="text-xs text-gray-400 dark:text-slate-500 font-medium">{{ $position->name }}</p>
                @if($result)
                <p class="text-sm font-semibold text-gray-900 dark:text-white mt-0.5">
                    @if($vote->is_anonymous)
                    <span class="text-gray-400 dark:text-slate-500 italic">Anonymous — vote recorded</span>
                    @else
                    {{ $result->candidate?->student?->full_name ?? 'Unknown' }}
                    @endif
                </p>
                @else
                <p class="text-sm text-gray-400 dark:text-slate-500 italic mt-0.5">Not voted</p>
                @endif
            </div>
            @if($result)
            <div class="w-7 h-7 rounded-full bg-emerald-100 flex items-center justify-center flex-shrink-0">
                <svg class="w-4 h-4 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                </svg>
            </div>
            @else
            <div class="w-7 h-7 rounded-full bg-gray-100 dark:bg-slate-700/50 flex items-center justify-center flex-shrink-0">
                <svg class="w-4 h-4 text-gray-400 dark:text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 12H4"/>
                </svg>
            </div>
            @endif
        </div>
        @endforeach

        <div class="px-5 py-3 bg-gray-50 dark:bg-slate-800/30 rounded-b-2xl">
            <p class="text-xs text-gray-400 dark:text-slate-500 text-center">
                Votes are final and cannot be changed.
                @if($vote->is_anonymous) This election is anonymous — individual votes are not publicly linked. @endif
            </p>
        </div>
    </div>

    {{-- Back button --}}
    <div class="text-center">
        <a href="{{ route('parent.voting.index') }}"
           class="inline-flex items-center gap-2 text-sm text-gray-500 dark:text-slate-400 hover:text-gray-700 dark:text-slate-300 font-medium transition-colors">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
            </svg>
            Back to Elections
        </a>
    </div>
</div>
@endsection
