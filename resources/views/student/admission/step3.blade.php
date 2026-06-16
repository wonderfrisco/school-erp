@extends('student.layout')
@section('page_title', 'Admission Form — Step 3')

@section('content')
<div class="max-w-2xl space-y-6">
    @include('student.admission._wizard', ['current' => 3])

    <div class="bg-white rounded-2xl border border-gray-200 p-6">
        <h2 class="text-lg font-bold text-gray-900 mb-1">Step 3: Health Information</h2>
        <p class="text-sm text-gray-500 mb-5">This information helps the school clinic provide appropriate care.</p>

        @php $h = $student->healthRecord; @endphp
        <form method="POST" action="{{ route('student.admission.step3.save', $student) }}" class="space-y-4">
            @csrf
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="form-label">Blood Group</label>
                    <select name="blood_group" class="form-input w-full">
                        <option value="">Select…</option>
                        @foreach(['A+','A-','B+','B-','AB+','AB-','O+','O-'] as $bg)
                        <option value="{{ $bg }}" {{ old('blood_group',$h?->blood_group) === $bg ? 'selected' : '' }}>{{ $bg }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label">Height (cm)</label>
                    <input type="number" name="height_cm" value="{{ old('height_cm',$h?->height_cm) }}"
                           class="form-input w-full" placeholder="e.g. 165" min="80" max="250">
                </div>
                <div>
                    <label class="form-label">Weight (kg)</label>
                    <input type="number" name="weight_kg" value="{{ old('weight_kg',$h?->weight_kg) }}"
                           class="form-input w-full" placeholder="e.g. 55" min="20" max="200">
                </div>
            </div>

            @foreach([
                ['allergies','Allergies','e.g. Penicillin, peanuts'],
                ['chronic_conditions','Chronic Conditions / Disabilities','e.g. Asthma, Diabetes, None'],
                ['current_medications','Current Medications','e.g. None'],
            ] as [$name,$label,$placeholder])
            <div>
                <label class="form-label">{{ $label }}</label>
                <textarea name="{{ $name }}" rows="2" class="form-input w-full"
                          placeholder="{{ $placeholder }}">{{ old($name,$h?->{$name}) }}</textarea>
            </div>
            @endforeach

            <div class="border-t border-gray-100 pt-4">
                <h3 class="text-sm font-semibold text-gray-700 mb-3">Emergency & Doctor Contact</h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="form-label">Emergency Contact Name</label>
                        <input type="text" name="emergency_contact" value="{{ old('emergency_contact',$h?->emergency_contact) }}"
                               class="form-input w-full" placeholder="Name of emergency contact">
                    </div>
                    <div>
                        <label class="form-label">Emergency Contact Phone</label>
                        <input type="tel" name="emergency_phone" value="{{ old('emergency_phone',$h?->emergency_phone) }}"
                               class="form-input w-full" placeholder="0244...">
                    </div>
                    <div>
                        <label class="form-label">Family Doctor / Clinic</label>
                        <input type="text" name="doctor_name" value="{{ old('doctor_name',$h?->doctor_name) }}"
                               class="form-input w-full" placeholder="Doctor or clinic name">
                    </div>
                    <div>
                        <label class="form-label">Doctor Phone</label>
                        <input type="tel" name="doctor_phone" value="{{ old('doctor_phone',$h?->doctor_phone) }}"
                               class="form-input w-full" placeholder="0244...">
                    </div>
                </div>
            </div>

            <div class="flex justify-between pt-4 border-t border-gray-100">
                <a href="{{ route('student.admission.step2', $student) }}" class="text-sm text-gray-500 hover:text-gray-700 py-2">← Back</a>
                <button type="submit" class="bg-green-600 hover:bg-green-700 text-white text-sm font-semibold px-5 py-2 rounded-lg transition-colors">
                    Save & Continue →
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
