<!DOCTYPE html>
<html>
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"></head>
<body style="margin:0;padding:0;background:#f4f6f8;font-family:'Inter',Arial,sans-serif;">
<table width="100%" cellpadding="0" cellspacing="0" style="background:#f4f6f8;padding:32px 0;">
<tr><td align="center">
<table width="560" cellpadding="0" cellspacing="0" style="background:#fff;border-radius:16px;overflow:hidden;box-shadow:0 2px 12px rgba(0,0,0,.08);">

  {{-- Header --}}
  <tr><td style="background:linear-gradient(135deg,#059669,#047857);padding:28px 32px;text-align:center;">
    <div style="font-size:22px;font-weight:800;color:#fff;letter-spacing:-.5px;">{{ $school->name }}</div>
    <div style="font-size:13px;color:rgba(255,255,255,.8);margin-top:4px;">Admission Portal</div>
  </td></tr>

  {{-- Body --}}
  <tr><td style="padding:32px;">
    <p style="font-size:16px;font-weight:700;color:#0f172a;margin:0 0 8px;">Dear {{ $guardianName }},</p>
    <p style="font-size:14px;color:#374151;line-height:1.7;margin:0 0 20px;">
      We are writing to confirm that the admission form and all required documents for your ward
      <strong>{{ $student->full_name }}</strong> (Index No: {{ $student->index_number }}) have been
      successfully submitted to <strong>{{ $school->name }}</strong>.
    </p>

    {{-- Status card --}}
    <div style="background:#f0fdf4;border:1px solid #bbf7d0;border-radius:10px;padding:16px 20px;margin:0 0 20px;">
      <div style="font-size:12px;font-weight:700;color:#065f46;text-transform:uppercase;letter-spacing:.06em;margin-bottom:8px;">Submission Status</div>
      <p style="font-size:14px;color:#065f46;font-weight:600;margin:0;">✓ Form Submitted &amp; Documents Uploaded</p>
    </div>

    <p style="font-size:14px;color:#374151;line-height:1.7;margin:0 0 24px;">
      The admissions office is currently reviewing your ward's documents. You will be notified
      by email and SMS once a decision has been made. This process typically takes a few working days.
    </p>

    <div style="background:#f8fafc;border-radius:8px;padding:14px 18px;margin:0 0 24px;font-size:13px;color:#6b7280;">
      <strong style="color:#374151;">What happens next?</strong><br>
      The admissions team will review all submitted documents. If any document needs to be re-uploaded,
      you will be notified with the reason. Once all documents are approved, your ward's admission
      will be confirmed.
    </div>

    <p style="font-size:13px;color:#9ca3af;margin:0;">
      If you have any questions, please contact {{ $school->name }} directly.<br>
      Tel: {{ $school->phone ?? 'N/A' }}
    </p>
  </td></tr>

  {{-- Footer --}}
  <tr><td style="background:#f8fafc;padding:16px 32px;text-align:center;border-top:1px solid #e5e7eb;">
    <p style="font-size:12px;color:#9ca3af;margin:0;">{{ $school->name }} &bull; Admission Portal</p>
  </td></tr>
</table>
</td></tr>
</table>
</body>
</html>
