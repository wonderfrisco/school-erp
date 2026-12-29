@extends('layouts.app')
@section('page_title','Alumni Association')
@section('breadcrumb')
    <a href="{{ route('admin.alumni.overview') }}" class="hover:text-primary-600">Alumni</a>
    <span class="mx-2">/</span><span>Association</span>
@endsection

@include('admin.alumni._styles')

@php
    $canManage  = auth()->user()->can('manage_alumni');
    $initials   = fn ($name) => collect(preg_split('/\s+/', trim((string) $name)))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
    $hue        = fn ($name) => 'hsl('.(crc32((string) $name) % 360).' 62% 42%)';
    $ledCount   = $years->count() - $unled->count();
    $ledPct     = $years->count() ? (int) round($ledCount / $years->count() * 100) : 0;
    $corePct    = (int) round((7 - count($vacant)) / 7 * 100);
    $maskedAcct = $subaccount ? substr($subaccount, 0, 5).str_repeat('•', max(0, strlen($subaccount) - 9)).substr($subaccount, -4) : null;
    $hasErrors  = $errors->hasAny(['index_number', 'position', 'starts_on', 'ends_on']);
@endphp

@push('styles')
<style>
.ax-board{display:grid;grid-template-columns:repeat(auto-fill,minmax(230px,1fr));gap:12px}
.ax-exec{position:relative;display:flex;flex-direction:column;gap:12px;padding:16px;border-radius:14px;border:1px solid var(--ax-border);background:var(--ax-surface);transition:all .15s}
.ax-exec:hover{border-color:color-mix(in srgb,var(--ax-accent) 40%,var(--ax-border));box-shadow:var(--ax-shadow)}
.ax-exec-pos{font-size:11px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:var(--ax-accent)}
.ax-exec .ax-av{width:46px;height:46px;border-radius:13px;font-size:15px}
.ax-exec-who{display:flex;align-items:center;gap:11px;min-width:0}
.ax-exec-term{font-size:11.5px;color:var(--ax-muted);display:flex;align-items:center;flex-wrap:wrap;gap:6px}
.ax-exec-term svg{width:13px;height:13px;color:var(--ax-faint)}
.ax-exec-f{margin-top:auto;display:flex;align-items:center;justify-content:space-between;gap:6px;padding-top:10px;border-top:1px dashed var(--ax-border)}
.ax-exec-f form{display:inline}
.ax-exec-f button.t{font-size:11.5px;font-weight:600;padding:4px 8px;border-radius:7px;color:var(--ax-muted);background:none;border:0;cursor:pointer;white-space:nowrap}
.ax-exec-f button.t:hover{background:var(--ax-surface-3);color:var(--ax-text)}
.ax-exec-f button.t.del:hover{background:var(--ax-red-soft);color:var(--ax-red)}
.ax-vac{display:flex;flex-direction:column;align-items:flex-start;justify-content:center;gap:6px;padding:16px;border-radius:14px;border:1.5px dashed var(--ax-border);
    background:var(--ax-surface-2);color:var(--ax-muted);text-align:left;cursor:pointer;transition:all .15s;font-family:inherit;min-height:150px}
.ax-vac:hover{border-color:var(--ax-accent);color:var(--ax-accent);background:var(--ax-accent-soft)}
.ax-vac b{font-size:13.5px;color:var(--ax-text)}
.ax-vac span{font-size:12px}
.ax-vac i{font-style:normal;font-size:11px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:var(--ax-amber)}
div.ax-vac{cursor:default}
.ax-f{display:block;font-size:12px;font-weight:600;color:var(--ax-sub);margin-bottom:5px}
.ax-f small{font-weight:500;color:var(--ax-faint)}
.ax-fi{width:100%;height:38px;border-radius:10px;border:1px solid var(--ax-border);background:var(--ax-surface-2);color:var(--ax-text);padding:0 11px;font-size:13px;outline:none;font-family:inherit}
.ax-fi:focus{background:var(--ax-surface);border-color:var(--ax-accent);box-shadow:0 0 0 3px var(--ax-accent-soft)}
.ax-err{font-size:11.5px;color:var(--ax-red);margin-top:4px}
.ax-hint{font-size:11px;color:var(--ax-faint);margin-top:4px}
.ax-addg{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px;align-items:end}
.ax-addg .wide{grid-column:span 2}
@media (max-width:640px){.ax-addg{grid-template-columns:minmax(0,1fr)}.ax-addg .wide{grid-column:auto}}
.ax-pick{position:relative}
.ax-pick-list{position:absolute;left:0;right:0;top:calc(100% + 4px);z-index:30;background:var(--ax-surface);border:1px solid var(--ax-border);border-radius:12px;
    box-shadow:0 16px 40px -12px rgba(15,23,42,.3);max-height:290px;overflow-y:auto;padding:4px}
.ax-pick-list button{display:flex;align-items:center;gap:10px;width:100%;padding:8px;border-radius:9px;border:0;background:none;text-align:left;cursor:pointer;color:var(--ax-text);font-family:inherit}
.ax-pick-list button:hover,.ax-pick-list button.hi{background:var(--ax-surface-3)}
.ax-pick-list .ax-av{width:32px;height:32px;border-radius:9px;font-size:11.5px}
.ax-pick-sel{display:flex;align-items:center;gap:10px;height:38px;padding:0 6px 0 8px;border-radius:10px;border:1px solid var(--ax-accent);background:var(--ax-accent-soft)}
.ax-pick-sel .ax-av{width:26px;height:26px;border-radius:7px;font-size:10.5px}
.ax-pick-sel button{margin-left:auto;width:26px;height:26px;border-radius:7px;border:0;background:none;color:var(--ax-muted);cursor:pointer}
.ax-pick-sel button:hover{background:var(--ax-surface);color:var(--ax-text)}
.ax-row{display:flex;align-items:center;gap:10px;padding:9px 0}
.ax-row+.ax-row{border-top:1px solid var(--ax-border-soft)}
.ax-row .ax-av{width:32px;height:32px;border-radius:9px;font-size:11.5px}
.ax-acct{display:flex;align-items:center;gap:12px;padding:12px;border-radius:12px;background:var(--ax-surface-2)}
.ax-acct-i{width:40px;height:40px;border-radius:11px;display:flex;align-items:center;justify-content:center;flex-shrink:0}
.ax-acct-i svg{width:20px;height:20px}
.ax-acct.on .ax-acct-i{background:var(--ax-green-soft);color:var(--ax-green)}
.ax-acct.off .ax-acct-i{background:var(--ax-amber-soft);color:var(--ax-amber)}
.ax-kv{display:flex;justify-content:space-between;gap:10px;font-size:12.5px;padding:7px 0}
.ax-kv+.ax-kv{border-top:1px solid var(--ax-border-soft)}
.ax-kv span:first-child{color:var(--ax-muted)}
.ax-kv span:last-child{font-weight:600;text-align:right}
.ax-pane{display:flex;flex-direction:column;gap:16px;min-width:0}
.ax-hist summary{cursor:pointer;list-style:none;display:flex;justify-content:space-between;align-items:center;padding:14px 18px;font-size:13.5px;font-weight:700}
.ax-hist summary::-webkit-details-marker{display:none}
.ax-hist summary span{font-size:12px;color:var(--ax-muted);font-weight:600}
.ax-hist[open] summary svg{transform:rotate(180deg)}
.ax-hist summary svg{width:16px;height:16px;color:var(--ax-faint);transition:transform .15s}
.ax-yl{display:flex;flex-wrap:wrap;gap:6px}
.ax-yl a{display:inline-flex;align-items:center;gap:6px;height:28px;padding:0 10px;border-radius:8px;font-size:12px;font-weight:700;background:var(--ax-surface-3);color:var(--ax-sub);font-variant-numeric:tabular-nums}
.ax-yl a:hover{background:var(--ax-accent-soft);color:var(--ax-accent)}
.ax-yl a span{font-weight:500;color:var(--ax-faint)}
</style>
@endpush

@section('content')
<div class="ax" x-data="axAssociation(@js(old('position', '')), @js(old('index_number', '')), @js($hasErrors))">

{{-- ── Header ── --}}
<div class="ax-head">
    <div>
        <div class="ax-eyebrow"><a href="{{ route('admin.alumni.overview') }}">Alumni</a></div>
        <h1 class="ax-title">{{ $associationName ?: 'Alumni Association' }}</h1>
        <div class="ax-head-sub">
            Association executives and the leaders of each <a href="{{ route('admin.alumni.year-groups.index') }}" style="color:var(--ax-accent);font-weight:600">year group</a>.
        </div>
    </div>
    <div class="ax-tools">
        <a href="{{ route('admin.alumni.year-groups.index') }}" class="ax-tb">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
            Year groups
        </a>
        @can('manage_alumni_finance')
        <a href="{{ route('admin.alumni.dues.index') }}" class="ax-tb">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
            Dues
        </a>
        @endcan
        <a href="{{ route('admin.alumni.settings') }}" class="ax-tb">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
            Settings
        </a>
        @can('manage_alumni')
        <button type="button" class="ax-tb ax-tb-primary" @click="assign('')">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
            Add executive
        </button>
        @endcan
    </div>
</div>

{{-- ── KPIs ── --}}
<div class="ax-kpis">
    <div class="ax-kpi">
        <div class="ax-kpi-l">Executives in office</div>
        <div class="ax-kpi-v">{{ $current->count() }}</div>
        <div class="ax-kpi-f">{{ $past->count() }} past {{ Str::plural('term', $past->count()) }} on record</div>
    </div>
    <div class="ax-kpi">
        <div class="ax-kpi-l">Key posts filled</div>
        <div class="ax-kpi-v">{{ 7 - count($vacant) }}<span style="font-size:15px;color:var(--ax-faint);font-weight:700"> / 7</span></div>
        <div class="ax-meter"><span style="width: {{ $corePct }}%"></span></div>
        <div class="ax-kpi-f">{{ count($vacant) ? count($vacant).' '.Str::plural('post', count($vacant)).' vacant' : 'Every key post is filled' }}</div>
    </div>
    <div class="ax-kpi">
        <div class="ax-kpi-l">Year groups with a leader</div>
        <div class="ax-kpi-v">{{ $ledCount }}<span style="font-size:15px;color:var(--ax-faint);font-weight:700"> / {{ $years->count() }}</span></div>
        <div class="ax-meter"><span style="width: {{ $ledPct }}%"></span></div>
        <div class="ax-kpi-f">{{ $ledPct }}% of classes are led</div>
    </div>
    <div class="ax-kpi">
        <div class="ax-kpi-l">Terms ending soon</div>
        <div class="ax-kpi-v" @if($endingSoon->isNotEmpty()) style="color:var(--ax-amber)" @endif>{{ $endingSoon->count() }}</div>
        <div class="ax-kpi-f">Within the next 60 days</div>
    </div>
    <div class="ax-kpi">
        <div class="ax-kpi-l">Online dues payment</div>
        <div class="ax-kpi-v" style="font-size:22px;color:{{ $onlineEnabled ? 'var(--ax-green)' : 'var(--ax-amber)' }}">{{ $onlineEnabled ? 'On' : 'Off' }}</div>
        <div class="ax-kpi-f">{{ $onlineEnabled ? 'Paid straight to the association' : 'Add a Paystack subaccount' }}</div>
    </div>
</div>

<div class="ax-grid ax-g-main">
    {{-- ═════ Main ═════ --}}
    <div class="ax-pane">
        {{-- Executive board --}}
        <div class="ax-card">
            <div class="ax-card-h">
                <div><div class="ax-card-t">Executive board</div><div class="ax-card-s">Who leads the association right now</div></div>
            </div>
            <div class="ax-card-b">
                @if($current->isEmpty() && empty($vacant))
                    <p class="ax-empty">No executives added yet.</p>
                @else
                <div class="ax-board">
                    @foreach($current as $o)
                    @php $a = $o->alumni; $sms = $a?->smsPhone(); @endphp
                    <div class="ax-exec">
                        <div class="ax-exec-pos">{{ $o->position }}</div>
                        <div class="ax-exec-who">
                            <div class="ax-av" style="--h: {{ $hue($a?->full_name) }}">
                                @if($a?->profile_photo)<img src="{{ route('admin.alumni.directory.photo', $a) }}" alt="" loading="lazy">@else{{ $initials($a?->full_name ?? '?') }}@endif
                            </div>
                            <div style="min-width:0">
                                @if($a)
                                <a href="{{ route('admin.alumni.directory.show', $a) }}" class="ax-name">{{ $a->full_name }}</a>
                                <div class="ax-meta">Class of {{ $a->graduation_year }}</div>
                                @else
                                <div class="ax-name">Removed alumni</div>
                                @endif
                            </div>
                        </div>
                        <div class="ax-exec-term">
                            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                            {{ $o->termLabel() ?? 'No term dates set' }}
                            @if($o->ends_on && $o->ends_on->lte(today()->addDays(60)))<span class="ax-pill p-never" style="height:20px;font-size:10.5px">ends {{ $o->ends_on->diffForHumans() }}</span>@endif
                        </div>
                        <div class="ax-exec-f">
                            <div style="display:flex;gap:2px">
                                @if($sms)
                                <a href="tel:{{ $sms }}" class="ax-ib" title="Call"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg></a>
                                <a href="https://wa.me/{{ ltrim($sms, '+') }}" target="_blank" rel="noopener" class="ax-ib" title="WhatsApp"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/></svg></a>
                                @endif
                                @if($a?->email)
                                <a href="mailto:{{ $a->email }}" class="ax-ib" title="Email"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg></a>
                                @endif
                            </div>
                            @can('manage_alumni')
                            <div>
                                <form method="POST" action="{{ route('admin.alumni.association.officers.end', $o) }}" onsubmit="return confirm('End this term today? It stays on record as a past term.')">@csrf
                                    <button class="t" title="End this term today">End term</button>
                                </form>
                                <form method="POST" action="{{ route('admin.alumni.association.officers.destroy', $o) }}" onsubmit="return confirm('Remove this entry completely?')">@csrf @method('DELETE')
                                    <button class="t del">Remove</button>
                                </form>
                            </div>
                            @endcan
                        </div>
                    </div>
                    @endforeach

                    @foreach($vacant as $v)
                        @if($canManage)
                        <button type="button" class="ax-vac" @click="assign(@js($v))">
                            <i>Vacant</i><b>{{ $v }}</b><span>+ Assign someone</span>
                        </button>
                        @else
                        <div class="ax-vac"><i>Vacant</i><b>{{ $v }}</b></div>
                        @endif
                    @endforeach
                </div>
                @endif
            </div>
        </div>

        {{-- Add executive --}}
        @can('manage_alumni')
        <div class="ax-card" id="add-exec" x-ref="addCard" x-show="open" @unless($hasErrors) x-cloak @endunless>
            <div class="ax-card-h">
                <div><div class="ax-card-t">Add an executive</div><div class="ax-card-s">Search for an alumnus by name or index number</div></div>
                <button type="button" class="ax-ib" @click="open = false" title="Close"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg></button>
            </div>
            <div class="ax-card-b">
                <form method="POST" action="{{ route('admin.alumni.association.officers.store') }}" class="ax-addg">
                    @csrf
                    <div class="wide">
                        <label class="ax-f" for="ex-q">Alumnus</label>
                        <input type="hidden" name="index_number" :value="picked ? picked.index_number : manual">
                        <div class="ax-pick" @click.outside="results = []">
                            <template x-if="picked">
                                <div class="ax-pick-sel">
                                    <div class="ax-av" :style="'--h:' + picked.hue" x-text="picked.initials"></div>
                                    <div style="min-width:0;line-height:1.2">
                                        <div style="font-size:13px;font-weight:600" x-text="picked.full_name"></div>
                                        <div style="font-size:11px;color:var(--ax-muted)" x-text="picked.index_number + ' · Class of ' + picked.graduation_year"></div>
                                    </div>
                                    <button type="button" @click="picked = null; $nextTick(() => $refs.q.focus())" title="Change">✕</button>
                                </div>
                            </template>
                            <input x-show="!picked" x-ref="q" id="ex-q" type="text" class="ax-fi" autocomplete="off" x-model="manual"
                                   @input.debounce.250ms="search()" @keydown.down.prevent="move(1)" @keydown.up.prevent="move(-1)"
                                   @keydown.enter="if (results.length) { $event.preventDefault(); choose(results[hi]) }"
                                   placeholder="Start typing a name or index number…">
                            <div class="ax-pick-list" x-show="results.length && !picked" x-cloak>
                                <template x-for="(r, i) in results" :key="r.id">
                                    <button type="button" :class="i === hi && 'hi'" @mouseenter="hi = i" @click="choose(r)">
                                        <div class="ax-av" :style="'--h:' + r.hue" x-text="r.initials"></div>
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
                        <label class="ax-f" for="ex-pos">Position</label>
                        <input id="ex-pos" x-ref="pos" type="text" name="position" x-model="position" required maxlength="60" list="positions" class="ax-fi" placeholder="e.g. President">
                        <datalist id="positions">@foreach($positions as $p)<option value="{{ $p }}">@endforeach</datalist>
                        @error('position')<p class="ax-err">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="ax-f" for="ex-from">From</label>
                        <input id="ex-from" type="date" name="starts_on" value="{{ old('starts_on') }}" class="ax-fi">
                    </div>
                    <div>
                        <label class="ax-f" for="ex-to">Until <small>(optional)</small></label>
                        <input id="ex-to" type="date" name="ends_on" value="{{ old('ends_on') }}" class="ax-fi">
                        @error('ends_on')<p class="ax-err">{{ $message }}</p>@enderror
                    </div>
                    <div><button class="ax-tb ax-tb-primary" style="width:100%;justify-content:center">Add</button></div>
                </form>
            </div>
        </div>
        @endcan

        {{-- Past executives --}}
        @if($past->isNotEmpty())
        <details class="ax-card ax-hist">
            <summary>Past executives <span>{{ $past->count() }} {{ Str::plural('term', $past->count()) }}
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" style="display:inline;vertical-align:-3px;margin-left:4px"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg></span></summary>
            <div style="padding:0 18px 14px">
                @foreach($past as $o)
                <div class="ax-row">
                    <div class="ax-av" style="--h: {{ $hue($o->alumni?->full_name) }}">{{ $initials($o->alumni?->full_name ?? '?') }}</div>
                    <div style="min-width:0;flex:1">
                        <div style="font-size:13px;font-weight:600">{{ $o->position }} · @if($o->alumni)<a href="{{ route('admin.alumni.directory.show', $o->alumni) }}" style="color:var(--ax-sub)">{{ $o->alumni->full_name }}</a>@else Removed alumni @endif</div>
                        <div class="ax-meta">{{ $o->termLabel() ?? 'Term dates not set' }}</div>
                    </div>
                    @can('manage_alumni')
                    <form method="POST" action="{{ route('admin.alumni.association.officers.destroy', $o) }}" onsubmit="return confirm('Remove this entry?')">@csrf @method('DELETE')
                        <button class="ax-ib" title="Remove"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg></button>
                    </form>
                    @endcan
                </div>
                @endforeach
            </div>
        </details>
        @endif
    </div>

    {{-- ═════ Side ═════ --}}
    <div class="ax-pane">
        {{-- Account --}}
        <div class="ax-card">
            <div class="ax-card-h"><div><div class="ax-card-t">Association account</div><div class="ax-card-s">Dues and donations go to the association's own Paystack subaccount</div></div></div>
            <div class="ax-card-b">
                <div class="ax-acct {{ $onlineEnabled ? 'on' : 'off' }}">
                    <div class="ax-acct-i">
                        @if($onlineEnabled)
                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                        @else
                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>
                        @endif
                    </div>
                    <div>
                        <div style="font-size:13.5px;font-weight:700">{{ $onlineEnabled ? 'Online dues payment is on.' : 'Online dues payment is off.' }}</div>
                        <div style="font-size:12px;color:var(--ax-muted)">{{ $onlineEnabled ? 'Alumni can pay from the portal.' : 'Alumni can only pay in person for now.' }}</div>
                    </div>
                </div>
                <div style="margin-top:10px">
                    <div class="ax-kv"><span>Subaccount</span>@if($maskedAcct)<span class="ax-mono" style="color:var(--ax-text)">{{ $maskedAcct }}</span>@else<span style="color:var(--ax-amber)">Not set</span>@endif</div>
                    <div class="ax-kv"><span>Welcome SMS for new alumni</span><span style="color:{{ $welcomeSms ? 'var(--ax-green)' : 'var(--ax-muted)' }}">{{ $welcomeSms ? 'On' : 'Off' }}</span></div>
                </div>
                <a href="{{ route('admin.alumni.settings') }}" class="ax-tb ax-tb-sm" style="margin-top:12px">Alumni settings →</a>
            </div>
        </div>

        {{-- Terms ending soon --}}
        @if($endingSoon->isNotEmpty())
        <div class="ax-card">
            <div class="ax-card-h"><div><div class="ax-card-t">Terms ending soon</div><div class="ax-card-s">Plan elections or handovers</div></div></div>
            <div class="ax-card-b" style="padding-top:6px">
                @foreach($endingSoon as $o)
                <div class="ax-row">
                    <div class="ax-av" style="--h: {{ $hue($o->alumni?->full_name) }}">{{ $initials($o->alumni?->full_name ?? '?') }}</div>
                    <div style="min-width:0;flex:1">
                        <div style="font-size:13px;font-weight:600">{{ $o->alumni?->full_name ?? 'Removed alumni' }}</div>
                        <div class="ax-meta">{{ $o->position }}@if($o->graduation_year) · Class of {{ $o->graduation_year }}@endif</div>
                    </div>
                    <span class="ax-pill p-never">{{ $o->ends_on->format('j M') }}</span>
                </div>
                @endforeach
            </div>
        </div>
        @endif

        {{-- Year group leaders --}}
        <div class="ax-card">
            <div class="ax-card-h">
                <div><div class="ax-card-t">Year group leaders</div><div class="ax-card-s">{{ $ledCount }} of {{ $years->count() }} {{ Str::plural('class', $years->count()) }} have a leader</div></div>
                <a href="{{ route('admin.alumni.year-groups.index') }}" class="ax-link" style="font-size:12px;font-weight:600;color:var(--ax-accent);white-space:nowrap">All →</a>
            </div>
            <div class="ax-card-b" style="padding-top:6px">
                @forelse($yearLeaders->sortKeysDesc()->take(6) as $y => $list)
                <a href="{{ route('admin.alumni.year-groups.show', $y) }}" class="ax-row" style="display:flex">
                    <span class="ax-year">{{ $y }}</span>
                    <div style="min-width:0;flex:1">
                        <div style="font-size:13px;font-weight:600;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">{{ $list->first()->alumni?->full_name ?? 'Removed alumni' }}</div>
                        <div class="ax-meta">{{ $list->first()->position }}@if($list->count() > 1) · +{{ $list->count() - 1 }} more @endif</div>
                    </div>
                </a>
                @empty
                <p class="ax-empty">No year group has a leader yet.</p>
                @endforelse

                @if($unled->isNotEmpty())
                <div style="margin-top:12px;padding-top:12px;border-top:1px dashed var(--ax-border)">
                    <div style="font-size:12px;font-weight:700;color:var(--ax-amber);margin-bottom:8px">Classes without a leader</div>
                    <div class="ax-yl">
                        @foreach($unled->take(12) as $y => $m)
                        <a href="{{ route('admin.alumni.year-groups.show', $y) }}#leaders" title="{{ $m }} {{ Str::plural('member', $m) }}">{{ $y }} <span>{{ $m }}</span></a>
                        @endforeach
                        @if($unled->count() > 12)<a href="{{ route('admin.alumni.year-groups.index') }}">+{{ $unled->count() - 12 }} more</a>@endif
                    </div>
                </div>
                @endif
            </div>
        </div>
    </div>
</div>

</div>
@endsection

@push('scripts')
<script>
function axAssociation(oldPosition, oldIndex, hasErrors) {
    return {
        open: hasErrors, position: oldPosition, manual: oldIndex, picked: null, results: [], hi: 0, seq: 0,
        assign(pos) {
            this.open = true;
            if (pos) this.position = pos;
            this.$nextTick(() => {
                this.$refs.addCard?.scrollIntoView({ behavior: 'smooth', block: 'center' });
                (this.picked ? this.$refs.pos : this.$refs.q)?.focus();
            });
        },
        async search() {
            const q = this.manual.trim();
            if (q.length < 2) { this.results = []; return; }
            const id = ++this.seq;
            try {
                const res = await fetch(@js(route('admin.alumni.directory.index')) + '?q=' + encodeURIComponent(q),
                    { headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' } });
                if (!res.ok || id !== this.seq) return;
                const rows = await res.json();
                this.results = rows.slice(0, 8).map(r => ({ ...r, initials: this.initials(r.full_name), hue: this.hue(r.full_name) }));
                this.hi = 0;
            } catch (e) { this.results = []; }
        },
        choose(r) { if (!r) return; this.picked = r; this.manual = r.index_number; this.results = []; this.$nextTick(() => this.$refs.pos?.focus()); },
        move(d) { if (this.results.length) this.hi = (this.hi + d + this.results.length) % this.results.length; },
        initials(n) { return (n || '').trim().split(/\s+/).slice(0, 2).map(w => w[0] || '').join('').toUpperCase(); },
        hue(n) { let h = 0; for (const c of (n || '')) h = (h * 31 + c.charCodeAt(0)) >>> 0; return 'hsl(' + (h % 360) + ' 62% 42%)'; },
    };
}
</script>
@endpush
