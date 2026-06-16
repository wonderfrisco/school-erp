<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document Verification</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 min-h-screen flex items-center justify-center p-4">
@php $student = $model->student; $school = $student?->school; @endphp
<div class="max-w-lg w-full">
    <div class="bg-white rounded-2xl shadow-lg overflow-hidden">

        @if($revoked)
        {{-- ── REVOKED STATE ── --}}
        <div class="bg-red-600 p-6 text-white text-center">
            <svg class="w-16 h-16 mx-auto mb-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/>
            </svg>
            <h1 class="text-2xl font-bold">⚠ Document Revoked</h1>
            <p class="text-red-100 mt-1">This document has been revoked and is no longer valid</p>
        </div>
        <div class="p-6">
            <div class="p-4 bg-red-50 border border-red-200 rounded-xl mb-5 text-center">
                <p class="text-sm font-semibold text-red-800">This document was revoked by {{ $school?->name }}</p>
                <p class="text-xs text-red-600 mt-1">Revoked on: {{ $model->deleted_at?->format('d F Y, H:i') }}</p>
                @if($model->revoked_reason)
                <p class="text-xs text-red-600 mt-1">Reason: {{ $model->revoked_reason }}</p>
                @endif
            </div>
            <div class="space-y-3">
                <div class="flex justify-between py-2 border-b border-gray-100">
                    <span class="text-sm text-gray-500">Document Type</span>
                    <span class="text-sm font-semibold capitalize">{{ ucfirst($type) }}</span>
                </div>
                <div class="flex justify-between py-2 border-b border-gray-100">
                    <span class="text-sm text-gray-500">Student Name</span>
                    <span class="text-sm font-semibold">{{ $student?->full_name }}</span>
                </div>
                <div class="flex justify-between py-2 border-b border-gray-100">
                    <span class="text-sm text-gray-500">Index Number</span>
                    <span class="text-sm font-mono font-semibold">{{ $student?->index_number }}</span>
                </div>
                <div class="flex justify-between py-2">
                    <span class="text-sm text-gray-500">Originally Issued</span>
                    <span class="text-sm font-semibold">{{ $model->generated_at?->format('d/m/Y') ?? '—' }}</span>
                </div>
            </div>
            <div class="mt-5 p-3 bg-gray-50 border border-gray-200 rounded-xl text-center">
                <p class="text-xs text-gray-600">
                    For enquiries contact <strong>{{ $school?->name }}</strong>: {{ $school?->phone }}
                </p>
            </div>
        </div>

        @else
        {{-- ── VERIFIED STATE ── --}}
        <div class="bg-green-600 p-6 text-white text-center">
            <svg class="w-16 h-16 mx-auto mb-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
            </svg>
            <h1 class="text-2xl font-bold">✓ Document Verified</h1>
            <p class="text-green-100 mt-1">This document is authentic</p>
        </div>
        <div class="p-6">
            <div class="text-center mb-6">
                <p class="text-sm text-gray-500">Issued by</p>
                <p class="text-lg font-bold text-gray-900">{{ $school?->name }}</p>
                <p class="text-sm text-gray-500">{{ $school?->address }}</p>
            </div>
            <div class="space-y-3">
                <div class="flex justify-between py-2 border-b border-gray-100">
                    <span class="text-sm text-gray-500">Document Type</span>
                    <span class="text-sm font-semibold capitalize">{{ ucfirst($type) }}</span>
                </div>
                <div class="flex justify-between py-2 border-b border-gray-100">
                    <span class="text-sm text-gray-500">Student Name</span>
                    <span class="text-sm font-semibold">{{ $student?->full_name }}</span>
                </div>
                <div class="flex justify-between py-2 border-b border-gray-100">
                    <span class="text-sm text-gray-500">Index Number</span>
                    <span class="text-sm font-mono font-semibold">{{ $student?->index_number }}</span>
                </div>
                <div class="flex justify-between py-2 border-b border-gray-100">
                    <span class="text-sm text-gray-500">Academic Year</span>
                    <span class="text-sm font-semibold">{{ $model->academicYear?->name }}</span>
                </div>
                <div class="flex justify-between py-2 border-b border-gray-100">
                    <span class="text-sm text-gray-500">Generated</span>
                    <span class="text-sm font-semibold">{{ $model->generated_at?->format('d/m/Y') ?? '—' }}</span>
                </div>
                <div class="flex justify-between py-2">
                    <span class="text-sm text-gray-500">Verification Token</span>
                    <span class="text-xs font-mono text-gray-400">{{ substr($model->unique_token, 0, 16) }}…</span>
                </div>
            </div>
            <div class="mt-6 p-3 bg-green-50 border border-green-200 rounded-xl text-center">
                <p class="text-xs text-green-700">
                    Verified on {{ now()->format('d/m/Y H:i') }}.
                    For enquiries contact <strong>{{ $school?->name }}</strong>: {{ $school?->phone }}
                </p>
            </div>
        </div>
        @endif

    </div>
    <p class="text-center text-xs text-gray-400 mt-4">School ERP — Secure Document Verification System</p>
</div>
</body>
</html>
