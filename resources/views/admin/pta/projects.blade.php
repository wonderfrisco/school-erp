@extends('layouts.app')
@section('page_title', 'PTA Projects')
@section('breadcrumb')<a href="{{ route('admin.pta.index') }}" class="hover:underline" style="color:var(--primary)">PTA</a><span class="mx-2">/</span><span>Projects</span>@endsection

@include('admin.pta._styles')

@php
    $cur      = school_currency();
    $money    = fn ($v) => $cur.' '.number_format((float) $v, (float) $v == floor((float) $v) ? 0 : 2);
    $statuses = \App\Models\PtaProject::STATUSES;
    $pill     = ['proposed' => 'p-never', 'approved' => 'p-idle', 'active' => 'p-active', 'completed' => 'p-none', 'cancelled' => 'p-red'];
    $counts   = $projects->countBy('status');
    $live     = $projects->whereIn('status', ['approved', 'active']);
    $totalBudget = (float) $live->sum('budget');
    $totalSpent  = (float) $live->sum('spent');
    $totalRaised = (float) $raised->sum();
    $groupCounts = ['live' => $live->count(), 'proposed' => (int) ($counts['proposed'] ?? 0), 'done' => (int) (($counts['completed'] ?? 0) + ($counts['cancelled'] ?? 0)), 'all' => $projects->count()];
@endphp

@push('styles')
<style>
.pt-pj{display:grid;grid-template-columns:repeat(auto-fill,minmax(320px,1fr));gap:14px}
.pt-pjc{border:1px solid var(--ax-border);border-radius:16px;background:var(--ax-surface);padding:16px 18px;display:flex;flex-direction:column;gap:14px;transition:all .15s}
.pt-pjc:hover{border-color:color-mix(in srgb,var(--ax-accent) 40%,var(--ax-border));box-shadow:var(--ax-shadow);transform:translateY(-1px)}
.pt-pjc h3{font-size:15px;font-weight:700;color:var(--ax-text);line-height:1.3}
.pt-pjc p{font-size:12.5px;color:var(--ax-muted);line-height:1.5;margin-top:3px}
.pt-pjn{display:grid;grid-template-columns:minmax(0,1.7fr) minmax(0,1fr) minmax(0,1fr);gap:8px}
.pt-pjn div{background:var(--ax-surface-2);border-radius:10px;padding:8px 10px}
.pt-pjn span{display:block;font-size:10.5px;font-weight:700;letter-spacing:.04em;text-transform:uppercase;color:var(--ax-faint)}
.pt-pjn b{display:block;font-size:13.5px;font-weight:800;margin-top:2px;font-variant-numeric:tabular-nums;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.pt-pjf{display:flex;justify-content:space-between;gap:10px;font-size:11.8px;color:var(--ax-faint);border-top:1px dashed var(--ax-border);padding-top:10px;margin-top:auto}
.pt-ring-lg{width:52px;height:52px;font-size:12.5px}
.pt-ring-lg::before{inset:5px}
.pt-pjc .ax-ring::before{background:var(--ax-surface)}
</style>
@endpush

@section('content')
<div class="ax" x-data="{ showAdd: {{ (request('new') && ! session('success')) || $errors->any() ? 'true' : 'false' }}, filter: 'live' }" @keydown.escape.window="showAdd = false">

<div class="ax-head">
    <div>
        <div class="ax-eyebrow">PTA</div>
        <h1 class="ax-title">Projects</h1>
        <div class="ax-head-sub"><b>{{ $live->count() }}</b> under way · {{ $counts['proposed'] ?? 0 }} proposed · {{ $counts['completed'] ?? 0 }} completed</div>
    </div>
    <div class="ax-tools">
        <button type="button" class="ax-tb ax-tb-primary" @click="showAdd = true">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>New project
        </button>
    </div>
</div>

@include('admin.pta._nav')

<div class="ax-kpis">
    <div class="ax-kpi">
        <div class="ax-kpi-l">Under way</div>
        <div class="ax-kpi-v">{{ $live->count() }}</div>
        <div class="ax-kpi-f">Approved or active</div>
    </div>
    <div class="ax-kpi">
        <div class="ax-kpi-l">Budget</div>
        <div class="ax-kpi-v" style="font-size:23px">{{ $money($totalBudget) }}</div>
        <div class="ax-meter"><span style="width: {{ $totalBudget > 0 ? min(100, $totalSpent / $totalBudget * 100) : 0 }}%"></span></div>
        <div class="ax-kpi-f">{{ $money($totalSpent) }} spent so far</div>
    </div>
    <div class="ax-kpi">
        <div class="ax-kpi-l">Donated to projects</div>
        <div class="ax-kpi-v" style="font-size:23px">{{ $money($totalRaised) }}</div>
        <div class="ax-kpi-f"><a href="{{ route('admin.pta.donations', ['new' => 1]) }}" class="ax-link">Record a donation</a></div>
    </div>
    <div class="ax-kpi">
        <div class="ax-kpi-l">Average progress</div>
        <div class="ax-kpi-v">{{ $live->count() ? (int) round($live->avg('progress_percent')) : 0 }}%</div>
        <div class="ax-kpi-f">Across projects under way</div>
    </div>
</div>

@if($projects->isNotEmpty())
<div class="ax-views">
    <button type="button" class="ax-view" :class="filter === 'live' && 'on'" @click="filter = 'live'">Under way <b>{{ $live->count() }}</b></button>
    <button type="button" class="ax-view" :class="filter === 'proposed' && 'on'" @click="filter = 'proposed'">Proposed <b>{{ $counts['proposed'] ?? 0 }}</b></button>
    <button type="button" class="ax-view" :class="filter === 'done' && 'on'" @click="filter = 'done'">Finished <b>{{ ($counts['completed'] ?? 0) + ($counts['cancelled'] ?? 0) }}</b></button>
    <button type="button" class="ax-view" :class="filter === 'all' && 'on'" @click="filter = 'all'">All <b>{{ $projects->count() }}</b></button>
</div>
@endif

@if($projects->isEmpty())
<section class="ax-card"><div class="pt-none">
    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
    <b>No projects yet</b>Track what the PTA is building or buying, with its budget, spending, donations and progress.
    <div style="margin-top:12px"><button type="button" class="ax-tb ax-tb-sm ax-tb-primary" @click="showAdd = true">Create a project</button></div>
</div></section>
@else
<div class="pt-pj">
    @foreach($projects as $p)
    @php
        $group = in_array($p->status, ['approved', 'active']) ? 'live' : ($p->status === 'proposed' ? 'proposed' : 'done');
        $used  = $p->budgetUsedPct();
        $gift  = (float) ($raised[$p->id] ?? 0);
        $late  = $p->end_date && $p->end_date->isPast() && in_array($p->status, ['approved', 'active']);
        $last  = $p->updates_max_created_at ? \Carbon\Carbon::parse($p->updates_max_created_at) : null;
    @endphp
    <a href="{{ route('admin.pta.projects.show', $p) }}" class="pt-pjc" x-show="filter === 'all' || filter === '{{ $group }}'">
        <div style="display:flex;gap:14px;align-items:flex-start">
            <div class="min-w-0 flex-1">
                <div style="display:flex;gap:6px;flex-wrap:wrap;margin-bottom:6px">
                    <span class="ax-pill {{ $pill[$p->status] ?? 'p-none' }}" style="height:20px;font-size:10.5px"><i></i>{{ $statuses[$p->status] ?? ucfirst($p->status) }}</span>
                    @if($used > 100)<span class="ax-pill p-red" style="height:20px;font-size:10.5px">Over budget</span>@endif
                    @if($late)<span class="ax-pill p-red" style="height:20px;font-size:10.5px">Past end date</span>@endif
                </div>
                <h3>{{ $p->name }}</h3>
                @if($p->description)<p>{{ Str::limit($p->description, 110) }}</p>@endif
            </div>
            <span class="ax-ring pt-ring-lg" style="--p: {{ (int) $p->progress_percent }}" title="Progress"><span>{{ (int) $p->progress_percent }}%</span></span>
        </div>
        <div>
            <div style="display:flex;justify-content:space-between;font-size:12px;color:var(--ax-muted);margin-bottom:5px">
                <span><b style="color:var(--ax-text)">{{ $money($p->spent) }}</b> spent</span>
                <span>{{ $p->budget > 0 ? min(999, $used).'% of '.$money($p->budget) : 'No budget set' }}</span>
            </div>
            <div class="pt-pb"><span style="width: {{ min(100, $used) }}%;{{ $used > 100 ? 'background:var(--ax-red)' : ($used > 85 ? 'background:#f59e0b' : '') }}"></span></div>
        </div>
        <div class="pt-pjn">
            <div><span>Donated</span><b>{{ $money($gift) }}</b></div>
            <div><span>Committee</span><b>{{ $p->committees_count }}</b></div>
            <div><span>Updates</span><b>{{ $p->updates_count }}</b></div>
        </div>
        <div class="pt-pjf">
            <span>{{ $p->start_date?->format('j M Y') ?? 'No start date' }} → {{ $p->end_date?->format('j M Y') ?? 'open' }}</span>
            <span>{{ $last ? 'Updated '.$last->diffForHumans() : 'No updates yet' }}</span>
        </div>
    </a>
    @endforeach
</div>
<div class="pt-none" x-show="({{ json_encode($groupCounts) }})[filter] === 0" x-cloak style="padding:28px">No projects in this group.</div>
@endif

{{-- New project --}}
<div x-show="showAdd" x-cloak class="pt-dlg" x-transition.opacity>
    <div class="pt-dlg-bg" @click="showAdd = false"></div>
    <form method="POST" action="{{ route('admin.pta.projects.store') }}" class="pt-dlg-box lg" @click.stop role="dialog" aria-modal="true">
        @csrf
        <div class="pt-dlg-h">
            <div class="pt-dlg-i"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg></div>
            <div><div class="pt-dlg-t">New project</div><div class="pt-dlg-s">It starts as proposed. Change its status once members approve it.</div></div>
            <button type="button" class="pt-dlg-x" @click="showAdd = false" aria-label="Close"><svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg></button>
        </div>
        <div class="pt-dlg-b pt-stack">
            @if($errors->any())<div class="pt-banner red" style="margin:0">{{ $errors->first() }}</div>@endif
            <div><label class="pt-f" for="pj-name">Name</label><input id="pj-name" type="text" name="name" required maxlength="150" class="pt-fi" value="{{ old('name') }}" placeholder="e.g. New library roof"></div>
            <div><label class="pt-f" for="pj-desc">Description <small>optional</small></label><textarea id="pj-desc" name="description" rows="3" class="pt-fi" placeholder="What it is and why the PTA is doing it">{{ old('description') }}</textarea></div>
            <div class="pt-g3">
                <div><label class="pt-f" for="pj-budget">Budget ({{ $cur }})</label><input id="pj-budget" type="number" name="budget" required step="0.01" min="0" class="pt-fi" value="{{ old('budget', 0) }}"></div>
                <div><label class="pt-f" for="pj-start">Starts <small>optional</small></label><input id="pj-start" type="date" name="start_date" class="pt-fi" value="{{ old('start_date') }}"></div>
                <div><label class="pt-f" for="pj-end">Ends <small>optional</small></label><input id="pj-end" type="date" name="end_date" class="pt-fi" value="{{ old('end_date') }}"></div>
            </div>
        </div>
        <div class="pt-dlg-f">
            <button type="button" class="ax-tb" @click="showAdd = false">Cancel</button>
            <button type="submit" class="ax-tb ax-tb-primary">Create project</button>
        </div>
    </form>
</div>

</div>
@endsection
