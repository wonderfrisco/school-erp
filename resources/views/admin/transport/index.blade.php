@extends('layouts.app')
@section('page_title','Transport')
@section('content')
<div class="space-y-6">
    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Transport Management</h1>
        <div class="flex gap-2">
            <a href="{{ route('admin.transport.unallocated') }}" class="btn-secondary">Unallocated Students</a>
            @can('manage_transport')
            <a href="{{ route('admin.transport.routes.create') }}" class="btn-primary">+ New Route</a>
            @endcan
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
        @forelse($routes as $route)
        <div class="card">
            <div class="flex items-start justify-between mb-3">
                <div>
                    <h3 class="font-semibold text-gray-900 dark:text-white">{{ $route->route_name }}</h3>
                    @if($route->assigned_driver_name)
                    <p class="text-xs text-gray-500 dark:text-slate-400 mt-0.5">Driver: {{ $route->assigned_driver_name }}</p>
                    @endif
                </div>
                <span class="badge-blue text-xs">{{ $route->allocations_count }} students</span>
            </div>

            @if($route->vehicle_registration_number)
            <p class="text-xs text-gray-500 dark:text-slate-400">🚌 {{ $route->vehicle_registration_number }} ({{ $route->vehicle_capacity }} seats)</p>
            @endif

            @if($route->contact_phone)
            <p class="text-xs text-gray-500 dark:text-slate-400 mt-1">📞 {{ $route->contact_phone }}</p>
            @endif

            @php $stops = is_array($route->stops) ? $route->stops : (json_decode($route->stops, true) ?? []); @endphp
            @if(!empty($stops))
            <div class="mt-3">
                <p class="text-xs font-medium text-gray-500 dark:text-slate-400 mb-1">Stops:</p>
                <div class="flex flex-wrap gap-1">
                    @foreach($stops as $stop)
                    <span class="badge-gray text-xs">{{ $stop }}</span>
                    @endforeach
                </div>
            </div>
            @endif

            <div class="mt-3 flex gap-2">
                @can('manage_transport')
                <a href="{{ route('admin.transport.routes.edit',$route) }}" class="text-xs text-gray-500 dark:text-slate-400 hover:underline">Edit</a>
                @endcan
            </div>
        </div>
        @empty
        <div class="col-span-3 card text-center py-10 text-gray-400 dark:text-slate-500">
            <p class="text-sm">No transport routes configured.</p>
        </div>
        @endforelse
    </div>
</div>
@endsection
