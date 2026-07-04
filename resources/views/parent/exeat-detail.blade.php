@extends('parent.layout')
@section('page_title', 'Exeat Details')

@section('content')
@php $sc = ['pending'=>'#f59e0b','approved'=>'#3b82f6','denied'=>'#ef4444','out'=>'#8b5cf6','returned'=>'#059669','overdue'=>'#f97316','missing'=>'#ef4444'][$exeat->status] ?? '#6b7280'; @endphp
<div class="space-y-4 max-w-2xl">

    <a href="{{ route('parent.exeat') }}" class="text-xs font-semibold hover:underline" style="color:var(--primary);text-decoration:none">&larr; Back</a>

    <div class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden">
        <div style="height:4px;background:{{ $sc }}"></div>
        <div class="p-5">
            <div class="flex items-center justify-between mb-2">
                <h1 class="text-lg font-extrabold text-gray-900">{{ $student->full_name }}</h1>
                <span style="font-size:10px;font-weight:700;padding:4px 10px;border-radius:8px;color:{{ $sc }};background:{{ $sc }}15">{{ ucfirst($exeat->status) }}</span>
            </div>

            <div class="grid grid-cols-2 gap-3 mt-4">
                @foreach([
                    ['Category', ucfirst($exeat->category)],
                    ['Urgency', ucfirst($exeat->urgency)],
                    ['Destination', $exeat->destination],
                    ['Guardian', ($exeat->guardian_name ?? '') . ' · ' . $exeat->guardian_contact],
                    ['Departure', $exeat->depart_date->format('d M Y') . ($exeat->depart_time ? ' at ' . $exeat->depart_time : '')],
                    ['Return', $exeat->return_date->format('d M Y') . ($exeat->return_time ? ' at ' . $exeat->return_time : '')],
                ] as [$label, $value])
                <div>
                    <p class="text-[9px] font-semibold text-gray-400 uppercase">{{ $label }}</p>
                    <p class="text-xs text-gray-700 mt-0.5">{{ $value }}</p>
                </div>
                @endforeach
            </div>

            <div class="mt-4 p-3 bg-gray-50 rounded-xl">
                <p class="text-[9px] font-semibold text-gray-400 uppercase mb-1">Reason</p>
                <p class="text-xs text-gray-700 leading-relaxed">{{ $exeat->reason }}</p>
            </div>

            @if($exeat->approver_notes)
            <div class="mt-3 p-3 rounded-xl" style="background:{{ $sc }}10;border-left:3px solid {{ $sc }}">
                <p class="text-[9px] font-semibold text-gray-400 uppercase">School's Response</p>
                <p class="text-xs text-gray-700 mt-1">{{ $exeat->approver_notes }}</p>
                @if($exeat->approver)<p class="text-[10px] text-gray-400 mt-1">— {{ $exeat->approver->name }}</p>@endif
            </div>
            @endif

            @if($exeat->qr_code && in_array($exeat->status, ['approved', 'out']))
            <div class="mt-4 text-center p-4 bg-gray-50 rounded-xl">
                <p class="text-xs font-bold text-gray-700 mb-2">Gate Pass Code</p>
                <p style="font-size:24px;font-weight:900;letter-spacing:4px;font-family:monospace;color:#111827">{{ $exeat->qr_code }}</p>
            </div>
            @endif
        </div>
    </div>
</div>
@endsection
