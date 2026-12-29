@extends('layouts.app')
@section('page_title','Alumni Communication')
@section('breadcrumb')
    <a href="{{ route('admin.alumni.overview') }}" class="hover:text-primary-600">Alumni</a>
    <span class="mx-2">/</span><span>Communication</span>
@endsection

@include('admin.alumni._styles')

@php
    $cur      = school_currency();
    $money    = fn ($v) => $cur.' '.number_format((float) $v, 2);
    $peak     = max($months->max('cost'), 0.01);
    $statePill = ['queued' => ['p-never', 'Sending…'], 'sent' => ['p-active', 'Sent'], 'failed' => ['p-red', 'Failed']];
    $init = [
        'year'    => (string) old('year', $selectedYear),
        'message' => (string) old('message', ''),
        'counts'  => $recipientCounts,
        'price'   => (float) $price,
        'cur'     => $cur,
    ];
@endphp

@push('styles')
<style>
.ax-pane{display:flex;flex-direction:column;gap:16px;min-width:0}
.ax-banner{display:flex;align-items:center;gap:12px;padding:12px 16px;border-radius:14px;margin-bottom:16px;font-size:13px;background:var(--ax-red-soft);color:var(--ax-red);border:1px solid color-mix(in srgb,var(--ax-red) 25%,transparent)}
.ax-sec{padding:16px 18px;border-top:1px solid var(--ax-border-soft)}
.ax-sec-t{font-size:12px;font-weight:700;color:var(--ax-sub);margin-bottom:10px;display:flex;justify-content:space-between;align-items:center;gap:10px}
.ax-aud{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}
@media (max-width:640px){.ax-aud{grid-template-columns:minmax(0,1fr)}}
.ax-aud>div{padding:12px 14px;border-radius:12px;border:1px solid var(--ax-border);cursor:pointer;transition:all .12s}
.ax-aud>div.on{border-color:var(--ax-accent);background:var(--ax-accent-soft);box-shadow:0 0 0 3px var(--ax-accent-soft)}
.ax-aud b{display:block;font-size:13.5px}
.ax-aud small{display:block;font-size:12px;color:var(--ax-muted);margin-top:2px}
.ax-aud select{margin-top:8px;width:100%;height:34px;border-radius:9px;border:1px solid var(--ax-border);background:var(--ax-surface);color:var(--ax-text);font-size:13px;padding:0 10px;font-family:inherit}
.ax-tpls{display:flex;flex-wrap:wrap;gap:6px;margin-bottom:10px}
.ax-tpls button{font-size:12px;font-weight:600;padding:5px 11px;border-radius:99px;border:1px solid var(--ax-border);background:var(--ax-surface);color:var(--ax-sub);cursor:pointer;font-family:inherit;transition:all .12s}
.ax-tpls button:hover{border-color:var(--ax-accent);color:var(--ax-accent);background:var(--ax-accent-soft)}
.ax-msg{width:100%;border-radius:12px;border:1px solid var(--ax-border);background:var(--ax-surface-2);color:var(--ax-text);padding:12px 14px;font-size:14px;line-height:1.55;resize:vertical;outline:none;font-family:inherit;min-height:130px}
.ax-msg:focus{background:var(--ax-surface);border-color:var(--ax-accent);box-shadow:0 0 0 3px var(--ax-accent-soft)}
.ax-msg.bad{border-color:var(--ax-red)}
.ax-count{display:flex;justify-content:space-between;gap:10px;flex-wrap:wrap;font-size:11.5px;color:var(--ax-muted);margin-top:6px;font-variant-numeric:tabular-nums}
.ax-count .w{color:var(--ax-amber);font-weight:600}
.ax-warn{display:flex;gap:8px;align-items:flex-start;margin-top:10px;padding:9px 12px;border-radius:10px;background:var(--ax-amber-soft);color:var(--ax-amber);font-size:12.5px;font-weight:500}
.ax-warn svg{width:16px;height:16px;flex-shrink:0;margin-top:1px}
.ax-err{font-size:11.5px;color:var(--ax-red);margin-top:4px}
.ax-sendbar{display:flex;align-items:center;justify-content:space-between;gap:14px;flex-wrap:wrap;padding:14px 18px;border-top:1px solid var(--ax-border);background:var(--ax-surface-2);border-radius:0 0 16px 16px}
.ax-sum{display:flex;gap:22px;flex-wrap:wrap}
.ax-sum div{font-size:11px;font-weight:600;color:var(--ax-muted);text-transform:uppercase;letter-spacing:.05em}
.ax-sum b{display:block;font-size:17px;font-weight:800;color:var(--ax-text);letter-spacing:-.01em;text-transform:none;font-variant-numeric:tabular-nums;margin-top:1px}
.ax-sendbar .ax-tb-primary[disabled]{opacity:.45;cursor:not-allowed}
/* phone preview */
.ax-phone{margin:0 auto;max-width:290px;border-radius:30px;border:8px solid #1e293b;background:#f1f5f9;padding:14px 12px 18px;box-shadow:0 18px 40px -18px rgba(15,23,42,.45)}
.dark .ax-phone{background:#0b1220;border-color:#334155}
.ax-phone-top{text-align:center;padding-bottom:10px;border-bottom:1px solid rgba(100,116,139,.2);margin-bottom:12px}
.ax-phone-av{width:36px;height:36px;border-radius:50%;margin:0 auto 4px;background:var(--ax-accent);color:#fff;display:flex;align-items:center;justify-content:center;font-weight:800;font-size:13px}
.ax-phone-n{font-size:12px;font-weight:700;color:#0f172a}
.dark .ax-phone-n{color:#e2e8f0}
.ax-bubble{background:#e2e8f0;color:#0f172a;border-radius:16px 16px 16px 4px;padding:9px 12px;font-size:12.5px;line-height:1.45;white-space:pre-wrap;word-break:break-word;max-height:260px;overflow:auto}
.dark .ax-bubble{background:#1e293b;color:#e2e8f0}
.ax-bubble.empty{color:#94a3b8;font-style:italic}
.ax-phone-f{font-size:10.5px;color:#64748b;margin-top:6px;padding-left:4px}
/* reach rows */
.ax-yr{display:grid;grid-template-columns:46px minmax(0,1fr) auto;gap:10px;align-items:center;padding:8px 0}
.ax-yr+.ax-yr{border-top:1px solid var(--ax-border-soft)}
.ax-yr a.y{font-weight:700;font-size:13px;font-variant-numeric:tabular-nums}
.ax-yr a.y:hover{color:var(--ax-accent)}
.ax-yr .t{font-size:11.5px;color:var(--ax-muted);display:flex;justify-content:space-between;gap:8px;font-variant-numeric:tabular-nums}
.ax-yr .b{height:6px;border-radius:99px;background:var(--ax-surface-3);margin-top:4px;overflow:hidden;display:flex;gap:2px}
.ax-yr .b span{display:block;height:100%}
.ax-yr button{font-size:11.5px;font-weight:700;color:var(--ax-accent);background:none;border:1px solid var(--ax-border);border-radius:8px;padding:4px 9px;cursor:pointer;font-family:inherit}
.ax-yr button:hover{background:var(--ax-accent-soft);border-color:var(--ax-accent)}
.ax-yr button.on{background:var(--ax-accent);color:#fff;border-color:var(--ax-accent)}
.ax-scroll{max-height:330px;overflow-y:auto;margin-right:-8px;padding-right:8px}
.ax-key{display:flex;gap:12px;flex-wrap:wrap;font-size:11px;color:var(--ax-muted);margin-top:10px}
.ax-key i{display:inline-block;width:9px;height:9px;border-radius:3px;margin-right:5px;vertical-align:-1px}
/* spend bars */
.ax-bars6{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:10px;align-items:end;height:140px;padding-top:18px}
.ax-b6{display:flex;flex-direction:column;align-items:center;justify-content:flex-end;height:100%}
.ax-b6-v{font-size:10.5px;font-weight:700;color:var(--ax-sub);margin-bottom:4px;font-variant-numeric:tabular-nums;white-space:nowrap}
.ax-b6-bar{width:100%;max-width:38px;border-radius:6px 6px 0 0;background:var(--ax-accent);min-height:2px}
.ax-b6-bar.zero{background:var(--ax-surface-3)}
.ax-b6-l{font-size:11px;color:var(--ax-muted);margin-top:6px;font-weight:600}
.ax-b6.now .ax-b6-l{color:var(--ax-text)}
/* history */
.ax-camp{display:grid;grid-template-columns:36px minmax(0,1fr) 150px 110px;gap:14px;align-items:flex-start;padding:14px 18px}
.ax-camp+.ax-camp{border-top:1px solid var(--ax-border-soft)}
@media (max-width:860px){.ax-camp{grid-template-columns:36px minmax(0,1fr)}.ax-camp .d,.ax-camp .c{grid-column:2}}
.ax-camp-ic{width:36px;height:36px;border-radius:10px;display:flex;align-items:center;justify-content:center;background:var(--ax-accent-soft);color:var(--ax-accent)}
.ax-camp-ic svg{width:18px;height:18px}
.ax-camp-m{font-size:13px;line-height:1.5;color:var(--ax-text);display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;cursor:pointer}
.ax-camp-m.open{display:block;-webkit-line-clamp:unset;white-space:pre-line}
.ax-camp-meta{font-size:11.5px;color:var(--ax-muted);margin-top:5px;display:flex;flex-wrap:wrap;gap:4px 10px;align-items:center}
.ax-camp .d .t{display:flex;justify-content:space-between;font-size:12px;font-variant-numeric:tabular-nums}
.ax-camp .d .t b{font-weight:700}
.ax-camp .d .t span{color:var(--ax-muted)}
.ax-camp .d .bar{height:6px;border-radius:99px;background:var(--ax-surface-3);margin-top:6px;overflow:hidden}
.ax-camp .d .bar span{display:block;height:100%;border-radius:99px}
.ax-camp .c{text-align:right;font-size:13px;font-weight:700;font-variant-numeric:tabular-nums}
.ax-camp .c small{display:block;font-size:11px;font-weight:500;color:var(--ax-muted)}
@media (max-width:860px){.ax-camp .c{text-align:left}}
/* opt-outs */
.ax-oadd{display:flex;gap:8px}
.ax-oadd input{flex:1;min-width:0;height:36px;border-radius:10px;border:1px solid var(--ax-border);background:var(--ax-surface-2);color:var(--ax-text);padding:0 12px;font-size:13px;outline:none;font-family:inherit}
.ax-oadd input:focus{background:var(--ax-surface);border-color:var(--ax-accent);box-shadow:0 0 0 3px var(--ax-accent-soft)}
.ax-orow{display:flex;align-items:center;gap:10px;padding:9px 0}
.ax-orow+.ax-orow{border-top:1px solid var(--ax-border-soft)}
.ax-orow .ic{width:30px;height:30px;border-radius:9px;background:var(--ax-red-soft);color:var(--ax-red);display:flex;align-items:center;justify-content:center;flex-shrink:0}
.ax-orow .ic svg{width:15px;height:15px}
.ax-orow button{font-size:11.5px;font-weight:600;color:var(--ax-muted);background:none;border:0;cursor:pointer;padding:2px 4px;font-family:inherit}
.ax-orow button:hover{color:var(--ax-red)}
.ax-none{padding:36px 20px;text-align:center;color:var(--ax-muted);font-size:13px}
</style>
@endpush

@section('content')
<div class="ax" x-data="axSms(@js($init))">

{{-- ── Header ── --}}
<div class="ax-head">
    <div>
        <div class="ax-eyebrow"><a href="{{ route('admin.alumni.overview') }}">Alumni</a></div>
        <h1 class="ax-title">Communication</h1>
        <div class="ax-head-sub">
            <b>{{ number_format($stats['numbers']) }}</b> {{ Str::plural('number', $stats['numbers']) }} reachable by SMS
            @if($stats['last']) · last message {{ $stats['last']->created_at->diffForHumans() }} to {{ $stats['last']->audience }}@endif
        </div>
    </div>
    <div class="ax-tools">
        @if($stats['no_phone'])
        <a href="{{ route('admin.alumni.directory.index', ['view' => 'no_phone']) }}" class="ax-tb">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
            {{ number_format($stats['no_phone']) }} without a phone
        </a>
        @endif
        <a href="{{ route('admin.alumni.settings') }}" class="ax-tb">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
            SMS price
        </a>
    </div>
</div>

@if(session('error'))<div class="ax-banner">{{ session('error') }}</div>@endif

{{-- ── KPIs ── --}}
<div class="ax-kpis">
    <div class="ax-kpi">
        <div class="ax-kpi-l">Reachable by SMS</div>
        <div class="ax-kpi-v">{{ number_format($stats['numbers']) }}</div>
        <div class="ax-meter"><span style="width: {{ $stats['reach_pct'] }}%"></span></div>
        <div class="ax-kpi-f">{{ $stats['reach_pct'] }}% of {{ number_format($stats['active']) }} active alumni</div>
    </div>
    <a href="{{ route('admin.alumni.directory.index', ['view' => 'no_phone']) }}" class="ax-kpi">
        <div class="ax-kpi-l">No usable number</div>
        <div class="ax-kpi-v" @if($stats['no_phone']) style="color:var(--ax-amber)" @endif>{{ number_format($stats['no_phone']) }}</div>
        <div class="ax-kpi-f">{{ $stats['no_phone'] ? 'Add numbers to reach them' : 'Everyone has a number' }}</div>
    </a>
    <div class="ax-kpi">
        <div class="ax-kpi-l">Opted out</div>
        <div class="ax-kpi-v">{{ number_format($optOutCount) }}</div>
        <div class="ax-kpi-f">Never get bulk SMS</div>
    </div>
    <div class="ax-kpi">
        <div class="ax-kpi-l">Sent this month</div>
        <div class="ax-kpi-v">{{ number_format($stats['month_msgs']) }}</div>
        <div class="ax-kpi-f">{{ number_format($stats['month_sms']) }} SMS {{ Str::plural('credit', $stats['month_sms']) }} used</div>
    </div>
    <div class="ax-kpi">
        <div class="ax-kpi-l">Spent this month</div>
        <div class="ax-kpi-v" style="font-size:23px">{{ $money($stats['month_cost']) }}</div>
        <div class="ax-kpi-f">{{ $stats['delivered'] !== null ? $stats['delivered'].'% delivered (last 90 days)' : 'Estimate at '.$cur.' '.number_format($price, 3).' a part' }}</div>
    </div>
</div>

<div class="ax-grid ax-g-main">
    {{-- ═════ Composer + history ═════ --}}
    <div class="ax-pane">
        <form method="POST" action="{{ route('admin.alumni.communication.send') }}" class="ax-card" id="compose"
              @submit="if (!confirm('Send this SMS to ' + recipients.toLocaleString() + ' number(s)? Estimated cost ' + cur + ' ' + cost + '.')) $event.preventDefault()">
            @csrf
            <input type="hidden" name="year" :value="year">
            <div class="ax-card-h"><div><div class="ax-card-t">New message</div><div class="ax-card-s">Sent in the background. Each phone gets one copy; opted-out numbers are skipped.</div></div></div>

            <div class="ax-sec">
                <div class="ax-sec-t">Send to</div>
                <div class="ax-aud">
                    <div :class="year === '' && 'on'" @click="year = ''" role="radio" :aria-checked="year === ''" tabindex="0" @keydown.enter.prevent="year = ''">
                        <b>All alumni</b>
                        <small>{{ number_format($recipientCounts[''] ?? 0) }} {{ Str::plural('number', $recipientCounts[''] ?? 0) }}</small>
                    </div>
                    <div :class="year !== '' && 'on'" @click="if (year === '') year = firstYear" role="radio" :aria-checked="year !== ''" tabindex="0" @keydown.enter.prevent="if (year === '') year = firstYear">
                        <b>One year group</b>
                        <small x-text="year !== '' ? 'Class of ' + year + ' · ' + recipients.toLocaleString() + ' number(s)' : 'Pick a class'"></small>
                        <select x-model="year" @click.stop aria-label="Year group" x-show="year !== ''" x-cloak>
                            @foreach($years as $yr)<option value="{{ $yr }}">{{ $yr }} · {{ number_format($recipientCounts[(string) $yr] ?? 0) }} {{ Str::plural('number', $recipientCounts[(string) $yr] ?? 0) }}</option>@endforeach
                        </select>
                    </div>
                </div>
            </div>

            <div class="ax-sec">
                <div class="ax-sec-t"><label for="sms-msg">Message</label><span style="font-weight:500;color:var(--ax-faint)">Start from a template</span></div>
                @if($templates)
                <div class="ax-tpls">
                    @foreach($templates as $name => $text)
                    <button type="button" @click="useTemplate(@js(trim($text)))">{{ $name }}</button>
                    @endforeach
                </div>
                @endif
                <textarea id="sms-msg" name="message" x-model="message" x-ref="msg" required minlength="5" maxlength="480" rows="5"
                          class="ax-msg @error('message') bad @enderror" placeholder="Type your message…"></textarea>
                @error('message')<p class="ax-err">{{ $message }}</p>@enderror
                <div class="ax-count">
                    <span><span x-text="length"></span> / 480 characters · <span x-text="parts"></span> SMS <span x-text="parts === 1 ? 'part' : 'parts'"></span> each</span>
                    <span x-show="!gsm && length" x-cloak class="w">Emoji or special symbols make each part shorter (70 characters)</span>
                </div>
                <div class="ax-warn" x-show="placeholders.length" x-cloak>
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                    <span>Replace <b x-text="placeholders.join(', ')"></b> before sending.</span>
                </div>
            </div>

            <div class="ax-sendbar">
                <div class="ax-sum">
                    <div>Numbers<b x-text="recipients.toLocaleString()"></b></div>
                    <div>SMS credits<b x-text="(recipients * parts).toLocaleString()"></b></div>
                    <div>Est. cost<b x-text="cur + ' ' + cost"></b></div>
                </div>
                <button type="submit" class="ax-tb ax-tb-primary" :disabled="recipients === 0 || message.trim().length < 5 || placeholders.length > 0">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/></svg>
                    <span x-text="recipients === 0 ? 'Nobody to send to' : 'Send to ' + recipients.toLocaleString()"></span>
                </button>
            </div>
        </form>

        <div class="ax-card" id="history">
            <div class="ax-card-h"><div><div class="ax-card-t">Sent messages</div><div class="ax-card-s">{{ number_format($history->total()) }} {{ Str::plural('message', $history->total()) }}@if($stats['queued']) · {{ $stats['queued'] }} still sending @endif</div></div></div>
            @forelse($history as $c)
                @php
                    [$pc, $pl] = $statePill[$c->status] ?? ['p-none', ucfirst($c->status)];
                    $pct = $c->recipients ? (int) round(((int) $c->sent_count) / $c->recipients * 100) : 0;
                    $barColor = $c->status === 'failed' || $pct < 50 ? 'var(--ax-red)' : ($pct < 90 ? 'var(--ax-amber)' : 'var(--ax-green)');
                    $pctPill  = $c->status === 'failed' || $pct < 50 ? 'p-red' : ($pct < 90 ? 'p-never' : 'p-active');
                @endphp
                <div class="ax-camp" x-data="{ open: false }">
                    <div class="ax-camp-ic"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/></svg></div>
                    <div style="min-width:0">
                        <div class="ax-camp-m" :class="open && 'open'" @click="open = !open" title="Click to show the whole message">{{ $c->message }}</div>
                        <div class="ax-camp-meta">
                            <span class="ax-tag">{{ $c->audience }}</span>
                            <span>{{ $c->created_at->format('j M Y, H:i') }}</span>
                            @if($c->sender)<span>by {{ $c->sender->name }}</span>@endif
                            <span>{{ $c->segments }} {{ Str::plural('part', $c->segments) }}</span>
                        </div>
                    </div>
                    <div class="d">
                        @if($c->status === 'queued')
                            <div class="t"><span class="ax-pill {{ $pc }}">{{ $pl }}</span><span>{{ number_format($c->recipients) }}</span></div>
                            <div class="bar"><span style="width:100%;background:var(--ax-amber-soft)"></span></div>
                        @else
                            <div class="t"><b>{{ number_format((int) $c->sent_count) }} <span style="font-weight:500">/ {{ number_format($c->recipients) }}</span></b><span class="ax-pill {{ $pctPill }}" title="{{ $pl }}">{{ $pct }}% delivered</span></div>
                            <div class="bar"><span style="width: {{ $pct }}%;background: {{ $barColor }}"></span></div>
                        @endif
                    </div>
                    <div class="c">{{ $money($c->estimated_cost) }}<small>{{ number_format($c->recipients * $c->segments) }} {{ Str::plural('credit', $c->recipients * $c->segments) }}</small></div>
                </div>
            @empty
                <div class="ax-none">No messages sent yet. Your first message will show here with its delivery count.</div>
            @endforelse
            @if($history->hasPages())<div class="ax-pager"><span>Page {{ $history->currentPage() }} of {{ $history->lastPage() }}</span>{{ $history->fragment('history')->links() }}</div>@endif
        </div>
    </div>

    {{-- ═════ Side ═════ --}}
    <div class="ax-pane">
        <div class="ax-card">
            <div class="ax-card-h"><div><div class="ax-card-t">Preview</div><div class="ax-card-s">How it reaches a phone</div></div></div>
            <div class="ax-card-b">
                <div class="ax-phone">
                    <div class="ax-phone-top">
                        <div class="ax-phone-av">{{ mb_strtoupper(mb_substr((string) $senderName, 0, 1)) }}</div>
                        <div class="ax-phone-n">{{ $senderName }}</div>
                    </div>
                    <div class="ax-bubble" :class="!message.trim() && 'empty'" x-text="message.trim() || 'Your message will appear here.'"></div>
                    <div class="ax-phone-f" x-text="message.trim() ? parts + ' SMS ' + (parts === 1 ? 'part' : 'parts') + ' · now' : ''"></div>
                </div>
            </div>
        </div>

        <div class="ax-card">
            <div class="ax-card-h"><div><div class="ax-card-t">Reach by year group</div><div class="ax-card-s">Who an SMS can get to</div></div></div>
            <div class="ax-card-b" style="padding-top:4px">
                @if($reach->isEmpty())
                    <div class="ax-none" style="padding:20px 0">No active alumni yet.</div>
                @else
                <div class="ax-scroll">
                    @foreach($reach as $r)
                    @php $ok = $r['active'] - $r['no_phone'] - $r['opted_out']; @endphp
                    <div class="ax-yr">
                        <a class="y" href="{{ route('admin.alumni.year-groups.show', $r['year']) }}">{{ $r['year'] }}</a>
                        <div style="min-width:0">
                            <div class="t"><span>{{ number_format($ok) }} of {{ number_format($r['active']) }}</span><span>{{ $r['pct'] }}%</span></div>
                            <div class="b">
                                @if($ok)<span style="width: {{ $ok / $r['active'] * 100 }}%;background:var(--ax-accent)"></span>@endif
                                @if($r['opted_out'])<span style="width: {{ $r['opted_out'] / $r['active'] * 100 }}%;background:var(--ax-red)"></span>@endif
                            </div>
                        </div>
                        <button type="button" :class="year === '{{ $r['year'] }}' && 'on'" @click="pick('{{ $r['year'] }}')" @if(! $r['numbers']) disabled style="opacity:.4;cursor:not-allowed" @endif>Message</button>
                    </div>
                    @endforeach
                </div>
                <div class="ax-key"><span><i style="background:var(--ax-accent)"></i>Reachable</span><span><i style="background:var(--ax-red)"></i>Opted out</span><span><i style="background:var(--ax-surface-3)"></i>No usable number</span></div>
                @endif
            </div>
        </div>

        <div class="ax-card">
            <div class="ax-card-h"><div><div class="ax-card-t">SMS spend, last 6 months</div><div class="ax-card-s">Estimated at {{ $cur }} {{ number_format($price, 3) }} a part</div></div></div>
            <div class="ax-card-b">
                <div class="ax-bars6">
                    @foreach($months as $mo)
                    <div class="ax-b6 {{ $loop->last ? 'now' : '' }}" title="{{ $mo['full'] }}: {{ $money($mo['cost']) }} · {{ $mo['messages'] }} {{ Str::plural('message', $mo['messages']) }}, {{ number_format($mo['credits']) }} {{ Str::plural('credit', $mo['credits']) }}">
                        @if($mo['cost'] > 0)<div class="ax-b6-v">{{ number_format($mo['cost'], $mo['cost'] >= 100 ? 0 : 2) }}</div>@endif
                        <div class="ax-b6-bar {{ $mo['cost'] > 0 ? '' : 'zero' }}" style="height: {{ $mo['cost'] > 0 ? max(4, round($mo['cost'] / $peak * 100)) : 2 }}%"></div>
                        <div class="ax-b6-l">{{ $mo['label'] }}</div>
                    </div>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="ax-card" id="optouts">
            <div class="ax-card-h"><div><div class="ax-card-t">Opted out <span style="color:var(--ax-faint);font-weight:600">· {{ number_format($optOutCount) }}</span></div><div class="ax-card-s">No bulk SMS or dues reminders. Login codes still reach them.</div></div></div>
            <div class="ax-card-b" style="padding-top:4px">
                <form method="POST" action="{{ route('admin.alumni.communication.opt-outs.store') }}" class="ax-oadd">
                    @csrf
                    <input type="tel" name="phone" required maxlength="20" placeholder="Phone number, e.g. 024…" aria-label="Phone number to opt out" value="{{ old('phone') }}">
                    <button class="ax-tb ax-tb-sm">Add</button>
                </form>
                @error('phone')<p class="ax-err">{{ $message }}</p>@enderror
                <div class="ax-scroll" style="margin-top:8px;max-height:280px">
                    @forelse($optOuts as $o)
                    <div class="ax-orow">
                        <div class="ic"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/></svg></div>
                        <div style="flex:1;min-width:0">
                            <div class="ax-mono" style="font-size:12.5px">{{ $o->phone }}</div>
                            <div class="ax-meta">
                                @if($o->alumni)<a href="{{ route('admin.alumni.directory.show', $o->alumni) }}" style="color:var(--ax-sub)">{{ $o->alumni->full_name }}</a> · {{ $o->alumni->graduation_year }}@else Not linked to a record @endif
                                · {{ $o->source === 'portal' ? 'chose on portal' : 'added by staff' }}
                            </div>
                        </div>
                        <form method="POST" action="{{ route('admin.alumni.communication.opt-outs.destroy', $o) }}" onsubmit="return confirm('Let {{ $o->phone }} get alumni SMS again?')">
                            @csrf @method('DELETE')
                            <button>Remove</button>
                        </form>
                    </div>
                    @empty
                    <div class="ax-none" style="padding:18px 0">Nobody has opted out.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>

</div>
@endsection

@push('scripts')
<script>
function axSms(init) {
    const GSM = /^[A-Za-z0-9 \r\n@£$¥èéùìòÇØøÅåΔ_ΦΓΛΩΠΨΣΘΞÆæßÉ!"#¤%&'()*+,\-.\/:;<=>?¡ÄÖÑÜ§¿äöñüà^{}\\\[~\]|€]*$/;
    const years = Object.keys(init.counts).filter(y => y !== '').sort().reverse();
    return {
        year: init.year || '',
        message: init.message || '',
        counts: init.counts,
        price: init.price,
        cur: init.cur,
        firstYear: years[0] || '',
        get length() { return [...this.message].length; },
        get gsm() { return GSM.test(this.message); },
        get parts() {
            const n = this.length;
            if (n === 0) return 1;
            return this.gsm ? (n <= 160 ? 1 : Math.ceil(n / 153)) : (n <= 70 ? 1 : Math.ceil(n / 67));
        },
        get recipients() { return this.counts[this.year] ?? 0; },
        get cost() { return (this.recipients * this.parts * this.price).toFixed(2); },
        get placeholders() { return [...new Set(this.message.match(/\[[A-Z]+\]/g) || [])]; },
        useTemplate(text) {
            if (this.message.trim() && this.message !== text && !confirm('Replace what you have typed with this template?')) return;
            this.message = text;
            this.$nextTick(() => { const el = this.$refs.msg; el.focus(); const i = text.indexOf('['); if (i >= 0) el.setSelectionRange(i, text.indexOf(']', i) + 1); });
        },
        pick(y) {
            this.year = y;
            document.getElementById('compose').scrollIntoView({ behavior: 'smooth', block: 'start' });
        },
    };
}
</script>
@endpush
