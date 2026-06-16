@extends('student.layout')
@section('page_title', 'Admission Form — Step 2')

@section('content')
<div class="max-w-2xl space-y-6">
    @include('student.admission._wizard', ['current' => 2])

    <div class="bg-white rounded-2xl border border-gray-200 p-6">
        <h2 class="text-lg font-bold text-gray-900 mb-1">Step 2: Guardian Information</h2>
        <p class="text-sm text-gray-500 mb-5">Provide details for at least one parent or guardian.</p>

        <form method="POST" action="{{ route('student.admission.step2.save', $student) }}" class="space-y-6">
            @csrf

            @foreach([['Parent 1 (Primary)', 'parent_1'], ['Parent 2 / Guardian', 'parent_2']] as [$title, $prefix])
            <div class="border border-gray-200 rounded-xl p-4 space-y-4">
                <h3 class="text-sm font-semibold text-gray-700 flex items-center gap-2">
                    <span class="w-6 h-6 bg-primary-100 text-primary-700 rounded-full flex items-center justify-center text-xs font-bold">
                        {{ $loop->iteration }}
                    </span>
                    {{ $title }}
                    @if($loop->first) <span class="text-xs text-red-500 font-normal">*Required</span> @endif
                </h3>

                @php
                    $g = $student->guardians->where('relationship', $prefix)->first();
                @endphp

                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    <div class="md:col-span-2">
                        <label class="form-label text-xs">Full Name {{ $loop->first ? '*' : '' }}</label>
                        <input type="text" name="{{ $prefix }}[full_name]" {{ $loop->first ? 'required' : '' }}
                               value="{{ old($prefix.'.full_name', $g?->full_name) }}"
                               class="form-input w-full" placeholder="Full name">
                    </div>
                    <div>
                        <label class="form-label text-xs">Relationship</label>
                        <select name="{{ $prefix }}[relationship]" class="form-input w-full">
                            @foreach(['Father','Mother','Uncle','Aunt','Grandparent','Guardian','Other'] as $rel)
                            <option value="{{ $rel }}" {{ old($prefix.'.relationship', $g?->relationship) === $rel ? 'selected' : '' }}>
                                {{ $rel }}
                            </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="form-label text-xs">Phone {{ $loop->first ? '*' : '' }}</label>
                        <input type="tel" name="{{ $prefix }}[phone_number]" {{ $loop->first ? 'required' : '' }}
                               value="{{ old($prefix.'.phone_number', $g?->phone_number) }}"
                               class="form-input w-full" placeholder="0244...">
                    </div>
                    <div>
                        <label class="form-label text-xs">Email</label>
                        <input type="email" name="{{ $prefix }}[email]"
                               value="{{ old($prefix.'.email', $g?->email) }}"
                               class="form-input w-full" placeholder="email@example.com">
                    </div>
                    <div>
                        <label class="form-label text-xs">Occupation</label>
                        <input type="text" name="{{ $prefix }}[occupation]"
                               value="{{ old($prefix.'.occupation', $g?->occupation) }}"
                               class="form-input w-full" placeholder="e.g. Teacher">
                    </div>
                    <div class="md:col-span-2">
                        <label class="form-label text-xs">Address</label>
                        <input type="text" name="{{ $prefix }}[address]"
                               value="{{ old($prefix.'.address', $g?->address) }}"
                               class="form-input w-full" placeholder="Residential address">
                    </div>
                </div>
            </div>
            @endforeach

            <div class="flex justify-between pt-4 border-t border-gray-100">
                <a href="{{ route('student.admission.step1', $student) }}" class="text-sm text-gray-500 hover:text-gray-700 py-2">← Back</a>
                <button type="submit" class="bg-green-600 hover:bg-green-700 text-white text-sm font-semibold px-5 py-2 rounded-lg transition-colors">
                    Save & Continue →
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
