@extends('layouts.app')
@section('page_title', $due->exists ? 'Edit Dues' : 'New Dues')
@section('breadcrumb')
    <a href="{{ route('admin.alumni.overview') }}" class="hover:text-primary-600">Alumni</a>
    <span class="mx-2">/</span><a href="{{ route('admin.alumni.dues.index') }}" class="hover:text-primary-600">Dues</a>
    <span class="mx-2">/</span><span>{{ $due->exists ? 'Edit' : 'New' }}</span>
@endsection

@section('content')
<form method="POST" action="{{ $due->exists ? route('admin.alumni.dues.update', $due) : route('admin.alumni.dues.store') }}" class="card max-w-2xl space-y-4">
    @csrf
    @if($due->exists) @method('PUT') @endif
    <h1 class="text-lg font-bold text-gray-900 dark:text-white">{{ $due->exists ? 'Edit dues charge' : 'New dues charge' }}</h1>

    <div>
        <label class="form-label">Title</label>
        <input type="text" name="title" value="{{ old('title', $due->title) }}" required maxlength="120" class="form-input" placeholder="e.g. {{ now()->year }} annual dues">
        @error('title')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
    </div>
    <div class="grid sm:grid-cols-3 gap-4">
        <div>
            <label class="form-label">Amount ({{ school_currency() }})</label>
            <input type="number" step="0.01" min="1" name="amount" value="{{ old('amount', $due->amount) }}" required class="form-input">
            @error('amount')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="form-label">Dues year</label>
            <input type="number" name="period_year" value="{{ old('period_year', $due->period_year) }}" required min="1950" max="2100" class="form-input">
        </div>
        <div>
            <label class="form-label">Due date <span class="text-gray-400 font-normal text-xs">(optional)</span></label>
            <input type="date" name="due_date" value="{{ old('due_date', $due->due_date?->format('Y-m-d')) }}" class="form-input">
        </div>
    </div>
    <div>
        <label class="form-label">Which year groups pay?</label>
        <div class="grid grid-cols-2 gap-4">
            <input type="text" name="from_year" value="{{ old('from_year', $due->from_year) }}" maxlength="4" pattern="\d{4}" class="form-input" placeholder="From year (blank = earliest)">
            <input type="text" name="to_year" value="{{ old('to_year', $due->to_year) }}" maxlength="4" pattern="\d{4}" class="form-input" placeholder="To year (blank = latest)">
        </div>
        @error('to_year')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
        <p class="text-[11px] text-gray-400 mt-1">Leave both blank to charge every active alumnus.</p>
    </div>
    <div>
        <label class="form-label">Description <span class="text-gray-400 font-normal text-xs">(shown to alumni)</span></label>
        <textarea name="description" rows="3" maxlength="2000" class="form-input">{{ old('description', $due->description) }}</textarea>
    </div>
    <label class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-200">
        <input type="hidden" name="is_active" value="0">
        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $due->is_active)) class="rounded border-gray-300">
        Open — alumni see it and can pay
    </label>
    <div class="flex justify-between gap-2 pt-2">
        <a href="{{ $due->exists ? route('admin.alumni.dues.show', $due) : route('admin.alumni.dues.index') }}" class="btn-secondary">Cancel</a>
        <button class="btn-primary">{{ $due->exists ? 'Save changes' : 'Create' }}</button>
    </div>
</form>
@endsection
