<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Live · {{ $meeting->title }}</title>
<style>
*{box-sizing:border-box}
html,body{margin:0;height:100%;background:#03140f;color:#ecfdf5;font-family:Inter,system-ui,-apple-system,"Segoe UI",sans-serif;overflow:hidden}
[x-cloak]{display:none!important}
.wrap{height:100%;display:grid;grid-template-rows:auto 1fr auto;padding:3vh 4vw;gap:3vh}
.head{display:flex;justify-content:space-between;align-items:flex-end;gap:2vw}
.head h1{margin:0;font-size:3.4vh;font-weight:700}
.head p{margin:.6vh 0 0;font-size:2vh;color:#6ee7b7}
.live{display:inline-flex;align-items:center;gap:.8vh;font-size:1.8vh;font-weight:800;letter-spacing:.08em;color:#34d399}
.live i{width:1.3vh;height:1.3vh;border-radius:50%;background:#34d399;animation:p 1.6s infinite}
@keyframes p{0%{box-shadow:0 0 0 0 rgba(52,211,153,.6)}70%{box-shadow:0 0 0 1.4vh rgba(52,211,153,0)}100%{box-shadow:0 0 0 0 rgba(52,211,153,0)}}
.main{display:grid;grid-template-columns:1.2fr 1fr;gap:4vw;align-items:center}
.big{font-size:26vh;font-weight:800;line-height:.9;letter-spacing:-.03em;font-variant-numeric:tabular-nums}
.sub{font-size:3vh;color:#a7f3d0;margin-top:1vh}
.q{margin-top:4vh}
.q .tr{height:3.2vh;border-radius:99px;background:rgba(255,255,255,.12);overflow:hidden}
.q .tr span{display:block;height:100%;background:linear-gradient(90deg,#10b981,#34d399);border-radius:99px;transition:width .8s}
.q .lbl{display:flex;justify-content:space-between;font-size:2.4vh;margin-top:1.2vh;color:#d1fae5}
.ok{color:#34d399;font-weight:800}
.bars h2{font-size:2.2vh;text-transform:uppercase;letter-spacing:.08em;color:#6ee7b7;margin:0 0 1.6vh}
.bar{display:grid;grid-template-columns:9vw 1fr 7vw;gap:1.2vw;align-items:center;font-size:2.4vh;margin-bottom:1.4vh}
.bar .tr{height:2.4vh;border-radius:99px;background:rgba(255,255,255,.1);overflow:hidden}
.bar .tr span{display:block;height:100%;background:#34d399;border-radius:99px;transition:width .8s}
.bar b{text-align:right;font-variant-numeric:tabular-nums}
.foot{display:flex;justify-content:space-between;font-size:1.8vh;color:#6ee7b7}
</style>
<script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
</head>
<body>
<div class="wrap" x-data="{ s: @js($stats), pct(a, b) { return b ? Math.min(100, Math.round(a / b * 100)) : 0 },
        async tick() { try { const r = await fetch(@js(route('admin.pta.meetings.attendance.stats', $meeting)), { headers: { Accept: 'application/json' }, credentials: 'same-origin' }); if (r.ok) this.s = await r.json(); } catch (e) {} } }"
     x-init="setInterval(() => tick(), 10000)">
    <div class="head">
        <div>
            <h1>{{ $meeting->title }}</h1>
            <p>{{ $meeting->meeting_date->format('l j F Y') }} · {{ $meeting->timeRange() }}{{ $meeting->venue ? ' · '.$meeting->venue : '' }}</p>
        </div>
        <span class="live"><i></i>LIVE</span>
    </div>

    <div class="main">
        <div>
            <div class="big" x-text="s.present.toLocaleString()">{{ number_format($stats['present']) }}</div>
            <div class="sub">parents present of <span x-text="s.total.toLocaleString()"></span> invited</div>
            <div class="q">
                <div class="tr"><span :style="'width:' + pct(s.present, s.quorum_needed) + '%'"></span></div>
                <div class="lbl">
                    <span>Quorum: <span x-text="s.quorum_needed.toLocaleString()"></span> (<span x-text="s.quorum_pct"></span>%)</span>
                    <span x-show="s.quorum_met" class="ok">REACHED ✓</span>
                    <span x-show="!s.quorum_met" x-text="(s.quorum_needed - s.present).toLocaleString() + ' more needed'"></span>
                </div>
            </div>
        </div>
        <div class="bars">
            <h2>By form</h2>
            <template x-for="r in (s.by_level || [])" :key="r.label">
                <div class="bar"><span x-text="r.label"></span><span class="tr"><span :style="'width:' + r.pct + '%'"></span></span><b x-text="r.present.toLocaleString()"></b></div>
            </template>
            <template x-if="(s.by_house || []).length">
                <div style="margin-top:3vh">
                    <h2>By house</h2>
                    <template x-for="r in s.by_house.slice(0, 6)" :key="r.label">
                        <div class="bar"><span x-text="r.label" style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis"></span><span class="tr"><span :style="'width:' + r.pct + '%'"></span></span><b x-text="r.pct + '%'"></b></div>
                    </template>
                </div>
            </template>
        </div>
    </div>

    <div class="foot"><span>{{ current_school()?->name }} PTA</span><span>Updated <span x-text="s.updated"></span></span></div>
</div>
</body>
</html>
