@extends('layouts.app')
@section('page_title', 'Alumni')

@push('styles')
<style>
/* ═══ Alumni hub — scoped styles (prefix ax-) ═══════════════════════════ */
.ax{
    --ax-surface:#fff; --ax-surface-2:#f8fafc; --ax-surface-3:#f1f5f9;
    --ax-border:#e5e7eb; --ax-border-soft:#eef0f4;
    --ax-text:#0f172a; --ax-sub:#334155; --ax-muted:#64748b; --ax-faint:#94a3b8;
    --ax-accent:var(--primary,#059669);
    --ax-accent-soft:color-mix(in srgb,var(--ax-accent) 10%,transparent);
    --ax-shadow:0 1px 2px rgba(15,23,42,.04),0 1px 3px rgba(15,23,42,.06);
    --ax-red:#dc2626; --ax-red-soft:#fef2f2; --ax-amber:#b45309; --ax-amber-soft:#fffbeb;
    --ax-blue:#1d4ed8; --ax-blue-soft:#eff6ff; --ax-green:#047857; --ax-green-soft:#ecfdf5;
    /* reach scale: one hue, dark = best reached */
    --ax-s1:#047857; --ax-s2:#6ee7b7; --ax-s3:#e2e8f0;
    color:var(--ax-text); font-size:14px;
}
.dark .ax{
    --ax-surface:#1e293b; --ax-surface-2:#172033; --ax-surface-3:#253248;
    --ax-border:rgba(255,255,255,.09); --ax-border-soft:rgba(255,255,255,.06);
    --ax-text:rgba(255,255,255,.92); --ax-sub:rgba(255,255,255,.74); --ax-muted:rgba(255,255,255,.55); --ax-faint:rgba(255,255,255,.36);
    --ax-shadow:0 1px 2px rgba(0,0,0,.3);
    --ax-red:#f87171; --ax-red-soft:rgba(248,113,113,.12); --ax-amber:#fbbf24; --ax-amber-soft:rgba(251,191,36,.12);
    --ax-blue:#93c5fd; --ax-blue-soft:rgba(147,197,253,.12); --ax-green:#34d399; --ax-green-soft:rgba(52,211,153,.12);
    --ax-s1:#34d399; --ax-s2:#0f766e; --ax-s3:rgba(255,255,255,.12);
}
.ax *{box-sizing:border-box}
:where(.ax) a{color:inherit;text-decoration:none}
.ax-card{background:var(--ax-surface);border:1px solid var(--ax-border);border-radius:16px;box-shadow:var(--ax-shadow)}
.ax-card-h{display:flex;align-items:flex-start;justify-content:space-between;gap:12px;padding:16px 18px 0}
.ax-card-t{font-size:14.5px;font-weight:700;letter-spacing:-.01em}
.ax-card-s{font-size:12px;color:var(--ax-muted);margin-top:2px}
.ax-card-b{padding:14px 18px 18px}
.ax-link{font-size:12px;font-weight:600;color:var(--ax-accent);white-space:nowrap}
.ax-link:hover{text-decoration:underline}

/* Hero */
.ax-hero{position:relative;overflow:hidden;border-radius:20px;padding:24px 26px;margin-bottom:16px;color:#fff;
    background:radial-gradient(120% 140% at 100% 0%,color-mix(in srgb,var(--ax-accent) 55%,#0f172a) 0%,#0f172a 60%);}
.ax-hero::after{content:"";position:absolute;right:-60px;top:-60px;width:260px;height:260px;border-radius:50%;
    border:1px solid rgba(255,255,255,.08);box-shadow:0 0 0 40px rgba(255,255,255,.025),0 0 0 90px rgba(255,255,255,.02)}
.ax-hero-row{position:relative;z-index:1;display:flex;flex-wrap:wrap;gap:18px;align-items:flex-end;justify-content:space-between}
.ax-eyebrow{font-size:11px;font-weight:700;letter-spacing:.14em;text-transform:uppercase;color:color-mix(in srgb,var(--ax-accent) 45%,#fff)}
.ax-title{font-size:28px;font-weight:800;letter-spacing:-.025em;margin:4px 0 6px;line-height:1.1}
.ax-lede{font-size:13.5px;color:rgba(255,255,255,.72);display:flex;flex-wrap:wrap;gap:6px 14px}
.ax-lede b{color:#fff;font-weight:700}
.ax-hero-tools{display:flex;flex-wrap:wrap;gap:8px;align-items:center}
.ax-search{position:relative;width:280px;max-width:100%}
.ax-search input{width:100%;height:40px;border-radius:11px;border:1px solid rgba(255,255,255,.16);background:rgba(255,255,255,.08);
    color:#fff;padding:0 64px 0 38px;font-size:13px;outline:none;transition:all .15s}
.ax-search input::placeholder{color:rgba(255,255,255,.5)}
.ax-search input:focus{background:rgba(255,255,255,.14);border-color:rgba(255,255,255,.35)}
.ax-search svg{position:absolute;left:12px;top:50%;transform:translateY(-50%);width:16px;height:16px;color:rgba(255,255,255,.55)}
.ax-search kbd{position:absolute;right:10px;top:50%;transform:translateY(-50%);font-size:10.5px;font-weight:700;padding:2px 6px;border-radius:5px;
    border:1px solid rgba(255,255,255,.22);color:rgba(255,255,255,.6);font-family:ui-monospace,monospace}
.ax-btn{display:inline-flex;align-items:center;gap:7px;height:40px;padding:0 14px;border-radius:11px;font-size:13px;font-weight:600;
    border:1px solid rgba(255,255,255,.18);background:rgba(255,255,255,.06);color:#fff;transition:all .15s;white-space:nowrap}
.ax-btn:hover{background:rgba(255,255,255,.14);transform:translateY(-1px)}
.ax-btn svg{width:16px;height:16px}
.ax-btn-primary{background:#fff;color:#0f172a;border-color:#fff}
.ax-btn-primary:hover{background:#fff;color:#0f172a;filter:brightness(.96)}

/* KPI tiles */
.ax-kpis{display:grid;grid-template-columns:repeat(var(--ax-cols,5),minmax(0,1fr));gap:12px;margin-bottom:16px}
@media (max-width:1280px){.ax-kpis{grid-template-columns:repeat(3,minmax(0,1fr))}}
@media (max-width:640px){.ax-kpis{grid-template-columns:repeat(2,minmax(0,1fr))}}
.ax-kpi{padding:14px 16px;border-radius:14px;background:var(--ax-surface);border:1px solid var(--ax-border);box-shadow:var(--ax-shadow);transition:all .15s;display:block}
a.ax-kpi:hover{border-color:color-mix(in srgb,var(--ax-accent) 45%,var(--ax-border));transform:translateY(-1px)}
.ax-kpi-l{font-size:11.5px;font-weight:600;color:var(--ax-muted)}
.ax-kpi-v{font-size:26px;font-weight:800;letter-spacing:-.02em;margin-top:6px;line-height:1;font-variant-numeric:tabular-nums}
.ax-kpi-f{font-size:11.5px;color:var(--ax-faint);margin-top:7px;display:flex;align-items:center;gap:6px}
.ax-meter{height:5px;border-radius:99px;background:var(--ax-surface-3);overflow:hidden;margin-top:9px}
.ax-meter>span{display:block;height:100%;border-radius:99px;background:var(--ax-accent)}
.ax-delta{font-weight:700;font-size:11px;padding:1px 6px;border-radius:99px}
.ax-delta.up{color:var(--ax-green);background:var(--ax-green-soft)} .ax-delta.down{color:var(--ax-red);background:var(--ax-red-soft)}
.ax-delta.flat{color:var(--ax-muted);background:var(--ax-surface-3)}

/* Layout grids */
.ax-grid{display:grid;gap:16px;margin-bottom:16px}
.ax-g-main{grid-template-columns:minmax(0,1.55fr) minmax(0,1fr)}
.ax-g-half{grid-template-columns:repeat(2,minmax(0,1fr))}
@media (max-width:1100px){.ax-g-main,.ax-g-half{grid-template-columns:minmax(0,1fr)}}

/* Attention */
.ax-att{display:flex;align-items:center;gap:12px;padding:11px 12px;border-radius:12px;border:1px solid var(--ax-border-soft);transition:all .15s}
.ax-att+.ax-att{margin-top:8px}
.ax-att:hover{border-color:var(--ax-border);background:var(--ax-surface-2)}
.ax-att-n{min-width:42px;height:42px;padding:0 8px;border-radius:11px;display:flex;align-items:center;justify-content:center;font-weight:800;font-size:15px;font-variant-numeric:tabular-nums}
.ax-att.red .ax-att-n{background:var(--ax-red-soft);color:var(--ax-red)}
.ax-att.amber .ax-att-n{background:var(--ax-amber-soft);color:var(--ax-amber)}
.ax-att.blue .ax-att-n{background:var(--ax-blue-soft);color:var(--ax-blue)}
.ax-att-t{font-size:13.5px;font-weight:650;font-weight:600}
.ax-att-d{font-size:12px;color:var(--ax-muted);margin-top:1px}
.ax-att-c{margin-left:auto;font-size:12px;font-weight:700;color:var(--ax-accent);display:flex;align-items:center;gap:4px;white-space:nowrap}
.ax-clear{display:flex;align-items:center;gap:12px;padding:14px;border-radius:12px;background:var(--ax-green-soft);color:var(--ax-green);font-size:13px;font-weight:600}
.ax-clear svg{width:22px;height:22px;flex-shrink:0}

/* Insights */
.ax-ins{display:flex;gap:11px;padding:11px 0}
.ax-ins+.ax-ins{border-top:1px dashed var(--ax-border)}
.ax-ins-i{width:32px;height:32px;border-radius:9px;flex-shrink:0;display:flex;align-items:center;justify-content:center;background:var(--ax-accent-soft);color:var(--ax-accent)}
.ax-ins-i svg{width:16px;height:16px}
.ax-ins p{font-size:12.8px;line-height:1.5;color:var(--ax-sub)}
.ax-ins a{display:inline-block;margin-top:4px;font-size:12px;font-weight:700;color:var(--ax-accent)}
.ax-ins a:hover{text-decoration:underline}

/* Year-group chart */
.ax-legend{display:flex;flex-wrap:wrap;gap:6px 14px;font-size:11.5px;color:var(--ax-muted)}
.ax-legend i{display:inline-block;width:10px;height:10px;border-radius:3px;margin-right:5px;vertical-align:-1px}
.ax-chart{display:flex;align-items:flex-end;gap:8px;height:230px;padding-top:10px;border-bottom:1px solid var(--ax-border)}
.ax-col{flex:1;min-width:0;height:100%;display:flex;flex-direction:column;justify-content:flex-end;align-items:stretch;position:relative}
.ax-col-stack{display:flex;flex-direction:column-reverse;gap:2px;border-radius:4px 4px 0 0;overflow:hidden;transition:filter .15s}
.ax-col-stack span{display:block;min-height:0}
.ax-col:hover .ax-col-stack{filter:brightness(1.07)}
.ax-col-top{font-size:10.5px;font-weight:700;color:var(--ax-sub);text-align:center;margin-bottom:4px;font-variant-numeric:tabular-nums}
.ax-xlab{display:flex;gap:8px;margin-top:6px}
.ax-xlab span{flex:1;min-width:0;text-align:center;font-size:10.5px;color:var(--ax-faint);font-variant-numeric:tabular-nums}
.ax-tip{position:absolute;bottom:calc(100% - 20px);left:50%;transform:translate(-50%,-8px);z-index:20;pointer-events:none;opacity:0;transition:opacity .12s;
    background:#0f172a;color:#fff;border-radius:10px;padding:9px 11px;font-size:11.5px;line-height:1.55;white-space:nowrap;box-shadow:0 10px 30px -8px rgba(0,0,0,.4)}
.ax-col:hover .ax-tip{opacity:1}
.ax-tip b{font-size:12.5px}
.ax-tip i{display:inline-block;width:8px;height:8px;border-radius:2px;margin-right:6px}
.ax-tbl{width:100%;border-collapse:collapse;font-size:12.5px}
.ax-tbl th{text-align:left;font-size:11px;font-weight:700;color:var(--ax-muted);text-transform:uppercase;letter-spacing:.05em;padding:8px 8px;border-bottom:1px solid var(--ax-border)}
.ax-tbl td{padding:8px;border-bottom:1px solid var(--ax-border-soft);font-variant-numeric:tabular-nums}
.ax-tbl td.n,.ax-tbl th.n{text-align:right}
.ax-toggle{display:inline-flex;border:1px solid var(--ax-border);border-radius:9px;padding:2px;background:var(--ax-surface-2)}
.ax-toggle button{border:0;background:none;font-size:11.5px;font-weight:600;color:var(--ax-muted);padding:4px 10px;border-radius:7px;cursor:pointer;font-family:inherit}
.ax-toggle button.on{background:var(--ax-surface);color:var(--ax-text);box-shadow:var(--ax-shadow)}

/* Funnel */
.ax-fun{position:relative}
.ax-fun+.ax-fun{margin-top:12px}
.ax-fun-h{display:flex;justify-content:space-between;align-items:baseline;gap:8px;font-size:12.5px}
.ax-fun-h b{font-weight:700;font-variant-numeric:tabular-nums}
.ax-fun-bar{height:10px;border-radius:99px;background:var(--ax-surface-3);margin-top:6px;overflow:hidden}
.ax-fun-bar span{display:block;height:100%;border-radius:99px;background:var(--ax-accent);opacity:var(--o,1)}
.ax-fun-f{display:flex;justify-content:space-between;font-size:11px;color:var(--ax-faint);margin-top:4px}
.ax-drop{color:var(--ax-amber);font-weight:600}

/* Money */
.ax-money{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px}
@media (max-width:900px){.ax-money{grid-template-columns:minmax(0,1fr)}}
.ax-mbox{border:1px solid var(--ax-border-soft);border-radius:12px;padding:12px 14px;background:var(--ax-surface-2)}
.ax-mbox-l{font-size:11.5px;color:var(--ax-muted);font-weight:600}
.ax-mbox-v{font-size:20px;font-weight:800;margin-top:4px;font-variant-numeric:tabular-nums;letter-spacing:-.01em}
.ax-prog{margin-top:12px}
.ax-prog+.ax-prog{margin-top:12px}
.ax-prog-h{display:flex;justify-content:space-between;gap:10px;font-size:12.5px}
.ax-prog-h span:first-child{font-weight:600;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.ax-prog-h span:last-child{color:var(--ax-muted);white-space:nowrap;font-variant-numeric:tabular-nums}
.ax-prog-bar{height:8px;border-radius:99px;background:var(--ax-surface-3);margin-top:6px;overflow:hidden}
.ax-prog-bar span{display:block;height:100%;border-radius:99px;background:var(--ax-accent)}
.ax-prog-f{font-size:11px;color:var(--ax-faint);margin-top:4px}

/* Activity */
.ax-feed{position:relative}
.ax-ev{display:flex;gap:12px;padding:9px 0;position:relative}
.ax-ev:not(:last-child)::before{content:"";position:absolute;left:15px;top:38px;bottom:-6px;width:1px;background:var(--ax-border)}
.ax-ev-i{width:31px;height:31px;border-radius:50%;flex-shrink:0;display:flex;align-items:center;justify-content:center;background:var(--ax-surface-3);color:var(--ax-muted)}
.ax-ev-i svg{width:15px;height:15px}
.ax-ev-i.joined{background:var(--ax-green-soft);color:var(--ax-green)}
.ax-ev-i.signup{background:var(--ax-amber-soft);color:var(--ax-amber)}
.ax-ev-i.dues,.ax-ev-i.gift{background:var(--ax-blue-soft);color:var(--ax-blue)}
.ax-ev-t{font-size:12.8px;line-height:1.45;color:var(--ax-sub)}
.ax-ev-t b{color:var(--ax-text);font-weight:650;font-weight:600}
.ax-ev-w{font-size:11px;color:var(--ax-faint);margin-top:1px}
.ax-ev:hover .ax-ev-t b{color:var(--ax-accent)}

/* Ranked lists */
.ax-rank{display:flex;align-items:center;gap:10px;padding:6px 0}
.ax-rank-l{width:42%;font-size:12.5px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;color:var(--ax-sub)}
.ax-rank-b{flex:1;height:8px;border-radius:99px;background:var(--ax-surface-3);overflow:hidden}
.ax-rank-b span{display:block;height:100%;border-radius:99px;background:var(--ax-accent);opacity:.85}
.ax-rank-n{width:44px;text-align:right;font-size:12px;font-weight:700;font-variant-numeric:tabular-nums}
.ax-rank:hover .ax-rank-l{color:var(--ax-accent)}
.ax-empty{font-size:12.5px;color:var(--ax-faint);padding:6px 0}

/* Modules */
.ax-mods{display:grid;grid-template-columns:repeat(auto-fill,minmax(180px,1fr));gap:10px}
.ax-mod{display:flex;align-items:center;gap:11px;padding:12px;border-radius:13px;border:1px solid var(--ax-border);background:var(--ax-surface);transition:all .15s}
.ax-mod:hover{border-color:color-mix(in srgb,var(--ax-accent) 45%,var(--ax-border));transform:translateY(-1px);box-shadow:var(--ax-shadow)}
.ax-mod-i{width:36px;height:36px;border-radius:10px;flex-shrink:0;display:flex;align-items:center;justify-content:center;background:var(--ax-accent-soft);color:var(--ax-accent)}
.ax-mod-i svg{width:18px;height:18px}
.ax-mod-t{font-size:13px;font-weight:700}
.ax-mod-s{font-size:11.5px;color:var(--ax-muted);margin-top:1px}

.ax-section-t{font-size:12px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:var(--ax-faint);margin:6px 2px 10px}
.ax-zero{text-align:center;padding:56px 20px}
.ax-zero h3{font-size:17px;font-weight:800;margin-bottom:6px}
.ax-zero p{font-size:13px;color:var(--ax-muted);max-width:460px;margin:0 auto 16px;line-height:1.55}
</style>
@endpush

@php
    $total = max($stats['total'], 1);
    $pct = fn ($n) => (int) round($n / $total * 100);
    $cur = $money['currency'] ?? '';
    $delta = function ($now, $before) {
        if ($before <= 0) return $now > 0 ? ['new', 'up'] : null;
        $d = (int) round(($now - $before) / $before * 100);
        return [($d > 0 ? '+' : '').$d.'%', $d > 0 ? 'up' : ($d < 0 ? 'down' : 'flat')];
    };
    $icons = [
        'directory'     => 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z',
        'years'         => 'M12 14l9-5-9-5-9 5 9 5zm0 0l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z',
        'association'   => 'M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4',
        'dues'          => 'M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z',
        'fundraising'   => 'M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z',
        'mentorship'    => 'M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z',
        'opportunities' => 'M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z',
        'sms'           => 'M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z',
        'analytics'     => 'M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z',
        'import'        => 'M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12',
        'settings'      => 'M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065zM15 12a3 3 0 11-6 0 3 3 0 016 0z',
        'phone'         => 'M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z',
        'chat'          => 'M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z',
        'moon'          => 'M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z',
        'briefcase'     => 'M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z',
        'star'          => 'M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z',
        'joined'        => 'M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z',
        'signup'        => 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z',
        'gift'          => 'M12 8v13m0-13V6a2 2 0 112 2h-2zm0 0V5.5A2.5 2.5 0 109.5 8H12zm-7 4h14M5 12a2 2 0 110-4h14a2 2 0 110 4M5 12v7a2 2 0 002 2h10a2 2 0 002-2v-7',
    ];
    $icons['dues_ev'] = $icons['dues'];
    $svg = fn ($k) => '<svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="'.($icons[$k] ?? $icons['directory']).'"/></svg>';
@endphp

@section('content')
<div class="ax" x-data="{ view: 'chart' }" @keydown.window="if ($event.key === '/' && !['INPUT','TEXTAREA','SELECT'].includes(document.activeElement.tagName)) { $event.preventDefault(); $refs.q.focus() }">

{{-- ── Hero ── --}}
<section class="ax-hero">
    <div class="ax-hero-row">
        <div>
            <div class="ax-eyebrow">Alumni</div>
            <h1 class="ax-title">Alumni hub</h1>
            <div class="ax-lede">
                <span><b>{{ number_format($stats['total']) }}</b> alumni across <b>{{ number_format($stats['cohorts']) }}</b> year groups</span>
                @if($stats['new_30'])<span><b>+{{ number_format($stats['new_30']) }}</b> in the last 30 days</span>@endif
                @if($stats['total'])<span><b>{{ $pct($stats['with_phone']) }}%</b> reachable by SMS</span>@endif
            </div>
        </div>
        <div class="ax-hero-tools">
            <form method="GET" action="{{ route('admin.alumni.directory.index') }}" class="ax-search" role="search">
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                <input x-ref="q" type="search" name="search" placeholder="Search name or index no." aria-label="Search alumni">
                <kbd>/</kbd>
            </form>
            @if($perms['canMessage'])
            <a href="{{ route('admin.alumni.communication.index') }}" class="ax-btn">{!! $svg('sms') !!} Send SMS</a>
            @endif
            @if($perms['canManage'])
            <a href="{{ route('admin.alumni.directory.create') }}" class="ax-btn ax-btn-primary">
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg> Add alumni
            </a>
            @endif
        </div>
    </div>
</section>

@if($stats['total'] === 0)
<div class="ax-card ax-zero">
    <h3>No alumni yet</h3>
    <p>Alumni records are created automatically when a final-year class graduates. You can also bring in older year groups from a spreadsheet, or add people one at a time.</p>
    <div style="display:flex;gap:8px;justify-content:center;flex-wrap:wrap">
        @if($perms['canManage'])
        <a href="{{ route('admin.alumni.import.index') }}" class="ax-btn ax-btn-primary" style="border-color:var(--ax-border)">{!! $svg('import') !!} Import a spreadsheet</a>
        <a href="{{ route('admin.alumni.directory.create') }}" class="ax-btn" style="color:var(--ax-text);border-color:var(--ax-border)">Add one person</a>
        @endif
    </div>
</div>
@else

{{-- ── KPIs ── --}}
<div class="ax-kpis" style="--ax-cols: {{ $money ? 5 : 4 }}">
    <a href="{{ route('admin.alumni.directory.index') }}" class="ax-kpi">
        <div class="ax-kpi-l">Alumni on record</div>
        <div class="ax-kpi-v">{{ number_format($stats['total']) }}</div>
        <div class="ax-kpi-f">{{ number_format($stats['this_year']) }} from the class of {{ date('Y') }}</div>
    </a>
    <div class="ax-kpi">
        <div class="ax-kpi-l">Reachable by SMS</div>
        <div class="ax-kpi-v">{{ $pct($stats['with_phone']) }}%</div>
        <div class="ax-meter"><span style="width: {{ $pct($stats['with_phone']) }}%"></span></div>
        <div class="ax-kpi-f">{{ number_format($stats['with_phone']) }} have a phone number</div>
    </div>
    <div class="ax-kpi">
        <div class="ax-kpi-l">Phone confirmed</div>
        <div class="ax-kpi-v">{{ $pct($stats['verified']) }}%</div>
        <div class="ax-meter"><span style="width: {{ $pct($stats['verified']) }}%"></span></div>
        <div class="ax-kpi-f">{{ number_format($stats['verified']) }} confirmed by SMS code</div>
    </div>
    <div class="ax-kpi">
        <div class="ax-kpi-l">Using the portal</div>
        <div class="ax-kpi-v">{{ number_format($stats['active_90']) }}</div>
        <div class="ax-kpi-f">active in 90 days · {{ number_format($stats['with_account']) }} accounts</div>
    </div>
    @if($money)
    @php $raised = $money['dues_year'] + $money['gifts_year']; $d = $delta($raised, $money['dues_last'] + $money['gifts_last']); @endphp
    <a href="{{ route('admin.alumni.fundraising.index') }}" class="ax-kpi">
        <div class="ax-kpi-l">Raised in {{ date('Y') }}</div>
        <div class="ax-kpi-v">{{ $cur }} {{ number_format($raised, 0) }}</div>
        <div class="ax-kpi-f">
            @if($d)<span class="ax-delta {{ $d[1] }}">{{ $d[0] }}</span> vs {{ date('Y') - 1 }}@else dues and donations @endif
        </div>
    </a>
    @endif
</div>

{{-- ── Attention + suggestions ── --}}
<div class="ax-grid ax-g-main">
    <div class="ax-card">
        <div class="ax-card-h">
            <div>
                <div class="ax-card-t">Needs attention</div>
                <div class="ax-card-s">Waiting on you, most urgent first</div>
            </div>
        </div>
        <div class="ax-card-b">
            @forelse($attention as $a)
            <a href="{{ $a['url'] }}" class="ax-att {{ $a['tone'] }}">
                <div class="ax-att-n">{{ number_format($a['count']) }}</div>
                <div style="min-width:0">
                    <div class="ax-att-t">{{ $a['title'] }}</div>
                    <div class="ax-att-d">{{ $a['text'] }}</div>
                </div>
                <span class="ax-att-c">{{ $a['cta'] }} <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg></span>
            </a>
            @empty
            <div class="ax-clear">
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                All clear. No sign-ups, reviews or requests are waiting.
            </div>
            @endforelse
        </div>
    </div>

    <div class="ax-card">
        <div class="ax-card-h">
            <div>
                <div class="ax-card-t">Suggestions</div>
                <div class="ax-card-s">Worked out from your numbers</div>
            </div>
        </div>
        <div class="ax-card-b" style="padding-top:6px">
            @forelse($insights as $i)
            <div class="ax-ins">
                <div class="ax-ins-i">{!! $svg($i['icon']) !!}</div>
                <div>
                    <p>{{ $i['text'] }}</p>
                    <a href="{{ $i['url'] }}">{{ $i['cta'] }} →</a>
                </div>
            </div>
            @empty
            <p class="ax-empty" style="padding-top:10px">Nothing stands out right now. Your contact coverage and engagement look healthy.</p>
            @endforelse
        </div>
    </div>
</div>

{{-- ── Year groups + funnel ── --}}
<div class="ax-grid ax-g-main">
    <div class="ax-card">
        <div class="ax-card-h">
            <div>
                <div class="ax-card-t">Year groups and how to reach them</div>
                <div class="ax-card-s">Last {{ $cohorts->count() }} graduating classes · click a column to open the year group</div>
            </div>
            <div class="ax-toggle" role="tablist" aria-label="Chart or table">
                <button type="button" :class="view==='chart' && 'on'" @click="view='chart'">Chart</button>
                <button type="button" :class="view==='table' && 'on'" @click="view='table'">Table</button>
            </div>
        </div>
        <div class="ax-card-b">
            <div class="ax-legend" style="margin-bottom:6px">
                <span><i style="background:var(--ax-s1)"></i>Phone confirmed</span>
                <span><i style="background:var(--ax-s2)"></i>Phone not confirmed</span>
                <span><i style="background:var(--ax-s3)"></i>No phone</span>
            </div>
            @php $maxMembers = max($cohorts->max('members') ?: 1, 1); @endphp
            <div x-show="view==='chart'">
                <div class="ax-chart">
                    @foreach($cohorts as $c)
                    <a href="{{ route('admin.alumni.year-groups.show', $c['year']) }}" class="ax-col" aria-label="Class of {{ $c['year'] }}: {{ $c['members'] }} alumni, {{ $c['reach'] }}% reachable">
                        <div class="ax-col-top">{{ number_format($c['members']) }}</div>
                        <div class="ax-col-stack" style="height: {{ max(round($c['members'] / $maxMembers * 88), 2) }}%">
                            @foreach([['verified', 'var(--ax-s1)'], ['phone_only', 'var(--ax-s2)'], ['no_phone', 'var(--ax-s3)']] as [$k, $col])
                                @if($c[$k] > 0)<span style="flex: {{ $c[$k] }} 1 0; background: {{ $col }}"></span>@endif
                            @endforeach
                        </div>
                        <div class="ax-tip">
                            <b>Class of {{ $c['year'] }}</b> · {{ number_format($c['members']) }} alumni<br>
                            <i style="background:#34d399"></i>{{ number_format($c['verified']) }} phone confirmed<br>
                            <i style="background:#0f9f7a"></i>{{ number_format($c['phone_only']) }} phone not confirmed<br>
                            <i style="background:#64748b"></i>{{ number_format($c['no_phone']) }} no phone<br>
                            {{ $c['reach'] }}% reachable · {{ number_format($c['accounts']) }} portal accounts
                        </div>
                    </a>
                    @endforeach
                </div>
                <div class="ax-xlab">@foreach($cohorts as $c)<span>{{ $c['year'] }}</span>@endforeach</div>
            </div>
            <div x-show="view==='table'" x-cloak style="overflow-x:auto">
                <table class="ax-tbl">
                    <thead><tr><th>Class</th><th class="n">Alumni</th><th class="n">Confirmed</th><th class="n">Not confirmed</th><th class="n">No phone</th><th class="n">Reachable</th><th class="n">Accounts</th></tr></thead>
                    <tbody>
                    @foreach($cohorts->reverse() as $c)
                    <tr>
                        <td><a href="{{ route('admin.alumni.year-groups.show', $c['year']) }}" class="ax-link">{{ $c['year'] }}</a></td>
                        <td class="n">{{ number_format($c['members']) }}</td><td class="n">{{ number_format($c['verified']) }}</td>
                        <td class="n">{{ number_format($c['phone_only']) }}</td><td class="n">{{ number_format($c['no_phone']) }}</td>
                        <td class="n">{{ $c['reach'] }}%</td><td class="n">{{ number_format($c['accounts']) }}</td>
                    </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="ax-card">
        <div class="ax-card-h">
            <div>
                <div class="ax-card-t">Engagement</div>
                <div class="ax-card-s">From being on record to using the portal</div>
            </div>
            <a href="{{ route('admin.alumni.analytics') }}" class="ax-link">Analytics</a>
        </div>
        <div class="ax-card-b">
            @foreach($funnel as $i => $f)
            @php $prev = $i ? $funnel[$i - 1]['value'] : null; $lost = $prev !== null ? max($prev - $f['value'], 0) : 0; @endphp
            <div class="ax-fun" title="{{ $f['hint'] }}">
                <div class="ax-fun-h"><span>{{ $f['label'] }}</span><b>{{ number_format($f['value']) }}</b></div>
                <div class="ax-fun-bar"><span style="width: {{ max($pct($f['value']), $f['value'] ? 1 : 0) }}%; --o: {{ 1 - $i * 0.13 }}"></span></div>
                <div class="ax-fun-f">
                    <span>{{ $pct($f['value']) }}% of alumni</span>
                    @if($i && $lost)<span class="ax-drop">−{{ number_format($lost) }} from the step above</span>@endif
                </div>
            </div>
            @endforeach
        </div>
    </div>
</div>

{{-- ── Money ── --}}
@if($money)
<div class="ax-card" style="margin-bottom:16px">
    <div class="ax-card-h">
        <div>
            <div class="ax-card-t">Dues and giving</div>
            <div class="ax-card-s">Successful payments only</div>
        </div>
        <div style="display:flex;gap:14px">
            <a href="{{ route('admin.alumni.dues.index') }}" class="ax-link">Dues</a>
            <a href="{{ route('admin.alumni.fundraising.index') }}" class="ax-link">Fundraising</a>
        </div>
    </div>
    <div class="ax-card-b">
        <div class="ax-money">
            @php $dd = $delta($money['dues_year'], $money['dues_last']); $gd = $delta($money['gifts_year'], $money['gifts_last']); @endphp
            <div class="ax-mbox">
                <div class="ax-mbox-l">Dues collected in {{ date('Y') }}</div>
                <div class="ax-mbox-v">{{ $cur }} {{ number_format($money['dues_year'], 2) }}</div>
                <div class="ax-kpi-f">@if($dd)<span class="ax-delta {{ $dd[1] }}">{{ $dd[0] }}</span>@endif {{ $cur }} {{ number_format($money['dues_last'], 2) }} in {{ date('Y') - 1 }}</div>
            </div>
            <div class="ax-mbox">
                <div class="ax-mbox-l">Donations in {{ date('Y') }}</div>
                <div class="ax-mbox-v">{{ $cur }} {{ number_format($money['gifts_year'], 2) }}</div>
                <div class="ax-kpi-f">@if($gd)<span class="ax-delta {{ $gd[1] }}">{{ $gd[0] }}</span>@endif from {{ number_format($money['donors_year']) }} alumni donors</div>
            </div>
            <div class="ax-mbox">
                @if($money['due'] && $money['due_totals'])
                @php $t = $money['due_totals']; $paidPct = $t['expected'] > 0 ? min(100, (int) round($t['collected'] / $t['expected'] * 100)) : 0; @endphp
                <div class="ax-mbox-l">{{ $money['due']->title }}</div>
                <div class="ax-mbox-v">{{ $paidPct }}% collected</div>
                <div class="ax-prog-bar"><span style="width: {{ $paidPct }}%"></span></div>
                <div class="ax-prog-f">{{ number_format($t['paid_full']) }} of {{ number_format($t['members']) }} paid in full · {{ $cur }} {{ number_format($t['collected'], 2) }} of {{ number_format($t['expected'], 2) }}</div>
                @else
                <div class="ax-mbox-l">Current dues</div>
                <div class="ax-mbox-v" style="font-size:15px;color:var(--ax-muted)">No active dues</div>
                <a href="{{ route('admin.alumni.dues.create') }}" class="ax-link" style="display:inline-block;margin-top:8px">Set up dues →</a>
                @endif
            </div>
        </div>

        @if($money['projects']->isNotEmpty())
        <div class="ax-section-t" style="margin-top:18px">Open appeals</div>
        @foreach($money['projects'] as $p)
        @php $target = (float) $p->target_amount; $got = (float) ($p->raised_total ?? 0); $pp = $target > 0 ? min(100, (int) round($got / $target * 100)) : null; @endphp
        <a href="{{ route('admin.alumni.fundraising.show', $p) }}" class="ax-prog" style="display:block">
            <div class="ax-prog-h">
                <span>{{ $p->title }}</span>
                <span>{{ $cur }} {{ number_format($got, 2) }}@if($target > 0) of {{ number_format($target, 2) }}@endif</span>
            </div>
            <div class="ax-prog-bar"><span style="width: {{ $pp ?? 100 }}%; {{ $pp === null ? 'opacity:.35' : '' }}"></span></div>
            <div class="ax-prog-f">
                @if($pp !== null){{ $pp }}% of target @else No target set @endif
                @if($p->ends_on) · {{ $p->ends_on->isPast() ? 'ended' : 'ends' }} {{ $p->ends_on->diffForHumans() }} @endif
            </div>
        </a>
        @endforeach
        @endif
    </div>
</div>
@endif

{{-- ── Activity + profile mix ── --}}
<div class="ax-grid ax-g-main">
    <div class="ax-card">
        <div class="ax-card-h">
            <div>
                <div class="ax-card-t">Recent activity</div>
                <div class="ax-card-s">New alumni, sign-ups, payments and messages</div>
            </div>
            <a href="{{ route('admin.alumni.directory.index') }}" class="ax-link">Directory</a>
        </div>
        <div class="ax-card-b ax-feed">
            @forelse($activity as $e)
            <a href="{{ $e['url'] }}" class="ax-ev">
                <div class="ax-ev-i {{ $e['type'] }}">{!! $svg(match ($e['type']) { 'dues' => 'dues_ev', 'sms' => 'sms', default => $e['type'] }) !!}</div>
                <div style="min-width:0">
                    <div class="ax-ev-t"><b>{{ $e['title'] }}</b> {{ $e['text'] }}</div>
                    <div class="ax-ev-w" title="{{ $e['at']->format('d M Y, H:i') }}">{{ $e['at']->diffForHumans() }}</div>
                </div>
            </a>
            @empty
            <p class="ax-empty">No activity yet.</p>
            @endforelse
        </div>
    </div>

    <div class="ax-card">
        <div class="ax-card-h">
            <div>
                <div class="ax-card-t">Who your alumni are</div>
                <div class="ax-card-s">Click any row to filter the directory</div>
            </div>
        </div>
        <div class="ax-card-b">
            <div class="ax-section-t" style="margin-top:0">Programmes</div>
            @php $maxP = max($programmes->max() ?: 1, 1); @endphp
            @forelse($programmes as $label => $n)
            <a href="{{ route('admin.alumni.directory.index', ['program' => $label]) }}" class="ax-rank">
                <span class="ax-rank-l" title="{{ $label }}">{{ $label }}</span>
                <span class="ax-rank-b"><span style="width: {{ max(round($n / $maxP * 100), 3) }}%"></span></span>
                <span class="ax-rank-n">{{ number_format($n) }}</span>
            </a>
            @empty
            <p class="ax-empty">No programmes recorded yet.</p>
            @endforelse

            <div class="ax-section-t" style="margin-top:16px">Where they work</div>
            @php $maxI = max($industries->max() ?: 1, 1); @endphp
            @forelse($industries as $label => $n)
            <a href="{{ route('admin.alumni.directory.index', ['industry' => $label]) }}" class="ax-rank">
                <span class="ax-rank-l" title="{{ $label }}">{{ $label }}</span>
                <span class="ax-rank-b"><span style="width: {{ max(round($n / $maxI * 100), 3) }}%"></span></span>
                <span class="ax-rank-n">{{ number_format($n) }}</span>
            </a>
            @empty
            <p class="ax-empty">Alumni fill this in on their portal profile. None have yet.</p>
            @endforelse
        </div>
    </div>
</div>
@endif

{{-- ── Modules ── --}}
<div class="ax-section-t">Everything in Alumni</div>
<div class="ax-mods">
    @foreach($modules as $m)
    <a href="{{ $m['url'] }}" class="ax-mod">
        <div class="ax-mod-i">{!! $svg($m['key']) !!}</div>
        <div style="min-width:0">
            <div class="ax-mod-t">{{ $m['label'] }}</div>
            <div class="ax-mod-s">{{ $m['stat'] }}</div>
        </div>
    </a>
    @endforeach
</div>

</div>
@endsection
