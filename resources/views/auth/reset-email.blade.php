<!DOCTYPE html><html><head><meta charset="UTF-8"></head>
<body style="margin:0;padding:0;background:#f4f6f8;font-family:'Inter',Arial,sans-serif;">
<table width="100%" cellpadding="0" cellspacing="0" style="padding:32px 0;background:#f4f6f8;">
<tr><td align="center">
<table width="520" cellpadding="0" cellspacing="0" style="background:#fff;border-radius:16px;overflow:hidden;box-shadow:0 2px 12px rgba(0,0,0,.08);">
  <tr><td style="background:linear-gradient(135deg,#059669,#047857);padding:24px 32px;">
    <div style="font-size:18px;font-weight:800;color:#fff;">{{ config('app.name') }}</div>
    <div style="font-size:12px;color:rgba(255,255,255,.75);margin-top:2px;">Admin Portal — Password Reset</div>
  </td></tr>
  <tr><td style="padding:28px 32px;">
    <p style="font-size:15px;font-weight:700;color:#0f172a;margin:0 0 8px;">Hi {{ $user->name }},</p>
    <p style="font-size:14px;color:#374151;line-height:1.7;margin:0 0 20px;">We received a request to reset your admin account password. Click below to set a new one.</p>
    <div style="text-align:center;margin:0 0 20px;">
      <a href="{{ $resetUrl }}" style="display:inline-block;background:#059669;color:#fff;text-decoration:none;padding:12px 24px;border-radius:8px;font-weight:700;font-size:14px;">Reset Password →</a>
    </div>
    <p style="font-size:12px;color:#9ca3af;margin:0;">This link expires in 60 minutes. If you didn't request this, ignore this email.</p>
  </td></tr>
</table>
</td></tr>
</table>
</body></html>
