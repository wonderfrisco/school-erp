@extends('layouts.app')
@section('page_title', 'Health Dashboard')
@section('content')
<div class="space-y-5">
@include('admin.dashboard._role-switcher')

<div class="flex items-center justify-between gap-4">
    <div>
        <h1 class="text-xl font-bold text-gray-900 dark:text-white">Health & Clinic Dashboard</h1>
        <p class="text-xs text-gray-400 mt-0.5">Student health overview &middot; {{ now()->format('d F Y') }}</p>
    </div>
    <a href="{{ route('admin.health.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold px-3 py-2.5 rounded-xl text-white" style="background:var(--primary)">Health Module</a>
</div>

<div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
    {{-- Health Records --}}
    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm p-4 flex items-start gap-3" style="border-top:3px solid var(--primary)">
        <div class="w-9 h-9 rounded-xl flex items-center justify-center flex-shrink-0 mt-0.5" style="background:color-mix(in srgb, var(--primary) 12%, white)">
            <svg class="w-4.5 h-4.5" style="color:var(--primary)" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
        </div>
        <div>
            <p class="text-2xl font-black text-gray-900 dark:text-white leading-none">{{ $totalRecords }}</p>
            <p class="text-[10px] text-gray-400 mt-1">Health Records</p>
        </div>
    </div>
    {{-- With Conditions --}}
    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-amber-100 dark:border-amber-900/30 shadow-sm p-4 flex items-start gap-3" style="border-top:3px solid #f59e0b">
        <div class="w-9 h-9 rounded-xl flex items-center justify-center flex-shrink-0 mt-0.5 bg-amber-50 dark:bg-amber-900/20">
            <svg class="w-4.5 h-4.5 text-amber-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/></svg>
        </div>
        <div>
            <p class="text-2xl font-black text-amber-500 leading-none">{{ $conditions }}</p>
            <p class="text-[10px] text-gray-400 mt-1">With Conditions</p>
        </div>
    </div>
    {{-- With Allergies --}}
    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-red-100 dark:border-red-900/30 shadow-sm p-4 flex items-start gap-3" style="border-top:3px solid #ef4444">
        <div class="w-9 h-9 rounded-xl flex items-center justify-center flex-shrink-0 mt-0.5 bg-red-50 dark:bg-red-900/20">
            <svg class="w-4.5 h-4.5 text-red-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
        </div>
        <div>
            <p class="text-2xl font-black text-red-500 leading-none">{{ $allergies }}</p>
            <p class="text-[10px] text-gray-400 mt-1">With Allergies</p>
        </div>
    </div>
    {{-- Incidents --}}
    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-violet-100 dark:border-violet-900/30 shadow-sm p-4 flex items-start gap-3" style="border-top:3px solid #7c3aed">
        <div class="w-9 h-9 rounded-xl flex items-center justify-center flex-shrink-0 mt-0.5 bg-violet-50 dark:bg-violet-900/20">
            <svg class="w-4.5 h-4.5 text-violet-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
        </div>
        <div>
            <p class="text-2xl font-black text-violet-600 leading-none">{{ $incidents }}</p>
            <p class="text-[10px] text-gray-400 mt-1">Incidents (Month)</p>
        </div>
    </div>
</div>

{{-- Recent incidents --}}
<div class="card p-0 overflow-hidden">
    <div class="px-5 py-3 bg-gray-50 dark:bg-gray-700/30 border-b border-gray-100 dark:border-gray-700">
        <h3 class="text-xs font-bold text-gray-500 uppercase tracking-wider">Recent Health Incidents</h3>
    </div>
    @forelse($recentIncidents as $inc)
    <div class="px-5 py-2.5 flex items-center gap-3 border-b border-gray-50 dark:border-gray-700/50">
        <span class="w-7 h-7 rounded-full bg-red-50 text-red-500 flex items-center justify-center text-[9px] font-bold">
            {{ strtoupper(substr($inc->student?->full_name ?? '?', 0, 1)) }}
        </span>
        <div class="flex-1">
            <p class="text-xs font-medium text-gray-700 dark:text-gray-300">{{ $inc->student?->full_name }}</p>
            <p class="text-[9px] text-gray-400">{{ $inc->type ?? $inc->description ?? 'Incident' }} &middot; {{ $inc->created_at?->diffForHumans() }}</p>
        </div>
        <span class="text-[9px] font-bold px-2 py-0.5 rounded-full {{ ($inc->severity ?? '') === 'critical' ? 'bg-red-50 text-red-500' : 'bg-amber-50 text-amber-500' }}">{{ $inc->severity ?? 'minor' }}</span>
    </div>
    @empty
    <div class="py-8 text-center text-xs text-gray-400">No recent incidents</div>
    @endforelse
</div>

{{-- Quick stats --}}
<div class="card p-5">
    <h3 class="text-sm font-bold text-gray-900 dark:text-white mb-3">Health Records Coverage</h3>
    @php $coverage = \App\Models\Student::where('is_active', true)->count(); $pct = $coverage > 0 ? round($totalRecords / $coverage * 100) : 0; @endphp
    <div class="flex items-center gap-3">
        <div class="flex-1 h-2.5 bg-gray-100 dark:bg-gray-700 rounded-full overflow-hidden">
            <div class="h-full rounded-full" style="width:{{ min($pct, 100) }}%;background:var(--primary)"></div>
        </div>
        <span class="text-sm font-bold" style="color:var(--primary)">{{ $pct }}%</span>
    </div>
    <p class="text-[10px] text-gray-400 mt-2">{{ $totalRecords }} of {{ $coverage }} active students have health records</p>
</div>
</div>
@endsection
