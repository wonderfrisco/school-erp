@extends('layouts.app')
@section('page_title', 'PTA Dashboard')
@section('content')
<div class="space-y-5">
@include('admin.dashboard._role-switcher')

<div class="flex items-center justify-between gap-4">
    <div>
        <h1 class="text-xl font-bold text-gray-900 dark:text-white">PTA Dashboard</h1>
        <p class="text-xs text-gray-400 mt-0.5">Parent-Teacher Association overview &middot; {{ now()->format('d F Y') }}</p>
    </div>
    <a href="{{ route('admin.pta.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold px-3 py-2.5 rounded-xl text-white" style="background:var(--primary)">PTA Module</a>
</div>

<div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
    {{-- Active Members --}}
    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm p-4 flex items-start gap-3" style="border-top:3px solid var(--primary)">
        <div class="w-9 h-9 rounded-xl flex items-center justify-center flex-shrink-0 mt-0.5" style="background:color-mix(in srgb, var(--primary) 12%, white)">
            <svg class="w-4.5 h-4.5" style="color:var(--primary)" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
        </div>
        <div>
            <p class="text-2xl font-black text-gray-900 dark:text-white leading-none">{{ $totalMembers }}</p>
            <p class="text-[10px] text-gray-400 mt-1">Active Members</p>
        </div>
    </div>
    {{-- Dues Collected --}}
    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-emerald-100 dark:border-emerald-900/30 shadow-sm p-4 flex items-start gap-3" style="border-top:3px solid #10b981">
        <div class="w-9 h-9 rounded-xl flex items-center justify-center flex-shrink-0 mt-0.5 bg-emerald-50 dark:bg-emerald-900/20">
            <svg class="w-4.5 h-4.5 text-emerald-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        </div>
        <div>
            <p class="text-2xl font-black text-emerald-500 leading-none">{{ school_money($duesIncome) }}</p>
            <p class="text-[10px] text-gray-400 mt-1">Dues Collected &middot; {{ $duesPct }}% of target</p>
        </div>
    </div>
    {{-- Balance --}}
    <div class="bg-white dark:bg-gray-800 rounded-2xl border {{ $balance >= 0 ? 'border-sky-100 dark:border-sky-900/30' : 'border-red-100 dark:border-red-900/30' }} shadow-sm p-4 flex items-start gap-3" style="border-top:3px solid {{ $balance >= 0 ? '#0ea5e9' : '#ef4444' }}">
        <div class="w-9 h-9 rounded-xl flex items-center justify-center flex-shrink-0 mt-0.5 {{ $balance >= 0 ? 'bg-sky-50 dark:bg-sky-900/20' : 'bg-red-50 dark:bg-red-900/20' }}">
            <svg class="w-4.5 h-4.5 {{ $balance >= 0 ? 'text-sky-500' : 'text-red-500' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg>
        </div>
        <div>
            <p class="text-2xl font-black {{ $balance >= 0 ? 'text-sky-500' : 'text-red-500' }} leading-none">{{ school_money($balance) }}</p>
            <p class="text-[10px] text-gray-400 mt-1">Balance (dues − expenses)</p>
        </div>
    </div>
    {{-- Active Projects --}}
    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-violet-100 dark:border-violet-900/30 shadow-sm p-4 flex items-start gap-3" style="border-top:3px solid #7c3aed">
        <div class="w-9 h-9 rounded-xl flex items-center justify-center flex-shrink-0 mt-0.5 bg-violet-50 dark:bg-violet-900/20">
            <svg class="w-4.5 h-4.5 text-violet-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
        </div>
        <div>
            <p class="text-2xl font-black text-violet-600 leading-none">{{ $activeProjects }}</p>
            <p class="text-[10px] text-gray-400 mt-1">Active Projects &middot; {{ $pendingResolutions }} pending resolutions</p>
        </div>
    </div>
</div>

<div class="grid lg:grid-cols-2 gap-4">
    {{-- Upcoming meetings --}}
    <div class="card p-0 overflow-hidden">
        <div class="px-5 py-3 bg-gray-50 dark:bg-gray-700/30 border-b border-gray-100 dark:border-gray-700 flex items-center justify-between">
            <h3 class="text-xs font-bold text-gray-500 uppercase tracking-wider">Upcoming Meetings</h3>
            <a href="{{ route('admin.pta.meetings') }}" class="text-[10px] font-semibold" style="color:var(--primary)">View all</a>
        </div>
        @forelse($upcomingMeetings as $meeting)
        <div class="px-5 py-2.5 flex items-center gap-3 border-b border-gray-50 dark:border-gray-700/50">
            <div class="w-10 h-10 rounded-xl bg-gray-50 dark:bg-gray-700/40 flex flex-col items-center justify-center flex-shrink-0">
                <span class="text-[9px] font-bold text-gray-400 uppercase leading-none">{{ $meeting->meeting_date->format('M') }}</span>
                <span class="text-sm font-black text-gray-800 dark:text-white leading-tight">{{ $meeting->meeting_date->format('d') }}</span>
            </div>
            <div class="flex-1 min-w-0">
                <p class="text-xs font-medium text-gray-700 dark:text-gray-300 truncate">{{ $meeting->title }}</p>
                <p class="text-[9px] text-gray-400">{{ $meeting->meeting_date->format('l') }} &middot; {{ $meeting->venue ?? 'Venue TBA' }}</p>
            </div>
        </div>
        @empty
        <div class="py-8 text-center text-xs text-gray-400">No meetings scheduled</div>
        @endforelse
    </div>

    {{-- Recent donations --}}
    <div class="card p-0 overflow-hidden">
        <div class="px-5 py-3 bg-gray-50 dark:bg-gray-700/30 border-b border-gray-100 dark:border-gray-700 flex items-center justify-between">
            <h3 class="text-xs font-bold text-gray-500 uppercase tracking-wider">Recent Donations</h3>
            <a href="{{ route('admin.pta.donations') }}" class="text-[10px] font-semibold" style="color:var(--primary)">View all</a>
        </div>
        @forelse($recentDonations as $donation)
        <div class="px-5 py-2.5 flex items-center gap-3 border-b border-gray-50 dark:border-gray-700/50">
            <span class="w-7 h-7 rounded-full bg-emerald-50 dark:bg-emerald-900/20 text-emerald-500 flex items-center justify-center text-[9px] font-bold flex-shrink-0">
                {{ strtoupper(substr($donation->donor_name ?? '?', 0, 1)) }}
            </span>
            <div class="flex-1 min-w-0">
                <p class="text-xs font-medium text-gray-700 dark:text-gray-300 truncate">{{ $donation->donor_name }}</p>
                <p class="text-[9px] text-gray-400 truncate">{{ $donation->purpose ?? 'General support' }} &middot; {{ $donation->donation_date?->format('d M Y') }}</p>
            </div>
            <span class="text-xs font-bold text-emerald-500 flex-shrink-0">{{ school_money($donation->amount) }}</span>
        </div>
        @empty
        <div class="py-8 text-center text-xs text-gray-400">No donations recorded</div>
        @endforelse
    </div>
</div>

{{-- Executives --}}
<div class="card p-0 overflow-hidden">
    <div class="px-5 py-3 bg-gray-50 dark:bg-gray-700/30 border-b border-gray-100 dark:border-gray-700 flex items-center justify-between">
        <h3 class="text-xs font-bold text-gray-500 uppercase tracking-wider">Executive Committee</h3>
        <a href="{{ route('admin.pta.members') }}" class="text-[10px] font-semibold" style="color:var(--primary)">All members</a>
    </div>
    <div class="grid sm:grid-cols-2 lg:grid-cols-3">
        @forelse($executives as $exec)
        <div class="px-5 py-3 flex items-center gap-3 border-b border-gray-50 dark:border-gray-700/50">
            <span class="w-8 h-8 rounded-full flex items-center justify-center text-[10px] font-bold text-white flex-shrink-0" style="background:var(--primary)">
                {{ strtoupper(substr($exec->user?->name ?? '?', 0, 1)) }}
            </span>
            <div class="min-w-0">
                <p class="text-xs font-semibold text-gray-800 dark:text-white truncate">{{ $exec->user?->name }}</p>
                <p class="text-[9px] text-gray-400 capitalize">{{ str_replace('_', ' ', $exec->role) }}</p>
            </div>
        </div>
        @empty
        <div class="col-span-full py-8 text-center text-xs text-gray-400">No executives assigned</div>
        @endforelse
    </div>
</div>
</div>
@endsection
