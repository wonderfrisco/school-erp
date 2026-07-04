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

.b1 { border: 6px solid #1e3a8a; padding: 4px; background: #fff; }
.b2 { border: 2px solid #c8a400; padding: 3px; background: #fff; }
.b3 { border: 1px solid #1e3a8a; padding: 6mm 7mm; background: #fff; position: relative; }

.bg-dots {
    position: fixed;
    top: 0; left: 0; width: 100%; height: 100%;
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='18' height='18'%3E%3Ccircle cx='9' cy='9' r='0.9' fill='%231e3a8a' opacity='0.45'/%3E%3C/svg%3E");
    background-repeat: repeat;
    opacity: 0.055;
    z-index: 0;
}

.watermark {
    position: fixed;
    top: 50%; left: 50%;
    transform: translate(-50%, -50%);
    z-index: 0;
    opacity: 0.06;
    width: 180px; height: 180px;
}
.watermark img { width: 180px; height: 180px; object-fit: contain; display: block; }

.corner-tl, .corner-tr, .corner-bl, .corner-br {
    position: absolute; width: 50px; height: 50px; z-index: 1;
}
.corner-tl { top: 8px; left: 8px; border-top: 3px solid #c8a400; border-left: 3px solid #c8a400; }
.corner-tr { top: 8px; right: 8px; border-top: 3px solid #c8a400; border-right: 3px solid #c8a400; }
.corner-bl { bottom: 8px; left: 8px; border-bottom: 3px solid #c8a400; border-left: 3px solid #c8a400; }
.corner-br { bottom: 8px; right: 8px; border-bottom: 3px solid #c8a400; border-right: 3px solid #c8a400; }

.content { position: relative; z-index: 2; text-align: center; }

.label { font-size: 10px; color: #6b7280; text-transform: uppercase; letter-spacing: 2.5px; font-family: 'DejaVu Sans', sans-serif; }

.title {
    font-size: 38px; font-weight: bold; color: #1e3a8a;
    margin: 10px 0 4px; letter-spacing: 1.5px;
    text-transform: uppercase;
}

.subtitle { font-size: 14px; color: #6b7280; margin-bottom: 18px; font-style: italic; }

.student-name {
    font-size: 30px; font-weight: bold; color: #111827;
    border-bottom: 2px solid #c8a400; display: inline-block;
    padding: 4px 40px 6px; margin: 6px 0 14px;
}

.course-title {
    font-size: 18px; color: #1e3a8a; font-weight: bold;
    margin: 8px 0 4px;
}

.course-detail { font-size: 12px; color: #6b7280; margin: 2px 0; }

.body-text { font-size: 13px; color: #374151; line-height: 1.7; margin: 10px auto; max-width: 75%; }

.date-line { font-size: 12px; color: #6b7280; margin-top: 14px; }

.sig-table { width: 70%; margin: 22px auto 0; border-collapse: collapse; }
.sig-table td { text-align: center; padding: 0 20px; vertical-align: bottom; }
.sig-line { border-top: 1px solid #9ca3af; padding-top: 4px; font-size: 11px; color: #374151; }
.sig-role { font-size: 9px; color: #9ca3af; margin-top: 2px; }

.gold-line { width: 120px; height: 2px; background: #c8a400; margin: 12px auto; }

.seal {
    display: inline-block; width: 60px; height: 60px; border: 2px solid #c8a400;
    border-radius: 50%; text-align: center; line-height: 56px;
    font-size: 8px; color: #c8a400; font-weight: bold; text-transform: uppercase;
    letter-spacing: 1px; font-family: 'DejaVu Sans', sans-serif;
}

.cert-id { font-size: 8px; color: #d1d5db; position: absolute; bottom: 4px; right: 10px; }
</style>
</head>
<body>
<div class="bg-dots"></div>

@if($logoPath && file_exists($logoPath))
<div class="watermark"><img src="{{ $logoPath }}" alt=""></div>
@endif

<table class="wrap">
<tr><td>
<div class="b1"><div class="b2"><div class="b3">

<div class="corner-tl"></div>
<div class="corner-tr"></div>
<div class="corner-bl"></div>
<div class="corner-br"></div>

<div class="content">

    {{-- School Logo + Name --}}
    @if($logoPath && file_exists($logoPath))
    <img src="{{ $logoPath }}" alt="" style="width:55px;height:55px;object-fit:contain;margin-bottom:6px">
    @endif
    <p style="font-size:14px;font-weight:bold;color:#1e3a8a;text-transform:uppercase;letter-spacing:1.5px">{{ $school?->name ?? 'School' }}</p>

    <div class="gold-line"></div>

    <p class="label">Certificate of Completion</p>
    <p class="title">Certificate</p>
    <p class="subtitle">of Course Completion</p>

    <p style="font-size:12px;color:#6b7280">This is to certify that</p>

    <p class="student-name">{{ $student->full_name }}</p>

    <p style="font-size:12px;color:#6b7280">has successfully completed the course</p>

    <p class="course-title">{{ $course->title }}</p>
    @if($course->subject)
    <p class="course-detail">Subject: {{ $course->subject->name }}</p>
    @endif
    <p class="course-detail">Completion: 100% of all lessons</p>

    <p class="body-text">
        Having demonstrated commitment and successfully completed all required lessons and course materials,
        this certificate is awarded in recognition of the achievement.
    </p>

    <p class="date-line">
        Awarded on {{ $completedAt->format('jS F, Y') }}
    </p>

    <table class="sig-table">
        <tr>
            <td style="width:50%">
                <br><br>
                <div class="sig-line">{{ $teacher?->name ?? 'Course Instructor' }}</div>
                <div class="sig-role">Course Instructor</div>
            </td>
            <td style="width:50%">
                <div class="seal">Official<br>Seal</div>
                <br>
                <div class="sig-line">{{ $school?->name ?? 'School' }}</div>
                <div class="sig-role">Administration</div>
            </td>
        </tr>
    </table>

    <p class="cert-id">CERT-{{ strtoupper(substr(md5($enrollment->id . $student->id . $course->id), 0, 10)) }}</p>
</div>

</div></div></div>
</td></tr>
</table>
</body>
</html>
