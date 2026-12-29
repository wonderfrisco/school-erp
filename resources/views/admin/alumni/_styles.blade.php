{{-- Shared design system for the admin Alumni pages (scoped under .ax). --}}
@once
@push('styles')
<style>
/* ═══ Alumni — scoped styles (prefix ax-) ═══════════════════════════ */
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

/* ── Page header (inner pages) ── */
.ax-head{display:flex;flex-wrap:wrap;align-items:flex-end;justify-content:space-between;gap:16px;margin-bottom:18px}
.ax-head .ax-eyebrow{color:var(--ax-accent)}
.ax-head .ax-title{color:var(--ax-text);font-size:26px;margin:4px 0 4px}
.ax-head-sub{font-size:13.5px;color:var(--ax-muted)}
.ax-head-sub b{color:var(--ax-text);font-weight:700}
.ax-tools{display:flex;gap:8px;flex-wrap:wrap}
.ax-tb{display:inline-flex;align-items:center;gap:7px;height:38px;padding:0 14px;border-radius:10px;font-size:13px;font-weight:600;border:1px solid var(--ax-border);
    background:var(--ax-surface);color:var(--ax-sub);transition:all .15s;white-space:nowrap;cursor:pointer;font-family:inherit}
.ax-tb:hover{border-color:color-mix(in srgb,var(--ax-accent) 40%,var(--ax-border));color:var(--ax-text);transform:translateY(-1px)}
.ax-tb svg{width:16px;height:16px;flex-shrink:0}
.ax-tb-primary{background:var(--ax-accent);border-color:transparent;color:#fff;box-shadow:0 6px 16px -6px color-mix(in srgb,var(--ax-accent) 70%,transparent)}
.ax-tb-primary:hover{color:#fff;filter:brightness(1.06)}
.ax-tb-sm{height:32px;padding:0 11px;font-size:12px;border-radius:9px}

/* ── Quick views ── */
.ax-views{display:flex;flex-wrap:wrap;gap:8px;margin-bottom:14px}
.ax-view{display:inline-flex;align-items:center;gap:8px;height:36px;padding:0 13px;border-radius:99px;border:1px solid var(--ax-border);background:var(--ax-surface);
    font-size:12.5px;font-weight:600;color:var(--ax-sub);white-space:nowrap;transition:all .15s;flex-shrink:0}
.ax-view:hover{border-color:color-mix(in srgb,var(--ax-accent) 45%,var(--ax-border));color:var(--ax-text)}
.ax-view b{font-size:11.5px;font-weight:700;padding:1px 7px;border-radius:99px;background:var(--ax-surface-3);color:var(--ax-muted);font-variant-numeric:tabular-nums}
.ax-view.on{background:var(--ax-text);border-color:var(--ax-text);color:var(--ax-surface)}
.ax-view.on b{background:rgba(255,255,255,.18);color:inherit}
.dark .ax-view.on b{background:rgba(0,0,0,.15)}
.ax-view.warn{border-color:color-mix(in srgb,var(--ax-red) 35%,var(--ax-border));color:var(--ax-red)}
.ax-view.warn b{background:var(--ax-red-soft);color:var(--ax-red)}

/* ── Filter bar ── */
.ax-bar{display:flex;flex-wrap:wrap;gap:8px;align-items:center;padding:12px 14px;border-bottom:1px solid var(--ax-border)}
.ax-in{position:relative;flex:1 1 260px;min-width:0}
.ax-in svg{position:absolute;left:11px;top:50%;transform:translateY(-50%);width:16px;height:16px;color:var(--ax-faint);pointer-events:none}
.ax-in input{width:100%;height:38px;border-radius:10px;border:1px solid var(--ax-border);background:var(--ax-surface-2);color:var(--ax-text);
    padding:0 60px 0 36px;font-size:13px;outline:none;transition:all .15s;font-family:inherit}
.ax-in input:focus{background:var(--ax-surface);border-color:var(--ax-accent);box-shadow:0 0 0 3px var(--ax-accent-soft)}
.ax-in .ax-in-k{position:absolute;right:10px;top:50%;transform:translateY(-50%);font-size:10.5px;font-weight:700;padding:1px 6px;border-radius:5px;
    border:1px solid var(--ax-border);border-bottom-width:2px;color:var(--ax-faint);font-family:ui-monospace,monospace;background:var(--ax-surface)}
.ax-sel{height:38px;border-radius:10px;border:1px solid var(--ax-border);background:var(--ax-surface);color:var(--ax-sub);font-size:12.5px;font-weight:500;
    padding:0 30px 0 11px;outline:none;max-width:200px;font-family:inherit}
.ax-sel:focus{border-color:var(--ax-accent)}
.ax-sel.on{border-color:var(--ax-accent);color:var(--ax-text);background-color:var(--ax-accent-soft)}
.ax-seg{display:inline-flex;border:1px solid var(--ax-border);border-radius:10px;padding:2px;background:var(--ax-surface-2);height:38px}
.ax-seg button{border:0;background:none;width:34px;border-radius:8px;color:var(--ax-faint);display:flex;align-items:center;justify-content:center;cursor:pointer}
.ax-seg button svg{width:16px;height:16px}
.ax-seg button.on{background:var(--ax-surface);color:var(--ax-text);box-shadow:var(--ax-shadow)}
.ax-chips{display:flex;flex-wrap:wrap;gap:6px;padding:10px 14px;border-bottom:1px solid var(--ax-border);align-items:center}
.ax-chip{display:inline-flex;align-items:center;gap:6px;height:26px;padding:0 6px 0 10px;border-radius:99px;font-size:12px;font-weight:600;background:var(--ax-accent-soft);color:var(--ax-accent)}
.ax-chip a{width:18px;height:18px;border-radius:50%;display:inline-flex;align-items:center;justify-content:center;opacity:.7}
.ax-chip a:hover{opacity:1;background:color-mix(in srgb,var(--ax-accent) 18%,transparent)}
.ax-chips .ax-clearall{font-size:12px;color:var(--ax-muted);margin-left:4px}
.ax-chips .ax-clearall:hover{color:var(--ax-text);text-decoration:underline}

/* ── Results ── */
.ax-res-h{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:10px 14px;font-size:12.5px;color:var(--ax-muted);flex-wrap:wrap}
.ax-res-h b{color:var(--ax-text);font-variant-numeric:tabular-nums}
.ax-busy{opacity:.55;pointer-events:none;transition:opacity .15s}
.ax-check{width:16px;height:16px;border-radius:4px;accent-color:var(--ax-accent);cursor:pointer}
.ax-table{width:100%;border-collapse:separate;border-spacing:0;font-size:13px}
.ax-table th{text-align:left;font-size:11px;font-weight:700;letter-spacing:.05em;text-transform:uppercase;color:var(--ax-faint);padding:9px 12px;
    background:var(--ax-surface-2);border-top:1px solid var(--ax-border);border-bottom:1px solid var(--ax-border);white-space:nowrap}
.ax-table td{padding:11px 12px;border-bottom:1px solid var(--ax-border-soft);vertical-align:middle}
.ax-table tbody tr{transition:background .12s;cursor:pointer}
.ax-table tbody tr:hover{background:var(--ax-surface-2)}
.ax-table tbody tr.sel{background:var(--ax-accent-soft)}
.ax-table .c-check{width:40px;padding-right:0}
.ax-table .c-act{text-align:right;white-space:nowrap}
@media (max-width:1100px){.ax-table .h-lg{display:none}}
@media (max-width:760px){.ax-table .h-md{display:none}}
.ax-person{display:flex;align-items:center;gap:11px;min-width:0}
.ax-av{width:38px;height:38px;border-radius:11px;flex-shrink:0;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:13px;overflow:hidden;
    background:color-mix(in srgb,var(--h) 14%,var(--ax-surface));color:color-mix(in srgb,var(--h) 80%,var(--ax-text))}
.ax-av img{width:100%;height:100%;object-fit:cover}
.ax-name{font-weight:650;font-weight:600;color:var(--ax-text);line-height:1.25;display:flex;align-items:center;gap:6px}
.ax-meta{font-size:11.8px;color:var(--ax-muted);margin-top:2px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:280px}
.ax-mono{font-family:ui-monospace,SFMono-Regular,Menlo,monospace;font-size:12px;color:var(--ax-muted)}
.ax-year{display:inline-flex;align-items:center;height:24px;padding:0 9px;border-radius:7px;font-size:12px;font-weight:700;background:var(--ax-surface-3);color:var(--ax-sub);font-variant-numeric:tabular-nums}
.ax-year:hover{background:var(--ax-accent-soft);color:var(--ax-accent)}
.ax-sub{font-size:11.5px;color:var(--ax-faint);margin-top:2px}
.ax-contact{display:flex;flex-direction:column;gap:3px;font-size:12.5px}
.ax-contact a:hover{color:var(--ax-accent)}
.ax-v{display:inline-flex;align-items:center;gap:4px;font-size:11px;font-weight:600}
.ax-v svg{width:13px;height:13px}
.ax-v.ok{color:var(--ax-green)} .ax-v.no{color:var(--ax-faint)}
.ax-pill{display:inline-flex;align-items:center;gap:6px;height:24px;padding:0 9px;border-radius:99px;font-size:11.5px;font-weight:600;white-space:nowrap}
.ax-pill i{width:7px;height:7px;border-radius:50%;background:currentColor}
.ax-pill.p-active{background:var(--ax-green-soft);color:var(--ax-green)}
.ax-pill.p-idle{background:var(--ax-blue-soft);color:var(--ax-blue)}
.ax-pill.p-never{background:var(--ax-amber-soft);color:var(--ax-amber)}
.ax-pill.p-none{background:var(--ax-surface-3);color:var(--ax-muted)}
.ax-pill.p-red{background:var(--ax-red-soft);color:var(--ax-red)}
.ax-ring{--p:0;width:34px;height:34px;border-radius:50%;display:inline-flex;align-items:center;justify-content:center;font-size:10px;font-weight:700;color:var(--ax-sub);
    background:conic-gradient(var(--ax-accent) calc(var(--p)*1%),var(--ax-surface-3) 0);position:relative;font-variant-numeric:tabular-nums}
.ax-ring::before{content:"";position:absolute;inset:4px;border-radius:50%;background:var(--ax-surface)}
.ax-ring span{position:relative}
tr:hover .ax-ring::before{background:var(--ax-surface-2)}
tr.sel .ax-ring::before{background:color-mix(in srgb,var(--ax-accent) 6%,var(--ax-surface))}
.ax-acts{display:inline-flex;gap:2px;opacity:.35;transition:opacity .12s}
tr:hover .ax-acts,.ax-card2:hover .ax-acts{opacity:1}
.ax-ib{width:30px;height:30px;border-radius:8px;display:inline-flex;align-items:center;justify-content:center;color:var(--ax-muted);transition:all .12s}
.ax-ib:hover{background:var(--ax-surface-3);color:var(--ax-text)}
.ax-ib svg{width:16px;height:16px}

/* Cards view */
.ax-cards{display:grid;grid-template-columns:repeat(auto-fill,minmax(250px,1fr));gap:12px;padding:4px 14px 14px}
.ax-card2{position:relative;border:1px solid var(--ax-border);border-radius:14px;padding:14px;background:var(--ax-surface);transition:all .15s;display:flex;flex-direction:column;gap:10px}
.ax-card2:hover{border-color:color-mix(in srgb,var(--ax-accent) 40%,var(--ax-border));box-shadow:var(--ax-shadow);transform:translateY(-1px)}
.ax-card2.sel{border-color:var(--ax-accent);box-shadow:0 0 0 3px var(--ax-accent-soft)}
.ax-card2 .ax-check{position:absolute;top:12px;right:12px}
.ax-card2 .ax-av{width:46px;height:46px;border-radius:13px;font-size:15px}
.ax-card2-f{margin-top:auto;display:flex;align-items:center;justify-content:space-between;gap:8px;border-top:1px dashed var(--ax-border);padding-top:10px}
.ax-tags{display:flex;flex-wrap:wrap;gap:5px}
.ax-tag{font-size:11px;font-weight:600;padding:2px 8px;border-radius:6px;background:var(--ax-surface-3);color:var(--ax-sub)}

.ax-pager{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:12px 14px;border-top:1px solid var(--ax-border);flex-wrap:wrap;font-size:12.5px;color:var(--ax-muted)}
.ax-pager nav{margin-left:auto}

/* Bulk bar */
.ax-bulk{position:fixed;left:50%;bottom:22px;transform:translateX(-50%);z-index:40;display:flex;align-items:center;gap:10px;padding:8px 8px 8px 16px;border-radius:14px;
    background:#0f172a;color:#fff;box-shadow:0 20px 50px -12px rgba(15,23,42,.5);font-size:13px;max-width:calc(100vw - 32px);flex-wrap:wrap}
.ax-bulk b{font-variant-numeric:tabular-nums}
.ax-bulk button,.ax-bulk a{display:inline-flex;align-items:center;gap:6px;height:34px;padding:0 12px;border-radius:9px;border:0;background:rgba(255,255,255,.1);
    color:#fff;font-size:12.5px;font-weight:600;cursor:pointer;font-family:inherit}
.ax-bulk button:hover,.ax-bulk a:hover{background:rgba(255,255,255,.18)}
.ax-bulk svg{width:15px;height:15px}
.ax-toast{position:fixed;left:50%;bottom:84px;transform:translateX(-50%);z-index:41;background:var(--ax-green);color:#fff;padding:8px 14px;border-radius:10px;font-size:12.5px;font-weight:600}
</style>
@endpush
@endonce
