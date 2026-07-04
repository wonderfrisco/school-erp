<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<style>
* { margin:0; padding:0; box-sizing:border-box; }
@page { size: A4 landscape; margin: 0; }
body { font-family: 'DejaVu Serif', serif; background: #fff; width: 297mm; }
.wrap { width:100%; border-collapse:collapse; }
.wrap td { padding: 5mm; }
.b1 { border: 6px solid #6366f1; padding: 4px; background: #fff; }
.b2 { border: 2px solid #c8a400; padding: 3px; background: #fff; }
.b3 { border: 1px solid #6366f1; padding: 6mm 7mm; background: #fff; text-align: center; position: relative; }
.title { font-size: 38px; font-weight: bold; color: #6366f1; margin: 10px 0 4px; letter-spacing: 1.5px; text-transform: uppercase; }
.student-name { font-size: 30px; font-weight: bold; color: #111827; border-bottom: 2px solid #c8a400; display: inline-block; padding: 4px 40px 6px; margin: 10px 0 14px; }
.gold-line { width: 120px; height: 2px; background: #c8a400; margin: 12px auto; }
</style>
</head>
<body>
<table class="wrap"><tr><td>
<div class="b1"><div class="b2"><div class="b3">
    @if($logoPath && file_exists($logoPath))
    <img src="{{ $logoPath }}" alt="" style="width:55px;height:55px;object-fit:contain;margin-bottom:6px">
    @endif
    <p style="font-size:14px;font-weight:bold;color:#6366f1;text-transform:uppercase;letter-spacing:1.5px">{{ $school?->name ?? 'School' }}</p>
    <div class="gold-line"></div>
    <p style="font-size:10px;color:#6b7280;text-transform:uppercase;letter-spacing:2.5px">Certificate of Achievement</p>
    <p class="title">Avid Reader</p>
    <p style="font-size:12px;color:#6b7280">This certifies that</p>
    <p class="student-name">{{ $student->full_name }}</p>
    <p style="font-size:13px;color:#374151;line-height:1.7;max-width:75%;margin:10px auto">
        has demonstrated outstanding commitment to reading by borrowing
        <strong>{{ $count }}</strong> book{{ $count > 1 ? 's' : '' }} from the school library
        during {{ $term?->name ?? 'this term' }}.
    </p>
    <p style="font-size:12px;color:#6b7280;margin-top:14px">Awarded on {{ now()->format('jS F, Y') }}</p>
</div></div></div>
</td></tr></table>
</body>
</html>
