@extends('layouts.app')
@section('page_title','Create Event')
@section('breadcrumb')
    <a href="{{ route('admin.events.index') }}" class="hover:text-primary-600">Events</a>
    <span class="mx-2">/</span><span>Create</span>
@endsection
@section('content')
<div class="max-w-lg space-y-6">
    <h1 class="text-2xl font-bold">Create Event</h1>
    <div class="card">
        <form method="POST" action="{{ route('admin.events.store') }}" class="space-y-4">
            @csrf
            <div><label class="form-label">Title *</label><input type="text" name="title" required class="form-input w-full"></div>
            <div><label class="form-label">Description</label><textarea name="description" rows="3" class="form-input w-full"></textarea></div>
            <div class="grid grid-cols-2 gap-3">
                <div><label class="form-label">Date *</label><input type="date" name="event_date" required class="form-input w-full"></div>
                <div><label class="form-label">Time</label><input type="time" name="event_time" class="form-input w-full"></div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div><label class="form-label">Type</label>
                    <select name="event_type" class="form-input w-full">
                        @foreach(['academic','sports','cultural','public_holiday','other'] as $t)<option value="{{ $t }}">{{ ucfirst(str_replace('_',' ',$t)) }}</option>@endforeach
                    </select>
                </div>
                <div><label class="form-label">Audience</label>
                    <select name="audience" class="form-input w-full">
                        @foreach(['all','students','staff','parents','alumni'] as $a)<option value="{{ $a }}">{{ ucfirst($a) }}</option>@endforeach
                    </select>
                </div>
            </div>
            <div><label class="form-label">Venue</label><input type="text" name="venue" class="form-input w-full" placeholder="e.g. School Hall, Sports Ground"></div>
            <div class="flex gap-3 justify-end">
                <a href="{{ route('admin.events.index') }}" class="btn-secondary">Cancel</a>
                <button type="submit" class="btn-primary">Create Event</button>
            </div>
        </form>
    </div>
</div>
@endsection
