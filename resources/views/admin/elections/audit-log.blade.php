@extends('layouts.app')
@section('page_title', 'Audit Log — ' . $vote->name)

@section('breadcrumb')
    <a href="{{ route('admin.elections.index') }}" class="hover:text-primary-600">Elections</a>
    <span class="mx-2">/</span>
    <a href="{{ route('admin.elections.show', $vote) }}" class="hover:text-primary-600">{{ $vote->name }}</a>
    <span class="mx-2">/</span>
    <span>Audit Log</span>
@endsection

@section('content')
<div class="space-y-6">

    @include('admin.elections.partials._election-nav')

    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-xl font-bold text-gray-900 dark:text-white">Audit Log</h1>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">All recorded actions for this election (newest first)</p>
        </div>
        <a href="{{ route('admin.elections.show', $vote) }}" class="btn-secondary text-sm">← Back</a>
    </div>

    @if($logs->isEmpty())
    <div class="card text-center py-14">
        <svg class="w-10 h-10 text-gray-200 dark:text-gray-700 mx-auto mb-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                  d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
        </svg>
        <p class="text-sm text-gray-400">No audit entries found for this election.</p>
    </div>
    @else
    <div class="card p-0 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-gray-100 dark:border-white/5 bg-gray-50 dark:bg-white/[0.02]">
                        <th class="text-left px-5 py-3 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide w-40">When</th>
                        <th class="text-left px-5 py-3 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide">Action</th>
                        <th class="text-left px-5 py-3 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide">Description</th>
                        <th class="text-left px-5 py-3 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide w-36">Actor</th>
                        <th class="text-left px-5 py-3 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide w-32">IP</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50 dark:divide-white/[0.03]">
                    @foreach($logs as $log)
                    @php
                        $actor   = $log->user_id ? \App\Models\User::find($log->user_id) : null;
                        $created = \Carbon\Carbon::parse($log->created_at);

                        $actionColors = [
                            'election.auto_closed'    => 'bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-400',
                            'election.opened'         => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400',
                            'election.closed'         => 'bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-400',
                            'results.published'       => 'bg-violet-100 text-violet-700 dark:bg-violet-900/30 dark:text-violet-400',
                            'position.declared'       => 'bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-400',
                            'candidate.added'         => 'bg-sky-100 text-sky-700 dark:bg-sky-900/30 dark:text-sky-400',
                            'candidate.removed'       => 'bg-orange-100 text-orange-700 dark:bg-orange-900/30 dark:text-orange-400',
                            'rerun.created'           => 'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400',
                        ];
                        $badge = $actionColors[$log->action] ?? 'bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-400';
                    @endphp
                    <tr class="hover:bg-gray-50 dark:hover:bg-white/[0.02] transition-colors">
                        <td class="px-5 py-3.5 text-xs text-gray-500 dark:text-gray-400 whitespace-nowrap">
                            <span title="{{ $created->format('d M Y H:i:s') }}">
                                {{ $created->format('d M Y') }}<br>
                                <span class="text-gray-400">{{ $created->format('H:i:s') }}</span>
                            </span>
                        </td>
                        <td class="px-5 py-3.5">
                            <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-semibold {{ $badge }}">
                                {{ $log->action }}
                            </span>
                        </td>
                        <td class="px-5 py-3.5 text-xs text-gray-600 dark:text-gray-400 max-w-xs">
                            @if($log->description)
                                {{ $log->description }}
                            @elseif($log->new_values)
                                @php
                                    $vals = json_decode($log->new_values, true) ?? [];
                                    $parts = collect($vals)->take(3)->map(fn($v, $k) => "$k: $v")->implode(', ');
                                @endphp
                                <span class="text-gray-400">{{ $parts }}</span>
                            @else
                                <span class="text-gray-300 dark:text-gray-600">—</span>
                            @endif
                        </td>
                        <td class="px-5 py-3.5 text-xs text-gray-600 dark:text-gray-400 whitespace-nowrap">
                            @if($actor)
                                <span class="font-medium">{{ $actor->name }}</span>
                            @else
                                <span class="text-gray-300 dark:text-gray-600 italic">system</span>
                            @endif
                        </td>
                        <td class="px-5 py-3.5 text-xs text-gray-400 font-mono">
                            {{ $log->ip_address ?? '—' }}
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if($logs->count() >= 200)
        <div class="px-5 py-3 border-t border-gray-100 dark:border-white/5 text-xs text-gray-400 text-center">
            Showing the 200 most recent entries.
        </div>
        @endif
    </div>
    @endif

</div>
@endsection
