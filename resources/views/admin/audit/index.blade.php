@extends('layouts.app')
@section('page_title','Audit Logs')
@section('content')
<div class="space-y-6">
    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-bold">Audit Logs</h1>
        <a href="{{ route('admin.audit.login-history') }}" class="btn-secondary">Login History</a>
    </div>
    <div class="card py-3">
        <form method="GET" class="flex flex-wrap gap-3">
            <input type="text" name="event" value="{{ request('event') }}" placeholder="Filter by event…" class="form-input">
            <input type="date" name="date_from" value="{{ request('date_from') }}" class="form-input">
            <input type="date" name="date_to" value="{{ request('date_to') }}" class="form-input">
            <button type="submit" class="btn-primary">Filter</button>
            <a href="{{ route('admin.audit.index') }}" class="btn-secondary">Clear</a>
        </form>
    </div>
    <div class="card p-0 overflow-hidden">
        <table class="school-table">
            <thead><tr><th>Event</th><th>User</th><th>IP</th><th>Changes</th><th>When</th></tr></thead>
            <tbody>
                @forelse($logs as $log)
                <tr>
                    <td><span class="font-mono text-xs bg-gray-100 dark:bg-gray-700 px-2 py-0.5 rounded">{{ $log->event }}</span></td>
                    <td class="text-sm">{{ $log->user?->name ?? 'System' }}</td>
                    <td class="font-mono text-xs text-gray-500">{{ $log->ip_address }}</td>
                    <td class="text-xs text-gray-500 max-w-xs">
                        @if($log->new_values)
                            @foreach(array_slice((array)$log->new_values,0,3) as $k=>$v)
                            <span class="inline-block bg-green-100 text-green-700 px-1 rounded mr-1 mb-0.5">{{ $k }}: {{ Str::limit((string)$v,15) }}</span>
                            @endforeach
                        @else—@endif
                    </td>
                    <td class="text-xs text-gray-500">{{ $log->created_at?->format('d/m/Y H:i') }}</td>
                </tr>
                @empty
                <tr><td colspan="5" class="text-center py-8 text-gray-400">No audit logs.</td></tr>
                @endforelse
            </tbody>
        </table>
        @if($logs->hasPages())<div class="px-6 py-4 border-t">{{ $logs->withQueryString()->links() }}</div>@endif
    </div>
</div>
@endsection
