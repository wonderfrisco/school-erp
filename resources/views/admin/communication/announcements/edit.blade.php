@extends('layouts.app')
@section('page_title', 'Edit Announcement')

@section('content')
<div class="max-w-2xl space-y-6">
    <div class="flex items-center gap-3">
        <a href="{{ route('admin.communication.announcements.index') }}" class="btn-secondary">← Back</a>
        <h1 class="text-xl font-bold text-gray-900 dark:text-white">Edit Announcement</h1>
    </div>

    @if($errors->any())
    <div class="bg-red-50 dark:bg-red-500/10 border border-red-200 dark:border-red-500/20 text-red-700 dark:text-red-400 px-4 py-3 rounded-xl text-sm">
        @foreach($errors->all() as $e)<p>{{ $e }}</p>@endforeach
    </div>
    @endif

    <form id="annForm" method="POST" action="{{ route('admin.communication.announcements.update', $announcement) }}" class="card p-6 space-y-5">
        @csrf @method('PUT')
        @include('admin.communication.announcements._form', ['ann' => $announcement])
        <div class="flex gap-3 pt-2">
            <a href="{{ route('admin.communication.announcements.index') }}" class="btn-secondary flex-1 text-center">Cancel</a>
            <button type="submit" class="btn-primary flex-1">Save Changes</button>
        </div>
    </form>
</div>
@endsection
