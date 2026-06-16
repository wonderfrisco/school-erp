<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<style>
    * { margin: 0; padding: 0; box-sizing: border-box; }
    body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1e293b; background: #fff; }

    .body-inner { padding: 0 14mm 22mm; }

    /* ════════════════════════════════
       WATERMARK (repeats on every page, centred — A4 portrait 210×297mm)
    ════════════════════════════════ */
    .watermark { position: fixed; top: 50%; left: 50%; transform: translate(-50%, -50%); opacity: 0.05; z-index: -1; }
    .watermark img { width: 120mm; height: 120mm; object-fit: contain; }

    /* ════════════════════════════════
       PAGE BREAK — one position per page
    ════════════════════════════════ */
    .position-page { page-break-after: always; }

    /* ════════════════════════════════
       HEADER
    ════════════════════════════════ */
    .h-logo   { width: 58px; height: 58px; border-radius: 50%;
                object-fit: contain; border: 1px solid #e2e8f0; display: block; }
    .h-logo-ph{ width: 58px; height: 58px; border-radius: 50%; background: #f1f5f9; display: block; }
    .h-name   { font-size: 17px; font-weight: bold; text-transform: uppercase;
                letter-spacing: .06em; color: #0f172a; }
    .h-sub    { font-size: 10px; text-transform: uppercase; letter-spacing: .13em;
                color: #475569; margin-top: 4px; font-weight: bold; }

    /* Single brand-gradient accent rule */
    .header-rule { width: 100%; height: 4px;
                   background: linear-gradient(to right, #10b981, #0ea5e9, #6366f1); }

    /* ════════════════════════════════
       DECLARATION TITLE + POSITION
    ════════════════════════════════ */
    .decl-section { text-align: center; padding: 24px 0 18px; }
    .decl-title   { font-family: 'DejaVu Serif', serif; font-size: 13px; font-weight: bold;
                    text-transform: uppercase; letter-spacing: .16em; color: #0f172a; margin-bottom: 9px; }
    .pos-name     { font-family: 'DejaVu Serif', serif; font-size: 21px; font-weight: bold;
                    text-transform: uppercase; letter-spacing: .04em; color: #0f172a; }
    .pos-meta     { font-size: 9px; color: #94a3b8; margin-top: 6px; letter-spacing: .03em; }

    .divider { border: none; border-top: 1px solid #e2e8f0; margin-bottom: 14px; }

    /* ════════════════════════════════
       RESULTS TABLE
    ════════════════════════════════ */
    table.results { width: 100%; border-collapse: collapse; margin-bottom: 18px; }
    table.results thead th {
        font-size: 7.5px; font-weight: bold; text-transform: uppercase;
        letter-spacing: .1em; color: #64748b;
        padding: 8px 10px; text-align: left;
        background: #f8fafc; border-bottom: 2px solid #e2e8f0;
    }
    table.results thead th.r { text-align: right; }
    table.results thead th.c { text-align: center; }
    table.results td { padding: 10px 10px; vertical-align: middle;
                       font-size: 11px; border-bottom: 1px solid #f1f5f9; }

    tr.wr td             { background: #f0fdf4; border-bottom: 1px solid #d1fae5; }
    tr.wr td:first-child { border-left: 3px solid #10b981; padding-left: 8px; }
    tr.ar td             { background: #f8fafc; }
    tr.pr td             { background: #fff; }

    /* Rank circle — padding-top trick for DomPDF vertical centering */
    .rk {
        display: inline-block;
        width: 24px; height: 24px;
        border-radius: 12px;
        text-align: center;
        font-size: 10px; font-weight: bold;
        line-height: 1;
        padding-top: 7px;
    }

    .ph   { width: 36px; height: 36px; border-radius: 50%; object-fit: cover;
            object-position: top; border: 2px solid #e2e8f0; display: block; }
    .ph.w { border-color: #10b981; }
    .pi   { display: inline-block; width: 36px; height: 36px; border-radius: 18px;
            text-align: center; font-size: 13px; font-weight: bold;
            background: #e2e8f0; color: #64748b; padding-top: 9px; line-height: 1; }
    .pi.w { background: #d1fae5; color: #065f46; }

    .cn   { font-weight: bold; color: #1e293b; font-size: 11px; }
    .cn.w { color: #065f46; }

    .vt   { text-align: right; font-weight: bold; font-size: 12px; color: #334155; }
    .vt.w { color: #059669; }

    .bc   { text-align: right; white-space: nowrap; }
    .bb   { display: inline-block; width: 70px; height: 6px; background: #e2e8f0;
            border-radius: 3px; vertical-align: middle; margin-right: 6px; overflow: hidden; }
    .bf   { display: block; height: 6px; border-radius: 3px;
            background: linear-gradient(to right, #94a3b8, #cbd5e1); }
    .bf.w { background: linear-gradient(to right, #059669, #34d399); }
    .pt   { font-size: 10px; color: #64748b; }
    .pt.w { color: #059669; font-weight: bold; }

    .badge { display: inline-block; padding: 3px 8px; border-radius: 3px;
             font-size: 8px; font-weight: bold; white-space: nowrap; letter-spacing: .04em; }
    .b-win { background: #10b981; color: #fff; }
    .b-1st { background: #0f172a; color: #fff; }
    .b-2nd { background: #6366f1; color: #fff; }
    .b-nth { background: #f1f5f9; color: #64748b; font-weight: bold; }
    .b-tie { background: #fef3c7; color: #92400e; }

    /* ════════════════════════════════
       VOTE SHARE OVERVIEW
    ════════════════════════════════ */
    .share-box   { margin-bottom: 18px; }
    .share-label { font-size: 8px; font-weight: bold; text-transform: uppercase;
                   letter-spacing: .14em; color: #94a3b8; margin-bottom: 7px; }
    .share-wrap  { border-radius: 4px; overflow: hidden; }
    table.share-bar { width: 100%; border-collapse: collapse; height: 9px; }
    table.share-bar td { height: 9px; }
    .share-legend { margin-top: 9px; }
    .sl-item { display: inline-block; font-size: 8px; color: #64748b; margin-right: 16px; }
    .sl-dot  { display: inline-block; width: 7px; height: 7px; border-radius: 4px;
               margin-right: 4px; vertical-align: middle; }

    /* ════════════════════════════════
       TURNOUT
    ════════════════════════════════ */
    .turnout-section { margin-bottom: 30px; }
    .t-title { font-size: 9px; font-weight: bold; text-transform: uppercase;
               letter-spacing: .12em; color: #475569; margin-bottom: 9px; }
    table.stat-row { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
    .stat-card { border: 1px solid #e2e8f0; border-radius: 6px; background: #f8fafc;
                 text-align: center; padding: 11px 6px; }
    .stat-num  { font-size: 17px; font-weight: bold; color: #0f172a; }
    .stat-num.hi { color: #059669; }
    .stat-lbl  { font-size: 7.5px; text-transform: uppercase; letter-spacing: .09em;
                 color: #94a3b8; margin-top: 3px; }
    .turnout-bar-wrap { width: 100%; height: 6px; background: #e2e8f0;
                        border-radius: 3px; overflow: hidden; }
    .turnout-bar-fill { display: block; height: 6px; border-radius: 3px;
                        background: linear-gradient(to right, #059669, #34d399); }

    /* ════════════════════════════════
       SIGNATURES
    ════════════════════════════════ */
    table.sig { width: 100%; border-collapse: collapse; margin-top: 10px; }
    table.sig td { text-align: center; padding: 0 12px; vertical-align: bottom; }
    /* blank space above line for actual signature */
    .sig-space { height: 48px; }
    .sl  { border-top: 1px solid #475569; width: 85%; margin: 0 auto 5px; }
    .sn  { font-size: 9px; font-weight: bold; color: #334155; }
    .st  { font-size: 8px; color: #94a3b8; margin-top: 2px; }

    /* ════════════════════════════════
       FOOTER (repeats on every page)
    ════════════════════════════════ */
    .footer { position: fixed; bottom: 0; left: 0; right: 0;
              border-top: 2px solid #e2e8f0; background: #fff; }
    table.ft { width: 100%; border-collapse: collapse; }
    table.ft td { padding: 7px 14mm; font-size: 8px; color: #94a3b8; vertical-align: middle; }
    table.ft td.fc { text-align: center; }
    table.ft td.fr { text-align: right; }
    table.ft strong { color: #475569; }
    .ft-id    { font-size: 8px; font-weight: bold; color: #0f172a; letter-spacing: .05em; display: block; }
    .ft-verify{ font-size: 6.5px; color: #cbd5e1; text-transform: uppercase; letter-spacing: .08em; display: block; margin-top: 1px; }
    .ft-meta  { font-size: 8px; color: #94a3b8; }
    .ft-meta strong { color: #475569; }
    .ft-qr    { width: 32px; height: 32px; display: block; }
    .ft-brand { font-size: 7px; color: #94a3b8; }
    .ft-wonda { font-size: 8px; font-weight: bold; color: #64748b; }
    .ft-tek   { font-size: 8px; font-weight: bold; color: #f97316; }
    .ft-sub   { font-size: 7px; color: #94a3b8; margin-top: 1px; }
</style>
</head>
<body>

@php $logoPath = $school?->logo_path && file_exists($school->logo_path) ? $school->logo_path : null; @endphp

@forelse($positionsData as $pd)
@php
    $position = $pd['position'];
    $sorted   = $pd['sorted'];
    $posTotal = $pd['posTotal'];
    $isTied   = $pd['isTied'];
@endphp
<div class="{{ $loop->last ? '' : 'position-page' }}">

    {{-- ══ WATERMARK (fixed; repeats on every page — must sit inside the
         first block element so DomPDF doesn't shift it to the top) ══ --}}
    @if($loop->first && $logoPath)
    <div class="watermark"><img src="{{ $logoPath }}"></div>
    @endif

    {{-- ══════════════════ HEADER ══════════════════ --}}
    <table style="width:100%; border-collapse:collapse;">
        <tr>
            <td style="width:76px; padding:14px 0 14px 14mm; vertical-align:middle;">
                @if($logoPath) <img src="{{ $logoPath }}" class="h-logo" alt="">
                @else <span class="h-logo-ph"></span> @endif
            </td>
            <td style="text-align:center; vertical-align:middle; padding:14px 10px;">
                <div class="h-name">{{ $school?->name ?? 'School Name' }}</div>
                <div class="h-sub">{{ $vote->name }}</div>
            </td>
            <td style="width:76px; padding:14px 14mm 14px 0; vertical-align:middle; text-align:right;">
                @if($logoPath) <img src="{{ $logoPath }}" class="h-logo" alt="" style="margin-left:auto;">
                @else <span class="h-logo-ph" style="margin-left:auto;"></span> @endif
            </td>
        </tr>
    </table>

    <div class="header-rule"></div>

    {{-- ══════════════════ BODY ══════════════════ --}}
    <div class="body-inner">

        {{-- Declaration title + position name --}}
        <div class="decl-section">
            <div class="decl-title">Official Declaration of Results</div>
            <div class="pos-name">{{ $position->name }}</div>
            <div class="pos-meta">
                {{ $sorted->count() }} {{ Str::plural('candidate', $sorted->count()) }}
                &nbsp;&middot;&nbsp;
                {{ number_format($posTotal) }} {{ Str::plural('vote', $posTotal) }} cast
                &nbsp;&middot;&nbsp;
                @if($position->declared_at)
                    Declared {{ $position->declared_at->format('d F Y') }}
                @else
                    Pending Declaration
                @endif
            </div>
        </div>

        <hr class="divider">

        {{-- Vote share overview --}}
        @if($posTotal > 0)
        @php $shareColors = ['#10b981', '#0ea5e9', '#6366f1', '#f59e0b', '#ec4899', '#94a3b8']; @endphp
        <div class="share-box">
            <div class="share-label">Vote Share Overview</div>
            <div class="share-wrap">
                <table class="share-bar"><tr>
                    @foreach($sorted as $i => $c)
                    @php $sw = $posTotal > 0 ? round(($c->results_count / $posTotal) * 100, 2) : 0; @endphp
                    @if($sw > 0)
                    <td style="width:{{ $sw }}%; background:{{ $shareColors[$i % count($shareColors)] }}"></td>
                    @endif
                    @endforeach
                </tr></table>
            </div>
            <div class="share-legend">
                @foreach($sorted as $i => $c)
                @php $sp = $posTotal > 0 ? round(($c->results_count / $posTotal) * 100, 1) : 0; @endphp
                <span class="sl-item">
                    <span class="sl-dot" style="background:{{ $shareColors[$i % count($shareColors)] }}"></span>{{ Str::limit($c->student?->full_name ?? 'Unknown', 18) }} &middot; {{ $sp }}%
                </span>
                @endforeach
            </div>
        </div>
        @endif

        {{-- Results table --}}
        <table class="results">
            <thead>
                <tr>
                    <th style="width:34px">#</th>
                    <th style="width:46px; text-align:center">Photo</th>
                    <th>Candidate</th>
                    <th class="r" style="width:55px">Votes</th>
                    <th class="r" style="width:115px">Percentage</th>
                    <th class="c" style="width:95px">Status</th>
                </tr>
            </thead>
            <tbody>
            @foreach($sorted as $rank => $candidate)
            @php
                $pct   = $posTotal > 0 ? round(($candidate->results_count / $posTotal) * 100, 1) : 0;
                $isWin = $position->declared_at && $position->winner_candidate_id === $candidate->id;
                $n     = $rank;
                $sfx   = match(true) {
                    $n % 100 >= 11 && $n % 100 <= 13 => 'th',
                    $n % 10 === 1 => 'st', $n % 10 === 2 => 'nd',
                    $n % 10 === 3 => 'rd', default     => 'th',
                };
                $rc        = $isWin ? 'wr' : ($rank % 2 === 1 ? 'ar' : 'pr');
                $photoPath = $candidate->photo ? storage_path('app/public/' . $candidate->photo) : null;
            @endphp
            <tr class="{{ $rc }}">
                <td>
                    <span class="rk" style="background:{{ $isWin ? '#f59e0b' : '#f1f5f9' }}; color:{{ $isWin ? '#fff' : '#64748b' }};">{{ $rank + 1 }}</span>
                </td>

                <td style="text-align:center">
                    @if($photoPath && file_exists($photoPath))
                    <img src="{{ $photoPath }}" class="ph {{ $isWin ? 'w' : '' }}" alt="">
                    @else
                    <span class="pi {{ $isWin ? 'w' : '' }}">{{ strtoupper(substr($candidate->student?->full_name ?? '?', 0, 1)) }}</span>
                    @endif
                </td>

                <td><div class="cn {{ $isWin ? 'w' : '' }}">{{ $candidate->student?->full_name ?? 'Unknown' }}</div></td>

                <td class="vt {{ $isWin ? 'w' : '' }}">{{ number_format($candidate->results_count) }}</td>

                <td class="bc">
                    <span class="bb"><span class="bf {{ $isWin ? 'w' : '' }}" style="width:{{ $pct }}%"></span></span>
                    <span class="pt {{ $isWin ? 'w' : '' }}">{{ $pct }}%</span>
                </td>

                <td style="text-align:center">
                    @if($position->declared_at)
                        @if($isWin)                    <span class="badge b-win">Winner</span>
                        @elseif($isTied && $rank === 0) <span class="badge b-tie">Tied</span>
                        @elseif($rank === 1)            <span class="badge b-1st">1st Runner-Up</span>
                        @elseif($rank === 2)            <span class="badge b-2nd">2nd Runner-Up</span>
                        @else                           <span class="badge b-nth">{{ $n }}{{ $sfx }} Runner-Up</span>
                        @endif
                    @endif
                </td>
            </tr>
            @endforeach
            </tbody>
        </table>

        {{-- Turnout --}}
        <div class="turnout-section">
            <div class="t-title">Election Turnout Summary</div>
            <table class="stat-row"><tr>
                <td style="width:33.33%; padding-right:5px;">
                    <div class="stat-card">
                        <div class="stat-num">{{ number_format($registeredVoters) }}</div>
                        <div class="stat-lbl">Registered Voters</div>
                    </div>
                </td>
                <td style="width:33.33%; padding:0 5px;">
                    <div class="stat-card">
                        <div class="stat-num">{{ number_format($votersCast) }}</div>
                        <div class="stat-lbl">Votes Cast</div>
                    </div>
                </td>
                <td style="width:33.33%; padding-left:5px;">
                    <div class="stat-card">
                        <div class="stat-num {{ $turnoutPct >= 50 ? 'hi' : '' }}">{{ $turnoutPct }}%</div>
                        <div class="stat-lbl">Voter Turnout</div>
                    </div>
                </td>
            </tr></table>
            <div class="turnout-bar-wrap">
                <span class="turnout-bar-fill" style="width:{{ min($turnoutPct, 100) }}%"></span>
            </div>
        </div>

        {{-- Signatures — with blank space above the line for handwriting --}}
        <table class="sig">
            <tr>
                <td>
                    <div class="sig-space"></div>
                    <div class="sl"></div>
                    <div class="sn">Electoral Commissioner</div>
                </td>
                <td>
                    <div class="sig-space"></div>
                    <div class="sl"></div>
                    <div class="sn">Asst Head (Domestic)</div>
                </td>
                <td>
                    <div class="sig-space"></div>
                    <div class="sl"></div>
                    <div class="sn">Headmistress</div>
                </td>
            </tr>
        </table>

    </div>
</div>
@empty
<div class="body-inner">
    <p style="text-align:center; color:#94a3b8; padding:40px 0;">No positions found for this election.</p>
</div>
@endforelse

{{-- ══════════════════ FOOTER ══════════════════ --}}
<div class="footer">
    <table class="ft">
        <tr>
            {{-- Left: QR verification + Election ID --}}
            <td style="width:30%">
                <table style="border-collapse:collapse"><tr>
                    <td style="width:36px; padding-right:8px; vertical-align:middle;">
                        <img src="{{ $qrCode }}" class="ft-qr" alt="">
                    </td>
                    <td style="vertical-align:middle;">
                        <span class="ft-id">{{ $electionId }}</span>
                        <span class="ft-verify">Scan to verify results</span>
                    </td>
                </tr></table>
            </td>
            {{-- Centre: Generated date --}}
            <td class="fc" style="width:40%">
                <span class="ft-meta"><strong>Generated:</strong> {{ now()->format('d M Y, H:i') }}</span>
            </td>
            {{-- Right: WondaTek brand (muted — secondary to school identity) --}}
            <td class="fr" style="width:30%">
                <span class="ft-brand">Powered by <span class="ft-wonda">Wonda</span><span class="ft-tek">Tek</span></span>
            </td>
        </tr>
    </table>
</div>

</body>
</html>
