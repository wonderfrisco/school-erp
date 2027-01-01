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
        'for' => 'bill',                    // optional: billing wording; the preview URL is the bill's, it reads
                                            //   `billLabel` from the form and sends `ap-preview` with each count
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
        'preview' => ($for ?? 'meeting') === 'bill' ? route('admin.pta.bulk-dues.preview') : route('admin.pta.meetings.audience-preview'),
        'for' => $for ?? 'meeting',
        'search' => route('admin.pta.members.search'),
        'meeting' => $meetingId ?? null,
        'followType' => $followType ?? false,
        'typeDefaults' => \App\Services\PtaAudienceService::TYPE_DEFAULTS,
        'opts' => $options,
    ];
@endphp
@once
@push('styles')
<style>
.ap{display:flex;flex-direction:column;gap:12px}
.ap-seg{display:grid;grid-template-columns:1fr 1fr;gap:4px;padding:4px;border-radius:14px;background:var(--ax-surface-3);border:1px solid var(--ax-border-soft)}
.ap-seg button{display:flex;align-items:center;gap:10px;padding:9px 12px;border-radius:10px;border:0;background:transparent;cursor:pointer;font-family:inherit;text-align:left;color:var(--ax-muted);transition:all .15s}
.ap-seg button svg{width:18px;height:18px;flex-shrink:0}
.ap-seg button b{display:block;font-size:13.5px;color:var(--ax-text)}
.ap-seg button small{font-size:11.5px}
.ap-seg button.on{background:var(--ax-surface);box-shadow:0 1px 2px rgba(15,23,42,.08),0 4px 14px -6px rgba(15,23,42,.18);color:var(--ax-green)}
.ap-box{border:1px solid var(--ax-border);border-radius:14px;background:var(--ax-surface)}
.ap-row{display:flex;align-items:center;gap:12px;padding:10px 14px;border-top:1px solid var(--ax-border-soft);min-height:52px}
.ap-row:first-child{border-top:0}
.ap-row>label,.ap-row>.ap-l{width:96px;flex-shrink:0;font-size:12.5px;font-weight:650;color:var(--ax-muted)}
.ap-row>.ap-c{flex:1;min-width:0;display:flex;flex-wrap:wrap;gap:6px;align-items:center}
.ap-pills{display:inline-flex;padding:3px;gap:2px;border-radius:10px;background:var(--ax-surface-3)}
.ap-pills button{height:28px;padding:0 11px;border-radius:8px;border:0;background:transparent;font-size:12.5px;font-weight:600;color:var(--ax-muted);cursor:pointer;font-family:inherit;white-space:nowrap}
.ap-pills button small{font-weight:500;opacity:.7;margin-left:3px;font-variant-numeric:tabular-nums}
.ap-pills button.on{background:var(--ax-surface);color:var(--ax-green);box-shadow:0 1px 3px rgba(15,23,42,.12)}
.ap-dd{position:relative;flex:1;min-width:0}
.ap-ddb{width:100%;height:36px;display:flex;align-items:center;gap:8px;padding:0 10px 0 12px;border-radius:10px;border:1px solid var(--ax-border);background:var(--ax-surface-2);font-size:13px;font-family:inherit;color:var(--ax-text);cursor:pointer;text-align:left}
.ap-ddb:hover,.ap-ddb.open{border-color:color-mix(in srgb,var(--ax-green) 50%,var(--ax-border));background:var(--ax-surface)}
.ap-ddb span{flex:1;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.ap-ddb .ph{color:var(--ax-faint)}
.ap-ddb .ct{flex:0;height:20px;min-width:20px;padding:0 6px;border-radius:99px;background:var(--ax-green);color:#fff;font-size:11px;font-weight:700;display:inline-flex;align-items:center;justify-content:center}
.ap-ddb svg{width:15px;height:15px;color:var(--ax-faint);flex-shrink:0;transition:transform .15s}
.ap-ddb.open svg{transform:rotate(180deg)}
.ap-pop{position:absolute;left:0;right:0;top:calc(100% + 6px);z-index:40;border-radius:14px;border:1px solid var(--ax-border);background:var(--ax-surface);box-shadow:0 24px 48px -18px rgba(15,23,42,.35);overflow:hidden}
.ap-pop input[type=search]{width:100%;height:40px;border:0;border-bottom:1px solid var(--ax-border-soft);padding:0 14px;font-size:13px;background:transparent;color:var(--ax-text);outline:none;font-family:inherit}
.ap-list{max-height:236px;overflow-y:auto;padding:4px}
.ap-gh{font-size:10.5px;font-weight:700;letter-spacing:.06em;text-transform:uppercase;color:var(--ax-faint);padding:8px 10px 3px}
.ap-opt{width:100%;display:flex;align-items:center;gap:10px;padding:7px 10px;border-radius:9px;border:0;background:transparent;cursor:pointer;font-family:inherit;font-size:13px;color:var(--ax-text);text-align:left}
.ap-opt:hover{background:var(--ax-surface-2)}
.ap-opt i{width:17px;height:17px;border-radius:5px;border:1.5px solid var(--ax-border);flex-shrink:0;display:flex;align-items:center;justify-content:center;transition:all .12s}
.ap-opt.on i{background:var(--ax-green);border-color:var(--ax-green)}
.ap-opt.on i::after{content:'';width:8px;height:4px;border:2px solid #fff;border-top:0;border-right:0;transform:rotate(-45deg) translate(1px,-1px)}
.ap-opt span{flex:1;min-width:0}
.ap-opt em{font-style:normal;font-size:11.5px;color:var(--ax-faint);font-variant-numeric:tabular-nums}
.ap-opt.zero{opacity:.5}
.ap-popf{display:flex;justify-content:space-between;align-items:center;padding:8px 10px;border-top:1px solid var(--ax-border-soft);font-size:12px}
.ap-popf button{border:0;background:none;cursor:pointer;font-family:inherit;font-size:12.5px;font-weight:650;color:var(--ax-muted)}
.ap-popf button.done{color:#fff;background:var(--ax-green);padding:5px 14px;border-radius:8px}
.ap-sw{display:inline-flex;align-items:center;gap:8px;height:32px;padding:0 12px 0 6px;border-radius:99px;border:1px solid var(--ax-border);background:var(--ax-surface);font-size:12.5px;font-weight:600;color:var(--ax-text);cursor:pointer;font-family:inherit}
.ap-sw i{width:30px;height:18px;border-radius:99px;background:var(--ax-surface-3);border:1px solid var(--ax-border);position:relative;transition:all .15s}
.ap-sw i::after{content:'';position:absolute;top:2px;left:2px;width:12px;height:12px;border-radius:50%;background:#fff;box-shadow:0 1px 2px rgba(0,0,0,.25);transition:all .15s}
.ap-sw.on{border-color:var(--ax-green);background:color-mix(in srgb,var(--ax-green) 8%,var(--ax-surface))}
.ap-sw.on i{background:var(--ax-green);border-color:var(--ax-green)}
.ap-sw.on i::after{left:14px}
.ap-sw:disabled{opacity:.5;cursor:not-allowed}
.ap-sw small{color:var(--ax-faint);font-weight:500}
.ap-tok{display:inline-flex;align-items:center;gap:6px;height:28px;padding:0 6px 0 10px;border-radius:99px;background:color-mix(in srgb,var(--ax-green) 10%,var(--ax-surface));border:1px solid color-mix(in srgb,var(--ax-green) 35%,transparent);font-size:12.5px;font-weight:600;color:var(--ax-green)}
.ap-tok button{width:18px;height:18px;border-radius:50%;border:0;background:transparent;color:inherit;cursor:pointer;font-size:14px;line-height:1;display:flex;align-items:center;justify-content:center}
.ap-tok button:hover{background:color-mix(in srgb,var(--ax-green) 20%,transparent)}
.ap-sum{display:flex;gap:14px;align-items:center;padding:14px 16px;border-radius:14px;background:linear-gradient(135deg,color-mix(in srgb,var(--ax-green) 9%,var(--ax-surface)),var(--ax-surface));border:1px solid color-mix(in srgb,var(--ax-green) 25%,var(--ax-border))}
.ap-ring{--p:0;width:54px;height:54px;border-radius:50%;flex-shrink:0;background:conic-gradient(var(--ax-green) calc(var(--p)*1%),var(--ax-surface-3) 0);display:flex;align-items:center;justify-content:center;transition:--p .3s}
.ap-ring span{width:42px;height:42px;border-radius:50%;background:var(--ax-surface);display:flex;align-items:center;justify-content:center;font-size:11.5px;font-weight:800;color:var(--ax-green)}
.ap-big{font-size:22px;font-weight:800;letter-spacing:-.02em;font-variant-numeric:tabular-nums;line-height:1.1}
.ap-big small{font-size:13px;font-weight:600;color:var(--ax-muted);letter-spacing:0}
.ap-desc{font-size:12.5px;color:var(--ax-muted);margin-top:2px}
.ap-note{font-size:12px;margin-top:6px;display:flex;flex-direction:column;gap:3px}
.ap-note .w{color:var(--ax-amber)}
.ap-note .d b{font-variant-numeric:tabular-nums}
@media (max-width:560px){.ap-row{flex-direction:column;align-items:stretch;gap:6px}.ap-row>label,.ap-row>.ap-l{width:auto}.ap-seg button small{display:none}}
</style>
@endpush
<script>
window.ptaAudiencePicker = (init, cfg) => ({
    ...init, o: cfg.opts, cfg, suggest: null, preview: null, loading: false, q: '', results: [], open: null, find: '', _t: null, _s: null,
    init() {
        ['mode', 'levels', 'status', 'houses', 'classes', 'programs', 'officers', 'owing', 'members']
            .forEach(k => this.$watch(k, () => this.refresh()));
        // a new meeting follows its type; an existing one only offers the type's usual guest list
        if (cfg.followType && typeof this.type !== 'undefined') this.$watch('type', t => cfg.followType === 'suggest' ? (this.suggest = t) : this.presetFor(t));
        // a bill also depends on its name: parents who already have a bill with that name are skipped
        if (cfg.for === 'bill' && typeof this.billLabel !== 'undefined') this.$watch('billLabel', () => this.refresh());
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
    flip(list, v) { this[list] = this.has(list, v) ? this[list].filter(x => x !== v) : [...this[list], v]; },
    setStatus(v) { this.status = v ? [v] : []; },
    toggle(key) { this.open = this.open === key ? null : key; this.find = ''; if (this.open) this.$nextTick(() => { const f = this.$refs['f_' + key]; f && f.focus(); }); },
    items(list) { const f = this.find.trim().toLowerCase(); return this.o[list].filter(i => !f || i.name.toLowerCase().includes(f)); },
    groups(list) { const out = []; this.items(list).forEach(i => { const g = i.group || ''; let b = out.find(x => x.g === g); if (!b) out.push(b = { g, items: [] }); b.items.push(i); }); return out; },
    label(list, any) {
        const sel = this.o[list].filter(i => this[list].includes(i.id));
        if (!sel.length) return '';
        return sel.length <= 2 ? sel.map(i => i.name).join(', ') : sel.length + ' ' + any;
    },
    picked() { return this.levels.length + this.status.length + this.houses.length + this.classes.length + this.programs.length + (this.officers ? 1 : 0) + (this.owing ? 1 : 0) + this.members.length; },
    clearAll() { this.levels = []; this.status = []; this.houses = []; this.classes = []; this.programs = []; this.officers = false; this.owing = false; this.members = []; },
    share() { return this.preview && this.o.total ? Math.min(100, Math.round(this.preview.parents / this.o.total * 100)) : 0; },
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
        if (cfg.for === 'bill' && typeof this.billLabel !== 'undefined') p.append('label', this.billLabel || '');
        return p;
    },
    async getJson(url) {
        const r = await fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' });
        if (!r.ok) throw new Error(r.status);
        return r.json();
    },
    refresh() {
        clearTimeout(this._t);
        this._t = setTimeout(async () => {
            this.loading = true;
            try { this.preview = await this.getJson(cfg.preview + '?' + this.params()); this.$dispatch('ap-preview', this.preview); } catch (e) {}
            this.loading = false;
        }, 200);
    },
    search() {
        clearTimeout(this._s);
        if (this.q.trim().length < 2) { this.results = []; return; }
        this._s = setTimeout(async () => {
            try {
                const list = await this.getJson(cfg.search + '?q=' + encodeURIComponent(this.q));
                this.results = list.filter(m => !this.members.some(x => x.id === m.id));
            } catch (e) { this.results = []; }
        }, 200);
    },
    addMember(m) { this.members = [...this.members, { id: m.id, name: m.name, phone: m.phone }]; this.q = ''; this.results = []; },
    dropMember(id) { this.members = this.members.filter(m => m.id !== id); },
});
</script>
@endonce
<div class="ap" x-data="ptaAudiencePicker(@js($apInit), @js($apCfg))" @keydown.escape="if (open) { open = null; $event.stopPropagation() }">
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

    <div class="ap-seg" role="radiogroup" :aria-label="cfg.for === 'bill' ? 'Who to bill' : 'Who\'s invited'">
        <button type="button" role="radio" :aria-checked="mode === 'all'" :class="mode === 'all' && 'on'" @click="mode = 'all'">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
            <span><b>All parents</b><small x-text="o.total.toLocaleString() + ' PTA members'"></small></span>
        </button>
        <button type="button" role="radio" :aria-checked="mode === 'groups'" :class="mode === 'groups' && 'on'" @click="mode = 'groups'">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/></svg>
            <span><b>Choose groups</b><small>Form, day or boarding, house…</small></span>
        </button>
    </div>

    <div x-show="suggest" x-cloak class="ap-sum" style="padding:10px 14px;font-size:12.5px">
        <span class="min-w-0 flex-1">Use the usual guest list for this type (<span x-text="{ all: 'all parents', officers: 'PTA officers only', members: 'named parents' }[cfg.typeDefaults[suggest] || 'all']"></span>)?</span>
        <button type="button" class="ax-tb ax-tb-sm ax-tb-primary" @click="presetFor(suggest); suggest = null">Use it</button>
        <button type="button" class="ax-tb ax-tb-sm" @click="suggest = null">Keep current</button>
    </div>

    <div x-show="mode === 'groups'" x-cloak class="ap-box" @click.outside="open = null">
        <div class="ap-row" x-show="o.levels.length">
            <span class="ap-l">Form</span>
            <div class="ap-c"><div class="ap-pills">
                <template x-for="l in o.levels" :key="l.id">
                    <button type="button" :class="has('levels', l.id) && 'on'" @click="flip('levels', l.id)"><span x-text="l.name"></span><small x-text="l.n.toLocaleString()"></small></button>
                </template>
            </div></div>
        </div>
        <div class="ap-row">
            <span class="ap-l">Students</span>
            <div class="ap-c"><div class="ap-pills">
                <button type="button" :class="!status.length && 'on'" @click="setStatus(null)">Day &amp; boarding</button>
                <template x-for="s in o.statuses" :key="s.id">
                    <button type="button" :class="has('status', s.id) && status.length === 1 && 'on'" @click="setStatus(s.id)"><span x-text="s.id === 'Day' ? 'Day only' : 'Boarders only'"></span><small x-text="s.n.toLocaleString()"></small></button>
                </template>
            </div></div>
        </div>

        @foreach([['programs', 'Programme', 'Any programme', 'programmes'], ['houses', 'House', 'Any house', 'houses'], ['classes', 'Class', 'Any class', 'classes']] as [$key, $lbl, $any, $plural])
        @if(count($options[$key]))
        <div class="ap-row">
            <span class="ap-l">{{ $lbl }}</span>
            <div class="ap-c">
                <div class="ap-dd">
                    <button type="button" class="ap-ddb" :class="open === '{{ $key }}' && 'open'" @click="toggle('{{ $key }}')" :aria-expanded="open === '{{ $key }}'">
                        <span :class="!{{ $key }}.length && 'ph'" x-text="label('{{ $key }}', '{{ $plural }}') || '{{ $any }}'"></span>
                        <b class="ct" x-show="{{ $key }}.length > 2" x-text="{{ $key }}.length"></b>
                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                    </button>
                    <div class="ap-pop" x-show="open === '{{ $key }}'" x-cloak x-transition.origin.top>
                        @if(count($options[$key]) > 7)
                        <input type="search" x-ref="f_{{ $key }}" x-model="find" placeholder="Search {{ strtolower($plural) }}…" @keydown.enter.prevent>
                        @endif
                        <div class="ap-list">
                            <template x-for="grp in groups('{{ $key }}')" :key="grp.g">
                                <div>
                                    <div class="ap-gh" x-show="grp.g" x-text="grp.g"></div>
                                    <template x-for="i in grp.items" :key="i.id">
                                        <button type="button" class="ap-opt" :class="{ on: has('{{ $key }}', i.id), zero: !i.n }" @click="flip('{{ $key }}', i.id)">
                                            <i></i><span x-text="i.name"></span><em x-text="i.n.toLocaleString()"></em>
                                        </button>
                                    </template>
                                </div>
                            </template>
                            <div class="ap-gh" x-show="!items('{{ $key }}').length" style="text-transform:none;letter-spacing:0;font-weight:500">Nothing matches.</div>
                        </div>
                        <div class="ap-popf">
                            <button type="button" @click="{{ $key }} = []" x-show="{{ $key }}.length">Clear</button><span x-show="!{{ $key }}.length" style="color:var(--ax-faint)">Numbers are parents</span>
                            <button type="button" class="done" @click="open = null">Done</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        @endif
        @endforeach

        <div class="ap-row">
            <span class="ap-l">Only</span>
            <div class="ap-c">
                <button type="button" class="ap-sw" :class="owing && 'on'" @click="owing = !owing" :aria-pressed="owing"><i></i>Owing PTA dues</button>
                <button type="button" class="ap-sw" :class="officers && 'on'" @click="officers = !officers" :aria-pressed="officers" :disabled="!o.officers && !officers"
                        :title="o.officers ? '' : 'No PTA officers are recorded yet'"><i></i>PTA officers <small x-text="o.officers"></small></button>
            </div>
        </div>
        <div class="ap-row" style="align-items:flex-start">
            <span class="ap-l" style="padding-top:8px">Also invite</span>
            <div class="ap-c" style="flex-direction:column;align-items:stretch">
                <div style="display:flex;flex-wrap:wrap;gap:6px" x-show="members.length">
                    <template x-for="m in members" :key="m.id">
                        <span class="ap-tok"><span x-text="m.name"></span><button type="button" @click="dropMember(m.id)" :aria-label="'Remove ' + m.name">×</button></span>
                    </template>
                </div>
                <div class="ap-dd" @click.outside="results = []">
                    <input type="text" x-ref="apSearch" x-model="q" @input="search()" class="ap-ddb" style="cursor:text" placeholder="Search a parent by name or phone…" autocomplete="off" @keydown.enter.prevent="results[0] && addMember(results[0])">
                    <div class="ap-pop" x-show="results.length" x-cloak>
                        <div class="ap-list">
                            <template x-for="m in results" :key="m.id">
                                <button type="button" class="ap-opt" @click="addMember(m)"><span><b x-text="m.name"></b></span><em x-text="[m.phone, m.role].filter(Boolean).join(' · ')"></em></button>
                            </template>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="ap-sum" x-show="preview" x-cloak :style="loading && 'opacity:.65'">
        <div class="ap-ring" :style="'--p:' + share()"><span x-text="share() + '%'"></span></div>
        <div class="min-w-0 flex-1">
            <template x-if="preview">
                <div>
                    <template x-if="mode === 'groups' && !picked()">
                        <div><div class="ap-big" style="font-size:16px">Pick a group above</div><div class="ap-desc">Or choose <b>All parents</b>. Groups combine: Form 1 + Day only = parents of Form 1 day students.</div></div>
                    </template>
                    <template x-if="mode === 'all' || picked()">
                        <div>
                            <div class="ap-big"><span x-text="preview.parents.toLocaleString()"></span> <small x-text="cfg.for === 'bill' ? (preview.parents === 1 ? 'parent in this group' : 'parents in this group') : (preview.parents === 1 ? 'parent invited' : 'parents invited')"></small></div>
                            <div class="ap-desc"><span x-text="preview.label"></span> · <span x-show="cfg.for !== 'bill'" x-text="preview.no_phone ? preview.textable.toLocaleString() + ' can get a text, ' + preview.no_phone.toLocaleString() + ' have no number' : 'all can get a text'"></span><span x-show="cfg.for === 'bill'" x-text="preview.children.toLocaleString() + (preview.children === 1 ? ' child' : ' children') + ' to bill'"></span>
                                <button type="button" x-show="mode === 'groups'" @click="clearAll()" class="ax-link" style="background:none;border:0;cursor:pointer;font-size:12px;margin-left:4px">Clear all</button></div>
                        </div>
                    </template>
                    <div class="ap-note">
                        <template x-if="preview.diff && (preview.diff.add || preview.diff.remove)">
                            <span class="d">This meeting’s list: <b style="color:var(--ax-green)" x-text="'+' + preview.diff.add.toLocaleString()"></b> added · <b style="color:var(--ax-red)" x-text="'−' + preview.diff.remove.toLocaleString()"></b> removed<span x-show="preview.diff.keep_replied" x-text="' (' + preview.diff.keep_replied + ' had replied)'"></span>. Parents already checked in stay.</span>
                        </template>
                        <template x-for="w in (preview.warnings || [])" :key="w"><span class="w" x-text="'⚠ ' + w"></span></template>
                        <template x-for="g in (mode === 'groups' ? preview.gaps || [] : [])" :key="g"><span class="w" x-text="'⚠ ' + g"></span></template>
                    </div>
                </div>
            </template>
        </div>
    </div>
</div>
