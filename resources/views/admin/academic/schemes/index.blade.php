@extends('layouts.app')
@section('page_title', 'Schemes of Work')

@section('breadcrumb')
    <a href="{{ route('admin.academic.years') }}" class="hover:text-emerald-600">Academic</a>
    <span class="mx-2 text-gray-400">/</span>
    <span class="text-gray-700 dark:text-gray-300">Schemes of Work</span>
@endsection

@section('content')
<div class="space-y-6">

@if(session('success'))
<div class="rounded-xl bg-emerald-50 dark:bg-emerald-900/20 border border-emerald-200 dark:border-emerald-800 px-4 py-3 text-sm text-emerald-700 dark:text-emerald-400">
    {{ session('success') }}
</div>
@endif

{{-- Header --}}
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-gray-900 dark:text-white">Schemes of Work</h1>
        <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">Term-level curriculum maps per subject and class</p>
    </div>
    <a href="{{ route('admin.academic.schemes.create') }}"
       class="inline-flex items-center gap-2 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold px-4 py-2.5 rounded-xl transition-colors">
        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
        New Scheme
    </a>
</div>

{{-- Filters --}}
<form method="GET" class="flex flex-wrap gap-2 items-end">
    <select name="term_id" onchange="this.form.submit()"
            class="text-sm border border-gray-200 dark:border-slate-600 rounded-xl px-3 py-2 bg-white dark:bg-slate-800 text-gray-700 dark:text-slate-300 focus:outline-none focus:ring-2 focus:ring-emerald-500">
        <option value="">All Terms</option>
        @foreach($terms as $t)
        <option value="{{ $t->id }}" {{ request('term_id') == $t->id ? 'selected' : '' }}>
            {{ $t->name }} — {{ $t->academicYear?->name }}
        </option>
        @endforeach
    </select>
    <select name="subject_id" onchange="this.form.submit()"
            class="text-sm border border-gray-200 dark:border-slate-600 rounded-xl px-3 py-2 bg-white dark:bg-slate-800 text-gray-700 dark:text-slate-300 focus:outline-none focus:ring-2 focus:ring-emerald-500">
        <option value="">All Subjects</option>
        @foreach($subjects as $s)
        <option value="{{ $s->id }}" {{ request('subject_id') == $s->id ? 'selected' : '' }}>{{ $s->name }}</option>
        @endforeach
    </select>
    <select name="class_id" onchange="this.form.submit()"
            class="text-sm border border-gray-200 dark:border-slate-600 rounded-xl px-3 py-2 bg-white dark:bg-slate-800 text-gray-700 dark:text-slate-300 focus:outline-none focus:ring-2 focus:ring-emerald-500">
        <option value="">All Classes</option>
        @foreach($classes as $c)
        <option value="{{ $c->id }}" {{ request('class_id') == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
        @endforeach
    </select>
    <select name="status" onchange="this.form.submit()"
            class="text-sm border border-gray-200 dark:border-slate-600 rounded-xl px-3 py-2 bg-white dark:bg-slate-800 text-gray-700 dark:text-slate-300 focus:outline-none focus:ring-2 focus:ring-emerald-500">
        <option value="">All Statuses</option>
        <option value="draft"     {{ request('status') === 'draft'     ? 'selected' : '' }}>Draft</option>
        <option value="published" {{ request('status') === 'published' ? 'selected' : '' }}>Published</option>
    </select>
    @if(request()->hasAny(['term_id','subject_id','class_id','status']))
    <a href="{{ route('admin.academic.schemes.index') }}" class="text-sm text-gray-400 dark:text-slate-500 hover:text-gray-600 dark:hover:text-slate-300 py-2">Clear</a>
    @endif
</form>

{{-- Table --}}
<div class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-200 dark:border-slate-700/60 overflow-hidden">
    <div class="overflow-x-auto">
    <table class="w-full text-sm">
        <thead>
            <tr class="bg-gray-50 dark:bg-slate-800/50 border-b border-gray-100 dark:border-slate-700/60">
                <th class="px-5 py-3 text-left text-[11px] font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wide">Subject</th>
                <th class="px-5 py-3 text-left text-[11px] font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wide">Class</th>
                <th class="px-5 py-3 text-left text-[11px] font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wide hidden sm:table-cell">Term</th>
                <th class="px-5 py-3 text-center text-[11px] font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wide">Weeks</th>
                <th class="px-5 py-3 text-left text-[11px] font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wide">Status</th>
                <th class="px-5 py-3 text-left text-[11px] font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wide hidden md:table-cell">Created by</th>
                <th class="px-5 py-3"></th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-50 dark:divide-slate-700/40">
        @forelse($schemes as $scheme)
        @php $badge = $scheme->statusBadge(); @endphp
        <tr class="hover:bg-gray-50/60 dark:hover:bg-slate-800/30 transition-colors">
            <td class="px-5 py-3.5 font-semibold text-gray-900 dark:text-white">{{ $scheme->subject?->name }}</td>
            <td class="px-5 py-3.5 text-gray-700 dark:text-slate-300">{{ $scheme->class_?->name }}</td>
            <td class="px-5 py-3.5 text-gray-500 dark:text-slate-400 hidden sm:table-cell text-xs">
                {{ $scheme->term?->name }}<br>
                <span class="text-gray-400 dark:text-slate-500">{{ $scheme->term?->academicYear?->name }}</span>
            </td>
            <td class="px-5 py-3.5 text-center">
                <span class="font-semibold text-gray-900 dark:text-white">{{ $scheme->weeks_count }}</span>
                <span class="text-gray-400 dark:text-slate-500 text-xs">/20</span>
            </td>
            <td class="px-5 py-3.5">
                <span class="text-[11px] font-semibold px-2.5 py-1 rounded-full {{ $badge['bg'] }} {{ $badge['color'] }}">
                    {{ $badge['label'] }}
                </span>
            </td>
            <td class="px-5 py-3.5 text-xs text-gray-400 dark:text-slate-500 hidden md:table-cell">
                {{ $scheme->createdBy?->name }}<br>{{ $scheme->created_at->format('d M Y') }}
            </td>
            <td class="px-5 py-3.5 text-right">
                <a href="{{ route('admin.academic.schemes.show', $scheme) }}"
                   class="text-sm font-semibold text-emerald-600 dark:text-emerald-400 hover:underline">
                    View →
                </a>
            </td>
        </tr>
        @empty
        <tr>
            <td colspan="7" class="px-5 py-16 text-center text-sm text-gray-400 dark:text-slate-500">
                No schemes of work found.
                <a href="{{ route('admin.academic.schemes.create') }}" class="text-emerald-600 dark:text-emerald-400 hover:underline ml-1">Create the first one</a>.
            </td>
        </tr>
        @endforelse
        </tbody>
    </table>
    </div>
</div>

{{ $schemes->links() }}

</div>
@endsection
