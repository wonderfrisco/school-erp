@extends('layouts.app')
@section('page_title','Import Alumni')
@section('breadcrumb')
    <a href="{{ route('admin.alumni.overview') }}" class="hover:text-primary-600">Alumni</a>
    <span class="mx-2">/</span><span>Import</span>
@endsection

@section('content')
<div class="max-w-3xl space-y-5">
    <div>
        <h1 class="text-xl font-bold text-gray-900 dark:text-white tracking-tight">Import alumni</h1>
        <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">
            For old students who left before the school used this system. Graduates from the system are added automatically.
        </p>
    </div>

    @if($result)
    <div class="card space-y-2">
        <p class="text-sm font-semibold text-gray-900 dark:text-white">
            {{ number_format($result['created']) }} added · {{ count($result['skipped']) }} already on record · {{ count($result['errors']) }} with problems
        </p>
        @if($result['errors'])
        <div class="rounded-lg bg-red-50 dark:bg-red-500/10 p-3 text-xs text-red-700 dark:text-red-300 max-h-48 overflow-y-auto space-y-0.5">
            @foreach($result['errors'] as $e)<p>{{ $e }}</p>@endforeach
        </div>
        <p class="text-[11px] text-gray-400">Fix those rows and import the file again — rows already added will be skipped, not duplicated.</p>
        @endif
        @if($result['skipped'])
        <details class="text-xs text-gray-500"><summary class="cursor-pointer">Show skipped rows</summary>
            <div class="mt-2 max-h-48 overflow-y-auto space-y-0.5">@foreach($result['skipped'] as $s)<p>{{ $s }}</p>@endforeach</div>
        </details>
        @endif
    </div>
    @endif

    <div class="card space-y-4">
        <ol class="text-sm text-gray-600 dark:text-gray-300 list-decimal pl-5 space-y-1">
            <li><a href="{{ route('admin.alumni.import.template') }}" class="text-primary-600 font-semibold hover:underline">Download the template</a> and fill one row per person (up to {{ number_format($max) }} rows).</li>
            <li><strong>Full name</strong>, <strong>Index number</strong> and <strong>Graduation year</strong> are required. The rest are optional: {{ implode(', ', array_slice($columns, 3)) }}.</li>
            <li>Upload it below. Anyone whose index number is already on record is skipped.</li>
        </ol>
        <form method="POST" action="{{ route('admin.alumni.import.store') }}" enctype="multipart/form-data" class="flex flex-wrap gap-3 items-center">
            @csrf
            <input type="file" name="file" required accept=".xlsx,.xls,.csv" class="text-sm">
            <button class="btn-primary">Import</button>
        </form>
        @error('file')<p class="text-xs text-red-600">{{ $message }}</p>@enderror
        <p class="text-[11px] text-gray-400 leading-relaxed">
            Imported alumni can log in to the alumni portal right away with their index number; the login code is texted to the phone on the sheet.
            Their phone counts as unconfirmed until they log in and confirm it.
        </p>
    </div>
</div>
@endsection
