@extends('layouts.app')
@section('page_title', 'Add Staff Member')

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/tom-select@2.4.3/dist/css/tom-select.css" rel="stylesheet">
<link href="/vendor/cropperjs/cropper.min.css" rel="stylesheet">
<style>
/* Tailwind CDN preflight zeros border-width on *; restore Cropper.js dashed guides */
.cropper-dashed { border-style: dashed !important; }
.ts-wrapper.multi .ts-control { gap: 4px; padding: 6px 10px; min-height: 42px; border-radius: 0.5rem; border-color: rgb(209 213 219); background: white; box-shadow: none; }
.ts-wrapper.multi .ts-control:focus-within { border-color: rgb(99 102 241); outline: none; box-shadow: 0 0 0 1px rgb(99 102 241 / .3); }
.ts-wrapper.multi .ts-control .item { background: rgb(237 233 254); color: rgb(109 40 217); border: 1px solid rgb(196 181 253); border-radius: 6px; font-size: 0.75rem; font-weight: 500; padding: 2px 6px; display: flex; align-items: center; gap: 4px; }
.ts-wrapper.multi .ts-control .item .remove { color: rgb(109 40 217); opacity: .6; font-size: 14px; line-height: 1; margin-left: 2px; }
.ts-wrapper.multi .ts-control .item .remove:hover { opacity: 1; }
.ts-wrapper.multi .ts-control input { font-size: 0.875rem; color: rgb(17 24 39); }
.ts-dropdown { border-radius: 0.5rem; border-color: rgb(229 231 235); box-shadow: 0 4px 16px rgb(0 0 0 / .08); font-size: 0.875rem; }
.ts-dropdown .ts-dropdown-content .option { padding: 8px 12px; color: rgb(55 65 81); }
.ts-dropdown .ts-dropdown-content .option:hover, .ts-dropdown .ts-dropdown-content .option.active { background: rgb(237 233 254); color: rgb(109 40 217); }
.ts-dropdown .ts-dropdown-content .option.selected { background: rgb(245 243 255); color: rgb(109 40 217); font-weight: 500; }
/* Dark mode */
.dark .ts-wrapper.multi .ts-control { background: rgb(30 41 59); border-color: rgba(255,255,255,.1); }
.dark .ts-wrapper.multi .ts-control:focus-within { border-color: rgb(139 92 246); }
.dark .ts-wrapper.multi .ts-control .item { background: rgba(139,92,246,.15); color: rgb(196 181 253); border-color: rgba(139,92,246,.3); }
.dark .ts-wrapper.multi .ts-control .item .remove { color: rgb(196 181 253); }
.dark .ts-wrapper.multi .ts-control input { color: rgb(243 244 246); }
.dark .ts-wrapper.multi .ts-control input::placeholder { color: rgb(156 163 175); }
.dark .ts-dropdown { background: rgb(30 41 59); border-color: rgba(255,255,255,.1); }
.dark .ts-dropdown .ts-dropdown-content .option { color: rgb(209 213 219); }
.dark .ts-dropdown .ts-dropdown-content .option:hover, .dark .ts-dropdown .ts-dropdown-content .option.active { background: rgba(139,92,246,.2); color: rgb(196 181 253); }
/* Crop toolbar buttons */
.crop-btn { display:inline-flex; align-items:center; gap:4px; padding:6px 10px; border-radius:8px; border:1px solid #e5e7eb; background:#fff; cursor:pointer; color:#374151; font-size:11.5px; font-weight:500; line-height:1; transition:all .15s; }
.crop-btn:hover { border-color:#059669; color:#059669; background:#ecfdf5; }
.dark .crop-btn { background:#334155; border-color:rgba(255,255,255,.12); color:rgba(255,255,255,.7); }
.dark .crop-btn:hover { border-color:#34d399; color:#34d399; background:rgba(52,211,153,.1); }
</style>
@endpush

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/tom-select@2.4.3/dist/js/tom-select.complete.min.js"></script>
<script src="/vendor/cropperjs/cropper.min.js"></script>
@endpush

@section('breadcrumb')
    <a href="{{ route('admin.staff.index') }}" class="hover:text-primary-600">Staff</a>
    <span class="mx-2 text-gray-400">/</span>
    <span class="text-gray-700 dark:text-gray-300">Add Staff Member</span>
@endsection

@section('content')
<div x-data="staffForm()" class="max-w-6xl">

    {{-- Page header --}}
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Add Staff Member</h1>
        <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">Complete the sections below to register a new staff member.</p>
    </div>

    {{-- Validation error banner --}}
    @if($errors->any())
    <div class="mb-6 rounded-2xl bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-700 px-5 py-4 flex gap-3">
        <div class="w-8 h-8 rounded-full bg-red-100 dark:bg-red-500/20 flex items-center justify-center flex-shrink-0 mt-0.5">
            <svg class="w-4 h-4 text-red-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        </div>
        <div>
            <p class="text-sm font-semibold text-red-700 dark:text-red-400">Please fix the following errors</p>
            <ul class="mt-1 space-y-0.5">
                @foreach($errors->all() as $error)
                <li class="text-xs text-red-600 dark:text-red-400 flex items-center gap-1.5">
                    <span class="w-1 h-1 rounded-full bg-red-400 flex-shrink-0"></span>{{ $error }}
                </li>
                @endforeach
            </ul>
        </div>
    </div>
    @endif

    <div class="flex flex-col lg:flex-row gap-6 items-start" style="align-items:flex-start">

        {{-- ── LEFT SIDEBAR: Step tracker + live preview ── --}}
        <div class="w-full lg:w-64 lg:sticky lg:top-6 flex-shrink-0 space-y-4 self-start" style="align-self:flex-start">

            {{-- Step tracker --}}
            <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-200/70 dark:border-white/8 shadow-sm p-4">
                <p class="text-[10px] font-bold text-gray-400 dark:text-gray-500 uppercase tracking-widest mb-4">Progress</p>
                <ol class="space-y-0">
                    @php
                        $steps = [
                            ['Personal Info',        'bg-primary-100 text-primary-600 dark:bg-primary-500/20 dark:text-primary-400', 'section-personal'],
                            ['Employment',           'bg-blue-100 text-blue-600 dark:bg-blue-500/20 dark:text-blue-400',             'section-employment'],
                            ['Account & Role',       'bg-violet-100 text-violet-600 dark:bg-violet-500/20 dark:text-violet-400',     'section-account'],
                            ['Teaching Assignments', 'bg-orange-100 text-orange-600 dark:bg-orange-500/20 dark:text-orange-400',     'section-assignments'],
                            ['Passport Photo',       'bg-emerald-100 text-emerald-600 dark:bg-emerald-500/20 dark:text-emerald-400', 'section-photo'],
                        ];
                    @endphp
                    @foreach($steps as $i => [$label, $color, $anchor])
                    <li class="flex gap-3 {{ !$loop->last ? 'pb-5' : '' }} relative">
                        @if(!$loop->last)
                        <div class="absolute left-[15px] top-7 bottom-0 w-px bg-gray-100 dark:bg-white/5"></div>
                        @endif
                        <a href="#{{ $anchor }}"
                           class="w-8 h-8 rounded-full {{ $color }} flex items-center justify-center text-xs font-bold flex-shrink-0 transition-transform hover:scale-110 z-10">
                            {{ $i + 1 }}
                        </a>
                        <div class="pt-1">
                            <p class="text-sm font-medium text-gray-700 dark:text-gray-300 leading-tight">{{ $label }}</p>
                        </div>
                    </li>
                    @endforeach
                </ol>
            </div>

            {{-- Live preview card --}}
            <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-200/70 dark:border-white/8 shadow-sm p-4">
                <p class="text-[10px] font-bold text-gray-400 dark:text-gray-500 uppercase tracking-widest mb-3">Preview</p>
                <div class="flex flex-col items-center text-center gap-2">
                    {{-- Avatar --}}
                    <div class="relative">
                        <div class="w-16 h-16 rounded-2xl bg-primary-100 dark:bg-primary-500/20 overflow-hidden flex items-center justify-center">
                            <template x-if="photoPreview">
                                <img :src="photoPreview" class="w-full h-full object-cover rounded-2xl">
                            </template>
                            <span x-show="!photoPreview"
                                  class="text-xl font-bold text-primary-600 dark:text-primary-400"
                                  x-text="initials || '?'"></span>
                        </div>
                        <div class="absolute -bottom-1 -right-1 w-4 h-4 rounded-full border-2 border-white dark:border-slate-800"
                             :class="email ? 'bg-emerald-400' : 'bg-gray-300 dark:bg-gray-600'"></div>
                    </div>
                    <div>
                        <p class="text-sm font-semibold text-gray-900 dark:text-white leading-tight"
                           x-text="fullName || 'Full Name'"></p>
                        <p class="text-[11px] text-gray-400 dark:text-gray-500 mt-0.5"
                           x-text="roleName || 'No role assigned'"></p>
                    </div>
                    <div class="w-full pt-2 border-t border-gray-100 dark:border-white/5">
                        <p class="text-[10px] text-gray-400 dark:text-gray-500"
                           x-text="email ? 'Account: ' + email : 'No account (no email)'"></p>
                    </div>
                </div>
            </div>

            {{-- Required fields note --}}
            <p class="text-[11px] text-gray-400 dark:text-gray-500 px-1">
                Fields marked <span class="text-red-500">*</span> are required.
            </p>
        </div>

        {{-- ── RIGHT: Form ── --}}
        <form method="POST" action="{{ route('admin.staff.store') }}"
              enctype="multipart/form-data"
              class="flex-1 min-w-0 space-y-4 self-start"
              style="align-self:flex-start">
            @csrf

            {{-- ══ SECTION 1: Personal Info ══ --}}
            <div id="section-personal"
                 class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-200/70 dark:border-white/8 shadow-sm overflow-hidden">
                {{-- Section header --}}
                <div class="flex items-center gap-3 px-6 py-4 border-b border-gray-100 dark:border-white/5 bg-gradient-to-r from-primary-50/60 to-transparent dark:from-primary-500/5 dark:to-transparent">
                    <div class="w-9 h-9 rounded-xl bg-primary-100 dark:bg-primary-500/20 flex items-center justify-center flex-shrink-0">
                        <svg class="w-4.5 h-4.5 w-5 h-5 text-primary-600 dark:text-primary-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                        </svg>
                    </div>
                    <div>
                        <h2 class="text-sm font-bold text-gray-900 dark:text-white">Personal Information</h2>
                        <p class="text-[11px] text-gray-400 dark:text-gray-500">Legal name, contact details and ID</p>
                    </div>
                </div>
                <div class="p-6 grid grid-cols-1 sm:grid-cols-2 gap-x-5 gap-y-4">

                    <div class="sm:col-span-2">
                        <label class="form-label">Staff ID <span class="text-red-500">*</span></label>
                        <input type="text" name="staff_number"
                               value="{{ old('staff_number') }}" required
                               class="form-input w-full @error('staff_number') border-red-400 ring-1 ring-red-300 @enderror"
                               placeholder="e.g. GES/2020/04521 or STF-001">
                        <p class="mt-1 text-[11px] text-gray-400">The school's own unique identifier — GES registered number, payroll ID, etc.</p>
                        @error('staff_number')<p class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
                    </div>

                    <div class="sm:col-span-2">
                        <label class="form-label">Full Name <span class="text-red-500">*</span></label>
                        <input type="text" name="full_name" x-model="fullName"
                               value="{{ old('full_name') }}" required autocomplete="name"
                               class="form-input w-full text-base @error('full_name') border-red-400 ring-1 ring-red-300 @enderror"
                               placeholder="e.g. Kwame Asante Boateng">
                        @error('full_name')
                        <p class="mt-1 text-xs text-red-500 flex items-center gap-1">
                            <svg class="w-3 h-3 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                            {{ $message }}
                        </p>
                        @enderror
                    </div>

                    <div>
                        <label class="form-label">Gender <span class="text-red-500">*</span></label>
                        <select name="gender" required class="form-input w-full @error('gender') border-red-400 @enderror">
                            <option value="" disabled {{ old('gender') ? '' : 'selected' }}>Select gender</option>
                            @foreach(['male'=>'Male','female'=>'Female','other'=>'Other'] as $val=>$lbl)
                            <option value="{{ $val }}" {{ old('gender')===$val?'selected':'' }}>{{ $lbl }}</option>
                            @endforeach
                        </select>
                        @error('gender')<p class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label class="form-label">Date of Birth</label>
                        <input type="date" name="date_of_birth" value="{{ old('date_of_birth') }}"
                               class="form-input w-full @error('date_of_birth') border-red-400 @enderror">
                        @error('date_of_birth')<p class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label class="form-label">Phone Number <span class="text-red-500">*</span></label>
                        <div class="relative">
                            <span class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm select-none">🇬🇭</span>
                            <input type="tel" name="phone_number" data-phone value="{{ old('phone_number') }}" required
                                   class="form-input w-full pl-9 @error('phone_number') border-red-400 @enderror"
                                   placeholder="0244 000 000">
                        </div>
                        @error('phone_number')<p class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label class="form-label">Ghana Card No.</label>
                        <input type="text" name="ghana_card_number" value="{{ old('ghana_card_number') }}"
                               class="form-input w-full font-mono tracking-wider"
                               placeholder="GHA-000000000-0">
                    </div>

                    <div>
                        <label class="form-label">Emergency Contact Phone</label>
                        <input type="tel" name="emergency_contact_phone" data-phone value="{{ old('emergency_contact_phone') }}"
                               class="form-input w-full" placeholder="0244 000 000">
                    </div>

                    <div class="sm:col-span-2">
                        <label class="form-label">Residential Address</label>
                        <textarea name="address" rows="2"
                                  class="form-input w-full resize-none"
                                  placeholder="Street, Town, Region…">{{ old('address') }}</textarea>
                    </div>

                </div>
            </div>

            {{-- ══ SECTION 2: Employment ══ --}}
            <div id="section-employment"
                 class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-200/70 dark:border-white/8 shadow-sm overflow-hidden">
                <div class="flex items-center gap-3 px-6 py-4 border-b border-gray-100 dark:border-white/5 bg-gradient-to-r from-blue-50/60 to-transparent dark:from-blue-500/5 dark:to-transparent">
                    <div class="w-9 h-9 rounded-xl bg-blue-100 dark:bg-blue-500/20 flex items-center justify-center flex-shrink-0">
                        <svg class="w-5 h-5 text-blue-600 dark:text-blue-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                        </svg>
                    </div>
                    <div>
                        <h2 class="text-sm font-bold text-gray-900 dark:text-white">Employment Details</h2>
                        <p class="text-[11px] text-gray-400 dark:text-gray-500">Role type, department and class assignment</p>
                    </div>
                </div>
                <div class="p-6 grid grid-cols-1 sm:grid-cols-2 gap-x-5 gap-y-4">

                    <div>
                        <label class="form-label">Employment Type <span class="text-red-500">*</span></label>
                        <div class="grid grid-cols-2 gap-2 mt-1">
                            <label class="relative cursor-pointer">
                                <input type="radio" name="employment_type" value="teaching"
                                       x-model="employmentType"
                                       class="sr-only peer">
                                <div class="flex items-center gap-2 px-3 py-2.5 rounded-xl border border-gray-200 dark:border-white/10 text-sm
                                            peer-checked:border-blue-400 peer-checked:bg-blue-50 dark:peer-checked:border-blue-500 dark:peer-checked:bg-blue-500/10
                                            hover:border-gray-300 dark:hover:border-white/20 transition-colors">
                                    <svg class="w-4 h-4 text-blue-500 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253"/></svg>
                                    <span class="font-medium text-gray-800 dark:text-gray-200">Teaching</span>
                                </div>
                            </label>
                            <label class="relative cursor-pointer">
                                <input type="radio" name="employment_type" value="non-teaching"
                                       x-model="employmentType"
                                       class="sr-only peer">
                                <div class="flex items-center gap-2 px-3 py-2.5 rounded-xl border border-gray-200 dark:border-white/10 text-sm
                                            peer-checked:border-violet-400 peer-checked:bg-violet-50 dark:peer-checked:border-violet-500 dark:peer-checked:bg-violet-500/10
                                            hover:border-gray-300 dark:hover:border-white/20 transition-colors">
                                    <svg class="w-4 h-4 text-violet-500 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5"/></svg>
                                    <span class="font-medium text-gray-800 dark:text-gray-200">Non-Teaching</span>
                                </div>
                            </label>
                        </div>
                        @error('employment_type')<p class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label class="form-label">Joining Date</label>
                        <input type="date" name="joining_date" value="{{ old('joining_date') }}"
                               class="form-input w-full">
                    </div>

                    <div>
                        <label class="form-label">Status</label>
                        <div class="grid grid-cols-2 gap-2 mt-1">
                            <label class="relative cursor-pointer">
                                <input type="radio" name="status" value="active"
                                       {{ old('status', 'active') === 'active' ? 'checked' : '' }}
                                       class="sr-only peer">
                                <div class="flex items-center gap-2 px-3 py-2.5 rounded-xl border border-gray-200 dark:border-white/10 text-sm
                                            peer-checked:border-emerald-400 peer-checked:bg-emerald-50 dark:peer-checked:border-emerald-500 dark:peer-checked:bg-emerald-500/10
                                            hover:border-gray-300 dark:hover:border-white/20 transition-colors">
                                    <span class="w-2 h-2 rounded-full bg-emerald-500 flex-shrink-0"></span>
                                    <span class="font-medium text-gray-800 dark:text-gray-200">Active</span>
                                </div>
                            </label>
                            <label class="relative cursor-pointer">
                                <input type="radio" name="status" value="inactive"
                                       {{ old('status') === 'inactive' ? 'checked' : '' }}
                                       class="sr-only peer">
                                <div class="flex items-center gap-2 px-3 py-2.5 rounded-xl border border-gray-200 dark:border-white/10 text-sm
                                            peer-checked:border-gray-400 peer-checked:bg-gray-50 dark:peer-checked:border-gray-500 dark:peer-checked:bg-gray-500/10
                                            hover:border-gray-300 dark:hover:border-white/20 transition-colors">
                                    <span class="w-2 h-2 rounded-full bg-gray-400 flex-shrink-0"></span>
                                    <span class="font-medium text-gray-800 dark:text-gray-200">Inactive</span>
                                </div>
                            </label>
                        </div>
                    </div>

                    <div>
                        <label class="form-label">Department</label>
                        <select name="department_id" class="form-input w-full">
                            <option value="">— Not assigned —</option>
                            @foreach($departments as $dept)
                            <option value="{{ $dept->id }}" {{ old('department_id') == $dept->id ? 'selected' : '' }}>
                                {{ $dept->name }}
                            </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="form-label">Specialization</label>
                        <input type="text" name="specialization" value="{{ old('specialization') }}"
                               class="form-input w-full" placeholder="e.g. Mathematics, Sciences">
                    </div>

                    <div>
                        <label class="form-label">Assigned Class</label>
                        <select name="class_id" class="form-input w-full">
                            <option value="">None</option>
                            @foreach($classes as $class)
                            <option value="{{ $class->id }}" {{ old('class_id') == $class->id ? 'selected' : '' }}>
                                {{ $class->name }}
                            </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="form-label">Assigned House</label>
                        <select name="house_id" class="form-input w-full">
                            <option value="">None</option>
                            @foreach($houses as $house)
                            <option value="{{ $house->id }}" {{ old('house_id') == $house->id ? 'selected' : '' }}>
                                {{ $house->name }} ({{ $house->gender }})
                            </option>
                            @endforeach
                        </select>
                    </div>

                </div>
            </div>

            {{-- ══ SECTION 3: Account & Role ══ --}}
            <div id="section-account"
                 class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-200/70 dark:border-white/8 shadow-sm overflow-hidden">
                <div class="flex items-center gap-3 px-6 py-4 border-b border-gray-100 dark:border-white/5 bg-gradient-to-r from-violet-50/60 to-transparent dark:from-violet-500/5 dark:to-transparent">
                    <div class="w-9 h-9 rounded-xl bg-violet-100 dark:bg-violet-500/20 flex items-center justify-center flex-shrink-0">
                        <svg class="w-5 h-5 text-violet-600 dark:text-violet-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/>
                        </svg>
                    </div>
                    <div>
                        <h2 class="text-sm font-bold text-gray-900 dark:text-white">Account & Role</h2>
                        <p class="text-[11px] text-gray-400 dark:text-gray-500">System login and permission level</p>
                    </div>
                </div>
                <div class="p-6 space-y-4">

                    <div>
                        <label class="form-label">
                            Email Address
                            <span class="ml-1 text-[10px] font-normal text-gray-400 dark:text-gray-500 normal-case tracking-normal">creates login account</span>
                        </label>
                        <div class="relative">
                            <svg class="w-4 h-4 text-gray-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                            <input type="email" name="email" x-model="email"
                                   value="{{ old('email') }}"
                                   class="form-input w-full pl-9 @error('email') border-red-400 @enderror"
                                   placeholder="staff@school.edu.gh">
                        </div>
                        @error('email')<p class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
                        <div x-show="email && username" style="display:none"
                             class="mt-2 flex items-center gap-1.5 text-[11px] text-gray-400 dark:text-gray-500">
                            <svg class="w-3 h-3 flex-shrink-0 text-emerald-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                            Username will be:
                            <span class="font-mono font-semibold text-primary-600 dark:text-primary-400" x-text="username + '_NNNN'"></span>
                            <span class="italic text-gray-300 dark:text-gray-600">(server assigns number)</span>
                        </div>
                    </div>

                    <div>
                        <label class="form-label">
                            System Roles
                            <span class="ml-1 text-[10px] font-normal text-gray-400 dark:text-gray-500 normal-case tracking-normal">requires email · select all that apply</span>
                        </label>
                        <select name="roles[]" multiple x-ref="rolesSelect" class="w-full mt-1">
                            @foreach($roles as $r)
                            <option value="{{ $r->name }}"
                                    {{ in_array($r->name, old('roles', [])) ? 'selected' : '' }}>
                                {{ ucwords(str_replace('_', ' ', $r->name)) }}
                            </option>
                            @endforeach
                        </select>
                        <p class="mt-2 text-[11px] text-gray-400 dark:text-gray-500">Controls what this staff member can see and do in the system.</p>
                        @error('roles')<p class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
                    </div>

                    {{-- Password notice --}}
                    <div class="flex items-start gap-3 rounded-xl bg-amber-50 dark:bg-amber-500/10 border border-amber-200 dark:border-amber-500/20 px-4 py-3">
                        <svg class="w-4 h-4 text-amber-500 flex-shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                        <p class="text-xs text-amber-700 dark:text-amber-400 leading-relaxed">
                            A secure random password is generated automatically. It will be displayed <strong>once</strong> after saving — copy it immediately.
                        </p>
                    </div>

                </div>
            </div>

            {{-- ══ SECTION 4: Coordinated Subjects (coordinator role only) ══ --}}
            @include('admin.staff._coord_subjects', [
                '_employmentType'        => 'teaching',
                '_existingCoordSubjects' => collect(),
            ])

            {{-- ══ SECTION 5: Teaching Assignments ══ --}}
            @include('admin.staff._assignments', ['_employmentType' => old('employment_type', '')])

            {{-- ══ SECTION 5: Photo ══ --}}
            <div id="section-photo"
                 class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-200/70 dark:border-white/8 shadow-sm overflow-hidden">
                <div class="flex items-center gap-3 px-6 py-4 border-b border-gray-100 dark:border-white/5 bg-gradient-to-r from-emerald-50/60 to-transparent dark:from-emerald-500/5 dark:to-transparent">
                    <div class="w-9 h-9 rounded-xl bg-emerald-100 dark:bg-emerald-500/20 flex items-center justify-center flex-shrink-0">
                        <svg class="w-5 h-5 text-emerald-600 dark:text-emerald-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                        </svg>
                    </div>
                    <div>
                        <h2 class="text-sm font-bold text-gray-900 dark:text-white">Passport Photo</h2>
                        <p class="text-[11px] text-gray-400 dark:text-gray-500">Optional — JPG or PNG, max 2 MB</p>
                    </div>
                </div>
                <div class="p-6">
                    <div class="flex flex-col sm:flex-row items-center gap-6">

                        {{-- Preview circle --}}
                        <div class="flex-shrink-0 flex flex-col items-center gap-2">
                            <div class="w-28 h-28 rounded-2xl border-2 border-dashed border-gray-200 dark:border-white/10 overflow-hidden flex items-center justify-center bg-gray-50 dark:bg-white/5 transition-all"
                                 :class="photoPreview ? 'border-emerald-300 dark:border-emerald-500/40' : ''">
                                <svg x-show="!photoPreview" class="w-10 h-10 text-gray-200 dark:text-gray-700" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                                </svg>
                                <template x-if="photoPreview">
                                    <img :src="photoPreview" class="w-full h-full object-cover">
                                </template>
                            </div>
                            <button x-show="photoPreview" x-cloak type="button"
                                    @click="photoPreview = null; clearCrop(); $refs.photoInput.value = ''"
                                    class="text-[11px] text-red-500 hover:text-red-700 transition-colors flex items-center gap-1">
                                <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                Remove
                            </button>
                        </div>

                        {{-- Drop / click zone --}}
                        <div class="flex-1 w-full">
                            <input type="file" name="photo" accept="image/*"
                                   x-ref="photoInput"
                                   @change="previewPhoto($event)"
                                   class="hidden">
                            <div @click="$refs.photoInput.click()"
                                 @dragover.prevent="dragging = true"
                                 @dragleave.prevent="dragging = false"
                                 @drop.prevent="handleDrop($event)"
                                 :class="dragging ? 'border-primary-400 bg-primary-50 dark:bg-primary-500/10' : 'border-gray-200 dark:border-white/10 hover:border-gray-300 dark:hover:border-white/20'"
                                 class="flex flex-col items-center justify-center w-full h-32 rounded-xl border-2 border-dashed cursor-pointer transition-colors bg-gray-50 dark:bg-white/[0.02]">
                                <svg class="w-8 h-8 text-gray-300 dark:text-gray-600 mb-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"/>
                                </svg>
                                <p class="text-sm text-gray-500 dark:text-gray-400">
                                    <span class="font-semibold text-primary-600 dark:text-primary-400">Click to upload</span> or drag and drop
                                </p>
                                <p class="text-xs text-gray-400 dark:text-gray-500 mt-0.5">PNG or JPG up to 2MB</p>
                            </div>
                            @error('photo')<p class="mt-2 text-xs text-red-500">{{ $message }}</p>@enderror
                        </div>

                    </div>
                </div>
            </div>

            {{-- ══ Action buttons ══ --}}
            <div class="flex items-center justify-between pt-2 pb-6">
                <a href="{{ route('admin.staff.index') }}"
                   class="btn-secondary inline-flex items-center gap-2">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                    Cancel
                </a>
                <button type="submit"
                        class="btn-primary inline-flex items-center gap-2 px-6">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    Save Staff Member
                </button>
            </div>

        </form>
    </div>

    {{-- ── Photo Crop Modal ── --}}
    {{-- visibility:hidden keeps the img in the layout tree (real offsetWidth) so
         Cropper.js can measure it without any timing tricks.
         x-show / display:none collapses dimensions to 0 and breaks Cropper. --}}
    <div @keydown.escape.window="closeCropModal()"
         style="position:fixed;inset:0;z-index:9999;opacity:0;visibility:hidden;pointer-events:none;transition:opacity .15s,visibility .15s"
         :style="cropModalOpen
             ? {opacity:'1',visibility:'visible',pointerEvents:'auto'}
             : {opacity:'0',visibility:'hidden',pointerEvents:'none'}">

        {{-- backdrop --}}
        <div style="position:absolute;inset:0;background:rgba(0,0,0,0.75)" @click="closeCropModal()"></div>

        {{-- centering wrapper — always display:flex, unaffected by x-show --}}
        <div style="position:absolute;inset:0;display:flex;align-items:center;justify-content:center;padding:16px;pointer-events:none">

        <div style="border-radius:20px;width:100%;max-width:520px;max-height:90vh;display:flex;flex-direction:column;overflow:hidden;box-shadow:0 32px 96px rgba(0,0,0,0.5);pointer-events:auto"
             class="bg-white dark:bg-slate-800"
             @click.stop>

            {{-- Header --}}
            <div style="display:flex;align-items:center;justify-content:space-between;padding:16px 20px;border-bottom:1px solid #f3f4f6;flex-shrink:0"
                 class="dark:border-white/8">
                <div style="display:flex;align-items:center;gap:10px">
                    <div style="width:36px;height:36px;border-radius:10px;background:#ecfdf5;display:flex;align-items:center;justify-content:center;flex-shrink:0"
                         class="dark:bg-emerald-500/20">
                        <svg style="width:18px;height:18px" fill="none" viewBox="0 0 24 24" stroke="#059669" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"/>
                        </svg>
                    </div>
                    <div>
                        <p style="font-size:14px;font-weight:700;color:#111827;line-height:1.3" class="dark:text-white">Crop Passport Photo</p>
                        <p style="font-size:11px;color:#9ca3af;margin-top:1px">Drag to reposition · scroll to zoom · 1:1 ratio</p>
                    </div>
                </div>
                <button type="button" @click="closeCropModal()"
                        style="width:30px;height:30px;border-radius:8px;border:none;background:#f1f5f9;cursor:pointer;display:flex;align-items:center;justify-content:center;color:#64748b;font-size:20px;line-height:1;flex-shrink:0"
                        class="dark:bg-white/10 dark:text-gray-400">
                    &times;
                </button>
            </div>

            {{-- Error banner (shown when Cropper fails to init) --}}
            <div x-show="cropError"
                 style="padding:8px 16px;background:#fef2f2;color:#dc2626;font-size:11px;border-bottom:1px solid #fecaca;flex-shrink:0"
                 x-text="'⚠ ' + cropError"></div>

            {{-- Crop workspace — fixed 320 px tall so Cropper has layout dimensions --}}
            <div style="background:#0f172a;padding:0;overflow:hidden;flex-shrink:0">
                <div style="height:320px;width:100%;position:relative;overflow:hidden">
                    <img x-ref="cropImageEl" style="display:block;max-width:100%" alt="">
                </div>
            </div>

            {{-- Toolbar --}}
            <div style="padding:10px 16px;display:flex;align-items:center;justify-content:center;gap:5px;border-top:1px solid #f3f4f6;background:#f8fafc;flex-shrink:0"
                 class="dark:bg-slate-900/40 dark:border-white/6">

                <button type="button" @click="rotateCrop(-90)" title="Rotate 90° left" class="crop-btn">
                    <svg style="width:14px;height:14px" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9"/>
                    </svg>
                    ↺&nbsp;90°
                </button>

                <button type="button" @click="rotateCrop(90)" title="Rotate 90° right" class="crop-btn">
                    ↻&nbsp;90°
                    <svg style="width:14px;height:14px;transform:scaleX(-1)" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9"/>
                    </svg>
                </button>

                <span style="width:1px;height:22px;background:#e5e7eb;display:inline-block;margin:0 3px" class="dark:bg-white/10"></span>

                <button type="button" @click="zoomCrop(-0.15)" title="Zoom out" class="crop-btn">
                    <svg style="width:14px;height:14px" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0zM13 10H7"/>
                    </svg>
                </button>

                <button type="button" @click="zoomCrop(0.15)" title="Zoom in" class="crop-btn">
                    <svg style="width:14px;height:14px" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0zM10 7v3m0 0v3m0-3h3m-3 0H7"/>
                    </svg>
                </button>

                <span style="width:1px;height:22px;background:#e5e7eb;display:inline-block;margin:0 3px" class="dark:bg-white/10"></span>

                <button type="button" @click="resetCrop()" title="Reset to original" class="crop-btn">
                    <svg style="width:14px;height:14px" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                    </svg>
                    Reset
                </button>
            </div>

            {{-- Actions --}}
            <div style="padding:14px 20px;display:flex;align-items:center;justify-content:flex-end;gap:10px;border-top:1px solid #e5e7eb;flex-shrink:0"
                 class="dark:border-white/8">
                <button type="button" @click="closeCropModal()" class="btn-secondary">Cancel</button>
                <button type="button" @click="applyCrop()" class="btn-primary inline-flex items-center gap-2">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                    </svg>
                    Crop &amp; Save
                </button>
            </div>
        </div>
        </div>{{-- /centering wrapper --}}
    </div>
</div>

@php
$_oldAssignments = collect(old('assignments', []))->map(fn($a) => [
    'subject_id' => (int)($a['subject_id'] ?? 0),
    'class_id'   => (int)($a['class_id'] ?? 0),
])->filter(fn($a) => $a['subject_id'] && $a['class_id'])->values()->toArray();
$_subjectsData   = $subjects->map(fn($s) => ['id' => (int)$s->id, 'name' => $s->name])->values()->toArray();
$_classesData    = $classes->map(fn($c) => ['id' => (int)$c->id, 'name' => $c->name])->values()->toArray();
$_coordSubjectIds = collect(old('coord_subjects', []))->map(fn($id) => (int)$id)->values()->toArray();
@endphp
<script>
function staffForm() {
    let _cropper      = null;  // closure var — NOT in Alpine reactive data (Proxy would corrupt it)
    let _blobUrl      = null;  // object URL for the crop workspace image — revoked on modal close
    let _previewUrl   = null;  // object URL for the committed preview — revoked only when replaced
    let _croppedFile  = null;  // the File object ready to be sent to the server on submit
    return {
        fullName:       @json(old('full_name', '')),
        email:          @json(old('email', '')),
        selectedRoles:  @json(old('roles', [])),
        employmentType: @json(old('employment_type', '')),
        photoPreview:   null,
        dragging:       false,

        // Crop modal
        cropModalOpen: false,
        cropError:     '',

        // Teaching assignments
        assignments:     @json($_oldAssignments),
        allSubjects:     @json($_subjectsData),
        allClasses:      @json($_classesData),
        coordSubjectIds: @json($_coordSubjectIds),
        newSubjectId: '',
        newClassId:   '',

        get initials() {
            return this.fullName.trim().split(/\s+/).map(w => w[0]?.toUpperCase() ?? '').slice(0, 2).join('');
        },
        get username() {
            if (!this.fullName.trim()) return '';
            // Server appends a numeric sequence; show the slug portion only
            return this.fullName.trim().toLowerCase().replace(/\s+/g, '_').replace(/[^a-z0-9_]/g, '').substring(0, 28);
        },
        get roleName() {
            if (!this.selectedRoles.length) return '';
            return this.selectedRoles.map(r => r.replace(/_/g, ' ').replace(/\b\w/g, c => c.toUpperCase())).join(', ');
        },

        subjectName(id) { return this.allSubjects.find(s => s.id === id)?.name ?? 'Unknown'; },
        className(id)   { return this.allClasses.find(c => c.id === id)?.name ?? 'Unknown'; },

        addAssignment() {
            const sid = parseInt(this.newSubjectId), cid = parseInt(this.newClassId);
            if (!sid || !cid) return;
            if (this.assignments.some(a => a.subject_id === sid && a.class_id === cid)) return;
            this.assignments.push({ subject_id: sid, class_id: cid });
            this.newSubjectId = '';
            this.newClassId   = '';
        },

        init() {
            let ts = new TomSelect(this.$refs.rolesSelect, {
                plugins: ['remove_button'],
                placeholder: 'Select system roles…',
                onChange: () => { this.selectedRoles = ts.getValue(); },
            });
            this.selectedRoles = ts.getValue();

            // ── Submit interceptor ────────────────────────────────────────
            // If the user cropped a photo, send the Blob directly via FormData.
            // This bypasses every browser quirk around programmatic file inputs.
            const form = this.$el.querySelector('form[action*="staff"]');
            if (form && !form._photoHooked) {
                form._photoHooked = true;
                form.addEventListener('submit', async (e) => {
                    if (!_croppedFile) return;  // no crop → let the form submit normally
                    e.preventDefault();

                    const fd = new FormData(form);
                    fd.set('photo', _croppedFile, 'photo.jpg');

                    const btn = form.querySelector('button[type="submit"]');
                    const orig = btn ? btn.innerHTML : null;
                    if (btn) { btn.disabled = true; btn.innerHTML = 'Saving…'; }

                    try {
                        const res = await fetch(form.action, {
                            method: 'POST',
                            body: fd,
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest',
                                'Accept': 'application/json, text/html',
                            },
                            credentials: 'same-origin',
                        });

                        if (res.status === 422) {
                            const data = await res.json().catch(() => ({}));
                            const errs = data.errors ? Object.values(data.errors).flat() : [data.message || 'Validation failed'];
                            alert('Please fix the following:\n\n• ' + errs.join('\n• '));
                            if (btn) { btn.disabled = false; btn.innerHTML = orig; }
                            return;
                        }

                        if (res.redirected || res.ok) {
                            window.location.href = res.url || form.action;
                            return;
                        }

                        throw new Error('HTTP ' + res.status);
                    } catch (err) {
                        console.error('Submit failed:', err);
                        alert('Save failed: ' + (err.message || err));
                        if (btn) { btn.disabled = false; btn.innerHTML = orig; }
                    }
                });
            }
        },

        clearCrop() { _croppedFile = null; },

        previewPhoto(event) {
            const file = event.target.files[0];
            if (!file) { this.photoPreview = null; return; }
            this.openCropModal(file);
        },
        handleDrop(event) {
            this.dragging = false;
            const file = event.dataTransfer.files[0];
            if (!file || !file.type.startsWith('image/')) return;
            this.openCropModal(file);
        },

        // ── Crop helpers ──────────────────────────────────────────
        // _cropper is a closure variable, not Alpine reactive data.
        // The modal stays in the layout tree (visibility:hidden, not display:none)
        // so the img always has real offsetWidth — Cropper measures correctly.
        openCropModal(file) {
            const img = this.$refs.cropImageEl;
            if (!img) return;

            // Tear down any previous session
            if (_cropper) { _cropper.destroy(); _cropper = null; }
            if (_blobUrl) { URL.revokeObjectURL(_blobUrl); _blobUrl = null; }
            this.cropError = '';

            // Guard: library must be loaded
            if (typeof Cropper !== 'function') {
                this.cropError = 'Cropper.js failed to load. Refresh the page.';
                this.cropModalOpen = true;
                return;
            }

            // blob: URL — works in Chrome, Firefox, Edge; no base64 overhead,
            // no CSP/data-URL restrictions that block Chrome's new Image() probe.
            _blobUrl = URL.createObjectURL(file);
            img.src  = _blobUrl;

            const show = () => {
                try {
                    _cropper = new Cropper(img, {
                        aspectRatio: 1,
                        viewMode: 1,
                        dragMode: 'move',
                        autoCropArea: 0.85,
                        guides: true,
                        center: true,
                        highlight: true,
                        cropBoxMovable: true,
                        cropBoxResizable: true,
                        toggleDragModeOnDblclick: false,
                    });
                } catch (err) {
                    this.cropError = err.message || String(err);
                    console.error('[Crop] init failed:', err);
                }
                this.cropModalOpen = true;
            };

            // img.decode() returns a Promise that resolves when pixel data is ready.
            // Falls back to onload for older browsers.
            if (typeof img.decode === 'function') {
                img.decode().then(show).catch(err => {
                    this.cropError = 'Could not decode image: ' + (err.message || String(err));
                    this.cropModalOpen = true;
                });
            } else {
                img.onload = () => { img.onload = null; show(); };
                // In case the browser already decoded it synchronously
                if (img.complete && img.naturalWidth > 0) { img.onload = null; show(); }
            }
        },
        closeCropModal() {
            if (_cropper) { _cropper.destroy(); _cropper = null; }
            if (_blobUrl) { URL.revokeObjectURL(_blobUrl); _blobUrl = null; }
            this.cropModalOpen = false;
            this.cropError     = '';
            if (!this.photoPreview) this.$refs.photoInput.value = '';
        },
        rotateCrop(deg)  { if (_cropper) _cropper.rotate(deg); },
        zoomCrop(ratio)  { if (_cropper) _cropper.zoom(ratio); },
        resetCrop()      { if (_cropper) _cropper.reset(); },
        applyCrop() {
            if (!_cropper) return;
            const canvas = _cropper.getCroppedCanvas({ width: 400, height: 400, imageSmoothingQuality: 'high' });
            if (!canvas) { this.cropError = 'Could not generate cropped canvas.'; return; }
            canvas.toBlob(blob => {
                if (!blob) { this.cropError = 'Could not extract image data. Try a different file.'; return; }
                // Stash the File for the submit interceptor — that's the only path that actually reaches the server reliably.
                _croppedFile = new File([blob], 'photo.jpg', { type: 'image/jpeg' });
                if (_previewUrl) URL.revokeObjectURL(_previewUrl);
                _previewUrl = URL.createObjectURL(blob);
                this.photoPreview = _previewUrl;
                this.closeCropModal();
            }, 'image/jpeg', 0.92);
        },
    };
}
</script>
@include('partials.phone-check')
@endsection
