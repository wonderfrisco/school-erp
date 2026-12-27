@extends('layouts.app')
@section('page_title','Edit Alumni')
@section('breadcrumb')
    <a href="{{ route('admin.alumni.directory.index') }}" class="hover:text-primary-600">Alumni</a>
    <span class="mx-2">/</span>
    <a href="{{ route('admin.alumni.directory.show', $alumni) }}" class="hover:text-primary-600">{{ $alumni->full_name }}</a>
    <span class="mx-2">/</span><span>Edit</span>
@endsection
@section('content')
<div class="max-w-lg space-y-6">
    <h1 class="text-2xl font-bold">Edit — {{ $alumni->full_name }}</h1>
    <div class="card">
        <form method="POST" action="{{ route('admin.alumni.directory.update', $alumni) }}" class="space-y-4">
            @csrf @method('PUT')
            @include('admin.alumni.directory._form', ['alumni' => $alumni])
            <div class="flex gap-3 justify-end">
                <a href="{{ route('admin.alumni.directory.show', $alumni) }}" class="btn-secondary">Cancel</a>
                <button type="submit" class="btn-primary">Save</button>
            </div>
        </form>
    </div>
</div>
@endsection
