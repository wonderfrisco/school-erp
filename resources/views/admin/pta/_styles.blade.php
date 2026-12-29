{{-- PTA admin design: the shared "ax" system plus PTA pieces (prefix pt-). --}}
@include('admin.alumni._styles')
@once
@push('styles')
<style>
/* Tab bar across PTA pages */
.pt-nav{display:flex;gap:2px;overflow-x:auto;scrollbar-width:none;border-bottom:1px solid var(--ax-border);margin:-4px 0 18px}
.pt-nav::-webkit-scrollbar{display:none}
.pt-nav a{display:inline-flex;align-items:center;gap:7px;padding:10px 12px 11px;font-size:13px;font-weight:600;color:var(--ax-muted);border-bottom:2px solid transparent;white-space:nowrap;margin-bottom:-1px}
.pt-nav a svg{width:16px;height:16px}
.pt-nav a:hover{color:var(--ax-text)}
.pt-nav a.on{color:var(--ax-text);border-bottom-color:var(--ax-accent)}
.pt-nav a.on svg{color:var(--ax-accent)}
.pt-nav b{font-size:10.5px;font-weight:800;min-width:18px;height:18px;padding:0 5px;border-radius:99px;background:var(--ax-red-soft);color:var(--ax-red);display:inline-flex;align-items:center;justify-content:center}
.pt-nav .sp{flex:1}

/* Forms */
.pt-f{display:block;font-size:12px;font-weight:600;color:var(--ax-sub);margin-bottom:5px}
.pt-f small{font-weight:500;color:var(--ax-faint)}
.pt-fi{width:100%;height:40px;border-radius:10px;border:1px solid var(--ax-border);background:var(--ax-surface-2);color:var(--ax-text);padding:0 12px;font-size:13.5px;outline:none;font-family:inherit;transition:all .15s}
.pt-fi:focus{background:var(--ax-surface);border-color:var(--ax-accent);box-shadow:0 0 0 3px var(--ax-accent-soft)}
textarea.pt-fi{height:auto;padding:10px 12px;resize:vertical;line-height:1.5}
.pt-help{font-size:11.5px;color:var(--ax-faint);margin-top:5px;line-height:1.45}
.pt-g2{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}
.pt-g3{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px}
@media (max-width:560px){.pt-g2,.pt-g3{grid-template-columns:minmax(0,1fr)}}
.pt-stack{display:flex;flex-direction:column;gap:14px}
.pt-opts{display:grid;grid-template-columns:repeat(auto-fit,minmax(110px,1fr));gap:8px}
.pt-opt{position:relative;cursor:pointer}
.pt-opt input{position:absolute;opacity:0;pointer-events:none}
.pt-opt span{display:block;padding:10px 12px;border-radius:11px;border:1px solid var(--ax-border);background:var(--ax-surface);font-size:12.5px;font-weight:600;color:var(--ax-sub);transition:all .12s}
.pt-opt span small{display:block;font-size:11px;font-weight:500;color:var(--ax-faint);margin-top:2px}
.pt-opt input:checked+span{border-color:var(--ax-accent);background:var(--ax-accent-soft);color:var(--ax-text);box-shadow:0 0 0 1px var(--ax-accent)}
.pt-quick{display:flex;flex-wrap:wrap;gap:6px;margin-top:7px}
.pt-quick button{border:1px solid var(--ax-border);background:var(--ax-surface);border-radius:99px;padding:3px 10px;font-size:11.5px;font-weight:600;color:var(--ax-muted);cursor:pointer;font-family:inherit}
.pt-quick button:hover{border-color:var(--ax-accent);color:var(--ax-accent)}

/* Dialog */
.pt-dlg{position:fixed;inset:0;z-index:60;display:flex;align-items:center;justify-content:center;padding:16px}
.pt-dlg-bg{position:absolute;inset:0;background:rgba(15,23,42,.5);backdrop-filter:blur(3px)}
.pt-dlg-box{position:relative;width:100%;max-width:480px;max-height:calc(100vh - 32px);overflow-y:auto;background:var(--ax-surface);border:1px solid var(--ax-border);border-radius:18px;box-shadow:0 30px 70px -20px rgba(15,23,42,.45)}
.pt-dlg-box.lg{max-width:620px}
.pt-dlg-h{display:flex;align-items:flex-start;gap:12px;padding:18px 20px 0}
.pt-dlg-i{width:38px;height:38px;border-radius:11px;flex-shrink:0;display:flex;align-items:center;justify-content:center;background:var(--ax-accent-soft);color:var(--ax-accent)}
.pt-dlg-i svg{width:19px;height:19px}
.pt-dlg-t{font-size:16px;font-weight:800;letter-spacing:-.01em}
.pt-dlg-s{font-size:12.5px;color:var(--ax-muted);margin-top:2px;line-height:1.45}
.pt-dlg-x{margin-left:auto;width:32px;height:32px;border-radius:9px;border:0;background:none;color:var(--ax-faint);cursor:pointer;display:flex;align-items:center;justify-content:center}
.pt-dlg-x:hover{background:var(--ax-surface-3);color:var(--ax-text)}
.pt-dlg-b{padding:18px 20px}
.pt-dlg-f{display:flex;justify-content:flex-end;gap:8px;padding:14px 20px;border-top:1px solid var(--ax-border);background:var(--ax-surface-2);border-radius:0 0 18px 18px}

/* Date tile */
.pt-cal{width:50px;flex-shrink:0;border-radius:12px;overflow:hidden;text-align:center;border:1px solid var(--ax-border);background:var(--ax-surface)}
.pt-cal i{display:block;font-style:normal;font-size:10px;font-weight:800;letter-spacing:.06em;text-transform:uppercase;background:var(--ax-accent);color:#fff;padding:2px 0}
.pt-cal b{display:block;font-size:19px;font-weight:800;padding:4px 0 5px;line-height:1;font-variant-numeric:tabular-nums}
.pt-cal.past i{background:var(--ax-faint)}
.pt-cal.past b{color:var(--ax-muted)}

/* Two-series monthly bars */
.pt-bars{display:grid;grid-template-columns:repeat(var(--n,6),minmax(0,1fr));gap:12px;align-items:end;height:170px;padding-top:16px;border-bottom:1px solid var(--ax-border)}
.pt-bar{position:relative;display:flex;align-items:flex-end;justify-content:center;gap:3px;height:100%}
.pt-bar span{width:100%;max-width:18px;border-radius:5px 5px 0 0;min-height:2px}
.pt-bar .a{background:var(--ax-accent)}
.pt-bar .b{background:#f59e0b}
.dark .pt-bar .b{background:#fbbf24}
.pt-bar:hover span{filter:brightness(1.08)}
.pt-bar .ax-tip{bottom:auto;top:-6px;transform:translate(-50%,-100%)}
.pt-bar:hover .ax-tip{opacity:1}
.pt-xl{display:grid;grid-template-columns:repeat(var(--n,6),minmax(0,1fr));gap:12px;margin-top:6px}
.pt-xl span{text-align:center;font-size:11px;font-weight:600;color:var(--ax-faint)}
.pt-xl span.now{color:var(--ax-text)}
.pt-key{display:flex;gap:14px;font-size:11.5px;color:var(--ax-muted)}
.pt-key i{display:inline-block;width:10px;height:10px;border-radius:3px;margin-right:5px;vertical-align:-1px}

/* Rows and lists */
.pt-row{display:flex;align-items:center;gap:12px;padding:11px 0}
.pt-row+.pt-row{border-top:1px solid var(--ax-border-soft)}
.pt-row .ax-av{width:34px;height:34px;border-radius:10px;font-size:12px}
.pt-row-t{font-size:13.2px;font-weight:600;color:var(--ax-text)}
.pt-row-s{font-size:11.8px;color:var(--ax-muted);margin-top:1px}
.pt-amt{font-weight:800;font-variant-numeric:tabular-nums;white-space:nowrap}
.pt-pb{height:6px;border-radius:99px;background:var(--ax-surface-3);overflow:hidden}
.pt-pb>span{display:block;height:100%;border-radius:99px;background:var(--ax-accent)}
.pt-split{display:flex;height:8px;border-radius:99px;overflow:hidden;background:var(--ax-surface-3);gap:2px}
.pt-split span{display:block;height:100%}
.pt-none{padding:40px 20px;text-align:center;color:var(--ax-muted);font-size:13px}
.pt-none svg{width:40px;height:40px;margin:0 auto 10px;color:var(--ax-faint)}
.pt-none b{display:block;color:var(--ax-text);font-size:14.5px;margin-bottom:3px}
.pt-banner{display:flex;align-items:center;gap:12px;padding:12px 16px;border-radius:14px;margin-bottom:16px;font-size:13px;background:var(--ax-blue-soft);color:var(--ax-blue);border:1px solid color-mix(in srgb,var(--ax-blue) 20%,transparent)}
.pt-banner svg{width:19px;height:19px;flex-shrink:0}
.pt-banner.amber{background:var(--ax-amber-soft);color:var(--ax-amber);border-color:color-mix(in srgb,var(--ax-amber) 25%,transparent)}
.pt-banner.red{background:var(--ax-red-soft);color:var(--ax-red);border-color:color-mix(in srgb,var(--ax-red) 25%,transparent)}
.pt-banner.green{background:var(--ax-green-soft);color:var(--ax-green);border-color:color-mix(in srgb,var(--ax-green) 25%,transparent)}
.pt-banner a,.pt-banner button{margin-left:auto;font-weight:700;white-space:nowrap;background:none;border:0;color:inherit;cursor:pointer;font-family:inherit;font-size:13px}
.pt-tabs{display:flex;gap:2px;padding:4px;border-radius:12px;background:var(--ax-surface-3);width:max-content;max-width:100%;overflow-x:auto}
.pt-tabs button{border:0;background:none;padding:7px 14px;border-radius:9px;font-size:12.8px;font-weight:600;color:var(--ax-muted);cursor:pointer;font-family:inherit;white-space:nowrap}
.pt-tabs button.on{background:var(--ax-surface);color:var(--ax-text);box-shadow:var(--ax-shadow)}
.pt-tabs button b{font-size:11px;margin-left:4px;color:var(--ax-faint)}
.ax .ax-tb:disabled{opacity:.5;cursor:not-allowed;transform:none;filter:grayscale(.3)}
.ax .pagination,.ax nav[role=navigation]{font-size:12.5px}
</style>
@endpush
@endonce
