@extends('layouts.app')
@section('page_title', 'Log Letter')

@section('breadcrumb')
    <a href="{{ route('admin.letters.index') }}" class="hover:text-primary-600">Letters</a>
    <span class="mx-2">/</span><span>Log Letter</span>
@endsection

@include('admin.letters._styles')

@php
    $categories  = \App\Models\Letter::categories();
    $senderTypes = \App\Models\Letter::senderTypes();
    $slaService  = app(\App\Services\LetterSlaService::class);
    $slaHours    = collect(['low', 'normal', 'high', 'urgent'])->mapWithKeys(fn ($p) => [
        $p => (int) now()->startOfDay()->diffInHours($slaService->calculateDeadline($p, now()->startOfDay())),
    ]);
    $catColors = ['complaint'=>'#e11d48','inquiry'=>'#0284c7','request'=>'#7c3aed','notification'=>'#0891b2','disciplinary'=>'#ea580c','financial'=>'#059669','academic'=>'#2563eb','administrative'=>'#64748b','other'=>'#94a3b8'];
    $initial = [
        'letter_type'         => old('letter_type', 'incoming'),
        'received_date'       => old('received_date', today()->toDateString()),
        'subject'             => old('subject', ''),
        'description'         => old('description', ''),
        'letter_category'     => old('letter_category', ''),
        'priority'            => old('priority', 'normal'),
        'assigned_to'         => (string) old('assigned_to', ''),
        'notification_method' => old('notification_method', 'none'),
        'confidential'        => (bool) old('confidential', false),
        'sender_name'         => old('sender_name', ''),
        'sender_type'         => old('sender_type', 'parent'),
        'sender_phone'        => old('sender_phone', ''),
        'sender_email'        => old('sender_email', ''),
        'sender_address'      => old('sender_address', ''),
        'related_student_id'  => (string) old('related_student_id', ''),
        'related_staff_id'    => (string) old('related_staff_id', ''),
        'duplicate_of_id'     => (string) old('duplicate_of_id', ''),
        'after'               => old('after', 'view'),
    ];
    $types = [
        'incoming' => ['Incoming', 'Received from a parent, body or person', 'M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-4l-2 3h-4l-2-3H4'],
        'outgoing' => ['Outgoing', 'Sent out by the school', 'M12 19l9 2-9-18-9 18 9-2zm0 0v-8'],
        'internal' => ['Internal', 'Memo between staff or departments', 'M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.42-4.03 8-9 8a9.86 9.86 0 01-4.26-.95L3 20l1.4-3.72C3.51 15.04 3 13.57 3 12c0-4.42 4.03-8 9-8s9 3.58 9 8z'],
    ];
@endphp

@section('content')
<div class="lx" x-data="letterForm()" @keydown.window.ctrl.enter.prevent="submit()" @keydown.window.meta.enter.prevent="submit()">

    <a href="{{ route('admin.letters.index') }}" class="lx-back">
        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 18l-6-6 6-6"/></svg>
        All letters
    </a>

    <header class="lx-head" style="margin-bottom:16px">
        <div>
            <div class="lx-eyebrow">Correspondence desk</div>
            <h1 class="lx-title">Log a letter</h1>
            <div class="lx-summary">Will be filed as <span class="lx-ref" style="color:var(--lx-text);font-size:13px">{{ $nextRef }}</span> · deadlines, routing and sender receipts are handled automatically.</div>
        </div>
    </header>

    {{-- Draft restore --}}
    <div class="lx-smart" x-show="draft" x-cloak style="margin:0 0 16px">
        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        <span>You have an unsaved draft<span x-show="draft && draft.f.subject">: “<strong x-text="draft && draft.f.subject"></strong>”</span> from <span x-text="draft && draft.when"></span>.</span>
        <span class="lx-smart-act">
            <button type="button" @click="discardDraft()">Discard</button>
            <button type="button" class="go" @click="restoreDraft()">Restore</button>
        </span>
    </div>

    @if($errors->any())
    <div class="lx-errbox" role="alert">
        <strong>Please fix {{ $errors->count() === 1 ? 'this problem' : 'these ' . $errors->count() . ' problems' }}:</strong>
        <ul>@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        @if(collect($errors->keys())->contains(fn ($k) => str_starts_with($k, 'attachments')))
        <div style="margin-top:6px">Files can't be kept after an error — please attach them again.</div>
        @endif
    </div>
    @endif

    <form id="letter-form" x-ref="form" method="POST" action="{{ route('admin.letters.store') }}" enctype="multipart/form-data" @submit="onSubmit($event)" novalidate>
        @csrf
        {{-- Values driven by custom controls --}}
        <input type="hidden" name="letter_type" :value="f.letter_type">
        <input type="hidden" name="letter_category" :value="f.letter_category">
        <input type="hidden" name="priority" :value="f.priority">
        <input type="hidden" name="notification_method" :value="f.notification_method">
        <input type="hidden" name="sender_type" :value="f.sender_type">
        <input type="hidden" name="confidential" :value="f.confidential ? 1 : 0">
        <input type="hidden" name="related_student_id" :value="f.related_student_id">
        <input type="hidden" name="related_staff_id" :value="f.related_staff_id">
        <input type="hidden" name="duplicate_of_id" :value="f.duplicate_of_id">
        <input type="hidden" name="after" :value="f.after">

        <div class="lx-detail">
            <div style="display:flex;flex-direction:column;gap:16px;min-width:0">

                {{-- ═══ 1 · THE LETTER ═══ --}}
                <section class="lx-card lx-sec">
                    <div class="lx-sec-h">
                        <div class="lx-sec-n" :class="{ ok: f.subject.trim() }">1</div>
                        <div><h2>The letter</h2><p>What it is and what it's about.</p></div>
                    </div>

                    <div class="lx-types" role="radiogroup" aria-label="Letter type">
                        @foreach($types as $key => [$label, $hint, $icon])
                        <button type="button" class="lx-type" role="radio" :aria-checked="f.letter_type === '{{ $key }}'"
                                :class="{ 'is-on': f.letter_type === '{{ $key }}' }" @click="f.letter_type = '{{ $key }}'">
                            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}"/></svg>
                            <div><b>{{ $label }}</b><span>{{ $hint }}</span></div>
                        </button>
                        @endforeach
                    </div>

                    <div class="lx-fgrid">
                        <div class="lx-span2">
                            <label class="lx-label" for="f-subject">
                                <span>Subject<em>*</em></span>
                                <small x-text="f.subject.length + ' / 255'"></small>
                            </label>
                            <input id="f-subject" name="subject" type="text" maxlength="255" x-model="f.subject" x-ref="subject"
                                   @input.debounce.600ms="classify()" autocomplete="off"
                                   class="lx-input lx-input-lg @error('subject') is-err @enderror"
                                   placeholder="e.g. Request for transfer to Science class">
                            @error('subject')<p class="lx-err">{{ $message }}</p>@enderror
                        </div>

                        <div class="lx-span2">
                            <label class="lx-label" for="f-desc"><span>Summary / contents</span><small>Helps auto-detect the category</small></label>
                            <textarea id="f-desc" name="description" rows="4" x-model="f.description" @input.debounce.800ms="classify()"
                                      class="lx-input" placeholder="Key points of the letter, what the sender is asking for…"></textarea>

                            <div class="lx-smart" x-show="hint && hint.category && (hint.category !== f.letter_category || hint.priority !== f.priority)" x-cloak>
                                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9.66 17h4.67M12 3v1m6.36 1.64l-.7.7M21 12h-1M4 12H3m3.34-5.66l-.7-.7m2.83 9.9a5 5 0 117.07 0l-.55.55A3.37 3.37 0 0014 18.47V19a2 2 0 11-4 0v-.53c0-.9-.36-1.75-.99-2.39l-.55-.55z"/></svg>
                                <span>Looks like <strong x-text="categories[hint.category] || hint.category"></strong> · <strong style="text-transform:capitalize" x-text="hint.priority"></strong> priority
                                    <span x-show="hint.confidence" style="color:var(--lx-faint)" x-text="'(' + hint.confidence + '% sure)'"></span></span>
                                <span class="lx-smart-act">
                                    <button type="button" @click="hint = null">Dismiss</button>
                                    <button type="button" class="go" @click="applyHint()">Apply</button>
                                </span>
                            </div>
                        </div>

                        <div>
                            <label class="lx-label" for="f-date"><span x-text="f.letter_type === 'incoming' ? 'Date received' : 'Letter date'"></span><em style="margin-right:auto">*</em></label>
                            <input id="f-date" name="received_date" type="date" x-model="f.received_date" max="{{ today()->toDateString() }}"
                                   class="lx-input @error('received_date') is-err @enderror">
                            <div class="lx-quick">
                                <button type="button" :class="{ 'is-on': f.received_date === dayISO(0) }" @click="f.received_date = dayISO(0)">Today</button>
                                <button type="button" :class="{ 'is-on': f.received_date === dayISO(1) }" @click="f.received_date = dayISO(1)">Yesterday</button>
                                <button type="button" :class="{ 'is-on': f.received_date === dayISO(2) }" @click="f.received_date = dayISO(2)">2 days ago</button>
                            </div>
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
                        <div class="lx-sec-n" :class="{ ok: f.sender_name.trim() }">2</div>
                        <div><h2 x-text="f.letter_type === 'outgoing' ? 'Recipient' : 'Sender'"></h2>
                            <p x-text="f.letter_type === 'outgoing' ? 'Who the school is writing to.' : 'Who wrote it and how to reach them.'"></p></div>
                    </div>

                    <div class="lx-fgrid">
                        <div class="lx-span2 lx-ac" @click.outside="acOpen = false">
                            <label class="lx-label" for="f-sender"><span>Full name<em>*</em></span><small>Start typing to reuse a previous sender</small></label>
                            <input id="f-sender" name="sender_name" type="text" maxlength="255" x-model="f.sender_name" autocomplete="off"
                                   @focus="acOpen = true" @input="acOpen = true; acIndex = 0" @input.debounce.700ms="matchSender()"
                                   @keydown.down.prevent="acIndex = Math.min(acIndex + 1, senderMatches.length - 1)"
                                   @keydown.up.prevent="acIndex = Math.max(acIndex - 1, 0)"
                                   @keydown.enter="if (acOpen && senderMatches.length) { $event.preventDefault(); useSender(senderMatches[acIndex]); }"
                                   @keydown.escape="acOpen = false"
                                   class="lx-input @error('sender_name') is-err @enderror" placeholder="e.g. Mrs Ama Mensah">
                            <div class="lx-ac-list" x-show="acOpen && senderMatches.length" x-cloak>
                                <div class="lx-ac-head">Previous senders</div>
                                <template x-for="(s, i) in senderMatches" :key="s.name">
                                    <button type="button" class="lx-ac-item" :class="{ 'is-hl': i === acIndex }" @mouseenter="acIndex = i" @click="useSender(s)">
                                        <span class="lx-mini-ava" style="width:30px;height:30px" :style="'background:' + avatarColor(s.name)" x-text="initials(s.name)"></span>
                                        <div style="min-width:0">
                                            <b x-text="s.name"></b>
                                            <span x-text="[senderTypes[s.type], s.phone, s.email, s.last ? 'last ' + s.last : ''].filter(Boolean).join(' · ')"></span>
                                        </div>
                                    </button>
                                </template>
                            </div>
                            @error('sender_name')<p class="lx-err">{{ $message }}</p>@enderror

                            <div class="lx-smart teal" x-show="match && match.name && !linked(match)" x-cloak>
                                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13.83 10.17a4 4 0 00-5.66 0l-4 4a4 4 0 105.66 5.66l1.1-1.1m-.76-4.9a4 4 0 005.66 0l4-4a4 4 0 00-5.66-5.66l-1.1 1.1"/></svg>
                                <span>Matches <span x-text="match && match.type"></span> record <strong x-text="match && match.name"></strong>. Link this letter to it?</span>
                                <span class="lx-smart-act">
                                    <button type="button" @click="match = null">No</button>
                                    <button type="button" class="go" @click="linkMatch()">Link</button>
                                </span>
                            </div>
                        </div>

                        <div class="lx-span2">
                            <span class="lx-label"><span>Sender is a<em>*</em></span></span>
                            <div class="lx-chipset" role="radiogroup" aria-label="Sender type">
                                @foreach($senderTypes as $key => $label)
                                <button type="button" class="lx-cchip" :class="{ 'is-on': f.sender_type === '{{ $key }}' }" @click="f.sender_type = '{{ $key }}'">{{ $label }}</button>
                                @endforeach
                            </div>
                            @error('sender_type')<p class="lx-err">{{ $message }}</p>@enderror
                        </div>

                        <div>
                            <label class="lx-label" for="f-phone"><span>Phone</span><small>For SMS updates</small></label>
                            <input id="f-phone" name="sender_phone" type="tel" maxlength="20" x-model="f.sender_phone" @input.debounce.800ms="checkDuplicate()"
                                   class="lx-input @error('sender_phone') is-err @enderror" placeholder="024 412 3456" inputmode="tel">
                            @error('sender_phone')<p class="lx-err">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="lx-label" for="f-email"><span>Email</span><small>For email updates</small></label>
                            <input id="f-email" name="sender_email" type="email" x-model="f.sender_email" @input.debounce.800ms="checkDuplicate()"
                                   class="lx-input @error('sender_email') is-err @enderror" placeholder="name@example.com">
                            @error('sender_email')<p class="lx-err">{{ $message }}</p>@enderror
                        </div>
                        <div class="lx-span2">
                            <label class="lx-label" for="f-addr"><span>Address</span><small>Optional — printed on reply letters</small></label>
                            <input id="f-addr" name="sender_address" type="text" x-model="f.sender_address" class="lx-input" placeholder="Postal or physical address">
                        </div>
                    </div>

                    <div class="lx-smart amber" x-show="dup" x-cloak>
                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>
                        <span x-show="!f.duplicate_of_id">This sender wrote recently: <strong x-text="dup && dup.reference_number"></strong> — “<span x-text="dup && dup.subject"></span>” (<span x-text="dup && dup.received"></span>, <span x-text="dup && dup.status"></span>).</span>
                        <span x-show="f.duplicate_of_id">Will be marked as a follow-up / duplicate of <strong x-text="dup && dup.reference_number"></strong>.</span>
                        <span class="lx-smart-act">
                            <a :href="dup && dup.url" target="_blank" rel="noopener">View</a>
                            <button type="button" class="go" x-show="!f.duplicate_of_id" @click="f.duplicate_of_id = String(dup.id)">Mark as follow-up</button>
                            <button type="button" x-show="f.duplicate_of_id" @click="f.duplicate_of_id = ''">Undo</button>
                        </span>
                    </div>
                </section>

                {{-- ═══ 3 · HANDLING ═══ --}}
                <section class="lx-card lx-sec">
                    <div class="lx-sec-h">
                        <div class="lx-sec-n ok">3</div>
                        <div><h2>Handling</h2><p>Category, urgency, owner and how the sender is kept informed.</p></div>
                    </div>

                    <div style="display:flex;flex-direction:column;gap:16px">
                        <div>
                            <span class="lx-label"><span>Category</span><small x-show="!f.letter_category && hint && hint.category">Auto-detect will choose <strong x-text="categories[hint.category]"></strong></small></span>
                            <div class="lx-chipset">
                                <button type="button" class="lx-cchip" :class="{ 'is-on': !f.letter_category }" @click="f.letter_category = ''">
                                    <svg width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>Auto-detect
                                </button>
                                @foreach($categories as $key => $label)
                                <button type="button" class="lx-cchip" :class="{ 'is-on': f.letter_category === '{{ $key }}' }" @click="f.letter_category = '{{ $key }}'">
                                    <span class="lx-dot" style="background:{{ $catColors[$key] ?? '#94a3b8' }}"></span>{{ $label }}
                                </button>
                                @endforeach
                            </div>
                        </div>

                        <div>
                            <span class="lx-label"><span>Priority<em>*</em></span><small>Sets the reply deadline</small></span>
                            <div class="lx-seg" style="display:flex;width:100%;max-width:520px">
                                @foreach(['low' => 'Low', 'normal' => 'Normal', 'high' => 'High', 'urgent' => 'Urgent'] as $key => $label)
                                <button type="button" style="flex:1;justify-content:center" :class="{ 'is-on': f.priority === '{{ $key }}' }" @click="f.priority = '{{ $key }}'">
                                    <span class="lx-dot" style="background:{{ ['low'=>'#94a3b8','normal'=>'#3b82f6','high'=>'#f59e0b','urgent'=>'#ef4444'][$key] }}"></span>{{ $label }}
                                </button>
                                @endforeach
                            </div>
                            <p style="font-size:12px;color:var(--lx-muted);margin:8px 0 0">
                                Reply due by <strong style="color:var(--lx-text)" x-text="deadlineLabel"></strong>
                                <span x-text="'(' + slaText + ' after the letter date)'"></span>
                            </p>
                        </div>

                        <div class="lx-fgrid">
                            <div>
                                <label class="lx-label" for="f-assign"><span>Owner</span></label>
                                <select id="f-assign" name="assigned_to" x-model="f.assigned_to" class="lx-select" style="width:100%">
                                    <option value="">Auto (routing rules decide)</option>
                                    @foreach($users as $u)
                                    <option value="{{ $u->id }}">{{ $u->name }}{{ (int) $u->id === (int) auth()->id() ? ' (me)' : '' }}</option>
                                    @endforeach
                                </select>
                                <div class="lx-quick">
                                    <button type="button" :class="{ 'is-on': f.assigned_to === '{{ auth()->id() }}' }" @click="f.assigned_to = '{{ auth()->id() }}'">Assign to me</button>
                                </div>
                            </div>
                            <div>
                                <span class="lx-label"><span>Keep sender updated</span></span>
                                <div class="lx-chipset">
                                    <button type="button" class="lx-cchip" :class="{ 'is-on': f.notification_method === 'none' }" @click="setNotify('none')">Off</button>
                                    <button type="button" class="lx-cchip" :class="{ 'is-on': f.notification_method === 'sms' }" @click="setNotify('sms')" :disabled="!f.sender_phone.trim()" :title="f.sender_phone.trim() ? '' : 'Add a phone number first'">SMS</button>
                                    <button type="button" class="lx-cchip" :class="{ 'is-on': f.notification_method === 'email' }" @click="setNotify('email')" :disabled="!f.sender_email.trim()" :title="f.sender_email.trim() ? '' : 'Add an email first'">Email</button>
                                    <button type="button" class="lx-cchip" :class="{ 'is-on': f.notification_method === 'both' }" @click="setNotify('both')" :disabled="!f.sender_phone.trim() || !f.sender_email.trim()">Both</button>
                                </div>
                                <p style="font-size:11.5px;color:var(--lx-faint);margin:6px 0 0" x-text="notifyHint"></p>
                            </div>
                        </div>
                    </div>
                </section>

                {{-- ═══ 4 · LINKS & FILES ═══ --}}
                <section class="lx-card lx-sec">
                    <div class="lx-sec-h">
                        <div class="lx-sec-n" :class="{ ok: files.length || f.related_student_id || f.related_staff_id }">4</div>
                        <div><h2>Linked records &amp; scans</h2><p>Optional — connect the letter to a student or staff member and attach the scanned copy.</p></div>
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

                    <div class="lx-drop" :class="{ 'is-over': dragging }" @click="$refs.fileInput.click()"
                         @dragover.prevent="dragging = true" @dragleave.prevent="dragging = false" @drop.prevent="onDrop($event)"
                         role="button" tabindex="0" @keydown.enter.prevent="$refs.fileInput.click()">
                        <input type="file" name="attachments[]" multiple accept=".pdf,.jpg,.jpeg,.png" x-ref="fileInput" @change="addFiles($event.target.files)" style="display:none">
                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6"><path stroke-linecap="round" stroke-linejoin="round" d="M7 16a4 4 0 01-.88-7.9A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"/></svg>
                        <b>Drop the scanned letter here, or click to browse</b>
                        <span>PDF, JPG or PNG · up to 5 files · 5 MB each</span>
                    </div>
                    <p class="lx-err" x-show="fileError" x-text="fileError" x-cloak></p>
                    @error('attachments')<p class="lx-err">{{ $message }}</p>@enderror
                    @foreach($errors->get('attachments.*') as $msgs)<p class="lx-err">{{ $msgs[0] }}</p>@endforeach

                    <div class="lx-flist" x-show="files.length" x-cloak>
                        <template x-for="(file, i) in files" :key="file.name + file.size">
                            <div class="lx-fitem">
                                <div class="lx-file-thumb">
                                    <template x-if="previews[i]"><img :src="previews[i]" :alt="file.name"></template>
                                    <template x-if="!previews[i]"><svg fill="none" viewBox="0 0 24 24" stroke="#ef4444" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M7 21h10a2 2 0 002-2V9.41a1 1 0 00-.29-.7l-5.42-5.42a1 1 0 00-.7-.29H7a2 2 0 00-2 2v14a2 2 0 002 2z"/><path d="M8 15h8M8 18h5"/></svg></template>
                                </div>
                                <div class="lx-file-name" x-text="file.name"></div>
                                <div class="lx-file-type" x-text="size(file.size)"></div>
                                <button type="button" class="lx-fitem-x" @click="removeFile(i)" :aria-label="'Remove ' + file.name">✕</button>
                            </div>
                        </template>
                    </div>
                </section>
            </div>

            {{-- ═══ SIDEBAR ═══ --}}
            <aside class="lx-aside">
                <section class="lx-card lx-pad">
                    <div class="lx-card-h"><h3>Preview</h3><span class="lx-ref">{{ $nextRef }}</span></div>
                    <div class="lx-preview-card">
                        <div style="display:flex;gap:5px;flex-wrap:wrap;margin-bottom:8px">
                            <span class="lx-pill lx-st-received"><span class="lx-dot"></span>Received</span>
                            <template x-if="f.priority === 'urgent' || f.priority === 'high'"><span class="lx-pill" :class="'lx-pr-' + f.priority" style="text-transform:capitalize" x-text="f.priority"></span></template>
                            <span class="lx-pill lx-tag" x-text="f.letter_category ? categories[f.letter_category] : (hint && hint.category ? categories[hint.category] + ' (auto)' : 'Auto-detect')"></span>
                            <template x-if="f.confidential"><span class="lx-pill lx-conf">Confidential</span></template>
                        </div>
                        <div style="font-size:14px;font-weight:700;line-height:1.35;word-break:break-word" x-text="f.subject || 'Subject will appear here'" :style="f.subject ? '' : 'color:var(--lx-faint)'"></div>
                        <div style="display:flex;align-items:center;gap:8px;margin-top:10px">
                            <span class="lx-mini-ava" :style="f.sender_name ? 'background:' + avatarColor(f.sender_name) : ''" :class="{ empty: !f.sender_name }" x-text="f.sender_name ? initials(f.sender_name) : '?'"></span>
                            <div style="font-size:12px;min-width:0">
                                <div style="font-weight:650;color:var(--lx-text)" x-text="f.sender_name || 'Sender'"></div>
                                <div style="color:var(--lx-muted)" x-text="senderTypes[f.sender_type]"></div>
                            </div>
                        </div>
                        <div style="font-size:12px;color:var(--lx-muted);margin-top:10px;padding-top:10px;border-top:1px solid var(--lx-border-soft)">
                            Reply due <strong style="color:var(--lx-text)" x-text="deadlineLabel"></strong>
                            <span x-show="files.length" x-text="' · ' + files.length + ' file' + (files.length > 1 ? 's' : '')"></span>
                        </div>
                    </div>

                    <template x-if="LCFG.receipt && f.letter_type === 'incoming' && ['sms','both'].includes(f.notification_method) && f.sender_phone.trim()">
                        <div style="margin-top:14px">
                            <div class="lx-sec-title">SMS the sender will receive</div>
                            <div class="lx-sms" x-text="smsText"></div>
                            <div class="lx-sms-meta"><span x-text="'To ' + f.sender_phone"></span><span x-text="smsText.length + ' chars · ' + Math.ceil(smsText.length / 160) + ' SMS'"></span></div>
                        </div>
                    </template>
                    <template x-if="LCFG.receipt && f.letter_type === 'incoming' && ['email','both'].includes(f.notification_method) && f.sender_email.trim()">
                        <p style="font-size:12px;color:var(--lx-muted);margin:10px 0 0">A receipt email will also go to <strong x-text="f.sender_email"></strong>.</p>
                    </template>
                </section>

                <section class="lx-card lx-pad">
                    <div class="lx-card-h"><h3>Ready to file</h3><span style="font-size:12px;font-weight:700;color:var(--lx-accent)" x-text="progress + '%'"></span></div>
                    <div class="lx-progress"><span :style="'width:' + progress + '%'"></span></div>
                    <template x-for="c in checklist" :key="c.t">
                        <div class="lx-check-row" :class="{ ok: c.ok }"><i>✓</i><span x-text="c.t"></span><span x-show="!c.req" style="margin-left:auto;font-size:11px;color:var(--lx-faint)">optional</span></div>
                    </template>

                    <div class="lx-after" role="radiogroup" aria-label="After saving">
                        <div class="lx-sec-title" style="margin:6px 0 2px">After saving</div>
                        <label><input type="radio" value="view" x-model="f.after"> Open the new letter</label>
                        <label><input type="radio" value="another" x-model="f.after"> Log another letter</label>
                        <label><input type="radio" value="index" x-model="f.after"> Go back to the desk</label>
                    </div>

                    <button type="submit" class="lx-btn lx-btn-primary lx-btn-block" style="height:44px" :disabled="saving">
                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                        <span x-text="saving ? 'Saving…' : 'Log letter'"></span>
                        <span class="lx-kbd" x-show="!saving">Ctrl ↵</span>
                    </button>
                    <a href="{{ route('admin.letters.index') }}" class="lx-btn lx-btn-block" style="margin-top:8px">Cancel</a>
                </section>
            </aside>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
function letterForm() {
    const CSRF     = document.querySelector('meta[name=csrf-token]')?.content;
    const SLA      = @json($slaHours);
    const SCHOOL   = @json(current_school()?->name ?? config('app.name'));
    const NEXT_REF = @json($nextRef);
    const LCFG     = @json(['receipt' => \App\Services\LetterSettings::for()->receiptEnabled(), 'auto' => \App\Services\LetterSettings::for()->autoNotify(), 'tpl' => \App\Services\LetterSettings::for()->receiptTemplate()]);
    const HAS_OLD  = @json(count(session()->getOldInput()) > 0);
    const DRAFT_KEY = 'lx_letter_draft_{{ auth()->id() }}';
    const AVA = ['#0f766e','#1d4ed8','#7c3aed','#be185d','#b45309','#047857','#4338ca','#0e7490','#9333ea','#c2410c'];
    const STUDENTS = @json($students->map(fn ($s) => ['id' => $s->id, 'n' => $s->full_name])->values());
    const STAFF    = @json($staff->map(fn ($s) => ['id' => $s->id, 'n' => $s->full_name])->values());
    const SENDERS  = @json($recentSenders);

    return {
        LCFG,
        f: @json($initial),
        categories: @json($categories),
        senderTypes: @json($senderTypes),
        hint: null, match: null, dup: null,
        acOpen: false, acIndex: 0,
        files: [], previews: [], dragging: false, fileError: '',
        notifyTouched: @json(old('notification_method') !== null),
        saving: false, draft: null,
        pickers: [
            { key: 'stu', field: 'related_student_id', label: 'Related student', placeholder: 'Search students…', list: STUDENTS, q: '', open: false },
            { key: 'stf', field: 'related_staff_id',   label: 'Related staff',   placeholder: 'Search staff…',    list: STAFF,    q: '', open: false },
        ],

        init() {
            // Offer a saved draft unless we're back from a validation error
            if (!HAS_OLD) {
                try {
                    const d = JSON.parse(localStorage.getItem(DRAFT_KEY) || 'null');
                    if (d && d.f && (d.f.subject || d.f.sender_name || d.f.description)) this.draft = d;
                } catch (e) {}
            }
            let t;
            this.$watch('f', () => {
                clearTimeout(t);
                t = setTimeout(() => {
                    if (this.saving || !(this.f.subject || this.f.sender_name || this.f.description)) return;
                    try { localStorage.setItem(DRAFT_KEY, JSON.stringify({ f: this.f, when: new Date().toLocaleString('en-GB', { day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' }) })); } catch (e) {}
                }, 800);
            });
            // Suggest SMS/email receipts as soon as contact details exist, until the user picks one
            this.$watch('f.sender_phone', () => this.autoNotify());
            this.$watch('f.sender_email', () => this.autoNotify());
            if (this.f.subject.length >= 5) this.classify();
            if (!HAS_OLD) this.$nextTick(() => this.$refs.subject.focus());
        },

        // ── Derived ──
        get deadline() {
            const d = new Date((this.f.received_date || this.dayISO(0)) + 'T00:00:00');
            return new Date(d.getTime() + (SLA[this.f.priority] || 120) * 3600e3);
        },
        get deadlineLabel() {
            return this.deadline.toLocaleDateString('en-GB', { weekday: 'short', day: 'numeric', month: 'short' })
                 + ', ' + this.deadline.toLocaleTimeString('en-GB', { hour: '2-digit', minute: '2-digit' });
        },
        get slaText() { const h = SLA[this.f.priority] || 120; return h % 24 ? h + ' hours' : (h / 24) + (h === 24 ? ' day' : ' days'); },
        get smsText() {
            const subj = this.f.subject.length > 60 ? this.f.subject.slice(0, 60) + '...' : (this.f.subject || '…');
            const v = { school: SCHOOL, subject: subj, ref: NEXT_REF, sender: this.f.sender_name || '…' };
            return LCFG.tpl.replace(/\{([a-z]+)\}/g, (m, k) => (k in v ? v[k] : m)).replace(/[ \t]{2,}/g, ' ').trim();
        },
        get notifyHint() {
            if (this.f.letter_type !== 'incoming') return 'Receipts are only sent for incoming letters; status updates still follow this setting.';
            return {
                none:  'The sender will not be notified.',
                sms:   'Sends a receipt now and an SMS when it is responded to, approved or rejected.',
                email: 'Sends a receipt email now and updates on decisions.',
                both:  'Sends SMS and email receipts now and on decisions.',
            }[this.f.notification_method];
        },
        get senderMatches() {
            const q = this.f.sender_name.trim().toLowerCase();
            if (!q) return SENDERS.slice(0, 6);
            const starts = [], contains = [];
            for (const s of SENDERS) {
                const n = s.name.toLowerCase();
                if (n === q) continue;
                if (n.startsWith(q) || n.split(/\s+/).some(w => w.startsWith(q))) starts.push(s);
                else if (n.includes(q)) contains.push(s);
            }
            return starts.concat(contains).slice(0, 6);
        },
        get checklist() {
            const f = this.f;
            return [
                { t: 'Subject', ok: !!f.subject.trim(), req: true },
                { t: (f.letter_type === 'outgoing' ? 'Recipient' : 'Sender') + ' name', ok: !!f.sender_name.trim(), req: true },
                { t: 'Date', ok: !!f.received_date, req: true },
                { t: 'Phone or email', ok: !!(f.sender_phone.trim() || f.sender_email.trim()), req: false },
                { t: 'Summary', ok: !!f.description.trim(), req: false },
                { t: 'Scanned copy', ok: this.files.length > 0, req: false },
            ];
        },
        get progress() {
            const c = this.checklist, req = c.filter(x => x.req), opt = c.filter(x => !x.req);
            return Math.round(req.filter(x => x.ok).length / req.length * 70 + opt.filter(x => x.ok).length / opt.length * 30);
        },

        // ── Helpers ──
        dayISO(back) { const d = new Date(); d.setDate(d.getDate() - back); return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0'); },
        initials(n) { return String(n || '?').trim().split(/\s+/).slice(0, 2).map(w => w[0]).join('').toUpperCase(); },
        avatarColor(n) { let h = 0; for (const ch of String(n || '')) h = (h * 31 + ch.charCodeAt(0)) >>> 0; return AVA[h % AVA.length]; },
        size(b) { return b < 1024 ? b + ' B' : b < 1048576 ? (b / 1024).toFixed(0) + ' KB' : (b / 1048576).toFixed(1) + ' MB'; },
        nameOf(p) { const id = this.f[p.field]; return id ? ((p.list.find(o => String(o.id) === String(id)) || {}).n || '') : ''; },
        options(p) {
            const q = (p.q || '').trim().toLowerCase();
            const terms = q.split(/\s+/).filter(Boolean);
            return p.list.filter(o => terms.every(t => o.n.toLowerCase().includes(t))).slice(0, 25);
        },
        linked(m) { return String(this.f[m.type === 'student' ? 'related_student_id' : 'related_staff_id']) === String(m.id); },

        // ── Smart actions ──
        setNotify(m) { this.f.notification_method = m; this.notifyTouched = true; },
        autoNotify() {
            const p = this.f.sender_phone.trim(), e = this.f.sender_email.trim();
            // Drop a choice that no longer has the contact it needs
            const m = this.f.notification_method;
            if ((m === 'sms' && !p) || (m === 'email' && !e) || (m === 'both' && (!p || !e))) this.f.notification_method = p ? 'sms' : (e ? 'email' : 'none');
            if (this.notifyTouched || this.f.letter_type !== 'incoming' || !LCFG.auto) return;
            this.f.notification_method = p && e ? 'both' : p ? 'sms' : e ? 'email' : 'none';
        },
        useSender(s) {
            this.f.sender_name = s.name;
            if (s.type) this.f.sender_type = s.type;
            this.f.sender_phone = s.phone || this.f.sender_phone;
            this.f.sender_email = s.email || this.f.sender_email;
            this.f.sender_address = s.address || this.f.sender_address;
            if (s.student && !this.f.related_student_id) this.f.related_student_id = String(s.student);
            if (s.staff && !this.f.related_staff_id) this.f.related_staff_id = String(s.staff);
            this.acOpen = false;
            this.matchSender();
            this.checkDuplicate();
        },
        applyHint() {
            if (this.hint.category) this.f.letter_category = this.hint.category;
            if (this.hint.priority) this.f.priority = this.hint.priority;
            this.hint = null;
        },
        linkMatch() {
            this.f[this.match.type === 'student' ? 'related_student_id' : 'related_staff_id'] = String(this.match.id);
            if (this.match.type === 'staff' && this.f.sender_type === 'parent') this.f.sender_type = 'staff';
            this.match = null;
        },

        async api(url, opts = {}) {
            const res = await fetch(url, { ...opts, headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF, 'X-Requested-With': 'XMLHttpRequest', ...(opts.headers || {}) } });
            if (!res.ok) throw new Error(res.status);
            return res.json();
        },
        async classify() {
            if (this.f.subject.trim().length < 5) { this.hint = null; return; }
            try {
                this.hint = await this.api(@json(route('admin.letters.classify')), {
                    method: 'POST', headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ subject: this.f.subject, description: this.f.description }),
                });
            } catch (e) {}
        },
        async matchSender() {
            if (this.f.sender_name.trim().length < 3) { this.match = null; return; }
            try {
                const m = await this.api(@json(route('admin.letters.match-sender')) + '?' + new URLSearchParams({ name: this.f.sender_name }));
                this.match = m && m.name ? m : null;
            } catch (e) {}
        },
        async checkDuplicate() {
            const phone = this.f.sender_phone.trim(), email = this.f.sender_email.trim();
            if (!phone && !email) { this.dup = null; this.f.duplicate_of_id = ''; return; }
            try {
                const p = new URLSearchParams();
                if (email) p.append('sender_email', email);
                if (phone) p.append('sender_phone', phone);
                const d = await this.api(@json(route('admin.letters.check-duplicate')) + '?' + p);
                this.dup = d && d.reference_number ? d : null;
                if (!this.dup) this.f.duplicate_of_id = '';
            } catch (e) {}
        },

        // ── Files ──
        onDrop(e) { this.dragging = false; this.addFiles(e.dataTransfer.files); },
        addFiles(list) {
            this.fileError = '';
            const ok = ['application/pdf', 'image/jpeg', 'image/png'];
            const seen = new Set(this.files.map(f => f.name + f.size));
            for (const file of Array.from(list || [])) {
                if (!ok.includes(file.type)) { this.fileError = `“${file.name}” isn't a PDF, JPG or PNG.`; continue; }
                if (file.size > 5 * 1048576) { this.fileError = `“${file.name}” is larger than 5 MB.`; continue; }
                if (seen.has(file.name + file.size)) continue;
                if (this.files.length >= 5) { this.fileError = 'You can attach up to 5 files.'; break; }
                seen.add(file.name + file.size);
                this.files.push(file);
                this.previews.push(file.type.startsWith('image/') ? URL.createObjectURL(file) : null);
            }
            this.syncFiles();
        },
        removeFile(i) {
            if (this.previews[i]) URL.revokeObjectURL(this.previews[i]);
            this.files.splice(i, 1); this.previews.splice(i, 1);
            this.fileError = '';
            this.syncFiles();
        },
        syncFiles() {
            const dt = new DataTransfer();
            this.files.forEach(f => dt.items.add(f));
            this.$refs.fileInput.files = dt.files;
        },

        // ── Draft & submit ──
        restoreDraft() { Object.assign(this.f, this.draft.f); this.draft = null; this.classify(); this.checkDuplicate(); },
        discardDraft() { try { localStorage.removeItem(DRAFT_KEY); } catch (e) {} this.draft = null; },
        submit() { this.$refs.form.requestSubmit(); },
        onSubmit(e) {
            const missing = [];
            if (!this.f.subject.trim()) missing.push('subject');
            if (!this.f.sender_name.trim()) missing.push('name');
            if (!this.f.received_date) missing.push('date');
            if (missing.length) {
                e.preventDefault();
                window._toast?.('Please add the ' + missing.join(', ') + '.', 'warning');
                (missing[0] === 'subject' ? this.$refs.subject : document.getElementById(missing[0] === 'name' ? 'f-sender' : 'f-date'))?.focus();
                return;
            }
            if (this.saving) { e.preventDefault(); return; }
            this.saving = true;
            try { localStorage.removeItem(DRAFT_KEY); } catch (err) {}
        },
    };
}
</script>
@endpush
