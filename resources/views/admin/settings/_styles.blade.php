@push('styles')
<style>
    /* ══════════════════════════════════════════════════════════════
       SETTINGS DESIGN SYSTEM — Stripe/Linear inspired
       Scoped to .settings-wrap so it doesn't leak to other pages
    ══════════════════════════════════════════════════════════════ */

    .settings-wrap { max-width: 100%; }

    /* ── Section cards ── */
    .settings-wrap .bg-white,
    .settings-wrap .card,
    .settings-wrap [class*="rounded-2xl"][class*="border"] {
        border-radius: 16px !important;
        border: 1px solid rgba(0,0,0,.06) !important;
        box-shadow: 0 1px 3px rgba(0,0,0,.04), 0 6px 16px rgba(0,0,0,.02) !important;
        overflow: visible;
    }
    .dark .settings-wrap .bg-white,
    .dark .settings-wrap [class*="rounded-2xl"][class*="border"] {
        border-color: rgba(255,255,255,.06) !important;
        box-shadow: 0 1px 3px rgba(0,0,0,.2) !important;
    }

    /* Section headers */
    .settings-wrap [class*="border-b"][class*="px-6"][class*="py-4"] {
        padding: 18px 24px !important;
        background: linear-gradient(to right, rgba(0,0,0,.008), transparent) !important;
    }
    .dark .settings-wrap [class*="border-b"][class*="px-6"][class*="py-4"] {
        background: linear-gradient(to right, rgba(255,255,255,.015), transparent) !important;
    }

    /* ── Inputs — taller, softer, animated ── */
    .settings-wrap .form-input,
    .settings-wrap input[type="text"],
    .settings-wrap input[type="email"],
    .settings-wrap input[type="number"],
    .settings-wrap input[type="password"],
    .settings-wrap input[type="url"],
    .settings-wrap input[type="tel"],
    .settings-wrap input[type="date"],
    .settings-wrap input[type="time"],
    .settings-wrap input[type="datetime-local"],
    .settings-wrap select,
    .settings-wrap textarea {
        height: 44px !important;
        padding: 0 14px !important;
        border: 1.5px solid rgba(0,0,0,.1) !important;
        border-radius: 12px !important;
        font-size: 13.5px !important;
        font-family: inherit !important;
        color: #111827 !important;
        background: #fafbfc !important;
        transition: border-color .2s, box-shadow .2s, background .2s !important;
        outline: none !important;
    }
    .dark .settings-wrap .form-input,
    .dark .settings-wrap input[type="text"],
    .dark .settings-wrap input[type="email"],
    .dark .settings-wrap input[type="number"],
    .dark .settings-wrap input[type="password"],
    .dark .settings-wrap input[type="url"],
    .dark .settings-wrap input[type="tel"],
    .dark .settings-wrap input[type="date"],
    .dark .settings-wrap input[type="time"],
    .dark .settings-wrap input[type="datetime-local"],
    .dark .settings-wrap select,
    .dark .settings-wrap textarea {
        background: rgba(15,23,42,.5) !important;
        border-color: rgba(255,255,255,.1) !important;
        color: rgba(255,255,255,.85) !important;
    }
    .settings-wrap .form-input:focus,
    .settings-wrap input:focus,
    .settings-wrap select:focus,
    .settings-wrap textarea:focus {
        border-color: var(--primary, #059669) !important;
        background: #fff !important;
        box-shadow: 0 0 0 4px color-mix(in srgb, var(--primary, #059669) 10%, transparent) !important;
    }
    .dark .settings-wrap .form-input:focus,
    .dark .settings-wrap input:focus,
    .dark .settings-wrap select:focus,
    .dark .settings-wrap textarea:focus {
        background: rgba(30,41,59,.8) !important;
    }
    .settings-wrap textarea {
        height: auto !important;
        padding: 12px 14px !important;
        min-height: 80px;
    }
    .settings-wrap input::placeholder,
    .settings-wrap textarea::placeholder {
        color: #c4c9d2 !important;
        font-weight: 400 !important;
    }
    .settings-wrap select {
        cursor: pointer;
        padding-right: 32px !important;
    }

    /* Small inputs (number fields with units) */
    .settings-wrap input.w-20,
    .settings-wrap input.w-24,
    .settings-wrap input.w-28 {
        text-align: center;
    }

    /* ── Labels — uppercase micro style ── */
    .settings-wrap .form-label,
    .settings-wrap label.form-label {
        display: block !important;
        font-size: 11px !important;
        font-weight: 700 !important;
        color: #6b7280 !important;
        letter-spacing: 0.04em !important;
        text-transform: uppercase !important;
        margin-bottom: 6px !important;
    }
    .dark .settings-wrap .form-label {
        color: rgba(255,255,255,.4) !important;
    }
    .settings-wrap .form-label .text-red-500,
    .settings-wrap .form-label span.req {
        color: #ef4444 !important;
        font-weight: 700 !important;
    }

    /* ── Buttons ── */
    .settings-wrap .btn-primary,
    .settings-wrap button[type="submit"]:not(.pwd-toggle) {
        height: 44px !important;
        padding: 0 28px !important;
        border-radius: 12px !important;
        font-size: 13.5px !important;
        font-weight: 600 !important;
        letter-spacing: 0.01em !important;
        background: var(--primary, #059669) !important;
        color: #fff !important;
        border: none !important;
        cursor: pointer !important;
        transition: all .2s !important;
        box-shadow: 0 2px 8px color-mix(in srgb, var(--primary, #059669) 25%, transparent) !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        gap: 6px !important;
    }
    .settings-wrap .btn-primary:hover,
    .settings-wrap button[type="submit"]:not(.pwd-toggle):hover {
        transform: translateY(-1px) !important;
        box-shadow: 0 6px 20px color-mix(in srgb, var(--primary, #059669) 35%, transparent) !important;
        filter: brightness(0.92) !important;
    }
    .settings-wrap .btn-primary:active,
    .settings-wrap button[type="submit"]:not(.pwd-toggle):active {
        transform: translateY(0) !important;
    }

    /* ── Checkboxes ── */
    .settings-wrap input[type="checkbox"] {
        width: 18px !important;
        height: 18px !important;
        accent-color: var(--primary, #059669) !important;
        border-radius: 5px !important;
        cursor: pointer !important;
    }

    /* ── Helper text ── */
    .settings-wrap .text-\[10px\],
    .settings-wrap p.text-\[10px\] {
        font-size: 11px !important;
        line-height: 1.5 !important;
        color: #9ca3af !important;
    }

    /* ── Section heading icons (colored dots) ── */
    .settings-wrap .w-2.h-2.rounded-full {
        width: 8px !important;
        height: 8px !important;
    }

    /* ── Toast notification ── */
    .settings-wrap .fixed.bottom-6 {
        border-radius: 14px !important;
        padding: 14px 20px !important;
        font-size: 13px !important;
        box-shadow: 0 12px 40px rgba(0,0,0,.2) !important;
    }

    /* ── Table inside settings (notification channels) ── */
    .settings-wrap table th {
        font-size: 10px !important;
        font-weight: 700 !important;
        letter-spacing: 0.08em !important;
        text-transform: uppercase !important;
        color: #9ca3af !important;
        padding-bottom: 12px !important;
    }
    .settings-wrap table td {
        padding-top: 14px !important;
        padding-bottom: 14px !important;
    }

    /* ── File inputs ── */
    .settings-wrap input[type="file"] {
        height: auto !important;
        padding: 10px 14px !important;
        font-size: 12px !important;
    }

    /* ── Responsive ── */
    @media (max-width: 640px) {
        .settings-wrap { max-width: 100%; }
        .settings-wrap .grid,
        .settings-wrap [class*="grid-cols"] {
            grid-template-columns: 1fr !important;
        }
        .settings-wrap [class*="px-6"] {
            padding-left: 14px !important;
            padding-right: 14px !important;
        }
        .settings-wrap [class*="p-6"] {
            padding: 14px !important;
        }
        .settings-wrap .flex.items-center.gap-3 {
            flex-wrap: wrap;
        }
        .settings-wrap input.w-full.sm\:w-20,
        .settings-wrap input.w-full.sm\:w-24 {
            width: 100% !important;
        }
    }
    @media (min-width: 641px) and (max-width: 1024px) {
        .settings-wrap [class*="lg:grid-cols-3"],
        .settings-wrap [class*="lg:grid-cols-4"] {
            grid-template-columns: 1fr 1fr !important;
        }
    }

    /* ── Toggle switch (replaces checkboxes) ── */
    .sw { position:relative; display:inline-block; width:40px; height:22px; flex-shrink:0; }
    .sw input { opacity:0; width:0; height:0; position:absolute; }
    .sw-track { position:absolute; inset:0; border-radius:11px; background:#d1d5db; transition:background .25s; cursor:pointer; }
    .sw-track::after { content:''; position:absolute; width:18px; height:18px; border-radius:50%; background:#fff; top:2px; left:2px; box-shadow:0 1px 3px rgba(0,0,0,.15); transition:transform .25s cubic-bezier(.4,.2,.2,1); }
    .sw input:checked + .sw-track { background:var(--primary, #059669); }
    .sw input:checked + .sw-track::after { transform:translateX(18px); }
    .dark .sw-track { background:#475569; }
    .dark .sw-track::after { background:#e2e8f0; }

    /* ── Animated section reveal ── */
    .settings-wrap .s-reveal {
        opacity: 0;
        transform: translateY(12px);
        animation: sReveal .4s cubic-bezier(.22,1,.36,1) forwards;
    }
    @keyframes sReveal {
        to { opacity:1; transform:translateY(0); }
    }
    .settings-wrap > *:nth-child(1) .s-reveal { animation-delay: 0s; }
    .settings-wrap > *:nth-child(2) .s-reveal { animation-delay: .05s; }
    .settings-wrap > *:nth-child(3) .s-reveal { animation-delay: .1s; }
    .settings-wrap > *:nth-child(4) .s-reveal { animation-delay: .15s; }
    .settings-wrap > *:nth-child(5) .s-reveal { animation-delay: .2s; }
    .settings-wrap > *:nth-child(6) .s-reveal { animation-delay: .25s; }
    .settings-wrap > *:nth-child(7) .s-reveal { animation-delay: .3s; }
    .settings-wrap > *:nth-child(8) .s-reveal { animation-delay: .35s; }
    .settings-wrap > *:nth-child(9) .s-reveal { animation-delay: .4s; }
    .settings-wrap > *:nth-child(10) .s-reveal { animation-delay: .45s; }
    .settings-wrap > *:nth-child(11) .s-reveal { animation-delay: .5s; }
    .settings-wrap > *:nth-child(12) .s-reveal { animation-delay: .55s; }
    .settings-wrap > *:nth-child(13) .s-reveal { animation-delay: .6s; }

    /* ── Collapsible sections ── */
    .s-collapse-btn { cursor:pointer; user-select:none; }
    .s-collapse-btn .s-chevron {
        width:16px; height:16px; color:#9ca3af;
        transition: transform .25s cubic-bezier(.4,.2,.2,1);
        flex-shrink:0; margin-left:auto;
    }
    .s-collapse-btn[aria-expanded="false"] .s-chevron { transform:rotate(-90deg); }

    /* ── Save button states ── */
    .s-save-btn { position:relative; overflow:hidden; }
    .s-save-btn .s-save-text,
    .s-save-btn .s-save-loading,
    .s-save-btn .s-save-done {
        display:flex; align-items:center; gap:6px;
        transition: opacity .2s, transform .2s;
    }
    .s-save-btn .s-save-loading,
    .s-save-btn .s-save-done { position:absolute; inset:0; justify-content:center; opacity:0; transform:translateY(8px); }
    .s-save-btn.saving .s-save-text { opacity:0; transform:translateY(-8px); }
    .s-save-btn.saving .s-save-loading { opacity:1; transform:translateY(0); }
    .s-save-btn.saved .s-save-text { opacity:0; transform:translateY(-8px); }
    .s-save-btn.saved .s-save-loading { opacity:0; }
    .s-save-btn.saved .s-save-done { opacity:1; transform:translateY(0); }
    .s-save-btn.saved { background:#10b981 !important; }
    @keyframes sSpin { to { transform:rotate(360deg); } }
    .s-spinner { animation: sSpin .6s linear infinite; }

    /* ── Unsaved changes bar ── */
    .s-unsaved-bar {
        position:sticky; bottom:0; left:0; right:0; z-index:40;
        background:rgba(255,255,255,.95); backdrop-filter:blur(12px);
        border-top:1px solid rgba(0,0,0,.06);
        padding:12px 24px;
        display:flex; align-items:center; justify-content:space-between;
        box-shadow: 0 -4px 20px rgba(0,0,0,.06);
        border-radius: 16px 16px 0 0;
        animation: sSlideUp .3s ease;
    }
    .dark .s-unsaved-bar {
        background:rgba(30,41,59,.95);
        border-top-color:rgba(255,255,255,.06);
    }
    @keyframes sSlideUp { from { transform:translateY(100%); opacity:0; } to { transform:translateY(0); opacity:1; } }

    /* ── Search/filter ── */
    .s-search {
        width:100%; height:42px; padding:0 14px 0 40px;
        border:1.5px solid rgba(0,0,0,.08); border-radius:12px;
        font-size:13px; background:#fafbfc; outline:none;
        transition: border-color .2s, box-shadow .2s;
    }
    .s-search:focus { border-color:var(--primary, #059669); box-shadow:0 0 0 4px color-mix(in srgb, var(--primary, #059669) 10%, transparent); background:#fff; }
    .dark .s-search { background:rgba(15,23,42,.5); border-color:rgba(255,255,255,.1); color:rgba(255,255,255,.85); }
    .dark .s-search:focus { background:rgba(30,41,59,.8); }
    .s-search-wrap { position:relative; margin-bottom:20px; }
    .s-search-wrap svg { position:absolute; left:14px; top:50%; transform:translateY(-50%); width:16px; height:16px; color:#9ca3af; pointer-events:none; }

    /* ── Section icon badges ── */
    .s-icon-badge {
        width:34px; height:34px; border-radius:10px;
        display:flex; align-items:center; justify-content:center;
        flex-shrink:0;
    }
    .s-icon-badge svg { width:17px; height:17px; }

    /* ── Color picker sliders ── */
    .settings-wrap input[type="range"] { -webkit-appearance:none; appearance:none; outline:none; border:none !important; box-shadow:none !important; height:12px !important; padding:0 !important; }
    .settings-wrap input[type="range"]::-webkit-slider-thumb { -webkit-appearance:none; width:18px; height:18px; border-radius:50%; background:#fff; border:2px solid #d1d5db; box-shadow:0 1px 4px rgba(0,0,0,.2); cursor:pointer; margin-top:-3px; }
    .settings-wrap input[type="range"]::-moz-range-thumb { width:18px; height:18px; border-radius:50%; background:#fff; border:2px solid #d1d5db; box-shadow:0 1px 4px rgba(0,0,0,.2); cursor:pointer; }

    /* ── Scrollbar hide for tab nav ── */
    .scrollbar-none::-webkit-scrollbar { display: none; }
    .scrollbar-none { -ms-overflow-style: none; scrollbar-width: none; }

    /* ── Tab nav enhancements ── */
    .settings-nav a {
        position: relative;
        padding: 14px 20px !important;
        font-size: 13px !important;
        font-weight: 600 !important;
        gap: 8px !important;
        transition: all .2s !important;
    }
    .settings-nav a:hover:not([style*="border-color"]) {
        color: #374151 !important;
        background: rgba(0,0,0,.02);
    }
    .dark .settings-nav a:hover:not([style*="border-color"]) {
        color: #e2e8f0 !important;
        background: rgba(255,255,255,.03);
    }
    .settings-nav svg {
        width: 16px !important;
        height: 16px !important;
        opacity: 0.7;
    }
    .settings-nav a[style*="border-color"] svg {
        opacity: 1;
    }
</style>
@endpush
