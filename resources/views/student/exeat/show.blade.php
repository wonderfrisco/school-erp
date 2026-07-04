@extends('student.layout')
@section('page_title', 'Exeat #' . $exeat->id)

@section('content')
@php $sc = ['pending'=>'#f59e0b','approved'=>'#3b82f6','denied'=>'#ef4444','out'=>'#8b5cf6','returned'=>'#059669','overdue'=>'#f97316','missing'=>'#ef4444'][$exeat->status] ?? '#6b7280'; @endphp
<div style="display:flex;flex-direction:column;gap:16px;max-width:600px">

    <a href="{{ route('student.exeat') }}" style="font-size:11px;color:var(--primary);text-decoration:none">&larr; Back to exeats</a>

    {{-- Status Header --}}
    <div style="background:#fff;border:1px solid rgba(0,0,0,.07);border-radius:14px;overflow:hidden">
        <div style="height:4px;background:{{ $sc }}"></div>
        <div style="padding:18px 20px">
            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:8px">
                <h1 style="font-size:18px;font-weight:800;color:#111827">{{ ucfirst($exeat->category) }}</h1>
                <span style="font-size:10px;font-weight:700;padding:4px 10px;border-radius:8px;color:{{ $sc }};background:{{ $sc }}15">{{ ucfirst($exeat->status) }}</span>
            </div>
            <p style="font-size:12px;color:#6b7280">{{ $exeat->destination }}</p>
            <p style="font-size:11px;color:#9ca3af;margin-top:4px">{{ $exeat->depart_date->format('d M Y') }} → {{ $exeat->return_date->format('d M Y') }} · {{ $exeat->daysAway() }} day(s)</p>
        </div>
    </div>

    {{-- Details --}}
    <div style="background:#fff;border:1px solid rgba(0,0,0,.07);border-radius:14px;padding:18px 20px">
        <h2 style="font-size:13px;font-weight:700;color:#111827;margin-bottom:12px">Details</h2>
        <div style="display:flex;flex-direction:column;gap:10px">
            @foreach([
                ['Reason', $exeat->reason],
                ['Destination', $exeat->destination],
                ['Departure', $exeat->depart_date->format('d M Y') . ($exeat->depart_time ? ' at ' . $exeat->depart_time : '')],
                ['Return', $exeat->return_date->format('d M Y') . ($exeat->return_time ? ' at ' . $exeat->return_time : '')],
                ['Guardian', ($exeat->guardian_name ?? '') . ' · ' . $exeat->guardian_contact],
            ] as [$label, $value])
            <div>
                <p style="font-size:9px;font-weight:600;color:#9ca3af;text-transform:uppercase">{{ $label }}</p>
                <p style="font-size:12px;color:#374151;margin-top:2px">{{ $value }}</p>
            </div>
            @endforeach
        </div>

        @if($exeat->approver_notes)
        <div style="margin-top:14px;padding:10px 14px;background:#f9fafb;border-radius:8px;border-left:3px solid {{ $sc }}">
            <p style="font-size:9px;font-weight:600;color:#9ca3af">Approver Notes</p>
            <p style="font-size:12px;color:#374151;margin-top:4px">{{ $exeat->approver_notes }}</p>
        </div>
        @endif
    </div>

    {{-- QR Gate Pass --}}
    @if($exeat->qr_code && in_array($exeat->status, ['approved', 'out']))
    <div style="background:#fff;border:1px solid rgba(0,0,0,.07);border-radius:14px;padding:24px;text-align:center">
        <h2 style="font-size:13px;font-weight:700;color:#111827;margin-bottom:12px">Gate Pass</h2>
        <div style="display:inline-block;padding:20px 30px;background:#f9fafb;border-radius:12px;border:2px dashed #e5e7eb">
            <p style="font-size:28px;font-weight:900;letter-spacing:5px;color:#111827;font-family:monospace">{{ $exeat->qr_code }}</p>
        </div>
        <p style="font-size:10px;color:#9ca3af;margin-top:10px">Show this code to security at the gate</p>
    </div>
    @endif

    {{-- Timeline --}}
    <div style="background:#fff;border:1px solid rgba(0,0,0,.07);border-radius:14px;padding:18px 20px">
        <h2 style="font-size:13px;font-weight:700;color:#111827;margin-bottom:12px">Timeline</h2>
        <div style="border-left:2px solid #e5e7eb;margin-left:6px;padding-left:16px;display:flex;flex-direction:column;gap:12px">
            <div><div style="width:10px;height:10px;border-radius:50%;background:#3b82f6;margin-left:-22px;margin-bottom:4px"></div>
                <p style="font-size:11px;font-weight:600;color:#111827">Requested</p><p style="font-size:9px;color:#9ca3af">{{ $exeat->created_at->format('d M Y, h:i A') }}</p></div>
            @if($exeat->approved_at)
            <div><div style="width:10px;height:10px;border-radius:50%;background:{{ $exeat->status === 'denied' ? '#ef4444' : '#059669' }};margin-left:-22px;margin-bottom:4px"></div>
                <p style="font-size:11px;font-weight:600;color:#111827">{{ $exeat->status === 'denied' ? 'Denied' : 'Approved' }}</p><p style="font-size:9px;color:#9ca3af">{{ $exeat->approved_at->format('d M Y, h:i A') }}{{ $exeat->approver ? ' by ' . $exeat->approver->name : '' }}</p></div>
            @endif
            @if($exeat->actual_depart_at)
            <div><div style="width:10px;height:10px;border-radius:50%;background:#8b5cf6;margin-left:-22px;margin-bottom:4px"></div>
                <p style="font-size:11px;font-weight:600;color:#111827">Left Campus</p><p style="font-size:9px;color:#9ca3af">{{ $exeat->actual_depart_at->format('d M Y, h:i A') }}</p></div>
            @endif
            @if($exeat->actual_return_at)
            <div><div style="width:10px;height:10px;border-radius:50%;background:#059669;margin-left:-22px;margin-bottom:4px"></div>
                <p style="font-size:11px;font-weight:600;color:#111827">Returned{{ $exeat->wasLateReturn() ? ' (Late)' : '' }}</p><p style="font-size:9px;color:#9ca3af">{{ $exeat->actual_return_at->format('d M Y, h:i A') }}</p></div>
            @endif
        </div>
    </div>
</div>
@endsection
