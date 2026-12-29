@extends('layouts.app')
@section('page_title', $project->name)
@section('breadcrumb')<a href="{{ route('admin.pta.index') }}" class="hover:underline" style="color:var(--primary)">PTA</a><span class="mx-2">/</span><a href="{{ route('admin.pta.projects') }}" class="hover:underline" style="color:var(--primary)">Projects</a><span class="mx-2">/</span><span>{{ Str::limit($project->name, 25) }}</span>@endsection

@include('admin.pta._styles')

@php
    $cur      = school_currency();
    $money    = fn ($v) => $cur.' '.number_format((float) $v, (float) $v == floor((float) $v) ? 0 : 2);
    $initials = fn ($n) => collect(preg_split('/\s+/', trim((string) $n)))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
    $hue      = fn ($n) => 'hsl('.(crc32((string) $n) % 360).' 62% 42%)';
    $statuses = \App\Models\PtaProject::STATUSES;
    $pill     = ['proposed' => 'p-never', 'approved' => 'p-idle', 'active' => 'p-active', 'completed' => 'p-none', 'cancelled' => 'p-red'];
    $used     = $project->budgetUsedPct();
    $left     = (float) $project->budget - (float) $project->spent;
    $gifts    = (float) $donations->sum('amount');
    $expenses = $project->expenses->sortByDesc('expense_date');
    $updates  = $project->updates->sortByDesc('created_at');
    $late     = $project->end_date && $project->end_date->isPast() && in_array($project->status, ['approved', 'active']);
    $daysLeft = $project->end_date && ! $project->end_date->isPast() ? (int) today()->diffInDays($project->end_date) : null;
    $roleOrder = ['chair' => 0, 'secretary' => 1, 'member' => 2];
@endphp

@push('styles')
<style>
.pt-tl{position:relative}
.pt-tl-i{display:flex;gap:12px;padding:10px 0;position:relative}
.pt-tl-i:not(:last-child)::before{content:"";position:absolute;left:5px;top:24px;bottom:-4px;width:2px;background:var(--ax-border)}
.pt-tl-d{width:12px;height:12px;border-radius:50%;background:var(--ax-accent);box-shadow:0 0 0 3px var(--ax-accent-soft);flex-shrink:0;margin-top:4px}
.pt-tl-t{font-size:13.2px;line-height:1.55;color:var(--ax-text);white-space:pre-line}
.pt-tl-m{font-size:11.5px;color:var(--ax-faint);margin-top:3px}
.pt-range{width:100%;accent-color:var(--ax-accent)}
</style>
@endpush

@section('content')
<div class="ax" x-data="{ showUpdate: false, showCommittee: false, showStatus: false,
    confirmModal: false, confirmAction: '', confirmTitle: '', confirmMsg: '', confirmBtnText: 'Confirm', confirmBtnClass: '', confirmIcon: 'warning', confirmFormMethod: 'POST',
    showConfirm(a,t,m,btn,cls,icon,method) { this.confirmAction=a; this.confirmTitle=t; this.confirmMsg=m; this.confirmBtnText=btn||'Confirm'; this.confirmBtnClass=cls||''; this.confirmIcon=icon||'warning'; this.confirmFormMethod=method||'POST'; this.confirmModal=true; } }"
    @keydown.escape.window="showUpdate = false; showCommittee = false; showStatus = false">

<div class="ax-head">
    <div>
        <div class="ax-eyebrow">PTA project</div>
        <h1 class="ax-title" style="display:flex;align-items:center;gap:10px;flex-wrap:wrap">{{ $project->name }}
            <span class="ax-pill {{ $pill[$project->status] ?? 'p-none' }}"><i></i>{{ $statuses[$project->status] ?? ucfirst($project->status) }}</span></h1>
        <div class="ax-head-sub">{{ $project->start_date?->format('j M Y') ?? 'No start date' }} → {{ $project->end_date?->format('j M Y') ?? 'open-ended' }}
            @if($late) · <b style="color:var(--ax-red)">past its end date</b>@elseif($daysLeft !== null) · <b>{{ $daysLeft }} {{ Str::plural('day', $daysLeft) }} left</b>@endif</div>
    </div>
    <div class="ax-tools">
        <a href="{{ route('admin.pta.donations', ['new' => 1]) }}" class="ax-tb">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/></svg>Record donation
        </a>
        <button type="button" class="ax-tb" @click="showStatus = true">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15.232 5.232l3.536 3.536M9 13l6.232-6.232a2.5 2.5 0 113.536 3.536L12.536 16.5 8 17.5l1-4.5z"/></svg>Status & progress
        </button>
        <button type="button" class="ax-tb ax-tb-primary" @click="showUpdate = true">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>Post an update
        </button>
    </div>
</div>

@include('admin.pta._nav')

@if($used > 100)
<div class="pt-banner red">
    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>
    <span>This project is <b>{{ $money(-$left) }}</b> over its budget of {{ $money($project->budget) }}.</span>
</div>
@endif

<div class="ax-kpis">
    <div class="ax-kpi">
        <div class="ax-kpi-l">Progress</div>
        <div class="ax-kpi-v">{{ (int) $project->progress_percent }}%</div>
        <div class="ax-meter"><span style="width: {{ (int) $project->progress_percent }}%"></span></div>
        <div class="ax-kpi-f">{{ $updates->count() }} {{ Str::plural('update', $updates->count()) }} posted</div>
    </div>
    <div class="ax-kpi">
        <div class="ax-kpi-l">Budget</div>
        <div class="ax-kpi-v" style="font-size:23px">{{ $money($project->budget) }}</div>
        <div class="ax-meter"><span style="width: {{ min(100, $used) }}%;{{ $used > 100 ? 'background:var(--ax-red)' : '' }}"></span></div>
        <div class="ax-kpi-f">{{ $used }}% used</div>
    </div>
    <div class="ax-kpi">
        <div class="ax-kpi-l">{{ $left >= 0 ? 'Left to spend' : 'Over budget' }}</div>
        <div class="ax-kpi-v" style="font-size:23px;{{ $left < 0 ? 'color:var(--ax-red)' : '' }}">{{ $money(abs($left)) }}</div>
        <div class="ax-kpi-f">{{ $money($project->spent) }} spent</div>
    </div>
    <div class="ax-kpi">
        <div class="ax-kpi-l">Donated</div>
        <div class="ax-kpi-v" style="font-size:23px">{{ $money($gifts) }}</div>
        <div class="ax-kpi-f">{{ $donations->count() }} {{ Str::plural('gift', $donations->count()) }}@if($project->budget > 0) · covers {{ (int) round($gifts / $project->budget * 100) }}% of budget @endif</div>
    </div>
</div>

<div class="ax-grid ax-g-main">
    <div class="pt-stack" style="gap:16px">
        @if($project->description)
        <section class="ax-card">
            <div class="ax-card-h"><div><div class="ax-card-t">About</div></div></div>
            <div class="ax-card-b" style="padding-top:0"><p style="font-size:13.5px;line-height:1.65;color:var(--ax-sub);white-space:pre-line">{{ $project->description }}</p></div>
        </section>
        @endif

        <section class="ax-card">
            <div class="ax-card-h">
                <div><div class="ax-card-t">Updates</div><div class="ax-card-s">Progress reports, newest first</div></div>
                <button type="button" class="ax-link" style="background:none;border:0;cursor:pointer" @click="showUpdate = true">+ Post</button>
            </div>
            <div class="ax-card-b pt-tl" style="padding-top:0">
                @forelse($updates as $u)
                <div class="pt-tl-i">
                    <span class="pt-tl-d"></span>
                    <div class="min-w-0">
                        <div class="pt-tl-t">{{ $u->update_text }}</div>
                        <div class="pt-tl-m">{{ $u->poster?->name ?? 'Unknown' }} · {{ $u->created_at->format('j M Y') }} · {{ $u->created_at->diffForHumans() }}</div>
                    </div>
                </div>
                @empty
                <div class="ax-empty">No updates yet. Post one so members can follow the work.</div>
                @endforelse
            </div>
        </section>

        <section class="ax-card" style="overflow:hidden">
            <div class="ax-card-h">
                <div><div class="ax-card-t">Spending</div><div class="ax-card-s">Expenses linked to this project</div></div>
                <a href="{{ route('admin.pta.finance') }}" class="ax-link">Record in Finance →</a>
            </div>
            @if($expenses->isEmpty())
            <div class="ax-card-b" style="padding-top:0"><div class="ax-empty">No expenses linked yet. Pick this project when you record an expense.</div></div>
            @else
            <table class="ax-table">
                <thead><tr><th>Expense</th><th class="h-md">Date</th><th>Amount</th><th class="h-md">Status</th></tr></thead>
                <tbody>
                @foreach($expenses as $e)
                <tr style="cursor:default">
                    <td><div class="ax-name">{{ $e->description ?: $e->category }}</div><div class="ax-meta">{{ $e->category }}</div></td>
                    <td class="h-md"><span class="ax-sub" style="margin:0">{{ $e->expense_date->format('j M Y') }}</span></td>
                    <td><span class="pt-amt">{{ $money($e->amount) }}</span></td>
                    <td class="h-md"><span class="ax-pill {{ ['approved' => 'p-active', 'pending' => 'p-never', 'rejected' => 'p-red'][$e->approval_status] ?? 'p-none' }}" style="height:20px;font-size:10.5px">{{ ucfirst($e->approval_status ?? 'approved') }}</span></td>
                </tr>
                @endforeach
                </tbody>
            </table>
            @endif
        </section>
    </div>

    <div class="pt-stack" style="gap:16px">
        <section class="ax-card">
            <div class="ax-card-h">
                <div><div class="ax-card-t">Committee</div><div class="ax-card-s">{{ $project->committees->count() }} {{ Str::plural('person', $project->committees->count()) }} running this project</div></div>
                <button type="button" class="ax-link" style="background:none;border:0;cursor:pointer" @click="showCommittee = true">+ Add</button>
            </div>
            <div class="ax-card-b" style="padding-top:0">
                @forelse($project->committees->sortBy(fn ($c) => $roleOrder[$c->role] ?? 9) as $c)
                @php $cn = $c->member?->user?->name ?? 'Unknown member'; @endphp
                <div class="pt-row">
                    <span class="ax-av" style="--h: {{ $hue($cn) }}">{{ $initials($cn) }}</span>
                    <div class="min-w-0 flex-1"><div class="pt-row-t truncate">{{ $cn }}</div><div class="pt-row-s">{{ ucfirst($c->role) }}</div></div>
                    <button type="button" class="ax-ib" title="Remove" @click="showConfirm(@js(route('admin.pta.committee.destroy', $c)), 'Remove from committee', @js('Take <b>'.e($cn).'</b> off this project\'s committee?'), 'Remove', '', 'warning', 'DELETE')"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg></button>
                </div>
                @empty
                <div class="ax-empty">No committee yet. Add a chair and a few members.</div>
                @endforelse
            </div>
        </section>

        <section class="ax-card">
            <div class="ax-card-h">
                <div><div class="ax-card-t">Donations</div><div class="ax-card-s">Gifts towards this project</div></div>
                <a href="{{ route('admin.pta.donations', ['new' => 1]) }}" class="ax-link">+ Record</a>
            </div>
            <div class="ax-card-b" style="padding-top:0">
                @forelse($donations->take(8) as $g)
                <div class="pt-row">
                    <span class="ax-av" style="--h: {{ $hue($g->donor_name) }}">{{ $initials($g->donor_name) }}</span>
                    <div class="min-w-0 flex-1"><div class="pt-row-t truncate">{{ $g->donor_name }}</div><div class="pt-row-s">{{ $g->donation_date?->format('j M Y') }}</div></div>
                    <span class="pt-amt">{{ $money($g->amount) }}</span>
                </div>
                @empty
                <div class="ax-empty">No donations to this project yet.</div>
                @endforelse
                @if($donations->count() > 8)<div class="pt-row-s" style="padding-top:8px">and {{ $donations->count() - 8 }} more</div>@endif
            </div>
        </section>
    </div>
</div>

{{-- Status and progress --}}
<div x-show="showStatus" x-cloak class="pt-dlg" x-transition.opacity>
    <div class="pt-dlg-bg" @click="showStatus = false"></div>
    <form method="POST" action="{{ route('admin.pta.projects.update', $project) }}" class="pt-dlg-box" @click.stop role="dialog" aria-modal="true" x-data="{ pr: {{ (int) $project->progress_percent }}, st: '{{ $project->status }}' }">
        @csrf @method('PUT')
        <div class="pt-dlg-h">
            <div class="pt-dlg-i"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15.232 5.232l3.536 3.536M9 13l6.232-6.232a2.5 2.5 0 113.536 3.536L12.536 16.5 8 17.5l1-4.5z"/></svg></div>
            <div><div class="pt-dlg-t">Status and progress</div><div class="pt-dlg-s">{{ $project->name }}</div></div>
            <button type="button" class="pt-dlg-x" @click="showStatus = false" aria-label="Close"><svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg></button>
        </div>
        <div class="pt-dlg-b pt-stack">
            <div>
                <span class="pt-f">Status</span>
                <div class="pt-opts">
                    @foreach($statuses as $k => $v)
                    <label class="pt-opt"><input type="radio" name="status" value="{{ $k }}" x-model="st"><span>{{ $v }}</span></label>
                    @endforeach
                </div>
            </div>
            <div>
                <label class="pt-f" for="pj-pr">Progress <b x-text="pr + '%'" style="color:var(--ax-text)"></b></label>
                <input id="pj-pr" type="range" name="progress_percent" min="0" max="100" step="5" class="pt-range" x-model.number="pr">
                <div class="pt-quick">@foreach([0, 25, 50, 75, 100] as $v)<button type="button" @click="pr = {{ $v }}">{{ $v }}%</button>@endforeach</div>
                <div class="pt-help" x-show="pr === 100 && st !== 'completed'">At 100% you may want to mark it completed.</div>
            </div>
        </div>
        <div class="pt-dlg-f">
            <button type="button" class="ax-tb" @click="showStatus = false">Cancel</button>
            <button type="submit" class="ax-tb ax-tb-primary">Save</button>
        </div>
    </form>
</div>

{{-- Post an update --}}
<div x-show="showUpdate" x-cloak class="pt-dlg" x-transition.opacity>
    <div class="pt-dlg-bg" @click="showUpdate = false"></div>
    <form method="POST" action="{{ route('admin.pta.projects.updates.store', $project) }}" class="pt-dlg-box" @click.stop role="dialog" aria-modal="true">
        @csrf
        <div class="pt-dlg-h">
            <div class="pt-dlg-i"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg></div>
            <div><div class="pt-dlg-t">Post an update</div><div class="pt-dlg-s">Tell members what has happened since the last update.</div></div>
            <button type="button" class="pt-dlg-x" @click="showUpdate = false" aria-label="Close"><svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg></button>
        </div>
        <div class="pt-dlg-b">
            <label class="pt-f" for="pj-up">Update</label>
            <textarea id="pj-up" name="update_text" required rows="5" class="pt-fi" placeholder="e.g. Roofing sheets delivered. Work starts on Monday."></textarea>
        </div>
        <div class="pt-dlg-f">
            <button type="button" class="ax-tb" @click="showUpdate = false">Cancel</button>
            <button type="submit" class="ax-tb ax-tb-primary">Post update</button>
        </div>
    </form>
</div>

{{-- Add to committee --}}
<div x-show="showCommittee" x-cloak class="pt-dlg" x-transition.opacity>
    <div class="pt-dlg-bg" @click="showCommittee = false"></div>
    <form method="POST" action="{{ route('admin.pta.projects.committee.store', $project) }}" class="pt-dlg-box" @click.stop role="dialog" aria-modal="true">
        @csrf
        <div class="pt-dlg-h">
            <div class="pt-dlg-i"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/></svg></div>
            <div><div class="pt-dlg-t">Add to committee</div><div class="pt-dlg-s">If the member is already on it, their role is changed.</div></div>
            <button type="button" class="pt-dlg-x" @click="showCommittee = false" aria-label="Close"><svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg></button>
        </div>
        <div class="pt-dlg-b pt-stack">
            <div><label class="pt-f">Member</label>@include('admin.pta._member-picker', ['name' => 'member_id', 'required' => true, 'placeholder' => 'Search by name or phone…'])</div>
            <div>
                <span class="pt-f">Role</span>
                <div class="pt-opts">
                    <label class="pt-opt"><input type="radio" name="role" value="chair"><span>Chair</span></label>
                    <label class="pt-opt"><input type="radio" name="role" value="secretary"><span>Secretary</span></label>
                    <label class="pt-opt"><input type="radio" name="role" value="member" checked><span>Member</span></label>
                </div>
            </div>
        </div>
        <div class="pt-dlg-f">
            <button type="button" class="ax-tb" @click="showCommittee = false">Cancel</button>
            <button type="submit" class="ax-tb ax-tb-primary">Add</button>
        </div>
    </form>
</div>

@include('admin.pta._confirm-modal')
</div>
@endsection
