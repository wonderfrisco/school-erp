<!DOCTYPE html>
<html>
<head><meta charset="UTF-8"><style>body{font-family:Arial,sans-serif;color:#333}.container{max-width:600px;margin:0 auto;padding:20px}.header{background:#059669;color:white;padding:20px;border-radius:8px 8px 0 0;text-align:center}.content{background:#f9fafb;padding:20px;border:1px solid #e5e7eb}.cred{background:white;border:2px solid #059669;border-radius:8px;padding:16px;margin:16px 0}.footer{text-align:center;font-size:12px;color:#9ca3af;padding:12px}</style></head>
<body>
<div class="container">
    <div class="header"><h2>Welcome to {{ $school->name }}</h2></div>
    <div class="content">
        <p>Dear {{ $user->name }},</p>
        <p>A parent/guardian account has been created for you to track <strong>{{ $student->full_name }}</strong>'s admission progress at <strong>{{ $school->name }}</strong>.</p>
        <div class="cred">
            <p><strong>Portal Access:</strong> <a href="{{ $url }}">{{ $url }}</a></p>
            <p><strong>Email:</strong> {{ $user->email }}</p>
            <p><strong>Password:</strong> <code style="background:#f3f4f6;padding:2px 6px;border-radius:4px">{{ $password }}</code></p>
        </div>
        <p style="color:#dc2626;font-size:13px">⚠ Please change your password after your first login.</p>
    </div>
    <div class="footer">{{ $school->name }} &bull; {{ $school->phone }}</div>
</div>
</body>
</html>
