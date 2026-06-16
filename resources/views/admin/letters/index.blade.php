@extends('layouts.app')
@section('page_title', 'Letters')

@section('breadcrumb')
    <span class="text-gray-700 dark:text-gray-300">Letters</span>
@endsection

@section('content')
<div class="space-y-6">

    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Letters & Correspondence</h1>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Track incoming, outgoing, and internal letters.</p>
        </div>
        @can('manage_letters')
        <a href="{{ route('admin.letters.create') }}" class="btn-primary">+ Log Letter</a>
        @endcan
    </div>

    {{-- Status filter tabs --}}
    <div class="flex gap-1 flex-wrap">
        @foreach([''=> 'All', 'received'=>'Received', 'under_review'=>'Under Review', 'responded'=>'Responded', 'approved'=>'Approved', 'rejected'=>'Rejected', 'archived'=>'Archived'] as $s=>$label)
        <a href="{{ request()->fullUrlWithQuery(['status'=>$s]) }}"
           class="px-3 py-1.5 text-xs font-medium rounded-full transition-colors
           {{ request('status')===$s ? 'bg-primary-600 text-white' : 'bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-400 hover:bg-gray-200 dark:hover:bg-gray-600' }}">
            {{ $label }}
        </a>
        @endforeach
    </div>

    {{-- Filters --}}
    <div class="card py-3">
        <form method="GET" class="flex flex-wrap gap-3">
            @if(request('status'))<input type="hidden" name="status" value="{{ request('status') }}">@endif
            <input type="text" name="search" value="{{ request('search') }}"
                   placeholder="Search ref, subject, sender…" class="form-input flex-1 min-w-40">
            <select name="letter_type" class="form-input">
                <option value="">All Types</option>
                <option value="incoming" {{ request('letter_type')==='incoming'?'selected':'' }}>Incoming</option>
                <option value="outgoing" {{ request('letter_type')==='outgoing'?'selected':'' }}>Outgoing</option>
                <option value="internal" {{ request('letter_type')==='internal'?'selected':'' }}>Internal</option>
            </select>
            <select name="priority" class="form-input">
                <option value="">All Priorities</option>
                @foreach(['low','normal','high','urgent'] as $p)
                <option value="{{ $p }}" {{ request('priority')===$p?'selected':'' }}>{{ ucfirst($p) }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn-primary">Filter</button>
            <a href="{{ route('admin.letters.index') }}" class="btn-secondary">Clear</a>
        </form>
    </div>

    {{-- Letters table --}}
    <div class="card p-0 overflow-hidden">
        <table class="school-table">
            <thead>
                <tr>
                    <th>Ref. No.</th>
                    <th>Subject</th>
                    <th>From</th>
                    <th>Type</th>
                    <th>Priority</th>
                    <th>Date</th>
                    <th>Status</th>
                    <th>Assigned To</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($letters as $letter)
                @php
                    $priorityColors = ['low'=>'gray','normal'=>'blue','high'=>'yellow','urgent'=>'red'];
                    $statusColors   = ['received'=>'gray','under_review'=>'yellow','responded'=>'blue','approved'=>'green','rejected'=>'red','archived'=>'gray'];
                @endphp
                <tr>
                    <td class="font-mono text-xs">{{ $letter->reference_number }}</td>
                    <td class="font-medium max-w-xs">
                        <a href="{{ route('admin.letters.show',$letter) }}" class="hover:text-primary-600">
                            {{ Str::limit($letter->subject, 45) }}
                        </a>
                    </td>
                    <td class="text-sm">
                        <div>{{ $letter->sender_name }}</div>
                        <div class="text-xs text-gray-400">{{ ucfirst(str_replace('_',' ',$letter->sender_type)) }}</div>
                    </td>
                    <td><span class="badge-gray text-xs capitalize">{{ $letter->letter_type }}</span></td>
                    <td>
                        <span class="badge bg-{{ $priorityColors[$letter->priority] ?? 'gray' }}-100 text-{{ $priorityColors[$letter->priority] ?? 'gray' }}-800 dark:bg-{{ $priorityColors[$letter->priority] ?? 'gray' }}-900 dark:text-{{ $priorityColors[$letter->priority] ?? 'gray' }}-300 capitalize text-xs">
                            {{ $letter->priority }}
                        </span>
                    </td>
                    <td class="text-sm text-gray-500">{{ $letter->received_date?->format('d/m/Y') }}</td>
                    <td>
                        <span class="badge bg-{{ $statusColors[$letter->status] ?? 'gray' }}-100 text-{{ $statusColors[$letter->status] ?? 'gray' }}-800 text-xs capitalize">
                            {{ str_replace('_',' ',$letter->status) }}
                        </span>
                    </td>
                    <td class="text-xs text-gray-500">{{ $letter->assignedTo?->name ?? '—' }}</td>
                    <td>
                        <div class="flex gap-2">
                            <a href="{{ route('admin.letters.show',$letter) }}" class="text-xs text-primary-600 hover:underline">View</a>
                            @can('manage_letters')
                            @if(in_array($letter->status,['received','under_review']))
                            <form method="POST" action="{{ route('admin.letters.status',$letter) }}" class="inline">
                                @csrf @method('PATCH')
                                <input type="hidden" name="status" value="{{ $letter->status==='received' ? 'under_review' : 'responded' }}">
                                <button type="submit" class="text-xs text-gray-500 hover:underline">
                                    {{ $letter->status==='received' ? 'Review' : 'Respond' }}
                                </button>
                            </form>
                            @endif
                            @endcan
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="9" class="text-center py-12">
                        <svg class="w-10 h-10 mx-auto mb-2 text-gray-300" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                        <p class="text-sm text-gray-400">No letters found.</p>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
        @if($letters->hasPages())
        <div class="px-6 py-4 border-t border-gray-200 dark:border-gray-700">{{ $letters->withQueryString()->links() }}</div>
        @endif
    </div>
</div>
@endsection
