@extends('layouts.app')
@section('page_title', 'House Dashboard')
@section('content')
<div class="space-y-5">
@include('admin.dashboard._role-switcher')

@if(!($house ?? null))
<div class="card p-10 text-center"><p class="text-sm text-gray-400">You are not assigned to a house.</p></div>
@else
<div class="flex items-center justify-between gap-4">
    <div class="flex items-center gap-3">
        <span class="w-12 h-12 rounded-2xl flex items-center justify-center text-white font-black text-lg" style="background:{{ $house->color?->hex_code ?? 'var(--primary)' }}">{{ strtoupper(substr($house->name, 0, 2)) }}</span>
        <div>
            <h1 class="text-xl font-bold text-gray-900 dark:text-white">{{ $house->name }}</h1>
            <p class="text-xs text-gray-400 mt-0.5">House Dashboard &middot; {{ $memberCount }} members</p>
        </div>
    </div>
</div>

<div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
    <div class="card p-4 relative overflow-hidden"><div class="absolute top-0 left-0 w-full h-0.5" style="background:{{ $house->color?->hex_code ?? 'var(--primary)' }}"></div>
        <p class="text-2xl font-black text-gray-900 dark:text-white">{{ $memberCount }}</p><p class="text-[10px] text-gray-400 mt-1">Members</p></div>
    <div class="card p-4 relative overflow-hidden"><div class="absolute top-0 left-0 w-full h-0.5 bg-emerald-500"></div>
        <p class="text-2xl font-black text-emerald-600">{{ (int)($att->present ?? 0) }}</p><p class="text-[10px] text-gray-400 mt-1">Present Today</p></div>
    <div class="card p-4 relative overflow-hidden"><div class="absolute top-0 left-0 w-full h-0.5 bg-red-500"></div>
        <p class="text-2xl font-black text-red-500">{{ (int)($att->absent ?? 0) }}</p><p class="text-[10px] text-gray-400 mt-1">Absent Today</p></div>
    <div class="card p-4 relative overflow-hidden"><div class="absolute top-0 left-0 w-full h-0.5 bg-amber-500"></div>
        <p class="text-2xl font-black text-amber-500">{{ (int)($att->late ?? 0) }}</p><p class="text-[10px] text-gray-400 mt-1">Late Today</p></div>
</div>

{{-- Recent Discipline --}}
<div class="card p-0 overflow-hidden">
    <div class="px-5 py-3 bg-gray-50 dark:bg-gray-700/30 border-b border-gray-100 dark:border-gray-700">
        <h3 class="text-xs font-bold text-gray-500 uppercase tracking-wider">Recent Discipline Records</h3>
    </div>
    @forelse($recentDiscipline as $d)
    <div class="px-5 py-2.5 flex items-center gap-3 border-b border-gray-50 dark:border-gray-700/50">
        <span class="w-7 h-7 rounded-full bg-red-50 text-red-500 flex items-center justify-center text-[9px] font-bold">{{ strtoupper(substr($d->student?->full_name ?? '?', 0, 1)) }}</span>
        <div class="flex-1">
            <p class="text-xs font-medium text-gray-700 dark:text-gray-300">{{ $d->student?->full_name }}</p>
            <p class="text-[9px] text-gray-400">{{ $d->offense ?? $d->type ?? 'Incident' }} &middot; {{ $d->created_at->diffForHumans() }}</p>
        </div>
        <span class="text-[9px] font-bold px-2 py-0.5 rounded-full {{ ($d->status ?? '') === 'resolved' ? 'bg-emerald-50 text-emerald-600' : 'bg-amber-50 text-amber-600' }}">{{ $d->status ?? 'pending' }}</span>
    </div>
    @empty
    <div class="py-8 text-center text-xs text-gray-400">No recent discipline records</div>
    @endforelse
</div>
@endif
</div>
@endsection
