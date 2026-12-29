{{-- Alumni portal design: shared by the portal layout and the sign-in pages. --}}
<style>
:root{
  --ap-bg:#f6f7f5;--ap-surface:#fff;--ap-surface-2:#f8faf9;--ap-line:#e7ebe8;--ap-line-soft:#f0f3f1;
  --ap-text:#0f1a14;--ap-sub:#3d4a43;--ap-muted:#6b7770;--ap-faint:#9aa59f;
  --ap-brand:#047857;--ap-brand-2:#059669;--ap-brand-soft:#e7f6ef;--ap-brand-ink:#065f46;
  --ap-gold:#b7791f;--ap-gold-soft:#fdf5e6;--ap-red:#c2410c;--ap-red-soft:#fff1eb;--ap-blue:#1d4ed8;--ap-blue-soft:#eef3ff;
  --ap-shadow:0 1px 2px rgba(16,24,20,.04),0 4px 14px -6px rgba(16,24,20,.08);
}
*{-webkit-tap-highlight-color:transparent}
body.ap{font-family:'Inter',system-ui,sans-serif;background:var(--ap-bg);color:var(--ap-text);min-height:100vh;display:flex;flex-direction:column}
[x-cloak]{display:none!important}
.ap svg{flex-shrink:0}
.ap-wrap{width:100%;max-width:1080px;margin:0 auto;padding-left:16px;padding-right:16px}
@media (min-width:640px){.ap-wrap{padding-left:24px;padding-right:24px}}
.ap-main{flex:1;padding-top:22px;padding-bottom:40px;display:flex;flex-direction:column;gap:18px}

/* header */
.ap-top{position:sticky;top:0;z-index:40;background:rgba(255,255,255,.92);backdrop-filter:saturate(1.4) blur(10px);border-bottom:1px solid var(--ap-line)}
.ap-top-in{height:60px;display:flex;align-items:center;justify-content:space-between;gap:16px}
.ap-brand{display:flex;align-items:center;gap:11px;min-width:0}
.ap-mark{width:36px;height:36px;border-radius:11px;background:linear-gradient(135deg,#047857,#0d9488);color:#fff;display:flex;align-items:center;justify-content:center;font-weight:900;font-size:15px;flex-shrink:0;box-shadow:0 4px 12px -4px rgba(4,120,87,.5)}
.ap-brand-n{display:block;font-size:14px;font-weight:800;letter-spacing:-.01em;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:56vw}
.ap-brand-s{display:block;font-size:11px;font-weight:600;color:var(--ap-brand);margin-top:-1px;letter-spacing:.02em}
.ap-me{display:flex;align-items:center;gap:9px;padding:4px 8px 4px 4px;border-radius:12px;border:1px solid transparent;background:none;cursor:pointer}
.ap-me:hover{background:var(--ap-surface-2);border-color:var(--ap-line)}
.ap-me-av{--h:150;width:34px;height:34px;border-radius:10px;display:inline-flex;align-items:center;justify-content:center;font-size:12px;font-weight:800;color:#fff;background:hsl(var(--h) 55% 40%);flex-shrink:0}
.ap-pop{position:absolute;right:0;top:calc(100% + 6px);width:190px;background:#fff;border:1px solid var(--ap-line);border-radius:14px;box-shadow:0 18px 40px -16px rgba(16,24,20,.25);padding:6px;z-index:50}
.ap-pop a,.ap-pop button{display:block;width:100%;text-align:left;padding:9px 11px;border-radius:9px;font-size:13.5px;font-weight:500;color:var(--ap-sub);background:none;border:0;cursor:pointer}
.ap-pop a:hover,.ap-pop button:hover{background:var(--ap-surface-2);color:var(--ap-text)}
.ap-pop form{border-top:1px solid var(--ap-line-soft);margin-top:4px;padding-top:4px}
.ap-burger{width:40px;height:40px;border-radius:11px;display:flex;align-items:center;justify-content:center;border:1px solid var(--ap-line);background:#fff;color:var(--ap-sub)}
.ap-burger svg{width:20px;height:20px}
.ap-tabs{border-top:1px solid var(--ap-line-soft)}
.ap-tabs-in{display:flex;gap:2px;overflow-x:auto;scrollbar-width:none}
.ap-tabs-in::-webkit-scrollbar{display:none}
.ap-tabs a{display:inline-flex;align-items:center;gap:7px;padding:11px 11px 10px;font-size:13.5px;font-weight:600;color:var(--ap-muted);border-bottom:2px solid transparent;white-space:nowrap}
.ap-tabs a svg{width:17px;height:17px}
.ap-tabs a:hover{color:var(--ap-text)}
.ap-tabs a.on{color:var(--ap-brand-ink);border-bottom-color:var(--ap-brand)}
.ap-tabs a b,.ap-sheet-a b{font-size:10.5px;font-weight:800;min-width:18px;height:18px;padding:0 5px;border-radius:99px;background:var(--ap-red);color:#fff;display:inline-flex;align-items:center;justify-content:center}
.ap-sheet{border-top:1px solid var(--ap-line);background:#fff;padding:14px 16px 16px;box-shadow:0 20px 30px -20px rgba(16,24,20,.3)}
.ap-sheet-a{display:flex;align-items:center;gap:10px;padding:11px 12px;border-radius:12px;font-size:14px;font-weight:600;color:var(--ap-sub);background:var(--ap-surface-2);border:1px solid var(--ap-line-soft)}
.ap-sheet-a svg{width:18px;height:18px;color:var(--ap-muted)}
.ap-sheet-a.on{background:var(--ap-brand-soft);color:var(--ap-brand-ink);border-color:transparent}
.ap-sheet-a.on svg{color:var(--ap-brand)}
.ap-foot{display:flex;justify-content:space-between;gap:8px 20px;flex-wrap:wrap;font-size:12px;color:var(--ap-faint);padding-top:18px;padding-bottom:28px;border-top:1px solid var(--ap-line)}
.ap-foot a{color:var(--ap-brand);font-weight:600}

/* flash */
.ap-flash{display:flex;gap:10px;align-items:flex-start;padding:12px 14px;border-radius:14px;font-size:13.5px;font-weight:500;border:1px solid}
.ap-flash svg{width:18px;height:18px;margin-top:1px}
.ap-flash-ok{background:var(--ap-brand-soft);color:var(--ap-brand-ink);border-color:#bfe6d4}
.ap-flash-warn{background:var(--ap-gold-soft);color:#8a5a12;border-color:#f3dfb5}
.ap-flash-bad{background:var(--ap-red-soft);color:var(--ap-red);border-color:#fbd0bd}
.ap-flash-info{background:var(--ap-blue-soft);color:var(--ap-blue);border-color:#d3defc}

/* page head */
.ap-ph{display:flex;align-items:flex-end;justify-content:space-between;gap:14px;flex-wrap:wrap}
.ap-eyebrow{font-size:11.5px;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:var(--ap-brand)}
.ap-eyebrow a:hover{text-decoration:underline}
.ap-h1{font-size:26px;line-height:1.15;font-weight:900;letter-spacing:-.025em;margin-top:3px}
@media (min-width:640px){.ap-h1{font-size:30px}}
.ap-lede{font-size:14px;color:var(--ap-muted);margin-top:5px;max-width:620px;line-height:1.55}

/* cards */
.ap-card,.card{background:var(--ap-surface);border:1px solid var(--ap-line);border-radius:18px;box-shadow:var(--ap-shadow)}
.card{padding:20px}
.ap-card-h{display:flex;align-items:flex-start;justify-content:space-between;gap:12px;padding:18px 20px 0}
.ap-card-t{font-size:15px;font-weight:800;letter-spacing:-.01em}
.ap-card-s{font-size:12.5px;color:var(--ap-muted);margin-top:2px}
.ap-card-b{padding:14px 20px 20px}
.ap-link{font-size:12.5px;font-weight:700;color:var(--ap-brand);white-space:nowrap}
.ap-link:hover{text-decoration:underline}
.ap-row{display:flex;align-items:center;gap:12px;padding:11px 0}
.ap-row+.ap-row{border-top:1px solid var(--ap-line-soft)}
.ap-av{--h:150;width:40px;height:40px;border-radius:12px;display:inline-flex;align-items:center;justify-content:center;font-size:13px;font-weight:800;color:#fff;background:hsl(var(--h) 55% 40%);flex-shrink:0;object-fit:cover}
.ap-av.lg{width:56px;height:56px;border-radius:16px;font-size:18px}
.ap-av.xl{width:84px;height:84px;border-radius:22px;font-size:26px}
.ap-name{font-size:14px;font-weight:700;color:var(--ap-text)}
.ap-meta{font-size:12.5px;color:var(--ap-muted)}
.ap-empty{text-align:center;padding:38px 20px;color:var(--ap-muted);font-size:13.5px}
.ap-empty b{display:block;color:var(--ap-text);font-size:15px;margin-bottom:4px}
.ap-empty-ic{width:48px;height:48px;border-radius:14px;background:var(--ap-brand-soft);color:var(--ap-brand);display:flex;align-items:center;justify-content:center;margin:0 auto 12px}
.ap-empty-ic svg{width:24px;height:24px}

/* pills */
.ap-pill{display:inline-flex;align-items:center;gap:5px;font-size:11.5px;font-weight:700;padding:3px 9px;border-radius:99px;white-space:nowrap}
.ap-pill.ok{background:var(--ap-brand-soft);color:var(--ap-brand-ink)}
.ap-pill.warn{background:var(--ap-gold-soft);color:#8a5a12}
.ap-pill.bad{background:var(--ap-red-soft);color:var(--ap-red)}
.ap-pill.mute{background:#eef1ef;color:var(--ap-muted)}
.ap-pill.blue{background:var(--ap-blue-soft);color:var(--ap-blue)}

/* buttons */
.ap-btn,.btn-primary,.btn-secondary{display:inline-flex;align-items:center;justify-content:center;gap:8px;height:42px;padding:0 18px;border-radius:12px;font-size:14px;font-weight:700;cursor:pointer;border:1px solid transparent;transition:background .12s,box-shadow .12s,transform .05s;white-space:nowrap;font-family:inherit}
.ap-btn:active,.btn-primary:active{transform:translateY(1px)}
.ap-btn svg,.btn-primary svg{width:17px;height:17px}
.ap-btn-primary,.btn-primary{background:var(--ap-brand);color:#fff;box-shadow:0 6px 16px -8px rgba(4,120,87,.7)}
.ap-btn-primary:hover,.btn-primary:hover{background:#065f46}
.ap-btn-ghost,.btn-secondary{background:#fff;color:var(--ap-sub);border-color:var(--ap-line)}
.ap-btn-ghost:hover,.btn-secondary:hover{border-color:#cfd8d3;color:var(--ap-text)}
.ap-btn-sm{height:34px;padding:0 13px;font-size:13px;border-radius:10px}
.ap-btn-wa{background:#1fa855;color:#fff}
.ap-btn-wa:hover{background:#178c46}
.ap-btn[disabled],.btn-primary[disabled]{opacity:.5;cursor:not-allowed;box-shadow:none}
.ap-btn-text{background:none;border:0;font-size:13px;font-weight:600;color:var(--ap-muted);cursor:pointer;padding:4px 2px;font-family:inherit}
.ap-btn-text:hover{color:var(--ap-text)}
.ap-btn-text.danger:hover{color:var(--ap-red)}

/* form */
.ap-label,.label{display:block;font-size:12.5px;font-weight:700;color:var(--ap-sub);margin-bottom:6px}
.ap-label small,.label small{font-weight:500;color:var(--ap-faint)}
.ap-field,.field{width:100%;height:44px;padding:0 14px;border:1px solid #dde3df;border-radius:12px;font-size:14.5px;outline:none;background:#fff;color:var(--ap-text);transition:border-color .12s,box-shadow .12s;font-family:inherit}
textarea.ap-field,textarea.field{height:auto;padding:11px 14px;line-height:1.5}
.ap-field:focus,.field:focus{border-color:var(--ap-brand-2);box-shadow:0 0 0 4px rgba(5,150,105,.12)}
.ap-field.is-error,.field.is-error{border-color:#ef4444;background:#fffafa}
.ap-help{font-size:12px;color:var(--ap-faint);margin-top:5px;line-height:1.5}
.ap-err{font-size:12px;color:#dc2626;margin-top:5px;font-weight:500}
.ap-check{display:flex;gap:10px;align-items:flex-start;font-size:13.5px;color:var(--ap-sub);cursor:pointer;line-height:1.45}
.ap-check input{width:18px;height:18px;border-radius:5px;accent-color:var(--ap-brand);margin-top:1px;flex-shrink:0}
/* switch */
.ap-switch{display:flex;gap:14px;align-items:flex-start;cursor:pointer}
.ap-switch input{position:absolute;opacity:0;pointer-events:none}
.ap-knob{flex-shrink:0;width:44px;height:26px;border-radius:99px;background:#d6ddd9;position:relative;transition:background .15s;margin-top:1px}
.ap-knob::after{content:'';position:absolute;top:3px;left:3px;width:20px;height:20px;border-radius:50%;background:#fff;box-shadow:0 1px 3px rgba(0,0,0,.25);transition:transform .15s}
.ap-switch input:checked+.ap-knob{background:var(--ap-brand-2)}
.ap-switch input:checked+.ap-knob::after{transform:translateX(18px)}
.ap-switch input:focus-visible+.ap-knob{box-shadow:0 0 0 4px rgba(5,150,105,.2)}
/* chip toggles */
.ap-chipset{display:flex;flex-wrap:wrap;gap:7px}
.ap-chipset label{position:relative}
.ap-chipset input{position:absolute;opacity:0;pointer-events:none}
.ap-chipset span{display:inline-flex;align-items:center;gap:6px;padding:7px 13px;border-radius:99px;border:1px solid #dde3df;font-size:13px;font-weight:600;color:var(--ap-sub);background:#fff;cursor:pointer;transition:all .12s}
.ap-chipset span:hover{border-color:#b9c6bf}
.ap-chipset input:checked+span{background:var(--ap-brand);border-color:var(--ap-brand);color:#fff}
.ap-chipset input:focus-visible+span{box-shadow:0 0 0 4px rgba(5,150,105,.2)}

/* progress */
.ap-bar{height:8px;border-radius:99px;background:#e9eeeb;overflow:hidden}
.ap-bar>span{display:block;height:100%;border-radius:99px;background:linear-gradient(90deg,#059669,#10b981)}
.ap-bar.lg{height:12px}
.ap-ring{--p:0;width:64px;height:64px;border-radius:50%;background:conic-gradient(var(--ap-brand-2) calc(var(--p)*1%),#e6ece8 0);display:flex;align-items:center;justify-content:center;flex-shrink:0;position:relative}
.ap-ring::before{content:'';position:absolute;inset:6px;border-radius:50%;background:#fff}
.ap-ring span{position:relative;font-size:14px;font-weight:900;letter-spacing:-.02em}

/* hero */
.ap-hero{position:relative;overflow:hidden;border-radius:22px;padding:24px;color:#fff;background:radial-gradient(1200px 400px at 100% -20%,rgba(255,255,255,.14),transparent 60%),linear-gradient(135deg,#064e3b 0%,#047857 55%,#0d9488 100%);box-shadow:0 20px 40px -24px rgba(6,78,59,.7)}
@media (min-width:640px){.ap-hero{padding:30px}}
.ap-hero::after{content:'';position:absolute;right:-60px;bottom:-80px;width:260px;height:260px;border-radius:50%;border:40px solid rgba(255,255,255,.06)}
.ap-hero>*{position:relative;z-index:1}
.ap-hero .ap-eyebrow{color:#a7f3d0}
.ap-hero .ap-h1{color:#fff}
.ap-hero .ap-lede{color:#d1fae5}

/* stat */
.ap-stats{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}
@media (min-width:768px){.ap-stats{grid-template-columns:repeat(4,minmax(0,1fr))}}
.ap-stat{background:#fff;border:1px solid var(--ap-line);border-radius:16px;padding:14px 16px;box-shadow:var(--ap-shadow)}
.ap-stat small{display:block;font-size:12px;font-weight:600;color:var(--ap-muted)}
.ap-stat b{display:block;font-size:22px;font-weight:900;letter-spacing:-.02em;margin-top:3px;font-variant-numeric:tabular-nums}
.ap-stat span{display:block;font-size:11.5px;color:var(--ap-faint);margin-top:2px}

/* calendar badge */
.ap-cal{width:48px;flex-shrink:0;border-radius:12px;overflow:hidden;text-align:center;border:1px solid var(--ap-line);background:#fff}
.ap-cal i{display:block;font-style:normal;font-size:10px;font-weight:800;letter-spacing:.06em;text-transform:uppercase;background:var(--ap-brand);color:#fff;padding:2px 0}
.ap-cal b{display:block;font-size:19px;font-weight:900;padding:4px 0 5px;line-height:1}

.tabular{font-variant-numeric:tabular-nums}
.line-clamp-2{display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}
.line-clamp-3{display:-webkit-box;-webkit-line-clamp:3;-webkit-box-orient:vertical;overflow:hidden}
</style>
