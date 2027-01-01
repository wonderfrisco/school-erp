@php
    $cfg = [
        'meeting' => $meeting->id, 'stats' => $stats, 'live' => true, 'pollMs' => 20000, 'per' => 12, 'requireQuery' => true, 'sentinel' => false,
        'urls' => [
            'data' => route('admin.pta.meetings.attendance.data', $meeting),
            'stats' => route('admin.pta.meetings.attendance.stats', $meeting),
            'row' => route('admin.pta.meetings.attendance.check-in', [$meeting, '__ID__']),
            'code' => route('admin.pta.meetings.attendance.code', $meeting),
            'sync' => route('admin.pta.meetings.attendance.sync', $meeting),
            'bulk' => route('admin.pta.meetings.attendance.bulk', $meeting),
            'bulkUndo' => route('admin.pta.meetings.attendance.bulk-undo', $meeting),
            'outsiders' => route('admin.pta.meetings.attendance.outsiders', $meeting),
            'walkIn' => route('admin.pta.meetings.attendance.walk-in', $meeting),
        ],
    ];
    // when arrivals count as late, and what that costs (PTA → Settings → Meeting fines)
    $fineCfg  = current_school()->ptaFines();
    $lateFine = in_array($meeting->type, $fineCfg['types'], true) && $fineCfg['late'] > 0 ? school_currency().' '.rtrim(rtrim(number_format($fineCfg['late'], 2, '.', ''), '0'), '.') : null;
    $lateAt   = $meeting->lateAt();
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="theme-color" content="#064e3b">
<title>Check-in · {{ $meeting->title }}</title>
<link rel="icon" type="image/png" sizes="32x32" href="/favicon-32x32.png">
<style>
*{box-sizing:border-box}
body{margin:0;font-family:Inter,system-ui,-apple-system,"Segoe UI",sans-serif;background:#f1f5f9;color:#0f172a;-webkit-tap-highlight-color:transparent}
[x-cloak]{display:none!important}
.top{position:sticky;top:0;z-index:20;background:#064e3b;color:#fff;padding:12px 16px calc(12px);box-shadow:0 6px 20px -10px rgba(0,0,0,.5)}
.top-row{display:flex;align-items:center;gap:12px;max-width:900px;margin:0 auto}
.top h1{font-size:15px;margin:0;font-weight:700;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;flex:1}
.top a{color:#a7f3d0;font-size:13px;text-decoration:none;font-weight:600}
.count{display:flex;gap:16px;align-items:flex-end;max-width:900px;margin:10px auto 0}
.count .n{font-size:34px;font-weight:800;line-height:1;font-variant-numeric:tabular-nums}
.count small{display:block;font-size:11.5px;color:#a7f3d0;margin-top:3px}
.meter{flex:1;height:10px;border-radius:99px;background:rgba(255,255,255,.18);overflow:hidden;margin-bottom:6px}
.meter span{display:block;height:100%;background:#34d399;border-radius:99px;transition:width .4s}
.net{font-size:11px;font-weight:700;padding:3px 8px;border-radius:99px;background:rgba(255,255,255,.15)}
.net.off{background:#f59e0b;color:#111}
main{max-width:900px;margin:0 auto;padding:16px}
.search{display:flex;gap:8px}
.search input{flex:1;height:58px;border-radius:16px;border:2px solid #cbd5e1;padding:0 18px;font-size:19px;background:#fff;outline:none}
.search input:focus{border-color:#059669;box-shadow:0 0 0 4px rgba(5,150,105,.15)}
.search button{height:58px;padding:0 16px;border-radius:16px;border:0;background:#0f172a;color:#fff;font-weight:700;font-size:14px;cursor:pointer;display:flex;align-items:center;gap:7px}
.tip{font-size:13px;color:#64748b;margin:10px 2px 0;line-height:1.5}
.list{display:flex;flex-direction:column;gap:10px;margin-top:14px}
.row{display:flex;align-items:center;gap:12px;background:#fff;border-radius:16px;padding:14px;border:1px solid #e2e8f0}
.row.in{background:#ecfdf5;border-color:#6ee7b7}
.row .who{flex:1;min-width:0}
.row .nm{font-size:17px;font-weight:700}
.row .kd{font-size:14px;color:#334155;margin-top:3px}
.row .ph{font-size:12.5px;color:#94a3b8;margin-top:2px}
.tag{display:inline-block;font-size:11px;font-weight:700;padding:2px 8px;border-radius:99px;background:#e2e8f0;color:#475569;margin:6px 4px 0 0}
.tag.g{background:#d1fae5;color:#047857}.tag.a{background:#fef3c7;color:#b45309}.tag.r{background:#fee2e2;color:#b91c1c}
.go{min-width:118px;height:56px;border-radius:14px;border:0;background:#059669;color:#fff;font-size:16px;font-weight:800;cursor:pointer}
.go.undo{background:#fff;color:#64748b;border:1.5px solid #cbd5e1;font-size:13px;min-width:90px}
.go:disabled{opacity:.6}
.flash{position:fixed;inset:0;z-index:50;display:flex;align-items:center;justify-content:center;background:rgba(4,120,87,.94);color:#fff;text-align:center;padding:24px}
.flash.warn{background:rgba(180,83,9,.95)}
.flash .big{font-size:76px;line-height:1}
.flash h2{font-size:28px;margin:10px 0 6px}
.flash p{font-size:17px;opacity:.9;margin:0}
.flash .late{display:inline-block;margin-top:12px;padding:6px 14px;border-radius:99px;background:#fff;color:#b45309;font-weight:800;font-size:16px}
.lateclock{display:inline-block;margin-top:6px;font-size:12.5px;font-weight:700;padding:3px 10px;border-radius:99px;background:rgba(255,255,255,.16)}
.lateclock.now{background:#fbbf24;color:#451a03}
.scan{position:fixed;inset:0;z-index:40;background:#000;display:flex;flex-direction:column}
.scan video{flex:1;width:100%;object-fit:cover}
.scan .bar{padding:14px;display:flex;gap:10px;justify-content:space-between;align-items:center;color:#fff;background:#111}
.scan .frame{position:absolute;left:50%;top:45%;width:62vmin;height:62vmin;transform:translate(-50%,-50%);border:3px solid #34d399;border-radius:22px;box-shadow:0 0 0 999px rgba(0,0,0,.35)}
.recent{margin-top:22px}
.recent h3{font-size:12px;text-transform:uppercase;letter-spacing:.05em;color:#64748b;margin:0 0 8px}
.recent div{font-size:13.5px;padding:7px 0;border-bottom:1px solid #e2e8f0;display:flex;justify-content:space-between}
.toast{position:fixed;left:50%;bottom:20px;transform:translateX(-50%);z-index:45;padding:11px 16px;border-radius:12px;color:#fff;font-weight:600;font-size:14px;max-width:92vw}
.toast.ok{background:#047857}.toast.warn{background:#b45309}.toast.err{background:#dc2626}
</style>
@include('partials.alpine')
</head>
<body>
<script>window.ptaCheckinCfg = @json($cfg);</script>
@include('admin.pta._attendance-js')
<div x-data="Object.assign(ptaAttendance(window.ptaCheckinCfg), {
        recent: [], flash: null, scanning: false, stream: null,
        lateAt: new Date(@js($lateAt->toIso8601String())), nowTs: Date.now(),
        lateText() {
            const m = Math.ceil((this.lateAt - this.nowTs) / 60000);
            if (m <= 0) return 'LATE now: arrivals after ' + @js($lateAt->format('H:i')) + ' are late' + @js($lateFine ? ' · fine '.$lateFine : '');
            return 'Late from ' + @js($lateAt->format('H:i')) + ' · in ' + (m >= 60 ? Math.floor(m / 60) + ' h ' + (m % 60) + ' min' : m + ' min');
        },
        async tap(r) {
            if (r.attended) { if (confirm('Undo check-in for ' + r.name + '?')) await this.toggle(r); return; }
            await this.toggle(r);
            if (r.attended) this.done(r, 'ok');
        },
        done(r, kind) {
            this.recent.unshift({ name: r.name, time: r.time || new Date().toTimeString().slice(0, 5) }); this.recent = this.recent.slice(0, 8);
            this.flash = { r, kind }; setTimeout(() => this.flash = null, 1600);
            this.q = ''; this.$refs.q.focus();
        },
        async enter() {
            const v = this.q.trim();
            if (/^[A-Za-z0-9]{8}$/.test(v) && !/^\d+$/.test(v)) { const r = await this.byCode(v); if (r) this.done(r, 'ok'); return; }
            if (this.rows.length === 1 && !this.rows[0].attended) this.tap(this.rows[0]);
        },
        async scan() {
            if (!navigator.mediaDevices?.getUserMedia) { this.say('This browser can’t use the camera. Type the parent’s 8-letter code instead.', 'err'); return; }
            try {
                this.stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } });
            } catch (e) { this.say('Camera not available. Allow camera access, or type the code instead.', 'err'); return; }
            this.scanning = true; await this.$nextTick(); this.$refs.video.srcObject = this.stream; await this.$refs.video.play().catch(() => {});
            let read;
            try { read = await ptaQrReader(); } catch (e) { this.stopScan(); this.say(e.message, 'err'); return; }
            let last = 0;
            const loop = async (t) => {
                if (!this.scanning) return;
                if (t - last > 150) {     // a few reads a second is plenty and saves the battery
                    last = t;
                    try { const text = await read(this.$refs.video); if (text) { this.stopScan(); const r = await this.byCode(text); if (r) this.done(r, r.attended ? 'ok' : 'warn'); return; } } catch (e) {}
                }
                requestAnimationFrame(loop);
            };
            requestAnimationFrame(loop);
        },
        stopScan() { this.scanning = false; this.stream?.getTracks().forEach(t => t.stop()); },
     })" x-init="$nextTick(() => $refs.q.focus()); setInterval(() => nowTs = Date.now(), 15000)">

    <header class="top">
        <div class="top-row">
            <a href="{{ route('admin.pta.meetings.show', $meeting) }}">← Exit</a>
            <h1>{{ $meeting->title }} · {{ $meeting->meeting_date->format('D j M') }}</h1>
            <span class="net" :class="!online && 'off'" x-text="online ? (queue.length ? queue.length + ' to sync' : 'Online') : 'Offline · saving on device'"></span>
        </div>
        <div class="count">
            <div><div class="n" x-text="stats.present.toLocaleString()"></div><small>present</small></div>
            <div style="flex:1">
                <div class="meter"><span :style="'width:' + pct(stats.present, stats.quorum_needed) + '%'"></span></div>
                <small x-text="stats.quorum_met ? 'Quorum reached ✓ (' + stats.quorum_needed + ')' : 'Quorum: ' + stats.present + ' of ' + stats.quorum_needed + ' needed'"></small>
                <span class="lateclock" :class="lateAt <= nowTs && 'now'" x-text="lateText()"></span>
            </div>
        </div>
    </header>

    <main>
        <div class="search">
            <input x-ref="q" type="search" x-model="q" @keydown.enter.prevent="enter()" inputmode="search" autocomplete="off"
                   placeholder="Name, child, last 4 digits of phone, or code" aria-label="Find a parent">
            <button type="button" @click="scan()" aria-label="Scan a QR code">
                <svg width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 7V5a2 2 0 012-2h2M17 3h2a2 2 0 012 2v2M21 17v2a2 2 0 01-2 2h-2M7 21H5a2 2 0 01-2-2v-2M7 12h10"/></svg>Scan
            </button>
        </div>
        <p class="tip" x-show="q.trim().length < 2">Ask for the parent’s phone number or child’s name.{{ current_school()?->ptaOption('show_pass') ? ' Parents with the SMS invitation can show their QR pass or read out their 8-letter code.' : '' }} Press Enter to check in a single match.</p>

        <div class="list">
            <template x-for="r in rows" :key="r.id">
                <div class="row" :class="r.attended && 'in'">
                    <div class="who">
                        <div class="nm" x-text="r.name"></div>
                        <div class="kd" x-show="r.children.length" x-text="kids(r)"></div>
                        <div class="ph" x-text="[r.phone, houses(r)].filter(Boolean).join(' · ')"></div>
                        <span class="tag" :class="{ g: r.rsvp === 'yes', a: r.rsvp === 'maybe', r: r.rsvp === 'no' }" x-text="rsvpLabel(r.rsvp)"></span>
                        <span class="tag g" x-show="r.attended" x-text="'In at ' + r.time"></span>
                        <span class="tag r" x-show="r.attended && r.late">Late</span>
                        <span class="tag" x-show="r.by" x-text="'Came: ' + r.by"></span>
                        <span class="tag a" x-show="r.excused" x-text="'Excused: ' + r.excused"></span>
                        <span class="tag" x-show="r.role" x-text="r.role"></span>
                        <span class="tag a" x-show="r.walk_in">Walk-in</span>
                    </div>
                    <button type="button" class="go" :class="r.attended && 'undo'" @click="tap(r)" :disabled="!!busy[r.id]" x-text="r.attended ? 'Undo' : 'Check in'"></button>
                </div>
            </template>
            <p class="tip" x-show="q.trim().length >= 2 && !loading && !rows.length && !outsiders.length" x-cloak>Nobody found. Try the child’s name or the last 4 digits of another phone number. A parent who isn’t a PTA member can be added from PTA → Members.</p>
            <template x-if="!rows.length && outsiders.length">
                <div>
                    <p class="tip" style="margin-bottom:8px"><b>Not on this meeting’s list.</b> These PTA members weren’t invited. Add one as a walk-in to check them in:</p>
                    <template x-for="m in outsiders" :key="'o' + m.id">
                        <div class="row">
                            <div class="who">
                                <div class="nm" x-text="m.name"></div>
                                <div class="kd" x-show="m.children.length" x-text="kids(m)"></div>
                                <div class="ph" x-text="m.phone || ''"></div>
                                <span class="tag a">Not invited</span>
                            </div>
                            <button type="button" class="go" @click="walkIn(m)" :disabled="!!busy['w' + m.id]">Add &amp; check in</button>
                        </div>
                    </template>
                </div>
            </template>
        </div>

        <div class="recent" x-show="recent.length" x-cloak>
            <h3>Just checked in on this device</h3>
            <template x-for="(r, i) in recent" :key="i"><div><span x-text="r.name"></span><span x-text="r.time" style="color:#94a3b8"></span></div></template>
        </div>
    </main>

    <div class="flash" :class="flash?.kind" x-show="flash" x-cloak x-transition.opacity @click="flash = null">
        <div>
            <div class="big">✓</div>
            <h2 x-text="flash?.r.name"></h2>
            <p x-text="flash ? kids(flash.r) : ''"></p>
            <span class="late" x-show="flash?.r.late" x-text="'LATE' + @js($lateFine ? ' · fine '.$lateFine : '')"></span>
        </div>
    </div>

    <div class="scan" x-show="scanning" x-cloak>
        <video x-ref="video" playsinline muted></video>
        <div class="frame"></div>
        <div class="bar"><span>Point at the parent’s QR pass</span><button type="button" class="go undo" @click="stopScan()">Close</button></div>
    </div>

    <div class="toast" :class="toast?.kind" x-show="toast" x-cloak x-text="toast?.text"></div>
</div>
</body>
</html>
