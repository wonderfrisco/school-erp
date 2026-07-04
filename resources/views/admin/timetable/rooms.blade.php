@extends('layouts.app')
@section('page_title', 'Rooms')
@section('breadcrumb')
<a href="{{ route('admin.timetable.index') }}" class="hover:text-blue-600">Timetable</a>
<span class="mx-2">/</span><span>Rooms</span>
@endsection

@section('content')
<div class="space-y-5" x-data="{ confirmModal: false, confirmAction: '', confirmTitle: '', confirmMsg: '', confirmBtnText: 'Delete', confirmBtnClass: 'text-red-600 hover:bg-red-50 dark:hover:bg-red-900/20', confirmIcon: 'warning', confirmFormMethod: 'DELETE', showConfirm(a, t, m) { this.confirmAction = a; this.confirmTitle = t; this.confirmMsg = m; this.confirmModal = true; } }">

<div class="flex flex-wrap items-center justify-between gap-4">
    <div>
        <h1 class="text-xl font-extrabold text-gray-900 dark:text-white">Room Management</h1>
        <p class="text-xs text-gray-400">{{ $rooms->count() }} rooms configured</p>
    </div>
    <button type="button" onclick="document.getElementById('room-modal').classList.remove('hidden')"
            class="btn-primary text-sm px-4 py-2">+ Add Room</button>
</div>

<div class="card p-0">
    <table class="school-table">
        <thead><tr><th>Room</th><th class="hidden sm:table-cell">Type</th><th class="text-center">Capacity</th><th class="text-center">Utilization</th><th class="text-right">Actions</th></tr></thead>
        <tbody>
            @forelse($rooms as $r)
            <tr>
                <td><p class="font-semibold text-gray-900 dark:text-white text-sm">{{ $r->name }}</p>@if($r->code)<p class="text-[10px] text-gray-400">{{ $r->code }}</p>@endif</td>
                <td class="hidden sm:table-cell"><span class="text-[10px] font-semibold px-2 py-0.5 rounded-full bg-blue-50 text-blue-700 dark:bg-blue-900/20 dark:text-blue-400">{{ \App\Models\TimetableRoom::TYPES[$r->type] ?? $r->type }}</span></td>
                <td class="text-center text-sm">{{ $r->capacity ?? '—' }}</td>
                <td class="text-center">
                    <div class="flex items-center justify-center gap-2">
                        <div class="w-16 h-1.5 bg-gray-100 dark:bg-gray-700 rounded-full overflow-hidden"><div class="h-full rounded-full" style="width:{{ $r->utilizationRate() }}%;background:var(--primary)"></div></div>
                        <span class="text-xs font-semibold {{ $r->utilizationRate() > 80 ? 'text-red-500' : 'text-gray-600 dark:text-gray-400' }}">{{ $r->utilizationRate() }}%</span>
                    </div>
                </td>
                <td class="text-right">
                    <button type="button" @click="showConfirm('{{ route('admin.timetable.rooms.destroy', $r) }}', 'Delete Room', 'Are you sure you want to delete <strong>{{ $r->name }}</strong>?')" class="text-xs text-gray-400 hover:text-red-500">Delete</button>
                </td>
            </tr>
            @empty
            <tr><td colspan="5" class="text-center py-8 text-gray-400 text-sm">No rooms configured.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

{{-- Add Room Modal --}}
<div id="room-modal" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4">
    <div class="fixed inset-0 bg-black/50 backdrop-blur-sm" onclick="this.parentElement.classList.add('hidden')"></div>
    <div class="relative bg-white dark:bg-gray-800 rounded-2xl shadow-2xl max-w-sm w-full z-10 overflow-hidden">
        <div class="px-6 py-4" style="background:linear-gradient(90deg, var(--primary), color-mix(in srgb, var(--primary) 80%, black))"><h3 class="text-sm font-bold text-white">Add Room</h3></div>
        <form method="POST" action="{{ route('admin.timetable.rooms.store') }}" class="p-6 space-y-4">
            @csrf
            <div><label class="form-label">Name <span class="text-red-500">*</span></label><input type="text" name="name" required class="form-input w-full text-sm" placeholder="e.g. Lab 1, Hall A"></div>
            <div class="grid grid-cols-2 gap-3">
                <div><label class="form-label">Code</label><input type="text" name="code" class="form-input w-full text-sm" placeholder="L1"></div>
                <div><label class="form-label">Capacity</label><input type="number" name="capacity" min="1" class="form-input w-full text-sm" placeholder="40"></div>
            </div>
            <div><label class="form-label">Type</label><select name="type" class="form-input w-full text-sm">@foreach(\App\Models\TimetableRoom::TYPES as $k=>$v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select></div>
            <button type="submit" class="btn-primary w-full">Add Room</button>
        </form>
    </div>
</div>
@include('admin.timetable._confirm-modal')
</div>
@endsection
