@extends('layouts.app')
@section('page_title', 'Letter — ' . $letter->reference_number)

@section('breadcrumb')
    <a href="{{ route('admin.letters.index') }}" class="hover:text-primary-600">Letters</a>
    <span class="mx-2">/</span><span>{{ $letter->reference_number }}</span>
@endsection

@include('admin.letters._styles')

@php
    $canManage  = auth()->user()->can('manage_letters');
    $statusMeta = [
        'received' => 'Received', 'under_review' => 'Under review', 'responded' => 'Responded',
        'approved' => 'Approved', 'rejected' => 'Rejected', 'archived' => 'Archived',
    ];
    $allowedStatuses = $fullStatusRights ? array_keys($statusMeta) : ['received', 'under_review', 'archived'];
    $isOpen     = in_array($letter->status, ['received', 'under_review'], true);
    $categories = \App\Models\Letter::categories();
    $notifyLbl  = ['sms' => 'SMS', 'email' => 'Email', 'both' => 'SMS & email', 'none' => 'Off'][$letter->notification_method] ?? 'Off';

    // ── Workflow stepper ──
    $firstReached = [];
    foreach ($letter->logs->sortBy('created_at') as $log) {
        $to = $log->payload['to'] ?? null;
        if ($log->event === 'status_changed' && $to && !isset($firstReached[$to])) $firstReached[$to] = $log->created_at;
    }
    $decision    = collect(['approved', 'rejected', 'responded'])->first(fn ($s) => $letter->status === $s || isset($firstReached[$s]));
    $stageIndex  = match ($letter->status) { 'received' => 0, 'under_review' => 1, 'archived' => 3, default => 2 };
    $stages = [
        ['label' => 'Received',     'date' => $letter->created_at],
        ['label' => 'Under review', 'date' => $firstReached['under_review'] ?? null],
        ['label' => $decision ? $statusMeta[$decision] : 'Decision', 'date' => $decision ? ($firstReached[$decision] ?? $letter->responded_at) : null, 'bad' => $decision === 'rejected'],
        ['label' => 'Archived',     'date' => $firstReached['archived'] ?? null],
    ];

    // ── SLA ──
    $fmtDur = function (int $secs): string {
        $d = intdiv($secs, 86400); $h = intdiv($secs % 86400, 3600); $m = intdiv($secs % 3600, 60);
        return $d ? "{$d}d {$h}h" : ($h ? "{$h}h {$m}m" : max(1, $m) . 'm');
    };
    $sla = null;
    if ($letter->sla_deadline && $isOpen) {
        $start = $letter->created_at ?? $letter->received_date;
        $total = max(1, $start->diffInSeconds($letter->sla_deadline, false));
        $used  = $start->diffInSeconds(now(), false);
        $left  = (int) now()->diffInSeconds($letter->sla_deadline, false);
        $pct   = (int) max(0, min(100, round($used / $total * 100)));
        $sla = $left < 0
            ? ['title' => 'Reply overdue by', 'value' => $fmtDur(-$left), 'color' => '#ef4444', 'pct' => 100]
            : ['title' => 'Reply due in',     'value' => $fmtDur($left),  'color' => $left < 172800 ? '#f59e0b' : '#10b981', 'pct' => $pct];
    }

    // ── Quick status notes ──
    $statusNotes = [
        'received'     => ["Your letter has been received and logged for processing.", "We confirm receipt of your correspondence. It will be reviewed shortly."],
        'under_review' => ["Your letter is currently under review by the relevant authority.", "Your submission is being assessed and we will revert to you within 5 working days."],
        'responded'    => ["A formal response has been issued regarding your letter. Please check your records.", "This correspondence has been officially responded to. Kindly refer to the attached reply."],
        'approved'     => ["We are pleased to inform you that your request has been approved. Please proceed accordingly.", "Your request has been reviewed and approved. Contact us if you need further assistance."],
        'rejected'     => ["After careful review, we regret to inform you that your request has not been approved at this time.", "We are unable to approve this request. Please contact us to discuss further options."],
        'archived'     => ["This letter has been archived for record-keeping purposes.", "This correspondence has been resolved and filed."],
    ];

    // ── Quick replies (body only — salutation/closing come from the PDF template) ──
    $dateRcvd = $letter->received_date?->format('d M Y') ?? 'the date received';
    $refNo    = $letter->reference_number;
    $quickReplies = [
        ['label' => 'Acknowledge',      'color' => '#3b82f6', 'text' => "We acknowledge receipt of your letter dated {$dateRcvd} (Ref: {$refNo}). Your correspondence has been received and is currently under review by the relevant authority.\n\nWe will revert to you within five (5) working days."],
        ['label' => 'Approved',         'color' => '#10b981', 'text' => "With reference to your letter dated {$dateRcvd} (Ref: {$refNo}), we are pleased to inform you that your request has been reviewed and approved.\n\nPlease proceed accordingly and do not hesitate to contact us should you require further assistance."],
        ['label' => 'More info needed', 'color' => '#f59e0b', 'text' => "Thank you for your letter dated {$dateRcvd} (Ref: {$refNo}). In order to process your request, we require the following additional information or documentation:\n\n1. \n2. \n\nKindly provide the above at your earliest convenience."],
        ['label' => 'Declined',         'color' => '#ef4444', 'text' => "With reference to your letter dated {$dateRcvd} (Ref: {$refNo}), we regret to inform you that after careful consideration, we are unable to approve your request at this time.\n\nWe appreciate your understanding and encourage you to reapply with supporting documentation where applicable."],
        ['label' => 'Forwarded',        'color' => '#6366f1', 'text' => "This is to inform you that your letter dated {$dateRcvd} (Ref: {$refNo}) has been forwarded to the appropriate department for necessary action. You will be contacted with a response accordingly."],
    ];

    // ── Activity timeline (collapse consecutive views by the same person) ──
    $allLogs = $letter->logs->values();
    $grouped = [];
    for ($i = 0; $i < $allLogs->count();) {
        $log = $allLogs[$i]; $n = 1;
        if ($log->event === 'viewed') {
            while ($i + $n < $allLogs->count() && $allLogs[$i + $n]->event === 'viewed' && $allLogs[$i + $n]->user_id === $log->user_id) $n++;
        }
        $grouped[] = ['log' => $log, 'count' => $n];
        $i += $n;
    }
    $tl = [
        'created'          => ['Letter logged',        '#10b981', 'M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z'],
        'status_changed'   => ['Status changed',       '#3b82f6', 'M4 4v5h.58m15.36 2A8 8 0 004.58 9m0 0H9m11 11v-5h-.58m0 0a8 8 0 01-15.36-2m15.36 2H15'],
        'comment_added'    => ['Internal note added',  '#6366f1', 'M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.42-4.03 8-9 8a9.86 9.86 0 01-4.26-.95L3 20l1.4-3.72C3.51 15.04 3 13.57 3 12c0-4.42 4.03-8 9-8s9 3.58 9 8z'],
        'attachment_added' => ['File attached',        '#14b8a6', 'M15.17 7l-6.58 6.59a2 2 0 102.82 2.82l6.42-6.59a4 4 0 00-5.66-5.65l-6.41 6.58a6 6 0 108.48 8.49L20.5 13'],
        'reply_generated'  => ['Reply PDF generated',  '#a855f7', 'M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z'],
        'notified'         => ['Sender notified',      '#f59e0b', 'M15 17h5l-1.4-1.4A2 2 0 0118 14.16V11a6 6 0 00-4-5.66V5a2 2 0 10-4 0v.34C7.67 6.17 6 8.39 6 11v3.16c0 .54-.21 1.06-.6 1.44L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9'],
        'escalated'        => ['Escalated',            '#ef4444', 'M12 9v2m0 4h.01m-6.94 4h13.86c1.54 0 2.5-1.67 1.73-3L13.73 4c-.77-1.33-2.69-1.33-3.46 0L3.34 16c-.77 1.33.19 3 1.73 3z'],
        'watcher_added'    => ['Watcher added',        '#64748b', 'M15 12a3 3 0 11-6 0 3 3 0 016 0zM2.46 12C3.73 7.94 7.52 5 12 5s8.27 2.94 9.54 7c-1.27 4.06-5.06 7-9.54 7s-8.27-2.94-9.54-7z'],
        'viewed'           => ['Viewed',               '#94a3b8', 'M15 12a3 3 0 11-6 0 3 3 0 016 0zM2.46 12C3.73 7.94 7.52 5 12 5s8.27 2.94 9.54 7c-1.27 4.06-5.06 7-9.54 7s-8.27-2.94-9.54-7z'],
    ];
    $avaColors = ['#0f766e','#1d4ed8','#7c3aed','#be185d','#b45309','#047857','#4338ca','#0e7490','#9333ea','#c2410c'];
    $ava = function (?string $n) use ($avaColors) { $h = 0; foreach (mb_str_split((string) $n) as $ch) { $h = ($h * 31 + mb_ord($ch)) % 4294967296; } return $avaColors[$h % count($avaColors)]; };
    $ini = fn (?string $n) => collect(preg_split('/\s+/', trim((string) $n)))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('') ?: '?';
@endphp

@section('content')
<div class="lx" x-data="letterPage()" @keydown.window="hotkey($event)">

    <a href="{{ route('admin.letters.index') }}" class="lx-back">
        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 18l-6-6 6-6"/></svg>
        All letters
    </a>

    {{-- ═══ HERO ════════════════════════════════════════════════════════ --}}
    <section class="lx-card lx-hero">
        <div class="lx-hero-top">
            <span class="lx-ref" style="font-size:12.5px">{{ $letter->reference_number }}</span>
            <button type="button" class="lx-copy" title="Copy reference" @click="copy(@js($letter->reference_number))">
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><rect x="9" y="9" width="11" height="11" rx="2"/><path d="M5 15V5a2 2 0 012-2h10"/></svg>
            </button>
            <span class="lx-pill lx-st-{{ $letter->status }}"><span class="lx-dot"></span>{{ $statusMeta[$letter->status] ?? $letter->status }}</span>
            @if(in_array($letter->priority, ['urgent', 'high']))
            <span class="lx-pill lx-pr-{{ $letter->priority }}">{{ ucfirst($letter->priority) }} priority</span>
            @endif
            <span class="lx-pill lx-tag">{{ $categories[$letter->letter_category] ?? 'Other' }}</span>
            <span class="lx-pill lx-tag">{{ ucfirst($letter->letter_type) }}</span>
            @if($letter->confidential)
            <span class="lx-pill lx-conf">
                <svg width="11" height="11" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 118 0v4"/></svg>
                Confidential
            </span>
            @endif

            <div class="lx-hero-acts">
                @if($letter->reply_pdf_path)
                <a href="{{ route('admin.letters.reply-pdf.download', $letter) }}" class="lx-btn lx-btn-sm">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v12m0 0l-4-4m4 4l4-4M4 20h16"/></svg>
                    Reply PDF
                </a>
                @endif
                @if($canManage)
                <button type="button" class="lx-btn lx-btn-sm" @click="tab = 'reply'; $nextTick(() => $refs.replyBody?.focus())">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6"/></svg>
                    Reply
                </button>
                <a href="{{ route('admin.letters.edit', $letter) }}" class="lx-btn lx-btn-sm">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.41-9.41a2 2 0 112.82 2.82L11.83 15H9v-2.83l8.59-8.58z"/></svg>
                    Edit
                </a>
                @endif
            </div>
        </div>

        <h1 class="lx-h1">{{ $letter->subject }}</h1>

        <div class="lx-byline">
            <div class="lx-ava" style="background:{{ $ava($letter->sender_name) }}">{{ $ini($letter->sender_name) }}</div>
            <div class="lx-byline-meta">
                <strong>{{ $letter->sender_name }}</strong>
                <span style="text-transform:capitalize"> · {{ str_replace('_', ' ', $letter->sender_type) }}</span>
                <div>
                    Received {{ $letter->received_date?->format('l, j F Y') ?? '—' }}
                    · logged by {{ $letter->receivedBy?->name ?? 'system' }}
                    · open {{ $letter->days_open_label === 'Today' ? 'since today' : $letter->days_open_label }}
                </div>
            </div>
        </div>

        <div class="lx-flowrow">
            <ol class="lx-flow" aria-label="Workflow progress" style="list-style:none;margin:0;padding:0">
                @foreach($stages as $i => $st)
                @php $cls = ($st['bad'] ?? false) && $i <= $stageIndex ? 'bad' : ($i < $stageIndex ? 'done' : ($i === $stageIndex ? 'now' : '')); @endphp
                <li class="lx-flow-step {{ $cls }}" @if($i === $stageIndex) aria-current="step" @endif>
                    <div class="lx-flow-dot">
                        @if($cls === 'done' || ($cls === 'bad'))
                            @if($cls === 'bad')
                            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" d="M6 6l12 12M18 6 6 18"/></svg>
                            @else
                            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                            @endif
                        @else
                            {{ $i + 1 }}
                        @endif
                    </div>
                    <div class="lx-flow-label">{{ $st['label'] }}</div>
                    <div class="lx-flow-date">{{ $st['date'] ? $st['date']->format('j M, H:i') : ($i === $stageIndex ? 'Now' : '—') }}</div>
                </li>
                @endforeach
            </ol>

            @if($sla)
            <div class="lx-ring" role="img" aria-label="{{ $sla['title'] }} {{ $sla['value'] }}">
                <svg width="44" height="44" viewBox="0 0 44 44">
                    <circle cx="22" cy="22" r="18" fill="none" stroke="var(--lx-surface-3)" stroke-width="5"/>
                    <circle cx="22" cy="22" r="18" fill="none" stroke="{{ $sla['color'] }}" stroke-width="5" stroke-linecap="round"
                            stroke-dasharray="{{ round(2 * M_PI * 18, 2) }}" stroke-dashoffset="{{ round(2 * M_PI * 18 * (1 - $sla['pct'] / 100), 2) }}"
                            transform="rotate(-90 22 22)"/>
                </svg>
                <div>
                    <div class="lx-ring-t">{{ $sla['title'] }}</div>
                    <div class="lx-ring-v" style="color:{{ $sla['color'] }}">{{ $sla['value'] }}</div>
                    <div class="lx-ring-t">Deadline {{ $letter->sla_deadline->format('j M, H:i') }}</div>
                </div>
            </div>
            @elseif($letter->responded_at && !$isOpen)
            <div class="lx-ring">
                <div>
                    <div class="lx-ring-t">Resolved in</div>
                    <div class="lx-ring-v tone-green">{{ $fmtDur(max(60, (int) ($letter->created_at ?? $letter->received_date)->diffInSeconds($letter->responded_at))) }}</div>
                    <div class="lx-ring-t">{{ $letter->responded_at->format('j M Y, H:i') }}</div>
                </div>
            </div>
            @endif
        </div>
    </section>

    {{-- ═══ BODY ════════════════════════════════════════════════════════ --}}
    <div class="lx-detail">
        <div style="display:flex;flex-direction:column;gap:16px;min-width:0">

            {{-- Letter contents --}}
            <section class="lx-card lx-pad">
                @if($letter->is_overdue)
                <div class="lx-alert red">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>
                    <div>The reply deadline for this letter has passed. Respond or update the status as soon as possible.</div>
                </div>
                @endif
                @if($letter->duplicate_of_id && $letter->duplicateOf)
                <div class="lx-alert amber">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><rect x="9" y="9" width="11" height="11" rx="2"/><path d="M5 15V5a2 2 0 012-2h10"/></svg>
                    <div>This looks like a duplicate of <a href="{{ route('admin.letters.show', $letter->duplicateOf) }}">{{ $letter->duplicateOf->reference_number }} — {{ \Illuminate\Support\Str::limit($letter->duplicateOf->subject, 60) }}</a>.</div>
                </div>
                @endif

                <div class="lx-card-h">
                    <h3>
                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.59a1 1 0 01.7.29l5.42 5.42a1 1 0 01.29.7V19a2 2 0 01-2 2z"/></svg>
                        Letter
                    </h3>
                </div>
                @if($letter->description)
                <p class="lx-body-text">{{ $letter->description }}</p>
                @else
                <p class="lx-body-text" style="color:var(--lx-faint);font-style:italic">No description was recorded when this letter was logged.</p>
                @endif

                @if($letter->attachments->count())
                <div class="lx-files">
                    @foreach($letter->attachments as $att)
                    @php
                        $ext   = strtolower(pathinfo($att->file_name, PATHINFO_EXTENSION));
                        $isImg = in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp']);
                        $url   = route('admin.letters.attachment.serve', $att);
                    @endphp
                    <a href="{{ $url }}" target="_blank" rel="noopener" class="lx-file" title="Open {{ $att->file_name }}">
                        <div class="lx-file-thumb">
                            @if($isImg)
                            <img src="{{ $url }}" alt="{{ $att->file_name }}" loading="lazy">
                            @elseif($ext === 'pdf')
                            <svg fill="none" viewBox="0 0 24 24" stroke="#ef4444" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M7 21h10a2 2 0 002-2V9.41a1 1 0 00-.29-.7l-5.42-5.42a1 1 0 00-.7-.29H7a2 2 0 00-2 2v14a2 2 0 002 2z"/><path d="M8 15h8M8 18h5"/></svg>
                            @else
                            <svg fill="none" viewBox="0 0 24 24" stroke="#3b82f6" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M7 21h10a2 2 0 002-2V9.41a1 1 0 00-.29-.7l-5.42-5.42a1 1 0 00-.7-.29H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                            @endif
                        </div>
                        <div class="lx-file-name">{{ $att->file_name }}</div>
                        <div class="lx-file-type">{{ $ext ?: 'file' }} · {{ $att->created_at?->format('j M Y') }}</div>
                    </a>
                    @endforeach
                </div>
                @endif
            </section>

            {{-- Tabbed workspace --}}
            <section class="lx-card" style="overflow:clip">
                <div class="lx-tabs" role="tablist">
                    @if($canManage)
                    <button type="button" class="lx-tab" :class="{ 'is-on': tab === 'reply' }" @click="tab = 'reply'" role="tab">
                        Response
                        @if($letter->response_note || $letter->body_html)<span class="lx-tab-n">✓</span>@endif
                    </button>
                    @endif
                    <button type="button" class="lx-tab" :class="{ 'is-on': tab === 'notes' }" @click="tab = 'notes'" role="tab">
                        Internal notes <span class="lx-tab-n" x-text="noteCount"></span>
                    </button>
                    <button type="button" class="lx-tab" :class="{ 'is-on': tab === 'activity' }" @click="tab = 'activity'" role="tab">
                        Activity <span class="lx-tab-n">{{ count($grouped) }}</span>
                    </button>
                    @if($letter->responseHistory->count())
                    <button type="button" class="lx-tab" :class="{ 'is-on': tab === 'history' }" @click="tab = 'history'" role="tab">
                        Response history <span class="lx-tab-n">{{ $letter->responseHistory->count() }}</span>
                    </button>
                    @endif
                </div>

                {{-- ── Response / reply composer ── --}}
                @if($canManage)
                <div class="lx-tabpane" x-show="tab === 'reply'">
                    @if($letter->response_note)
                    <div class="lx-response">
                        <div style="display:flex;align-items:center;gap:10px;margin-bottom:8px">
                            <span class="lx-mini-ava" style="background:{{ $ava($letter->respondedBy?->name) }}">{{ $ini($letter->respondedBy?->name ?? 'Staff') }}</span>
                            <div style="font-size:12px">
                                <strong style="color:var(--lx-text)">{{ $letter->respondedBy?->name ?? 'Staff' }}</strong>
                                <span style="color:var(--lx-faint)"> · {{ $letter->responded_at?->format('j M Y, H:i') }}</span>
                            </div>
                            <span class="lx-pill lx-st-{{ $letter->status }}" style="margin-left:auto"><span class="lx-dot"></span>{{ $statusMeta[$letter->status] ?? '' }}</span>
                        </div>
                        <p class="lx-note-t" style="margin:0">{{ $letter->response_note }}</p>
                    </div>
                    @endif

                    <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap;margin-bottom:10px">
                        <div class="lx-sec-title" style="margin:0">Outbound reply letter</div>
                        @if($templates->count())
                        <select class="lx-select" style="height:34px" @change="loadTemplate($event.target.value); $event.target.value = ''" aria-label="Insert a template">
                            <option value="">Insert template…</option>
                            @foreach($templates as $tpl)
                            <option value="{{ $tpl->id }}">{{ $tpl->name }}</option>
                            @endforeach
                        </select>
                        @endif
                    </div>
                    <div class="lx-qr">
                        @foreach($quickReplies as $qr)
                        <button type="button" @click="setBody(@js($qr['text']))"><span class="lx-dot" style="background:{{ $qr['color'] }}"></span>{{ $qr['label'] }}</button>
                        @endforeach
                    </div>

                    <form id="reply-form" method="POST" action="{{ route('admin.letters.update', $letter) }}" @submit="dirty = false">
                        @csrf @method('PUT')
                        <input type="hidden" name="subject" value="{{ $letter->subject }}">
                        <input type="hidden" name="status" value="{{ $letter->status }}">
                        <input type="hidden" name="priority" value="{{ $letter->priority }}">
                        <input type="hidden" name="notification_method" value="{{ $letter->notification_method }}">
                        <div class="lx-editor">
                            <div class="lx-editor-bar">
                                <span style="font-size:12px;color:var(--lx-muted)">To <strong style="color:var(--lx-text)">{{ $letter->sender_name }}</strong></span>
                                <span style="font-size:12px;color:var(--lx-faint);margin-left:auto">Salutation, letterhead and signature are added to the PDF automatically</span>
                            </div>
                            <textarea name="body_html" x-ref="replyBody" x-model="body" @input="dirty = true"
                                      placeholder="Write the reply, or pick a quick reply / template above…"></textarea>
                            <div class="lx-editor-foot">
                                <span x-text="words + ' words · ' + body.length + ' characters'"></span>
                                <span x-show="dirty" x-cloak class="tone-amber" style="font-weight:700">Unsaved changes</span>
                            </div>
                        </div>
                        <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:12px">
                            <button type="submit" class="lx-btn">
                                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                Save draft
                            </button>
                            <button type="button" class="lx-btn lx-btn-primary" :disabled="saving || !body.trim()" @click="saveAndPdf()">
                                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                                <span x-text="saving ? 'Saving…' : 'Save & generate PDF'"></span>
                            </button>
                        </div>
                    </form>
                    <form id="pdf-form" method="POST" action="{{ route('admin.letters.reply-pdf', $letter) }}" class="hidden" style="display:none">@csrf</form>
                </div>
                @endif

                {{-- ── Internal notes ── --}}
                <div class="lx-tabpane" x-show="tab === 'notes'" x-cloak>
                    @can('view_letters')
                    <form @submit.prevent="postNote()" style="display:flex;gap:10px;margin-bottom:18px">
                        <span class="lx-mini-ava" style="width:32px;height:32px;background:{{ $ava(auth()->user()->name) }}">{{ $ini(auth()->user()->name) }}</span>
                        <div style="flex:1">
                            <textarea class="lx-input" rows="2" x-model="noteBody" x-ref="noteBox"
                                      @keydown.ctrl.enter.prevent="postNote()" @keydown.meta.enter.prevent="postNote()"
                                      placeholder="Add an internal note — never shown to the sender"></textarea>
                            <div style="display:flex;justify-content:space-between;align-items:center;margin-top:8px">
                                <span style="font-size:11.5px;color:var(--lx-faint)"><span class="lx-kbd">Ctrl</span> + <span class="lx-kbd">↵</span> to post</span>
                                <button type="submit" class="lx-btn lx-btn-primary lx-btn-sm" :disabled="!noteBody.trim() || posting" x-text="posting ? 'Posting…' : 'Post note'"></button>
                            </div>
                        </div>
                    </form>
                    @endcan

                    <template x-for="n in newNotes" :key="'n'+n.id">
                        <div class="lx-note">
                            <span class="lx-mini-ava" style="width:32px;height:32px" :style="'background:' + n.color" x-text="n.avatar"></span>
                            <div class="lx-note-b">
                                <div class="lx-note-h"><strong x-text="n.user"></strong><span x-text="n.created_at"></span></div>
                                <div class="lx-note-t" x-text="n.body"></div>
                            </div>
                        </div>
                    </template>

                    @forelse($letter->comments as $comment)
                    <div class="lx-note">
                        <span class="lx-mini-ava" style="width:32px;height:32px;background:{{ $ava($comment->user?->name) }}">{{ $ini($comment->user?->name ?? 'U') }}</span>
                        <div style="flex:1;min-width:0">
                            <div class="lx-note-b">
                                <div class="lx-note-h"><strong>{{ $comment->user?->name ?? 'Former user' }}</strong><span title="{{ $comment->created_at->format('j M Y, H:i') }}">{{ $comment->created_at->diffForHumans() }}</span></div>
                                <div class="lx-note-t">{{ $comment->body }}</div>
                            </div>
                            @if($canManage)
                            <form method="POST" action="{{ route('admin.letters.comments.destroy', [$letter, $comment]) }}"
                                  onsubmit="return confirm('Delete this note?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="lx-del">Delete</button>
                            </form>
                            @endif
                        </div>
                    </div>
                    @empty
                    <p x-show="!newNotes.length" style="font-size:13px;color:var(--lx-faint);text-align:center;padding:18px 0;margin:0">
                        No internal notes yet. Use notes to discuss the letter with colleagues.
                    </p>
                    @endforelse
                </div>

                {{-- ── Activity ── --}}
                <div class="lx-tabpane" x-show="tab === 'activity'" x-cloak>
                    <label style="display:inline-flex;align-items:center;gap:8px;font-size:12px;color:var(--lx-muted);margin-bottom:14px;cursor:pointer">
                        <input type="checkbox" class="lx-check" x-model="hideViews"> Hide “viewed” events
                    </label>
                    <div class="lx-tl">
                        @forelse($grouped as $entry)
                        @php
                            $log  = $entry['log'];
                            $cfg  = $tl[$log->event] ?? [ucwords(str_replace('_', ' ', $log->event)), '#64748b', $tl['viewed'][2]];
                            $isV  = $log->event === 'viewed';
                            $from = $log->payload['from'] ?? null;
                            $to   = $log->payload['to'] ?? null;
                        @endphp
                        <div class="lx-tl-i {{ $isV ? 'is-view' : '' }}" @if($isV) x-show="!hideViews" @endif>
                            <div class="lx-tl-ico" style="background:{{ $cfg[1] }}1f;color:{{ $cfg[1] }}">
                                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $cfg[2] }}"/></svg>
                            </div>
                            <div style="min-width:0">
                                <div class="lx-tl-t">
                                    {{ $cfg[0] }}
                                    @if($isV && $entry['count'] > 1)<span class="lx-pill lx-tag" style="height:18px">×{{ $entry['count'] }}</span>@endif
                                    @if($from && $to)
                                    <span class="lx-pill lx-st-{{ $from }}" style="height:19px">{{ $statusMeta[$from] ?? $from }}</span>
                                    <span style="color:var(--lx-faint)">→</span>
                                    <span class="lx-pill lx-st-{{ $to }}" style="height:19px">{{ $statusMeta[$to] ?? $to }}</span>
                                    @endif
                                    @if($log->event === 'notified' && !empty($log->payload['method']))
                                    <span class="lx-pill lx-tag" style="height:19px">{{ strtoupper($log->payload['method']) }}{{ ($log->payload['kind'] ?? '') === 'received' ? ' · receipt' : '' }}</span>
                                    @endif
                                </div>
                                <div class="lx-tl-s">
                                    {{ $log->user?->name ? 'by ' . $log->user->name . ' · ' : '' }}<span title="{{ $log->created_at->format('j M Y, H:i') }}">{{ $log->created_at->diffForHumans() }}</span>
                                </div>
                            </div>
                        </div>
                        @empty
                        <p style="font-size:13px;color:var(--lx-faint);text-align:center;padding:18px 0;margin:0">No activity recorded yet.</p>
                        @endforelse
                    </div>
                </div>

                {{-- ── Response history ── --}}
                @if($letter->responseHistory->count())
                <div class="lx-tabpane" x-show="tab === 'history'" x-cloak>
                    @foreach($letter->responseHistory as $hist)
                    <div class="lx-note">
                        <span class="lx-mini-ava" style="width:32px;height:32px;background:{{ $ava($hist->user?->name) }}">{{ $ini($hist->user?->name ?? 'U') }}</span>
                        <div class="lx-note-b">
                            <div class="lx-note-h">
                                <strong>{{ $hist->user?->name ?? 'Former user' }}</strong>
                                <span>
                                    <span class="lx-pill lx-st-{{ $hist->status }}" style="height:18px">{{ $statusMeta[$hist->status] ?? $hist->status }}</span>
                                    {{ $hist->created_at->format('j M Y, H:i') }}
                                </span>
                            </div>
                            <div class="lx-note-t">{{ $hist->response_note }}</div>
                        </div>
                    </div>
                    @endforeach
                </div>
                @endif
            </section>
        </div>

        {{-- ═══ SIDEBAR ═════════════════════════════════════════════════ --}}
        <aside class="lx-aside">

            {{-- Status --}}
            @if($canManage)
            <section class="lx-card lx-pad">
                <div class="lx-card-h"><h3>Update status</h3></div>
                <form method="POST" action="{{ route('admin.letters.status', $letter) }}" @submit="confirmStatus($event)">
                    @csrf @method('PATCH')
                    <input type="hidden" name="status" :value="status">
                    <div class="lx-opts">
                        @foreach($statusMeta as $key => $label)
                        @php $ok = in_array($key, $allowedStatuses, true); @endphp
                        <button type="button" class="lx-opt" :class="{ 'is-on': status === '{{ $key }}' }"
                                @click="status = '{{ $key }}'; note = ''" {{ $ok ? '' : 'disabled' }}
                                title="{{ $ok ? '' : 'Only the head or school admin can set this status' }}">
                            <span class="lx-dot lx-st-{{ $key }}"></span>{{ $label }}
                            @if($letter->status === $key)<small>NOW</small>@elseif(!$ok)<small>🔒</small>@endif
                        </button>
                        @endforeach
                    </div>

                    <div class="lx-sugg" x-show="suggestions.length">
                        <template x-for="(s, i) in suggestions" :key="status + i">
                            <button type="button" :class="{ 'is-on': note === s }" @click="note = s" x-text="s"></button>
                        </template>
                    </div>
                    <textarea name="response_note" class="lx-input" rows="3" x-model="note" placeholder="Note to record with this update (optional)"></textarea>

                    @if($letter->notification_method !== 'none')
                    <p class="lx-hint" x-show="['responded','approved','rejected'].includes(status)">
                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.4-1.4A2 2 0 0118 14.16V11a6 6 0 00-4-5.66V5a2 2 0 10-4 0v.34C7.67 6.17 6 8.39 6 11v3.16c0 .54-.21 1.06-.6 1.44L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
                        {{ $letter->sender_name }} will be notified by {{ $notifyLbl }}.
                    </p>
                    @endif

                    <button type="submit" class="lx-btn lx-btn-primary lx-btn-block" style="margin-top:12px"
                            :disabled="status === current && !note.trim()"
                            x-text="status === current ? 'Save note' : 'Move to ' + labels[status]"></button>
                </form>
            </section>
            @endif

            {{-- Sender --}}
            <section class="lx-card lx-pad">
                <div class="lx-card-h"><h3>Sender</h3></div>
                <div class="lx-person" style="margin-bottom:10px">
                    <div class="lx-ava" style="background:{{ $ava($letter->sender_name) }}">{{ $ini($letter->sender_name) }}</div>
                    <div style="min-width:0">
                        <div style="font-weight:700;font-size:14px">{{ $letter->sender_name }}</div>
                        <div style="font-size:12px;color:var(--lx-muted)">{{ \App\Models\Letter::senderTypes()[$letter->sender_type] ?? ucfirst($letter->sender_type) }}</div>
                    </div>
                </div>
                @if($letter->sender_phone)
                <div class="lx-kv"><span>Phone</span>
                    <span style="display:flex;gap:6px;align-items:center">
                        <a href="tel:{{ $letter->sender_phone }}">{{ $letter->sender_phone }}</a>
                        <button type="button" class="lx-copy" title="Copy" @click="copy(@js($letter->sender_phone))"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><rect x="9" y="9" width="11" height="11" rx="2"/><path d="M5 15V5a2 2 0 012-2h10"/></svg></button>
                    </span>
                </div>
                @endif
                @if($letter->sender_email)
                <div class="lx-kv"><span>Email</span><a href="mailto:{{ $letter->sender_email }}">{{ $letter->sender_email }}</a></div>
                @endif
                @if($letter->sender_address)
                <div class="lx-kv"><span>Address</span><span>{{ $letter->sender_address }}</span></div>
                @endif
                <div class="lx-kv"><span>Status updates</span><span>{{ $notifyLbl }}</span></div>
                @if($letter->notified_at)
                <div class="lx-kv"><span>Last notified</span><span>{{ $letter->notified_at->format('j M Y, H:i') }}</span></div>
                @endif
            </section>

            {{-- Details --}}
            <section class="lx-card lx-pad">
                <div class="lx-card-h"><h3>Details</h3></div>
                <div class="lx-kv"><span>Reference</span><span class="lx-ref" style="color:var(--lx-text)">{{ $letter->reference_number }}</span></div>
                <div class="lx-kv"><span>Type</span><span>{{ ucfirst($letter->letter_type) }}</span></div>
                <div class="lx-kv"><span>Category</span><span>{{ $categories[$letter->letter_category] ?? 'Other' }}</span></div>
                <div class="lx-kv"><span>Priority</span><span>{{ ucfirst($letter->priority) }}</span></div>
                <div class="lx-kv"><span>Received</span><span>{{ $letter->received_date?->format('j M Y') ?? '—' }}</span></div>
                <div class="lx-kv"><span>Reply deadline</span><span>{{ $letter->sla_deadline?->format('j M Y, H:i') ?? 'None' }}</span></div>
                @if($letter->relatedStudent)
                <div class="lx-kv"><span>Student</span><a href="{{ route('admin.admission.show', $letter->relatedStudent) }}">{{ $letter->relatedStudent->full_name }}</a></div>
                @endif
                @if($letter->relatedStaff)
                <div class="lx-kv"><span>Staff</span><span>{{ $letter->relatedStaff->full_name }}</span></div>
                @endif
                <div class="lx-kv"><span>Logged by</span><span>{{ $letter->receivedBy?->name ?? '—' }}</span></div>
            </section>

            {{-- People --}}
            <section class="lx-card lx-pad">
                <div class="lx-card-h"><h3>People</h3></div>
                <div class="lx-sec-title">Owner</div>
                <div class="lx-person" style="margin-bottom:10px">
                    @if($letter->assignedTo)
                    <span class="lx-mini-ava" style="width:32px;height:32px;background:{{ $ava($letter->assignedTo->name) }}">{{ $ini($letter->assignedTo->name) }}</span>
                    <div style="font-size:13px;font-weight:650">{{ $letter->assignedTo->name }}</div>
                    @else
                    <span class="lx-mini-ava empty" style="width:32px;height:32px">?</span>
                    <div style="font-size:13px;color:var(--lx-amber);font-weight:650">Nobody owns this letter yet</div>
                    @endif
                </div>
                @if($canManage)
                <form method="POST" action="{{ route('admin.letters.bulk') }}" class="lx-row2" style="margin-bottom:16px">
                    @csrf
                    <input type="hidden" name="action" value="assign">
                    <input type="hidden" name="letter_ids[]" value="{{ $letter->id }}">
                    <select name="assigned_to" class="lx-select" style="flex:1;min-width:0" required aria-label="Assign to">
                        <option value="">{{ $letter->assignedTo ? 'Reassign to…' : 'Assign to…' }}</option>
                        @foreach($users as $u)
                        @if((int) $u->id !== (int) $letter->assigned_to)
                        <option value="{{ $u->id }}">{{ $u->name }}{{ (int) $u->id === (int) auth()->id() ? ' (me)' : '' }}</option>
                        @endif
                        @endforeach
                    </select>
                    <button type="submit" class="lx-btn">Assign</button>
                </form>
                @endif

                <div class="lx-sec-title">Watchers · {{ $letter->watchers->count() }}</div>
                <div style="display:flex;flex-wrap:wrap;gap:6px;margin-bottom:10px">
                    @forelse($letter->watchers as $w)
                    <span class="lx-watch">
                        <span class="lx-mini-ava" style="background:{{ $ava($w->user?->name) }}">{{ $ini($w->user?->name) }}</span>
                        {{ $w->user?->name ?? 'Former user' }}
                        @if($canManage)
                        <form method="POST" action="{{ route('admin.letters.watcher.remove', [$letter, $w]) }}" style="display:inline">
                            @csrf @method('DELETE')
                            <button type="submit" title="Remove watcher" aria-label="Remove watcher">✕</button>
                        </form>
                        @endif
                    </span>
                    @empty
                    <span style="font-size:12.5px;color:var(--lx-faint)">Nobody is watching this letter.</span>
                    @endforelse
                </div>
                @if($canManage)
                @php $watcherIds = $letter->watchers->pluck('user_id')->all(); @endphp
                <form method="POST" action="{{ route('admin.letters.watcher.add', $letter) }}" class="lx-row2">
                    @csrf
                    <select name="user_id" class="lx-select" style="flex:1;min-width:0" required aria-label="Add watcher">
                        <option value="">Add a watcher…</option>
                        @foreach($users as $u)
                        @unless(in_array($u->id, $watcherIds))
                        <option value="{{ $u->id }}">{{ $u->name }}</option>
                        @endunless
                        @endforeach
                    </select>
                    <button type="submit" class="lx-btn">Add</button>
                </form>
                @endif
            </section>
        </aside>
    </div>
</div>
@endsection

@push('scripts')
<script>
function letterPage() {
    const CSRF   = document.querySelector('meta[name=csrf-token]')?.content;
    const NOTES  = @json($statusNotes);
    const LABELS = @json($statusMeta);
    const AVA    = ['#0f766e','#1d4ed8','#7c3aed','#be185d','#b45309','#047857','#4338ca','#0e7490','#9333ea','#c2410c'];

    return {
        tab: @json($canManage && $isOpen ? 'reply' : 'notes'),
        current: @json($letter->status),
        status: @json($letter->status),
        note: '',
        labels: LABELS,
        notify: @json($letter->notification_method),
        sender: @json($letter->sender_name),
        body: @json($letter->body_html ?? ''),
        dirty: false, saving: false,
        noteBody: '', posting: false, newNotes: [],
        noteCount: {{ $letter->comments->count() }},
        hideViews: true,

        init() {
            window.addEventListener('beforeunload', e => { if (this.dirty) { e.preventDefault(); e.returnValue = ''; } });
        },

        get suggestions() { return NOTES[this.status] || []; },
        get words() { return (this.body.trim().match(/\S+/g) || []).length; },

        copy(text) {
            navigator.clipboard?.writeText(text).then(() => window._toast?.('Copied ' + text, 'info'));
        },

        setBody(text) {
            if (this.body.trim() && this.body !== text && !confirm('Replace the current reply text?')) return;
            this.body = text; this.dirty = true;
            this.$nextTick(() => this.$refs.replyBody?.focus());
        },

        async loadTemplate(id) {
            if (!id) return;
            const url = @json(route('admin.letters.templates.render', ['template' => '__T__'])).replace('__T__', id)
                      + '?letter_id={{ $letter->id }}';
            try {
                const res = await fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
                if (!res.ok) throw new Error();
                const { body } = await res.json();
                this.setBody(String(body || '').replace(/<br\s*\/?>/gi, '\n').replace(/<\/p>\s*<p[^>]*>/gi, '\n\n').replace(/<[^>]+>/g, '').trim());
            } catch (e) {
                window._toast?.('Could not load that template', 'error');
            }
        },

        async saveAndPdf() {
            if (!this.body.trim() || this.saving) return;
            this.saving = true;
            try {
                const form = document.getElementById('reply-form');
                const res = await fetch(form.action, { method: 'POST', body: new FormData(form), headers: { 'X-Requested-With': 'XMLHttpRequest' } });
                if (!res.ok) throw new Error();
                this.dirty = false;
                document.getElementById('pdf-form').submit();
                window._toast?.('Reply saved — generating PDF…', 'success');
            } catch (e) {
                window._toast?.('Could not save the reply. Please try again.', 'error');
            } finally {
                setTimeout(() => { this.saving = false; }, 1500);
            }
        },

        async confirmStatus(e) {
            if (this.notify === 'none' || !['responded', 'approved', 'rejected'].includes(this.status) || this.status === this.current) return;
            if (e.target.dataset.confirmed) return;
            e.preventDefault();
            const ok = window._showModal
                ? await window._showModal({ title: 'Move to ' + LABELS[this.status] + '?', text: this.sender + ' will be notified about this update.', confirmText: 'Move & notify' })
                : confirm(this.sender + ' will be notified. Continue?');
            if (ok) { e.target.dataset.confirmed = '1'; e.target.submit(); }
        },

        async postNote() {
            const body = this.noteBody.trim();
            if (!body || this.posting) return;
            this.posting = true;
            try {
                const res = await fetch(@json(route('admin.letters.comments.store', $letter)), {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF },
                    body: JSON.stringify({ body }),
                });
                if (!res.ok) throw new Error();
                const c = await res.json();
                let h = 0; for (const ch of String(c.user || '')) h = (h * 31 + ch.charCodeAt(0)) >>> 0;
                c.color = AVA[h % AVA.length];
                c.avatar = String(c.user || 'U').trim().split(/\s+/).slice(0, 2).map(w => w[0]).join('').toUpperCase();
                this.newNotes.unshift(c);
                this.noteCount++;
                this.noteBody = '';
            } catch (e) {
                window._toast?.('Could not post the note', 'error');
            } finally {
                this.posting = false;
            }
        },

        hotkey(e) {
            const tag = (e.target.tagName || '').toLowerCase();
            if (['input', 'textarea', 'select'].includes(tag) || e.metaKey || e.ctrlKey || e.altKey) return;
            const k = e.key.toLowerCase();
            if (k === 'r' && this.$refs.replyBody) { e.preventDefault(); this.tab = 'reply'; this.$nextTick(() => this.$refs.replyBody.focus()); }
            else if (k === 'c') { e.preventDefault(); this.tab = 'notes'; this.$nextTick(() => this.$refs.noteBox?.focus()); }
            else if (k === 'u') { location.href = @json(route('admin.letters.index')); }
        },
    };
}
</script>
@endpush
