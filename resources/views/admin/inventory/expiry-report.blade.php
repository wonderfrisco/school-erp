@extends('layouts.app')
@section('page_title','Expiry Report')
@section('breadcrumb')
    <a href="{{ route('admin.inventory.index') }}" class="hover:text-primary-600">Inventory</a>
    <span class="mx-2">/</span><span>Expiry Report</span>
@endsection
@section('content')
<div class="space-y-6">
    <h1 class="text-2xl font-bold">Inventory Expiry Report</h1>
    <div class="card p-0 overflow-hidden">
        <table class="school-table">
            <thead><tr><th>Item</th><th>Batch</th><th class="text-center">Qty Remaining</th><th>Expiry Date</th><th>Status</th></tr></thead>
            <tbody>
                @forelse($batches as $batch)
                @php
                    $statusClass = match($batch->status) {
                        'expired'  => 'badge-red',
                        'critical' => 'badge-red',
                        'warning'  => 'badge-yellow',
                        default    => 'badge-green',
                    };
                @endphp
                <tr>
                    <td class="font-medium">{{ $batch->item?->name }}</td>
                    <td class="font-mono text-sm">{{ $batch->batch_number }}</td>
                    <td class="text-center">{{ $batch->quantity_remaining }}</td>
                    <td class="text-sm {{ $batch->status !== 'ok' ? 'font-semibold text-red-600' : '' }}">
                        {{ $batch->expiry_date?->format('d/m/Y') }}
                        @if($batch->days_left < 0)
                            <span class="text-xs">({{ abs((int)$batch->days_left) }} days ago)</span>
                        @elseif($batch->days_left <= 30)
                            <span class="text-xs">({{ (int)$batch->days_left }} days left)</span>
                        @endif
                    </td>
                    <td><span class="{{ $statusClass }} text-xs capitalize">{{ $batch->status }}</span></td>
                </tr>
                @empty
                <tr><td colspan="5" class="text-center py-8 text-gray-400">No items with expiry dates.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
