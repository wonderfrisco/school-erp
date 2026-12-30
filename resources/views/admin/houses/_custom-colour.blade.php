{{--
    "+" swatch on the house create/edit forms: pick any colour with the
    browser's colour picker. Uses the form's Alpine state: selectedColorId
    ('custom' while a custom colour is chosen), selectedHex, customHex, customName.
--}}
<label class="relative w-9 h-9 rounded-full border-2 border-dashed border-gray-300 dark:border-white/20 bg-white dark:bg-white/5 flex items-center justify-center cursor-pointer transition-all"
       :class="selectedColorId === 'custom' ? '' : 'hover:scale-110'"
       :style="selectedColorId === 'custom' ? { backgroundColor: customHex, borderStyle: 'solid', borderColor: '#fff', outline: '2px solid ' + customHex, outlineOffset: '2px' } : {}"
       title="Custom colour">
    <svg x-show="selectedColorId !== 'custom'" class="w-4 h-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
    <input type="color" x-model="customHex" @input="selectedColorId = 'custom'; selectedHex = customHex" @click="selectedColorId = 'custom'; selectedHex = customHex"
           class="absolute inset-0 w-full h-full opacity-0 cursor-pointer" aria-label="Pick a custom colour">
</label>
