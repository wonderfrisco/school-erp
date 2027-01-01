@extends('layouts.app')
@section('page_title', 'PTA settings')
@section('breadcrumb')<a href="{{ route('admin.pta.index') }}" class="hover:underline" style="color:var(--primary)">PTA</a><span class="mx-2">/</span><span>Settings</span>@endsection

@include('admin.pta._styles')

@section('content')
<div class="ax" x-data="{ pct: {{ (int) old('quorum_percent', $quorum) }}, base: @js(old('quorum_base', $base)), lateAfter: {{ (int) old('late_after', $fines['late_after']) }}, fAbsent: @js((string) old('fine_absent', $fines['absent'] ?: '')), fLate: @js((string) old('fine_late', $fines['late'] ?: '')) }">

<div class="ax-head">
    <div>
        <div class="ax-eyebrow">PTA</div>
        <h1 class="ax-title">Settings</h1>
        <div class="ax-head-sub">Quorum, reminders, invitations, meeting fines and dues</div>
    </div>
</div>

@include('admin.pta._nav')

<form method="POST" action="{{ route('admin.pta.settings.save') }}" class="ax-card" style="max-width:760px">
    @csrf @method('PUT')
    <div class="ax-card-h"><div><div class="ax-card-t">Quorum</div><div class="ax-card-s">How many members must be present for a meeting’s decisions to stand</div></div></div>
    <div class="ax-card-b pt-stack">
        @if($errors->any())<div class="pt-banner red" style="margin:0">{{ $errors->first() }}</div>@endif
        <div>
            <label class="pt-f" for="q-pct">Quorum <small>share of members who must be present</small></label>
            <div style="display:flex;align-items:center;gap:12px">
                <input id="q-pct" type="range" min="5" max="100" step="5" x-model.number="pct" style="flex:1;accent-color:var(--ax-green)">
                <div style="display:flex;align-items:center;gap:4px"><input type="number" name="quorum_percent" min="1" max="100" required x-model.number="pct" class="pt-fi" style="width:84px;text-align:right"><b>%</b></div>
            </div>
            <div class="pt-quick">
                @foreach([25, 30, 50, 66] as $p)<button type="button" @click="pct = {{ $p }}">{{ $p === 66 ? 'Two-thirds' : $p.'%' }}</button>@endforeach
            </div>
            <div class="pt-help">With all {{ number_format($members) }} active members invited, <b x-text="Math.ceil({{ $members }} * pct / 100).toLocaleString()"></b> need to be present.</div>
        </div>
        <div>
            <span class="pt-f">Count quorum from</span>
            <div class="pt-opts" style="grid-template-columns:1fr 1fr">
                <label class="pt-opt"><input type="radio" name="quorum_base" value="general_all" x-model="base"><span>All members for General meetings<small>Other meetings count the parents invited</small></span></label>
                <label class="pt-opt"><input type="radio" name="quorum_base" value="invited" x-model="base"><span>The parents invited<small>For every meeting, e.g. a Form 1 meeting counts Form 1 parents</small></span></label>
            </div>
            <div class="pt-help" x-show="base === 'general_all'">Use this if your PTA rules say decisions at a general meeting need a share of the whole membership. A General meeting for one form will then rarely reach quorum.</div>
        </div>
        @if($upcoming)
        <label style="display:flex;gap:10px;align-items:flex-start;font-size:13px;cursor:pointer">
            <input type="hidden" name="apply_upcoming" value="0">
            <input type="checkbox" name="apply_upcoming" value="1" checked style="width:17px;height:17px;margin-top:2px;accent-color:var(--ax-green)">
            <span>Use this quorum for the {{ $upcoming }} upcoming {{ Str::plural('meeting', $upcoming) }} too<span class="pt-help" style="display:block;margin:2px 0 0">Otherwise they keep the quorum they were scheduled with. Past meetings never change.</span></span>
        </label>
        @endif
    </div>

    <div class="ax-card-h" style="border-top:1px solid var(--ax-border-soft)"><div><div class="ax-card-t">Reminders</div></div></div>
    <div class="ax-card-b pt-stack">
        <label style="display:flex;gap:10px;align-items:flex-start;font-size:13px;cursor:pointer">
            <input type="hidden" name="auto_reminders" value="0">
            <input type="checkbox" name="auto_reminders" value="1" @checked(old('auto_reminders', $autoReminders ? '1' : '0') === '1') style="width:17px;height:17px;margin-top:2px;accent-color:var(--ax-green)">
            <span>Tick “Text reminders automatically” on new meetings<span class="pt-help" style="display:block;margin:2px 0 0">A week, two days and the morning before, to the parents invited. You can still switch it off for a single meeting.</span></span>
        </label>
    </div>
    <div class="ax-card-h" style="border-top:1px solid var(--ax-border-soft)"><div><div class="ax-card-t">Invitations &amp; replies</div><div class="ax-card-s">What parents see on their invitation link and how they answer</div></div></div>
    <div class="ax-card-b" style="padding-top:2px">
        @foreach([
            'show_agenda' => ['Show the agenda on the invitation', 'Parents see the meeting’s agenda items before they reply.'],
            'allow_maybe' => ['Let parents answer “Maybe”', 'Off: parents choose only Yes or No, which makes the turnout forecast sharper.'],
            'show_pass' => ['Show the QR entry pass', 'The pass and 8-letter code for the gate. Off: staff find parents by name, phone or child at check-in.'],
            'portal_replies' => ['Parents can reply in the parent portal', 'Off: they reply only through the link in their SMS invitation.'],
            'show_forecast' => ['Show expected turnout on the meeting page', 'An estimate from the replies so far and how people with each reply turned up before.'],
            'text_added' => ['Text parents added to a guest list by default', 'When you change who a meeting invites, “Text the newly added parents” starts ticked.'],
        ] as $key => [$title, $help])
        <label class="pt-row" style="gap:12px;cursor:pointer;align-items:flex-start">
            <input type="hidden" name="{{ $key }}" value="0">
            <input type="checkbox" name="{{ $key }}" value="1" @checked(old($key, $opts[$key] ? '1' : '0') === '1') style="width:17px;height:17px;margin-top:3px;accent-color:var(--ax-green);flex-shrink:0">
            <span class="min-w-0 flex-1"><span class="pt-row-t" style="display:block">{{ $title }}</span><span class="pt-row-s">{{ $help }}</span></span>
        </label>
        @endforeach
    </div>
    <div class="ax-card-h" id="fines" style="border-top:1px solid var(--ax-border-soft)"><div><div class="ax-card-t">Meeting fines</div><div class="ax-card-s">Charge parents who miss a meeting or come late</div></div></div>
    <div class="ax-card-b pt-stack" style="padding-top:2px">
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:14px">
            <div>
                <label class="pt-f" for="f-abs">Fine for being absent <small>{{ school_currency() }}</small></label>
                <input id="f-abs" type="number" name="fine_absent" min="0" step="0.01" x-model="fAbsent" placeholder="0 = no fine" class="pt-fi">
            </div>
            <div>
                <label class="pt-f" for="f-late">Fine for coming late <small>{{ school_currency() }}</small></label>
                <input id="f-late" type="number" name="fine_late" min="0" step="0.01" x-model="fLate" placeholder="0 = no fine" class="pt-fi">
            </div>
        </div>
        <div>
            <label class="pt-f" for="f-after">Late after <small>minutes after the meeting starts</small></label>
            <input id="f-after" type="number" name="late_after" min="1" max="600" required x-model.number="lateAfter" class="pt-fi" style="width:110px">
            <div class="pt-quick">
                @foreach([15 => '15 min', 30 => '30 min', 60 => '1 hour', 90 => '1½ hours', 120 => '2 hours'] as $m => $l)<button type="button" @click="lateAfter = {{ $m }}" :class="lateAfter === {{ $m }} && 'on'">{{ $l }}</button>@endforeach
            </div>
            <div class="pt-help">A meeting starting at 10:00 counts parents who check in after <b x-text="(() => { const t = 600 + (lateAfter || 0); return String(Math.floor(t / 60) % 24).padStart(2, '0') + ':' + String(t % 60).padStart(2, '0'); })()"></b> as late. This is also the “late” shown on meeting pages.</div>
        </div>
        <div>
            <span class="pt-f">Fine at these meetings</span>
            <div style="display:flex;flex-wrap:wrap;gap:8px 18px">
                @foreach(\App\Models\PtaMeeting::TYPES as $k => $l)
                <label style="display:flex;gap:7px;align-items:center;font-size:13px;cursor:pointer"><input type="checkbox" name="fine_types[]" value="{{ $k }}" @checked(in_array($k, old('fine_types', $fines['types']), true)) style="width:16px;height:16px;accent-color:var(--ax-green)">{{ $l }}</label>
                @endforeach
            </div>
        </div>
        <label style="display:flex;gap:10px;align-items:flex-start;font-size:13px;cursor:pointer">
            <input type="hidden" name="fine_excuse" value="0">
            <input type="checkbox" name="fine_excuse" value="1" @checked(old('fine_excuse', $fines['excuse_apologies'] ? '1' : '0') === '1') style="width:17px;height:17px;margin-top:2px;accent-color:var(--ax-green)">
            <span>Don’t fine parents who sent apologies<span class="pt-help" style="display:block;margin:2px 0 0">Parents who replied “Can’t come” to the invitation are not fined for being absent.</span></span>
        </label>
        <label style="display:flex;gap:10px;align-items:flex-start;font-size:13px;cursor:pointer">
            <input type="hidden" name="fine_notice" value="0">
            <input type="checkbox" name="fine_notice" value="1" @checked(old('fine_notice', $fines['notice'] ? '1' : '0') === '1') style="width:17px;height:17px;margin-top:2px;accent-color:var(--ax-green)">
            <span>Tell parents about the fines in invitations and reminders<span class="pt-help" style="display:block;margin:2px 0 0">Adds a line such as “Fines: absent GHS 50, late (after 10:30) GHS 20.” to the SMS reminders, the invitation page and the parent portal.</span></span>
        </label>
        <div class="pt-help" style="margin:0">Fines are never charged by themselves. When a meeting is marked completed, its page shows who would be fined and a <b>Charge fines</b> button. Fines become PTA dues: parents see them in the portal and can pay online. A fine nobody has paid can be waived under Finance.</div>
    </div>
    <div class="ax-card-h" style="border-top:1px solid var(--ax-border-soft)"><div><div class="ax-card-t">Dues</div><div class="ax-card-s">How parents pay PTA dues</div></div></div>
    <div class="ax-card-b pt-stack" style="padding-top:2px">
        <label class="pt-row" style="gap:12px;cursor:pointer;align-items:flex-start">
            <input type="hidden" name="online_dues" value="0">
            <input type="checkbox" name="online_dues" value="1" @checked(old('online_dues', $opts['online_dues'] ? '1' : '0') === '1') style="width:17px;height:17px;margin-top:3px;accent-color:var(--ax-green);flex-shrink:0">
            <span class="min-w-0 flex-1"><span class="pt-row-t" style="display:block">Parents can pay dues online</span><span class="pt-row-s">A “Pay online” button on the parent portal’s dashboard and Fees page (mobile money or card, through Paystack). Payments are checked with Paystack and put on the parent’s dues automatically.@unless($paystackReady) <b>Paystack is not set up for the school yet, so the button stays hidden.</b>@endunless</span></span>
        </label>
        <label class="pt-row" style="gap:12px;cursor:pointer;align-items:flex-start">
            <input type="hidden" name="text_receipts" value="0">
            <input type="checkbox" name="text_receipts" value="1" @checked(old('text_receipts', $opts['text_receipts'] ? '1' : '0') === '1') style="width:17px;height:17px;margin-top:3px;accent-color:var(--ax-green);flex-shrink:0">
            <span class="min-w-0 flex-1"><span class="pt-row-t" style="display:block">Text parents a receipt when they pay</span><span class="pt-row-s">For payments recorded at the office and paid online: the amount, receipt number and what they still owe. About one SMS unit each.</span></span>
        </label>
        <div>
            <label class="pt-f" for="pta-acct">PTA Paystack subaccount <small>optional</small></label>
            <input id="pta-acct" type="text" name="pta_paystack_subaccount" value="{{ old('pta_paystack_subaccount', $subaccount) }}" maxlength="40" placeholder="ACCT_xxxxxxxx" class="pt-fi" style="max-width:280px;font-family:ui-monospace,monospace">
            @error('pta_paystack_subaccount')<div class="pt-help" style="color:#dc2626">{{ $message }}</div>@enderror
            <div class="pt-help">With a subaccount, online dues go straight to the PTA’s bank account and the PTA bears the Paystack fee. Empty: they go to the school’s Paystack account, like payments at the office.</div>
        </div>
    </div>
    <div class="pt-dlg-f" style="border-top:1px solid var(--ax-border-soft)">
        @can('manage_pta')
        <button type="submit" class="ax-tb ax-tb-primary">Save settings</button>
        @else
        <span class="pt-help" style="margin:0">Only staff who manage the PTA can change these.</span>
        @endcan
    </div>
</form>

</div>
@endsection
