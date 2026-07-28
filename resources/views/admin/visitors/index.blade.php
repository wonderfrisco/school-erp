@extends('layouts.app')
@section('page_title', 'Visitor Management')
@section('breadcrumb')<span>Visitors</span>@endsection

@section('content')
<div class="space-y-5">

<div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px">
    <div>
        <h1 style="font-size:20px;font-weight:800;color:#111827">Visitor Management</h1>
        <p style="font-size:12px;color:#9ca3af">Front-desk sign-in log and on-site visitor tracking</p>
    </div>
    @if(current_school())
    <a href="{{ route('kiosk.visitors.show', current_school()->slug) }}" target="_blank" class="btn-primary" style="font-size:12px;padding:8px 16px;gap:6px">
        Open Kiosk
    </a>
    @endif
</div>

{{-- Stats --}}
<div style="display:grid;grid-template-columns:repeat(auto-fill, minmax(140px, 1fr));gap:12px">
    @foreach([
        ['On Site', $stats['on_site'], '#059669', 'bg-emerald-50'],
        ['Today', $stats['today'], 'var(--primary)', 'bg-emerald-50'],
        ['This Week', $stats['this_week'], '#6b7280', 'bg-gray-50'],
    ] as [$label, $count, $color, $bg])
    <div class="card" style="padding:14px;text-align:center">
        <p style="font-size:24px;font-weight:900;color:{{ $color }}">{{ $count }}</p>
        <p style="font-size:10px;font-weight:600;color:#9ca3af">{{ $label }}</p>
    </div>
    @endforeach
</div>

{{-- Filters --}}
<div class="card" style="padding:14px 18px">
    <form method="GET" style="display:flex;flex-wrap:wrap;align-items:center;gap:10px">
        <select name="status" class="form-input" style="width:auto;font-size:12px">
            <option value="">All Statuses</option>
            @foreach(\App\Models\Visitor::STATUSES as $k => $v)<option value="{{ $k }}" {{ request('status') === $k ? 'selected' : '' }}>{{ $v }}</option>@endforeach
        </select>
        <input type="text" name="search" value="{{ request('search') }}" class="form-input" style="width:auto;font-size:12px;flex:1;min-width:150px" placeholder="Search name, badge, phone...">
        <button type="submit" class="btn-primary" style="font-size:11px;padding:6px 14px">Filter</button>
        <a href="{{ route('admin.visitors.index') }}" style="font-size:11px;padding:6px 14px;border-radius:8px;background:#f3f4f6;color:#6b7280;text-decoration:none">Clear</a>
    </form>
</div>

{{-- Visitor List --}}
<div class="card" style="padding:0;overflow:hidden">
    <table class="school-table">
        <thead><tr><th>Visitor</th><th>Phone</th><th>Host</th><th>Purpose</th><th>Badge</th><th>Status</th><th>Checked In</th><th></th></tr></thead>
        <tbody>
            @forelse($visits as $v)
            @php
                $sc = $v->status === 'checked_in' ? 'bg-emerald-100 text-emerald-700' : 'bg-gray-100 text-gray-700';
            @endphp
            <tr>
                <td style="font-weight:600">{{ $v->visitor_name }}</td>
                <td style="font-size:11px;color:#6b7280">{{ $v->phone }}</td>
                <td style="font-size:11px;color:#6b7280">{{ $v->host?->full_name ?? '—' }}</td>
                <td style="font-size:11px;color:#6b7280">{{ \Illuminate\Support\Str::limit($v->purpose, 40) }}</td>
                <td style="font-size:11px;font-family:monospace">{{ $v->badge_code }}</td>
                <td><span class="text-[10px] font-bold px-2 py-0.5 rounded-lg {{ $sc }}">{{ \App\Models\Visitor::STATUSES[$v->status] }}</span></td>
                <td style="font-size:10px;color:#9ca3af">{{ $v->checked_in_at->diffForHumans() }}</td>
                <td style="display:flex;gap:10px">
                    <a href="{{ route('admin.visitors.show', $v) }}" style="font-size:11px;font-weight:600;color:var(--primary);text-decoration:none">View</a>
                    @if($v->isOnSite())
                    <form method="POST" action="{{ route('admin.visitors.check-out', $v) }}">
                        @csrf
                        <button type="submit" style="font-size:11px;font-weight:600;color:#ef4444;background:none;border:none;cursor:pointer;padding:0">Check Out</button>
                    </form>
                    @endif
                </td>
            </tr>
            @empty
            <tr><td colspan="8" style="text-align:center;padding:40px;color:#9ca3af">No visitors found.</td></tr>
            @endforelse
        </tbody>
    </table>
    @if($visits->hasPages())<div class="p-4 border-t">{{ $visits->links() }}</div>@endif
</div>
</div>
@endsection
