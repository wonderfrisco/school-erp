@extends('layouts.app')
@section('page_title','Import Alumni')
@section('breadcrumb')
    <a href="{{ route('admin.alumni.overview') }}" class="hover:text-primary-600">Alumni</a>
    <span class="mx-2">/</span><span>Import</span>
@endsection

@include('admin.alumni._styles')

@php
    $required = array_slice($columns, 0, 3);
    $optional = array_slice($columns, 3);
    $sample   = ['Kofi Mensah', '0012345678', '2009', 'General Science', '0244123456', 'kofi@example.com', 'Accountant', 'GCB Bank', 'Kumasi'];
    $srcMax   = max($sources->max('count'), 1);
    $srcColor = ['graduation' => 'var(--ax-muted)', 'import' => 'var(--ax-accent)', 'self_signup' => 'var(--ax-blue)', 'manual' => 'var(--ax-amber)'];
    $pct      = fn ($n, $of) => $of > 0 ? (int) round($n / $of * 100) : 0;
    $splitRow = fn ($text) => preg_match('/^Row (\d+): (.*)$/s', $text, $m) ? [$m[1], $m[2]] : [null, $text];
    $initials = fn ($name) => collect(preg_split('/\s+/', trim((string) $name)))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
    $hue      = fn ($name) => 'hsl('.(crc32((string) $name) % 360).' 62% 42%)';
@endphp

@push('styles')
<style>
.ax-pane{display:flex;flex-direction:column;gap:16px;min-width:0}
/* result */
.ax-res{border-radius:16px;border:1px solid var(--ax-border);background:var(--ax-surface);margin-bottom:16px;overflow:hidden}
.ax-res-h{display:flex;align-items:center;gap:14px;padding:16px 18px;flex-wrap:wrap}
.ax-res-ic{width:42px;height:42px;border-radius:12px;display:flex;align-items:center;justify-content:center;flex-shrink:0}
.ax-res-ic svg{width:22px;height:22px}
.ax-res-t{font-size:15px;font-weight:800;letter-spacing:-.01em}
.ax-res-s{font-size:12.5px;color:var(--ax-muted);margin-top:1px}
.ax-res-n{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));border-top:1px solid var(--ax-border-soft)}
.ax-res-n div{padding:12px 18px;font-size:11.5px;font-weight:600;color:var(--ax-muted)}
.ax-res-n div+div{border-left:1px solid var(--ax-border-soft)}
.ax-res-n b{display:block;font-size:22px;font-weight:800;letter-spacing:-.02em;font-variant-numeric:tabular-nums}
.ax-issues{border-top:1px solid var(--ax-border-soft);max-height:260px;overflow-y:auto}
.ax-issue{display:flex;gap:10px;align-items:flex-start;padding:8px 18px;font-size:12.5px}
.ax-issue+.ax-issue{border-top:1px solid var(--ax-border-soft)}
.ax-issue .r{flex-shrink:0;min-width:58px;font-size:11px;font-weight:700;padding:2px 7px;border-radius:6px;text-align:center;font-variant-numeric:tabular-nums}
.ax-issue.bad .r{background:var(--ax-red-soft);color:var(--ax-red)}
.ax-issue.skip .r{background:var(--ax-surface-3);color:var(--ax-muted)}
.ax-res-tip{padding:10px 18px;font-size:12px;color:var(--ax-muted);background:var(--ax-surface-2);border-top:1px solid var(--ax-border-soft)}
.ax-res details summary{cursor:pointer;padding:10px 18px;font-size:12.5px;font-weight:600;color:var(--ax-sub);border-top:1px solid var(--ax-border-soft);list-style:none}
.ax-res details summary::-webkit-details-marker{display:none}
.ax-res details summary:hover{color:var(--ax-text)}
/* steps */
.ax-step{display:grid;grid-template-columns:34px minmax(0,1fr);gap:14px;padding:18px}
.ax-step+.ax-step{border-top:1px solid var(--ax-border-soft)}
.ax-step-n{width:30px;height:30px;border-radius:50%;background:var(--ax-accent-soft);color:var(--ax-accent);font-size:13px;font-weight:800;display:flex;align-items:center;justify-content:center}
.ax-step-t{font-size:14px;font-weight:700}
.ax-step-s{font-size:12.5px;color:var(--ax-muted);margin-top:2px;line-height:1.5}
.ax-cols{display:flex;flex-wrap:wrap;gap:6px;margin-top:10px}
.ax-cols span{font-size:11.5px;font-weight:600;padding:3px 9px;border-radius:7px;border:1px solid var(--ax-border);color:var(--ax-sub)}
.ax-cols span.req{background:var(--ax-accent-soft);border-color:transparent;color:var(--ax-accent)}
.ax-cols span.req::after{content:' *'}
.ax-sheet{margin-top:12px;border:1px solid var(--ax-border);border-radius:10px;overflow-x:auto}
.ax-sheet table{border-collapse:collapse;font-size:11.5px;white-space:nowrap;width:100%}
.ax-sheet th,.ax-sheet td{padding:6px 10px;border-right:1px solid var(--ax-border-soft);text-align:left}
.ax-sheet th{background:var(--ax-surface-3);font-weight:700;color:var(--ax-sub)}
.ax-sheet td{color:var(--ax-muted);font-variant-numeric:tabular-nums}
.ax-sheet .rn{background:var(--ax-surface-2);color:var(--ax-faint);text-align:center;width:28px;font-weight:600}
/* dropzone */
.ax-drop{margin-top:12px;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:6px;text-align:center;padding:26px 18px;border:2px dashed var(--ax-border);border-radius:14px;background:var(--ax-surface-2);cursor:pointer;transition:all .12s}
.ax-drop:hover,.ax-drop.over{border-color:var(--ax-accent);background:var(--ax-accent-soft)}
.ax-drop.has{border-style:solid;border-color:var(--ax-accent);background:var(--ax-surface)}
.ax-drop.bad{border-color:var(--ax-red);background:var(--ax-red-soft)}
.ax-drop svg{width:30px;height:30px;color:var(--ax-accent)}
.ax-drop b{font-size:13.5px;color:var(--ax-text)}
.ax-drop small{font-size:12px;color:var(--ax-muted);font-weight:500}
.ax-drop input{position:absolute;width:1px;height:1px;opacity:0;pointer-events:none}
.ax-file{display:flex;align-items:center;gap:12px;width:100%;max-width:420px;text-align:left}
.ax-file-ic{width:40px;height:40px;border-radius:10px;background:var(--ax-green-soft);color:var(--ax-green);display:flex;align-items:center;justify-content:center;flex-shrink:0;font-size:10px;font-weight:800;letter-spacing:.04em}
.ax-file button{margin-left:auto;font-size:12px;font-weight:600;color:var(--ax-muted);background:none;border:0;cursor:pointer;font-family:inherit}
.ax-file button:hover{color:var(--ax-red)}
.ax-go{display:flex;justify-content:space-between;align-items:center;gap:12px;margin-top:12px;flex-wrap:wrap}
.ax-go p{font-size:11.5px;color:var(--ax-faint);max-width:420px;line-height:1.5}
.ax-go .ax-tb-primary[disabled]{opacity:.45;cursor:not-allowed}
.ax-err{font-size:12px;color:var(--ax-red);margin-top:8px;font-weight:500}
.ax-spin{width:15px;height:15px;border:2px solid rgba(255,255,255,.4);border-top-color:#fff;border-radius:50%;animation:axspin .7s linear infinite}
@keyframes axspin{to{transform:rotate(360deg)}}
/* tips */
.ax-tips{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}
@media (max-width:640px){.ax-tips{grid-template-columns:minmax(0,1fr)}}
.ax-tips div{display:flex;gap:10px;font-size:12.5px;color:var(--ax-sub);line-height:1.5}
.ax-tips svg{width:18px;height:18px;flex-shrink:0;color:var(--ax-accent);margin-top:1px}
.ax-tips b{color:var(--ax-text)}
/* side */
.ax-bars div+div{margin-top:10px}
.ax-bars .h{display:flex;justify-content:space-between;font-size:12.5px;gap:10px}
.ax-bars .h span:last-child{color:var(--ax-muted);font-variant-numeric:tabular-nums}
.ax-bars .b{height:6px;border-radius:99px;background:var(--ax-surface-3);margin-top:5px;overflow:hidden}
.ax-bars .b span{display:block;height:100%;border-radius:99px}
.ax-gaps{display:flex;flex-wrap:wrap;gap:6px}
.ax-gaps span{font-size:12px;font-weight:700;padding:3px 9px;border-radius:7px;background:var(--ax-amber-soft);color:var(--ax-amber);font-variant-numeric:tabular-nums}
.ax-hist{display:flex;gap:10px;align-items:center;padding:9px 0}
.ax-hist+.ax-hist{border-top:1px solid var(--ax-border-soft)}
.ax-hist .ax-av{width:30px;height:30px;border-radius:9px;font-size:11px}
.ax-hist .n{margin-left:auto;text-align:right;font-size:13px;font-weight:800;font-variant-numeric:tabular-nums;white-space:nowrap}
.ax-hist .n small{display:block;font-size:11px;font-weight:500;color:var(--ax-muted)}
.ax-none{padding:18px 0;text-align:center;color:var(--ax-muted);font-size:12.5px}
</style>
@endpush

@section('content')
<div class="ax">

{{-- ── Header ── --}}
<div class="ax-head">
    <div>
        <div class="ax-eyebrow"><a href="{{ route('admin.alumni.overview') }}">Alumni</a></div>
        <h1 class="ax-title">Import alumni</h1>
        <div class="ax-head-sub">For old students who left before the school used this system. Graduates from the system are added automatically.</div>
    </div>
    <div class="ax-tools">
        <a href="{{ route('admin.alumni.directory.index') }}" class="ax-tb">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
            Directory
        </a>
        <a href="{{ route('admin.alumni.import.template') }}" class="ax-tb ax-tb-primary">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
            Download template
        </a>
    </div>
</div>

{{-- ── Result of the last import ── --}}
@if($result)
    @php
        $nErr  = count($result['errors']);
        $nSkip = count($result['skipped']);
        $tone  = $result['created'] > 0 ? ($nErr ? 'amber' : 'green') : ($nErr ? 'red' : 'blue');
        $title = $result['created'] > 0
            ? number_format($result['created']).' '.Str::plural('alumnus', $result['created']).' added'.($nErr ? ', some rows need fixing' : '')
            : ($nErr ? 'Nothing was added' : 'Everyone on the sheet is already on record');
    @endphp
    <div class="ax-res" style="border-color: color-mix(in srgb, var(--ax-{{ $tone }}) 35%, var(--ax-border))">
        <div class="ax-res-h">
            <div class="ax-res-ic" style="background:var(--ax-{{ $tone }}-soft);color:var(--ax-{{ $tone }})">
                @if($tone === 'green')<svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                @elseif($tone === 'blue')<svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                @else<svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>@endif
            </div>
            <div style="flex:1;min-width:200px">
                <div class="ax-res-t">{{ $title }}</div>
                <div class="ax-res-s">{{ $fileName ? 'From '.$fileName : 'From your sheet' }}</div>
            </div>
            @if($result['created'] > 0)
            <a href="{{ route('admin.alumni.directory.index', ['view' => 'recent', 'sort' => 'added']) }}" class="ax-tb ax-tb-sm">See who was added</a>
            @endif
        </div>
        <div class="ax-res-n">
            <div>Added<b style="color:var(--ax-green)">{{ number_format($result['created']) }}</b></div>
            <div>Already on record<b>{{ number_format($nSkip) }}</b></div>
            <div>Need fixing<b @if($nErr) style="color:var(--ax-red)" @endif>{{ number_format($nErr) }}</b></div>
        </div>
        @if($nErr)
        <div class="ax-issues">
            @foreach($result['errors'] as $e)
                @php [$row, $msg] = $splitRow($e); @endphp
                <div class="ax-issue bad"><span class="r">{{ $row ? 'Row '.$row : 'Sheet' }}</span><span>{{ ucfirst($msg) }}</span></div>
            @endforeach
        </div>
        <div class="ax-res-tip">Fix these rows in your sheet and upload the whole file again. Rows already added are skipped, not duplicated.</div>
        @endif
        @if($nSkip)
        <details>
            <summary>Show the {{ number_format($nSkip) }} {{ Str::plural('row', $nSkip) }} already on record ▾</summary>
            <div class="ax-issues">
                @foreach($result['skipped'] as $sk)
                    @php [$row, $msg] = $splitRow($sk); @endphp
                    <div class="ax-issue skip"><span class="r">{{ $row ? 'Row '.$row : '—' }}</span><span>{{ $msg }}</span></div>
                @endforeach
            </div>
        </details>
        @endif
    </div>
@endif

{{-- ── KPIs ── --}}
<div class="ax-kpis">
    <div class="ax-kpi">
        <div class="ax-kpi-l">Alumni on record</div>
        <div class="ax-kpi-v">{{ number_format($total) }}</div>
        <div class="ax-kpi-f">{{ $yearRange ? 'Classes of '.$yearRange[0].'–'.$yearRange[1] : 'No records yet' }}</div>
    </div>
    <div class="ax-kpi">
        <div class="ax-kpi-l">Added by import</div>
        <div class="ax-kpi-v">{{ number_format($importStats['total']) }}</div>
        <div class="ax-meter"><span style="width: {{ $pct($importStats['total'], $total) }}%"></span></div>
        <div class="ax-kpi-f">{{ $pct($importStats['total'], $total) }}% of all records</div>
    </div>
    <div class="ax-kpi">
        <div class="ax-kpi-l">Imported who signed in</div>
        <div class="ax-kpi-v">{{ number_format($importStats['signed_in']) }}</div>
        <div class="ax-kpi-f">{{ $importStats['total'] ? $pct($importStats['signed_in'], $importStats['total']).'% have used the portal' : 'Nobody imported yet' }}</div>
    </div>
    <div class="ax-kpi">
        <div class="ax-kpi-l">Imported with a phone</div>
        <div class="ax-kpi-v">{{ number_format($importStats['phone']) }}</div>
        <div class="ax-kpi-f">{{ number_format($importStats['confirmed']) }} confirmed it on the portal</div>
    </div>
    <div class="ax-kpi">
        <div class="ax-kpi-l">Missing year groups</div>
        <div class="ax-kpi-v" @if($gaps->isNotEmpty()) style="color:var(--ax-amber)" @endif>{{ number_format($gaps->count()) }}</div>
        <div class="ax-kpi-f">{{ $gaps->isNotEmpty() ? 'Classes with nobody on record' : 'No gaps between classes' }}</div>
    </div>
</div>

<div class="ax-grid ax-g-main">
    {{-- ═════ Steps ═════ --}}
    <div class="ax-pane">
        <div class="ax-card">
            <div class="ax-card-h"><div><div class="ax-card-t">Import from a spreadsheet</div><div class="ax-card-s">Excel (.xlsx, .xls) or CSV · up to {{ number_format($max) }} rows · 5 MB</div></div></div>

            <div class="ax-step">
                <div class="ax-step-n">1</div>
                <div>
                    <div class="ax-step-t">Get the template</div>
                    <div class="ax-step-s">One row per person, with these headings on the first row. Columns with * are required. You can leave out the others or leave them blank.</div>
                    <div class="ax-cols">
                        @foreach($required as $c)<span class="req">{{ $c }}</span>@endforeach
                        @foreach($optional as $c)<span>{{ $c }}</span>@endforeach
                    </div>
                    <div class="ax-sheet" aria-label="Example of a filled-in template">
                        <table>
                            <tr><th class="rn"></th>@foreach($columns as $c)<th>{{ $c }}</th>@endforeach</tr>
                            <tr><td class="rn">2</td>@foreach($sample as $v)<td>{{ $v }}</td>@endforeach</tr>
                        </table>
                    </div>
                    <a href="{{ route('admin.alumni.import.template') }}" class="ax-tb ax-tb-sm" style="margin-top:12px">
                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                        alumni-import-template.xlsx
                    </a>
                </div>
            </div>

            <div class="ax-step">
                <div class="ax-step-n">2</div>
                <div>
                    <div class="ax-step-t">Fill it in</div>
                    <div class="ax-tips" style="margin-top:10px">
                        <div><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M7 20l4-16m2 16l4-16M6 9h14M4 15h14"/></svg><span><b>Index numbers</b> must be unique. Anyone whose index number is already on record is skipped.</span></div>
                        <div><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg><span><b>Graduation year</b> as four digits, e.g. 2009.</span></div>
                        <div><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg><span><b>Phones</b> must be Ghana numbers, e.g. 0244123456. Keep the column as text so the leading 0 stays.</span></div>
                        <div><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg><span><b>Portal access</b> is immediate: they sign in with their index number and a code texted to the phone on the sheet.</span></div>
                    </div>
                </div>
            </div>

            <div class="ax-step">
                <div class="ax-step-n">3</div>
                <div x-data="axImport({{ 5 * 1024 * 1024 }})">
                    <div class="ax-step-t">Upload it</div>
                    <div class="ax-step-s">Rows with problems are listed so you can fix them. Good rows are added straight away.</div>
                    <form method="POST" action="{{ route('admin.alumni.import.store') }}" enctype="multipart/form-data" @submit="busy = true">
                        @csrf
                        <label class="ax-drop" :class="{ over: over, has: file && !problem, bad: problem }"
                               @dragover.prevent="over = true" @dragleave.prevent="over = false" @drop.prevent="drop($event)">
                            <input type="file" name="file" required accept=".xlsx,.xls,.csv" x-ref="input" @change="pick($event.target.files[0])">
                            <template x-if="!file">
                                <div style="display:flex;flex-direction:column;align-items:center;gap:6px">
                                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6"><path stroke-linecap="round" stroke-linejoin="round" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"/></svg>
                                    <b>Drop your sheet here, or click to choose</b>
                                    <small>.xlsx, .xls or .csv · up to 5 MB</small>
                                </div>
                            </template>
                            <template x-if="file">
                                <div class="ax-file">
                                    <div class="ax-file-ic" :style="problem && 'background:var(--ax-red-soft);color:var(--ax-red)'" x-text="ext.toUpperCase()"></div>
                                    <div style="min-width:0">
                                        <div class="ax-name" style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap" x-text="file.name"></div>
                                        <div class="ax-meta" x-text="problem || size"></div>
                                    </div>
                                    <button type="button" @click.prevent="clear()">Remove</button>
                                </div>
                            </template>
                        </label>
                        @error('file')<p class="ax-err">{{ $message }}</p>@enderror
                        <div class="ax-go">
                            <p>Imported phones count as unconfirmed until the person signs in and confirms them.</p>
                            <button class="ax-tb ax-tb-primary" :disabled="!file || problem || busy">
                                <span class="ax-spin" x-show="busy" x-cloak></span>
                                <svg x-show="!busy" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                                <span x-text="busy ? 'Importing…' : 'Import'"></span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    {{-- ═════ Side ═════ --}}
    <div class="ax-pane">
        <div class="ax-card">
            <div class="ax-card-h"><div><div class="ax-card-t">Where records come from</div><div class="ax-card-s">{{ number_format($total) }} alumni on record</div></div></div>
            <div class="ax-card-b">
                <div class="ax-bars">
                    @foreach($sources as $s)
                    <div>
                        <div class="h"><span>{{ $s['label'] }}</span><span>{{ number_format($s['count']) }} · {{ $pct($s['count'], $total) }}%</span></div>
                        <div class="b"><span style="width: {{ $s['count'] ? max(2, round($s['count'] / $srcMax * 100)) : 0 }}%;background: {{ $srcColor[$s['key']] ?? 'var(--ax-accent)' }}"></span></div>
                    </div>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="ax-card">
            <div class="ax-card-h"><div><div class="ax-card-t">Year groups with nobody on record</div><div class="ax-card-s">{{ $yearRange ? 'Between '.$yearRange[0].' and '.$yearRange[1] : 'Shows once there are records' }}</div></div></div>
            <div class="ax-card-b">
                @if($gaps->isNotEmpty())
                    <div class="ax-gaps">@foreach($gaps->take(40) as $g)<span>{{ $g }}</span>@endforeach @if($gaps->count() > 40)<span style="background:var(--ax-surface-3);color:var(--ax-muted)">+{{ $gaps->count() - 40 }} more</span>@endif</div>
                    <p style="margin-top:10px;font-size:12px;color:var(--ax-muted);line-height:1.5">A sheet from the school's old registers or a class WhatsApp group would fill these in.</p>
                @elseif($yearRange)
                    <div class="ax-none">Every class from {{ $yearRange[0] }} to {{ $yearRange[1] }} has someone on record.</div>
                @else
                    <div class="ax-none">No alumni on record yet. Your first import will start the list.</div>
                @endif
            </div>
        </div>

        <div class="ax-card">
            <div class="ax-card-h"><div><div class="ax-card-t">Recent imports</div><div class="ax-card-s">Sheets that added people</div></div></div>
            <div class="ax-card-b" style="padding-top:4px">
                @forelse($history as $h)
                    @php $v = $h->new_values ?? []; $who = $h->user?->name ?? 'Staff'; @endphp
                    <div class="ax-hist">
                        <div class="ax-av" style="--h: {{ $hue($who) }}">{{ $initials($who) }}</div>
                        <div style="min-width:0">
                            <div class="ax-name" style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap">{{ $v['file'] ?? $who }}</div>
                            <div class="ax-meta">{{ isset($v['file']) ? $who.' · ' : '' }}{{ $h->created_at->format('j M Y') }}</div>
                        </div>
                        <div class="n">+{{ number_format((int) ($v['created'] ?? 0)) }}<small>{{ (int) ($v['skipped'] ?? 0) }} skipped · {{ (int) ($v['errors'] ?? 0) }} fixes</small></div>
                    </div>
                @empty
                    <div class="ax-none">No imports yet.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>

</div>
@endsection

@push('scripts')
<script>
function axImport(maxBytes) {
    return {
        file: null, over: false, busy: false,
        get ext() { return this.file ? (this.file.name.split('.').pop() || '').toLowerCase() : ''; },
        get size() { const b = this.file?.size || 0; return b > 1048576 ? (b / 1048576).toFixed(1) + ' MB' : Math.max(1, Math.round(b / 1024)) + ' KB'; },
        get problem() {
            if (!this.file) return '';
            if (!['xlsx', 'xls', 'csv'].includes(this.ext)) return 'Not a spreadsheet. Use .xlsx, .xls or .csv.';
            if (this.file.size > maxBytes) return 'Too big (' + this.size + '). The limit is 5 MB.';
            return '';
        },
        pick(f) { this.file = f || null; },
        drop(e) {
            this.over = false;
            const f = e.dataTransfer.files[0];
            if (!f) return;
            const dt = new DataTransfer(); dt.items.add(f); this.$refs.input.files = dt.files;
            this.pick(f);
        },
        clear() { this.file = null; this.$refs.input.value = ''; },
    };
}
</script>
@endpush
