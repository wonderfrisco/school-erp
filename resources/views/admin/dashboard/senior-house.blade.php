@extends('layouts.app')
@section('page_title', 'Senior House Dashboard')
@section('content')
<div class="space-y-5">
@include('admin.dashboard._role-switcher')

<div class="flex items-center justify-between gap-4">
    <div>
        <h1 class="text-xl font-bold text-gray-900 dark:text-white">Senior House Overview</h1>
        <p class="text-xs text-gray-400 mt-0.5">{{ $houses->count() }} houses &middot; {{ $houses->sum('students_count') }} students &middot; {{ now()->format('d F Y') }}</p>
    </div>
</div>

<div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
    <div class="card p-4 relative overflow-hidden"><div class="absolute top-0 left-0 w-full h-0.5" style="background:var(--primary)"></div>
        <p class="text-2xl font-black text-gray-900 dark:text-white">{{ $houses->count() }}</p><p class="text-[10px] text-gray-400 mt-1">Houses</p></div>
    <div class="card p-4 relative overflow-hidden"><div class="absolute top-0 left-0 w-full h-0.5 bg-blue-500"></div>
        <p class="text-2xl font-black text-blue-600">{{ $houses->sum('students_count') }}</p><p class="text-[10px] text-gray-400 mt-1">Total Members</p></div>
    <div class="card p-4 relative overflow-hidden"><div class="absolute top-0 left-0 w-full h-0.5 bg-red-500"></div>
        <p class="text-2xl font-black text-red-500">{{ $discipline->total ?? 0 }}</p><p class="text-[10px] text-gray-400 mt-1">Incidents (Month)</p></div>
    <div class="card p-4 relative overflow-hidden"><div class="absolute top-0 left-0 w-full h-0.5 bg-emerald-500"></div>
        <p class="text-2xl font-black text-emerald-600">{{ $discipline->resolved ?? 0 }}</p><p class="text-[10px] text-gray-400 mt-1">Resolved</p></div>
</div>

{{-- House cards --}}
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
    @foreach($houses as $h)
    @php $att = $houseAttendance[$h->id] ?? ['present' => 0, 'total' => 0, 'pct' => 0]; @endphp
    <div class="card p-4 relative overflow-hidden">
        <div class="absolute top-0 left-0 w-full h-1 rounded-t-xl" style="background:{{ $h->color?->hex_code ?? 'var(--primary)' }}"></div>
        <div class="flex items-center gap-3 mb-3">
            <span class="w-10 h-10 rounded-xl flex items-center justify-center text-white font-black text-sm" style="background:{{ $h->color?->hex_code ?? 'var(--primary)' }}">{{ strtoupper(substr($h->name, 0, 2)) }}</span>
            <div>
                <p class="text-sm font-bold text-gray-900 dark:text-white">{{ $h->name }}</p>
                <p class="text-[10px] text-gray-400">{{ $h->students_count }} members</p>
            </div>
        </div>
        <div class="flex items-center gap-3 text-[10px]">
            <div class="flex-1">
                <div class="flex justify-between mb-1"><span class="text-gray-400">Attendance</span><span class="font-bold {{ $att['pct'] >= 90 ? 'text-emerald-600' : 'text-amber-500' }}">{{ $att['pct'] }}%</span></div>
                <div class="h-1.5 bg-gray-100 dark:bg-gray-700 rounded-full overflow-hidden">
                    <div class="h-full rounded-full {{ $att['pct'] >= 90 ? 'bg-emerald-500' : 'bg-amber-400' }}" style="width:{{ $att['pct'] }}%"></div>
                </div>
            </div>
        </div>
    </div>
    @endforeach
</div>
</div>
@endsection
