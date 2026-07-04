@extends('layouts.app')
@section('page_title', 'Compare Versions')
@section('breadcrumb')
<a href="{{ route('admin.timetable.index') }}" class="hover:underline" style="color:var(--primary)">Timetable</a>
<span class="mx-2">/</span><span>Compare</span>
@endsection

@section('content')
<div class="space-y-5">

{{-- Header --}}
<div class="flex flex-wrap items-center justify-between gap-4">
    <div class="flex items-center gap-4">
        <div class="w-12 h-12 rounded-2xl flex items-center justify-center flex-shrink-0" style="background:linear-gradient(135deg, var(--primary), color-mix(in srgb, var(--primary) 80%, black))">
            <svg class="w-6 h-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/></svg>
        </div>
        <div>
            <h1 class="text-xl font-extrabold text-gray-900 dark:text-white">Compare Versions</h1>
            <p class="text-xs text-gray-400 mt-0.5">Diff two saved timetable snapshots to see what changed</p>
        </div>
    </div>
    <a href="{{ route('admin.timetable.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold px-3 py-2.5 rounded-xl bg-gray-100 dark:bg-gray-700 text-gray-500 dark:text-gray-300 hover:bg-gray-200 transition-colors">
        <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
        Timetable
    </a>
</div>

@if($versions->isEmpty())
{{-- No versions --}}
<div class="card p-16 text-center">
    <div class="w-16 h-16 rounded-full flex items-center justify-center mx-auto mb-4" style="background:var(--primary-soft)">
        <svg class="w-8 h-8" style="color:var(--primary)" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/></svg>
    </div>
    <p class="text-sm font-bold text-gray-900 dark:text-white">No saved versions yet</p>
    <p class="text-xs text-gray-400 mt-1 mb-4">Save a version from the Class Timetable page first, then come back to compare.</p>
    <a href="{{ route('admin.timetable.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold px-4 py-2.5 rounded-xl text-white" style="background:var(--primary)">Go to Timetable</a>
</div>
@else

{{-- Version selector --}}
<div class="card p-0 overflow-hidden">
    <div class="px-5 py-3 bg-gray-50/50 dark:bg-gray-700/10 border-b border-gray-100 dark:border-gray-700">
        <form method="GET" class="flex flex-wrap items-center gap-3">
            {{-- Version A --}}
            <div class="flex-1 min-w-[200px]">
                <label class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider block mb-1">Version A (Before)</label>
                <select name="version_a" class="form-input w-full text-sm py-2.5 font-semibold">
                    <option value="">Select version...</option>
                    @foreach($versions as $v)
                    <option value="{{ $v->id }}" {{ request('version_a') == $v->id ? 'selected' : '' }}>{{ $v->name }} &middot; {{ $v->created_at->format('d M Y H:i') }} &middot; {{ count($v->snapshot) }} slots</option>
                    @endforeach
                </select>
            </div>

            {{-- Arrow --}}
            <div class="flex items-center justify-center pt-4">
                <div class="w-10 h-10 rounded-xl flex items-center justify-center" style="background:var(--primary-soft)">
                    <svg class="w-5 h-5" style="color:var(--primary)" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6"/></svg>
                </div>
            </div>

            {{-- Version B --}}
            <div class="flex-1 min-w-[200px]">
                <label class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider block mb-1">Version B (After)</label>
                <select name="version_b" class="form-input w-full text-sm py-2.5 font-semibold">
                    <option value="">Select version...</option>
                    @foreach($versions as $v)
                    <option value="{{ $v->id }}" {{ request('version_b') == $v->id ? 'selected' : '' }}>{{ $v->name }} &middot; {{ $v->created_at->format('d M Y H:i') }} &middot; {{ count($v->snapshot) }} slots</option>
                    @endforeach
                </select>
            </div>

            <div class="pt-4">
                <button type="submit" class="inline-flex items-center gap-1.5 text-xs font-bold px-5 py-2.5 rounded-xl text-white transition-all hover:-translate-y-0.5" style="background:var(--primary);box-shadow:0 10px 15px -3px color-mix(in srgb, var(--primary) 20%, transparent)">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/></svg>
                    Compare
                </button>
            </div>
        </form>
    </div>

    {{-- Version list for reference --}}
    <div class="px-5 py-3">
        <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider mb-2">Saved Versions ({{ $versions->count() }})</p>
        <div class="flex flex-wrap gap-2">
            @foreach($versions as $v)
            <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg bg-gray-50 dark:bg-gray-700/30 border border-gray-100 dark:border-gray-700">
                <span class="w-5 h-5 rounded-md flex items-center justify-center" style="background:var(--primary-soft);color:var(--primary)">
                    <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4"/></svg>
                </span>
                <div>
                    <p class="text-[10px] font-semibold text-gray-700 dark:text-gray-300">{{ $v->name }}</p>
                    <p class="text-[8px] text-gray-400">{{ $v->created_at->diffForHumans() }} &middot; {{ count($v->snapshot) }} slots</p>
                </div>
            </div>
            @endforeach
        </div>
    </div>
</div>

@if($diff)
{{-- Results summary --}}
@php $totalChanges = count($diff['added']) + count($diff['removed']) + count($diff['changed']); @endphp
<div class="card p-0 overflow-hidden">
    <div class="p-4 flex flex-wrap items-center gap-4">
        <div class="flex items-center gap-2.5">
            <span class="w-9 h-9 rounded-xl flex items-center justify-center text-sm font-black {{ $totalChanges === 0 ? 'bg-emerald-50 text-emerald-600' : '' }}" @if($totalChanges > 0) style="background:var(--primary-soft);color:var(--primary)" @endif>
                {{ $totalChanges }}
            </span>
            <div>
                <p class="text-xs font-bold text-gray-900 dark:text-white">{{ $totalChanges === 0 ? 'Identical' : $totalChanges . ' Change' . ($totalChanges > 1 ? 's' : '') }}</p>
                <p class="text-[9px] text-gray-400"><strong>{{ $versionA->name }}</strong> → <strong>{{ $versionB->name }}</strong></p>
            </div>
        </div>
        @if($totalChanges > 0)
        <div class="hidden sm:block h-6 w-px bg-gray-200 dark:bg-gray-700"></div>
        @if(count($diff['added']) > 0)
        <div class="flex items-center gap-1.5"><span class="w-6 h-6 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center text-[10px] font-black">+{{ count($diff['added']) }}</span><span class="text-[10px] text-gray-400">Added</span></div>
        @endif
        @if(count($diff['removed']) > 0)
        <div class="flex items-center gap-1.5"><span class="w-6 h-6 rounded-lg bg-red-50 text-red-600 flex items-center justify-center text-[10px] font-black">-{{ count($diff['removed']) }}</span><span class="text-[10px] text-gray-400">Removed</span></div>
        @endif
        @if(count($diff['changed']) > 0)
        <div class="flex items-center gap-1.5"><span class="w-6 h-6 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center text-[10px] font-black">~{{ count($diff['changed']) }}</span><span class="text-[10px] text-gray-400">Changed</span></div>
        @endif
        @endif
    </div>
</div>

@if($totalChanges === 0)
<div class="card p-10 text-center">
    <svg class="w-12 h-12 text-emerald-300 mx-auto mb-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
    <p class="text-sm font-bold text-emerald-600">No differences found</p>
    <p class="text-xs text-gray-400 mt-1">These two versions are identical</p>
</div>
@endif

{{-- Added --}}
@if(!empty($diff['added']))
<div class="card p-0 overflow-hidden">
    <div class="px-5 py-3 border-b border-emerald-100 dark:border-emerald-900/20 flex items-center gap-2" style="background:color-mix(in srgb, #10b981 5%, white)">
        <div class="w-7 h-7 rounded-lg bg-emerald-100 dark:bg-emerald-900/30 flex items-center justify-center">
            <svg class="w-4 h-4 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
        </div>
        <span class="text-xs font-bold text-emerald-700 uppercase tracking-wider">Added ({{ count($diff['added']) }})</span>
    </div>
    <div class="divide-y divide-gray-50 dark:divide-gray-700/50 max-h-72 overflow-y-auto">
        @foreach($diff['added'] as $item)
        <div class="px-5 py-2.5 flex items-center gap-3">
            <span class="w-5 h-5 rounded-full bg-emerald-50 text-emerald-500 flex items-center justify-center flex-shrink-0">
                <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
            </span>
            <span class="text-xs text-emerald-700 dark:text-emerald-400">{{ $item }}</span>
        </div>
        @endforeach
    </div>
</div>
@endif

{{-- Removed --}}
@if(!empty($diff['removed']))
<div class="card p-0 overflow-hidden">
    <div class="px-5 py-3 border-b border-red-100 dark:border-red-900/20 flex items-center gap-2" style="background:color-mix(in srgb, #ef4444 5%, white)">
        <div class="w-7 h-7 rounded-lg bg-red-100 dark:bg-red-900/30 flex items-center justify-center">
            <svg class="w-4 h-4 text-red-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M20 12H4"/></svg>
        </div>
        <span class="text-xs font-bold text-red-700 uppercase tracking-wider">Removed ({{ count($diff['removed']) }})</span>
    </div>
    <div class="divide-y divide-gray-50 dark:divide-gray-700/50 max-h-72 overflow-y-auto">
        @foreach($diff['removed'] as $item)
        <div class="px-5 py-2.5 flex items-center gap-3">
            <span class="w-5 h-5 rounded-full bg-red-50 text-red-500 flex items-center justify-center flex-shrink-0">
                <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M20 12H4"/></svg>
            </span>
            <span class="text-xs text-red-600 dark:text-red-400 line-through">{{ $item }}</span>
        </div>
        @endforeach
    </div>
</div>
@endif

{{-- Changed --}}
@if(!empty($diff['changed']))
<div class="card p-0 overflow-hidden">
    <div class="px-5 py-3 border-b border-amber-100 dark:border-amber-900/20 flex items-center gap-2" style="background:color-mix(in srgb, #f59e0b 5%, white)">
        <div class="w-7 h-7 rounded-lg bg-amber-100 dark:bg-amber-900/30 flex items-center justify-center">
            <svg class="w-4 h-4 text-amber-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/></svg>
        </div>
        <span class="text-xs font-bold text-amber-700 uppercase tracking-wider">Changed ({{ count($diff['changed']) }})</span>
    </div>
    <div class="hidden sm:grid grid-cols-2 gap-0 px-5 py-2 bg-gray-50 dark:bg-gray-700/20 border-b border-gray-100 dark:border-gray-700">
        <span class="text-[9px] font-bold text-gray-400 uppercase tracking-wider">Before</span>
        <span class="text-[9px] font-bold text-gray-400 uppercase tracking-wider">After</span>
    </div>
    <div class="divide-y divide-gray-50 dark:divide-gray-700/50 max-h-72 overflow-y-auto">
        @foreach($diff['changed'] as $ch)
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-0">
            <div class="px-5 py-2.5 flex items-center gap-2 bg-red-50/30 dark:bg-red-900/5 border-r border-gray-100 dark:border-gray-700">
                <svg class="w-3 h-3 text-red-400 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M20 12H4"/></svg>
                <span class="text-xs text-red-500 line-through">{{ $ch['from'] }}</span>
            </div>
            <div class="px-5 py-2.5 flex items-center gap-2 bg-emerald-50/30 dark:bg-emerald-900/5">
                <svg class="w-3 h-3 text-emerald-400 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                <span class="text-xs text-emerald-600 font-semibold">{{ $ch['to'] }}</span>
            </div>
        </div>
        @endforeach
    </div>
</div>
@endif
@endif

@endif
</div>
@endsection
