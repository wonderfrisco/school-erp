@extends('layouts.app')
@section('page_title','Issuance Log')
@section('breadcrumb')
    <a href="{{ route('admin.inventory.index') }}" class="hover:text-primary-600">Inventory</a>
    <span class="mx-2">/</span><span>Issuances</span>
@endsection
@section('content')
<div class="space-y-6">
    <h1 class="text-2xl font-bold">Issuance Log</h1>
    <div class="card p-0 overflow-hidden">
        <table class="school-table">
            <thead><tr><th>Item</th><th>Recipient</th><th>Type</th><th class="text-center">Qty</th><th>Purpose</th><th>Date</th><th>Issued By</th></tr></thead>
            <tbody>
                @forelse($issuances as $iss)
                <tr>
                    <td class="font-medium">{{ $iss->item?->name }}</td>
                    <td>{{ $iss->recipient_name }}</td>
                    <td><span class="badge-gray text-xs capitalize">{{ $iss->recipient_type }}</span></td>
                    <td class="text-center font-semibold">{{ $iss->quantity_issued }}</td>
                    <td class="text-sm text-gray-500">{{ Str::limit($iss->purpose??'—',40) }}</td>
                    <td class="text-sm">{{ $iss->issued_date?->format('d/m/Y') }}</td>
                    <td class="text-sm text-gray-500">{{ $iss->issuedBy?->name }}</td>
                </tr>
                @empty
                <tr><td colspan="7" class="text-center py-8 text-gray-400">No issuances recorded.</td></tr>
                @endforelse
            </tbody>
        </table>
        @if($issuances->hasPages())<div class="px-6 py-4 border-t">{{ $issuances->links() }}</div>@endif
    </div>
</div>
@endsection
