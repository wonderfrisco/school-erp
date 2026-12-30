<div x-data="importPanel('{{ $type }}', '{{ $action }}')" class="space-y-5">

    {{-- Header card --}}
    <div class="card">
        <div class="flex items-start justify-between gap-4">
            <div>
                <div class="flex items-center gap-2 mb-1">
                    <h2 class="text-lg font-semibold text-gray-900 dark:text-white">{{ $title }}</h2>
                    <span class="badge badge-{{ $badge_color }}">{{ $badge }}</span>
                </div>
                <p class="text-sm text-gray-500 dark:text-gray-400">{{ $description }}</p>
            </div>
            <a href="{{ $template }}" class="btn-secondary whitespace-nowrap flex-shrink-0">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                Download Template
            </a>
        </div>

        {{-- Column reference --}}
        <div class="mt-4 pt-4 border-t border-gray-100 dark:border-white/5">
            <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Required Columns</p>
            <div class="flex flex-wrap gap-1.5">
                @foreach($columns as $col)
                <span class="inline-flex items-center px-2.5 py-1 rounded-md text-xs font-mono
                             bg-slate-100 text-slate-600 dark:bg-slate-700 dark:text-slate-300">
                    {{ $col }}
                </span>
                @endforeach
            </div>
        </div>
    </div>

    {{-- Upload area --}}
    <div class="card">
        <h3 class="text-sm font-semibold text-gray-700 dark:text-gray-300 mb-4">Upload File</h3>

        {{-- Drop zone --}}
        <div @dragover.prevent="dragging=true" @dragleave="dragging=false"
             @drop.prevent="dragging=false; handleFile($event.dataTransfer.files[0])"
             :class="dragging ? 'border-indigo-400 bg-indigo-50 dark:bg-indigo-900/20' : 'border-gray-200 dark:border-gray-600 hover:border-indigo-300'"
             class="border-2 border-dashed rounded-xl p-8 text-center transition-all cursor-pointer"
             @click="$refs.fileInput.click()">
            <input type="file" x-ref="fileInput" accept=".xlsx,.xls,.csv" class="hidden"
                   @change="handleFile($event.target.files[0])">

            <template x-if="!file">
                <div>
                    <svg class="w-10 h-10 mx-auto mb-3 text-gray-300" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"/>
                    </svg>
                    <p class="text-sm font-medium text-gray-600 dark:text-gray-300">Drop your file here or <span class="text-indigo-600">browse</span></p>
                    <p class="text-xs text-gray-400 mt-1">Excel (.xlsx, .xls) or CSV — max 10 MB</p>
                </div>
            </template>

            <template x-if="file">
                <div class="flex items-center justify-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-emerald-100 dark:bg-emerald-500/20 flex items-center justify-center">
                        <svg class="w-5 h-5 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    </div>
                    <div class="text-left">
                        <p class="text-sm font-medium text-gray-800 dark:text-white" x-text="file.name"></p>
                        <p class="text-xs text-gray-400" x-text="(file.size/1024).toFixed(0) + ' KB'"></p>
                    </div>
                    <button @click.stop="file=null" class="ml-2 text-gray-300 hover:text-red-500 transition-colors">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
            </template>
        </div>

        {{-- Progress bar --}}
        <div x-show="uploading || progress > 0" x-cloak class="mt-4">
            <div class="flex items-center justify-between mb-1.5">
                <span class="text-xs font-medium text-gray-600 dark:text-gray-400" x-text="statusText"></span>
                <span class="text-xs font-mono text-gray-500" x-text="progress + '%'"></span>
            </div>
            <div class="h-2 bg-gray-100 dark:bg-slate-700 rounded-full overflow-hidden">
                <div class="h-full bg-indigo-500 rounded-full transition-all duration-500"
                     :style="'width:' + progress + '%'"></div>
            </div>
        </div>

        {{-- Result summary --}}
        <div x-show="result" x-cloak class="mt-4 p-4 rounded-xl"
             :class="result && result.errors && result.errors.length > 0 ? 'bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-700' : 'bg-emerald-50 dark:bg-emerald-900/20 border border-emerald-200 dark:border-emerald-700'">
            <p class="text-sm font-semibold" :class="result && result.errors && result.errors.length > 0 ? 'text-amber-800 dark:text-amber-300' : 'text-emerald-800 dark:text-emerald-300'">
                ✓ Import complete
            </p>
            <p class="text-sm mt-1 text-gray-600 dark:text-gray-400">
                <span x-text="result ? result.saved : 0"></span> students imported.
                <span x-show="result && result.errors && result.errors.length > 0" class="text-red-500">
                    <span x-text="result ? result.errors.length : 0"></span> errors.
                </span>
            </p>
            <p x-show="result && result.phone_issues > 0" class="text-sm mt-1 text-amber-700 dark:text-amber-400">
                <span x-text="result ? result.phone_issues : 0"></span> phone numbers couldn’t be read and were kept as typed.
                @can('send_sms')<a href="{{ route('admin.communication.sms.numbers-to-fix') }}" class="font-semibold underline">Fix them →</a>@endcan
            </p>
            <div x-show="result && result.errors && result.errors.length > 0" class="mt-2 max-h-32 overflow-y-auto">
                <template x-for="err in (result ? result.errors : [])">
                    <p class="text-xs text-red-600 dark:text-red-400 font-mono" x-text="err"></p>
                </template>
            </div>
        </div>

        {{-- Submit --}}
        <div class="mt-4 flex items-center gap-3">
            <button @click="submit()" :disabled="!file || uploading"
                    :class="(!file || uploading) ? 'opacity-50 cursor-not-allowed' : ''"
                    class="btn-primary">
                <svg x-show="!uploading" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                <svg x-show="uploading" x-cloak class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/></svg>
                <span x-text="uploading ? 'Uploading...' : 'Start Import'"></span>
            </button>
            <a href="{{ route('admin.admission.index') }}" class="btn-secondary">View All Students</a>
        </div>
    </div>
</div>

<script>
function importPanel(type, action) {
    return {
        type, action,
        file: null, dragging: false, uploading: false,
        progress: 0, statusText: 'Uploading file…', result: null,
        cacheKey: null, pollTimer: null,

        handleFile(f) {
            if (!f) return;
            const allowed = ['xlsx','xls','csv'];
            const ext = f.name.split('.').pop().toLowerCase();
            if (!allowed.includes(ext)) { alert('Please upload an Excel or CSV file.'); return; }
            if (f.size > 10 * 1024 * 1024) { alert('File too large. Max 10 MB.'); return; }
            this.file = f;
            this.progress = 0;
            this.result = null;
        },

        async submit() {
            if (!this.file || this.uploading) return;
            this.uploading = true;
            this.progress = 5;
            this.statusText = 'Uploading file…';
            this.result = null;

            const formData = new FormData();
            formData.append('excel_file', this.file);
            formData.append('_token', document.querySelector('meta[name="csrf-token"]').content);

            try {
                const res = await fetch(this.action, { method: 'POST', body: formData });
                const data = await res.json();

                if (data.status === 'success') {
                    this.cacheKey = data.cache_key;
                    this.statusText = 'Processing rows…';
                    this.progress = 15;
                    this.pollProgress();
                } else {
                    this.statusText = data.message || 'Error occurred.';
                    this.uploading = false;
                }
            } catch (err) {
                this.statusText = 'Upload failed: ' + err.message;
                this.uploading = false;
            }
        },

        pollProgress() {
            this.pollTimer = setInterval(async () => {
                try {
                    const res = await fetch(`{{ route('admin.admission.import.progress') }}?type=${this.type}`, {
                        headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content }
                    });
                    const data = await res.json();

                    if (data.progress) this.progress = Math.max(15, data.progress);
                    if (data.done) {
                        this.progress   = 100;
                        this.statusText = 'Done!';
                        this.result     = data;
                        this.uploading  = false;
                        clearInterval(this.pollTimer);
                    } else {
                        this.statusText = `Processing… ${data.saved || 0} / ${data.total || '?'} rows`;
                    }
                } catch (_) {}
            }, 1500);
        }
    }
}
</script>
