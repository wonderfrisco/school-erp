<!DOCTYPE html><html><head><meta charset="UTF-8"></head>
<body style="margin:0;padding:0;background:#f4f6f8;font-family:'Inter',Arial,sans-serif;">
<table width="100%" cellpadding="0" cellspacing="0" style="background:#f4f6f8;padding:32px 0;">
<tr><td align="center">
<table width="520" cellpadding="0" cellspacing="0" style="background:#fff;border-radius:16px;overflow:hidden;box-shadow:0 2px 12px rgba(0,0,0,.08);">
  <tr><td style="background:linear-gradient(135deg,#059669,#047857);padding:28px 32px;text-align:center;">
    <div style="font-size:20px;font-weight:800;color:#fff;">Parent Portal</div>
    <div style="font-size:12px;color:rgba(255,255,255,.8);margin-top:4px;">Password Reset Request</div>
  </td></tr>
  <tr><td style="padding:32px;">
    <p style="font-size:16px;font-weight:700;color:#0f172a;margin:0 0 12px;">Hi {{ $user->name }},</p>
    <p style="font-size:14px;color:#374151;line-height:1.7;margin:0 0 20px;">
      We received a request to reset your parent portal password. Click the button below to set a new password.
    </p>
    <div style="text-align:center;margin:0 0 24px;">
      <a href="{{ $resetUrl }}" style="display:inline-block;background:#059669;color:#fff;text-decoration:none;padding:12px 28px;border-radius:8px;font-weight:700;font-size:14px;">
        Reset My Password →
      </a>
    </div>
    <p style="font-size:12px;color:#9ca3af;margin:0 0 8px;">This link expires in 60 minutes.</p>
    <p style="font-size:12px;color:#9ca3af;margin:0;">If you did not request this, you can safely ignore this email.</p>
  </td></tr>
  <tr><td style="background:#f8fafc;padding:16px 32px;text-align:center;border-top:1px solid #e5e7eb;">
    <p style="font-size:11px;color:#9ca3af;margin:0;">Parent Portal &bull; School Management System</p>
  </td></tr>
</table>
</td></tr>
</table>
</body></html>
