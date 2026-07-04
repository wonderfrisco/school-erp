<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<style>
  @page { size: A4 portrait; margin: 0; }
  * { box-sizing: border-box; margin: 0; padding: 0; }
  body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 10px; color: #1e293b; }
  .section { margin-bottom: 14px; }
  .section-title { font-size: 11px; font-weight: 700; color: #059669; text-transform: uppercase; letter-spacing: 0.5px; border-bottom: 2px solid #d1fae5; padding-bottom: 4px; margin-bottom: 8px; }
  .grid { display: table; width: 100%; border-collapse: collapse; }
  .grid-row { display: table-row; }
  .grid-cell { display: table-cell; padding: 5px 8px; border: 1px solid #e5e7eb; vertical-align: top; }
  .grid-label { font-size: 8px; font-weight: 700; color: #6b7280; text-transform: uppercase; letter-spacing: 0.3px; }
  .grid-val { font-size: 10px; font-weight: 600; color: #1e293b; margin-top: 2px; }
  .tbl { width: 100%; border-collapse: collapse; font-size: 9px; }
  .tbl th { background: #f1f5f9; padding: 5px 6px; text-align: left; font-size: 8px; font-weight: 700; color: #6b7280; text-transform: uppercase; border-bottom: 1.5px solid #e5e7eb; }
  .tbl td { padding: 4px 6px; border-bottom: 1px solid #f1f5f9; }
  .alert { background: #fef2f2; border: 1px solid #fecaca; border-radius: 6px; padding: 6px 10px; font-size: 9px; color: #991b1b; margin-bottom: 10px; }
</style>
</head>
<body>
@include('partials.pdf-watermark')
@php
    $hasLogo = !empty($school->logo) && file_exists($school->logo_path);
    $logoSrc = $hasLogo ? 'data:' . mime_content_type($school->logo_path) . ';base64,' . base64_encode(file_get_contents($school->logo_path)) : null;
    $hr = $student->healthRecord;
@endphp

<table style="width:100%;border-collapse:collapse"><tr><td style="padding:14mm">

    {{-- Header --}}
    <table style="width:100%;margin-bottom:14px">
      <tr>
        <td style="vertical-align:middle">
          @if($hasLogo)<img src="{{ $logoSrc }}" style="height:36px;margin-right:10px;vertical-align:middle">@endif
          <span style="font-size:16px;font-weight:bold">{{ $school->name }}</span>
        </td>
        <td style="text-align:right">
          <div style="font-size:14px;font-weight:bold;color:#059669">Student Health Card</div>
          <div style="font-size:8px;color:#94a3b8">Generated: {{ now()->format('d M Y') }}</div>
        </td>
      </tr>
    </table>
    <div style="height:2px;background:linear-gradient(to right,#059669,#10b981);margin-bottom:14px"></div>

    {{-- Student info --}}
    <div class="section">
      <div class="section-title">Student Information</div>
      <div class="grid">
        <div class="grid-row">
          <div class="grid-cell" style="width:25%"><div class="grid-label">Full Name</div><div class="grid-val">{{ $student->full_name }}</div></div>
          <div class="grid-cell" style="width:20%"><div class="grid-label">Index Number</div><div class="grid-val">{{ $student->index_number }}</div></div>
          <div class="grid-cell" style="width:20%"><div class="grid-label">Class</div><div class="grid-val">{{ $student->class?->name ?? '—' }}</div></div>
          <div class="grid-cell" style="width:15%"><div class="grid-label">Blood Group</div><div class="grid-val">{{ $hr?->blood_group ?? '—' }}</div></div>
          <div class="grid-cell" style="width:20%"><div class="grid-label">BMI</div><div class="grid-val">{{ $hr?->bmi() ? $hr->bmi() . ' kg/m²' : '—' }}</div></div>
        </div>
      </div>
    </div>

    {{-- Medical alerts --}}
    @if($hr && $hr->hasConditions())
    <div class="alert">
      <strong>Medical Alert:</strong> {{ $hr->conditionAlert() }}
    </div>
    @endif

    {{-- Health record --}}
    @if($hr)
    <div class="section">
      <div class="section-title">Medical Profile</div>
      <div class="grid">
        <div class="grid-row">
          <div class="grid-cell" style="width:50%"><div class="grid-label">Known Conditions</div><div class="grid-val">{{ $hr->known_conditions ?: '—' }}</div></div>
          <div class="grid-cell" style="width:50%"><div class="grid-label">Allergies</div><div class="grid-val">{{ $hr->allergies ?: '—' }}</div></div>
        </div>
        <div class="grid-row">
          <div class="grid-cell"><div class="grid-label">Current Medications</div><div class="grid-val">{{ $hr->current_medications ?: '—' }}</div></div>
          <div class="grid-cell"><div class="grid-label">Disabilities</div><div class="grid-val">{{ $hr->disabilities ?: '—' }}</div></div>
        </div>
        <div class="grid-row">
          <div class="grid-cell"><div class="grid-label">Family Doctor</div><div class="grid-val">{{ $hr->family_doctor_name ?: '—' }} {{ $hr->family_doctor_phone ? '(' . $hr->family_doctor_phone . ')' : '' }}</div></div>
          <div class="grid-cell"><div class="grid-label">Emergency Notes</div><div class="grid-val">{{ $hr->emergency_notes ?: '—' }}</div></div>
        </div>
      </div>
    </div>
    @endif

    {{-- Visit history --}}
    <div class="section">
      <div class="section-title">Visit History ({{ $visits->count() }} visits)</div>
      @if($visits->count())
      <table class="tbl">
        <thead><tr><th>#</th><th>Date</th><th>Type</th><th>Complaint</th><th>Diagnosis</th><th>Treatment</th><th>Status</th></tr></thead>
        <tbody>
          @foreach($visits as $i => $v)
          <tr>
            <td>{{ $i + 1 }}</td>
            <td>{{ $v->visit_date->format('d M Y') }}</td>
            <td>{{ $v->visitTypeLabel() }}</td>
            <td>{{ Str::limit($v->complaint, 40) }}</td>
            <td>{{ Str::limit($v->diagnosis, 35) }}</td>
            <td>{{ Str::limit($v->treatment_given, 35) }}</td>
            <td>{{ $v->statusLabel() }}</td>
          </tr>
          @endforeach
        </tbody>
      </table>
      @else
      <p style="color:#94a3b8;font-style:italic">No clinic visits recorded.</p>
      @endif
    </div>

    {{-- Vaccinations --}}
    <div class="section">
      <div class="section-title">Vaccination Records ({{ $vaccinations->count() }})</div>
      @if($vaccinations->count())
      <table class="tbl">
        <thead><tr><th>Vaccine</th><th>Date Given</th><th>Next Due</th><th>Given By</th><th>Batch #</th></tr></thead>
        <tbody>
          @foreach($vaccinations as $vac)
          <tr>
            <td style="font-weight:600">{{ $vac->vaccine_name }}</td>
            <td>{{ $vac->date_given->format('d M Y') }}</td>
            <td>{{ $vac->next_due_date?->format('d M Y') ?? '—' }}</td>
            <td>{{ $vac->given_by ?? '—' }}</td>
            <td>{{ $vac->batch_number ?? '—' }}</td>
          </tr>
          @endforeach
        </tbody>
      </table>
      @else
      <p style="color:#94a3b8;font-style:italic">No vaccination records.</p>
      @endif
    </div>

    {{-- Footer --}}
    <div style="margin-top:20px;border-top:1px solid #e5e7eb;padding-top:8px;font-size:7px;color:#94a3b8;text-align:center">
      {{ $school->name }} &mdash; Confidential Student Health Card &mdash; Generated {{ now()->format('d M Y, H:i') }}
    </div>

</td></tr></table>
</body>
</html>
