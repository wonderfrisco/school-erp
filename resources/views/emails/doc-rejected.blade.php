<!DOCTYPE html>
<html>
<head><meta charset="UTF-8"></head>
<body style="margin:0;padding:0;background:#f4f6f8;font-family:'Inter',Arial,sans-serif;">
<table width="100%" cellpadding="0" cellspacing="0" style="background:#f4f6f8;padding:32px 0;">
<tr><td align="center">
<table width="560" cellpadding="0" cellspacing="0" style="background:#fff;border-radius:16px;overflow:hidden;box-shadow:0 2px 12px rgba(0,0,0,.08);">
  <tr><td style="background:linear-gradient(135deg,#dc2626,#b91c1c);padding:28px 32px;text-align:center;">
    <div style="font-size:22px;font-weight:800;color:#fff;">{{ $school->name }}</div>
    <div style="font-size:13px;color:rgba(255,255,255,.8);margin-top:4px;">Admission Portal</div>
  </td></tr>
  <tr><td style="padding:32px;">
    <p style="font-size:16px;font-weight:700;color:#0f172a;margin:0 0 8px;">Dear {{ $guardianName }},</p>
    <p style="font-size:14px;color:#374151;line-height:1.7;margin:0 0 20px;">
      We regret to inform you that the following document(s) submitted for your ward
      <strong>{{ $student->full_name }}</strong> have been rejected and need to be re-uploaded.
    </p>
    <div style="background:#fef2f2;border:1px solid #fecaca;border-radius:10px;padding:16px 20px;margin:0 0 20px;">
      <div style="font-size:12px;font-weight:700;color:#991b1b;text-transform:uppercase;letter-spacing:.06em;margin-bottom:10px;">Rejected Document(s)</div>
      @foreach($rejectedDocs as $doc)
      <div style="margin-bottom:8px;padding:8px 12px;background:#fff;border-radius:6px;border-left:3px solid #dc2626;">
        <p style="font-size:13px;font-weight:700;color:#374151;margin:0;">{{ $doc['name'] }}</p>
        @if(!empty($doc['reason']))
        <p style="font-size:12px;color:#dc2626;margin:3px 0 0;">Reason: {{ $doc['reason'] }}</p>
        @endif
      </div>
      @endforeach
    </div>
    <p style="font-size:14px;color:#374151;line-height:1.7;margin:0 0 20px;">
      Please log in to the student portal and re-upload the corrected document(s) as soon as possible.
      Your admission will be processed once all documents are approved.
    </p>
    <div style="text-align:center;margin:0 0 20px;">
      <a href="{{ config('app.url') }}/student-portal/documents"
         style="display:inline-block;background:#dc2626;color:#fff;text-decoration:none;padding:10px 24px;border-radius:8px;font-weight:700;font-size:13px;">
        Re-upload Documents →
      </a>
    </div>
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
