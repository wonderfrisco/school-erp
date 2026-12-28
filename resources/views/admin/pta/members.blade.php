@extends('layouts.app')
@section('page_title', 'PTA Members')
@section('breadcrumb')<a href="{{ route('admin.pta.index') }}" class="hover:underline" style="color:var(--primary)">PTA</a><span class="mx-2">/</span><span>Members</span>@endsection

@section('content')
@php $enrollStatus = \Illuminate\Support\Facades\Cache::get(\App\Jobs\AutoEnrollPtaParentsJob::statusKey(auth()->user()->school_id)); @endphp
@if($enrollStatus && ($enrollStatus['running'] ?? false))
<div class="mb-4 flex items-center gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-800 dark:bg-emerald-900/20 dark:text-emerald-300">
    <svg class="h-4 w-4 animate-spin flex-shrink-0" fill="none" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" opacity=".25"/><path d="M22 12a10 10 0 00-10-10" stroke="currentColor" stroke-width="3" stroke-linecap="round"/></svg>
    <span>Auto-enrolment is running in the background — <strong>{{ number_format($enrollStatus['remaining'] ?? 0) }}</strong> guardians left,
        {{ number_format($enrollStatus['enrolled'] ?? 0) }} enrolled so far. Refresh to update.</span>
</div>
@endif
<div class="space-y-5" x-data="{
    showAdd: false, search: '', filterRole: '', filterStatus: '',
    totalCount: {{ $members->total() }},
    get visibleCount() {
        return document.querySelectorAll('.member-row:not([style*=display\3a none])').length;
    },
    filterRows() {
        const q = this.search.toLowerCase();
        const role = this.filterRole;
        const status = this.filterStatus;
        document.querySelectorAll('.member-row').forEach(row => {
            const name = row.dataset.name || '';
            const r = row.dataset.role || '';
            const s = row.dataset.status || '';
            const match = (!q || name.includes(q)) && (!role || r === role) && (!status || s === status);
            row.style.display = match ? '' : 'none';
        });
    },
    confirmModal: false, confirmAction: '', confirmTitle: '', confirmMsg: '', confirmBtnText: 'Confirm', confirmBtnClass: 'text-red-600 hover:bg-red-50', confirmIcon: 'warning', confirmFormMethod: 'POST',
    showConfirm(a,t,m,btn,cls,icon,method) { this.confirmAction=a; this.confirmTitle=t; this.confirmMsg=m; this.confirmBtnText=btn||'Confirm'; this.confirmBtnClass=cls||'text-red-600 hover:bg-red-50'; this.confirmIcon=icon||'warning'; this.confirmFormMethod=method||'POST'; this.confirmModal=true; }
}" x-effect="filterRows()">

{{-- Header --}}
<div class="flex flex-wrap items-center justify-between gap-4">
    <div class="flex items-center gap-4">
        <div class="w-12 h-12 rounded-2xl flex items-center justify-center flex-shrink-0" style="background:linear-gradient(135deg, var(--primary), color-mix(in srgb, var(--primary) 80%, black))">
            <svg class="w-6 h-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
        </div>
        <div>
            <h1 class="text-xl font-extrabold text-gray-900 dark:text-white">PTA Members</h1>
            <p class="text-xs text-gray-400 mt-0.5">{{ $members->total() }} members registered</p>
        </div>
    </div>
    <div class="flex items-center gap-2">
        <button type="button" @click="showConfirm('{{ route('admin.pta.auto-enroll') }}', 'Auto-Enroll Parents', 'Enroll all parents/guardians with active students as PTA members.<br><br>Parents without portal accounts will have accounts created automatically. Those with an email can set a password via <strong>Forgot password</strong> on the parent login.{{ $guardiansWithoutAccount > 0 ? '<br><br><strong>' . $guardiansWithoutAccount . '</strong> guardians without accounts will be processed.' : '' }}', 'Enroll All', 'text-emerald-600 hover:bg-emerald-50', 'action', 'POST')"
            class="inline-flex items-center gap-1.5 text-xs font-semibold px-3 py-2.5 rounded-xl bg-emerald-50 text-emerald-600 border border-emerald-200 hover:bg-emerald-100 transition-colors">
            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
            Auto-Enroll
        </button>
        <a href="{{ route('admin.pta.members.export') }}" style="display:inline-flex;align-items:center;gap:4px;font-size:11px;font-weight:600;padding:8px 12px;border-radius:12px;background:#f3f4f6;color:#374151;text-decoration:none" onmouseover="this.style.background='#e5e7eb'" onmouseout="this.style.background='#f3f4f6'">
            <svg style="width:14px;height:14px" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
            Export
        </a>
        <button type="button" @click="showConfirm('{{ route('admin.pta.deactivate-graduated') }}', 'Cleanup Members', 'Deactivate members whose children have all graduated or left.<br>Executives will be kept active.', 'Deactivate', 'text-red-600 hover:bg-red-50', 'warning', 'POST')"
            class="inline-flex items-center gap-1.5 text-xs font-semibold px-3 py-2.5 rounded-xl bg-gray-100 dark:bg-gray-700 text-gray-500 hover:bg-gray-200 transition-colors">Cleanup</button>
        <button @click="showAdd = true" class="inline-flex items-center gap-1.5 text-xs font-semibold px-4 py-2.5 rounded-xl text-white transition-all hover:-translate-y-0.5" style="background:var(--primary);box-shadow:0 10px 15px -3px color-mix(in srgb, var(--primary) 20%, transparent)">
            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
            Add Member
        </button>
    </div>
</div>

{{-- Stats --}}
<div class="card p-0 overflow-hidden">
    <div class="p-4 flex flex-wrap items-center gap-5">
        <div class="flex items-center gap-2.5">
            <span class="w-8 h-8 rounded-lg flex items-center justify-center text-[10px] font-black" style="background:var(--primary-soft);color:var(--primary)">{{ $totalActive }}</span>
            <div><p class="text-xs font-bold text-gray-900 dark:text-white leading-none">{{ $totalActive }}</p><p class="text-[9px] text-gray-400">Active</p></div>
        </div>
        <div class="hidden sm:block h-6 w-px bg-gray-200 dark:bg-gray-700"></div>
        <div class="flex items-center gap-2.5">
            <span class="w-8 h-8 rounded-lg flex items-center justify-center text-[10px] font-black bg-violet-50 text-violet-600">{{ $executives }}</span>
            <div><p class="text-xs font-bold text-gray-900 dark:text-white leading-none">{{ $executives }}</p><p class="text-[9px] text-gray-400">Executives</p></div>
        </div>
        <div class="flex items-center gap-2.5">
            <span class="w-8 h-8 rounded-lg flex items-center justify-center text-[10px] font-black bg-gray-100 text-gray-400">{{ $totalInactive }}</span>
            <div><p class="text-xs font-bold text-gray-900 dark:text-white leading-none">{{ $totalInactive }}</p><p class="text-[9px] text-gray-400">Inactive</p></div>
        </div>
        @if($guardiansWithoutAccount > 0)
        <div class="flex items-center gap-2.5">
            <span class="w-8 h-8 rounded-lg flex items-center justify-center text-[10px] font-black bg-amber-50 text-amber-600">{{ $guardiansWithoutAccount }}</span>
            <div><p class="text-xs font-bold text-amber-600 leading-none">{{ $guardiansWithoutAccount }}</p><p class="text-[9px] text-gray-400">No Account</p></div>
        </div>
        @endif
    </div>
</div>

{{-- Filters --}}
<div class="card" style="padding:12px">
    <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap">
        <input type="text" x-model="search" class="form-input" style="font-size:12px;padding:8px 12px;flex:1;min-width:180px;width:auto" placeholder="Search members...">
        <select x-model="filterRole" class="form-input" style="font-size:12px;padding:8px 12px;width:auto;min-width:120px">
            <option value="">All Roles</option>
            @foreach(\App\Models\PtaMember::ROLES as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach
        </select>
        <select x-model="filterStatus" class="form-input" style="font-size:12px;padding:8px 12px;width:auto;min-width:110px">
            <option value="">All Status</option>
            <option value="active">Active</option>
            <option value="inactive">Inactive</option>
            <option value="suspended">Suspended</option>
        </select>
        <button x-show="search || filterRole || filterStatus" x-cloak @click="search=''; filterRole=''; filterStatus=''" style="color:#9ca3af;font-size:11px;cursor:pointer;background:none;border:none">&times; Clear</button>
        <span style="font-size:10px;color:#9ca3af;margin-left:auto" x-text="visibleCount + ' of ' + totalCount"></span>
    </div>
</div>

{{-- Members table --}}
<div class="card p-0 overflow-hidden">
    <div class="hidden sm:grid grid-cols-12 gap-2 px-5 py-2.5 bg-gray-50 dark:bg-gray-700/30 text-[10px] font-bold text-gray-400 uppercase tracking-wider">
        <div class="col-span-3">Member</div><div class="col-span-2">Contact</div><div class="col-span-2">Role</div><div class="col-span-1">Occupation</div><div class="col-span-1 text-center">Status</div><div class="col-span-1 text-center">Score</div><div class="col-span-2 text-right">Actions</div>
    </div>
    <div class="divide-y divide-gray-50 dark:divide-gray-700/50">
        @forelse($members as $m)
        <div class="member-row grid grid-cols-12 gap-2 items-center px-5 py-3.5 group hover:bg-gray-50/50 transition-colors"
            data-name="{{ strtolower($m->user?->name ?? '') }}" data-role="{{ $m->role }}" data-status="{{ $m->status }}">
            <div class="col-span-6 sm:col-span-3">
                <div style="display:flex;align-items:center;gap:10px">
                    <span class="w-9 h-9 rounded-xl flex items-center justify-center text-[10px] font-bold flex-shrink-0 {{ $m->isExecutive() ? '' : 'bg-gray-100 dark:bg-gray-700 text-gray-500' }}" @if($m->isExecutive()) style="background:var(--primary-soft);color:var(--primary)" @endif>{{ strtoupper(substr($m->user?->name ?? '?', 0, 2)) }}</span>
                    <p class="text-xs font-semibold text-gray-900 dark:text-white">{{ $m->user?->name }}</p>
                </div>
            </div>
            @php $gd = $guardianData[$m->user_id] ?? null; $phone = $gd?->phone_number ?? $m->user?->phone ?? null; @endphp
            <div class="col-span-6 sm:col-span-2">
                @if($phone)<p class="text-[10px] text-gray-600 dark:text-gray-400">{{ $phone }}</p>@endif
                @if($m->user?->email)<p class="text-[9px] text-gray-400 truncate">{{ $m->user->email }}</p>@endif
                @if(!$phone && !$m->user?->email)<p class="text-[9px] text-gray-300">—</p>@endif
            </div>
            <div class="col-span-3 sm:col-span-2">
                <span class="text-[9px] font-bold px-2 py-0.5 rounded-full {{ $m->isExecutive() ? '' : 'bg-gray-100 text-gray-500 dark:bg-gray-700' }}" @if($m->isExecutive()) style="background:var(--primary-soft);color:var(--primary)" @endif>{{ \App\Models\PtaMember::ROLES[$m->role] ?? $m->role }}</span>
            </div>
            <div class="col-span-3 sm:col-span-1 text-xs text-gray-500 truncate">{{ $m->occupation ?? $gd?->occupation ?? '—' }}</div>
            <div class="col-span-3 sm:col-span-1 text-center">
                <span class="text-[9px] font-bold px-1.5 py-0.5 rounded-full {{ $m->status === 'active' ? 'bg-emerald-50 text-emerald-600' : ($m->status === 'suspended' ? 'bg-red-50 text-red-500' : 'bg-gray-100 text-gray-400') }}">{{ $m->status }}</span>
            </div>
            <div class="col-span-3 sm:col-span-1 text-center">
                <span class="text-xs font-bold {{ $m->engagement_score > 50 ? 'text-emerald-600' : ($m->engagement_score > 20 ? 'text-amber-500' : 'text-gray-300') }}">{{ $m->engagement_score }}</span>
            </div>
            <div class="col-span-6 sm:col-span-2 flex items-center justify-end gap-1 opacity-0 group-hover:opacity-100 transition-all">
                <button type="button" @click="showConfirm('{{ route('admin.pta.members.destroy', $m) }}', 'Remove Member', 'Remove <strong>{{ $m->user?->name }}</strong> from PTA?', 'Remove', 'text-red-600 hover:bg-red-50', 'warning', 'DELETE')"
                    class="w-7 h-7 rounded-lg flex items-center justify-center text-gray-300 hover:text-red-500 hover:bg-red-50 transition-all" title="Remove">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                </button>
            </div>
        </div>
        @empty
        <div class="py-16 text-center">
            <div class="w-16 h-16 rounded-full flex items-center justify-center mx-auto mb-4" style="background:var(--primary-soft)">
                <svg class="w-8 h-8" style="color:var(--primary)" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
            </div>
            <p class="text-sm font-bold text-gray-900 dark:text-white">No members found</p>
            <p class="text-xs text-gray-400 mt-1">Use Auto-Enroll to add all parents at once, or add individually.</p>
        </div>
        @endforelse
    </div>
    @if($members->hasPages())<div class="p-3 border-t border-gray-100 dark:border-gray-700">{{ $members->withQueryString()->links() }}</div>@endif
</div>

{{-- Add Member Modal --}}
<div x-show="showAdd" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" x-transition.opacity>
    <div class="fixed inset-0 bg-black/50 backdrop-blur-sm" @click="showAdd = false"></div>
    <div class="relative bg-white dark:bg-gray-800 rounded-2xl shadow-2xl max-w-md w-full z-10 overflow-hidden" @click.stop>
        <div class="px-6 py-4 flex items-center gap-3" style="background:linear-gradient(90deg, var(--primary), color-mix(in srgb, var(--primary) 80%, black))">
            <svg class="w-5 h-5 text-white/80" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/></svg>
            <h3 class="text-sm font-bold text-white">Add PTA Member</h3>
        </div>
        <form method="POST" action="{{ route('admin.pta.members.store') }}" class="p-6 space-y-4">
            @csrf
            <div>
                <label class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider">Parent Account <span class="text-red-500">*</span></label>
                <select name="user_id" required class="form-input w-full text-sm mt-1">
                    <option value="">Select parent...</option>
                    @foreach($parents as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach
                </select>
                @if($parents->isEmpty())<p class="text-[9px] text-amber-500 mt-1">No unregistered parents with accounts. Use Auto-Enroll to create accounts for all guardians.</p>@endif
            </div>
            <div>
                <label class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider">Role</label>
                <select name="role" class="form-input w-full text-sm mt-1">
                    @foreach(\App\Models\PtaMember::ROLES as $k => $v)<option value="{{ $k }}" {{ $k === 'member' ? 'selected' : '' }}>{{ $v }}</option>@endforeach
                </select>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div><label class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider">Occupation</label><input type="text" name="occupation" class="form-input w-full text-sm mt-1" placeholder="e.g. Teacher, Engineer"></div>
                <div><label class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider">Workplace</label><input type="text" name="workplace" class="form-input w-full text-sm mt-1" placeholder="e.g. GES, MTN"></div>
            </div>
            <div class="flex gap-2 pt-1">
                <button type="submit" class="flex-1 inline-flex items-center justify-center gap-1.5 px-4 py-2.5 text-sm font-bold text-white rounded-xl transition-all" style="background:var(--primary)">Add Member</button>
                <button type="button" @click="showAdd = false" class="px-4 py-2.5 text-sm font-semibold text-gray-500 bg-gray-100 dark:bg-gray-700 rounded-xl hover:bg-gray-200 transition-colors">Cancel</button>
            </div>
        </form>
    </div>
</div>

@include('admin.pta._confirm-modal')
</div>
@endsection
