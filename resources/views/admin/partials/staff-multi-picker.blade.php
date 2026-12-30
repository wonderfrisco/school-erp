{{--
    Searchable staff picker that selects several people. Each pick shows as a
    removable chip and posts as {{ $name }}[] (an array of ids).
    $name:        the form field, e.g. house_masters
    $options:     [{id, name, sub, disabled, warn?}] from Staff::pickerOptions();
                  an optional warn (e.g. "No login account") shows in amber
    $value:       ids already selected
    $placeholder: optional search placeholder
--}}
<div x-data="staffMultiPicker(@js($options), @js(collect($value ?? [])->map(fn ($v) => (string) $v)->values()))"
     @click.outside="open = false" @keydown.escape.stop="open = false"
     class="relative">
    <template x-for="id in selected" :key="'h' + id">
        <input type="hidden" name="{{ $name }}[]" :value="id">
    </template>

    <div class="flex flex-wrap gap-1.5 mb-2" x-show="selected.length">
        <template x-for="id in selected" :key="'c' + id">
            <span class="inline-flex items-center gap-1 pl-2.5 pr-1 py-1 rounded-lg text-xs font-semibold ring-1"
                  :class="warnOf(id) ? 'bg-amber-50 text-amber-800 ring-amber-300 dark:bg-amber-500/10 dark:text-amber-300 dark:ring-amber-500/30'
                                     : 'bg-emerald-50 text-emerald-700 ring-emerald-200 dark:bg-emerald-500/10 dark:text-emerald-300 dark:ring-emerald-500/30'"
                  :title="warnOf(id) || ''">
                <svg x-show="warnOf(id)" class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>
                <span x-text="nameOf(id)"></span>
                <button type="button" @click="remove(id)" :title="'Remove ' + nameOf(id)" class="p-0.5 rounded hover:bg-black/5 dark:hover:bg-white/10">
                    <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </span>
        </template>
    </div>

    <div x-show="warned.length" x-cloak class="mb-2 rounded-lg bg-amber-50 dark:bg-amber-500/10 ring-1 ring-amber-200 dark:ring-amber-500/30 px-3 py-2 text-xs text-amber-800 dark:text-amber-300">
        <p class="font-semibold mb-0.5">These people can't use this house yet:</p>
        <template x-for="id in warned" :key="'w' + id">
            <p><span class="font-medium" x-text="nameOf(id)"></span> — <span x-text="warnOf(id)"></span></p>
        </template>
        <p class="mt-1 text-amber-700/80 dark:text-amber-300/70">You can still save. Fix it under Users; the house page links to each fix.</p>
    </div>

    <div class="relative">
        <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11A6 6 0 115 11a6 6 0 0112 0z"/></svg>
        <input type="text" x-model="search" x-ref="input" autocomplete="off"
               @focus="open = true" @click="open = true" @input="open = true; active = 0"
               @keydown.arrow-down.prevent="move(1)" @keydown.arrow-up.prevent="move(-1)"
               @keydown.enter.prevent="pickActive()"
               @keydown.backspace="if (search === '' && selected.length) selected.pop()"
               class="form-input w-full" style="padding-left:2.25rem;padding-right:2rem"
               placeholder="{{ $placeholder ?? 'Search staff…' }}"
               role="combobox" :aria-expanded="open">
        <button type="button" x-show="search" @click="search = ''; $refs.input.focus()" title="Clear search"
                class="absolute right-2 top-1/2 -translate-y-1/2 text-gray-400 hover:text-red-400">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>
    </div>

    <div x-show="open" x-cloak role="listbox" aria-multiselectable="true"
         class="absolute z-30 left-0 right-0 mt-1 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-600 rounded-xl shadow-xl overflow-y-auto"
         style="max-height:15rem">
        <template x-for="(item, i) in filtered" :key="item.id + '-' + i">
            <button type="button" @click="toggle(item)" @mouseenter="active = i" :disabled="item.disabled"
                    role="option" :aria-selected="isSelected(item.id)"
                    class="w-full text-left px-3 py-2 text-sm transition-colors flex items-center gap-2.5"
                    :class="item.disabled ? 'opacity-50 cursor-not-allowed' : (active === i ? 'bg-gray-50 dark:bg-gray-700' : '')">
                <span class="w-4 h-4 shrink-0 rounded border flex items-center justify-center"
                      :class="isSelected(item.id) ? 'bg-emerald-600 border-emerald-600 text-white' : 'border-gray-300 dark:border-gray-500'">
                    <svg x-show="isSelected(item.id)" class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                </span>
                <span class="min-w-0">
                    <span class="block" :class="isSelected(item.id) ? 'font-bold' : 'font-medium'" x-text="item.name"></span>
                    <span class="block text-xs text-gray-400" x-text="item.sub"></span>
                    <span x-show="item.warn" class="block text-xs font-medium text-amber-600 dark:text-amber-400" x-text="'⚠ ' + item.warn"></span>
                </span>
            </button>
        </template>
        <div x-show="filtered.length === 0" class="px-3 py-3 text-sm text-gray-400 text-center">No staff match “<span x-text="search"></span>”</div>
    </div>
</div>

@once
@push('scripts')
<script>
function staffMultiPicker(items, selected) {
    return {
        items, selected: selected.filter(id => items.some(i => String(i.id) === id)),
        search: '', open: false, active: 0,
        get filtered() {
            const q = this.search.trim().toLowerCase();
            return q ? this.items.filter(i => (i.name + ' ' + i.sub).toLowerCase().includes(q)) : this.items;
        },
        isSelected(id) { return this.selected.includes(String(id)); },
        nameOf(id) { return (this.items.find(i => String(i.id) === id) || {}).name || ''; },
        warnOf(id) { return (this.items.find(i => String(i.id) === id) || {}).warn || ''; },
        get warned() { return this.selected.filter(id => this.warnOf(id)); },
        toggle(item) {
            if (item.disabled) return;
            const id = String(item.id);
            this.isSelected(id) ? this.remove(id) : this.selected.push(id);
            this.search = ''; this.$refs.input.focus();
        },
        remove(id) { this.selected = this.selected.filter(s => s !== String(id)); },
        move(step) {
            this.open = true;
            const n = this.filtered.length;
            if (n) this.active = (this.active + step + n) % n;
        },
        pickActive() { const item = this.filtered[this.active]; if (item) this.toggle(item); },
    };
}
</script>
@endpush
@endonce
