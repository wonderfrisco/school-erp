<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Pay PTA dues · {{ $school->name }}</title>
<style>
@page{size:A4 portrait;margin:12mm}
*{box-sizing:border-box}
body{margin:0;font-family:Inter,system-ui,-apple-system,"Segoe UI",sans-serif;color:#0f172a;background:#fff;display:flex;min-height:100vh;align-items:center;justify-content:center}
.poster{max-width:720px;width:100%;text-align:center;padding:28px}
.school{font-size:20px;font-weight:700;color:#047857;letter-spacing:.02em}
h1{font-size:54px;line-height:1.05;margin:10px 0 6px}
.sub{font-size:21px;color:#334155;margin:0 0 22px}
.qr{display:inline-block;padding:14px;border:4px solid #047857;border-radius:26px}
.qr svg{width:420px;height:420px;display:block}
.steps{display:flex;justify-content:center;gap:16px;margin:26px 0 14px;flex-wrap:wrap}
.step{flex:1;min-width:150px;max-width:210px;background:#ecfdf5;border-radius:16px;padding:14px 12px;font-size:16px;font-weight:600;color:#065f46}
.step b{display:block;font-size:26px;color:#047857}
.url{font-size:13px;color:#64748b;word-break:break-all}
.bar{position:fixed;top:12px;right:12px;display:flex;gap:8px}
.bar button{font:inherit;font-weight:700;padding:10px 16px;border-radius:12px;border:1px solid #cbd5e1;background:#fff;cursor:pointer}
.bar button.p{background:#047857;border-color:#047857;color:#fff}
@media print{.bar{display:none}body{min-height:auto}}
</style>
</head>
<body>
<div class="bar"><button type="button" onclick="document.documentElement.requestFullscreen?.()">Full screen</button><button type="button" class="p" onclick="window.print()">Print</button></div>
<div class="poster">
    <div class="school">{{ $school->name }} · PTA</div>
    <h1>Pay your PTA dues</h1>
    <p class="sub">Scan with your phone camera. Mobile money or card.</p>
    <div class="qr">{!! $qr !!}</div>
    <div class="steps">
        <div class="step"><b>1</b>Scan the code</div>
        <div class="step"><b>2</b>Enter your phone number and the SMS code</div>
        <div class="step"><b>3</b>Pay and get your receipt</div>
    </div>
    <div class="url">{{ $url }}</div>
</div>
</body>
</html>
