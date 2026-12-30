<!DOCTYPE html>
<html lang="en" x-data="{ darkMode: localStorage.getItem('student-dark') === 'true' }" :class="{ dark: darkMode }">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admission Form — {{ $student->school->name ?? config('app.name') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link
        href="https://fonts.googleapis.com/css2?family=Syne:wght@600;700;800&family=Inter:wght@300;400;500;600;700&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.6.2/cropper.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.6.2/cropper.min.js"></script>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <style>
        *,
        *::before,
        *::after {
            box-sizing: border-box;
            margin: 0;
            padding: 0
        }

        :root {
            --g: #059669;
            --gd: #047857;
            --gl: #d1fae5;
            --surface: #f8fafb;
            --white: #fff;
            --ink: #0f172a;
            --ink2: #374151;
            --ink3: #6b7280;
            --border: #e5e7eb;
            --radius: 14px;
        }

        html.dark {
            --surface: #0f172a;
            --white: #1e293b;
            --ink: #f1f5f9;
            --ink2: #cbd5e1;
            --ink3: #94a3b8;
            --border: #334155;
            --gl: #064e3b;
        }

        /* ── Dark mode overrides ── */
        html.dark .progress-bar { background: #1e293b }
        html.dark .scard { background: #1e293b; box-shadow: 0 1px 4px rgba(0,0,0,.3) }
        html.dark .scard-head { background: #0f172a }
        html.dark .scard-body { color: #cbd5e1 }

        html.dark .flash-success { background: #064e3b; border-color: #065f46; color: #6ee7b7 }
        html.dark .flash-error { background: #450a0a; border-color: #7f1d1d; color: #fca5a5 }

        html.dark input, html.dark select, html.dark textarea {
            background: #0f172a !important; color: #e2e8f0 !important;
            border-color: #334155 !important;
        }
        html.dark input:focus, html.dark select:focus, html.dark textarea:focus {
            border-color: #059669 !important;
            box-shadow: 0 0 0 3px rgba(5,150,105,.2) !important;
        }
        html.dark .field-input { background: #0f172a }
        html.dark .field-input:focus { background: #1e293b !important }
        html.dark .field-input.err { background: #450a0a !important; border-color: #ef4444 !important }
        html.dark input[disabled], html.dark input[readonly],
        html.dark select[disabled], html.dark textarea[disabled] {
            background: #1e293b !important; color: #64748b !important;
            border-color: #334155 !important;
        }

        /* Photo requirements box */
        html.dark .photo-instructions {
            background: #064e3b; border-color: #065f46; color: #a7f3d0;
        }

        /* Student ID banner (inline green gradient) */
        html.dark [style*="background:linear-gradient(135deg,#f0fdf4,#dcfce7)"] {
            background: linear-gradient(135deg,#064e3b,#065f46) !important;
            border-color: #059669 !important; color: #d1fae5 !important;
        }

        /* GES data grid (inline white bg table cells) */
        html.dark [style*="background:#fff"] { background: #1e293b !important; }
        html.dark [style*="background: #fff"] { background: #1e293b !important; }
        html.dark [style*="background:#fafbfc"] { background: #0f172a !important; }

        /* Document cards */
        html.dark .doc-card { background: #1e293b; border-color: #334155 }
        html.dark .doc-card.uploaded { background: #064e3b; border-color: #065f46 }
        html.dark .doc-card.rejected { background: #450a0a; border-color: #7f1d1d }
        html.dark .doc-card.pending  { background: #451a03; border-color: #92400e }
        html.dark .doc-card.drag-over { background: #064e3b; border-color: #059669 }
        html.dark .doc-icon-empty { border-color: #475569; background: #0f172a !important }
        html.dark .doc-complete-banner { background: #064e3b; border-color: #065f46; color: #6ee7b7 }

        /* Document header bar (inline green bg) */
        html.dark [style*="background:#f0fdf4;border-bottom:1px solid #bbf7d0"] {
            background: #064e3b !important; border-color: #065f46 !important;
        }

        /* Buttons */
        html.dark .btn-replace { background: #1e293b; border-color: #475569; color: #94a3b8 }
        html.dark .btn-replace:hover { border-color: #64748b; color: #e2e8f0 }
        html.dark .crop-btn-tool:hover { background: #064e3b }
        html.dark .crop-ratio-chip { background: #064e3b; border-color: #065f46; color: #6ee7b7 }
        html.dark .crop-footer { background: #0f172a }

        /* Submit section */
        html.dark .submit-wrap { background: #1e293b; box-shadow: 0 1px 4px rgba(0,0,0,.3) }

        /* GES info grid */
        html.dark .info-cell { background: #1e293b }
        html.dark .info-cell-label { color: #64748b }

        /* Inline Student ID card */
        html.dark [style*="color:#14532d"] { color: #d1fae5 !important }
        html.dark [style*="color:#166534"] { color: #6ee7b7 !important }
        html.dark [style*="color:#16a34a"] { color: #4ade80 !important }
        html.dark [style*="background:#dcfce7"] { background: #064e3b !important }

        /* Scard icon backgrounds (inline) */
        html.dark [style*="background:#f0fdf4"] { background: #064e3b !important }
        html.dark [style*="background:#eef2ff"] { background: rgba(79,70,229,.15) !important }
        html.dark [style*="background:#fef3c7"] { background: rgba(245,158,11,.15) !important }
        html.dark [style*="background:#fef2f2"] { background: rgba(239,68,68,.15) !important }
        html.dark [style*="background:#ede9fe"] { background: rgba(139,92,246,.15) !important }

        /* Locked input note */
        html.dark [style*="background:#f9fafb"] { background: #1e293b !important }

        html.dark .btn-dark-toggle { color: #fbbf24 }

        html,
        body {
            min-height: 100%;
            font-family: 'Inter', system-ui, sans-serif;
            background: var(--surface);
            color: var(--ink);
            -webkit-font-smoothing: antialiased
        }

        [x-cloak] {
            display: none !important
        }

        /* ── Top bar ── */
        .topbar {
            background: linear-gradient(135deg, var(--g), var(--gd));
            padding: 14px 28px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: sticky;
            top: 0;
            z-index: 100;
            box-shadow: 0 2px 12px rgba(5, 150, 105, .3)
        }

        .topbar-left p {
            color: rgba(255, 255, 255, .65);
            font-size: 11px;
            font-weight: 500;
            letter-spacing: .08em;
            text-transform: uppercase
        }

        .topbar-left h1 {
            color: #fff;
            font-family: 'Syne', sans-serif;
            font-size: 18px;
            font-weight: 700;
            margin-top: 1px
        }

        .topbar-right {
            display: flex;
            align-items: center;
            gap: 16px
        }

        .topbar-student {
            text-align: right
        }

        .topbar-student p {
            color: #fff;
            font-size: 13px;
            font-weight: 600
        }

        .topbar-student span {
            color: rgba(255, 255, 255, .6);
            font-size: 11px;
            font-family: monospace
        }

        .btn-signout {
            background: rgba(255, 255, 255, .15);
            border: 1px solid rgba(255, 255, 255, .25);
            color: #fff;
            padding: 6px 14px;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 500;
            cursor: pointer;
            transition: .15s
        }

        .btn-signout:hover {
            background: rgba(255, 255, 255, .25)
        }

        /* ── Progress ── */
        .progress-bar {
            background: #fff;
            border-bottom: 1px solid var(--border);
            padding: 14px 28px
        }

        .progress-inner {
            display: flex;
            align-items: center;
            max-width: 700px
        }

        .pstep {
            display: flex;
            align-items: center;
            gap: 8px
        }

        .pstep-num {
            width: 26px;
            height: 26px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 11px;
            font-weight: 700;
            color: #fff;
            flex-shrink: 0
        }

        .pstep-label {
            font-size: 12px;
            font-weight: 600
        }

        .pline {
            flex: 1;
            height: 2px;
            margin: 0 12px
        }

        /* ── Layout ── */
        .page {
            max-width: 860px;
            margin: 0 auto;
            padding: 28px 20px 60px
        }

        /* ── Flash ── */
        .flash {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            padding: 14px 16px;
            border-radius: 12px;
            margin-bottom: 20px;
            font-size: 13px;
            font-weight: 500
        }

        .flash svg {
            width: 18px;
            height: 18px;
            flex-shrink: 0;
            margin-top: 1px
        }

        .flash-success {
            background: #f0fdf4;
            border: 1px solid #bbf7d0;
            color: #166534
        }

        .flash-error {
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: #991b1b
        }

        /* ── Section card ── */
        .scard {
            background: #fff;
            border: 1px solid var(--border);
            border-radius: 20px;
            overflow: hidden;
            margin-bottom: 20px;
            box-shadow: 0 1px 4px rgba(0, 0, 0, .04)
        }

        .scard-head {
            padding: 16px 22px;
            background: #fafbfc;
            border-bottom: 1px solid var(--border);
            display: flex;
            align-items: center;
            gap: 12px
        }

        .scard-icon {
            width: 36px;
            height: 36px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0
        }

        .scard-icon svg {
            width: 17px;
            height: 17px
        }

        .scard-title {
            font-size: 14px;
            font-weight: 700;
            color: var(--ink)
        }

        .scard-sub {
            font-size: 12px;
            color: var(--ink3);
            margin-top: 1px
        }

        .scard-body {
            padding: 22px
        }

        /* ── Read-only grid ── */
        .info-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 1px;
            background: var(--border);
            border: 1px solid var(--border);
            border-radius: 12px;
            overflow: hidden;
            margin-bottom: 22px
        }

        .info-cell {
            background: #fff;
            padding: 12px 14px
        }

        .info-cell-label {
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .08em;
            color: var(--ink3);
            margin-bottom: 4px
        }

        .info-cell-val {
            font-size: 13px;
            font-weight: 600;
            color: var(--ink)
        }

        .info-cell-mono {
            font-family: monospace
        }

        /* ── Form grid ── */
        .form-grid-2 {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px
        }

        .form-grid-3 {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 16px
        }

        .col-span-2 {
            grid-column: span 2
        }

        .col-span-3 {
            grid-column: span 3
        }

        /* ── Field ── */
        .field {
            display: flex;
            flex-direction: column;
            gap: 6px
        }

        .field-label {
            font-size: 12px;
            font-weight: 600;
            color: var(--ink2);
            letter-spacing: .02em
        }

        .field-label .req {
            color: #ef4444
        }

        .field-input {
            width: 100%;
            height: 42px;
            padding: 0 12px;
            border: 1.5px solid var(--border);
            border-radius: 10px;
            font-size: 13.5px;
            font-family: inherit;
            color: var(--ink);
            background: #fafafa;
            outline: none;
            transition: .15s
        }

        .field-input:focus {
            border-color: var(--g);
            background: #fff;
            box-shadow: 0 0 0 3px rgba(5, 150, 105, .1)
        }

        .field-input.err {
            border-color: #ef4444;
            background: #fff5f5
        }

        .field-note {
            font-size: 11px;
            color: var(--ink3)
        }

        .field-err {
            font-size: 11px;
            color: #ef4444;
            font-weight: 500
        }

        /* ── Section divider ── */
        .sec-sep {
            border: none;
            border-top: 1px solid var(--border);
            margin: 22px 0
        }

        /* ── Photo section ── */
        .photo-wrap {
            display: flex;
            align-items: flex-start;
            gap: 24px
        }

        .photo-frame {
            width: 120px;
            height: 120px;
            border: 2px solid var(--border);
            border-radius: 12px;
            overflow: hidden;
            flex-shrink: 0;
            background: #f3f4f6;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            cursor: pointer
        }

        .photo-frame img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            object-position: top
        }

        .photo-frame-ph {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 6px;
            color: var(--ink3)
        }

        .photo-frame-ph svg {
            width: 32px;
            height: 32px
        }

        .photo-frame-ph span {
            font-size: 10px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: .08em
        }

        .photo-overlay {
            position: absolute;
            inset: 0;
            background: rgba(5, 150, 105, .7);
            display: flex;
            align-items: center;
            justify-content: center;
            opacity: 0;
            transition: .2s
        }

        .photo-frame:hover .photo-overlay {
            opacity: 1
        }

        .photo-overlay span {
            color: #fff;
            font-size: 11px;
            font-weight: 700
        }

        .photo-right {
            flex: 1
        }

        .photo-instructions {
            background: var(--gl);
            border: 1px solid #a7f3d0;
            border-radius: 10px;
            padding: 12px 14px;
            font-size: 12px;
            color: #065f46;
            line-height: 1.7;
            margin-bottom: 12px
        }

        .photo-instructions b {
            font-weight: 700
        }

        .btn-choose-photo {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: var(--g);
            color: #fff;
            padding: 8px 18px;
            border-radius: 9px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            border: none;
            transition: .15s
        }

        .btn-choose-photo:hover {
            background: var(--gd)
        }

        /* ── Crop modal ── */
        .crop-modal {
            position: fixed;
            inset: 0;
            z-index: 1000;
            background: rgba(0, 0, 0, .75);
            backdrop-filter: blur(6px);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px
        }

        .crop-inner {
            background: #fff;
            border-radius: 20px;
            width: 100%;
            max-width: 520px;
            overflow: hidden;
            box-shadow: 0 32px 80px rgba(0, 0, 0, .4)
        }

        .crop-header {
            padding: 16px 20px;
            border-bottom: 1px solid var(--border);
            display: flex;
            align-items: center;
            justify-content: space-between
        }

        .crop-header h3 {
            font-family: 'Syne', sans-serif;
            font-size: 16px;
            font-weight: 700
        }

        .crop-close {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            background: #f3f4f6;
            border: none;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            color: var(--ink3);
            transition: .15s
        }

        .crop-close:hover {
            background: #e5e7eb
        }

        .crop-canvas-wrap {
            background: #1a1a1a;
            min-height: 350px;
            max-height: 420px;
            overflow: hidden;
            position: relative;
            display: block
        }

        .crop-canvas-wrap img {
            max-width: 100%;
            display: block
        }

        .crop-toolbar {
            padding: 10px 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            background: #fafafa;
            border-top: 1px solid var(--border);
            flex-wrap: wrap;
        }

        .crop-btn-tool {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 7px 11px;
            border-radius: 8px;
            border: 1px solid var(--border);
            background: #fff;
            cursor: pointer;
            color: var(--ink2);
            font-size: 12px;
            font-weight: 500;
            line-height: 1;
            transition: all .15s;
        }

        .crop-btn-tool:hover {
            border-color: var(--g);
            color: var(--g);
            background: #ecfdf5;
        }

        .crop-btn-tool svg {
            width: 13px;
            height: 13px;
        }

        .crop-toolbar-sep {
            width: 1px;
            height: 20px;
            background: var(--border);
            margin: 0 2px;
        }

        .crop-ratio-chip {
            font-size: 10px;
            font-weight: 700;
            letter-spacing: .06em;
            text-transform: uppercase;
            color: #065f46;
            background: var(--gl);
            border: 1px solid #a7f3d0;
            padding: 3px 9px;
            border-radius: 99px;
            margin-left: 10px;
        }

        .crop-footer {
            padding: 16px 20px;
            display: flex;
            gap: 10px;
            background: #fafafa;
            border-top: 1px solid var(--border)
        }

        .btn-crop {
            flex: 1;
            padding: 10px;
            border-radius: 10px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            transition: .15s;
            border: none
        }

        .btn-crop-cancel {
            background: #f3f4f6;
            color: var(--ink2)
        }

        .btn-crop-cancel:hover {
            background: #e5e7eb
        }

        .btn-crop-confirm {
            background: var(--g);
            color: #fff
        }

        .btn-crop-confirm:hover {
            background: var(--gd)
        }

        /* ── Document progress bar ── */
        .doc-progress-wrap {
            margin-top: 8px;
            background: #e5e7eb;
            border-radius: 99px;
            height: 6px;
            overflow: hidden;
        }
        .doc-progress-bar {
            height: 100%;
            border-radius: 99px;
            background: linear-gradient(90deg, var(--g), var(--gd));
            transition: width .4s ease;
        }
        .doc-complete-banner {
            display: flex; align-items: center; gap: 10px;
            background: #f0fdf4; border: 1.5px solid #bbf7d0;
            border-radius: 12px; padding: 12px 16px;
            font-size: 13px; font-weight: 600; color: #065f46;
            margin-bottom: 4px;
        }
        .doc-complete-banner svg { width: 20px; height: 20px; color: #059669; flex-shrink: 0; }

        /* ── Document cards ── */
        .doc-grid {
            display: flex;
            flex-direction: column;
            gap: 10px
        }

        .doc-card {
            border: 1.5px solid var(--border);
            border-radius: 12px;
            padding: 14px 16px;
            background: #fff;
            display: flex;
            align-items: flex-start;
            gap: 12px;
            transition: border-color .15s, background .15s;
        }

        .doc-card.uploaded  { border-color: #bbf7d0; background: #f0fdf4 }
        .doc-card.rejected  { border-color: #fecaca; background: #fff5f5 }
        .doc-card.pending   { border-color: #fde68a; background: #fffbeb }
        .doc-card.drag-over { border-color: var(--g); background: #f0fdf4; box-shadow: 0 0 0 3px rgba(5,150,105,.15); }

        .doc-icon {
            width: 40px; height: 40px;
            border-radius: 10px;
            display: flex; align-items: center; justify-content: center;
            flex-shrink: 0; margin-top: 1px;
        }
        .doc-icon-empty {
            border: 2px dashed #d1d5db;
            background: #f9fafb !important;
        }

        .doc-info { flex: 1; min-width: 0 }

        .doc-name {
            font-size: 13px; font-weight: 600; color: var(--ink);
            display: flex; align-items: center; gap: 6px; flex-wrap: wrap;
        }

        .doc-hint {
            font-size: 10.5px; color: var(--ink3); margin-top: 2px;
        }

        .doc-meta { font-size: 11px; color: var(--ink3); margin-top: 2px }

        .doc-reject-banner {
            display: flex; align-items: flex-start; gap: 8px;
            background: #fef2f2; border: 1px solid #fecaca;
            border-radius: 8px; padding: 8px 10px;
            margin-top: 8px; font-size: 12px; color: #991b1b;
        }
        .doc-reject-banner svg { width: 14px; height: 14px; flex-shrink: 0; margin-top: 1px; }

        .doc-actions {
            display: flex; flex-direction: column;
            align-items: flex-end; gap: 6px; flex-shrink: 0;
        }

        .doc-badge {
            font-size: 11px; font-weight: 600;
            padding: 2px 10px; border-radius: 20px;
        }
        .badge-approved { background: #dcfce7; color: #166534 }
        .badge-pending  { background: #fef3c7; color: #92400e }
        .badge-rejected { background: #fee2e2; color: #991b1b }
        .badge-optional { background: #f3f4f6; color: #6b7280; font-size: 10px; font-weight: 500; padding: 1px 7px; border-radius: 99px; }

        .btn-upload {
            font-size: 12px; font-weight: 600;
            padding: 6px 14px; border-radius: 8px;
            border: 1.5px solid var(--g); color: var(--g);
            background: #fff; cursor: pointer;
            white-space: nowrap; transition: .15s; flex-shrink: 0;
        }
        .btn-upload:hover { background: var(--gl) }

        .btn-replace {
            font-size: 11px; font-weight: 500;
            padding: 4px 10px; border-radius: 6px;
            border: 1px solid #d1d5db; color: #6b7280;
            background: #fff; cursor: pointer;
            white-space: nowrap; transition: .15s;
        }
        .btn-replace:hover { border-color: #9ca3af; color: #374151; }

        /* ── Submit ── */
        .submit-wrap {
            background: #fff;
            border: 1px solid var(--border);
            border-radius: 20px;
            padding: 24px;
            margin-bottom: 20px;
            box-shadow: 0 1px 4px rgba(0, 0, 0, .04)
        }

        @keyframes shimmer {
            0%   { transform: translateX(-100%) skewX(-15deg); }
            100% { transform: translateX(200%) skewX(-15deg); }
        }
        @keyframes pulse-glow {
            0%, 100% { box-shadow: 0 4px 20px rgba(5,150,105,.35); }
            50%       { box-shadow: 0 4px 32px rgba(5,150,105,.65); }
        }

        .btn-submit {
            width: 100%;
            height: 52px;
            background: linear-gradient(135deg, var(--g), var(--gd));
            color: #fff;
            overflow: hidden;
            position: relative;
            border: none;
            border-radius: 14px;
            font-family: 'Syne', sans-serif;
            font-size: 15px;
            font-weight: 700;
            letter-spacing: .02em;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            box-shadow: 0 4px 20px rgba(5, 150, 105, .35);
            transition: .15s
        }

        .btn-submit::before {
            content: '';
            position: absolute;
            top: 0; left: 0;
            width: 45%; height: 100%;
            background: linear-gradient(to right, transparent, rgba(255,255,255,.22), transparent);
            transform: translateX(-100%) skewX(-15deg);
            transition: none;
        }
        .btn-submit:hover {
            transform: translateY(-2px) scale(1.01);
            box-shadow: 0 10px 32px rgba(5,150,105,.5);
            animation: pulse-glow 1.4s ease-in-out infinite;
        }
        .btn-submit:hover::before {
            animation: shimmer .6s ease forwards;
        }
        .btn-submit:active {
            transform: translateY(0) scale(.99);
            animation: none;
        }

        .btn-submit svg {
            width: 18px;
            height: 18px;
            transition: transform .4s cubic-bezier(.34,1.56,.64,1);
        }

        /* ── Upload modal ── */
        .upload-modal {
            position: fixed;
            inset: 0;
            z-index: 500;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 16px;
            background: rgba(0, 0, 0, .55);
            backdrop-filter: blur(4px)
        }

        .upload-inner {
            background: #fff;
            border-radius: 20px;
            width: 100%;
            max-width: 420px;
            overflow: hidden;
            box-shadow: 0 24px 60px rgba(0, 0, 0, .25)
        }

        .upload-header {
            background: var(--g);
            padding: 16px 20px;
            display: flex;
            align-items: center;
            justify-content: space-between
        }

        .upload-header h3 {
            color: #fff;
            font-size: 14px;
            font-weight: 700
        }

        .upload-header p {
            color: rgba(255, 255, 255, .7);
            font-size: 11px;
            margin-top: 2px
        }

        .upload-close {
            background: rgba(255, 255, 255, .15);
            border: none;
            color: #fff;
            width: 28px;
            height: 28px;
            border-radius: 50%;
            cursor: pointer;
            font-size: 18px;
            line-height: 1;
            display: flex;
            align-items: center;
            justify-content: center
        }

        .upload-body {
            padding: 20px
        }

        .dropzone {
            border: 2px dashed var(--border);
            border-radius: 12px;
            padding: 28px 16px;
            text-align: center;
            cursor: pointer;
            transition: .15s
        }

        .dropzone:hover,
        .dropzone.has-file {
            border-color: var(--g);
            background: var(--gl)
        }

        .dropzone-ph svg {
            width: 36px;
            height: 36px;
            color: #d1d5db;
            margin: 0 auto 10px
        }

        .dropzone-ph p {
            font-size: 13px;
            font-weight: 600;
            color: var(--ink2)
        }

        .dropzone-ph span {
            font-size: 11px;
            color: var(--ink3)
        }

        .file-info {
            display: flex;
            align-items: center;
            gap: 10px;
            justify-content: center
        }

        .file-info svg {
            width: 28px;
            height: 28px;
            color: #dc2626
        }

        .btn-upload-confirm {
            flex: 1;
            padding: 10px;
            background: var(--g);
            color: #fff;
            border: none;
            border-radius: 10px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            transition: .15s
        }

        .btn-upload-confirm:hover {
            background: var(--gd)
        }

        .btn-upload-confirm:disabled {
            opacity: .4;
            cursor: not-allowed
        }

        .btn-cancel {
            flex: 1;
            padding: 10px;
            background: #f3f4f6;
            color: var(--ink2);
            border: none;
            border-radius: 10px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateX(20px)
            }

            to {
                opacity: 1;
                transform: translateX(0)
            }
        }

        @media(max-width:600px) {

            .form-grid-2,
            .form-grid-3 {
                grid-template-columns: 1fr
            }

            .col-span-2,
            .col-span-3 {
                grid-column: span 1
            }

            .info-grid {
                grid-template-columns: 1fr 1fr
            }

            .photo-wrap {
                flex-direction: column
            }
        }
    </style>
</head>

<body x-data="admissionForm()" @keydown.escape="closeCrop(); closeUpload()">

    {{-- Top bar --}}
    <div class="topbar">
        <div class="topbar-left">
            <p>{{ $student->school->name ?? 'Admission Portal' }}</p>
            <h1>Admission Form</h1>
        </div>
        <div class="topbar-right">
            <div class="topbar-student">
                <p>{{ $student->full_name }}</p>
                <span>{{ $student->index_number }}</span>
            </div>
            <button type="button" class="btn-signout btn-dark-toggle"
                    @click="darkMode = !darkMode; localStorage.setItem('student-dark', darkMode)"
                    :title="darkMode ? 'Light Mode' : 'Dark Mode'">
                <svg x-show="!darkMode" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/></svg>
                <svg x-show="darkMode" x-cloak width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" style="color:#fbbf24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364-6.364l-.707.707M6.343 17.657l-.707.707M17.657 17.657l-.707-.707M6.343 6.343l-.707-.707M12 8a4 4 0 100 8 4 4 0 000-8z"/></svg>
            </button>
            <form method="POST" action="{{ route('student.logout') }}">
                @csrf
                <button type="submit" class="btn-signout">Sign Out</button>
            </form>
        </div>
    </div>

    {{-- Progress --}}
    @php
        $detailsDone = !in_array($student->admission_status, ['imported', 'form_pending']);
        $totalDocs = $docTypes->count();
        $uploadedDocs = $documents->count();
        $docsDone = $totalDocs > 0 && $uploadedDocs >= $totalDocs;
    @endphp
    <div class="progress-bar">
        <div class="progress-inner">
            <div class="pstep">
                <div class="pstep-num" style="background:{{ $detailsDone ? '#059669' : '#059669' }}">
                    {{ $detailsDone ? '✓' : '1' }}</div>
                <span class="pstep-label" style="color:#059669">Details</span>
            </div>
            <div class="pline" style="background:{{ $detailsDone ? '#059669' : '#e5e7eb' }}"></div>
            <div class="pstep">
                <div class="pstep-num"
                    style="background:{{ $docsDone ? '#059669' : ($detailsDone ? '#059669' : '#d1d5db') }}">
                    {{ $docsDone ? '✓' : '2' }}</div>
                <span class="pstep-label" style="color:{{ $detailsDone ? '#059669' : '#9ca3af' }}">Documents</span>
            </div>
            <div class="pline" style="background:#e5e7eb"></div>
            <div class="pstep">
                <div class="pstep-num" style="background:#d1d5db">3</div>
                <span class="pstep-label" style="color:#9ca3af">Review</span>
            </div>
        </div>
    </div>

    {{-- ═══════════════════════════════════════════════════════ --}}
    <div class="page">

        {{-- Flash messages --}}
        @if (session('success'))
            <div class="flash flash-success">
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                {{ session('success') }}
            </div>
        @endif
        @if (session('doc_success'))
            <div class="flash flash-success">
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                {{ session('doc_success') }}
            </div>
        @endif
        @if ($errors->any())
            <div class="flash flash-error">
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.732-.833-2.5 0L4.268 16.5c-.77.833.192 2.5 1.732 2.5z" />
                </svg>
                <div class="space-y-1">
                    @foreach ($errors->all() as $e)
                        <p>{{ $e }}</p>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- ══ THE MAIN FORM ══ --}}
        <form method="POST" action="{{ route('student.admission-form.save') }}" id="mainForm">
            @csrf

            {{-- ── 1. PASSPORT PHOTO ── --}}
            <div class="scard">
                <div class="scard-head">
                    <div class="scard-icon" style="background:#f0fdf4">
                        <svg style="color:#059669" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M15 13a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                    </div>
                    <div>
                        <p class="scard-title">Passport Photograph <span style="color:#ef4444;font-size:12px">*
                                Required</span></p>
                        <p class="scard-sub">Upload a clear passport-sized photo — used for your student ID card</p>
                    </div>
                </div>
                <div class="scard-body">
                    {{-- Hidden inputs --}}
                    <input type="file" x-ref="photoFileInput" accept="image/jpeg,image/png,image/jpg"
                        style="display:none!important;position:absolute;width:0;height:0;opacity:0" tabindex="-1"
                        @change="onPhotoSelected($event)">

                    <div style="display:flex;align-items:stretch;gap:24px">
                        {{-- Photo frame --}}
                        <div style="display:flex;flex-direction:column;align-items:center;gap:10px;flex-shrink:0">
                            <div class="photo-frame" @click="$refs.photoFileInput.click()"
                                title="Click to change photo">
                                <img id="photoPreview"
                                    src="{{ $student->passport_photo ? asset('storage/' . $student->passport_photo) : '' }}"
                                    style="{{ $student->passport_photo ? '' : 'display:none' }}"
                                    alt="Passport photo">
                                <div class="photo-frame-ph" id="photoPlaceholder"
                                    style="{{ $student->passport_photo ? 'display:none' : '' }}">
                                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                            d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                    </svg>
                                    <span>No Photo</span>
                                </div>
                                <div class="photo-overlay"><span>Change</span></div>
                            </div>
                            <button type="button" class="btn-choose-photo" @click="$refs.photoFileInput.click()"
                                style="width:110px;justify-content:center;padding:7px 10px;font-size:12px">
                                <svg width="13" height="13" fill="none" viewBox="0 0 24 24"
                                    stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z" />
                                </svg>
                                {{ $student->passport_photo ? 'Change' : 'Choose' }}
                            </button>
                            @error('photo')
                                <p class="field-err" style="font-size:10px;text-align:center">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- Instructions --}}
                        <div class="photo-instructions" style="flex:1;align-self:flex-start">
                            <b>Photo requirements:</b><br>
                            • Clear face, looking straight at camera<br>
                            • White or light-coloured background<br>
                            • JPG or PNG · Max 5 MB<br>
                            • Will be cropped to a square (1:1 ratio) for the ID card<br>
                            • <b>Mandatory</b> — used for your student ID card
                        </div>
                    </div>
                </div>
            </div>

            {{-- ── 2. PERSONAL DETAILS ── --}}
            <div class="scard">
                <div class="scard-head">
                    <div class="scard-icon" style="background:#eef2ff">
                        <svg style="color:#4f46e5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                        </svg>
                    </div>
                    <div>
                        <p class="scard-title">Personal Details</p>
                        <p class="scard-sub">Verify the GES-imported data and complete your personal information</p>
                    </div>
                </div>
                <div class="scard-body">

                    {{-- Student ID display --}}
                    @if ($student->student_id_number)
                        <div
                            style="background:linear-gradient(135deg,#f0fdf4,#dcfce7);border:1.5px solid #86efac;border-radius:12px;padding:12px 16px;margin-bottom:16px;display:flex;align-items:center;justify-content:space-between">
                            <div>
                                <p
                                    style="font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.1em;color:#166534;margin-bottom:3px">
                                    Student ID</p>
                                <p
                                    style="font-size:22px;font-weight:800;font-family:monospace;color:#14532d;letter-spacing:.05em">
                                    {{ $student->student_id_number }}</p>
                                <p style="font-size:11px;color:#16a34a;margin-top:2px">This is your permanent student
                                    ID — keep it safe</p>
                            </div>
                            <div
                                style="width:48px;height:48px;background:#dcfce7;border-radius:12px;display:flex;align-items:center;justify-content:center">
                                <svg style="width:24px;height:24px;color:#16a34a" fill="none" viewBox="0 0 24 24"
                                    stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0m-5 8a2 2 0 100-4 2 2 0 000 4zm0 0c1.306 0 2.417.835 2.83 2M9 14a3.001 3.001 0 00-2.83 2M15 11h3m-3 4h2" />
                                </svg>
                            </div>
                        </div>
                    @endif

                    {{-- Read-only GES data --}}
                    <div class="info-grid">
                        <div class="info-cell">
                            <div class="info-cell-label">Full Name</div>
                            <div class="info-cell-val">{{ $student->full_name }}</div>
                        </div>
                        <div class="info-cell">
                            <div class="info-cell-label">Index Number</div>
                            <div class="info-cell-val info-cell-mono">{{ $student->index_number }}</div>
                        </div>
                        <div class="info-cell">
                            <div class="info-cell-label">Date of Birth</div>
                            <div class="info-cell-val">{{ $student->date_of_birth?->format('d M Y') ?? '—' }}</div>
                        </div>
                        <div class="info-cell">
                            <div class="info-cell-label">Gender</div>
                            <div class="info-cell-val">{{ ucfirst($student->gender ?? '—') }}</div>
                        </div>
                        <div class="info-cell">
                            <div class="info-cell-label">Programme</div>
                            <div class="info-cell-val">{{ $student->program?->name ?? '—' }}</div>
                        </div>
                        <div class="info-cell">
                            <div class="info-cell-label">Aggregate</div>
                            <div class="info-cell-val">{{ $student->aggregate ?? '—' }}</div>
                        </div>
                        <div class="info-cell">
                            <div class="info-cell-label">Raw Score</div>
                            <div class="info-cell-val">{{ $student->formatted_raw_score }}</div>
                        </div>
                        <div class="info-cell">
                            <div class="info-cell-label">Basic School</div>
                            <div class="info-cell-val">{{ $student->basic_school ?? '—' }}</div>
                        </div>
                        <div class="info-cell">
                            <div class="info-cell-label">Contact</div>
                            <div class="info-cell-val">{{ $student->contact ?? '—' }}</div>
                        </div>
                        @php $isPendingBoarder = $student->status === 'Boarding' && $student->is_full; @endphp
                        <div class="info-cell">
                            <div class="info-cell-label">Status</div>
                            <div class="info-cell-val">{{ $student->status ?? '—' }}{{ $isPendingBoarder ? ' (Pending)' : '' }}</div>
                        </div>
                        @if ($autoAssignHouses && $student->house)
                            <div class="info-cell">
                                <div class="info-cell-label">House</div>
                                <div class="info-cell-val">{{ $student->house->name }}{{ $isPendingBoarder ? ' (Pending)' : '' }}</div>
                            </div>
                        @endif
                        <div class="info-cell">
                            <div class="info-cell-label">Region</div>
                            <div class="info-cell-val">{{ $student->region ?? '—' }}</div>
                        </div>
                        <div class="info-cell">
                            <div class="info-cell-label">District</div>
                            <div class="info-cell-val">{{ $student->district ?? '—' }}</div>
                        </div>
                    </div>

                    {{-- Editable fields --}}
                    <div class="form-grid-2">
                        <div class="field">
                            <label class="field-label">Enrollment Code <span class="req">*</span></label>
                            <input type="text" name="enrollment_code"
                                value="{{ old('enrollment_code', $student->enrollment_code) }}"
                                class="field-input {{ $errors->has('enrollment_code') ? 'err' : '' }}"
                                placeholder="Enter your enrollment code" required>
                            <span class="field-note" style="color:#0369a1;font-weight:600">
                                📄 Can be found on the Enrollment Form
                            </span>
                        </div>
                        <div class="field">
                            <label class="field-label">Ghana Card Number</label>
                            <input type="text" name="ghana_card_number"
                                value="{{ old('ghana_card_number', $student->ghana_card_number) }}"
                                class="field-input" placeholder="GHA-000000000-0">
                            <span class="field-note">Optional — leave blank if not yet obtained</span>
                        </div>
                        <div class="field">
                            <label class="field-label">Place of Birth <span class="req">*</span></label>
                            <input type="text" name="place_of_birth"
                                value="{{ old('place_of_birth', $student->place_of_birth) }}"
                                class="field-input {{ $errors->has('place_of_birth') ? 'err' : '' }}" required>
                        </div>
                        <div class="field">
                            <label class="field-label">Home Town <span class="req">*</span></label>
                            <input type="text" name="hometown"
                                value="{{ old('hometown', $student->hometown) }}"
                                class="field-input {{ $errors->has('hometown') ? 'err' : '' }}" required
                                id="studentHometown">
                        </div>
                        <div class="field">
                            <label class="field-label">Nationality <span class="req">*</span></label>
                            <input type="text" name="nationality"
                                value="{{ old('nationality', $student->nationality ?? 'Ghanaian') }}"
                                class="field-input {{ $errors->has('nationality') ? 'err' : '' }}" required>
                        </div>
                        <div class="field">
                            <label class="field-label">Religion <span class="req">*</span></label>
                            <select name="religion" class="field-input {{ $errors->has('religion') ? 'err' : '' }}"
                                required>
                                <option value="">Select religion...</option>
                                @foreach (['Christian', 'Muslim', 'Traditional', 'Other'] as $r)
                                    <option value="{{ $r }}"
                                        {{ old('religion', $student->religion) === $r ? 'selected' : '' }}>
                                        {{ $r }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="field">
                            <label class="field-label">Class <span class="req">*</span></label>
                            @php $classLocked = in_array($student->admission_status, ['form_completed','documents_uploaded','admitted']); @endphp
                            @if ($classLocked)
                                <input type="hidden" name="class_id" value="{{ $student->class_id }}">
                                <div class="field-input"
                                    style="background:#f3f4f6;color:#6b7280;cursor:not-allowed;display:flex;align-items:center;justify-content:space-between;">
                                    <span>{{ $student->class?->name ?? 'Class not set' }}</span>
                                    <span
                                        style="font-size:10px;background:#e5e7eb;padding:2px 8px;border-radius:20px;color:#9ca3af;font-weight:600;">LOCKED</span>
                                </div>
                                <p style="font-size:11px;color:#9ca3af;margin-top:4px;">Class cannot be changed after
                                    form submission. Contact the admissions office to request a change.</p>
                            @else
                                <select name="class_id" id="classSelectField"
                                    class="field-input {{ $errors->has('class_id') ? 'err' : '' }}"
                                    onchange="onClassChange(this)" required>
                                    <option value="">Select class...</option>
                                    @foreach ($classes as $cls)
                                        <option value="{{ $cls->id }}"
                                            {{ old('class_id', $student->class_id) == $cls->id ? 'selected' : '' }}>
                                            {{ $cls->name }}
                                            ({{ $cls->students_count }}/{{ $cls->capacity ?? '∞' }})
                                        </option>
                                    @endforeach
                                </select>
                            @endif
                            {{-- Subjects preview --}}
                            <div id="subjectsPreview"
                                style="display:none;margin-top:8px;border:1.5px solid var(--border);border-radius:10px;overflow:hidden;background:#fff;">
                                <div id="noSubjectsMsg"
                                    style="display:none;padding:12px 14px;font-size:12px;color:var(--ink3);font-style:italic;">
                                    No subjects attached to this class yet.</div>

                                <div id="coreSubjectsSection" style="display:none;">
                                    <div
                                        style="padding:6px 14px;background:#f0fdf4;border-bottom:1px solid #bbf7d0;display:flex;align-items:center;gap:6px;">
                                        <span
                                            style="width:5px;height:5px;border-radius:50%;background:#059669;display:block;flex-shrink:0;"></span>
                                        <span
                                            style="font-size:10px;font-weight:700;color:#065f46;letter-spacing:.06em;text-transform:uppercase;">Core
                                            Subjects</span>
                                    </div>
                                    <div id="coreSubjectsList"
                                        style="padding:10px 14px;display:flex;flex-wrap:wrap;gap:6px;"></div>
                                </div>

                                <div id="mandatoryElectivesSection" style="display:none;">
                                    <div
                                        style="padding:6px 14px;background:#fffbeb;border-top:1px solid #fde68a;border-bottom:1px solid #fde68a;display:flex;align-items:center;gap:6px;">
                                        <span
                                            style="width:5px;height:5px;border-radius:50%;background:#f59e0b;display:block;flex-shrink:0;"></span>
                                        <span
                                            style="font-size:10px;font-weight:700;color:#78350f;letter-spacing:.06em;text-transform:uppercase;">Mandatory
                                            Electives</span>
                                    </div>
                                    <div id="mandatoryElectivesList"
                                        style="padding:10px 14px;display:flex;flex-wrap:wrap;gap:6px;"></div>
                                </div>

                                <div id="groupedElectivesSection" style="display:none;">
                                    <div
                                        style="padding:6px 14px;background:#fdf4ff;border-top:1px solid #e9d5ff;border-bottom:1px solid #e9d5ff;display:flex;align-items:center;gap:6px;">
                                        <span
                                            style="width:5px;height:5px;border-radius:50%;background:#a855f7;display:block;flex-shrink:0;"></span>
                                        <span
                                            style="font-size:10px;font-weight:700;color:#581c87;letter-spacing:.06em;text-transform:uppercase;">Elective
                                            Subjects — choose one per group</span>
                                    </div>
                                    <div id="groupedElectivesContainer"
                                        style="padding:10px 14px;display:flex;flex-direction:column;gap:10px;"></div>
                                    <div id="electiveGroupError" style="display:none;margin:0 14px 10px;padding:8px 12px;background:#fef2f2;border:1px solid #fecaca;border-radius:8px;font-size:12.5px;font-weight:600;color:#dc2626;">
                                        ⚠ Please select one subject from each group before submitting.
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="field">
                            <label class="field-label">Residential Address <span class="req">*</span></label>
                            <input type="text" name="address"
                                value="{{ old('address', $student->residential_address ?? $student->address) }}"
                                class="field-input {{ $errors->has('address') ? 'err' : '' }}" required
                                id="studentAddress" placeholder="Full residential address">
                        </div>

                    </div>
                </div>
            </div>

            {{-- ── 3. HEALTH INFORMATION ── --}}
            <div class="scard">
                <div class="scard-head">
                    <div class="scard-icon" style="background:#fff7ed">
                        <svg style="color:#ea580c" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z" />
                        </svg>
                    </div>
                    <div>
                        <p class="scard-title">Health Information</p>
                        <p class="scard-sub">All fields are optional</p>
                    </div>
                </div>
                <div class="scard-body">
                    @php $health = $student->healthRecord; @endphp
                    <div class="form-grid-2">
                        <div class="field">
                            <label class="field-label">Known Disabilities</label>
                            <input type="text" name="disabilities"
                                value="{{ old('disabilities', $health?->disabilities) }}" class="field-input"
                                placeholder="None">
                        </div>
                        <div class="field">
                            <label class="field-label">Medical Conditions / Medications</label>
                            <input type="text" name="medical_conditions"
                                value="{{ old('medical_conditions', $health?->medical_conditions ?? $health?->known_conditions) }}"
                                class="field-input" placeholder="None">
                        </div>
                        <div class="field">
                            <label class="field-label">Known Allergies</label>
                            <input type="text" name="known_allergies"
                                value="{{ old('known_allergies', $health?->allergies) }}" class="field-input"
                                placeholder="None">
                        </div>
                    </div>
                </div>
            </div>

            {{-- ── 4. PARENT / GUARDIAN 1 ── --}}
            @php
                $g1 = $student->guardians->where('priority', 'primary')->first();
                $g2 = $student->guardians->where('priority', 'secondary')->first();
            @endphp
            <div class="scard">
                <div class="scard-head">
                    <div class="scard-icon" style="background:#fdf4ff">
                        <svg style="color:#9333ea" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                    </div>
                    <div>
                        <p class="scard-title">Parent / Guardian 1 <span class="req">*</span></p>
                        <p class="scard-sub">A portal account will be created for Parent 1 if an email is provided</p>
                    </div>
                </div>
                <div class="scard-body">
                    <div class="form-grid-2">
                        <div class="field">
                            <label class="field-label">Full Name <span class="req">*</span></label>
                            <input type="text" name="g1_name" value="{{ old('g1_name', $g1?->name) }}"
                                class="field-input {{ $errors->has('g1_name') ? 'err' : '' }}" required>
                        </div>
                        <div class="field">
                            <label class="field-label">Relationship <span class="req">*</span></label>
                            <select name="g1_relationship"
                                class="field-input {{ $errors->has('g1_relationship') ? 'err' : '' }}" required>
                                <option value="">Select...</option>
                                @foreach (['father', 'mother', 'grandmother', 'grandfather', 'brother', 'sister', 'uncle', 'aunt', 'guardian', 'other'] as $rel)
                                    <option value="{{ $rel }}"
                                        {{ old('g1_relationship', $g1?->relationship) === $rel ? 'selected' : '' }}>
                                        {{ ucfirst($rel) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="field">
                            <label class="field-label">Phone Number <span class="req">*</span></label>
                            <input type="tel" name="g1_phone" data-phone data-phone-other="Put the other parent’s number under Parent 2." value="{{ old('g1_phone', $g1?->phone_number) }}"
                                class="field-input {{ $errors->has('g1_phone') ? 'err' : '' }}" required>
                        </div>
                        <div class="field">
                            <label class="field-label">Email <span class="field-note">(for portal
                                    account)</span></label>
                            <input type="email" name="g1_email" value="{{ old('g1_email', $g1?->email) }}"
                                class="field-input" placeholder="parent@email.com">
                        </div>
                        <div class="field">
                            <label class="field-label">Occupation <span class="req">*</span></label>
                            <input type="text" name="g1_occupation"
                                value="{{ old('g1_occupation', $g1?->occupation) }}"
                                class="field-input {{ $errors->has('g1_occupation') ? 'err' : '' }}" required>
                        </div>
                        <div class="field">
                            <label class="field-label">Home Town <span class="req">*</span></label>
                            <input type="text" name="g1_hometown"
                                value="{{ old('g1_hometown', $g1?->hometown) }}"
                                class="field-input {{ $errors->has('g1_hometown') ? 'err' : '' }}" required
                                id="g1Hometown">
                        </div>
                        <div class="field col-span-2">
                            <div
                                style="display:flex;align-items:center;justify-content:space-between;margin-bottom:6px">
                                <label class="field-label" style="margin:0">Address <span
                                        class="req">*</span></label>
                                <label
                                    style="display:flex;align-items:center;gap:6px;font-size:12px;color:var(--ink2);cursor:pointer">
                                    <input type="checkbox" onchange="copyStudentAddress('g1Address')"
                                        style="accent-color:var(--g);width:14px;height:14px">
                                    Same as student's address
                                </label>
                            </div>
                            <input type="text" name="g1_address" id="g1Address"
                                value="{{ old('g1_address', $g1?->address) }}"
                                class="field-input {{ $errors->has('g1_address') ? 'err' : '' }}" required>
                        </div>
                    </div>
                </div>
            </div>

            {{-- ── 5. PARENT / GUARDIAN 2 ── --}}
            <div class="scard">
                <div class="scard-head">
                    <div class="scard-icon" style="background:#fff7ed">
                        <svg style="color:#ea580c" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                    </div>
                    <div>
                        <p class="scard-title">Parent / Guardian 2 <span class="req">*</span></p>
                        <p class="scard-sub">Must have a different relationship from Parent 1</p>
                    </div>
                </div>
                <div class="scard-body">
                    <div class="form-grid-2">
                        <div class="field">
                            <label class="field-label">Full Name <span class="req">*</span></label>
                            <input type="text" name="g2_name" value="{{ old('g2_name', $g2?->name) }}"
                                class="field-input {{ $errors->has('g2_name') ? 'err' : '' }}" required>
                        </div>
                        <div class="field">
                            <label class="field-label">Relationship <span class="req">*</span></label>
                            <select name="g2_relationship"
                                class="field-input {{ $errors->has('g2_relationship') ? 'err' : '' }}" required>
                                <option value="">Select...</option>
                                @foreach (['father', 'mother', 'grandmother', 'grandfather', 'brother', 'sister', 'uncle', 'aunt', 'guardian', 'other'] as $rel)
                                    <option value="{{ $rel }}"
                                        {{ old('g2_relationship', $g2?->relationship) === $rel ? 'selected' : '' }}>
                                        {{ ucfirst($rel) }}</option>
                                @endforeach
                            </select>
                            @error('g2_relationship')
                                <p class="field-err">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="field">
                            <label class="field-label">Phone Number <span class="req">*</span></label>
                            <input type="tel" name="g2_phone" data-phone data-phone-other="Put the other parent’s number under Parent 1." value="{{ old('g2_phone', $g2?->phone_number) }}"
                                class="field-input {{ $errors->has('g2_phone') ? 'err' : '' }}" required>
                        </div>
                        <div class="field">
                            <label class="field-label">Email</label>
                            <input type="email" name="g2_email" value="{{ old('g2_email', $g2?->email) }}"
                                class="field-input">
                        </div>
                        <div class="field">
                            <label class="field-label">Occupation <span class="req">*</span></label>
                            <input type="text" name="g2_occupation"
                                value="{{ old('g2_occupation', $g2?->occupation) }}"
                                class="field-input {{ $errors->has('g2_occupation') ? 'err' : '' }}" required>
                        </div>
                        <div class="field">
                            <label class="field-label">Home Town <span class="req">*</span></label>
                            <input type="text" name="g2_hometown"
                                value="{{ old('g2_hometown', $g2?->hometown) }}"
                                class="field-input {{ $errors->has('g2_hometown') ? 'err' : '' }}" required
                                id="g2Hometown">
                        </div>
                        <div class="field col-span-2">
                            <div
                                style="display:flex;align-items:center;justify-content:space-between;margin-bottom:6px">
                                <label class="field-label" style="margin:0">Address <span
                                        class="req">*</span></label>
                                <label
                                    style="display:flex;align-items:center;gap:6px;font-size:12px;color:var(--ink2);cursor:pointer">
                                    <input type="checkbox" onchange="copyStudentAddress('g2Address')"
                                        style="accent-color:var(--g);width:14px;height:14px">
                                    Same as student's address
                                </label>
                            </div>
                            <input type="text" name="g2_address" id="g2Address"
                                value="{{ old('g2_address', $g2?->address) }}"
                                class="field-input {{ $errors->has('g2_address') ? 'err' : '' }}" required>
                        </div>
                    </div>
                </div>
            </div>

            {{-- ── 6. DOCUMENT UPLOAD ── --}}
            @php
                $allDone = $totalDocs > 0 && $uploadedDocs >= $totalDocs;
                $pct     = $totalDocs > 0 ? min(100, round(($uploadedDocs / $totalDocs) * 100)) : 0;
            @endphp
            <div class="scard">
                <div class="scard-head">
                    <div class="scard-icon" style="background:{{ $allDone ? '#dcfce7' : '#f0fdf4' }}">
                        @if($allDone)
                        <svg style="color:#059669" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                        </svg>
                        @else
                        <svg style="color:#059669" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                        </svg>
                        @endif
                    </div>
                    <div style="flex:1;min-width:0">
                        <p class="scard-title">{{ $allDone ? 'All Documents Uploaded ✓' : 'Required Documents' }}</p>
                        <p class="scard-sub">
                            @if($allDone)
                                All {{ $totalDocs }} documents have been submitted for review.
                            @else
                                <span id="docUploadCounter">{{ $uploadedDocs }}/{{ $totalDocs }}</span> uploaded · Drag a file onto a card to upload
                            @endif
                            @if($errors->has('documents'))
                                <span style="color:#ef4444;font-weight:600"> — {{ $errors->first('documents') }}</span>
                            @endif
                        </p>
                        {{-- Progress bar --}}
                        <div style="display:flex;align-items:center;gap:8px;margin-top:8px">
                            <div class="doc-progress-wrap" style="flex:1" id="docProgressWrap">
                                <div class="doc-progress-bar" id="docProgressBar"
                                     style="width:{{ $pct }}%; {{ $allDone ? 'background:#059669' : '' }}"></div>
                            </div>
                            <span id="docProgressLabel" style="font-size:11px;color:var(--ink3);white-space:nowrap">{{ $uploadedDocs }} of {{ $totalDocs }} uploaded</span>
                        </div>
                    </div>
                </div>

                <div class="scard-body">
                    @if($docTypes->isEmpty())
                        <p style="text-align:center;color:var(--ink3);font-size:13px;padding:16px 0">No document types configured by the school yet.</p>
                    @else
                        {{-- Completion celebration --}}
                        <div class="doc-complete-banner" id="docCompleteBanner" style="{{ $allDone ? '' : 'display:none' }}">
                            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            All documents submitted! The admissions office will review them shortly.
                        </div>

                        <div class="doc-grid">
                            @foreach($docTypes as $type)
                            @php
                                $doc     = $documents->get($type->id);
                                $status  = $doc?->status ?? null;
                                $cardCls = match($status) { 'approved'=>'uploaded', 'rejected'=>'rejected', 'pending'=>'pending', default=>'' };
                            @endphp
                            <div class="doc-card {{ $cardCls }}"
                                 data-type-id="{{ $type->id }}"
                                 data-type-name="{{ addslashes($type->name) }}"
                                 ondragover="docCardDragOver(event,this)"
                                 ondragleave="docCardDragLeave(this)"
                                 ondrop="docCardDrop(event,this)">

                                {{-- Icon --}}
                                <div class="doc-icon {{ $doc ? '' : 'doc-icon-empty' }}"
                                     style="background:{{ $status==='approved' ? '#dcfce7' : ($status==='rejected' ? '#fee2e2' : ($doc ? '#fef3c7' : 'transparent')) }}">
                                    @if($status === 'approved')
                                        <svg style="width:18px;height:18px;color:#059669" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                    @elseif($status === 'rejected')
                                        <svg style="width:18px;height:18px;color:#dc2626" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                    @elseif($doc)
                                        <svg style="width:18px;height:18px;color:#d97706" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                    @else
                                        <svg style="width:16px;height:16px;color:#9ca3af" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"/></svg>
                                    @endif
                                </div>

                                {{-- Info --}}
                                <div class="doc-info">
                                    <div class="doc-name">
                                        {{ $type->name }}
                                        @if($type->is_mandatory)
                                            <span style="color:#ef4444;font-size:12px;font-weight:700" title="Mandatory">*</span>
                                        @else
                                            <span class="badge-optional">Optional</span>
                                        @endif
                                    </div>
                                    <div class="doc-hint">PDF only · Max 10 MB</div>

                                    @if($doc && $status !== 'rejected')
                                        <div class="doc-meta">{{ $doc->original_filename }} · {{ $doc->created_at?->format('d M Y') }}</div>
                                    @elseif(!$doc)
                                        <div class="doc-meta" style="font-style:italic">Not uploaded — drag a file here or click Upload</div>
                                    @endif

                                    @if($status === 'rejected' && $doc->rejection_note)
                                    <div class="doc-reject-banner">
                                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.732-.833-2.5 0L4.268 16.5c-.77.833.192 2.5 1.732 2.5z"/></svg>
                                        <span><strong>Rejected:</strong> {{ $doc->rejection_note }}</span>
                                    </div>
                                    @endif
                                </div>

                                {{-- Actions --}}
                                <div class="doc-actions">
                                    @if($status === 'approved')
                                        <span class="doc-badge badge-approved">✓ Approved</span>
                                        <button type="button" class="btn-replace"
                                                onclick="openUploadModal({{ $type->id }}, '{{ addslashes($type->name) }}')">Replace</button>
                                    @elseif($status === 'pending')
                                        <span class="doc-badge badge-pending">Under Review</span>
                                        <button type="button" class="btn-replace"
                                                onclick="openUploadModal({{ $type->id }}, '{{ addslashes($type->name) }}')">Replace</button>
                                    @elseif($status === 'rejected')
                                        <button type="button" class="btn-upload"
                                                onclick="openUploadModal({{ $type->id }}, '{{ addslashes($type->name) }}')">↑ Re-upload</button>
                                    @else
                                        <button type="button" class="btn-upload"
                                                onclick="openUploadModal({{ $type->id }}, '{{ addslashes($type->name) }}')">↑ Upload</button>
                                    @endif
                                </div>
                            </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>

            <div class="submit-wrap">
                <p style="font-size:13px;color:var(--ink2);margin-bottom:16px;line-height:1.6">
                    By submitting this form you confirm that all information provided is accurate and complete.
                    All required documents must be uploaded before submission.
                    Fields marked <span style="color:#ef4444">*</span> are mandatory.
                </p>
                <button type="submit" class="btn-submit" id="submitBtn">
                    <svg id="submitIcon" style="flex-shrink:0;"
                         fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span id="submitText">Submit Admission Form</span>
                </button>
            </div>

        </form>
    </div>

    {{-- ═══ UPLOAD MODAL — outside main form to avoid nested form issue ═══ --}}
    <div x-data="docUpload()" id="uploadModalPortal"
        @open-upload.window="openModal($event.detail.id, $event.detail.name, $event.detail.file ?? null)">
        <div x-show="open" x-cloak class="upload-modal" @click.self="closeModal()">
            <div class="upload-inner">
                <div class="upload-header">
                    <div>
                        <h3>Upload Document</h3>
                        <p x-text="typeName"></p>
                    </div>
                    <button type="button" class="upload-close" @click="closeModal()">×</button>
                </div>
                <div class="upload-body">
                    <input type="file" x-ref="fi" accept=".pdf,application/pdf"
                        style="display:none!important" @change="handleChange($event)">
                    <div class="dropzone" :class="fileName ? 'has-file' : ''" @click="$refs.fi.click()"
                        @dragover.prevent @drop.prevent="handleDrop($event)">
                        <template x-if="!fileName">
                            <div class="dropzone-ph">
                                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                        d="M9 13h6m-3-3v6m5 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                </svg>
                                <p>Click to browse or drag &amp; drop</p>
                                <span>PDF only · max 10 MB</span>
                            </div>
                        </template>
                        <template x-if="fileName">
                            <div class="file-info">
                                <svg fill="currentColor" viewBox="0 0 20 20"
                                    style="width:28px;height:28px;color:#dc2626">
                                    <path fill-rule="evenodd"
                                        d="M4 4a2 2 0 012-2h4.586A2 2 0 0112 2.586L15.414 6A2 2 0 0116 7.414V16a2 2 0 01-2 2H6a2 2 0 01-2-2V4z" />
                                </svg>
                                <div style="text-align:left">
                                    <p style="font-size:13px;font-weight:600;color:var(--ink)" x-text="fileName"></p>
                                    <p style="font-size:11px;color:var(--ink3)" x-text="fileSize"></p>
                                </div>
                                <button type="button" @click.stop="clearFile()"
                                    style="background:none;border:none;cursor:pointer;color:var(--ink3);font-size:18px;line-height:1;margin-left:8px">×</button>
                            </div>
                        </template>
                    </div>
                    <p x-show="fileErr" x-text="fileErr"
                        style="color:#ef4444;font-size:12px;margin:8px 0;font-weight:500"></p>
                    <p x-show="uploadErr" x-text="uploadErr"
                        style="color:#ef4444;font-size:12px;margin:8px 0;font-weight:500"></p>
                    <div style="display:flex;gap:10px;margin-top:16px">
                        <button type="button" class="btn-cancel" @click="closeModal()">Cancel</button>
                        <button type="button" class="btn-upload-confirm" :disabled="!fileName || submitting"
                            @click="submitUpload()">
                            <span x-show="!submitting">Upload PDF</span>
                            <span x-show="submitting" x-cloak>Uploading…</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- ── 7. SUBMIT ── --}}


    {{-- ═══ CROP MODAL ═══ --}}
    <div class="crop-modal" id="cropModal" style="display:none">
        <div class="crop-inner">
            <div class="crop-header">
                <h3>Crop Your Photo <span class="crop-ratio-chip">1:1 ID card</span></h3>
                <button type="button" class="crop-close" onclick="closeCropModal()">×</button>
            </div>
            <div class="crop-canvas-wrap">
                <img id="cropImage" src="" alt="Crop preview">
            </div>
            <div class="crop-toolbar">
                <button type="button" class="crop-btn-tool" onclick="rotateCrop(-90)" title="Rotate 90° left">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9"/>
                    </svg>
                    ↺ 90°
                </button>
                <button type="button" class="crop-btn-tool" onclick="rotateCrop(90)" title="Rotate 90° right">
                    ↻ 90°
                    <svg style="transform:scaleX(-1)" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9"/>
                    </svg>
                </button>
                <span class="crop-toolbar-sep"></span>
                <button type="button" class="crop-btn-tool" onclick="zoomCrop(-0.15)" title="Zoom out">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0zM13 10H7"/>
                    </svg>
                </button>
                <button type="button" class="crop-btn-tool" onclick="zoomCrop(0.15)" title="Zoom in">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0zM10 7v3m0 0v3m0-3h3m-3 0H7"/>
                    </svg>
                </button>
                <span class="crop-toolbar-sep"></span>
                <button type="button" class="crop-btn-tool" onclick="resetCrop()" title="Reset">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                    </svg>
                    Reset
                </button>
            </div>
            <div class="crop-footer">
                <button type="button" class="btn-crop btn-crop-cancel" onclick="closeCropModal()">Cancel</button>
                <button type="button" class="btn-crop btn-crop-confirm" onclick="confirmCrop()">✓ Use This
                    Photo</button>
            </div>
        </div>
    </div>

    <script>
        // ── Alpine component for document upload — AJAX, no page reload ──
        function docUpload() {
            return {
                open: false,
                typeId: null,
                typeName: '',
                fileName: '',
                fileSize: '',
                fileErr: '',
                uploadErr: '',
                submitting: false,
                selectedFile: null,

                openModal(id, name, preloadedFile = null) {
                    this.typeId = id;
                    this.typeName = name;
                    this.fileName = '';
                    this.fileSize = '';
                    this.fileErr = '';
                    this.uploadErr = '';
                    this.submitting = false;
                    this.selectedFile = null;
                    this.open = true;
                    if (preloadedFile) {
                        this.$nextTick(() => this.validate(preloadedFile));
                    }
                },
                closeModal() {
                    this.open = false;
                },

                handleChange(e) {
                    this.validate(e.target.files[0]);
                },
                handleDrop(e) {
                    const f = e.dataTransfer.files[0];
                    if (f) {
                        this.$refs.fi.files = e.dataTransfer.files;
                        this.validate(f);
                    }
                },
                validate(f) {
                    this.fileErr = '';
                    this.selectedFile = null;
                    if (!f) return;
                    if (f.type !== 'application/pdf' && !f.name.toLowerCase().endsWith('.pdf')) {
                        this.fileErr = 'Only PDF files are accepted.';
                        this.$refs.fi.value = '';
                        this.fileName = '';
                        return;
                    }
                    if (f.size > 10 * 1024 * 1024) {
                        this.fileErr = 'File too large. Max 10 MB.';
                        this.$refs.fi.value = '';
                        this.fileName = '';
                        return;
                    }
                    this.selectedFile = f;
                    this.fileName = f.name;
                    this.fileSize = (f.size / 1024).toFixed(0) + ' KB';
                },
                clearFile() {
                    this.$refs.fi.value = '';
                    this.fileName = '';
                    this.fileSize = '';
                    this.fileErr = '';
                    this.selectedFile = null;
                },

                async submitUpload() {
                    if (!this.selectedFile || this.submitting) return;
                    this.submitting = true;
                    this.uploadErr = '';

                    const fd = new FormData();
                    fd.append('file', this.selectedFile);
                    fd.append('document_type_id', this.typeId);
                    fd.append('_token', document.querySelector('meta[name=csrf-token]').content);

                    try {
                        const resp = await fetch('{{ route('student.admission-form.upload') }}', {
                            method: 'POST',
                            body: fd,
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest'
                            }
                        });

                        const data = await resp.json();

                        if (data.success) {
                            this.closeModal();
                            updateDocCard(this.typeId, data.doc);
                            showDocSuccess(data.message || 'Document uploaded successfully.');
                            // Update upload counter badge
                            const counter = document.getElementById('docUploadCounter');
                            if (counter && data.uploaded_count !== undefined && data.total_count !== undefined) {
                                counter.textContent = data.uploaded_count + '/' + data.total_count + ' uploaded';
                            }
                        } else {
                            this.uploadErr = data.message || 'Upload failed. Please try again.';
                        }
                    } catch (e) {
                        this.uploadErr = 'Connection error. Please try again.';
                    } finally {
                        this.submitting = false;
                    }
                }
            };
        }

        // Drag-and-drop on doc cards
        function docCardDragOver(e, card) {
            e.preventDefault();
            card.classList.add('drag-over');
        }
        function docCardDragLeave(card) {
            card.classList.remove('drag-over');
        }
        function docCardDrop(e, card) {
            e.preventDefault();
            card.classList.remove('drag-over');
            const files = e.dataTransfer?.files;
            openUploadModal(card.dataset.typeId, card.dataset.typeName, files?.[0] ?? null);
        }

        // Update doc card after successful upload (no page reload)
        function updateDocCard(typeId, doc) {
            const card = document.querySelector(`[data-type-id="${typeId}"]`);
            if (!card) return;

            // Update card class
            card.className = 'doc-card pending';

            // Update icon
            const iconEl = card.querySelector('.doc-icon');
            if (iconEl) {
                iconEl.className = 'doc-icon';
                iconEl.style.background = '#fef3c7';
                iconEl.innerHTML = '<svg style="width:18px;height:18px;color:#d97706" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>';
            }

            // Update doc-meta (filename + date)
            let metaEl = card.querySelector('.doc-meta');
            if (!metaEl) {
                metaEl = document.createElement('div');
                metaEl.className = 'doc-meta';
                card.querySelector('.doc-info')?.appendChild(metaEl);
            }
            metaEl.style.fontStyle = '';
            metaEl.textContent = (doc.filename || doc.original_filename || 'Uploaded') + ' · Just now';

            // Remove rejection banner if present
            card.querySelector('.doc-reject-banner')?.remove();

            // Update doc-actions
            const actionsEl = card.querySelector('.doc-actions');
            if (actionsEl) {
                actionsEl.innerHTML =
                    '<span class="doc-badge badge-pending">Under Review</span>' +
                    `<button type="button" class="btn-replace" onclick="openUploadModal(${typeId}, '${(card.dataset.typeName||'').replace(/'/g,"\\'")}')">Replace</button>`;
            }

            // Update progress bar
            updateDocProgress();
        }

        // Recalculate & update the progress bar after each upload
        function updateDocProgress() {
            const cards = document.querySelectorAll('.doc-card');
            const total = cards.length;
            let uploaded = 0;
            cards.forEach(c => {
                if (c.classList.contains('uploaded') || c.classList.contains('pending')) uploaded++;
            });
            const pct = total > 0 ? Math.min(100, Math.round((uploaded / total) * 100)) : 0;
            const bar = document.getElementById('docProgressBar');
            const label = document.getElementById('docProgressLabel');
            if (bar) bar.style.width = pct + '%';
            if (label) label.textContent = uploaded + ' of ' + total + ' uploaded';
            if (pct === 100) {
                document.getElementById('docCompleteBanner')?.style && (document.getElementById('docCompleteBanner').style.display = 'flex');
            }
        }

        function showDocSuccess(msg) {
            let el = document.getElementById('docSuccessFlash');
            if (!el) {
                el = document.createElement('div');
                el.id = 'docSuccessFlash';
                el.className = 'flash flash-success';
                el.style.cssText =
                    'position:fixed;top:80px;right:24px;z-index:9999;max-width:340px;animation:slideIn .3s ease';
                document.body.appendChild(el);
            }
            el.innerHTML =
                '<svg fill="none" viewBox="0 0 24 24" stroke="currentColor" style="width:18px;height:18px;flex-shrink:0"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg><span>' +
                msg + '</span>';
            el.style.display = 'flex';
            clearTimeout(el._timer);
            el._timer = setTimeout(() => el.style.display = 'none', 4000);
        }

        // Bridge: called by inline buttons and drag-drop on doc cards
        function openUploadModal(id, name, preloadedFile = null) {
            const portal = document.getElementById('uploadModalPortal');
            if (portal && portal._x_dataStack) {
                const comp = portal._x_dataStack[0];
                if (comp) {
                    comp.openModal(id, name, preloadedFile);
                    return;
                }
            }
            window.dispatchEvent(new CustomEvent('open-upload', {
                detail: { id, name, file: preloadedFile }
            }));
        }

        // ── Alpine component for admission form ──
        function admissionForm() {
            return {
                closeCrop() {
                    closeCropModal();
                },
                closeUpload() {}
            };
        }

        // ── Photo crop ──
        let cropper = null;

        // ── Class Subjects ──────────────────────────────────────
        const classSubjectsData = @json($classSubjectsData ?? []);

        // Debug: log what data we have
        console.log('Class subjects data:', classSubjectsData);

        function onClassChange(selectEl) {
            console.log('Class changed to:', selectEl.value, 'Data:', classSubjectsData[selectEl.value]);
            const classId = selectEl.value;
            const preview = document.getElementById('subjectsPreview');
            const noMsg = document.getElementById('noSubjectsMsg');

            document.querySelectorAll('.subject-hidden-input').forEach(el => el.remove());

            if (!classId) {
                preview.style.display = 'none';
                return;
            }

            // Show preview even if no subjects attached yet
            preview.style.display = 'block';

            if (!classSubjectsData[classId]) {
                // Class exists but has no subjects attached
                document.getElementById('coreSubjectsSection').style.display = 'none';
                document.getElementById('mandatoryElectivesSection').style.display = 'none';
                document.getElementById('groupedElectivesSection').style.display = 'none';
                noMsg.style.display = 'block';
                return;
            }

            const data = classSubjectsData[classId];
            const hasCore = data.core && data.core.length > 0;
            const hasMandatory = data.elective_mandatory && data.elective_mandatory.length > 0;
            const hasGrouped = data.elective_group && Object.keys(data.elective_group).length > 0;

            // Clear all previous subject inputs
            document.querySelectorAll('.subject-hidden-input').forEach(el => el.remove());

            // Chip style for fixed subjects
            const chip = (name, color) =>
                `<span style="display:inline-flex;align-items:center;gap:5px;font-size:12.5px;font-weight:500;color:#374151;padding:4px 11px;background:#fafafa;border:1px solid #e5e7eb;border-radius:7px;letter-spacing:.01em;">
            <svg style="width:11px;height:11px;flex-shrink:0;color:${color};" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
            ${name}
        </span>`;

            // Core subjects
            const coreSection = document.getElementById('coreSubjectsSection');
            const coreList = document.getElementById('coreSubjectsList');
            coreList.innerHTML = '';
            if (hasCore) {
                data.core.forEach(s => {
                    coreList.innerHTML += chip(s.name, '#1d4ed8');
                    coreList.innerHTML +=
                        `<input type="hidden" name="subject_ids[]" value="${s.id}" class="subject-hidden-input">`;
                });
                coreSection.style.display = 'block';
            } else {
                coreSection.style.display = 'none';
            }

            // Mandatory electives
            const mandSection = document.getElementById('mandatoryElectivesSection');
            const mandList = document.getElementById('mandatoryElectivesList');
            mandList.innerHTML = '';
            if (hasMandatory) {
                data.elective_mandatory.forEach(s => {
                    mandList.innerHTML += chip(s.name, '#d97706');
                    mandList.innerHTML +=
                        `<input type="hidden" name="subject_ids[]" value="${s.id}" class="subject-hidden-input">`;
                });
                mandSection.style.display = 'block';
            } else {
                mandSection.style.display = 'none';
            }

            // Grouped electives — compact radio button groups
            const groupSection = document.getElementById('groupedElectivesSection');
            const groupContainer = document.getElementById('groupedElectivesContainer');
            groupContainer.innerHTML = '';
            if (hasGrouped) {
                Object.entries(data.elective_group).forEach(([groupName, subjects]) => {
                    const radioName = `elective_group_${groupName.replace(/\s+/g,'_')}`;
                    let options = subjects.map((s, i) =>
                        `<label style="display:inline-flex;align-items:center;gap:7px;cursor:pointer;padding:5px 13px;border-radius:8px;border:1.5px solid #e5e7eb;background:#fff;font-size:12.5px;font-weight:400;color:#374151;transition:all .12s;">
                    <input type="radio" name="${radioName}" value="${s.id}" class="subject-hidden-input" style="accent-color:#a855f7;width:13px;height:13px;"
                           onchange="Array.from(this.form.elements['${radioName}']).forEach(r=>{const l=r.closest('label');l.style.borderColor=r.checked?'#a855f7':'#e5e7eb';l.style.background=r.checked?'#faf5ff':'#fff';l.style.color=r.checked?'#7c3aed':'#374151';l.style.fontWeight=r.checked?'600':'400';})">
                    ${s.name}
                </label>`
                    ).join('');
                    groupContainer.innerHTML +=
                        `<div>
                    <p style="font-size:10px;font-weight:700;color:#6b7280;text-transform:uppercase;letter-spacing:.05em;margin-bottom:6px;">Group ${groupName}</p>
                    <div style="display:flex;flex-wrap:wrap;gap:6px;">${options}</div>
                </div>`;
                });
                groupSection.style.display = 'block';
            } else {
                groupSection.style.display = 'none';
            }

            const hasAny = hasCore || hasMandatory || hasGrouped;
            noMsg.style.display = hasAny ? 'none' : 'block';
            preview.style.display = 'block';
        }

        // Trigger on page load if class already selected
        document.addEventListener('DOMContentLoaded', () => {
            const sel = document.getElementById('classSelectField');
            if (sel && sel.value) onClassChange(sel);
        });
        // ── End Class Subjects ───────────────────────────────────

        let _cropObjectUrl  = null; // track so we can revoke previous
        let _croppedFile    = null; // the File ready to send to the server on submit
        let _previewBlobUrl = null; // blob URL backing the live preview — revoked when replaced

        function onPhotoSelected(event) {
            const file = event.target.files[0];
            if (!file) return;
            if (!file.type.startsWith('image/')) {
                alert('Please select an image file.');
                return;
            }
            if (file.size > 5 * 1024 * 1024) {
                alert('Image too large. Max 5 MB.');
                return;
            }

            // Destroy old cropper
            if (cropper) {
                try {
                    cropper.destroy();
                } catch (e) {}
                cropper = null;
            }

            // Revoke previous object URL to free memory
            if (_cropObjectUrl) {
                URL.revokeObjectURL(_cropObjectUrl);
                _cropObjectUrl = null;
            }

            // Create a blob URL — synchronous and reliable in all browsers
            _cropObjectUrl = URL.createObjectURL(file);

            const modal = document.getElementById('cropModal');
            const img = document.getElementById('cropImage');

            // Fully reset the img element
            img.src = '';
            img.removeAttribute('src');
            img.style.cssText = 'display:block;max-width:100%;';

            // Show modal so layout is established
            modal.style.display = 'flex';

            // Give browser one frame to render the modal, then load image
            requestAnimationFrame(function() {
                img.onload = function() {
                    if (cropper) {
                        try {
                            cropper.destroy();
                        } catch (e) {}
                        cropper = null;
                    }
                    cropper = new Cropper(img, {
                        aspectRatio: 1,
                        viewMode: 1,
                        dragMode: 'move',
                        autoCropArea: 0.9,
                        guides: true,
                        center: true,
                        highlight: true,
                        cropBoxMovable: true,
                        cropBoxResizable: true,
                        toggleDragModeOnDblclick: false,
                        background: false,
                        responsive: true,
                        checkCrossOrigin: false,
                    });
                };
                img.onerror = function() {
                    console.error('Image failed to load');
                    alert('Could not load image. Please try a different file.');
                    modal.style.display = 'none';
                };
                img.src = _cropObjectUrl;
            });

            event.target.value = '';
        }

        function closeCropModal() {
            document.getElementById('cropModal').style.display = 'none';
            if (cropper) {
                try {
                    cropper.destroy();
                } catch (e) {}
                cropper = null;
            }
            if (_cropObjectUrl) {
                URL.revokeObjectURL(_cropObjectUrl);
                _cropObjectUrl = null;
            }
        }

        function rotateCrop(deg) { if (cropper) cropper.rotate(deg); }
        function zoomCrop(ratio) { if (cropper) cropper.zoom(ratio); }
        function resetCrop()     { if (cropper) cropper.reset(); }

        function confirmCrop() {
            if (!cropper) return;
            const canvas = cropper.getCroppedCanvas({
                width: 600,
                height: 600,
                imageSmoothingQuality: 'high'
            });
            if (!canvas) {
                alert('Could not crop image. Please try again.');
                return;
            }
            canvas.toBlob(function(blob) {
                if (!blob) { alert('Could not extract image data. Try a different file.'); return; }
                // Stash the File for the submit interceptor — sent as a real multipart upload.
                _croppedFile = new File([blob], 'photo.jpg', { type: 'image/jpeg' });
                // Update preview via a blob URL — more reliable than data URLs across browsers.
                if (_previewBlobUrl) URL.revokeObjectURL(_previewBlobUrl);
                _previewBlobUrl = URL.createObjectURL(blob);
                const preview = document.getElementById('photoPreview');
                preview.src = _previewBlobUrl;
                preview.style.display = 'block';
                document.getElementById('photoPlaceholder').style.display = 'none';
            }, 'image/jpeg', 0.92);
            closeCropModal();
        }

        // ── Copy student address to parent ──
        function copyStudentAddress(targetId) {
            const studentAddr = document.getElementById('studentAddress')?.value || '';
            const targetInput = document.getElementById(targetId);
            if (targetInput) {
                if (event.target.checked) {
                    targetInput._original = targetInput.value;
                    targetInput.value = studentAddr;
                    targetInput.readOnly = true;
                    targetInput.style.background = '#f0fdf4';
                    targetInput.style.borderColor = '#059669';
                } else {
                    targetInput.value = targetInput._original || '';
                    targetInput.readOnly = false;
                    targetInput.style.background = '';
                    targetInput.style.borderColor = '';
                }
            }
        }

        // ── Submit feedback + elective group validation + photo interceptor ──
        document.getElementById('mainForm').addEventListener('submit', async function(e) {
            // ── Elective group validation ──
            const groupSection = document.getElementById('groupedElectivesSection');
            const errorBox = document.getElementById('electiveGroupError');
            if (groupSection && groupSection.style.display !== 'none') {
                const radios = Array.from(groupSection.querySelectorAll('input[type=radio]'));
                const groups = {};
                radios.forEach(r => { groups[r.name] = groups[r.name] || []; groups[r.name].push(r); });
                const missing = Object.entries(groups).filter(([, rs]) => !rs.some(r => r.checked));
                if (missing.length > 0) {
                    e.preventDefault();
                    const names = missing.map(([name]) => name.replace('elective_group_', 'Group ').replace(/_/g, ' '));
                    errorBox.textContent = '⚠ Please select one subject from: ' + names.join(', ') + '.';
                    errorBox.style.display = 'block';
                    groupSection.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    return;
                }
            }
            if (errorBox) errorBox.style.display = 'none';

            const btn = document.getElementById('submitBtn');
            const SPINNER_HTML = '<svg style="width:18px;height:18px;animation:spin .7s linear infinite" fill="none" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10" stroke="rgba(255,255,255,.3)" stroke-width="3"/><path d="M12 2a10 10 0 0110 10" stroke="#fff" stroke-width="3" stroke-linecap="round"/></svg> Submitting...';
            const RESTORE_HTML = '<svg id="submitIcon" style="flex-shrink:0;" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg><span id="submitText">Submit Admission Form</span>';
            const setLoading = () => { btn.innerHTML = SPINNER_HTML; btn.style.opacity = '0.8'; btn.style.pointerEvents = 'none'; };
            const restoreBtn = () => { btn.innerHTML = RESTORE_HTML; btn.style.opacity = ''; btn.style.pointerEvents = ''; };

            // ── Photo interceptor: if cropped, send via FormData + fetch ──
            // FormData with a real File bypasses every browser quirk around hidden base64 inputs.
            if (_croppedFile) {
                e.preventDefault();
                setLoading();

                const form = this;
                const fd = new FormData(form);
                fd.set('photo', _croppedFile, 'photo.jpg');

                try {
                    const res = await fetch(form.action, {
                        method: 'POST',
                        body: fd,
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json, text/html',
                        },
                        credentials: 'same-origin',
                    });

                    if (res.status === 422) {
                        const data = await res.json().catch(() => ({}));
                        const errs = data.errors ? Object.values(data.errors).flat() : [data.message || 'Validation failed'];
                        alert('Please fix the following:\n\n• ' + errs.join('\n• '));
                        restoreBtn();
                        return;
                    }

                    if (res.redirected || res.ok) {
                        window.location.href = res.url || form.action;
                        return;
                    }

                    throw new Error('HTTP ' + res.status);
                } catch (err) {
                    console.error('Submit failed:', err);
                    alert('Save failed: ' + (err.message || err));
                    restoreBtn();
                }
                return;
            }

            // ── No new crop: let form submit normally ──
            setLoading();
        });

        // ── Icon slides to end on hover ──────────────────────────────
        (function () {
            var btn  = document.getElementById('submitBtn');
            var icon = document.getElementById('submitIcon');
            var txt  = document.getElementById('submitText');
            if (!btn || !icon || !txt) return;

            btn.addEventListener('mouseenter', function () {
                // Move icon by: its own width + gap + text width = full content width
                var dist = icon.offsetWidth + 8 + txt.offsetWidth;
                icon.style.transform = 'translateX(' + dist + 'px)';
            });
            btn.addEventListener('mouseleave', function () {
                icon.style.transform = 'translateX(0)';
            });
        })();
    </script>
@include('partials.phone-check')
</body>

</html>
