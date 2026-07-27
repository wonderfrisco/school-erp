@extends('student.layout')
@section('page_title', 'Tutoring Request')

@section('content')
<div class="max-w-2xl mx-auto space-y-6">

    <div class="flex items-center gap-3">
        <a href="{{ route('student.tutoring') }}" class="text-gray-400 dark:text-slate-500 hover:text-gray-600 dark:hover:text-slate-300">
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
        </a>
        <h1 class="text-xl font-bold text-gray-900 dark:text-white truncate">{{ $request->title }}</h1>
    </div>

    @if(session('success'))
    <div class="rounded-xl bg-emerald-50 dark:bg-emerald-900/20 border border-emerald-200 dark:border-emerald-500/30 px-4 py-3 text-sm text-emerald-800 dark:text-emerald-300">
        {{ session('success') }}
    </div>
    @endif

    {{-- Request detail --}}
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-200 dark:border-slate-700/60 p-5 space-y-4">
        <div class="flex items-start justify-between gap-3">
            <div>
                <span class="text-xs font-semibold text-emerald-600 dark:text-emerald-400">{{ $request->subject->name }}</span>
                <h2 class="text-base font-bold text-gray-900 dark:text-white mt-0.5">{{ $request->title }}</h2>
            </div>
            <span class="text-[11px] font-semibold px-2.5 py-1 rounded-full flex-shrink-0 {{ $request->statusBadge() }}">
                {{ ucfirst($request->status) }}
            </span>
        </div>

        <p class="text-sm text-gray-600 dark:text-slate-300 whitespace-pre-wrap">{{ $request->description }}</p>

        @if($request->preferred_time)
        <div class="flex items-center gap-2 text-xs text-gray-500 dark:text-slate-400">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            Preferred: {{ $request->preferred_time }}
        </div>
        @endif

        <div class="flex items-center justify-between text-xs text-gray-400 dark:text-slate-500 pt-2 border-t border-gray-50 dark:border-slate-700/50">
            <span>Posted by {{ $request->student->full_name }} · {{ $request->created_at->format('d M Y') }}</span>
            @if($request->matchedTutor)
            <span class="text-blue-600 dark:text-blue-400 font-medium">
                Matched with {{ $request->matchedTutor->full_name }}
            </span>
            @endif
        </div>

        {{-- Owner actions --}}
        @if($student->id === $request->student_id && $request->isOpen())
        <form method="POST" action="{{ route('student.tutoring.close', $request) }}" class="pt-1">
            @csrf @method('PATCH')
            <button type="submit" onclick="return confirm('Close this request?')"
                    class="text-xs text-gray-400 hover:text-red-500 dark:hover:text-red-400 font-medium transition-colors">
                Close Request
            </button>
        </form>
        @endif
    </div>

    {{-- Responses list (visible to request owner) --}}
    @if($student->id === $request->student_id && $request->responses->count())
    <div class="space-y-3">
        <h2 class="text-sm font-bold text-gray-700 dark:text-slate-300 uppercase tracking-wider">
            Responses ({{ $request->responses->count() }})
        </h2>
        @foreach($request->responses as $resp)
        <div class="bg-white dark:bg-slate-900 rounded-2xl border {{ $resp->isAccepted() ? 'border-emerald-300 dark:border-emerald-500/50' : 'border-gray-200 dark:border-slate-700/60' }} p-4 space-y-3">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-sm font-semibold text-gray-900 dark:text-white">
                        {{ $resp->tutor->full_name }}
                    </p>
                    @if($resp->available_times)
                    <p class="text-xs text-gray-400 dark:text-slate-500">Available: {{ $resp->available_times }}</p>
                    @endif
                </div>
                @if($resp->isAccepted())
                <span class="text-[10px] font-semibold px-2 py-0.5 rounded-full bg-emerald-100 dark:bg-emerald-900/30 text-emerald-700 dark:text-emerald-400">
                    Accepted
                </span>
                @elseif($request->isOpen())
                <form method="POST" action="{{ route('student.tutoring.accept', [$request, $resp]) }}">
                    @csrf @method('PATCH')
                    <button type="submit"
                            class="text-xs font-semibold px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg transition-colors">
                        Accept
                    </button>
                </form>
                @endif
            </div>
            <p class="text-sm text-gray-600 dark:text-slate-300">{{ $resp->message }}</p>
        </div>
        @endforeach
    </div>
    @endif

    {{-- Respond form (for non-owners) --}}
    @if($student->id !== $request->student_id && $request->isOpen())
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-200 dark:border-slate-700/60 p-5">
        <h2 class="text-sm font-bold text-gray-900 dark:text-white mb-4">
            {{ $myResponse ? 'Update Your Offer' : 'Offer to Help' }}
        </h2>
        <form method="POST" action="{{ route('student.tutoring.respond', $request) }}" class="space-y-4">
            @csrf

            <div>
                <label class="block text-sm font-semibold text-gray-700 dark:text-slate-300 mb-1.5">Your Message <span class="text-red-500">*</span></label>
                <textarea name="message" rows="3" required
                          placeholder="Explain how you can help and any relevant experience..."
                          class="w-full text-sm border border-gray-200 dark:border-slate-600 rounded-xl px-4 py-2.5 bg-white dark:bg-slate-800 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-emerald-500 resize-none">{{ old('message', $myResponse?->message) }}</textarea>
            </div>

            <div>
                <label class="block text-sm font-semibold text-gray-700 dark:text-slate-300 mb-1.5">Your Availability</label>
                <input type="text" name="available_times" value="{{ old('available_times', $myResponse?->available_times) }}"
                       placeholder="e.g. After school Mon/Wed, Saturday mornings"
                       class="w-full text-sm border border-gray-200 dark:border-slate-600 rounded-xl px-4 py-2.5 bg-white dark:bg-slate-800 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-emerald-500">
            </div>

            <button type="submit"
                    class="w-full bg-emerald-600 hover:bg-emerald-700 text-white font-semibold text-sm rounded-xl py-2.5 transition-colors">
                {{ $myResponse ? 'Update Response' : 'Send Offer' }}
            </button>
        </form>
    </div>
    @endif

    {{-- Already responded notice (non-owner, matched) --}}
    @if($student->id !== $request->student_id && !$request->isOpen())
    <div class="bg-gray-50 dark:bg-slate-800/50 rounded-2xl border border-gray-200 dark:border-slate-700/60 p-5 text-sm text-center text-gray-500 dark:text-slate-400">
        This request is {{ $request->status }} and no longer accepting responses.
    </div>
    @endif

</div>
@endsection
