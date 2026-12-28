{{-- Shared design system for the Letters pages (scoped under .lx). --}}
@once
@push('styles')
<style>
/* ═══ Letters desk — scoped styles (prefix lx-) ═══════════════════════════ */
.lx {
    --lx-surface:#ffffff; --lx-surface-2:#f8fafc; --lx-surface-3:#f1f5f9;
    --lx-border:#e5e7eb; --lx-border-soft:#eef0f4;
    --lx-text:#0f172a; --lx-sub:#334155; --lx-muted:#64748b; --lx-faint:#94a3b8;
    --lx-accent:var(--primary,#059669);
    --lx-accent-soft:color-mix(in srgb,var(--lx-accent) 10%,transparent);
    --lx-shadow:0 1px 2px rgba(15,23,42,.04),0 1px 3px rgba(15,23,42,.06);
    --lx-shadow-lg:0 20px 50px -12px rgba(15,23,42,.25);
    --lx-red:#dc2626; --lx-red-soft:#fef2f2; --lx-amber:#b45309; --lx-amber-soft:#fffbeb;
    --lx-green:#047857; --lx-green-soft:#ecfdf5;
    color:var(--lx-text);
    font-size:14px;
}
.dark .lx {
    --lx-surface:#1e293b; --lx-surface-2:#172033; --lx-surface-3:#253248;
    --lx-border:rgba(255,255,255,.09); --lx-border-soft:rgba(255,255,255,.06);
    --lx-text:rgba(255,255,255,.92); --lx-sub:rgba(255,255,255,.74); --lx-muted:rgba(255,255,255,.52); --lx-faint:rgba(255,255,255,.34);
    --lx-shadow:0 1px 2px rgba(0,0,0,.3);
    --lx-red:#f87171; --lx-red-soft:rgba(248,113,113,.12); --lx-amber:#fbbf24; --lx-amber-soft:rgba(251,191,36,.12);
    --lx-green:#34d399; --lx-green-soft:rgba(52,211,153,.12);
}
.lx *{box-sizing:border-box}
.lx button,.lx select,.lx input,.lx textarea{font-family:inherit;line-height:1.3}
.lx button{cursor:pointer}
.lx-card{background:var(--lx-surface);border:1px solid var(--lx-border);border-radius:16px;box-shadow:var(--lx-shadow)}

/* Header */
.lx-head{display:flex;flex-wrap:wrap;align-items:flex-end;justify-content:space-between;gap:16px;margin-bottom:20px}
.lx-eyebrow{font-size:11px;font-weight:700;letter-spacing:.12em;text-transform:uppercase;color:var(--lx-accent)}
.lx-title{font-size:26px;line-height:1.15;font-weight:800;letter-spacing:-.02em;margin:4px 0 6px}
.lx-summary{font-size:13.5px;color:var(--lx-muted);display:flex;align-items:center;gap:8px;flex-wrap:wrap}
.lx-pulse{width:8px;height:8px;border-radius:99px;background:var(--lx-red);box-shadow:0 0 0 0 rgba(220,38,38,.5);animation:lxPulse 1.8s infinite}
.lx-pulse.ok{background:var(--lx-green);animation:none}
@keyframes lxPulse{0%{box-shadow:0 0 0 0 rgba(220,38,38,.45)}70%{box-shadow:0 0 0 8px rgba(220,38,38,0)}100%{box-shadow:0 0 0 0 rgba(220,38,38,0)}}
.lx-actions{display:flex;gap:8px;flex-wrap:wrap}
.lx-btn{display:inline-flex;align-items:center;gap:7px;height:38px;padding:0 14px;border-radius:10px;font-size:13px;font-weight:600;border:1px solid var(--lx-border);background:var(--lx-surface);color:var(--lx-sub);text-decoration:none;transition:all .15s;white-space:nowrap}
.lx-btn:hover{border-color:color-mix(in srgb,var(--lx-accent) 40%,var(--lx-border));color:var(--lx-text);transform:translateY(-1px)}
.lx-btn svg{width:16px;height:16px;flex-shrink:0}
.lx-btn-primary{background:var(--lx-accent);border-color:transparent;color:#fff;box-shadow:0 6px 16px -6px color-mix(in srgb,var(--lx-accent) 70%,transparent)}
.lx-btn-primary:hover{color:#fff;filter:brightness(1.06)}
.lx-kbd{display:inline-flex;align-items:center;justify-content:center;min-width:20px;height:20px;padding:0 5px;border-radius:5px;border:1px solid var(--lx-border);border-bottom-width:2px;background:var(--lx-surface-2);font-size:10.5px;font-weight:700;color:var(--lx-muted);font-family:ui-monospace,monospace}
.lx-btn-primary .lx-kbd{background:rgba(255,255,255,.18);border-color:rgba(255,255,255,.3);color:#fff}

/* KPI tiles */
.lx-kpis{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:12px;margin-bottom:16px}
@media (max-width:1280px){.lx-kpis{grid-template-columns:repeat(3,minmax(0,1fr))}}
@media (max-width:640px){.lx-kpis{grid-template-columns:repeat(2,minmax(0,1fr))}}
.lx-kpi{padding:14px 16px;text-align:left;border-radius:14px;background:var(--lx-surface);border:1px solid var(--lx-border);box-shadow:var(--lx-shadow);transition:all .15s;position:relative;overflow:hidden;color:inherit}
button.lx-kpi:hover{border-color:color-mix(in srgb,var(--lx-accent) 45%,var(--lx-border));transform:translateY(-1px)}
.lx-kpi.is-on{border-color:var(--lx-accent);box-shadow:0 0 0 3px var(--lx-accent-soft)}
.lx-kpi-label{font-size:11.5px;font-weight:600;color:var(--lx-muted);display:flex;align-items:center;gap:6px}
.lx-kpi-label svg{width:14px;height:14px}
.lx-kpi-value{font-size:26px;font-weight:800;letter-spacing:-.02em;margin-top:6px;line-height:1;font-variant-numeric:tabular-nums}
.lx-kpi-foot{font-size:11.5px;color:var(--lx-faint);margin-top:6px}
.lx-kpi.tone-red .lx-kpi-value{color:var(--lx-red)}
.lx-kpi.tone-amber .lx-kpi-value{color:var(--lx-amber)}
.lx-kpi-spark{position:absolute;right:14px;top:34px;width:88px;height:30px;opacity:.95}
.lx-trend{font-weight:700}.lx-trend.up{color:var(--lx-amber)}.lx-trend.down{color:var(--lx-green)}

/* Attention strip */
.lx-attn{padding:14px 16px;margin-bottom:16px}
.lx-attn-head{display:flex;align-items:center;justify-content:space-between;margin-bottom:10px}
.lx-attn-title{font-size:13px;font-weight:700;display:flex;align-items:center;gap:8px}
.lx-attn-title svg{width:16px;height:16px;color:var(--lx-amber)}
.lx-attn-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px}
@media (max-width:1280px){.lx-attn-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media (max-width:640px){.lx-attn-grid{grid-template-columns:1fr}}
.lx-attn-item{display:block;text-align:left;padding:11px 12px;border-radius:12px;border:1px solid var(--lx-border-soft);background:var(--lx-surface-2);transition:all .15s;color:inherit;width:100%}
.lx-attn-item:hover{border-color:color-mix(in srgb,var(--lx-accent) 40%,var(--lx-border));background:var(--lx-surface)}
.lx-attn-subj{font-size:13px;font-weight:650;margin:6px 0 2px;display:-webkit-box;-webkit-line-clamp:1;-webkit-box-orient:vertical;overflow:hidden}
.lx-attn-meta{font-size:11.5px;color:var(--lx-muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}

/* Workspace */
.lx-work{display:grid;grid-template-columns:232px minmax(0,1fr);gap:16px;align-items:start}
@media (max-width:1024px){.lx-work{grid-template-columns:1fr}}
.lx-side{padding:10px;position:sticky;top:12px}
@media (max-width:1024px){.lx-side{position:static;display:flex;gap:6px;overflow-x:auto;padding:8px}.lx-side .lx-side-sec{display:none}.lx-side .lx-side-title{display:none}}
.lx-side-title{font-size:10.5px;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:var(--lx-faint);padding:8px 10px 6px}
.lx-nav{display:flex;align-items:center;gap:10px;width:100%;padding:8px 10px;border-radius:9px;border:0;background:transparent;color:var(--lx-sub);font-size:13px;font-weight:550;text-align:left;transition:background .12s;white-space:nowrap}
.lx-nav:hover{background:var(--lx-surface-3)}
.lx-nav.is-on{background:var(--lx-accent-soft);color:var(--lx-accent);font-weight:700}
.lx-nav svg{width:16px;height:16px;flex-shrink:0;opacity:.85}
.lx-nav-count{margin-left:auto;font-size:11px;font-weight:700;color:var(--lx-faint);font-variant-numeric:tabular-nums}
.lx-nav.is-on .lx-nav-count{color:var(--lx-accent)}
.lx-nav-count.hot{color:#fff;background:var(--lx-red);border-radius:99px;padding:1px 7px}
.lx-dot{width:8px;height:8px;border-radius:99px;flex-shrink:0}
.lx-side-sec{border-top:1px solid var(--lx-border-soft);margin-top:8px;padding-top:4px}

/* Toolbar */
.lx-main{overflow:clip}
.lx-tools{display:flex;flex-wrap:wrap;gap:8px;align-items:center;padding:12px;border-bottom:1px solid var(--lx-border-soft)}
.lx-search{position:relative;flex:1 1 260px;min-width:200px}
.lx-search svg{position:absolute;left:11px;top:50%;transform:translateY(-50%);width:16px;height:16px;color:var(--lx-faint);pointer-events:none}
.lx-search input{width:100%;height:38px;padding:0 40px 0 36px;border-radius:10px;border:1px solid var(--lx-border);background:var(--lx-surface-2);color:var(--lx-text);font-size:13.5px;outline:none;transition:all .15s}
.lx-search input:focus{background:var(--lx-surface);border-color:var(--lx-accent);box-shadow:0 0 0 3px var(--lx-accent-soft)}
.lx-search .lx-kbd{position:absolute;right:9px;top:50%;transform:translateY(-50%)}
.lx-select{height:38px;padding:0 30px 0 11px;border-radius:10px;border:1px solid var(--lx-border);background-color:var(--lx-surface);color:var(--lx-sub);font-size:13px;font-weight:550;outline:none;appearance:none;-webkit-appearance:none;background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='%2394a3b8' stroke-width='2.5'%3E%3Cpath d='m6 9 6 6 6-6'/%3E%3C/svg%3E");background-repeat:no-repeat;background-position:right 10px center}
.lx-select.is-set{border-color:var(--lx-accent);color:var(--lx-accent);background-color:var(--lx-accent-soft)}
.lx-select:focus{border-color:var(--lx-accent)}
.lx-seg{display:inline-flex;padding:3px;border-radius:10px;background:var(--lx-surface-3);gap:2px}
.lx-seg button{display:inline-flex;align-items:center;gap:6px;height:32px;padding:0 11px;border-radius:8px;border:0;background:transparent;color:var(--lx-muted);font-size:12.5px;font-weight:650}
.lx-seg button.is-on{background:var(--lx-surface);color:var(--lx-text);box-shadow:var(--lx-shadow)}
.lx-seg svg{width:15px;height:15px}
.lx-chips{display:flex;flex-wrap:wrap;gap:6px;padding:8px 12px;border-bottom:1px solid var(--lx-border-soft);background:var(--lx-surface-2)}
.lx-chip{display:inline-flex;align-items:center;gap:6px;height:26px;padding:0 6px 0 10px;border-radius:99px;font-size:12px;font-weight:600;background:var(--lx-surface);border:1px solid var(--lx-border);color:var(--lx-sub)}
.lx-chip button{border:0;background:transparent;color:var(--lx-faint);width:18px;height:18px;border-radius:99px;display:inline-flex;align-items:center;justify-content:center}
.lx-chip button:hover{background:var(--lx-surface-3);color:var(--lx-text)}
.lx-linkbtn{border:0;background:transparent;color:var(--lx-accent);font-size:12px;font-weight:700;padding:0 6px}

/* List */
.lx-group{position:sticky;top:0;z-index:2;display:flex;align-items:center;justify-content:space-between;padding:7px 16px;font-size:11px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:var(--lx-faint);background:color-mix(in srgb,var(--lx-surface-2) 92%,transparent);backdrop-filter:blur(6px);border-bottom:1px solid var(--lx-border-soft)}
.lx-row{display:grid;grid-template-columns:24px 40px minmax(0,1fr) 150px 92px;gap:12px;align-items:center;padding:12px 16px;border-bottom:1px solid var(--lx-border-soft);cursor:pointer;position:relative;transition:background .1s}
.lx-row:hover{background:var(--lx-surface-2)}
.lx-row.is-active{background:var(--lx-accent-soft)}
.lx-row.is-active::before{content:"";position:absolute;left:0;top:0;bottom:0;width:3px;background:var(--lx-accent)}
.lx-row.is-sel{background:color-mix(in srgb,var(--lx-accent) 6%,var(--lx-surface))}
.lx-row.is-unread .lx-subj{font-weight:750}
@media (max-width:860px){.lx-row{grid-template-columns:24px 36px minmax(0,1fr)}.lx-row .lx-col-sla,.lx-row .lx-col-end{display:none}.lx-row .lx-mobile-meta{display:flex!important}}
.lx-check{width:16px;height:16px;border-radius:5px;accent-color:var(--lx-accent);cursor:pointer}
.lx-ava{width:38px;height:38px;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:13px;font-weight:800;color:#fff;letter-spacing:.02em;flex-shrink:0}
.lx-line1{display:flex;align-items:center;gap:8px;font-size:12.5px;color:var(--lx-muted);min-width:0}
.lx-sender{font-weight:700;color:var(--lx-sub);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:45%}
.lx-ref{font-family:ui-monospace,SFMono-Regular,monospace;font-size:11.5px;color:var(--lx-faint)}
.lx-subj{font-size:14px;font-weight:650;color:var(--lx-text);margin:2px 0 1px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;display:flex;align-items:center;gap:6px}
.lx-subj svg{width:13px;height:13px;flex-shrink:0;color:var(--lx-faint)}
.lx-snip{font-size:12.5px;color:var(--lx-muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.lx-tags{display:flex;flex-wrap:wrap;gap:5px;margin-top:6px}
.lx-pill{display:inline-flex;align-items:center;gap:5px;height:21px;padding:0 8px;border-radius:99px;font-size:11px;font-weight:650;white-space:nowrap;border:1px solid transparent}
.lx-pill .lx-dot{width:6px;height:6px}
.lx-tag{background:var(--lx-surface-3);color:var(--lx-muted)}
.lx-st-received{background:#eff6ff;color:#1d4ed8}.lx-st-received .lx-dot{background:#3b82f6}
.lx-st-under_review{background:#fffbeb;color:#b45309}.lx-st-under_review .lx-dot{background:#f59e0b}
.lx-st-responded{background:#eef2ff;color:#4338ca}.lx-st-responded .lx-dot{background:#6366f1}
.lx-st-approved{background:#ecfdf5;color:#047857}.lx-st-approved .lx-dot{background:#10b981}
.lx-st-rejected{background:#fef2f2;color:#b91c1c}.lx-st-rejected .lx-dot{background:#ef4444}
.lx-st-archived{background:#f1f5f9;color:#475569}.lx-st-archived .lx-dot{background:#94a3b8}
.lx-dot.lx-st-received{background:#3b82f6}.lx-dot.lx-st-under_review{background:#f59e0b}.lx-dot.lx-st-responded{background:#6366f1}.lx-dot.lx-st-approved{background:#10b981}.lx-dot.lx-st-rejected{background:#ef4444}.lx-dot.lx-st-archived{background:#94a3b8}
.dark .lx-st-received{background:rgba(59,130,246,.15);color:#93c5fd}
.dark .lx-st-under_review{background:rgba(245,158,11,.15);color:#fcd34d}
.dark .lx-st-responded{background:rgba(99,102,241,.18);color:#a5b4fc}
.dark .lx-st-approved{background:rgba(16,185,129,.15);color:#6ee7b7}
.dark .lx-st-rejected{background:rgba(239,68,68,.15);color:#fca5a5}
.dark .lx-st-archived{background:rgba(148,163,184,.15);color:#cbd5e1}
.lx-pr-urgent{background:var(--lx-red-soft);color:var(--lx-red);border-color:color-mix(in srgb,var(--lx-red) 25%,transparent)}
.lx-pr-high{background:var(--lx-amber-soft);color:var(--lx-amber)}
.lx-conf{background:var(--lx-red-soft);color:var(--lx-red)}

.lx-col-sla{font-size:12px}
.lx-sla-text{font-weight:650;display:flex;align-items:center;gap:5px;white-space:nowrap}
.lx-sla-text svg{width:13px;height:13px}
.lx-sla-bar{height:4px;border-radius:99px;background:var(--lx-surface-3);margin-top:6px;overflow:hidden;width:110px}
.lx-sla-bar span{display:block;height:100%;border-radius:99px}
.lx-sla-sub{font-size:11px;color:var(--lx-faint);margin-top:3px}
.tone-red{color:var(--lx-red)}.tone-amber{color:var(--lx-amber)}.tone-green{color:var(--lx-green)}.tone-muted{color:var(--lx-faint)}
.lx-col-end{display:flex;align-items:center;justify-content:flex-end;gap:8px}
.lx-mini-ava{width:26px;height:26px;border-radius:99px;display:inline-flex;align-items:center;justify-content:center;font-size:10.5px;font-weight:800;color:#fff;background:var(--lx-accent);flex-shrink:0}
.lx-mini-ava.empty{background:transparent;border:1.5px dashed var(--lx-border);color:var(--lx-faint)}
.lx-date{font-size:12px;color:var(--lx-faint);white-space:nowrap;font-variant-numeric:tabular-nums}
.lx-hover-acts{position:absolute;right:12px;top:50%;transform:translateY(-50%);display:none;gap:4px;background:var(--lx-surface);padding:4px;border-radius:10px;border:1px solid var(--lx-border);box-shadow:var(--lx-shadow)}
.lx-row:hover .lx-hover-acts{display:flex}
@media (hover:none){.lx-row:hover .lx-hover-acts{display:none}}
.lx-icon-btn{width:30px;height:30px;border-radius:8px;border:0;background:transparent;color:var(--lx-muted);display:inline-flex;align-items:center;justify-content:center;text-decoration:none}
.lx-icon-btn:hover{background:var(--lx-surface-3);color:var(--lx-text)}
.lx-icon-btn svg{width:16px;height:16px}
.lx-empty{padding:64px 24px;text-align:center;color:var(--lx-muted)}
.lx-empty-ico{width:56px;height:56px;border-radius:18px;margin:0 auto 14px;display:flex;align-items:center;justify-content:center;background:var(--lx-accent-soft);color:var(--lx-accent)}
.lx-empty-ico svg{width:26px;height:26px}
.lx-foot{display:flex;justify-content:space-between;align-items:center;padding:10px 16px;font-size:12px;color:var(--lx-faint);gap:12px;flex-wrap:wrap}
.lx-more{display:block;width:100%;padding:12px;border:0;border-top:1px solid var(--lx-border-soft);background:var(--lx-surface-2);color:var(--lx-accent);font-size:12.5px;font-weight:700}

/* Board */
.lx-board{display:grid;grid-auto-flow:column;grid-auto-columns:minmax(250px,1fr);gap:12px;padding:12px;overflow-x:auto;min-height:480px}
.lx-colm{background:var(--lx-surface-2);border:1px solid var(--lx-border-soft);border-radius:14px;display:flex;flex-direction:column;min-height:420px;transition:all .15s}
.lx-colm.is-over{border-color:var(--lx-accent);background:var(--lx-accent-soft);box-shadow:inset 0 0 0 1px var(--lx-accent)}
.lx-colm.is-blocked{opacity:.45}
.lx-colm-head{display:flex;align-items:center;gap:8px;padding:11px 12px;font-size:12.5px;font-weight:700}
.lx-colm-count{margin-left:auto;font-size:11px;font-weight:700;color:var(--lx-faint);background:var(--lx-surface);border:1px solid var(--lx-border-soft);border-radius:99px;padding:1px 8px}
.lx-colm-body{padding:0 8px 8px;display:flex;flex-direction:column;gap:8px;flex:1;overflow-y:auto;max-height:68vh}
.lx-bcard{background:var(--lx-surface);border:1px solid var(--lx-border);border-radius:12px;padding:11px 12px;cursor:pointer;transition:all .15s;position:relative}
.lx-bcard:hover{border-color:color-mix(in srgb,var(--lx-accent) 45%,var(--lx-border));box-shadow:var(--lx-shadow)}
.lx-bcard[draggable="true"]{cursor:grab}
.lx-bcard.is-drag{opacity:.4;transform:rotate(1deg)}
.lx-bcard.edge-red{box-shadow:inset 3px 0 0 var(--lx-red)}
.lx-bcard.edge-amber{box-shadow:inset 3px 0 0 #f59e0b}
.lx-bcard-subj{font-size:13px;font-weight:650;line-height:1.35;margin:5px 0 8px;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}
.lx-bcard-foot{display:flex;align-items:center;justify-content:space-between;gap:6px;font-size:11.5px;color:var(--lx-muted)}
.lx-drop-hint{border:1.5px dashed var(--lx-border);border-radius:12px;padding:18px;text-align:center;font-size:12px;color:var(--lx-faint)}

/* Drawer */
.lx-scrim{position:fixed;inset:0;background:rgba(15,23,42,.35);backdrop-filter:blur(2px);z-index:60}
.lx-drawer{position:fixed;top:0;right:0;bottom:0;width:min(480px,100vw);background:var(--lx-surface);border-left:1px solid var(--lx-border);box-shadow:var(--lx-shadow-lg);z-index:61;display:flex;flex-direction:column}
.lx-drawer-head{padding:18px 20px 14px;border-bottom:1px solid var(--lx-border-soft)}
.lx-drawer-body{flex:1;overflow-y:auto;padding:18px 20px}
.lx-drawer-foot{padding:14px 20px;border-top:1px solid var(--lx-border-soft);display:flex;gap:8px}
.lx-d-subj{font-size:19px;font-weight:800;line-height:1.3;letter-spacing:-.01em;margin:10px 0 0}
.lx-sec-title{font-size:10.5px;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:var(--lx-faint);margin:0 0 8px}
.lx-sender-card{display:flex;gap:12px;align-items:center;padding:12px;border-radius:12px;background:var(--lx-surface-2);border:1px solid var(--lx-border-soft);margin-bottom:16px}
.lx-contact{display:inline-flex;align-items:center;gap:5px;font-size:12px;font-weight:600;color:var(--lx-accent);text-decoration:none}
.lx-contact svg{width:13px;height:13px}
.lx-meta{display:grid;grid-template-columns:1fr 1fr;gap:1px;background:var(--lx-border-soft);border:1px solid var(--lx-border-soft);border-radius:12px;overflow:hidden;margin-bottom:16px}
.lx-meta div{background:var(--lx-surface);padding:10px 12px}
.lx-meta dt{font-size:11px;color:var(--lx-faint);font-weight:600}
.lx-meta dd{margin:2px 0 0;font-size:13px;font-weight:650;color:var(--lx-sub)}
.lx-quote{font-size:13.5px;line-height:1.65;color:var(--lx-sub);padding:12px 14px;border-left:3px solid var(--lx-border);background:var(--lx-surface-2);border-radius:0 10px 10px 0;margin-bottom:16px;white-space:pre-wrap}
.lx-steps{display:flex;flex-wrap:wrap;gap:6px}
.lx-step{display:inline-flex;align-items:center;gap:6px;height:32px;padding:0 12px;border-radius:9px;border:1px solid var(--lx-border);background:var(--lx-surface);font-size:12.5px;font-weight:650;color:var(--lx-sub)}
.lx-step:hover:not(:disabled){border-color:var(--lx-accent);color:var(--lx-accent)}
.lx-step:disabled{opacity:.5;cursor:not-allowed}
.lx-step.is-current{background:var(--lx-accent-soft);border-color:var(--lx-accent);color:var(--lx-accent)}
.lx-step.is-next{background:var(--lx-accent);border-color:var(--lx-accent);color:#fff}

.lx-tr{transition:transform .24s cubic-bezier(.2,.8,.2,1),opacity .2s ease}
.lx-off{transform:translateX(100%)}
.lx-fade{opacity:0}

/* Bulk bar */
.lx-bulk{position:fixed;left:50%;bottom:22px;transform:translateX(-50%);z-index:50;display:flex;align-items:center;gap:8px;padding:8px 8px 8px 16px;border-radius:14px;background:#0f172a;color:#fff;box-shadow:var(--lx-shadow-lg);max-width:calc(100vw - 32px);overflow-x:auto}
.dark .lx-bulk{background:#334155}
.lx-bulk-count{font-size:13px;font-weight:700;white-space:nowrap;padding-right:8px;border-right:1px solid rgba(255,255,255,.15)}
.lx-bulk select{height:34px;border-radius:9px;border:1px solid rgba(255,255,255,.18);background:rgba(255,255,255,.08);color:#fff;font-size:12.5px;padding:0 10px}
.lx-bulk select option{color:#0f172a}
.lx-bulk-go{height:34px;padding:0 14px;border-radius:9px;border:0;background:var(--lx-accent);color:#fff;font-size:12.5px;font-weight:700;white-space:nowrap}
.lx-bulk-x{width:34px;height:34px;border-radius:9px;border:0;background:transparent;color:rgba(255,255,255,.7)}
.lx-bulk-x:hover{background:rgba(255,255,255,.1);color:#fff}

/* Shortcut sheet */
.lx-help{position:fixed;inset:0;z-index:70;display:flex;align-items:center;justify-content:center;padding:16px;background:rgba(15,23,42,.45)}
.lx-help-card{width:min(420px,100%);padding:20px}
.lx-help-row{display:flex;justify-content:space-between;align-items:center;padding:7px 0;font-size:13px;color:var(--lx-sub);border-bottom:1px solid var(--lx-border-soft)}
.lx-help-row:last-child{border-bottom:0}

/* ═══ Letter detail page ═════════════════════════════════════════════════ */
.lx-back{display:inline-flex;align-items:center;gap:6px;font-size:12.5px;font-weight:650;color:var(--lx-muted);text-decoration:none;margin-bottom:12px}
.lx-back:hover{color:var(--lx-accent)}
.lx-back svg{width:15px;height:15px}
.lx-hero{padding:22px 24px;margin-bottom:16px}
.lx-hero-top{display:flex;flex-wrap:wrap;align-items:center;gap:8px}
.lx-hero-acts{margin-left:auto;display:flex;gap:8px;flex-wrap:wrap}
.lx-h1{font-size:24px;line-height:1.25;font-weight:800;letter-spacing:-.02em;margin:12px 0 14px}
.lx-byline{display:flex;align-items:center;gap:12px;flex-wrap:wrap}
.lx-byline-meta{font-size:12.5px;color:var(--lx-muted)}
.lx-byline-meta strong{color:var(--lx-text);font-size:14px}
.lx-copy{border:0;background:transparent;color:var(--lx-faint);padding:2px;border-radius:5px;display:inline-flex}
.lx-copy:hover{color:var(--lx-accent);background:var(--lx-accent-soft)}
.lx-copy svg{width:13px;height:13px}
.lx-flowrow{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:20px;align-items:center;margin-top:20px;padding-top:18px;border-top:1px solid var(--lx-border-soft)}
@media (max-width:760px){.lx-flowrow{grid-template-columns:1fr}}
.lx-flow{display:flex;align-items:flex-start}
.lx-flow-step{flex:1;position:relative;text-align:center;min-width:0}
.lx-flow-step::before{content:"";position:absolute;top:13px;left:calc(-50% + 16px);right:calc(50% + 16px);height:2px;background:var(--lx-border)}
.lx-flow-step:first-child::before{display:none}
.lx-flow-step.done::before,.lx-flow-step.now::before{background:var(--lx-accent)}
.lx-flow-dot{width:28px;height:28px;border-radius:99px;margin:0 auto;display:flex;align-items:center;justify-content:center;border:2px solid var(--lx-border);background:var(--lx-surface);color:var(--lx-faint);font-size:11px;font-weight:800;position:relative;z-index:1}
.lx-flow-dot svg{width:14px;height:14px}
.lx-flow-step.done .lx-flow-dot{background:var(--lx-accent);border-color:var(--lx-accent);color:#fff}
.lx-flow-step.now .lx-flow-dot{border-color:var(--lx-accent);color:var(--lx-accent);box-shadow:0 0 0 4px var(--lx-accent-soft)}
.lx-flow-step.bad .lx-flow-dot{background:#ef4444;border-color:#ef4444;color:#fff}
.lx-flow-label{font-size:12px;font-weight:700;margin-top:7px;color:var(--lx-sub)}
.lx-flow-step:not(.done):not(.now):not(.bad) .lx-flow-label{color:var(--lx-faint);font-weight:600}
.lx-flow-date{font-size:11px;color:var(--lx-faint);margin-top:1px}
.lx-ring{display:flex;align-items:center;gap:12px;padding:10px 14px;border-radius:14px;background:var(--lx-surface-2);border:1px solid var(--lx-border-soft)}
.lx-ring-t{font-size:11px;color:var(--lx-faint);font-weight:600}
.lx-ring-v{font-size:16px;font-weight:800;letter-spacing:-.01em}

.lx-detail{display:grid;grid-template-columns:minmax(0,1fr) 340px;gap:16px;align-items:start}
@media (max-width:1180px){.lx-detail{grid-template-columns:1fr}}
.lx-aside{display:flex;flex-direction:column;gap:16px;position:sticky;top:12px}
@media (max-width:1180px){.lx-aside{position:static}}
.lx-pad{padding:18px 20px}
.lx-card-h{display:flex;align-items:center;justify-content:space-between;gap:8px;margin-bottom:12px}
.lx-card-h h3{font-size:13.5px;font-weight:750;margin:0;display:flex;align-items:center;gap:8px}
.lx-card-h h3 svg{width:16px;height:16px;color:var(--lx-faint)}
.lx-body-text{font-size:14.5px;line-height:1.75;color:var(--lx-sub);white-space:pre-wrap;margin:0}
.lx-alert{display:flex;gap:10px;align-items:flex-start;padding:11px 14px;border-radius:12px;font-size:13px;margin-bottom:14px}
.lx-alert svg{width:17px;height:17px;flex-shrink:0;margin-top:1px}
.lx-alert.red{background:var(--lx-red-soft);color:var(--lx-red)}
.lx-alert.amber{background:var(--lx-amber-soft);color:var(--lx-amber)}
.lx-alert a{color:inherit;font-weight:700}

.lx-files{display:grid;grid-template-columns:repeat(auto-fill,minmax(180px,1fr));gap:10px;margin-top:16px}
.lx-file{display:flex;flex-direction:column;border:1px solid var(--lx-border);border-radius:12px;overflow:hidden;text-decoration:none;color:inherit;transition:all .15s;background:var(--lx-surface)}
.lx-file:hover{border-color:var(--lx-accent);transform:translateY(-1px);box-shadow:var(--lx-shadow)}
.lx-file-thumb{height:96px;background:var(--lx-surface-3);display:flex;align-items:center;justify-content:center;overflow:hidden}
.lx-file-thumb img{width:100%;height:100%;object-fit:cover}
.lx-file-thumb svg{width:34px;height:34px}
.lx-file-name{padding:8px 10px;font-size:12.5px;font-weight:650;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.lx-file-type{padding:0 10px 9px;font-size:11px;color:var(--lx-faint);text-transform:uppercase;font-weight:700}

.lx-tabs{display:flex;gap:2px;padding:0 12px;border-bottom:1px solid var(--lx-border-soft);overflow-x:auto}
.lx-tab{display:inline-flex;align-items:center;gap:7px;padding:13px 12px;border:0;background:transparent;font-size:13px;font-weight:650;color:var(--lx-muted);border-bottom:2px solid transparent;margin-bottom:-1px;white-space:nowrap}
.lx-tab:hover{color:var(--lx-text)}
.lx-tab.is-on{color:var(--lx-accent);border-bottom-color:var(--lx-accent)}
.lx-tab-n{font-size:10.5px;font-weight:800;padding:1px 7px;border-radius:99px;background:var(--lx-surface-3);color:var(--lx-muted)}
.lx-tab.is-on .lx-tab-n{background:var(--lx-accent-soft);color:var(--lx-accent)}
.lx-tabpane{padding:18px 20px}

.lx-response{border:1px solid color-mix(in srgb,#6366f1 25%,var(--lx-border));background:color-mix(in srgb,#6366f1 5%,var(--lx-surface));border-radius:14px;padding:14px 16px;margin-bottom:16px}
.lx-qr{display:flex;flex-wrap:wrap;gap:6px;margin-bottom:10px}
.lx-qr button{display:inline-flex;align-items:center;gap:6px;height:30px;padding:0 12px;border-radius:99px;border:1px solid var(--lx-border);background:var(--lx-surface);font-size:12px;font-weight:650;color:var(--lx-sub);transition:all .12s}
.lx-qr button:hover{border-color:var(--lx-accent);color:var(--lx-accent);background:var(--lx-accent-soft)}
.lx-qr .lx-dot{width:7px;height:7px}
.lx-editor{border:1px solid var(--lx-border);border-radius:14px;overflow:hidden;background:var(--lx-surface);transition:border-color .15s,box-shadow .15s}
.lx-editor:focus-within{border-color:var(--lx-accent);box-shadow:0 0 0 3px var(--lx-accent-soft)}
.lx-editor-bar{display:flex;align-items:center;gap:8px;padding:8px 10px;border-bottom:1px solid var(--lx-border-soft);background:var(--lx-surface-2);flex-wrap:wrap}
.lx-editor textarea{display:block;width:100%;min-height:220px;padding:14px 16px;border:0;outline:none;resize:vertical;background:transparent;color:var(--lx-text);font-size:14px;line-height:1.7}
.lx-editor-foot{display:flex;align-items:center;justify-content:space-between;gap:8px;padding:8px 12px;border-top:1px solid var(--lx-border-soft);font-size:11.5px;color:var(--lx-faint);flex-wrap:wrap}
.lx-input{width:100%;height:38px;padding:0 12px;border-radius:10px;border:1px solid var(--lx-border);background:var(--lx-surface);color:var(--lx-text);font-size:13px;outline:none}
.lx-input:focus{border-color:var(--lx-accent);box-shadow:0 0 0 3px var(--lx-accent-soft)}
textarea.lx-input{height:auto;padding:10px 12px;line-height:1.55;resize:vertical}

.lx-note{display:flex;gap:10px;margin-bottom:14px}
.lx-note-b{flex:1;min-width:0;background:var(--lx-surface-2);border:1px solid var(--lx-border-soft);border-radius:4px 14px 14px 14px;padding:10px 12px}
.lx-note-h{display:flex;justify-content:space-between;gap:8px;font-size:12px;margin-bottom:3px}
.lx-note-h strong{color:var(--lx-text)}
.lx-note-h span{color:var(--lx-faint)}
.lx-note-t{font-size:13.5px;line-height:1.6;color:var(--lx-sub);white-space:pre-wrap;word-break:break-word}
.lx-del{border:0;background:transparent;color:var(--lx-faint);font-size:11.5px;font-weight:600;padding:2px 4px;margin-top:2px}
.lx-del:hover{color:var(--lx-red)}

.lx-tl{position:relative}
.lx-tl-i{display:flex;gap:12px;position:relative;padding-bottom:16px}
.lx-tl-i::before{content:"";position:absolute;left:15px;top:32px;bottom:0;width:2px;background:var(--lx-border-soft)}
.lx-tl-i:last-child::before{display:none}
.lx-tl-ico{width:32px;height:32px;border-radius:99px;display:flex;align-items:center;justify-content:center;flex-shrink:0}
.lx-tl-ico svg{width:15px;height:15px}
.lx-tl-t{font-size:13px;font-weight:650;color:var(--lx-text);display:flex;align-items:center;gap:6px;flex-wrap:wrap}
.lx-tl-s{font-size:11.5px;color:var(--lx-faint);margin-top:2px}
.lx-tl-i.is-view .lx-tl-t{color:var(--lx-faint);font-weight:550}

.lx-opts{display:grid;grid-template-columns:1fr 1fr;gap:6px;margin-bottom:12px}
.lx-opt{display:flex;align-items:center;gap:8px;padding:9px 10px;border-radius:10px;border:1px solid var(--lx-border);background:var(--lx-surface);font-size:12.5px;font-weight:650;color:var(--lx-sub);text-align:left;transition:all .12s}
.lx-opt:hover:not(:disabled){border-color:var(--lx-accent)}
.lx-opt.is-on{border-color:var(--lx-accent);background:var(--lx-accent-soft);color:var(--lx-accent);box-shadow:inset 0 0 0 1px var(--lx-accent)}
.lx-opt:disabled{opacity:.45;cursor:not-allowed}
.lx-opt .lx-dot{width:8px;height:8px}
.lx-opt small{margin-left:auto;font-size:10px;font-weight:700;color:var(--lx-faint)}
.lx-sugg{display:flex;flex-direction:column;gap:5px;margin-bottom:10px}
.lx-sugg button{text-align:left;font-size:12px;line-height:1.45;padding:8px 10px;border-radius:9px;border:1px dashed var(--lx-border);background:transparent;color:var(--lx-muted)}
.lx-sugg button:hover,.lx-sugg button.is-on{border-style:solid;border-color:var(--lx-accent);color:var(--lx-text);background:var(--lx-accent-soft)}
.lx-hint{font-size:11.5px;color:var(--lx-amber);display:flex;gap:6px;align-items:flex-start;margin:8px 0 0}
.lx-hint svg{width:14px;height:14px;flex-shrink:0;margin-top:1px}

.lx-kv{display:flex;justify-content:space-between;gap:12px;padding:9px 0;border-bottom:1px solid var(--lx-border-soft);font-size:13px}
.lx-kv:last-child{border-bottom:0}
.lx-kv span:first-child{color:var(--lx-muted)}
.lx-kv span:last-child,.lx-kv a{color:var(--lx-text);font-weight:600;text-align:right;min-width:0;overflow-wrap:anywhere}
.lx-kv a{color:var(--lx-accent);text-decoration:none}
.lx-person{display:flex;align-items:center;gap:10px}
.lx-watch{display:inline-flex;align-items:center;gap:6px;height:28px;padding:0 4px 0 4px;border-radius:99px;background:var(--lx-surface-3);font-size:12px;font-weight:600;color:var(--lx-sub)}
.lx-watch .lx-mini-ava{width:20px;height:20px;font-size:9px}
.lx-watch button{border:0;background:transparent;color:var(--lx-faint);width:20px;height:20px;border-radius:99px}
.lx-watch button:hover{color:var(--lx-red)}
.lx-row2{display:flex;gap:8px}
.lx-btn-sm{height:34px;padding:0 12px;font-size:12.5px}
.lx-btn-block{width:100%;justify-content:center}

/* ═══ Log-a-letter form ══════════════════════════════════════════════════ */
.lx-sec{padding:20px 22px}
.lx-sec-h{display:flex;gap:12px;align-items:flex-start;margin-bottom:16px}
.lx-sec-n{width:28px;height:28px;border-radius:9px;background:var(--lx-accent-soft);color:var(--lx-accent);font-size:12.5px;font-weight:800;display:flex;align-items:center;justify-content:center;flex-shrink:0}
.lx-sec-n.ok{background:var(--lx-accent);color:#fff}
.lx-sec-h h2{font-size:15px;font-weight:750;margin:3px 0 0}
.lx-sec-h p{font-size:12.5px;color:var(--lx-muted);margin:2px 0 0}
.lx-fgrid{display:grid;grid-template-columns:1fr 1fr;gap:14px}
@media (max-width:700px){.lx-fgrid{grid-template-columns:1fr}}
.lx-span2{grid-column:1/-1}
.lx-label{display:flex;justify-content:space-between;align-items:baseline;font-size:12.5px;font-weight:650;color:var(--lx-sub);margin-bottom:6px}
.lx-label em{font-style:normal;color:var(--lx-red);margin-left:2px}
.lx-label small{font-weight:500;color:var(--lx-faint);font-size:11.5px}
.lx-input-lg{height:46px;font-size:15px;font-weight:600}
.lx-err{font-size:12px;color:var(--lx-red);margin:5px 0 0;font-weight:600}
.lx-input.is-err{border-color:var(--lx-red)}
.lx-types{display:grid;grid-template-columns:repeat(3,1fr);gap:8px;margin-bottom:16px}
@media (max-width:600px){.lx-types{grid-template-columns:1fr}}
.lx-type{display:flex;gap:10px;align-items:flex-start;padding:12px;border-radius:12px;border:1px solid var(--lx-border);background:var(--lx-surface);text-align:left;transition:all .12s}
.lx-type:hover{border-color:color-mix(in srgb,var(--lx-accent) 45%,var(--lx-border))}
.lx-type.is-on{border-color:var(--lx-accent);background:var(--lx-accent-soft);box-shadow:inset 0 0 0 1px var(--lx-accent)}
.lx-type svg{width:20px;height:20px;color:var(--lx-faint);flex-shrink:0;margin-top:1px}
.lx-type.is-on svg{color:var(--lx-accent)}
.lx-type b{display:block;font-size:13.5px;color:var(--lx-text)}
.lx-type span{display:block;font-size:11.5px;color:var(--lx-muted);margin-top:1px}
.lx-chipset{display:flex;flex-wrap:wrap;gap:6px}
.lx-cchip{display:inline-flex;align-items:center;gap:6px;height:32px;padding:0 12px;border-radius:99px;border:1px solid var(--lx-border);background:var(--lx-surface);font-size:12.5px;font-weight:600;color:var(--lx-sub);transition:all .12s}
.lx-cchip:hover:not(:disabled){border-color:color-mix(in srgb,var(--lx-accent) 45%,var(--lx-border))}
.lx-cchip.is-on{border-color:var(--lx-accent);background:var(--lx-accent-soft);color:var(--lx-accent)}
.lx-cchip:disabled{opacity:.45;cursor:not-allowed}
.lx-cchip .lx-dot{width:7px;height:7px}
.lx-quick{display:flex;gap:4px;margin-top:6px}
.lx-quick button{border:0;background:var(--lx-surface-3);color:var(--lx-muted);font-size:11.5px;font-weight:650;padding:3px 9px;border-radius:99px}
.lx-quick button:hover,.lx-quick button.is-on{background:var(--lx-accent-soft);color:var(--lx-accent)}
.lx-smart{display:flex;align-items:center;gap:10px;flex-wrap:wrap;padding:10px 12px;border-radius:12px;background:color-mix(in srgb,#6366f1 8%,var(--lx-surface));border:1px solid color-mix(in srgb,#6366f1 25%,var(--lx-border));font-size:12.5px;color:var(--lx-sub);margin-top:10px}
.lx-smart svg{width:16px;height:16px;color:#6366f1;flex-shrink:0}
.lx-smart.teal{background:color-mix(in srgb,#0d9488 8%,var(--lx-surface));border-color:color-mix(in srgb,#0d9488 25%,var(--lx-border))}
.lx-smart.teal svg{color:#0d9488}
.lx-smart.amber{background:var(--lx-amber-soft);border-color:color-mix(in srgb,#f59e0b 35%,var(--lx-border))}
.lx-smart.amber svg{color:#f59e0b}
.lx-smart-act{margin-left:auto;display:flex;gap:6px}
.lx-smart-act button,.lx-smart-act a{height:28px;padding:0 11px;border-radius:8px;border:1px solid var(--lx-border);background:var(--lx-surface);font-size:12px;font-weight:700;color:var(--lx-sub);text-decoration:none;display:inline-flex;align-items:center}
.lx-smart-act .go{background:var(--lx-accent);border-color:var(--lx-accent);color:#fff}
.lx-ac{position:relative}
.lx-ac-list{position:absolute;left:0;right:0;top:calc(100% + 4px);z-index:30;background:var(--lx-surface);border:1px solid var(--lx-border);border-radius:12px;box-shadow:var(--lx-shadow-lg);padding:4px;max-height:280px;overflow-y:auto}
.lx-ac-item{display:flex;align-items:center;gap:10px;width:100%;padding:8px 10px;border:0;border-radius:8px;background:transparent;text-align:left;color:var(--lx-text)}
.lx-ac-item:hover,.lx-ac-item.is-hl{background:var(--lx-surface-3)}
.lx-ac-item b{font-size:13px;font-weight:650;display:block}
.lx-ac-item span{font-size:11.5px;color:var(--lx-muted)}
.lx-ac-head{font-size:10.5px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:var(--lx-faint);padding:6px 10px 4px}
.lx-ac-clear{position:absolute;right:8px;top:50%;transform:translateY(-50%);border:0;background:transparent;color:var(--lx-faint);width:24px;height:24px;border-radius:6px}
.lx-ac-clear:hover{background:var(--lx-surface-3);color:var(--lx-text)}
.lx-switch{display:flex;align-items:center;gap:12px;padding:12px;border-radius:12px;border:1px solid var(--lx-border);cursor:pointer;user-select:none}
.lx-switch.is-on{border-color:color-mix(in srgb,var(--lx-red) 40%,var(--lx-border));background:var(--lx-red-soft)}
.lx-switch-t{width:38px;height:22px;border-radius:99px;background:var(--lx-surface-3);position:relative;flex-shrink:0;transition:background .15s}
.lx-switch-t::after{content:"";position:absolute;top:3px;left:3px;width:16px;height:16px;border-radius:99px;background:#fff;box-shadow:0 1px 2px rgba(0,0,0,.25);transition:transform .15s}
.lx-switch.is-on .lx-switch-t{background:var(--lx-red)}
.lx-switch.is-on .lx-switch-t::after{transform:translateX(16px)}
.lx-switch b{display:block;font-size:13px}
.lx-switch span{display:block;font-size:11.5px;color:var(--lx-muted)}
.lx-drop{border:2px dashed var(--lx-border);border-radius:14px;padding:22px;text-align:center;cursor:pointer;transition:all .15s;background:var(--lx-surface-2)}
.lx-drop:hover,.lx-drop.is-over{border-color:var(--lx-accent);background:var(--lx-accent-soft)}
.lx-drop svg{display:block;width:28px;height:28px;color:var(--lx-accent);margin:0 auto 6px}
.lx-drop b{font-size:13.5px;display:block}
.lx-drop span{font-size:12px;color:var(--lx-muted)}
.lx-flist{display:grid;grid-template-columns:repeat(auto-fill,minmax(150px,1fr));gap:8px;margin-top:10px}
.lx-fitem{position:relative;border:1px solid var(--lx-border);border-radius:12px;overflow:hidden;background:var(--lx-surface)}
.lx-fitem .lx-file-thumb{height:80px}
.lx-fitem .lx-file-name{font-size:12px;padding:6px 8px 0}
.lx-fitem .lx-file-type{padding:0 8px 7px;text-transform:none;font-weight:600}
.lx-fitem-x{position:absolute;top:6px;right:6px;width:24px;height:24px;border-radius:99px;border:0;background:rgba(15,23,42,.7);color:#fff;font-size:12px}
.lx-preview-card{border:1px solid var(--lx-border-soft);border-radius:12px;padding:12px;background:var(--lx-surface-2)}
.lx-sms{background:#e7f8ee;color:#14532d;border-radius:14px 14px 14px 4px;padding:10px 12px;font-size:12.5px;line-height:1.5;position:relative}
.dark .lx-sms{background:rgba(16,185,129,.16);color:#bbf7d0}
.lx-sms-meta{font-size:11px;color:var(--lx-faint);margin-top:5px;display:flex;justify-content:space-between}
.lx-check-row{display:flex;align-items:center;gap:9px;font-size:12.5px;padding:5px 0;color:var(--lx-muted)}
.lx-check-row i{width:18px;height:18px;border-radius:99px;border:1.5px solid var(--lx-border);display:flex;align-items:center;justify-content:center;flex-shrink:0;font-style:normal;font-size:10px;font-weight:900;color:transparent}
.lx-check-row.ok{color:var(--lx-text)}
.lx-check-row.ok i{background:var(--lx-accent);border-color:var(--lx-accent);color:#fff}
.lx-progress{height:6px;border-radius:99px;background:var(--lx-surface-3);overflow:hidden;margin:4px 0 10px}
.lx-progress span{display:block;height:100%;background:var(--lx-accent);border-radius:99px;transition:width .25s}
.lx-after{display:flex;flex-direction:column;gap:4px;margin:12px 0}
.lx-after label{display:flex;align-items:center;gap:8px;font-size:12.5px;color:var(--lx-sub);cursor:pointer}
.lx-after input{accent-color:var(--lx-accent)}
.lx-errbox{padding:12px 16px;border-radius:12px;background:var(--lx-red-soft);color:var(--lx-red);font-size:13px;margin-bottom:16px;border:1px solid color-mix(in srgb,var(--lx-red) 25%,transparent)}
.lx-errbox ul{margin:6px 0 0;padding-left:18px}

</style>
@endpush
@endonce
