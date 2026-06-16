<!DOCTYPE html>
<html>
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"></head>
<body style="margin:0;padding:0;background:#f4f6f8;font-family:'Inter',Arial,sans-serif;">
<table width="100%" cellpadding="0" cellspacing="0" style="background:#f4f6f8;padding:32px 0;">
<tr><td align="center">
<table width="560" cellpadding="0" cellspacing="0" style="background:#fff;border-radius:16px;overflow:hidden;box-shadow:0 2px 12px rgba(0,0,0,.08);">

  <tr><td style="background:linear-gradient(135deg,#059669,#047857);padding:28px 32px;text-align:center;">
    <div style="font-size:22px;font-weight:800;color:#fff;letter-spacing:-.5px;">Parent Portal Account</div>
    <div style="font-size:13px;color:rgba(255,255,255,.8);margin-top:4px;">School Management System</div>
  </td></tr>

  <tr><td style="padding:32px;">
    <p style="font-size:16px;font-weight:700;color:#0f172a;margin:0 0 8px;">Dear {{ $parentName }},</p>
    <p style="font-size:14px;color:#374151;line-height:1.7;margin:0 0 20px;">
      A parent portal account has been created for you to track the admission progress of your ward
      <strong>{{ $studentName }}</strong>.
    </p>

    <div style="background:#f0fdf4;border:1px solid #bbf7d0;border-radius:10px;padding:20px;margin:0 0 20px;">
      <div style="font-size:11px;font-weight:700;color:#065f46;text-transform:uppercase;letter-spacing:.07em;margin-bottom:12px;">Your Login Credentials</div>
      <table width="100%" cellpadding="0" cellspacing="0">
        <tr>
          <td style="padding:6px 0;font-size:13px;color:#6b7280;width:100px;">Email</td>
          <td style="padding:6px 0;font-size:13px;font-weight:700;color:#0f172a;">{{ $email }}</td>
        </tr>
        <tr>
          <td style="padding:6px 0;font-size:13px;color:#6b7280;">Password</td>
          <td style="padding:6px 0;font-size:15px;font-weight:800;color:#059669;letter-spacing:1px;font-family:monospace;">{{ $password }}</td>
        </tr>
      </table>
    </div>

    <div style="background:#fffbeb;border:1px solid #fde68a;border-radius:8px;padding:12px 16px;margin:0 0 20px;">
      <p style="font-size:12px;color:#92400e;margin:0;">⚠ Please change your password after your first login for security.</p>
    </div>

    <div style="text-align:center;margin:0 0 24px;">
      <a href="{{ config('app.url') }}/parent-portal/login"
         style="display:inline-block;background:#059669;color:#fff;text-decoration:none;padding:12px 28px;border-radius:8px;font-weight:700;font-size:14px;">
        Log In to Parent Portal →
      </a>
    </div>

    <p style="font-size:13px;color:#9ca3af;margin:0;">
      If you did not expect this email, please ignore it or contact the school.
    </p>
  </td></tr>

  <tr><td style="background:#f8fafc;padding:16px 32px;text-align:center;border-top:1px solid #e5e7eb;">
    <p style="font-size:12px;color:#9ca3af;margin:0;">School Management System &bull; Parent Portal</p>
  </td></tr>
</table>
</td></tr>
</table>
</body>
</html>
