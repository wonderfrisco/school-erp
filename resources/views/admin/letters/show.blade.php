@extends('layouts.app')
@section('page_title', 'Letter — ' . $letter->reference_number)

@section('breadcrumb')
    <a href="{{ route('admin.letters.index') }}" class="hover:text-primary-600">Letters</a>
    <span class="mx-2">/</span><span>{{ $letter->reference_number }}</span>
@endsection

@section('content')
@php
    $sc = $letter->status_color;
    $pc = $letter->priority_color;
@endphp
<div x-data="letterShow()" class="space-y-5">

    {{-- ── PAGE HEADER ─────────────────────────────────────────────────── --}}
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div class="flex-1 min-w-0">
            <div class="flex items-center gap-2 flex-wrap mb-1">
                <span class="font-mono text-sm text-gray-400">{{ $letter->reference_number }}</span>
                <span class="px-2 py-0.5 rounded-full text-xs font-medium bg-{{ $sc }}-100 text-{{ $sc }}-800 dark:bg-{{ $sc }}-900/30 dark:text-{{ $sc }}-300 capitalize">
                    {{ str_replace('_',' ',$letter->status) }}
                </span>
                <span class="px-2 py-0.5 rounded-full text-xs font-medium bg-{{ $pc }}-100 text-{{ $pc }}-800 dark:bg-{{ $pc }}-900/30 dark:text-{{ $pc }}-300 capitalize flex items-center gap-1">
                    @if($letter->priority==='urgent')<span class="w-1.5 h-1.5 rounded-full bg-red-500 animate-pulse"></span>@endif
                    {{ ucfirst($letter->priority) }}
                </span>
                @if($letter->confidential)
                <span class="px-2 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-700">🔒 Confidential</span>
                @endif
                @if($letter->is_overdue)
                <span class="px-2 py-0.5 rounded-full text-xs font-medium bg-red-600 text-white animate-pulse">⚠ SLA Breached</span>
                @endif
                @if($letter->duplicate_of_id)
                <a href="{{ route('admin.letters.show', $letter->duplicateOf) }}" class="px-2 py-0.5 rounded-full text-xs font-medium bg-yellow-100 text-yellow-700 hover:bg-yellow-200">
                    ⚠ Possible duplicate of {{ $letter->duplicateOf?->reference_number }}
                </a>
                @endif
            </div>
            <h1 class="text-xl font-bold text-gray-900 dark:text-white">{{ $letter->subject }}</h1>
        </div>
        <div class="flex items-center gap-2 flex-wrap">
            @if($letter->reply_pdf_path)
            <a href="{{ route('admin.letters.reply-pdf.download', $letter) }}" class="btn-secondary text-sm flex items-center gap-1.5">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                Download Reply PDF
            </a>
            @endif
            @can('manage_letters')
            <form method="POST" action="{{ route('admin.letters.reply-pdf', $letter) }}">
                @csrf
                <button type="submit" class="btn-secondary text-sm flex items-center gap-1.5">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                    Generate Reply PDF
                </button>
            </form>
            <a href="{{ route('admin.letters.edit',$letter) }}" class="btn-secondary text-sm">Edit</a>
            @endcan
            <a href="{{ route('admin.letters.index') }}" class="btn-secondary text-sm">← Back</a>
        </div>
    </div>

    {{-- ── TWO-COLUMN LAYOUT ───────────────────────────────────────────── --}}
    <div class="grid grid-cols-1 xl:grid-cols-3 gap-5">

        {{-- LEFT COLUMN (metadata + status update + watchers) --}}
        <div class="xl:col-span-1 space-y-4">

            {{-- Letter meta card --}}
            <div class="card divide-y divide-gray-100 dark:divide-gray-700">
                <div class="pb-3 mb-1">
                    <p class="text-xs font-semibold uppercase tracking-wide text-gray-400 mb-2">Letter Details</p>
                </div>
                @foreach([
                    ['From',          $letter->sender_name],
                    ['Sender Type',   ucfirst(str_replace('_',' ',$letter->sender_type))],
                    ['Phone',         $letter->sender_phone ?? '—'],
                    ['Email',         $letter->sender_email ?? '—'],
                    ['Letter Type',   ucfirst($letter->letter_type)],
                    ['Category',      \App\Models\Letter::categories()[$letter->letter_category] ?? '—'],
                    ['Date Received', $letter->received_date?->format('d M Y') ?? '—'],
                    ['Days Open',     $letter->days_open_label],
                    ['SLA Deadline',  $letter->sla_deadline?->format('d M Y H:i') ?? '—'],
                    ['Notification',  ucfirst($letter->notification_method)],
                    ['Logged By',     $letter->receivedBy?->name ?? '—'],
                ] as [$l,$v])
                <div class="flex justify-between py-2.5 text-sm">
                    <span class="text-gray-500 dark:text-gray-400 font-medium">{{ $l }}</span>
                    <span class="text-gray-900 dark:text-white text-right max-w-[55%]">{{ $v }}</span>
                </div>
                @endforeach

                @if($letter->relatedStudent)
                <div class="flex justify-between py-2.5 text-sm">
                    <span class="text-gray-500 dark:text-gray-400 font-medium">Student</span>
                    <a href="{{ route('admin.admission.show', $letter->relatedStudent) }}"
                       class="text-primary-600 hover:underline text-right">{{ $letter->relatedStudent->full_name }}</a>
                </div>
                @endif
                @if($letter->relatedStaff)
                <div class="flex justify-between py-2.5 text-sm">
                    <span class="text-gray-500 dark:text-gray-400 font-medium">Staff</span>
                    <span class="text-gray-900 dark:text-white">{{ $letter->relatedStaff->full_name }}</span>
                </div>
                @endif
            </div>

            {{-- Assigned + Watchers --}}
            <div class="card space-y-3">
                <p class="text-xs font-semibold uppercase tracking-wide text-gray-400">Assignment</p>
                <div class="flex items-center gap-2">
                    @if($letter->assignedTo)
                    <div class="w-8 h-8 rounded-full bg-primary-100 dark:bg-primary-900/30 flex items-center justify-center font-bold text-primary-700 dark:text-primary-300 text-sm">
                        {{ strtoupper(substr($letter->assignedTo->name,0,1)) }}
                    </div>
                    <div>
                        <div class="text-sm font-medium text-gray-900 dark:text-white">{{ $letter->assignedTo->name }}</div>
                        <div class="text-xs text-gray-400">Assignee</div>
                    </div>
                    @else
                    <span class="text-sm text-gray-400 italic">Unassigned</span>
                    @endif
                </div>

                @if($letter->watchers->count())
                <div>
                    <p class="text-xs text-gray-400 mb-1.5">Watchers</p>
                    <div class="flex flex-wrap gap-1.5">
                        @foreach($letter->watchers as $w)
                        <div class="flex items-center gap-1 bg-gray-100 dark:bg-gray-700 rounded-full px-2 py-0.5 text-xs text-gray-700 dark:text-gray-300">
                            {{ $w->user?->name }}
                            @can('manage_letters')
                            <form method="POST" action="{{ route('admin.letters.watcher.remove',[$letter,$w]) }}" class="inline">
                                @csrf @method('DELETE')
                                <button type="submit" class="text-gray-400 hover:text-red-500 ml-0.5">×</button>
                            </form>
                            @endcan
                        </div>
                        @endforeach
                    </div>
                </div>
                @endif

                @can('manage_letters')
                <form method="POST" action="{{ route('admin.letters.watcher.add',$letter) }}" class="flex gap-2">
                    @csrf
                    <select name="user_id" class="form-input flex-1 text-sm py-1">
                        <option value="">Add watcher…</option>
                        @foreach($users as $u)
                        <option value="{{ $u->id }}">{{ $u->name }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="btn-secondary text-xs py-1">Add</button>
                </form>
                @endcan
            </div>

            {{-- Quick status update --}}
            @can('manage_letters')
            @php
                $sn = $letter->sender_name;
                $statusNotes = [
                    'received'     => [
                        "Your letter has been received and logged for processing.",
                        "We confirm receipt of your correspondence. It will be reviewed shortly.",
                    ],
                    'under_review' => [
                        "Your letter is currently under review by the relevant authority.",
                        "Your submission is being assessed and we will revert to you within 5 working days.",
                        "This matter is under active review by the appropriate department.",
                    ],
                    'responded'    => [
                        "A formal response has been issued regarding your letter. Please check your records.",
                        "This correspondence has been officially responded to. Kindly refer to the attached reply.",
                    ],
                    'approved'     => [
                        "We are pleased to inform you that your request has been approved. Please proceed accordingly.",
                        "Your request has been reviewed and approved. Contact us if you need further assistance.",
                        "Approval has been granted. You will be notified of next steps.",
                    ],
                    'rejected'     => [
                        "After careful review, we regret to inform you that your request has not been approved at this time.",
                        "Your request does not meet the required criteria. You may reapply with additional documentation.",
                        "We are unable to approve this request. Please contact us to discuss further options.",
                    ],
                    'archived'     => [
                        "This letter has been archived for record-keeping purposes.",
                        "This correspondence has been resolved and filed.",
                    ],
                ];

                $statusColors = [
                    'received'     => ['bg'=>'rgba(59,130,246,.1)',  'clr'=>'#3b82f6', 'ring'=>'rgba(59,130,246,.3)'],
                    'under_review' => ['bg'=>'rgba(245,158,11,.1)',  'clr'=>'#d97706', 'ring'=>'rgba(245,158,11,.3)'],
                    'responded'    => ['bg'=>'rgba(99,102,241,.1)',  'clr'=>'#6366f1', 'ring'=>'rgba(99,102,241,.3)'],
                    'approved'     => ['bg'=>'rgba(16,185,129,.1)',  'clr'=>'#10b981', 'ring'=>'rgba(16,185,129,.3)'],
                    'rejected'     => ['bg'=>'rgba(239,68,68,.1)',   'clr'=>'#ef4444', 'ring'=>'rgba(239,68,68,.3)'],
                    'archived'     => ['bg'=>'rgba(107,114,128,.1)','clr'=>'#6b7280', 'ring'=>'rgba(107,114,128,.3)'],
                ];
            @endphp
            <div class="card" x-data="statusUpdate()">
                <p class="text-xs font-semibold uppercase tracking-wide text-gray-400 mb-3">Update Status</p>
                <form method="POST" action="{{ route('admin.letters.status',$letter) }}" class="space-y-3">
                    @csrf @method('PATCH')

                    {{-- Status select with colored indicator --}}
                    <div class="relative">
                        <select name="status" x-model="status" @change="note=''"
                                class="form-input w-full pr-10 font-medium transition-all"
                                :style="statusStyle">
                            @foreach(['received','under_review','responded','approved','rejected','archived'] as $s)
                            <option value="{{ $s }}" {{ $letter->status===$s?'selected':'' }}>
                                {{ ucwords(str_replace('_',' ',$s)) }}
                            </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Smart note chips --}}
                    <div x-show="quickNotes.length > 0" x-transition>
                        <p class="text-[10px] font-semibold uppercase tracking-wide text-gray-400 mb-1.5">Quick notes</p>
                        <div class="space-y-1.5">
                            <template x-for="(qn, idx) in quickNotes" :key="idx">
                                <button type="button"
                                        @click="note = qn; $nextTick(() => { const el=$refs.noteArea; el.style.height='auto'; el.style.height=el.scrollHeight+'px'; })"
                                        :class="note === qn ? 'ring-2 font-medium' : 'hover:opacity-80'"
                                        class="w-full text-left text-xs px-3 py-2 rounded-lg border transition-all leading-snug"
                                        :style="note === qn
                                            ? `background:${colors[status]?.bg};color:${colors[status]?.clr};border-color:${colors[status]?.clr}40;ring-color:${colors[status]?.ring}`
                                            : 'background:rgba(249,250,251,1);color:#374151;border-color:rgba(229,231,235,1)'">
                                    <span x-text="qn"></span>
                                </button>
                            </template>
                        </div>
                    </div>

                    {{-- Note textarea --}}
                    <textarea name="response_note" x-ref="noteArea" x-model="note" rows="2"
                              class="form-input w-full text-sm resize-none transition-all"
                              :class="note ? 'ring-1' : ''"
                              :style="note ? `ring-color:${colors[status]?.ring}` : ''"
                              placeholder="Or type a custom note…"
                              @input="$el.style.height='auto'; $el.style.height=$el.scrollHeight+'px'"></textarea>

                    <button type="submit" class="w-full text-sm font-semibold py-2 rounded-xl text-white transition-all hover:opacity-90 active:scale-[.98]"
                            :style="`background:${colors[status]?.clr ?? 'var(--primary)'}`">
                        <span x-text="`Set to ${status.replace('_',' ').replace(/\b\w/g,c=>c.toUpperCase())}`"></span>
                    </button>
                </form>
            </div>
            @endcan

        </div>

        {{-- RIGHT COLUMN (description, response, attachments, comments, timeline) --}}
        <div class="xl:col-span-2 space-y-4">

            {{-- Description --}}
            @if($letter->description)
            <div class="card">
                <p class="text-xs font-semibold uppercase tracking-wide text-gray-400 mb-3">Description / Notes</p>
                <p class="text-sm text-gray-800 dark:text-gray-200 whitespace-pre-wrap leading-relaxed">{{ $letter->description }}</p>
            </div>
            @endif

            {{-- Response + Reply Composer --}}
            <div class="card" x-data="{ showCompose: {{ $letter->body_html ? 'true' : 'false' }}, showHistory: false, charCount: {{ strlen($letter->body_html ?? '') }} }">
                {{-- Header --}}
                <div class="flex items-center justify-between mb-4">
                    <p class="text-xs font-semibold uppercase tracking-wide text-gray-400">Response</p>
                    <div class="flex items-center gap-2">
                        @if($letter->responseHistory->count())
                        <button @click="showHistory=!showHistory"
                                class="inline-flex items-center gap-1 text-xs text-gray-400 hover:text-primary-600 transition-colors">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            History ({{ $letter->responseHistory->count() }})
                        </button>
                        @endif
                        @can('manage_letters')
                        <button @click="showCompose=!showCompose"
                                :class="showCompose ? 'bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300' : 'bg-primary-50 dark:bg-primary-900/30 text-primary-600 dark:text-primary-400'"
                                class="inline-flex items-center gap-1.5 text-xs font-medium px-2.5 py-1 rounded-lg transition-colors">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                            <span x-text="showCompose ? 'Close' : '{{ $letter->body_html ? 'Edit Reply' : 'Write Reply' }}'"></span>
                        </button>
                        @endcan
                    </div>
                </div>

                {{-- Current response display --}}
                @if($letter->response_note)
                <div class="mb-4 p-4 bg-blue-50 dark:bg-blue-900/20 rounded-xl border border-blue-200 dark:border-blue-800">
                    <div class="flex items-center gap-2.5 mb-2.5">
                        <div class="w-7 h-7 rounded-full bg-blue-600 flex items-center justify-center text-white text-xs font-bold flex-shrink-0">
                            {{ strtoupper(substr($letter->respondedBy?->name ?? 'S',0,1)) }}
                        </div>
                        <div>
                            <p class="text-xs font-semibold text-blue-800 dark:text-blue-300">{{ $letter->respondedBy?->name ?? 'Staff' }}</p>
                            <p class="text-[11px] text-blue-400">{{ $letter->responded_at?->format('d M Y, H:i') }}</p>
                        </div>
                        <span class="ml-auto text-[10px] font-semibold px-2 py-0.5 rounded-full bg-blue-200 dark:bg-blue-800/60 text-blue-700 dark:text-blue-300 uppercase tracking-wide">
                            {{ str_replace('_',' ',$letter->status) }}
                        </span>
                    </div>
                    <p class="text-sm text-blue-900 dark:text-blue-200 whitespace-pre-wrap leading-relaxed">{{ $letter->response_note }}</p>
                </div>
                @else
                <div x-show="!showCompose" class="flex items-center gap-3 p-4 rounded-xl border-2 border-dashed border-gray-200 dark:border-gray-700 mb-4">
                    <div class="w-9 h-9 rounded-xl bg-gray-100 dark:bg-gray-700 flex items-center justify-center flex-shrink-0">
                        <svg class="w-4 h-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/></svg>
                    </div>
                    <div>
                        <p class="text-sm font-medium text-gray-500 dark:text-gray-400">No response recorded yet</p>
                        <p class="text-xs text-gray-400 mt-0.5">Write a reply to the sender or compose an outbound letter.</p>
                    </div>
                </div>
                @endif

                {{-- Response history accordion --}}
                @if($letter->responseHistory->count())
                <div x-show="showHistory" x-transition:enter="transition ease-out duration-150"
                     x-transition:enter-start="opacity-0 -translate-y-1" x-transition:enter-end="opacity-100 translate-y-0"
                     class="space-y-2 mb-4">
                    @foreach($letter->responseHistory as $hist)
                    <div class="p-3 bg-gray-50 dark:bg-gray-700/40 rounded-xl border border-gray-200 dark:border-gray-700">
                        <div class="flex items-center gap-2 mb-1.5 text-xs text-gray-400">
                            <span class="font-medium text-gray-600 dark:text-gray-300">{{ $hist->user?->name }}</span>
                            <span>·</span>
                            <span>{{ $hist->created_at->format('d M Y, H:i') }}</span>
                            <span class="ml-auto px-1.5 py-0.5 rounded-full bg-gray-200 dark:bg-gray-600 text-gray-600 dark:text-gray-300 capitalize text-[10px] font-medium">
                                {{ str_replace('_',' ',$hist->status) }}
                            </span>
                        </div>
                        <p class="text-sm text-gray-700 dark:text-gray-300 whitespace-pre-wrap">{{ $hist->response_note }}</p>
                    </div>
                    @endforeach
                </div>
                @endif

                {{-- Compose area --}}
                @can('manage_letters')
                @php
                    $school = current_school();
                    $senderName = $letter->sender_name;
                    $refNo      = $letter->reference_number;
                    $dateRcvd   = $letter->received_date?->format('d M Y') ?? 'the date received';
                    $schoolName = $school?->name ?? 'the School';

                    // Salutation and closing are added by the PDF template — body content only
                    $quickReplies = [
                        ['label'=>'Acknowledge',      'color'=>'#3b82f6', 'bg'=>'rgba(59,130,246,.08)',
                         'text'=>"We acknowledge receipt of your letter dated {$dateRcvd} (Ref: {$refNo}). Your correspondence has been received and is currently under review by the relevant authority.\n\nWe will revert to you within five (5) working days."],

                        ['label'=>'Approved',         'color'=>'#10b981', 'bg'=>'rgba(16,185,129,.08)',
                         'text'=>"With reference to your letter dated {$dateRcvd} (Ref: {$refNo}), we are pleased to inform you that your request has been reviewed and approved.\n\nPlease proceed accordingly and do not hesitate to contact us should you require further assistance."],

                        ['label'=>'More Info Needed', 'color'=>'#f59e0b', 'bg'=>'rgba(245,158,11,.08)',
                         'text'=>"Thank you for your letter dated {$dateRcvd} (Ref: {$refNo}). In order to process your request, we require the following additional information or documentation:\n\n1. \n2. \n\nKindly provide the above at your earliest convenience."],

                        ['label'=>'Rejected',         'color'=>'#ef4444', 'bg'=>'rgba(239,68,68,.08)',
                         'text'=>"With reference to your letter dated {$dateRcvd} (Ref: {$refNo}), we regret to inform you that after careful consideration, we are unable to approve your request at this time.\n\nWe appreciate your understanding and encourage you to reapply with supporting documentation where applicable."],

                        ['label'=>'Forwarded',        'color'=>'#6366f1', 'bg'=>'rgba(99,102,241,.08)',
                         'text'=>"This is to inform you that your letter dated {$dateRcvd} (Ref: {$refNo}) has been forwarded to the appropriate department for necessary action. You will be contacted with a response accordingly."],
                    ];
                @endphp
                <div x-show="showCompose"
                     x-transition:enter="transition ease-out duration-200"
                     x-transition:enter-start="opacity-0 translate-y-2" x-transition:enter-end="opacity-100 translate-y-0"
                     class="border-t border-gray-100 dark:border-gray-700 pt-4">

                    {{-- Compose header --}}
                    <div class="flex items-center gap-2 mb-3">
                        <div class="w-6 h-6 rounded-full bg-primary-600 flex items-center justify-center text-white text-[10px] font-bold flex-shrink-0">
                            {{ strtoupper(substr(auth()->user()->name ?? 'U',0,1)) }}
                        </div>
                        <p class="text-xs font-semibold text-gray-600 dark:text-gray-400">Compose Outbound Reply</p>
                        @if($templates->count())
                        <select class="ml-auto form-input text-xs h-7 w-44"
                                @change="loadTemplate($event.target.value, {{ $letter->id }})">
                            <option value="">— Use template —</option>
                            @foreach($templates as $tpl)
                            <option value="{{ $tpl->id }}">{{ $tpl->name }}</option>
                            @endforeach
                        </select>
                        @endif
                    </div>

                    {{-- Quick reply chips --}}
                    <div class="mb-3">
                        <p class="text-[10px] font-semibold uppercase tracking-wide text-gray-400 mb-1.5">Quick replies</p>
                        <div class="flex flex-wrap gap-1.5">
                            @foreach($quickReplies as $qr)
                            <button type="button"
                                    @click="insertQuickReply({{ json_encode($qr['text']) }})"
                                    class="inline-flex items-center gap-1.5 text-xs font-medium px-3 py-1.5 rounded-full border transition-all hover:shadow-sm active:scale-95"
                                    style="border-color:{{ $qr['color'] }}20; background:{{ $qr['bg'] }}; color:{{ $qr['color'] }}">
                                <svg class="w-3 h-3 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                                </svg>
                                {{ $qr['label'] }}
                            </button>
                            @endforeach
                        </div>
                    </div>

                    <form id="reply-form" method="POST" action="{{ route('admin.letters.update',$letter) }}">
                        @csrf @method('PUT')
                        <input type="hidden" name="subject" value="{{ $letter->subject }}">
                        <input type="hidden" name="status" value="{{ $letter->status }}">
                        <input type="hidden" name="priority" value="{{ $letter->priority }}">
                        <input type="hidden" name="notification_method" value="{{ $letter->notification_method }}">

                        <div class="relative">
                            <textarea name="body_html" x-ref="replyBody" rows="6"
                                      class="form-input w-full text-sm resize-none leading-relaxed"
                                      placeholder="Write the full outbound reply here, or click a quick reply above to pre-fill…"
                                      @input="charCount=$el.value.length; $el.style.height='auto'; $el.style.height=($el.scrollHeight)+'px'">{{ $letter->body_html }}</textarea>
                            <span class="absolute bottom-2 right-3 text-[10px] text-gray-300 dark:text-gray-600 select-none pointer-events-none"
                                  x-text="charCount + ' chars'"></span>
                        </div>

                        <div class="flex items-center gap-2 mt-3">
                            <button type="submit" class="btn-secondary text-sm flex items-center gap-1.5">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4"/></svg>
                                Save Draft
                            </button>
                            <button type="button"
                                    onclick="document.getElementById('reply-form').submit(); setTimeout(()=>document.getElementById('pdf-form').submit(), 800)"
                                    class="btn-primary text-sm flex items-center gap-1.5">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                                Save & Generate PDF
                            </button>
                        </div>
                    </form>
                </div>
                @endcan
            </div>

            {{-- Hidden PDF form (triggered alongside Save & Generate PDF) --}}
            @can('manage_letters')
            <form id="pdf-form" method="POST" action="{{ route('admin.letters.reply-pdf', $letter) }}" class="hidden">@csrf</form>
            @endcan

            {{-- Attachments --}}
            @if($letter->attachments->count())
            <div class="card">
                <p class="text-xs font-semibold uppercase tracking-wide text-gray-400 mb-3">Attachments ({{ $letter->attachments->count() }})</p>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                    @foreach($letter->attachments as $att)
                    @php $isPdf = str_ends_with(strtolower($att->file_name), '.pdf'); @endphp
                    <div class="flex items-center justify-between p-2.5 bg-gray-50 dark:bg-gray-700/50 rounded-lg border border-gray-200 dark:border-gray-700">
                        <div class="flex items-center gap-2 min-w-0">
                            @if($isPdf)
                            <svg class="w-8 h-8 text-red-400 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                            @else
                            <svg class="w-8 h-8 text-blue-400 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                            @endif
                            <div class="min-w-0">
                                <div class="text-sm font-medium text-gray-700 dark:text-gray-300 truncate">{{ $att->file_name }}</div>
                                <div class="text-xs text-gray-400">{{ strtoupper($att->file_type ?? '') }}</div>
                            </div>
                        </div>
                        @can('view_letters')
                        <a href="{{ route('admin.letters.attachment.serve',$att) }}"
                           class="text-xs text-primary-600 hover:underline flex-shrink-0 ml-2">
                            View
                        </a>
                        @endcan
                    </div>
                    @endforeach
                </div>
            </div>
            @endif

            {{-- Comments --}}
            <div class="card" x-data="letterComments()">
                <p class="text-xs font-semibold uppercase tracking-wide text-gray-400 mb-4">Internal Comments</p>

                <div class="space-y-3 mb-4" id="comments-list">
                    @forelse($letter->comments as $comment)
                    <div class="flex gap-3">
                        <div class="w-7 h-7 rounded-full bg-indigo-100 dark:bg-indigo-900/30 flex items-center justify-center text-indigo-700 dark:text-indigo-300 text-xs font-bold flex-shrink-0">
                            {{ strtoupper(substr($comment->user?->name ?? 'U',0,1)) }}
                        </div>
                        <div class="flex-1">
                            <div class="bg-gray-50 dark:bg-gray-700/50 rounded-xl px-3 py-2">
                                <div class="flex items-center justify-between mb-1">
                                    <span class="text-xs font-semibold text-gray-700 dark:text-gray-300">{{ $comment->user?->name }}</span>
                                    <span class="text-xs text-gray-400">{{ $comment->created_at->diffForHumans() }}</span>
                                </div>
                                <p class="text-sm text-gray-800 dark:text-gray-200 whitespace-pre-wrap">{{ $comment->body }}</p>
                            </div>
                            @can('manage_letters')
                            <form method="POST" action="{{ route('admin.letters.comments.destroy',[$letter,$comment]) }}" class="mt-0.5">
                                @csrf @method('DELETE')
                                <button type="submit" class="text-xs text-gray-400 hover:text-red-500 ml-2" onclick="return confirm('Delete this comment?')">Delete</button>
                            </form>
                            @endcan
                        </div>
                    </div>
                    @empty
                    <p class="text-sm text-gray-400 italic">No internal comments yet.</p>
                    @endforelse
                </div>

                @can('view_letters')
                <form @submit.prevent="postComment" class="flex gap-2 items-start border-t border-gray-100 dark:border-gray-700 pt-3">
                    <div class="w-7 h-7 rounded-full bg-primary-100 dark:bg-primary-900/30 flex items-center justify-center text-primary-700 text-xs font-bold flex-shrink-0">
                        {{ strtoupper(substr(auth()->user()->name ?? 'U',0,1)) }}
                    </div>
                    <div class="flex-1 flex gap-2">
                        <textarea x-model="body" rows="2" class="form-input flex-1 text-sm resize-none"
                                  placeholder="Add an internal note (not visible to sender)…"></textarea>
                        <button type="submit" :disabled="!body.trim()" class="btn-primary text-sm self-end px-4">Post</button>
                    </div>
                </form>
                @endcan
            </div>

            {{-- Activity Timeline --}}
            @php
                $allLogs = $letter->logs->values();
                $grouped = [];
                $i = 0;
                while ($i < $allLogs->count()) {
                    $log = $allLogs[$i];
                    if ($log->event === 'viewed') {
                        $count = 1;
                        while ($i + $count < $allLogs->count()
                            && $allLogs[$i + $count]->event === 'viewed'
                            && $allLogs[$i + $count]->user_id === $log->user_id) {
                            $count++;
                        }
                        $grouped[] = ['log' => $log, 'count' => $count];
                        $i += $count;
                    } else {
                        $grouped[] = ['log' => $log, 'count' => 1];
                        $i++;
                    }
                }

                // bg hex, icon hex, path — all static strings, no dynamic Tailwind
                $tlCfg = [
                    'created'          => ['bg'=>'rgba(16,185,129,.12)',  'clr'=>'#10b981', 'path'=>'M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z'],
                    'status_changed'   => ['bg'=>'rgba(59,130,246,.12)',  'clr'=>'#3b82f6', 'path'=>'M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15'],
                    'comment_added'    => ['bg'=>'rgba(99,102,241,.12)',  'clr'=>'#6366f1', 'path'=>'M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z'],
                    'attachment_added' => ['bg'=>'rgba(20,184,166,.12)',  'clr'=>'#14b8a6', 'path'=>'M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13'],
                    'reply_generated'  => ['bg'=>'rgba(168,85,247,.12)', 'clr'=>'#a855f7', 'path'=>'M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z'],
                    'notified'         => ['bg'=>'rgba(245,158,11,.12)', 'clr'=>'#f59e0b', 'path'=>'M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9'],
                    'escalated'        => ['bg'=>'rgba(239,68,68,.12)',  'clr'=>'#ef4444', 'path'=>'M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z'],
                    'watcher_added'    => ['bg'=>'rgba(107,114,128,.1)', 'clr'=>'#6b7280', 'path'=>'M15 12a3 3 0 11-6 0 3 3 0 016 0zM2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z'],
                    'viewed'           => ['bg'=>'rgba(209,213,219,.4)', 'clr'=>'#9ca3af', 'path'=>'M15 12a3 3 0 11-6 0 3 3 0 016 0zM2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z'],
                ];
            @endphp

            <div class="card" x-data="{ hideViews: false }">
                <div class="flex items-center justify-between mb-5">
                    <p class="text-xs font-semibold uppercase tracking-wide text-gray-400">Activity Timeline</p>
                    <button @click="hideViews=!hideViews"
                            class="inline-flex items-center gap-1.5 text-[11px] font-medium px-2.5 py-1 rounded-lg border border-gray-200 dark:border-gray-700 text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-200 transition-colors"
                            :class="hideViews ? 'bg-gray-100 dark:bg-gray-700' : 'bg-white dark:bg-transparent'">
                        <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/>
                        </svg>
                        <span x-text="hideViews ? 'Show views' : 'Hide views'"></span>
                    </button>
                </div>

                @forelse($grouped as $entry)
                @php
                    $log    = $entry['log'];
                    $count  = $entry['count'];
                    $cfg    = $tlCfg[$log->event] ?? $tlCfg['viewed'];
                    $isView = $log->event === 'viewed';
                    $label  = ucwords(str_replace('_',' ',$log->event));
                    $isLast = $loop->last;
                @endphp
                <div class="relative flex gap-3"
                     x-show="{{ $isView ? '!hideViews' : 'true' }}"
                     x-transition:enter="transition ease-out duration-150"
                     x-transition:leave="transition ease-in duration-100"
                     x-transition:leave-end="opacity-0">

                    {{-- Connector column --}}
                    <div class="flex flex-col items-center flex-shrink-0" style="width:32px">
                        {{-- Dot --}}
                        <div class="w-8 h-8 rounded-full flex items-center justify-center flex-shrink-0 ring-4 ring-white dark:ring-gray-800"
                             style="background:{{ $cfg['bg'] }}">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"
                                 style="color:{{ $cfg['clr'] }}">
                                <path stroke-linecap="round" stroke-linejoin="round" d="{{ $cfg['path'] }}"/>
                            </svg>
                        </div>
                        {{-- Line below dot (skip on last item) --}}
                        @unless($isLast)
                        <div class="w-px flex-1 mt-1" style="background:rgba(209,213,219,0.6);min-height:16px"></div>
                        @endunless
                    </div>

                    {{-- Content --}}
                    <div class="flex-1 pb-4 min-w-0">
                        <div class="flex items-start justify-between gap-2">
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="text-sm font-semibold {{ $isView ? 'text-gray-400 dark:text-gray-500' : 'text-gray-800 dark:text-gray-100' }}">
                                    {{ $label }}
                                </span>

                                @if($isView && $count > 1)
                                <span class="text-[10px] font-bold px-1.5 py-0.5 rounded-full"
                                      style="background:rgba(209,213,219,0.5);color:#9ca3af">
                                    ×{{ $count }}
                                </span>
                                @endif

                                @if(isset($log->payload['from']) && isset($log->payload['to']))
                                <span class="inline-flex items-center gap-1 text-[11px] px-2 py-0.5 rounded-full bg-gray-100 dark:bg-gray-700/60 text-gray-500 dark:text-gray-400">
                                    {{ str_replace('_',' ',$log->payload['from']) }}
                                    <svg class="w-2.5 h-2.5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/></svg>
                                    <span style="color:{{ $cfg['clr'] }};font-weight:600">{{ str_replace('_',' ',$log->payload['to']) }}</span>
                                </span>
                                @endif
                            </div>
                            <span class="text-[11px] text-gray-400 whitespace-nowrap flex-shrink-0 mt-0.5">{{ $log->created_at->diffForHumans() }}</span>
                        </div>
                        @if($log->user)
                        <p class="text-[11px] text-gray-400 mt-0.5">by {{ $log->user->name }}</p>
                        @endif
                    </div>
                </div>
                @empty
                <div class="flex flex-col items-center gap-2 py-8 text-center">
                    <div class="w-10 h-10 rounded-xl bg-gray-100 dark:bg-gray-700 flex items-center justify-center">
                        <svg class="w-5 h-5 text-gray-300" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </div>
                    <p class="text-sm text-gray-400">No activity recorded yet.</p>
                </div>
                @endforelse
            </div>

        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function statusUpdate() {
    const allNotes = @json($statusNotes);
    const colors   = @json($statusColors);

    return {
        status: '{{ $letter->status }}',
        note:   '{{ addslashes($letter->response_note ?? '') }}',
        colors,

        get quickNotes() {
            return allNotes[this.status] ?? [];
        },

        get statusStyle() {
            const c = colors[this.status];
            return c ? `background:${c.bg};color:${c.clr};border-color:${c.clr}40` : '';
        },
    };
}

function letterShow() {
    return {
        insertQuickReply(text) {
            const el = this.$refs.replyBody;
            if (!el) return;
            el.value = text;
            this.charCount = text.length;
            el.style.height = 'auto';
            el.style.height = el.scrollHeight + 'px';
            el.focus();
        },

        async loadTemplate(templateId, letterId) {
            if (!templateId) return;
            const res = await fetch(`/admin/letters/templates/${templateId}/render?letter_id=${letterId}`, {
                headers: {'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json',
                          'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content}
            });
            if (res.ok) {
                const { body } = await res.json();
                document.getElementById('reply-body').value = body;
            }
        }
    }
}

function letterComments() {
    return {
        body: '',
        async postComment() {
            if (!this.body.trim()) return;
            const res = await fetch('{{ route('admin.letters.comments.store', $letter) }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content
                },
                body: JSON.stringify({ body: this.body })
            });
            if (res.ok) {
                const c = await res.json();
                const list = document.getElementById('comments-list');
                const empty = list.querySelector('p.italic');
                if (empty) empty.remove();
                list.insertAdjacentHTML('afterbegin', `
                    <div class="flex gap-3">
                        <div class="w-7 h-7 rounded-full bg-indigo-100 flex items-center justify-center text-indigo-700 text-xs font-bold flex-shrink-0">${c.avatar}</div>
                        <div class="flex-1">
                            <div class="bg-gray-50 dark:bg-gray-700/50 rounded-xl px-3 py-2">
                                <div class="flex items-center justify-between mb-1">
                                    <span class="text-xs font-semibold text-gray-700 dark:text-gray-300">${c.user}</span>
                                    <span class="text-xs text-gray-400">${c.created_at}</span>
                                </div>
                                <p class="text-sm text-gray-800 dark:text-gray-200">${c.body}</p>
                            </div>
                        </div>
                    </div>`);
                this.body = '';
            }
        }
    }
}
</script>
@endpush
