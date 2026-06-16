<!DOCTYPE html><html><head><meta charset="UTF-8"></head>
<body style="margin:0;padding:0;background:#f4f6f8;font-family:'Inter',Arial,sans-serif;">
<table width="100%" cellpadding="0" cellspacing="0" style="padding:32px 0;background:#f4f6f8;">
<tr><td align="center">
<table width="520" cellpadding="0" cellspacing="0" style="background:#fff;border-radius:16px;overflow:hidden;box-shadow:0 2px 12px rgba(0,0,0,.08);">
  <tr><td style="background:linear-gradient(135deg,#059669,#047857);padding:24px 32px;">
    <div style="font-size:18px;font-weight:800;color:#fff;">{{ $school->name }}</div>
    <div style="font-size:12px;color:rgba(255,255,255,.75);margin-top:2px;">School Announcement</div>
  </td></tr>
  <tr><td style="padding:28px 32px;">
    <p style="font-size:16px;font-weight:700;color:#0f172a;margin:0 0 8px;">Dear {{ $guardianName }},</p>
    <p style="font-size:13px;color:#6b7280;margin:0 0 16px;">Regarding your ward: <strong>{{ $studentName }}</strong></p>
    <div style="background:#f8fafc;border-left:3px solid #059669;padding:16px 20px;border-radius:0 8px 8px 0;margin:0 0 20px;">
        <p style="font-size:15px;color:#374151;line-height:1.7;margin:0;">{{ $message }}</p>
    </div>
    <p style="font-size:12px;color:#9ca3af;margin:0;">{{ $school->name }} &bull; {{ now()->format('d F Y') }}</p>
  </td></tr>
</table>
</td></tr>
</table>
</body></html>
