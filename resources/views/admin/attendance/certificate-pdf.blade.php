<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<style>
* { margin: 0; padding: 0; box-sizing: border-box; }
body { font-family: 'DejaVu Sans', Arial, sans-serif; font-size: 11pt; color: #1a202c; }
@page { size: A4 portrait; margin: 0; }

/* DomPDF page-margin workaround: use td padding */
.wrap-tbl { width: 100%; border-collapse: collapse; }
.wrap-tbl > tr > td { padding: 14mm 16mm 18mm 16mm; vertical-align: top; }

/* Header */
.header { text-align: center; border-bottom: 3px solid #1a56db; padding-bottom: 12px; margin-bottom: 18px; }
.school-name { font-size: 18pt; font-weight: 700; color: #1a56db; }
.school-sub  { font-size: 9pt; color: #4b5563; margin-top: 3px; }
.logo        { max-height: 64px; max-width: 120px; }

/* Title banner */
.cert-title {
    background: #1a56db; color: #fff;
    text-align: center; padding: 10px;
    font-size: 14pt; font-weight: 700;
    letter-spacing: .04em;
    border-radius: 4px; margin-bottom: 18px;
}

/* Info grid */
.info-grid { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
.info-grid td { padding: 5px 8px; font-size: 10pt; }
.info-grid .lbl { color: #6b7280; font-weight: 600; width: 40%; }
.info-grid .val { color: #111827; }

/* Stats */
.stats { width: 100%; border-collapse: collapse; margin-bottom: 22px; }
.stats td { width: 20%; text-align: center; padding: 10px 5px; border-radius: 6px; }
.stat-box { border: 1.5px solid; border-radius: 6px; padding: 8px 4px; }
.stat-num  { font-size: 20pt; font-weight: 700; line-height: 1; }
.stat-lbl  { font-size: 7.5pt; margin-top: 3px; color: #6b7280; text-transform: uppercase; letter-spacing: .04em; }
.s-present { border-color: #059669; color: #059669; }
.s-absent  { border-color: #dc2626; color: #dc2626; }
.s-late    { border-color: #d97706; color: #d97706; }
.s-excused { border-color: #6366f1; color: #6366f1; }
.s-pct     { border-color: #1a56db; color: #1a56db; }

/* Records table */
.rec-table { width: 100%; border-collapse: collapse; font-size: 9pt; }
.rec-table th { background: #f1f5f9; color: #374151; font-weight: 600; padding: 5px 8px; text-align: left; border: 1px solid #e5e7eb; }
.rec-table td { padding: 4px 8px; border: 1px solid #f1f5f9; }
.rec-table tbody tr:nth-child(even) { background: #f9fafb; }
.status-P { color: #059669; font-weight: 600; }
.status-A { color: #dc2626; font-weight: 600; }
.status-L { color: #d97706; font-weight: 600; }
.status-E { color: #6366f1; font-weight: 600; }

/* Footer */
.footer { margin-top: 28px; border-top: 1.5px solid #e5e7eb; padding-top: 14px; }
.sig-line { display: inline-block; border-top: 1px solid #374151; width: 180px; text-align: center; padding-top: 4px; font-size: 8.5pt; color: #6b7280; }
.generated { font-size: 7.5pt; color: #9ca3af; margin-top: 12px; text-align: center; }
</style>
</head>
<body>
<table class="wrap-tbl"><tr><td>

    {{-- Header --}}
    <div class="header">
        @if($logoPath)
        <img src="{{ $logoPath }}" class="logo" style="float:left; margin-right:12px;">
        @endif
        <div class="school-name">{{ $school->name }}</div>
        @if($school->address)<div class="school-sub">{{ $school->address }}</div>@endif
        @if($school->phone)<div class="school-sub">Tel: {{ $school->phone }}</div>@endif
        <div style="clear:both"></div>
    </div>

    {{-- Title --}}
    <div class="cert-title">ATTENDANCE CERTIFICATE</div>

    {{-- Student info --}}
    <table class="info-grid">
        <tr>
            <td class="lbl">Student Name</td>
            <td class="val">{{ $student->full_name }}</td>
            <td class="lbl">Index / Admission No.</td>
            <td class="val">{{ $student->index_number ?? '—' }}</td>
        </tr>
        <tr>
            <td class="lbl">Class</td>
            <td class="val">{{ $student->class?->name ?? '—' }}</td>
            <td class="lbl">Academic Year</td>
            <td class="val">{{ $term->academicYear?->name ?? '—' }}</td>
        </tr>
        <tr>
            <td class="lbl">Term</td>
            <td class="val">{{ $term->name }}</td>
            <td class="lbl">Total School Days</td>
            <td class="val">{{ $totalDays }} days</td>
        </tr>
    </table>

    {{-- Stats --}}
    <table class="stats">
        <tr>
            <td><div class="stat-box s-present">
                <div class="stat-num">{{ $present }}</div>
                <div class="stat-lbl">Present</div>
            </div></td>
            <td><div class="stat-box s-absent">
                <div class="stat-num">{{ $absent }}</div>
                <div class="stat-lbl">Absent</div>
            </div></td>
            <td><div class="stat-box s-late">
                <div class="stat-num">{{ $late }}</div>
                <div class="stat-lbl">Late</div>
            </div></td>
            <td><div class="stat-box s-excused">
                <div class="stat-num">{{ $excused }}</div>
                <div class="stat-lbl">Excused</div>
            </div></td>
            <td><div class="stat-box s-pct">
                <div class="stat-num">{{ $pct }}%</div>
                <div class="stat-lbl">Attendance</div>
            </div></td>
        </tr>
    </table>

    {{-- Attendance record --}}
    @if($records->isNotEmpty())
    <table class="rec-table">
        <thead>
            <tr>
                <th>#</th>
                <th>Date</th>
                <th>Day</th>
                <th>Status</th>
                <th>Remarks</th>
            </tr>
        </thead>
        <tbody>
            @foreach($records as $i => $rec)
            @php
                $statusMap = ['present'=>'P','absent'=>'A','late'=>'L','excused'=>'E'];
                $statusCode = $statusMap[$rec->status] ?? $rec->status;
            @endphp
            <tr>
                <td style="color:#9ca3af">{{ $i + 1 }}</td>
                <td>{{ \Carbon\Carbon::parse($rec->date)->format('d M Y') }}</td>
                <td>{{ \Carbon\Carbon::parse($rec->date)->format('l') }}</td>
                <td class="status-{{ $statusCode }}">{{ strtoupper($rec->status) }}</td>
                <td style="color:#6b7280">{{ $rec->excuse?->reason ?? ($rec->is_backdated ? 'Backdated entry' : '') }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
    @else
    <p style="text-align:center;color:#9ca3af;padding:20px 0;font-style:italic;">No attendance records found for this term.</p>
    @endif

    {{-- Footer / Signatures --}}
    <div class="footer">
        <table width="100%"><tr>
            <td style="width:50%; text-align:center;">
                <div class="sig-line">Class Teacher</div>
            </td>
            <td style="width:50%; text-align:center;">
                <div class="sig-line">Head Teacher / Principal</div>
            </td>
        </tr></table>
        <div class="generated">
            Generated by {{ $school->name }} School Management System &mdash; {{ now()->format('d F Y, h:i A') }}
            @if($pct < 75) &mdash; <span style="color:#dc2626">Below minimum attendance threshold</span>@endif
        </div>
    </div>

</td></tr></table>
</body>
</html>
