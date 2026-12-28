@extends('layouts.app')
@section('page_title', 'Edit — ' . $letter->reference_number)

@section('breadcrumb')
    <a href="{{ route('admin.letters.index') }}" class="hover:text-primary-600">Letters</a>
    <span class="mx-2">/</span>
    <a href="{{ route('admin.letters.show', $letter) }}" class="hover:text-primary-600">{{ $letter->reference_number }}</a>
    <span class="mx-2">/</span><span>Edit</span>
@endsection

@include('admin.letters._styles')

@php
    $categories  = \App\Models\Letter::categories();
    $senderTypes = \App\Models\Letter::senderTypes();
    $statusMeta  = ['received' => 'Received', 'under_review' => 'Under review', 'responded' => 'Responded', 'approved' => 'Approved', 'rejected' => 'Rejected', 'archived' => 'Archived'];
    $slaService  = app(\App\Services\LetterSlaService::class);
    $slaHours    = collect(['low', 'normal', 'high', 'urgent'])->mapWithKeys(fn ($p) => [
        $p => (int) now()->startOfDay()->diffInHours($slaService->calculateDeadline($p, now()->startOfDay())),
    ]);
    $catColors = ['complaint'=>'#e11d48','inquiry'=>'#0284c7','request'=>'#7c3aed','notification'=>'#0891b2','disciplinary'=>'#ea580c','financial'=>'#059669','academic'=>'#2563eb','administrative'=>'#64748b','other'=>'#94a3b8'];

    // Saved values — the "Changes" panel diffs the form against these
    $orig = [
        'subject'             => (string) $letter->subject,
        'description'         => (string) $letter->description,
        'received_date'       => $letter->received_date?->toDateString() ?? '',
        'confidential'        => (bool) $letter->confidential,
        'sender_name'         => (string) $letter->sender_name,
        'sender_type'         => (string) $letter->sender_type,
        'sender_phone'        => (string) $letter->sender_phone,
        'sender_email'        => (string) $letter->sender_email,
        'sender_address'      => (string) $letter->sender_address,
        'status'              => $letter->status,
        'letter_category'     => $letter->letter_category ?: 'other',
        'priority'            => $letter->priority,
        'assigned_to'         => (string) ($letter->assigned_to ?? ''),
        'notification_method' => $letter->notification_method,
        'related_student_id'  => (string) ($letter->related_student_id ?? ''),
        'related_staff_id'    => (string) ($letter->related_staff_id ?? ''),
        'response_note'       => (string) $letter->response_note,
        'body_html'           => (string) $letter->body_html,
    ];
    $initial = collect($orig)->map(fn ($v, $k) => is_bool($v) ? (bool) old($k, $v) : (string) old($k, $v))->all();
@endphp

@section('content')
<div class="lx" x-data="letterEdit()" @keydown.window.ctrl.s.prevent="submit()" @keydown.window.meta.s.prevent="submit()">

    <a href="{{ route('admin.letters.show', $letter) }}" class="lx-back">
        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 18l-6-6 6-6"/></svg>
        Back to letter
    </a>

    <header class="lx-head" style="margin-bottom:16px">
        <div>
            <div class="lx-eyebrow">Edit letter</div>
            <h1 class="lx-title" style="font-size:22px" x-text="f.subject || @js($letter->subject)"></h1>
            <div class="lx-summary">
                <span class="lx-ref" style="color:var(--lx-text);font-size:13px">{{ $letter->reference_number }}</span>
                · {{ ucfirst($letter->letter_type) }} · logged {{ $letter->created_at?->format('j M Y') }} by {{ $letter->receivedBy?->name ?? 'system' }}
            </div>
        </div>
    </header>

    @if($errors->any())
    <div class="lx-errbox" role="alert">
        <strong>Nothing was saved — please fix {{ $errors->count() === 1 ? 'this' : 'these' }}:</strong>
        <ul>@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
    </div>
    @endif

    <form x-ref="form" method="POST" action="{{ route('admin.letters.update', $letter) }}" enctype="multipart/form-data" @submit="onSubmit($event)" novalidate>
        @csrf @method('PUT')
        <input type="hidden" name="status" :value="f.status">
        <input type="hidden" name="letter_category" :value="f.letter_category">
        <input type="hidden" name="priority" :value="f.priority">
        <input type="hidden" name="notification_method" :value="f.notification_method">
        <input type="hidden" name="sender_type" :value="f.sender_type">
        <input type="hidden" name="confidential" :value="f.confidential ? 1 : 0">
        <input type="hidden" name="related_student_id" :value="f.related_student_id">
        <input type="hidden" name="related_staff_id" :value="f.related_staff_id">
        <input type="hidden" name="recalc_sla" :value="recalc ? 1 : 0">

        <div class="lx-detail">
            <div style="display:flex;flex-direction:column;gap:16px;min-width:0">

                {{-- ═══ 1 · LETTER ═══ --}}
                <section class="lx-card lx-sec">
                    <div class="lx-sec-h">
                        <div class="lx-sec-n" :class="{ ok: changedIn(['subject','description','received_date','confidential']) }">1</div>
                        <div><h2>The letter</h2><p>Subject, contents and visibility.</p></div>
                    </div>
                    <div class="lx-fgrid">
                        <div class="lx-span2">
                            <label class="lx-label" for="e-subject"><span>Subject<em>*</em></span><small x-text="f.subject.length + ' / 255'"></small></label>
                            <input id="e-subject" name="subject" type="text" maxlength="255" x-model="f.subject" class="lx-input lx-input-lg @error('subject') is-err @enderror">
                            @error('subject')<p class="lx-err">{{ $message }}</p>@enderror
                        </div>
                        <div class="lx-span2">
                            <label class="lx-label" for="e-desc"><span>Summary / contents</span></label>
                            <textarea id="e-desc" name="description" rows="5" x-model="f.description" class="lx-input"></textarea>
                        </div>
                        <div>
                            <label class="lx-label" for="e-date"><span>{{ $letter->letter_type === 'incoming' ? 'Date received' : 'Letter date' }}<em>*</em></span></label>
                            <input id="e-date" name="received_date" type="date" x-model="f.received_date" max="{{ today()->toDateString() }}" class="lx-input @error('received_date') is-err @enderror">
                            @error('received_date')<p class="lx-err">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <span class="lx-label"><span>Confidentiality</span></span>
                            <div class="lx-switch" :class="{ 'is-on': f.confidential }" role="switch" tabindex="0" :aria-checked="f.confidential"
                                 @click="f.confidential = !f.confidential" @keydown.space.prevent="f.confidential = !f.confidential">
                                <span class="lx-switch-t"></span>
                                <div><b x-text="f.confidential ? 'Confidential' : 'Normal visibility'"></b>
                                    <span x-text="f.confidential ? 'Contents hidden in lists and previews' : 'Visible to letter staff'"></span></div>
                            </div>
                        </div>
                    </div>
                </section>

                {{-- ═══ 2 · SENDER ═══ --}}
                <section class="lx-card lx-sec">
                    <div class="lx-sec-h">
                        <div class="lx-sec-n" :class="{ ok: changedIn(['sender_name','sender_type','sender_phone','sender_email','sender_address']) }">2</div>
                        <div><h2>{{ $letter->letter_type === 'outgoing' ? 'Recipient' : 'Sender' }}</h2><p>Correct contact details here so SMS and email updates reach the right person.</p></div>
                    </div>
                    <div class="lx-fgrid">
                        <div class="lx-span2">
                            <label class="lx-label" for="e-sender"><span>Full name<em>*</em></span></label>
                            <input id="e-sender" name="sender_name" type="text" maxlength="255" x-model="f.sender_name" class="lx-input @error('sender_name') is-err @enderror">
                            @error('sender_name')<p class="lx-err">{{ $message }}</p>@enderror
                        </div>
                        <div class="lx-span2">
                            <span class="lx-label"><span>Sender is a</span></span>
                            <div class="lx-chipset">
                                @foreach($senderTypes as $key => $label)
                                <button type="button" class="lx-cchip" :class="{ 'is-on': f.sender_type === '{{ $key }}' }" @click="f.sender_type = '{{ $key }}'">{{ $label }}</button>
                                @endforeach
                            </div>
                        </div>
                        <div>
                            <label class="lx-label" for="e-phone"><span>Phone</span><small>For SMS updates</small></label>
                            <input id="e-phone" name="sender_phone" type="tel" maxlength="20" x-model="f.sender_phone" class="lx-input @error('sender_phone') is-err @enderror" inputmode="tel">
                            @error('sender_phone')<p class="lx-err">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="lx-label" for="e-email"><span>Email</span><small>For email updates</small></label>
                            <input id="e-email" name="sender_email" type="email" x-model="f.sender_email" class="lx-input @error('sender_email') is-err @enderror">
                            @error('sender_email')<p class="lx-err">{{ $message }}</p>@enderror
                        </div>
                        <div class="lx-span2">
                            <label class="lx-label" for="e-addr"><span>Address</span></label>
                            <input id="e-addr" name="sender_address" type="text" x-model="f.sender_address" class="lx-input">
                        </div>
                    </div>
                </section>

                {{-- ═══ 3 · HANDLING ═══ --}}
                <section class="lx-card lx-sec">
                    <div class="lx-sec-h">
                        <div class="lx-sec-n" :class="{ ok: changedIn(['status','letter_category','priority','assigned_to','notification_method']) }">3</div>
                        <div><h2>Handling</h2><p>Status, category, urgency, owner and sender updates.</p></div>
                    </div>
                    <div style="display:flex;flex-direction:column;gap:16px">
                        <div>
                            <span class="lx-label"><span>Status</span></span>
                            <div class="lx-opts" style="grid-template-columns:repeat(3,1fr);margin-bottom:0">
                                @foreach($statusMeta as $key => $label)
                                @php $ok = in_array($key, $allowedStatuses, true) || $letter->status === $key; @endphp
                                <button type="button" class="lx-opt" :class="{ 'is-on': f.status === '{{ $key }}' }" @click="f.status = '{{ $key }}'" {{ $ok ? '' : 'disabled' }}
                                        title="{{ $ok ? '' : 'Only the head or school admin can set this status' }}">
                                    <span class="lx-dot lx-st-{{ $key }}"></span>{{ $label }}
                                    @if($letter->status === $key)<small>SAVED</small>@elseif(!$ok)<small>🔒</small>@endif
                                </button>
                                @endforeach
                            </div>
                            @error('status')<p class="lx-err">{{ $message }}</p>@enderror
                            <p class="lx-hint" x-show="willNotify" x-cloak>
                                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.4-1.4A2 2 0 0118 14.16V11a6 6 0 00-4-5.66V5a2 2 0 10-4 0v.34C7.67 6.17 6 8.39 6 11v3.16c0 .54-.21 1.06-.6 1.44L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
                                <span x-text="f.sender_name + ' will be notified by ' + notifyLabel + ' when you save.'"></span>
                            </p>
                        </div>

                        <div>
                            <span class="lx-label"><span>Category</span></span>
                            <div class="lx-chipset">
                                @foreach($categories as $key => $label)
                                <button type="button" class="lx-cchip" :class="{ 'is-on': f.letter_category === '{{ $key }}' }" @click="f.letter_category = '{{ $key }}'">
                                    <span class="lx-dot" style="background:{{ $catColors[$key] ?? '#94a3b8' }}"></span>{{ $label }}
                                </button>
                                @endforeach
                            </div>
                        </div>

                        <div>
                            <span class="lx-label"><span>Priority</span></span>
                            <div class="lx-seg" style="display:flex;width:100%;max-width:520px">
                                @foreach(['low' => 'Low', 'normal' => 'Normal', 'high' => 'High', 'urgent' => 'Urgent'] as $key => $label)
                                <button type="button" style="flex:1;justify-content:center" :class="{ 'is-on': f.priority === '{{ $key }}' }" @click="f.priority = '{{ $key }}'">
                                    <span class="lx-dot" style="background:{{ ['low'=>'#94a3b8','normal'=>'#3b82f6','high'=>'#f59e0b','urgent'=>'#ef4444'][$key] }}"></span>{{ $label }}
                                </button>
                                @endforeach
                            </div>
                            <div style="font-size:12.5px;color:var(--lx-muted);margin-top:8px">
                                Reply deadline: <strong style="color:var(--lx-text)">{{ $letter->sla_deadline?->format('D j M, H:i') ?? 'none' }}</strong>
                                <template x-if="deadlineMoves">
                                    <span>
                                        → <strong :style="recalc ? 'color:var(--lx-accent)' : 'text-decoration:line-through;color:var(--lx-faint)'" x-text="newDeadline"></strong>
                                        <label style="display:inline-flex;align-items:center;gap:6px;margin-left:8px;cursor:pointer">
                                            <input type="checkbox" class="lx-check" x-model="recalc"> move deadline
                                        </label>
                                    </span>
                                </template>
                            </div>
                        </div>

                        <div class="lx-fgrid">
                            <div>
                                <label class="lx-label" for="e-assign"><span>Owner</span></label>
                                <select id="e-assign" name="assigned_to" x-model="f.assigned_to" class="lx-select" style="width:100%">
                                    <option value="">Unassigned</option>
                                    @foreach($users as $u)
                                    <option value="{{ $u->id }}">{{ $u->name }}{{ (int) $u->id === (int) auth()->id() ? ' (me)' : '' }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <span class="lx-label"><span>Keep sender updated</span></span>
                                <div class="lx-chipset">
                                    <button type="button" class="lx-cchip" :class="{ 'is-on': f.notification_method === 'none' }" @click="f.notification_method = 'none'">Off</button>
                                    <button type="button" class="lx-cchip" :class="{ 'is-on': f.notification_method === 'sms' }" @click="f.notification_method = 'sms'" :disabled="!f.sender_phone.trim()">SMS</button>
                                    <button type="button" class="lx-cchip" :class="{ 'is-on': f.notification_method === 'email' }" @click="f.notification_method = 'email'" :disabled="!f.sender_email.trim()">Email</button>
                                    <button type="button" class="lx-cchip" :class="{ 'is-on': f.notification_method === 'both' }" @click="f.notification_method = 'both'" :disabled="!f.sender_phone.trim() || !f.sender_email.trim()">Both</button>
                                </div>
                                <p class="lx-err" x-show="notifyBroken" x-cloak x-text="'Needs a ' + (f.notification_method === 'email' ? 'email address' : f.notification_method === 'sms' ? 'phone number' : 'phone and email') + ' — updates will not be sent.'"></p>
                            </div>
                        </div>
                    </div>
                </section>

                {{-- ═══ 4 · LINKS & FILES ═══ --}}
                <section class="lx-card lx-sec">
                    <div class="lx-sec-h">
                        <div class="lx-sec-n" :class="{ ok: changedIn(['related_student_id','related_staff_id']) || files.length }">4</div>
                        <div><h2>Linked records &amp; files</h2><p>Connect a student or staff member, and add more scans.</p></div>
                    </div>
                    <div class="lx-fgrid" style="margin-bottom:16px">
                        <template x-for="p in pickers" :key="p.key">
                            <div class="lx-ac" @click.outside="p.open = false">
                                <label class="lx-label"><span x-text="p.label"></span></label>
                                <input type="text" class="lx-input" autocomplete="off" :placeholder="p.placeholder"
                                       :value="p.open ? p.q : nameOf(p)" @focus="p.open = true; p.q = ''" @input="p.q = $event.target.value"
                                       @keydown.escape="p.open = false; $event.target.blur()">
                                <button type="button" class="lx-ac-clear" x-show="f[p.field] && !p.open" @click="f[p.field] = ''" aria-label="Clear">✕</button>
                                <div class="lx-ac-list" x-show="p.open" x-cloak>
                                    <template x-for="o in options(p)" :key="p.key + o.id">
                                        <button type="button" class="lx-ac-item" @click="f[p.field] = String(o.id); p.open = false; $event.target.closest('.lx-ac').querySelector('input').blur()">
                                            <span class="lx-mini-ava" style="width:26px;height:26px" :style="'background:' + avatarColor(o.n)" x-text="initials(o.n)"></span>
                                            <b x-text="o.n"></b>
                                        </button>
                                    </template>
                                    <div class="lx-ac-head" x-show="!options(p).length" style="text-transform:none;letter-spacing:0">No match</div>
                                </div>
                            </div>
                        </template>
                    </div>

                    @if($letter->attachments->count())
                    <div class="lx-sec-title">Already attached · {{ $letter->attachments->count() }}</div>
                    <div class="lx-flist" style="margin:0 0 14px">
                        @foreach($letter->attachments as $att)
                        @php $ext = strtolower(pathinfo($att->file_name, PATHINFO_EXTENSION)); $url = route('admin.letters.attachment.serve', $att); @endphp
                        <a class="lx-fitem" href="{{ $url }}" target="_blank" rel="noopener" style="text-decoration:none;color:inherit">
                            <div class="lx-file-thumb">
                                @if(in_array($ext, ['jpg','jpeg','png','gif','webp']))<img src="{{ $url }}" alt="{{ $att->file_name }}" loading="lazy">
                                @else<svg fill="none" viewBox="0 0 24 24" stroke="#ef4444" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M7 21h10a2 2 0 002-2V9.41a1 1 0 00-.29-.7l-5.42-5.42a1 1 0 00-.7-.29H7a2 2 0 00-2 2v14a2 2 0 002 2z"/><path d="M8 15h8M8 18h5"/></svg>@endif
                            </div>
                            <div class="lx-file-name">{{ $att->file_name }}</div>
                            <div class="lx-file-type">{{ strtoupper($ext) }} · {{ $att->created_at?->format('j M Y') }}</div>
                        </a>
                        @endforeach
                    </div>
                    @endif

                    @if($letter->attachments->count() < 10)
                    <div class="lx-drop" :class="{ 'is-over': dragging }" @click="$refs.fileInput.click()"
                         @dragover.prevent="dragging = true" @dragleave.prevent="dragging = false" @drop.prevent="dragging = false; addFiles($event.dataTransfer.files)"
                         role="button" tabindex="0" @keydown.enter.prevent="$refs.fileInput.click()">
                        <input type="file" name="attachments[]" multiple accept=".pdf,.jpg,.jpeg,.png" x-ref="fileInput" @change="addFiles($event.target.files)" style="display:none">
                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6"><path stroke-linecap="round" stroke-linejoin="round" d="M7 16a4 4 0 01-.88-7.9A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"/></svg>
                        <b>Add more files</b>
                        <span>PDF, JPG or PNG · 5 MB each · up to {{ min(5, 10 - $letter->attachments->count()) }} more</span>
                    </div>
                    <p class="lx-err" x-show="fileError" x-text="fileError" x-cloak></p>
                    @foreach($errors->get('attachments.*') as $msgs)<p class="lx-err">{{ $msgs[0] }}</p>@endforeach
                    <div class="lx-flist" x-show="files.length" x-cloak>
                        <template x-for="(file, i) in files" :key="file.name + file.size">
                            <div class="lx-fitem">
                                <div class="lx-file-thumb">
                                    <template x-if="previews[i]"><img :src="previews[i]" :alt="file.name"></template>
                                    <template x-if="!previews[i]"><svg fill="none" viewBox="0 0 24 24" stroke="#ef4444" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M7 21h10a2 2 0 002-2V9.41a1 1 0 00-.29-.7l-5.42-5.42a1 1 0 00-.7-.29H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg></template>
                                </div>
                                <div class="lx-file-name" x-text="file.name"></div>
                                <div class="lx-file-type"><span class="tone-green" style="font-weight:700">New</span> · <span x-text="size(file.size)"></span></div>
                                <button type="button" class="lx-fitem-x" @click="removeFile(i)" :aria-label="'Remove ' + file.name">✕</button>
                            </div>
                        </template>
                    </div>
                    @endif
                </section>

                {{-- ═══ 5 · RESPONSE ═══ --}}
                <section class="lx-card lx-sec">
                    <div class="lx-sec-h">
                        <div class="lx-sec-n" :class="{ ok: changedIn(['response_note','body_html']) }">5</div>
                        <div><h2>Response</h2><p>Edits to the response note are kept in the letter's response history.</p></div>
                    </div>
                    <div style="display:flex;flex-direction:column;gap:14px">
                        <div>
                            <label class="lx-label" for="e-note"><span>Response note</span><small>Short outcome recorded with the status</small></label>
                            <textarea id="e-note" name="response_note" rows="3" x-model="f.response_note" class="lx-input"></textarea>
                        </div>
                        <div>
                            <label class="lx-label" for="e-body"><span>Reply letter text</span><small x-text="words(f.body_html) + ' words · used for the reply PDF'"></small></label>
                            <textarea id="e-body" name="body_html" rows="8" x-model="f.body_html" class="lx-input" style="line-height:1.7"></textarea>
                        </div>
                    </div>
                </section>
            </div>

            {{-- ═══ SIDEBAR ═══ --}}
            <aside class="lx-aside">
                <section class="lx-card lx-pad">
                    <div class="lx-card-h">
                        <h3>Changes</h3>
                        <span class="lx-pill" :class="changes.length || files.length ? 'lx-st-under_review' : 'lx-tag'"
                              x-text="(changes.length + files.length) ? (changes.length + files.length) + ' unsaved' : 'No changes'"></span>
                    </div>

                    <template x-if="!changes.length && !files.length">
                        <p style="font-size:12.5px;color:var(--lx-faint);margin:0 0 12px">Edit any field and a summary of what will change appears here.</p>
                    </template>
                    <div style="display:flex;flex-direction:column;gap:8px;margin-bottom:12px" x-show="changes.length || files.length">
                        <template x-for="c in changes" :key="c.key">
                            <div style="font-size:12.5px;border-left:3px solid var(--lx-accent);padding:2px 0 2px 10px">
                                <div style="display:flex;justify-content:space-between;gap:8px">
                                    <strong x-text="c.label"></strong>
                                    <button type="button" class="lx-linkbtn" style="font-size:11.5px;padding:0" @click="revert(c.key)">Undo</button>
                                </div>
                                <div style="color:var(--lx-muted);word-break:break-word">
                                    <span style="text-decoration:line-through;color:var(--lx-faint)" x-text="c.from"></span>
                                    → <span style="color:var(--lx-text)" x-text="c.to"></span>
                                </div>
                            </div>
                        </template>
                        <template x-if="files.length">
                            <div style="font-size:12.5px;border-left:3px solid var(--lx-accent);padding:2px 0 2px 10px">
                                <strong x-text="files.length + ' new file' + (files.length > 1 ? 's' : '')"></strong>
                            </div>
                        </template>
                    </div>

                    <template x-if="willNotify">
                        <div class="lx-alert amber" style="margin-bottom:12px;font-size:12.5px">
                            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.4-1.4A2 2 0 0118 14.16V11a6 6 0 00-4-5.66V5a2 2 0 10-4 0v.34C7.67 6.17 6 8.39 6 11v3.16c0 .54-.21 1.06-.6 1.44L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
                            <span>Saving notifies the sender of the new status.</span>
                        </div>
                    </template>

                    <button type="submit" class="lx-btn lx-btn-primary lx-btn-block" style="height:44px" :disabled="saving || (!changes.length && !files.length)">
                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                        <span x-text="saving ? 'Saving…' : 'Save changes'"></span>
                        <span class="lx-kbd" x-show="!saving">Ctrl S</span>
                    </button>
                    <div class="lx-row2" style="margin-top:8px">
                        <button type="button" class="lx-btn" style="flex:1;justify-content:center" :disabled="!changes.length && !files.length" @click="revertAll()">Discard</button>
                        <a href="{{ route('admin.letters.show', $letter) }}" class="lx-btn" style="flex:1;justify-content:center">Cancel</a>
                    </div>
                </section>

                <section class="lx-card lx-pad">
                    <div class="lx-card-h"><h3>Current record</h3></div>
                    <div class="lx-kv"><span>Status</span><span><span class="lx-pill lx-st-{{ $letter->status }}"><span class="lx-dot"></span>{{ $statusMeta[$letter->status] ?? $letter->status }}</span></span></div>
                    <div class="lx-kv"><span>Reply deadline</span><span>{{ $letter->sla_deadline?->format('j M Y, H:i') ?? 'None' }}</span></div>
                    <div class="lx-kv"><span>Last updated</span><span title="{{ $letter->updated_at?->format('j M Y, H:i') }}">{{ $letter->updated_at?->diffForHumans() }}</span></div>
                    @if($letter->responded_at)
                    <div class="lx-kv"><span>Responded</span><span>{{ $letter->responded_at->format('j M Y') }}</span></div>
                    @endif
                </section>
            </aside>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
function letterEdit() {
    const ORIG     = @json($orig);
    const SLA      = @json($slaHours);
    const STATUS   = @json($statusMeta);
    const CATS     = @json($categories);
    const TYPES    = @json($senderTypes);
    const USERS    = @json($users->pluck('name', 'id'));
    const STUDENTS = @json($students->map(fn ($s) => ['id' => $s->id, 'n' => $s->full_name])->values());
    const STAFF    = @json($staff->map(fn ($s) => ['id' => $s->id, 'n' => $s->full_name])->values());
    const NOTIFY   = { none: 'Off', sms: 'SMS', email: 'Email', both: 'SMS & email' };
    const AVA = ['#0f766e','#1d4ed8','#7c3aed','#be185d','#b45309','#047857','#4338ca','#0e7490','#9333ea','#c2410c'];
    const LABELS = {
        subject: 'Subject', description: 'Summary', received_date: 'Date', confidential: 'Confidential',
        sender_name: 'Sender name', sender_type: 'Sender type', sender_phone: 'Phone', sender_email: 'Email', sender_address: 'Address',
        status: 'Status', letter_category: 'Category', priority: 'Priority', assigned_to: 'Owner', notification_method: 'Sender updates',
        related_student_id: 'Linked student', related_staff_id: 'Linked staff', response_note: 'Response note', body_html: 'Reply letter text',
    };
    const fmtDate = s => s ? new Date(s + 'T00:00:00').toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric' }) : '—';
    const clip = s => { s = String(s || '').replace(/\s+/g, ' ').trim(); return s ? (s.length > 60 ? s.slice(0, 60) + '…' : s) : '(empty)'; };

    return {
        f: @json($initial),
        recalc: true, saving: false,
        files: [], previews: [], dragging: false, fileError: '',
        room: {{ max(0, min(5, 10 - $letter->attachments->count())) }},
        pickers: [
            { key: 'stu', field: 'related_student_id', label: 'Related student', placeholder: 'Search students…', list: STUDENTS, q: '', open: false },
            { key: 'stf', field: 'related_staff_id',   label: 'Related staff',   placeholder: 'Search staff…',    list: STAFF,    q: '', open: false },
        ],

        init() {
            window.addEventListener('beforeunload', e => {
                if (!this.saving && (this.changes.length || this.files.length)) { e.preventDefault(); e.returnValue = ''; }
            });
        },

        // ── Diff ──
        display(key, v) {
            switch (key) {
                case 'status':              return STATUS[v] || v;
                case 'letter_category':     return CATS[v] || v;
                case 'priority':            return v ? v[0].toUpperCase() + v.slice(1) : v;
                case 'assigned_to':         return v ? (USERS[v] || 'User #' + v) : 'Unassigned';
                case 'notification_method': return NOTIFY[v] || v;
                case 'sender_type':         return TYPES[v] || v;
                case 'confidential':        return v ? 'Yes' : 'No';
                case 'received_date':       return fmtDate(v);
                case 'related_student_id':  return v ? ((STUDENTS.find(o => String(o.id) === String(v)) || {}).n || '#' + v) : 'None';
                case 'related_staff_id':    return v ? ((STAFF.find(o => String(o.id) === String(v)) || {}).n || '#' + v) : 'None';
                default:                    return clip(v);
            }
        },
        same(a, b) { return typeof a === 'boolean' ? a === !!b : String(a ?? '').trim() === String(b ?? '').trim(); },
        get changes() {
            return Object.keys(ORIG).filter(k => !this.same(ORIG[k], this.f[k]))
                .map(k => ({ key: k, label: LABELS[k] || k, from: this.display(k, ORIG[k]), to: this.display(k, this.f[k]) }));
        },
        changedIn(keys) { return keys.some(k => !this.same(ORIG[k], this.f[k])); },
        revert(k) { this.f[k] = ORIG[k]; },
        revertAll() {
            Object.keys(ORIG).forEach(k => this.f[k] = ORIG[k]);
            this.previews.forEach(u => u && URL.revokeObjectURL(u));
            this.files = []; this.previews = []; this.syncFiles();
        },

        // ── Smart hints ──
        get willNotify() {
            return this.f.status !== ORIG.status && ['responded', 'approved', 'rejected'].includes(this.f.status) && this.f.notification_method !== 'none';
        },
        get notifyLabel() { return NOTIFY[this.f.notification_method]; },
        get notifyBroken() {
            const p = this.f.sender_phone.trim(), e = this.f.sender_email.trim(), m = this.f.notification_method;
            return (m === 'sms' && !p) || (m === 'email' && !e) || (m === 'both' && (!p || !e));
        },
        get deadlineMoves() { return this.f.priority !== ORIG.priority || this.f.received_date !== ORIG.received_date; },
        get newDeadline() {
            const d = new Date(new Date((this.f.received_date || ORIG.received_date) + 'T00:00:00').getTime() + (SLA[this.f.priority] || 120) * 3600e3);
            return d.toLocaleDateString('en-GB', { weekday: 'short', day: 'numeric', month: 'short' }) + ', ' + d.toLocaleTimeString('en-GB', { hour: '2-digit', minute: '2-digit' });
        },

        // ── Pickers & helpers ──
        initials(n) { return String(n || '?').trim().split(/\s+/).slice(0, 2).map(w => w[0]).join('').toUpperCase(); },
        avatarColor(n) { let h = 0; for (const ch of String(n || '')) h = (h * 31 + ch.charCodeAt(0)) >>> 0; return AVA[h % AVA.length]; },
        words(s) { return (String(s || '').trim().match(/\S+/g) || []).length; },
        size(b) { return b < 1048576 ? Math.max(1, Math.round(b / 1024)) + ' KB' : (b / 1048576).toFixed(1) + ' MB'; },
        nameOf(p) { const id = this.f[p.field]; return id ? ((p.list.find(o => String(o.id) === String(id)) || {}).n || '') : ''; },
        options(p) {
            const terms = (p.q || '').trim().toLowerCase().split(/\s+/).filter(Boolean);
            return p.list.filter(o => terms.every(t => o.n.toLowerCase().includes(t))).slice(0, 25);
        },

        // ── Files ──
        addFiles(list) {
            this.fileError = '';
            const ok = ['application/pdf', 'image/jpeg', 'image/png'];
            const seen = new Set(this.files.map(f => f.name + f.size));
            for (const file of Array.from(list || [])) {
                if (!ok.includes(file.type)) { this.fileError = `“${file.name}” isn't a PDF, JPG or PNG.`; continue; }
                if (file.size > 5 * 1048576) { this.fileError = `“${file.name}” is larger than 5 MB.`; continue; }
                if (seen.has(file.name + file.size)) continue;
                if (this.files.length >= this.room) { this.fileError = `You can add ${this.room} more file${this.room === 1 ? '' : 's'}.`; break; }
                seen.add(file.name + file.size);
                this.files.push(file);
                this.previews.push(file.type.startsWith('image/') ? URL.createObjectURL(file) : null);
            }
            this.syncFiles();
        },
        removeFile(i) {
            if (this.previews[i]) URL.revokeObjectURL(this.previews[i]);
            this.files.splice(i, 1); this.previews.splice(i, 1); this.fileError = '';
            this.syncFiles();
        },
        syncFiles() {
            if (!this.$refs.fileInput) return;
            const dt = new DataTransfer();
            this.files.forEach(f => dt.items.add(f));
            this.$refs.fileInput.files = dt.files;
        },

        // ── Submit ──
        submit() { if (this.changes.length || this.files.length) this.$refs.form.requestSubmit(); },
        async onSubmit(e) {
            if (this.saving) { e.preventDefault(); return; }
            if (!this.f.subject.trim() || !this.f.sender_name.trim() || !this.f.received_date) {
                e.preventDefault();
                window._toast?.('Subject, sender name and date are required.', 'warning');
                return;
            }
            if (this.willNotify && !e.target.dataset.confirmed) {
                e.preventDefault();
                const ok = window._showModal
                    ? await window._showModal({ title: 'Save and notify?', text: `${this.f.sender_name} will be notified by ${this.notifyLabel} that the letter is now ${STATUS[this.f.status]}.`, confirmText: 'Save & notify' })
                    : confirm('The sender will be notified. Continue?');
                if (!ok) return;
                e.target.dataset.confirmed = '1';
                this.saving = true;
                e.target.submit();
                return;
            }
            this.saving = true;
        },
    };
}
</script>
@endpush
