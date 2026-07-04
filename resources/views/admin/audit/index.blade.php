@extends('layouts.app')
@section('page_title', 'Audit Logs')
@section('breadcrumb')<span>Audit Logs</span>@endsection

@section('content')
<div class="space-y-5">

{{-- Header --}}
<div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px">
    <div>
        <h1 style="font-size:20px;font-weight:800;color:#111827">Activity Log</h1>
        <p style="font-size:12px;color:#9ca3af">Track all changes across the system</p>
    </div>
    <div style="display:flex;align-items:center;gap:6px">
        <a href="{{ route('admin.audit.login-history') }}" style="font-size:11px;font-weight:600;padding:6px 14px;border-radius:8px;background:#eff6ff;color:#3b82f6;text-decoration:none">Login History</a>
    </div>
</div>

{{-- Filters --}}
<div class="card" style="padding:14px 18px">
    <form method="GET" style="display:flex;flex-wrap:wrap;align-items:center;gap:10px">
        <select name="action" class="form-input" style="width:auto;font-size:12px">
            <option value="">All Actions</option>
            @foreach($actionTypes as $a)
            <option value="{{ $a }}" {{ request('action') === $a ? 'selected' : '' }}>{{ $a }}</option>
            @endforeach
        </select>
        <select name="user_id" class="form-input" style="width:auto;font-size:12px">
            <option value="">All Users</option>
            @foreach($users as $u)
            <option value="{{ $u->id }}" {{ (int) request('user_id') === $u->id ? 'selected' : '' }}>{{ $u->name }}</option>
            @endforeach
        </select>
        <input type="date" name="date_from" value="{{ request('date_from') }}" class="form-input" style="width:auto;font-size:12px" placeholder="From">
        <input type="date" name="date_to" value="{{ request('date_to') }}" class="form-input" style="width:auto;font-size:12px" placeholder="To">
        <button type="submit" class="btn-primary" style="font-size:11px;padding:6px 14px">Filter</button>
        <a href="{{ route('admin.audit.index') }}" style="font-size:11px;padding:6px 14px;border-radius:8px;background:#f3f4f6;color:#6b7280;text-decoration:none">Clear</a>
    </form>
</div>

{{-- Logs --}}
<div class="card" style="padding:0;overflow:hidden">
    @forelse($logs as $log)
    @php
        $parts = explode('.', $log->action ?? '');
        $module = $parts[0] ?? 'system';
        $event = $parts[1] ?? $log->action;
        $moduleColors = [
            'finance' => 'bg-emerald-100 text-emerald-700',
            'discipline' => 'bg-red-100 text-red-700',
            'grade' => 'bg-blue-100 text-blue-700',
            'grades' => 'bg-blue-100 text-blue-700',
            'student' => 'bg-purple-100 text-purple-700',
            'students' => 'bg-purple-100 text-purple-700',
            'school' => 'bg-amber-100 text-amber-700',
            'user' => 'bg-indigo-100 text-indigo-700',
            'users' => 'bg-indigo-100 text-indigo-700',
            'attendance' => 'bg-cyan-100 text-cyan-700',
            'attendances' => 'bg-cyan-100 text-cyan-700',
            'lms' => 'bg-violet-100 text-violet-700',
            'pta' => 'bg-orange-100 text-orange-700',
            'timetable' => 'bg-teal-100 text-teal-700',
            'finance_payments' => 'bg-emerald-100 text-emerald-700',
            'finance_expenses' => 'bg-emerald-100 text-emerald-700',
        ];
        $mColor = $moduleColors[$module] ?? 'bg-gray-100 text-gray-700';
    @endphp
    <div class="flex items-start gap-4 px-5 py-4 border-b border-gray-50 dark:border-white/3 hover:bg-gray-50/50 dark:hover:bg-white/2 transition-colors" x-data="{ expanded: false }">
        <div class="w-8 h-8 rounded-full flex items-center justify-center flex-shrink-0 {{ $mColor }}" style="font-size:10px;font-weight:800;text-transform:uppercase">
            {{ strtoupper(substr($module, 0, 2)) }}
        </div>
        <div class="flex-1 min-w-0">
            <div class="flex items-center gap-2 flex-wrap">
                <span class="text-xs font-mono font-semibold px-2 py-0.5 rounded {{ $mColor }}">{{ $log->action }}</span>
                <span class="text-xs text-gray-500 dark:text-gray-400">by</span>
                <span class="text-xs font-semibold text-gray-900 dark:text-white">{{ $log->user?->name ?? 'System' }}</span>
            </div>
            @if($log->description)
            <p class="text-xs text-gray-600 dark:text-gray-400 mt-1">{{ $log->description }}</p>
            @endif
            <div class="flex items-center gap-3 mt-1.5">
                <span class="text-[10px] text-gray-400">{{ $log->created_at?->diffForHumans() }}</span>
                <span class="text-[10px] text-gray-300">{{ $log->created_at?->format('d M Y, H:i:s') }}</span>
                @if($log->ip_address)
                <span class="text-[10px] font-mono text-gray-400">{{ $log->ip_address }}</span>
                @endif
                @if($log->model_type)
                <span class="text-[10px] text-gray-400">{{ class_basename($log->model_type) }} #{{ $log->model_id }}</span>
                @endif
            </div>

            {{-- Expandable changes --}}
            @if($log->old_values || $log->new_values)
            <button @click="expanded = !expanded" class="text-[10px] font-semibold text-blue-600 hover:text-blue-800 mt-2 flex items-center gap-1">
                <svg :class="expanded ? 'rotate-90' : ''" class="w-3 h-3 transition-transform" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                <span x-text="expanded ? 'Hide changes' : 'Show changes'"></span>
            </button>
            <div x-show="expanded" x-cloak class="mt-2 text-xs rounded-lg overflow-hidden border border-gray-100 dark:border-white/10">
                @if($log->old_values && $log->new_values)
                <table class="w-full">
                    <thead><tr class="bg-gray-50 dark:bg-white/5"><th class="px-3 py-1.5 text-left text-[10px] font-semibold text-gray-500 uppercase">Field</th><th class="px-3 py-1.5 text-left text-[10px] font-semibold text-red-500 uppercase">Old</th><th class="px-3 py-1.5 text-left text-[10px] font-semibold text-green-500 uppercase">New</th></tr></thead>
                    <tbody>
                    @foreach($log->new_values as $key => $newVal)
                    <tr class="border-t border-gray-50 dark:border-white/5">
                        <td class="px-3 py-1.5 font-mono font-semibold text-gray-700 dark:text-gray-300">{{ $key }}</td>
                        <td class="px-3 py-1.5 text-red-600 bg-red-50/50">{{ Str::limit(is_array($log->old_values[$key] ?? null) ? json_encode($log->old_values[$key]) : ($log->old_values[$key] ?? '—'), 60) }}</td>
                        <td class="px-3 py-1.5 text-green-600 bg-green-50/50">{{ Str::limit(is_array($newVal) ? json_encode($newVal) : ($newVal ?? '—'), 60) }}</td>
                    </tr>
                    @endforeach
                    </tbody>
                </table>
                @elseif($log->new_values)
                <div class="px-3 py-2">
                    @foreach($log->new_values as $k => $v)
                    <span class="inline-block bg-green-100 text-green-700 px-1.5 py-0.5 rounded mr-1 mb-1 text-[10px] font-mono">{{ $k }}: {{ Str::limit(is_array($v) ? json_encode($v) : (string)$v, 30) }}</span>
                    @endforeach
                </div>
                @elseif($log->old_values)
                <div class="px-3 py-2">
                    @foreach($log->old_values as $k => $v)
                    <span class="inline-block bg-red-100 text-red-700 px-1.5 py-0.5 rounded mr-1 mb-1 text-[10px] font-mono">{{ $k }}: {{ Str::limit(is_array($v) ? json_encode($v) : (string)$v, 30) }}</span>
                    @endforeach
                </div>
                @endif
            </div>
            @endif
        </div>
    </div>
    @empty
    <div style="padding:60px;text-align:center">
        <svg style="width:40px;height:40px;color:#e5e7eb;margin:0 auto 12px" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
        <p style="font-size:14px;font-weight:600;color:#6b7280">No audit logs</p>
        <p style="font-size:12px;color:#9ca3af;margin-top:4px">Activity will appear here as changes are made.</p>
    </div>
    @endforelse
</div>

@if($logs->hasPages())
<div class="mt-4">{{ $logs->links() }}</div>
@endif

</div>
@endsection
