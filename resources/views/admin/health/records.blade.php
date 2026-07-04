@extends('layouts.app')
@section('page_title', 'Medical Records')
@section('breadcrumb')
<a href="{{ route('admin.health.index') }}" class="hover:text-emerald-600">Health</a>
<span class="mx-2">/</span><span>Medical Records</span>
@endsection

@section('content')
<div class="space-y-5">

{{-- Header --}}
<div class="flex flex-wrap items-center justify-between gap-4">
    <div class="flex items-center gap-4">
        <div class="w-12 h-12 rounded-2xl flex items-center justify-center shadow-sm flex-shrink-0" style="background:linear-gradient(135deg,#10b981,#059669)">
            <svg class="w-6 h-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
        </div>
        <div>
            <h1 class="text-2xl font-extrabold text-gray-900 dark:text-white">Medical Records</h1>
            <p class="text-sm text-gray-400 mt-0.5">Search for a student to view or edit their health record</p>
        </div>
    </div>
    @php
        $exportParams = array_filter(['class_id' => request('class_id'), 'filter' => request('filter'), 'blood_group' => request('blood_group')], fn($v) => $v);
    @endphp
    <a href="{{ route('admin.health.records.export.excel') }}?{{ http_build_query($exportParams) }}"
       class="inline-flex items-center gap-1.5 text-xs font-semibold px-3.5 py-2 rounded-xl border shadow-sm" style="background:#f0fdf4;border-color:#bbf7d0;color:#059669">
        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
        Export All
    </a>
</div>

{{-- Quick stats --}}
@php $rs = $recordStats; @endphp
<div class="grid grid-cols-2 md:grid-cols-5 gap-3">
    <div class="card p-3.5 text-center">
        <p class="text-xl font-extrabold text-gray-900 dark:text-white">{{ $rs['totalActive'] }}</p>
        <p class="text-[10px] text-gray-400 mt-0.5">Total Students</p>
    </div>
    <div class="card p-3.5 text-center">
        <p class="text-xl font-extrabold text-emerald-600">{{ $rs['withRecord'] }}</p>
        <p class="text-[10px] text-gray-400 mt-0.5">With Records</p>
        @if($rs['totalActive'] > 0)
        <div class="mt-1.5 h-1.5 bg-gray-100 dark:bg-gray-700 rounded-full overflow-hidden">
            <div class="h-full bg-emerald-500 rounded-full" style="width:{{ round($rs['withRecord']/$rs['totalActive']*100) }}%"></div>
        </div>
        @endif
    </div>
    <div class="card p-3.5 text-center">
        <p class="text-xl font-extrabold {{ $rs['withoutRecord'] > 0 ? 'text-red-500' : 'text-emerald-600' }}">{{ $rs['withoutRecord'] }}</p>
        <p class="text-[10px] text-gray-400 mt-0.5">Missing Records</p>
    </div>
    <div class="card p-3.5 text-center">
        <p class="text-xl font-extrabold text-amber-500">{{ $rs['withAllergies'] }}</p>
        <p class="text-[10px] text-gray-400 mt-0.5">With Allergies</p>
    </div>
    <div class="card p-3.5 text-center">
        <p class="text-xl font-extrabold text-orange-500">{{ $rs['withConditions'] }}</p>
        <p class="text-[10px] text-gray-400 mt-0.5">With Conditions</p>
    </div>
</div>

{{-- Filters + Student list --}}
<div class="card p-0">
    <form method="GET" class="flex items-center gap-2 p-3 border-b border-gray-100 dark:border-gray-700 flex-wrap">
        <div class="relative flex-1 min-w-[200px]">
            <svg class="w-3.5 h-3.5 text-gray-300 absolute left-3 top-1/2 -translate-y-1/2" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Search student name or index number..."
                   class="w-full h-9 pl-9 pr-3 text-xs border border-gray-200 dark:border-gray-600 rounded-lg bg-gray-50 dark:bg-gray-900/50" onchange="this.form.submit()">
        </div>
        <select name="class_id" class="h-9 text-xs border border-gray-200 dark:border-gray-600 rounded-lg px-2.5 bg-gray-50 dark:bg-gray-900/50" onchange="this.form.submit()">
            <option value="">All Classes</option>
            @foreach($classes as $c)<option value="{{ $c->id }}" {{ request('class_id') == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>@endforeach
        </select>
        <select name="filter" class="h-9 text-xs border border-gray-200 dark:border-gray-600 rounded-lg px-2.5 bg-gray-50 dark:bg-gray-900/50" onchange="this.form.submit()">
            <option value="">All Students</option>
            <option value="no_record" {{ request('filter') === 'no_record' ? 'selected' : '' }}>Missing Records</option>
            <option value="has_allergies" {{ request('filter') === 'has_allergies' ? 'selected' : '' }}>Has Allergies</option>
            <option value="has_conditions" {{ request('filter') === 'has_conditions' ? 'selected' : '' }}>Has Conditions</option>
        </select>
        <select name="blood_group" class="h-9 text-xs border border-gray-200 dark:border-gray-600 rounded-lg px-2.5 bg-gray-50 dark:bg-gray-900/50" onchange="this.form.submit()">
            <option value="">Blood Group</option>
            @foreach(['A+','A-','B+','B-','AB+','AB-','O+','O-'] as $bg)<option value="{{ $bg }}" {{ request('blood_group') === $bg ? 'selected' : '' }}>{{ $bg }}</option>@endforeach
        </select>
        @if(request()->hasAny(['search','class_id','filter','blood_group']))
        <a href="{{ route('admin.health.records') }}" class="h-9 flex items-center px-2 text-gray-400 hover:text-red-500" title="Clear">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
        </a>
        @endif
    </form>

    {{-- Student rows — click to open medical record --}}
    <div class="divide-y divide-gray-50 dark:divide-gray-700/50">
        @forelse($students as $s)
        @php
            $hr = $s->healthRecord;
            $hasRecord = !!$hr;
            $hasAlert  = $hasRecord && $hr->hasConditions();
        @endphp
        <a href="{{ route('admin.health.show', $s) }}"
           class="flex items-center gap-3 px-4 py-3 hover:bg-emerald-50/50 dark:hover:bg-emerald-900/10 transition-colors group">
            {{-- Avatar --}}
            <div class="w-9 h-9 rounded-full flex items-center justify-center flex-shrink-0 text-xs font-bold
                {{ $hasAlert ? 'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400' : ($hasRecord ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400' : 'bg-gray-100 text-gray-400 dark:bg-gray-700 dark:text-gray-500') }}">
                {{ strtoupper(substr($s->full_name, 0, 1)) }}
            </div>

            {{-- Name + index --}}
            <div class="flex-1 min-w-0">
                <p class="text-sm font-semibold text-gray-900 dark:text-white truncate group-hover:text-emerald-700 dark:group-hover:text-emerald-400 transition-colors">{{ $s->full_name }}</p>
                <div class="flex items-center gap-2 text-[10px] text-gray-400">
                    <span class="font-mono">{{ $s->index_number }}</span>
                    @if($s->class)<span>&middot; {{ $s->class->name }}</span>@endif
                </div>
            </div>

            {{-- Quick badges --}}
            <div class="flex items-center gap-1.5 flex-shrink-0">
                @if($hr?->blood_group)
                <span class="text-[9px] font-bold px-1.5 py-0.5 rounded bg-red-50 text-red-700 dark:bg-red-900/20 dark:text-red-400">{{ $hr->blood_group }}</span>
                @endif
                @if($hr?->allergies)
                <span class="text-[9px] font-bold px-1.5 py-0.5 rounded bg-amber-50 text-amber-700 dark:bg-amber-900/20 dark:text-amber-400" title="{{ $hr->allergies }}">Allergies</span>
                @endif
                @if($hr?->known_conditions)
                <span class="text-[9px] font-bold px-1.5 py-0.5 rounded bg-orange-50 text-orange-700 dark:bg-orange-900/20 dark:text-orange-400" title="{{ $hr->known_conditions }}">Conditions</span>
                @endif
                @if(!$hasRecord)
                <span class="text-[9px] font-bold px-1.5 py-0.5 rounded bg-red-50 text-red-500 dark:bg-red-900/20 dark:text-red-400">No Record</span>
                @endif
            </div>

            {{-- Arrow --}}
            <svg class="w-4 h-4 text-gray-300 dark:text-gray-600 group-hover:text-emerald-500 transition-colors flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
        </a>
        @empty
        <div class="py-12 text-center text-gray-400">
            <svg class="w-10 h-10 mx-auto mb-3 opacity-40" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
            <p class="text-sm font-medium">No students found</p>
            <p class="text-xs mt-1">Try a different search or filter.</p>
        </div>
        @endforelse
    </div>

    @if($students->hasPages())
    <div class="p-3 border-t border-gray-100 dark:border-gray-700">{{ $students->links() }}</div>
    @endif
</div>

</div>
@endsection
