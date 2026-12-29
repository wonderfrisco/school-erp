@extends('layouts.app')
@section('page_title', $due->title)
@section('breadcrumb')
    <a href="{{ route('admin.alumni.overview') }}" class="hover:text-primary-600">Alumni</a>
    <span class="mx-2">/</span><a href="{{ route('admin.alumni.dues.index') }}" class="hover:text-primary-600">Dues</a>
    <span class="mx-2">/</span><span>{{ $due->title }}</span>
@endsection

@include('admin.alumni._styles')

@php
    $t        = $report['totals'];
    $cur      = school_currency();
    $money    = fn ($v) => $cur.' '.number_format((float) $v, 2);
    $pct      = $t['expected'] > 0 ? (int) min(100, round($t['collected'] / $t['expected'] * 100)) : 0;
    $outstanding = max(0, $t['expected'] - $t['collected']);
    $part     = $t['part_paid'] ?? 0;
    $notPaid  = max(0, $t['owing'] - $part);
    $initials = fn ($name) => collect(preg_split('/\s+/', trim((string) $name)))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
    $hue      = fn ($name) => 'hsl('.(crc32((string) $name) % 360).' 62% 42%)';
    $state = match (true) {
        ! $due->is_active => ['p-none', 'Closed'],
        ! $due->due_date => ['p-active', 'Open'],
        $due->due_date->lt(today()) => ['p-red', 'Overdue since '.$due->due_date->format('j M Y')],
        default => ['p-active', 'Due '.$due->due_date->format('j M Y')],
    };
    $reminder = "Reminder: {$due->title} ({$cur} ".number_format($due->amount, 2).") is outstanding. Pay on the alumni portal: ".route('alumni.dues', current_school()->slug);
    $payErrors = $errors->hasAny(['index_number', 'amount', 'method', 'note']);
    $methodIcons = [
        'cash' => 'M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z',
        'bank' => 'M3 21h18M5 21V10m4 11V10m6 11V10m4 11V10M12 3l9 5H3l9-5z',
        'momo' => 'M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z',
    ];
@endphp

@push('styles')
<style>
.ax-pane{display:flex;flex-direction:column;gap:16px;min-width:0}
.ax-dh{display:flex;flex-wrap:wrap;gap:18px;align-items:center;justify-content:space-between;padding:20px}
.ax-dh-main{display:flex;gap:16px;align-items:center;min-width:0;flex:1}
.ax-dh-badge{width:64px;height:64px;border-radius:18px;display:flex;align-items:center;justify-content:center;flex-shrink:0;
    background:linear-gradient(135deg,var(--ax-accent),color-mix(in srgb,var(--ax-accent) 60%,#0f172a));color:#fff;box-shadow:0 10px 24px -10px color-mix(in srgb,var(--ax-accent) 70%,transparent)}
.ax-dh-badge svg{width:28px;height:28px}
.ax-dh h1{font-size:23px;font-weight:800;letter-spacing:-.02em;line-height:1.15;display:flex;align-items:center;gap:10px;flex-wrap:wrap}
.ax-dh-sub{font-size:13px;color:var(--ax-muted);margin-top:5px}
.ax-dh-sub b{color:var(--ax-text)}
.ax-dh-desc{font-size:12.5px;color:var(--ax-sub);margin-top:6px;max-width:640px}
.ax-split{display:flex;height:10px;border-radius:99px;overflow:hidden;background:var(--ax-surface-3);gap:2px}
.ax-split span{display:block;height:100%}
.ax-split .s1{background:var(--ax-s1)} .ax-split .s2{background:var(--ax-s2)}
.ax-legend{display:flex;flex-wrap:wrap;gap:14px;font-size:12px;color:var(--ax-muted);margin-top:10px}
.ax-legend i{display:inline-block;width:10px;height:10px;border-radius:3px;margin-right:6px;vertical-align:-1px}
.ax-legend b{color:var(--ax-text);font-variant-numeric:tabular-nums}
.ax-yr{display:grid;grid-template-columns:64px minmax(0,1fr) 120px;gap:12px;align-items:center;padding:9px 18px;font-size:12.5px;transition:background .12s}
.ax-yr:hover{background:var(--ax-surface-2)}
.ax-yr.on{background:var(--ax-accent-soft)}
.ax-yr-b{height:7px;border-radius:99px;background:var(--ax-surface-3);overflow:hidden;display:flex;gap:2px}
.ax-yr-b span{display:block;height:100%}
.ax-yr-n{font-size:11px;color:var(--ax-muted);margin-top:4px;font-variant-numeric:tabular-nums}
.ax-yr-c{text-align:right;font-variant-numeric:tabular-nums;font-weight:600}
.ax-yr-c small{display:block;font-weight:500;color:var(--ax-muted);font-size:11px}
.ax-yrs{max-height:360px;overflow-y:auto;border-top:1px solid var(--ax-border)}
.ax-f{display:block;font-size:12px;font-weight:600;color:var(--ax-sub);margin-bottom:5px}
.ax-f small{font-weight:500;color:var(--ax-faint)}
.ax-fi{width:100%;height:38px;border-radius:10px;border:1px solid var(--ax-border);background:var(--ax-surface-2);color:var(--ax-text);padding:0 11px;font-size:13px;outline:none;font-family:inherit}
textarea.ax-fi{height:auto;padding:9px 11px;resize:vertical;line-height:1.45}
.ax-fi:focus{background:var(--ax-surface);border-color:var(--ax-accent);box-shadow:0 0 0 3px var(--ax-accent-soft)}
.ax-err{font-size:11.5px;color:var(--ax-red);margin-top:4px}
.ax-hint{font-size:11px;color:var(--ax-faint);margin-top:4px}
.ax-pick{position:relative}
.ax-pick-list{position:absolute;left:0;right:0;top:calc(100% + 4px);z-index:30;background:var(--ax-surface);border:1px solid var(--ax-border);border-radius:12px;
    box-shadow:0 16px 40px -12px rgba(15,23,42,.3);max-height:290px;overflow-y:auto;padding:4px}
.ax-pick-list button{display:flex;align-items:center;gap:10px;width:100%;padding:8px;border-radius:9px;border:0;background:none;text-align:left;cursor:pointer;color:var(--ax-text);font-family:inherit}
.ax-pick-list button:hover,.ax-pick-list button.hi{background:var(--ax-surface-3)}
.ax-pick-list .ax-av,.ax-pick-sel .ax-av{width:30px;height:30px;border-radius:9px;font-size:11px}
.ax-pick-sel{display:flex;align-items:center;gap:10px;min-height:44px;padding:6px 6px 6px 8px;border-radius:10px;border:1px solid var(--ax-accent);background:var(--ax-accent-soft)}
.ax-pick-sel button{margin-left:auto;width:26px;height:26px;border-radius:7px;border:0;background:none;color:var(--ax-muted);cursor:pointer}
.ax-pick-sel button:hover{background:var(--ax-surface);color:var(--ax-text)}
.ax-meth{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:6px}
.ax-meth label{display:flex;flex-direction:column;align-items:center;gap:3px;padding:9px 4px;border-radius:10px;border:1px solid var(--ax-border);cursor:pointer;font-size:11.5px;font-weight:600;color:var(--ax-sub);text-align:center;transition:all .12s}
.ax-meth input{position:absolute;opacity:0;pointer-events:none}
.ax-meth label.on{border-color:var(--ax-accent);background:var(--ax-accent-soft);color:var(--ax-text)}
.ax-amt{position:relative}
.ax-amt span{position:absolute;left:11px;top:50%;transform:translateY(-50%);font-size:12px;font-weight:700;color:var(--ax-faint)}
.ax-amt input{padding-left:46px;font-weight:700;font-variant-numeric:tabular-nums}
.ax-quick{display:flex;gap:6px;margin-top:6px;flex-wrap:wrap}
.ax-quick button{font-size:11.5px;font-weight:600;padding:3px 9px;border-radius:7px;border:1px solid var(--ax-border);background:var(--ax-surface);color:var(--ax-sub);cursor:pointer;font-family:inherit}
.ax-quick button:hover{border-color:var(--ax-accent);color:var(--ax-accent)}
.ax-mbar{display:flex;flex-wrap:wrap;gap:8px;align-items:center;padding:12px 14px;border-top:1px solid var(--ax-border)}
.ax-mbar .ax-in{flex:1 1 220px}
.ax-mbar .ax-in input{padding-right:12px}
.ax-remind{margin:0 14px 12px;padding:14px;border-radius:12px;background:var(--ax-surface-2);border:1px solid var(--ax-border-soft)}
.ax-row{display:flex;align-items:center;gap:10px;padding:9px 0}
.ax-row+.ax-row{border-top:1px solid var(--ax-border-soft)}
.ax-row .ax-av{width:32px;height:32px;border-radius:9px;font-size:11.5px}
.ax-bal{font-weight:700;color:var(--ax-red);font-variant-numeric:tabular-nums}
.ax-paybtn{font-size:11.5px;font-weight:700;padding:5px 10px;border-radius:8px;border:1px solid color-mix(in srgb,var(--ax-accent) 35%,var(--ax-border));color:var(--ax-accent);background:var(--ax-surface);cursor:pointer;white-space:nowrap;font-family:inherit}
.ax-paybtn:hover{background:var(--ax-accent);color:#fff}
.ax-banner{display:flex;align-items:center;gap:12px;padding:12px 16px;border-radius:14px;margin-bottom:16px;font-size:13px;background:var(--ax-red-soft);color:var(--ax-red);border:1px solid color-mix(in srgb,var(--ax-red) 25%,transparent)}
</style>
@endpush

@section('content')
<div class="ax" x-data="axDuePage({ amount: {{ (float) $due->amount }}, oldIndex: @js(old('index_number', '')), oldAmount: @js(old('amount', '')), oldMethod: @js(old('method', 'cash')) })">

{{-- ── Header ── --}}
<div class="ax-card" style="margin-bottom:16px">
    <div class="ax-dh">
        <div class="ax-dh-main">
            <div class="ax-dh-badge"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/></svg></div>
            <div style="min-width:0">
                <h1>{{ $due->title }} <span class="ax-pill {{ $state[0] }}"><i></i>{{ $state[1] }}</span></h1>
                <div class="ax-dh-sub"><b>{{ $money($due->amount) }}</b> each · {{ $due->yearsLabel() }} · {{ $due->period_year }} dues</div>
                @if($due->description)<div class="ax-dh-desc">{{ Str::limit($due->description, 220) }}</div>@endif
            </div>
        </div>
        <div class="ax-tools">
            <a href="{{ route('admin.alumni.dues.owing.export', array_filter([$due->id, 'year' => $year])) }}" class="ax-tb">
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                Owing CSV
            </a>
            <a href="{{ route('admin.alumni.dues.edit', $due) }}" class="ax-tb">
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
                Edit
            </a>
            @if($t['collected'] == 0)
            <form method="POST" action="{{ route('admin.alumni.dues.destroy', $due) }}" onsubmit="return confirm('Delete this dues charge?')">@csrf @method('DELETE')
                <button class="ax-tb" style="color:var(--ax-red)">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                    Delete
                </button>
            </form>
            @endif
            <button type="button" class="ax-tb ax-tb-primary" @click="focusPay()">
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                Record payment
            </button>
        </div>
    </div>
</div>

@error('due')<div class="ax-banner">{{ $message }}</div>@enderror

{{-- ── KPIs ── --}}
<div class="ax-kpis">
    <div class="ax-kpi">
        <div class="ax-kpi-l">Collected</div>
        <div class="ax-kpi-v" style="font-size:22px">{{ $money($t['collected']) }}</div>
        <div class="ax-meter"><span style="width: {{ $pct }}%"></span></div>
        <div class="ax-kpi-f">{{ $pct }}% of {{ $money($t['expected']) }}</div>
    </div>
    <div class="ax-kpi">
        <div class="ax-kpi-l">Outstanding</div>
        <div class="ax-kpi-v" style="font-size:22px;{{ $outstanding > 0 ? 'color:var(--ax-red)' : '' }}">{{ $money($outstanding) }}</div>
        <div class="ax-kpi-f">Still to come in</div>
    </div>
    <div class="ax-kpi">
        <div class="ax-kpi-l">Paid in full</div>
        <div class="ax-kpi-v">{{ number_format($t['paid_full']) }}</div>
        <div class="ax-kpi-f">of {{ number_format($t['members']) }} {{ Str::plural('member', $t['members']) }}</div>
    </div>
    <div class="ax-kpi">
        <div class="ax-kpi-l">Part paid</div>
        <div class="ax-kpi-v" @if($part) style="color:var(--ax-amber)" @endif>{{ number_format($part) }}</div>
        <div class="ax-kpi-f">Paid some, still owe the rest</div>
    </div>
    <div class="ax-kpi">
        <div class="ax-kpi-l">Not paid</div>
        <div class="ax-kpi-v">{{ number_format($notPaid) }}</div>
        <div class="ax-kpi-f">Nothing paid yet</div>
    </div>
</div>

<div class="ax-grid ax-g-main">
    {{-- ═════ Main ═════ --}}
    <div class="ax-pane">
        {{-- By year group --}}
        <div class="ax-card">
            <div class="ax-card-h" style="padding-bottom:14px">
                <div><div class="ax-card-t">By year group</div><div class="ax-card-s">Click a class to see who owes in it</div></div>
                @if($year)<a href="{{ route('admin.alumni.dues.show', $due) }}" class="ax-tb ax-tb-sm">Show all years</a>@endif
            </div>
            <div style="padding:0 18px 14px">
                <div class="ax-split" role="img" aria-label="{{ $t['paid_full'] }} paid in full, {{ $part }} part paid, {{ $notPaid }} not paid">
                    @php $mm = max($t['members'], 1); @endphp
                    @if($t['paid_full'])<span class="s1" style="width: {{ round($t['paid_full'] / $mm * 100, 2) }}%"></span>@endif
                    @if($part)<span class="s2" style="width: {{ round($part / $mm * 100, 2) }}%"></span>@endif
                </div>
                <div class="ax-legend">
                    <span><i style="background:var(--ax-s1)"></i>Paid in full <b>{{ number_format($t['paid_full']) }}</b></span>
                    <span><i style="background:var(--ax-s2)"></i>Part paid <b>{{ number_format($part) }}</b></span>
                    <span><i style="background:var(--ax-s3)"></i>Not paid <b>{{ number_format($notPaid) }}</b></span>
                </div>
            </div>
            <div class="ax-yrs">
                @forelse($report['years'] as $r)
                @php
                    $rm = max($r['members'], 1);
                    $rp = $r['expected'] > 0 ? (int) min(100, round($r['collected'] / $r['expected'] * 100)) : 0;
                @endphp
                <a href="{{ route('admin.alumni.dues.show', [$due, 'year' => $r['year']]) }}#owing" class="ax-yr {{ $year === $r['year'] ? 'on' : '' }}">
                    <span class="ax-year">{{ $r['year'] }}</span>
                    <div>
                        <div class="ax-yr-b">
                            @if($r['paid_full'])<span style="width: {{ round($r['paid_full'] / $rm * 100, 2) }}%;background:var(--ax-s1)"></span>@endif
                            @if($r['part_paid'])<span style="width: {{ round($r['part_paid'] / $rm * 100, 2) }}%;background:var(--ax-s2)"></span>@endif
                        </div>
                        <div class="ax-yr-n">{{ $r['paid_full'] }} of {{ $r['members'] }} paid @if($r['owing']) · <span style="color:var(--ax-red)">{{ $r['owing'] }} owe</span>@endif</div>
                    </div>
                    <div class="ax-yr-c">{{ number_format($r['collected'], 2) }}<small>{{ $rp }}% collected</small></div>
                </a>
                @empty
                <p class="ax-empty" style="padding:16px 18px">No alumni in these year groups.</p>
                @endforelse
            </div>
        </div>

        {{-- Who owes --}}
        <div class="ax-card" id="owing">
            <div class="ax-card-h" style="padding-bottom:12px">
                <div>
                    <div class="ax-card-t">Who owes{{ $year ? " — Class of $year" : '' }}</div>
                    <div class="ax-card-s">{{ number_format($owing->total()) }} {{ Str::plural('person', $owing->total()) }}{{ $q !== '' ? ' match' : '' }}
                        @if($year) · <a href="{{ route('admin.alumni.dues.show', $due) }}#owing" style="color:var(--ax-accent);font-weight:600">show all years</a>@endif</div>
                </div>
                @can('send_alumni_messages')
                @if($owing->total() > 0)
                <button type="button" class="ax-tb ax-tb-sm" @click="remind = !remind" :class="remind && 'on'">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/></svg>
                    SMS reminder
                </button>
                @endif
                @endcan
            </div>

            @can('send_alumni_messages')
            @if($owing->total() > 0)
            <form method="POST" action="{{ route('admin.alumni.dues.remind', $due) }}" class="ax-remind" x-show="remind" @unless($errors->has('message')) x-cloak @endunless
                  x-data="{ msg: @js(old('message', $reminder)) }">
                @csrf
                <input type="hidden" name="year" value="{{ $year }}">
                <label class="ax-f">Message to everyone who owes{{ $year ? " in the Class of $year" : '' }}</label>
                <textarea name="message" x-model="msg" rows="3" maxlength="480" class="ax-fi"></textarea>
                @error('message')<p class="ax-err">{{ $message }}</p>@enderror
                <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;margin-top:10px;flex-wrap:wrap">
                    <span class="ax-hint" style="margin:0" x-text="msg.length + ' characters · ' + Math.max(1, Math.ceil(msg.length / 153)) + ' SMS each · goes to {{ number_format($reachable) }} {{ Str::plural('number', $reachable) }}'"></span>
                    <button class="ax-tb ax-tb-primary ax-tb-sm" @if(! $reachable) disabled style="opacity:.5" @endif>Send reminder</button>
                </div>
                @if($reachable < $owing->total())<p class="ax-hint">{{ number_format($owing->total() - $reachable) }} of those who owe have no phone on record or opted out.</p>@endif
            </form>
            @endif
            @endcan

            <form method="GET" action="{{ route('admin.alumni.dues.show', $due) }}#owing" class="ax-mbar">
                @if($year)<input type="hidden" name="year" value="{{ $year }}">@endif
                <label class="ax-in">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    <input type="search" name="q" value="{{ $q }}" placeholder="Search who owes by name, index number or phone…" aria-label="Search who owes">
                </label>
                <select class="ax-sel {{ $year ? 'on' : '' }}" onchange="location.href = this.value ? '{{ route('admin.alumni.dues.show', $due) }}?year=' + this.value + '#owing' : '{{ route('admin.alumni.dues.show', $due) }}#owing'" aria-label="Year group">
                    <option value="">All year groups</option>
                    @foreach($report['years'] as $r)
                        @if($r['owing'] || $year === $r['year'])<option value="{{ $r['year'] }}" @selected($year === $r['year'])>Class of {{ $r['year'] }} ({{ $r['owing'] }})</option>@endif
                    @endforeach
                </select>
            </form>

            @if($owing->isEmpty())
                <div style="padding:34px 18px;text-align:center;font-size:13px;color:var(--ax-muted);border-top:1px solid var(--ax-border)">
                    {{ $q !== '' ? 'Nobody who owes matches that search.' : 'Everyone has paid. 🎉' }}
                </div>
            @else
            <div style="overflow-x:auto">
                <table class="ax-table">
                    <thead><tr><th>Name</th><th class="h-md">Year</th><th class="h-lg">Phone</th><th style="text-align:right">Paid</th><th style="text-align:right">Balance</th><th></th></tr></thead>
                    <tbody>
                    @foreach($owing as $a)
                    @php $bal = round((float) $due->amount - (float) $a->paid, 2); @endphp
                    <tr style="cursor:default">
                        <td>
                            <div class="ax-person">
                                <div class="ax-av" style="--h: {{ $hue($a->full_name) }};width:34px;height:34px;border-radius:10px;font-size:12px">
                                    @if($a->profile_photo)<img src="{{ route('admin.alumni.directory.photo', $a) }}" alt="" loading="lazy">@else{{ $initials($a->full_name) }}@endif
                                </div>
                                <div style="min-width:0">
                                    <a href="{{ route('admin.alumni.directory.show', $a) }}" class="ax-name">{{ $a->full_name }}</a>
                                    <div class="ax-meta ax-mono">{{ $a->index_number }}</div>
                                </div>
                            </div>
                        </td>
                        <td class="h-md"><span class="ax-year">{{ $a->graduation_year }}</span></td>
                        <td class="h-lg" style="color:var(--ax-sub);font-variant-numeric:tabular-nums">{{ $a->phone_number ?: '—' }}</td>
                        <td style="text-align:right;font-variant-numeric:tabular-nums;color:{{ (float) $a->paid > 0 ? 'var(--ax-amber)' : 'var(--ax-faint)' }}">{{ number_format((float) $a->paid, 2) }}</td>
                        <td style="text-align:right" class="ax-bal">{{ number_format($bal, 2) }}</td>
                        <td style="text-align:right">
                            <button type="button" class="ax-paybtn" @click="payFor(@js(['full_name' => $a->full_name, 'index_number' => $a->index_number, 'graduation_year' => (string) $a->graduation_year]), {{ $bal }})">Record</button>
                        </td>
                    </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            @endif
            @if($owing->hasPages())<div class="ax-pager"><span>Page {{ $owing->currentPage() }} of {{ $owing->lastPage() }}</span>{{ $owing->fragment('owing')->links() }}</div>@endif
        </div>
    </div>

    {{-- ═════ Side ═════ --}}
    <div class="ax-pane">
        {{-- Record payment --}}
        <div class="ax-card" id="pay" x-ref="payCard" :style="flash && 'box-shadow:0 0 0 3px var(--ax-accent-soft);border-color:var(--ax-accent)'">
            <div class="ax-card-h"><div><div class="ax-card-t">Record a payment</div><div class="ax-card-s">For money handed to an executive. Online payments are recorded automatically.</div></div></div>
            <form method="POST" action="{{ route('admin.alumni.dues.payments.store', $due) }}" class="ax-card-b" style="display:flex;flex-direction:column;gap:12px">
                @csrf
                <div>
                    <label class="ax-f" for="pay-q">Who paid?</label>
                    <input type="hidden" name="index_number" :value="picked ? picked.index_number : manual">
                    <div class="ax-pick" @click.outside="results = []">
                        <template x-if="picked">
                            <div class="ax-pick-sel">
                                <div class="ax-av" :style="'--h:' + hue(picked.full_name)" x-text="initials(picked.full_name)"></div>
                                <div style="min-width:0;line-height:1.25">
                                    <div style="font-size:13px;font-weight:600" x-text="picked.full_name"></div>
                                    <div style="font-size:11px;color:var(--ax-muted)">
                                        <span x-text="picked.index_number + ' · Class of ' + picked.graduation_year"></span>
                                        <template x-if="balance !== null"><span> · owes <b style="color:var(--ax-red)" x-text="fmt(balance)"></b></span></template>
                                    </div>
                                </div>
                                <button type="button" @click="clearPick()" title="Change">✕</button>
                            </div>
                        </template>
                        <input x-show="!picked" x-ref="q" id="pay-q" type="text" class="ax-fi" autocomplete="off" x-model="manual"
                               @input.debounce.250ms="search()" @keydown.down.prevent="move(1)" @keydown.up.prevent="move(-1)"
                               @keydown.enter="if (results.length) { $event.preventDefault(); choose(results[hi]) }"
                               placeholder="Name or index number…">
                        <div class="ax-pick-list" x-show="results.length && !picked" x-cloak>
                            <template x-for="(r, i) in results" :key="r.id">
                                <button type="button" :class="i === hi && 'hi'" @mouseenter="hi = i" @click="choose(r)">
                                    <div class="ax-av" :style="'--h:' + hue(r.full_name)" x-text="initials(r.full_name)"></div>
                                    <div style="min-width:0">
                                        <div style="font-size:13px;font-weight:600" x-text="r.full_name"></div>
                                        <div style="font-size:11.5px;color:var(--ax-muted)" x-text="r.index_number + ' · Class of ' + r.graduation_year"></div>
                                    </div>
                                </button>
                            </template>
                        </div>
                    </div>
                    @error('index_number')<p class="ax-err">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="ax-f" for="pay-amt">Amount</label>
                    <div class="ax-amt"><span>{{ $cur }}</span><input id="pay-amt" x-ref="amt" type="number" step="0.01" min="0.01" name="amount" x-model="amount" required class="ax-fi"></div>
                    <div class="ax-quick">
                        <button type="button" @click="amount = (balance ?? cfg.amount).toFixed(2)" x-text="balance !== null ? 'Full balance' : 'Full amount'"></button>
                        <button type="button" @click="amount = ((balance ?? cfg.amount) / 2).toFixed(2)">Half</button>
                    </div>
                    @error('amount')<p class="ax-err">{{ $message }}</p>@enderror
                </div>
                <div>
                    <span class="ax-f">Method</span>
                    <div class="ax-meth">
                        @foreach($methods as $key => $label)
                        <label :class="method === '{{ $key }}' && 'on'">
                            <input type="radio" name="method" value="{{ $key }}" x-model="method">
                            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" style="width:18px;height:18px"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $methodIcons[$key] ?? $methodIcons['cash'] }}"/></svg>{{ Str::before($label, ' (') }}
                        </label>
                        @endforeach
                    </div>
                </div>
                <div>
                    <label class="ax-f" for="pay-note">Note <small>(optional)</small></label>
                    <input id="pay-note" type="text" name="note" value="{{ old('note') }}" maxlength="255" class="ax-fi" placeholder="e.g. bank slip or MoMo reference">
                </div>
                <button class="ax-tb ax-tb-primary" style="justify-content:center">Record payment</button>
            </form>
        </div>

        {{-- Recent payments --}}
        <div class="ax-card">
            <div class="ax-card-h"><div><div class="ax-card-t">Recent payments</div><div class="ax-card-s">The last {{ $payments->count() ?: 20 }} for this charge</div></div></div>
            <div class="ax-card-b" style="padding-top:6px">
                @forelse($payments as $p)
                <div class="ax-row">
                    <div class="ax-av" style="--h: {{ $hue($p->alumni?->full_name) }}">{{ $initials($p->alumni?->full_name ?? '?') }}</div>
                    <div style="min-width:0;flex:1">
                        <div style="font-size:13px;font-weight:600;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">{{ $p->alumni?->full_name ?? 'Removed alumni' }} <span style="font-weight:500;color:var(--ax-faint)">· {{ $p->alumni?->graduation_year }}</span></div>
                        <div class="ax-meta" title="{{ $p->note }}">{{ $p->receipt_number }} · {{ $p->methodLabel() }}@if($p->recorder) · by {{ $p->recorder->name }}@endif</div>
                    </div>
                    <div style="text-align:right">
                        <div style="font-size:13px;font-weight:700;font-variant-numeric:tabular-nums">{{ $money($p->amount) }}</div>
                        <div class="ax-meta">{{ $p->paid_at?->format('d M Y') }}</div>
                    </div>
                </div>
                @empty
                <p class="ax-empty">No payments yet.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>

</div>
@endsection

@push('scripts')
<script>
function axDuePage(cfg) {
    return {
        cfg, remind: false, flash: false,
        manual: cfg.oldIndex, picked: null, balance: null, results: [], hi: 0, seq: 0,
        amount: cfg.oldAmount || Number(cfg.amount).toFixed(2), method: cfg.oldMethod || 'cash',
        payFor(a, bal) {
            this.picked = a; this.manual = a.index_number; this.balance = bal; this.amount = Number(bal).toFixed(2); this.results = [];
            this.focusPay(true);
        },
        focusPay(toAmount) {
            this.$refs.payCard.scrollIntoView({ behavior: 'smooth', block: 'center' });
            this.flash = true; setTimeout(() => this.flash = false, 1200);
            this.$nextTick(() => (toAmount || this.picked ? this.$refs.amt : this.$refs.q)?.focus());
        },
        clearPick() { this.picked = null; this.balance = null; this.manual = ''; this.amount = Number(cfg.amount).toFixed(2); this.$nextTick(() => this.$refs.q?.focus()); },
        async search() {
            const q = this.manual.trim();
            if (q.length < 2) { this.results = []; return; }
            const id = ++this.seq;
            try {
                const res = await fetch(@js(route('admin.alumni.directory.index')) + '?q=' + encodeURIComponent(q),
                    { headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' } });
                if (!res.ok || id !== this.seq) return;
                this.results = (await res.json()).slice(0, 8); this.hi = 0;
            } catch (e) { this.results = []; }
        },
        choose(r) { if (!r) return; this.picked = r; this.manual = r.index_number; this.balance = null; this.results = []; this.$nextTick(() => this.$refs.amt?.focus()); },
        move(d) { if (this.results.length) this.hi = (this.hi + d + this.results.length) % this.results.length; },
        fmt(v) { return @js($cur) + ' ' + Number(v).toFixed(2); },
        initials(n) { return (n || '').trim().split(/\s+/).slice(0, 2).map(w => w[0] || '').join('').toUpperCase(); },
        hue(n) { let h = 0; for (const c of (n || '')) h = (h * 31 + c.charCodeAt(0)) >>> 0; return 'hsl(' + (h % 360) + ' 62% 42%)'; },
    };
}
</script>
@endpush
