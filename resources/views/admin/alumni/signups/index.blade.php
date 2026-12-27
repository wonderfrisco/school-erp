@extends('layouts.app')
@section('page_title','Pending Alumni Sign-ups')
@section('breadcrumb')
    <a href="{{ route('admin.alumni.overview') }}" class="hover:text-primary-600">Alumni</a>
    <span class="mx-2">/</span><span>Pending Sign-ups</span>
@endsection

@section('content')
<div class="space-y-5">
    <div>
        <h1 class="text-xl font-bold text-gray-900 dark:text-white tracking-tight">Pending Sign-ups</h1>
        <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">
            People who signed up on the alumni portal but did not match a former student's index number and date of birth.
            Their phone number has already been confirmed by SMS code. Check their details before approving.
        </p>
    </div>

    <div class="card p-0 overflow-hidden">
        @if($signups->isEmpty())
        <div class="py-16 text-center">
            <p class="text-sm font-semibold text-gray-700 dark:text-gray-200">No pending sign-ups</p>
            <p class="text-xs text-gray-400 mt-1">Sign-ups that match the school's records are approved automatically.</p>
        </div>
        @else
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 dark:bg-white/[0.02] border-b border-gray-100 dark:border-white/5">
                    <tr>
                        <th class="px-5 py-3 text-left text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Name</th>
                        <th class="px-4 py-3 text-left text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Index No.</th>
                        <th class="px-4 py-3 text-left text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Year</th>
                        <th class="px-4 py-3 text-left text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Date of birth</th>
                        <th class="px-4 py-3 text-left text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Phone / Email</th>
                        <th class="px-4 py-3 text-left text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Submitted</th>
                        <th class="px-5 py-3 text-right text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Decision</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50 dark:divide-white/[0.04]">
                    @foreach($signups as $s)
                    @php
                        $d = $s->signup_details ?? [];
                        $match = isset($d['existing_alumni_id']) ? $existing->get($d['existing_alumni_id']) : null;
                    @endphp
                    <tr class="align-top">
                        <td class="px-5 py-3.5">
                            <p class="font-semibold text-gray-900 dark:text-white">{{ $d['full_name'] ?? $s->full_name }}</p>
                            @if($match)
                            <p class="text-[11px] text-amber-600 mt-0.5">
                                Index number already on record as
                                <a href="{{ route('admin.alumni.directory.show', $match) }}" class="underline">{{ $match->full_name }} ({{ $match->graduation_year }})</a>
                                — approving updates that record.
                            </p>
                            @endif
                        </td>
                        <td class="px-4 py-3.5 font-mono text-xs text-gray-600 dark:text-gray-300">{{ $s->index_number }}</td>
                        <td class="px-4 py-3.5 text-gray-600 dark:text-gray-300">{{ $d['graduation_year'] ?? $s->graduation_year }}</td>
                        <td class="px-4 py-3.5 text-gray-600 dark:text-gray-300">{{ isset($d['date_of_birth']) ? school_date($d['date_of_birth']) : '—' }}</td>
                        <td class="px-4 py-3.5 text-gray-600 dark:text-gray-300">
                            <p>{{ $d['phone_number'] ?? '—' }} <span class="text-[10px] font-semibold text-emerald-600">confirmed</span></p>
                            @if(!empty($d['email']))<p class="text-xs text-gray-400">{{ $d['email'] }}</p>@endif
                        </td>
                        <td class="px-4 py-3.5 text-xs text-gray-400">{{ $s->created_at?->diffForHumans() }}</td>
                        <td class="px-5 py-3.5">
                            <div class="flex justify-end gap-2">
                                <form method="POST" action="{{ route('admin.alumni.signups.approve', $s) }}">
                                    @csrf
                                    <button type="submit" class="btn-primary text-xs px-3 py-1.5">Approve</button>
                                </form>
                                <form method="POST" action="{{ route('admin.alumni.signups.reject', $s) }}"
                                      onsubmit="return confirm('Reject this sign-up? It will be deleted.')">
                                    @csrf
                                    <button type="submit" class="btn-secondary text-xs px-3 py-1.5 text-red-600 dark:text-red-400">Reject</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if($signups->hasPages())
        <div class="px-5 py-3 border-t border-gray-100 dark:border-white/5">{{ $signups->links() }}</div>
        @endif
        @endif
    </div>
</div>
@endsection
