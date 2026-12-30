@php $school = current_school(); @endphp
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Check-in poster · {{ $meeting->title }}</title>
<style>
@page{size:A4 portrait;margin:0}
*{box-sizing:border-box}
body{margin:0;font-family:Inter,system-ui,-apple-system,"Segoe UI",sans-serif;color:#0f172a;background:#e2e8f0}
.sheet{width:210mm;min-height:297mm;margin:0 auto;background:#fff;padding:18mm 16mm;display:flex;flex-direction:column;align-items:center;text-align:center}
.school{font-size:15pt;font-weight:700;color:#047857;letter-spacing:.02em}
h1{font-size:34pt;margin:6mm 0 2mm;line-height:1.05}
.meet{font-size:14pt;color:#334155}
.qr{margin:10mm 0 6mm;padding:6mm;border:3px solid #047857;border-radius:8mm}
.qr svg{width:105mm;height:105mm;display:block}
.steps{font-size:14pt;line-height:1.55;text-align:left;max-width:150mm}
.steps b{color:#047857}
.foot{margin-top:auto;font-size:10pt;color:#64748b}
.print{position:fixed;top:12px;right:12px;padding:10px 16px;border:0;border-radius:10px;background:#047857;color:#fff;font-weight:700;cursor:pointer}
@media print{body{background:#fff}.print{display:none}.sheet{margin:0}}
</style>
</head>
<body>
<button class="print" onclick="window.print()">Print poster</button>
<div class="sheet">
    <div class="school">{{ $school?->name }} · PTA</div>
    <h1>Check in here</h1>
    <div class="meet">{{ $meeting->title }} · {{ $meeting->meeting_date->format('l j F Y') }} · {{ $meeting->timeRange() }}</div>
    <div class="qr">{!! \SimpleSoftwareIO\QrCode\Facades\QrCode::format('svg')->size(400)->margin(0)->errorCorrection('M')->generate($url) !!}</div>
    <div class="steps">
        <b>1.</b> Point your phone camera at the code and open the link.<br>
        <b>2.</b> Enter the phone number the school has for you.<br>
        <b>3.</b> Type the code we text you. You’re checked in.<br>
        <span style="color:#64748b;font-size:12pt">Have the SMS invitation? Open its link after scanning this poster and tap “I’m here”. No phone? Check in at the desk.</span>
    </div>
    <div class="foot">Works only during the meeting. Powered by SkuulManager.</div>
</div>
</body>
</html>
