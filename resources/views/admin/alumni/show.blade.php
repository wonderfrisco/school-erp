@extends('layouts.app')
@section('page_title','Alumni Profile')
@section('breadcrumb')
    <a href="{{ route('admin.alumni.index') }}" class="hover:text-primary-600">Alumni</a>
    <span class="mx-2">/</span><span>{{ $alumni->full_name }}</span>
@endsection
@section('content')
<div class="max-w-2xl space-y-6">
    <div class="flex items-center justify-between">
        <h1 class="text-xl font-bold">{{ $alumni->full_name }}</h1>
        <div class="flex gap-2">
            <a href="{{ route('admin.alumni.edit',$alumni) }}" class="btn-secondary">Edit</a>
            <a href="{{ route('admin.alumni.index') }}" class="btn-secondary">← Back</a>
        </div>
    </div>
    <div class="card">
        <div class="grid grid-cols-2 gap-3">
            @foreach([['Index Number',$alumni->index_number],['Graduation Year',$alumni->graduation_year],['Program',$alumni->program??'—'],['Phone',$alumni->phone??'—'],['Email',$alumni->email??'—'],['Current Occupation',$alumni->current_occupation??'—'],['Current Location',$alumni->current_location??'—'],['Status',ucfirst($alumni->status??'active')]] as [$l,$v])
            <div class="p-3 bg-gray-50 dark:bg-gray-700/50 rounded-lg">
                <p class="text-xs text-gray-400">{{ $l }}</p>
                <p class="text-sm font-medium">{{ $v }}</p>
            </div>
            @endforeach
        </div>
    </div>
</div>
@endsection
