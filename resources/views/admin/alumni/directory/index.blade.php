@extends('layouts.app')
@section('page_title', 'Alumni Directory')

@include('admin.alumni._styles')

@php
    $views = \App\Http\Controllers\Admin\Alumni\DirectoryController::VIEWS;
    $sorts = \App\Http\Controllers\Admin\Alumni\DirectoryController::SORTS;
    $keep = fn (array $over = [], array $drop = []) => route('admin.alumni.directory.index',
        array_filter(array_merge(request()->except(array_merge(['page', '_partial'], $drop)), $over), fn ($v) => $v !== null && $v !== ''));
    $chips = array_filter([
        'search'   => $filters['search'] !== '' ? '“'.$filters['search'].'”' : null,
        'year'     => $filters['year'] ? 'Class of '.$filters['year'] : null,
        'program'  => $filters['program'],
        'industry' => $filters['industry'],
        'removal'  => $filters['removal'] ? 'Asked for removal' : null,
        'view'     => $filters['view'] !== '' ? $views[$filters['view']] : null,
    ]);
@endphp

@section('content')
<div class="ax" x-data="axDirectory()" x-init="boot()"
     @keydown.window="hotkey($event)">

{{-- ── Header ── --}}
<div class="ax-head">
    <div>
        <div class="ax-eyebrow"><a href="{{ route('admin.alumni.overview') }}">Alumni</a></div>
        <h1 class="ax-title">Directory</h1>
        <div class="ax-head-sub">
            <b>{{ number_format($stats['total']) }}</b> alumni across <b>{{ number_format($stats['cohorts']) }}</b> year groups
            @if($stats['total']) · <b>{{ (int) round($stats['with_phone'] / max($stats['total'], 1) * 100) }}%</b> reachable by SMS @endif
        </div>
    </div>
    <div class="ax-tools">
        @can('send_alumni_messages')
        <a href="{{ route('admin.alumni.communication.index', array_filter(['year' => $filters['year']])) }}" class="ax-tb">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
            {{ $filters['year'] ? 'SMS class of '.$filters['year'] : 'Send SMS' }}
        </a>
        @endcan
        <a :href="exportUrl()" href="{{ route('admin.alumni.directory.export.excel', request()->except('page', '_partial')) }}" class="ax-tb" title="Exports the alumni that match the current filters (up to 2,000)">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
            Export
        </a>
        @can('manage_alumni')
        <a href="{{ route('admin.alumni.import.index') }}" class="ax-tb">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
            Import
        </a>
        <a href="{{ route('admin.alumni.directory.create') }}" class="ax-tb ax-tb-primary">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
            Add alumni
        </a>
        @endcan
    </div>
</div>

{{-- ── Quick views ── --}}
<nav class="ax-views" aria-label="Quick views">
    @foreach($views as $key => $label)
    <a href="{{ $keep(['view' => $key]) }}" class="ax-view {{ $filters['view'] === $key ? 'on' : '' }}">
        {{ $label }} <b>{{ number_format($viewCounts[$key] ?? 0) }}</b>
    </a>
    @endforeach
    @if($stats['removal_requests'] || $filters['removal'])
    <a href="{{ $filters['removal'] ? $keep([], ['removal']) : $keep(['removal' => 1]) }}" class="ax-view {{ $filters['removal'] ? 'on' : 'warn' }}">
        Asked for removal <b>{{ number_format($stats['removal_requests']) }}</b>
    </a>
    @endif
</nav>

<div class="ax-card" style="overflow:hidden">
    {{-- ── Filters ── --}}
    <form method="GET" action="{{ route('admin.alumni.directory.index') }}" class="ax-bar" x-ref="form" @submit.prevent="submitFilters()">
        <input type="hidden" name="view" value="{{ $filters['view'] }}">
        @if($filters['removal'])<input type="hidden" name="removal" value="1">@endif
        <input type="hidden" name="per" value="{{ $perPage }}">

        <label class="ax-in">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
            <input type="search" name="search" x-ref="q" x-model="q" @input="searchSoon()" @keydown.escape="q=''; searchNow()"
                   placeholder="Search alumni…" title="Searches name, index number, phone, email and employer" autocomplete="off" spellcheck="false" aria-label="Search alumni">
            <span class="ax-in-k" x-show="!q">/</span>
        </label>

        <select name="year" class="ax-sel {{ $filters['year'] ? 'on' : '' }}" @change="submitFilters()" aria-label="Class">
            <option value="">All classes</option>
            @foreach($years as $y => $n)
            <option value="{{ $y }}" @selected((string) $filters['year'] === (string) $y)>Class of {{ $y }} ({{ $n }})</option>
            @endforeach
        </select>

        @if($programmes->isNotEmpty())
        <select name="program" class="ax-sel {{ $filters['program'] ? 'on' : '' }}" @change="submitFilters()" aria-label="Programme">
            <option value="">All programmes</option>
            @foreach($programmes as $p)
            <option value="{{ $p }}" @selected($filters['program'] === $p)>{{ $p }}</option>
            @endforeach
        </select>
        @endif

        @if($industries->isNotEmpty())
        <select name="industry" class="ax-sel {{ $filters['industry'] ? 'on' : '' }}" @change="submitFilters()" aria-label="Industry">
            <option value="">All industries</option>
            @foreach($industries as $i)
            <option value="{{ $i }}" @selected($filters['industry'] === $i)>{{ $i }}</option>
            @endforeach
        </select>
        @endif

        <select name="sort" class="ax-sel" @change="submitFilters()" aria-label="Sort">
            @foreach($sorts as $k => $label)
            <option value="{{ $k }}" @selected($filters['sort'] === $k)>{{ $label }}</option>
            @endforeach
        </select>

        <div class="ax-seg" role="group" aria-label="Layout">
            <button type="button" :class="layout==='table' && 'on'" @click="setLayout('table')" title="Table">
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
            </button>
            <button type="button" :class="layout==='cards' && 'on'" @click="setLayout('cards')" title="Cards">
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 5a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1H5a1 1 0 01-1-1V5zM14 5a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1h-4a1 1 0 01-1-1V5zM4 15a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1H5a1 1 0 01-1-1v-4zM14 15a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1h-4a1 1 0 01-1-1v-4z"/></svg>
            </button>
        </div>
    </form>

    @if($chips)
    <div class="ax-chips">
        @foreach($chips as $key => $label)
        <span class="ax-chip">{{ $label }}
            <a href="{{ $keep([], [$key]) }}" aria-label="Remove filter"><svg width="10" height="10" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg></a>
        </span>
        @endforeach
        <a href="{{ route('admin.alumni.directory.index') }}" class="ax-clearall">Clear all</a>
    </div>
    @endif

    {{-- ── Results (replaced in place by instant search and paging) ── --}}
    <div x-ref="results" :class="busy && 'ax-busy'" @click="pageLink($event)">
        @include('admin.alumni.directory._results')
    </div>
</div>

{{-- ── Selection bar ── --}}
<div class="ax-bulk" x-show="count() > 0" x-cloak x-transition>
    <span><b x-text="count()"></b> selected</span>
    <button type="button" @click="copyPhones()">
        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
        Copy phone numbers
    </button>
    <a :href="exportSelectedUrl()">
        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
        Export selected
    </a>
    <button type="button" @click="picked = {}" title="Clear selection">
        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
    </button>
</div>
<div class="ax-toast" x-show="toast" x-cloak x-transition x-text="toast"></div>

</div>

<script>
function axDirectory() {
    return {
        q: @js($filters['search']),
        layout: 'table',
        picked: {},
        busy: false,
        toast: '',
        timer: null,
        baseUrl: @js(route('admin.alumni.directory.index')),
        exportBase: @js(route('admin.alumni.directory.export.excel')),

        boot() {
            try { this.layout = localStorage.getItem('ax-dir-layout') || 'table'; } catch (e) {}
        },
        hotkey(e) {
            const tag = document.activeElement?.tagName;
            if (e.key === '/' && !['INPUT', 'TEXTAREA', 'SELECT'].includes(tag)) { e.preventDefault(); this.$refs.q.focus(); }
        },
        setLayout(v) { this.layout = v; try { localStorage.setItem('ax-dir-layout', v); } catch (e) {} },

        params() {
            const p = new URLSearchParams(new FormData(this.$refs.form));
            for (const [k, v] of [...p.entries()]) if (!v) p.delete(k);
            return p;
        },
        submitFilters() { window.location = this.baseUrl + '?' + this.params().toString(); },
        searchSoon() { clearTimeout(this.timer); this.timer = setTimeout(() => this.searchNow(), 260); },
        searchNow() { clearTimeout(this.timer); this.load(this.baseUrl + '?' + this.params().toString()); },

        async load(url) {
            this.busy = true;
            const u = new URL(url, window.location.origin);
            u.searchParams.delete('_partial');
            const fetchUrl = new URL(u); fetchUrl.searchParams.set('_partial', '1');
            try {
                const res = await fetch(fetchUrl, { headers: { 'Accept': 'text/html' } });
                if (res.ok) {
                    this.$refs.results.innerHTML = await res.text();
                    history.replaceState(null, '', u.pathname + u.search);
                }
            } catch (e) {}
            this.busy = false;
        },
        pageLink(e) {
            const a = e.target.closest('.ax-pager nav a[href]');
            if (!a) return;
            e.preventDefault();
            this.load(a.href);
            this.$refs.results.scrollIntoView({ behavior: 'smooth', block: 'start' });
        },
        setPer(n) {
            const u = new URL(window.location.href);
            u.searchParams.set('per', n); u.searchParams.delete('page');
            this.$refs.form.querySelector('[name=per]').value = n;
            this.load(u.toString());
        },
        exportUrl() { return this.exportBase + '?' + this.params().toString(); },

        // Selection (kept across pages and searches)
        pageItems() {
            const el = this.$refs.results.querySelector('[data-page-items]');
            try { return el ? JSON.parse(el.textContent) : []; } catch (e) { return []; }
        },
        toggle(id, phone, on) { if (on) this.picked[id] = phone || ''; else delete this.picked[id]; },
        count() { return Object.keys(this.picked).length; },
        pageAllSelected() { const items = this.pageItems(); return items.length > 0 && items.every(i => this.picked[i.id] !== undefined); },
        selectPage(on) { this.pageItems().forEach(i => this.toggle(i.id, i.phone, on)); },
        exportSelectedUrl() {
            const p = new URLSearchParams();
            Object.keys(this.picked).forEach(id => p.append('ids[]', id));
            return this.exportBase + '?' + p.toString();
        },
        async copyPhones() {
            const phones = [...new Set(Object.values(this.picked).filter(Boolean))];
            if (!phones.length) { this.flash('None of the selected alumni has a phone number.'); return; }
            try { await navigator.clipboard.writeText(phones.join(', ')); this.flash(phones.length + ' phone numbers copied'); }
            catch (e) { window.prompt('Copy these numbers:', phones.join(', ')); }
        },
        flash(msg) { this.toast = msg; setTimeout(() => this.toast = '', 2200); },
    };
}
</script>
@endsection
