<!DOCTYPE html>
<html>
<head><meta charset="UTF-8"><style>body{font-family:Arial,sans-serif;color:#333;line-height:1.6}.container{max-width:600px;margin:0 auto;padding:20px}.header{background:#1e40af;color:white;padding:20px;border-radius:8px 8px 0 0;text-align:center}.content{background:#f9fafb;padding:20px;border:1px solid #e5e7eb}.footer{text-align:center;font-size:12px;color:#9ca3af;padding:12px}</style></head>
<body>
<div class="container">
    <div class="header"><h2>Admission Confirmed — {{ $school->name }}</h2></div>
    <div class="content">
        <p>Dear Parent/Guardian,</p>
        <p>We are pleased to inform you that <strong>{{ $student->full_name }}</strong> has been <strong>admitted</strong> to {{ $school->name }}.</p>
        <table style="width:100%;border-collapse:collapse;margin:16px 0">
            <tr><td style="padding:6px 12px;background:#e5e7eb;font-weight:bold">Index Number</td><td style="padding:6px 12px;border:1px solid #e5e7eb">{{ $student->index_number }}</td></tr>
            <tr><td style="padding:6px 12px;background:#e5e7eb;font-weight:bold">Class</td><td style="padding:6px 12px;border:1px solid #e5e7eb">{{ $student->class?->name }}</td></tr>
            <tr><td style="padding:6px 12px;background:#e5e7eb;font-weight:bold">Program</td><td style="padding:6px 12px;border:1px solid #e5e7eb">{{ $student->program?->name }}</td></tr>
            <tr><td style="padding:6px 12px;background:#e5e7eb;font-weight:bold">Status</td><td style="padding:6px 12px;border:1px solid #e5e7eb">{{ $student->status }}</td></tr>
        </table>
        <p>The student can now access the <a href="{{ $school->website ?? config('app.url') }}">Student Portal</a> to complete the admission process.</p>
        <p>Thank you for choosing {{ $school->name }}.</p>
    </div>
    <div class="footer">{{ $school->name }} &bull; {{ $school->address }} &bull; {{ $school->phone }}</div>
</div>
</body>
</html>
