@extends('layouts.app')
@section('page_title','Add Alumni')
@section('breadcrumb')
    <a href="{{ route('admin.alumni.directory.index') }}" class="hover:text-primary-600">Alumni</a>
    <span class="mx-2">/</span><span>Add</span>
@endsection
@section('content')
<div class="max-w-lg space-y-6">
    <h1 class="text-2xl font-bold">Add Alumni Record</h1>
    <div class="card">
        <form method="POST" action="{{ route('admin.alumni.directory.store') }}" class="space-y-4">
            @csrf
            @include('admin.alumni.directory._form', ['alumni' => null])
            <div class="flex gap-3 justify-end">
                <a href="{{ route('admin.alumni.directory.index') }}" class="btn-secondary">Cancel</a>
                <button type="submit" class="btn-primary">Add Alumni</button>
            </div>
        </form>
    </div>
</div>
@endsection
