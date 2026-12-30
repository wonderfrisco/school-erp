{{--
    Searchable staff picker (search + select). Posts a user id.
    $name:    the form field, e.g. hod_id, coordinator_id
    $options: [{id, name, sub, disabled}] from Staff::pickerOptions()
    $bind:    optional JS expression in the parent scope holding the current
              value (e.g. dept.hod_id); the picker follows it when it changes.
    $value:   optional starting value for a plain form (no $bind).
--}}
<div x-data="staffPicker(@js($options))"
     @if(! empty($bind)) x-effect="setFrom({{ $bind }})" @elseif(isset($value)) x-init="setFrom(@js((string) $value))" @endif
     @click.outside="open = false" @keydown.escape.stop="open = false"
     class="relative">
    <input type="hidden" name="{{ $name }}" :value="selectedId">

    <div class="relative">
        <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11A6 6 0 115 11a6 6 0 0112 0z"/></svg>
        <input type="text" x-model="search" x-ref="input" autocomplete="off"
               @focus="open = true" @click="open = true" @input="open = true; active = 0"
               @keydown.arrow-down.prevent="move(1)" @keydown.arrow-up.prevent="move(-1)"
               @keydown.enter.prevent="pickActive()"
               class="form-input w-full" style="padding-left:2.25rem;padding-right:2rem"
               :class="selectedId ? 'font-semibold' : ''"
               placeholder="{{ $placeholder ?? 'Search staff…' }}"
               role="combobox" :aria-expanded="open">
        <button type="button" x-show="selectedId || search" @click="clear()" title="Clear"
                class="absolute right-2 top-1/2 -translate-y-1/2 text-gray-400 hover:text-red-400">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>
    </div>

    <div x-show="open" x-cloak role="listbox"
         class="absolute z-30 left-0 right-0 mt-1 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-600 rounded-xl shadow-xl overflow-y-auto"
         style="max-height:15rem">
        <button type="button" @click="clear(); open = false"
                class="w-full text-left px-3 py-2 text-sm text-gray-500 hover:bg-gray-50 dark:hover:bg-gray-700">— Not assigned —</button>
        <template x-for="(item, i) in filtered" :key="item.id + '-' + i">
            <button type="button" @click="pick(item)" @mouseenter="active = i" :disabled="item.disabled"
                    class="w-full text-left px-3 py-2 text-sm transition-colors"
                    :class="item.disabled ? 'opacity-50 cursor-not-allowed' : (active === i ? 'bg-gray-50 dark:bg-gray-700' : '')">
                <span class="block" :class="String(item.id) === selectedId ? 'font-bold' : 'font-medium'" x-text="item.name"></span>
                <span class="block text-xs text-gray-400" x-text="item.disabled ? item.sub + ' · no login account' : item.sub"></span>
            </button>
        </template>
        <div x-show="filtered.length === 0" class="px-3 py-3 text-sm text-gray-400 text-center">No staff match “<span x-text="search"></span>”</div>
    </div>
    @if(collect($options)->contains('disabled', true))
    <p class="text-xs text-gray-400 mt-1">Greyed-out staff have no login account yet, so they can't be picked. Give them one under Users.</p>
    @endif
</div>

@once
@push('scripts')
<script>
function staffPicker(items) {
    return {
        items, search: '', open: false, selectedId: '', selectedName: '', active: 0,
        get filtered() {
            const q = this.search.trim().toLowerCase();
            if (!q || q === this.selectedName.toLowerCase()) return this.items;
            return this.items.filter(i => (i.name + ' ' + i.sub).toLowerCase().includes(q));
        },
        setFrom(id) {
            const found = this.items.find(i => String(i.id) === String(id ?? ''));
            this.selectedId = found ? String(found.id) : '';
            this.selectedName = found ? found.name : '';
            this.search = this.selectedName;
        },
        pick(item) {
            if (item.disabled) return;
            this.selectedId = String(item.id); this.selectedName = item.name; this.search = item.name; this.open = false;
        },
        clear() { this.selectedId = ''; this.selectedName = ''; this.search = ''; this.$refs.input.focus(); },
        move(step) {
            this.open = true;
            const n = this.filtered.length;
            if (n) this.active = (this.active + step + n) % n;
        },
        pickActive() { const item = this.filtered[this.active]; if (item) this.pick(item); },
    };
}
</script>
@endpush
@endonce
