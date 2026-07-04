{{-- Reusable confirmation modal for timetable pages --}}
{{-- Usage: wrap your page content in x-data="{ confirmModal: false, confirmAction: '', confirmTitle: '', confirmMsg: '', confirmBtnText: 'Confirm', confirmBtnClass: 'text-red-600 hover:bg-red-50 dark:hover:bg-red-900/20', confirmIcon: 'warning', confirmFormMethod: 'POST' }"
     then trigger with: @click="confirmAction='...'; confirmTitle='...'; confirmMsg='...'; confirmModal=true" --}}

<div x-show="confirmModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" x-transition.opacity>
    <div class="fixed inset-0 bg-black/40 backdrop-blur-sm" @click="confirmModal = false"></div>
    <div class="relative bg-white dark:bg-gray-800 rounded-2xl shadow-2xl max-w-sm w-full z-10 overflow-hidden" @click.stop>
        <div class="p-6 text-center">
            {{-- Warning icon --}}
            <template x-if="confirmIcon === 'warning'">
                <div class="w-14 h-14 rounded-full bg-red-50 dark:bg-red-900/20 flex items-center justify-center mx-auto mb-4">
                    <svg class="w-7 h-7 text-red-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z"/>
                    </svg>
                </div>
            </template>
            {{-- Info icon --}}
            <template x-if="confirmIcon === 'info'">
                <div class="w-14 h-14 rounded-full bg-blue-50 dark:bg-blue-900/20 flex items-center justify-center mx-auto mb-4">
                    <svg class="w-7 h-7 text-blue-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M11.25 11.25l.041-.02a.75.75 0 011.063.852l-.708 2.836a.75.75 0 001.063.853l.041-.021M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9-3.75h.008v.008H12V8.25z"/>
                    </svg>
                </div>
            </template>
            {{-- Action icon (lightning) --}}
            <template x-if="confirmIcon === 'action'">
                <div class="w-14 h-14 rounded-full bg-violet-50 dark:bg-violet-900/20 flex items-center justify-center mx-auto mb-4">
                    <svg class="w-7 h-7 text-violet-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 13.5l10.5-11.25L12 10.5h8.25L9.75 21.75 12 13.5H3.75z"/>
                    </svg>
                </div>
            </template>
            <h3 class="text-base font-bold text-gray-900 dark:text-white mb-1" x-text="confirmTitle"></h3>
            <p class="text-sm text-gray-500 dark:text-gray-400" x-html="confirmMsg"></p>
        </div>
        <div class="flex border-t border-gray-100 dark:border-gray-700">
            <button type="button" @click="confirmModal = false" class="flex-1 px-4 py-3 text-sm font-semibold text-gray-500 hover:bg-gray-50 dark:hover:bg-gray-700/50 transition-colors">Cancel</button>
            <form :action="confirmAction" :method="confirmFormMethod === 'DELETE' || confirmFormMethod === 'POST' ? 'POST' : confirmFormMethod" class="flex-1 border-l border-gray-100 dark:border-gray-700" x-ref="confirmForm">
                @csrf
                <template x-if="confirmFormMethod === 'DELETE'"><input type="hidden" name="_method" value="DELETE"></template>
                <template x-if="confirmExtra" x-for="(val, key) in confirmExtra" :key="key">
                    <input type="hidden" :name="key" :value="val">
                </template>
                <button type="submit" class="w-full px-4 py-3 text-sm font-bold transition-colors" :class="confirmBtnClass" x-text="confirmBtnText"></button>
            </form>
        </div>
    </div>
</div>
