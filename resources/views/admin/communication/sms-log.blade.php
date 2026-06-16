@extends('layouts.app')
@section('page_title','SMS Log')
@section('breadcrumb')
    <a href="{{ route('admin.communication.index') }}" class="hover:text-primary-600">Communication</a>
    <span class="mx-2">/</span><span>SMS Log</span>
@endsection
@section('content')
<div class="space-y-6">
    <h1 class="text-2xl font-bold">SMS Log</h1>
    <div class="card p-0 overflow-hidden">
        <table class="school-table">
            <thead><tr><th>Recipient</th><th>Message</th><th>Provider</th><th>Status</th><th>Sent</th></tr></thead>
            <tbody>
                @forelse($logs as $log)
                <tr>
                    <td class="font-mono text-sm">{{ $log->recipient }}</td>
                    <td class="text-sm max-w-xs">{{ Str::limit($log->message,80) }}</td>
                    <td><span class="badge-gray text-xs capitalize">{{ $log->provider }}</span></td>
                    <td><span class="{{ $log->status==='sent'?'badge-green':'badge-red' }} text-xs">{{ $log->status }}</span></td>
                    <td class="text-sm text-gray-500">{{ $log->sent_at?->format('d/m/Y H:i') }}</td>
                </tr>
                @empty
                <tr><td colspan="5" class="text-center py-8 text-gray-400">No SMS logs yet.</td></tr>
                @endforelse
            </tbody>
        </table>
        @if($logs->hasPages())<div class="px-6 py-4 border-t">{{ $logs->withQueryString()->links() }}</div>@endif
    </div>
</div>
@endsection
