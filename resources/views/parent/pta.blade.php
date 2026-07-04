@extends('parent.layout')
@section('page_title', 'PTA')

@section('content')
<div class="space-y-5">
    <h1 class="text-xl font-bold text-gray-900 dark:text-white">Parent-Teacher Association</h1>

    {{-- Membership status --}}
    <div class="bg-white dark:bg-slate-800/60 rounded-2xl border border-gray-200 dark:border-slate-700/60 p-5">
        @if($member)
        <div class="flex items-center gap-4">
            <div class="w-12 h-12 rounded-xl flex items-center justify-center text-white font-bold text-lg" style="background:var(--primary, #059669)">
                {{ strtoupper(substr(auth()->guard('parent_portal')->user()->name ?? '?', 0, 2)) }}
            </div>
            <div class="flex-1">
                <p class="text-sm font-bold text-gray-900 dark:text-white">{{ auth()->guard('parent_portal')->user()->name }}</p>
                <div class="flex items-center gap-2 mt-0.5">
                    <span class="text-[9px] font-bold px-2 py-0.5 rounded-full" style="background:color-mix(in srgb, var(--primary, #059669) 10%, white);color:var(--primary, #059669)">{{ \App\Models\PtaMember::ROLES[$member->role] ?? $member->role }}</span>
                    <span class="text-[9px] font-bold px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-600">{{ ucfirst($member->status) }}</span>
                    @if($member->joined_at)<span class="text-[9px] text-gray-400">Since {{ $member->joined_at->format('M Y') }}</span>@endif
                </div>
            </div>
        </div>
        @else
        <div class="text-center py-4">
            <p class="text-sm text-gray-500">You are not registered as a PTA member.</p>
            <p class="text-xs text-gray-400 mt-1">Contact the school administration to join.</p>
        </div>
        @endif
    </div>

    @if($member)
    {{-- Dues --}}
    <div class="bg-white dark:bg-slate-800/60 rounded-2xl border border-gray-200 dark:border-slate-700/60 p-5">
        <h3 class="text-sm font-bold text-gray-900 dark:text-white mb-3">My Dues</h3>
        @if($duesBalance->isNotEmpty())
        <div class="space-y-2 mb-3">
            @foreach($duesBalance as $d)
            <div class="flex items-center justify-between px-3 py-2 rounded-lg bg-amber-50 dark:bg-amber-900/10 border border-amber-200 dark:border-amber-800">
                <div>
                    <p class="text-xs font-semibold text-amber-700">{{ $d->term?->name ?? 'Current Term' }}</p>
                    <p class="text-[9px] text-amber-500">{{ school_money($d->paid_amount) }} paid of {{ school_money($d->amount) }}</p>
                </div>
                <span class="text-sm font-black text-amber-600">{{ school_money($d->amount - $d->paid_amount) }}</span>
            </div>
            @endforeach
        </div>
        @endif
        <p class="text-[10px] text-gray-400">Total paid: <strong class="text-emerald-600">{{ school_money($duesPaid) }}</strong></p>
    </div>
    @endif

    {{-- Next Meeting + RSVP --}}
    @if($nextMeeting)
    <div class="bg-white dark:bg-slate-800/60 rounded-2xl border border-gray-200 dark:border-slate-700/60 p-5">
        <h3 class="text-sm font-bold text-gray-900 dark:text-white mb-3">Next Meeting</h3>
        <div class="flex items-center gap-4 mb-4">
            <div class="w-14 h-14 rounded-xl flex flex-col items-center justify-center text-white font-bold" style="background:var(--primary, #059669)">
                <span class="text-lg font-black leading-none">{{ $nextMeeting->meeting_date->format('d') }}</span>
                <span class="text-[8px] font-semibold uppercase">{{ $nextMeeting->meeting_date->format('M') }}</span>
            </div>
            <div>
                <p class="text-sm font-semibold text-gray-900 dark:text-white">{{ $nextMeeting->title }}</p>
                <p class="text-xs text-gray-400">{{ $nextMeeting->meeting_date->format('l, d F Y') }} &middot; {{ $nextMeeting->timeRange() }}</p>
                @if($nextMeeting->venue)<p class="text-xs text-gray-400">{{ $nextMeeting->venue }}</p>@endif
            </div>
        </div>

        @if($member)
        <div class="flex items-center gap-2">
            <span class="text-xs text-gray-500 mr-2">RSVP:</span>
            <form method="POST" action="{{ route('parent.pta.rsvp') }}" class="flex items-center gap-1.5">
                @csrf
                <input type="hidden" name="meeting_id" value="{{ $nextMeeting->id }}">
                <button type="submit" name="response" value="yes" class="text-xs font-semibold px-4 py-2 rounded-lg transition-colors {{ ($rsvp?->rsvp_status ?? '') === 'yes' ? 'text-white' : 'bg-gray-100 text-gray-600 hover:bg-emerald-100' }}" @if(($rsvp?->rsvp_status ?? '') === 'yes') style="background:var(--primary, #059669)" @endif>Attending</button>
                <button type="submit" name="response" value="no" class="text-xs font-semibold px-4 py-2 rounded-lg transition-colors {{ ($rsvp?->rsvp_status ?? '') === 'no' ? 'bg-red-500 text-white' : 'bg-gray-100 text-gray-600 hover:bg-red-100' }}">Not Attending</button>
                <button type="submit" name="response" value="maybe" class="text-xs font-semibold px-4 py-2 rounded-lg transition-colors {{ ($rsvp?->rsvp_status ?? '') === 'maybe' ? 'bg-amber-500 text-white' : 'bg-gray-100 text-gray-600 hover:bg-amber-100' }}">Maybe</button>
            </form>
        </div>
        @endif
    </div>
    @endif

    {{-- Recent Minutes --}}
    @if($recentMeetings->isNotEmpty())
    <div class="bg-white dark:bg-slate-800/60 rounded-2xl border border-gray-200 dark:border-slate-700/60 p-0 overflow-hidden">
        <div class="px-5 py-3 border-b border-gray-100 dark:border-slate-700/60">
            <h3 class="text-sm font-bold text-gray-900 dark:text-white">Recent Meeting Minutes</h3>
        </div>
        @foreach($recentMeetings as $m)
        <div class="px-5 py-3 flex items-center gap-3 border-b border-gray-50 dark:border-slate-700/40">
            <div class="w-9 h-9 rounded-lg flex flex-col items-center justify-center bg-gray-100 dark:bg-slate-700 text-[9px] font-bold text-gray-500">
                {{ $m->meeting_date->format('d') }}<span class="text-[7px]">{{ $m->meeting_date->format('M') }}</span>
            </div>
            <div class="flex-1">
                <p class="text-xs font-medium text-gray-700 dark:text-gray-300">{{ $m->title }}</p>
                <p class="text-[9px] text-gray-400">{{ $m->meeting_date->format('d M Y') }} &middot; {{ $m->resolutions()->count() }} resolutions</p>
            </div>
        </div>
        @endforeach
    </div>
    @endif

    {{-- Financial Summary --}}
    <div class="bg-white dark:bg-slate-800/60 rounded-2xl border border-gray-200 dark:border-slate-700/60 p-5">
        <h3 class="text-sm font-bold text-gray-900 dark:text-white mb-3">PTA Financial Summary</h3>
        <div class="grid grid-cols-3 gap-3">
            <div class="text-center">
                <p class="text-lg font-black text-emerald-600">{{ school_money($totalIncome) }}</p>
                <p class="text-[9px] text-gray-400">Total Income</p>
            </div>
            <div class="text-center">
                <p class="text-lg font-black text-red-500">{{ school_money($totalExpense) }}</p>
                <p class="text-[9px] text-gray-400">Expenses</p>
            </div>
            <div class="text-center">
                <p class="text-lg font-black {{ ($totalIncome - $totalExpense) >= 0 ? 'text-blue-600' : 'text-red-500' }}">{{ school_money($totalIncome - $totalExpense) }}</p>
                <p class="text-[9px] text-gray-400">Balance</p>
            </div>
        </div>
    </div>

    {{-- Active Projects --}}
    @if($projects->isNotEmpty())
    <div class="bg-white dark:bg-slate-800/60 rounded-2xl border border-gray-200 dark:border-slate-700/60 p-0 overflow-hidden">
        <div class="px-5 py-3 border-b border-gray-100 dark:border-slate-700/60">
            <h3 class="text-sm font-bold text-gray-900 dark:text-white">Active Projects</h3>
        </div>
        @foreach($projects as $p)
        <div class="px-5 py-3 border-b border-gray-50 dark:border-slate-700/40">
            <div class="flex items-center justify-between mb-2">
                <p class="text-xs font-semibold text-gray-700 dark:text-gray-300">{{ $p->name }}</p>
                <span class="text-[9px] font-bold px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-600">{{ $p->progress_percent }}%</span>
            </div>
            <div class="h-1.5 bg-gray-100 dark:bg-slate-700 rounded-full overflow-hidden">
                <div class="h-full rounded-full" style="width:{{ $p->progress_percent }}%;background:var(--primary, #059669)"></div>
            </div>
            <p class="text-[9px] text-gray-400 mt-1">Budget: {{ school_money($p->budget) }} &middot; Spent: {{ school_money($p->spent) }}</p>
        </div>
        @endforeach
    </div>
    @endif
</div>
@endsection
