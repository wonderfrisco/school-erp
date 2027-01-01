@extends('layouts.app')
@section('page_title', 'PTA · Follow-up')
@section('breadcrumb')<a href="{{ route('admin.pta.index') }}" class="hover:underline" style="color:var(--primary)">PTA</a><span class="mx-2">/</span><span>Follow-up</span>@endsection

@include('admin.pta._styles')

@php
    $cur    = school_currency();
    $money  = fn ($v) => $cur.' '.number_format((float) $v, (float) $v == floor((float) $v) ? 0 : 2);
    $absent = $f['list'] === 'absent';
    $keep   = $absent ? ['list' => 'absent', 'last' => $f['last'], 'missed' => $f['missed']] : ['list' => 'owing', 'terms' => $f['terms'], 'min_owed' => $f['min_owed'] ?: null, 'quiet_days' => $f['quiet_days'] ?: null];
    $query  = array_filter($keep + ['q' => $f['q']]);
    $tabUrl = fn ($l) => route('admin.pta.follow-ups', ['list' => $l]);
@endphp

@section('content')
<div class="ax" x-data="{ picked: [], all: false, showLetters: false }" @keydown.escape.window="showLetters = false">
<div class="ax-head">
    <div>
        <div class="ax-eyebrow">PTA</div>
        <h1 class="ax-title">Follow-up</h1>
        <div class="ax-head-sub">Parents who keep owing or keep missing meetings. Print letters for them, or export the list. Nothing here sends a text.</div>
    </div>
    <div class="ax-tools">
        <a href="{{ route('admin.pta.follow-ups.export', $query) }}" class="ax-tb">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>Export
        </a>
        <button type="button" class="ax-tb ax-tb-primary" @click="showLetters = true" @disabled($rows->isEmpty())>
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
            <span x-text="picked.length ? 'Print ' + picked.length + ' letters' : 'Print letters'">Print letters</span>
        </button>
    </div>
</div>

@include('admin.pta._nav')

<section class="ax-card" style="overflow:hidden">
    <div class="ax-views" style="padding:12px 14px 0">
        @foreach(\App\Services\PtaFollowUpService::LISTS as $k => $label)
        <a href="{{ $tabUrl($k) }}" class="ax-view {{ $f['list'] === $k ? 'on' : '' }}">{{ $label }}@if($f['list'] === $k) <b>{{ number_format($rows->total()) }}</b>@endif</a>
        @endforeach
    </div>
    <form method="GET" action="{{ route('admin.pta.follow-ups') }}" class="ax-bar">
        <input type="hidden" name="list" value="{{ $f['list'] }}">
        <label class="ax-in">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11A6 6 0 115 11a6 6 0 0112 0z"/></svg>
            <input type="search" name="q" value="{{ $f['q'] }}" placeholder="Parent name or phone" aria-label="Search">
        </label>
        @if($absent)
        <select name="missed" class="ax-sel on" aria-label="Missed at least" onchange="this.form.submit()">
            @foreach(range(1, $f['last']) as $n)<option value="{{ $n }}" @selected($f['missed'] === $n)>Missed {{ $n === $f['last'] ? 'all' : 'at least '.$n }}</option>@endforeach
        </select>
        <select name="last" class="ax-sel on" aria-label="Of the last" onchange="this.form.submit()">
            @foreach([2, 3, 4, 5, 6] as $n)<option value="{{ $n }}" @selected($f['last'] === $n)>of the last {{ $n }} meetings</option>@endforeach
        </select>
        @else
        <select name="terms" class="ax-sel on" aria-label="Owing from" onchange="this.form.submit()">
            @foreach([1, 2, 3, 4] as $n)<option value="{{ $n }}" @selected($f['terms'] === $n)>{{ $n === 1 ? 'Owing anything' : 'Owing from '.$n.'+ terms' }}</option>@endforeach
        </select>
        <select name="quiet_days" class="ax-sel {{ $f['quiet_days'] ? 'on' : '' }}" aria-label="No payment in" onchange="this.form.submit()">
            <option value="">Any last payment</option>
            @foreach([30, 60, 90, 180] as $n)<option value="{{ $n }}" @selected($f['quiet_days'] === $n)>Nothing paid in {{ $n }} days</option>@endforeach
        </select>
        <input type="number" name="min_owed" value="{{ $f['min_owed'] ?: '' }}" min="0" step="1" class="ax-sel" style="width:130px" placeholder="Owes at least" aria-label="Owes at least ({{ $cur }})">
        @endif
        <button type="submit" class="ax-tb">Filter</button>
    </form>
    @if($absent)
    <div class="pt-help" style="padding:0 16px 8px;margin:0">
        @if($meetings->isEmpty())No meetings have been completed yet.@else Counting {{ $meetings->count() }} completed {{ Str::plural('meeting', $meetings->count()) }}: {{ $meetings->map(fn ($m) => $m->title.' ('.$m->meeting_date->format('j M').')')->implode(', ') }}. Parents excused with an apology aren’t counted as absent.@endif
    </div>
    @endif

    @if($rows->isEmpty())
    <div class="pt-none" style="padding:24px"><b>Nobody to follow up</b>{{ $absent ? 'No parent missed that many of these meetings.' : 'No parent owes that much, for that long.' }} Try a looser filter.</div>
    @else
    <div style="overflow-x:auto">
    <table class="ax-table">
        <thead><tr>
            <th style="width:34px"><input type="checkbox" aria-label="Tick everyone on this page" x-model="all" @change="picked = all ? @js($rows->pluck('id')->map(fn ($i) => (string) $i)->values()) : []"></th>
            <th>Parent</th><th class="h-md">Children</th>
            @if($absent)<th>Missed</th><th class="h-lg">Meetings missed</th>@else<th>Owes</th><th class="h-md">Terms</th><th class="h-lg">Last payment</th>@endif
        </tr></thead>
        <tbody>
        @foreach($rows as $r)
        <tr style="cursor:default">
            <td><input type="checkbox" value="{{ $r->id }}" x-model="picked" aria-label="Tick {{ $r->name }}"></td>
            <td><div class="ax-name">{{ $r->name }}</div><div class="ax-meta">{{ $r->phone ?: 'No phone' }}</div></td>
            <td class="h-md"><span class="ax-sub" style="margin:0">{{ implode(', ', $r->children) ?: '—' }}</span></td>
            @if($absent)
            <td><span class="pt-amt" style="color:var(--ax-red)">{{ $r->missed }}</span> <span class="ax-sub" style="margin:0">of {{ $r->invited }}</span></td>
            <td class="h-lg"><span class="ax-sub" style="margin:0">{{ collect($r->meetings)->map(fn ($m) => $m->meeting_date->format('j M'))->implode(', ') }}</span></td>
            @else
            <td><span class="pt-amt" style="color:var(--ax-red)">{{ $money($r->owed) }}</span>
                <div class="ax-meta">{{ collect($r->bills)->map(fn ($b) => $b->name())->unique()->take(3)->implode(' · ') }}{{ count($r->bills) > 3 ? ' …' : '' }}</div></td>
            <td class="h-md"><span class="pt-amt">{{ $r->terms }}</span></td>
            <td class="h-lg"><span class="ax-sub" style="margin:0">{{ $r->last_paid ? \Carbon\Carbon::parse($r->last_paid)->format('j M Y') : 'Never' }}</span></td>
            @endif
        </tr>
        @endforeach
        </tbody>
    </table>
    </div>
    @if($rows->hasPages())<div class="ax-pager"><span>Page {{ $rows->currentPage() }} of {{ $rows->lastPage() }}</span>{{ $rows->links() }}</div>@endif
    @endif
</section>

{{-- Print letters --}}
<div x-show="showLetters" x-cloak class="pt-dlg" x-transition.opacity>
    <div class="pt-dlg-bg" @click="showLetters = false"></div>
    <form method="POST" action="{{ route('admin.pta.follow-ups.letters') }}" target="_blank" class="pt-dlg-box" style="max-width:520px" @click.stop role="dialog" aria-modal="true" @submit="showLetters = false">
        @csrf
        @foreach($keep + ['q' => $f['q']] as $k => $v)@if($v !== null && $v !== '')<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endif @endforeach
        <template x-for="id in picked" :key="id"><input type="hidden" name="ids[]" :value="id"></template>
        <div class="pt-dlg-h">
            <div class="pt-dlg-i"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg></div>
            <div><div class="pt-dlg-t">Print letters</div><div class="pt-dlg-s" x-text="picked.length ? picked.length + ' ticked parents' : @js('Everyone this list shows ('.number_format($rows->total()).')')"></div></div>
            <button type="button" class="pt-dlg-x" @click="showLetters = false" aria-label="Close"><svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg></button>
        </div>
        <div class="pt-dlg-b pt-stack">
            <div class="pt-help" style="margin:0">One letter per page, addressed to the parent, {{ $absent ? 'listing the meetings they missed and the next meeting' : 'with their unpaid bills and balance' }}. Send home with the child or hand over at the next meeting.</div>
            <div><label class="pt-f" for="lt-note">Extra paragraph <small>optional</small></label>
                <textarea id="lt-note" name="note" rows="3" maxlength="1000" class="pt-fi" placeholder="{{ $absent ? 'e.g. The next meeting decides the new school bus levy, so your voice matters.' : 'e.g. Parents who cannot pay in full may see the treasurer to agree an instalment plan.' }}"></textarea></div>
            <div><label class="pt-f" for="lt-sign">Signed by</label><input id="lt-sign" type="text" name="signed" maxlength="80" class="pt-fi" value="{{ $absent ? 'PTA Secretary' : 'PTA Treasurer' }}"></div>
        </div>
        <div class="pt-dlg-f">
            <button type="button" class="ax-tb" @click="showLetters = false">Cancel</button>
            <button type="submit" class="ax-tb ax-tb-primary">Open letters to print</button>
        </div>
    </form>
</div>
</div>
@endsection
