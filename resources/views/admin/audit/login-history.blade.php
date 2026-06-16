@extends('layouts.app')
@section('page_title','Login History')
@section('breadcrumb')
    <a href="{{ route('admin.audit.index') }}" class="hover:text-primary-600">Audit</a>
    <span class="mx-2">/</span><span>Login History</span>
@endsection
@section('content')
<div class="space-y-6">
    <h1 class="text-2xl font-bold">Login History</h1>
    <div class="card p-0 overflow-hidden">
        <table class="school-table">
            <thead><tr><th>User</th><th>Status</th><th>IP</th><th>Login At</th><th>Logout At</th></tr></thead>
            <tbody>
                @forelse($history as $h)
                <tr>
                    <td><p class="font-medium text-sm">{{ $h->user?->name }}</p><p class="text-xs text-gray-400">{{ $h->user?->email }}</p></td>
                    <td><span class="{{ $h->status==='success'?'badge-green':'badge-red' }}">{{ ucfirst($h->status) }}</span></td>
                    <td class="font-mono text-xs">{{ $h->ip_address }}</td>
                    <td class="text-sm">{{ $h->login_at?->format('d/m/Y H:i') }}</td>
                    <td class="text-sm text-gray-500">{{ $h->logout_at?->format('H:i') ?? '—' }}</td>
                </tr>
                @empty
                <tr><td colspan="5" class="text-center py-8 text-gray-400">No login history.</td></tr>
                @endforelse
            </tbody>
        </table>
        @if($history->hasPages())<div class="px-6 py-4 border-t">{{ $history->withQueryString()->links() }}</div>@endif
    </div>
</div>
@endsection
