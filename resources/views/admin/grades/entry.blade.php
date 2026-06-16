@extends('layouts.app')
@section('page_title', 'Grade Entry')

@section('breadcrumb')
    <a href="{{ route('admin.grades.index') }}" class="hover:text-emerald-600">Grades</a>
    <span class="mx-2">/</span>
    <span class="text-gray-700 dark:text-gray-300">{{ $class->name }} — {{ $subject->name }}</span>
@endsection

@section('content')
@include('admin.grades._entry-fragment')
@endsection
