@extends('layouts.app')
@section('page_title', $medication->name . ' — Stock History')
@section('breadcrumb')
<a href="{{ route('admin.health.index') }}" class="hover:text-emerald-600">Health</a>
<span class="mx-2">/</span><a href="{{ route('admin.health.stock') }}" class="hover:text-emerald-600">Stock</a>
<span class="mx-2">/</span><span>{{ $medication->name }}</span>
@endsection

@section('content')
<div class="space-y-5">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-xl font-extrabold text-gray-900 dark:text-white">{{ $medication->name }}</h1>
            <p class="text-sm text-gray-400">{{ \App\Models\ClinicMedication::CATEGORIES[$medication->category] ?? $medication->category }} · {{ ucfirst($medication->unit) }} · Current stock: <strong class="{{ $medication->isLowStock() ? 'text-amber-500' : 'text-emerald-600' }}">{{ $medication->quantity_in_stock }}</strong></p>
        </div>
        <a href="{{ route('admin.health.stock') }}" class="text-xs font-semibold text-gray-400 hover:text-gray-600">← Back to Stock</a>
    </div>

    <div class="card p-0">
        <table class="school-table">
            <thead><tr>
                <th>Date</th>
                <th>Type</th>
                <th class="text-center">Qty</th>
                <th class="text-center">Balance</th>
                <th class="hidden sm:table-cell">Reason</th>
                <th class="hidden md:table-cell">By</th>
            </tr></thead>
            <tbody>
                @forelse($movements as $m)
                @php
                    $colors = ['in' => 'emerald', 'out' => 'blue', 'adjustment' => 'amber', 'expired' => 'red'];
                    $c = $colors[$m->type] ?? 'gray';
                @endphp
                <tr>
                    <td class="text-xs text-gray-500">{{ $m->created_at->format('d M Y, H:i') }}</td>
                    <td><span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-{{ $c }}-50 text-{{ $c }}-700 dark:bg-{{ $c }}-900/20 dark:text-{{ $c }}-400">{{ $m->typeLabel() }}</span></td>
                    <td class="text-center font-bold text-sm {{ $m->type === 'in' ? 'text-emerald-600' : 'text-red-500' }}">
                        {{ $m->type === 'in' ? '+' : '-' }}{{ $m->quantity }}
                    </td>
                    <td class="text-center text-sm font-semibold text-gray-700 dark:text-gray-300">{{ $m->balance_after }}</td>
                    <td class="hidden sm:table-cell text-xs text-gray-500">{{ $m->reason ?? '—' }}</td>
                    <td class="hidden md:table-cell text-xs text-gray-400">{{ $m->recordedBy?->name ?? '—' }}</td>
                </tr>
                @empty
                <tr><td colspan="6" class="text-center py-8 text-gray-400 text-sm">No stock movements recorded.</td></tr>
                @endforelse
            </tbody>
        </table>
        @if($movements->hasPages())
        <div class="p-3 border-t border-gray-100 dark:border-gray-700">{{ $movements->links() }}</div>
        @endif
    </div>
</div>
@endsection
