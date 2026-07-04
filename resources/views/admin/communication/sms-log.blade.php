@extends('layouts.app')
@section('page_title','SMS Log')
@section('breadcrumb')
    <a href="{{ route('admin.communication.index') }}" class="hover:text-primary-600">Communication</a>
    <span class="mx-2">/</span><span>SMS Log</span>
@endsection
@section('content')
<div class="space-y-6">
    <div style="display:flex;align-items:center;justify-content:space-between">
        <h1 class="text-2xl font-bold">SMS Log</h1>
        <a href="{{ route('admin.communication.sms-log.export') }}" style="font-size:11px;font-weight:600;padding:8px 14px;border-radius:8px;background:#f3f4f6;color:#374151;text-decoration:none;display:inline-flex;align-items:center;gap:4px" onmouseover="this.style.background='#e5e7eb'" onmouseout="this.style.background='#f3f4f6'">
            <svg style="width:14px;height:14px" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
            Export CSV
        </a>
    </div>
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
                    <td class="text-sm text-gray-500 dark:text-slate-400">{{ $log->sent_at?->format('d/m/Y H:i') }}</td>
                </tr>
                @empty
                <tr><td colspan="5" class="text-center py-8 text-gray-400 dark:text-slate-500">No SMS logs yet.</td></tr>
                @endforelse
            </tbody>
        </table>
        @if($logs->hasPages())<div class="px-6 py-4 border-t">{{ $logs->withQueryString()->links() }}</div>@endif
    </div>
</div>
@endsection
