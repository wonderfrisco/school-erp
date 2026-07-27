@extends('student.layout')
@section('page_title', 'Peer Tutoring')

@section('content')
<div class="space-y-6" x-data="{ tab: 'browse' }">

    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-gray-900 dark:text-white">Peer Tutoring</h1>
            <p class="text-sm text-gray-500 dark:text-slate-400 mt-0.5">Ask classmates for help or offer your expertise</p>
        </div>
        <a href="{{ route('student.tutoring.create') }}"
           class="inline-flex items-center gap-1.5 px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold rounded-xl transition-colors">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            Request Help
        </a>
    </div>

    @if(session('success'))
    <div class="rounded-xl bg-emerald-50 dark:bg-emerald-900/20 border border-emerald-200 dark:border-emerald-500/30 px-4 py-3 text-sm text-emerald-800 dark:text-emerald-300">
        {{ session('success') }}
    </div>
    @endif

    {{-- Tabs --}}
    <div class="flex border-b border-gray-200 dark:border-slate-700/60 gap-1">
        <button @click="tab='browse'"
                :class="tab==='browse' ? 'border-b-2 border-emerald-500 text-emerald-600 dark:text-emerald-400' : 'text-gray-500 dark:text-slate-400 hover:text-gray-700 dark:hover:text-slate-300'"
                class="px-4 py-2 text-sm font-medium -mb-px transition-colors">
            Browse Requests
            <span class="ml-1 text-xs bg-gray-100 dark:bg-slate-800 text-gray-500 dark:text-slate-400 px-1.5 py-0.5 rounded-full">
                {{ $openRequests->total() }}
            </span>
        </button>
        <button @click="tab='mine'"
                :class="tab==='mine' ? 'border-b-2 border-emerald-500 text-emerald-600 dark:text-emerald-400' : 'text-gray-500 dark:text-slate-400 hover:text-gray-700 dark:hover:text-slate-300'"
                class="px-4 py-2 text-sm font-medium -mb-px transition-colors">
            My Requests
            <span class="ml-1 text-xs bg-gray-100 dark:bg-slate-800 text-gray-500 dark:text-slate-400 px-1.5 py-0.5 rounded-full">
                {{ $myRequests->count() }}
            </span>
        </button>
    </div>

    {{-- Browse tab --}}
    <div x-show="tab==='browse'">
        {{-- Subject filter --}}
        <form method="GET" class="mb-4">
            <input type="hidden" name="tab" value="browse">
            <select name="subject_id" onchange="this.form.submit()"
                    class="text-sm border border-gray-200 dark:border-slate-600 rounded-xl px-3 py-2 bg-white dark:bg-slate-800 text-gray-700 dark:text-slate-300 focus:outline-none focus:ring-2 focus:ring-emerald-500">
                <option value="">All Subjects</option>
                @foreach($subjects as $subject)
                <option value="{{ $subject->id }}" {{ request('subject_id') == $subject->id ? 'selected' : '' }}>
                    {{ $subject->name }}
                </option>
                @endforeach
            </select>
        </form>

        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-4">
            @forelse($openRequests as $req)
            <div class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-200 dark:border-slate-700/60 p-4 space-y-3 flex flex-col">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <span class="text-xs font-semibold text-emerald-600 dark:text-emerald-400">{{ $req->subject->name }}</span>
                        <h3 class="text-sm font-semibold text-gray-900 dark:text-white mt-0.5 leading-tight">{{ $req->title }}</h3>
                    </div>
                    <span class="text-[10px] font-semibold px-2 py-0.5 rounded-full flex-shrink-0 {{ $req->statusBadge() }}">
                        {{ ucfirst($req->status) }}
                    </span>
                </div>

                <p class="text-xs text-gray-500 dark:text-slate-400 line-clamp-3 flex-1">{{ $req->description }}</p>

                @if($req->preferred_time)
                <p class="text-xs text-gray-400 dark:text-slate-500">
                    <span class="font-medium">Preferred time:</span> {{ $req->preferred_time }}
                </p>
                @endif

                <div class="flex items-center justify-between pt-2 border-t border-gray-50 dark:border-slate-700/50">
                    <span class="text-xs text-gray-400 dark:text-slate-500">
                        Posted {{ $req->created_at->diffForHumans() }}
                    </span>
                    <a href="{{ route('student.tutoring.show', $req) }}"
                       class="text-xs font-semibold text-emerald-600 dark:text-emerald-400 hover:underline">
                        View & Respond →
                    </a>
                </div>
            </div>
            @empty
            <div class="col-span-full bg-white dark:bg-slate-900 rounded-2xl border border-gray-200 dark:border-slate-700/60 p-12 text-center">
                <p class="text-gray-400 dark:text-slate-500 text-sm">No open tutoring requests right now.</p>
            </div>
            @endforelse
        </div>

        <div class="mt-4">{{ $openRequests->links() }}</div>
    </div>

    {{-- My Requests tab --}}
    <div x-show="tab==='mine'" x-cloak>
        <div class="space-y-4">
            @forelse($myRequests as $req)
            <div class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-200 dark:border-slate-700/60 p-4">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex-1">
                        <div class="flex items-center gap-2">
                            <span class="text-xs font-semibold text-emerald-600 dark:text-emerald-400">{{ $req->subject->name }}</span>
                            <span class="text-[10px] font-semibold px-2 py-0.5 rounded-full {{ $req->statusBadge() }}">
                                {{ ucfirst($req->status) }}
                            </span>
                        </div>
                        <h3 class="text-sm font-semibold text-gray-900 dark:text-white mt-1">{{ $req->title }}</h3>
                        <p class="text-xs text-gray-400 dark:text-slate-500 mt-0.5">
                            {{ $req->responses->count() }} {{ Str::plural('response', $req->responses->count()) }}
                            · Posted {{ $req->created_at->format('d M Y') }}
                        </p>
                    </div>
                    <a href="{{ route('student.tutoring.show', $req) }}"
                       class="text-xs font-semibold text-emerald-600 dark:text-emerald-400 hover:underline flex-shrink-0">
                        Manage →
                    </a>
                </div>
            </div>
            @empty
            <div class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-200 dark:border-slate-700/60 p-12 text-center">
                <p class="text-gray-400 dark:text-slate-500 text-sm">You haven't posted any tutoring requests yet.</p>
                <a href="{{ route('student.tutoring.create') }}" class="mt-2 inline-block text-xs text-emerald-600 dark:text-emerald-400 font-medium hover:underline">
                    Post your first request →
                </a>
            </div>
            @endforelse
        </div>
    </div>

</div>
@endsection
