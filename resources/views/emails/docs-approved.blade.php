<!DOCTYPE html>
<html>
<head><meta charset="UTF-8"></head>
<body style="margin:0;padding:0;background:#f4f6f8;font-family:'Inter',Arial,sans-serif;">
<table width="100%" cellpadding="0" cellspacing="0" style="background:#f4f6f8;padding:32px 0;">
<tr><td align="center">
<table width="560" cellpadding="0" cellspacing="0" style="background:#fff;border-radius:16px;overflow:hidden;box-shadow:0 2px 12px rgba(0,0,0,.08);">
  <tr><td style="background:linear-gradient(135deg,#059669,#047857);padding:28px 32px;text-align:center;">
    <div style="font-size:22px;font-weight:800;color:#fff;">{{ $school->name }}</div>
    <div style="font-size:13px;color:rgba(255,255,255,.8);margin-top:4px;">Admission Portal</div>
  </td></tr>
  <tr><td style="padding:32px;">
    <p style="font-size:16px;font-weight:700;color:#0f172a;margin:0 0 8px;">Dear {{ $guardianName }},</p>
    <p style="font-size:14px;color:#374151;line-height:1.7;margin:0 0 20px;">
      We are pleased to inform you that all required documents for your ward
      <strong>{{ $student->full_name }}</strong> have been reviewed and <strong>approved</strong>.
    </p>
    <div style="background:#f0fdf4;border:1px solid #bbf7d0;border-radius:10px;padding:16px 20px;margin:0 0 20px;">
      <div style="font-size:12px;font-weight:700;color:#065f46;text-transform:uppercase;letter-spacing:.06em;margin-bottom:6px;">Status Update</div>
      <p style="font-size:15px;color:#065f46;font-weight:700;margin:0;">✓ All Documents Approved — Admission Confirmed</p>
    </div>
    <p style="font-size:14px;color:#374151;line-height:1.7;margin:0 0 20px;">
      Your ward has been officially admitted to {{ $school->name }}. Further instructions regarding
      reporting date and requirements will be communicated shortly.
    </p>
    <p style="font-size:13px;color:#9ca3af;margin:0;">Tel: {{ $school->phone ?? 'N/A' }}</p>
  </td></tr>
  <tr><td style="background:#f8fafc;padding:16px 32px;text-align:center;border-top:1px solid #e5e7eb;">
    <p style="font-size:12px;color:#9ca3af;margin:0;">{{ $school->name }} &bull; Admission Portal</p>
  </td></tr>
</table>
</td></tr>
</table>
</body>
</html>
