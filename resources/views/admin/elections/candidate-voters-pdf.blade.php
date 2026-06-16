<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<style>
    * { margin: 0; padding: 0; box-sizing: border-box; }
    body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1e293b; background: #fff; }

    .body-inner { padding: 0 14mm 22mm; }

    /* ════════════════════════════════
       WATERMARK
    ════════════════════════════════ */
    .watermark {
        position: fixed;
        top: 50%; left: 50%;
        width: 340px; height: 340px;
        margin-top: -170px; margin-left: -170px;
        opacity: 0.13;
        z-index: -1;
    }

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

    /* 3-colour accent rule */
    .header-rule { width: 100%; border-collapse: collapse; }
    .hr-em { background: #10b981; height: 3px; width: 40%; }
    .hr-sk { background: #0ea5e9; height: 3px; width: 30%; }
    .hr-in { background: #6366f1; height: 3px; width: 30%; }

    /* ════════════════════════════════
       TITLE SECTION
    ════════════════════════════════ */
    .decl-section { text-align: center; padding: 18px 0 14px; }
    .decl-title   { font-size: 13px; font-weight: bold; text-transform: uppercase;
                    letter-spacing: .1em; color: #0f172a; margin-bottom: 8px; }
    .pos-name     { font-size: 20px; font-weight: bold; text-transform: uppercase;
                    letter-spacing: .05em; color: #0f172a; }
    .pos-meta     { font-size: 9px; color: #94a3b8; margin-top: 5px; }

    .divider { border: none; border-top: 1px solid #e2e8f0; margin-bottom: 14px; }

    /* ════════════════════════════════
       CANDIDATE BANNER
    ════════════════════════════════ */
    .cand-box {
        border: 1px solid #d1fae5;
        border-left: 4px solid #10b981;
        border-radius: 4px;
        background: #f0fdf4;
        padding: 8px 12px;
        margin-bottom: 14px;
    }
    .cand-name { font-size: 13px; font-weight: bold; color: #065f46; }
    .cand-sub  { font-size: 9px; color: #374151; margin-top: 3px; }
    .badge { display: inline-block; padding: 2px 7px; border-radius: 3px;
             font-size: 8px; font-weight: bold; letter-spacing: .04em; margin-left: 6px; }
    .b-win { background: #10b981; color: #fff; }

    /* Vote share bar */
    .vsb-wrap { margin-top: 6px; }
    .vsb-bar  { display: inline-block; width: 120px; height: 4px;
                background: #e2e8f0; border-radius: 2px; vertical-align: middle; margin-right: 6px; }
    .vsb-fill { height: 4px; border-radius: 2px; background: #10b981; }
    .vsb-pct  { font-size: 10px; font-weight: bold; color: #059669; }
    .vsb-of   { font-size: 9px; color: #94a3b8; }

    /* ════════════════════════════════
       VOTERS TABLE
    ════════════════════════════════ */
    table.voters { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
    table.voters thead th {
        font-size: 7.5px; font-weight: bold; text-transform: uppercase;
        letter-spacing: .1em; color: #64748b;
        padding: 8px 10px; text-align: left;
        background: #f8fafc; border-bottom: 2px solid #e2e8f0;
    }
    table.voters thead th.r { text-align: right; }
    table.voters td {
        padding: 7px 10px; vertical-align: middle;
        font-size: 10px; border-bottom: 1px solid #f1f5f9;
    }
    table.voters tr:nth-child(even) td { background: #f8fafc; }
    table.voters .num { text-align: right; font-size: 9px; color: #94a3b8; }
    .cls-badge {
        display: inline-block; padding: 2px 6px; border-radius: 2px;
        font-size: 8px; font-weight: bold;
        background: #ede9fe; color: #5b21b6;
    }
    .mono { font-family: DejaVu Sans Mono, monospace; font-size: 9px; }
    .gray { color: #94a3b8; }

    /* ════════════════════════════════
       FOOTER
    ════════════════════════════════ */
    .footer { position: fixed; bottom: 0; left: 0; right: 0;
              border-top: 2px solid #e2e8f0; background: #fff; }
    table.ft { width: 100%; border-collapse: collapse; }
    table.ft td { padding: 7px 14mm; font-size: 8px; color: #94a3b8; vertical-align: middle; }
    table.ft td.fc { text-align: center; }
    table.ft td.fr { text-align: right; }
    table.ft strong { color: #475569; }
    .ft-id    { font-size: 8px; font-weight: bold; color: #0f172a; letter-spacing: .05em; display: block; margin-bottom: 2px; }
    .ft-meta  { font-size: 8px; color: #94a3b8; }
    .ft-meta strong { color: #475569; }
    .ft-wonda { font-size: 11px; font-weight: bold; color: #0f3b7a; }
    .ft-tek   { font-size: 11px; font-weight: bold; color: #f97316; }
</style>
</head>
<body>

{{-- ══ WATERMARK ══ --}}
@if($school?->logo_path && file_exists($school->logo_path))
<img src="{{ $school->logo_path }}" class="watermark" alt="">
@endif

{{-- ══════════════════ HEADER ══════════════════ --}}
@php $logoPath = $school?->logo_path && file_exists($school->logo_path) ? $school->logo_path : null; @endphp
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

<table class="header-rule"><tr>
    <td class="hr-em"></td><td class="hr-sk"></td><td class="hr-in"></td>
</tr></table>

{{-- ══════════════════ BODY ══════════════════ --}}
<div class="body-inner">

    {{-- Title --}}
    <div class="decl-section">
        <div class="decl-title">Candidate Voter List</div>
        <div class="pos-name">{{ $position->name }}</div>
        <div class="pos-meta">
            {{ number_format($voteCount) }} {{ Str::plural('voter', $voteCount) }}
            &nbsp;&middot;&nbsp;
            Declared {{ $position->declared_at->format('d F Y') }}
        </div>
    </div>

    <hr class="divider">

    {{-- Candidate info strip --}}
    @php $winnerId = $position->winner_candidate_id ?? null; @endphp
    <div class="cand-box">
        <div class="cand-name">
            {{ $candidate->student?->full_name ?? 'Unknown Candidate' }}
            @if($winnerId && $winnerId === $candidate->id)
            <span class="badge b-win">Winner</span>
            @endif
        </div>
        <div class="cand-sub">
            {{ $position->name }}
            @if($candidate->student?->class?->name) &middot; {{ $candidate->student->class->name }} @endif
            @if($candidate->student?->index_number)  &middot; <span class="mono">{{ $candidate->student->index_number }}</span> @endif
        </div>
        <div class="vsb-wrap">
            <span class="vsb-bar"><span class="vsb-fill" style="width:{{ min($pct,100) }}%"></span></span>
            <span class="vsb-pct">{{ $pct }}%</span>
            <span class="vsb-of">of {{ number_format($positionTotal) }} total votes in this position</span>
        </div>
    </div>

    {{-- Voter table --}}
    <table class="voters">
        <thead>
            <tr>
                <th class="r" style="width:30px">#</th>
                <th>Full Name</th>
                <th style="width:90px">Index No.</th>
                <th style="width:90px">Class</th>
                <th style="width:100px">Voted At</th>
            </tr>
        </thead>
        <tbody>
            @foreach($voters as $i => $voter)
            <tr>
                <td class="num">{{ $i + 1 }}</td>
                <td style="font-weight:bold; color:#1e293b;">{{ $voter->name }}</td>
                <td class="mono gray">{{ $voter->index_number ?: '—' }}</td>
                <td>
                    @if($voter->class_name)
                    <span class="cls-badge">{{ $voter->class_name }}</span>
                    @else
                    <span class="gray">—</span>
                    @endif
                </td>
                <td class="gray">{{ \Carbon\Carbon::parse($voter->voted_at)->format('d M Y, H:i') }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <p style="font-size:8px; color:#94a3b8; text-align:right; margin-top:4px;">
        Total: {{ number_format($voteCount) }} {{ Str::plural('voter', $voteCount) }}
    </p>

</div>

{{-- ══════════════════ FOOTER ══════════════════ --}}
<div class="footer">
    <table class="ft">
        <tr>
            <td style="width:30%">
                <span class="ft-id">{{ $electionId }}</span>
            </td>
            <td class="fc" style="width:40%">
                <span class="ft-meta"><strong>Generated:</strong> {{ now()->format('d M Y, H:i') }}</span><br>
                <span class="ft-meta"><strong>Candidate:</strong> {{ $candidate->student?->full_name ?? '—' }}</span>
            </td>
            <td class="fr" style="width:30%">
                <span class="ft-wonda">Wonda</span><span class="ft-tek">Tek</span>
            </td>
        </tr>
    </table>
</div>

</body>
</html>
