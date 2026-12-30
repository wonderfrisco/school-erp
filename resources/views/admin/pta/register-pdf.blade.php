<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<style>
  @page { size: A4 portrait; margin: 0; }
  * { box-sizing: border-box; margin: 0; padding: 0; }
  body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 9px; color: #1e293b; }
  .label { font-size: 7.5px; color: #94a3b8; text-transform: uppercase; letter-spacing: .5px; }
  table.reg { width: 100%; border-collapse: collapse; }
  table.reg th { background: #f1f5f9; font-size: 7.5px; text-transform: uppercase; padding: 5px 6px; text-align: left; border: .5px solid #cbd5e1; }
  table.reg td { padding: 6px; border: .5px solid #cbd5e1; vertical-align: top; }
  table.reg tr { page-break-inside: avoid; }
  .kid { color: #475569; font-size: 8px; }
  .late { color: #b45309; font-weight: bold; }
</style>
</head>
<body>
@include('partials.pdf-watermark')
@php
    $hasLogo = ! empty($school->logo) && file_exists($school->logo_path);
    $logoSrc = $hasLogo ? 'data:'.mime_content_type($school->logo_path).';base64,'.base64_encode(file_get_contents($school->logo_path)) : null;
@endphp
<table style="width:100%;border-collapse:collapse"><tr><td style="padding:12mm 12mm 16mm">

<table style="width:100%;margin-bottom:8px"><tr>
    <td>@if($hasLogo)<img src="{{ $logoSrc }}" style="height:34px;margin-right:10px;vertical-align:middle">@endif<span style="font-size:15px;font-weight:bold">{{ $school->name }}</span></td>
    <td style="text-align:right"><span style="font-size:13px;font-weight:bold;color:#047857">{{ $everyone ? 'PTA SIGN-IN SHEET' : 'PTA ATTENDANCE REGISTER' }}</span><br><span style="font-size:8px;color:#94a3b8">Parent-Teacher Association</span></td>
</tr></table>
<div style="height:2px;background:#047857;margin-bottom:10px"></div>

<table style="width:100%;margin-bottom:10px"><tr>
    <td><div class="label">Meeting</div><div style="font-weight:bold;font-size:10px">{{ $meeting->title }}</div></td>
    <td><div class="label">Date & time</div><div style="font-weight:bold;font-size:10px">{{ $meeting->meeting_date->format('l j F Y') }}, {{ $meeting->timeRange() }}</div></td>
    <td><div class="label">Venue</div><div style="font-weight:bold;font-size:10px">{{ $meeting->venue ?: '—' }}</div></td>
    <td style="text-align:right"><div class="label">{{ $everyone ? 'Members' : 'Present' }}</div><div style="font-weight:bold;font-size:10px">{{ number_format($everyone ? $rows->count() : $stats['present']) }}{{ $everyone ? '' : ' of '.number_format($stats['total']) }} · quorum {{ $stats['quorum_met'] ? 'met' : 'not met' }} ({{ number_format($stats['quorum_needed']) }})</div></td>
</tr></table>

<table class="reg">
    <thead><tr>
        <th style="width:4%">#</th><th style="width:{{ $everyone ? '26' : '30' }}%">Parent</th><th>Children</th><th style="width:14%">Phone</th>
        @if($everyone)<th style="width:9%">Time</th><th style="width:18%">Signature</th>@else<th style="width:9%">Time in</th><th style="width:15%">Signature</th>@endif
    </tr></thead>
    <tbody>
    @forelse($rows as $i => $r)
        <tr>
            <td>{{ $i + 1 }}</td>
            <td><b>{{ $r['name'] }}</b>@if($r['role'])<br><span class="kid">{{ $r['role'] }}</span>@endif</td>
            <td class="kid">@foreach($r['children'] as $c){{ ucwords(strtolower($c['name'])) }}{{ $c['class'] ? ' ('.$c['class'].')' : '' }}@if(! $loop->last)<br>@endif @endforeach</td>
            <td>{{ $r['phone'] }}</td>
            <td>@if($r['time'])<span class="{{ $r['late'] ? 'late' : '' }}">{{ $r['time'] }}{{ $r['late'] ? ' late' : '' }}</span>@endif</td>
            <td></td>
        </tr>
    @empty
        <tr><td colspan="6" style="text-align:center;padding:16px;color:#94a3b8">Nobody has been marked present yet.</td></tr>
    @endforelse
    </tbody>
</table>

<p style="margin-top:14px;font-size:8px;color:#94a3b8">Generated {{ now()->format('j M Y, H:i') }}. Secretary: ____________________ &nbsp;&nbsp; Chairperson: ____________________</p>
</td></tr></table>
</body>
</html>
