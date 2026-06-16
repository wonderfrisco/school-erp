@extends('layouts.app')
@section('page_title', $route ? 'Edit Route' : 'New Route')
@section('content')
<div class="max-w-lg space-y-6">
    <h1 class="text-2xl font-bold">{{ $route ? 'Edit Route' : 'New Transport Route' }}</h1>
    <div class="card">
        <form method="POST" action="{{ $route ? route('admin.transport.routes.update',$route) : route('admin.transport.routes.store') }}" class="space-y-4">
            @csrf @if($route) @method('PUT') @endif
            <div><label class="form-label">Route Name *</label><input type="text" name="route_name" required value="{{ $route?->route_name }}" class="form-input w-full" placeholder="e.g. Kumasi Central Route"></div>
            <div class="grid grid-cols-2 gap-3">
                <div><label class="form-label">Driver Name</label><input type="text" name="assigned_driver_name" value="{{ $route?->assigned_driver_name }}" class="form-input w-full"></div>
                <div><label class="form-label">Driver Phone</label><input type="tel" name="contact_phone" value="{{ $route?->contact_phone }}" class="form-input w-full"></div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div><label class="form-label">Vehicle Reg. No.</label><input type="text" name="vehicle_registration_number" value="{{ $route?->vehicle_registration_number }}" class="form-input w-full"></div>
                <div><label class="form-label">Vehicle Capacity</label><input type="number" name="vehicle_capacity" value="{{ $route?->vehicle_capacity ?? 50 }}" min="1" class="form-input w-full"></div>
            </div>
            <div>
                <label class="form-label">Stops (comma separated)</label>
                <input type="text" name="stops" class="form-input w-full"
                       value="{{ $route?->stops ? implode(', ', is_array($route->stops) ? $route->stops : json_decode($route->stops,true)??[]) : '' }}"
                       placeholder="Stop 1, Stop 2, Stop 3…">
            </div>
            <div class="flex gap-3 justify-end">
                <a href="{{ route('admin.transport.index') }}" class="btn-secondary">Cancel</a>
                <button type="submit" class="btn-primary">{{ $route ? 'Save Changes' : 'Create Route' }}</button>
            </div>
        </form>
    </div>
</div>
@endsection
