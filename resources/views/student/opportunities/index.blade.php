@extends('student.layout')
@section('page_title', 'Opportunities')

@section('content')
<div class="space-y-5">
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-gray-900 dark:text-white">Opportunities</h1>
        <p class="text-sm text-gray-500 dark:text-slate-400 mt-0.5">Internships, scholarships and jobs shared by old students of your school and checked by your teachers.</p>
    </div>

    <div class="flex gap-2 flex-wrap">
        <a href="{{ route('student.opportunities') }}" class="px-3 py-1.5 rounded-full text-xs font-semibold {{ !$type ? 'bg-emerald-600 text-white' : 'bg-white dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-gray-600 dark:text-slate-300' }}">All</a>
        @foreach(\App\Models\AlumniOpportunity::TYPES as $key => $label)
        <a href="{{ route('student.opportunities', ['type' => $key]) }}" class="px-3 py-1.5 rounded-full text-xs font-semibold {{ $type === $key ? 'bg-emerald-600 text-white' : 'bg-white dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-gray-600 dark:text-slate-300' }}">{{ $label }}</a>
        @endforeach
    </div>

    <div class="space-y-3">
        @forelse($opportunities as $o)
        @include('alumni._opportunity', ['o' => $o])
        @empty
        <div class="rounded-2xl border border-dashed border-gray-200 dark:border-slate-700 py-12 text-center text-sm text-gray-400">Nothing posted right now. Check back soon.</div>
        @endforelse
        {{ $opportunities->links() }}
    </div>

    <p class="text-xs text-gray-400">Never pay money to apply for a job or scholarship. If something looks wrong, tell a teacher.</p>
</div>
@endsection
