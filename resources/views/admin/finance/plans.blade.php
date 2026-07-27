@extends('layouts.app')
@section('page_title', 'Payment Plans')

@section('content')
@php $currency = current_school()?->currency() ?? 'GHS'; @endphp

<div style="display:flex;flex-direction:column;gap:16px">

{{-- Header --}}
<div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px">
    <div>
        <h1 style="font-size:20px;font-weight:800;color:#111827">Payment Plans</h1>
        <p style="font-size:11px;color:#9ca3af;margin-top:2px">Instalment agreements for {{ $selectedTerm?->name ?? 'all terms' }}</p>
    </div>
    <a href="{{ route('admin.finance.plan.create') }}" class="btn-primary" style="font-size:12px;display:flex;align-items:center;gap:6px">
        <svg style="width:14px;height:14px" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
        New Plan
    </a>
</div>

{{-- Stats --}}
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(140px,1fr));gap:12px">
    @foreach([
        ['label'=>'Total Plans',    'value'=>$stats['total'],     'color'=>'#6b7280'],
        ['label'=>'Active',         'value'=>$stats['active'],    'color'=>'#059669'],
        ['label'=>'Completed',      'value'=>$stats['completed'], 'color'=>'#3b82f6'],
        ['label'=>'Overdue Tranches','value'=>$stats['overdue'],  'color'=>'#dc2626'],
        ['label'=>'Outstanding',    'value'=>$currency.' '.number_format($stats['outstanding'],2), 'color'=>'#d97706'],
    ] as $s)
    <div style="background:#fff;border:1px solid rgba(0,0,0,.07);border-radius:10px;padding:14px 16px">
        <p style="font-size:10px;font-weight:600;color:#9ca3af;text-transform:uppercase;letter-spacing:.05em">{{ $s['label'] }}</p>
        <p style="font-size:20px;font-weight:800;color:{{ $s['color'] }};margin-top:4px">{{ $s['value'] }}</p>
    </div>
    @endforeach
</div>

{{-- Filters --}}
<form method="GET" style="display:flex;flex-wrap:wrap;gap:8px;align-items:flex-end">
    <select name="term_id" onchange="this.form.submit()" style="font-size:12px;padding:6px 10px;border:1px solid #e5e7eb;border-radius:6px;background:#fff">
        <option value="">All Terms</option>
        @foreach($terms as $t)
        <option value="{{ $t->id }}" {{ request('term_id', $selectedTerm?->id) == $t->id ? 'selected' : '' }}>
            {{ $t->name }} — {{ $t->academicYear?->name }}
        </option>
        @endforeach
    </select>
    <select name="class_id" onchange="this.form.submit()" style="font-size:12px;padding:6px 10px;border:1px solid #e5e7eb;border-radius:6px;background:#fff">
        <option value="">All Classes</option>
        @foreach($classes as $c)
        <option value="{{ $c->id }}" {{ request('class_id') == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
        @endforeach
    </select>
    <select name="status" onchange="this.form.submit()" style="font-size:12px;padding:6px 10px;border:1px solid #e5e7eb;border-radius:6px;background:#fff">
        <option value="">All Statuses</option>
        <option value="active"    {{ request('status') === 'active'    ? 'selected' : '' }}>Active</option>
        <option value="completed" {{ request('status') === 'completed' ? 'selected' : '' }}>Completed</option>
        <option value="cancelled" {{ request('status') === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
    </select>
    <div style="display:flex;gap:6px;flex:1;min-width:180px">
        <input type="text" name="search" value="{{ request('search') }}" placeholder="Search student name or ID…"
            style="flex:1;font-size:12px;padding:6px 10px;border:1px solid #e5e7eb;border-radius:6px">
        <button type="submit" style="padding:6px 12px;font-size:12px;border-radius:6px;background:var(--primary,#059669);color:#fff;border:none;cursor:pointer">Go</button>
    </div>
</form>

{{-- Table --}}
<div style="background:#fff;border:1px solid rgba(0,0,0,.07);border-radius:12px;overflow:hidden">
    <div style="overflow-x:auto">
    <table style="width:100%;border-collapse:collapse;font-size:12px">
        <thead>
            <tr style="background:#f9fafb;border-bottom:1px solid #f3f4f6">
                <th style="padding:10px 14px;text-align:left;font-size:10px;font-weight:700;color:#6b7280;text-transform:uppercase">Student</th>
                <th style="padding:10px 14px;text-align:right;font-size:10px;font-weight:700;color:#6b7280;text-transform:uppercase">Total</th>
                <th style="padding:10px 14px;text-align:right;font-size:10px;font-weight:700;color:#6b7280;text-transform:uppercase">Paid</th>
                <th style="padding:10px 14px;text-align:right;font-size:10px;font-weight:700;color:#6b7280;text-transform:uppercase">Outstanding</th>
                <th style="padding:10px 14px;text-align:left;font-size:10px;font-weight:700;color:#6b7280;text-transform:uppercase">Progress</th>
                <th style="padding:10px 14px;text-align:left;font-size:10px;font-weight:700;color:#6b7280;text-transform:uppercase">Next Due</th>
                <th style="padding:10px 14px;text-align:left;font-size:10px;font-weight:700;color:#6b7280;text-transform:uppercase">Status</th>
                <th style="padding:10px 14px"></th>
            </tr>
        </thead>
        <tbody>
        @forelse($plans as $plan)
        @php
            $next  = $plan->nextDueTranche();
            $pct   = $plan->progressPercent();
            $outstanding = $plan->outstandingAmount();
            $statusColors = ['active'=>['#059669','#ecfdf5'],'completed'=>['#3b82f6','#eff6ff'],'cancelled'=>['#6b7280','#f3f4f6']];
            [$sc,$sb] = $statusColors[$plan->status] ?? ['#6b7280','#f3f4f6'];
        @endphp
        <tr style="border-bottom:1px solid #f9fafb" onmouseover="this.style.background='#fafafa'" onmouseout="this.style.background=''">
            <td style="padding:12px 14px">
                <p style="font-weight:600;color:#111827">{{ $plan->student?->full_name }}</p>
                <p style="font-size:10px;color:#9ca3af">{{ $plan->student?->index_number }} · {{ $plan->student?->class_?->name }}</p>
            </td>
            <td style="padding:12px 14px;text-align:right;font-weight:600;color:#111827;font-variant-numeric:tabular-nums">{{ $currency }} {{ number_format($plan->total_amount, 2) }}</td>
            <td style="padding:12px 14px;text-align:right;color:#059669;font-variant-numeric:tabular-nums">{{ $currency }} {{ number_format($plan->paid_amount, 2) }}</td>
            <td style="padding:12px 14px;text-align:right;color:{{ $outstanding > 0 ? '#d97706' : '#6b7280' }};font-weight:600;font-variant-numeric:tabular-nums">
                {{ $currency }} {{ number_format($outstanding, 2) }}
            </td>
            <td style="padding:12px 14px;min-width:120px">
                <div style="display:flex;align-items:center;gap:6px">
                    <div style="flex:1;height:6px;background:#f3f4f6;border-radius:3px;overflow:hidden">
                        <div style="height:100%;width:{{ $pct }}%;background:{{ $pct >= 100 ? '#059669' : '#f59e0b' }};border-radius:3px;transition:width .3s"></div>
                    </div>
                    <span style="font-size:10px;font-weight:600;color:#6b7280;white-space:nowrap">{{ $pct }}%</span>
                </div>
            </td>
            <td style="padding:12px 14px">
                @if($next)
                    <span style="font-size:11px;color:{{ $next->isOverdue() ? '#dc2626' : ($next->isDueSoon() ? '#d97706' : '#374151') }};font-weight:{{ $next->isOverdue() || $next->isDueSoon() ? '700' : '400' }}">
                        {{ $currency }} {{ number_format($next->amount, 2) }}<br>
                        <span style="font-size:10px;font-weight:400">{{ $next->due_date->format('d M Y') }}
                            @if($next->isOverdue()) <span style="color:#dc2626">(Overdue)</span>
                            @elseif($next->isDueSoon()) <span style="color:#d97706">(Due soon)</span>
                            @endif
                        </span>
                    </span>
                @else
                    <span style="color:#9ca3af;font-size:11px">—</span>
                @endif
            </td>
            <td style="padding:12px 14px">
                <span style="font-size:10px;font-weight:700;padding:2px 8px;border-radius:8px;background:{{ $sb }};color:{{ $sc }}">
                    {{ ucfirst($plan->status) }}
                </span>
            </td>
            <td style="padding:12px 14px">
                <a href="{{ route('admin.finance.plan', $plan) }}" style="font-size:11px;color:var(--primary,#059669);font-weight:600;text-decoration:none">View →</a>
            </td>
        </tr>
        @empty
        <tr>
            <td colspan="8" style="padding:40px;text-align:center;font-size:12px;color:#9ca3af">
                No payment plans found. <a href="{{ route('admin.finance.plan.create') }}" style="color:var(--primary,#059669)">Create the first one</a>.
            </td>
        </tr>
        @endforelse
        </tbody>
    </table>
    </div>
</div>

{{ $plans->withQueryString()->links() }}

</div>
@endsection
