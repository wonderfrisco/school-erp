@extends('layouts.app')
@section('page_title', $alumni->full_name)

@include('admin.alumni._styles')

@php
    $canManage = auth()->user()->can('manage_alumni');
    $done = count(array_filter($checks));
    $pct = (int) round($done / count($checks) * 100);
    $missing = array_keys(array_filter($checks, fn ($ok) => ! $ok));
    $initials = collect(preg_split('/\s+/', trim($alumni->full_name)))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
    $hue = 'hsl('.(crc32($alumni->full_name) % 360).' 62% 42%)';
    $sms = $alumni->smsPhone();
    $owing = $dues->sum('balance');
    $methods = collect(\App\Models\AlumniDuePayment::METHODS)->except('online');
    $currentOffices = $alumni->offices->filter(fn ($o) => ! $o->ends_on || $o->ends_on->isFuture());
    $portal = match (true) {
        $alumni->last_login_at && $alumni->last_login_at->gte(now()->subDays(90)) => ['p-active', 'Active on the portal'],
        (bool) $alumni->last_login_at => ['p-idle', 'Portal: last seen '.$alumni->last_login_at->format('M Y')],
        (bool) $alumni->user_id => ['p-never', 'Portal account, never signed in'],
        default => ['p-none', 'No portal account'],
    };
    $icon = [
        'joined' => 'M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z',
        'shield' => 'M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z',
        'check'  => 'M5 13l4 4L19 7',
        'login'  => 'M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1',
        'alert'  => 'M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z',
        'mentor' => 'M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z',
        'money'  => 'M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z',
        'gift'   => 'M12 8v13m0-13V6a2 2 0 112 2h-2zm0 0V5.5A2.5 2.5 0 109.5 8H12zm-7 4h14M5 12a2 2 0 110-4h14a2 2 0 110 4M5 12v7a2 2 0 002 2h10a2 2 0 002-2v-7',
        'work'   => 'M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z',
        'star'   => 'M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z',
        'phone'  => 'M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z',
        'chat'   => 'M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z',
        'mail'   => 'M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z',
        'edit'   => 'M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z',
        'copy'   => 'M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z',
    ];
    $svg = fn ($k, $w = 2) => '<svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="'.$w.'"><path stroke-linecap="round" stroke-linejoin="round" d="'.$icon[$k].'"/></svg>';
@endphp

@push('styles')
<style>
.ax-pro{display:flex;gap:18px;align-items:flex-start;flex-wrap:wrap;padding:20px}
.ax-pro .ax-av{width:84px;height:84px;border-radius:22px;font-size:26px}
.ax-pro-main{flex:1;min-width:240px}
.ax-pro h1{font-size:24px;font-weight:800;letter-spacing:-.02em;line-height:1.15}
.ax-pro-work{font-size:13.5px;color:var(--ax-sub);margin-top:4px}
.ax-pro-tags{display:flex;flex-wrap:wrap;gap:6px;margin-top:10px}
.ax-pro-acts{display:flex;gap:8px;flex-wrap:wrap;align-items:center}
.ax-stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));border-top:1px solid var(--ax-border)}
@media (max-width:760px){.ax-stats{grid-template-columns:repeat(2,minmax(0,1fr))}}
.ax-stat{padding:14px 20px;border-right:1px solid var(--ax-border-soft)}
.ax-stat:last-child{border-right:0}
.ax-stat-l{font-size:11.5px;color:var(--ax-muted);font-weight:600}
.ax-stat-v{font-size:19px;font-weight:800;margin-top:4px;font-variant-numeric:tabular-nums;letter-spacing:-.01em}
.ax-stat-f{font-size:11.5px;color:var(--ax-faint);margin-top:2px}
.ax-dl{display:grid;grid-template-columns:118px minmax(0,1fr);gap:9px 12px;font-size:13px}
.ax-dl dt{color:var(--ax-muted);font-size:12.5px}
.ax-dl dd{color:var(--ax-text);font-weight:500;word-break:break-word;display:flex;align-items:center;gap:6px}
.ax-copy{border:0;background:none;color:var(--ax-faint);cursor:pointer;padding:2px;border-radius:5px;display:inline-flex}
.ax-copy:hover{color:var(--ax-accent);background:var(--ax-accent-soft)}
.ax-copy svg{width:13px;height:13px}
.ax-tl{position:relative}
.ax-tl-i{display:flex;gap:12px;padding:8px 0;position:relative}
.ax-tl-i:not(:last-child)::before{content:"";position:absolute;left:14px;top:36px;bottom:-4px;width:1px;background:var(--ax-border)}
.ax-tl-d{width:29px;height:29px;border-radius:50%;flex-shrink:0;display:flex;align-items:center;justify-content:center;background:var(--ax-surface-3);color:var(--ax-muted)}
.ax-tl-d svg{width:14px;height:14px}
.ax-tl-d.money,.ax-tl-d.gift{background:var(--ax-blue-soft);color:var(--ax-blue)}
.ax-tl-d.check,.ax-tl-d.joined{background:var(--ax-green-soft);color:var(--ax-green)}
.ax-tl-d.alert{background:var(--ax-red-soft);color:var(--ax-red)}
.ax-tl-d.star,.ax-tl-d.mentor{background:var(--ax-amber-soft);color:var(--ax-amber)}
.ax-due{border:1px solid var(--ax-border-soft);border-radius:12px;padding:12px 14px}
.ax-due+.ax-due{margin-top:10px}
.ax-due-h{display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap}
.ax-due-t{font-weight:650;font-weight:600;font-size:13.5px}
.ax-pay{display:grid;grid-template-columns:repeat(3,minmax(0,1fr)) auto;gap:8px;margin-top:12px;align-items:end}
@media (max-width:640px){.ax-pay{grid-template-columns:1fr}}
.ax-pay label{font-size:11px;font-weight:600;color:var(--ax-muted);display:block;margin-bottom:4px}
.ax-pay input,.ax-pay select{width:100%;height:36px;border-radius:9px;border:1px solid var(--ax-border);background:var(--ax-surface);color:var(--ax-text);padding:0 10px;font-size:13px;font-family:inherit}
.ax-checklist li{display:flex;align-items:center;gap:9px;font-size:12.8px;padding:5px 0;color:var(--ax-sub)}
.ax-checklist li span{width:18px;height:18px;border-radius:50%;display:inline-flex;align-items:center;justify-content:center;flex-shrink:0}
.ax-checklist li.ok span{background:var(--ax-green-soft);color:var(--ax-green)}
.ax-checklist li.no span{border:1.5px dashed var(--ax-border);color:transparent}
.ax-checklist li.no{color:var(--ax-muted)}
.ax-checklist svg{width:11px;height:11px}
.ax-mini{display:flex;align-items:center;gap:10px;padding:7px 0}
.ax-mini .ax-av{width:32px;height:32px;border-radius:9px;font-size:11px}
.ax-mini:hover .ax-name{color:var(--ax-accent)}
.ax-warnbox{border-radius:12px;background:var(--ax-amber-soft);color:var(--ax-amber);padding:12px 14px;font-size:12.8px;line-height:1.5}
.ax-danger{border-color:color-mix(in srgb,var(--ax-red) 30%,var(--ax-border))}
.ax-btn-danger{color:var(--ax-red)!important;border-color:color-mix(in srgb,var(--ax-red) 35%,var(--ax-border))!important}
.ax-menu{position:absolute;right:0;top:calc(100% + 6px);z-index:30;min-width:220px;background:var(--ax-surface);border:1px solid var(--ax-border);border-radius:12px;box-shadow:0 20px 50px -12px rgba(15,23,42,.3);padding:6px}
.ax-menu a,.ax-menu button{display:flex;width:100%;align-items:center;gap:9px;padding:8px 10px;border-radius:8px;font-size:13px;color:var(--ax-sub);border:0;background:none;cursor:pointer;font-family:inherit;text-align:left}
.ax-menu a:hover,.ax-menu button:hover{background:var(--ax-surface-2);color:var(--ax-text)}
.ax-menu svg{width:15px;height:15px}
</style>
@endpush

@section('content')
<div class="ax" x-data="{ menu: false, payFor: null, toast: '', copy(t) { navigator.clipboard?.writeText(t); this.toast = 'Copied'; setTimeout(() => this.toast = '', 1500) } }">

<div class="ax-eyebrow" style="margin-bottom:10px">
    <a href="{{ route('admin.alumni.overview') }}">Alumni</a> <span style="color:var(--ax-faint)">/</span>
    <a href="{{ url()->previous() !== url()->current() && str_contains(url()->previous(), '/alumni/directory') ? url()->previous() : route('admin.alumni.directory.index') }}">Directory</a>
</div>

@if($alumni->removal_requested_at)
<div class="ax-att red" style="margin-bottom:14px;background:var(--ax-red-soft);border-color:transparent">
    <div class="ax-att-n" style="background:transparent">{!! $svg('alert') !!}</div>
    <div>
        <div class="ax-att-t" style="color:var(--ax-red)">Asked for their data to be removed on {{ $alumni->removal_requested_at->format('d M Y') }}</div>
        <div class="ax-att-d">Deleting the record removes their details and closes their portal login. Do this soon, and keep a note that it was done.</div>
    </div>
</div>
@endif

{{-- ── Profile header ── --}}
<div class="ax-card" style="margin-bottom:16px">
    <div class="ax-pro">
        <div class="ax-av" style="--h: {{ $hue }}">
            @if($alumni->profile_photo)<img src="{{ route('admin.alumni.directory.photo', $alumni) }}" alt="">@else{{ $initials }}@endif
        </div>
        <div class="ax-pro-main">
            <h1>{{ $alumni->full_name }}</h1>
            <div class="ax-pro-work">
                {{ $alumni->workLabel() ?: 'No job recorded' }}@if($l = $alumni->locationLabel()) · {{ $l }}@endif
            </div>
            <div class="ax-pro-tags">
                <a href="{{ route('admin.alumni.year-groups.show', $alumni->graduation_year) }}" class="ax-year">Class of {{ $alumni->graduation_year }}</a>
                @if($alumni->program)<span class="ax-tag">{{ $alumni->program }}</span>@endif
                @if($alumni->house)<span class="ax-tag">{{ $alumni->house->name }}</span>@endif
                <span class="ax-pill {{ $portal[0] }}"><i></i>{{ $portal[1] }}</span>
                @foreach($currentOffices as $o)<span class="ax-pill p-never"><i></i>{{ $o->position }}{{ $o->graduation_year ? ' · '.$o->graduation_year : '' }}</span>@endforeach
                @if($alumni->mentor?->status === 'approved')<span class="ax-pill p-idle"><i></i>Mentor</span>@endif
            </div>
        </div>
        <div class="ax-pro-acts">
            @if($alumni->phone_number)
            <a href="tel:{{ $alumni->phone_number }}" class="ax-tb" title="Call {{ $alumni->phone_number }}">{!! $svg('phone') !!} Call</a>
            @endif
            @if($sms)
            <a href="https://wa.me/{{ ltrim($sms, '+') }}" target="_blank" rel="noopener" class="ax-tb">{!! $svg('chat') !!} WhatsApp</a>
            @endif
            @if($alumni->email)
            <a href="mailto:{{ $alumni->email }}" class="ax-tb">{!! $svg('mail') !!} Email</a>
            @endif
            @if($canManage && ! $alumni->isPending())
            <a href="{{ route('admin.alumni.directory.edit', $alumni) }}" class="ax-tb ax-tb-primary">{!! $svg('edit') !!} Edit</a>
            <div style="position:relative" @click.outside="menu=false">
                <button type="button" class="ax-tb" style="padding:0 10px" @click="menu=!menu" aria-label="More actions">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4"><path stroke-linecap="round" stroke-linejoin="round" d="M5 12h.01M12 12h.01M19 12h.01"/></svg>
                </button>
                <div class="ax-menu" x-show="menu" x-cloak x-transition>
                    <a href="#merge" @click="menu=false">{!! $svg('copy') !!} Merge with a duplicate…</a>
                    @if($alumni->student)
                    <a href="{{ route('admin.admission.show', $alumni->student) }}">{!! $svg('joined') !!} Open former student record</a>
                    @endif
                    <form method="POST" action="{{ route('admin.alumni.directory.destroy', $alumni) }}" onsubmit="return confirm('Delete {{ addslashes($alumni->full_name) }}\'s alumni record? Their portal login closes too. This cannot be undone.')">
                        @csrf @method('DELETE')
                        <button type="submit" style="color:var(--ax-red)">{!! $svg('alert') !!} Delete record</button>
                    </form>
                </div>
            </div>
            @endif
        </div>
    </div>
    <div class="ax-stats">
        <div class="ax-stat">
            <div class="ax-stat-l">Profile</div>
            <div class="ax-stat-v">{{ $pct }}% complete</div>
            <div class="ax-meter" style="margin-top:7px"><span style="width: {{ $pct }}%"></span></div>
        </div>
        <div class="ax-stat">
            <div class="ax-stat-l">Phone</div>
            <div class="ax-stat-v" style="font-size:15px;margin-top:7px">
                @if($alumni->contact_verified_at)<span class="ax-v ok" style="font-size:14px">{!! $svg('check', 2.6) !!} Confirmed</span>
                @elseif($alumni->phone_number)<span style="color:var(--ax-amber)">Not confirmed</span>
                @else<span style="color:var(--ax-muted)">No number</span>@endif
            </div>
            <div class="ax-stat-f">{{ $alumni->contact_verified_at ? 'on '.$alumni->contact_verified_at->format('d M Y') : 'Confirmed at first portal sign-in' }}</div>
        </div>
        @if($canFinance)
        <div class="ax-stat">
            <div class="ax-stat-l">Dues</div>
            <div class="ax-stat-v" style="{{ $owing > 0 ? 'color:var(--ax-amber)' : '' }}">{{ $dues->isEmpty() ? '—' : ($owing > 0 ? $currency.' '.number_format($owing, 2).' owed' : 'Up to date') }}</div>
            <div class="ax-stat-f">{{ $dues->count() }} active {{ \Illuminate\Support\Str::plural('due', $dues->count()) }} apply</div>
        </div>
        <div class="ax-stat">
            <div class="ax-stat-l">Given to appeals</div>
            <div class="ax-stat-v">{{ $currency }} {{ number_format($givenTotal, 2) }}</div>
            <div class="ax-stat-f">{{ $gifts->count() ? $gifts->count().' '.\Illuminate\Support\Str::plural('gift', $gifts->count()) : 'No gifts yet' }}</div>
        </div>
        @else
        <div class="ax-stat">
            <div class="ax-stat-l">Last portal visit</div>
            <div class="ax-stat-v" style="font-size:16px">{{ $alumni->last_login_at?->diffForHumans() ?? 'Never' }}</div>
        </div>
        <div class="ax-stat">
            <div class="ax-stat-l">Alumni directory</div>
            <div class="ax-stat-v" style="font-size:16px">{{ $alumni->isListed() ? 'Listed' : 'Not listed' }}</div>
        </div>
        @endif
    </div>
</div>

<div class="ax-grid ax-g-main" style="align-items:start">
{{-- ════ Main column ════ --}}
<div style="display:flex;flex-direction:column;gap:16px;min-width:0">

    @if($canFinance && $dues->isNotEmpty())
    <div class="ax-card">
        <div class="ax-card-h">
            <div><div class="ax-card-t">Dues</div><div class="ax-card-s">Active dues that apply to the class of {{ $alumni->graduation_year }}</div></div>
            <a href="{{ route('admin.alumni.dues.index') }}" class="ax-link">All dues</a>
        </div>
        <div class="ax-card-b">
            @foreach($dues as $due)
            @php $dp = (float) $due->amount > 0 ? min(100, (int) round($due->paid / (float) $due->amount * 100)) : 100; @endphp
            <div class="ax-due">
                <div class="ax-due-h">
                    <a href="{{ route('admin.alumni.dues.show', $due) }}" class="ax-due-t">{{ $due->title }}</a>
                    @if($due->balance > 0)
                        <span class="ax-pill p-never"><i></i>{{ $currency }} {{ number_format($due->balance, 2) }} to pay</span>
                    @else
                        <span class="ax-pill p-active"><i></i>Paid in full</span>
                    @endif
                </div>
                <div class="ax-prog-bar"><span style="width: {{ $dp }}%"></span></div>
                <div class="ax-prog-f" style="display:flex;justify-content:space-between;gap:8px;flex-wrap:wrap">
                    <span>{{ $currency }} {{ number_format($due->paid, 2) }} of {{ number_format((float) $due->amount, 2) }}@if($due->due_date) · due {{ $due->due_date->format('d M Y') }}@endif</span>
                    @if($due->balance > 0 && $alumni->index_number)
                    <a href="#" class="ax-link" @click.prevent="payFor = payFor === {{ $due->id }} ? null : {{ $due->id }}">Record a payment</a>
                    @endif
                </div>
                @if($due->balance > 0 && $alumni->index_number)
                <form method="POST" action="{{ route('admin.alumni.dues.payments.store', $due) }}" class="ax-pay" x-show="payFor === {{ $due->id }}" x-cloak>
                    @csrf
                    <input type="hidden" name="index_number" value="{{ $alumni->index_number }}">
                    <div><label>Amount ({{ $currency }})</label><input type="number" name="amount" step="0.01" min="0.01" max="{{ $due->balance }}" value="{{ $due->balance }}" required></div>
                    <div><label>Method</label><select name="method">@foreach($methods as $k => $m)<option value="{{ $k }}">{{ $m }}</option>@endforeach</select></div>
                    <div><label>Note (optional)</label><input type="text" name="note" maxlength="255" placeholder="e.g. paid to treasurer"></div>
                    <button type="submit" class="ax-tb ax-tb-primary" style="height:36px">Save</button>
                </form>
                @endif
            </div>
            @endforeach
            @error('amount')<p style="color:var(--ax-red);font-size:12px;margin-top:8px">{{ $message }}</p>@enderror
            @error('index_number')<p style="color:var(--ax-red);font-size:12px;margin-top:8px">{{ $message }}</p>@enderror
        </div>
    </div>
    @endif

    <div class="ax-card">
        <div class="ax-card-h"><div><div class="ax-card-t">History</div><div class="ax-card-s">What this alumnus has done, newest first</div></div></div>
        <div class="ax-card-b ax-tl">
            @forelse($timeline as $e)
            <div class="ax-tl-i">
                <div class="ax-tl-d {{ $e['icon'] }}">{!! $svg($e['icon']) !!}</div>
                <div>
                    <div style="font-size:13px;color:var(--ax-sub)">{{ $e['text'] }}</div>
                    <div class="ax-ev-w" title="{{ $e['at']->format('d M Y, H:i') }}">{{ $e['at']->format('d M Y') }} · {{ $e['at']->diffForHumans() }}</div>
                </div>
            </div>
            @empty
            <p class="ax-empty">Nothing recorded yet.</p>
            @endforelse
        </div>
    </div>

    @if($alumni->bio || $alumni->education->isNotEmpty())
    <div class="ax-card">
        <div class="ax-card-h"><div><div class="ax-card-t">About</div><div class="ax-card-s">From their portal profile</div></div></div>
        <div class="ax-card-b">
            @if($alumni->bio)<p style="font-size:13.5px;line-height:1.6;color:var(--ax-sub);white-space:pre-line">{{ $alumni->bio }}</p>@endif
            @if($alumni->education->isNotEmpty())
            <div class="ax-section-t" style="margin-top:{{ $alumni->bio ? '16px' : '0' }}">Education after school</div>
            @foreach($alumni->education as $edu)
            <div style="padding:8px 0;{{ ! $loop->last ? 'border-bottom:1px solid var(--ax-border-soft)' : '' }}">
                <div style="font-weight:600;font-size:13.5px">{{ $edu->institution }}</div>
                <div style="font-size:12px;color:var(--ax-muted)">{{ $edu->levelLabel() }}@if($edu->course) · {{ $edu->course }}@endif @if($edu->yearsLabel()) · {{ $edu->yearsLabel() }}@endif</div>
            </div>
            @endforeach
            @endif
        </div>
    </div>
    @endif

    @if($opportunities->isNotEmpty())
    <div class="ax-card">
        <div class="ax-card-h"><div><div class="ax-card-t">Opportunities they posted</div></div>
            @can('manage_alumni')<a href="{{ route('admin.alumni.opportunities.index') }}" class="ax-link">All opportunities</a>@endcan</div>
        <div class="ax-card-b">
            @foreach($opportunities as $o)
            <div style="display:flex;justify-content:space-between;gap:10px;padding:7px 0;font-size:13px">
                <span>{{ $o->title }} <span style="color:var(--ax-faint)">· {{ $o->typeLabel() }}</span></span>
                <span class="ax-pill {{ $o->status === 'approved' ? 'p-active' : ($o->status === 'pending' ? 'p-never' : 'p-none') }}"><i></i>{{ ucfirst($o->status) }}</span>
            </div>
            @endforeach
        </div>
    </div>
    @endif
</div>

{{-- ════ Side column ════ --}}
<div style="display:flex;flex-direction:column;gap:16px;min-width:0">

    @if($possibleDuplicates->isNotEmpty() && $canManage)
    <div class="ax-warnbox">
        <strong>Possible duplicate{{ $possibleDuplicates->count() > 1 ? 's' : '' }}.</strong>
        @foreach($possibleDuplicates as $d)
            <div style="margin-top:6px;display:flex;justify-content:space-between;gap:8px;align-items:center">
                <a href="{{ route('admin.alumni.directory.show', $d) }}" style="text-decoration:underline">{{ $d->full_name }}</a>
                <span style="font-size:11.5px">Class of {{ $d->graduation_year }}{{ $d->phone_number && $d->phone_number === $alumni->phone_number ? ' · same phone' : ' · same name' }}</span>
                @if($d->index_number && ! $alumni->isPending())
                <a href="{{ route('admin.alumni.directory.merge.preview', [$alumni, 'other' => $d->index_number]) }}" style="font-weight:700;white-space:nowrap">Compare →</a>
                @endif
            </div>
        @endforeach
    </div>
    @endif

    <div class="ax-card">
        <div class="ax-card-h"><div class="ax-card-t">Details</div></div>
        <div class="ax-card-b">
            <dl class="ax-dl">
                <dt>Index number</dt>
                <dd>@if($alumni->index_number)<span class="ax-mono" style="color:var(--ax-text)">{{ $alumni->index_number }}</span><button type="button" class="ax-copy" @click="copy(@js($alumni->index_number))" title="Copy">{!! $svg('copy') !!}</button>@else — @endif</dd>
                <dt>Phone</dt>
                <dd>@if($alumni->phone_number)<span class="ax-mono" style="color:var(--ax-text)">{{ $alumni->phone_number }}</span><button type="button" class="ax-copy" @click="copy(@js($alumni->phone_number))" title="Copy">{!! $svg('copy') !!}</button>@else — @endif</dd>
                <dt>Email</dt>
                <dd>@if($alumni->email)<span>{{ $alumni->email }}</span><button type="button" class="ax-copy" @click="copy(@js($alumni->email))" title="Copy">{!! $svg('copy') !!}</button>@else — @endif</dd>
                <dt>Class</dt><dd>{{ $alumni->graduation_year }}</dd>
                <dt>Programme</dt><dd>{{ $alumni->program ?: '—' }}</dd>
                <dt>House</dt><dd>{{ $alumni->house?->name ?: '—' }}</dd>
                <dt>Industry</dt><dd>{{ $alumni->industry ?: '—' }}</dd>
                <dt>Lives in</dt><dd>{{ $alumni->locationLabel() ?: '—' }}</dd>
                @if($alumni->linkedin_url)
                <dt>LinkedIn</dt><dd><a href="{{ $alumni->linkedin_url }}" target="_blank" rel="noopener nofollow" class="ax-link">View profile ↗</a></dd>
                @endif
                @if($alumni->student)
                <dt>School record</dt><dd><a href="{{ route('admin.admission.show', $alumni->student) }}" class="ax-link">{{ $alumni->student->full_name }}</a></dd>
                @endif
            </dl>
        </div>
    </div>

    <div class="ax-card">
        <div class="ax-card-h">
            <div><div class="ax-card-t">Profile completeness</div><div class="ax-card-s">{{ $done }} of {{ count($checks) }} filled in</div></div>
            <span class="ax-ring" style="--p: {{ $pct }};width:40px;height:40px;font-size:11px"><span>{{ $pct }}</span></span>
        </div>
        <div class="ax-card-b">
            <ul class="ax-checklist">
                @foreach($checks as $label => $ok)
                <li class="{{ $ok ? 'ok' : 'no' }}"><span>{!! $svg('check', 3) !!}</span>{{ $label }}</li>
                @endforeach
            </ul>
            @if($missing && $alumni->user_id === null && $alumni->phone_number)
            <p style="font-size:12px;color:var(--ax-muted);margin-top:8px;line-height:1.5">They have no portal account yet. Once they sign in with an SMS code, they can fill in the rest themselves.</p>
            @elseif($missing)
            <p style="font-size:12px;color:var(--ax-muted);margin-top:8px;line-height:1.5">They can complete the rest from their alumni portal profile.</p>
            @endif
        </div>
    </div>

    <div class="ax-card">
        <div class="ax-card-h">
            <div><div class="ax-card-t">Classmates</div><div class="ax-card-s">Others from the class of {{ $alumni->graduation_year }}</div></div>
            <a href="{{ route('admin.alumni.directory.index', ['year' => $alumni->graduation_year]) }}" class="ax-link">{{ number_format($network['class']) }} →</a>
        </div>
        <div class="ax-card-b" style="padding-top:8px">
            @forelse($network['sample'] as $m)
            <a href="{{ route('admin.alumni.directory.show', $m) }}" class="ax-mini">
                @php $mi = collect(preg_split('/\s+/', trim($m->full_name)))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode(''); @endphp
                <div class="ax-av" style="--h: hsl({{ crc32($m->full_name) % 360 }} 62% 42%)">
                    @if($m->profile_photo)<img src="{{ route('admin.alumni.directory.photo', $m) }}" alt="" loading="lazy">@else{{ $mi }}@endif
                </div>
                <div style="min-width:0">
                    <div class="ax-name" style="font-size:13px">{{ $m->full_name }}</div>
                    <div class="ax-meta" style="max-width:220px">{{ $m->workLabel() ?: ($m->program ?: '—') }}</div>
                </div>
            </a>
            @empty
            <p class="ax-empty">No one else from this class is on record yet.</p>
            @endforelse
            <div style="display:flex;gap:14px;flex-wrap:wrap;margin-top:8px;font-size:12px">
                @if($alumni->program && $network['programme'])
                <a href="{{ route('admin.alumni.directory.index', ['year' => $alumni->graduation_year, 'program' => $alumni->program]) }}" class="ax-link">{{ $network['programme'] }} in the same programme</a>
                @endif
                @if($alumni->industry && $network['industry'])
                <a href="{{ route('admin.alumni.directory.index', ['industry' => $alumni->industry]) }}" class="ax-link">{{ $network['industry'] }} others in {{ $alumni->industry }}</a>
                @endif
            </div>
        </div>
    </div>

    <div class="ax-card">
        <div class="ax-card-h"><div class="ax-card-t">Privacy</div></div>
        <div class="ax-card-b">
            <dl class="ax-dl">
                <dt>Alumni directory</dt><dd>{{ $alumni->isListed() ? 'Listed: other alumni can find them' : 'Not listed' }}</dd>
                <dt>Consent</dt><dd>{{ $alumni->consent_at ? 'Given '.$alumni->consent_at->format('d M Y') : 'Not recorded' }}</dd>
                <dt>Record added</dt><dd>{{ $alumni->created_at?->format('d M Y') }} · {{ ['graduation' => 'graduation', 'self_signup' => 'self sign-up', 'manual' => 'by staff', 'import' => 'import'][$alumni->signup_source] ?? 'unknown' }}</dd>
            </dl>
        </div>
    </div>

    @if($canManage && ! $alumni->isPending())
    <form method="GET" action="{{ route('admin.alumni.directory.merge.preview', $alumni) }}" class="ax-card" id="merge">
        <div class="ax-card-h"><div><div class="ax-card-t">Merge a duplicate</div><div class="ax-card-s">Enter the other record's index number. You'll see both side by side before anything changes.</div></div></div>
        <div class="ax-card-b" style="display:flex;gap:8px">
            <input type="text" name="other" maxlength="50" required placeholder="Index number" class="ax-sel" style="flex:1;max-width:none;padding-right:11px">
            <button class="ax-tb">Compare</button>
        </div>
        @error('other')<p style="color:var(--ax-red);font-size:12px;padding:0 18px 14px">{{ $message }}</p>@enderror
    </form>
    @endif
</div>
</div>

<div class="ax-toast" x-show="toast" x-cloak x-transition x-text="toast"></div>
</div>
@endsection
