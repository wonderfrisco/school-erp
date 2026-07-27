@extends('layouts.app')
@section('page_title', 'New Scheme of Work')

@section('breadcrumb')
    <a href="{{ route('admin.academic.years') }}" class="hover:text-emerald-600">Academic</a>
    <span class="mx-2 text-gray-400">/</span>
    <a href="{{ route('admin.academic.schemes.index') }}" class="hover:text-emerald-600">Schemes of Work</a>
    <span class="mx-2 text-gray-400">/</span>
    <span class="text-gray-700 dark:text-gray-300">New</span>
@endsection

@section('content')
<div class="max-w-2xl space-y-6">

@if($errors->any())
<div class="rounded-xl bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 px-4 py-3 text-sm text-red-700 dark:text-red-400">
    @foreach($errors->all() as $e)<p>• {{ $e }}</p>@endforeach
</div>
@endif

<div>
    <h1 class="text-2xl font-bold tracking-tight text-gray-900 dark:text-white">New Scheme of Work</h1>
    <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">Define a term-level curriculum map for a subject and class.</p>
</div>

<form method="POST" action="{{ route('admin.academic.schemes.store') }}" class="space-y-5">
@csrf

<div class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-200 dark:border-slate-700/60 p-6 space-y-4">

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
            <label class="block text-xs font-semibold text-gray-600 dark:text-slate-400 uppercase tracking-wide mb-1.5">Subject *</label>
            <select name="subject_id" required
                    class="w-full text-sm border border-gray-200 dark:border-slate-600 rounded-xl px-3 py-2.5 bg-white dark:bg-slate-800 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-emerald-500">
                <option value="">Select subject…</option>
                @foreach($subjects as $s)
                <option value="{{ $s->id }}" {{ old('subject_id') == $s->id ? 'selected' : '' }}>{{ $s->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs font-semibold text-gray-600 dark:text-slate-400 uppercase tracking-wide mb-1.5">Class *</label>
            <select name="class_id" required
                    class="w-full text-sm border border-gray-200 dark:border-slate-600 rounded-xl px-3 py-2.5 bg-white dark:bg-slate-800 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-emerald-500">
                <option value="">Select class…</option>
                @foreach($classes as $c)
                <option value="{{ $c->id }}" {{ old('class_id') == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <div>
        <label class="block text-xs font-semibold text-gray-600 dark:text-slate-400 uppercase tracking-wide mb-1.5">Term *</label>
        <select name="term_id" required
                class="w-full text-sm border border-gray-200 dark:border-slate-600 rounded-xl px-3 py-2.5 bg-white dark:bg-slate-800 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-emerald-500">
            <option value="">Select term…</option>
            @foreach($terms as $t)
            <option value="{{ $t->id }}" {{ old('term_id') == $t->id ? 'selected' : '' }}>
                {{ $t->name }} — {{ $t->academicYear?->name }}
            </option>
            @endforeach
        </select>
    </div>

    <div>
        <label class="block text-xs font-semibold text-gray-600 dark:text-slate-400 uppercase tracking-wide mb-1.5">Title *</label>
        <input type="text" name="title" required value="{{ old('title') }}" maxlength="200"
               placeholder="e.g. Mathematics Scheme — Term 1, 2025/26"
               class="w-full text-sm border border-gray-200 dark:border-slate-600 rounded-xl px-3 py-2.5 bg-white dark:bg-slate-800 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-emerald-500">
    </div>

    <div>
        <label class="block text-xs font-semibold text-gray-600 dark:text-slate-400 uppercase tracking-wide mb-1.5">Description</label>
        <textarea name="description" rows="2" maxlength="1000"
                  class="w-full text-sm border border-gray-200 dark:border-slate-600 rounded-xl px-3 py-2.5 bg-white dark:bg-slate-800 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-emerald-500 resize-none"
                  placeholder="Optional overview…">{{ old('description') }}</textarea>
    </div>

</div>

<div class="flex items-center gap-3">
    <button type="submit"
            class="bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold px-6 py-2.5 rounded-xl transition-colors">
        Create Scheme
    </button>
    <a href="{{ route('admin.academic.schemes.index') }}"
       class="text-sm text-gray-500 dark:text-slate-400 hover:text-gray-700 dark:hover:text-slate-200">
        Cancel
    </a>
</div>

</form>
</div>
@endsection
