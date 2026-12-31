{{--
    "Who's invited" picker for a PTA meeting: all parents, or groups (form,
    day/boarding, programme, house, class, officers, owing dues, named
    parents) with a live count of who that is.

    @include('admin.pta._audience-picker', [
        'value' => $meeting->audience,      // null = all parents
        'options' => $audienceOptions,      // PtaAudienceService::options()
        'named' => $namedMembers,           // [{id,name,phone}] for audience.members
        'meetingId' => $meeting->id,        // optional: show who joins / leaves its list
        'followType' => true,               // optional: preset groups when the parent form's `type` changes
    ])
--}}
@php
    $aud = $value ?? null;
    $apInit = [
        'mode' => $aud ? 'groups' : 'all',
        'levels' => array_map('intval', $aud['levels'] ?? []),
        'status' => $aud['status'] ?? [],
        'houses' => array_map('intval', $aud['houses'] ?? []),
        'classes' => array_map('intval', $aud['classes'] ?? []),
        'programs' => array_map('intval', $aud['programs'] ?? []),
        'officers' => ! empty($aud['officers']),
        'owing' => ! empty($aud['owing']),
        'members' => $named ?? [],
    ];
    $apCfg = [
        'preview' => route('admin.pta.meetings.audience-preview'),
        'search' => route('admin.pta.members.search'),
        'meeting' => $meetingId ?? null,
        'followType' => $followType ?? false,
        'typeDefaults' => \App\Services\PtaAudienceService::TYPE_DEFAULTS,
    ];
@endphp
@once
@push('styles')
<style>
.ap{display:flex;flex-direction:column;gap:10px}
.ap-mode{display:grid;grid-template-columns:1fr 1fr;gap:8px}
.ap-g{display:grid;grid-template-columns:92px 1fr;gap:8px;align-items:start}
.ap-g>span{font-size:12px;font-weight:700;color:var(--ax-muted);padding-top:6px}
.ap-chips{display:flex;flex-wrap:wrap;gap:6px}
.ap-chips.scroll{max-height:112px;overflow-y:auto;padding:2px}
.ap-chip{height:30px;padding:0 11px;border-radius:999px;border:1px solid var(--ax-border);background:var(--ax-surface);font-size:12.5px;font-weight:600;color:var(--ax-text);cursor:pointer;font-family:inherit;display:inline-flex;align-items:center;gap:5px}
.ap-chip:hover{border-color:color-mix(in srgb,var(--ax-green) 45%,var(--ax-border))}
.ap-chip.on{background:color-mix(in srgb,var(--ax-green) 12%,var(--ax-surface));border-color:var(--ax-green);color:var(--ax-green)}
.ap-chip small{font-weight:500;color:var(--ax-faint)}
.ap-sum{border-radius:12px;padding:10px 12px;background:var(--ax-surface-2);border:1px solid var(--ax-border-soft);font-size:12.5px;line-height:1.5}
.ap-sum b{font-variant-numeric:tabular-nums}
.ap-sum .w{color:#b45309;display:block;margin-top:3px}
.ap-pick{position:relative}
.ap-res{position:absolute;left:0;right:0;z-index:30;margin-top:4px;max-height:200px;overflow-y:auto;border-radius:12px;border:1px solid var(--ax-border);background:var(--ax-surface);box-shadow:0 18px 40px -16px rgba(15,23,42,.3)}
.ap-res button{width:100%;text-align:left;padding:8px 12px;font-size:12.5px;border:0;background:transparent;cursor:pointer;font-family:inherit;color:var(--ax-text)}
.ap-res button:hover{background:var(--ax-surface-3)}
@media (max-width:560px){.ap-g{grid-template-columns:1fr}.ap-g>span{padding-top:0}}
</style>
@endpush
<script>
window.ptaAudiencePicker = (init, cfg) => ({
    ...init, preview: null, loading: false, q: '', results: [], _t: null, _s: null,
    init() {
        ['mode', 'levels', 'status', 'houses', 'classes', 'programs', 'officers', 'owing', 'members']
            .forEach(k => this.$watch(k, () => this.refresh()));
        if (cfg.followType && typeof this.type !== 'undefined') this.$watch('type', t => this.presetFor(t));
        this.refresh();
    },
    presetFor(t) {
        const d = cfg.typeDefaults[t] || 'all';
        this.levels = []; this.status = []; this.houses = []; this.classes = []; this.programs = []; this.owing = false;
        this.officers = d === 'officers';
        if (d !== 'members') this.members = [];
        this.mode = d === 'all' ? 'all' : 'groups';
        if (d === 'members') this.$nextTick(() => this.$refs.apSearch && this.$refs.apSearch.focus());
    },
    has(list, v) { return this[list].includes(v); },
    flip(list, v) { this[list] = this.has(list, v) ? this[list].filter(x => x !== v) : [...this[list], v]; if (this.mode !== 'groups') this.mode = 'groups'; },
    picked() { return this.levels.length + this.status.length + this.houses.length + this.classes.length + this.programs.length + (this.officers ? 1 : 0) + (this.owing ? 1 : 0) + this.members.length; },
    params() {
        const p = new URLSearchParams();
        p.append('audience[mode]', this.mode);
        if (this.mode === 'groups') {
            ['levels', 'status', 'houses', 'classes', 'programs'].forEach(k => this[k].forEach(v => p.append('audience[' + k + '][]', v)));
            if (this.officers) p.append('audience[officers]', 1);
            if (this.owing) p.append('audience[owing]', 1);
            this.members.forEach(m => p.append('audience[members][]', m.id));
        }
        if (cfg.meeting) p.append('meeting', cfg.meeting);
        return p;
    },
    refresh() {
        clearTimeout(this._t);
        this._t = setTimeout(async () => {
            this.loading = true;
            try {
                const r = await fetch(cfg.preview + '?' + this.params(), { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' });
                if (r.ok) this.preview = await r.json();
            } catch (e) {}
            this.loading = false;
        }, 220);
    },
    search() {
        clearTimeout(this._s);
        if (this.q.trim().length < 2) { this.results = []; return; }
        this._s = setTimeout(async () => {
            try {
                const r = await fetch(cfg.search + '?q=' + encodeURIComponent(this.q), { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' });
                const list = r.ok ? await r.json() : [];
                this.results = list.filter(m => !this.members.some(x => x.id === m.id));
            } catch (e) { this.results = []; }
        }, 200);
    },
    addMember(m) { this.members = [...this.members, { id: m.id, name: m.name, phone: m.phone }]; this.q = ''; this.results = []; this.mode = 'groups'; },
    dropMember(id) { this.members = this.members.filter(m => m.id !== id); },
});
</script>
@endonce
<div class="ap" x-data="ptaAudiencePicker(@js($apInit), @js($apCfg))">
    <input type="hidden" name="audience[mode]" :value="mode">
    <template x-if="mode === 'groups'">
        <div>
            <template x-for="v in levels" :key="'l' + v"><input type="hidden" name="audience[levels][]" :value="v"></template>
            <template x-for="v in status" :key="'s' + v"><input type="hidden" name="audience[status][]" :value="v"></template>
            <template x-for="v in houses" :key="'h' + v"><input type="hidden" name="audience[houses][]" :value="v"></template>
            <template x-for="v in classes" :key="'c' + v"><input type="hidden" name="audience[classes][]" :value="v"></template>
            <template x-for="v in programs" :key="'p' + v"><input type="hidden" name="audience[programs][]" :value="v"></template>
            <template x-for="m in members" :key="'m' + m.id"><input type="hidden" name="audience[members][]" :value="m.id"></template>
            <input type="hidden" name="audience[officers]" :value="officers ? 1 : ''">
            <input type="hidden" name="audience[owing]" :value="owing ? 1 : ''">
        </div>
    </template>

    <div class="ap-mode pt-opts" style="grid-template-columns:1fr 1fr">
        <label class="pt-opt"><input type="radio" value="all" x-model="mode"><span>All parents<small>Every active PTA member</small></span></label>
        <label class="pt-opt"><input type="radio" value="groups" x-model="mode"><span>Choose groups<small>A form, day students, a house…</small></span></label>
    </div>

    <div x-show="mode === 'groups'" x-cloak class="ap">
        @if(count($options['levels']))
        <div class="ap-g"><span>Form</span><div class="ap-chips">
            @foreach($options['levels'] as $l)
            <button type="button" class="ap-chip" :class="has('levels', {{ $l }}) && 'on'" @click="flip('levels', {{ $l }})">Form {{ $l }}</button>
            @endforeach
        </div></div>
        @endif
        <div class="ap-g"><span>Students</span><div class="ap-chips">
            @foreach($options['statuses'] as $k => $v)
            <button type="button" class="ap-chip" :class="has('status', @js($k)) && 'on'" @click="flip('status', @js($k))">{{ $v }}</button>
            @endforeach
        </div></div>
        @if(count($options['programs']))
        <div class="ap-g"><span>Programme</span><div class="ap-chips">
            @foreach($options['programs'] as $p)
            <button type="button" class="ap-chip" :class="has('programs', {{ $p['id'] }}) && 'on'" @click="flip('programs', {{ $p['id'] }})">{{ $p['name'] }}</button>
            @endforeach
        </div></div>
        @endif
        @if(count($options['houses']))
        <div class="ap-g"><span>House</span><div class="ap-chips">
            @foreach($options['houses'] as $h)
            <button type="button" class="ap-chip" :class="has('houses', {{ $h['id'] }}) && 'on'" @click="flip('houses', {{ $h['id'] }})">{{ $h['name'] }}</button>
            @endforeach
        </div></div>
        @endif
        @if(count($options['classes']))
        <div class="ap-g"><span>Class</span><div class="ap-chips {{ count($options['classes']) > 12 ? 'scroll' : '' }}">
            @foreach($options['classes'] as $c)
            <button type="button" class="ap-chip" :class="has('classes', {{ $c['id'] }}) && 'on'" @click="flip('classes', {{ $c['id'] }})">{{ $c['name'] }}</button>
            @endforeach
        </div></div>
        @endif
        <div class="ap-g"><span>Other</span><div class="ap-chips">
            <button type="button" class="ap-chip" :class="officers && 'on'" @click="officers = !officers">PTA officers only <small>{{ number_format($options['officers']) }}</small></button>
            <button type="button" class="ap-chip" :class="owing && 'on'" @click="owing = !owing">Owing PTA dues</button>
        </div></div>
        <div class="ap-g"><span>Named parents</span>
            <div>
                <div class="ap-chips" x-show="members.length" style="margin-bottom:6px">
                    <template x-for="m in members" :key="m.id">
                        <span class="ap-chip on"><span x-text="m.name"></span><button type="button" @click="dropMember(m.id)" aria-label="Remove" style="border:0;background:none;color:inherit;cursor:pointer;font-size:14px;line-height:1">×</button></span>
                    </template>
                </div>
                <div class="ap-pick" @click.outside="results = []">
                    <input type="text" x-ref="apSearch" x-model="q" @input="search()" class="pt-fi" placeholder="Add a parent by name or phone (always invited)…" autocomplete="off" @keydown.enter.prevent="results[0] && addMember(results[0])">
                    <div class="ap-res" x-show="results.length" x-cloak>
                        <template x-for="m in results" :key="m.id">
                            <button type="button" @click="addMember(m)"><b x-text="m.name"></b> <span style="color:var(--ax-faint)" x-text="[m.phone, m.role].filter(Boolean).join(' · ')"></span></button>
                        </template>
                    </div>
                </div>
            </div>
        </div>
        <div class="pt-help" style="margin:0">Within a row, any choice counts. Across rows, a parent must match them all, for the same child: <b>Form 1 + Day</b> means parents of Form 1 day students.</div>
    </div>

    <div class="ap-sum" x-show="preview" x-cloak :style="loading && 'opacity:.6'">
        <template x-if="preview">
            <div>
                <span x-show="mode === 'groups' && !picked()">Pick at least one group, or choose <b>All parents</b>.</span>
                <span x-show="mode === 'all' || picked()">
                    → <b x-text="preview.parents.toLocaleString()"></b> <span x-text="preview.parents === 1 ? 'parent' : 'parents'"></span>
                    · <b x-text="preview.textable.toLocaleString()"></b> can get a text<span x-show="preview.no_phone"> · <b x-text="preview.no_phone.toLocaleString()"></b> have no number</span>
                </span>
                <template x-if="preview.diff && (preview.diff.add || preview.diff.remove)">
                    <span style="display:block;margin-top:3px">On this meeting’s list: <b style="color:var(--ax-green)" x-text="'+' + preview.diff.add.toLocaleString()"></b> added, <b style="color:var(--ax-red)" x-text="'−' + preview.diff.remove.toLocaleString()"></b> removed<span x-show="preview.diff.keep_replied"> (<span x-text="preview.diff.keep_replied"></span> of them had replied)</span>. Parents already checked in always stay.</span>
                </template>
                <template x-for="w in (preview.warnings || [])" :key="w"><span class="w" x-text="'⚠ ' + w"></span></template>
                <template x-for="g in (mode === 'groups' ? preview.gaps || [] : [])" :key="g"><span class="w" x-text="'⚠ ' + g"></span></template>
            </div>
        </template>
    </div>
</div>
