{{-- Standalone page for parents arriving from an SMS link or the venue poster. --}}
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<meta name="robots" content="noindex,nofollow">
<meta name="theme-color" content="#047857">
<title>@yield('title') · {{ $school?->name }} PTA</title>
<link rel="icon" type="image/png" sizes="32x32" href="/favicon-32x32.png">
<style>
*{box-sizing:border-box}
body{margin:0;font-family:Inter,system-ui,-apple-system,"Segoe UI",sans-serif;background:#f1f5f9;color:#0f172a;line-height:1.5}
.top{background:linear-gradient(135deg,#065f46,#047857);color:#fff;padding:22px 18px 46px}
.top .s{font-size:13px;opacity:.85;font-weight:600}
.top h1{font-size:22px;margin:6px 0 4px;line-height:1.25}
.top p{margin:0;font-size:14px;opacity:.92}
main{max-width:560px;margin:-30px auto 30px;padding:0 14px;display:flex;flex-direction:column;gap:14px}
.card{background:#fff;border-radius:18px;padding:18px;box-shadow:0 1px 3px rgba(15,23,42,.08),0 10px 30px -18px rgba(15,23,42,.25)}
.card h2{font-size:15px;margin:0 0 10px}
.muted{color:#64748b;font-size:13px}
.btns{display:grid;grid-template-columns:repeat(3,1fr);gap:8px}
.btn{display:flex;align-items:center;justify-content:center;gap:6px;height:50px;border-radius:13px;border:1.5px solid #cbd5e1;background:#fff;font-size:15px;font-weight:700;color:#0f172a;cursor:pointer;width:100%;text-decoration:none}
.btn.on{border-color:#047857;background:#ecfdf5;color:#047857}
.btn.primary{background:#047857;border-color:#047857;color:#fff}
.btn.no.on{border-color:#dc2626;background:#fef2f2;color:#b91c1c}
.btn.maybe.on{border-color:#d97706;background:#fffbeb;color:#b45309}
.alert{padding:12px 14px;border-radius:12px;font-size:14px;font-weight:600}
.alert.ok{background:#ecfdf5;color:#065f46}.alert.err{background:#fef2f2;color:#b91c1c}
.pass{text-align:center}
.pass svg{width:220px;height:220px}
.code{font-size:26px;font-weight:800;letter-spacing:.18em;font-family:ui-monospace,Menlo,Consolas,monospace;margin-top:6px}
.kids{margin:6px 0 0;padding:0;list-style:none;font-size:14px}
.kids li{padding:3px 0}
ol{margin:0;padding-left:20px;font-size:14px}
.minutes{white-space:pre-wrap;font-size:13.5px;color:#334155;max-height:420px;overflow:auto}
.res{border-top:1px solid #e2e8f0;padding:9px 0;font-size:14px}
.pill{display:inline-block;font-size:11px;font-weight:800;padding:2px 8px;border-radius:99px;margin-left:6px}
.pill.g{background:#d1fae5;color:#047857}.pill.r{background:#fee2e2;color:#b91c1c}.pill.n{background:#e2e8f0;color:#475569}
input.in{width:100%;height:52px;border-radius:13px;border:1.5px solid #cbd5e1;padding:0 14px;font-size:18px;outline:none}
input.in:focus{border-color:#047857;box-shadow:0 0 0 4px rgba(4,120,87,.12)}
details summary{cursor:pointer;font-weight:700;font-size:14px}
.foot{text-align:center;font-size:12px;color:#94a3b8}
.owe{display:flex;justify-content:space-between;align-items:center;padding:10px 0;border-top:1px solid #e2e8f0;font-size:14px}
.owe:first-of-type{border-top:0}
.big{font-size:30px;font-weight:800;color:#b45309;font-variant-numeric:tabular-nums}
</style>
</head>
<body>
<header class="top">
    <div class="s">{{ $school?->name }} · PTA</div>
    @hasSection('header')
    @yield('header')
    @else
    <h1>{{ $meeting->title }}</h1>
    <p>{{ $meeting->meeting_date->format('l j F Y') }} · {{ $meeting->timeRange() }}{{ $meeting->venue ? ' · '.$meeting->venue : '' }}</p>
    @endif
</header>
<main>
    @if(session('success'))<div class="alert ok">{{ session('success') }}</div>@endif
    @if(session('error'))<div class="alert err">{{ session('error') }}</div>@endif
    @if($errors->any())<div class="alert err">{{ $errors->first() }}</div>@endif
    @yield('body')
    <div class="foot">@hasSection('foot')@yield('foot')@else This page is just for you. Please don’t share its link.@endif</div>
</main>
</body>
</html>
