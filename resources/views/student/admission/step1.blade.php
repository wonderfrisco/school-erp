@extends('student.layout')
@section('page_title', 'Admission Form — Step 1')

@section('content')
<div class="max-w-2xl space-y-6">
    @include('student.admission._wizard', ['current' => 1])

    <div class="bg-white rounded-2xl border border-gray-200 p-6">
        <h2 class="text-lg font-bold text-gray-900 mb-1">Step 1: Personal Information</h2>
        <p class="text-sm text-gray-500 mb-5">Fill in your personal details as they appear on official documents.</p>

        <form method="POST" action="{{ route('student.admission.step1.save', $student) }}"
              enctype="multipart/form-data" class="space-y-5">
            @csrf

            {{-- Passport Photo --}}
            <div x-data="{ preview: '{{ $student->passport_photo ? url('storage/'.$student->passport_photo) : '' }}' }">
                <label class="block text-sm font-medium text-gray-700 mb-2">Passport Photo</label>
                <div class="flex items-center gap-4">
                    <div class="w-20 h-20 rounded-xl border-2 border-dashed border-gray-300 overflow-hidden flex items-center justify-center bg-gray-50">
                        <img x-show="preview" :src="preview" class="w-full h-full object-cover" x-cloak>
                        <span x-show="!preview" class="text-3xl text-gray-300">👤</span>
                    </div>
                    <div>
                        <input type="file" name="passport_photo" accept="image/*" class="hidden" id="photoInput"
                               @change="preview = URL.createObjectURL($event.target.files[0])">
                        <label for="photoInput" class="cursor-pointer inline-flex items-center gap-2 px-3 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-medium rounded-lg">
                            Choose Photo
                        </label>
                        <p class="text-xs text-gray-400 mt-1">JPG or PNG, max 2MB. White background preferred.</p>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="form-label">Ghana Card Number</label>
                    <input type="text" name="ghana_card_number" value="{{ old('ghana_card_number', $student->ghana_card_number) }}"
                           placeholder="GHA-XXXXXXXXX-X" class="form-input w-full">
                </div>
                <div>
                    <label class="form-label">Date of Birth <span class="text-red-500">*</span></label>
                    <input type="date" name="date_of_birth" required
                           value="{{ old('date_of_birth', $student->date_of_birth?->format('Y-m-d')) }}"
                           class="form-input w-full">
                </div>
                <div>
                    <label class="form-label">Place of Birth <span class="text-red-500">*</span></label>
                    <input type="text" name="place_of_birth" required
                           value="{{ old('place_of_birth', $student->place_of_birth) }}"
                           placeholder="e.g. Kumasi" class="form-input w-full">
                </div>
                <div>
                    <label class="form-label">Home Town <span class="text-red-500">*</span></label>
                    <input type="text" name="hometown" required
                           value="{{ old('hometown', $student->hometown) }}"
                           placeholder="e.g. Ashanti Mampong" class="form-input w-full">
                </div>
                <div>
                    <label class="form-label">Nationality <span class="text-red-500">*</span></label>
                    <input type="text" name="nationality" required
                           value="{{ old('nationality', $student->nationality ?? 'Ghanaian') }}"
                           class="form-input w-full">
                </div>
                <div>
                    <label class="form-label">Religion</label>
                    <select name="religion" class="form-input w-full">
                        <option value="">Select…</option>
                        @foreach(['Christian','Muslim','Traditional','Other'] as $rel)
                        <option value="{{ $rel }}" {{ old('religion', $student->religion) === $rel ? 'selected' : '' }}>{{ $rel }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            {{-- Region / District (stored as plain text) --}}
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4"
                 x-data="{ districts: [], selectedRegion: '{{ old('region', $student->region) }}', selectedDistrict: '{{ old('district', $student->district) }}' }"
                 x-init="
                    const r = $regions ? $regions.find(x => x.name === selectedRegion) : null;
                    if (r) fetch('/ajax/districts?region_id='+r.id).then(res=>res.json()).then(d=>districts=d);
                 ">
                <div>
                    <label class="form-label">Region <span class="text-red-500">*</span></label>
                    <select name="region" required class="form-input w-full"
                            @change="
                                selectedRegion = $event.target.options[$event.target.selectedIndex].text;
                                selectedDistrict = '';
                                fetch('/ajax/districts?region_id='+$event.target.value).then(r=>r.json()).then(d=>districts=d)
                            ">
                        <option value="">Select region…</option>
                        @foreach($regions as $region)
                        <option value="{{ $region->id }}" {{ old('region', $student->region) === $region->name ? 'selected' : '' }}>
                            {{ $region->name }}
                        </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label">District <span class="text-red-500">*</span></label>
                    <select name="district" required class="form-input w-full">
                        <option value="">Select district…</option>
                        @if($student->district)
                        <option value="{{ $student->district }}" selected>{{ $student->district }}</option>
                        @endif
                        <template x-for="d in districts" :key="d.id">
                            <option :value="d.name"
                                    :selected="d.name === selectedDistrict"
                                    x-text="d.name"></option>
                        </template>
                    </select>
                </div>
            </div>

            <div>
                <label class="form-label">Residential Address <span class="text-red-500">*</span></label>
                <textarea name="residential_address" required rows="2" class="form-input w-full"
                          placeholder="House No., Street, Town/City">{{ old('residential_address', $student->residential_address) }}</textarea>
            </div>

            <div class="flex justify-between pt-4 border-t border-gray-100">
                <span class="text-sm text-gray-400">Step 1 of 4</span>
                <button type="submit" class="bg-green-600 hover:bg-green-700 text-white text-sm font-semibold px-5 py-2 rounded-lg transition-colors">
                    Save & Continue →
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
