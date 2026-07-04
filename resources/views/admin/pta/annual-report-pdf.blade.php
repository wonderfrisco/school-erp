<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<style>
  @page { size: A4 portrait; margin: 0; }
  * { box-sizing: border-box; margin: 0; padding: 0; }
  body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 10px; color: #1e293b; }
  h2 { font-size: 14px; margin: 16px 0 6px; color: #1e293b; border-bottom: 2px solid #2563eb; padding-bottom: 4px; }
  h3 { font-size: 11px; margin: 10px 0 4px; color: #475569; }
  .stat-box { display: inline-block; padding: 8px 14px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; text-align: center; margin-right: 8px; margin-bottom: 6px; }
  .stat-num { font-size: 16px; font-weight: 900; color: #1e293b; }
  .stat-label { font-size: 7px; color: #94a3b8; text-transform: uppercase; margin-top: 2px; }
  .tbl { width: 100%; border-collapse: collapse; margin: 6px 0; }
  .tbl th { background: #f1f5f9; font-size: 8px; text-transform: uppercase; padding: 5px 8px; text-align: left; border: 0.5px solid #e2e8f0; }
  .tbl td { padding: 4px 8px; border: 0.5px solid #e2e8f0; font-size: 9px; }
</style>
</head>
<body>
@include('partials.pdf-watermark')
@php
    $hasLogo = !empty($school->logo) && file_exists($school->logo_path);
    $logoSrc = $hasLogo ? 'data:'.mime_content_type($school->logo_path).';base64,'.base64_encode(file_get_contents($school->logo_path)) : null;
@endphp
<table style="width:100%;border-collapse:collapse"><tr><td style="padding:15mm 18mm 10mm">

<table style="width:100%;margin-bottom:8px"><tr>
    <td>@if($hasLogo)<img src="{{ $logoSrc }}" style="height:40px;margin-right:10px;vertical-align:middle">@endif<span style="font-size:18px;font-weight:bold">{{ $school->name }}</span></td>
    <td style="text-align:right"><span style="font-size:16px;font-weight:bold;color:#2563eb">PTA ANNUAL REPORT</span><br><span style="font-size:9px;color:#94a3b8">{{ $year }}</span></td>
</tr></table>
<div style="height:2px;background:#2563eb;margin-bottom:14px"></div>

{{-- Overview stats --}}
<h2>Overview</h2>
<div class="stat-box"><div class="stat-num">{{ $totalMembers }}</div><div class="stat-label">Members</div></div>
<div class="stat-box"><div class="stat-num">{{ $meetingsHeld }}</div><div class="stat-label">Meetings</div></div>
<div class="stat-box"><div class="stat-num">{{ $currency }}{{ number_format($totalIncome, 2) }}</div><div class="stat-label">Income</div></div>
<div class="stat-box"><div class="stat-num">{{ $currency }}{{ number_format($totalExpenses, 2) }}</div><div class="stat-label">Expenses</div></div>
<div class="stat-box"><div class="stat-num">{{ $currency }}{{ number_format($totalIncome - $totalExpenses, 2) }}</div><div class="stat-label">Balance</div></div>
<div class="stat-box"><div class="stat-num">{{ $totalDonations > 0 ? $currency . number_format($totalDonations, 2) : '0' }}</div><div class="stat-label">Donations</div></div>

{{-- Executive Committee --}}
<h2>Executive Committee</h2>
<table class="tbl">
    <thead><tr><th>Name</th><th>Role</th></tr></thead>
    <tbody>
    @foreach($executives as $e)
    <tr><td>{{ $e->user?->name }}</td><td>{{ \App\Models\PtaMember::ROLES[$e->role] ?? $e->role }}</td></tr>
    @endforeach
    </tbody>
</table>

{{-- Meetings --}}
<h2>Meetings ({{ $meetingsHeld }})</h2>
<table class="tbl">
    <thead><tr><th>Date</th><th>Title</th><th>Type</th><th>Attendance</th><th>Resolutions</th></tr></thead>
    <tbody>
    @foreach($meetings as $m)
    <tr>
        <td>{{ $m->meeting_date->format('d M Y') }}</td>
        <td>{{ $m->title }}</td>
        <td>{{ ucfirst($m->type) }}</td>
        <td>{{ $m->attendances->where('attended', true)->count() }}/{{ $m->attendances->count() }}</td>
        <td>{{ $m->resolutions->count() }}</td>
    </tr>
    @endforeach
    </tbody>
</table>

{{-- Financial Summary --}}
<h2>Financial Summary</h2>
<h3>Dues Collection</h3>
<table class="tbl">
    <thead><tr><th>Status</th><th>Count</th><th>Amount</th></tr></thead>
    <tbody>
    <tr><td>Paid</td><td>{{ $duesPaid }}</td><td>{{ $currency }}{{ number_format($duesPaidAmount, 2) }}</td></tr>
    <tr><td>Partial</td><td>{{ $duesPartial }}</td><td>{{ $currency }}{{ number_format($duesPartialAmount, 2) }}</td></tr>
    <tr><td>Unpaid</td><td>{{ $duesUnpaid }}</td><td style="color:#dc2626">{{ $currency }}{{ number_format($duesUnpaidAmount, 2) }}</td></tr>
    <tr style="font-weight:700"><td>Total</td><td>{{ $duesPaid + $duesPartial + $duesUnpaid }}</td><td>{{ $currency }}{{ number_format($duesPaidAmount + $duesPartialAmount, 2) }} collected</td></tr>
    </tbody>
</table>

@if($expensesByCategory->isNotEmpty())
<h3>Expenses by Category</h3>
<table class="tbl">
    <thead><tr><th>Category</th><th>Amount</th></tr></thead>
    <tbody>
    @foreach($expensesByCategory as $cat)
    <tr><td>{{ $cat->category }}</td><td>{{ $currency }}{{ number_format($cat->total, 2) }}</td></tr>
    @endforeach
    </tbody>
</table>
@endif

{{-- Projects --}}
@if($projects->isNotEmpty())
<h2>Projects</h2>
<table class="tbl">
    <thead><tr><th>Project</th><th>Budget</th><th>Spent</th><th>Progress</th><th>Status</th></tr></thead>
    <tbody>
    @foreach($projects as $p)
    <tr>
        <td>{{ $p->name }}</td>
        <td>{{ $currency }}{{ number_format($p->budget, 2) }}</td>
        <td>{{ $currency }}{{ number_format($p->spent, 2) }}</td>
        <td>{{ $p->progress_percent }}%</td>
        <td>{{ ucfirst($p->status) }}</td>
    </tr>
    @endforeach
    </tbody>
</table>
@endif

{{-- Resolutions Summary --}}
@if($allResolutions->isNotEmpty())
<h2>Resolutions Summary ({{ $allResolutions->count() }})</h2>
<table class="tbl">
    <thead><tr><th>#</th><th>Resolution</th><th>Meeting</th><th>Result</th><th>Status</th></tr></thead>
    <tbody>
    @foreach($allResolutions as $i => $r)
    <tr>
        <td>{{ $i + 1 }}</td>
        <td>{{ Str::limit($r->description, 60) }}</td>
        <td>{{ $r->meeting?->title }}</td>
        <td style="color:{{ $r->result === 'passed' ? '#16a34a' : '#dc2626' }}">{{ strtoupper($r->result) }}</td>
        <td>{{ ucfirst($r->status) }}</td>
    </tr>
    @endforeach
    </tbody>
</table>
@endif

<div style="text-align:center;font-size:7px;color:#94a3b8;margin-top:20px">{{ $school->name }} &middot; PTA Annual Report {{ $year }} &middot; Generated {{ now()->format('d M Y') }}</div>
</td></tr></table>
</body>
</html>
