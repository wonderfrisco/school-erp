@extends('student.layout')
@section('page_title', 'Admission Form — Step 4')

@section('content')
<div class="max-w-2xl space-y-6">
    @include('student.admission._wizard', ['current' => 4])

    <div class="bg-white rounded-2xl border border-gray-200 p-6">
        <h2 class="text-lg font-bold text-gray-900 mb-1">Step 4: Upload Documents</h2>
        <p class="text-sm text-gray-500 mb-5">Upload scanned copies or clear photos of required documents (PDF, JPG, PNG — max 2MB each).</p>

        <div class="space-y-4">
            @foreach($types as $docType)
            @php $uploaded = $uploaded[$docType->id] ?? null; @endphp
            <div class="border border-gray-200 rounded-xl p-4">
                <div class="flex items-center justify-between mb-2">
                    <div>
                        <p class="text-sm font-medium text-gray-900">
                            {{ $docType->name }}
                            @if($docType->is_required) <span class="text-red-500 text-xs">*Required</span> @endif
                        </p>
                        @if($docType->description)
                        <p class="text-xs text-gray-400 mt-0.5">{{ $docType->description }}</p>
                        @endif
                    </div>
                    @if($uploaded)
                    <span class="badge {{ $uploaded->status === 'approved' ? 'badge-green' : ($uploaded->status === 'rejected' ? 'badge-red' : 'badge-yellow') }}">
                        {{ ucfirst($uploaded->status) }}
                    </span>
                    @endif
                </div>

                @if($uploaded && $uploaded->status === 'rejected' && $uploaded->rejection_note)
                <div class="bg-red-50 border border-red-200 rounded-lg p-2 mb-3 text-xs text-red-700">
                    <strong>Rejection reason:</strong> {{ $uploaded->rejection_note }}
                </div>
                @endif

                <form method="POST" action="{{ route('student.admission.documents.upload', $student) }}"
                      enctype="multipart/form-data" class="flex items-center gap-3">
                    @csrf
                    <input type="hidden" name="document_type_id" value="{{ $docType->id }}">
                    <input type="file" name="file" accept=".pdf,.jpg,.jpeg,.png"
                           class="flex-1 text-sm text-gray-500 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-medium file:bg-primary-50 file:text-primary-700 hover:file:bg-primary-100">
                    <button type="submit" class="bg-primary-600 hover:bg-primary-700 text-white text-xs font-medium px-4 py-2 rounded-lg transition-colors whitespace-nowrap">
                        {{ $uploaded ? 'Replace' : 'Upload' }}
                    </button>
                </form>

                @if($uploaded)
                <p class="text-xs text-gray-400 mt-1.5">
                    ✓ {{ $uploaded->file_name }} uploaded {{ $uploaded->uploaded_at?->format('d/m/Y') }}
                </p>
                @endif
            </div>
            @endforeach
        </div>

        <div class="flex justify-between pt-4 mt-4 border-t border-gray-100">
            <a href="{{ route('student.admission.step3', $student) }}" class="text-sm text-gray-500 hover:text-gray-700 py-2">← Back</a>
            <a href="{{ route('student.dashboard') }}" class="bg-green-600 hover:bg-green-700 text-white text-sm font-semibold px-5 py-2 rounded-lg transition-colors">
                Finish & Go to Dashboard →
            </a>
        </div>
    </div>
</div>
@endsection
