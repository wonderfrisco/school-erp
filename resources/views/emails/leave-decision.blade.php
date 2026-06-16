<!DOCTYPE html>
<html>
<head><meta charset="UTF-8"><style>body{font-family:Arial,sans-serif;color:#333}.container{max-width:600px;margin:0 auto;padding:20px}.approved{border-left:4px solid #059669;padding:12px 16px;background:#f0fdf4}.rejected{border-left:4px solid #dc2626;padding:12px 16px;background:#fef2f2}</style></head>
<body>
<div class="container">
    <h2>Leave Application {{ ucfirst($app->status) }}</h2>
    <div class="{{ $app->status === 'approved' ? 'approved' : 'rejected' }}">
        <p>Dear {{ $app->staff?->full_name }},</p>
        <p>Your <strong>{{ $app->leaveType?->name }}</strong> application ({{ $app->start_date?->format('d/m/Y') }} – {{ $app->end_date?->format('d/m/Y') }}, {{ $app->days_count }} days) has been <strong>{{ $app->status }}</strong>.</p>
        @if($app->approval_note)<p><strong>Note:</strong> {{ $app->approval_note }}</p>@endif
    </div>
    <p style="color:#6b7280;font-size:13px;margin-top:16px">— {{ $school->name }} HR</p>
</div>
</body>
</html>
