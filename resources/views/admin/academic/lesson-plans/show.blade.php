@extends('layouts.app')
@section('page_title', 'Lesson Plan — Week ' . $plan->week_number)

@section('breadcrumb')
    <a href="{{ route('admin.academic.years') }}" class="hover:text-emerald-600">Academic</a>
    <span class="mx-2 text-gray-400">/</span>
    <a href="{{ route('admin.academic.lesson-plans.index') }}" class="hover:text-emerald-600">Lesson Plans</a>
    <span class="mx-2 text-gray-400">/</span>
    <span class="text-gray-700 dark:text-gray-300">Week {{ $plan->week_number }} — {{ $plan->subject?->name }}</span>
@endsection

@section('content')
@php $badge = $plan->statusBadge(); @endphp
<div class="max-w-3xl space-y-6">

@if(session('success'))
<div class="rounded-xl bg-emerald-50 dark:bg-emerald-900/20 border border-emerald-200 dark:border-emerald-800 px-4 py-3 text-sm text-emerald-700 dark:text-emerald-400">
    {{ session('success') }}
</div>
@endif

{{-- Header --}}
<div class="flex flex-col sm:flex-row sm:items-start justify-between gap-4">
    <div>
        <div class="flex items-center gap-3 flex-wrap mb-1">
            <h1 class="text-xl font-bold text-gray-900 dark:text-white">{{ $plan->title }}</h1>
            <span class="text-[11px] font-semibold px-2.5 py-1 rounded-full {{ $badge['bg'] }} {{ $badge['color'] }}">
                {{ $badge['label'] }}
            </span>
        </div>
        <p class="text-sm text-gray-500 dark:text-gray-400">
            {{ $plan->teacher?->name }} &middot;
            {{ $plan->subject?->name }} &middot;
            {{ $plan->class_?->name }} &middot;
            Week {{ $plan->week_number }} ({{ $plan->week_start_date->format('d M Y') }}) &middot;
            {{ $plan->term?->name }}, {{ $plan->term?->academicYear?->name }}
        </p>
        @if($plan->schemeWeek)
        <p class="text-xs text-emerald-600 dark:text-emerald-400 mt-1">
            Linked to scheme: <em>{{ $plan->schemeWeek->scheme?->title }}</em>
        </p>
        @endif
    </div>
    <div class="flex items-center gap-2 flex-shrink-0 flex-wrap">
        @if($plan->isEditable())
        <a href="{{ route('admin.academic.lesson-plans.edit', $plan) }}"
           class="text-sm font-semibold px-4 py-2 rounded-xl border border-gray-200 dark:border-slate-600 text-gray-600 dark:text-slate-300 hover:bg-gray-50 dark:hover:bg-slate-800 transition-colors">
            Edit
        </a>
        @endif
        @if($plan->isEditable())
        <form method="POST" action="{{ route('admin.academic.lesson-plans.submit', $plan) }}">
            @csrf @method('PATCH')
            <button type="submit" class="text-sm font-semibold px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white transition-colors">
                Submit for Review
            </button>
        </form>
        @endif
        @if($plan->isDraft())
        <form method="POST" action="{{ route('admin.academic.lesson-plans.destroy', $plan) }}"
              onsubmit="return confirm('Delete this lesson plan?')">
            @csrf @method('DELETE')
            <button type="submit" class="text-sm font-semibold px-4 py-2 rounded-xl border border-red-200 dark:border-red-800 text-red-600 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-900/20 transition-colors">
                Delete
            </button>
        </form>
        @endif
    </div>
</div>

{{-- Review result banner --}}
@if($plan->isApproved())
<div class="rounded-xl bg-emerald-50 dark:bg-emerald-900/20 border border-emerald-200 dark:border-emerald-800 px-5 py-4">
    <div class="flex items-center gap-2 mb-1">
        <svg class="w-4 h-4 text-emerald-600 dark:text-emerald-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        <p class="text-sm font-semibold text-emerald-800 dark:text-emerald-300">Approved</p>
    </div>
    <p class="text-xs text-emerald-700 dark:text-emerald-400">
        Approved by {{ $plan->reviewer?->name }} on {{ $plan->reviewed_at?->format('d M Y, H:i') }}
    </p>
</div>
@elseif($plan->isReturned())
<div class="rounded-xl bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800 px-5 py-4">
    <div class="flex items-center gap-2 mb-1">
        <svg class="w-4 h-4 text-amber-600 dark:text-amber-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        <p class="text-sm font-semibold text-amber-800 dark:text-amber-300">Returned for Revision</p>
    </div>
    <p class="text-xs text-amber-700 dark:text-amber-400 mt-0.5">
        By {{ $plan->reviewer?->name }} on {{ $plan->reviewed_at?->format('d M Y, H:i') }}
    </p>
    <p class="text-sm text-amber-800 dark:text-amber-300 mt-2">{{ $plan->review_comment }}</p>
</div>
@endif

{{-- Reviewer actions (for submitted plans) --}}
@if($plan->isSubmitted())
@can('approve_lesson_plans')
<div class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-200 dark:border-slate-700/60 p-5 space-y-4"
     x-data="{ returning: false }">
    <p class="text-sm font-bold text-gray-900 dark:text-white">Review Actions</p>
    <div class="flex gap-3 flex-wrap">
        <form method="POST" action="{{ route('admin.academic.lesson-plans.approve', $plan) }}">
            @csrf @method('PATCH')
            <button type="submit"
                    class="bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold px-5 py-2.5 rounded-xl transition-colors">
                Approve
            </button>
        </form>
        <button type="button" @click="returning = !returning"
                class="bg-amber-50 dark:bg-amber-900/20 hover:bg-amber-100 dark:hover:bg-amber-900/30 text-amber-700 dark:text-amber-400 border border-amber-200 dark:border-amber-700 text-sm font-semibold px-5 py-2.5 rounded-xl transition-colors">
            Return for Revision
        </button>
    </div>
    <div x-show="returning" x-transition>
        <form method="POST" action="{{ route('admin.academic.lesson-plans.return', $plan) }}" class="space-y-3">
            @csrf @method('PATCH')
            <textarea name="review_comment" required rows="3" maxlength="2000"
                      placeholder="Explain what needs to be revised…"
                      class="w-full text-sm border border-gray-200 dark:border-slate-600 rounded-xl px-3 py-2.5 bg-white dark:bg-slate-800 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-amber-500 resize-none"></textarea>
            <div class="flex gap-3">
                <button type="submit"
                        class="bg-amber-500 hover:bg-amber-600 text-white text-sm font-semibold px-5 py-2 rounded-xl transition-colors">
                    Return Plan
                </button>
                <button type="button" @click="returning = false"
                        class="text-sm text-gray-400 dark:text-slate-500 hover:text-gray-600 dark:hover:text-slate-300">Cancel</button>
            </div>
        </form>
    </div>
</div>
@endcan
@endif

{{-- Plan body --}}
<div class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-200 dark:border-slate-700/60 divide-y divide-gray-50 dark:divide-slate-700/40">
    @foreach([
        ['topic',               'Topic'],
        ['objectives',          'Learning Objectives'],
        ['introduction',        'Introduction / Set Induction'],
        ['development',         'Lesson Development'],
        ['conclusion',          'Conclusion'],
        ['assessment_methods',  'Assessment Methods'],
        ['resources_materials', 'Resources & Materials'],
        ['remarks',             'Remarks'],
    ] as [$field, $label])
    @if($plan->$field)
    <div class="px-5 py-4">
        <p class="text-[10px] font-semibold text-gray-400 dark:text-slate-500 uppercase tracking-wide mb-1">{{ $label }}</p>
        <p class="text-sm text-gray-800 dark:text-slate-200 whitespace-pre-line">{{ $plan->$field }}</p>
    </div>
    @endif
    @endforeach
</div>

</div>
@endsection
