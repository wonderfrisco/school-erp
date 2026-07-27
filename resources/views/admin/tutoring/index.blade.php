@extends('layouts.app')
@section('page_title', 'Peer Tutoring')

@section('breadcrumb')
    <span class="text-gray-700 dark:text-gray-300">Peer Tutoring</span>
@endsection

@section('content')
<div class="space-y-6">

<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-gray-900 dark:text-white">Peer Tutoring Requests</h1>
        <p class="text-sm text-gray-500 dark:text-slate-400 mt-0.5">Moderate student-to-student help requests</p>
    </div>
</div>

@if(session('success'))
<div class="rounded-xl bg-emerald-50 dark:bg-emerald-900/20 border border-emerald-200 dark:border-emerald-500/30 px-4 py-3 text-sm text-emerald-800 dark:text-emerald-300">
    {{ session('success') }}
</div>
@endif

{{-- Stats --}}
<div class="grid grid-cols-3 gap-4">
    @foreach([['Open','open','emerald'],['Matched','matched','blue'],['Closed','closed','gray']] as [$label,$key,$color])
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-200 dark:border-slate-700/60 p-4 text-center">
        <p class="text-2xl font-bold text-gray-900 dark:text-white">{{ $stats[$key] }}</p>
        <p class="text-xs text-gray-500 dark:text-slate-400 mt-0.5">{{ $label }}</p>
    </div>
    @endforeach
</div>

{{-- Filter --}}
<form method="GET" class="flex gap-2">
    <select name="status" onchange="this.form.submit()"
            class="text-sm border border-gray-200 dark:border-slate-600 rounded-xl px-3 py-2 bg-white dark:bg-slate-800 text-gray-700 dark:text-slate-300 focus:outline-none focus:ring-2 focus:ring-emerald-500">
        <option value="">All Statuses</option>
        <option value="open"    {{ request('status') === 'open'    ? 'selected' : '' }}>Open</option>
        <option value="matched" {{ request('status') === 'matched' ? 'selected' : '' }}>Matched</option>
        <option value="closed"  {{ request('status') === 'closed'  ? 'selected' : '' }}>Closed</option>
    </select>
</form>

<div class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-200 dark:border-slate-700/60 overflow-hidden">
    <div class="overflow-x-auto">
    <table class="w-full text-sm">
        <thead>
            <tr class="bg-gray-50 dark:bg-slate-800/50 border-b border-gray-100 dark:border-slate-700/60">
                <th class="px-5 py-3 text-left text-[11px] font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wide">Student</th>
                <th class="px-5 py-3 text-left text-[11px] font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wide">Request</th>
                <th class="px-5 py-3 text-left text-[11px] font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wide hidden sm:table-cell">Responses</th>
                <th class="px-5 py-3 text-left text-[11px] font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wide">Status</th>
                <th class="px-5 py-3 text-left text-[11px] font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wide hidden md:table-cell">Posted</th>
                <th class="px-5 py-3"></th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-50 dark:divide-slate-700/40">
        @forelse($requests as $req)
        <tr class="hover:bg-gray-50/60 dark:hover:bg-slate-800/30 transition-colors">
            <td class="px-5 py-3.5">
                <p class="font-semibold text-gray-900 dark:text-white">{{ $req->student->full_name }}</p>
                <p class="text-xs text-gray-400 dark:text-slate-500">{{ $req->student->index_number }}</p>
            </td>
            <td class="px-5 py-3.5">
                <p class="font-medium text-gray-900 dark:text-white leading-tight">{{ Str::limit($req->title, 50) }}</p>
                <p class="text-xs text-emerald-600 dark:text-emerald-400">{{ $req->subject->name }}</p>
            </td>
            <td class="px-5 py-3.5 text-sm text-gray-700 dark:text-slate-300 hidden sm:table-cell">
                {{ $req->responses_count }}
            </td>
            <td class="px-5 py-3.5">
                <span class="text-[11px] font-semibold px-2.5 py-1 rounded-full {{ $req->statusBadge() }}">
                    {{ ucfirst($req->status) }}
                </span>
            </td>
            <td class="px-5 py-3.5 text-xs text-gray-400 dark:text-slate-500 hidden md:table-cell">
                {{ $req->created_at->format('d M Y') }}
            </td>
            <td class="px-5 py-3.5">
                @if($req->isOpen() || $req->isMatched())
                <form method="POST" action="{{ route('admin.tutoring.close', $req) }}">
                    @csrf @method('PATCH')
                    <button type="submit" onclick="return confirm('Close this request?')"
                            class="text-xs text-red-500 hover:text-red-700 dark:text-red-400 dark:hover:text-red-300 font-medium transition-colors">
                        Close
                    </button>
                </form>
                @else
                <span class="text-xs text-gray-300 dark:text-slate-600">—</span>
                @endif
            </td>
        </tr>
        @empty
        <tr>
            <td colspan="6" class="px-5 py-16 text-center text-sm text-gray-400 dark:text-slate-500">
                No tutoring requests found.
            </td>
        </tr>
        @endforelse
        </tbody>
    </table>
    </div>
</div>

{{ $requests->links() }}

</div>
@endsection
