@extends('layouts.app')
@section('page_title', 'PTA Members')
@section('breadcrumb')<a href="{{ route('admin.pta.index') }}" class="hover:underline" style="color:var(--primary)">PTA</a><span class="mx-2">/</span><span>Members</span>@endsection

@include('admin.pta._styles')

@php
    $cur      = school_currency();
    $money    = fn ($v) => $cur.' '.number_format((float) $v, (float) $v == floor((float) $v) ? 0 : 2);
    $initials = fn ($n) => collect(preg_split('/\s+/', trim((string) $n)))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
    $hue      = fn ($n) => 'hsl('.(crc32((string) $n) % 360).' 62% 42%)';
    $roles    = \App\Models\PtaMember::ROLES;
    $enrollStatus = \Illuminate\Support\Facades\Cache::get(\App\Jobs\AutoEnrollPtaParentsJob::statusKey(auth()->user()->school_id));
    $filtered = request('search') || request('role') || request('status');
    $viewUrl  = fn ($v) => route('admin.pta.members', array_filter(['view' => $v, 'search' => request('search'), 'role' => request('role'), 'status' => request('status')]));
    $enrollMsg = 'Every guardian of a current student becomes a PTA member.<br><br>Guardians without a parent account get one. Those with an email can set a password with <b>Forgot password</b> on the parent login.'
        .($guardiansWithoutAccount > 0 ? '<br><br><b>'.number_format($guardiansWithoutAccount).'</b> guardians do not have an account yet.' : '');
@endphp

@section('content')
<div class="ax" x-data="{
    showAdd: false, edit: null,
    confirmModal: false, confirmAction: '', confirmTitle: '', confirmMsg: '', confirmBtnText: 'Confirm', confirmBtnClass: '', confirmIcon: 'warning', confirmFormMethod: 'POST',
    showConfirm(a,t,m,btn,cls,icon,method) { this.confirmAction=a; this.confirmTitle=t; this.confirmMsg=m; this.confirmBtnText=btn||'Confirm'; this.confirmBtnClass=cls||''; this.confirmIcon=icon||'warning'; this.confirmFormMethod=method||'POST'; this.confirmModal=true; }
}" @keydown.escape.window="showAdd = false; edit = null">

<div class="ax-head">
    <div>
        <div class="ax-eyebrow">PTA</div>
        <h1 class="ax-title">Members</h1>
        <div class="ax-head-sub"><b>{{ number_format($totalActive) }}</b> active · {{ number_format($executives) }} on the executive · {{ number_format($totalInactive) }} inactive</div>
    </div>
    <div class="ax-tools">
        <button type="button" class="ax-tb" @click="showConfirm(@js(route('admin.pta.deactivate-graduated')), 'Clean up members', 'Deactivate members whose children have all graduated or left. Executives stay active.', 'Deactivate', '', 'warning', 'POST')">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 7a4 4 0 11-8 0 4 4 0 018 0zM9 14a6 6 0 00-6 6v1h12v-1a6 6 0 00-6-6zM21 12h-6"/></svg>Clean up
        </button>
        <a href="{{ route('admin.pta.members.export') }}" class="ax-tb">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>Export
        </a>
        <button type="button" class="ax-tb" @click="showConfirm(@js(route('admin.pta.auto-enroll')), 'Enrol all guardians', @js($enrollMsg), 'Enrol all', '', 'action', 'POST')">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>Auto-enrol
        </button>
        <button type="button" class="ax-tb ax-tb-primary" @click="showAdd = true">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>Add member
        </button>
    </div>
</div>

@include('admin.pta._nav')

@if($enrollStatus && ($enrollStatus['running'] ?? false))
<div class="pt-banner green">
    <svg class="animate-spin" fill="none" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" opacity=".25"/><path d="M22 12a10 10 0 00-10-10" stroke="currentColor" stroke-width="3" stroke-linecap="round"/></svg>
    <span>Enrolment is running in the background. <b>{{ number_format($enrollStatus['remaining'] ?? 0) }}</b> guardians left, {{ number_format($enrollStatus['enrolled'] ?? 0) }} enrolled so far.</span>
    <a href="{{ request()->fullUrl() }}">Refresh</a>
</div>
@elseif($notEnrolled > 0)
<div class="pt-banner amber">
    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/></svg>
    <span><b>{{ number_format($notEnrolled) }}</b> {{ Str::plural('guardian', $notEnrolled) }} of current students {{ $notEnrolled === 1 ? 'is' : 'are' }} not PTA members yet.</span>
    <button type="button" @click="showConfirm(@js(route('admin.pta.auto-enroll')), 'Enrol all guardians', @js($enrollMsg), 'Enrol all', '', 'action', 'POST')">Enrol them →</button>
</div>
@endif

<div class="ax-views">
    <a href="{{ $viewUrl(null) }}" class="ax-view {{ ! $view ? 'on' : '' }}">All members <b>{{ number_format($totalActive + $totalInactive) }}</b></a>
    <a href="{{ $viewUrl('exec') }}" class="ax-view {{ $view === 'exec' ? 'on' : '' }}">Executive <b>{{ number_format($executives) }}</b></a>
    <a href="{{ $viewUrl('owing') }}" class="ax-view {{ $view === 'owing' ? 'on' : ($owingMembers ? 'warn' : '') }}">Owing dues <b>{{ number_format($owingMembers) }}</b></a>
    <a href="{{ $viewUrl('nophone') }}" class="ax-view {{ $view === 'nophone' ? 'on' : '' }}">No phone <b>{{ number_format($noPhoneCount) }}</b></a>
</div>

<section class="ax-card" style="overflow:hidden">
    <form method="GET" action="{{ route('admin.pta.members') }}" class="ax-bar">
        @if($view)<input type="hidden" name="view" value="{{ $view }}">@endif
        <label class="ax-in">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11A6 6 0 115 11a6 6 0 0112 0z"/></svg>
            <input type="search" name="search" value="{{ request('search') }}" placeholder="Search by name or phone" aria-label="Search members">
        </label>
        <select name="role" class="ax-sel {{ request('role') ? 'on' : '' }}" onchange="this.form.submit()" aria-label="Role">
            <option value="">Any role</option>
            @foreach($roles as $k => $v)<option value="{{ $k }}" @selected(request('role') === $k)>{{ $v }}</option>@endforeach
        </select>
        <select name="status" class="ax-sel {{ request('status') ? 'on' : '' }}" onchange="this.form.submit()" aria-label="Status">
            <option value="">Any status</option>
            @foreach(['active' => 'Active', 'inactive' => 'Inactive', 'suspended' => 'Suspended'] as $k => $v)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>@endforeach
        </select>
        <button type="submit" class="ax-tb">Search</button>
        @if($filtered)<a href="{{ route('admin.pta.members', array_filter(['view' => $view])) }}" class="ax-link" style="font-size:12.5px">Clear</a>@endif
    </form>

    <div class="ax-res-h">
        <span>Showing <b>{{ number_format($members->firstItem() ?? 0) }}–{{ number_format($members->lastItem() ?? 0) }}</b> of <b>{{ number_format($members->total()) }}</b></span>
        <span>Attendance counts completed meetings only</span>
    </div>

    @if($members->isEmpty())
    <div class="pt-none">
        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
        @if($filtered || $view)
        <b>No members match</b>Try a different search or view.
        @else
        <b>No members yet</b>Use Auto-enrol to add every guardian at once, or add members one by one.
        @endif
    </div>
    @else
    <div style="overflow-x:auto">
    <table class="ax-table">
        <thead><tr>
            <th>Member</th>
            <th class="h-md">Children</th>
            <th>Role</th>
            <th class="h-lg">Attendance</th>
            <th>Dues owed</th>
            <th class="h-md">Status</th>
            <th class="c-act"><span class="sr-only">Actions</span></th>
        </tr></thead>
        <tbody>
        @foreach($members as $m)
        @php
            $name  = $m->user?->name ?? 'Unknown';
            $gd    = $guardianData[$m->user_id] ?? null;
            $phone = $m->user?->phone ?: ($gd?->phone_number ?? null);
            $kids  = $children[$m->user_id] ?? collect();
            $att   = $attendance[$m->id] ?? null;
            $rate  = $att && $att->total ? (int) round($att->came / $att->total * 100) : null;
            $owes  = (float) ($owing[$m->id] ?? 0);
            $job   = $m->occupation ?: ($gd?->occupation ?? null);
            $editData = ['url' => route('admin.pta.members.update', $m), 'name' => $name, 'role' => $m->role, 'status' => $m->status, 'occupation' => $m->occupation ?? '', 'workplace' => $m->workplace ?? ''];
        @endphp
        <tr @click="edit = @js($editData)">
            <td>
                <div class="ax-person">
                    <span class="ax-av" style="--h: {{ $hue($name) }}">{{ $initials($name) }}</span>
                    <div class="min-w-0">
                        <div class="ax-name">{{ $name }}</div>
                        <div class="ax-meta">{{ $phone ?: 'No phone' }}@if($job) · {{ $job }}@endif</div>
                    </div>
                </div>
            </td>
            <td class="h-md">
                @if($kids->isEmpty())
                <span class="ax-sub">—</span>
                @else
                <div style="font-size:12.5px">{{ $kids->first() }}</div>
                @if($kids->count() > 1)<div class="ax-sub">+{{ $kids->count() - 1 }} more</div>@endif
                @endif
            </td>
            <td>
                @if($m->isExecutive())
                <span class="ax-pill p-idle">{{ $roles[$m->role] ?? $m->role }}</span>
                @else
                <span class="ax-pill p-none">Member</span>
                @endif
            </td>
            <td class="h-lg">
                @if($rate === null)
                <span class="ax-sub">No meetings yet</span>
                @else
                <div style="display:flex;align-items:center;gap:9px">
                    <span class="ax-ring" style="--p: {{ $rate }}"><span>{{ $rate }}</span></span>
                    <span class="ax-sub" style="margin:0">{{ $att->came }} of {{ $att->total }}</span>
                </div>
                @endif
            </td>
            <td>
                @if($owes > 0)
                <span class="pt-amt" style="color:var(--ax-red)">{{ $money($owes) }}</span>
                @else
                <span class="ax-v ok"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>Clear</span>
                @endif
            </td>
            <td class="h-md">
                <span class="ax-pill {{ $m->status === 'active' ? 'p-active' : ($m->status === 'suspended' ? 'p-red' : 'p-none') }}"><i></i>{{ ucfirst($m->status) }}</span>
            </td>
            <td class="c-act" @click.stop>
                <div class="ax-acts">
                    <button type="button" class="ax-ib" title="Edit" @click="edit = @js($editData)"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15.232 5.232l3.536 3.536M9 13l6.232-6.232a2.5 2.5 0 113.536 3.536L12.536 16.5 8 17.5l1-4.5z"/></svg></button>
                    @if($owes > 0)
                    <a href="{{ route('admin.pta.finance', ['q' => $m->user?->name]) }}" class="ax-ib" title="See dues"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2z"/></svg></a>
                    @endif
                    <button type="button" class="ax-ib" title="Remove" @click="showConfirm(@js(route('admin.pta.members.destroy', $m)), 'Remove member', @js('Remove <b>'.e($name).'</b> from the PTA? Their dues and attendance history are removed too.'), 'Remove', '', 'warning', 'DELETE')"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg></button>
                </div>
            </td>
        </tr>
        @endforeach
        </tbody>
    </table>
    </div>
    @if($members->hasPages())
    <div class="ax-pager"><span>Page {{ $members->currentPage() }} of {{ $members->lastPage() }}</span>{{ $members->links() }}</div>
    @endif
    @endif
</section>

{{-- Add member --}}
<div x-show="showAdd" x-cloak class="pt-dlg" x-transition.opacity>
    <div class="pt-dlg-bg" @click="showAdd = false"></div>
    <form method="POST" action="{{ route('admin.pta.members.store') }}" class="pt-dlg-box" @click.stop role="dialog" aria-modal="true">
        @csrf
        <div class="pt-dlg-h">
            <div class="pt-dlg-i"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/></svg></div>
            <div><div class="pt-dlg-t">Add a member</div><div class="pt-dlg-s">Pick a parent account that is not in the PTA yet.</div></div>
            <button type="button" class="pt-dlg-x" @click="showAdd = false" aria-label="Close"><svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg></button>
        </div>
        <div class="pt-dlg-b pt-stack">
            <div>
                <label class="pt-f" for="add-user">Parent account</label>
                <select id="add-user" name="user_id" required class="pt-fi">
                    <option value="">Choose a parent…</option>
                    @foreach($parents as $p)<option value="{{ $p->id }}">{{ $p->name }}{{ $p->phone ? ' · '.$p->phone : '' }}</option>@endforeach
                </select>
                @if($parents->isEmpty())<div class="pt-help" style="color:var(--ax-amber)">Every parent account is already a member. Use Auto-enrol to create accounts for guardians who do not have one.</div>@endif
            </div>
            <div>
                <label class="pt-f" for="add-role">Role</label>
                <select id="add-role" name="role" class="pt-fi">
                    @foreach($roles as $k => $v)<option value="{{ $k }}" @selected($k === 'member')>{{ $v }}</option>@endforeach
                </select>
            </div>
            <div class="pt-g2">
                <div><label class="pt-f" for="add-occ">Occupation <small>optional</small></label><input id="add-occ" type="text" name="occupation" class="pt-fi" placeholder="e.g. Nurse"></div>
                <div><label class="pt-f" for="add-work">Workplace <small>optional</small></label><input id="add-work" type="text" name="workplace" class="pt-fi" placeholder="e.g. Korle Bu"></div>
            </div>
        </div>
        <div class="pt-dlg-f">
            <button type="button" class="ax-tb" @click="showAdd = false">Cancel</button>
            <button type="submit" class="ax-tb ax-tb-primary">Add member</button>
        </div>
    </form>
</div>

{{-- Edit member --}}
<div x-show="edit" x-cloak class="pt-dlg" x-transition.opacity>
    <div class="pt-dlg-bg" @click="edit = null"></div>
    <template x-if="edit">
    <form method="POST" :action="edit.url" class="pt-dlg-box" @click.stop role="dialog" aria-modal="true">
        @csrf @method('PUT')
        <div class="pt-dlg-h">
            <div class="pt-dlg-i"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15.232 5.232l3.536 3.536M9 13l6.232-6.232a2.5 2.5 0 113.536 3.536L12.536 16.5 8 17.5l1-4.5z"/></svg></div>
            <div><div class="pt-dlg-t" x-text="edit.name"></div><div class="pt-dlg-s">Change this member's role, status or work details.</div></div>
            <button type="button" class="pt-dlg-x" @click="edit = null" aria-label="Close"><svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg></button>
        </div>
        <div class="pt-dlg-b pt-stack">
            <div>
                <label class="pt-f" for="ed-role">Role</label>
                <select id="ed-role" name="role" class="pt-fi" x-model="edit.role">
                    @foreach($roles as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach
                </select>
            </div>
            <div>
                <span class="pt-f">Status</span>
                <div class="pt-opts">
                    <label class="pt-opt"><input type="radio" name="status" value="active" x-model="edit.status"><span>Active<small>Gets reminders</small></span></label>
                    <label class="pt-opt"><input type="radio" name="status" value="inactive" x-model="edit.status"><span>Inactive<small>Left the school</small></span></label>
                    <label class="pt-opt"><input type="radio" name="status" value="suspended" x-model="edit.status"><span>Suspended<small>On hold</small></span></label>
                </div>
            </div>
            <div class="pt-g2">
                <div><label class="pt-f" for="ed-occ">Occupation</label><input id="ed-occ" type="text" name="occupation" class="pt-fi" x-model="edit.occupation"></div>
                <div><label class="pt-f" for="ed-work">Workplace</label><input id="ed-work" type="text" name="workplace" class="pt-fi" x-model="edit.workplace"></div>
            </div>
        </div>
        <div class="pt-dlg-f">
            <button type="button" class="ax-tb" @click="edit = null">Cancel</button>
            <button type="submit" class="ax-tb ax-tb-primary">Save changes</button>
        </div>
    </form>
    </template>
</div>

@include('admin.pta._confirm-modal')
</div>
@endsection
