{{--
    Shared form partial for edit.
    Expects: $staff, $classes, $houses, $departments, $roles
--}}

{{-- ══ SECTION 1: Personal Info ══ --}}
<div id="section-personal"
     class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-200/70 dark:border-white/8 shadow-sm overflow-hidden">
    <div class="flex items-center gap-3 px-6 py-4 border-b border-gray-100 dark:border-white/5 bg-gradient-to-r from-primary-50/60 to-transparent dark:from-primary-500/5 dark:to-transparent">
        <div class="w-9 h-9 rounded-xl bg-primary-100 dark:bg-primary-500/20 flex items-center justify-center flex-shrink-0">
            <svg class="w-5 h-5 text-primary-600 dark:text-primary-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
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
                   value="{{ old('staff_number', $staff->staff_number) }}" required
                   class="form-input w-full @error('staff_number') border-red-400 ring-1 ring-red-300 @enderror"
                   placeholder="e.g. GES/2020/04521 or STF-001">
            @error('staff_number')<p class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
        </div>

        <div class="sm:col-span-2">
            <label class="form-label">Full Name <span class="text-red-500">*</span></label>
            <input type="text" name="full_name" x-model="fullName"
                   value="{{ old('full_name', $staff->full_name) }}" required autocomplete="name"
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
                @foreach(['male'=>'Male','female'=>'Female','other'=>'Other'] as $val=>$lbl)
                <option value="{{ $val }}" {{ old('gender', $staff->gender) === $val ? 'selected' : '' }}>{{ $lbl }}</option>
                @endforeach
            </select>
            @error('gender')<p class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
        </div>

        <div>
            <label class="form-label">Date of Birth</label>
            <input type="date" name="date_of_birth"
                   value="{{ old('date_of_birth', $staff->date_of_birth?->format('Y-m-d')) }}"
                   class="form-input w-full @error('date_of_birth') border-red-400 @enderror">
            @error('date_of_birth')<p class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
        </div>

        <div>
            <label class="form-label">Phone Number <span class="text-red-500">*</span></label>
            <div class="relative">
                <span class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm select-none">🇬🇭</span>
                <input type="tel" name="phone_number" data-phone value="{{ old('phone_number', $staff->phone_number) }}" required
                       class="form-input w-full pl-9 @error('phone_number') border-red-400 @enderror"
                       placeholder="0244 000 000">
            </div>
            @error('phone_number')<p class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
        </div>

        <div>
            <label class="form-label">Ghana Card No.</label>
            <input type="text" name="ghana_card_number"
                   value="{{ old('ghana_card_number', $staff->ghana_card_number) }}"
                   class="form-input w-full font-mono tracking-wider"
                   placeholder="GHA-000000000-0">
        </div>

        <div>
            <label class="form-label">Emergency Contact Phone</label>
            <input type="tel" name="emergency_contact_phone" data-phone
                   value="{{ old('emergency_contact_phone', $staff->emergency_contact_phone) }}"
                   class="form-input w-full" placeholder="0244 000 000">
        </div>

        <div class="sm:col-span-2">
            <label class="form-label">Residential Address</label>
            <textarea name="address" rows="2" class="form-input w-full resize-none"
                      placeholder="Street, Town, Region…">{{ old('address', $staff->address) }}</textarea>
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
            <label class="form-label">Status</label>
            <select name="status" class="form-input w-full">
                <option value="active"   {{ old('status', $staff->status) === 'active'   ? 'selected' : '' }}>Active</option>
                <option value="inactive" {{ old('status', $staff->status) === 'inactive' ? 'selected' : '' }}>Inactive</option>
            </select>
        </div>

        <div>
            <label class="form-label">Joining Date</label>
            <input type="date" name="joining_date"
                   value="{{ old('joining_date', $staff->joining_date?->format('Y-m-d')) }}"
                   class="form-input w-full">
        </div>

        <div>
            <label class="form-label">Department</label>
            <select name="department_id" class="form-input w-full">
                <option value="">— Not assigned —</option>
                @foreach($departments ?? [] as $dept)
                <option value="{{ $dept->id }}" {{ old('department_id', $staff->department_id) == $dept->id ? 'selected' : '' }}>
                    {{ $dept->name }}
                </option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="form-label">Specialization</label>
            <input type="text" name="specialization"
                   value="{{ old('specialization', $staff->specialization) }}"
                   class="form-input w-full" placeholder="e.g. Mathematics, Sciences">
        </div>

        <div>
            <label class="form-label">Assigned Class</label>
            <select name="class_id" class="form-input w-full">
                <option value="">None</option>
                @foreach($classes as $class)
                <option value="{{ $class->id }}" {{ old('class_id', $staff->class_id) == $class->id ? 'selected' : '' }}>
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
                <option value="{{ $house->id }}" {{ old('house_id', $staff->house_id) == $house->id ? 'selected' : '' }}>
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

        @php $currentRoles = $staff->user?->roles->pluck('name')->toArray() ?? []; @endphp

        <div>
            <label class="form-label">Email Address</label>
            <div class="relative">
                <svg class="w-4 h-4 text-gray-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                <input type="email" name="email"
                       value="{{ old('email', $staff->email) }}"
                       class="form-input w-full pl-9 @error('email') border-red-400 @enderror"
                       placeholder="staff@school.edu.gh">
            </div>
            @error('email')<p class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
            @if($staff->user)
            <p class="mt-1.5 text-[11px] text-gray-400 dark:text-gray-500 flex items-center gap-1">
                <svg class="w-3 h-3 text-emerald-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                Linked account: <span class="font-mono font-semibold text-gray-600 dark:text-gray-400">{{ $staff->user->username ?? $staff->user->email }}</span>
            </p>
            @else
            <p class="mt-1.5 text-[11px] text-gray-400 dark:text-gray-500">Adding an email will create a login account.</p>
            @endif
        </div>

        <div>
            <label class="form-label">
                System Roles
                <span class="ml-1 text-[10px] font-normal text-gray-400 dark:text-gray-500 normal-case tracking-normal">requires email · select all that apply</span>
            </label>
            <select name="roles[]" multiple x-ref="rolesSelect" class="w-full mt-1">
                @foreach($roles ?? [] as $r)
                @php $checked = in_array($r->name, old('roles', $currentRoles)); @endphp
                <option value="{{ $r->name }}" {{ $checked ? 'selected' : '' }}>
                    {{ ucwords(str_replace('_', ' ', $r->name)) }}
                </option>
                @endforeach
            </select>
            <p class="mt-2 text-[11px] text-gray-400 dark:text-gray-500">Controls what this staff member can see and do in the system.</p>
            @error('roles')<p class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
        </div>

    </div>
</div>

{{-- ══ SECTION 4: Coordinated Subjects (coordinator role only) ══ --}}
@include('admin.staff._coord_subjects', [
    '_employmentType'      => $staff->employment_type,
    '_existingCoordSubjects' => $existingCoordSubjects ?? collect(),
])

{{-- ══ SECTION 5: Teaching Assignments ══ --}}
@include('admin.staff._assignments', ['_employmentType' => $staff->employment_type])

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

            {{-- Preview --}}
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
                <button x-show="photoPreview" type="button"
                        @click="photoPreview = null; removePhoto = true; clearCrop(); $refs.photoInput.value = ''"
                        class="text-[11px] text-red-500 hover:text-red-700 transition-colors flex items-center gap-1">
                    <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    Remove
                </button>
            </div>

            {{-- Drop / click zone --}}
            <div class="flex-1 w-full">
                <input type="hidden" name="remove_photo" :value="removePhoto ? '1' : '0'">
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
