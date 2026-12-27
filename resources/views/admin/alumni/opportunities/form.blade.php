@extends('layouts.app')
@section('page_title', $opportunity->exists ? 'Edit Opportunity' : 'Post an Opportunity')
@section('breadcrumb')
    <a href="{{ route('admin.alumni.overview') }}" class="hover:text-primary-600">Alumni</a>
    <span class="mx-2">/</span><a href="{{ route('admin.alumni.opportunities.index') }}" class="hover:text-primary-600">Opportunities</a>
    <span class="mx-2">/</span><span>{{ $opportunity->exists ? 'Edit' : 'New' }}</span>
@endsection

@section('content')
<form method="POST" action="{{ $opportunity->exists ? route('admin.alumni.opportunities.update', $opportunity) : route('admin.alumni.opportunities.store') }}" class="card max-w-2xl space-y-4">
    @csrf
    @if($opportunity->exists) @method('PUT') @endif
    <h1 class="text-lg font-bold text-gray-900 dark:text-white">{{ $opportunity->exists ? 'Edit opportunity' : 'Post an opportunity' }}</h1>
    @include('admin.alumni.opportunities._fields', ['o' => $opportunity, 'input' => 'form-input', 'label' => 'form-label'])
    @unless($opportunity->exists)<p class="text-[11px] text-gray-400">Posts made by staff go live straight away.</p>@endunless
    <div class="flex justify-between gap-2 pt-2">
        <a href="{{ route('admin.alumni.opportunities.index') }}" class="btn-secondary">Cancel</a>
        <button class="btn-primary">{{ $opportunity->exists ? 'Save changes' : 'Publish' }}</button>
    </div>
</form>
@endsection
