<!DOCTYPE html>
<html>
<head><meta charset="UTF-8"><style>body{font-family:Arial,sans-serif;color:#333}.container{max-width:600px;margin:0 auto;padding:20px}.box{border:1px solid #e5e7eb;border-radius:8px;padding:16px;background:#f9fafb;margin:16px 0}</style></head>
<body>
<div class="container">
    <h2>Your letter has been received</h2>
    <p>Dear {{ $letter->sender_name }},</p>
    <p>{{ $school->name }} has received your letter. Please keep the reference number below for any follow-up.</p>
    <div class="box">
        <p><strong>Reference:</strong> {{ $letter->reference_number }}</p>
        <p><strong>Subject:</strong> {{ $letter->subject }}</p>
        <p><strong>Received:</strong> {{ optional($letter->received_date)->format('d/m/Y') ?? now()->format('d/m/Y') }}</p>
    </div>
    <p>We will notify you when there is an update on your letter.</p>
    <p style="color:#6b7280;font-size:13px">{{ $school->name }}@if($school->phone) &bull; {{ $school->phone }}@endif</p>
</div>
</body>
</html>
