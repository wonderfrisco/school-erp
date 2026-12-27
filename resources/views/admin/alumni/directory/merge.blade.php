@extends('layouts.app')
@section('page_title','Merge Alumni Records')
@section('breadcrumb')
    <a href="{{ route('admin.alumni.overview') }}" class="hover:text-primary-600">Alumni</a>
    <span class="mx-2">/</span><a href="{{ route('admin.alumni.directory.show', $keep) }}" class="hover:text-primary-600">{{ $keep->full_name }}</a>
    <span class="mx-2">/</span><span>Merge</span>
@endsection

@section('content')
@php
    $fields = [
        'Name' => 'full_name', 'Index number' => 'index_number', 'Year' => 'graduation_year', 'Programme' => 'program',
        'Phone' => 'phone_number', 'Email' => 'email', 'Job title' => 'job_title', 'Employer' => 'employer',
        'Town' => 'current_location', 'Portal account' => 'user_id', 'Student record' => 'student_id',
    ];
    $show = fn ($a, $f) => in_array($f, ['user_id', 'student_id'], true) ? ($a->{$f} ? 'Yes' : '—') : ($a->{$f} ?: '—');
@endphp
<div class="max-w-4xl space-y-5">
    <div>
        <h1 class="text-xl font-bold text-gray-900 dark:text-white tracking-tight">Merge duplicate records</h1>
        <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">
            The record on the left is kept. Its blank fields are filled from the duplicate, everything linked to the duplicate
            (dues, donations, education, offices, mentoring, posts) moves across, and the duplicate is deleted. This cannot be undone.
        </p>
    </div>

    <div class="card p-0 overflow-hidden">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 dark:bg-white/[0.02]">
                <tr>
                    <th class="px-5 py-2.5 text-left text-[11px] font-semibold text-gray-500 uppercase w-40"></th>
                    <th class="px-4 py-2.5 text-left text-[11px] font-semibold text-emerald-600 uppercase">Keep</th>
                    <th class="px-4 py-2.5 text-left text-[11px] font-semibold text-red-500 uppercase">Duplicate — will be removed</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50 dark:divide-white/[0.04]">
                @foreach($fields as $label => $f)
                @php $k = $show($keep, $f); $d = $show($duplicate, $f); $fills = $k === '—' && $d !== '—'; @endphp
                <tr>
                    <td class="px-5 py-2 text-xs text-gray-500">{{ $label }}</td>
                    <td class="px-4 py-2 {{ $fills ? 'text-emerald-700 font-semibold' : 'text-gray-900 dark:text-white' }}">{{ $fills ? $d.' (from duplicate)' : $k }}</td>
                    <td class="px-4 py-2 text-gray-500">{{ $d }}</td>
                </tr>
                @endforeach
                @foreach($keepCounts as $label => $n)
                <tr>
                    <td class="px-5 py-2 text-xs text-gray-500">{{ $label }}</td>
                    <td class="px-4 py-2 text-gray-900 dark:text-white">{{ $n + $dupCounts[$label] }} after merge</td>
                    <td class="px-4 py-2 text-gray-500">{{ $dupCounts[$label] }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    @if($keep->user_id && $duplicate->user_id)
    <p class="text-xs text-amber-700 bg-amber-50 border border-amber-200 rounded-lg px-3 py-2">Both records have a portal login. The duplicate's login will be switched off; the person keeps using the kept record's index number.</p>
    @endif

    <div class="flex justify-between gap-3">
        <a href="{{ route('admin.alumni.directory.show', $keep) }}" class="btn-secondary">Cancel</a>
        <form method="POST" action="{{ route('admin.alumni.directory.merge', [$keep, $duplicate]) }}" onsubmit="return confirm('Merge these records? This cannot be undone.')">
            @csrf
            <button class="btn-primary">Merge into {{ $keep->full_name }}</button>
        </form>
    </div>
</div>
@endsection
