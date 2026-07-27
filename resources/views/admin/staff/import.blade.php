@extends('layouts.app')
@section('page_title', 'Import Staff')
@section('content')
<style>
/* ── Staff Import: premium glass ─────────────────────────────────── */
.si-glass {
    background: rgba(255,255,255,.66);
    backdrop-filter: blur(20px) saturate(1.5);
    -webkit-backdrop-filter: blur(20px) saturate(1.5);
    border: 1px solid rgba(255,255,255,.65);
    border-radius: 22px;
    box-shadow: 0 1px 2px rgba(2,6,23,.04), 0 12px 40px -16px rgba(2,6,23,.14);
}
.dark .si-glass {
    background: rgba(15,23,42,.58);
    border-color: rgba(255,255,255,.08);
    box-shadow: 0 1px 2px rgba(0,0,0,.3), 0 12px 40px -16px rgba(0,0,0,.5);
}

.si-step { transition: transform .25s ease, box-shadow .25s ease; }
.si-step:hover { transform: translateY(-2px); }
.si-step-n {
    width: 30px; height: 30px; border-radius: 10px; flex-shrink: 0;
    display: flex; align-items: center; justify-content: center;
    font-size: 11px; font-weight: 900;
    background: color-mix(in srgb, var(--primary) 12%, transparent);
    color: var(--primary);
}
.si-step-n.si-step-go { background: linear-gradient(135deg, var(--primary), color-mix(in srgb, var(--primary) 65%, #134e4a)); color: #fff;
    box-shadow: 0 4px 14px -4px color-mix(in srgb, var(--primary) 70%, transparent); }

.si-drop {
    border: 2px dashed color-mix(in srgb, var(--primary) 35%, transparent);
    border-radius: 18px; cursor: pointer;
    background: color-mix(in srgb, var(--primary) 4%, transparent);
    transition: border-color .2s, background .2s, box-shadow .3s;
}
.si-drop:hover { border-color: color-mix(in srgb, var(--primary) 60%, transparent); background: color-mix(in srgb, var(--primary) 7%, transparent); }
.si-drop.si-dragging {
    border-color: var(--primary); border-style: solid;
    background: color-mix(in srgb, var(--primary) 10%, transparent);
    box-shadow: 0 0 0 5px color-mix(in srgb, var(--primary) 14%, transparent), 0 12px 36px -10px color-mix(in srgb, var(--primary) 45%, transparent);
}
.si-drop.si-hasfile {
    border-style: solid; border-color: color-mix(in srgb, #10b981 55%, transparent);
    background: color-mix(in srgb, #10b981 6%, transparent);
}
.si-drop-icon {
    width: 54px; height: 54px; border-radius: 18px; margin: 0 auto 12px;
    display: flex; align-items: center; justify-content: center;
    background: linear-gradient(135deg, color-mix(in srgb, var(--primary) 16%, transparent), color-mix(in srgb, var(--primary) 6%, transparent));
    color: var(--primary);
    animation: si-float 3.2s ease-in-out infinite;
}
@keyframes si-float { 0%,100% { transform: translateY(0); } 50% { transform: translateY(-6px); } }

.si-choice {
    border: 1px solid rgba(148,163,184,.35); border-radius: 14px;
    padding: 12px 14px; text-align: left; width: 100%;
    background: rgba(255,255,255,.4); transition: all .18s ease; cursor: pointer;
}
.dark .si-choice { background: rgba(30,41,59,.4); border-color: rgba(148,163,184,.18); }
.si-choice:hover { transform: translateY(-1px); border-color: rgba(148,163,184,.6); }
.si-choice.si-on {
    border-color: var(--primary);
    background: color-mix(in srgb, var(--primary) 7%, transparent);
    box-shadow: 0 0 0 1px var(--primary), 0 6px 20px -8px color-mix(in srgb, var(--primary) 50%, transparent);
}

.si-toggle-track { width: 42px; height: 24px; border-radius: 9999px; position: relative; flex-shrink: 0;
    background: rgba(148,163,184,.4); transition: background .2s; }
.dark .si-toggle-track { background: rgba(71,85,105,.6); }
.si-toggle-track.si-on { background: linear-gradient(135deg, #f59e0b, #f97316); box-shadow: 0 4px 12px -3px rgba(245,158,11,.5); }
.si-toggle-knob { position: absolute; top: 3px; left: 3px; width: 18px; height: 18px; border-radius: 9999px;
    background: #fff; box-shadow: 0 1px 3px rgba(0,0,0,.25); transition: left .2s ease; }
.si-toggle-track.si-on .si-toggle-knob { left: 21px; }

.si-btn {
    width: 100%; display: inline-flex; align-items: center; justify-content: center; gap: 8px;
    padding: 13px 16px; border-radius: 14px; color: #fff; font-size: 13.5px; font-weight: 800;
    background: linear-gradient(135deg, var(--primary), color-mix(in srgb, var(--primary) 68%, #134e4a));
    box-shadow: 0 10px 26px -10px color-mix(in srgb, var(--primary) 75%, transparent), inset 0 1px 0 rgba(255,255,255,.22);
    transition: transform .15s ease, box-shadow .2s ease, filter .2s;
}
.si-btn:hover { transform: translateY(-1px); filter: brightness(1.06);
    box-shadow: 0 14px 34px -10px color-mix(in srgb, var(--primary) 85%, transparent), inset 0 1px 0 rgba(255,255,255,.22); }
.si-btn:active { transform: translateY(0) scale(.99); }
.si-btn:disabled { opacity: .6; transform: none; }

.si-ghost {
    width: 100%; display: inline-flex; align-items: center; justify-content: center; gap: 6px;
    margin-top: 10px; padding: 11px 16px; border-radius: 14px; font-size: 12px; font-weight: 700;
    color: rgb(71,85,105); border: 1px solid rgba(148,163,184,.4);
    background: rgba(255,255,255,.35); transition: all .18s;
}
.dark .si-ghost { color: rgb(203,213,225); background: rgba(30,41,59,.35); border-color: rgba(148,163,184,.2); }
.si-ghost:hover { border-color: var(--primary); color: var(--primary); transform: translateY(-1px); }

.si-stat { text-align: center; padding: 18px 10px 14px; }
.si-stat b { display: block; font-size: 30px; font-weight: 900; line-height: 1; font-variant-numeric: tabular-nums; }
.si-stat span { display: block; margin-top: 6px; font-size: 9.5px; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; color: rgb(148,163,184); }

.si-req {
    font-size: 9px; font-weight: 900; letter-spacing: .06em; text-transform: uppercase;
    padding: 2px 7px; border-radius: 6px;
    background: color-mix(in srgb, var(--primary) 13%, transparent); color: var(--primary);
}
.si-pill { display: inline-flex; align-items: center; gap: 5px; padding: 3px 9px; border-radius: 9999px;
    font-size: 9px; font-weight: 900; letter-spacing: .05em; text-transform: uppercase; }
.si-pill i { width: 5px; height: 5px; border-radius: 9999px; }

.si-row-err { font-family: ui-monospace, 'Cascadia Mono', Consolas, monospace; font-size: 11px; }

@media (prefers-reduced-motion: reduce) {
    .si-drop-icon { animation: none; }
    .si-step, .si-choice, .si-btn, .si-ghost { transition: none; }
}
[x-cloak] { display: none !important; }
</style>

<div class="max-w-6xl mx-auto space-y-6"
     x-data="{
        drag: false,
        fileName: null,
        fileSize: null,
        dup: 'skip',
        dryRun: false,
        submitting: false,
        setFile(f) {
            if (!f) return;
            this.fileName = f.name;
            this.fileSize = f.size > 1048576 ? (f.size/1048576).toFixed(1) + ' MB' : Math.ceil(f.size/1024) + ' KB';
        },
        drop(e) {
            this.drag = false;
            const files = e.dataTransfer.files;
            if (files.length) { this.$refs.file.files = files; this.setFile(files[0]); }
        }
     }">

    {{-- ── Header ─────────────────────────────────────────────────── --}}
    <div class="flex flex-wrap items-end justify-between gap-4 pt-2">
        <div>
            <h1 class="text-2xl font-black tracking-tight text-gray-900 dark:text-white">Import Staff</h1>
            <p class="text-sm text-gray-500 dark:text-slate-400 mt-1">Spreadsheet → records, accounts, roles &amp; teaching assignments — in one pass</p>
        </div>
        <a href="{{ route('admin.staff.index') }}"
           class="text-xs font-bold text-gray-500 dark:text-slate-400 hover:text-gray-900 dark:hover:text-white transition-colors">← All Staff</a>
    </div>

    {{-- ── Step flow ──────────────────────────────────────────────── --}}
    <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
        @foreach ([
            [1, 'Get the template', 'A sample row shows every format', false],
            [2, 'Fill it in',        'ID, name, gender & phone are enough', false],
            [3, 'Dry-run it',        'All errors listed, nothing saved', false],
            [4, 'Import',            'Bad rows skip · good rows land', true],
        ] as [$n, $title, $sub, $go])
        <div class="si-glass si-step flex items-center gap-3 px-4 py-3.5">
            <span class="si-step-n {{ $go ? 'si-step-go' : '' }}">{{ $n }}</span>
            <div class="min-w-0">
                <p class="text-xs font-extrabold text-gray-900 dark:text-white leading-tight">{{ $title }}</p>
                <p class="text-[10px] text-gray-400 dark:text-slate-500 leading-tight mt-0.5 truncate">{{ $sub }}</p>
            </div>
        </div>
        @endforeach
    </div>

    {{-- ── Result panel ───────────────────────────────────────────── --}}
    @if(session('import_result'))
        @php $r = session('import_result'); $errCount = count($r['errors']); @endphp
        <div class="si-glass overflow-hidden">
            <div class="px-5 py-4 flex flex-wrap items-center justify-between gap-3 border-b border-gray-100/80 dark:border-white/5">
                <div class="flex items-center gap-3">
                    <span class="w-10 h-10 rounded-xl flex items-center justify-center {{ $errCount === 0 ? 'bg-emerald-100/70 dark:bg-emerald-900/30' : 'bg-amber-100/70 dark:bg-amber-900/30' }}">
                        @if($errCount === 0)
                            <svg class="w-5 h-5 text-emerald-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                        @else
                            <svg class="w-5 h-5 text-amber-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                        @endif
                    </span>
                    <div>
                        <p class="text-sm font-extrabold text-gray-900 dark:text-white">
                            {{ $r['dry_run'] ? 'Validation complete — nothing was saved' : 'Import complete' }}
                        </p>
                        <p class="text-[11px] text-gray-400">{{ $r['total'] }} row(s) processed</p>
                    </div>
                </div>
                @if(!$r['dry_run'] && $r['created'] > 0)
                    <p class="text-[11px] text-gray-500 dark:text-slate-400">
                        New logins: <code class="font-mono text-[10px] bg-gray-100/80 dark:bg-white/10 px-1.5 py-0.5 rounded-md">password@123</code> — changed at first sign-in
                    </p>
                @endif
            </div>
            <div class="grid grid-cols-2 sm:grid-cols-4 divide-x divide-gray-100/70 dark:divide-white/5">
                <div class="si-stat"><b class="text-emerald-500">{{ $r['created'] }}</b><span>{{ $r['dry_run'] ? 'Would create' : 'Created' }}</span></div>
                <div class="si-stat"><b class="text-sky-500">{{ $r['updated'] }}</b><span>{{ $r['dry_run'] ? 'Would update' : 'Updated' }}</span></div>
                <div class="si-stat"><b class="text-gray-400 dark:text-slate-500">{{ $r['skipped'] }}</b><span>Skipped</span></div>
                <div class="si-stat"><b class="{{ $errCount ? 'text-red-500' : 'text-gray-300 dark:text-slate-600' }}">{{ $errCount }}</b><span>Errors</span></div>
            </div>
            @if($errCount)
                <div class="border-t border-gray-100/80 dark:border-white/5">
                    <p class="px-5 py-2.5 text-[10px] font-black text-red-400 uppercase tracking-widest bg-red-50/50 dark:bg-red-900/10">Row errors — fix these cells and re-upload</p>
                    <div class="max-h-72 overflow-y-auto divide-y divide-gray-50 dark:divide-white/5">
                        @foreach($r['errors'] as $rowNo => $message)
                            <div class="si-row-err px-5 py-2 flex gap-4 hover:bg-gray-50/70 dark:hover:bg-white/5">
                                <span class="font-bold text-red-400 flex-shrink-0 w-16">Row {{ $rowNo }}</span>
                                <span class="text-gray-600 dark:text-slate-300">{{ $message }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    @endif

    @if($errors->any())
        <div class="si-glass px-5 py-3" style="border-color:rgba(239,68,68,.35)">
            @foreach($errors->all() as $e)<p class="text-xs font-semibold text-red-500">{{ $e }}</p>@endforeach
        </div>
    @endif

    {{-- ── Upload + Reference ─────────────────────────────────────── --}}
    <div class="grid lg:grid-cols-7 gap-6 items-start">

        {{-- Upload card --}}
        <form method="POST" action="{{ route('admin.staff.import.store') }}" enctype="multipart/form-data"
              class="si-glass lg:col-span-3 p-5 space-y-5" @submit="submitting = true">
            @csrf
            <input type="hidden" name="duplicates" :value="dup">
            <input type="hidden" name="dry_run" :value="dryRun ? 1 : 0">

            {{-- Dropzone --}}
            <div class="si-drop" :class="{ 'si-dragging': drag, 'si-hasfile': fileName }"
                 @click="$refs.file.click()"
                 @dragover.prevent="drag = true"
                 @dragleave.prevent="drag = false"
                 @drop.prevent="drop($event)">
                <input type="file" name="file" x-ref="file" required accept=".xlsx,.xls,.csv" class="sr-only"
                       @change="setFile($event.target.files[0])">

                <div class="px-6 py-9 text-center" x-show="!fileName">
                    <div class="si-drop-icon">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"/></svg>
                    </div>
                    <p class="text-sm font-extrabold text-gray-900 dark:text-white">Drop your spreadsheet here</p>
                    <p class="text-xs text-gray-400 mt-1.5">or <span class="font-bold" style="color:var(--primary)">browse files</span></p>
                    <p class="text-[10px] text-gray-400 dark:text-slate-500 mt-3 font-medium tracking-wide">XLSX · XLS · CSV · MAX 10 MB</p>
                </div>

                <div class="px-5 py-5 flex items-center gap-3" x-show="fileName" x-cloak>
                    <span class="w-11 h-11 rounded-xl bg-emerald-100/80 dark:bg-emerald-900/40 flex items-center justify-center flex-shrink-0">
                        <svg class="w-5 h-5 text-emerald-600 dark:text-emerald-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    </span>
                    <div class="flex-1 min-w-0">
                        <p class="text-sm font-extrabold text-gray-900 dark:text-white truncate" x-text="fileName"></p>
                        <p class="text-[11px] text-gray-400"><span x-text="fileSize"></span> · click to replace</p>
                    </div>
                    <svg class="w-5 h-5 text-emerald-500 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                </div>
            </div>

            {{-- Duplicate strategy --}}
            <div>
                <p class="text-[10px] font-black text-gray-400 dark:text-slate-500 uppercase tracking-widest mb-2">If a row matches existing staff</p>
                <div class="grid grid-cols-2 gap-2.5">
                    <button type="button" class="si-choice" :class="{ 'si-on': dup === 'skip' }" @click="dup = 'skip'">
                        <p class="text-xs font-extrabold text-gray-900 dark:text-white">Skip the row</p>
                        <p class="text-[10px] text-gray-400 mt-1 leading-snug">Existing records stay untouched</p>
                    </button>
                    <button type="button" class="si-choice" :class="{ 'si-on': dup === 'update' }" @click="dup = 'update'">
                        <p class="text-xs font-extrabold text-gray-900 dark:text-white">Update existing</p>
                        <p class="text-[10px] text-gray-400 mt-1 leading-snug">Filled cells overwrite · blanks never wipe</p>
                    </button>
                </div>
                <p class="text-[10px] text-gray-400 dark:text-slate-500 mt-2">Matched by Staff ID → Ghana Card → phone → name + date of birth</p>
            </div>

            {{-- Dry-run toggle --}}
            <button type="button" class="si-choice flex items-center justify-between gap-3" :class="{ 'si-on': dryRun }"
                    style="border-radius:14px" @click="dryRun = !dryRun">
                <span class="text-left">
                    <span class="text-xs font-extrabold text-gray-900 dark:text-white block">Dry run</span>
                    <span class="text-[10px] text-gray-400">Validate the whole file — write nothing</span>
                </span>
                <span class="si-toggle-track" :class="{ 'si-on': dryRun }"><span class="si-toggle-knob"></span></span>
            </button>

            {{-- Submit --}}
            <div>
                <button type="submit" class="si-btn" :disabled="submitting">
                    <svg x-show="submitting" x-cloak class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
                    </svg>
                    <span x-text="submitting ? 'Processing…' : (dryRun ? 'Validate File' : 'Import Staff')"></span>
                </button>
                <a href="{{ route('admin.staff.import.template') }}" class="si-ghost">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                    Download Excel Template
                </a>
            </div>
        </form>

        {{-- Column reference --}}
        <div class="si-glass lg:col-span-4 overflow-hidden">
            <div class="px-5 py-4 flex items-center justify-between border-b border-gray-100/80 dark:border-white/5">
                <h3 class="text-[11px] font-black text-gray-500 dark:text-slate-400 uppercase tracking-widest">Column Reference</h3>
                <span class="text-[10px] font-semibold text-gray-400">4 required · 11 optional</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-xs">
                    <tbody class="divide-y divide-gray-50 dark:divide-white/5">
                        @foreach ([
                            ['Staff ID', true, 'The school\'s own unique ID (e.g. GES number) — top key for duplicate matching'],
                            ['Full Name', true, 'As it should appear everywhere in the system'],
                            ['Gender', true, 'male · female · other'],
                            ['Phone Number', true, 'A dropped leading zero is restored automatically'],
                            ['Email', false, 'Creates a login account when present'],
                            ['Role', false, 'Login role — subject_teacher, class_teacher, hod…'],
                            ['Subject Assignments', false, 'Assigned for the active academic year'],
                            ['Department', false, 'Must match an existing department name'],
                            ['Employment Type', false, 'teaching (default) · non-teaching'],
                            ['Date of Birth', false, 'YYYY-MM-DD or a real Excel date'],
                            ['Joining Date', false, 'Same formats as above'],
                            ['Ghana Card Number', false, 'Primary key for duplicate matching'],
                            ['Specialization', false, 'Free text'],
                            ['Emergency Contact Phone', false, 'Free text'],
                            ['Address', false, 'Free text'],
                        ] as [$col, $required, $note])
                        <tr class="hover:bg-white/50 dark:hover:bg-white/5 transition-colors">
                            <td class="px-5 py-2.5 whitespace-nowrap font-bold text-gray-800 dark:text-slate-200">{{ $col }}</td>
                            <td class="px-2 py-2.5 whitespace-nowrap">
                                @if($required)<span class="si-req">required</span>
                                @else<span class="text-[9px] font-bold uppercase tracking-widest text-gray-300 dark:text-slate-600">optional</span>@endif
                            </td>
                            <td class="px-5 py-2.5 text-gray-500 dark:text-slate-400">{{ $note }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="px-5 py-4 border-t border-gray-100/80 dark:border-white/5">
                <p class="text-[10px] font-black text-gray-400 dark:text-slate-500 uppercase tracking-widest mb-2">Assignment format</p>
                <code class="si-row-err block text-gray-700 dark:text-slate-300 bg-white/60 dark:bg-black/25 border border-gray-200/70 dark:border-white/10 rounded-xl px-3.5 py-2.5 overflow-x-auto whitespace-nowrap">Chemistry: Form 1A, Form 2B; Integrated Science: Form 1A</code>
                <p class="text-[10px] text-gray-400 dark:text-slate-500 mt-2">Subject and class names must exist in the system — capitalisation doesn't matter. Bad rows are reported with their row number; the rest still imports.</p>
            </div>
        </div>
    </div>

    {{-- ── Recent imports ─────────────────────────────────────────── --}}
    <div class="si-glass overflow-hidden">
        <div class="px-5 py-4 border-b border-gray-100/80 dark:border-white/5">
            <h3 class="text-[11px] font-black text-gray-500 dark:text-slate-400 uppercase tracking-widest">Import History</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-xs" style="font-variant-numeric: tabular-nums">
                <thead>
                    <tr class="text-left text-[10px] text-gray-400 uppercase tracking-widest border-b border-gray-100/80 dark:border-white/5">
                        <th class="px-5 py-2.5 font-black">File</th>
                        <th class="px-3 py-2.5 font-black">By</th>
                        <th class="px-3 py-2.5 font-black text-right">Rows</th>
                        <th class="px-3 py-2.5 font-black text-right">Saved</th>
                        <th class="px-3 py-2.5 font-black text-right">Errors</th>
                        <th class="px-3 py-2.5 font-black">Status</th>
                        <th class="px-5 py-2.5 font-black">When</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50 dark:divide-white/5">
                    @forelse($recentImports as $log)
                    <tr class="hover:bg-white/50 dark:hover:bg-white/5 transition-colors">
                        <td class="px-5 py-3 font-bold text-gray-800 dark:text-slate-200">{{ $log->filename }}</td>
                        <td class="px-3 py-3 text-gray-500">{{ $log->user?->name ?? '—' }}</td>
                        <td class="px-3 py-3 text-right text-gray-600 dark:text-slate-300">{{ $log->total_rows }}</td>
                        <td class="px-3 py-3 text-right font-extrabold text-emerald-500">{{ $log->saved_rows }}</td>
                        <td class="px-3 py-3 text-right {{ $log->error_count ? 'font-extrabold text-red-500' : 'text-gray-300 dark:text-slate-600' }}">{{ $log->error_count }}</td>
                        <td class="px-3 py-3">
                            <span class="si-pill {{ $log->status === 'completed' ? 'bg-emerald-100/70 dark:bg-emerald-900/25 text-emerald-600 dark:text-emerald-400' : 'bg-red-100/70 dark:bg-red-900/25 text-red-500' }}">
                                <i class="{{ $log->status === 'completed' ? 'bg-emerald-500' : 'bg-red-500' }}"></i>{{ $log->status }}
                            </span>
                        </td>
                        <td class="px-5 py-3 text-gray-400 whitespace-nowrap">{{ $log->created_at->diffForHumans() }}</td>
                    </tr>
                    @empty
                    <tr><td colspan="7" class="px-5 py-10 text-center text-gray-400">No staff imports yet — your history will appear here</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
