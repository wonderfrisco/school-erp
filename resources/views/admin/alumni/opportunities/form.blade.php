@extends('layouts.app')
@section('page_title', $opportunity->exists ? 'Edit Opportunity' : 'Post an Opportunity')
@section('breadcrumb')
    <a href="{{ route('admin.alumni.overview') }}" class="hover:text-primary-600">Alumni</a>
    <span class="mx-2">/</span><a href="{{ route('admin.alumni.opportunities.index') }}" class="hover:text-primary-600">Opportunities</a>
    <span class="mx-2">/</span><span>{{ $opportunity->exists ? 'Edit' : 'New' }}</span>
@endsection

@include('admin.alumni._styles')

@use('App\Models\AlumniOpportunity')

@php
    $o = $opportunity;
    $init = [
        'type'     => old('type', $o->type ?? 'job'),
        'audience' => old('audience', $o->audience ?? 'both'),
        'title'    => old('title', $o->title ?? ''),
        'org'      => old('organisation', $o->organisation ?? ''),
        'location' => old('location', $o->location ?? ''),
        'desc'     => old('description', $o->description ?? ''),
        'how'      => old('how_to_apply', $o->how_to_apply ?? ''),
        'url'      => old('apply_url', $o->apply_url ?? ''),
        'deadline' => old('deadline', $o->deadline?->format('Y-m-d') ?? ''),
    ];
    $audHelp = ['both' => 'Student and alumni portals', 'students' => 'Student portal only', 'alumni' => 'Alumni portal only'];
@endphp

@push('styles')
<style>
.ax-form-wrap{display:grid;grid-template-columns:minmax(0,1.5fr) minmax(0,1fr);gap:16px;align-items:start}
@media (max-width:1100px){.ax-form-wrap{grid-template-columns:minmax(0,1fr)}}
.ax-f{display:block;font-size:12px;font-weight:600;color:var(--ax-sub);margin-bottom:5px}
.ax-f small{font-weight:500;color:var(--ax-faint)}
.ax-fi{width:100%;height:40px;border-radius:10px;border:1px solid var(--ax-border);background:var(--ax-surface-2);color:var(--ax-text);padding:0 12px;font-size:13.5px;outline:none;font-family:inherit}
textarea.ax-fi{height:auto;padding:10px 12px;resize:vertical;line-height:1.5}
.ax-fi:focus{background:var(--ax-surface);border-color:var(--ax-accent);box-shadow:0 0 0 3px var(--ax-accent-soft)}
.ax-err{font-size:11.5px;color:var(--ax-red);margin-top:4px}
.ax-cnt{font-size:11px;color:var(--ax-faint);text-align:right;margin-top:3px;font-variant-numeric:tabular-nums}
.ax-g2{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}
@media (max-width:640px){.ax-g2{grid-template-columns:minmax(0,1fr)}}
.ax-sec{padding:18px;border-top:1px solid var(--ax-border-soft)}
.ax-sec:first-child{border-top:0}
.ax-sec-t{font-size:13px;font-weight:700;margin-bottom:12px}
.ax-types{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:8px}
@media (max-width:900px){.ax-types{grid-template-columns:repeat(3,minmax(0,1fr))}}
.ax-types label{display:flex;flex-direction:column;align-items:center;gap:6px;padding:12px 6px;border-radius:12px;border:1px solid var(--ax-border);cursor:pointer;font-size:12px;font-weight:600;color:var(--ax-sub);text-align:center;transition:all .12s;line-height:1.25}
.ax-types label.on{border-color:var(--ax-accent);background:var(--ax-accent-soft);color:var(--ax-text);box-shadow:0 0 0 3px var(--ax-accent-soft)}
.ax-types svg{width:22px;height:22px;color:var(--ax-accent)}
.ax-types input,.ax-aud input{position:absolute;opacity:0;pointer-events:none}
.ax-aud{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px}
@media (max-width:640px){.ax-aud{grid-template-columns:minmax(0,1fr)}}
.ax-aud label{display:block;padding:10px 12px;border-radius:12px;border:1px solid var(--ax-border);cursor:pointer;transition:all .12s}
.ax-aud label b{display:block;font-size:13px}
.ax-aud label span{display:block;font-size:11.5px;color:var(--ax-muted);margin-top:2px}
.ax-aud label.on{border-color:var(--ax-accent);background:var(--ax-accent-soft)}
.ax-quick{display:flex;gap:6px;margin-top:6px;flex-wrap:wrap}
.ax-quick button{font-size:11.5px;font-weight:600;padding:3px 9px;border-radius:7px;border:1px solid var(--ax-border);background:var(--ax-surface);color:var(--ax-sub);cursor:pointer;font-family:inherit}
.ax-quick button:hover{border-color:var(--ax-accent);color:var(--ax-accent)}
.ax-prev{position:sticky;top:76px}
.ax-pv{border-radius:14px;border:1px solid var(--ax-border);padding:16px;background:var(--ax-surface)}
.ax-pv-k{font-size:11px;font-weight:700;letter-spacing:.06em;text-transform:uppercase;color:var(--ax-accent)}
.ax-pv-t{font-size:16px;font-weight:800;letter-spacing:-.01em;margin-top:4px}
.ax-pv-o{font-size:12.5px;color:var(--ax-muted);margin-top:3px}
.ax-pv-d{font-size:12.5px;color:var(--ax-sub);margin-top:10px;white-space:pre-line;line-height:1.5;max-height:180px;overflow:hidden}
.ax-pv-btn{display:inline-flex;align-items:center;gap:6px;margin-top:12px;height:34px;padding:0 14px;border-radius:9px;background:var(--ax-accent);color:#fff;font-size:12.5px;font-weight:700}
.ax-checks{margin-top:14px;display:flex;flex-direction:column;gap:6px}
.ax-checks div{display:flex;align-items:center;gap:8px;font-size:12.5px}
.ax-checks i{width:18px;height:18px;border-radius:50%;display:flex;align-items:center;justify-content:center;flex-shrink:0;font-style:normal;font-size:10px;font-weight:800}
.ax-checks .ok i{background:var(--ax-green-soft);color:var(--ax-green)}
.ax-checks .no i{background:var(--ax-surface-3);color:var(--ax-faint)}
.ax-checks .no span{color:var(--ax-muted)}
.ax-actions{display:flex;justify-content:space-between;align-items:center;gap:10px;padding:14px 18px;border-top:1px solid var(--ax-border);background:var(--ax-surface-2);border-radius:0 0 16px 16px;flex-wrap:wrap}
</style>
@endpush

@section('content')
<div class="ax" x-data="axOppForm(@js($init))">

<div class="ax-head">
    <div>
        <div class="ax-eyebrow"><a href="{{ route('admin.alumni.opportunities.index') }}">Opportunities</a></div>
        <h1 class="ax-title">{{ $o->exists ? 'Edit opportunity' : 'Post an opportunity' }}</h1>
        <div class="ax-head-sub">{{ $o->exists ? 'Changes show on the portals straight away.' : 'Posts made by staff go live straight away.' }}</div>
    </div>
</div>

<div class="ax-form-wrap">
    <form method="POST" action="{{ $o->exists ? route('admin.alumni.opportunities.update', $o) : route('admin.alumni.opportunities.store') }}" class="ax-card">
        @csrf
        @if($o->exists) @method('PUT') @endif

        <div class="ax-sec">
            <div class="ax-sec-t">What kind of opportunity?</div>
            <div class="ax-types">
                @foreach(AlumniOpportunity::TYPES as $k => $label)
                <label :class="f.type === '{{ $k }}' && 'on'">
                    <input type="radio" name="type" value="{{ $k }}" x-model="f.type">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="{{ [
                        'job' => 'M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z',
                        'internship' => 'M12 14l9-5-9-5-9 5 9 5zm0 0l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z',
                        'attachment' => 'M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z',
                        'scholarship' => 'M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z',
                        'volunteering' => 'M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z',
                    ][$k] ?? '' }}"/></svg>
                    {{ $label }}
                </label>
                @endforeach
            </div>
            @error('type')<p class="ax-err">{{ $message }}</p>@enderror
        </div>

        <div class="ax-sec">
            <div class="ax-sec-t">Who is it for?</div>
            <div class="ax-aud">
                @foreach(AlumniOpportunity::AUDIENCES as $k => $label)
                <label :class="f.audience === '{{ $k }}' && 'on'">
                    <input type="radio" name="audience" value="{{ $k }}" x-model="f.audience">
                    <b>{{ $label }}</b><span>{{ $audHelp[$k] ?? '' }}</span>
                </label>
                @endforeach
            </div>
        </div>

        <div class="ax-sec">
            <div class="ax-sec-t">Details</div>
            <div style="display:flex;flex-direction:column;gap:12px">
                <div>
                    <label class="ax-f" for="o-title">Title</label>
                    <input id="o-title" type="text" name="title" x-model="f.title" required maxlength="150" class="ax-fi" placeholder="e.g. Graduate trainee – accounts">
                    @error('title')<p class="ax-err">{{ $message }}</p>@enderror
                </div>
                <div class="ax-g2">
                    <div>
                        <label class="ax-f" for="o-org">Organisation</label>
                        <input id="o-org" type="text" name="organisation" x-model="f.org" required maxlength="150" class="ax-fi" placeholder="e.g. MTN Ghana">
                        @error('organisation')<p class="ax-err">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="ax-f" for="o-loc">Location <small>(optional)</small></label>
                        <input id="o-loc" type="text" name="location" x-model="f.location" maxlength="120" class="ax-fi" placeholder="e.g. Accra, or Remote">
                    </div>
                </div>
                <div>
                    <label class="ax-f" for="o-desc">Description</label>
                    <textarea id="o-desc" name="description" x-model="f.desc" rows="6" required maxlength="5000" class="ax-fi" placeholder="What the role or award is, who should apply and any requirements."></textarea>
                    <div class="ax-cnt" x-text="f.desc.length + ' / 5000'"></div>
                    @error('description')<p class="ax-err">{{ $message }}</p>@enderror
                </div>
            </div>
        </div>

        <div class="ax-sec">
            <div class="ax-sec-t">How to apply</div>
            <div style="display:flex;flex-direction:column;gap:12px">
                <div>
                    <label class="ax-f" for="o-how">Instructions <small>(optional)</small></label>
                    <textarea id="o-how" name="how_to_apply" x-model="f.how" rows="3" maxlength="2000" class="ax-fi" placeholder="e.g. Send your CV and a short letter to hr@example.com"></textarea>
                </div>
                <div class="ax-g2">
                    <div>
                        <label class="ax-f" for="o-url">Application link <small>(optional)</small></label>
                        <input id="o-url" type="url" name="apply_url" x-model="f.url" maxlength="255" class="ax-fi" placeholder="https://…">
                        @error('apply_url')<p class="ax-err">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="ax-f" for="o-dl">Deadline <small>(optional)</small></label>
                        <input id="o-dl" type="date" name="deadline" x-model="f.deadline" min="{{ today()->format('Y-m-d') }}" class="ax-fi">
                        <div class="ax-quick">
                            <button type="button" @click="setDeadline(7)">1 week</button>
                            <button type="button" @click="setDeadline(14)">2 weeks</button>
                            <button type="button" @click="setDeadline(30)">1 month</button>
                            <button type="button" @click="f.deadline = ''">None</button>
                        </div>
                        @error('deadline')<p class="ax-err">{{ $message }}</p>@enderror
                    </div>
                </div>
            </div>
        </div>

        <div class="ax-actions">
            <a href="{{ route('admin.alumni.opportunities.index', $o->exists ? ['status' => $o->status] : []) }}" class="ax-tb">Cancel</a>
            <button class="ax-tb ax-tb-primary">{{ $o->exists ? 'Save changes' : 'Publish' }}</button>
        </div>
    </form>

    {{-- ── Live preview ── --}}
    <div class="ax-card ax-prev">
        <div class="ax-card-h"><div><div class="ax-card-t">Preview</div><div class="ax-card-s" x-text="'As it appears on the ' + ({ both: 'student and alumni portals', students: 'student portal', alumni: 'alumni portal' })[f.audience]"></div></div></div>
        <div class="ax-card-b">
            <div class="ax-pv">
                <div class="ax-pv-k" x-text="types[f.type]"></div>
                <div class="ax-pv-t" x-text="f.title || 'Opportunity title'"></div>
                <div class="ax-pv-o" x-text="[f.org || 'Organisation', f.location].filter(Boolean).join(' · ') + (f.deadline ? ' · closes ' + fmt(f.deadline) : '')"></div>
                <div class="ax-pv-d" x-text="f.desc || 'The description will appear here.'"></div>
                <div class="ax-pv-d" x-show="f.how" x-text="'How to apply: ' + f.how" style="margin-top:6px"></div>
                <template x-if="f.url"><span class="ax-pv-btn">Apply ↗</span></template>
            </div>
            <div class="ax-checks">
                <div :class="f.desc.length >= 80 ? 'ok' : 'no'"><i x-text="f.desc.length >= 80 ? '✓' : ''"></i><span>A clear description (80+ characters)</span></div>
                <div :class="f.url || f.how ? 'ok' : 'no'"><i x-text="f.url || f.how ? '✓' : ''"></i><span>Says how to apply</span></div>
                <div :class="f.deadline ? 'ok' : 'no'"><i x-text="f.deadline ? '✓' : ''"></i><span>Has a deadline, so it drops off when it closes</span></div>
                <div :class="f.location ? 'ok' : 'no'"><i x-text="f.location ? '✓' : ''"></i><span>Says where it is</span></div>
            </div>
        </div>
    </div>
</div>

</div>
@endsection

@push('scripts')
<script>
function axOppForm(init) {
    return {
        f: { ...init },
        types: @js(AlumniOpportunity::TYPES),
        setDeadline(days) { const d = new Date(); d.setDate(d.getDate() + days); this.f.deadline = d.toISOString().slice(0, 10); },
        fmt(d) { return new Date(d + 'T00:00').toLocaleDateString(undefined, { day: 'numeric', month: 'short', year: 'numeric' }); },
    };
}
</script>
@endpush
