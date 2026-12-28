@extends('layouts.app')
@section('page_title', 'Letter settings')

@section('breadcrumb')
    <a href="{{ route('admin.letters.index') }}" class="hover:text-primary-600">Letters</a>
    <span class="mx-2">/</span><span>Settings</span>
@endsection

@include('admin.letters._styles')

@php
    $pri    = ['urgent' => 'Urgent', 'high' => 'High', 'normal' => 'Normal', 'low' => 'Low'];
    $types  = ['incoming' => 'Incoming', 'outgoing' => 'Outgoing', 'internal' => 'Internal'];
    $saved  = [
        'sla' => $cfg['sla_hours'], 'escalate_sms' => $cfg['escalate_sms'], 'escalate_every' => $cfg['escalate_every'],
        'ref_prefix' => $cfg['ref_prefix'], 'ref_digits' => $cfg['ref_digits'], 'ref_reset' => $cfg['ref_reset'],
        'auto_notify' => $cfg['auto_notify'], 'receipt_enabled' => $cfg['receipt_enabled'],
        'receipt_sms' => $cfg['receipt_sms'], 'update_sms' => $cfg['update_sms'],
        'default_assignee' => $cfg['default_assignee'] ? (string) $cfg['default_assignee'] : '',
        'signatory_name' => $cfg['signatory_name'], 'signatory_title' => $cfg['signatory_title'], 'closing' => $cfg['closing'],
    ];
    // After a validation error, re-open the page with what was typed
    $hasOld  = count(session()->getOldInput()) > 0;
    $initial = $saved;
    $initialRules = $rules;
    if ($hasOld) {
        foreach ($saved as $k => $val) {
            $o = old($k === 'sla' ? 'sla' : $k);
            if ($o === null) continue;
            $initial[$k] = is_bool($val) ? (bool) $o : (is_array($val) ? array_map('intval', $o) + $val : (is_int($val) ? (int) $o : (string) $o));
        }
        $initialRules = collect(old('rules', []))->map(fn ($r) => array_merge(
            ['id' => null, 'name' => '', 'is_active' => true, 'sender_type' => '', 'letter_type' => '', 'letter_category' => '', 'priority' => '', 'keyword' => '', 'assign_to_user_id' => '', 'set_priority' => '', 'set_category' => ''],
            array_map(fn ($x) => $x ?? '', $r),
            ['is_active' => (bool) ($r['is_active'] ?? true), 'id' => isset($r['id']) && $r['id'] !== '' ? (int) $r['id'] : null]
        ))->values();
    }
@endphp

@push('styles')
<style>
.ls-layout{display:grid;grid-template-columns:200px minmax(0,1fr) 300px;gap:16px;align-items:start}
@media (max-width:1280px){.ls-layout{grid-template-columns:minmax(0,1fr) 300px}.ls-nav{display:none}}
@media (max-width:980px){.ls-layout{grid-template-columns:1fr}}
.ls-nav{position:sticky;top:12px;padding:8px}
.ls-nav a{display:flex;align-items:center;gap:9px;padding:8px 10px;border-radius:9px;font-size:13px;font-weight:600;color:var(--lx-sub);text-decoration:none}
.ls-nav a:hover{background:var(--lx-surface-2);color:var(--lx-text)}
.ls-nav a.is-on{background:var(--lx-accent-soft);color:var(--lx-accent)}
.ls-nav a i{width:7px;height:7px;border-radius:99px;background:transparent;margin-left:auto}
.ls-nav a i.dirty{background:var(--lx-amber)}
.ls-main{display:flex;flex-direction:column;gap:16px;min-width:0}
.ls-main section{scroll-margin-top:16px}
.ls-pri{display:grid;grid-template-columns:90px 120px minmax(0,1fr);gap:12px;align-items:center;padding:12px 0;border-bottom:1px solid var(--lx-border-soft)}
.ls-pri:last-of-type{border-bottom:0}
@media (max-width:700px){.ls-pri{grid-template-columns:80px 1fr}.ls-pri .ls-fit{grid-column:1/-1}}
.ls-hours{display:flex;align-items:center;border:1px solid var(--lx-border);border-radius:10px;overflow:hidden;background:var(--lx-surface)}
.ls-hours:focus-within{border-color:var(--lx-accent);box-shadow:0 0 0 3px var(--lx-accent-soft)}
.ls-hours input{width:64px;height:36px;border:0;padding:0 10px;background:transparent;color:var(--lx-text);font-size:14px;font-weight:700;outline:none;text-align:right}
.ls-hours span{padding:0 10px;font-size:12px;color:var(--lx-muted);border-left:1px solid var(--lx-border-soft);height:36px;display:flex;align-items:center;background:var(--lx-surface-2)}
.ls-quick{display:flex;flex-wrap:wrap;gap:4px;margin-top:6px}
.ls-quick button{height:22px;padding:0 7px;border-radius:6px;border:1px solid var(--lx-border);background:var(--lx-surface);font-size:11px;font-weight:650;color:var(--lx-muted)}
.ls-quick button.is-on,.ls-quick button:hover{border-color:var(--lx-accent);color:var(--lx-accent)}
.ls-fit{font-size:12px;color:var(--lx-muted);line-height:1.45}
.ls-fit .ls-bar{height:6px;border-radius:99px;background:var(--lx-surface-3);overflow:hidden;margin:5px 0 3px;max-width:260px}
.ls-fit .ls-bar div{height:100%;border-radius:99px;background:var(--lx-accent)}
.ls-fit b{color:var(--lx-text)}
.ls-tog{display:flex;align-items:flex-start;gap:12px;padding:12px;border-radius:12px;border:1px solid var(--lx-border);cursor:pointer;user-select:none;transition:all .12s}
.ls-tog.is-on{border-color:color-mix(in srgb,var(--lx-accent) 40%,var(--lx-border));background:var(--lx-accent-soft)}
.ls-tog .lx-switch-t{margin-top:1px}
.ls-tog.is-on .lx-switch-t{background:var(--lx-accent)}
.ls-tog.is-on .lx-switch-t::after{transform:translateX(16px)}
.ls-tog b{display:block;font-size:13px}
.ls-tog span.d{display:block;font-size:12px;color:var(--lx-muted);margin-top:2px;line-height:1.45}
fieldset[disabled] .ls-tog{cursor:not-allowed;opacity:.7}
.ls-refbox{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:10px;padding:14px 16px;border-radius:12px;background:var(--lx-surface-2);border:1px dashed var(--lx-border)}
.ls-refbox .lx-ref{font-size:18px;font-weight:800;letter-spacing:.02em;color:var(--lx-text)}
.ls-sms-wrap{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:14px}
@media (max-width:900px){.ls-sms-wrap{grid-template-columns:1fr}}
.ls-ta{width:100%;min-height:96px;padding:10px 12px;border-radius:10px;border:1px solid var(--lx-border);background:var(--lx-surface);color:var(--lx-text);font-size:13px;line-height:1.55;outline:none;resize:vertical}
.ls-ta:focus{border-color:var(--lx-accent);box-shadow:0 0 0 3px var(--lx-accent-soft)}
.ls-ph{display:flex;flex-wrap:wrap;gap:4px;margin-top:6px}
.ls-ph button{height:22px;padding:0 7px;border-radius:6px;border:1px solid var(--lx-border);background:var(--lx-surface-2);font-size:11px;font-weight:650;color:var(--lx-sub);font-family:ui-monospace,Menlo,monospace!important}
.ls-ph button:hover{border-color:var(--lx-accent);color:var(--lx-accent)}
.ls-phone{background:var(--lx-surface-3);border-radius:14px;padding:12px}
.ls-phone .lx-sms{margin:0}
.ls-meta{display:flex;justify-content:space-between;font-size:11.5px;color:var(--lx-muted);margin-top:6px}
.ls-meta .warn{color:var(--lx-amber);font-weight:700}
.ls-rule{border:1px solid var(--lx-border);border-radius:14px;background:var(--lx-surface);overflow:hidden}
.ls-rule.off{opacity:.65}
.ls-rule-h{display:flex;align-items:center;gap:8px;padding:10px 12px;border-bottom:1px solid var(--lx-border-soft);background:var(--lx-surface-2)}
.ls-rule-h .n{width:22px;height:22px;border-radius:7px;background:var(--lx-surface-3);font-size:11px;font-weight:800;display:flex;align-items:center;justify-content:center;color:var(--lx-muted);flex-shrink:0}
.ls-rule-h input{flex:1;min-width:0;height:32px;border:1px solid transparent;border-radius:8px;background:transparent;padding:0 8px;font-size:13.5px;font-weight:700;color:var(--lx-text);outline:none}
.ls-rule-h input:hover,.ls-rule-h input:focus{border-color:var(--lx-border);background:var(--lx-surface)}
.ls-rule-b{display:grid;grid-template-columns:1fr 1fr;gap:14px;padding:12px}
@media (max-width:760px){.ls-rule-b{grid-template-columns:1fr}}
.ls-rule-b .ls-k{font-size:10.5px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--lx-faint);margin-bottom:6px}
.ls-rule-b .ls-g{display:grid;grid-template-columns:1fr 1fr;gap:6px}
.ls-rule-b .lx-select,.ls-rule-b .lx-input{height:34px;width:100%;font-size:12.5px}
.ls-rule-f{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:8px;padding:8px 12px;border-top:1px solid var(--lx-border-soft);font-size:12px;color:var(--lx-muted)}
.ls-rule-f b{color:var(--lx-text)}
.ls-sig{border:1px solid var(--lx-border);border-radius:12px;padding:16px 18px;background:#fff;color:#1f2937;font-family:Georgia,'Times New Roman',serif;font-size:13px}
.ls-sig .line{border-top:1px solid #374151;padding-top:6px;margin-top:26px;display:inline-block;min-width:200px}
.ls-sig .line b{display:block;font-size:13px}
.ls-sig .line span{display:block;font-size:12px;color:#6b7280}
.lx .lx-btn:disabled{opacity:.5;cursor:not-allowed;transform:none}
.ls-ro{display:flex;gap:10px;align-items:center;padding:12px 14px;border-radius:12px;background:var(--lx-amber-soft);color:var(--lx-amber);font-size:13px;margin-bottom:16px}
.ls-ro svg{width:18px;height:18px;flex-shrink:0}
</style>
@endpush

@section('content')
<div class="lx" x-data="letterSettings()" @keydown.window.ctrl.s.prevent="save()" @keydown.window.meta.s.prevent="save()">

    <a href="{{ route('admin.letters.index') }}" class="lx-back">
        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 18l-6-6 6-6"/></svg>
        Correspondence desk
    </a>

    <header class="lx-head" style="margin-bottom:16px">
        <div>
            <div class="lx-eyebrow">Correspondence desk</div>
            <h1 class="lx-title">Letter settings</h1>
            <div class="lx-summary">Deadlines, numbering, messages to senders, automatic routing and how reply letters are signed.</div>
        </div>
        <div class="lx-actions">
            <a href="{{ route('admin.letters.templates.index') }}" class="lx-btn">Response templates</a>
            <a href="{{ route('admin.letters.analytics') }}" class="lx-btn">Reports</a>
        </div>
    </header>

    @unless($canEdit)
    <div class="ls-ro">
        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M5 11h14v10H5zM8 11V7a4 4 0 118 0v4"/></svg>
        You can view these settings. Only the head or a school admin can change them.
    </div>
    @endunless

    @if($errors->any())
    <div class="lx-errbox" role="alert">
        <strong>Nothing was saved. Please fix {{ $errors->count() === 1 ? 'this' : 'these' }}:</strong>
        <ul>@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
    </div>
    @endif

    <form x-ref="form" method="POST" action="{{ route('admin.letters.settings.update') }}" @submit.prevent="save()" novalidate>
        @csrf @method('PUT')
        <input type="hidden" name="escalate_sms" :value="c.escalate_sms ? 1 : 0">
        <input type="hidden" name="auto_notify" :value="c.auto_notify ? 1 : 0">
        <input type="hidden" name="receipt_enabled" :value="c.receipt_enabled ? 1 : 0">
        <input type="hidden" name="reapply_sla" :value="reapply ? 1 : 0">
        <input type="hidden" name="ref_reset" :value="c.ref_reset">
        <input type="hidden" name="ref_digits" :value="c.ref_digits">

    <fieldset @disabled(! $canEdit) style="border:0;margin:0;padding:0;min-width:0">
    <div class="ls-layout">

        {{-- ═══ SECTION NAV ═══ --}}
        <nav class="lx-card ls-nav" aria-label="Sections">
            <template x-for="s in sections" :key="s.id">
                <a :href="'#' + s.id" :class="active === s.id && 'is-on'" @click="active = s.id">
                    <span x-text="s.label"></span><i :class="dirtyIn(s.keys) && 'dirty'"></i>
                </a>
            </template>
        </nav>

        <div class="ls-main">

            {{-- ═══ 1 · DEADLINES ═══ --}}
            <section id="deadlines" class="lx-card lx-sec">
                <div class="lx-sec-h">
                    <div class="lx-sec-n">1</div>
                    <div><h2>Response deadlines</h2><p>How long the school has to answer a letter, counted from the start of the day it was received.</p></div>
                </div>

                @foreach($pri as $k => $label)
                <div class="ls-pri">
                    <span class="lx-pill {{ in_array($k, ['urgent', 'high']) ? 'lx-pr-' . $k : 'lx-tag' }}" style="justify-self:start">{{ $label }}</span>
                    <div>
                        <div class="ls-hours">
                            <input type="number" min="1" max="2160" name="sla[{{ $k }}]" x-model.number="c.sla.{{ $k }}" aria-label="{{ $label }} deadline in hours">
                            <span>hours</span>
                        </div>
                        <div class="ls-quick">
                            @foreach([24, 48, 72, 120, 168, 240] as $h)
                            <button type="button" :class="c.sla.{{ $k }} === {{ $h }} && 'is-on'" @click="c.sla.{{ $k }} = {{ $h }}">{{ $h % 24 === 0 ? ($h / 24) . 'd' : $h . 'h' }}</button>
                            @endforeach
                        </div>
                    </div>
                    <div class="ls-fit">
                        <div><b x-text="human(c.sla.{{ $k }})"></b><span x-show="c.sla.{{ $k }} !== saved.sla.{{ $k }}" x-text="' (was ' + human(saved.sla.{{ $k }}) + ')'"></span></div>
                        <template x-if="fit('{{ $k }}')">
                            <div>
                                <div class="ls-bar"><div :style="'width:' + fit('{{ $k }}').pct + '%'"></div></div>
                                <span x-text="fit('{{ $k }}').pct + '% of the last ' + fit('{{ $k }}').n + ' {{ strtolower($label) }} letters were answered within this time'"></span>
                            </div>
                        </template>
                        <template x-if="!fit('{{ $k }}')"><span>No answered {{ strtolower($label) }} letters in the last 6 months to compare with.</span></template>
                    </div>
                </div>
                @endforeach

                <div class="lx-hint" x-show="orderWarning" style="margin-top:10px">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.3 3.9L1.8 18a2 2 0 001.7 3h17a2 2 0 001.7-3L13.7 3.9a2 2 0 00-3.4 0z"/></svg>
                    <span>A higher priority has a longer deadline than a lower one. Is that intended?</span>
                </div>

                <div class="lx-fgrid" style="margin-top:16px">
                    <div class="ls-tog" :class="c.escalate_sms && 'is-on'" @click="toggle('escalate_sms')" role="switch" :aria-checked="c.escalate_sms">
                        <span class="lx-switch-t"></span>
                        <div><b>Text the head when a letter is overdue</b><span class="d">The head and school admins get an SMS when a letter passes its deadline.</span></div>
                    </div>
                    <div>
                        <label class="lx-label" for="ls-every">Remind again every <small>while it stays overdue</small></label>
                        <div class="ls-hours" style="width:max-content">
                            <input id="ls-every" type="number" min="1" max="336" name="escalate_every" x-model.number="c.escalate_every">
                            <span>hours</span>
                        </div>
                    </div>
                </div>

                <label class="lx-check-row" style="margin-top:14px" x-show="slaChanged && {{ $openCount }} > 0">
                    <input type="checkbox" x-model="reapply">
                    <span>Also move the deadlines of the <b>{{ number_format($openCount) }}</b> letters that are still open. If you leave this unticked, only new letters get the new deadlines.</span>
                </label>
            </section>

            {{-- ═══ 2 · NUMBERING ═══ --}}
            <section id="numbering" class="lx-card lx-sec">
                <div class="lx-sec-h">
                    <div class="lx-sec-n">2</div>
                    <div><h2>Reference numbers</h2><p>The number stamped on every letter you log. Existing letters keep their numbers.</p></div>
                </div>
                <div class="lx-fgrid">
                    <div>
                        <label class="lx-label" for="ls-prefix">Prefix <small>letters and numbers, up to 10</small></label>
                        <input id="ls-prefix" type="text" name="ref_prefix" x-model="c.ref_prefix" @input="c.ref_prefix = c.ref_prefix.toUpperCase().replace(/[^A-Z0-9]/g, '').slice(0, 10)" class="lx-input" style="text-transform:uppercase;font-weight:700;letter-spacing:.04em">
                    </div>
                    <div>
                        <div class="lx-label">Number length</div>
                        <div class="lx-seg">
                            @foreach([3, 4, 5, 6, 7] as $d)
                            <button type="button" :class="c.ref_digits === {{ $d }} && 'is-on'" @click="c.ref_digits = {{ $d }}">{{ $d }}</button>
                            @endforeach
                        </div>
                    </div>
                    <div class="lx-span2">
                        <div class="lx-label">Start again at 1</div>
                        <div class="lx-seg">
                            <button type="button" :class="c.ref_reset === 'yearly' && 'is-on'" @click="c.ref_reset = 'yearly'">Every year (includes the year)</button>
                            <button type="button" :class="c.ref_reset === 'never' && 'is-on'" @click="c.ref_reset = 'never'">Never (one running number)</button>
                        </div>
                    </div>
                </div>
                <div class="ls-refbox" style="margin-top:16px">
                    <div>
                        <div class="lx-sec-title" style="margin:0 0 4px">Next letter will be</div>
                        <div class="lx-ref" x-text="refPreview"></div>
                    </div>
                    <span style="font-size:12px;color:var(--lx-muted)" x-text="newSeries ? 'A new series. Numbering starts at 1.' : 'Continues the current series.'"></span>
                </div>
            </section>

            {{-- ═══ 3 · SENDERS ═══ --}}
            <section id="senders" class="lx-card lx-sec">
                <div class="lx-sec-h">
                    <div class="lx-sec-n">3</div>
                    <div><h2>Messages to senders</h2><p>What people who write to the school are told, and when.</p></div>
                </div>
                <div class="lx-fgrid" style="margin-bottom:16px">
                    <div class="ls-tog" :class="c.receipt_enabled && 'is-on'" @click="toggle('receipt_enabled')" role="switch" :aria-checked="c.receipt_enabled">
                        <span class="lx-switch-t"></span>
                        <div><b>Confirm receipt</b><span class="d">Send an SMS or email as soon as an incoming letter is logged.</span></div>
                    </div>
                    <div class="ls-tog" :class="c.auto_notify && 'is-on'" @click="toggle('auto_notify')" role="switch" :aria-checked="c.auto_notify">
                        <span class="lx-switch-t"></span>
                        <div><b>Choose SMS or email automatically</b><span class="d">When logging a letter, pick the channel from the phone and email entered. Staff can still change it.</span></div>
                    </div>
                </div>

                @foreach(['receipt_sms' => ['When a letter is received', 'receipt'], 'update_sms' => ['When the status changes', 'update']] as $field => [$title, $kind])
                <div class="ls-sms-wrap" style="{{ $loop->first ? '' : 'margin-top:18px' }}" @if($kind === 'receipt') :style="!c.receipt_enabled && 'opacity:.55'" @endif>
                    <div>
                        <label class="lx-label" for="ls-{{ $field }}">
                            <span>{{ $title }}</span>
                            <button type="button" class="lx-linkbtn" style="font-size:11.5px;padding:0" x-show="c.{{ $field }} !== defaults.{{ $field }}" @click="c.{{ $field }} = defaults.{{ $field }}">Reset to default</button>
                        </label>
                        <textarea id="ls-{{ $field }}" x-ref="{{ $field }}" name="{{ $field }}" x-model="c.{{ $field }}" maxlength="480" class="ls-ta"></textarea>
                        <div class="ls-ph">
                            @foreach($placeholders as $ph => $desc)
                            @if($kind === 'update' || ! in_array($ph, ['status', 'note']))
                            <button type="button" title="{{ $desc }}" @click="insert('{{ $field }}', '{{ $ph }}')">{{ '{' . $ph . '}' }}</button>
                            @endif
                            @endforeach
                        </div>
                    </div>
                    <div>
                        <div class="lx-sec-title">Preview</div>
                        <div class="ls-phone"><div class="lx-sms" x-text="preview('{{ $kind }}')"></div></div>
                        <div class="ls-meta">
                            <span x-text="preview('{{ $kind }}').length + ' characters'"></span>
                            <span :class="segments(preview('{{ $kind }}')) > 1 && 'warn'" x-text="segments(preview('{{ $kind }}')) + ' SMS per sender'"></span>
                        </div>
                    </div>
                </div>
                @endforeach
            </section>

            {{-- ═══ 4 · ROUTING ═══ --}}
            <section id="routing" class="lx-card lx-sec">
                <div class="lx-sec-h">
                    <div class="lx-sec-n">4</div>
                    <div><h2>Assignment &amp; routing</h2><p>Send new letters to the right person automatically. Rules are checked from top to bottom, and the first one that matches is used.</p></div>
                </div>

                <div style="display:flex;flex-direction:column;gap:12px">
                    <template x-for="(r, i) in rules" :key="r.uid">
                        <div class="ls-rule" :class="!r.is_active && 'off'">
                            <input type="hidden" :name="`rules[${i}][id]`" :value="r.id || ''">
                            <input type="hidden" :name="`rules[${i}][is_active]`" :value="r.is_active ? 1 : 0">
                            <div class="ls-rule-h">
                                <span class="n" x-text="i + 1"></span>
                                <input type="text" :name="`rules[${i}][name]`" x-model="r.name" maxlength="100" placeholder="Name this rule" aria-label="Rule name">
                                <button type="button" class="lx-icon-btn" title="Move up" :disabled="i === 0" @click="move(i, -1)"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" d="M18 15l-6-6-6 6"/></svg></button>
                                <button type="button" class="lx-icon-btn" title="Move down" :disabled="i === rules.length - 1" @click="move(i, 1)"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" d="M6 9l6 6 6-6"/></svg></button>
                                <button type="button" class="lx-cchip" style="height:28px" :class="r.is_active && 'is-on'" @click="r.is_active = !r.is_active" x-text="r.is_active ? 'On' : 'Off'"></button>
                                <button type="button" class="lx-icon-btn" title="Delete rule" style="color:var(--lx-red)" @click="removeRule(i)"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 7h16M10 11v6M14 11v6M5 7l1 12a2 2 0 002 2h8a2 2 0 002-2l1-12M9 7V4h6v3"/></svg></button>
                            </div>
                            <div class="ls-rule-b">
                                <div>
                                    <div class="ls-k">When a letter…</div>
                                    <div class="ls-g">
                                        <select class="lx-select" :name="`rules[${i}][sender_type]`" x-model="r.sender_type" aria-label="Sender type">
                                            <option value="">Any sender</option>
                                            @foreach($senderTypes as $v => $l)<option value="{{ $v }}">From {{ strtolower($l) }}</option>@endforeach
                                        </select>
                                        <select class="lx-select" :name="`rules[${i}][letter_type]`" x-model="r.letter_type" aria-label="Letter type">
                                            <option value="">Any type</option>
                                            @foreach($types as $v => $l)<option value="{{ $v }}">{{ $l }}</option>@endforeach
                                        </select>
                                        <select class="lx-select" :name="`rules[${i}][letter_category]`" x-model="r.letter_category" aria-label="Category">
                                            <option value="">Any category</option>
                                            @foreach($categories as $v => $l)<option value="{{ $v }}">{{ $l }}</option>@endforeach
                                        </select>
                                        <select class="lx-select" :name="`rules[${i}][priority]`" x-model="r.priority" aria-label="Priority">
                                            <option value="">Any priority</option>
                                            @foreach($pri as $v => $l)<option value="{{ $v }}">{{ $l }} priority</option>@endforeach
                                        </select>
                                        <input type="text" class="lx-input" style="grid-column:1/-1" :name="`rules[${i}][keyword]`" x-model="r.keyword" maxlength="100" placeholder="…mentions a word, e.g. fees" aria-label="Keyword">
                                    </div>
                                </div>
                                <div>
                                    <div class="ls-k">…then</div>
                                    <div class="ls-g">
                                        <select class="lx-select" style="grid-column:1/-1" :name="`rules[${i}][assign_to_user_id]`" x-model="r.assign_to_user_id" aria-label="Assign to">
                                            <option value="">Don't change who it's assigned to</option>
                                            @foreach($users as $u)<option value="{{ $u->id }}">Assign to {{ $u->name }}</option>@endforeach
                                        </select>
                                        <select class="lx-select" :name="`rules[${i}][set_priority]`" x-model="r.set_priority" aria-label="Set priority">
                                            <option value="">Keep priority</option>
                                            @foreach($pri as $v => $l)<option value="{{ $v }}">Make it {{ strtolower($l) }}</option>@endforeach
                                        </select>
                                        <select class="lx-select" :name="`rules[${i}][set_category]`" x-model="r.set_category" aria-label="Set category">
                                            <option value="">Keep category</option>
                                            @foreach($categories as $v => $l)<option value="{{ $v }}">File as {{ strtolower($l) }}</option>@endforeach
                                        </select>
                                    </div>
                                </div>
                            </div>
                            <div class="ls-rule-f">
                                <span x-html="ruleSummary(r)"></span>
                                <span x-html="ruleHits(i)"></span>
                            </div>
                        </div>
                    </template>

                    <div x-show="!rules.length" class="lx-empty" style="padding:26px 16px;border:1px dashed var(--lx-border);border-radius:14px">
                        <div style="font-weight:700;color:var(--lx-text);margin-bottom:4px">No routing rules yet</div>
                        <p style="font-size:12.5px;margin:0">New letters go to the default person below, or stay unassigned.</p>
                    </div>

                    <div style="display:flex;flex-wrap:wrap;gap:6px;align-items:center">
                        <button type="button" class="lx-btn lx-btn-sm" @click="addRule()" :disabled="rules.length >= 50">
                            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4"><path stroke-linecap="round" d="M12 5v14M5 12h14"/></svg>Add rule
                        </button>
                        <span style="font-size:12px;color:var(--lx-faint);margin:0 4px">or start from</span>
                        <template x-for="p in presets" :key="p.name">
                            <button type="button" class="lx-cchip" style="height:28px" @click="addRule(p)" x-text="p.name"></button>
                        </template>
                    </div>
                </div>

                <div style="margin-top:18px;padding-top:16px;border-top:1px solid var(--lx-border-soft)">
                    <label class="lx-label" for="ls-assignee">If no rule assigns it <small>default owner of new letters</small></label>
                    <select id="ls-assignee" name="default_assignee" x-model="c.default_assignee" class="lx-select" style="width:100%;max-width:420px">
                        <option value="">Leave it unassigned</option>
                        @foreach($users as $u)<option value="{{ $u->id }}">{{ $u->name }}</option>@endforeach
                    </select>
                </div>
            </section>

            {{-- ═══ 5 · REPLY LETTERS ═══ --}}
            <section id="replies" class="lx-card lx-sec">
                <div class="lx-sec-h">
                    <div class="lx-sec-n">5</div>
                    <div><h2>Reply letters</h2><p>How the PDF reply generated from a letter is closed and signed. The signature image comes from the school settings.</p></div>
                </div>
                <div class="lx-fgrid">
                    <div>
                        <label class="lx-label" for="ls-closing">Closing line</label>
                        <input id="ls-closing" type="text" name="closing" x-model="c.closing" maxlength="60" class="lx-input">
                        <div class="ls-quick">
                            @foreach(['Yours faithfully,', 'Yours sincerely,', 'Yours truly,'] as $cl)
                            <button type="button" :class="c.closing === @js($cl) && 'is-on'" @click="c.closing = @js($cl)">{{ $cl }}</button>
                            @endforeach
                        </div>
                    </div>
                    <div>
                        <label class="lx-label" for="ls-signame">Signed by <small>leave blank to sign as the school</small></label>
                        <input id="ls-signame" type="text" name="signatory_name" x-model="c.signatory_name" maxlength="100" class="lx-input" placeholder="e.g. Rev. Dr. K. Asante">
                    </div>
                    <div>
                        <label class="lx-label" for="ls-sigtitle">Title</label>
                        <input id="ls-sigtitle" type="text" name="signatory_title" x-model="c.signatory_title" maxlength="100" class="lx-input">
                        <div class="ls-quick">
                            @foreach(['Headmaster', 'Headmistress', 'Assistant Head (Administration)', 'Authorised Signatory'] as $t)
                            <button type="button" :class="c.signatory_title === @js($t) && 'is-on'" @click="c.signatory_title = @js($t)">{{ $t }}</button>
                            @endforeach
                        </div>
                    </div>
                    <div>
                        <div class="lx-label">Preview</div>
                        <div class="ls-sig">
                            <div x-text="c.closing"></div>
                            <div class="line">
                                <b x-text="c.signatory_name || SCHOOL"></b>
                                <span x-text="c.signatory_name ? c.signatory_title + ', ' + SCHOOL : c.signatory_title"></span>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        </div>

        {{-- ═══ CHANGES PANEL ═══ --}}
        <aside class="lx-aside">
            <section class="lx-card lx-pad">
                <div class="lx-card-h">
                    <h3>Changes</h3>
                    <span class="lx-pill" :class="changes.length ? 'lx-st-under_review' : 'lx-tag'" x-text="changes.length ? changes.length + ' unsaved' : 'Saved'"></span>
                </div>
                <template x-if="!changes.length">
                    <p style="font-size:12.5px;color:var(--lx-faint);margin:0 0 12px">Change any setting and a summary appears here before you save.</p>
                </template>
                <div style="display:flex;flex-direction:column;gap:8px;margin-bottom:12px" x-show="changes.length">
                    <template x-for="ch in changes" :key="ch.label">
                        <div style="font-size:12.5px;border-left:3px solid var(--lx-accent);padding:2px 0 2px 10px">
                            <strong x-text="ch.label"></strong>
                            <div style="color:var(--lx-muted);word-break:break-word" x-show="ch.to">
                                <span style="text-decoration:line-through;color:var(--lx-faint)" x-text="ch.from"></span> → <span style="color:var(--lx-text)" x-text="ch.to"></span>
                            </div>
                        </div>
                    </template>
                </div>
                @if($canEdit)
                <button type="submit" class="lx-btn lx-btn-primary lx-btn-block" style="height:44px" :disabled="saving || !changes.length">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                    <span x-text="saving ? 'Saving…' : 'Save settings'"></span>
                    <span class="lx-kbd" x-show="!saving">Ctrl S</span>
                </button>
                <button type="button" class="lx-btn lx-btn-block" style="margin-top:8px;justify-content:center" :disabled="!changes.length" @click="discard()">Discard changes</button>
                @endif
            </section>

            <section class="lx-card lx-pad">
                <div class="lx-card-h"><h3>At a glance</h3></div>
                <div class="lx-kv"><span>Urgent letters</span><span x-text="human(c.sla.urgent)"></span></div>
                <div class="lx-kv"><span>Normal letters</span><span x-text="human(c.sla.normal)"></span></div>
                <div class="lx-kv"><span>Next reference</span><span x-text="refPreview"></span></div>
                <div class="lx-kv"><span>Receipt message</span><span x-text="c.receipt_enabled ? 'On' : 'Off'"></span></div>
                <div class="lx-kv"><span>Active routing rules</span><span x-text="rules.filter(r => r.is_active).length"></span></div>
                <div class="lx-kv" style="border:0"><span>Default owner</span><span x-text="userName(c.default_assignee) || 'Unassigned'"></span></div>
            </section>
        </aside>
    </div>
    </fieldset>
    </form>
</div>
@endsection

@push('scripts')
<script>
const SCHOOL = @json(current_school()?->name ?? config('app.name'));
function letterSettings() {
    const SAVED   = @json($saved);
    const RULES0  = @json($rules);
    const SAMPLE  = @json($sample);
    const REPLY   = @json($replyHours);
    const USERS   = @json($users->pluck('name', 'id'));
    const CATS    = @json($categories);
    const SENDERS = @json($senderTypes);
    const NEXT    = @json($nextRef);
    const LABELS  = { urgent: 'Urgent', high: 'High', normal: 'Normal', low: 'Low' };
    let uid = 0;
    const withUid = r => ({ ...r, uid: ++uid });
    const ruleSig = rs => JSON.stringify(rs.map(({ uid, ...r }) => r));

    return {
        saved: SAVED,
        defaults: @json(['receipt_sms' => $defaults['receipt_sms'], 'update_sms' => $defaults['update_sms']]),
        c: JSON.parse(JSON.stringify(@json($initial))),
        rules: @json($initialRules).map(withUid),
        reapply: false, saving: false, active: 'deadlines',
        sections: [
            { id: 'deadlines', label: 'Deadlines', keys: ['sla', 'escalate_sms', 'escalate_every'] },
            { id: 'numbering', label: 'Reference numbers', keys: ['ref_prefix', 'ref_digits', 'ref_reset'] },
            { id: 'senders', label: 'Messages to senders', keys: ['receipt_enabled', 'auto_notify', 'receipt_sms', 'update_sms'] },
            { id: 'routing', label: 'Routing', keys: ['default_assignee', 'rules'] },
            { id: 'replies', label: 'Reply letters', keys: ['closing', 'signatory_name', 'signatory_title'] },
        ],
        presets: [
            { name: 'Fees letters → bursary', keyword: 'fees', set_category: 'financial' },
            { name: 'Complaints → high priority', letter_category: 'complaint', set_priority: 'high' },
            { name: 'Government letters → urgent', sender_type: 'government', set_priority: 'urgent' },
        ],

        init() {
            window.addEventListener('beforeunload', e => { if (this.changes.length && !this.saving) { e.preventDefault(); e.returnValue = ''; } });
            const io = new IntersectionObserver(es => es.forEach(e => { if (e.isIntersecting) this.active = e.target.id; }), { rootMargin: '-20% 0px -70% 0px' });
            this.sections.forEach(s => { const el = document.getElementById(s.id); if (el) io.observe(el); });
        },

        human(h) {
            h = Number(h) || 0;
            if (h % 24 === 0) return (h / 24) + (h === 24 ? ' day' : ' days');
            return h > 48 ? (h / 24).toFixed(1) + ' days' : h + ' hours';
        },
        fit(p) {
            const list = REPLY[p] || [];
            if (!list.length) return null;
            const h = Number(this.c.sla[p]) || 0;
            return { n: list.length, pct: Math.round(list.filter(x => x <= h).length / list.length * 100) };
        },
        get orderWarning() { const s = this.c.sla; return s.urgent > s.high || s.high > s.normal || s.normal > s.low; },
        get slaChanged() { return JSON.stringify(this.c.sla) !== JSON.stringify(SAVED.sla); },
        toggle(k) { if (!this.$root.querySelector('fieldset').disabled) this.c[k] = !this.c[k]; },

        // ── Numbering ──
        get newSeries() { return this.c.ref_prefix !== SAVED.ref_prefix || this.c.ref_reset !== SAVED.ref_reset; },
        get refPreview() {
            const seq = this.newSeries ? 1 : (parseInt(String(NEXT).split('-').pop(), 10) || 1);
            const num = String(seq).padStart(this.c.ref_digits, '0');
            const p = this.c.ref_prefix || 'LTR';
            return this.c.ref_reset === 'yearly' ? `${p}-${new Date().getFullYear()}-${num}` : `${p}-${num}`;
        },

        // ── SMS ──
        insert(field, ph) {
            const ta = this.$refs[field], t = '{' + ph + '}';
            const s = ta.selectionStart ?? this.c[field].length, e = ta.selectionEnd ?? s;
            this.c[field] = this.c[field].slice(0, s) + t + this.c[field].slice(e);
            this.$nextTick(() => { ta.focus(); ta.setSelectionRange(s + t.length, s + t.length); });
        },
        preview(kind) {
            const v = { school: SCHOOL, sender: 'Mrs. Ama Mensah', subject: 'Request for transfer of ward', ref: this.refPreview,
                        status: 'Approved', note: 'Note: Please bring the transfer form on Monday.' };
            const tpl = kind === 'receipt' ? this.c.receipt_sms : this.c.update_sms;
            return tpl.replace(/\{([a-z]+)\}/g, (m, k) => (k in v ? v[k] : m)).replace(/[ \t]{2,}/g, ' ').trim();
        },
        segments(t) { return t.length <= 160 ? 1 : Math.ceil(t.length / 153); },

        // ── Routing ──
        blankRule(p = {}) {
            return withUid({ id: null, name: p.name || '', is_active: true, sender_type: p.sender_type || '', letter_type: p.letter_type || '',
                letter_category: p.letter_category || '', priority: p.priority || '', keyword: p.keyword || '',
                assign_to_user_id: '', set_priority: p.set_priority || '', set_category: p.set_category || '' });
        },
        addRule(p) { this.rules.push(this.blankRule(p)); },
        async removeRule(i) {
            const r = this.rules[i];
            if (r.id && window._showModal && !(await window._showModal({ title: 'Delete this rule?', text: `“${r.name || 'Untitled rule'}” will be removed when you save.`, confirmText: 'Delete' }))) return;
            this.rules.splice(i, 1);
        },
        move(i, d) { const r = this.rules.splice(i, 1)[0]; this.rules.splice(i + d, 0, r); },
        matches(r, l) {
            if (r.sender_type && r.sender_type !== l.s) return false;
            if (r.letter_type && r.letter_type !== l.t) return false;
            if (r.letter_category && r.letter_category !== l.c) return false;
            if (r.priority && r.priority !== l.p) return false;
            if (r.keyword.trim() && !l.x.includes(r.keyword.trim().toLowerCase())) return false;
            return true;
        },
        hasCondition(r) { return !!(r.sender_type || r.letter_type || r.letter_category || r.priority || r.keyword.trim()); },
        hasAction(r) { return !!(r.assign_to_user_id || r.set_priority || r.set_category); },
        ruleHits(i) {
            const r = this.rules[i];
            if (!this.hasCondition(r)) return '<span style="color:var(--lx-amber)">Add a condition</span>';
            if (!SAMPLE.length) return '';
            const earlier = this.rules.slice(0, i).filter(x => x.is_active && this.hasCondition(x));
            let hit = 0, shadow = 0;
            SAMPLE.forEach(l => { if (this.matches(r, l)) { earlier.some(x => this.matches(x, l)) ? shadow++ : hit++; } });
            return `Would catch <b>${hit}</b> of the last ${SAMPLE.length} letters` + (shadow ? ` · ${shadow} taken by an earlier rule` : '');
        },
        ruleSummary(r) {
            if (!this.hasAction(r)) return '<span style="color:var(--lx-amber)">Choose what this rule does</span>';
            const a = [];
            if (r.assign_to_user_id) a.push('assigns to <b>' + this.esc(USERS[r.assign_to_user_id] || '?') + '</b>');
            if (r.set_priority) a.push('sets <b>' + LABELS[r.set_priority].toLowerCase() + '</b> priority');
            if (r.set_category) a.push('files as <b>' + this.esc((CATS[r.set_category] || '').toLowerCase()) + '</b>');
            return a.join(', ').replace(/^./, s => s.toUpperCase());
        },
        esc(s) { return String(s).replace(/[&<>"']/g, ch => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ch])); },
        userName(id) { return id ? USERS[id] : ''; },

        // ── Changes ──
        get changes() {
            const c = this.c, s = SAVED, out = [], yn = b => (b ? 'On' : 'Off');
            Object.keys(LABELS).forEach(p => { if (Number(c.sla[p]) !== s.sla[p]) out.push({ k: 'sla', label: LABELS[p] + ' deadline', from: this.human(s.sla[p]), to: this.human(c.sla[p]) }); });
            if (c.escalate_sms !== s.escalate_sms) out.push({ k: 'escalate_sms', label: 'Overdue SMS to the head', from: yn(s.escalate_sms), to: yn(c.escalate_sms) });
            if (Number(c.escalate_every) !== s.escalate_every) out.push({ k: 'escalate_every', label: 'Overdue reminders', from: 'every ' + s.escalate_every + ' h', to: 'every ' + c.escalate_every + ' h' });
            if (c.ref_prefix !== s.ref_prefix || c.ref_digits !== s.ref_digits || c.ref_reset !== s.ref_reset) out.push({ k: 'ref_prefix', label: 'Reference format', from: NEXT, to: this.refPreview });
            if (c.receipt_enabled !== s.receipt_enabled) out.push({ k: 'receipt_enabled', label: 'Receipt message', from: yn(s.receipt_enabled), to: yn(c.receipt_enabled) });
            if (c.auto_notify !== s.auto_notify) out.push({ k: 'auto_notify', label: 'Automatic SMS/email choice', from: yn(s.auto_notify), to: yn(c.auto_notify) });
            if (c.receipt_sms !== s.receipt_sms) out.push({ k: 'receipt_sms', label: 'Receipt SMS wording' });
            if (c.update_sms !== s.update_sms) out.push({ k: 'update_sms', label: 'Status update SMS wording' });
            if (String(c.default_assignee) !== String(s.default_assignee)) out.push({ k: 'default_assignee', label: 'Default owner', from: this.userName(s.default_assignee) || 'Unassigned', to: this.userName(c.default_assignee) || 'Unassigned' });
            if (ruleSig(this.rules) !== ruleSig(RULES0.map(withUid))) out.push({ k: 'rules', label: 'Routing rules', from: RULES0.length + ' rule' + (RULES0.length === 1 ? '' : 's'), to: this.rules.length + ' rule' + (this.rules.length === 1 ? '' : 's') });
            if (c.closing !== s.closing) out.push({ k: 'closing', label: 'Closing line', from: s.closing, to: c.closing });
            if (c.signatory_name !== s.signatory_name || c.signatory_title !== s.signatory_title) out.push({ k: 'signatory_name', label: 'Signed by', from: (s.signatory_name || SCHOOL) + ', ' + s.signatory_title, to: (c.signatory_name || SCHOOL) + ', ' + c.signatory_title });
            if (this.reapply && this.slaChanged) out.push({ k: 'sla', label: 'Open letters get the new deadlines' });
            return out;
        },
        dirtyIn(keys) { return this.changes.some(ch => keys.includes(ch.k)); },
        discard() {
            this.c = JSON.parse(JSON.stringify(SAVED));
            this.rules = RULES0.map(withUid);
            this.reapply = false;
        },
        async save() {
            if (this.saving || !this.changes.length || this.$root.querySelector('fieldset').disabled) return;
            const bad = this.rules.findIndex(r => !r.name.trim() || !this.hasCondition(r) || !this.hasAction(r));
            if (bad > -1) {
                window._toast?.(`Rule ${bad + 1} needs a name, a condition and an action.`, 'error');
                document.getElementById('routing').scrollIntoView({ behavior: 'smooth' });
                return;
            }
            if (this.reapply && this.slaChanged && window._showModal
                && !(await window._showModal({ title: 'Move deadlines of open letters?', text: 'Every letter that is still open gets a new deadline based on these settings. Some may become overdue straight away.', confirmText: 'Save and move them' }))) return;
            this.saving = true;
            this.$nextTick(() => this.$refs.form.submit());
        },
    };
}
</script>
@endpush
