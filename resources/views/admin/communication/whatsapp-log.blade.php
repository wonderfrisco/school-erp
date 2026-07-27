@extends('layouts.app')
@section('page_title', 'WhatsApp Log')

@section('breadcrumb')
    <a href="{{ route('admin.communication.index') }}" class="hover:text-emerald-600">Communication</a>
    <span class="mx-2 text-gray-400">/</span>
    <span class="text-gray-700 dark:text-gray-300">WhatsApp Log</span>
@endsection

@section('content')
<div class="space-y-6">

<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-gray-900 dark:text-white">WhatsApp Log</h1>
        <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">All outgoing WhatsApp messages from this school</p>
    </div>
    <a href="{{ route('admin.communication.index') }}"
       class="text-sm font-semibold text-gray-500 dark:text-slate-400 hover:text-gray-700 dark:hover:text-slate-200">
        ← Back to Communication
    </a>
</div>

{{-- Filters --}}
<form method="GET" class="flex flex-wrap gap-2">
    <select name="status" onchange="this.form.submit()"
            class="text-sm border border-gray-200 dark:border-slate-600 rounded-xl px-3 py-2 bg-white dark:bg-slate-800 text-gray-700 dark:text-slate-300 focus:outline-none focus:ring-2 focus:ring-emerald-500">
        <option value="">All Statuses</option>
        <option value="sent"   {{ request('status') === 'sent'   ? 'selected' : '' }}>Sent</option>
        <option value="failed" {{ request('status') === 'failed' ? 'selected' : '' }}>Failed</option>
    </select>
    <select name="context" onchange="this.form.submit()"
            class="text-sm border border-gray-200 dark:border-slate-600 rounded-xl px-3 py-2 bg-white dark:bg-slate-800 text-gray-700 dark:text-slate-300 focus:outline-none focus:ring-2 focus:ring-emerald-500">
        <option value="">All Contexts</option>
        @foreach(['birthday','fee_reminder','bulk','manual'] as $ctx)
        <option value="{{ $ctx }}" {{ request('context') === $ctx ? 'selected' : '' }}>{{ ucfirst(str_replace('_',' ',$ctx)) }}</option>
        @endforeach
    </select>
</form>

<div class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-200 dark:border-slate-700/60 overflow-hidden">
    <div class="overflow-x-auto">
    <table class="w-full text-sm">
        <thead>
            <tr class="bg-gray-50 dark:bg-slate-800/50 border-b border-gray-100 dark:border-slate-700/60">
                <th class="px-5 py-3 text-left text-[11px] font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wide">Recipient</th>
                <th class="px-5 py-3 text-left text-[11px] font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wide hidden sm:table-cell">Type / Template</th>
                <th class="px-5 py-3 text-left text-[11px] font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wide hidden md:table-cell">Context</th>
                <th class="px-5 py-3 text-left text-[11px] font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wide">Status</th>
                <th class="px-5 py-3 text-left text-[11px] font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wide hidden sm:table-cell">Sent At</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-50 dark:divide-slate-700/40">
        @forelse($logs as $log)
        <tr class="hover:bg-gray-50/60 dark:hover:bg-slate-800/30 transition-colors">
            <td class="px-5 py-3.5">
                <p class="font-semibold text-gray-900 dark:text-white">{{ $log->recipient_phone }}</p>
                @if($log->message)
                <p class="text-xs text-gray-400 dark:text-slate-500 truncate max-w-[180px]">{{ Str::limit($log->message, 60) }}</p>
                @endif
            </td>
            <td class="px-5 py-3.5 hidden sm:table-cell">
                <span class="text-[11px] font-semibold px-2 py-0.5 rounded-full
                    {{ $log->type === 'template' ? 'bg-blue-50 dark:bg-blue-900/20 text-blue-700 dark:text-blue-400' : 'bg-gray-100 dark:bg-slate-800 text-gray-600 dark:text-slate-400' }}">
                    {{ ucfirst($log->type) }}
                </span>
                @if($log->template_name)
                <p class="text-xs text-gray-400 dark:text-slate-500 mt-0.5">{{ $log->template_name }}</p>
                @endif
            </td>
            <td class="px-5 py-3.5 text-xs text-gray-500 dark:text-slate-400 hidden md:table-cell">
                {{ ucfirst(str_replace('_', ' ', $log->context ?? '—')) }}
            </td>
            <td class="px-5 py-3.5">
                <span class="text-[11px] font-semibold px-2.5 py-1 rounded-full
                    {{ $log->status === 'sent' ? 'bg-emerald-50 dark:bg-emerald-900/20 text-emerald-700 dark:text-emerald-400' : 'bg-red-50 dark:bg-red-900/20 text-red-700 dark:text-red-400' }}">
                    {{ ucfirst($log->status) }}
                </span>
            </td>
            <td class="px-5 py-3.5 text-xs text-gray-500 dark:text-slate-400 hidden sm:table-cell">
                {{ $log->sent_at?->format('d M Y, H:i') ?? '—' }}
            </td>
        </tr>
        @empty
        <tr>
            <td colspan="5" class="px-5 py-16 text-center text-sm text-gray-400 dark:text-slate-500">
                No WhatsApp messages found.
            </td>
        </tr>
        @endforelse
        </tbody>
    </table>
    </div>
</div>

{{ $logs->links() }}

</div>
@endsection
