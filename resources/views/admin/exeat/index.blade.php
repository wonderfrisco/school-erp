@extends('layouts.app')
@section('page_title', 'Exeat Management')
@section('breadcrumb')<span>Exeat</span>@endsection

@section('content')
<div class="space-y-5">

<div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px">
    <div>
        <h1 style="font-size:20px;font-weight:800;color:#111827">Exeat Management</h1>
        <p style="font-size:12px;color:#9ca3af">Track student leave requests, approvals, and returns</p>
    </div>
    <a href="{{ route('admin.exeat.create') }}" class="btn-primary" style="font-size:12px;padding:8px 16px;gap:6px">
        <svg style="width:14px;height:14px" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
        New Request
    </a>
</div>

{{-- Stats --}}
<div style="display:grid;grid-template-columns:repeat(auto-fill, minmax(140px, 1fr));gap:12px">
    @foreach([
        ['Pending', $stats['pending'], '#f59e0b', 'bg-amber-50'],
        ['Out', $stats['out'], '#8b5cf6', 'bg-violet-50'],
        ['Overdue', $stats['overdue'], '#f97316', 'bg-orange-50'],
        ['Missing', $stats['missing'], '#ef4444', 'bg-red-50'],
        ['This Term', $stats['this_term'], 'var(--primary)', 'bg-emerald-50'],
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
            @foreach(\App\Models\ExeatRequest::STATUSES as $k => $v)<option value="{{ $k }}" {{ request('status') === $k ? 'selected' : '' }}>{{ $v }}</option>@endforeach
        </select>
        <select name="category" class="form-input" style="width:auto;font-size:12px">
            <option value="">All Categories</option>
            @foreach(\App\Models\ExeatRequest::CATEGORIES as $k => $v)<option value="{{ $k }}" {{ request('category') === $k ? 'selected' : '' }}>{{ $v }}</option>@endforeach
        </select>
        <select name="class_id" class="form-input" style="width:auto;font-size:12px">
            <option value="">All Classes</option>
            @foreach($classes as $c)<option value="{{ $c->id }}" {{ (int)request('class_id') === $c->id ? 'selected' : '' }}>{{ $c->name }}</option>@endforeach
        </select>
        <input type="text" name="search" value="{{ request('search') }}" class="form-input" style="width:auto;font-size:12px;flex:1;min-width:150px" placeholder="Search student...">
        <button type="submit" class="btn-primary" style="font-size:11px;padding:6px 14px">Filter</button>
        <a href="{{ route('admin.exeat.index') }}" style="font-size:11px;padding:6px 14px;border-radius:8px;background:#f3f4f6;color:#6b7280;text-decoration:none">Clear</a>
    </form>
</div>

{{-- Exeat List --}}
<div class="card" style="padding:0;overflow:hidden">
    <table class="school-table">
        <thead><tr><th>Student</th><th>Class</th><th>Category</th><th>Dates</th><th>Status</th><th>Risk</th><th>Requested</th><th></th></tr></thead>
        <tbody>
            @forelse($exeats as $e)
            @php
                $sc = ['pending'=>'bg-amber-100 text-amber-700','approved'=>'bg-blue-100 text-blue-700','denied'=>'bg-red-100 text-red-700','out'=>'bg-violet-100 text-violet-700','returned'=>'bg-emerald-100 text-emerald-700','overdue'=>'bg-orange-100 text-orange-700','missing'=>'bg-red-200 text-red-800'][$e->status] ?? 'bg-gray-100 text-gray-700';
            @endphp
            <tr>
                <td style="font-weight:600">{{ $e->student?->full_name ?? '—' }}</td>
                <td style="font-size:11px;color:#6b7280">{{ $e->student?->class?->name ?? '—' }}</td>
                <td><span style="font-size:9px;font-weight:600;padding:2px 6px;border-radius:6px;background:#f3f4f6;color:#6b7280;text-transform:capitalize">{{ $e->category }}</span></td>
                <td style="font-size:11px">{{ $e->depart_date->format('d M') }} → {{ $e->return_date->format('d M') }}</td>
                <td><span class="text-[10px] font-bold px-2 py-0.5 rounded-lg {{ $sc }}">{{ ucfirst($e->status) }}</span></td>
                <td>
                    @if($e->risk_flag !== 'none')
                    <span style="font-size:9px;font-weight:700;padding:2px 6px;border-radius:6px;{{ $e->risk_flag === 'habitual_late' ? 'background:#fef2f2;color:#ef4444' : 'background:#fffbeb;color:#d97706' }}">{{ str_replace('_', ' ', $e->risk_flag) }}</span>
                    @endif
                </td>
                <td style="font-size:10px;color:#9ca3af">{{ $e->created_at->diffForHumans() }}</td>
                <td><a href="{{ route('admin.exeat.show', $e) }}" style="font-size:11px;font-weight:600;color:var(--primary);text-decoration:none">View</a></td>
            </tr>
            @empty
            <tr><td colspan="8" style="text-align:center;padding:40px;color:#9ca3af">No exeat requests found.</td></tr>
            @endforelse
        </tbody>
    </table>
    @if($exeats->hasPages())<div class="p-4 border-t">{{ $exeats->links() }}</div>@endif
</div>
</div>
@endsection
