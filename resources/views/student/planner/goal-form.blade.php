@extends('student.layout')
@section('page_title', 'New Goal')

@section('content')
<div class="max-w-lg mx-auto space-y-6">

    <div class="flex items-center gap-3">
        <a href="{{ route('student.planner') }}" class="text-gray-400 dark:text-slate-500 hover:text-gray-600 dark:hover:text-slate-300">
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
        </a>
        <h1 class="text-xl font-bold text-gray-900 dark:text-white">Set a New Goal</h1>
    </div>

    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-200 dark:border-slate-700/60 p-6">
        <form method="POST" action="{{ route('student.planner.goals.store') }}" class="space-y-5">
            @csrf

            <div>
                <label class="block text-sm font-semibold text-gray-700 dark:text-slate-300 mb-1.5">Goal Title <span class="text-red-500">*</span></label>
                <input type="text" name="title" value="{{ old('title') }}" required placeholder="e.g. Score 80% in End-of-Term Exams"
                       class="w-full text-sm border border-gray-200 dark:border-slate-600 rounded-xl px-4 py-2.5 bg-white dark:bg-slate-800 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-emerald-500 @error('title') border-red-400 @enderror">
                @error('title')<p class="text-xs text-red-500 mt-1">{{ $message }}</p>@enderror
            </div>

            <div>
                <label class="block text-sm font-semibold text-gray-700 dark:text-slate-300 mb-1.5">Description</label>
                <textarea name="description" rows="3" placeholder="What does success look like?"
                          class="w-full text-sm border border-gray-200 dark:border-slate-600 rounded-xl px-4 py-2.5 bg-white dark:bg-slate-800 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-emerald-500 resize-none">{{ old('description') }}</textarea>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-semibold text-gray-700 dark:text-slate-300 mb-1.5">Category <span class="text-red-500">*</span></label>
                    <select name="category" required
                            class="w-full text-sm border border-gray-200 dark:border-slate-600 rounded-xl px-4 py-2.5 bg-white dark:bg-slate-800 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-emerald-500">
                        <option value="academic"       {{ old('category','academic') === 'academic' ? 'selected' : '' }}>Academic</option>
                        <option value="personal"       {{ old('category') === 'personal' ? 'selected' : '' }}>Personal</option>
                        <option value="extracurricular" {{ old('category') === 'extracurricular' ? 'selected' : '' }}>Extracurricular</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-semibold text-gray-700 dark:text-slate-300 mb-1.5">Target Date</label>
                    <input type="date" name="target_date" value="{{ old('target_date') }}"
                           min="{{ today()->addDay()->format('Y-m-d') }}"
                           class="w-full text-sm border border-gray-200 dark:border-slate-600 rounded-xl px-4 py-2.5 bg-white dark:bg-slate-800 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-emerald-500">
                </div>
            </div>

            <div class="flex gap-3 pt-2">
                <button type="submit"
                        class="flex-1 bg-emerald-600 hover:bg-emerald-700 text-white font-semibold text-sm rounded-xl py-2.5 transition-colors">
                    Save Goal
                </button>
                <a href="{{ route('student.planner') }}"
                   class="flex-1 text-center border border-gray-200 dark:border-slate-600 text-gray-600 dark:text-slate-300 font-semibold text-sm rounded-xl py-2.5 hover:bg-gray-50 dark:hover:bg-slate-800 transition-colors">
                    Cancel
                </a>
            </div>
        </form>
    </div>
</div>
@endsection
