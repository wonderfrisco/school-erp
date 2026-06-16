<!DOCTYPE html><html><head><meta charset="UTF-8"></head>
<body style="margin:0;padding:0;background:#f4f6f8;font-family:'Inter',Arial,sans-serif;">
<table width="100%" cellpadding="0" cellspacing="0" style="padding:32px 0;background:#f4f6f8;">
<tr><td align="center">
<table width="520" cellpadding="0" cellspacing="0" style="background:#fff;border-radius:16px;overflow:hidden;box-shadow:0 2px 12px rgba(0,0,0,.08);">
  <tr><td style="background:linear-gradient(135deg,#0284c7,#0369a1);padding:24px 32px;">
    <div style="font-size:18px;font-weight:800;color:#fff;">Parent Portal Message</div>
    <div style="font-size:12px;color:rgba(255,255,255,.75);margin-top:2px;">{{ $school->name }}</div>
  </td></tr>
  <tr><td style="padding:28px 32px;">
    <table style="width:100%;margin-bottom:20px;font-size:13px;">
        <tr><td style="color:#6b7280;padding:4px 0;width:100px;">From:</td><td style="font-weight:600;color:#0f172a;">{{ $guardianName }} ({{ $guardianEmail }})</td></tr>
        <tr><td style="color:#6b7280;padding:4px 0;">Phone:</td><td style="color:#374151;">{{ $guardianPhone ?? 'N/A' }}</td></tr>
        <tr><td style="color:#6b7280;padding:4px 0;">Ward:</td><td style="color:#374151;">{{ $studentName }} ({{ $indexNumber }})</td></tr>
        <tr><td style="color:#6b7280;padding:4px 0;">Subject:</td><td style="font-weight:600;color:#0f172a;">{{ $subject }}</td></tr>
    </table>
    <div style="background:#f8fafc;border-left:3px solid #0284c7;padding:16px 20px;border-radius:0 8px 8px 0;margin-bottom:16px;">
        <p style="font-size:14px;color:#374151;line-height:1.7;margin:0;">{{ $message }}</p>
    </div>
    <p style="font-size:12px;color:#9ca3af;margin:0;">Reply to this email to respond directly to {{ $guardianName }}.</p>
  </td></tr>
</table>
</td></tr>
</table>
</body></html>
