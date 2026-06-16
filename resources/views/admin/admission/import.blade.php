@extends('layouts.app')
@section('page_title', 'Student Import')

@section('breadcrumb')
    <a href="{{ route('admin.admission.index') }}" class="hover:text-primary-600 dark:hover:text-primary-400 transition-colors">Students</a>
    <span class="mx-2 text-gray-300 dark:text-gray-600">/</span>
    <span class="text-gray-700 dark:text-gray-300">Import</span>
@endsection

@push('styles')
<link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
<script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>
<style>
/* ═══════════════════════════════════════════════
   IMPORT PAGE — DESIGN SYSTEM
═══════════════════════════════════════════════ */

:root {
  --c-bg:        #f8f9fc;
  --c-surface:   #ffffff;
  --c-border:    #e4e7ef;
  --c-muted:     #6b7280;
  --c-text:      #111827;
  --c-accent:    #4f46e5;
  --c-accent-lt: #eef2ff;
  --c-success:   #059669;
  --c-warn:      #d97706;
  --c-danger:    #dc2626;
  --mono: 'JetBrains Mono', 'Fira Code', monospace;
  --radius: 14px;
  --shadow-sm: 0 1px 3px rgba(0,0,0,.06), 0 1px 2px rgba(0,0,0,.04);
  --shadow-md: 0 4px 16px rgba(0,0,0,.08), 0 2px 6px rgba(0,0,0,.04);
}

.dark {
  --c-bg:      #0d1117;
  --c-surface: #161b22;
  --c-border:  rgba(255,255,255,.08);
  --c-muted:   #8b949e;
  --c-text:    #f0f6fc;
  --c-accent-lt: rgba(79,70,229,.18);
}

body { background: var(--c-bg); }

/* ── Surface / Panel ── */
.ip-panel {
  background: var(--c-surface);
  border: 1px solid var(--c-border);
  border-radius: var(--radius);
  box-shadow: var(--shadow-sm);
}

/* ── Type selector ── */
.type-btn {
  position: relative;
  display: flex; flex-direction: column;
  padding: 20px; border-radius: 12px; cursor: pointer;
  border: 1.5px solid var(--c-border);
  background: var(--c-surface);
  transition: border-color .15s, box-shadow .15s, background .15s;
  text-align: left; width: 100%;
}
.type-btn:hover {
  border-color: #a5b4fc;
  box-shadow: 0 0 0 3px rgba(99,102,241,.08);
}
.type-btn.is-active {
  border-color: var(--c-accent);
  background: var(--c-accent-lt);
  box-shadow: 0 0 0 4px rgba(99,102,241,.12);
}
.type-btn.is-recommended {
  border-color: #a5b4fc;
}
.type-btn .badge-dot {
  position: absolute; top: 14px; right: 14px;
  width: 20px; height: 20px; border-radius: 50%;
  background: var(--c-accent); display: none;
  align-items: center; justify-content: center;
}
.type-btn.is-active .badge-dot { display: flex; }
.type-icon {
  width: 44px; height: 44px; border-radius: 10px;
  display: flex; align-items: center; justify-content: center;
  margin-bottom: 14px; flex-shrink: 0;
}
.type-label { font-size: 14px; font-weight: 600; color: var(--c-text); margin-bottom: 5px; }
.type-desc  { font-size: 12px; color: var(--c-muted); line-height: 1.5; flex: 1; }

/* ── Recommended badge ── */
.badge-recommended {
  display: inline-flex; align-items: center; gap: 3px;
  font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: .06em;
  padding: 2px 7px; border-radius: 99px;
  background: #dbeafe; color: #1d4ed8;
  margin-bottom: 10px; width: fit-content;
}
.dark .badge-recommended { background: rgba(37,99,235,.2); color: #93c5fd; }

/* ── Column chips ── */
.col-chip {
  display: inline-flex; align-items: center;
  padding: 3px 8px; border-radius: 6px; gap: 3px;
  font-family: var(--mono); font-size: 11px; font-weight: 500;
  white-space: nowrap; border: 1px solid transparent;
  background: #f3f4f6; color: #374151; border-color: #e5e7eb;
}
.dark .col-chip { background: rgba(255,255,255,.06); color: #d1d5db; border-color: rgba(255,255,255,.1); }
.col-chip.req { background: #fef2f2; color: #b91c1c; border-color: #fecaca; }
.dark .col-chip.req { background: rgba(220,38,38,.12); color: #fca5a5; border-color: rgba(220,38,38,.25); }

/* ── Drop zone ── */
.dropzone {
  border: 2px dashed var(--c-border); border-radius: 12px;
  display: flex; flex-direction: column; align-items: center; justify-content: center;
  padding: 48px 24px; cursor: pointer;
  transition: border-color .2s, background .2s;
  background: transparent; position: relative;
}
.dropzone:hover, .dropzone.is-over {
  border-color: var(--c-accent);
  background: var(--c-accent-lt);
}
.dropzone.has-file {
  border-style: solid; border-color: var(--c-success);
  background: rgba(5,150,105,.04);
}

/* ── Progress ring ── */
.ring-wrap { position: relative; width: 88px; height: 88px; }
.ring-svg { transform: rotate(-90deg); }
.ring-track { stroke: var(--c-border); stroke-width: 6; fill: none; }
.ring-fill  { stroke: var(--c-accent); stroke-width: 6; fill: none; stroke-linecap: round;
              stroke-dasharray: 251.2; transition: stroke-dashoffset .5s ease; }
.ring-fill.done { stroke: var(--c-success); }
.ring-fill.warn { stroke: var(--c-warn); }
.ring-label {
  position: absolute; inset: 0; display: flex; flex-direction: column;
  align-items: center; justify-content: center;
  font-weight: 700; font-size: 15px; color: var(--c-text);
}

/* ── Progress bar ── */
.prog-bar { height: 5px; background: var(--c-border); border-radius: 99px; overflow: hidden; }
.prog-fill { height: 100%; border-radius: 99px; transition: width .5s ease;
             background: linear-gradient(90deg, #4f46e5, #7c3aed); }
.prog-fill.done { background: linear-gradient(90deg, #059669, #10b981); }

/* ── Step rail ── */
.step-rail { display: flex; align-items: center; gap: 0; }
.step-node {
  width: 28px; height: 28px; border-radius: 50%; flex-shrink: 0;
  display: flex; align-items: center; justify-content: center;
  font-size: 12px; font-weight: 700; border: 2px solid var(--c-border);
  color: var(--c-muted); background: var(--c-surface);
  transition: all .2s;
}
.step-node.active { border-color: var(--c-accent); background: var(--c-accent); color: #fff; }
.step-node.done   { border-color: var(--c-success); background: var(--c-success); color: #fff; }
.step-line { flex: 1; height: 2px; background: var(--c-border); transition: background .3s; }
.step-line.done { background: var(--c-success); }
.step-meta { font-size: 11.5px; font-weight: 500; margin-top: 6px; color: var(--c-muted); text-align: center; }
.step-meta.active { color: var(--c-accent); }
.step-meta.done   { color: var(--c-success); }

/* ── Stat card ── */
.stat-box {
  padding: 16px; border-radius: 10px; border: 1px solid var(--c-border);
  background: var(--c-surface); text-align: center;
}
.stat-box .stat-num { font-size: 24px; font-weight: 800; letter-spacing: -.02em; }
.stat-box .stat-lbl { font-size: 11px; color: var(--c-muted); margin-top: 2px; font-weight: 500; text-transform: uppercase; letter-spacing: .05em; }

/* ── Error log ── */
.error-log {
  max-height: 140px; overflow-y: auto; border-radius: 8px;
  background: #fef2f2; border: 1px solid #fecaca;
  padding: 10px 12px;
}
.dark .error-log { background: rgba(220,38,38,.08); border-color: rgba(220,38,38,.2); }
.error-log p { font-family: var(--mono); font-size: 11px; color: #b91c1c; line-height: 1.6; }
.dark .error-log p { color: #fca5a5; }

/* ── Tip row ── */
.tip-card {
  display: flex; align-items: flex-start; gap: 10px; padding: 12px 14px;
  border-radius: 10px; background: var(--c-bg);
  border: 1px solid var(--c-border);
}
.tip-icon { width: 28px; height: 28px; border-radius: 7px; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }

/* ── Transitions ── */
[x-cloak] { display: none !important; }
.slide-fade-enter { opacity: 0; transform: translateX(12px); }
.slide-fade-leave { opacity: 0; transform: translateX(-12px); }

/* ── Ref table ── */
.ref-row { display: flex; align-items: baseline; gap: 8px; padding: 5px 0; border-bottom: 1px solid var(--c-border); }
.ref-row:last-child { border-bottom: none; }
.ref-key { font-family: var(--mono); font-size: 11.5px; color: #4338ca; background: #eef2ff; border-radius: 5px; padding: 2px 7px; flex-shrink: 0; }
.dark .ref-key { color: #a5b4fc; background: rgba(99,102,241,.15); }
.ref-val { font-size: 12px; color: var(--c-muted); }

/* ── Preview table ── */
.preview-wrap {
  border: 1px solid var(--c-border);
  border-radius: 10px;
  overflow: hidden;
  margin-top: 14px;
}
.preview-header {
  display: flex; align-items: center; justify-content: space-between;
  padding: 10px 16px;
  background: var(--c-bg);
  border-bottom: 1px solid var(--c-border);
}
.preview-scroll { overflow-x: auto; max-height: 280px; overflow-y: auto; }
.preview-table { width: 100%; border-collapse: collapse; font-size: 12px; }
.preview-table thead tr {
  position: sticky; top: 0; z-index: 2;
  background: #f8f9fc; border-bottom: 2px solid var(--c-border);
}
.dark .preview-table thead tr { background: #1a2230; }
.preview-table th {
  padding: 8px 12px; text-align: left; font-size: 10.5px; font-weight: 700;
  text-transform: uppercase; letter-spacing: .06em; color: var(--c-muted);
  white-space: nowrap; font-family: var(--mono);
}
.preview-table th.is-required { color: #b91c1c; }
.dark .preview-table th.is-required { color: #fca5a5; }
.preview-table td {
  padding: 7px 12px; color: var(--c-text); white-space: nowrap;
  border-bottom: 1px solid var(--c-border); max-width: 180px;
  overflow: hidden; text-overflow: ellipsis; font-family: var(--mono); font-size: 11.5px;
}
.preview-table tbody tr:last-child td { border-bottom: none; }
.preview-table tbody tr:hover td { background: rgba(99,102,241,.03); }
.preview-table td.is-empty { color: #d1d5db; font-style: italic; }
.dark .preview-table td.is-empty { color: #4b5563; }
.preview-table td.is-error { background: #fef2f2; color: #dc2626; }
.dark .preview-table td.is-error { background: rgba(220,38,38,.08); }
.preview-table .row-num { color: var(--c-muted); font-size: 10.5px; text-align: right; padding-right: 8px; min-width: 36px; }
.v-ok  { color: #059669; }
.v-err { color: #dc2626; font-weight: 600; }
.v-warn { color: #d97706; }
.more-rows {
  padding: 8px 16px; text-align: center;
  font-size: 11.5px; color: var(--c-muted);
  background: var(--c-bg); border-top: 1px solid var(--c-border);
}

/* ── Import history ── */
.history-row {
  display: flex; align-items: center; gap: 14px;
  padding: 11px 20px; border-bottom: 1px solid var(--c-border);
  transition: background .15s;
}
.history-row:last-child { border-bottom: none; }
.history-row:hover { background: rgba(99,102,241,.03); }
.history-badge {
  font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: .06em;
  padding: 2px 8px; border-radius: 99px; flex-shrink: 0;
}
.history-badge.ges      { background: #dbeafe; color: #1d4ed8; }
.history-badge.protocol { background: #fef3c7; color: #92400e; }
.history-badge.full     { background: #dcfce7; color: #14532d; }
.history-badge.failed   { background: #fee2e2; color: #991b1b; }

@keyframes fadeSlide {
  from { opacity:0; transform: translateY(6px); }
  to   { opacity:1; transform: translateY(0); }
}
.preview-animate { animation: fadeSlide .25s ease forwards; }
</style>
@endpush

@section('content')
<div x-data="importApp()" class="max-w-4xl mx-auto space-y-5">

  {{-- ═══ HEADER ═══ --}}
  <div class="flex items-start justify-between gap-4">
    <div>
      <h1 style="font-size:22px;font-weight:800;letter-spacing:-.025em;color:var(--c-text)">
        Student Import
      </h1>
      <p style="font-size:13px;color:var(--c-muted);margin-top:4px">
        Bulk-import students from Excel or CSV &mdash; GES placement, protocol list, or full data migration.
      </p>
    </div>
  </div>

  {{-- ═══ STEP RAIL ═══ --}}
  <div class="ip-panel p-5">
    <div class="flex items-start">
      {{-- step 1 --}}
      <div class="flex flex-col items-center w-24 flex-shrink-0">
        <div class="step-node" :class="step===1?'active':step>1?'done':''">
          <template x-if="step>1"><svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg></template>
          <span x-show="step<=1">1</span>
        </div>
        <span class="step-meta" :class="step===1?'active':step>1?'done':''">Import Type</span>
      </div>
      <div class="step-line mt-3.5 mx-1" :class="step>1?'done':''"></div>
      {{-- step 2 --}}
      <div class="flex flex-col items-center w-24 flex-shrink-0">
        <div class="step-node" :class="step===2?'active':step>2?'done':''">
          <template x-if="step>2"><svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg></template>
          <span x-show="step<=2">2</span>
        </div>
        <span class="step-meta" :class="step===2?'active':step>2?'done':''">Upload &amp; Validate</span>
      </div>
      <div class="step-line mt-3.5 mx-1" :class="step>2?'done':''"></div>
      {{-- step 3 --}}
      <div class="flex flex-col items-center w-24 flex-shrink-0">
        <div class="step-node" :class="step===3?'active':done?'done':''">
          <template x-if="done"><svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg></template>
          <span x-show="!done">3</span>
        </div>
        <span class="step-meta" :class="step===3?'active':''">Review &amp; Confirm</span>
      </div>
    </div>
  </div>

  {{-- ═══ STEP 1: CHOOSE TYPE ═══ --}}
  <div x-show="step===1" x-cloak class="space-y-4">
    <div class="ip-panel p-5">
      <p style="font-size:12px;font-weight:600;text-transform:uppercase;letter-spacing:.07em;color:var(--c-muted);margin-bottom:14px">
        Select Import Mode
      </p>
      <div class="grid grid-cols-3 gap-3">

        {{-- GES (Recommended) --}}
        <button type="button" class="type-btn is-recommended" :class="type==='ges'?'is-active':''" @click="type='ges'">
          <div class="badge-dot">
            <svg class="w-3 h-3 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg>
          </div>
          <div class="badge-recommended">
            <svg style="width:9px;height:9px" fill="currentColor" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
            Recommended
          </div>
          <div class="type-icon" style="background:#eff6ff">
            <svg class="w-5 h-5" style="color:#2563eb" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
          </div>
          <div class="type-label">GES / CSSPS</div>
          <div class="type-desc">Standard GES/CSSPS placement file with index numbers, names, gender and programme. Use this for new student admissions from CSSPS.</div>
          <div style="margin-top:12px;display:flex;gap:6px;flex-wrap:wrap">
            <span style="font-size:10.5px;font-weight:600;background:#dbeafe;color:#1d4ed8;padding:2px 7px;border-radius:4px">14 columns</span>
            <span style="font-size:10.5px;font-weight:600;background:#f0fdf4;color:#166534;padding:2px 7px;border-radius:4px">.xlsx / .csv</span>
          </div>
        </button>

        {{-- Protocol --}}
        <button type="button" class="type-btn" :class="type==='protocol'?'is-active':''" @click="type='protocol'">
          <div class="badge-dot">
            <svg class="w-3 h-3 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg>
          </div>
          <div class="type-icon" style="background:#fffbeb">
            <svg class="w-5 h-5" style="color:#d97706" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"/></svg>
          </div>
          <div class="type-label">Protocol List</div>
          <div class="type-desc">Headmaster's nominated list — same format as GES but marks these students as headmaster-nominated (protocol admissions).</div>
          <div style="margin-top:12px;display:flex;gap:6px;flex-wrap:wrap">
            <span style="font-size:10.5px;font-weight:600;background:#fef3c7;color:#92400e;padding:2px 7px;border-radius:4px">14 columns</span>
            <span style="font-size:10.5px;font-weight:600;background:#fef3c7;color:#92400e;padding:2px 7px;border-radius:4px">.xlsx / .csv</span>
            <span style="font-size:10.5px;font-weight:600;background:#fef3c7;color:#92400e;padding:2px 7px;border-radius:4px">⭐ Protocol</span>
          </div>
        </button>

        {{-- Full --}}
        <button type="button" class="type-btn" :class="type==='full'?'is-active':''" @click="type='full'">
          <div class="badge-dot">
            <svg class="w-3 h-3 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg>
          </div>
          <div class="type-icon" style="background:#f0fdf4">
            <svg class="w-5 h-5" style="color:#059669" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4m0 5c0 2.21-3.582 4-8 4s-8-1.79-8-4"/></svg>
          </div>
          <div class="type-label">Full Migration</div>
          <div class="type-desc">Complete records including class, house, guardians, NHIS, and all profile fields. Use this when migrating from another system.</div>
          <div style="margin-top:12px;display:flex;gap:6px;flex-wrap:wrap">
            <span style="font-size:10.5px;font-weight:600;background:#dcfce7;color:#14532d;padding:2px 7px;border-radius:4px">28 columns</span>
            <span style="font-size:10.5px;font-weight:600;background:#dcfce7;color:#14532d;padding:2px 7px;border-radius:4px">.xlsx / .csv</span>
            <span style="font-size:10.5px;font-weight:600;background:#dcfce7;color:#14532d;padding:2px 7px;border-radius:4px">All fields</span>
          </div>
        </button>
      </div>
    </div>

    {{-- Academic Year selector — Full Migration only, shown in Step 1 --}}
    <template x-if="type === 'full'">
      <div style="padding:16px 20px;border-radius:12px;background:linear-gradient(135deg,#f0fdf4,#ecfdf5);border:1.5px solid #86efac">
        <div style="display:flex;align-items:center;gap:10px;margin-bottom:12px">
          <div style="width:30px;height:30px;border-radius:8px;background:#dcfce7;display:flex;align-items:center;justify-content:center;flex-shrink:0">
            <svg style="width:15px;height:15px;color:#16a34a" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
            </svg>
          </div>
          <div>
            <p style="font-size:12.5px;font-weight:700;color:#14532d;line-height:1.2">Academic Year</p>
            <p style="font-size:11.5px;color:#166534;margin-top:2px">Imported students will be enrolled in this year</p>
          </div>
        </div>
        <select x-model="academicYearId"
                class="bg-white dark:bg-slate-800 dark:text-gray-200 dark:border-emerald-500/40"
                style="width:100%;padding:9px 12px;border-radius:8px;border:1.5px solid #86efac;font-size:13px;font-weight:500;outline:none;cursor:pointer"
                @focus="$el.style.borderColor='#22c55e'" @blur="$el.style.borderColor='#86efac'">
          <option value="">— No specific year (active year used) —</option>
          @foreach($academicYears as $ay)
          <option value="{{ $ay->id }}" {{ $ay->is_active ? 'selected' : '' }}>
            {{ $ay->name }}{{ $ay->is_active ? ' ✓ current' : '' }}
          </option>
          @endforeach
        </select>
        <p style="font-size:11.5px;color:#166534;margin-top:8px;line-height:1.5">
          ⓘ To import a previous year's data without affecting current-year records, choose that year here.
          The template download will also be labelled with the selected year.
        </p>
      </div>
    </template>

    {{-- Column reference --}}
    <div class="ip-panel">
      <div style="padding:16px 20px;border-bottom:1px solid var(--c-border);display:flex;align-items:center;justify-content:space-between">
        <div>
          <span style="font-size:12px;font-weight:600;text-transform:uppercase;letter-spacing:.07em;color:var(--c-muted)">Column Reference</span>
          <span x-text="' — ' + cols[type].length + ' columns'" style="font-size:12px;color:var(--c-muted)"></span>
        </div>
        <div style="display:flex;gap:10px;font-size:11.5px">
          <span style="display:flex;align-items:center;gap:4px;color:var(--c-muted)">
            <span class="col-chip req">red</span> = required
          </span>
          <span style="display:flex;align-items:center;gap:4px;color:var(--c-muted)">
            <span class="col-chip">gray</span> = optional
          </span>
        </div>
      </div>
      <div style="padding:16px 20px;display:flex;flex-wrap:wrap;gap:6px">
        <template x-for="c in cols[type]" :key="c">
          <span class="col-chip" :class="required.includes(c) ? 'req' : ''" x-text="c"></span>
        </template>
      </div>
    </div>

    {{-- Actions row: template download + continue --}}
    <div style="display:flex;align-items:center;justify-content:space-between;gap:12px">
      <a :href="currentTemplateUrl"
         class="btn-secondary gap-2 flex-shrink-0 text-sm flex items-center">
        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
        <span x-text="'Download ' + typeNames[type] + ' Template'"></span>
      </a>
      <button @click="step=2" class="btn-primary flex items-center">
        Continue to Upload
        <svg class="w-4 h-4 ml-1.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
      </button>
    </div>
  </div>

  {{-- ═══ STEP 2: UPLOAD ═══ --}}
  <div x-show="step===2" x-cloak class="space-y-4">
    <div class="ip-panel p-5">

      {{-- Type badge --}}
      <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:18px">
        <span style="font-size:12px;font-weight:600;text-transform:uppercase;letter-spacing:.07em;color:var(--c-muted)">Upload &amp; Validate</span>
        <div style="display:flex;align-items:center;gap:8px">
          <span x-text="typeNames[type]"
                style="font-size:12px;font-weight:600;padding:3px 10px;border-radius:20px;border:1px solid"
                :style="type==='ges' ? 'background:#eff6ff;color:#1d4ed8;border-color:#bfdbfe' : type==='protocol' ? 'background:#fffbeb;color:#92400e;border-color:#fde68a' : 'background:#f0fdf4;color:#14532d;border-color:#bbf7d0'"></span>
          <button @click="step=1" style="font-size:12px;color:var(--c-muted);text-decoration:underline;background:none;border:none;cursor:pointer">Change</button>
        </div>
      </div>

      {{-- Academic Year chip — Full Migration only, read-only confirmation of Step 1 choice --}}
      <template x-if="type === 'full'">
        <div style="margin-bottom:18px;padding:9px 14px;border-radius:8px;background:#f0fdf4;border:1px solid #bbf7d0;display:flex;align-items:center;gap:10px">
          <svg style="width:14px;height:14px;color:#16a34a;flex-shrink:0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
          </svg>
          <span style="font-size:12px;font-weight:600;color:#14532d">
            Importing into:&nbsp;
            <span style="font-weight:700" x-text="academicYearLabel || 'active year'"></span>
          </span>
          <button @click="step=1" style="margin-left:auto;font-size:11.5px;color:#166534;text-decoration:underline;background:none;border:none;cursor:pointer;white-space:nowrap">
            ← Change
          </button>
        </div>
      </template>

      {{-- Dropzone --}}
      <div class="dropzone"
           :class="dragging?'is-over':file?'has-file':''"
           @dragover.prevent="dragging=true"
           @dragleave="dragging=false"
           @drop.prevent="dragging=false;handleFile($event.dataTransfer.files[0])"
           @click="$refs.fi.click()">
        <input type="file" x-ref="fi" accept=".xlsx,.xls,.csv" class="hidden" @change="handleFile($event.target.files[0])">

        <template x-if="!file">
          <div style="text-align:center">
            <div style="width:52px;height:52px;border-radius:14px;background:var(--c-accent-lt);display:flex;align-items:center;justify-content:center;margin:0 auto 14px">
              <svg style="width:26px;height:26px;color:var(--c-accent)" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"/>
              </svg>
            </div>
            <p style="font-size:14px;font-weight:600;color:var(--c-text);margin-bottom:6px">
              Drop your file here or <span style="color:var(--c-accent)">click to browse</span>
            </p>
            <p style="font-size:12px;color:var(--c-muted)">Supports .xlsx &middot; .xls &middot; .csv &mdash; max 10 MB</p>
          </div>
        </template>

        <template x-if="file">
          <div style="display:flex;align-items:center;gap:16px">
            <div style="width:48px;height:48px;border-radius:12px;background:#f0fdf4;border:1px solid #bbf7d0;display:flex;align-items:center;justify-content:center;flex-shrink:0">
              <svg style="width:22px;height:22px;color:#059669" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
              </svg>
            </div>
            <div style="flex:1;min-width:0">
              <p style="font-size:13px;font-weight:600;color:var(--c-text);white-space:nowrap;overflow:hidden;text-overflow:ellipsis" x-text="file.name"></p>
              <p style="font-size:12px;color:var(--c-muted);margin-top:2px" x-text="fmtSize(file.size)"></p>
            </div>
            <button @click.stop="file=null;$refs.fi.value='';preview=[];allRows=[];headers=[];totalRows=0;unknownHeaders=[];missingRequired=[];duplicateSet=[];"
                    style="width:28px;height:28px;border-radius:50%;background:#fee2e2;border:none;cursor:pointer;display:flex;align-items:center;justify-content:center;flex-shrink:0"
                    title="Remove file">
              <svg style="width:12px;height:12px;color:#dc2626" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
          </div>
        </template>
      </div>

      {{-- Tip row --}}
      <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:10px;margin-top:14px">
        <div class="tip-card">
          <div class="tip-icon" style="background:#eef2ff">
            <svg style="width:14px;height:14px;color:#4f46e5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 20l4-16m2 16l4-16M6 9h14M4 15h14"/></svg>
          </div>
          <p style="font-size:11.5px;color:var(--c-muted);line-height:1.5">Row 1 must be exact column headers — download the template</p>
        </div>
        <div class="tip-card">
          <div class="tip-icon" style="background:#f0fdf4">
            <svg style="width:14px;height:14px;color:#059669" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
          </div>
          <p style="font-size:11.5px;color:var(--c-muted);line-height:1.5">Duplicates are safely updated — no double records created</p>
        </div>
        <div class="tip-card">
          <div class="tip-icon" style="background:#fef3c7">
            <svg style="width:14px;height:14px;color:#d97706" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
          </div>
          <p style="font-size:11.5px;color:var(--c-muted);line-height:1.5">Runs in background — safe to navigate away after upload</p>
        </div>
      </div>

      {{-- ── PREVIEW ── --}}
      <template x-if="preview.length > 0">
        <div class="preview-animate">
          <div class="preview-wrap">
            {{-- Summary bar --}}
            <div style="display:grid;grid-template-columns:1fr 1fr;border-bottom:1px solid var(--c-border)">
              <div style="padding:12px 16px;display:flex;align-items:center;gap:10px;border-right:1px solid var(--c-border);background:#f0fdf4">
                <div style="width:32px;height:32px;border-radius:8px;background:#dcfce7;display:flex;align-items:center;justify-content:center;flex-shrink:0">
                  <svg style="width:16px;height:16px;color:#16a34a" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                </div>
                <div>
                  <p style="font-size:18px;font-weight:800;color:#16a34a;line-height:1" x-text="checkingDuplicates ? '…' : validRows"></p>
                  <p style="font-size:11px;color:#166534;font-weight:600;margin-top:2px">will be imported</p>
                </div>
              </div>
              <div style="padding:12px 16px;display:flex;align-items:center;gap:10px;background:#faf5ff">
                <div style="width:32px;height:32px;border-radius:8px;background:#ede9fe;display:flex;align-items:center;justify-content:circle;flex-shrink:0;display:flex;align-items:center;justify-content:center">
                  <svg style="width:16px;height:16px;color:#7c3aed" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/></svg>
                </div>
                <div>
                  <p style="font-size:18px;font-weight:800;color:#7c3aed;line-height:1" x-text="checkingDuplicates ? '…' : duplicateRows"></p>
                  <p style="font-size:11px;color:#6d28d9;font-weight:600;margin-top:2px">will not be imported — duplicate</p>
                </div>
              </div>
            </div>

            {{-- Sub-header row --}}
            <div class="preview-header">
              <div style="display:flex;align-items:center;gap:10px">
                <div style="width:6px;height:6px;border-radius:50%;background:#059669;flex-shrink:0"></div>
                <span style="font-size:12px;font-weight:600;color:var(--c-text)">Data Preview</span>
                <span style="font-size:11.5px;color:var(--c-muted)" x-text="'Showing ' + preview.length + ' of ' + totalRows + ' rows'"></span>
              </div>
              <div style="display:flex;align-items:center;gap:12px">
                <span x-show="checkingDuplicates" style="font-size:11.5px;color:var(--c-muted);font-style:italic">Checking duplicates…</span>
                <span x-show="errorRows > 0" style="font-size:11.5px;color:#dc2626;font-weight:600">
                  ⚠ <span x-text="errorRows"></span> missing required fields
                </span>
              </div>
            </div>

            <div class="preview-scroll">
              <table class="preview-table">
                <thead>
                  <tr>
                    <th class="row-num">#</th>
                    <template x-for="h in headers" :key="h">
                      <th :class="required.includes(h) ? 'is-required' : ''"
                          :style="required.includes(h) ? 'background:rgba(219,234,254,.5)' : ''"
                          x-text="h"></th>
                    </template>
                    <th>Status</th>
                  </tr>
                </thead>
                <tbody>
                  <template x-for="(row, i) in preview" :key="i">
                    <tr>
                      <td class="row-num" x-text="i + 2"></td>
                      <template x-for="h in headers" :key="h">
                        <td :class="{
                              'is-empty': !row[h],
                              'is-error': required.includes(h) && !row[h]
                            }"
                            :style="required.includes(h) ? 'background:rgba(219,234,254,.25)' : ''"
                            x-text="row[h] || '—'"></td>
                      </template>
                      <td>
                        <span x-show="isDuplicate(row)" style="font-size:11px;font-weight:600;color:#7c3aed">↻ Duplicate</span>
                        <span x-show="!isDuplicate(row) && rowOk(row)" class="v-ok" style="font-size:11px;font-weight:600">✓ New</span>
                        <span x-show="!isDuplicate(row) && !rowOk(row)" class="v-err" style="font-size:11px">✗ Missing fields</span>
                      </td>
                    </tr>
                  </template>
                </tbody>
              </table>
            </div>

            <template x-if="totalRows > preview.length">
              <div class="more-rows">
                + <span x-text="totalRows - preview.length"></span> more rows not shown — all will be imported
              </div>
            </template>
          </div>

          {{-- Header mismatch warning --}}
          <div x-show="unknownHeaders.length > 0"
               style="margin-top:10px;padding:10px 14px;border-radius:8px;background:#fffbeb;border:1px solid #fde68a;display:flex;align-items:flex-start;gap:10px">
            <svg style="width:16px;height:16px;color:#d97706;flex-shrink:0;margin-top:1px" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.732-.833-2.5 0L4.268 16.5c-.77.833.192 2.5 1.732 2.5z"/>
            </svg>
            <div>
              <p style="font-size:12px;font-weight:600;color:#92400e;margin-bottom:3px">Unrecognised columns detected</p>
              <p style="font-size:11.5px;color:#b45309">
                These columns won't be imported:
                <template x-for="u in unknownHeaders" :key="u">
                  <span style="font-family:var(--mono);background:#fef3c7;border-radius:3px;padding:0 5px;margin-left:4px" x-text="u"></span>
                </template>
              </p>
            </div>
          </div>

          {{-- Missing required columns warning --}}
          <div x-show="missingRequired.length > 0"
               style="margin-top:10px;padding:10px 14px;border-radius:8px;background:#fef2f2;border:1px solid #fecaca;display:flex;align-items:flex-start;gap:10px">
            <svg style="width:16px;height:16px;color:#dc2626;flex-shrink:0;margin-top:1px" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <div>
              <p style="font-size:12px;font-weight:600;color:#991b1b;margin-bottom:3px">Missing required columns</p>
              <p style="font-size:11.5px;color:#b91c1c">
                Your file is missing:
                <template x-for="m in missingRequired" :key="m">
                  <span style="font-family:var(--mono);background:#fee2e2;border-radius:3px;padding:0 5px;margin-left:4px" x-text="m"></span>
                </template>
              </p>
            </div>
          </div>
        </div>
      </template>
    </div>

    <div style="display:flex;justify-content:space-between;align-items:center">
      <button @click="step=1" class="btn-secondary flex items-center">
        <svg class="w-4 h-4 mr-1.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
        Back
      </button>
      <button @click="doImport()"
              :disabled="!file||missingRequired.length>0"
              :class="(!file||missingRequired.length>0)?'opacity-50 cursor-not-allowed':''"
              class="btn-primary flex items-center">
        <svg class="w-4 h-4 mr-1.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
        Begin Import
      </button>
    </div>
  </div>

  {{-- ═══ STEP 3: REVIEW & CONFIRM ═══ --}}
  <div x-show="step===3" x-cloak>
    <div class="ip-panel p-8">
      <div style="max-width:380px;margin:0 auto;text-align:center">

        {{-- Ring --}}
        <div class="ring-wrap" style="margin:0 auto 22px">
          <svg class="ring-svg" width="88" height="88" viewBox="0 0 88 88">
            <circle class="ring-track" cx="44" cy="44" r="40"/>
            <circle class="ring-fill" cx="44" cy="44" r="40"
                    :class="done?(hasErrors?'warn':'done'):''"
                    :style="'stroke-dashoffset:' + (251.2 - 251.2*(progress/100))"/>
          </svg>
          <div class="ring-label">
            <span x-text="Math.round(progress)+'%'"></span>
            <span style="font-size:9px;font-weight:500;color:var(--c-muted);letter-spacing:.05em;text-transform:uppercase">done</span>
          </div>
        </div>

        <h3 style="font-size:16px;font-weight:700;color:var(--c-text);margin-bottom:6px" x-text="statusMsg"></h3>
        <p style="font-size:13px;color:var(--c-muted);margin-bottom:20px" x-text="subMsg"></p>

        {{-- Progress bar --}}
        <div class="prog-bar" style="margin-bottom:24px">
          <div class="prog-fill" :class="done&&!hasErrors?'done':''" :style="'width:'+progress+'%'"></div>
        </div>

        {{-- Stats (shown when done) --}}
        <div x-show="result" style="display:grid;grid-template-columns:repeat(2,1fr);gap:10px;margin-bottom:18px">
          <div class="stat-box">
            <div class="stat-num" style="color:#059669" x-text="result?.created??result?.saved??0"></div>
            <div class="stat-lbl">New</div>
          </div>
          <div class="stat-box">
            <div class="stat-num" style="color:#7c3aed" x-text="result?.updated??0"></div>
            <div class="stat-lbl">Updated</div>
          </div>
          <div class="stat-box">
            <div class="stat-num" style="color:var(--c-text)" x-text="result?.total??0"></div>
            <div class="stat-lbl">Total Rows</div>
          </div>
          <div class="stat-box">
            <div class="stat-num" :style="(result?.errors?.length??0)>0?'color:#dc2626':'color:var(--c-muted)'"
                 x-text="result?.errors?.length??0"></div>
            <div class="stat-lbl">Errors</div>
          </div>
        </div>

        {{-- Error log --}}
        <div x-show="result?.errors?.length>0" class="error-log" style="margin-bottom:18px;text-align:left">
          <p style="font-size:10.5px;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:#b91c1c;margin-bottom:6px">Row Errors</p>
          <template x-for="e in (result?.errors??[])">
            <p x-text="e"></p>
          </template>
        </div>

        {{-- Actions --}}
        <div x-show="done" style="display:flex;justify-content:center;gap:10px">
          <button @click="reset()" class="btn-secondary">Import Another</button>
          <a href="{{ route('admin.admission.index') }}" class="btn-primary">View Students →</a>
        </div>
      </div>
    </div>
  </div>

  {{-- ═══ QUICK REFERENCE ═══ --}}
  <div x-show="step<3" x-cloak class="ip-panel">
    <div style="padding:14px 20px;border-bottom:1px solid var(--c-border)">
      <span style="font-size:12px;font-weight:600;text-transform:uppercase;letter-spacing:.07em;color:var(--c-muted)">Format Reference</span>
    </div>
    <div style="padding:16px 20px;display:grid;grid-template-columns:repeat(3,1fr);gap:24px">
      <div>
        <p style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.07em;color:var(--c-muted);margin-bottom:10px">Gender</p>
        <div style="display:flex;flex-direction:column;gap:0">
          <div class="ref-row"><span class="ref-key">male</span><span class="ref-val">Male student</span></div>
          <div class="ref-row"><span class="ref-key">female</span><span class="ref-val">Female student</span></div>
        </div>
      </div>
      <div>
        <p style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.07em;color:var(--c-muted);margin-bottom:10px">Status</p>
        <div style="display:flex;flex-direction:column;gap:0">
          <div class="ref-row"><span class="ref-key">Day</span><span class="ref-val">Day student</span></div>
          <div class="ref-row"><span class="ref-key">Boarding</span><span class="ref-val">Boarding student</span></div>
        </div>
      </div>
      <div>
        <p style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.07em;color:var(--c-muted);margin-bottom:10px">Date Format</p>
        <div style="display:flex;flex-direction:column;gap:0">
          <div class="ref-row"><span class="ref-key">YYYY-MM-DD</span><span class="ref-val">e.g. 2007-03-15</span></div>
          <div class="ref-row"><span class="ref-key">admission_status</span><span class="ref-val">admitted / imported</span></div>
          <div class="ref-row"><span class="ref-key">is_active / is_protocol</span><span class="ref-val">yes / no</span></div>
        </div>
      </div>
    </div>
  </div>

  {{-- ═══ RECENT IMPORTS ═══ --}}
  @if($recentImports->isNotEmpty())
  <div class="ip-panel">
    <div style="padding:14px 20px;border-bottom:1px solid var(--c-border);display:flex;align-items:center;justify-content:space-between">
      <span style="font-size:12px;font-weight:600;text-transform:uppercase;letter-spacing:.07em;color:var(--c-muted)">Recent Imports</span>
      <span style="font-size:11.5px;color:var(--c-muted)">Last {{ $recentImports->count() }} runs</span>
    </div>
    @foreach($recentImports as $log)
    <div class="history-row">
      {{-- Type badge --}}
      <span class="history-badge {{ $log->status === 'failed' ? 'failed' : $log->type }}">
        {{ $log->status === 'failed' ? 'Failed' : $log->getTypeLabel() }}
      </span>
      {{-- Filename --}}
      <div style="flex:1;min-width:0">
        <p style="font-size:12.5px;font-weight:500;color:var(--c-text);white-space:nowrap;overflow:hidden;text-overflow:ellipsis">
          {{ $log->filename ?? 'Unknown file' }}
        </p>
        <p style="font-size:11.5px;color:var(--c-muted);margin-top:1px">
          by {{ $log->user?->name ?? '—' }}
        </p>
      </div>
      {{-- Stats --}}
      <div style="display:flex;gap:18px;flex-shrink:0;text-align:right">
        <div>
          <p style="font-size:13px;font-weight:700;color:#059669">{{ number_format($log->saved_rows) }}</p>
          <p style="font-size:10.5px;color:var(--c-muted);text-transform:uppercase;letter-spacing:.04em">Saved</p>
        </div>
        <div>
          <p style="font-size:13px;font-weight:700;color:var(--c-text)">{{ number_format($log->total_rows) }}</p>
          <p style="font-size:10.5px;color:var(--c-muted);text-transform:uppercase;letter-spacing:.04em">Total</p>
        </div>
        @if($log->error_count > 0)
        <div>
          <p style="font-size:13px;font-weight:700;color:#dc2626">{{ number_format($log->error_count) }}</p>
          <p style="font-size:10.5px;color:var(--c-muted);text-transform:uppercase;letter-spacing:.04em">Errors</p>
        </div>
        @endif
      </div>
      {{-- Time --}}
      <div style="flex-shrink:0;text-align:right;min-width:90px">
        <p style="font-size:11.5px;color:var(--c-muted)">{{ $log->created_at->diffForHumans() }}</p>
      </div>
    </div>
    @endforeach
  </div>
  @endif

</div>
@endsection

@php
$academicYearsJs = $academicYears->map(fn($ay) => [
    'id'        => (string) $ay->id,
    'name'      => $ay->name,
    'is_active' => (bool) $ay->is_active,
])->values();
@endphp

@push('scripts')
<script>
function importApp() {
  return {
    step: 1,
    type: 'ges',
    file: null,
    dragging: false,
    progress: 0,
    statusMsg: 'Uploading…',
    subMsg: '',
    result: null,
    done: false,
    _poll: null,
    academicYearId: '{{ $academicYears->firstWhere("is_active", true)?->id ?? "" }}',
    academicYears: @json($academicYearsJs),

    /** Label of the selected academic year, e.g. "2023/2024 ✓ current" */
    get academicYearLabel() {
      const found = this.academicYears.find(ay => ay.id === String(this.academicYearId));
      return found ? found.name + (found.is_active ? ' (current)' : '') : '';
    },

    /**
     * Template download URL — for Full Migration, appends academic_year_id so
     * the generated Excel banner shows the correct year name.
     */
    get currentTemplateUrl() {
      if (this.type === 'full' && this.academicYearId) {
        return '{{ route("admin.admission.template.full") }}?academic_year_id=' + this.academicYearId;
      }
      return this.templateUrls[this.type];
    },

    typeNames: { ges: 'GES / CSSPS', protocol: 'Protocol List', full: 'Full Migration' },

    init() {
      this.$watch('type', () => {
        if (this.file) this.parsePreview(this.file, this.file.name.split('.').pop().toLowerCase());
      });
    },

    templateUrls: {
      ges:      '{{ route("admin.admission.template") }}',
      protocol: '{{ route("admin.admission.template.protocol") }}',
      full:     '{{ route("admin.admission.template.full") }}',
    },

    actionUrls: {
      ges:      '{{ route("admin.admission.import.post") }}',
      protocol: '{{ route("admin.admission.import.protocol") }}',
      full:     '{{ route("admin.admission.import.full") }}',
    },

    cols: {
      ges:      ['Index number','Exam year','Name','Gender','Date of birth','Phone Number','Basic School','Region','District','Aggregate','Raw score','Placed School','Placed Program','Placed Residence Type'],
      protocol: ['index_number','full_name','gender','date_of_birth','contact','status','program','nationality'],
      full:     [
        'sn','index_number','full_name','gender','date_of_birth','place_of_birth',
        'contact','email','status','program','nationality','religion','region','district',
        'hometown','residential_address','basic_school','enrollment_code',
        'raw_score','aggregate','exam_year',
        'class','stream','house',
        'admission_date','admission_status','is_active','is_protocol',
        'guardian_name','guardian_contact','guardian_relationship','guardian_email','guardian_occupation','guardian_address',
        'emergency_name','emergency_phone','emergency_address','emergency_occupation','emergency_relationship',
        'disabilities','allergies','current_medications','known_conditions','medical_conditions','blood_group',
      ],
    },

    // Maps every human-readable column variant (lower-cased) → the canonical
    // snake_case key in cols.full, so the "unrecognised columns" check works
    // with any file the school uploads — not just our own template.
    colAliases: {
      's/n':'sn','no.':'sn','#':'sn',
      'index number':'index_number','index no':'index_number','index no.':'index_number',
      'name':'full_name','student name':'full_name','full name':'full_name',
      'sex':'gender',
      'date of birth':'date_of_birth','dob':'date_of_birth',
      'place of birth':'place_of_birth',
      'phone':'contact','phone number':'contact','mobile':'contact','telephone':'contact',
      'email address':'email',
      'residence type':'status','day/boarding':'status','boarding status':'status',
      'programme':'program','learning area':'program','course':'program',
      'form':'class','year group':'class',
      'home town':'hometown','home_town':'hometown',
      'residential address':'residential_address','address':'residential_address','home address':'residential_address',
      'basic school':'basic_school','previous school':'basic_school','feeder school':'basic_school',
      'enrolment code':'enrollment_code','enrollment code':'enrollment_code','student code':'enrollment_code',
      'raw score':'raw_score',
      'exam year':'exam_year',
      'admission date':'admission_date','date of admission':'admission_date',
      'admission status':'admission_status',
      'is active':'is_active','active':'is_active',
      'is protocol':'is_protocol',
      'guardian name':'guardian_name','parent name':'guardian_name','parent/guardian name':'guardian_name',
      'guardian contact':'guardian_contact','guardian phone':'guardian_contact','parent/guardian phone':'guardian_contact','parent phone':'guardian_contact','parent contact':'guardian_contact',
      'guardian relationship':'guardian_relationship','parent/guardian relationship':'guardian_relationship','relationship':'guardian_relationship',
      'guardian email':'guardian_email','parent/guardian email':'guardian_email','parent email':'guardian_email',
      'guardian occupation':'guardian_occupation','parent/guardian occupation':'guardian_occupation','parent occupation':'guardian_occupation',
      'guardian address':'guardian_address','parent/guardian address':'guardian_address','parent/guardian home':'guardian_address','parent address':'guardian_address',
      'emergency name':'emergency_name','emergency contact name':'emergency_name',
      'emergency phone':'emergency_phone','emergency contact phone':'emergency_phone','emergency contact':'emergency_phone',
      'emergency home':'emergency_address','emergency address':'emergency_address',
      'emergency occupation':'emergency_occupation',
      'emergency relationship':'emergency_relationship',
      'disability':'disabilities','known conditions':'known_conditions',
      'medications':'current_medications','current medications':'current_medications',
      'medical conditions':'medical_conditions',
      'blood group':'blood_group','blood type':'blood_group',
    },

    required: ['Index number','Name','Gender','Date of birth'],

    get hasErrors() { return (this.result?.errors?.length ?? 0) > 0; },

    preview: [],
    allRows: [],
    headers: [],
    totalRows: 0,
    unknownHeaders: [],
    missingRequired: [],
    duplicateSet: [],
    checkingDuplicates: false,

    get validRows()     { return this.allRows.filter(r => this.rowOk(r) && !this.isDuplicate(r)).length; },
    get errorRows()     { return this.allRows.filter(r => !this.rowOk(r)).length; },
    get duplicateRows() { return this.allRows.filter(r => this.isDuplicate(r)).length; },

    normalise(s) { return (s || '').toLowerCase().trim(); },

    indexHeader() {
      const candidates = ['index number', 'index_number', 'index no', 'index no.', 'indexnumber'];
      return this.headers.find(h => candidates.includes(this.normalise(h)))
          || this.headers[0]  // fallback: first column
          || null;
    },

    isDuplicate(row) {
      const hdr = this.indexHeader();
      if (!hdr) return false;
      return this.duplicateSet.includes((row[hdr] || '').toString().trim());
    },

    rowOk(row) {
      const norm = h => this.normalise(h);
      return this.required
        .filter(r => this.headers.some(h => norm(h) === norm(r)))
        .every(r => {
          const matchedHeader = this.headers.find(h => norm(h) === norm(r));
          return !!row[matchedHeader];
        });
    },

    handleFile(f) {
      if (!f) return;
      const ext = f.name.split('.').pop().toLowerCase();
      if (!['xlsx','xls','csv'].includes(ext)) return alert('Please upload an Excel (.xlsx / .xls) or CSV file.');
      if (f.size > 10*1024*1024) return alert('File exceeds 10 MB limit.');
      this.file = f;
      this.parsePreview(f, ext);
    },

    async checkDuplicates(rows) {
      const hdr = this.indexHeader();
      if (!hdr) { console.warn('Duplicate check: index column not found in', this.headers); return; }
      const indexNumbers = rows.map(r => (r[hdr] || '').toString().trim()).filter(Boolean);
      if (!indexNumbers.length) return;
      this.checkingDuplicates = true;
      try {
        // Use JSON body — FormData hits PHP max_input_vars (1000) with large files
        const res = await fetch('{{ route("admin.admission.import.check-duplicates") }}', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
            'Accept': 'application/json',
          },
          body: JSON.stringify({ index_numbers: indexNumbers }),
        });
        if (!res.ok) { console.error('Duplicate check HTTP error', res.status); return; }
        const data = await res.json();
        this.duplicateSet = data.duplicates || [];
        console.log('Duplicates found:', this.duplicateSet.length, 'of', indexNumbers.length);
      } catch(e) {
        console.error('Duplicate check failed:', e);
      } finally {
        this.checkingDuplicates = false;
      }
    },

    parsePreview(f, ext) {
      const reader = new FileReader();
      const self = this;

      reader.onload = function(e) {
        try {
          let rows = [];
          if (ext === 'csv') {
            const text = e.target.result;
            const lines = text.split(/\r?\n/).filter(l => l.trim());
            if (lines.length < 2) { self.preview = []; self.allRows = []; return; }
            const sep = lines[0].includes('\t') ? '\t' : ',';
            const hdrs = lines[0].split(sep).map(h => h.trim().replace(/^"|"$/g,''));
            self.headers = hdrs;
            rows = lines.slice(1).map(line => {
              const vals = line.split(sep).map(v => v.trim().replace(/^"|"$/g,''));
              const obj = {};
              hdrs.forEach((h,i) => { obj[h] = vals[i] || ''; });
              return obj;
            }).filter(r => Object.values(r).some(v => v));
          } else {
            const data = new Uint8Array(e.target.result);
            const wb   = XLSX.read(data, { type:'array', cellText: true, cellDates: false });
            const ws   = wb.Sheets[wb.SheetNames[0]];

            // Read every row as a positional array so we can skip decorative
            // banner rows (school name, subtitle, spacer) before the real headers.
            const rawArr = XLSX.utils.sheet_to_json(ws, { header: 1, defval: '', raw: false });
            if (rawArr.length === 0) { self.preview = []; self.allRows = []; return; }

            // Build a set of all known column names (lower-case) across every import type,
            // INCLUDING all alias keys so human-readable headers score during banner detection.
            const knownLC = new Set([
              ...Object.values(self.cols).flat().map(c => c.toLowerCase().trim()),
              ...Object.keys(self.colAliases),
            ]);

            // Scan up to the first 8 rows; pick the one with the most matches.
            let headerIdx = 0, bestScore = 0;
            for (let i = 0; i < Math.min(rawArr.length, 8); i++) {
              const score = rawArr[i].filter(
                c => knownLC.has(String(c).toLowerCase().trim())
              ).length;
              if (score > bestScore) { bestScore = score; headerIdx = i; }
            }

            const rawHdrs = rawArr[headerIdx].map(v => String(v).trim());
            self.headers  = rawHdrs.filter(h => h !== '');

            rows = rawArr.slice(headerIdx + 1).map(row => {
              const obj = {};
              rawHdrs.forEach((h, i) => { if (h) obj[h] = String(row[i] ?? '').trim(); });
              return obj;
            }).filter(r => Object.values(r).some(v => v));
          }

          self.totalRows = rows.length;
          self.allRows   = rows;
          self.preview   = rows.slice(0, 15);
          self.duplicateSet = [];

          const expectedCols = self.cols[self.type];

          // Normalise each header through colAliases before checking recognition.
          // This lets files that use "Learning Area", "Parent/Guardian Name", etc.
          // pass validation without flooding the "Unrecognised columns" warning.
          const normalize = h => { const lc = h.toLowerCase().trim(); return self.colAliases[lc] ?? lc; };
          const normHeaders = self.headers.map(normalize);

          const reqCols = self.required.filter(r => expectedCols.includes(r));
          self.missingRequired = reqCols.filter(r => !normHeaders.includes(r));
          self.unknownHeaders  = self.headers.filter((h, i) => !expectedCols.includes(normHeaders[i]));

          // Check duplicates against database
          self.checkDuplicates(rows);

        } catch(err) {
          self.preview = []; self.allRows = [];
          console.error('Parse error:', err);
        }
      };

      if (ext === 'csv') {
        reader.readAsText(f);
      } else {
        reader.readAsArrayBuffer(f);
      }
    },

    fmtSize(b) {
      if (b < 1024) return b + ' B';
      if (b < 1048576) return (b/1024).toFixed(1) + ' KB';
      return (b/1048576).toFixed(2) + ' MB';
    },

    async doImport() {
      if (!this.file) return;
      this.step = 3; this.progress = 20; this.done = false; this.result = null;
      this.statusMsg = 'Uploading & processing…';
      this.subMsg    = 'Please wait — this may take a moment for large files.';

      this._fakeTimer = setInterval(() => {
        if (this.progress < 88) this.progress = Math.round(this.progress + (88 - this.progress) * 0.06);
      }, 400);

      const fd = new FormData();
      fd.append('excel_file', this.file);
      fd.append('_token', document.querySelector('meta[name=csrf-token]').content);
      if (this.type === 'full' && this.academicYearId) {
        fd.append('academic_year_id', this.academicYearId);
      }

      try {
        const r   = await fetch(this.actionUrls[this.type], { method:'POST', body:fd });
        const txt = await r.text();
        clearInterval(this._fakeTimer);

        let d;
        try { d = JSON.parse(txt); }
        catch(e) {
          const match = txt.match(/<title>([^<]+)<\/title>/);
          const msg   = match ? match[1] : 'Server error — check Laravel logs';
          this.progress = 100; this.done = true;
          this.statusMsg = 'Server error';
          this.subMsg    = msg;
          return;
        }

        this.progress = 100;
        this.done     = true;
        this.result   = d;

        if (d.status === 'success') {
          this.statusMsg = (d.errors?.length ?? 0) > 0 ? 'Completed with errors' : 'Import successful!';
          const created = d.created ?? null;
          const updated = d.updated ?? null;
          if (created !== null && updated !== null) {
            this.subMsg = `${created} new · ${updated} updated · ${d.total ?? 0} total rows.`;
          } else {
            this.subMsg = `${d.saved ?? 0} of ${d.total ?? 0} students imported.`;
          }
        } else {
          this.statusMsg = 'Import failed';
          this.subMsg    = d.message ?? 'An error occurred during import.';
          this.result    = { saved: 0, total: 0, errors: [d.message ?? 'Unknown error'], done: true };
        }

      } catch (e) {
        clearInterval(this._fakeTimer);
        this.progress = 100; this.done = true;
        this.statusMsg = 'Connection error';
        this.subMsg    = e.message;
      }
    },

    reset() {
      clearInterval(this._poll); clearInterval(this._fakeTimer);
      this.step=1; this.file=null; this.progress=0;
      this.result=null; this.done=false;
      this.statusMsg=''; this.subMsg='';
      this.preview=[]; this.allRows=[]; this.headers=[]; this.totalRows=0;
      this.unknownHeaders=[]; this.missingRequired=[]; this.duplicateSet=[];
      const activeYear = this.academicYears.find(ay => ay.is_active);
      this.academicYearId = activeYear ? activeYear.id : '';
    }
  };
}
</script>
@endpush
