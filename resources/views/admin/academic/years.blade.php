@extends('layouts.app')
@section('page_title', 'Academic Years & Terms')

@section('breadcrumb')
    <span class="text-gray-700 dark:text-gray-300">Academic</span>
@endsection

@section('content')
<div class="space-y-6">

    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Academic Years & Terms</h1>
        <button type="button" @click="$dispatch('open-add-year')" class="btn-primary">+ New Academic Year</button>
    </div>

    @if($years->isEmpty())
    <div class="card text-center py-14">
        <svg class="w-10 h-10 mx-auto mb-3 text-gray-300 dark:text-gray-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                  d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
        </svg>
        <p class="text-sm text-gray-400">No academic years yet. Create one to get started.</p>
    </div>
    @endif

    @php
        $activeYears = $years->where('is_active', true);
        $pastYears   = $years->where('is_active', false);
    @endphp

    @foreach($activeYears as $year)
        @include('admin.academic.partials._year-card')
    @endforeach

    @if($pastYears->isNotEmpty())
    <div x-data="{ showPast: false }">
        <button @click="showPast = !showPast"
                class="flex items-center gap-2 text-sm text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200 transition-colors">
            <svg :class="showPast ? 'rotate-90' : ''" class="w-4 h-4 transition-transform duration-200"
                 fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
            </svg>
            <span x-text="showPast ? 'Hide past years' : 'Show {{ $pastYears->count() }} past year(s)'"></span>
        </button>
        <div x-show="showPast" x-collapse class="space-y-4 mt-4">
            @foreach($pastYears as $year)
                @include('admin.academic.partials._year-card')
            @endforeach
        </div>
    </div>
    @endif

</div>

{{-- Add Year Modal --}}
<div x-data="{ open: false }" @open-add-year.window="open = true" x-show="open" x-cloak
     class="fixed inset-0 z-50 flex items-center justify-center p-4">
    <div class="fixed inset-0 bg-black/50 backdrop-blur-sm" @click="open = false"></div>
    <div class="relative bg-white dark:bg-gray-800 rounded-2xl shadow-2xl max-w-md w-full p-6 z-10">
        <div class="flex items-center justify-between mb-5">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white">New Academic Year</h3>
            <button @click="open = false"
                    class="p-1.5 rounded-lg text-gray-400 hover:text-gray-600 hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>
        <form method="POST" action="{{ route('admin.academic.years.store') }}" class="space-y-4">
            @csrf
            <div>
                <label class="form-label">Year Name <span class="text-red-500">*</span></label>
                <input type="text" name="name" required placeholder="e.g. 2025/2026" class="form-input w-full">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="form-label">Start Date <span class="text-red-500">*</span></label>
                    <input type="date" name="start_date" class="form-input w-full" required>
                </div>
                <div>
                    <label class="form-label">End Date <span class="text-red-500">*</span></label>
                    <input type="date" name="end_date" class="form-input w-full" required>
                </div>
            </div>
            <div class="flex gap-3 justify-end pt-1">
                <button type="button" @click="open = false" class="btn-secondary">Cancel</button>
                <button type="submit" class="btn-primary">Create Year</button>
            </div>
        </form>
    </div>
</div>
@endsection
