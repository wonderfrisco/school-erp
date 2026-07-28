<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<style>
* { margin:0; padding:0; box-sizing:border-box; }
body { font-family: Arial, Helvetica, sans-serif; }

/* CR80 landscape: 85.6mm × 54mm = 242.65pt × 153.07pt */
@page { size: 242.65pt 153.07pt; margin: 0; }

.card {
    width: 242.65pt; height: 153.07pt;
    position: relative; overflow: hidden;
    background: #1e3a8a;
}

.top-accent    { position:absolute; top:0;    left:0; right:0; height:3pt; background:#f59e0b; }
.bottom-accent { position:absolute; bottom:0; left:0; right:0; height:3pt; background:#f59e0b; }

.badge-label {
    position:absolute; top:12pt; left:14pt; right:14pt;
    font-size:7pt; font-weight:bold; color:#f59e0b;
    text-transform:uppercase; letter-spacing:1.5pt;
}
.school-name {
    position:absolute; top:24pt; left:14pt; right:14pt;
    font-size:9pt; font-weight:bold; color:#ffffff;
    line-height:1.3; overflow:hidden;
}

.visitor-name {
    position:absolute; top:48pt; left:14pt; right:80pt;
    font-size:12pt; font-weight:bold; color:#ffffff;
    line-height:1.2;
}
.fi-lbl { font-size:4pt; color:rgba(255,255,255,0.55); text-transform:uppercase; letter-spacing:0.7pt; }
.fi-val { font-size:6pt; font-weight:bold; color:#ffffff; line-height:1.3; }
.fi-item { position:absolute; left:14pt; right:80pt; }

.qr-wrap { position:absolute; top:42pt; right:12pt; width:58pt; text-align:center; }
.qr-wrap img { width:58pt; height:58pt; display:block; }
.badge-code { font-size:4.5pt; font-family:'Courier New',monospace; color:rgba(255,255,255,0.85); text-align:center; margin-top:2pt; }
</style>
</head>
<body>

<div class="card">
    <div class="top-accent"></div>
    <div class="bottom-accent"></div>

    <div class="badge-label">Visitor Pass</div>
    <div class="school-name">{{ $school->name }}</div>

    <div class="visitor-name">{{ $visitor->visitor_name }}</div>

    <div class="fi-item" style="top:70pt">
        <div class="fi-lbl">Purpose</div>
        <div class="fi-val">{{ \Illuminate\Support\Str::limit($visitor->purpose, 40) }}</div>
    </div>

    <div class="fi-item" style="top:88pt">
        <div class="fi-lbl">Host</div>
        <div class="fi-val">{{ $visitor->host?->full_name ?? 'General Visit' }}</div>
    </div>

    <div class="fi-item" style="top:106pt">
        <div class="fi-lbl">Checked In</div>
        <div class="fi-val">{{ $visitor->checked_in_at->format('d M Y, H:i') }}</div>
    </div>

    <div class="qr-wrap">
        <img src="{{ $qrCode }}" alt="QR" width="58" height="58">
        <div class="badge-code">{{ $visitor->badge_code }}</div>
    </div>
</div>

</body>
</html>
