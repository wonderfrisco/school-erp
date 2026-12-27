@extends('layouts.app')
@section('page_title', $project->exists ? 'Edit Project' : 'New Project')
@section('breadcrumb')
    <a href="{{ route('admin.alumni.overview') }}" class="hover:text-primary-600">Alumni</a>
    <span class="mx-2">/</span><a href="{{ route('admin.alumni.fundraising.index') }}" class="hover:text-primary-600">Fundraising</a>
    <span class="mx-2">/</span><span>{{ $project->exists ? 'Edit' : 'New' }}</span>
@endsection

@section('content')
<form method="POST" action="{{ $project->exists ? route('admin.alumni.fundraising.update', $project) : route('admin.alumni.fundraising.store') }}" class="card max-w-2xl space-y-4">
    @csrf
    @if($project->exists) @method('PUT') @endif
    <h1 class="text-lg font-bold text-gray-900 dark:text-white">{{ $project->exists ? 'Edit project' : 'New fundraising project' }}</h1>

    <div>
        <label class="form-label">Title</label>
        <input type="text" name="title" value="{{ old('title', $project->title) }}" required maxlength="150" class="form-input" placeholder="e.g. New ICT lab">
        @error('title')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
    </div>
    <div>
        <label class="form-label">Short summary <span class="text-gray-400 font-normal text-xs">(one line)</span></label>
        <input type="text" name="summary" value="{{ old('summary', $project->summary) }}" maxlength="300" class="form-input">
    </div>
    <div>
        <label class="form-label">Full description</label>
        <textarea name="description" rows="6" maxlength="10000" class="form-input" placeholder="What the money is for, and how it will be spent">{{ old('description', $project->description) }}</textarea>
    </div>
    <div class="grid sm:grid-cols-3 gap-4">
        <div>
            <label class="form-label">Target ({{ school_currency() }})</label>
            <input type="number" step="0.01" min="1" name="target_amount" value="{{ old('target_amount', $project->target_amount) }}" required class="form-input">
            @error('target_amount')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="form-label">Starts <span class="text-gray-400 font-normal text-xs">(optional)</span></label>
            <input type="date" name="starts_on" value="{{ old('starts_on', $project->starts_on?->format('Y-m-d')) }}" class="form-input">
        </div>
        <div>
            <label class="form-label">Ends <span class="text-gray-400 font-normal text-xs">(optional)</span></label>
            <input type="date" name="ends_on" value="{{ old('ends_on', $project->ends_on?->format('Y-m-d')) }}" class="form-input">
            @error('ends_on')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
        </div>
    </div>
    <div>
        <label class="form-label">Status</label>
        <select name="status" class="form-input">
            @foreach(\App\Models\AlumniProject::STATUSES as $key => $label)
            <option value="{{ $key }}" @selected(old('status', $project->status) === $key)>{{ $label }}</option>
            @endforeach
        </select>
        <p class="text-[11px] text-gray-400 mt-1">Drafts are hidden from alumni. Only "Open for donations" accepts online gifts.</p>
    </div>
    <div class="space-y-2">
        <label class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-200">
            <input type="hidden" name="show_donor_wall" value="0">
            <input type="checkbox" name="show_donor_wall" value="1" @checked(old('show_donor_wall', $project->show_donor_wall)) class="rounded border-gray-300">
            Show a donor wall on the portal (anonymous donors appear as "Anonymous")
        </label>
        <label class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-200">
            <input type="hidden" name="show_amounts" value="0">
            <input type="checkbox" name="show_amounts" value="1" @checked(old('show_amounts', $project->show_amounts)) class="rounded border-gray-300">
            Show each gift's amount on the donor wall
        </label>
    </div>
    <div class="flex justify-between gap-2 pt-2">
        <a href="{{ $project->exists ? route('admin.alumni.fundraising.show', $project) : route('admin.alumni.fundraising.index') }}" class="btn-secondary">Cancel</a>
        <button class="btn-primary">{{ $project->exists ? 'Save changes' : 'Create' }}</button>
    </div>
</form>
@endsection
