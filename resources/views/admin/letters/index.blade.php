@extends('layouts.app')
@section('page_title', 'Letters & Correspondence')

@section('breadcrumb')
    <span class="text-gray-700 dark:text-gray-300">Letters</span>
@endsection

@php
    $canManage = auth()->user()->can('manage_letters');
    $statusMeta = [
        'received'     => 'Received',
        'under_review' => 'Under review',
        'responded'    => 'Responded',
        'approved'     => 'Approved',
        'rejected'     => 'Rejected',
        'archived'     => 'Archived',
    ];
    $allowedStatuses = $fullStatusRights
        ? array_keys($statusMeta)
        : ['received', 'under_review', 'archived'];

    // ── 14-day intake sparkline (server-rendered SVG) ──
    $spark   = collect($intake);
    $sparkMax = max(1, (int) $spark->max('count'));
    $sw = 132; $sh = 34; $step = $sw / max(1, $spark->count() - 1);
    $pts = $spark->values()->map(fn ($d, $i) => [round($i * $step, 1), round($sh - 3 - ($d['count'] / $sparkMax) * ($sh - 8), 1), $d]);
    $line = $pts->map(fn ($p) => $p[0] . ',' . $p[1])->implode(' ');
    $area = '0,' . $sh . ' ' . $line . ' ' . $sw . ',' . $sh;
    $thisWeek = $spark->slice(7)->sum('count');
    $lastWeek = $spark->slice(0, 7)->sum('count');
    $trend = $lastWeek > 0 ? round(($thisWeek - $lastWeek) / $lastWeek * 100) : null;

    $avgLabel = $avgResponse === null ? '—'
        : ($avgResponse < 24 ? rtrim(rtrim(number_format($avgResponse, 1), '0'), '.') . ' h'
                             : rtrim(rtrim(number_format($avgResponse / 24, 1), '0'), '.') . ' d');
@endphp

@include('admin.letters._styles')

@section('content')
<div class="lx" x-data="letterDesk()" @keydown.window="hotkey($event)">

    {{-- ═══ HEADER ═══════════════════════════════════════════════════════ --}}
    <header class="lx-head">
        <div>
            <div class="lx-eyebrow">Correspondence desk</div>
            <h1 class="lx-title">Letters</h1>
            <div class="lx-summary">
                <span class="lx-pulse" :class="{ ok: counts.overdue === 0 && counts.urgent === 0 }"></span>
                <span x-text="summary"></span>
            </div>
        </div>
        <div class="lx-actions">
            <button type="button" class="lx-btn" @click="help = true" title="Keyboard shortcuts">
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><rect x="2" y="6" width="20" height="12" rx="2"/><path stroke-linecap="round" d="M6 10h.01M10 10h.01M14 10h.01M18 10h.01M8 14h8"/></svg>
                Shortcuts
            </button>
            <a href="{{ route('admin.letters.analytics') }}" class="lx-btn">
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 3v18h18M7 15l4-4 3 3 5-6"/></svg>
                Reports
            </a>
            <a href="{{ route('admin.letters.templates.index') }}" class="lx-btn">
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                Templates
            </a>
            @can('manage_letters')
            <a href="{{ route('admin.letters.settings') }}" class="lx-btn" title="Letter settings">
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10.3 4.3c.4-1.7 3-1.7 3.4 0a1.7 1.7 0 002.6 1.1c1.5-.9 3.3.8 2.4 2.4a1.7 1.7 0 001 2.5c1.8.5 1.8 3 0 3.5a1.7 1.7 0 00-1 2.5c.9 1.5-.9 3.3-2.4 2.4a1.7 1.7 0 00-2.6 1c-.4 1.8-3 1.8-3.4 0a1.7 1.7 0 00-2.6-1c-1.5.9-3.3-.9-2.4-2.4a1.7 1.7 0 00-1-2.5c-1.8-.5-1.8-3 0-3.5a1.7 1.7 0 001-2.5c-.9-1.6.9-3.3 2.4-2.4 1 .6 2.3.1 2.6-1.1z"/><circle cx="12" cy="12" r="3"/></svg>
                Settings
            </a>
            @endcan
            @if($canManage)
            <a href="{{ route('admin.letters.create') }}" class="lx-btn lx-btn-primary">
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" d="M12 5v14M5 12h14"/></svg>
                Log letter <span class="lx-kbd">N</span>
            </a>
            @endif
        </div>
    </header>

    {{-- ═══ KPI TILES ═══════════════════════════════════════════════════ --}}
    <section class="lx-kpis" aria-label="Letter statistics">
        <button type="button" class="lx-kpi" :class="{ 'is-on': smart === 'inbox' }" @click="setSmart('inbox')">
            <div class="lx-kpi-label">
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"/></svg>
                Open
            </div>
            <div class="lx-kpi-value" x-text="counts.inbox"></div>
            <div class="lx-kpi-foot"><span x-text="counts.all"></span> letters in total</div>
        </button>
        <button type="button" class="lx-kpi" :class="{ 'is-on': smart === 'overdue', 'tone-red': counts.overdue > 0 }" @click="setSmart('overdue')">
            <div class="lx-kpi-label">
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>
                Past SLA
            </div>
            <div class="lx-kpi-value" x-text="counts.overdue"></div>
            <div class="lx-kpi-foot" x-text="counts.overdue ? 'Reply deadline missed' : 'Nothing late'"></div>
        </button>
        <button type="button" class="lx-kpi" :class="{ 'is-on': smart === 'due', 'tone-amber': counts.due > 0 }" @click="setSmart('due')">
            <div class="lx-kpi-label">
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><path stroke-linecap="round" d="M12 7v5l3 2"/></svg>
                Due in 48 h
            </div>
            <div class="lx-kpi-value" x-text="counts.due"></div>
            <div class="lx-kpi-foot">Reply soon to stay on time</div>
        </button>
        <button type="button" class="lx-kpi" :class="{ 'is-on': smart === 'unassigned', 'tone-amber': counts.unassigned > 0 }" @click="setSmart('unassigned')">
            <div class="lx-kpi-label">
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M16 21v-2a4 4 0 00-4-4H6a4 4 0 00-4 4v2M9 11a4 4 0 100-8 4 4 0 000 8zM19 8v6M22 11h-6"/></svg>
                Unassigned
            </div>
            <div class="lx-kpi-value" x-text="counts.unassigned"></div>
            <div class="lx-kpi-foot">Open letters with no owner</div>
        </button>
        <div class="lx-kpi">
            <div class="lx-kpi-label">
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6"/></svg>
                Avg. response
            </div>
            <div class="lx-kpi-value">{{ $avgLabel }}</div>
            <div class="lx-kpi-foot">Logged → responded, last 90 days</div>
        </div>
        <div class="lx-kpi">
            <div class="lx-kpi-label">
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                Received · 7 days
            </div>
            <div class="lx-kpi-value">{{ $thisWeek }}</div>
            <div class="lx-kpi-foot">
                @if($trend === null)
                    14-day intake
                @else
                    <span class="lx-trend {{ $trend > 0 ? 'up' : 'down' }}">{{ $trend > 0 ? '▲' : ($trend < 0 ? '▼' : '■') }} {{ abs($trend) }}%</span> vs prior week
                @endif
            </div>
            <svg class="lx-kpi-spark" width="{{ $sw }}" height="{{ $sh }}" viewBox="0 0 {{ $sw }} {{ $sh }}" role="img"
                 aria-label="Letters received per day over the last 14 days">
                <polygon points="{{ $area }}" fill="var(--lx-accent)" opacity=".10"/>
                <polyline points="{{ $line }}" fill="none" stroke="var(--lx-accent)" stroke-width="2" stroke-linejoin="round" stroke-linecap="round"/>
                @foreach($pts as $p)
                <g>
                    <title>{{ $p[2]['label'] }}: {{ $p[2]['count'] }} {{ \Illuminate\Support\Str::plural('letter', $p[2]['count']) }}</title>
                    <rect x="{{ max(0, $p[0] - $step / 2) }}" y="0" width="{{ $step }}" height="{{ $sh }}" fill="transparent"/>
                    @if($loop->last)<circle cx="{{ $p[0] }}" cy="{{ $p[1] }}" r="3" fill="var(--lx-accent)" stroke="var(--lx-surface)" stroke-width="2"/>@endif
                </g>
                @endforeach
            </svg>
        </div>
    </section>

    {{-- ═══ NEEDS ATTENTION ═════════════════════════════════════════════ --}}
    <section class="lx-card lx-attn" x-show="attention.length" x-cloak>
        <div class="lx-attn-head">
            <div class="lx-attn-title">
                <svg fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M11.3 1.046A1 1 0 0112 2v5h4a1 1 0 01.82 1.573l-7 10A1 1 0 018 18v-5H4a1 1 0 01-.82-1.573l7-10a1 1 0 011.12-.38z" clip-rule="evenodd"/></svg>
                Needs attention
                <span style="font-weight:500;color:var(--lx-faint)">· ranked by urgency, deadline and ownership</span>
            </div>
            <button type="button" class="lx-linkbtn" @click="setSmart('inbox'); sort='smart'">See all open →</button>
        </div>
        <div class="lx-attn-grid">
            <template x-for="l in attention" :key="'a'+l.id">
                <button type="button" class="lx-attn-item" @click="openPreview(l)">
                    <div style="display:flex;gap:5px;flex-wrap:wrap">
                        <template x-for="r in reasons(l)" :key="r.t">
                            <span class="lx-pill" :class="r.c" x-text="r.t"></span>
                        </template>
                    </div>
                    <div class="lx-attn-subj" x-text="l.subject"></div>
                    <div class="lx-attn-meta" x-text="l.sender + ' · ' + l.ref"></div>
                </button>
            </template>
        </div>
    </section>

    {{-- ═══ WORKSPACE ═══════════════════════════════════════════════════ --}}
    <div class="lx-work">

        {{-- Sidebar: smart views + categories --}}
        <nav class="lx-card lx-side" aria-label="Letter views">
            <div class="lx-side-title">Views</div>
            <template x-for="v in views" :key="v.key">
                <button type="button" class="lx-nav" :class="{ 'is-on': smart === v.key }" @click="setSmart(v.key)">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" :d="v.icon"/></svg>
                    <span x-text="v.label"></span>
                    <span class="lx-nav-count" :class="{ hot: v.hot && counts[v.key] > 0 }" x-text="counts[v.key] || ''"></span>
                </button>
            </template>

            <div class="lx-side-sec">
                <div class="lx-side-title">Categories</div>
                <template x-for="c in categoryList" :key="c.key">
                    <button type="button" class="lx-nav" :class="{ 'is-on': fCategory === c.key }"
                            @click="fCategory = (fCategory === c.key ? '' : c.key)">
                        <span class="lx-dot" :style="'background:' + c.color"></span>
                        <span x-text="c.label"></span>
                        <span class="lx-nav-count" x-text="c.count"></span>
                    </button>
                </template>
                <p x-show="!categoryList.length" style="font-size:12px;color:var(--lx-faint);padding:4px 10px">No letters yet</p>
            </div>
        </nav>

        {{-- Main panel --}}
        <section class="lx-card lx-main">
            <div class="lx-tools">
                <label class="lx-search">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="7"/><path stroke-linecap="round" d="m20 20-3.5-3.5"/></svg>
                    <input type="search" x-ref="search" x-model.debounce.150ms="q" placeholder="Search subject, sender, reference, phone…" aria-label="Search letters">
                    <span class="lx-kbd" x-show="!q">/</span>
                </label>
                <select class="lx-select" :class="{ 'is-set': fType }" x-model="fType" aria-label="Type">
                    <option value="">All types</option>
                    <option value="incoming">Incoming</option>
                    <option value="outgoing">Outgoing</option>
                    <option value="internal">Internal</option>
                </select>
                <select class="lx-select" :class="{ 'is-set': fPriority }" x-model="fPriority" aria-label="Priority">
                    <option value="">Any priority</option>
                    <option value="urgent">Urgent</option>
                    <option value="high">High</option>
                    <option value="normal">Normal</option>
                    <option value="low">Low</option>
                </select>
                <select class="lx-select" :class="{ 'is-set': fAssignee }" x-model="fAssignee" aria-label="Assignee">
                    <option value="">Anyone</option>
                    <option value="none">Unassigned</option>
                    @foreach($users as $u)
                    <option value="{{ $u->id }}">{{ $u->name }}</option>
                    @endforeach
                </select>
                <select class="lx-select" x-model="sort" aria-label="Sort" x-show="view === 'list'">
                    <option value="smart">Sort: Smart priority</option>
                    <option value="newest">Sort: Newest</option>
                    <option value="oldest">Sort: Oldest</option>
                    <option value="due">Sort: Deadline</option>
                    <option value="sender">Sort: Sender A–Z</option>
                </select>
                <div class="lx-seg" role="tablist" aria-label="Layout">
                    <button type="button" :class="{ 'is-on': view === 'list' }" @click="view = 'list'" title="List (B to toggle)">
                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/></svg>List
                    </button>
                    <button type="button" :class="{ 'is-on': view === 'board' }" @click="view = 'board'" title="Board (B to toggle)">
                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="18" rx="1.5"/><rect x="14" y="3" width="7" height="11" rx="1.5"/></svg>Board
                    </button>
                </div>
            </div>

            {{-- Active filter chips --}}
            <div class="lx-chips" x-show="hasFilters" x-cloak>
                <template x-if="q"><span class="lx-chip">“<span x-text="q"></span>”<button type="button" @click="q=''" aria-label="Clear search">✕</button></span></template>
                <template x-if="fType"><span class="lx-chip" style="text-transform:capitalize"><span x-text="fType"></span><button type="button" @click="fType=''" aria-label="Clear type">✕</button></span></template>
                <template x-if="fPriority"><span class="lx-chip" style="text-transform:capitalize"><span x-text="fPriority + ' priority'"></span><button type="button" @click="fPriority=''" aria-label="Clear priority">✕</button></span></template>
                <template x-if="fCategory"><span class="lx-chip"><span x-text="categories[fCategory] || fCategory"></span><button type="button" @click="fCategory=''" aria-label="Clear category">✕</button></span></template>
                <template x-if="fAssignee"><span class="lx-chip"><span x-text="fAssignee === 'none' ? 'Unassigned' : (userName(fAssignee))"></span><button type="button" @click="fAssignee=''" aria-label="Clear assignee">✕</button></span></template>
                <button type="button" class="lx-linkbtn" @click="clearFilters()">Clear all</button>
            </div>

            {{-- ── LIST ── --}}
            <div x-show="view === 'list'">
                @if($canManage)
                <div class="lx-group" style="position:static;text-transform:none;letter-spacing:0;font-size:12px;font-weight:600" x-show="visible.length">
                    <label style="display:flex;align-items:center;gap:10px;cursor:pointer">
                        <input type="checkbox" class="lx-check" :checked="allChecked" x-effect="$el.indeterminate = someChecked" @change="toggleAll($event.target.checked)">
                        <span x-text="selected.length ? selected.length + ' selected' : 'Select all ' + visible.length"></span>
                    </label>
                    <span x-text="viewLabel"></span>
                </div>
                @endif

                <template x-for="g in groups" :key="g.key">
                    <div>
                        <div class="lx-group" x-show="g.label">
                            <span x-text="g.label"></span><span x-text="g.items.length"></span>
                        </div>
                        <template x-for="l in g.items" :key="l.id">
                            <div class="lx-row" :id="'lx-row-' + l.id"
                                 :class="{ 'is-active': active && active.id === l.id && drawer, 'is-sel': selected.includes(l.id), 'is-unread': l.status === 'received' }"
                                 @click="focusRow(l); openPreview(l)">
                                @if($canManage)
                                <input type="checkbox" class="lx-check" :value="l.id" x-model.number="selected" @click.stop aria-label="Select letter">
                                @else
                                <span></span>
                                @endif
                                <div class="lx-ava" :style="'background:' + avatarColor(l.sender)" x-text="initials(l.sender)"></div>

                                <div style="min-width:0">
                                    <div class="lx-line1">
                                        <span class="lx-sender" x-text="l.sender"></span>
                                        <span style="text-transform:capitalize" x-text="l.senderType"></span>
                                        <span class="lx-ref" x-text="l.ref"></span>
                                    </div>
                                    <div class="lx-subj">
                                        <template x-if="l.confidential"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 118 0v4"/></svg></template>
                                        <span style="overflow:hidden;text-overflow:ellipsis" x-text="l.subject"></span>
                                        <template x-if="l.files"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" d="M21.44 11.05l-9.19 9.19a6 6 0 01-8.49-8.49l9.19-9.19a4 4 0 015.66 5.66l-9.2 9.19a2 2 0 01-2.83-2.83l8.49-8.48"/></svg></template>
                                    </div>
                                    <div class="lx-snip" x-text="l.confidential ? 'Confidential — open to read' : (l.snippet || 'No description')"></div>
                                    <div class="lx-tags">
                                        <span class="lx-pill" :class="'lx-st-' + l.status"><span class="lx-dot"></span><span x-text="statusLabel(l.status)"></span></span>
                                        <template x-if="l.priority === 'urgent' || l.priority === 'high'">
                                            <span class="lx-pill" :class="'lx-pr-' + l.priority" style="text-transform:capitalize" x-text="l.priority"></span>
                                        </template>
                                        <span class="lx-pill lx-tag" x-text="l.categoryLbl"></span>
                                        <span class="lx-pill lx-tag" style="text-transform:capitalize" x-text="l.type"></span>
                                        <span class="lx-pill lx-tag lx-mobile-meta" style="display:none" :class="sla(l).tone" x-text="sla(l).text"></span>
                                    </div>
                                </div>

                                <div class="lx-col-sla">
                                    <div class="lx-sla-text" :class="sla(l).tone">
                                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><circle cx="12" cy="12" r="9"/><path stroke-linecap="round" d="M12 7v5l3 2"/></svg>
                                        <span x-text="sla(l).text"></span>
                                    </div>
                                    <template x-if="sla(l).pct !== null">
                                        <div class="lx-sla-bar"><span :style="'width:' + sla(l).pct + '%;background:' + sla(l).color"></span></div>
                                    </template>
                                    <div class="lx-sla-sub" x-text="sla(l).sub"></div>
                                </div>

                                <div class="lx-col-end">
                                    <span class="lx-date" x-text="shortDate(l.received)"></span>
                                    <span class="lx-mini-ava" :class="{ empty: !l.assignee }" :title="l.assignee ? 'Assigned to ' + l.assignee : 'Unassigned'"
                                          :style="l.assignee ? 'background:' + avatarColor(l.assignee) : ''"
                                          x-text="l.assignee ? initials(l.assignee) : '+'"></span>
                                </div>

                                <div class="lx-hover-acts" @click.stop>
                                    @if($canManage)
                                    <template x-if="nextStatus(l)">
                                        <button type="button" class="lx-icon-btn" :title="'Move to ' + statusLabel(nextStatus(l))" @click="changeStatus(l, nextStatus(l))">
                                            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14M13 6l6 6-6 6"/></svg>
                                        </button>
                                    </template>
                                    @endif
                                    <button type="button" class="lx-icon-btn" title="Quick preview" @click="focusRow(l); openPreview(l)">
                                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M2.46 12C3.73 7.94 7.52 5 12 5s8.27 2.94 9.54 7c-1.27 4.06-5.06 7-9.54 7s-8.27-2.94-9.54-7z"/><circle cx="12" cy="12" r="3"/></svg>
                                    </button>
                                    <a class="lx-icon-btn" :href="l.url" title="Open letter">
                                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M14 4h6v6M20 4l-9 9M19 14v5a1 1 0 01-1 1H5a1 1 0 01-1-1V6a1 1 0 011-1h5"/></svg>
                                    </a>
                                </div>
                            </div>
                        </template>
                    </div>
                </template>

                <button type="button" class="lx-more" x-show="filtered.length > limit" @click="limit += 60"
                        x-text="'Show ' + Math.min(60, filtered.length - limit) + ' more of ' + (filtered.length - limit) + ' remaining'"></button>
            </div>

            {{-- ── BOARD ── --}}
            <div x-show="view === 'board'" x-cloak>
                <div class="lx-board">
                    <template x-for="col in board" :key="col.key">
                        <div class="lx-colm"
                             :class="{ 'is-over': dragOver === col.key, 'is-blocked': dragId && !allowed.includes(col.key) }"
                             @dragover.prevent="dragOver = col.key" @dragleave="dragOver = (dragOver === col.key ? null : dragOver)"
                             @drop.prevent="dropOn(col.key)">
                            <div class="lx-colm-head">
                                <span class="lx-pill" :class="'lx-st-' + col.key" style="padding:0 4px;height:auto;background:transparent"><span class="lx-dot"></span></span>
                                <span x-text="col.label"></span>
                                <span class="lx-colm-count" x-text="col.items.length"></span>
                            </div>
                            <div class="lx-colm-body">
                                <template x-for="l in col.items.slice(0, 80)" :key="'b'+l.id">
                                    <div class="lx-bcard" draggable="{{ $canManage ? 'true' : 'false' }}"
                                         :class="{ 'is-drag': dragId === l.id, 'edge-red': l.overdue || l.priority === 'urgent', 'edge-amber': !l.overdue && l.priority === 'high' }"
                                         @dragstart="dragId = l.id; $event.dataTransfer.effectAllowed = 'move'"
                                         @dragend="dragId = null; dragOver = null"
                                         @click="openPreview(l)">
                                        <div class="lx-line1" style="justify-content:space-between">
                                            <span class="lx-ref" x-text="l.ref"></span>
                                            <span class="lx-date" x-text="shortDate(l.received)"></span>
                                        </div>
                                        <div class="lx-bcard-subj" x-text="l.subject"></div>
                                        <div class="lx-bcard-foot">
                                            <span style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap" x-text="l.sender"></span>
                                            <span style="display:flex;align-items:center;gap:6px;flex-shrink:0">
                                                <span :class="sla(l).tone" style="font-weight:650" x-text="l.open && l.sla ? sla(l).text : ''"></span>
                                                <span class="lx-mini-ava" style="width:22px;height:22px;font-size:9.5px" :class="{ empty: !l.assignee }"
                                                      :style="l.assignee ? 'background:' + avatarColor(l.assignee) : ''"
                                                      x-text="l.assignee ? initials(l.assignee) : '+'"></span>
                                            </span>
                                        </div>
                                    </div>
                                </template>
                                <div class="lx-drop-hint" x-show="!col.items.length">
                                    {{ $canManage ? 'Drop a letter here' : 'Nothing here' }}
                                </div>
                            </div>
                        </div>
                    </template>
                </div>
            </div>

            {{-- Empty states --}}
            <div class="lx-empty" x-show="!filtered.length && view === 'list'" x-cloak>
                <div class="lx-empty-ico">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                </div>
                <template x-if="!all.length">
                    <div>
                        <p style="font-size:15px;font-weight:700;color:var(--lx-text);margin:0">No letters logged yet</p>
                        <p style="font-size:13px;margin:6px 0 16px">Log incoming correspondence and the desk will track deadlines, owners and replies.</p>
                        @if($canManage)<a href="{{ route('admin.letters.create') }}" class="lx-btn lx-btn-primary">Log your first letter</a>@endif
                    </div>
                </template>
                <template x-if="all.length">
                    <div>
                        <p style="font-size:15px;font-weight:700;color:var(--lx-text);margin:0" x-text="smart === 'overdue' && !hasFilters ? 'Nothing is past its deadline 🎉' : 'No letters match'"></p>
                        <p style="font-size:13px;margin:6px 0 14px" x-text="hasFilters ? 'Try removing a filter or changing your search.' : 'This view is empty right now.'"></p>
                        <button type="button" class="lx-btn" @click="clearFilters(); setSmart('all')">Show all letters</button>
                    </div>
                </template>
            </div>

            <div class="lx-foot" x-show="all.length && view === 'list'">
                <span>Showing <strong x-text="Math.min(limit, filtered.length)"></strong> of <strong x-text="filtered.length"></strong> · <span x-text="viewLabel"></span></span>
                <span style="display:flex;gap:10px;align-items:center">
                    <span><span class="lx-kbd">J</span> <span class="lx-kbd">K</span> move</span>
                    <span><span class="lx-kbd">↵</span> preview</span>
                    <span><span class="lx-kbd">O</span> open</span>
                </span>
            </div>
        </section>
    </div>

    {{-- ═══ PREVIEW DRAWER ══════════════════════════════════════════════ --}}
    <div class="lx-scrim" x-show="drawer" x-cloak @click="drawer = false"
         x-transition:enter="lx-tr" x-transition:enter-start="lx-fade" x-transition:leave="lx-tr" x-transition:leave-end="lx-fade"></div>
    <aside class="lx-drawer" x-show="drawer && active" x-cloak role="dialog" aria-modal="true" aria-label="Letter preview"
           x-transition:enter="lx-tr" x-transition:enter-start="lx-off" x-transition:leave="lx-tr" x-transition:leave-end="lx-off">
        <template x-if="active">
            <div style="display:flex;flex-direction:column;height:100%">
                <div class="lx-drawer-head">
                    <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap">
                        <span class="lx-ref" x-text="active.ref"></span>
                        <span class="lx-pill" :class="'lx-st-' + active.status"><span class="lx-dot"></span><span x-text="statusLabel(active.status)"></span></span>
                        <template x-if="active.priority === 'urgent' || active.priority === 'high'">
                            <span class="lx-pill" :class="'lx-pr-' + active.priority" style="text-transform:capitalize" x-text="active.priority"></span>
                        </template>
                        <template x-if="active.confidential"><span class="lx-pill lx-conf">Confidential</span></template>
                        <span style="margin-left:auto;display:flex;gap:2px">
                            <button type="button" class="lx-icon-btn" title="Previous (K)" @click="step(-1, true)"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" d="m18 15-6-6-6 6"/></svg></button>
                            <button type="button" class="lx-icon-btn" title="Next (J)" @click="step(1, true)"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" d="m6 9 6 6 6-6"/></svg></button>
                            <button type="button" class="lx-icon-btn" title="Close (Esc)" @click="drawer = false"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" d="M6 6l12 12M18 6 6 18"/></svg></button>
                        </span>
                    </div>
                    <h2 class="lx-d-subj" x-text="active.subject"></h2>
                </div>

                <div class="lx-drawer-body">
                    <div class="lx-sender-card">
                        <div class="lx-ava" :style="'background:' + avatarColor(active.sender)" x-text="initials(active.sender)"></div>
                        <div style="min-width:0;flex:1">
                            <div style="font-weight:700;font-size:14px" x-text="active.sender"></div>
                            <div style="font-size:12px;color:var(--lx-muted);text-transform:capitalize" x-text="active.senderType + ' · ' + active.type"></div>
                            <div style="display:flex;gap:12px;flex-wrap:wrap;margin-top:4px">
                                <template x-if="active.phone">
                                    <a class="lx-contact" :href="'tel:' + active.phone"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.95.68l1.5 4.49a1 1 0 01-.5 1.21l-2.26 1.13a11.04 11.04 0 005.52 5.52l1.13-2.26a1 1 0 011.21-.5l4.49 1.5a1 1 0 01.68.95V19a2 2 0 01-2 2h-1C9.72 21 3 14.28 3 6V5z"/></svg><span x-text="active.phone"></span></a>
                                </template>
                                <template x-if="active.email">
                                    <a class="lx-contact" :href="'mailto:' + active.email"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg><span x-text="active.email"></span></a>
                                </template>
                            </div>
                        </div>
                    </div>

                    <div class="lx-sec-title">Summary</div>
                    <div class="lx-quote" x-text="active.confidential ? 'This letter is confidential. Open it to read the contents — your access will be logged.' : (active.snippet || 'No description was recorded for this letter.')"></div>

                    <dl class="lx-meta">
                        <div><dt>Received</dt><dd x-text="longDate(active.received)"></dd></div>
                        <div><dt>Reply deadline</dt><dd :class="sla(active).tone" x-text="active.sla ? sla(active).text : 'No SLA'"></dd></div>
                        <div><dt>Category</dt><dd x-text="active.categoryLbl"></dd></div>
                        <div><dt>Assigned to</dt><dd x-text="active.assignee || 'Unassigned'"></dd></div>
                        <div><dt>Attachments</dt><dd x-text="active.files ? active.files + ' file' + (active.files > 1 ? 's' : '') : 'None'"></dd></div>
                        <div><dt>Sender updates</dt><dd style="text-transform:capitalize" x-text="active.notify === 'none' ? 'Off' : (active.notify === 'both' ? 'SMS & email' : active.notify)"></dd></div>
                    </dl>

                    @if($canManage)
                    <div class="lx-sec-title">Move to</div>
                    <div class="lx-steps">
                        <template x-for="s in statusKeys" :key="'s'+s">
                            <button type="button" class="lx-step"
                                    :class="{ 'is-current': active.status === s, 'is-next': nextStatus(active) === s }"
                                    :disabled="active.status === s || !allowed.includes(s) || busy"
                                    :title="!allowed.includes(s) ? 'Only the head or school admin can set this status' : ''"
                                    @click="changeStatus(active, s)">
                                <span class="lx-dot" :class="'lx-st-' + s" style="width:7px;height:7px"></span>
                                <span x-text="statusLabel(s)"></span>
                            </button>
                        </template>
                    </div>
                    <p style="font-size:11.5px;color:var(--lx-faint);margin:8px 0 0" x-show="active.notify !== 'none'">
                        Moving to Responded, Approved or Rejected notifies the sender.
                    </p>
                    @endif
                </div>

                <div class="lx-drawer-foot">
                    <a :href="active.url" class="lx-btn lx-btn-primary" style="flex:1;justify-content:center">Open full letter <span class="lx-kbd">O</span></a>
                    @if($canManage)
                    <a :href="active.url.replace(/\/?$/, '') + '/edit'" class="lx-btn">Edit</a>
                    @endif
                </div>
            </div>
        </template>
    </aside>

    {{-- ═══ BULK BAR ════════════════════════════════════════════════════ --}}
    @if($canManage)
    <form method="POST" action="{{ route('admin.letters.bulk') }}" class="lx-bulk" x-show="selected.length" x-cloak
          x-transition:enter="lx-tr" x-transition:enter-start="lx-fade"
          @submit="if (bulkAction === 'assign' && !bulkAssignee) { $event.preventDefault(); window._toast && _toast('Choose who to assign to', 'warning'); }">
        @csrf
        <template x-for="id in selected" :key="'h'+id"><input type="hidden" name="letter_ids[]" :value="id"></template>
        <span class="lx-bulk-count" x-text="selected.length + ' selected'"></span>
        <select name="action" x-model="bulkAction" aria-label="Bulk action">
            <option value="assign">Assign to…</option>
            <option value="mark_urgent">Mark urgent</option>
            <option value="archive">Archive</option>
        </select>
        <select name="assigned_to" x-model="bulkAssignee" x-show="bulkAction === 'assign'" aria-label="Assignee">
            <option value="">Choose person</option>
            @foreach($users as $u)
            <option value="{{ $u->id }}">{{ $u->name }}</option>
            @endforeach
        </select>
        <button type="submit" class="lx-bulk-go">Apply</button>
        <button type="button" class="lx-bulk-x" @click="selected = []" title="Clear selection" aria-label="Clear selection">✕</button>
    </form>
    @endif

    {{-- ═══ SHORTCUT SHEET ══════════════════════════════════════════════ --}}
    <div class="lx-help" x-show="help" x-cloak @click.self="help = false">
        <div class="lx-card lx-help-card">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px">
                <strong style="font-size:15px">Keyboard shortcuts</strong>
                <button type="button" class="lx-icon-btn" @click="help = false" aria-label="Close">✕</button>
            </div>
            <div class="lx-help-row"><span>Search</span><span class="lx-kbd">/</span></div>
            <div class="lx-help-row"><span>Next / previous letter</span><span><span class="lx-kbd">J</span> <span class="lx-kbd">K</span></span></div>
            <div class="lx-help-row"><span>Preview selected letter</span><span class="lx-kbd">↵</span></div>
            <div class="lx-help-row"><span>Open full letter</span><span class="lx-kbd">O</span></div>
            @if($canManage)
            <div class="lx-help-row"><span>Select / deselect</span><span class="lx-kbd">X</span></div>
            <div class="lx-help-row"><span>Log a new letter</span><span class="lx-kbd">N</span></div>
            @endif
            <div class="lx-help-row"><span>Toggle list / board</span><span class="lx-kbd">B</span></div>
            <div class="lx-help-row"><span>Close panel · clear search</span><span class="lx-kbd">Esc</span></div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function letterDesk() {
    const ME        = {{ (int) auth()->id() }};
    const CSRF      = document.querySelector('meta[name=csrf-token]')?.content;
    const USERS     = @json($users->pluck('name', 'id'));
    const CATS      = @json($categories);
    const ALLOWED   = @json($allowedStatuses);
    const CAN_MANAGE = @json($canManage);
    const CREATE_URL = @json($canManage ? route('admin.letters.create') : null);
    const STATUS    = @json($statusMeta);
    const CLOSED    = ['responded', 'approved', 'rejected', 'archived'];
    const CAT_COLORS = { complaint:'#e11d48', inquiry:'#0284c7', request:'#7c3aed', notification:'#0891b2', disciplinary:'#ea580c', financial:'#059669', academic:'#2563eb', administrative:'#64748b', other:'#94a3b8' };
    const AVA = ['#0f766e','#1d4ed8','#7c3aed','#be185d','#b45309','#047857','#4338ca','#0e7490','#9333ea','#c2410c'];
    const H = 3600e3, D = 24 * H;

    // Getter memo kept outside Alpine's reactive proxy; the signature reads
    // every reactive dependency, so Alpine still re-renders when they change.
    const memo = {};
    const cached = (key, sig, fn) => {
        sig = sig.join('|');
        if (memo[key] && memo[key].sig === sig) return memo[key].val;
        return (memo[key] = { sig, val: fn() }).val;
    };

    const store = {
        get(k, d) { try { return localStorage.getItem('lx_' + k) ?? d; } catch (e) { return d; } },
        set(k, v) { try { localStorage.setItem('lx_' + k, v); } catch (e) {} },
    };

    return {
        all: @json($lettersJson),
        categories: CATS,
        statusKeys: Object.keys(STATUS),
        allowed: ALLOWED,
        now: Date.now(),
        view: store.get('view', 'list'),
        sort: store.get('sort', 'smart'),
        smart: store.get('smart', 'inbox'),
        q: '', fType: '', fPriority: '', fCategory: '', fAssignee: '',
        selected: [], limit: 60,
        active: null, cursor: -1, drawer: false, help: false, busy: false,
        dragId: null, dragOver: null, version: 0,
        bulkAction: 'assign', bulkAssignee: '',

        views: [
            { key:'inbox',        label:'Open',            icon:'M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-4l-2 3h-4l-2-3H4' },
            { key:'mine',         label:'Assigned to me',  icon:'M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2M12 11a4 4 0 100-8 4 4 0 000 8z' },
            { key:'unassigned',   label:'Unassigned',      icon:'M16 21v-2a4 4 0 00-4-4H6a4 4 0 00-4 4v2M9 11a4 4 0 100-8 4 4 0 000 8zM19 8v6M22 11h-6' },
            { key:'overdue',      label:'Past SLA',        icon:'M12 9v4m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z', hot:true },
            { key:'due',          label:'Due in 48 h',     icon:'M12 21a9 9 0 100-18 9 9 0 000 18zM12 7v5l3 2' },
            { key:'urgent',       label:'High & urgent',   icon:'M13 10V3L4 14h7v7l9-11h-7z' },
            { key:'confidential', label:'Confidential',    icon:'M5 11h14v10H5zM8 11V7a4 4 0 118 0v4' },
            { key:'closed',       label:'Resolved',        icon:'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z' },
            { key:'archived',     label:'Archived',        icon:'M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4' },
            { key:'all',          label:'All letters',     icon:'M4 6h16M4 12h16M4 18h16' },
        ],

        init() {
            ['view', 'sort', 'smart'].forEach(k => this.$watch(k, v => store.set(k, v)));
            ['q', 'fType', 'fPriority', 'fCategory', 'fAssignee', 'smart', 'sort'].forEach(k =>
                this.$watch(k, () => { this.limit = 60; this.cursor = -1; }));
            if (!this.views.some(v => v.key === this.smart)) this.smart = 'inbox';
            setInterval(() => { this.now = Date.now(); }, 60e3);
            // Deep link support: ?view=overdue
            const p = new URLSearchParams(location.search).get('view');
            if (p && this.views.some(v => v.key === p)) this.smart = p;
        },

        // ── Smart-view membership ──
        inView(l, key) {
            const sla = l.sla ? new Date(l.sla).getTime() : null;
            switch (key) {
                case 'inbox':        return l.open;
                case 'mine':         return l.open && Number(l.assigneeId) === ME;
                case 'unassigned':   return l.open && !l.assigneeId;
                case 'overdue':      return l.open && sla !== null && sla < this.now;
                case 'due':          return l.open && sla !== null && sla >= this.now && sla - this.now <= 48 * H;
                case 'urgent':       return l.open && (l.priority === 'urgent' || l.priority === 'high');
                case 'confidential': return l.confidential;
                case 'closed':       return ['responded', 'approved', 'rejected'].includes(l.status);
                case 'archived':     return l.status === 'archived';
                default:             return true;
            }
        },

        filterSig() { return [this.q, this.fType, this.fPriority, this.fCategory, this.fAssignee, this.version, this.now]; },

        get counts() { return cached('counts', [this.version, this.now], () => {
            const c = {};
            this.views.forEach(v => c[v.key] = 0);
            this.all.forEach(l => this.views.forEach(v => { if (this.inView(l, v.key)) c[v.key]++; }));
            return c;
        }); },

        get summary() {
            const c = this.counts;
            if (!c.all) return 'No correspondence yet.';
            const parts = [];
            if (c.overdue) parts.push(c.overdue + ' past deadline');
            if (c.due) parts.push(c.due + ' due within 48 hours');
            if (c.unassigned) parts.push(c.unassigned + ' without an owner');
            if (!parts.length) return c.inbox ? `${c.inbox} open, all on schedule.` : 'Inbox zero — every letter has been handled.';
            return `${c.inbox} open · ` + parts.join(' · ');
        },

        get viewLabel() { return (this.views.find(v => v.key === this.smart) || {}).label || 'All letters'; },

        get categoryList() { return cached('cats', [this.smart, this.version, this.now], () => {
            const base = this.all.filter(l => this.inView(l, this.smart));
            const m = {};
            base.forEach(l => { m[l.category] = (m[l.category] || 0) + 1; });
            return Object.keys(m).sort((a, b) => m[b] - m[a])
                .map(k => ({ key: k, label: CATS[k] || k, count: m[k], color: CAT_COLORS[k] || '#94a3b8' }));
        }); },

        get hasFilters() { return !!(this.q || this.fType || this.fPriority || this.fCategory || this.fAssignee); },

        // ── Filter + sort ──
        get filtered() { return cached('filtered', [...this.filterSig(), this.smart, this.sort], () => {
            const terms = this.q.trim().toLowerCase().split(/\s+/).filter(Boolean);
            const out = this.all.filter(l => {
                if (!this.inView(l, this.smart)) return false;
                if (this.fType && l.type !== this.fType) return false;
                if (this.fPriority && l.priority !== this.fPriority) return false;
                if (this.fCategory && l.category !== this.fCategory) return false;
                if (this.fAssignee === 'none' && l.assigneeId) return false;
                if (this.fAssignee && this.fAssignee !== 'none' && String(l.assigneeId) !== String(this.fAssignee)) return false;
                if (terms.length) {
                    const hay = [l.ref, l.subject, l.sender, l.snippet, l.phone, l.email, l.categoryLbl, l.assignee].join(' ').toLowerCase();
                    if (!terms.every(t => hay.includes(t))) return false;
                }
                return true;
            });
            const t = s => (s ? new Date(s).getTime() : 0);
            const by = {
                smart:  (a, b) => (b.open - a.open) || (this.urgency(b) - this.urgency(a)) || (t(a.sla) || 9e15) - (t(b.sla) || 9e15),
                newest: (a, b) => t(b.received) - t(a.received) || t(b.created) - t(a.created),
                oldest: (a, b) => t(a.received) - t(b.received) || t(a.created) - t(b.created),
                due:    (a, b) => (t(a.sla) || 9e15) - (t(b.sla) || 9e15),
                sender: (a, b) => a.sender.localeCompare(b.sender),
            }[this.sort] || (() => 0);
            return out.sort(by);
        }); },

        get visible() { return this.filtered.slice(0, this.limit); },

        get groups() {
            const items = this.visible;
            if (this.sort !== 'newest' && this.sort !== 'oldest') return [{ key: 'g', label: '', items }];
            const today = new Date(); today.setHours(0, 0, 0, 0);
            const t0 = today.getTime();
            const bucket = l => {
                const d = l.received ? new Date(l.received + 'T00:00:00').getTime() : 0;
                if (d >= t0) return 'Today';
                if (d >= t0 - D) return 'Yesterday';
                if (d >= t0 - 6 * D) return 'Earlier this week';
                if (d >= t0 - 30 * D) return 'Last 30 days';
                return 'Older';
            };
            const out = [];
            items.forEach(l => {
                const b = bucket(l);
                let g = out[out.length - 1];
                if (!g || g.label !== b) out.push(g = { key: b + out.length, label: b, items: [] });
                g.items.push(l);
            });
            return out;
        },

        get board() { return cached('board', this.filterSig(), () => {
            const items = this.all.filter(l => {
                if (this.fType && l.type !== this.fType) return false;
                if (this.fPriority && l.priority !== this.fPriority) return false;
                if (this.fCategory && l.category !== this.fCategory) return false;
                if (this.fAssignee === 'none' && l.assigneeId) return false;
                if (this.fAssignee && this.fAssignee !== 'none' && String(l.assigneeId) !== String(this.fAssignee)) return false;
                if (this.q) {
                    const hay = [l.ref, l.subject, l.sender, l.snippet].join(' ').toLowerCase();
                    if (!this.q.toLowerCase().split(/\s+/).filter(Boolean).every(t => hay.includes(t))) return false;
                }
                return true;
            }).sort((a, b) => this.urgency(b) - this.urgency(a));
            return this.statusKeys.map(k => ({ key: k, label: STATUS[k], items: items.filter(l => l.status === k) }));
        }); },

        get attention() { return cached('attn', [this.version, this.now], () => this.all.filter(l => l.open && this.reasons(l).length)
                .sort((a, b) => this.urgency(b) - this.urgency(a)).slice(0, 4)); },

        get allChecked()  { return this.visible.length > 0 && this.visible.every(l => this.selected.includes(l.id)); },
        get someChecked() { return this.selected.length > 0 && !this.allChecked; },

        // ── Scoring & labels ──
        urgency(l) {
            if (!l.open) return 0;
            let s = { urgent: 40, high: 30, normal: 20, low: 10 }[l.priority] || 10;
            if (l.sla) {
                const left = new Date(l.sla).getTime() - this.now;
                if (left < 0) s += 35 + Math.min(20, Math.floor(-left / D) * 2);
                else if (left < 24 * H) s += 25;
                else if (left < 48 * H) s += 15;
            }
            if (!l.assigneeId) s += 10;
            if (l.status === 'received') s += 5;
            return s;
        },

        reasons(l) {
            const r = [];
            if (l.sla) {
                const left = new Date(l.sla).getTime() - this.now;
                if (left < 0) r.push({ t: 'Overdue ' + this.dur(-left), c: 'lx-pr-urgent' });
                else if (left < 48 * H) r.push({ t: 'Due in ' + this.dur(left), c: 'lx-pr-high' });
            }
            if (l.priority === 'urgent') r.push({ t: 'Urgent', c: 'lx-pr-urgent' });
            if (!l.assigneeId && (r.length || l.priority === 'high')) r.push({ t: 'No owner', c: 'lx-tag' });
            return r;
        },

        sla(l) {
            if (!l.open) return { text: STATUS[l.status], tone: 'tone-muted', pct: null, sub: '', color: '' };
            if (!l.sla) return { text: 'No deadline', tone: 'tone-muted', pct: null, sub: 'Open ' + this.age(l), color: '' };
            const end = new Date(l.sla).getTime();
            const start = new Date(l.created || l.received).getTime();
            const left = end - this.now;
            const pct = Math.max(2, Math.min(100, Math.round((this.now - start) / Math.max(1, end - start) * 100)));
            if (left < 0) return { text: 'Overdue ' + this.dur(-left), tone: 'tone-red', pct: 100, color: '#ef4444', sub: 'Open ' + this.age(l) };
            if (left < 48 * H) return { text: 'Due in ' + this.dur(left), tone: 'tone-amber', pct, color: '#f59e0b', sub: 'Open ' + this.age(l) };
            return { text: 'Due in ' + this.dur(left), tone: 'tone-green', pct, color: '#10b981', sub: 'Open ' + this.age(l) };
        },

        dur(ms) {
            if (ms < H) return Math.max(1, Math.round(ms / 60e3)) + 'm';
            if (ms < D) return Math.round(ms / H) + 'h';
            return Math.round(ms / D) + 'd';
        },
        age(l) {
            const d = Math.floor((this.now - new Date((l.received || '') + 'T00:00:00').getTime()) / D);
            return d <= 0 ? 'today' : (d === 1 ? '1 day' : d + ' days');
        },
        shortDate(s) {
            if (!s) return '';
            const d = new Date(s + 'T00:00:00'), n = new Date();
            const same = d.toDateString() === n.toDateString();
            if (same) return 'Today';
            return d.toLocaleDateString('en-GB', d.getFullYear() === n.getFullYear() ? { day: 'numeric', month: 'short' } : { day: 'numeric', month: 'short', year: '2-digit' });
        },
        longDate(s) { return s ? new Date(s + 'T00:00:00').toLocaleDateString('en-GB', { weekday: 'short', day: 'numeric', month: 'long', year: 'numeric' }) : '—'; },
        statusLabel(s) { return STATUS[s] || s; },
        userName(id) { return USERS[id] || 'User #' + id; },
        initials(n) { return String(n || '?').trim().split(/\s+/).slice(0, 2).map(w => w[0]).join('').toUpperCase(); },
        avatarColor(n) { let h = 0; for (const ch of String(n || '')) h = (h * 31 + ch.charCodeAt(0)) >>> 0; return AVA[h % AVA.length]; },

        nextStatus(l) {
            const next = { received: 'under_review', under_review: 'responded', responded: 'archived', approved: 'archived', rejected: 'archived' }[l.status];
            if (next && ALLOWED.includes(next)) return next;
            if (l.status === 'under_review' && ALLOWED.includes('archived')) return 'archived';
            return null;
        },

        // ── Actions ──
        setSmart(k) { this.smart = k; this.fCategory = ''; },
        clearFilters() { this.q = ''; this.fType = ''; this.fPriority = ''; this.fCategory = ''; this.fAssignee = ''; },
        toggleAll(on) {
            const ids = this.visible.map(l => l.id);
            this.selected = on ? [...new Set([...this.selected, ...ids])] : this.selected.filter(id => !ids.includes(id));
        },
        focusRow(l) { this.cursor = this.visible.findIndex(x => x.id === l.id); this.active = l; },
        openPreview(l) { this.active = l; this.drawer = true; },

        step(dir, preview) {
            const list = this.visible;
            if (!list.length) return;
            this.cursor = Math.max(0, Math.min(list.length - 1, this.cursor + dir));
            this.active = list[this.cursor];
            if (preview) this.drawer = true;
            this.$nextTick(() => document.getElementById('lx-row-' + this.active.id)?.scrollIntoView({ block: 'nearest' }));
        },

        async changeStatus(l, status) {
            if (!CAN_MANAGE || !l || l.status === status || this.busy) return;
            if (!ALLOWED.includes(status)) { window._toast?.('Only the head or school admin can set “' + STATUS[status] + '”.', 'warning'); return; }
            if (l.notify !== 'none' && ['responded', 'approved', 'rejected'].includes(status) && window._showModal) {
                const ok = await window._showModal({
                    title: 'Move to ' + STATUS[status] + '?',
                    text: `${l.sender} will be notified by ${l.notify === 'both' ? 'SMS and email' : l.notify.toUpperCase()} about this update.`,
                    confirmText: 'Move & notify',
                });
                if (!ok) return;
            }
            const prev = { status: l.status, open: l.open };
            l.status = status; l.open = !CLOSED.includes(status);
            this.version++;
            this.busy = true;
            try {
                const res = await fetch(l.statusUrl, {
                    method: 'PATCH',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF, 'X-Requested-With': 'XMLHttpRequest' },
                    body: JSON.stringify({ status }),
                });
                if (!res.ok) throw new Error((await res.json().catch(() => ({}))).message || 'Request failed');
                window._toast?.(l.ref + ' moved to ' + STATUS[status], 'success');
            } catch (e) {
                Object.assign(l, prev);
                this.version++;
                window._toast?.('Could not update status: ' + e.message, 'error');
            } finally {
                this.busy = false;
            }
        },

        dropOn(status) {
            const l = this.all.find(x => x.id === this.dragId);
            this.dragOver = null; this.dragId = null;
            if (l) this.changeStatus(l, status);
        },

        hotkey(e) {
            const tag = (e.target.tagName || '').toLowerCase();
            const typing = ['input', 'textarea', 'select'].includes(tag) || e.target.isContentEditable;
            if (e.key === 'Escape') {
                if (this.help) { this.help = false; return; }
                if (this.drawer) { this.drawer = false; return; }
                if (typing && e.target === this.$refs.search) { this.q = ''; e.target.blur(); }
                return;
            }
            if (typing || e.metaKey || e.ctrlKey || e.altKey) return;
            if (e.key === 'Enter' && ['a', 'button'].includes(tag)) return;
            const k = e.key.toLowerCase();
            if (e.key === '/') { e.preventDefault(); this.$refs.search.focus(); }
            else if (k === 'j' || e.key === 'ArrowDown') { e.preventDefault(); this.step(1, this.drawer); }
            else if (k === 'k' || e.key === 'ArrowUp') { e.preventDefault(); this.step(-1, this.drawer); }
            else if (e.key === 'Enter' && this.active) { e.preventDefault(); this.drawer = true; }
            else if (k === 'o' && this.active) { location.href = this.active.url; }
            else if (k === 'x' && this.active && CAN_MANAGE) {
                const i = this.selected.indexOf(this.active.id);
                i > -1 ? this.selected.splice(i, 1) : this.selected.push(this.active.id);
            }
            else if (k === 'b') { this.view = this.view === 'list' ? 'board' : 'list'; }
            else if (k === 'n' && CREATE_URL) { location.href = CREATE_URL; }
            else if (e.key === '?') { this.help = true; }
        },
    };
}
</script>
@endpush
