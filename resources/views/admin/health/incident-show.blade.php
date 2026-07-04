@extends('layouts.app')
@section('page_title', 'Incident #' . $incident->id)
@section('breadcrumb')
<a href="{{ route('admin.health.index') }}" class="hover:text-emerald-600">Health</a>
<span class="mx-2">/</span><a href="{{ route('admin.health.incidents') }}" class="hover:text-emerald-600">Incidents</a>
<span class="mx-2">/</span><span>#{{ $incident->id }}</span>
@endsection

@section('content')
@php $sc = $incident->severityColor(); $stc = $incident->statusColor(); @endphp
<div class="space-y-5 max-w-3xl">

    <div class="flex items-center justify-between">
        <h1 class="text-xl font-extrabold text-gray-900 dark:text-white">Incident Report #{{ $incident->id }}</h1>
        <a href="{{ route('admin.health.incidents') }}" class="text-xs font-semibold text-gray-400 hover:text-gray-600">← All Incidents</a>
    </div>

    {{-- Status + Severity badges --}}
    <div class="flex items-center gap-2">
        <span class="text-xs font-bold px-2.5 py-1 rounded-full bg-{{ $sc }}-50 text-{{ $sc }}-700 dark:bg-{{ $sc }}-900/20 dark:text-{{ $sc }}-400">{{ $incident->severityLabel() }}</span>
        <span class="text-xs font-bold px-2.5 py-1 rounded-full bg-{{ $stc }}-50 text-{{ $stc }}-700 dark:bg-{{ $stc }}-900/20 dark:text-{{ $stc }}-400">{{ $incident->statusLabel() }}</span>
        <span class="text-xs text-gray-400">{{ $incident->incidentTypeLabel() }} · {{ $incident->incident_datetime->format('d M Y, H:i') }}</span>
    </div>

    {{-- Student info --}}
    <div class="card p-5">
        <div class="flex items-center gap-3 mb-4">
            <div class="w-10 h-10 rounded-full bg-emerald-100 dark:bg-emerald-900/20 flex items-center justify-center text-emerald-700 dark:text-emerald-400 font-bold text-sm">{{ strtoupper(substr($incident->student?->full_name ?? '?', 0, 1)) }}</div>
            <div>
                <p class="font-bold text-gray-900 dark:text-white text-sm">{{ $incident->student?->full_name }}</p>
                <p class="text-xs text-gray-400">{{ $incident->student?->class?->name ?? '—' }} · {{ $incident->student?->index_number }}</p>
            </div>
        </div>

        <div class="grid grid-cols-2 gap-4 text-sm">
            <div><p class="text-[10px] font-bold text-gray-400 uppercase mb-0.5">Location</p><p class="text-gray-700 dark:text-gray-300">{{ $incident->location }}</p></div>
            <div><p class="text-[10px] font-bold text-gray-400 uppercase mb-0.5">Reported By</p><p class="text-gray-700 dark:text-gray-300">{{ $incident->reportedBy?->name ?? '—' }}</p></div>
        </div>
    </div>

    {{-- Description --}}
    <div class="card p-5">
        <h3 class="text-xs font-bold text-gray-400 uppercase mb-2">Description</h3>
        <p class="text-sm text-gray-700 dark:text-gray-300 whitespace-pre-line">{{ $incident->description }}</p>
    </div>

    {{-- Details grid --}}
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        @if($incident->witnesses)
        <div class="card p-5"><h3 class="text-xs font-bold text-gray-400 uppercase mb-2">Witnesses</h3><p class="text-sm text-gray-700 dark:text-gray-300">{{ $incident->witnesses }}</p></div>
        @endif
        @if($incident->first_aid_given)
        <div class="card p-5"><h3 class="text-xs font-bold text-gray-400 uppercase mb-2">First Aid Given</h3><p class="text-sm text-gray-700 dark:text-gray-300">{{ $incident->first_aid_given }}</p></div>
        @endif
        @if($incident->action_taken)
        <div class="card p-5"><h3 class="text-xs font-bold text-gray-400 uppercase mb-2">Action Taken</h3><p class="text-sm text-gray-700 dark:text-gray-300">{{ $incident->action_taken }}</p></div>
        @endif
        @if($incident->resolution_notes)
        <div class="card p-5"><h3 class="text-xs font-bold text-gray-400 uppercase mb-2">Resolution</h3><p class="text-sm text-gray-700 dark:text-gray-300">{{ $incident->resolution_notes }}</p></div>
        @endif
    </div>

    {{-- Notifications --}}
    <div class="flex items-center gap-4 text-xs">
        <span class="flex items-center gap-1 {{ $incident->parent_notified ? 'text-emerald-600' : 'text-gray-400' }}">
            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $incident->parent_notified ? 'M5 13l4 4L19 7' : 'M6 18L18 6M6 6l12 12' }}"/></svg>
            Parent {{ $incident->parent_notified ? 'Notified' : 'Not Notified' }}
        </span>
        <span class="flex items-center gap-1 {{ $incident->headmaster_notified ? 'text-emerald-600' : 'text-gray-400' }}">
            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $incident->headmaster_notified ? 'M5 13l4 4L19 7' : 'M6 18L18 6M6 6l12 12' }}"/></svg>
            Headmaster {{ $incident->headmaster_notified ? 'Notified' : 'Not Notified' }}
        </span>
        @if($incident->referred_to_hospital)
        <span class="flex items-center gap-1 text-red-500">
            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01"/></svg>
            Referred to {{ $incident->hospital_name ?? 'Hospital' }}
        </span>
        @endif
    </div>

    {{-- Update status --}}
    @can('manage_health')
    @if(!in_array($incident->status, ['closed']))
    <div class="card p-5">
        <h3 class="text-xs font-bold text-gray-400 uppercase mb-3">Update Status</h3>
        <form method="POST" action="{{ route('admin.health.incidents.update', $incident) }}" class="space-y-3">
            @csrf @method('PATCH')
            <div class="grid grid-cols-2 gap-3">
                <div><select name="status" class="form-input w-full text-sm">@foreach(\App\Models\HealthIncident::STATUSES as $k => $v)<option value="{{ $k }}" {{ $incident->status === $k ? 'selected' : '' }}>{{ $v }}</option>@endforeach</select></div>
                <div><input type="text" name="action_taken" class="form-input w-full text-sm" placeholder="Additional action taken..." value="{{ $incident->action_taken }}"></div>
            </div>
            <textarea name="resolution_notes" rows="2" class="form-input w-full text-sm" placeholder="Resolution notes...">{{ $incident->resolution_notes }}</textarea>
            <button type="submit" class="btn-primary">Update Incident</button>
        </form>
    </div>
    @endif
    @endcan
</div>
@endsection
