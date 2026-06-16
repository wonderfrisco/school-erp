@extends('layouts.app')
@section('page_title', 'Entry Progress')

@section('breadcrumb')
    <a href="{{ route('admin.grades.index') }}" class="hover:text-emerald-600">Grades</a>
    <span class="mx-2">/</span>
    <span class="text-gray-700 dark:text-gray-300">Entry Progress</span>
@endsection

@section('content')
<div class="space-y-5">

{{-- Tab bar --}}
<div class="border-b border-gray-200 dark:border-white/10">
    <div class="flex gap-1 overflow-x-auto">
        @php
            $tabs = [];
            if ($canEntry    ?? false) $tabs['entry']       = ['Entry Status',        'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4'];
            if ($canSubjects ?? false) $tabs['subjects']    = ['Subject Progress',    'M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253'];
            if ($canDepts    ?? false) $tabs['departments'] = ['Department Progress', 'M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4'];
            $currentTab = $tab ?? 'entry';
        @endphp
        @foreach($tabs as $key => [$label, $icon])
        <a href="{{ route('admin.grades.progress', array_merge(request()->only(['term_id','year_id','department_id']), ['tab' => $key])) }}"
           class="flex items-center gap-2 px-4 py-2.5 mb-[-1px] text-sm font-semibold whitespace-nowrap transition-all rounded-t-lg
                  {{ $currentTab === $key
                    ? 'border-b-2 border-emerald-600 text-emerald-700 dark:text-emerald-400 dark:border-emerald-400 bg-emerald-50/60 dark:bg-emerald-500/8'
                    : 'border-b-2 border-transparent text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-200 hover:bg-gray-50/60 dark:hover:bg-white/5' }}">
            <svg class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                <path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}"/>
            </svg>
            {{ $label }}
        </a>
        @endforeach
    </div>
</div>

{{-- Tab content --}}
@if(($tab ?? 'entry') === 'entry')
    @include('admin.grades.partials._progress_entry_tab')
@elseif(($tab ?? '') === 'subjects')
    @include('admin.grades.partials._progress_subjects_tab')
@else
    @include('admin.grades.partials._progress_departments_tab')
@endif

</div>
@endsection
