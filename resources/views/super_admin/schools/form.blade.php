@extends('layouts.app')
@section('page_title', isset($school) ? 'Edit School' : 'Add School')

@section('breadcrumb')
    <span class="text-gray-400">Super Admin</span>
    <span class="mx-2 text-gray-400">/</span>
    <a href="{{ route('super_admin.schools.index') }}" class="hover:text-primary-600">Schools</a>
    <span class="mx-2 text-gray-400">/</span>
    <span class="text-gray-700 dark:text-gray-300">{{ isset($school) ? 'Edit' : 'Add School' }}</span>
@endsection

@section('content')
<div class="max-w-3xl space-y-5" x-data="schoolForm()">

    <div>
        <h1 class="text-xl font-bold text-gray-900 dark:text-white">
            {{ isset($school) ? 'Edit ' . $school->name : 'Add New School' }}
        </h1>
        <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">
            {{ isset($school) ? 'Update school details.' : 'Provision a new school and create its admin account.' }}
        </p>
    </div>

    @if($errors->any())
    <div class="rounded-xl bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-700 px-5 py-4">
        <p class="text-sm font-semibold text-red-700 dark:text-red-400 mb-1">Please fix the following errors</p>
        <ul class="space-y-0.5">
            @foreach($errors->all() as $e)
            <li class="text-xs text-red-600 dark:text-red-400 flex items-center gap-1.5">
                <span class="w-1 h-1 rounded-full bg-red-400 flex-shrink-0"></span>{{ $e }}
            </li>
            @endforeach
        </ul>
    </div>
    @endif

    <form method="POST"
          action="{{ isset($school) ? route('super_admin.schools.update', $school) : route('super_admin.schools.store') }}"
          class="space-y-4">
        @csrf
        @if(isset($school)) @method('PUT') @endif

        {{-- ── Section 1: Identity ── --}}
        <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-200/70 dark:border-white/8 shadow-sm overflow-hidden">
            <div class="flex items-center gap-3 px-6 py-4 border-b border-gray-100 dark:border-white/5 bg-gradient-to-r from-primary-50/60 to-transparent dark:from-primary-500/5">
                <div class="w-9 h-9 rounded-xl bg-primary-100 dark:bg-primary-500/20 flex items-center justify-center flex-shrink-0">
                    <svg class="w-5 h-5 text-primary-600 dark:text-primary-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-2 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                </div>
                <div>
                    <h2 class="text-sm font-bold text-gray-900 dark:text-white">School Identity</h2>
                    <p class="text-[11px] text-gray-400">Name, slug, EMIS code and type</p>
                </div>
            </div>
            <div class="p-6 grid grid-cols-1 sm:grid-cols-2 gap-x-5 gap-y-4">

                <div class="sm:col-span-2">
                    <label class="form-label">School Name <span class="text-red-500">*</span></label>
                    <input type="text" name="name" x-model="name"
                           value="{{ old('name', $school->name ?? '') }}" required
                           class="form-input w-full @error('name') border-red-400 @enderror"
                           placeholder="e.g. Labone Senior High School">
                    @error('name')<p class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label class="form-label">
                        URL Slug <span class="text-red-500">*</span>
                        <span class="ml-1 text-[10px] font-normal text-gray-400 normal-case">lowercase, hyphens only</span>
                    </label>
                    <input type="text" name="slug" x-model="slug"
                           value="{{ old('slug', $school->slug ?? '') }}" required
                           class="form-input w-full font-mono @error('slug') border-red-400 @enderror"
                           placeholder="labone-shs">
                    @error('slug')<p class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
                    <p class="mt-1 text-[11px] text-gray-400" x-show="slug">
                        URL: <span class="font-mono text-primary-600 dark:text-primary-400" x-text="'/admin/...' "></span>
                    </p>
                </div>

                <div>
                    <label class="form-label">EMIS Code</label>
                    <input type="text" name="emis_code"
                           value="{{ old('emis_code', $school->emis_code ?? '') }}"
                           class="form-input w-full font-mono @error('emis_code') border-red-400 @enderror"
                           placeholder="e.g. G010101">
                    @error('emis_code')<p class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label class="form-label">School Gender</label>
                    <select name="school_gender" class="form-input w-full">
                        @foreach(['mixed' => 'Mixed (Co-ed)', 'male' => 'Male Only', 'female' => 'Female Only'] as $val => $lbl)
                        <option value="{{ $val }}" {{ old('school_gender', $school->school_gender ?? 'mixed') === $val ? 'selected' : '' }}>{{ $lbl }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="form-label">Motto</label>
                    <input type="text" name="motto"
                           value="{{ old('motto', $school->motto ?? '') }}"
                           class="form-input w-full" placeholder="e.g. Excellence in Education">
                </div>

                <div>
                    <label class="form-label">Headmaster / Principal Name</label>
                    <input type="text" name="headmaster_name"
                           value="{{ old('headmaster_name', $school->headmaster_name ?? '') }}"
                           class="form-input w-full" placeholder="Full name">
                </div>

            </div>
        </div>

        {{-- ── Section 2: Location ── --}}
        <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-200/70 dark:border-white/8 shadow-sm overflow-hidden">
            <div class="flex items-center gap-3 px-6 py-4 border-b border-gray-100 dark:border-white/5 bg-gradient-to-r from-blue-50/60 to-transparent dark:from-blue-500/5">
                <div class="w-9 h-9 rounded-xl bg-blue-100 dark:bg-blue-500/20 flex items-center justify-center flex-shrink-0">
                    <svg class="w-5 h-5 text-blue-600 dark:text-blue-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                </div>
                <div>
                    <h2 class="text-sm font-bold text-gray-900 dark:text-white">Location &amp; Contact</h2>
                    <p class="text-[11px] text-gray-400">GES region, district, circuit and contact details</p>
                </div>
            </div>
            <div class="p-6 grid grid-cols-1 sm:grid-cols-2 gap-x-5 gap-y-4">

                <div>
                    <label class="form-label">GES Region</label>
                    <input type="text" name="ges_region"
                           value="{{ old('ges_region', $school->ges_region ?? '') }}"
                           class="form-input w-full" placeholder="e.g. Greater Accra Region">
                </div>

                <div>
                    <label class="form-label">GES District</label>
                    <input type="text" name="ges_district"
                           value="{{ old('ges_district', $school->ges_district ?? '') }}"
                           class="form-input w-full" placeholder="e.g. Accra Metro">
                </div>

                <div>
                    <label class="form-label">GES Circuit</label>
                    <input type="text" name="ges_circuit"
                           value="{{ old('ges_circuit', $school->ges_circuit ?? '') }}"
                           class="form-input w-full" placeholder="e.g. Labone Circuit">
                </div>

                <div>
                    <label class="form-label">Phone</label>
                    <input type="tel" name="phone"
                           value="{{ old('phone', $school->phone ?? '') }}"
                           class="form-input w-full" placeholder="0302 000 000">
                </div>

                <div>
                    <label class="form-label">Email</label>
                    <input type="email" name="email"
                           value="{{ old('email', $school->email ?? '') }}"
                           class="form-input w-full" placeholder="info@school.edu.gh">
                </div>

                <div>
                    <label class="form-label">Website</label>
                    <input type="url" name="website"
                           value="{{ old('website', $school->website ?? '') }}"
                           class="form-input w-full" placeholder="https://school.edu.gh">
                </div>

                <div class="sm:col-span-2">
                    <label class="form-label">Address</label>
                    <textarea name="address" rows="2" class="form-input w-full resize-none"
                              placeholder="Street, area, city…">{{ old('address', $school->address ?? '') }}</textarea>
                </div>

            </div>
        </div>

        {{-- ── Section 3: Admin account (create only) ── --}}
        @if(!isset($school))
        <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-200/70 dark:border-white/8 shadow-sm overflow-hidden">
            <div class="flex items-center gap-3 px-6 py-4 border-b border-gray-100 dark:border-white/5 bg-gradient-to-r from-violet-50/60 to-transparent dark:from-violet-500/5">
                <div class="w-9 h-9 rounded-xl bg-violet-100 dark:bg-violet-500/20 flex items-center justify-center flex-shrink-0">
                    <svg class="w-5 h-5 text-violet-600 dark:text-violet-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                </div>
                <div>
                    <h2 class="text-sm font-bold text-gray-900 dark:text-white">School Admin Account</h2>
                    <p class="text-[11px] text-gray-400">Creates a <code class="font-mono bg-gray-100 dark:bg-white/10 px-1 rounded">school_admin</code> user for this school</p>
                </div>
            </div>
            <div class="p-6 grid grid-cols-1 sm:grid-cols-2 gap-x-5 gap-y-4">

                <div>
                    <label class="form-label">Admin Full Name <span class="text-red-500">*</span></label>
                    <input type="text" name="admin_name"
                           value="{{ old('admin_name') }}" required
                           class="form-input w-full @error('admin_name') border-red-400 @enderror"
                           placeholder="e.g. Kwame Mensah">
                    @error('admin_name')<p class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label class="form-label">Admin Email <span class="text-red-500">*</span></label>
                    <input type="email" name="admin_email"
                           value="{{ old('admin_email') }}" required
                           class="form-input w-full @error('admin_email') border-red-400 @enderror"
                           placeholder="admin@labone.edu.gh">
                    @error('admin_email')<p class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
                </div>

                <div class="sm:col-span-2">
                    <div class="flex items-start gap-3 rounded-xl bg-amber-50 dark:bg-amber-500/10 border border-amber-200 dark:border-amber-500/20 px-4 py-3">
                        <svg class="w-4 h-4 text-amber-500 flex-shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                        <p class="text-xs text-amber-700 dark:text-amber-400 leading-relaxed">
                            Default password <strong>password@123</strong> is set — admin will be prompted to change it on first login.
                            The credentials will appear in the success message after saving.
                        </p>
                    </div>
                </div>

            </div>
        </div>
        @endif

        {{-- ── Actions ── --}}
        <div class="flex items-center justify-between pb-6">
            <a href="{{ route('super_admin.schools.index') }}" class="btn-secondary inline-flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                Cancel
            </a>
            <button type="submit" class="btn-primary inline-flex items-center gap-2 px-6">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                {{ isset($school) ? 'Save Changes' : 'Create School' }}
            </button>
        </div>

    </form>
</div>

<script>
function schoolForm() {
    return {
        name: @json(old('name', $school->name ?? '')),
        slug: @json(old('slug', $school->slug ?? '')),

        init() {
            this.$watch('name', val => {
                // Only auto-generate slug on create (when slug is blank)
                if (!this.slug || !@json(isset($school))) {
                    this.slug = val.toLowerCase()
                        .replace(/[^a-z0-9\s-]/g, '')
                        .trim()
                        .replace(/\s+/g, '-')
                        .replace(/-+/g, '-')
                        .substring(0, 80);
                }
            });
        },
    };
}
</script>
@endsection
