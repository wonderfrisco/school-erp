<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<style>
  @page { size: A4 portrait; margin: 0; }
  * { box-sizing: border-box; margin: 0; padding: 0; }
  body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 10px; color: #1e293b; }
  h2 { font-size: 13px; margin-bottom: 8px; color: #1e293b; }
  h3 { font-size: 11px; margin: 12px 0 4px; color: #334155; border-bottom: 1px solid #e2e8f0; padding-bottom: 3px; }
  .label { font-size: 8px; color: #94a3b8; text-transform: uppercase; letter-spacing: 0.5px; }
  .val { font-size: 10px; font-weight: 700; margin-bottom: 6px; }
  .res-table { width: 100%; border-collapse: collapse; margin-top: 6px; }
  .res-table th { background: #f1f5f9; font-size: 8px; text-transform: uppercase; padding: 5px 8px; text-align: left; border: 0.5px solid #e2e8f0; }
  .res-table td { padding: 5px 8px; border: 0.5px solid #e2e8f0; font-size: 9px; }
  .att-list { columns: 3; font-size: 9px; line-height: 1.6; }
</style>
</head>
<body>
@include('partials.pdf-watermark')
@php
    $hasLogo = !empty($school->logo) && file_exists($school->logo_path);
    $logoSrc = $hasLogo ? 'data:'.mime_content_type($school->logo_path).';base64,'.base64_encode(file_get_contents($school->logo_path)) : null;
@endphp
<table style="width:100%;border-collapse:collapse"><tr><td style="padding:15mm 18mm 10mm">

{{-- Header --}}
<table style="width:100%;margin-bottom:8px"><tr>
    <td>@if($hasLogo)<img src="{{ $logoSrc }}" style="height:36px;margin-right:10px;vertical-align:middle">@endif<span style="font-size:16px;font-weight:bold">{{ $school->name }}</span></td>
    <td style="text-align:right"><span style="font-size:14px;font-weight:bold;color:#2563eb">MINUTES OF MEETING</span><br><span style="font-size:8px;color:#94a3b8">Parent-Teacher Association</span></td>
</tr></table>
<div style="height:2px;background:#2563eb;margin-bottom:14px"></div>

{{-- Meeting details --}}
<table style="width:100%;margin-bottom:12px">
    <tr>
        <td style="width:50%;vertical-align:top">
            <div class="label">Meeting Title</div>
            <div class="val">{{ $meeting->title }}</div>
            <div class="label">Type</div>
            <div class="val">{{ ucfirst($meeting->type) }} Meeting</div>
        </td>
        <td style="width:50%;vertical-align:top">
            <div class="label">Date & Time</div>
            <div class="val">{{ $meeting->meeting_date->format('l, d F Y') }} | {{ $meeting->timeRange() }}</div>
            <div class="label">Venue</div>
            <div class="val">{{ $meeting->venue ?? 'Not specified' }}</div>
        </td>
    </tr>
</table>

{{-- Attendance summary --}}
<h3>Attendance</h3>
<table style="width:100%;margin-bottom:8px">
    <tr>
        <td style="width:33%"><div class="label">Present</div><div class="val">{{ $attended->count() }} members</div></td>
        <td style="width:33%"><div class="label">Invited</div><div class="val">{{ $invited }} · {{ $audienceLabel }}</div></td>
        <td style="width:33%"><div class="label">Quorum ({{ $meeting->quorum_percentage }}% of {{ $totalMembers }})</div><div class="val">{{ $meeting->quorum_met ? 'Met' : 'Not Met' }} ({{ $totalMembers > 0 ? round($attended->count() / $totalMembers * 100) : 0 }}% present)</div></td>
    </tr>
</table>
<div class="att-list">
    @foreach($attended as $a)
    {{ $a->member?->user?->name }}{{ !$loop->last ? ', ' : '' }}
    @endforeach
</div>

{{-- Agenda --}}
@if($meeting->agenda && count($meeting->agenda) > 0)
<h3>Agenda</h3>
<ol style="padding-left:16px;font-size:10px;line-height:1.8">
    @foreach($meeting->agenda as $item)
    <li>{{ is_array($item) ? ($item['title'] ?? $item[0] ?? '') : $item }}</li>
    @endforeach
</ol>
@endif

{{-- Resolutions --}}
@if($meeting->resolutions->isNotEmpty())
<h3>Resolutions</h3>
<table class="res-table">
    <thead><tr><th style="width:5%">#</th><th style="width:50%">Resolution</th><th style="width:15%">Result</th><th style="width:15%">Votes</th><th style="width:15%">Assigned To</th></tr></thead>
    <tbody>
    @foreach($meeting->resolutions as $i => $r)
    <tr>
        <td>{{ $i + 1 }}</td>
        <td>{{ $r->description }}</td>
        <td style="font-weight:700;color:{{ $r->result === 'passed' ? '#16a34a' : ($r->result === 'rejected' ? '#dc2626' : '#94a3b8') }}">{{ strtoupper($r->result) }}</td>
        <td>{{ $r->votes_yes }}Y / {{ $r->votes_no }}N / {{ $r->votes_abstain }}A</td>
        <td>{{ $r->assignee?->user?->name ?? '—' }}</td>
    </tr>
    @endforeach
    </tbody>
</table>
@endif

{{-- Minutes body --}}
@if($meeting->minutes)
<h3>Minutes</h3>
<div style="font-size:10px;line-height:1.7;white-space:pre-wrap">{{ $meeting->minutes }}</div>
@endif

{{-- Signatures --}}
<div style="margin-top:30px">
    <table style="width:100%"><tr>
        <td style="width:33%;text-align:center;padding-top:30px"><div style="border-top:1px solid #94a3b8;width:70%;margin:0 auto;padding-top:4px"><span style="font-size:8px;color:#94a3b8">Secretary</span></div></td>
        <td style="width:33%;text-align:center;padding-top:30px"><div style="border-top:1px solid #94a3b8;width:70%;margin:0 auto;padding-top:4px"><span style="font-size:8px;color:#94a3b8">Chairman</span></div></td>
        <td style="width:33%;text-align:center;padding-top:30px"><div style="border-top:1px solid #94a3b8;width:70%;margin:0 auto;padding-top:4px"><span style="font-size:8px;color:#94a3b8">Headmaster/Headmistress</span></div></td>
    </tr></table>
</div>

<div style="text-align:center;font-size:7px;color:#94a3b8;margin-top:16px">{{ $school->name }} &middot; PTA Meeting Minutes &middot; Generated {{ now()->format('d M Y H:i') }}</div>
</td></tr></table>
</body>
</html>
