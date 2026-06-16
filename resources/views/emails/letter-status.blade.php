<!DOCTYPE html>
<html>
<head><meta charset="UTF-8"><style>body{font-family:Arial,sans-serif;color:#333}.container{max-width:600px;margin:0 auto;padding:20px}.status-box{border:1px solid #e5e7eb;border-radius:8px;padding:16px;background:#f9fafb;margin:16px 0}</style></head>
<body>
<div class="container">
    <h2>Letter Status Update — {{ $letter->reference_number }}</h2>
    <div class="status-box">
        <p><strong>Subject:</strong> {{ $letter->subject }}</p>
        <p><strong>Status:</strong> <span style="color:{{ $letter->status==='approved' ? '#059669' : ($letter->status==='rejected' ? '#dc2626' : '#1d4ed8') }}">{{ ucfirst($letter->status) }}</span></p>
        @if($letter->response_note)<p><strong>Response Note:</strong> {{ $letter->response_note }}</p>@endif
        <p><strong>Updated:</strong> {{ now()->format('d/m/Y H:i') }}</p>
    </div>
    <p style="color:#6b7280;font-size:13px">{{ $school->name }} &bull; {{ $school->phone }}</p>
</div>
</body>
</html>
