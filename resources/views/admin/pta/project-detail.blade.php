@extends('layouts.app')
@section('page_title', $project->name)
@section('breadcrumb')<a href="{{ route('admin.pta.index') }}" class="hover:underline" style="color:var(--primary)">PTA</a><span class="mx-2">/</span><a href="{{ route('admin.pta.projects') }}" class="hover:underline" style="color:var(--primary)">Projects</a><span class="mx-2">/</span><span>{{ Str::limit($project->name, 25) }}</span>@endsection

@section('content')
<div class="space-y-5" x-data="{ showUpdate: false, showCommittee: false }">

<div class="flex flex-wrap items-center justify-between gap-4">
    <div>
        <h1 class="text-xl font-extrabold text-gray-900 dark:text-white">{{ $project->name }}</h1>
        <p class="text-xs text-gray-400 mt-0.5">{{ $project->description }}</p>
    </div>
    <div class="flex items-center gap-2">
        <form method="POST" action="{{ route('admin.pta.projects.update', $project) }}" class="flex items-center gap-1.5">
            @csrf @method('PUT')
            <select name="status" class="form-input text-xs py-1.5">
                @foreach(\App\Models\PtaProject::STATUSES as $k => $v)<option value="{{ $k }}" {{ $project->status === $k ? 'selected' : '' }}>{{ $v }}</option>@endforeach
            </select>
            <input type="number" name="progress_percent" value="{{ $project->progress_percent }}" min="0" max="100" class="form-input text-xs py-1.5 w-16">
            <button type="submit" class="text-xs font-bold px-3 py-1.5 rounded-lg text-white" style="background:var(--primary)">Update</button>
        </form>
    </div>
</div>

{{-- Stats --}}
<div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
    <div class="card p-4 relative overflow-hidden"><div class="absolute top-0 left-0 w-full h-0.5" style="background:var(--primary)"></div>
        <p class="text-2xl font-black text-gray-900 dark:text-white">{{ school_money($project->budget) }}</p><p class="text-[10px] text-gray-400 mt-1">Budget</p></div>
    <div class="card p-4 relative overflow-hidden"><div class="absolute top-0 left-0 w-full h-0.5 bg-red-500"></div>
        <p class="text-2xl font-black text-red-500">{{ school_money($project->spent) }}</p><p class="text-[10px] text-gray-400 mt-1">Spent ({{ $project->budgetUsedPct() }}%)</p></div>
    <div class="card p-4 relative overflow-hidden"><div class="absolute top-0 left-0 w-full h-0.5 bg-emerald-500"></div>
        <p class="text-2xl font-black text-emerald-600">{{ $project->progress_percent }}%</p><p class="text-[10px] text-gray-400 mt-1">Progress</p></div>
    <div class="card p-4 relative overflow-hidden"><div class="absolute top-0 left-0 w-full h-0.5 bg-blue-500"></div>
        <p class="text-2xl font-black text-blue-600">{{ $project->committees->count() }}</p><p class="text-[10px] text-gray-400 mt-1">Committee Members</p></div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
    {{-- Committee --}}
    <div class="card p-0 overflow-hidden">
        <div class="px-5 py-3 bg-gray-50 dark:bg-gray-700/30 border-b border-gray-100 dark:border-gray-700 flex items-center justify-between">
            <h3 class="text-xs font-bold text-gray-500 uppercase tracking-wider">Committee</h3>
            <button @click="showCommittee = true" class="text-[10px] font-semibold" style="color:var(--primary)">+ Add</button>
        </div>
        @forelse($project->committees as $c)
        <div class="px-5 py-2.5 flex items-center gap-3 border-b border-gray-50 dark:border-gray-700/50">
            <span class="w-7 h-7 rounded-lg flex items-center justify-center text-[9px] font-bold" style="background:var(--primary-soft);color:var(--primary)">{{ strtoupper(substr($c->member?->user?->name ?? '?', 0, 2)) }}</span>
            <div class="flex-1"><p class="text-xs font-medium text-gray-700 dark:text-gray-300">{{ $c->member?->user?->name }}</p></div>
            <span class="text-[9px] font-bold px-2 py-0.5 rounded-full bg-gray-100 text-gray-500 uppercase">{{ $c->role }}</span>
            <form method="POST" action="{{ route('admin.pta.committee.destroy', $c) }}" class="inline">@csrf @method('DELETE')<button class="text-gray-300 hover:text-red-500"><svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg></button></form>
        </div>
        @empty
        <div class="py-6 text-center text-xs text-gray-400">No committee members yet</div>
        @endforelse
    </div>

    {{-- Updates --}}
    <div class="card p-0 overflow-hidden">
        <div class="px-5 py-3 bg-gray-50 dark:bg-gray-700/30 border-b border-gray-100 dark:border-gray-700 flex items-center justify-between">
            <h3 class="text-xs font-bold text-gray-500 uppercase tracking-wider">Updates ({{ $project->updates->count() }})</h3>
            <button @click="showUpdate = true" class="text-[10px] font-semibold" style="color:var(--primary)">+ Post Update</button>
        </div>
        @forelse($project->updates->sortByDesc('created_at') as $u)
        <div class="px-5 py-3 border-b border-gray-50 dark:border-gray-700/50">
            <p class="text-xs text-gray-700 dark:text-gray-300">{{ $u->update_text }}</p>
            <p class="text-[9px] text-gray-400 mt-1">{{ $u->poster?->name ?? 'Unknown' }} &middot; {{ $u->created_at->diffForHumans() }}</p>
        </div>
        @empty
        <div class="py-6 text-center text-xs text-gray-400">No updates posted</div>
        @endforelse
    </div>
</div>

{{-- Post Update Modal --}}
<div x-show="showUpdate" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" x-transition.opacity>
    <div class="fixed inset-0 bg-black/50 backdrop-blur-sm" @click="showUpdate = false"></div>
    <div class="relative bg-white dark:bg-gray-800 rounded-2xl shadow-2xl max-w-md w-full z-10 overflow-hidden" @click.stop>
        <div class="px-6 py-4" style="background:linear-gradient(90deg, var(--primary), color-mix(in srgb, var(--primary) 80%, black))"><h3 class="text-sm font-bold text-white">Post Update</h3></div>
        <form method="POST" action="{{ route('admin.pta.projects.updates.store', $project) }}" class="p-6 space-y-4">
            @csrf
            <div><label class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider">Update</label><textarea name="update_text" required rows="4" class="form-input w-full text-sm mt-1" placeholder="What's the latest progress?"></textarea></div>
            <div class="flex gap-2"><button type="submit" class="flex-1 btn-primary py-2.5">Post</button><button type="button" @click="showUpdate = false" class="px-4 py-2.5 text-sm text-gray-500 bg-gray-100 rounded-xl">Cancel</button></div>
        </form>
    </div>
</div>

{{-- Add Committee Modal --}}
<div x-show="showCommittee" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" x-transition.opacity>
    <div class="fixed inset-0 bg-black/50 backdrop-blur-sm" @click="showCommittee = false"></div>
    <div class="relative bg-white dark:bg-gray-800 rounded-2xl shadow-2xl max-w-sm w-full z-10 overflow-hidden" @click.stop>
        <div class="px-6 py-4" style="background:linear-gradient(90deg, var(--primary), color-mix(in srgb, var(--primary) 80%, black))"><h3 class="text-sm font-bold text-white">Add Committee Member</h3></div>
        <form method="POST" action="{{ route('admin.pta.projects.committee.store', $project) }}" class="p-6 space-y-4">
            @csrf
            <div><label class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider">Member</label><select name="member_id" required class="form-input w-full text-sm mt-1"><option value="">Select...</option>@foreach($members as $m)<option value="{{ $m->id }}">{{ $m->user?->name }}</option>@endforeach</select></div>
            <div><label class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider">Role</label><select name="role" class="form-input w-full text-sm mt-1"><option value="member">Member</option><option value="chair">Chair</option><option value="secretary">Secretary</option></select></div>
            <div class="flex gap-2"><button type="submit" class="flex-1 btn-primary py-2.5">Add</button><button type="button" @click="showCommittee = false" class="px-4 py-2.5 text-sm text-gray-500 bg-gray-100 rounded-xl">Cancel</button></div>
        </form>
    </div>
</div>

</div>
@endsection
