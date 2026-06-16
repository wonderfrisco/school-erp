@extends('layouts.app')
@section('page_title','Low Stock Alert')
@section('breadcrumb')
    <a href="{{ route('admin.inventory.index') }}" class="hover:text-primary-600">Inventory</a>
    <span class="mx-2">/</span><span>Low Stock</span>
@endsection
@section('content')
<div class="space-y-6">
    <h1 class="text-2xl font-bold text-red-600">⚠ Low Stock Items</h1>
    <div class="card p-0 overflow-hidden">
        <table class="school-table">
            <thead><tr><th>Item</th><th>Category</th><th class="text-center">In Stock</th><th class="text-center">Reorder At</th><th class="text-center">Shortage</th><th>Actions</th></tr></thead>
            <tbody>
                @forelse($items as $item)
                <tr>
                    <td><p class="font-medium text-red-600">{{ $item->name }}</p><p class="text-xs text-gray-400">{{ $item->unit_of_measurement }}</p></td>
                    <td class="text-sm">{{ $item->category?->name }}</td>
                    <td class="text-center font-bold text-red-600">{{ $item->stock_remaining }}</td>
                    <td class="text-center text-gray-500">{{ $item->reorder_level }}</td>
                    <td class="text-center text-orange-600 font-medium">{{ max(0, $item->reorder_level - $item->stock_remaining) }}</td>
                    <td><a href="{{ route('admin.inventory.batches',$item) }}" class="text-xs text-primary-600 hover:underline">View Batches</a></td>
                </tr>
                @empty
                <tr><td colspan="6" class="text-center py-8 text-gray-400">✓ All items are adequately stocked.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
