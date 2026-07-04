@extends('layouts.app')
@section('page_title', 'Exeat #' . $exeat->id)
@section('breadcrumb')<a href="{{ route('admin.exeat.index') }}" style="color:var(--primary)">Exeat</a><span class="mx-2">/</span><span>#{{ $exeat->id }}</span>@endsection

@section('content')
@php
    $sc = ['pending'=>['#f59e0b','bg-amber-100 text-amber-700'],'approved'=>['#3b82f6','bg-blue-100 text-blue-700'],'denied'=>['#ef4444','bg-red-100 text-red-700'],'out'=>['#8b5cf6','bg-violet-100 text-violet-700'],'returned'=>['#059669','bg-emerald-100 text-emerald-700'],'overdue'=>['#f97316','bg-orange-100 text-orange-700'],'missing'=>['#ef4444','bg-red-200 text-red-800']][$exeat->status] ?? ['#6b7280','bg-gray-100 text-gray-700'];
@endphp
<div class="space-y-5">

{{-- Header --}}
<div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px">
    <div>
        <div style="display:flex;align-items:center;gap:8px;margin-bottom:4px">
            <h1 style="font-size:20px;font-weight:800;color:#111827">{{ $exeat->student?->full_name }}</h1>
            <span class="text-xs font-bold px-2.5 py-1 rounded-lg {{ $sc[1] }}">{{ ucfirst($exeat->status) }}</span>
            @if($exeat->risk_flag !== 'none')
            <span style="font-size:9px;font-weight:700;padding:3px 8px;border-radius:6px;{{ $exeat->risk_flag === 'habitual_late' ? 'background:#fef2f2;color:#ef4444' : 'background:#fffbeb;color:#d97706' }}">{{ str_replace('_', ' ', ucfirst($exeat->risk_flag)) }}</span>
            @endif
            @if($exeat->isUrgent())
            <span style="font-size:9px;font-weight:700;padding:3px 8px;border-radius:6px;background:#fef2f2;color:#ef4444;text-transform:uppercase">{{ $exeat->urgency }}</span>
            @endif
        </div>
        <p style="font-size:12px;color:#9ca3af">{{ $exeat->student?->class?->name }} · {{ $exeat->student?->house?->name ?? 'No house' }} · {{ $exeat->category }}</p>
    </div>
    <div style="display:flex;gap:6px;flex-wrap:wrap">
        @if($exeat->status === 'pending')
        <form method="POST" action="{{ route('admin.exeat.approve', $exeat) }}" style="display:inline" x-data="{ notes: '' }">@csrf
            <input type="hidden" name="notes" x-model="notes">
            <button type="submit" class="btn-primary" style="font-size:11px;padding:6px 14px" @click.prevent="notes = prompt('Approval notes (optional):') ?? ''; $el.closest('form').submit()">Approve</button>
        </form>
        <form method="POST" action="{{ route('admin.exeat.deny', $exeat) }}" style="display:inline" x-data="{ notes: '' }">@csrf
            <input type="hidden" name="notes" x-model="notes">
            <button type="submit" style="font-size:11px;padding:6px 14px;background:#fef2f2;color:#ef4444;border:none;border-radius:8px;cursor:pointer;font-weight:600" @click.prevent="notes = prompt('Reason for denial:'); if(!notes){return}; $el.closest('form').submit()">Deny</button>
        </form>
        @endif
        @if($exeat->status === 'approved')
        <form method="POST" action="{{ route('admin.exeat.mark-out', $exeat) }}" style="display:inline">@csrf
            <button type="submit" style="font-size:11px;padding:6px 14px;background:#faf5ff;color:#8b5cf6;border:none;border-radius:8px;cursor:pointer;font-weight:600">Mark as Left</button>
        </form>
        @endif
        @if(in_array($exeat->status, ['out', 'overdue']))
        <form method="POST" action="{{ route('admin.exeat.mark-returned', $exeat) }}" style="display:inline">@csrf
            <button type="submit" style="font-size:11px;padding:6px 14px;background:#ecfdf5;color:#059669;border:none;border-radius:8px;cursor:pointer;font-weight:600">Mark Returned</button>
        </form>
        @endif
    </div>
</div>

{{-- Warnings --}}
@if(!empty($warnings))
<div style="padding:12px 16px;background:#fffbeb;border:1px solid #fde68a;border-radius:10px">
    @foreach($warnings as $w)
    <div style="display:flex;align-items:center;gap:6px;font-size:11px;color:#d97706;margin-bottom:2px">
        <svg style="width:12px;height:12px;flex-shrink:0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L4.082 16.5c-.77.833.192 2.5 1.732 2.5z"/></svg>
        {{ $w }}
    </div>
    @endforeach
</div>
@endif

<div style="display:grid;grid-template-columns:2fr 1fr;gap:20px;align-items:start">

{{-- Left: Details --}}
<div style="display:flex;flex-direction:column;gap:16px">

    {{-- Request Info --}}
    <div class="card" style="padding:20px">
        <h3 style="font-size:13px;font-weight:700;color:#111827;margin-bottom:14px">Request Details</h3>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
            @foreach([
                ['Reason', $exeat->reason],
                ['Destination', $exeat->destination],
                ['Departure', $exeat->depart_date->format('d M Y') . ($exeat->depart_time ? ' at ' . $exeat->depart_time : '')],
                ['Expected Return', $exeat->return_date->format('d M Y') . ($exeat->return_time ? ' at ' . $exeat->return_time : '')],
                ['Category', ucfirst($exeat->category)],
                ['Urgency', ucfirst($exeat->urgency)],
                ['Requested By', $exeat->requester?->name ?? 'Student/Parent'],
                ['Via', ucfirst(str_replace('_', ' ', $exeat->requested_via))],
            ] as [$label, $value])
            <div>
                <p style="font-size:9px;font-weight:600;color:#9ca3af;text-transform:uppercase">{{ $label }}</p>
                <p style="font-size:12px;font-weight:500;color:#111827;margin-top:2px">{{ $value }}</p>
            </div>
            @endforeach
        </div>
        @if($exeat->approver_notes)
        <div style="margin-top:14px;padding:10px 14px;background:#f9fafb;border-radius:8px;border-left:3px solid {{ $sc[0] }}">
            <p style="font-size:9px;font-weight:600;color:#9ca3af;text-transform:uppercase">Approver Notes</p>
            <p style="font-size:12px;color:#374151;margin-top:4px">{{ $exeat->approver_notes }}</p>
            @if($exeat->approver)<p style="font-size:9px;color:#9ca3af;margin-top:4px">— {{ $exeat->approver->name }}, {{ $exeat->approved_at?->format('d M Y H:i') }}</p>@endif
        </div>
        @endif
    </div>

    {{-- Timeline --}}
    <div class="card" style="padding:20px">
        <h3 style="font-size:13px;font-weight:700;color:#111827;margin-bottom:14px">Timeline</h3>
        <div style="display:flex;flex-direction:column;gap:0;border-left:2px solid #e5e7eb;margin-left:8px;padding-left:20px">
            @foreach(array_filter([
                ['Requested', $exeat->created_at, '#3b82f6', true],
                $exeat->approved_at ? [ucfirst($exeat->status === 'denied' ? 'Denied' : 'Approved'), $exeat->approved_at, $exeat->status === 'denied' ? '#ef4444' : '#059669', true] : null,
                $exeat->actual_depart_at ? ['Left Campus', $exeat->actual_depart_at, '#8b5cf6', true] : null,
                $exeat->actual_return_at ? ['Returned', $exeat->actual_return_at, '#059669', true] : null,
                $exeat->status === 'overdue' ? ['Overdue', now(), '#f97316', true] : null,
                $exeat->status === 'missing' ? ['Missing', now(), '#ef4444', true] : null,
            ]) as [$tLabel, $tTime, $tColor, $_])
            <div style="position:relative;padding-bottom:16px">
                <div style="position:absolute;left:-26px;top:2px;width:12px;height:12px;border-radius:50%;background:{{ $tColor }};border:2px solid #fff"></div>
                <p style="font-size:12px;font-weight:600;color:#111827">{{ $tLabel }}</p>
                <p style="font-size:10px;color:#9ca3af">{{ $tTime->format('d M Y, h:i A') }}</p>
            </div>
            @endforeach
        </div>
    </div>

    {{-- QR Code --}}
    @if($exeat->qr_code && in_array($exeat->status, ['approved', 'out']))
    <div class="card" style="padding:20px;text-align:center">
        <h3 style="font-size:13px;font-weight:700;color:#111827;margin-bottom:10px">Gate Pass QR Code</h3>
        <div style="display:inline-block;padding:16px;background:#f9fafb;border-radius:12px;border:2px dashed #e5e7eb">
            <p style="font-size:24px;font-weight:900;letter-spacing:4px;color:#111827;font-family:monospace">{{ $exeat->qr_code }}</p>
        </div>
        <p style="font-size:9px;color:#9ca3af;margin-top:8px">Show this code to security at the gate</p>
    </div>
    @endif
</div>

{{-- Right: Sidebar --}}
<div style="display:flex;flex-direction:column;gap:16px">

    {{-- Guardian Contact --}}
    <div class="card" style="padding:16px">
        <h3 style="font-size:12px;font-weight:700;color:#111827;margin-bottom:10px">Guardian Contact</h3>
        <p style="font-size:12px;font-weight:600;color:#374151">{{ $exeat->guardian_name ?? 'Guardian' }}</p>
        <p style="font-size:11px;color:var(--primary);margin-top:4px">{{ $exeat->guardian_contact }}</p>
        @if($exeat->student?->guardians)
        <div style="margin-top:10px;padding-top:10px;border-top:1px solid #f3f4f6">
            <p style="font-size:9px;font-weight:600;color:#9ca3af;text-transform:uppercase;margin-bottom:4px">All Guardians</p>
            @foreach($exeat->student->guardians as $g)
            <div style="font-size:10px;color:#6b7280;margin-bottom:4px">
                <strong>{{ $g->name }}</strong> ({{ $g->relationship }})<br>
                {{ $g->phone_number }} {{ $g->email ? '· ' . $g->email : '' }}
            </div>
            @endforeach
        </div>
        @endif
        <div style="margin-top:8px;display:flex;align-items:center;gap:6px;font-size:9px">
            <span style="font-weight:600;padding:2px 6px;border-radius:4px;{{ $exeat->guardian_sms_status === 'sent' || $exeat->guardian_sms_status === 'delivered' ? 'background:#ecfdf5;color:#059669' : ($exeat->guardian_sms_status === 'failed' ? 'background:#fef2f2;color:#ef4444' : 'background:#fffbeb;color:#d97706') }}">SMS: {{ $exeat->guardian_sms_status }}</span>
            <span style="font-weight:600;padding:2px 6px;border-radius:4px;background:#eff6ff;color:#3b82f6">Email: {{ $exeat->guardian_email_opened ? 'Opened' : 'Sent' }}</span>
        </div>
    </div>

    {{-- Student Risk --}}
    <div class="card" style="padding:16px">
        <h3 style="font-size:12px;font-weight:700;color:#111827;margin-bottom:10px">Student Record</h3>
        <div style="display:flex;flex-direction:column;gap:6px">
            <div style="display:flex;justify-content:space-between;font-size:11px">
                <span style="color:#6b7280">Exeats this term</span>
                <span style="font-weight:700;color:{{ $termCount >= 3 ? '#ef4444' : '#111827' }}">{{ $termCount }}</span>
            </div>
            <div style="display:flex;justify-content:space-between;font-size:11px">
                <span style="color:#6b7280">Late returns (all time)</span>
                <span style="font-weight:700;color:{{ $lateReturns >= 2 ? '#ef4444' : '#111827' }}">{{ $lateReturns }}</span>
            </div>
            <div style="display:flex;justify-content:space-between;font-size:11px">
                <span style="color:#6b7280">Days away</span>
                <span style="font-weight:700;color:#111827">{{ $exeat->daysAway() }}</span>
            </div>
        </div>
    </div>

    {{-- History --}}
    @if($history->isNotEmpty())
    <div class="card" style="padding:16px">
        <h3 style="font-size:12px;font-weight:700;color:#111827;margin-bottom:10px">Previous Exeats</h3>
        @foreach($history as $h)
        @php $hc = ['returned'=>'#059669','denied'=>'#ef4444','approved'=>'#3b82f6','out'=>'#8b5cf6','pending'=>'#f59e0b','overdue'=>'#f97316'][$h->status] ?? '#6b7280'; @endphp
        <a href="{{ route('admin.exeat.show', $h) }}" style="display:flex;align-items:center;justify-content:space-between;padding:6px 8px;border-radius:6px;text-decoration:none;margin-bottom:4px;transition:background .12s" onmouseover="this.style.background='#f9fafb'" onmouseout="this.style.background=''">
            <div>
                <p style="font-size:10px;font-weight:600;color:#374151">{{ $h->depart_date->format('d M') }} → {{ $h->return_date->format('d M Y') }}</p>
                <p style="font-size:9px;color:#9ca3af">{{ ucfirst($h->category) }}</p>
            </div>
            <span style="font-size:8px;font-weight:700;padding:2px 6px;border-radius:4px;color:{{ $hc }};background:{{ $hc }}15">{{ ucfirst($h->status) }}</span>
        </a>
        @endforeach
    </div>
    @endif
</div>
</div>
</div>
@endsection
