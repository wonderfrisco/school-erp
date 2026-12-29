@extends('layouts.app')
@section('page_title','Alumni Settings')
@section('breadcrumb')
    <a href="{{ route('admin.alumni.overview') }}" class="hover:text-primary-600">Alumni</a>
    <span class="mx-2">/</span><span>Settings</span>
@endsection

@include('admin.alumni._styles')

@php
    $cur      = school_currency();
    $done     = collect($checks)->where('done', true)->count();
    $setupPct = (int) round($done / max(count($checks), 1) * 100);
    $pct      = fn ($n, $of) => $of > 0 ? (int) round($n / $of * 100) : 0;
    $shareMsg = "Old students of {$schoolName}: sign in to our alumni portal with your index number — {$portalUrl}";
@endphp

@push('styles')
<style>
.ax-pane{display:flex;flex-direction:column;gap:16px;min-width:0}
.ax-banner{display:flex;align-items:center;gap:12px;padding:12px 16px;border-radius:14px;margin-bottom:16px;font-size:13px;background:var(--ax-red-soft);color:var(--ax-red);border:1px solid color-mix(in srgb,var(--ax-red) 25%,transparent)}
.ax-sec{padding:16px 18px;border-top:1px solid var(--ax-border-soft)}
.ax-f{display:block;font-size:12px;font-weight:600;color:var(--ax-sub);margin-bottom:5px}
.ax-f small{font-weight:500;color:var(--ax-faint)}
.ax-fi{width:100%;height:40px;border-radius:10px;border:1px solid var(--ax-border);background:var(--ax-surface-2);color:var(--ax-text);padding:0 12px;font-size:13.5px;outline:none;font-family:inherit}
.ax-fi:focus{background:var(--ax-surface);border-color:var(--ax-accent);box-shadow:0 0 0 3px var(--ax-accent-soft)}
.ax-fi.ok{border-color:var(--ax-green)}
.ax-fi.bad{border-color:var(--ax-red)}
.ax-hint{font-size:11.5px;margin-top:5px;color:var(--ax-muted);line-height:1.5}
.ax-hint.ok{color:var(--ax-green);font-weight:600}
.ax-hint.bad{color:var(--ax-red);font-weight:600}
.ax-g2{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}
@media (max-width:640px){.ax-g2{grid-template-columns:minmax(0,1fr)}}
.ax-foot{display:flex;justify-content:flex-end;align-items:center;gap:10px;padding:12px 18px;border-top:1px solid var(--ax-border);background:var(--ax-surface-2);border-radius:0 0 16px 16px}
.ax-foot span{margin-right:auto;font-size:11.5px;color:var(--ax-faint)}
/* portal link */
.ax-url{display:flex;align-items:center;gap:8px;padding:6px 6px 6px 14px;border-radius:12px;border:1px solid var(--ax-border);background:var(--ax-surface-2)}
.ax-url code{flex:1;min-width:0;font-size:12.5px;color:var(--ax-text);overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.ax-url-l{font-size:11px;font-weight:700;color:var(--ax-muted);text-transform:uppercase;letter-spacing:.05em;margin:0 0 6px}
.ax-mini{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px;margin-top:16px}
@media (max-width:640px){.ax-mini{grid-template-columns:minmax(0,1fr)}}
.ax-mini>*{padding:12px 14px;border-radius:12px;background:var(--ax-surface-2);border:1px solid var(--ax-border-soft)}
.ax-mini small{display:block;font-size:11.5px;color:var(--ax-muted);font-weight:600}
.ax-mini b{display:block;font-size:20px;font-weight:800;letter-spacing:-.02em;margin-top:2px;font-variant-numeric:tabular-nums}
.ax-mini span{display:block;font-size:11px;color:var(--ax-faint);margin-top:1px}
a.ax-mini-a:hover{border-color:var(--ax-accent)}
/* status */
.ax-state{display:flex;gap:12px;align-items:flex-start;padding:12px 14px;border-radius:12px;font-size:12.5px;line-height:1.5}
.ax-state svg{width:20px;height:20px;flex-shrink:0;margin-top:1px}
.ax-state b{display:block;font-size:13.5px}
.ax-state.on{background:var(--ax-green-soft);color:var(--ax-green)}
.ax-state.off{background:var(--ax-amber-soft);color:var(--ax-amber)}
.ax-state a{font-weight:700;text-decoration:underline}
.ax-how{display:flex;flex-direction:column;gap:9px;font-size:12.5px;color:var(--ax-sub);margin-top:4px}
.ax-how div{display:flex;gap:10px;align-items:flex-start;line-height:1.5}
.ax-how i{flex-shrink:0;width:22px;height:22px;border-radius:50%;background:var(--ax-accent-soft);color:var(--ax-accent);font-style:normal;font-size:11px;font-weight:800;display:flex;align-items:center;justify-content:center}
.ax-how summary{cursor:pointer;font-size:12.5px;font-weight:700;color:var(--ax-accent);list-style:none}
.ax-how summary::-webkit-details-marker{display:none}
/* toggle */
.ax-switch{display:flex;gap:14px;align-items:flex-start;cursor:pointer}
.ax-switch input{position:absolute;opacity:0;pointer-events:none}
.ax-knob{flex-shrink:0;width:42px;height:24px;border-radius:99px;background:var(--ax-surface-3);border:1px solid var(--ax-border);position:relative;transition:all .15s;margin-top:1px}
.ax-knob::after{content:'';position:absolute;top:2px;left:2px;width:18px;height:18px;border-radius:50%;background:#fff;box-shadow:0 1px 3px rgba(0,0,0,.25);transition:transform .15s}
.ax-switch input:checked+.ax-knob{background:var(--ax-accent);border-color:var(--ax-accent)}
.ax-switch input:checked+.ax-knob::after{transform:translateX(18px)}
.ax-switch input:focus-visible+.ax-knob{box-shadow:0 0 0 3px var(--ax-accent-soft)}
.ax-switch b{display:block;font-size:13.5px}
.ax-switch span.d{display:block;font-size:12px;color:var(--ax-muted);margin-top:2px;line-height:1.5}
.ax-cash{position:relative;max-width:200px}
.ax-cash span{position:absolute;left:12px;top:50%;transform:translateY(-50%);font-size:12.5px;font-weight:700;color:var(--ax-muted)}
.ax-cash input{padding-left:48px}
.ax-calc{margin-top:10px;padding:10px 12px;border-radius:10px;background:var(--ax-accent-soft);font-size:12.5px;color:var(--ax-sub);line-height:1.5}
.ax-calc b{color:var(--ax-text)}
/* checklist */
.ax-setup{display:flex;align-items:center;gap:14px}
.ax-setup .ax-ring{width:50px;height:50px;font-size:12px;flex-shrink:0}
.ax-setup .ax-ring::before{inset:5px}
.ax-chk{display:flex;gap:11px;align-items:flex-start;padding:10px 0}
.ax-chk+.ax-chk{border-top:1px solid var(--ax-border-soft)}
.ax-chk i{flex-shrink:0;width:22px;height:22px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-style:normal;margin-top:1px}
.ax-chk i svg{width:13px;height:13px}
.ax-chk.done i{background:var(--ax-green);color:#fff}
.ax-chk.todo i{border:2px dashed var(--ax-border);}
.ax-chk b{display:block;font-size:13px}
.ax-chk.done b{color:var(--ax-sub)}
.ax-chk span{display:block;font-size:11.5px;color:var(--ax-muted);margin-top:1px;word-break:break-word}
.ax-chk a{margin-left:auto;flex-shrink:0;font-size:11.5px;font-weight:700;color:var(--ax-accent);white-space:nowrap;padding-top:2px}
.ax-chk a:hover{text-decoration:underline}
.ax-links a{display:flex;align-items:center;gap:10px;padding:9px 0;font-size:13px;font-weight:600}
.ax-links a+a{border-top:1px solid var(--ax-border-soft)}
.ax-links a:hover{color:var(--ax-accent)}
.ax-links svg{width:17px;height:17px;color:var(--ax-muted);flex-shrink:0}
.ax-links small{margin-left:auto;font-size:11.5px;color:var(--ax-faint);font-weight:500}
</style>
@endpush

@section('content')
<div class="ax">

{{-- ── Header ── --}}
<div class="ax-head">
    <div>
        <div class="ax-eyebrow"><a href="{{ route('admin.alumni.overview') }}">Alumni</a></div>
        <h1 class="ax-title">Settings</h1>
        <div class="ax-head-sub"><b>{{ $done }} of {{ count($checks) }}</b> setup steps done · association payments, messaging and the alumni portal</div>
    </div>
    <div class="ax-tools">
        <a href="{{ $portalUrl }}" target="_blank" rel="noopener" class="ax-tb">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
            Open the portal
        </a>
    </div>
</div>

@if($errors->any())<div class="ax-banner">{{ $errors->first() }}</div>@endif

<div class="ax-grid ax-g-main">
    <div class="ax-pane">
        {{-- ═════ Portal ═════ --}}
        <div class="ax-card" id="portal" x-data="{ copied: '' }">
            <div class="ax-card-h"><div><div class="ax-card-t">Alumni portal</div><div class="ax-card-s">Share it with old students. They sign in with their index number and a code texted to their phone.</div></div></div>
            <div class="ax-card-b">
                <div class="ax-url-l">Sign-in link</div>
                <div class="ax-url">
                    <code>{{ $portalUrl }}</code>
                    <button type="button" class="ax-tb ax-tb-sm" @click="navigator.clipboard.writeText(@js($portalUrl)).then(() => { copied = 'in'; setTimeout(() => copied = '', 1800) })">
                        <span x-text="copied === 'in' ? 'Copied ✓' : 'Copy'">Copy</span>
                    </button>
                    <a href="https://wa.me/?text={{ rawurlencode($shareMsg) }}" target="_blank" rel="noopener" class="ax-tb ax-tb-sm">WhatsApp</a>
                </div>
                <div class="ax-url-l" style="margin-top:12px">Sign-up link <span style="text-transform:none;letter-spacing:0;font-weight:500;color:var(--ax-faint)">· for people not on record yet; you approve them</span></div>
                <div class="ax-url">
                    <code>{{ $signupUrl }}</code>
                    <button type="button" class="ax-tb ax-tb-sm" @click="navigator.clipboard.writeText(@js($signupUrl)).then(() => { copied = 'up'; setTimeout(() => copied = '', 1800) })">
                        <span x-text="copied === 'up' ? 'Copied ✓' : 'Copy'">Copy</span>
                    </button>
                </div>

                <div class="ax-mini">
                    <div>
                        <small>Have signed in</small>
                        <b>{{ number_format($portal['signed_in']) }}</b>
                        <span>{{ $pct($portal['signed_in'], $portal['active']) }}% of {{ number_format($portal['active']) }} active alumni</span>
                    </div>
                    <div>
                        <small>Active in 30 days</small>
                        <b>{{ number_format($portal['recent']) }}</b>
                        <span>Signed in recently</span>
                    </div>
                    <a href="{{ route('admin.alumni.signups.index') }}" class="ax-mini-a">
                        <small>Sign-ups waiting</small>
                        <b @if($portal['pending']) style="color:var(--ax-amber)" @endif>{{ number_format($portal['pending']) }}</b>
                        <span>{{ $portal['pending'] ? 'Review them →' : 'Nothing to review' }}</span>
                    </a>
                </div>
            </div>
        </div>

        {{-- ═════ Payments ═════ --}}
        <div class="ax-card" id="payments">
            <div class="ax-card-h"><div><div class="ax-card-t">Association &amp; payments</div><div class="ax-card-s">Online dues and donations go straight to the association's own account</div></div></div>

            <div class="ax-card-b" style="padding-top:0">
                @if($onlineEnabled)
                    <div class="ax-state on">
                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <div><b>Online payment is on</b>Alumni can pay dues and give to projects by card or mobile money. The money settles into <span class="ax-mono">{{ $subaccount }}</span>.</div>
                    </div>
                @else
                    <div class="ax-state off">
                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                        <div>
                            <b>Online payment is off</b>
                            @if($subaccount === '')
                                Add the association's Paystack subaccount below. Until then, alumni pay executives directly and you record it.
                            @else
                                The subaccount is saved, but the school's Paystack keys are not set.
                                @can('manage_settings')<a href="{{ route('admin.settings.integrations') }}">Add them in school settings</a>.@else Ask a school administrator to add them.@endcan
                            @endif
                        </div>
                    </div>
                @endif
            </div>

            @can('manage_alumni_finance')
            <form method="POST" action="{{ route('admin.alumni.association.settings') }}"
                  x-data="{ code: @js(old('alumni_paystack_subaccount', $subaccount)), get valid() { return /^ACCT_[A-Za-z0-9]+$/.test(this.code.trim()) } }">
                @csrf @method('PUT')
                <input type="hidden" name="payment_account" value="1">
                <div class="ax-sec">
                    <div class="ax-g2">
                        <div>
                            <label class="ax-f" for="s-name">Association name</label>
                            <input id="s-name" type="text" name="alumni_association_name" value="{{ old('alumni_association_name', $associationName) }}" maxlength="120" class="ax-fi" placeholder="e.g. Old Students Association">
                            <div class="ax-hint">Shown on receipts and the alumni portal.</div>
                        </div>
                        <div>
                            <label class="ax-f" for="s-acct">Paystack subaccount code</label>
                            <input id="s-acct" type="text" name="alumni_paystack_subaccount" x-model="code" maxlength="40" class="ax-fi ax-mono"
                                   :class="code.trim() === '' ? '' : (valid ? 'ok' : 'bad')" placeholder="ACCT_xxxxxxxxxx" autocomplete="off" spellcheck="false">
                            @error('alumni_paystack_subaccount')<div class="ax-hint bad">{{ $message }}</div>@enderror
                            <div class="ax-hint" :class="code.trim() === '' ? '' : (valid ? 'ok' : 'bad')"
                                 x-text="code.trim() === '' ? 'Leave empty to turn online payment off.' : (valid ? 'Looks right.' : 'Should look like ACCT_ followed by letters and numbers.')"></div>
                        </div>
                    </div>
                </div>
                <div class="ax-sec">
                    <details class="ax-how">
                        <summary>How do I get a subaccount code? ▾</summary>
                        <div style="margin-top:10px"><i>1</i><span>Sign in to the school's Paystack dashboard and open <b>Settings → Subaccounts</b>.</span></div>
                        <div><i>2</i><span>Create one for the association's own bank or mobile money account.</span></div>
                        <div><i>3</i><span>Copy its code (it starts with <span class="ax-mono">ACCT_</span>) and paste it above.</span></div>
                        <div><i>4</i><span>Online dues and donations then go <b>entirely</b> to that account. The association pays the Paystack fee; the school gets nothing.</span></div>
                    </details>
                </div>
                <div class="ax-foot">
                    <span>Needs the alumni finance permission</span>
                    <button class="ax-tb ax-tb-primary" :disabled="code.trim() !== '' && !valid" :style="code.trim() !== '' && !valid ? 'opacity:.45;cursor:not-allowed' : ''">Save payment account</button>
                </div>
            </form>
            @else
            <div class="ax-sec">
                <div class="ax-g2">
                    <div><div class="ax-f">Association name</div><div style="font-size:13.5px">{{ $associationName ?: '—' }}</div></div>
                    <div><div class="ax-f">Paystack subaccount</div><div class="ax-mono" style="font-size:13px">{{ $subaccount ?: '—' }}</div></div>
                </div>
                <div class="ax-hint" style="margin-top:10px">Only staff with the alumni finance permission can change these.</div>
            </div>
            @endcan
        </div>

        {{-- ═════ Messaging ═════ --}}
        <div class="ax-card" id="messaging">
            <div class="ax-card-h"><div><div class="ax-card-t">Messaging</div><div class="ax-card-s">Automatic welcome texts and the rate used for SMS cost estimates</div></div></div>
            @can('manage_alumni')
            <form method="POST" action="{{ route('admin.alumni.association.settings') }}" x-data="{ price: @js((string) old('alumni_sms_price', $smsPrice)), n: {{ (int) $portal['numbers'] }} }">
                @csrf @method('PUT')
                <div class="ax-sec" style="border-top:0;padding-top:6px">
                    <label class="ax-switch">
                        <input type="checkbox" name="alumni_welcome_sms" value="1" @checked($welcomeSms)>
                        <span class="ax-knob" aria-hidden="true"></span>
                        <span>
                            <b>Welcome new alumni by SMS</b>
                            <span class="d">Text new graduates and approved sign-ups a link to the alumni portal. Uses one SMS each.</span>
                        </span>
                    </label>
                </div>
                <div class="ax-sec">
                    <label class="ax-f" for="s-price">Cost of one SMS part @unless($customPrice)<small>(using the default)</small>@endunless</label>
                    <div class="ax-cash">
                        <span>{{ $cur }}</span>
                        <input id="s-price" type="number" name="alumni_sms_price" x-model="price" step="0.001" min="0" max="5" class="ax-fi">
                    </div>
                    @error('alumni_sms_price')<div class="ax-hint bad">{{ $message }}</div>@enderror
                    <div class="ax-hint">Only used for the cost estimate before a message is sent. Check your SMS provider's rate.</div>
                    <div class="ax-calc" x-show="n > 0 && price !== '' && !isNaN(parseFloat(price))">
                        A one-part message to all <b x-text="n.toLocaleString()"></b> reachable alumni would cost about
                        <b x-text="'{{ $cur }} ' + (n * parseFloat(price || 0)).toFixed(2)"></b>.
                    </div>
                </div>
                <div class="ax-foot">
                    <a href="{{ route('admin.alumni.communication.index') }}" style="margin-right:auto;font-size:12px;font-weight:600;color:var(--ax-accent)">Go to Communication →</a>
                    <button class="ax-tb ax-tb-primary">Save messaging</button>
                </div>
            </form>
            @else
            <div class="ax-card-b" style="padding-top:0">
                <div class="ax-hint">Welcome SMS is <b>{{ $welcomeSms ? 'on' : 'off' }}</b> · SMS rate {{ $cur }} {{ number_format($smsPrice, 3) }} a part. Only staff who manage alumni can change these.</div>
            </div>
            @endcan
        </div>
    </div>

    {{-- ═════ Side ═════ --}}
    <div class="ax-pane">
        <div class="ax-card">
            <div class="ax-card-h">
                <div class="ax-setup">
                    <div class="ax-ring" style="--p: {{ $setupPct }}"><span>{{ $setupPct }}%</span></div>
                    <div><div class="ax-card-t">Setup checklist</div><div class="ax-card-s">{{ $done === count($checks) ? 'All done. Nice work.' : (count($checks) - $done).' left to do' }}</div></div>
                </div>
            </div>
            <div class="ax-card-b" style="padding-top:0">
                @foreach($checks as $c)
                <div class="ax-chk {{ $c['done'] ? 'done' : 'todo' }}">
                    <i>@if($c['done'])<svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>@endif</i>
                    <div style="min-width:0"><b>{{ $c['title'] }}</b><span>{{ $c['text'] }}</span></div>
                    @unless($c['done'])<a href="{{ $c['href'] }}">Set up</a>@endunless
                </div>
                @endforeach
            </div>
        </div>

        <div class="ax-card">
            <div class="ax-card-h"><div><div class="ax-card-t">Related pages</div></div></div>
            <div class="ax-card-b ax-links" style="padding-top:0">
                <a href="{{ route('admin.alumni.association.index') }}"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>Association executives</a>
                <a href="{{ route('admin.alumni.dues.index') }}"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2z"/></svg>Dues</a>
                <a href="{{ route('admin.alumni.fundraising.index') }}"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/></svg>Fundraising</a>
                <a href="{{ route('admin.alumni.communication.index') }}"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/></svg>Communication<small>{{ number_format($portal['numbers']) }} reachable</small></a>
                <a href="{{ route('admin.alumni.signups.index') }}"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/></svg>Pending sign-ups<small>{{ number_format($portal['pending']) }}</small></a>
                <a href="{{ route('admin.alumni.import.index') }}"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>Import alumni</a>
            </div>
        </div>
    </div>
</div>

</div>
@endsection
