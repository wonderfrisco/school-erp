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
<div class="relative mt-1" x-data="{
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
        <div class="form-input w-full text-sm flex items-center justify-between gap-2">
            <span class="truncate"><span class="font-semibold" x-text="picked.name"></span><span class="text-gray-400 text-xs ml-1" x-text="picked.phone ? '· ' + picked.phone : ''"></span></span>
            <button type="button" @click="clear()" class="text-gray-400 hover:text-red-500 text-xs font-semibold shrink-0">Change</button>
        </div>
    </template>

    <div x-show="!picked">
        <input type="text" x-ref="box" x-model="q" @input="search()" @focus="search()" autocomplete="off"
               @keydown.arrow-down.prevent="move(1)" @keydown.arrow-up.prevent="move(-1)"
               @keydown.enter.prevent="results[hi] && choose(results[hi])" @keydown.escape="open = false"
               class="form-input w-full text-sm" placeholder="{{ $pickerPlaceholder }}"
               @if($pickerRequired) :required="!picked" @endif>
        <div x-show="open" x-cloak class="mt-1 w-full max-h-56 overflow-y-auto rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 shadow-lg">
            <p x-show="loading" class="px-3 py-2 text-xs text-gray-400">Searching…</p>
            <template x-for="(m, i) in results" :key="m.id">
                <button type="button" @click="choose(m)" @mouseenter="hi = i"
                        class="w-full text-left px-3 py-2 text-xs flex items-center justify-between gap-2"
                        :class="hi === i ? 'bg-gray-100 dark:bg-gray-700' : ''">
                    <span class="truncate"><span class="font-semibold text-gray-800 dark:text-gray-100" x-text="m.name"></span><span class="text-gray-400 ml-1" x-text="m.phone || ''"></span></span>
                    <span x-show="m.role" class="text-[9px] font-bold uppercase tracking-wider px-1.5 py-0.5 rounded bg-violet-50 text-violet-600 shrink-0" x-text="m.role"></span>
                </button>
            </template>
            <p x-show="!loading && !results.length" class="px-3 py-2 text-xs text-gray-400">No active member matches “<span x-text="q"></span>”.</p>
        </div>
    </div>
</div>
