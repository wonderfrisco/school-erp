@extends('layouts.app')
@section('page_title', 'Student Import')

@section('breadcrumb')
    <a href="{{ route('admin.admission.index') }}" class="hover:text-primary-600 dark:hover:text-primary-400 transition-colors">Students</a>
    <span class="mx-2 text-gray-300 dark:text-gray-600">/</span>
    <span class="text-gray-700 dark:text-gray-300">Import</span>
@endsection

@push('styles')
<style>
:root {
  --ip-border: #e5e7eb;
  --ip-muted:  #9ca3af;
  --mono: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
}
.dark {
  --ip-border: rgba(255,255,255,.08);
}

[x-cloak] { display: none !important; }

/* ── Drop zone ── */
.dropzone {
  border: 2px dashed var(--ip-border); border-radius: 14px;
  display: flex; flex-direction: column; align-items: center; justify-content: center;
  padding: 44px 24px; cursor: pointer;
  transition: border-color .2s, background .2s;
  background: transparent; position: relative;
}
.dropzone:hover, .dropzone.is-over {
  border-color: var(--primary, #10b981);
  background: var(--primary-soft, rgba(16,185,129,.06));
}
.dropzone.has-file {
  border-style: solid; border-color: #10b981;
  background: rgba(16,185,129,.05);
}

/* ── Progress ring ── */
.ring-wrap { position: relative; width: 88px; height: 88px; }
.ring-svg { transform: rotate(-90deg); }
.ring-track { stroke: var(--ip-border); stroke-width: 6; fill: none; }
.ring-fill  { stroke: var(--primary, #10b981); stroke-width: 6; fill: none; stroke-linecap: round;
              stroke-dasharray: 251.2; transition: stroke-dashoffset .5s ease; }
.ring-fill.warn { stroke: #d97706; }

/* ── Progress bar ── */
.prog-bar { height: 5px; background: var(--ip-border); border-radius: 99px; overflow: hidden; }
.prog-fill { height: 100%; border-radius: 99px; transition: width .5s ease;
             background: linear-gradient(90deg, #059669, #34d399); }

/* ── Column chips ── */
.col-chip {
  display: inline-flex; align-items: center;
  padding: 3px 8px; border-radius: 6px; gap: 3px;
  font-family: var(--mono); font-size: 11px; font-weight: 500;
  white-space: nowrap; border: 1px solid #e5e7eb;
  background: #f3f4f6; color: #374151;
}
.dark .col-chip { background: rgba(255,255,255,.06); color: #d1d5db; border-color: rgba(255,255,255,.1); }
.col-chip.req { background: #fef2f2; color: #b91c1c; border-color: #fecaca; }
.dark .col-chip.req { background: rgba(220,38,38,.12); color: #fca5a5; border-color: rgba(220,38,38,.25); }

/* ── Ref rows ── */
.ref-row { display: flex; align-items: baseline; gap: 8px; padding: 5px 0; border-bottom: 1px solid var(--ip-border); }
.ref-row:last-child { border-bottom: none; }
.ref-key { font-family: var(--mono); font-size: 11px; color: #047857; background: rgba(16,185,129,.1); border-radius: 5px; padding: 2px 7px; flex-shrink: 0; }
.dark .ref-key { color: #6ee7b7; background: rgba(16,185,129,.15); }
.ref-val { font-size: 11.5px; color: var(--ip-muted); }

/* ── Error log ── */
.error-log {
  max-height: 140px; overflow-y: auto; border-radius: 8px;
  background: #fef2f2; border: 1px solid #fecaca;
  padding: 10px 12px;
}
.dark .error-log { background: rgba(220,38,38,.08); border-color: rgba(220,38,38,.2); }
.error-log p { font-family: var(--mono); font-size: 11px; color: #b91c1c; line-height: 1.6; }
.dark .error-log p { color: #fca5a5; }

/* ── Preview table ── */
.preview-wrap {
  border: 1px solid var(--ip-border);
  border-radius: 12px;
  overflow: hidden;
  margin-top: 14px;
}
.preview-header {
  display: flex; align-items: center; justify-content: space-between;
  padding: 10px 16px;
  background: #f9fafb;
  border-bottom: 1px solid var(--ip-border);
}
.dark .preview-header { background: rgba(255,255,255,.03); }
.preview-scroll { overflow-x: auto; max-height: 300px; overflow-y: auto; }
.preview-table { width: 100%; border-collapse: collapse; font-size: 12px; }
.preview-table thead tr {
  position: sticky; top: 0; z-index: 2;
  background: #f9fafb; border-bottom: 2px solid var(--ip-border);
}
.dark .preview-table thead tr { background: #1f2937; }
.preview-table th {
  padding: 8px 12px; text-align: left; font-size: 10.5px; font-weight: 700;
  text-transform: uppercase; letter-spacing: .06em; color: var(--ip-muted);
  white-space: nowrap; font-family: var(--mono);
}
.preview-table th.is-required { color: #b91c1c; }
.dark .preview-table th.is-required { color: #fca5a5; }
.preview-table td {
  padding: 7px 12px; color: inherit; white-space: nowrap;
  border-bottom: 1px solid var(--ip-border); max-width: 180px;
  overflow: hidden; text-overflow: ellipsis; font-family: var(--mono); font-size: 11.5px;
}
.preview-table tbody tr:last-child td { border-bottom: none; }
.preview-table tbody tr:hover td { background: rgba(16,185,129,.04); }
.preview-table td.is-empty { color: #d1d5db; font-style: italic; }
.dark .preview-table td.is-empty { color: #4b5563; }
.preview-table td.is-error { background: #fef2f2; color: #dc2626; }
.dark .preview-table td.is-error { background: rgba(220,38,38,.08); }
.preview-table .row-num { color: var(--ip-muted); font-size: 10.5px; text-align: right; padding-right: 8px; min-width: 36px; }
.v-ok  { color: #059669; }
.v-err { color: #dc2626; font-weight: 600; }
.more-rows {
  padding: 8px 16px; text-align: center;
  font-size: 11.5px; color: var(--ip-muted);
  background: #f9fafb; border-top: 1px solid var(--ip-border);
}
.dark .more-rows { background: rgba(255,255,255,.03); }

@keyframes fadeSlide {
  from { opacity:0; transform: translateY(6px); }
  to   { opacity:1; transform: translateY(0); }
}
.preview-animate { animation: fadeSlide .25s ease forwards; }
</style>
@endpush

@section('content')
<div x-data="importApp()" class="space-y-5">

  {{-- ═══ HEADER + STEP INDICATOR ═══ --}}
  <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
    <div>
      <h1 class="text-2xl font-bold text-gray-900 dark:text-white tracking-tight">Student Import</h1>
      <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
        Bulk-import students from Excel or CSV &mdash; GES placement, protocol list, or full data migration.
      </p>
    </div>

    {{-- Compact step rail --}}
    <div class="flex items-center gap-2 flex-shrink-0">
      {{-- Step 1 --}}
      <button type="button" @click="!done && (step = 1)" :disabled="done"
              class="flex items-center gap-1.5 group" :class="done ? 'cursor-default' : 'cursor-pointer'">
        <span class="w-6 h-6 rounded-full flex items-center justify-center text-[11px] font-bold border-2 transition-colors"
              :class="step === 1 ? 'bg-emerald-500 border-emerald-500 text-white'
                     : 'bg-emerald-50 dark:bg-emerald-900/30 border-emerald-300 dark:border-emerald-500/40 text-emerald-600 dark:text-emerald-400'">
          <template x-if="step > 1"><svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg></template>
          <span x-show="step <= 1">1</span>
        </span>
        <span class="text-[11px] font-semibold hidden md:inline"
              :class="step === 1 ? 'text-emerald-600 dark:text-emerald-400' : 'text-gray-400'">Type</span>
      </button>
      <span class="w-6 h-0.5 rounded-full transition-colors" :class="step > 1 ? 'bg-emerald-400' : 'bg-gray-200 dark:bg-gray-700'"></span>
      {{-- Step 2 --}}
      <button type="button" @click="!done && step > 2 && (step = 2)" :disabled="done || step < 2"
              class="flex items-center gap-1.5" :class="(done || step < 2) ? 'cursor-default' : 'cursor-pointer'">
        <span class="w-6 h-6 rounded-full flex items-center justify-center text-[11px] font-bold border-2 transition-colors"
              :class="step === 2 ? 'bg-emerald-500 border-emerald-500 text-white'
                     : step > 2 ? 'bg-emerald-50 dark:bg-emerald-900/30 border-emerald-300 dark:border-emerald-500/40 text-emerald-600 dark:text-emerald-400'
                     : 'border-gray-200 dark:border-gray-600 text-gray-400 bg-white dark:bg-gray-800'">
          <template x-if="step > 2"><svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg></template>
          <span x-show="step <= 2">2</span>
        </span>
        <span class="text-[11px] font-semibold hidden md:inline"
              :class="step === 2 ? 'text-emerald-600 dark:text-emerald-400' : 'text-gray-400'">Upload</span>
      </button>
      <span class="w-6 h-0.5 rounded-full transition-colors" :class="step > 2 ? 'bg-emerald-400' : 'bg-gray-200 dark:bg-gray-700'"></span>
      {{-- Step 3 --}}
      <div class="flex items-center gap-1.5">
        <span class="w-6 h-6 rounded-full flex items-center justify-center text-[11px] font-bold border-2 transition-colors"
              :class="done ? 'bg-emerald-500 border-emerald-500 text-white'
                     : step === 3 ? 'bg-emerald-500 border-emerald-500 text-white'
                     : 'border-gray-200 dark:border-gray-600 text-gray-400 bg-white dark:bg-gray-800'">
          <template x-if="done"><svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg></template>
          <span x-show="!done">3</span>
        </span>
        <span class="text-[11px] font-semibold hidden md:inline"
              :class="step === 3 ? 'text-emerald-600 dark:text-emerald-400' : 'text-gray-400'">Confirm</span>
      </div>
    </div>
  </div>

  {{-- ═══ MAIN GRID: wizard (left) + reference rail (right) ═══ --}}
  <div class="grid grid-cols-1 xl:grid-cols-3 gap-5 items-start">

    {{-- ── LEFT: WIZARD ── --}}
    <div class="xl:col-span-2 space-y-4">

      {{-- ═══ STEP 1: CHOOSE TYPE ═══ --}}
      <div x-show="step===1" x-cloak class="space-y-4">
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm p-5">
          <h3 class="text-sm font-bold text-gray-900 dark:text-white mb-4">Select Import Mode</h3>

          <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">

            {{-- GES (Recommended) --}}
            <button type="button" @click="type='ges'"
                    :class="type==='ges'
                        ? 'border-emerald-400 dark:border-emerald-500/60 ring-2 ring-emerald-100 dark:ring-emerald-500/20 bg-emerald-50/60 dark:bg-emerald-900/10'
                        : 'border-gray-200 dark:border-white/10 hover:border-emerald-300 dark:hover:border-emerald-500/40'"
                    class="relative rounded-xl border p-4 text-left transition-all">
              <span class="absolute top-3 right-3 w-5 h-5 rounded-full bg-emerald-500 items-center justify-center"
                    :class="type==='ges' ? 'flex' : 'hidden'">
                <svg class="w-3 h-3 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
              </span>
              <span class="inline-flex items-center gap-1 text-[9px] font-bold uppercase tracking-wider px-1.5 py-0.5 rounded-full bg-blue-100 text-blue-700 dark:bg-blue-500/20 dark:text-blue-300 mb-2.5">
                <svg class="w-2 h-2" fill="currentColor" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                Recommended
              </span>
              <div class="w-9 h-9 rounded-xl bg-blue-50 dark:bg-blue-900/20 flex items-center justify-center mb-2.5">
                <svg class="w-4.5 h-4.5 text-blue-600 dark:text-blue-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
              </div>
              <p class="text-sm font-bold text-gray-900 dark:text-white mb-1">GES / CSSPS</p>
              <p class="text-[11px] text-gray-400 leading-relaxed">Standard CSSPS placement file — index numbers, names, gender, programme.</p>
            </button>

            {{-- Protocol --}}
            <button type="button" @click="type='protocol'"
                    :class="type==='protocol'
                        ? 'border-emerald-400 dark:border-emerald-500/60 ring-2 ring-emerald-100 dark:ring-emerald-500/20 bg-emerald-50/60 dark:bg-emerald-900/10'
                        : 'border-gray-200 dark:border-white/10 hover:border-emerald-300 dark:hover:border-emerald-500/40'"
                    class="relative rounded-xl border p-4 text-left transition-all">
              <span class="absolute top-3 right-3 w-5 h-5 rounded-full bg-emerald-500 items-center justify-center"
                    :class="type==='protocol' ? 'flex' : 'hidden'">
                <svg class="w-3 h-3 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
              </span>
              <span class="inline-block text-[9px] font-bold uppercase tracking-wider px-1.5 py-0.5 rounded-full bg-amber-100 text-amber-700 dark:bg-amber-500/20 dark:text-amber-300 mb-2.5">Nominated</span>
              <div class="w-9 h-9 rounded-xl bg-amber-50 dark:bg-amber-900/20 flex items-center justify-center mb-2.5">
                <svg class="w-4.5 h-4.5 text-amber-600 dark:text-amber-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"/></svg>
              </div>
              <p class="text-sm font-bold text-gray-900 dark:text-white mb-1">Protocol List</p>
              <p class="text-[11px] text-gray-400 leading-relaxed">Headmaster's nominated list — same format as GES, flagged as protocol admissions.</p>
            </button>

            {{-- Full --}}
            <button type="button" @click="type='full'"
                    :class="type==='full'
                        ? 'border-emerald-400 dark:border-emerald-500/60 ring-2 ring-emerald-100 dark:ring-emerald-500/20 bg-emerald-50/60 dark:bg-emerald-900/10'
                        : 'border-gray-200 dark:border-white/10 hover:border-emerald-300 dark:hover:border-emerald-500/40'"
                    class="relative rounded-xl border p-4 text-left transition-all">
              <span class="absolute top-3 right-3 w-5 h-5 rounded-full bg-emerald-500 items-center justify-center"
                    :class="type==='full' ? 'flex' : 'hidden'">
                <svg class="w-3 h-3 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
              </span>
              <span class="inline-block text-[9px] font-bold uppercase tracking-wider px-1.5 py-0.5 rounded-full bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300 mb-2.5">All Fields</span>
              <div class="w-9 h-9 rounded-xl bg-emerald-50 dark:bg-emerald-900/20 flex items-center justify-center mb-2.5">
                <svg class="w-4.5 h-4.5 text-emerald-600 dark:text-emerald-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4m0 5c0 2.21-3.582 4-8 4s-8-1.79-8-4"/></svg>
              </div>
              <p class="text-sm font-bold text-gray-900 dark:text-white mb-1">Full Migration</p>
              <p class="text-[11px] text-gray-400 leading-relaxed">Complete records — class, house, guardians, NHIS. For migrating from another system.</p>
            </button>
          </div>

          {{-- Academic Year selector — Full Migration only --}}
          <template x-if="type === 'full'">
            <div class="mt-4 rounded-xl border border-emerald-200 dark:border-emerald-500/30 bg-emerald-50/60 dark:bg-emerald-900/10 p-4">
              <div class="flex items-center gap-2.5 mb-3">
                <div class="w-8 h-8 rounded-lg bg-emerald-100 dark:bg-emerald-500/20 flex items-center justify-center flex-shrink-0">
                  <svg class="w-4 h-4 text-emerald-600 dark:text-emerald-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                  </svg>
                </div>
                <div>
                  <p class="text-xs font-bold text-emerald-900 dark:text-emerald-200 leading-tight">Academic Year</p>
                  <p class="text-[11px] text-emerald-700 dark:text-emerald-400 mt-0.5">Imported students will be enrolled in this year</p>
                </div>
              </div>
              <select x-model="academicYearId"
                      class="w-full text-sm rounded-lg border border-emerald-300 dark:border-emerald-500/40 bg-white dark:bg-gray-800 text-gray-800 dark:text-gray-200 px-3 py-2 focus:outline-none focus:ring-2 focus:ring-emerald-400 cursor-pointer">
                <option value="">— No specific year (active year used) —</option>
                @foreach($academicYears as $ay)
                <option value="{{ $ay->id }}" {{ $ay->is_active ? 'selected' : '' }}>
                  {{ $ay->name }}{{ $ay->is_active ? ' ✓ current' : '' }}
                </option>
                @endforeach
              </select>
              <p class="text-[11px] text-emerald-700 dark:text-emerald-400 mt-2 leading-relaxed">
                ⓘ To import a previous year's data without affecting current-year records, choose that year here.
                The template download will also be labelled with the selected year.
              </p>
            </div>
          </template>

          {{-- Actions --}}
          <div class="flex items-center justify-between gap-3 mt-5">
            <a :href="currentTemplateUrl" class="btn-secondary gap-2 flex-shrink-0 text-sm flex items-center">
              <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
              <span x-text="'Download ' + typeNames[type] + ' Template'"></span>
            </a>
            <button @click="step=2" class="btn-primary flex items-center">
              Continue to Upload
              <svg class="w-4 h-4 ml-1.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
            </button>
          </div>
        </div>
      </div>

      {{-- ═══ STEP 2: UPLOAD ═══ --}}
      <div x-show="step===2" x-cloak class="space-y-4">
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm p-5">

          {{-- Header row: label + type pill --}}
          <div class="flex items-center justify-between mb-4">
            <h3 class="text-sm font-bold text-gray-900 dark:text-white">Upload &amp; Validate</h3>
            <div class="flex items-center gap-2">
              <span x-text="typeNames[type]"
                    class="text-[11px] font-semibold px-2.5 py-1 rounded-full border"
                    :class="type==='ges' ? 'bg-blue-50 text-blue-700 border-blue-200 dark:bg-blue-500/15 dark:text-blue-300 dark:border-blue-500/30'
                          : type==='protocol' ? 'bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-500/15 dark:text-amber-300 dark:border-amber-500/30'
                          : 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-500/15 dark:text-emerald-300 dark:border-emerald-500/30'"></span>
              <button @click="step=1" class="text-[11px] text-gray-400 hover:text-gray-600 dark:hover:text-gray-300 underline">Change</button>
            </div>
          </div>

          {{-- Academic Year chip — Full Migration only --}}
          <template x-if="type === 'full'">
            <div class="mb-4 flex items-center gap-2.5 px-3.5 py-2.5 rounded-lg bg-emerald-50/70 dark:bg-emerald-900/15 border border-emerald-200 dark:border-emerald-500/30">
              <svg class="w-3.5 h-3.5 text-emerald-600 dark:text-emerald-400 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
              </svg>
              <span class="text-xs font-semibold text-emerald-900 dark:text-emerald-200">
                Importing into: <span class="font-bold" x-text="academicYearLabel || 'active year'"></span>
              </span>
              <button @click="step=1" class="ml-auto text-[11px] text-emerald-700 dark:text-emerald-400 underline whitespace-nowrap">← Change</button>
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
              <div class="text-center">
                <div class="w-12 h-12 rounded-2xl bg-emerald-50 dark:bg-emerald-900/25 flex items-center justify-center mx-auto mb-3.5">
                  <svg class="w-6 h-6 text-emerald-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"/>
                  </svg>
                </div>
                <p class="text-sm font-semibold text-gray-900 dark:text-white mb-1.5">
                  Drop your file here or <span class="text-emerald-600 dark:text-emerald-400">click to browse</span>
                </p>
                <p class="text-xs text-gray-400 mb-3">Supports .xlsx &middot; .xls &middot; .csv &mdash; max 10 MB</p>
                <a :href="currentTemplateUrl" @click.stop
                   class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-emerald-600 dark:text-emerald-400 hover:underline">
                  <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                  Don't have the file? Download the <span x-text="typeNames[type]"></span> template
                </a>
              </div>
            </template>

            <template x-if="file">
              <div class="flex items-center gap-4 w-full max-w-md">
                <div class="w-11 h-11 rounded-xl bg-emerald-50 dark:bg-emerald-900/25 border border-emerald-200 dark:border-emerald-500/30 flex items-center justify-center flex-shrink-0">
                  <svg class="w-5 h-5 text-emerald-600 dark:text-emerald-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                  </svg>
                </div>
                <div class="flex-1 min-w-0">
                  <p class="text-[13px] font-semibold text-gray-900 dark:text-white truncate" x-text="file.name"></p>
                  <p class="text-xs text-gray-400 mt-0.5" x-text="fmtSize(file.size)"></p>
                </div>
                <button @click.stop="file=null;$refs.fi.value='';preview=[];allRows=[];headers=[];totalRows=0;unknownHeaders=[];missingRequired=[];duplicateSet=[];"
                        class="w-7 h-7 rounded-full bg-red-100 dark:bg-red-500/15 flex items-center justify-center flex-shrink-0 hover:bg-red-200 dark:hover:bg-red-500/25 transition-colors"
                        title="Remove file">
                  <svg class="w-3 h-3 text-red-600 dark:text-red-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
              </div>
            </template>
          </div>

          {{-- Compact tips row --}}
          <div class="flex flex-wrap gap-x-5 gap-y-1.5 mt-3 px-1">
            <span class="inline-flex items-center gap-1.5 text-[11px] text-gray-400">
              <span class="w-1 h-1 rounded-full bg-emerald-400 flex-shrink-0"></span>
              Row 1 must match the template headers
            </span>
            <span class="inline-flex items-center gap-1.5 text-[11px] text-gray-400">
              <span class="w-1 h-1 rounded-full bg-violet-400 flex-shrink-0"></span>
              Duplicates are updated, never doubled
            </span>
            <span class="inline-flex items-center gap-1.5 text-[11px] text-gray-400">
              <span class="w-1 h-1 rounded-full bg-amber-400 flex-shrink-0"></span>
              Runs in background — safe to navigate away
            </span>
          </div>

          {{-- ── PREVIEW ── --}}
          <template x-if="preview.length > 0">
            <div class="preview-animate">
              <div class="preview-wrap">
                {{-- Summary bar --}}
                <div class="grid grid-cols-2 border-b border-gray-100 dark:border-white/[0.06]">
                  <div class="px-4 py-3 flex items-center gap-2.5 border-r border-gray-100 dark:border-white/[0.06] bg-emerald-50/60 dark:bg-emerald-900/10">
                    <div class="w-8 h-8 rounded-lg bg-emerald-100 dark:bg-emerald-500/20 flex items-center justify-center flex-shrink-0">
                      <svg class="w-4 h-4 text-emerald-600 dark:text-emerald-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                    </div>
                    <div>
                      <p class="text-lg font-extrabold text-emerald-600 dark:text-emerald-400 leading-none" x-text="checkingDuplicates ? '…' : validRows"></p>
                      <p class="text-[11px] font-semibold text-emerald-800 dark:text-emerald-500 mt-0.5">will be imported</p>
                    </div>
                  </div>
                  <div class="px-4 py-3 flex items-center gap-2.5 bg-violet-50/60 dark:bg-violet-900/10">
                    <div class="w-8 h-8 rounded-lg bg-violet-100 dark:bg-violet-500/20 flex items-center justify-center flex-shrink-0">
                      <svg class="w-4 h-4 text-violet-600 dark:text-violet-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/></svg>
                    </div>
                    <div>
                      <p class="text-lg font-extrabold text-violet-600 dark:text-violet-400 leading-none" x-text="checkingDuplicates ? '…' : duplicateRows"></p>
                      <p class="text-[11px] font-semibold text-violet-800 dark:text-violet-500 mt-0.5">will be updated</p>
                    </div>
                  </div>
                </div>

                {{-- What an update does / doesn't touch --}}
                <div x-show="duplicateRows > 0" class="px-4 py-2 border-b border-gray-100 dark:border-white/[0.06] bg-gray-50/60 dark:bg-white/[0.02]">
                  <p class="text-[10px] text-gray-400 leading-relaxed">
                    Existing students keep their admission stage, Day/Boarding status and programme — other fields are refreshed from the file.
                  </p>
                </div>

                {{-- Sub-header row --}}
                <div class="preview-header">
                  <div class="flex items-center gap-2.5">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 flex-shrink-0"></span>
                    <span class="text-xs font-semibold text-gray-900 dark:text-white">Data Preview</span>
                    <span class="text-[11px] text-gray-400" x-text="'Showing ' + preview.length + ' of ' + totalRows + ' rows'"></span>
                  </div>
                  <div class="flex items-center gap-3">
                    <span x-show="checkingDuplicates" class="text-[11px] text-gray-400 italic">Checking duplicates…</span>
                    <span x-show="errorRows > 0" class="text-[11px] text-red-600 dark:text-red-400 font-semibold">
                      ⚠ <span x-text="errorRows"></span> missing required fields
                    </span>
                  </div>
                </div>

                <div class="preview-scroll">
                  <table class="preview-table text-gray-800 dark:text-gray-200">
                    <thead>
                      <tr>
                        <th class="row-num">#</th>
                        <template x-for="h in headers" :key="h">
                          <th :class="isRequired(h) ? 'is-required' : ''"
                              :style="isRequired(h) ? 'background:rgba(16,185,129,.07)' : ''"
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
                                  'is-error': isRequired(h) && !row[h]
                                }"
                                :style="isRequired(h) ? 'background:rgba(16,185,129,.04)' : ''"
                                x-text="row[h] || '—'"></td>
                          </template>
                          <td>
                            <span x-show="isDuplicate(row)" class="text-[11px] font-semibold text-violet-600 dark:text-violet-400">↻ Update</span>
                            <span x-show="!isDuplicate(row) && rowOk(row)" class="v-ok text-[11px] font-semibold">✓ New</span>
                            <span x-show="!isDuplicate(row) && !rowOk(row)" class="v-err text-[11px]">✗ Missing fields</span>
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
                   class="mt-2.5 px-3.5 py-2.5 rounded-lg bg-amber-50 dark:bg-amber-500/10 border border-amber-200 dark:border-amber-500/25 flex items-start gap-2.5">
                <svg class="w-4 h-4 text-amber-600 dark:text-amber-400 flex-shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.732-.833-2.5 0L4.268 16.5c-.77.833.192 2.5 1.732 2.5z"/>
                </svg>
                <div>
                  <p class="text-xs font-semibold text-amber-800 dark:text-amber-300 mb-0.5">Unrecognised columns detected</p>
                  <p class="text-[11px] text-amber-700 dark:text-amber-400">
                    These columns won't be imported:
                    <template x-for="u in unknownHeaders" :key="u">
                      <span class="font-mono bg-amber-100 dark:bg-amber-500/15 rounded px-1 ml-1" x-text="u"></span>
                    </template>
                  </p>
                </div>
              </div>

              {{-- Missing required columns warning --}}
              <div x-show="missingRequired.length > 0"
                   class="mt-2.5 px-3.5 py-2.5 rounded-lg bg-red-50 dark:bg-red-500/10 border border-red-200 dark:border-red-500/25 flex items-start gap-2.5">
                <svg class="w-4 h-4 text-red-600 dark:text-red-400 flex-shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <div>
                  <p class="text-xs font-semibold text-red-800 dark:text-red-300 mb-0.5">Missing required columns</p>
                  <p class="text-[11px] text-red-700 dark:text-red-400">
                    Your file is missing:
                    <template x-for="m in missingRequired" :key="m">
                      <span class="font-mono bg-red-100 dark:bg-red-500/15 rounded px-1 ml-1" x-text="m"></span>
                    </template>
                  </p>
                </div>
              </div>
            </div>
          </template>
        </div>

        <div class="flex justify-between items-center">
          <button @click="step=1" class="btn-secondary flex items-center">
            <svg class="w-4 h-4 mr-1.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
            Back
          </button>
          <button @click="doImport()"
                  :disabled="!file||missingRequired.length>0"
                  :class="(!file||missingRequired.length>0)?'opacity-50 cursor-not-allowed':''"
                  class="btn-primary flex items-center">
            <svg class="w-4 h-4 mr-1.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
            Begin Import
          </button>
        </div>
      </div>

      {{-- ═══ STEP 3: REVIEW & CONFIRM ═══ --}}
      <div x-show="step===3" x-cloak>
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm p-8">
          <div class="max-w-sm mx-auto text-center">

            {{-- Ring --}}
            <div class="ring-wrap mx-auto mb-5">
              <svg class="ring-svg" width="88" height="88" viewBox="0 0 88 88">
                <circle class="ring-track" cx="44" cy="44" r="40"/>
                <circle class="ring-fill" cx="44" cy="44" r="40"
                        :class="done && hasErrors ? 'warn' : ''"
                        :style="'stroke-dashoffset:' + (251.2 - 251.2*(progress/100))"/>
              </svg>
              <div class="absolute inset-0 flex flex-col items-center justify-center">
                <span class="text-[15px] font-bold text-gray-900 dark:text-white" x-text="Math.round(progress)+'%'"></span>
                <span class="text-[9px] font-medium text-gray-400 uppercase tracking-wider">done</span>
              </div>
            </div>

            <h3 class="text-base font-bold text-gray-900 dark:text-white mb-1.5" x-text="statusMsg"></h3>
            <p class="text-[13px] text-gray-400 mb-5" x-text="subMsg"></p>

            {{-- Progress bar --}}
            <div class="prog-bar mb-6">
              <div class="prog-fill" :style="'width:'+progress+'%'"></div>
            </div>

            {{-- Stats (shown when done) --}}
            <div x-show="result" class="grid grid-cols-2 gap-2.5 mb-4">
              <div class="rounded-xl border border-gray-100 dark:border-white/[0.06] p-3.5 text-center">
                <p class="text-2xl font-black text-emerald-600 dark:text-emerald-400" x-text="result?.created??result?.saved??0"></p>
                <p class="text-[10px] font-semibold text-gray-400 uppercase tracking-wider mt-0.5">New</p>
              </div>
              <div class="rounded-xl border border-gray-100 dark:border-white/[0.06] p-3.5 text-center">
                <p class="text-2xl font-black text-violet-600 dark:text-violet-400" x-text="result?.updated??0"></p>
                <p class="text-[10px] font-semibold text-gray-400 uppercase tracking-wider mt-0.5">Updated</p>
              </div>
              <div class="rounded-xl border border-gray-100 dark:border-white/[0.06] p-3.5 text-center">
                <p class="text-2xl font-black text-gray-900 dark:text-white" x-text="result?.total??0"></p>
                <p class="text-[10px] font-semibold text-gray-400 uppercase tracking-wider mt-0.5">Total Rows</p>
              </div>
              <div class="rounded-xl border border-gray-100 dark:border-white/[0.06] p-3.5 text-center">
                <p class="text-2xl font-black" :class="(result?.errors?.length??0)>0 ? 'text-red-600 dark:text-red-400' : 'text-gray-300 dark:text-gray-600'"
                   x-text="result?.errors?.length??0"></p>
                <p class="text-[10px] font-semibold text-gray-400 uppercase tracking-wider mt-0.5">Errors</p>
              </div>
            </div>

            {{-- Error log --}}
            <div x-show="result?.errors?.length>0" class="error-log mb-4 text-left">
              <p class="!text-[10.5px] !font-bold uppercase tracking-wider mb-1.5" style="font-family:inherit">Row Errors</p>
              <template x-for="e in (result?.errors??[])">
                <p x-text="e"></p>
              </template>
            </div>

            {{-- Actions --}}
            <div x-show="done" class="flex justify-center gap-2.5">
              <button @click="reset()" class="btn-secondary">Import Another</button>
              <a href="{{ route('admin.admission.index') }}" class="btn-primary">View Students →</a>
            </div>
          </div>
        </div>
      </div>
    </div>

    {{-- ── RIGHT RAIL ── --}}
    <div class="space-y-4">

      {{-- Template download --}}
      <div x-show="step<3" x-cloak class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm p-4">
        <div class="flex items-center gap-2.5 mb-2">
          <div class="w-8 h-8 rounded-lg bg-emerald-50 dark:bg-emerald-900/25 flex items-center justify-center flex-shrink-0">
            <svg class="w-4 h-4 text-emerald-600 dark:text-emerald-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
          </div>
          <div>
            <h3 class="text-xs font-bold text-gray-900 dark:text-white">Template</h3>
            <p class="text-[11px] text-gray-400" x-text="typeNames[type] + ' · ' + cols[type].length + ' columns · .xlsx'"></p>
          </div>
        </div>
        <a :href="currentTemplateUrl" class="btn-primary w-full justify-center text-sm flex items-center gap-2 mt-3">
          <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
          Download Template
        </a>
        <p class="text-[10px] text-gray-400 mt-2 leading-relaxed">Fill the template and upload it unchanged — headers in row 1 must stay as-is.</p>
      </div>

      {{-- Column reference (collapsible) --}}
      <div x-show="step<3" x-cloak x-data="{ open: false }"
           class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm overflow-hidden">
        <button @click="open=!open" class="w-full flex items-center justify-between px-4 py-3.5 text-left">
          <span class="text-xs font-bold text-gray-900 dark:text-white">
            Column Reference
            <span class="font-semibold text-gray-400 ml-1" x-text="'(' + cols[type].length + ')'"></span>
          </span>
          <svg class="w-3.5 h-3.5 text-gray-400 transition-transform" :class="open ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
        </button>
        <div x-show="open" x-collapse x-cloak class="px-4 pb-4">
          <div class="flex items-center gap-3 mb-2.5 text-[10px] text-gray-400">
            <span class="flex items-center gap-1"><span class="col-chip req" style="font-size:9px;padding:1px 5px">red</span> required</span>
            <span class="flex items-center gap-1"><span class="col-chip" style="font-size:9px;padding:1px 5px">gray</span> optional</span>
          </div>
          <div class="flex flex-wrap gap-1.5">
            <template x-for="c in cols[type]" :key="c">
              <span class="col-chip" :class="isRequired(c) ? 'req' : ''" x-text="colLabel(c)"></span>
            </template>
          </div>
        </div>
      </div>

      {{-- Format reference (collapsible) --}}
      <div x-show="step<3" x-cloak x-data="{ open: false }"
           class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm overflow-hidden">
        <button @click="open=!open" class="w-full flex items-center justify-between px-4 py-3.5 text-left">
          <span class="text-xs font-bold text-gray-900 dark:text-white">Format Reference</span>
          <svg class="w-3.5 h-3.5 text-gray-400 transition-transform" :class="open ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
        </button>
        <div x-show="open" x-collapse x-cloak class="px-4 pb-4 space-y-4">
          <div>
            <p class="text-[10px] font-bold uppercase tracking-wider text-gray-400 mb-1.5">Gender</p>
            <div class="ref-row"><span class="ref-key">male</span><span class="ref-val">Male student</span></div>
            <div class="ref-row"><span class="ref-key">female</span><span class="ref-val">Female student</span></div>
          </div>
          <div>
            <p class="text-[10px] font-bold uppercase tracking-wider text-gray-400 mb-1.5">Status</p>
            <div class="ref-row"><span class="ref-key">Day</span><span class="ref-val">Day student</span></div>
            <div class="ref-row"><span class="ref-key">Boarding</span><span class="ref-val">Boarding student</span></div>
          </div>
          <div>
            <p class="text-[10px] font-bold uppercase tracking-wider text-gray-400 mb-1.5">Dates &amp; Flags</p>
            <div class="ref-row"><span class="ref-key">YYYY-MM-DD</span><span class="ref-val">e.g. 2007-03-15</span></div>
            <div class="ref-row"><span class="ref-key">admission_status</span><span class="ref-val">admitted / imported</span></div>
            <div class="ref-row"><span class="ref-key">is_active / is_protocol</span><span class="ref-val">yes / no</span></div>
          </div>
        </div>
      </div>

      {{-- Recent imports (collapsible) --}}
      @if($recentImports->isNotEmpty())
      <div x-data="{ open: false }"
           class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm overflow-hidden">
        <button @click="open=!open" class="w-full flex items-center justify-between px-4 py-3.5 text-left">
          <span class="text-xs font-bold text-gray-900 dark:text-white">
            Recent Imports
            <span class="font-semibold text-gray-400 ml-1">({{ $recentImports->count() }})</span>
          </span>
          <svg class="w-3.5 h-3.5 text-gray-400 transition-transform" :class="open ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
        </button>
        <div x-show="open" x-collapse x-cloak>
          @foreach($recentImports as $log)
          <div class="px-4 py-2.5 border-t border-gray-50 dark:border-white/[0.03]">
            <div class="flex items-center gap-2">
              @php
                $badgeClass = match(true) {
                    $log->status === 'failed'  => 'bg-red-100 text-red-700 dark:bg-red-500/15 dark:text-red-400',
                    $log->type === 'ges'       => 'bg-blue-100 text-blue-700 dark:bg-blue-500/15 dark:text-blue-300',
                    $log->type === 'protocol'  => 'bg-amber-100 text-amber-700 dark:bg-amber-500/15 dark:text-amber-300',
                    default                    => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300',
                };
              @endphp
              <span class="text-[9px] font-bold uppercase tracking-wider px-1.5 py-0.5 rounded-full flex-shrink-0 {{ $badgeClass }}">
                {{ $log->status === 'failed' ? 'Failed' : $log->getTypeLabel() }}
              </span>
              <p class="flex-1 min-w-0 text-xs font-semibold text-gray-900 dark:text-white truncate">{{ $log->filename ?? 'Unknown file' }}</p>
              @if($log->status === 'completed' && $log->file_path)
              <a href="{{ route('admin.admission.import.download', $log) }}"
                 class="w-6 h-6 rounded-lg flex items-center justify-center flex-shrink-0 text-gray-400 hover:text-emerald-600 dark:hover:text-emerald-400 hover:bg-emerald-50 dark:hover:bg-emerald-900/20 transition-colors"
                 title="Download source file">
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
              </a>
              @endif
            </div>
            <div class="flex items-center justify-between mt-1 pl-0.5">
              <p class="text-[10px] text-gray-400">
                by {{ $log->user?->name ?? '—' }} · {{ $log->created_at->diffForHumans() }}
              </p>
              <p class="text-[10px] font-semibold flex-shrink-0">
                <span class="text-emerald-600 dark:text-emerald-400">{{ number_format($log->saved_rows) }}</span><span class="text-gray-400">/{{ number_format($log->total_rows) }}</span>
                @if($log->error_count > 0)
                <span class="text-red-500 ml-1.5">{{ number_format($log->error_count) }} err</span>
                @endif
              </p>
            </div>
          </div>
          @endforeach
        </div>
      </div>
      @endif
    </div>
  </div>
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
<script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>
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
      protocol: ['sn','index_number','full_name','gender','date_of_birth','contact','status','program','basic_school','exam_year','aggregate','raw_score','region','district','nationality'],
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

    // Canonical keys (post-alias) that must be present in every import type
    requiredKeys: ['index_number','full_name','gender','date_of_birth'],

    /** Canonical form of any column name: lower-cased, then mapped through colAliases. */
    canon(h) {
      const lc = (h || '').toLowerCase().trim();
      return this.colAliases[lc] ?? lc;
    },

    isRequired(h) { return this.requiredKeys.includes(this.canon(h)); },

    /** Human-readable label for a column key: "index_number" → "Index Number". */
    colLabel(c) {
      const lc = (c || '').toLowerCase().trim();
      if (lc === 'sn' || lc === 's/n') return 'S/N';
      return c.replace(/_/g, ' ').trim().replace(/\b\w/g, ch => ch.toUpperCase());
    },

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
      // Only enforce required keys whose column actually exists in the file
      return this.requiredKeys
        .map(k => this.headers.find(h => this.canon(h) === k))
        .filter(Boolean)
        .every(h => !!row[h]);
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

          // Normalise BOTH the file headers and the expected column list through
          // colAliases so files using "Learning Area", "Parent/Guardian Name", etc.
          // pass validation without flooding the "Unrecognised columns" warning.
          const normHeaders   = self.headers.map(h => self.canon(h));
          const canonExpected = expectedCols.map(c => self.canon(c));

          self.missingRequired = self.requiredKeys
            .filter(k => canonExpected.includes(k) && !normHeaders.includes(k))
            .map(k => self.colLabel(k));
          self.unknownHeaders  = self.headers.filter((h, i) => !canonExpected.includes(normHeaders[i]));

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
