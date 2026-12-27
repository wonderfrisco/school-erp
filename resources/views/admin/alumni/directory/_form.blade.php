{{-- Shared fields for create + edit. $alumni is null when creating. --}}
@php $a = $alumni ?? null; @endphp
<div class="grid grid-cols-2 gap-4">
    <div class="col-span-2">
        <label class="form-label">Full Name *</label>
        <input type="text" name="full_name" required maxlength="200" value="{{ old('full_name', $a?->full_name) }}"
               class="form-input w-full @error('full_name') border-red-400 @enderror">
        @error('full_name')<p class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
    </div>
    <div>
        <label class="form-label">Index Number {{ $a ? '' : '*' }}</label>
        <input type="text" name="index_number" {{ $a ? '' : 'required' }} maxlength="50" value="{{ old('index_number', $a?->index_number) }}"
               class="form-input w-full @error('index_number') border-red-400 @enderror">
        @error('index_number')<p class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
    </div>
    <div>
        <label class="form-label">Graduation Year *</label>
        <input type="number" name="graduation_year" required min="1950" max="{{ date('Y') + 1 }}"
               value="{{ old('graduation_year', $a?->graduation_year) }}"
               class="form-input w-full @error('graduation_year') border-red-400 @enderror">
        @error('graduation_year')<p class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
    </div>
    <div>
        <label class="form-label">Programme</label>
        @php $currentProgram = old('program', $a?->program); @endphp
        <select name="program" class="form-input w-full">
            <option value="">— Select programme —</option>
            @foreach($programs as $prog)
            <option value="{{ $prog->name }}" @selected($currentProgram === $prog->name)>{{ $prog->name }}</option>
            @endforeach
            {{-- Keep an existing value even if the programme was deleted/renamed --}}
            @if($currentProgram && !$programs->contains('name', $currentProgram))
            <option value="{{ $currentProgram }}" selected>{{ $currentProgram }} (legacy)</option>
            @endif
        </select>
        @error('program')<p class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
    </div>
    <div>
        <label class="form-label">Phone</label>
        <input type="tel" name="phone_number" maxlength="20" value="{{ old('phone_number', $a?->phone_number) }}"
               class="form-input w-full @error('phone_number') border-red-400 @enderror" placeholder="e.g. 0244123456">
        @error('phone_number')<p class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
    </div>
    <div>
        <label class="form-label">Email</label>
        <input type="email" name="email" maxlength="255" value="{{ old('email', $a?->email) }}"
               class="form-input w-full @error('email') border-red-400 @enderror">
        @error('email')<p class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
    </div>
    <div>
        <label class="form-label">Job Title / Occupation</label>
        <input type="text" name="current_occupation" maxlength="255" value="{{ old('current_occupation', $a?->current_occupation) }}" class="form-input w-full">
    </div>
    <div>
        <label class="form-label">Employer</label>
        <input type="text" name="employer" maxlength="255" value="{{ old('employer', $a?->employer) }}" class="form-input w-full">
    </div>
    <div>
        <label class="form-label">Industry</label>
        <select name="industry" class="form-input w-full">
            <option value="">— Select —</option>
            @foreach(config('school-erp.alumni.industries') as $industry)
            <option value="{{ $industry }}" @selected(old('industry', $a?->industry) === $industry)>{{ $industry }}</option>
            @endforeach
        </select>
        @error('industry')<p class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
    </div>
    <div>
        <label class="form-label">LinkedIn</label>
        <input type="url" name="linkedin_url" maxlength="255" value="{{ old('linkedin_url', $a?->linkedin_url) }}" class="form-input w-full @error('linkedin_url') border-red-400 @enderror" placeholder="https://www.linkedin.com/in/…">
        @error('linkedin_url')<p class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
    </div>
    <div>
        <label class="form-label">Town / City</label>
        <input type="text" name="current_location" maxlength="255" value="{{ old('current_location', $a?->current_location) }}" class="form-input w-full">
    </div>
    <div>
        <label class="form-label">Country</label>
        <input type="text" name="country" maxlength="80" value="{{ old('country', $a?->country) }}" class="form-input w-full" placeholder="Ghana">
    </div>
    <div class="{{ $a ? '' : 'col-span-2' }}">
        <label class="form-label">Region (if in Ghana)</label>
        <select name="region_id" class="form-input w-full">
            <option value="">— Select —</option>
            @foreach($regions as $region)
            <option value="{{ $region->id }}" @selected((int) old('region_id', $a?->region_id) === $region->id)>{{ $region->name }}</option>
            @endforeach
        </select>
    </div>
    @if($a)
    <div>
        <label class="form-label">Status *</label>
        <select name="status" class="form-input w-full">
            <option value="active" @selected(old('status', $a->status ?? 'active') === 'active')>Active</option>
            <option value="inactive" @selected(old('status', $a->status) === 'inactive')>Inactive</option>
        </select>
    </div>
    @endif
</div>
