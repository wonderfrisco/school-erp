@extends('layouts.app')
@section('page_title', 'Letter')

@section('breadcrumb')
    <a href="{{ route('admin.letters.index') }}" class="hover:text-primary-600">Letters</a>
    <span class="mx-2">/</span><span>{{ $letter->reference_number }}</span>
@endsection

@section('content')
<div class="max-w-3xl space-y-6">
    <div class="flex items-start justify-between">
        <div>
            <h1 class="text-xl font-bold text-gray-900 dark:text-white">{{ $letter->subject }}</h1>
            <p class="text-sm font-mono text-gray-500 mt-1">{{ $letter->reference_number }}</p>
        </div>
        <div class="flex gap-2">
            @can('manage_letters')
            <a href="{{ route('admin.letters.edit',$letter) }}" class="btn-secondary">Edit</a>
            @endcan
            <a href="{{ route('admin.letters.index') }}" class="btn-secondary">← Back</a>
        </div>
    </div>

    <div class="card">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            @foreach([
                ['From', $letter->sender_name],
                ['Sender Type', ucfirst(str_replace('_',' ',$letter->sender_type))],
                ['Phone', $letter->sender_phone ?? '—'],
                ['Email', $letter->sender_email ?? '—'],
                ['Letter Type', ucfirst($letter->letter_type)],
                ['Date Received', $letter->received_date?->format('d/m/Y') ?? '—'],
                ['Priority', ucfirst($letter->priority)],
                ['Assigned To', $letter->assignedTo?->name ?? 'Unassigned'],
                ['Status', ucwords(str_replace('_',' ',$letter->status))],
                ['Notification', ucfirst($letter->notification_method)],
            ] as [$l,$v])
            <div class="flex justify-between py-2 border-b border-gray-100 dark:border-gray-700">
                <span class="text-sm text-gray-500">{{ $l }}</span>
                <span class="text-sm font-medium text-gray-900 dark:text-white">{{ $v }}</span>
            </div>
            @endforeach
        </div>

        @if($letter->description)
        <div class="mt-4 p-3 bg-gray-50 dark:bg-gray-700/50 rounded-lg">
            <p class="text-xs text-gray-400 mb-1">Description / Notes</p>
            <p class="text-sm text-gray-800 dark:text-gray-200">{{ $letter->description }}</p>
        </div>
        @endif

        @if($letter->response_note)
        <div class="mt-4 p-3 bg-blue-50 dark:bg-blue-900/20 rounded-lg border border-blue-200 dark:border-blue-800">
            <p class="text-xs text-blue-500 mb-1">Response / Note ({{ $letter->respondedBy?->name }} — {{ $letter->responded_at?->format('d/m/Y') }})</p>
            <p class="text-sm text-blue-800 dark:text-blue-300">{{ $letter->response_note }}</p>
        </div>
        @endif
    </div>

    {{-- Attachments --}}
    @if($letter->attachments->count())
    <div class="card">
        <h3 class="text-sm font-semibold text-gray-700 dark:text-gray-300 mb-3">Attachments ({{ $letter->attachments->count() }})</h3>
        <div class="space-y-2">
            @foreach($letter->attachments as $att)
            <div class="flex items-center justify-between p-2 bg-gray-50 dark:bg-gray-700/50 rounded-lg">
                <div class="flex items-center gap-2">
                    <svg class="w-5 h-5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"/></svg>
                    <span class="text-sm">{{ $att->file_name }}</span>
                </div>
                @can('view_letters')
                <a href="{{ route('admin.letters.attachment.serve',$att) }}" class="text-xs text-primary-600 hover:underline">View</a>
                @endcan
            </div>
            @endforeach
        </div>
    </div>
    @endif

    {{-- Status Update --}}
    @can('manage_letters')
    <div class="card">
        <h3 class="text-sm font-semibold text-gray-700 dark:text-gray-300 mb-3">Update Status</h3>
        <form method="POST" action="{{ route('admin.letters.status',$letter) }}" class="grid grid-cols-1 md:grid-cols-2 gap-4">
            @csrf @method('PATCH')
            <div>
                <label class="form-label">New Status</label>
                <select name="status" class="form-input w-full" required>
                    @foreach(['received','under_review','responded','approved','rejected','archived'] as $s)
                    <option value="{{ $s }}" {{ $letter->status===$s?'selected':'' }}>{{ ucwords(str_replace('_',' ',$s)) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="md:col-span-2">
                <label class="form-label">Response Note</label>
                <textarea name="response_note" rows="2" class="form-input w-full" placeholder="Optional note or response…">{{ $letter->response_note }}</textarea>
            </div>
            <div class="md:col-span-2 flex justify-end">
                <button type="submit" class="btn-primary">Update Status</button>
            </div>
        </form>
    </div>
    @endcan
</div>
@endsection
