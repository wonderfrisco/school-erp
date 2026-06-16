@extends('layouts.app')
@section('page_title', 'Student Documents')

@section('breadcrumb')
    <a href="{{ route('admin.documents.index') }}" class="hover:text-primary-600">Documents</a>
    <span class="mx-2">/</span>
    <span>{{ $student->full_name }}</span>
@endsection

@section('content')
<div class="max-w-3xl space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-xl font-bold text-gray-900 dark:text-white">{{ $student->full_name }}</h1>
            <p class="text-sm text-gray-500 font-mono">{{ $student->index_number }}</p>
        </div>
        <a href="{{ route('admin.documents.index') }}" class="btn-secondary">← Back</a>
    </div>

    {{-- Checklist --}}
    <div class="card p-0 overflow-hidden">
        <div class="px-5 py-3 bg-gray-50 dark:bg-gray-700/50 border-b border-gray-200 dark:border-gray-700">
            <h2 class="text-sm font-semibold">Required Documents</h2>
        </div>
        <div class="divide-y divide-gray-100 dark:divide-gray-700">
            @foreach($docTypes as $type)
            @php $uploaded = $documents->firstWhere('document_type_id', $type->id); @endphp
            <div class="flex items-center justify-between px-5 py-3">
                <div class="flex items-center gap-3">
                    @if($uploaded && $uploaded->status === 'approved')
                        <div class="w-7 h-7 rounded-full bg-green-100 flex items-center justify-center">
                            <svg class="w-4 h-4 text-green-600" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                        </div>
                    @elseif($uploaded)
                        <div class="w-7 h-7 rounded-full bg-yellow-100 flex items-center justify-center">
                            <svg class="w-4 h-4 text-yellow-600" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </div>
                    @else
                        <div class="w-7 h-7 rounded-full bg-gray-100 flex items-center justify-center">
                            <svg class="w-4 h-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                        </div>
                    @endif
                    <div>
                        <p class="text-sm font-medium text-gray-900 dark:text-white">
                            {{ $type->name }}
                            @if($type->is_required)<span class="text-red-500 ml-1 text-xs">required</span>@endif
                        </p>
                        @if($uploaded)
                        <p class="text-xs text-gray-400">Uploaded {{ $uploaded->uploaded_at?->format('d/m/Y') }}</p>
                        @else
                        <p class="text-xs text-gray-400">Not uploaded</p>
                        @endif
                    </div>
                </div>
                <div class="flex items-center gap-3">
                    @if($uploaded)
                    @php $sc = ['pending'=>'yellow','approved'=>'green','rejected'=>'red'][$uploaded->status] ?? 'gray'; @endphp
                    <span class="badge bg-{{ $sc }}-100 text-{{ $sc }}-800 text-xs capitalize">{{ $uploaded->status }}</span>
                    <a href="{{ route('admin.documents.serve', $uploaded) }}" target="_blank"
                       class="text-xs text-primary-600 hover:underline">View</a>
                    @can('manage_documents')
                    @if($uploaded->status === 'pending')
                    <form method="POST" action="{{ route('admin.documents.approve', $uploaded) }}">
                        @csrf @method('PATCH')
                        <button type="submit" class="text-xs text-green-600 hover:underline">Approve</button>
                    </form>
                    @endif
                    @endcan
                    @endif
                </div>
            </div>
            @endforeach
        </div>
    </div>
</div>
@endsection
