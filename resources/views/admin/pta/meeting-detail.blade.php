@extends('layouts.app')
@section('page_title', $meeting->title)
@section('breadcrumb')<a href="{{ route('admin.pta.index') }}" class="hover:underline" style="color:var(--primary)">PTA</a><span class="mx-2">/</span><a href="{{ route('admin.pta.meetings') }}" class="hover:underline" style="color:var(--primary)">Meetings</a><span class="mx-2">/</span><span>{{ Str::limit($meeting->title, 30) }}</span>@endsection

@section('content')
<div class="space-y-5" x-data="{ showResolution: false, tab: 'attendance', confirmModal: false, confirmAction: '', confirmTitle: '', confirmMsg: '', confirmBtnText: 'Confirm', confirmBtnClass: '', confirmIcon: 'action', confirmFormMethod: 'POST', showConfirm(a,t,m,btn,cls,icon,method) { this.confirmAction=a; this.confirmTitle=t; this.confirmMsg=m; this.confirmBtnText=btn||'Confirm'; this.confirmBtnClass=cls||'text-emerald-600 hover:bg-emerald-50'; this.confirmIcon=icon||'action'; this.confirmFormMethod=method||'POST'; this.confirmModal=true; } }">

{{-- Header --}}
<div class="flex flex-wrap items-center justify-between gap-4">
    <div class="flex items-center gap-4">
        <div class="w-12 h-12 rounded-xl flex flex-col items-center justify-center" style="background:var(--primary);color:white">
            <span class="text-sm font-black leading-none">{{ $meeting->meeting_date->format('d') }}</span>
            <span class="text-[8px] font-semibold uppercase">{{ $meeting->meeting_date->format('M') }}</span>
        </div>
        <div>
            <h1 class="text-xl font-extrabold text-gray-900 dark:text-white">{{ $meeting->title }}</h1>
            <p class="text-xs text-gray-400 mt-0.5">{{ $meeting->meeting_date->format('l, d F Y') }} &middot; {{ $meeting->timeRange() }} &middot; {{ $meeting->venue ?? 'TBA' }}</p>
        </div>
    </div>
    <div class="flex items-center gap-2 flex-wrap">
        <span class="text-[9px] font-bold px-2.5 py-1 rounded-full uppercase tracking-wider {{ $meeting->status === 'completed' ? 'bg-emerald-50 text-emerald-600' : 'bg-blue-50 text-blue-600' }}">{{ $meeting->status }}</span>
        @if($meeting->quorum_met)<span class="text-[9px] font-bold px-2 py-1 rounded-full bg-emerald-50 text-emerald-600">Quorum Met</span>@endif
        @if($meeting->status === 'scheduled')
        <button type="button" @click="showConfirm('{{ route('admin.pta.meetings.reminder', $meeting) }}', 'Send SMS Reminder', 'Send meeting reminder SMS to all <strong>{{ number_format($stats['active_members']) }}</strong> active members. Messages go out in the background.', 'Send SMS', 'text-amber-600 hover:bg-amber-50', 'info', 'POST')"
            class="inline-flex items-center gap-1 text-[10px] font-semibold px-2.5 py-1.5 rounded-lg bg-amber-50 text-amber-600 border border-amber-200 hover:bg-amber-100 transition-colors">
            <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/></svg>
            SMS Reminder
        </button>
        @endif
        @if($meeting->status === 'completed' && $meeting->resolutions->isNotEmpty())
        <button type="button" @click="showConfirm('{{ route('admin.pta.meetings.notify-resolutions', $meeting) }}', 'Notify Resolutions', 'Send resolution outcomes via SMS to all members.', 'Send SMS', 'text-violet-600 hover:bg-violet-50', 'info', 'POST')"
            class="inline-flex items-center gap-1 text-[10px] font-semibold px-2.5 py-1.5 rounded-lg bg-violet-50 text-violet-600 border border-violet-200 hover:bg-violet-100 transition-colors">
            <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6 6 0 10-12 0v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
            Notify Resolutions
        </button>
        @endif
        {{-- PDF & Calendar --}}
        <a href="{{ route('admin.pta.meetings.minutes-pdf', $meeting) }}" target="_blank" class="inline-flex items-center gap-1 text-[10px] font-semibold px-2.5 py-1.5 rounded-lg border shadow-sm" style="background:#fff7ed;border-color:#fed7aa;color:#ea580c">
            <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
            Minutes PDF
        </a>
        <a href="{{ route('admin.pta.meetings.ical', $meeting) }}" class="inline-flex items-center gap-1 text-[10px] font-semibold px-2.5 py-1.5 rounded-lg bg-gray-100 dark:bg-gray-700 text-gray-500 hover:bg-gray-200 transition-colors">
            <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
            iCal
        </a>
        <form method="POST" action="{{ route('admin.pta.meetings.sync-calendar', $meeting) }}" class="inline">@csrf
            <button type="submit" class="inline-flex items-center gap-1 text-[10px] font-semibold px-2.5 py-1.5 rounded-lg bg-blue-50 text-blue-600 border border-blue-200 hover:bg-blue-100 transition-colors">
                <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                Add to Calendar
            </button>
        </form>
    </div>
</div>

{{-- Stats --}}
<div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
    <div class="card p-3 text-center"><p class="text-xl font-black" style="color:var(--primary)">{{ number_format($stats['attended']) }}</p><p class="text-[10px] text-gray-400">Attended</p></div>
    <div class="card p-3 text-center"><p class="text-xl font-black text-blue-600">{{ number_format($stats['rsvp_yes']) }}</p><p class="text-[10px] text-gray-400">RSVP Yes</p></div>
    <div class="card p-3 text-center"><p class="text-xl font-black text-violet-600">{{ $meeting->resolutions->count() }}</p><p class="text-[10px] text-gray-400">Resolutions</p></div>
    <div class="card p-3 text-center"><p class="text-xl font-black text-gray-900 dark:text-white">{{ number_format($stats['total']) }}</p><p class="text-[10px] text-gray-400">Total Members</p></div>
</div>

{{-- Tabs --}}
<div class="card p-0 overflow-hidden">
    <div class="flex border-b border-gray-100 dark:border-gray-700">
        <button @click="tab='attendance'" class="flex-1 px-4 py-3 text-xs font-semibold text-center" :class="tab==='attendance' ? 'border-b-2' : 'text-gray-400'" :style="tab==='attendance' ? 'border-color:var(--primary);color:var(--primary)' : ''">Attendance</button>
        <button @click="tab='resolutions'" class="flex-1 px-4 py-3 text-xs font-semibold text-center" :class="tab==='resolutions' ? 'border-b-2' : 'text-gray-400'" :style="tab==='resolutions' ? 'border-color:var(--primary);color:var(--primary)' : ''">Resolutions ({{ $meeting->resolutions->count() }})</button>
        <button @click="tab='minutes'" class="flex-1 px-4 py-3 text-xs font-semibold text-center" :class="tab==='minutes' ? 'border-b-2' : 'text-gray-400'" :style="tab==='minutes' ? 'border-color:var(--primary);color:var(--primary)' : ''">Minutes</button>
    </div>

    {{-- Attendance (paged: only the members on this page are saved) --}}
    <div x-show="tab==='attendance'" class="p-5" id="attendance">
        <form method="GET" action="{{ route('admin.pta.meetings.show', $meeting) }}#attendance" class="mb-4" style="display:flex;flex-wrap:wrap;align-items:center;gap:.5rem">
            <input type="search" name="att_q" value="{{ $attQ }}" placeholder="Search name or phone…" class="form-input text-xs py-2" style="flex:1 1 220px;width:auto;min-width:0">
            <select name="att" class="form-input text-xs py-2" style="width:auto;flex:0 0 auto" onchange="this.form.submit()">
                @foreach(['all' => 'Everyone', 'present' => 'Present', 'absent' => 'Not marked present', 'rsvp' => 'RSVP yes'] as $k => $v)
                <option value="{{ $k }}" @selected($attFilter === $k)>{{ $v }}</option>
                @endforeach
            </select>
            <button type="submit" class="text-xs font-semibold px-3 py-2 rounded-lg bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300">Search</button>
            @if($attQ !== '' || $attFilter !== 'all')
            <a href="{{ route('admin.pta.meetings.show', $meeting) }}#attendance" class="text-xs text-gray-400 hover:underline">Clear</a>
            @endif
        </form>

        @if($attendances->isEmpty())
            <div class="py-8 text-center text-xs text-gray-400">{{ $stats['total'] ? 'No members match this search.' : 'No members are on this meeting\'s attendance list.' }}</div>
        @else
        <form method="POST" action="{{ route('admin.pta.meetings.attendance', $meeting) }}" x-data="{ all(v) { this.$root.querySelectorAll('input[name=\'attended[]\']').forEach(c => c.checked = v) } }">
            @csrf
            <div class="flex flex-wrap items-center justify-between gap-2 mb-3 text-[11px] text-gray-500">
                <span>Showing {{ number_format($attendances->firstItem()) }}–{{ number_format($attendances->lastItem()) }} of {{ number_format($attendances->total()) }}</span>
                <span class="flex gap-3">
                    <button type="button" @click="all(true)" class="font-semibold hover:underline" style="color:var(--primary)">Tick all on this page</button>
                    <button type="button" @click="all(false)" class="font-semibold text-gray-400 hover:underline">Untick all</button>
                </span>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-2 mb-4">
                @foreach($attendances as $att)
                <label class="flex items-center gap-2 px-3 py-2 rounded-lg border cursor-pointer text-xs transition-colors {{ $att->attended ? 'border-emerald-300 bg-emerald-50 dark:bg-emerald-900/10' : 'border-gray-200 dark:border-gray-700' }} hover:border-emerald-400">
                    <input type="hidden" name="shown[]" value="{{ $att->member_id }}">
                    <input type="checkbox" name="attended[]" value="{{ $att->member_id }}" @checked($att->attended) class="w-4 h-4 rounded shrink-0" style="accent-color:var(--primary)">
                    <span class="min-w-0">
                        <span class="block font-medium text-gray-700 dark:text-gray-300 truncate">{{ $att->member?->user?->name ?? 'Unknown member' }}</span>
                        <span class="block text-[10px] text-gray-400 truncate">{{ $att->member?->user?->phone }}@if($att->rsvp_status === 'yes') · RSVP yes @endif</span>
                    </span>
                </label>
                @endforeach
            </div>
            <div class="flex flex-wrap items-center justify-between gap-3">
                <button type="submit" class="inline-flex items-center gap-1.5 text-xs font-bold px-5 py-2.5 rounded-xl text-white" style="background:var(--primary)">Save this page</button>
                <p class="text-[10px] text-gray-400">Saving only changes the members shown here. Save before moving to another page.</p>
            </div>
        </form>
        @if($attendances->hasPages())<div class="mt-4">{{ $attendances->links() }}</div>@endif
        @endif
    </div>

    {{-- Resolutions --}}
    <div x-show="tab==='resolutions'" class="p-5">
        @foreach($meeting->resolutions as $r)
        <div class="mb-3 px-4 py-3 rounded-xl border border-gray-200 dark:border-gray-700">
            <p class="text-xs font-medium text-gray-700 dark:text-gray-300">{{ $r->description }}</p>
            <div class="flex items-center gap-3 mt-2 text-[10px] flex-wrap">
                <span class="font-bold {{ $r->result === 'passed' ? 'text-emerald-600' : ($r->result === 'rejected' ? 'text-red-500' : 'text-gray-400') }}">{{ ucfirst($r->result) }}</span>
                @if($r->totalVotes() > 0)
                <span class="text-gray-400">Yes: {{ $r->votes_yes }} | No: {{ $r->votes_no }} | Abstain: {{ $r->votes_abstain }}</span>
                @endif
                @if($r->assignee)<span class="text-gray-400">Assigned: {{ $r->assignee?->user?->name }}</span>@endif
                @if($r->deadline)<span class="text-gray-400">Due: {{ $r->deadline->format('d M Y') }}</span>@endif
            </div>
        </div>
        @endforeach

        <button @click="showResolution = true" class="mt-2 inline-flex items-center gap-1.5 text-xs font-semibold px-4 py-2 rounded-xl" style="background:var(--primary-soft);color:var(--primary)">+ Add Resolution</button>
    </div>

    {{-- Minutes --}}
    <div x-show="tab==='minutes'" class="p-5">
        <form method="POST" action="{{ route('admin.pta.meetings.update', $meeting) }}">
            @csrf @method('PUT')
            <input type="hidden" name="title" value="{{ $meeting->title }}">
            <input type="hidden" name="status" value="{{ $meeting->status }}">
            <textarea name="minutes" rows="12" class="form-input w-full text-sm" placeholder="Type meeting minutes here...">{{ $meeting->minutes }}</textarea>
            <div class="flex items-center gap-3 mt-3">
                <button type="submit" class="inline-flex items-center gap-1.5 text-xs font-bold px-5 py-2.5 rounded-xl text-white" style="background:var(--primary)">Save Minutes</button>
                <select name="status" class="form-input text-xs py-2">
                    <option value="scheduled" {{ $meeting->status === 'scheduled' ? 'selected' : '' }}>Scheduled</option>
                    <option value="ongoing" {{ $meeting->status === 'ongoing' ? 'selected' : '' }}>Ongoing</option>
                    <option value="completed" {{ $meeting->status === 'completed' ? 'selected' : '' }}>Completed</option>
                    <option value="cancelled" {{ $meeting->status === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                </select>
            </div>
        </form>
    </div>
</div>

{{-- Add Resolution Modal --}}
<div x-show="showResolution" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" x-transition.opacity>
    <div class="fixed inset-0 bg-black/50 backdrop-blur-sm" @click="showResolution = false"></div>
    <div class="relative bg-white dark:bg-gray-800 rounded-2xl shadow-2xl max-w-md w-full z-10 overflow-hidden" @click.stop>
        <div class="px-6 py-4" style="background:linear-gradient(90deg, var(--primary), color-mix(in srgb, var(--primary) 80%, black))"><h3 class="text-sm font-bold text-white">Add Resolution</h3></div>
        <form method="POST" action="{{ route('admin.pta.meetings.resolutions.store', $meeting) }}" class="p-6 space-y-4">
            @csrf
            <div><label class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider">Resolution <span class="text-red-500">*</span></label><textarea name="description" required rows="3" class="form-input w-full text-sm mt-1" placeholder="Describe the resolution..."></textarea></div>
            <div class="grid grid-cols-3 gap-3">
                <div><label class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider">Votes Yes</label><input type="number" name="votes_yes" min="0" value="0" class="form-input w-full text-sm mt-1"></div>
                <div><label class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider">Votes No</label><input type="number" name="votes_no" min="0" value="0" class="form-input w-full text-sm mt-1"></div>
                <div><label class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider">Abstain</label><input type="number" name="votes_abstain" min="0" value="0" class="form-input w-full text-sm mt-1"></div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div><label class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider">Assign To</label>@include('admin.pta._member-picker', ['name' => 'assigned_to', 'required' => false, 'placeholder' => 'Optional: search a member…'])</div>
                <div><label class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider">Deadline</label><input type="date" name="deadline" class="form-input w-full text-sm mt-1"></div>
            </div>
            <div class="flex gap-2"><button type="submit" class="flex-1 btn-primary py-2.5">Record</button><button type="button" @click="showResolution = false" class="px-4 py-2.5 text-sm text-gray-500 bg-gray-100 rounded-xl">Cancel</button></div>
        </form>
    </div>
</div>

@include('admin.pta._confirm-modal')
</div>
@endsection
