@extends('student.layout')
@section('page_title', 'Downloads')

@section('content')
    <div class="space-y-5 max-w-2xl">

        <div>
            <h1 class="text-xl font-bold text-gray-900 dark:text-white">Downloads</h1>
            <p class="text-sm text-gray-500 dark:text-slate-400 mt-1">Documents available for you to download.</p>
        </div>

        @if (session('success'))
            <div class="flex items-center gap-3 bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-500/30 rounded-xl px-4 py-3">
                <svg class="w-5 h-5 text-green-500 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <p class="text-sm font-medium text-green-800 dark:text-green-300">{{ session('success') }}</p>
            </div>
        @endif

        @if ($errors->any())
            <div class="flex items-center gap-3 bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-500/30 rounded-xl px-4 py-3">
                <svg class="w-5 h-5 text-red-500 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.732-.833-2.5 0L4.268 16.5c-.77.833.192 2.5 1.732 2.5z" />
                </svg>
                <p class="text-sm text-red-700 dark:text-red-300">{{ $errors->first() }}</p>
            </div>
        @endif

        <div class="space-y-3">

            {{-- ── School Prospectus ── --}}
            <div class="bg-white dark:bg-slate-800/60 border border-gray-200 dark:border-slate-700/60 rounded-xl overflow-hidden">
                <div class="flex items-center gap-4 p-4">
                    <div
                        class="w-12 h-12 rounded-xl flex items-center justify-center flex-shrink-0
                    {{ $prospectus ? 'bg-indigo-100 dark:bg-indigo-500/15' : 'bg-gray-100 dark:bg-slate-700/50' }}">
                        <svg class="w-6 h-6 {{ $prospectus ? 'text-indigo-600' : 'text-gray-400' }}" fill="none"
                            viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                        </svg>
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="text-sm font-semibold text-gray-900 dark:text-white">School Prospectus</p>
                        <p class="text-xs text-gray-500 dark:text-slate-400 mt-0.5">
                            @php
                                $type = strtolower($student->status ?? 'day') === 'boarding' ? 'Boarding' : 'Day';
                                $gender = $student->gender_id === \App\Models\Gender::FEMALE ? 'Female' : 'Male';
                            @endphp
                            {{ $type }} · {{ $gender }} edition ·
                            @if ($prospectus)
                                Updated {{ $prospectus->created_at?->format('d M Y') }}
                            @else
                                Not uploaded yet by the school
                            @endif
                        </p>
                    </div>
                    @if ($prospectus)
                        <a href="{{ route('student.downloads.prospectus') }}" target="_blank"
                            class="flex items-center gap-1.5 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold px-4 py-2 rounded-lg transition-colors flex-shrink-0">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                            </svg>
                            View PDF
                        </a>
                    @else
                        <span class="text-xs text-gray-400 dark:text-slate-500 bg-gray-100 dark:bg-slate-700/50 px-4 py-2 rounded-lg flex-shrink-0">Not
                            available</span>
                    @endif
                </div>
            </div>



            {{-- ── Personal Record PDF ── --}}
            <div class="bg-white dark:bg-slate-800/60 border border-gray-200 dark:border-slate-700/60 rounded-xl overflow-hidden">
                <div class="flex items-center gap-4 p-4">
                    <div class="w-12 h-12 rounded-xl bg-violet-100 flex items-center justify-center flex-shrink-0">
                        <svg class="w-6 h-6 text-violet-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                        </svg>
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="text-sm font-semibold text-gray-900 dark:text-white">Personal Record Form</p>
                        <p class="text-xs text-gray-500 dark:text-slate-400 mt-0.5">Your complete personal and academic details.</p>
                    </div>
                    <a href="{{ route('student.personal-record') }}" target="_blank"
                        class="flex items-center gap-1.5 bg-violet-600 hover:bg-violet-700 text-white text-xs font-semibold px-4 py-2 rounded-lg transition-colors flex-shrink-0">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                        </svg>
                        Download PDF
                    </a>
                </div>
            </div>

            {{-- ── Admission Letter ── --}}
            <div class="bg-white dark:bg-slate-800/60 border border-gray-200 dark:border-slate-700/60 rounded-xl overflow-hidden">
                <div class="flex items-center gap-4 p-4">
                    <div class="w-12 h-12 rounded-xl bg-emerald-100 flex items-center justify-center flex-shrink-0">
                        <svg class="w-6 h-6 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="text-sm font-semibold text-gray-900 dark:text-white">Admission Letter</p>
                        <p class="text-xs text-gray-500 dark:text-slate-400 mt-0.5">Your official offer of admission letter.</p>
                    </div>
                    <a href="{{ route('student.admission-letter') }}" target="_blank"
                        class="flex items-center gap-1.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold px-4 py-2 rounded-lg transition-colors flex-shrink-0">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                        </svg>
                        Download PDF
                    </a>
                </div>
            </div>

        </div>
    </div>
@endsection
