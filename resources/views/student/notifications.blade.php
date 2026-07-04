@extends('student.layout')
@section('page_title', 'Notifications')

@section('content')
@php
    $readIds = \DB::table('student_notification_reads')
        ->where('student_id', $student->id)
        ->pluck('announcement_id')
        ->toArray();
@endphp

<div class="max-w-2xl mx-auto space-y-4">

    <div class="flex items-center justify-between">
        <div>
            <h2 class="text-lg font-bold text-gray-900 dark:text-white">Notifications</h2>
            <p class="text-xs text-gray-400 dark:text-slate-500 mt-0.5">School announcements and updates</p>
        </div>
        @if(count($readIds) < $announcements->count())
        <form method="POST" action="{{ route('student.notifications.mark-read') }}">
            @csrf
            <button type="submit"
                    class="text-xs font-semibold text-emerald-600 hover:text-emerald-700 border border-emerald-200 hover:border-emerald-400 px-3 py-1.5 rounded-lg transition-colors">
                ✓ Mark all as read
            </button>
        </form>
        @endif
    </div>

    @if(session('success'))
    <div class="bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-500/30 text-green-700 dark:text-green-300 px-4 py-3 rounded-xl text-sm flex items-center gap-2">
        <svg class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        {{ session('success') }}
    </div>
    @endif

    @forelse($announcements as $ann)
    @php $isRead = in_array($ann->id, $readIds); @endphp
    <div class="bg-white dark:bg-slate-800/60 border rounded-2xl overflow-hidden transition-colors
                {{ $isRead ? 'border-gray-100 dark:border-slate-700/60' : 'border-emerald-200 dark:border-emerald-500/30 shadow-sm shadow-emerald-50' }}">
        <div class="flex items-start gap-3 p-4">
            {{-- Unread dot --}}
            <div class="flex-shrink-0 mt-1">
                @if(!$isRead)
                    <div class="w-2.5 h-2.5 rounded-full bg-emerald-500 mt-0.5"></div>
                @else
                    <div class="w-2.5 h-2.5 rounded-full bg-gray-200 dark:bg-slate-600 mt-0.5"></div>
                @endif
            </div>

            <div class="flex-1 min-w-0">
                <div class="flex items-start justify-between gap-2">
                    <p class="text-sm font-semibold {{ $isRead ? 'text-gray-600 dark:text-slate-400' : 'text-gray-900 dark:text-white' }}">
                        {{ $ann->title }}
                    </p>
                    <span class="text-[10px] text-gray-400 dark:text-slate-500 whitespace-nowrap flex-shrink-0 mt-0.5">
                        {{ $ann->published_at?->diffForHumans() }}
                    </span>
                </div>
                <p class="text-sm text-gray-500 dark:text-slate-400 mt-1 leading-relaxed">{{ $ann->content }}</p>
                <div class="flex items-center justify-between mt-3">
                    <span class="text-[10px] font-medium px-2 py-0.5 rounded-full
                        {{ $ann->audience === 'all' ? 'bg-blue-50 dark:bg-blue-900/20 text-blue-600' : 'bg-emerald-50 text-emerald-600' }}">
                        {{ ucfirst($ann->audience) }}
                    </span>
                    @if(!$isRead)
                    <form method="POST" action="{{ route('student.notifications.mark-one', $ann->id) }}">
                        @csrf
                        <button type="submit" class="text-[11px] text-gray-400 dark:text-slate-500 hover:text-emerald-600 transition-colors font-medium">
                            Mark as read
                        </button>
                    </form>
                    @else
                    <span class="text-[11px] text-gray-300">Read</span>
                    @endif
                </div>
            </div>
        </div>
    </div>
    @empty
    <div class="bg-white dark:bg-slate-800/60 border border-gray-100 dark:border-slate-700/60 rounded-2xl px-6 py-16 text-center">
        <svg class="w-10 h-10 text-gray-200 mx-auto mb-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
        </svg>
        <p class="text-sm font-semibold text-gray-400 dark:text-slate-500">No notifications yet</p>
        <p class="text-xs text-gray-300 mt-1">School announcements will appear here</p>
    </div>
    @endforelse

</div>
@endsection
