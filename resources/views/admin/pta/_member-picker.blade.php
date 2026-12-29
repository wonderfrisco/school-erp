{{--
    Searchable PTA member picker. Replaces a <select> of every member, which
    is unusable (and very slow) once a school has thousands of parents.

    @include('admin.pta._member-picker', ['name' => 'member_id', 'required' => true, 'placeholder' => 'Search by name or phone…'])
--}}
@php
    $pickerName = $name ?? 'member_id';
    $pickerRequired = $required ?? false;
    $pickerPlaceholder = $placeholder ?? 'Search by name or phone…';
@endphp
<div class="relative" x-data="{
        q: '', open: false, loading: false, results: [], picked: null, hi: 0, timer: null,
        url: @js(route('admin.pta.members.search')),
        search() {
            clearTimeout(this.timer);
            this.timer = setTimeout(async () => {
                this.loading = true;
                try {
                    const r = await fetch(this.url + '?q=' + encodeURIComponent(this.q), { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
                    this.results = r.ok ? await r.json() : [];
                } catch (e) { this.results = []; }
                this.loading = false; this.hi = 0; this.open = true;
            }, 200);
        },
        choose(m) { this.picked = m; this.q = ''; this.open = false; },
        clear() { this.picked = null; this.$nextTick(() => this.$refs.box && this.$refs.box.focus()); },
        move(d) { if (!this.results.length) return; this.hi = (this.hi + d + this.results.length) % this.results.length; },
    }" @click.outside="open = false">
    <input type="hidden" name="{{ $pickerName }}" :value="picked ? picked.id : ''">

    <template x-if="picked">
        <div class="pt-fi" style="display:flex;align-items:center;justify-content:space-between;gap:8px">
            <span class="truncate"><span class="font-semibold" x-text="picked.name"></span><span style="color:var(--ax-muted);font-size:12px;margin-left:4px" x-text="picked.phone ? '· ' + picked.phone : ''"></span></span>
            <button type="button" @click="clear()" class="ax-link" style="background:none;border:0;cursor:pointer">Change</button>
        </div>
    </template>

    <div x-show="!picked">
        <input type="text" x-ref="box" x-model="q" @input="search()" @focus="search()" autocomplete="off"
               @keydown.arrow-down.prevent="move(1)" @keydown.arrow-up.prevent="move(-1)"
               @keydown.enter.prevent="results[hi] && choose(results[hi])" @keydown.escape="open = false"
               class="pt-fi" placeholder="{{ $pickerPlaceholder }}"
               @if($pickerRequired) :required="!picked" @endif>
        <div x-show="open" x-cloak style="position:absolute;left:0;right:0;z-index:30;margin-top:4px;max-height:224px;overflow-y:auto;border-radius:12px;border:1px solid var(--ax-border);background:var(--ax-surface);box-shadow:0 18px 40px -16px rgba(15,23,42,.3)">
            <p x-show="loading" style="padding:8px 12px;font-size:12px;color:var(--ax-faint)">Searching…</p>
            <template x-for="(m, i) in results" :key="m.id">
                <button type="button" @click="choose(m)" @mouseenter="hi = i"
                        style="width:100%;text-align:left;padding:8px 12px;font-size:12.5px;display:flex;align-items:center;justify-content:space-between;gap:8px;border:0;cursor:pointer;font-family:inherit;color:var(--ax-text)"
                        :style="hi === i ? 'background:var(--ax-surface-3)' : 'background:transparent'">
                    <span class="truncate"><span style="font-weight:600" x-text="m.name"></span><span style="color:var(--ax-faint);margin-left:5px" x-text="m.phone || ''"></span></span>
                    <span x-show="m.role" class="ax-pill p-idle" style="height:20px;font-size:10.5px" x-text="m.role"></span>
                </button>
            </template>
            <p x-show="!loading && !results.length" style="padding:8px 12px;font-size:12px;color:var(--ax-faint)">No active member matches “<span x-text="q"></span>”.</p>
        </div>
    </div>
</div>
