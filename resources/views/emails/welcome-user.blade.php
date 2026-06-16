<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Welcome</title>
<style>
body{font-family:'Segoe UI',Arial,sans-serif;background:#f1f5f9;margin:0;padding:24px}
.wrap{max-width:520px;margin:0 auto;background:#fff;border-radius:12px;overflow:hidden;box-shadow:0 4px 24px rgba(0,0,0,.08)}
.header{background:linear-gradient(135deg,#059669,#047857);padding:32px 36px;text-align:center}
.header h1{color:#fff;font-size:22px;margin:0;font-weight:700}
.header p{color:rgba(255,255,255,.8);margin:6px 0 0;font-size:14px}
.body{padding:32px 36px}
.body p{color:#374151;font-size:14px;line-height:1.7;margin:0 0 16px}
.creds{background:#f0fdf4;border:1.5px solid #bbf7d0;border-radius:10px;padding:18px 20px;margin:20px 0}
.creds-row{display:flex;align-items:center;gap:12px;padding:6px 0;border-bottom:1px solid #d1fae5}
.creds-row:last-child{border-bottom:none;padding-bottom:0}
.creds-label{font-size:12px;font-weight:600;color:#6b7280;text-transform:uppercase;letter-spacing:.05em;width:80px;flex-shrink:0}
.creds-value{font-size:14px;font-weight:600;color:#111827;font-family:monospace}
.btn{display:inline-block;background:#059669;color:#fff;padding:12px 28px;border-radius:8px;text-decoration:none;font-weight:600;font-size:14px;margin:8px 0}
.warning{background:#fffbeb;border:1px solid #fde68a;border-radius:8px;padding:12px 16px;font-size:13px;color:#92400e;margin-top:16px}
.footer{background:#f9fafb;border-top:1px solid #f3f4f6;padding:16px 36px;text-align:center;font-size:12px;color:#9ca3af}
</style>
</head>
<body>
<div class="wrap">
    <div class="header">
        <h1>Welcome to {{ $user->school?->name ?? config('app.name') }}</h1>
        <p>Your account has been created</p>
    </div>
    <div class="body">
        <p>Hi <strong>{{ $user->name }}</strong>,</p>
        <p>Your staff account has been set up. Use the credentials below to log in:</p>

        <div class="creds">
            <div class="creds-row">
                <span class="creds-label">Login URL</span>
                <span class="creds-value" style="font-family:sans-serif;font-size:13px">{{ $loginUrl }}</span>
            </div>
            <div class="creds-row">
                <span class="creds-label">Email</span>
                <span class="creds-value">{{ $user->email }}</span>
            </div>
            <div class="creds-row">
                <span class="creds-label">Username</span>
                <span class="creds-value">{{ $user->username }}</span>
            </div>
            <div class="creds-row">
                <span class="creds-label">Password</span>
                <span class="creds-value">{{ $plainPassword }}</span>
            </div>
        </div>

        <div style="text-align:center;margin:24px 0 8px">
            <a href="{{ $loginUrl }}" class="btn">Log In Now →</a>
        </div>

        @if($user->force_password_change)
        <div class="warning">
            ⚠ You will be asked to set a new password when you first log in. Keep this email safe until then.
        </div>
        @endif

        <p style="margin-top:20px;font-size:13px;color:#6b7280">
            If you did not expect this email or need help, contact your school administrator.
        </p>
    </div>
    <div class="footer">
        {{ $user->school?->name ?? config('app.name') }} · Powered by School ERP
    </div>
</div>
</body>
</html>
