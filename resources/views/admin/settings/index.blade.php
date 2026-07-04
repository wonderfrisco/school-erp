@extends('layouts.app')
@include('admin.settings._styles')
@section('page_title', 'Settings')

@section('content')
@include('admin.settings._nav')

<div x-data="settingsPage()" class="settings-wrap space-y-5">

    {{-- ── Toast ── --}}
    <div x-show="toast.show" x-cloak
         x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 translate-y-2" x-transition:enter-end="opacity-100 translate-y-0"
         x-transition:leave="transition ease-in duration-200" x-transition:leave-start="opacity-100 translate-y-0" x-transition:leave-end="opacity-0 translate-y-2"
         class="fixed bottom-6 right-6 z-50 flex items-center gap-3 px-4 py-3 rounded-xl shadow-xl text-sm font-semibold max-w-sm"
         :class="toast.type === 'success' ? 'bg-emerald-600 text-white' : 'bg-red-600 text-white'">
        <svg x-show="toast.type==='success'" class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
        <svg x-show="toast.type==='error'" x-cloak class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        <span x-text="toast.message" class="flex-1"></span>
        <button @click="toast.show=false" class="ml-1 opacity-70 hover:opacity-100 flex-shrink-0">
            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>
    </div>

    {{-- ── Page header ── --}}
    <div class="flex items-start justify-between mb-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 dark:text-white tracking-tight">Settings</h1>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Manage your school profile, integrations, and system preferences.</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('admin.settings.admission') }}"
               class="inline-flex items-center gap-2 px-4 py-2 text-sm font-semibold rounded-xl
                      bg-emerald-50 dark:bg-emerald-900/20 text-emerald-700 dark:text-emerald-400
                      border border-emerald-200 dark:border-emerald-800 hover:bg-emerald-100 dark:hover:bg-emerald-900/40 transition-colors">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                </svg>
                Admission Settings →
            </a>
            <a href="{{ route('admin.settings.integrations') }}"
               class="inline-flex items-center gap-2 px-4 py-2 text-sm font-semibold rounded-xl
                      bg-indigo-50 dark:bg-indigo-900/20 text-indigo-700 dark:text-indigo-400
                      border border-indigo-200 dark:border-indigo-800 hover:bg-indigo-100 dark:hover:bg-indigo-900/40 transition-colors">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M13 10V3L4 14h7v7l9-11h-7z"/>
                </svg>
                Integrations →
            </a>
        </div>
    </div>

    {{-- Blade flash → initialise toast on load if server returned a message --}}
    @if(session('success'))
    <div x-init="showToast('{{ session('success') }}', 'success')" style="display:none"></div>
    @endif
    @if($errors->any())
    <div x-init="showToast('{{ implode(' ', $errors->all()) }}', 'error')" style="display:none"></div>
    @endif

    {{-- ── Tab bar ── --}}
    <div class="flex gap-1 overflow-x-auto pb-1 mb-6 border-b border-gray-200 dark:border-white/8">
        @php
        $tabs = [
            'school'   => ['label'=>'School Profile',   'icon'=>'M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-2 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4'],
            'config'   => ['label'=>'Configuration',    'icon'=>'M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z M15 12a3 3 0 11-6 0 3 3 0 016 0z'],
            'documents'=> ['label'=>'Document Labels',  'icon'=>'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z'],
        ];
        @endphp
        @foreach($tabs as $key => $t)
        <button @click="tab='{{ $key }}'" type="button"
            :class="tab==='{{ $key }}'
                ? 'border-b-2 border-emerald-600 text-emerald-600 dark:text-emerald-400 dark:border-emerald-400 bg-emerald-50/60 dark:bg-emerald-500/8'
                : 'border-b-2 border-transparent text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-200 hover:bg-gray-100/60 dark:hover:bg-white/5'"
            class="flex items-center gap-2 px-4 py-2.5 mb-[-1px] rounded-t-lg text-sm font-semibold whitespace-nowrap transition-all duration-150 outline-none">
            <svg class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                <path stroke-linecap="round" stroke-linejoin="round" d="{{ $t['icon'] }}"/>
            </svg>
            {{ $t['label'] }}
        </button>
        @endforeach
    </div>

    {{-- ════════════════════════════════════════════════════════
         TAB 1 — SCHOOL PROFILE
    ════════════════════════════════════════════════════════ --}}
    <div x-show="tab==='school'" x-transition:enter="transition ease-out duration-150" x-transition:enter-start="opacity-0 translate-y-1" x-transition:enter-end="opacity-100 translate-y-0">
        <form method="POST" action="{{ route('admin.settings.school') }}" enctype="multipart/form-data" class="space-y-6"
              @submit.prevent="submitForm($event)">
        @csrf

            {{-- Logo + Name card --}}
            <div class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-200 dark:border-white/8 shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-100 dark:border-white/6">
                    <h3 class="text-sm font-bold text-gray-900 dark:text-white">Identity</h3>
                    <p class="text-xs text-gray-400 mt-0.5">Logo, name, and motto shown on reports and documents.</p>
                </div>
                <div class="p-6 grid grid-cols-1 lg:grid-cols-3 gap-6">
                    {{-- Logo upload --}}
                    <div class="flex flex-col items-center gap-3">
                        <div id="logoPreview"
                             class="w-28 h-28 rounded-2xl border-2 border-dashed border-gray-200 dark:border-white/12 bg-gray-50 dark:bg-white/3 flex items-center justify-center overflow-hidden">
                            @if($school->logo && file_exists(storage_path('app/public/'.$school->logo)))
                                <img src="{{ asset('storage/'.$school->logo) }}" class="w-full h-full object-contain p-2">
                            @else
                                <svg class="w-10 h-10 text-gray-300 dark:text-gray-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                </svg>
                            @endif
                        </div>
                        <label class="cursor-pointer text-xs font-semibold text-emerald-600 dark:text-emerald-400 hover:underline flex items-center gap-1.5">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                            Upload logo
                            <input type="file" name="logo" accept="image/*" class="hidden" onchange="previewLogo(this)">
                        </label>
                        <p class="text-[10px] text-gray-400 text-center">PNG, JPG, SVG · max 2 MB</p>
                    </div>

                    {{-- Name + Motto + Headmaster --}}
                    <div class="lg:col-span-2 grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="sm:col-span-2">
                            <label class="form-label">School Name <span class="text-red-500">*</span></label>
                            <input type="text" name="name" value="{{ $school->name }}" class="form-input" required placeholder="e.g. Ghana High School">
                        </div>
                        <div>
                            <label class="form-label">Motto</label>
                            <input type="text" name="motto" value="{{ $school->motto }}" class="form-input" placeholder="Excellence in All Things">
                        </div>
                        <div>
                            <label class="form-label">Headmaster / Principal</label>
                            <input type="text" name="headmaster_name" value="{{ $school->headmaster_name ?? '' }}" class="form-input" placeholder="Full name">
                        </div>
                    </div>
                </div>
            </div>

            {{-- Contact card --}}
            <div class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-200 dark:border-white/8 shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-100 dark:border-white/6">
                    <h3 class="text-sm font-bold text-gray-900 dark:text-white">Contact &amp; Location</h3>
                    <p class="text-xs text-gray-400 mt-0.5">Used in email headers, notifications, and printed documents.</p>
                </div>
                <div class="p-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                    <div>
                        <label class="form-label">Email</label>
                        <input type="email" name="email" value="{{ $school->email }}" class="form-input" placeholder="admin@school.edu.gh">
                    </div>
                    <div>
                        <label class="form-label">Phone</label>
                        <input type="text" name="phone" value="{{ $school->phone }}" class="form-input" placeholder="+233 …">
                    </div>
                    <div>
                        <label class="form-label">Website</label>
                        <input type="url" name="website" value="{{ $school->website }}" class="form-input" placeholder="https://…">
                    </div>
                    <div>
                        <label class="form-label">GES Region</label>
                        <input type="text" name="ges_region" value="{{ $school->ges_region }}" class="form-input" placeholder="e.g. Ashanti">
                    </div>
                    <div>
                        <label class="form-label">GES District</label>
                        <input type="text" name="ges_district" value="{{ $school->ges_district }}" class="form-input" placeholder="e.g. Kumasi Metropolitan">
                    </div>
                    <div>
                        <label class="form-label">GES Circuit</label>
                        <input type="text" name="ges_circuit" value="{{ $school->ges_circuit }}" class="form-input" placeholder="e.g. Kumasi Circuit A">
                    </div>
                    <div class="sm:col-span-2 lg:col-span-3">
                        <label class="form-label">Physical Address</label>
                        <input type="text" name="address" value="{{ $school->address }}" class="form-input" placeholder="P.O. Box …">
                    </div>
                </div>
            </div>

            {{-- Save --}}
            <div class="flex justify-end">
                <button type="submit" class="btn-primary px-6">Save Profile</button>
            </div>
        </form>
    </div>

    {{-- ════════════════════════════════════════════════════════
         TAB 2 — CONFIGURATION
    ════════════════════════════════════════════════════════ --}}
    <div x-show="tab==='config'" x-cloak x-transition:enter="transition ease-out duration-150" x-transition:enter-start="opacity-0 translate-y-1" x-transition:enter-end="opacity-100 translate-y-0">
        <form method="POST" action="{{ route('admin.settings.school') }}" enctype="multipart/form-data" class="space-y-6"
              @submit.prevent="submitForm($event)">
        @csrf
        <input type="hidden" name="name" value="{{ $school->name }}">

            {{-- School type --}}
            <div class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-200 dark:border-white/8 shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-100 dark:border-white/6">
                    <h3 class="text-sm font-bold text-gray-900 dark:text-white">School Type</h3>
                    <p class="text-xs text-gray-400 mt-0.5">Controls gender options and day/boarding assignment logic throughout the system.</p>
                </div>
                <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-8">

                    {{-- Gender --}}
                    <div x-data="{ gender: '{{ $school->school_gender ?? 'mixed' }}' }">
                        <p class="text-xs font-semibold text-gray-600 dark:text-gray-400 uppercase tracking-wider mb-3">Student Gender</p>
                        <div class="grid grid-cols-3 gap-2.5">
                            @foreach(['mixed'=>['label'=>'Mixed','sub'=>'Boys & Girls'],'male'=>['label'=>'Male','sub'=>'Boys only'],'female'=>['label'=>'Female','sub'=>'Girls only']] as $val=>$opt)
                            <label class="cursor-pointer" @click="gender='{{ $val }}'">
                                <input type="radio" name="school_gender" value="{{ $val }}" class="sr-only"
                                       {{ ($school->school_gender ?? 'mixed') === $val ? 'checked' : '' }}>
                                <div class="rounded-xl border-2 px-3 py-2.5 text-center transition-all duration-150 select-none"
                                     :class="gender === '{{ $val }}'
                                         ? 'border-emerald-500 bg-emerald-50 dark:bg-emerald-500/10 text-emerald-700 dark:text-emerald-300'
                                         : 'border-gray-200 dark:border-white/8 hover:border-gray-300 dark:hover:border-white/15'">
                                    <p class="text-xs font-bold">{{ $opt['label'] }}</p>
                                    <p class="text-[10px] text-gray-400 mt-0.5">{{ $opt['sub'] }}</p>
                                </div>
                            </label>
                            @endforeach
                        </div>
                    </div>

                    {{-- Day/Boarding --}}
                    <div x-data="{ status: '{{ $school->school_status ?? 'mixed' }}' }">
                        <p class="text-xs font-semibold text-gray-600 dark:text-gray-400 uppercase tracking-wider mb-3">Day / Boarding</p>
                        <div class="grid grid-cols-3 gap-2.5">
                            @foreach(['mixed'=>['label'=>'Mixed','sub'=>'Both types'],'day'=>['label'=>'Day','sub'=>'Day only'],'boarding'=>['label'=>'Boarding','sub'=>'Boarding only']] as $val=>$opt)
                            <label class="cursor-pointer" @click="status='{{ $val }}'">
                                <input type="radio" name="school_status" value="{{ $val }}" class="sr-only"
                                       {{ ($school->school_status ?? 'mixed') === $val ? 'checked' : '' }}>
                                <div class="rounded-xl border-2 px-3 py-2.5 text-center transition-all duration-150 select-none"
                                     :class="status === '{{ $val }}'
                                         ? 'border-emerald-500 bg-emerald-50 dark:bg-emerald-500/10 text-emerald-700 dark:text-emerald-300'
                                         : 'border-gray-200 dark:border-white/8 hover:border-gray-300 dark:hover:border-white/15'">
                                    <p class="text-xs font-bold">{{ $opt['label'] }}</p>
                                    <p class="text-[10px] text-gray-400 mt-0.5">{{ $opt['sub'] }}</p>
                                </div>
                            </label>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>

            {{-- Signature --}}
            <div class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-200 dark:border-white/8 shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-100 dark:border-white/6">
                    <h3 class="text-sm font-bold text-gray-900 dark:text-white">Head's Signature</h3>
                    <p class="text-xs text-gray-400 mt-0.5">Printed on generated report PDFs. Use a PNG with transparent background.</p>
                </div>
                <div class="p-6 flex items-center gap-6">
                    @if($school->head_signature && file_exists(storage_path('app/public/'.$school->head_signature)))
                    <div class="flex-shrink-0 px-4 py-3 rounded-xl border border-gray-100 dark:border-white/8 bg-gray-50 dark:bg-white/3">
                        <img src="{{ asset('storage/'.$school->head_signature) }}" class="h-12 object-contain" alt="Signature">
                    </div>
                    @endif
                    <div>
                        <input type="file" name="head_signature" accept=".jpg,.jpeg,.png"
                            class="w-full text-sm text-gray-600 dark:text-gray-400 file:mr-3 file:py-1.5 file:px-3.5 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-emerald-50 file:text-emerald-700 dark:file:bg-emerald-500/15 dark:file:text-emerald-300 cursor-pointer">
                        <p class="text-[11px] text-gray-400 mt-1.5">PNG with transparent background · max 2 MB</p>
                    </div>
                </div>
            </div>

            <div class="flex justify-end">
                <button type="submit" class="btn-primary px-6">Save Configuration</button>
            </div>
        </form>
    </div>

    {{-- ════════════════════════════════════════════════════════
         TAB 3 — DOCUMENT LABELS
    ════════════════════════════════════════════════════════ --}}
    <div x-show="tab==='documents'" x-cloak x-transition:enter="transition ease-out duration-150" x-transition:enter-start="opacity-0 translate-y-1" x-transition:enter-end="opacity-100 translate-y-0">
        <form method="POST" action="{{ route('admin.settings.document-labels') }}" class="space-y-6"
              @submit.prevent="submitForm($event)">
        @csrf

            <div class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-200 dark:border-white/8 shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-100 dark:border-white/6">
                    <h3 class="text-sm font-bold text-gray-900 dark:text-white">Document Labels</h3>
                    <p class="text-xs text-gray-400 mt-0.5">Customise the titles and labels used on generated PDF documents.</p>
                </div>
                <div class="p-6 grid grid-cols-1 sm:grid-cols-2 gap-6">

                    {{-- Currency Symbol --}}
                    <div>
                        <label class="form-label">Currency Symbol</label>
                        <input type="text" name="currency" value="{{ $school->currency() }}" class="form-input" placeholder="GHS">
                        <p class="text-[11px] text-gray-400 mt-1.5">Shown on fees, report cards, invoices</p>
                    </div>

                    {{-- PDF Footer Name --}}
                    <div>
                        <label class="form-label">PDF Footer Name</label>
                        <input type="text" name="pdf_system_name" value="{{ $school->pdfSystemName() }}" class="form-input" placeholder="School ERP">
                        <p class="text-[11px] text-gray-400 mt-1.5">Replaces "Generated by School ERP" on all PDFs</p>
                    </div>

                    {{-- Report Card Title --}}
                    <div>
                        <label class="form-label">Report Card Title</label>
                        <input type="text" name="report_card_title" value="{{ $school->reportCardTitle() }}" class="form-input" placeholder="STUDENT TERMINAL REPORT">
                        <p class="text-[11px] text-gray-400 mt-1.5">Banner title on the report card PDF</p>
                    </div>

                    {{-- Transcript Title --}}
                    <div>
                        <label class="form-label">Transcript Title</label>
                        <input type="text" name="transcript_title" value="{{ $school->transcriptTitle() }}" class="form-input" placeholder="ACADEMIC TRANSCRIPT">
                        <p class="text-[11px] text-gray-400 mt-1.5">Title on the academic transcript PDF</p>
                    </div>

                    {{-- Certificate Title --}}
                    <div>
                        <label class="form-label">Certificate Title</label>
                        <input type="text" name="certificate_title" value="{{ $school->certificateTitle() }}" class="form-input" placeholder="LEAVING CERTIFICATE">
                        <p class="text-[11px] text-gray-400 mt-1.5">Title on the certificate PDF</p>
                    </div>

                </div>
            </div>

            <div class="flex justify-end">
                <button type="submit" class="btn-primary px-6">Save Document Labels</button>
            </div>
        </form>
    </div>

</div>

<script>
let _settingsPageInstance = null;
function settingsPage() {
    return {
        tab: 'school',
        toast: { show: false, message: '', type: 'success', _timer: null },
        init() { _settingsPageInstance = this; },

        showToast(message, type = 'success') {
            if (this.toast._timer) clearTimeout(this.toast._timer);
            this.toast = { show: true, message, type, _timer: null };
            this.toast._timer = setTimeout(() => this.toast.show = false, 4500);
        },

        async submitForm(event, opts = {}) {
            const form = event.target;
            const btn  = form.querySelector('[type=submit]');
            const orig = btn?.textContent;
            if (btn) { btn.disabled = true; btn.textContent = 'Saving…'; }

            try {
                const res  = await fetch(form.getAttribute('action') || form.action, {
                    method:  (form.getAttribute('method') || 'POST').toUpperCase(),
                    body:    new FormData(form),
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                });

                const data = await res.json().catch(() => ({}));

                if (res.ok && data.success) {
                    this.showToast(data.message || 'Saved successfully.', 'success');
                    if (opts.onSuccess) opts.onSuccess(data);
                } else if (res.status === 422) {
                    const msgs = Object.values(data.errors || {}).flat();
                    this.showToast(msgs.join(' ') || data.message || 'Validation failed.', 'error');
                } else {
                    this.showToast(data.message || 'Something went wrong. Please try again.', 'error');
                }
            } catch (e) {
                this.showToast('Connection error. Please try again.', 'error');
            } finally {
                if (btn) { btn.disabled = false; if (orig) btn.textContent = orig; }
            }
        },
    };
}

function previewLogo(input) {
    if (!input.files || !input.files[0]) return;
    const reader = new FileReader();
    reader.onload = e => {
        document.getElementById('logoPreview').innerHTML =
            `<img src="${e.target.result}" class="w-full h-full object-contain p-2">`;
    };
    reader.readAsDataURL(input.files[0]);
}
</script>
@endsection
