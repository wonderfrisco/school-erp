@extends('layouts.app')
@include('admin.settings._styles')
@section('page_title', 'Admission Settings')

@section('breadcrumb')
<a href="{{ route('admin.settings.index') }}" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200">Settings</a>
<span class="mx-2 text-gray-300">/</span>
<span class="text-gray-700 dark:text-gray-300">Admission Settings</span>
@endsection

@push('styles')
<link rel="stylesheet" href="https://cdn.quilljs.com/1.3.7/quill.snow.css">
@endpush

@section('content')
@include('admin.settings._nav')

<div x-data="admissionSettings()" class="space-y-0">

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

    {{-- Blade flash → initialise toast on load if server returned a message --}}
    @if(session('success'))
    <div x-init="showToast('{{ session('success') }}', 'success')" style="display:none"></div>
    @endif
    @if($errors->any())
    <div x-init="showToast('{{ implode(' ', $errors->all()) }}', 'error')" style="display:none"></div>
    @endif

    {{-- ── Page header ── --}}
    <div class="flex items-start justify-between mb-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 dark:text-white tracking-tight">Admission Settings</h1>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Configure admission fees, document requirements, prospectus files, and letter templates.</p>
        </div>
        <a href="{{ route('admin.settings.index') }}"
           class="inline-flex items-center gap-2 px-4 py-2 text-sm font-semibold rounded-xl
                  bg-gray-50 dark:bg-white/5 text-gray-700 dark:text-gray-300
                  border border-gray-200 dark:border-white/10 hover:bg-gray-100 dark:hover:bg-white/10 transition-colors">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
            </svg>
            All Settings
        </a>
    </div>

    {{-- ── Tab bar ── --}}
    <div class="flex gap-1 overflow-x-auto pb-1 mb-6 border-b border-gray-200 dark:border-white/8">
        @php
        $tabs = [
            'setup'     => ['label' => 'Setup',            'icon' => 'M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z M15 12a3 3 0 11-6 0 3 3 0 016 0z'],
            'documents' => ['label' => 'Documents',        'icon' => 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z'],
            'prospectus'=> ['label' => 'Prospectus',       'icon' => 'M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253'],
            'letter'    => ['label' => 'Admission Letter', 'icon' => 'M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z'],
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
         TAB 1 — SETUP
    ════════════════════════════════════════════════════════ --}}
    <div x-show="tab==='setup'" x-transition:enter="transition ease-out duration-150" x-transition:enter-start="opacity-0 translate-y-1" x-transition:enter-end="opacity-100 translate-y-0">
        <form method="POST" action="{{ route('admin.settings.admission-config') }}" class="space-y-6"
              @submit.prevent="submitForm($event)">
        @csrf

            <div class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-200 dark:border-white/8 shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-100 dark:border-white/6">
                    <h3 class="text-sm font-bold text-gray-900 dark:text-white">Admission Configuration</h3>
                    <p class="text-xs text-gray-400 mt-0.5">Core settings that govern the admission process.</p>
                </div>
                <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-6">

                    {{-- Admission Fee --}}
                    <div>
                        <label class="form-label">Admission Fee <span class="text-gray-400 font-normal normal-case">({{ $school->currency() }})</span></label>
                        <input type="number" name="admission_fee" value="{{ old('admission_fee', $admissionFee) }}"
                               class="form-input" placeholder="0.00" min="0" step="0.01">
                        <p class="text-[11px] text-gray-400 mt-1.5">Fee charged to applicants during the admission process.</p>
                    </div>

                    {{-- House Assignment Mode --}}
                    <div>
                        <label class="form-label">House Assignment Mode</label>
                        <select name="house_assignment_mode" class="form-input">
                            <option value="automatic" {{ ($school->getSetting('house_assignment_mode','automatic') === 'automatic') ? 'selected' : '' }}>
                                Automatic — system assigns houses
                            </option>
                            <option value="manual" {{ ($school->getSetting('house_assignment_mode','automatic') === 'manual') ? 'selected' : '' }}>
                                Manual — admin assigns houses
                            </option>
                        </select>
                        <p class="text-[11px] text-gray-400 mt-1.5">How students are assigned to houses during admission.</p>
                    </div>

                </div>
            </div>

            <div class="flex justify-end">
                <button type="submit" class="btn-primary px-6">Save Setup</button>
            </div>
        </form>
    </div>

    {{-- ════════════════════════════════════════════════════════
         TAB 2 — DOCUMENT TYPES
    ════════════════════════════════════════════════════════ --}}
    <div x-show="tab==='documents'" style="display:none"
         x-transition:enter="transition ease-out duration-150"
         x-transition:enter-start="opacity-0 translate-y-1"
         x-transition:enter-end="opacity-100 translate-y-0">
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-200 dark:border-white/8 shadow-sm overflow-hidden">

            {{-- Header + stats --}}
            <div class="px-6 py-4 border-b border-gray-100 dark:border-white/6">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <h3 class="text-sm font-bold text-gray-900 dark:text-white">Document Types</h3>
                        <p class="text-xs text-gray-400 mt-0.5">
                            Define what documents students must upload during admission
                        </p>
                    </div>
                    <div class="flex items-center gap-2 flex-shrink-0">
                        <span class="inline-flex items-center gap-1.5 text-xs font-semibold px-2.5 py-1 rounded-full bg-gray-100 dark:bg-white/10 text-gray-600 dark:text-gray-400">
                            {{ $docTypes->count() }} total
                        </span>
                        @if($docTypes->where('is_mandatory', true)->count())
                        <span class="inline-flex items-center gap-1.5 text-xs font-semibold px-2.5 py-1 rounded-full bg-red-100 dark:bg-red-500/15 text-red-700 dark:text-red-400">
                            {{ $docTypes->where('is_mandatory', true)->count() }} required
                        </span>
                        @endif
                        @if($docTypes->where('is_mandatory', false)->count())
                        <span class="inline-flex items-center gap-1.5 text-xs font-semibold px-2.5 py-1 rounded-full bg-gray-100 dark:bg-white/5 text-gray-500 dark:text-gray-500">
                            {{ $docTypes->where('is_mandatory', false)->count() }} optional
                        </span>
                        @endif
                        @if($docTypes->where('is_active', false)->count())
                        <span class="inline-flex items-center gap-1.5 text-xs font-semibold px-2.5 py-1 rounded-full bg-amber-100 dark:bg-amber-500/15 text-amber-700 dark:text-amber-400">
                            {{ $docTypes->where('is_active', false)->count() }} inactive
                        </span>
                        @endif
                    </div>
                </div>
            </div>

            @if($docTypes->count())
            {{-- Column headers --}}
            <div class="grid grid-cols-12 gap-3 px-6 py-2.5 bg-gray-50/80 dark:bg-white/[0.02] border-b border-gray-100 dark:border-white/5">
                <span class="col-span-3 text-[10px] font-bold text-gray-400 uppercase tracking-wider">Name</span>
                <span class="col-span-4 text-[10px] font-bold text-gray-400 uppercase tracking-wider">Description</span>
                <span class="col-span-2 text-[10px] font-bold text-gray-400 uppercase tracking-wider text-center">Required</span>
                <span class="col-span-1 text-[10px] font-bold text-gray-400 uppercase tracking-wider text-center">Active</span>
                <span class="col-span-2"></span>
            </div>

            <div class="divide-y divide-gray-50 dark:divide-white/[0.04]">
                @foreach($docTypes as $dt)
                <form method="POST" action="{{ route('admin.settings.documents') }}"
                    class="grid grid-cols-12 gap-3 items-center px-6 py-3.5 group transition-colors
                           {{ $dt->is_active ? 'hover:bg-gray-50/60 dark:hover:bg-white/[0.02]' : 'bg-gray-50/60 dark:bg-white/[0.01] opacity-60' }}"
                    @submit.prevent="submitForm($event)">
                    @csrf
                    <input type="hidden" name="doc_types[0][id]" value="{{ $dt->id }}">

                    {{-- Name --}}
                    <div class="col-span-3">
                        <div class="flex items-center gap-2">
                            <div class="w-7 h-7 rounded-lg flex-shrink-0 flex items-center justify-center
                                        {{ $dt->is_mandatory ? 'bg-red-100 dark:bg-red-500/15' : 'bg-gray-100 dark:bg-white/10' }}">
                                <svg class="w-3.5 h-3.5 {{ $dt->is_mandatory ? 'text-red-500 dark:text-red-400' : 'text-gray-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                </svg>
                            </div>
                            <input type="text" name="doc_types[0][name]" value="{{ $dt->name }}"
                                class="flex-1 min-w-0 px-2 py-1.5 rounded-lg border border-transparent
                                       hover:border-gray-200 dark:hover:border-white/10
                                       focus:border-primary-400 focus:ring-2 focus:ring-primary-400/20
                                       bg-transparent focus:bg-white dark:focus:bg-slate-800
                                       text-sm font-medium text-gray-900 dark:text-white
                                       focus:outline-none transition-colors" required>
                        </div>
                        @if($dt->documents_count > 0)
                        <p class="text-[10px] text-gray-400 mt-1 ml-9">
                            {{ $dt->documents_count }} uploaded
                        </p>
                        @endif
                    </div>

                    {{-- Description --}}
                    <div class="col-span-4">
                        <input type="text" name="doc_types[0][description]" value="{{ $dt->description }}"
                            class="w-full px-2 py-1.5 rounded-lg border border-transparent
                                   hover:border-gray-200 dark:hover:border-white/10
                                   focus:border-primary-400 focus:ring-2 focus:ring-primary-400/20
                                   bg-transparent focus:bg-white dark:focus:bg-slate-800
                                   text-sm text-gray-500 dark:text-gray-400
                                   focus:outline-none transition-colors"
                            placeholder="Hint shown to students…">
                    </div>

                    {{-- Required toggle --}}
                    <div class="col-span-2 flex flex-col items-center gap-1">
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="checkbox" name="doc_types[0][is_mandatory]" value="1"
                                   {{ $dt->is_mandatory ? 'checked' : '' }} class="sr-only peer">
                            <div class="w-9 h-5 rounded-full transition-colors bg-gray-200 dark:bg-gray-700 peer-checked:bg-red-500
                                        after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:after:translate-x-4"></div>
                        </label>
                    </div>

                    {{-- Active toggle --}}
                    <div class="col-span-1 flex items-center justify-center">
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="checkbox" name="doc_types[0][is_active]" value="1"
                                   {{ $dt->is_active ? 'checked' : '' }} class="sr-only peer">
                            <div class="w-9 h-5 rounded-full transition-colors bg-gray-200 dark:bg-gray-700 peer-checked:bg-emerald-500
                                        after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:after:translate-x-4"></div>
                        </label>
                    </div>

                    {{-- Actions (hover) --}}
                    <div class="col-span-2 flex items-center justify-end gap-1 opacity-0 group-hover:opacity-100 transition-opacity">
                        <button type="submit" title="Save changes"
                            class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg text-xs font-semibold text-emerald-700 bg-emerald-50 border border-emerald-200 hover:bg-emerald-100 dark:text-emerald-400 dark:bg-emerald-500/10 dark:border-emerald-500/20 transition-colors">
                            <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                            Save
                        </button>
                        <button type="button" title="Delete" onclick="deleteDocType({{ $dt->id }}, this)"
                            class="w-7 h-7 flex items-center justify-center rounded-lg text-gray-300 dark:text-gray-600 hover:bg-red-50 dark:hover:bg-red-500/10 hover:text-red-500 transition-colors"
                            {{ $dt->documents_count > 0 ? 'title="Cannot delete — documents uploaded"' : '' }}>
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                        </button>
                    </div>
                </form>
                @endforeach
            </div>
            @else
            <div class="py-16 text-center">
                <div class="w-14 h-14 rounded-2xl bg-primary-50 dark:bg-primary-500/10 flex items-center justify-center mx-auto mb-4">
                    <svg class="w-7 h-7 text-primary-400 dark:text-primary-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                </div>
                <p class="text-sm font-semibold text-gray-600 dark:text-gray-400">No document types configured</p>
                <p class="text-xs text-gray-400 dark:text-gray-500 mt-1">Define what documents students must upload during admission</p>
            </div>
            @endif

            {{-- Add new --}}
            <div x-data="{ adding: false }" class="border-t border-gray-100 dark:border-white/5">
                {{-- Trigger --}}
                <div x-show="!adding" class="px-6 py-4">
                    <button @click="adding = true" type="button"
                        class="inline-flex items-center gap-2 text-sm font-semibold text-primary-600 dark:text-primary-400 hover:text-primary-700 dark:hover:text-primary-300 transition-colors">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                        Add Document Type
                    </button>
                </div>

                {{-- Inline form --}}
                <form x-show="adding" style="display:none"
                      method="POST" action="{{ route('admin.settings.documents') }}"
                      class="px-6 py-5 bg-primary-50/40 dark:bg-primary-500/5 border-t border-primary-100 dark:border-primary-500/10 space-y-4"
                      @submit.prevent="submitForm($event, { onSuccess: () => { adding = false; $el.reset(); location.reload(); } })">
                    @csrf

                    <div class="flex items-center gap-2 mb-1">
                        <div class="w-7 h-7 rounded-lg bg-primary-100 dark:bg-primary-500/20 flex items-center justify-center">
                            <svg class="w-4 h-4 text-primary-600 dark:text-primary-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                        </div>
                        <p class="text-sm font-bold text-gray-800 dark:text-white">New Document Type</p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="form-label">Name <span class="text-red-500">*</span></label>
                            <input type="text" name="doc_types[0][name]" class="form-input w-full"
                                   placeholder="e.g. Birth Certificate" required autofocus>
                        </div>
                        <div>
                            <label class="form-label">Description</label>
                            <input type="text" name="doc_types[0][description]" class="form-input w-full"
                                   placeholder="Hint shown to students (optional)">
                        </div>
                    </div>

                    <div class="flex flex-wrap gap-5">
                        <label class="flex items-center gap-2.5 cursor-pointer select-none">
                            <input type="checkbox" name="doc_types[0][is_mandatory]" value="1"
                                   class="w-4 h-4 rounded accent-red-500">
                            <span class="text-sm text-gray-700 dark:text-gray-300">
                                Required — student must upload this
                            </span>
                        </label>
                        <label class="flex items-center gap-2.5 cursor-pointer select-none">
                            <input type="checkbox" name="doc_types[0][is_active]" value="1" checked
                                   class="w-4 h-4 rounded accent-emerald-600">
                            <span class="text-sm text-gray-700 dark:text-gray-300">
                                Active — show to students on admission form
                            </span>
                        </label>
                    </div>

                    <div class="flex gap-2 pt-1">
                        <button type="submit" class="btn-primary text-sm">Add Document Type</button>
                        <button type="button" @click="adding = false" class="btn-secondary text-sm">Cancel</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- ════════════════════════════════════════════════════════
         TAB 3 — PROSPECTUS
    ════════════════════════════════════════════════════════ --}}
    <div x-show="tab==='prospectus'" style="display:none"
         x-transition:enter="transition ease-out duration-150"
         x-transition:enter-start="opacity-0 translate-y-1"
         x-transition:enter-end="opacity-100 translate-y-0">
        @php
        $combos = [
            'day_male'        => ['label' => 'Day — Male',        'sub' => 'Day students · Male',         'color' => 'blue',   'type' => 'day',      'gender' => 'male'],
            'day_female'      => ['label' => 'Day — Female',      'sub' => 'Day students · Female',       'color' => 'pink',   'type' => 'day',      'gender' => 'female'],
            'boarding_male'   => ['label' => 'Boarding — Male',   'sub' => 'Boarding students · Male',    'color' => 'purple', 'type' => 'boarding', 'gender' => 'male'],
            'boarding_female' => ['label' => 'Boarding — Female', 'sub' => 'Boarding students · Female',  'color' => 'rose',   'type' => 'boarding', 'gender' => 'female'],
        ];
        $colorMap = [
            'blue'   => ['icon' => 'bg-blue-100 dark:bg-blue-500/15 text-blue-600 dark:text-blue-400',   'ring' => 'ring-blue-400'],
            'pink'   => ['icon' => 'bg-pink-100 dark:bg-pink-500/15 text-pink-600 dark:text-pink-400',   'ring' => 'ring-pink-400'],
            'purple' => ['icon' => 'bg-purple-100 dark:bg-purple-500/15 text-purple-600 dark:text-purple-400', 'ring' => 'ring-purple-400'],
            'rose'   => ['icon' => 'bg-rose-100 dark:bg-rose-500/15 text-rose-600 dark:text-rose-400',   'ring' => 'ring-rose-400'],
        ];
        $uploadedCount = collect($prospectus)->filter()->count();
        @endphp

        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-200 dark:border-white/8 shadow-sm overflow-hidden">

            {{-- Header --}}
            <div class="px-6 py-4 border-b border-gray-100 dark:border-white/6 flex items-start justify-between gap-4">
                <div>
                    <h3 class="text-sm font-bold text-gray-900 dark:text-white">Prospectus Files</h3>
                    <p class="text-xs text-gray-400 mt-0.5">PDF files students download from their portal before applying.</p>
                </div>
                <div class="flex items-center gap-2 flex-shrink-0">
                    <span class="text-xs font-semibold px-2.5 py-1 rounded-full
                        {{ $uploadedCount === count($combos)
                            ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-400'
                            : ($uploadedCount > 0
                                ? 'bg-amber-100 text-amber-700 dark:bg-amber-500/15 dark:text-amber-400'
                                : 'bg-gray-100 text-gray-500 dark:bg-white/10 dark:text-gray-400') }}">
                        {{ $uploadedCount }} / {{ count($combos) }} uploaded
                    </span>
                </div>
            </div>

            <div class="divide-y divide-gray-50 dark:divide-white/[0.04]">
                @foreach($combos as $key => $cfg)
                @php
                    $existing  = $prospectus[$key] ?? null;
                    $iconClass = $colorMap[$cfg['color']]['icon'];
                @endphp
                <div class="px-6 py-4"
                     x-data="{
                         uploaded:   {{ $existing ? 'true' : 'false' }},
                         uploadedAt: '{{ $existing?->uploaded_at?->format('d M Y') ?? $existing?->created_at?->format('d M Y') ?? '' }}',
                         fileName:   '',
                         fileSize:   '',
                         uploading:  false,
                         pickFile()  { this.$refs.fileInput.click(); },
                         onFile(e)   {
                             const f = e.target.files[0];
                             if (!f) { this.fileName = ''; this.fileSize = ''; return; }
                             this.fileName = f.name;
                             this.fileSize = f.size < 1048576
                                 ? (f.size / 1024).toFixed(0) + ' KB'
                                 : (f.size / 1048576).toFixed(1) + ' MB';
                         },
                     }">

                    <div class="flex flex-col sm:flex-row sm:items-center gap-4">

                        {{-- Label + status --}}
                        <div class="flex items-center gap-3 sm:w-56 flex-shrink-0">
                            <div class="w-10 h-10 rounded-xl {{ $iconClass }} flex items-center justify-center flex-shrink-0"
                                 :class="uploaded ? 'ring-2 ring-offset-1 ring-emerald-400 dark:ring-offset-slate-900' : ''">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                                </svg>
                            </div>
                            <div>
                                <p class="text-sm font-semibold text-gray-900 dark:text-white">{{ $cfg['label'] }}</p>
                                <template x-if="uploaded">
                                    <p class="text-[11px] mt-0.5 flex items-center gap-1">
                                        <span class="inline-block w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                        <span class="text-emerald-600 dark:text-emerald-400 font-semibold">Active</span>
                                        <span class="text-gray-400" x-show="uploadedAt"> · <span x-text="uploadedAt"></span></span>
                                    </p>
                                </template>
                                <template x-if="!uploaded">
                                    <p class="text-[11px] mt-0.5 flex items-center gap-1 text-gray-400">
                                        <span class="inline-block w-1.5 h-1.5 rounded-full bg-gray-300 dark:bg-gray-600"></span>
                                        Not uploaded
                                    </p>
                                </template>
                            </div>
                        </div>

                        {{-- Upload form --}}
                        <form method="POST" action="{{ route('admin.admission.prospectus.upload') }}"
                              enctype="multipart/form-data"
                              class="flex-1 flex flex-wrap items-center gap-2"
                              @submit.prevent="uploading = true; submitForm($event, {
                                  onSuccess: () => {
                                      uploaded = true;
                                      uploadedAt = new Date().toLocaleDateString('en-GB', {day:'2-digit', month:'short', year:'numeric'});
                                      fileName = '';
                                      fileSize = '';
                                      uploading = false;
                                      $el.reset();
                                  },
                                  onError: () => { uploading = false; }
                              })">
                            @csrf
                            <input type="hidden" name="boarding_type" value="{{ $cfg['type'] }}">
                            <input type="hidden" name="gender"         value="{{ $cfg['gender'] }}">
                            <input type="file" name="prospectus" accept=".pdf" required
                                   x-ref="fileInput" @change="onFile($event)" class="hidden">

                            {{-- Custom file pick area --}}
                            <div @click="pickFile()"
                                 class="flex items-center gap-2.5 px-3 py-2 rounded-xl border border-dashed cursor-pointer transition-colors flex-1 min-w-48
                                        border-gray-200 dark:border-white/10 hover:border-primary-400 dark:hover:border-primary-500 hover:bg-primary-50/30 dark:hover:bg-primary-500/5"
                                 :class="fileName ? 'border-primary-300 dark:border-primary-500/50 bg-primary-50/30 dark:bg-primary-500/5' : ''">
                                <svg class="w-4 h-4 flex-shrink-0 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"/></svg>
                                <div class="flex-1 min-w-0">
                                    <template x-if="!fileName">
                                        <span class="text-xs text-gray-400">Click to choose PDF file</span>
                                    </template>
                                    <template x-if="fileName">
                                        <div>
                                            <p class="text-xs font-medium text-primary-700 dark:text-primary-400 truncate" x-text="fileName"></p>
                                            <p class="text-[10px] text-gray-400" x-text="fileSize"></p>
                                        </div>
                                    </template>
                                </div>
                            </div>

                            {{-- Upload button --}}
                            <button type="submit"
                                    :disabled="!fileName || uploading"
                                    class="flex-shrink-0 inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-semibold transition-colors disabled:opacity-40 disabled:cursor-not-allowed"
                                    :class="uploaded
                                        ? 'bg-gray-100 dark:bg-white/10 text-gray-700 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-white/15'
                                        : 'bg-primary-600 hover:bg-primary-700 text-white'">
                                <template x-if="!uploading">
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"/></svg>
                                </template>
                                <template x-if="uploading">
                                    <svg class="w-3.5 h-3.5 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/></svg>
                                </template>
                                <span x-text="uploading ? 'Uploading…' : (uploaded ? 'Replace' : 'Upload')"></span>
                            </button>

                            {{-- Preview existing --}}
                            @if($existing)
                            <a href="{{ route('admin.settings.prospectus.serve', $existing) }}"
                               target="_blank"
                               title="Preview current PDF"
                               class="flex-shrink-0 w-8 h-8 inline-flex items-center justify-center rounded-xl text-blue-600 bg-blue-50 border border-blue-200 hover:bg-blue-100 dark:text-blue-400 dark:bg-blue-500/10 dark:border-blue-500/20 transition-colors">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                            </a>
                            @endif
                        </form>
                    </div>
                </div>
                @endforeach
            </div>

            {{-- Footer hint --}}
            <div class="px-6 py-3 bg-gray-50/60 dark:bg-white/[0.02] border-t border-gray-100 dark:border-white/5 flex items-center gap-2">
                <svg class="w-3.5 h-3.5 text-gray-400 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <p class="text-[11px] text-gray-400">PDF only · max 10 MB per file · students see the file matching their boarding type and gender</p>
            </div>
        </div>
    </div>

    {{-- ════════════════════════════════════════════════════════
         TAB 4 — ADMISSION LETTER
    ════════════════════════════════════════════════════════ --}}
    <div x-show="tab==='letter'" x-cloak x-transition:enter="transition ease-out duration-150" x-transition:enter-start="opacity-0 translate-y-1" x-transition:enter-end="opacity-100 translate-y-0">

        {{-- Status bar --}}
        <div class="flex items-center justify-between mb-4 flex-wrap gap-2">
            <div class="flex items-center gap-2">
                @if($letterTpl)
                <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-emerald-600 dark:text-emerald-400 bg-emerald-50 dark:bg-emerald-900/20 px-2.5 py-1 rounded-full border border-emerald-200 dark:border-emerald-700">
                    <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                    Custom template active
                </span>
                @else
                <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-amber-600 dark:text-amber-400 bg-amber-50 dark:bg-amber-900/20 px-2.5 py-1 rounded-full border border-amber-200 dark:border-amber-700">
                    Using default template
                </span>
                @endif
                <span id="wordCountBadge" class="text-xs text-gray-400 dark:text-gray-500"></span>
            </div>
            <a href="{{ route('admin.settings.letter.preview') }}" target="_blank"
               class="inline-flex items-center gap-1.5 text-xs font-semibold px-3 py-1.5 rounded-lg bg-blue-50 text-blue-700 border border-blue-200 hover:bg-blue-100 dark:bg-blue-900/20 dark:text-blue-300 dark:border-blue-700 transition-colors">
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                Preview PDF
            </a>
        </div>

        <div class="grid grid-cols-1 xl:grid-cols-[1fr_360px] gap-6 items-start">

            {{-- ── LEFT: EDITOR ── --}}
            <div class="space-y-4">
                <form id="letterForm" method="POST" action="{{ route('admin.settings.letter') }}"
                      @submit.prevent="submitLetterForm($event)">
                @csrf
                <input type="hidden" name="body" id="bodyHidden" value="{{ old('body', $letterDefaults['body']) }}">

                {{-- Section templates --}}
                <div class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-200 dark:border-white/8 shadow-sm overflow-hidden">
                    <div class="px-4 py-3 border-b border-gray-100 dark:border-white/6 flex items-center justify-between">
                        <p class="text-xs font-bold text-gray-700 dark:text-gray-300 uppercase tracking-wider">Quick Insert Sections</p>
                    </div>
                    <div class="p-3 flex flex-wrap gap-1.5">
                        @php
                        $sections = [
                            'Opening'    => '<p>I am pleased to inform you that your ward <b>{{student_name}}</b> with index number <b>{{index_number}}</b> has been offered admission to the <b>{{school_name}}</b> for a 3-year FREE Senior High School programme in <b>{{programme}}</b> for the {{academic_year}} academic year.</p>',
                            'Rules'      => '<p>Your ward is required to adhere to and obey ALL the rules and regulations of the school and to demonstrate excellent academic performance in all subjects (grades A1 to C6) in all terminal examinations.</p>',
                            'Acceptance' => '<p><i>If you accept this offer, please complete the information below and submit the form to the school to facilitate the admission process.</i></p>',
                            'Documents'  => '<p>Please attach photocopies of the <b>RESULTS SLIP, BIRTH CERTIFICATE / BAPTISMAL CERTIFICATE / GHANA CARD, NHIS CARD (RENEWED), COMPLETED PLACEMENT FORM AND ENROLMENT FORM</b>, and <b>FOUR (4) PASSPORT SIZE PICTURES</b> of your ward.</p>',
                            'Fees'       => '<p>Please note that school fees and other levies are due on or before the first week of resumption. Refer to the fee schedule attached.</p>',
                            'Reporting'  => '<p>Your ward is expected to report to school on <b>[REPORTING DATE]</b>. Please ensure all required items on the school checklist are brought on reporting day.</p>',
                        ];
                        @endphp
                        @foreach($sections as $name => $html)
                        <button type="button"
                                onclick="insertSection({{ json_encode($html) }})"
                                class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg text-xs font-medium bg-gray-50 text-gray-600 border border-gray-200 hover:bg-gray-100 dark:bg-white/5 dark:text-gray-300 dark:border-white/10 dark:hover:bg-white/10 transition-colors">
                            <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                            {{ $name }}
                        </button>
                        @endforeach
                    </div>
                </div>

                {{-- Editor card --}}
                <div class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-200 dark:border-white/8 shadow-sm overflow-hidden">
                    <div class="px-4 py-3 border-b border-gray-100 dark:border-white/6">
                        <p class="text-xs font-bold text-gray-700 dark:text-gray-300 uppercase tracking-wider">Letter Editor</p>
                    </div>
                    <div class="p-4 space-y-4">

                        {{-- Salutation --}}
                        <div>
                            <label class="form-label text-xs">Salutation</label>
                            <input type="text" name="salutation" id="salutationInput"
                                   value="{{ old('salutation', $letterDefaults['salutation']) }}"
                                   class="form-input text-sm" placeholder="Dear Parent/Guardian,"
                                   oninput="updatePreview()">
                        </div>

                        {{-- Placeholder chips --}}
                        <div>
                            <p class="text-[11px] font-semibold text-gray-500 dark:text-gray-400 mb-1.5">Placeholders — click to insert at cursor, or type <code class="text-violet-600">@{{</code> in the editor:</p>
                            <div class="flex flex-wrap gap-1">
                                @foreach($letterPlaceholders as $tag => $label)
                                <button type="button" onclick="quillInsert('{{ $tag }}')" title="{{ $label }}"
                                        class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-mono font-semibold bg-violet-50 text-violet-700 border border-violet-200 hover:bg-violet-100 dark:bg-violet-900/20 dark:text-violet-300 dark:border-violet-700 transition-colors">
                                    {{ $tag }}
                                </button>
                                @endforeach
                            </div>
                        </div>

                        {{-- Quill editor --}}
                        <div class="relative">
                            <div id="quillEditor" style="min-height:280px; font-size:13px; font-family: Georgia, serif;"></div>
                            {{-- Autocomplete dropdown --}}
                            <div id="acDropdown"
                                 class="hidden absolute z-50 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-600 rounded-xl shadow-xl w-64 max-h-60 overflow-y-auto">
                                @foreach($letterPlaceholders as $tag => $label)
                                <button type="button" onclick="acSelect('{{ $tag }}')"
                                        class="w-full text-left px-3 py-2 text-xs hover:bg-violet-50 dark:hover:bg-violet-900/20 transition-colors border-b border-gray-100 dark:border-gray-700 last:border-0">
                                    <span class="font-mono font-semibold text-violet-700 dark:text-violet-300">{{ $tag }}</span>
                                    <span class="block text-gray-400 text-[10px] mt-0.5">{{ $label }}</span>
                                </button>
                                @endforeach
                            </div>
                        </div>

                        {{-- Closing --}}
                        <div>
                            <label class="form-label text-xs">Closing Line</label>
                            <input type="text" name="closing" id="closingInput"
                                   value="{{ old('closing', $letterDefaults['closing']) }}"
                                   class="form-input text-sm" placeholder="Congratulations!"
                                   oninput="updatePreview()">
                        </div>

                        {{-- Border toggle --}}
                        @php $borderOn = $letterDefaults['show_border'] ?? true; @endphp
                        <input type="hidden" name="show_border" id="showBorderInput" value="{{ $borderOn ? '1' : '0' }}">
                        <div class="flex items-center justify-between p-3 rounded-xl border border-gray-200 dark:border-white/10 bg-gray-50 dark:bg-white/3">
                            <div>
                                <p class="text-sm font-semibold text-gray-700 dark:text-gray-300">Page Border</p>
                                <p class="text-[11px] text-gray-400 mt-0.5">Show a decorative double-line border around the letter</p>
                            </div>
                            <button type="button" id="borderToggleBtn" onclick="toggleBorder()"
                                    class="relative inline-flex items-center ml-4 flex-shrink-0 w-11 h-6 rounded-full transition-colors focus:outline-none {{ $borderOn ? 'bg-emerald-600' : 'bg-gray-200 dark:bg-gray-700' }}"
                                    data-on="{{ $borderOn ? '1' : '0' }}">
                                <span id="borderToggleThumb"
                                      class="inline-block w-5 h-5 bg-white rounded-full shadow transform transition-transform {{ $borderOn ? 'translate-x-5' : 'translate-x-0.5' }}">
                                </span>
                            </button>
                        </div>

                        {{-- Word count --}}
                        <p id="wordCount" class="text-[11px] text-gray-400 dark:text-gray-500"></p>

                    </div>

                    <div class="px-4 py-3 border-t border-gray-100 dark:border-white/6 flex items-center justify-between gap-3 bg-gray-50 dark:bg-white/2">
                        <button type="button" onclick="resetToDefault()"
                                class="text-xs text-gray-500 hover:text-gray-700 dark:hover:text-gray-300 underline">Reset to default</button>
                        <button type="submit" form="letterForm" class="btn-primary text-sm px-6">Save Template</button>
                    </div>
                </div>
                </form>

                {{-- Version history --}}
                @if(!empty($letterTpl?->versions))
                <div x-data="{ open: false }" class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-200 dark:border-white/8 shadow-sm overflow-hidden">
                    <button type="button" @click="open = !open"
                            class="w-full px-4 py-3 flex items-center justify-between text-xs font-bold text-gray-700 dark:text-gray-300 uppercase tracking-wider hover:bg-gray-50 dark:hover:bg-white/3 transition-colors">
                        <span class="flex items-center gap-2">
                            <svg class="w-4 h-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            Version History ({{ count($letterTpl->versions) }})
                        </span>
                        <svg class="w-4 h-4 text-gray-400 transition-transform" :class="open ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                    </button>
                    <div x-show="open" x-collapse class="divide-y divide-gray-100 dark:divide-white/5">
                        @foreach($letterTpl->versions as $i => $ver)
                        <div class="px-4 py-3 flex items-center justify-between gap-3">
                            <div>
                                <p class="text-xs font-semibold text-gray-700 dark:text-gray-300">Version {{ count($letterTpl->versions) - $i }}</p>
                                <p class="text-[11px] text-gray-400 mt-0.5">{{ \Carbon\Carbon::parse($ver['saved_at'])->diffForHumans() }}</p>
                            </div>
                            <button type="button"
                                    onclick="restoreVersion({{ json_encode($ver) }})"
                                    class="text-xs font-semibold text-blue-600 hover:text-blue-800 dark:text-blue-400 px-2.5 py-1 rounded-lg border border-blue-200 dark:border-blue-700 hover:bg-blue-50 dark:hover:bg-blue-900/20 transition-colors">
                                Restore
                            </button>
                        </div>
                        @endforeach
                    </div>
                </div>
                @endif
            </div>

            {{-- ── RIGHT: LIVE PREVIEW ── --}}
            <div class="xl:sticky xl:top-6 space-y-4">

                {{-- PDF Preview with student --}}
                <div class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-200 dark:border-white/8 shadow-sm overflow-hidden">
                    <div class="px-4 py-3 border-b border-gray-100 dark:border-white/6">
                        <p class="text-xs font-bold text-gray-700 dark:text-gray-300 uppercase tracking-wider">PDF Preview with Student</p>
                    </div>
                    <div class="p-4 space-y-3">
                        <p class="text-xs text-gray-400">Select an admitted student to preview the actual PDF with real data.</p>
                        <select id="previewStudent" class="form-input text-sm w-full">
                            <option value="">— Use any admitted student —</option>
                            @foreach(\App\Models\Student::where('school_id', current_school()->id)->whereIn('admission_status',['admitted','documents_uploaded','form_completed'])->orderBy('full_name')->limit(50)->get() as $ps)
                            <option value="{{ $ps->id }}">{{ $ps->full_name }} · {{ $ps->index_number }}</option>
                            @endforeach
                        </select>
                        <button type="button" onclick="openPdfPreview()"
                                class="w-full inline-flex items-center justify-center gap-2 px-4 py-2 rounded-xl text-sm font-semibold bg-blue-600 hover:bg-blue-700 text-white transition-colors">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                            Open PDF Preview
                        </button>
                    </div>
                </div>

                {{-- Live preview panel --}}
                <div class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-200 dark:border-white/8 shadow-sm overflow-hidden">
                    <div class="px-4 py-3 border-b border-gray-100 dark:border-white/6 flex items-center justify-between">
                        <p class="text-xs font-bold text-gray-700 dark:text-gray-300 uppercase tracking-wider">Live Preview</p>
                        <span class="text-[10px] text-gray-400 italic">Sample values</span>
                    </div>
                    <div class="p-4">
                        <div id="livePreview"
                             class="bg-white dark:bg-slate-800 dark:border-white/10 dark:text-gray-200"
                             style="border:1px solid #e5e7eb;border-radius:8px;padding:20px 24px;font-family:Georgia,serif;font-size:11px;color:#111;line-height:1.85;min-height:200px;max-height:500px;overflow-y:auto;">
                        </div>
                    </div>
                </div>

                {{-- Note --}}
                <div class="bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-700 rounded-xl px-4 py-3 text-[11px] text-amber-700 dark:text-amber-300 leading-relaxed">
                    <strong>Note:</strong> The school header, logo, reference number, and headmaster signature are always added automatically from your School Profile settings.
                </div>
            </div>
        </div>
    </div>

</div>

<script>
let _admissionSettingsInstance = null;
function admissionSettings() {
    return {
        tab: 'setup',
        toast: { show: false, message: '', type: 'success', _timer: null },
        init() { _admissionSettingsInstance = this; },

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

        async submitLetterForm(event) {
            syncQuill();
            await this.submitForm(event);
        },
    };
}

// ── Quill setup ─────────────────────────────────────────────────────────
let quill = null;
let acOpen = false;
let acSearchStart = -1;

const SAMPLE = {
    '@{{student_name}}':    'JOHN KWAME MENSAH',
    '@{{index_number}}':    '2345678901',
    '@{{programme}}':       'GENERAL SCIENCE',
    '@{{class}}':           'FORM 1A',
    '@{{house}}':           'LINCOLN HOUSE',
    '@{{academic_year}}':   '{{ date("Y") . "/" . (date("Y")+1) }}',
    '@{{school_name}}':     @json(strtoupper(current_school()->name ?? 'YOUR SCHOOL')),
    '@{{headmaster_name}}': @json(strtoupper(current_school()->headmaster_name ?? 'HEADMASTER/HEADMISTRESS')),
    '@{{ref}}':             'SHS/AD42/05/{{ date("y") }}',
    '@{{admission_date}}':  '{{ strtoupper(now()->format("F d, Y")) }}',
};

document.addEventListener('DOMContentLoaded', function () {
    const editorEl = document.getElementById('quillEditor');
    if (!editorEl) return;

    // Load Quill from CDN then init
    const script = document.createElement('script');
    script.src = 'https://cdn.quilljs.com/1.3.7/quill.min.js';
    script.onload = initQuill;
    document.head.appendChild(script);
});

function initQuill() {
    quill = new Quill('#quillEditor', {
        theme: 'snow',
        modules: {
            toolbar: [
                ['bold', 'italic', 'underline'],
                [{ 'list': 'ordered' }, { 'list': 'bullet' }],
                ['clean'],
            ],
        },
        placeholder: 'Write your letter body here…',
    });

    // Load initial content
    const initial = document.getElementById('bodyHidden').value;
    if (initial) quill.clipboard.dangerouslyPasteHTML(initial);

    quill.on('text-change', function () {
        syncQuill();
        updatePreview();
        updateWordCount();
        checkAutocomplete();
    });

    quill.on('selection-change', function (range) {
        if (!range) hideAc();
    });

    // Close autocomplete on click outside
    document.addEventListener('click', function (e) {
        if (!e.target.closest('#acDropdown') && !e.target.closest('#quillEditor')) hideAc();
    });

    updatePreview();
    updateWordCount();
}

function syncQuill() {
    if (!quill) return;
    document.getElementById('bodyHidden').value = quill.root.innerHTML;
}

// ── Placeholder insert ───────────────────────────────────────────────────
function quillInsert(tag) {
    if (!quill) return;
    const range = quill.getSelection(true);
    quill.insertText(range ? range.index : quill.getLength(), tag, 'user');
    if (range) quill.setSelection(range.index + tag.length);
}

function insertSection(html) {
    if (!quill) return;
    const range = quill.getSelection(true);
    const pos = range ? range.index : quill.getLength();
    quill.clipboard.dangerouslyPasteHTML(pos, html);
    quill.setSelection(pos + quill.getText(pos).length + 10);
    syncQuill(); updatePreview();
}

// ── Autocomplete ─────────────────────────────────────────────────────────
function checkAutocomplete() {
    if (!quill) return;
    const sel = quill.getSelection();
    if (!sel) return;
    const text = quill.getText(0, sel.index);
    const lastTwo = text.slice(-2);
    if (lastTwo === '{' + '{') {
        acSearchStart = sel.index - 2;
        showAc(sel.index);
    } else if (acOpen) {
        const openIdx = text.lastIndexOf('{' + '{');
        if (openIdx >= 0) {
            const typed = text.slice(openIdx + 2).toLowerCase();
            filterAc(typed);
        } else {
            hideAc();
        }
    }
}

function showAc(pos) {
    const dd = document.getElementById('acDropdown');
    if (!dd) return;
    filterAc('');
    // position near cursor
    try {
        const bounds = quill.getBounds(pos);
        dd.style.top  = (bounds.bottom + 4) + 'px';
        dd.style.left = bounds.left + 'px';
    } catch(e) {}
    dd.classList.remove('hidden');
    acOpen = true;
}

function filterAc(query) {
    const dd = document.getElementById('acDropdown');
    if (!dd) return;
    dd.querySelectorAll('button').forEach(btn => {
        btn.style.display = btn.textContent.toLowerCase().includes(query) ? '' : 'none';
    });
}

function hideAc() {
    const dd = document.getElementById('acDropdown');
    if (dd) dd.classList.add('hidden');
    acOpen = false;
    acSearchStart = -1;
}

function acSelect(tag) {
    if (!quill) return;
    const sel = quill.getSelection();
    if (!sel) { hideAc(); return; }
    const text = quill.getText(0, sel.index);
    const openIdx = text.lastIndexOf('{' + '{');
    if (openIdx >= 0) {
        quill.deleteText(openIdx, sel.index - openIdx);
        quill.insertText(openIdx, tag, 'user');
        quill.setSelection(openIdx + tag.length);
    }
    hideAc();
    syncQuill(); updatePreview();
}

// ── Border toggle ────────────────────────────────────────────────────────
function toggleBorder() {
    const input = document.getElementById('showBorderInput');
    const btn   = document.getElementById('borderToggleBtn');
    const thumb = document.getElementById('borderToggleThumb');
    const isOn  = input.value === '1';
    const newVal = isOn ? '0' : '1';
    input.value = newVal;
    if (newVal === '1') {
        btn.classList.replace('bg-gray-200', 'bg-emerald-600');
        btn.classList.remove('dark:bg-gray-700');
        thumb.classList.replace('translate-x-0.5', 'translate-x-5');
    } else {
        btn.classList.replace('bg-emerald-600', 'bg-gray-200');
        btn.classList.add('dark:bg-gray-700');
        thumb.classList.replace('translate-x-5', 'translate-x-0.5');
    }
    updatePreview();
}

// helper: look up a sample value by placeholder name
function s(key) { return SAMPLE['{' + '{' + key + '}' + '}'] || ''; }

// ── Live preview ─────────────────────────────────────────────────────────
function updatePreview() {
    const pane = document.getElementById('livePreview');
    if (!pane) return;
    const body       = document.getElementById('bodyHidden')?.value || '';
    const salutation = document.getElementById('salutationInput')?.value || '';
    const closing    = document.getElementById('closingInput')?.value || '';

    let rendered = body;
    Object.entries(SAMPLE).forEach(([k, v]) => {
        rendered = rendered.split(k).join(`<span style="background:#ede9fe;color:#6d28d9;border-radius:3px;padding:0 2px;">${v}</span>`);
    });

    const showBorder = document.getElementById('showBorderInput')?.value === '1';
    const borderStyle = showBorder
        ? 'outline:2.5pt solid #1a3a6b;box-shadow:inset 0 0 0 1pt #1a3a6b;padding:14px;'
        : '';

    pane.innerHTML = `<div style="${borderStyle}">
        <div style="text-align:center;font-weight:bold;font-size:14px;text-transform:uppercase;margin-bottom:4px;">${s('school_name')}</div>
        <hr style="border:none;border-top:1px solid #333;margin:6px 0 10px;">
        <div style="margin-bottom:8px;font-size:11px;">${salutation}</div>
        <div style="font-weight:bold;text-decoration:underline;text-align:center;font-size:11px;text-transform:uppercase;margin-bottom:10px;">
            OFFER OF ADMISSION INTO ${s('school_name')}<br>${s('academic_year')} ACADEMIC YEAR
        </div>
        <div style="font-size:11px;line-height:1.8;">${rendered}</div>
        <div style="margin-top:12px;font-size:11px;">${closing}</div>
        <div style="margin-top:16px;font-size:11px;">
            <div style="margin-bottom:6px;">Yours faithfully,</div>
            <div style="border-top:1px solid #333;width:40mm;margin:2px 0;"></div>
            <div style="font-weight:bold;font-size:10px;">${s('headmaster_name')}</div>
            <div style="font-size:10px;color:#555;">Headmaster/Headmistress</div>
        </div>
    </div>`;
}

// ── Word count ───────────────────────────────────────────────────────────
function updateWordCount() {
    const text   = quill ? quill.getText().trim() : '';
    const words  = text ? text.split(/\s+/).filter(Boolean).length : 0;
    const chars  = text.length;
    const badge  = document.getElementById('wordCountBadge');
    const inline = document.getElementById('wordCount');
    const msg = `${words} words · ${chars} characters`;
    if (badge)  badge.textContent = msg;
    if (inline) inline.textContent = msg;
}

// ── Reset / Restore ──────────────────────────────────────────────────────
function resetToDefault() {
    _showModal({ title: 'Reset to default?', text: 'Your current letter content will be lost.', confirmText: 'Yes, reset', danger: true })
    .then(ok => {
        if (!ok) return;
        const def = @json(\App\Services\AdmissionLetterService::defaultBody());
        document.getElementById('bodyHidden').value = def;
        if (quill) { quill.root.innerHTML = ''; quill.clipboard.dangerouslyPasteHTML(def); }
        updatePreview(); updateWordCount();
    });
}

function restoreVersion(ver) {
    _showModal({ title: 'Restore this version?', text: 'Your current content will be replaced.', confirmText: 'Yes, restore' })
    .then(ok => {
        if (!ok) return;
        document.getElementById('bodyHidden').value = ver.body;
        if (quill) { quill.root.innerHTML = ''; quill.clipboard.dangerouslyPasteHTML(ver.body); }
        if (ver.salutation) document.getElementById('salutationInput').value = ver.salutation;
        if (ver.closing)    document.getElementById('closingInput').value    = ver.closing;
        updatePreview(); updateWordCount();
    });
}

// ── PDF preview with student ─────────────────────────────────────────────
function openPdfPreview() {
    const sel = document.getElementById('previewStudent');
    const id  = sel?.value;
    const base = '{{ route("admin.settings.letter.preview") }}';
    window.open(id ? base + '/' + id : base, '_blank');
}

// ── Letter form submit (sync Quill first) ─────────────────────────────────
async function submitLetterForm(event) {
    syncQuill();
    if (_admissionSettingsInstance) await _admissionSettingsInstance.submitForm(event);
}

function deleteDocType(id, btn) {
    _showModal({ title: 'Delete document type?', text: 'This cannot be undone.', confirmText: 'Delete', danger: true })
    .then(ok => {
        if (!ok) return;
        btn.disabled = true;
        fetch('/admin/settings/document-types/' + id, {
            method: 'DELETE',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                'Accept': 'application/json',
            }
        })
        .then(r => r.json())
        .then(d => {
            if (d.success) btn.closest('form').remove();
            else { _alertModal('Error', d.message || 'Could not delete.'); btn.disabled = false; }
        })
        .catch(() => { _alertModal('Error', 'An error occurred.'); btn.disabled = false; });
    });
}
</script>
@endsection
