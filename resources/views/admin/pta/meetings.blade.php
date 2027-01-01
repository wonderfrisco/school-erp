@extends('layouts.app')
@section('page_title', 'PTA Meetings')
@section('breadcrumb')<a href="{{ route('admin.pta.index') }}" class="hover:underline" style="color:var(--primary)">PTA</a><span class="mx-2">/</span><span>Meetings</span>@endsection

@include('admin.pta._styles')

@php
    $statusPill = ['scheduled' => 'p-idle', 'ongoing' => 'p-never', 'completed' => 'p-active', 'cancelled' => 'p-none'];
    $types = \App\Models\PtaMeeting::TYPES;
@endphp

@push('styles')
<style>
.pt-mt{display:flex;align-items:center;gap:14px;padding:14px 18px;border-top:1px solid var(--ax-border-soft);transition:background .12s}
.pt-mt:first-child{border-top:0}
.pt-mt:hover{background:var(--ax-surface-2)}
.pt-mt-r{display:flex;align-items:center;gap:16px;flex-shrink:0}
.pt-mt-n{text-align:right;min-width:70px}
.pt-mt-n b{display:block;font-size:15px;font-weight:800;font-variant-numeric:tabular-nums}
.pt-mt-n span{font-size:11px;color:var(--ax-faint)}
.pt-up{display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:12px}
.pt-upc{border:1px solid var(--ax-border);border-radius:16px;background:var(--ax-surface);padding:16px;display:flex;flex-direction:column;gap:12px;transition:all .15s}
.pt-upc:hover{border-color:color-mix(in srgb,var(--ax-accent) 40%,var(--ax-border));box-shadow:var(--ax-shadow);transform:translateY(-1px)}
.pt-upc-c{font-size:11.5px;font-weight:700;color:var(--ax-accent);text-transform:uppercase;letter-spacing:.05em}
@media (max-width:640px){.pt-mt-r .pt-mt-n{display:none}}
</style>
@endpush

@section('content')
<div class="ax" x-data="{ showAdd: {{ (request('new') && ! session('success')) || $errors->any() ? 'true' : 'false' }} }" @keydown.escape.window="showAdd = false">

<div class="ax-head">
    <div>
        <div class="ax-eyebrow">PTA</div>
        <h1 class="ax-title">Meetings</h1>
        <div class="ax-head-sub"><b>{{ $upcoming->count() }}</b> coming up · {{ number_format($stats['held_year']) }} held in {{ now()->year }}</div>
    </div>
    <div class="ax-tools">
        <button type="button" class="ax-tb ax-tb-primary" @click="showAdd = true">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>Schedule meeting
        </button>
    </div>
</div>

@include('admin.pta._nav')

<div class="ax-kpis">
    <div class="ax-kpi">
        <div class="ax-kpi-l">Held this year</div>
        <div class="ax-kpi-v">{{ number_format($stats['held_year']) }}</div>
        <div class="ax-kpi-f">{{ number_format($stats['held_12m']) }} in the last 12 months</div>
    </div>
    <div class="ax-kpi">
        <div class="ax-kpi-l">Average attendance</div>
        <div class="ax-kpi-v">{{ $stats['avg_attendance'] !== null ? $stats['avg_attendance'].'%' : '—' }}</div>
        @if($stats['avg_attendance'] !== null)<div class="ax-meter"><span style="width: {{ $stats['avg_attendance'] }}%"></span></div>@endif
        <div class="ax-kpi-f">Across meetings in the last 12 months</div>
    </div>
    <div class="ax-kpi">
        <div class="ax-kpi-l">Quorum met</div>
        <div class="ax-kpi-v">{{ number_format($stats['quorum_met']) }}<span style="font-size:15px;color:var(--ax-faint)"> / {{ number_format($stats['held_12m']) }}</span></div>
        <div class="ax-kpi-f">Meetings with enough members present</div>
    </div>
    <div class="ax-kpi">
        <div class="ax-kpi-l">Resolutions passed</div>
        <div class="ax-kpi-v">{{ number_format($stats['passed']) }}</div>
        <div class="ax-kpi-f">At meetings in {{ now()->year }}</div>
    </div>
</div>

<section style="margin-bottom:18px">
    <div class="ax-card-t" style="margin-bottom:10px">Coming up</div>
    @if($upcoming->isEmpty())
    <div class="ax-card"><div class="pt-none" style="padding:28px 20px">
        <b>Nothing scheduled</b>Most PTAs meet at least once a term.
        <div style="margin-top:12px"><button type="button" class="ax-tb ax-tb-sm ax-tb-primary" @click="showAdd = true">Schedule a meeting</button></div>
    </div></div>
    @else
    <div class="pt-up">
        @foreach($upcoming as $m)
        @php $d = (int) today()->diffInDays($m->meeting_date, false); $rsvpPct = $m->attendances_count ? (int) round($m->rsvp_yes_count / $m->attendances_count * 100) : 0; @endphp
        <a href="{{ route('admin.pta.meetings.show', $m) }}" class="pt-upc">
            <div style="display:flex;gap:12px;align-items:flex-start">
                <div class="pt-cal"><i>{{ $m->meeting_date->format('M') }}</i><b>{{ $m->meeting_date->format('j') }}</b></div>
                <div class="min-w-0 flex-1">
                    <div class="pt-upc-c">{{ $d === 0 ? 'Today' : ($d === 1 ? 'Tomorrow' : 'In '.$d.' days') }}</div>
                    <div class="pt-row-t" style="font-size:14.5px;margin-top:2px">{{ $m->title }}</div>
                    <div class="pt-row-s">{{ $m->meeting_date->format('l') }} · {{ $m->timeRange() }}</div>
                    <div class="pt-row-s">{{ $m->venue ?: 'Venue not set' }}</div>
                </div>
            </div>
            <div>
                <div style="display:flex;justify-content:space-between;font-size:11.8px;color:var(--ax-muted);margin-bottom:5px">
                    <span><b style="color:var(--ax-text)">{{ number_format($m->rsvp_yes_count) }}</b> coming</span>
                    <span>{{ number_format($m->attendances_count) }} invited</span>
                </div>
                <div class="ax-meter" style="margin:0"><span style="width: {{ $rsvpPct }}%"></span></div>
            </div>
            <div style="display:flex;gap:6px;flex-wrap:wrap">
                <span class="ax-tag">{{ $types[$m->type] ?? ucfirst($m->type) }}</span>
                <span class="ax-tag" title="Who's invited">{{ $describe($m) }}</span>
                @if($m->status === 'ongoing')<span class="ax-pill p-never" style="height:20px;font-size:10.5px"><i></i>In progress</span>@endif
            </div>
        </a>
        @endforeach
    </div>
    @endif
</section>

<section class="ax-card" style="overflow:hidden">
    <div class="ax-card-h"><div><div class="ax-card-t">Past meetings</div><div class="ax-card-s">Completed, cancelled and earlier meetings, newest first</div></div></div>
    @forelse($meetings as $m)
    @php $rate = $m->attendances_count ? (int) round($m->attended_count / $m->attendances_count * 100) : null; @endphp
    <a href="{{ route('admin.pta.meetings.show', $m) }}" class="pt-mt">
        <div class="pt-cal past"><i>{{ $m->meeting_date->format('M') }}</i><b>{{ $m->meeting_date->format('j') }}</b></div>
        <div class="min-w-0 flex-1">
            <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap">
                <span class="pt-row-t">{{ $m->title }}</span>
                <span class="ax-pill {{ $statusPill[$m->status] ?? 'p-none' }}" style="height:20px;font-size:10.5px"><i></i>{{ ucfirst($m->status) }}</span>
                @if($m->status === 'completed' && ! $m->quorum_met)<span class="ax-pill p-red" style="height:20px;font-size:10.5px">No quorum</span>@endif
            </div>
            <div class="pt-row-s">{{ $m->meeting_date->format('D j M Y') }} · {{ $types[$m->type] ?? ucfirst($m->type) }} · {{ $describe($m) }}@if($m->venue) · {{ $m->venue }}@endif</div>
        </div>
        <div class="pt-mt-r">
            <div class="pt-mt-n"><b>{{ number_format($m->attended_count ?? 0) }}</b><span>present</span></div>
            <div class="pt-mt-n"><b>{{ number_format($m->resolutions_count ?? 0) }}</b><span>{{ Str::plural('resolution', $m->resolutions_count ?? 0) }}</span></div>
            @if($rate !== null && $m->status === 'completed')
            <span class="ax-ring" style="--p: {{ $rate }}" title="{{ $rate }}% attendance"><span>{{ $rate }}</span></span>
            @endif
            <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" style="color:var(--ax-faint)"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
        </div>
    </a>
    @empty
    <div class="pt-none" style="padding:28px 20px"><b>No past meetings</b>Finished meetings and their minutes will be listed here.</div>
    @endforelse
    @if($meetings->hasPages())
    <div class="ax-pager"><span>Page {{ $meetings->currentPage() }} of {{ $meetings->lastPage() }}</span>{{ $meetings->links() }}</div>
    @endif
</section>

{{-- Schedule a meeting --}}
<div x-show="showAdd" x-cloak class="pt-dlg" x-transition.opacity>
    <div class="pt-dlg-bg" @click="showAdd = false"></div>
    <form method="POST" action="{{ route('admin.pta.meetings.store') }}" class="pt-dlg-box lg" @click.stop role="dialog" aria-modal="true" x-data="{ type: '{{ old('type', 'general') }}' }">
        @csrf
        <div class="pt-dlg-h">
            <div class="pt-dlg-i"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg></div>
            <div><div class="pt-dlg-t">Schedule a meeting</div><div class="pt-dlg-s">Invite every parent or chosen groups. They reply from their text message link or the parent portal.</div></div>
            <button type="button" class="pt-dlg-x" @click="showAdd = false" aria-label="Close"><svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg></button>
        </div>
        <div class="pt-dlg-b pt-stack">
            @if($errors->any())<div class="pt-banner red" style="margin:0">{{ $errors->first() }}</div>@endif
            <div>
                <label class="pt-f" for="mt-title">Title</label>
                <input id="mt-title" type="text" name="title" required maxlength="150" class="pt-fi" value="{{ old('title') }}" placeholder="e.g. Second term general meeting">
            </div>
            <div>
                <span class="pt-f">Type</span>
                <div class="pt-opts">
                    @foreach($types as $k => $v)
                    <label class="pt-opt"><input type="radio" name="type" value="{{ $k }}" x-model="type"><span>{{ $v }}<small>{{ ['general' => 'All members', 'emergency' => 'Urgent matter', 'executive' => 'Officers only', 'committee' => 'A committee'][$k] ?? '' }}</small></span></label>
                    @endforeach
                </div>
            </div>
            <div>
                <span class="pt-f">Who’s invited</span>
                @php
                    $oldAudience = old('audience') ? app(\App\Services\PtaAudienceService::class)->normalize(old('audience')) : null;
                @endphp
                @include('admin.pta._audience-picker', [
                    'value' => $oldAudience,
                    'options' => $audienceOptions,
                    'named' => app(\App\Services\PtaAudienceService::class)->namedMembers($oldAudience),
                    'followType' => true,
                ])
                <div class="pt-help" style="margin:6px 0 0">Quorum: {{ $defaults['quorum'] }}% of @if($defaults['base'] === 'general_all')<span x-text="type === 'general' ? 'all PTA members' : 'the parents invited'"></span>@else the parents invited @endif · <a href="{{ route('admin.pta.settings') }}" class="ax-link">change in PTA settings</a></div>
            </div>
            <div class="pt-g3">
                <div><label class="pt-f" for="mt-date">Date</label><input id="mt-date" type="date" name="meeting_date" required class="pt-fi" min="{{ today()->toDateString() }}" value="{{ old('meeting_date') }}"></div>
                <div><label class="pt-f" for="mt-start">Starts</label><input id="mt-start" type="time" name="start_time" required class="pt-fi" value="{{ old('start_time', '14:00') }}"></div>
                <div><label class="pt-f" for="mt-end">Ends <small>optional</small></label><input id="mt-end" type="time" name="end_time" class="pt-fi" value="{{ old('end_time', '16:00') }}"></div>
            </div>
            <div>
                <label class="pt-f" for="mt-venue">Venue <small>optional</small></label>
                <input id="mt-venue" type="text" name="venue" maxlength="150" class="pt-fi" value="{{ old('venue') }}" placeholder="e.g. Assembly hall" x-ref="venue">
                <div class="pt-quick">
                    @foreach(['Assembly hall', 'School auditorium', 'Dining hall', 'Online'] as $v)
                    <button type="button" @click="$refs.venue.value = @js($v)">{{ $v }}</button>
                    @endforeach
                </div>
            </div>
            <div>
                <label class="pt-f" for="mt-agenda">Agenda <small>optional · one item per line · parents see it on their invitation</small></label>
                <textarea id="mt-agenda" name="agenda" rows="4" class="pt-fi" placeholder="Opening prayer&#10;Headmaster's report&#10;Any other business">{{ old('agenda') }}</textarea>
            </div>
            <label style="display:flex;gap:10px;align-items:flex-start;font-size:13px;cursor:pointer">
                <input type="hidden" name="auto_reminders" value="0">
                <input type="checkbox" name="auto_reminders" value="1" @checked(old('auto_reminders', $defaults['auto_reminders'] ? '1' : '0') === '1') style="width:17px;height:17px;margin-top:2px;accent-color:var(--ax-green)">
                <span>Text reminders automatically<span class="pt-help" style="display:block;margin:2px 0 0">A week, two days and the morning before, each with the parent’s own RSVP link{{ current_school()?->ptaOption('show_pass') ? ' and QR entry pass' : '' }}.</span></span>
            </label>
        </div>
        <div class="pt-dlg-f">
            <button type="button" class="ax-tb" @click="showAdd = false">Cancel</button>
            <button type="submit" class="ax-tb ax-tb-primary">Schedule meeting</button>
        </div>
    </form>
</div>

</div>
@endsection
