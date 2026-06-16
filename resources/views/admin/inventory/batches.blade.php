@extends('layouts.app')
@section('page_title','Inventory Batches')
@section('breadcrumb')
    <a href="{{ route('admin.inventory.index') }}" class="hover:text-primary-600">Inventory</a>
    <span class="mx-2">/</span><span>{{ $item->name }}</span>
@endsection
@section('content')
<div class="space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-xl font-bold">{{ $item->name }}</h1>
            <p class="text-sm text-gray-500">{{ $item->unit_of_measurement }} &bull; Reorder at: {{ $item->reorder_level }}</p>
        </div>
        <a href="{{ route('admin.inventory.index') }}" class="btn-secondary">← Back</a>
    </div>

    <div class="card p-0 overflow-hidden">
        <div class="px-5 py-3 bg-gray-50 dark:bg-gray-700/50 border-b">
            <h2 class="text-base font-semibold">Stock Batches</h2>
        </div>
        <table class="school-table">
            <thead><tr><th>Batch No.</th><th>Received</th><th>Supplier</th><th class="text-center">Qty In</th><th class="text-center">Remaining</th><th>Expiry</th><th>Status</th></tr></thead>
            <tbody>
                @forelse($batches as $batch)
                @php
                    $daysLeft = $batch->expiry_date ? now()->diffInDays($batch->expiry_date, false) : null;
                    $expired  = $daysLeft !== null && $daysLeft < 0;
                    $expiring = $daysLeft !== null && $daysLeft >= 0 && $daysLeft <= 30;
                @endphp
                <tr>
                    <td class="font-mono text-sm">{{ $batch->batch_number }}</td>
                    <td class="text-sm">{{ $batch->received_date?->format('d/m/Y') }}</td>
                    <td class="text-sm text-gray-500">{{ $batch->supplier_name ?? '—' }}</td>
                    <td class="text-center">{{ $batch->quantity_received }}</td>
                    <td class="text-center font-bold {{ $batch->quantity_remaining <= 0 ? 'text-gray-400' : 'text-green-600' }}">
                        {{ $batch->quantity_remaining }}
                    </td>
                    <td class="text-sm">
                        @if($batch->expiry_date)
                            <span class="{{ $expired ? 'text-red-600 font-bold' : ($expiring ? 'text-orange-500 font-medium' : 'text-gray-600') }}">
                                {{ $batch->expiry_date->format('d/m/Y') }}
                                @if($expired) (Expired) @elseif($expiring) ({{ $daysLeft }}d left) @endif
                            </span>
                        @else —
                        @endif
                    </td>
                    <td>
                        @if($batch->quantity_remaining <= 0) <span class="badge-gray text-xs">Exhausted</span>
                        @elseif($expired) <span class="badge-red text-xs">Expired</span>
                        @elseif($expiring) <span class="badge-yellow text-xs">Expiring</span>
                        @else <span class="badge-green text-xs">Active</span>
                        @endif
                    </td>
                </tr>
                @empty
                <tr><td colspan="7" class="text-center py-8 text-gray-400">No batches received yet.</td></tr>
                @endforelse
            </tbody>
        </table>
        @if($batches->hasPages())<div class="px-6 py-4 border-t">{{ $batches->links() }}</div>@endif
    </div>
</div>
@endsection
