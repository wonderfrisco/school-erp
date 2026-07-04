@extends('layouts.app')
@section('page_title', 'PTA Projects')
@section('breadcrumb')<a href="{{ route('admin.pta.index') }}" class="hover:underline" style="color:var(--primary)">PTA</a><span class="mx-2">/</span><span>Projects</span>@endsection

@section('content')
<div class="space-y-5" x-data="{ showAdd: false }">

<div class="flex flex-wrap items-center justify-between gap-4">
    <div class="flex items-center gap-4">
        <div class="w-12 h-12 rounded-2xl flex items-center justify-center flex-shrink-0" style="background:linear-gradient(135deg, var(--primary), color-mix(in srgb, var(--primary) 80%, black))">
            <svg class="w-6 h-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
        </div>
        <div>
            <h1 class="text-xl font-extrabold text-gray-900 dark:text-white">PTA Projects</h1>
            <p class="text-xs text-gray-400 mt-0.5">Track projects, budgets, and committees</p>
        </div>
    </div>
    <button @click="showAdd = true" class="inline-flex items-center gap-1.5 text-xs font-semibold px-4 py-2.5 rounded-xl text-white transition-all hover:-translate-y-0.5" style="background:var(--primary)">+ New Project</button>
</div>

{{-- Projects --}}
@forelse($projects as $p)
<div class="card p-5">
    <div class="flex items-start justify-between gap-4 mb-3">
        <div>
            <div class="flex items-center gap-2">
                <h3 class="text-sm font-bold text-gray-900 dark:text-white">{{ $p->name }}</h3>
                <span class="text-[8px] font-bold px-2 py-0.5 rounded-full uppercase tracking-wider
                    {{ $p->status === 'active' ? 'bg-emerald-50 text-emerald-600' : ($p->status === 'completed' ? 'bg-blue-50 text-blue-600' : ($p->status === 'proposed' ? 'bg-amber-50 text-amber-600' : 'bg-gray-100 text-gray-400')) }}">{{ $p->status }}</span>
            </div>
            @if($p->description)<p class="text-[10px] text-gray-400 mt-0.5">{{ Str::limit($p->description, 100) }}</p>@endif
        </div>
        <a href="{{ route('admin.pta.projects.show', $p) }}" class="text-[10px] font-semibold hover:underline flex-shrink-0" style="color:var(--primary)">Details</a>
    </div>

    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mb-3">
        <div><p class="text-[9px] text-gray-400 uppercase">Budget</p><p class="text-sm font-bold text-gray-900 dark:text-white">{{ school_money($p->budget) }}</p></div>
        <div><p class="text-[9px] text-gray-400 uppercase">Spent</p><p class="text-sm font-bold text-red-500">{{ school_money($p->spent) }}</p></div>
        <div><p class="text-[9px] text-gray-400 uppercase">Progress</p><p class="text-sm font-bold" style="color:var(--primary)">{{ $p->progress_percent }}%</p></div>
        <div><p class="text-[9px] text-gray-400 uppercase">Committee</p><p class="text-sm font-bold text-gray-900 dark:text-white">{{ $p->committees_count }} members</p></div>
    </div>

    <div class="flex items-center gap-3">
        <div class="flex-1 h-2 bg-gray-100 dark:bg-gray-700 rounded-full overflow-hidden">
            <div class="h-full rounded-full" style="width:{{ $p->progress_percent }}%;background:var(--primary)"></div>
        </div>
        <span class="text-[10px] font-bold" style="color:var(--primary)">{{ $p->progress_percent }}%</span>
    </div>

    @if($p->start_date || $p->end_date)
    <p class="text-[9px] text-gray-400 mt-2">{{ $p->start_date?->format('d M Y') ?? '—' }} → {{ $p->end_date?->format('d M Y') ?? 'Ongoing' }} &middot; {{ $p->updates_count }} updates</p>
    @endif
</div>
@empty
<div class="card p-16 text-center">
    <div class="w-16 h-16 rounded-full flex items-center justify-center mx-auto mb-4" style="background:var(--primary-soft)">
        <svg class="w-8 h-8" style="color:var(--primary)" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5"/></svg>
    </div>
    <p class="text-sm font-bold text-gray-900 dark:text-white">No projects yet</p>
    <p class="text-xs text-gray-400 mt-1">Create your first PTA project.</p>
</div>
@endforelse

{{-- New Project Modal --}}
<div x-show="showAdd" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" x-transition.opacity>
    <div class="fixed inset-0 bg-black/50 backdrop-blur-sm" @click="showAdd = false"></div>
    <div class="relative bg-white dark:bg-gray-800 rounded-2xl shadow-2xl max-w-md w-full z-10 overflow-hidden" @click.stop>
        <div class="px-6 py-4" style="background:linear-gradient(90deg, var(--primary), color-mix(in srgb, var(--primary) 80%, black))"><h3 class="text-sm font-bold text-white">New Project</h3></div>
        <form method="POST" action="{{ route('admin.pta.projects.store') }}" class="p-6 space-y-4">
            @csrf
            <div><label class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider">Name <span class="text-red-500">*</span></label><input type="text" name="name" required class="form-input w-full text-sm mt-1" placeholder="e.g. School Fence Construction"></div>
            <div><label class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider">Description</label><textarea name="description" rows="2" class="form-input w-full text-sm mt-1"></textarea></div>
            <div class="grid grid-cols-3 gap-3">
                <div><label class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider">Budget</label><input type="number" name="budget" step="0.01" min="0" class="form-input w-full text-sm mt-1" value="0"></div>
                <div><label class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider">Start</label><input type="date" name="start_date" class="form-input w-full text-sm mt-1"></div>
                <div><label class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider">End</label><input type="date" name="end_date" class="form-input w-full text-sm mt-1"></div>
            </div>
            <div class="flex gap-2"><button type="submit" class="flex-1 btn-primary py-2.5">Create</button><button type="button" @click="showAdd = false" class="px-4 py-2.5 text-sm text-gray-500 bg-gray-100 rounded-xl">Cancel</button></div>
        </form>
    </div>
</div>

</div>
@endsection
