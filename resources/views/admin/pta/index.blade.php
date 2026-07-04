@extends('layouts.app')
@section('page_title', 'PTA')
@section('breadcrumb')<span>PTA</span>@endsection

@section('content')
<div class="space-y-5" x-data="{ confirmModal: false, confirmAction: '', confirmTitle: '', confirmMsg: '', confirmBtnText: 'Confirm', confirmBtnClass: '', confirmIcon: 'action', confirmFormMethod: 'POST', showConfirm(a,t,m,btn,cls,icon,method) { this.confirmAction=a; this.confirmTitle=t; this.confirmMsg=m; this.confirmBtnText=btn||'Confirm'; this.confirmBtnClass=cls||'text-violet-600 hover:bg-violet-50'; this.confirmIcon=icon||'action'; this.confirmFormMethod=method||'POST'; this.confirmModal=true; } }">

<div class="flex flex-wrap items-center justify-between gap-4">
    <div class="flex items-center gap-4">
        <div class="w-12 h-12 rounded-2xl flex items-center justify-center flex-shrink-0" style="background:linear-gradient(135deg, var(--primary), color-mix(in srgb, var(--primary) 80%, black))">
            <svg class="w-6 h-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
        </div>
        <div>
            <h1 class="text-xl font-extrabold text-gray-900 dark:text-white">Parent-Teacher Association</h1>
            <p class="text-xs text-gray-400 mt-0.5">Members, meetings, finances, and projects</p>
        </div>
    </div>
    <a href="{{ route('admin.pta.annual-report') }}" target="_blank" class="inline-flex items-center gap-1.5 text-[10px] font-semibold px-3 py-2 rounded-xl border shadow-sm" style="background:#fff7ed;border-color:#fed7aa;color:#ea580c">
        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
        Annual Report
    </a>
</div>

{{-- KPIs --}}
<div class="grid grid-cols-2 lg:grid-cols-5 gap-3">
    <div class="card p-4 relative overflow-hidden"><div class="absolute top-0 left-0 w-full h-0.5" style="background:var(--primary)"></div>
        <p class="text-2xl font-black text-gray-900 dark:text-white">{{ $totalMembers }}</p><p class="text-[10px] text-gray-400 mt-1">Active Members</p></div>
    <div class="card p-4 relative overflow-hidden"><div class="absolute top-0 left-0 w-full h-0.5 bg-emerald-500"></div>
        <p class="text-2xl font-black text-emerald-600">{{ school_money($duesIncome) }}</p><p class="text-[10px] text-gray-400 mt-1">Dues Collected</p></div>
    <div class="card p-4 relative overflow-hidden"><div class="absolute top-0 left-0 w-full h-0.5 bg-red-500"></div>
        <p class="text-2xl font-black text-red-500">{{ school_money($expenses) }}</p><p class="text-[10px] text-gray-400 mt-1">Expenses</p></div>
    <div class="card p-4 relative overflow-hidden"><div class="absolute top-0 left-0 w-full h-0.5 bg-blue-500"></div>
        <p class="text-2xl font-black {{ $balance >= 0 ? 'text-blue-600' : 'text-red-500' }}">{{ school_money($balance) }}</p><p class="text-[10px] text-gray-400 mt-1">Balance</p></div>
    <div class="card p-4 relative overflow-hidden"><div class="absolute top-0 left-0 w-full h-0.5 bg-violet-500"></div>
        <p class="text-2xl font-black text-violet-600">{{ $activeProjects }}</p><p class="text-[10px] text-gray-400 mt-1">Active Projects</p></div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
    {{-- Dues collection --}}
    <div class="card p-5">
        <div class="flex items-center justify-between mb-3">
            <h3 class="text-sm font-bold text-gray-900 dark:text-white">Dues Collection</h3>
            <span class="text-xs font-bold {{ $duesPct >= 80 ? 'text-emerald-600' : 'text-amber-500' }}">{{ $duesPct }}%</span>
        </div>
        <div class="h-3 bg-gray-100 dark:bg-gray-700 rounded-full overflow-hidden mb-2">
            <div class="h-full rounded-full {{ $duesPct >= 80 ? 'bg-emerald-500' : ($duesPct >= 50 ? 'bg-amber-400' : 'bg-red-400') }}" style="width:{{ $duesPct }}%"></div>
        </div>
        <p class="text-[10px] text-gray-400">{{ school_money($duesIncome) }} of {{ school_money($duesTarget) }} collected</p>
    </div>

    {{-- Executives --}}
    <div class="card p-0 overflow-hidden">
        <div class="px-5 py-3 bg-gray-50 dark:bg-gray-700/30 border-b border-gray-100 dark:border-gray-700">
            <h3 class="text-xs font-bold text-gray-500 uppercase tracking-wider">Executive Committee</h3>
        </div>
        @forelse($executives as $e)
        <div class="px-5 py-2.5 flex items-center gap-3 border-b border-gray-50 dark:border-gray-700/50">
            <span class="w-7 h-7 rounded-lg flex items-center justify-center text-[9px] font-bold" style="background:var(--primary-soft);color:var(--primary)">{{ strtoupper(substr($e->user?->name ?? '?', 0, 2)) }}</span>
            <div class="flex-1"><p class="text-xs font-medium text-gray-700 dark:text-gray-300">{{ $e->user?->name }}</p></div>
            <span class="text-[9px] font-bold px-2 py-0.5 rounded-full" style="background:var(--primary-soft);color:var(--primary)">{{ \App\Models\PtaMember::ROLES[$e->role] ?? $e->role }}</span>
        </div>
        @empty
        <div class="py-6 text-center text-xs text-gray-400">No executives configured</div>
        @endforelse
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
    {{-- Next meeting --}}
    <div class="card p-5">
        <h3 class="text-sm font-bold text-gray-900 dark:text-white mb-3">Next Meeting</h3>
        @if($nextMeeting)
        <div class="flex items-center gap-3">
            <div class="w-12 h-12 rounded-xl flex flex-col items-center justify-center" style="background:var(--primary);color:white">
                <span class="text-sm font-black leading-none">{{ $nextMeeting->meeting_date->format('d') }}</span>
                <span class="text-[8px] font-semibold uppercase">{{ $nextMeeting->meeting_date->format('M') }}</span>
            </div>
            <div>
                <p class="text-sm font-semibold text-gray-900 dark:text-white">{{ $nextMeeting->title }}</p>
                <p class="text-[10px] text-gray-400">{{ $nextMeeting->meeting_date->format('l') }} &middot; {{ $nextMeeting->timeRange() }} &middot; {{ $nextMeeting->venue ?? 'TBA' }}</p>
            </div>
        </div>
        @else
        <p class="text-xs text-gray-400">No upcoming meetings scheduled</p>
        @endif
    </div>

    {{-- Quick actions --}}
    <div class="card p-5">
        <h3 class="text-sm font-bold text-gray-900 dark:text-white mb-3">Quick Actions</h3>
        <div class="grid grid-cols-2 gap-2">
            <a href="{{ route('admin.pta.members') }}" class="text-xs font-semibold px-3 py-2.5 rounded-xl bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300 hover:bg-gray-200 transition-colors text-center">Manage Members</a>
            <a href="{{ route('admin.pta.meetings') }}" class="text-xs font-semibold px-3 py-2.5 rounded-xl bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300 hover:bg-gray-200 transition-colors text-center">Meetings</a>
            <a href="{{ route('admin.pta.finance') }}" class="text-xs font-semibold px-3 py-2.5 rounded-xl bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300 hover:bg-gray-200 transition-colors text-center">Finance</a>
            <a href="{{ route('admin.pta.projects') }}" class="text-xs font-semibold px-3 py-2.5 rounded-xl bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300 hover:bg-gray-200 transition-colors text-center">Projects</a>
            <a href="{{ route('admin.pta.donations') }}" class="text-xs font-semibold px-3 py-2.5 rounded-xl bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300 hover:bg-gray-200 transition-colors text-center">Donations</a>
            <a href="{{ route('admin.pta.bulk-dues') }}" class="text-xs font-semibold px-3 py-2.5 rounded-xl bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300 hover:bg-gray-200 transition-colors text-center">Bulk Dues</a>
        </div>
        <div class="mt-3 pt-3 border-t border-gray-100 dark:border-gray-700">
            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider mb-2">Executive Election</p>
                <button type="button" @click="showConfirm('{{ route('admin.pta.create-election') }}', 'Start Executive Election', 'Create a new PTA executive election with 6 positions:<br><strong>Chairman, Vice Chairman, Secretary, Treasurer, Financial Secretary, Organizer</strong>.<br><br>You can add candidates and open voting from the Elections page.', 'Create Election', 'text-violet-600 hover:bg-violet-50', 'action', 'POST')"
                    class="text-xs font-semibold px-3 py-2 rounded-xl bg-violet-50 text-violet-600 border border-violet-200 hover:bg-violet-100 transition-colors">
                    <svg class="w-3 h-3 inline mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z"/></svg>
                    Start Executive Election
                </button>
        </div>
    </div>
</div>

@include('admin.pta._confirm-modal')
</div>
@endsection
