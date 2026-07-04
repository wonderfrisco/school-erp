@extends('layouts.app')
@section('page_title', 'Inventory Stock Audits')
@section('breadcrumb')
    <a href="{{ route('admin.inventory.index') }}" class="hover:text-primary-600">Inventory</a>
    <span class="mx-2">/</span><span>Stock Audits</span>
@endsection

@section('content')
@php
$lastAuditedByCatJs = $lastAuditedByCat->map(fn($d) => \Carbon\Carbon::parse($d)->format('d M Y'))->toArray();
$auditHealth = match(true) {
    $stats['days_since'] === null         => 'never',
    $stats['days_since'] <= 30            => 'good',
    $stats['days_since'] <= 90            => 'warning',
    default                               => 'overdue',
};
$healthConfig = [
    'never'   => ['label'=>'Never Audited', 'bg'=>'bg-red-50 dark:bg-red-900/10', 'text'=>'text-red-600', 'border'=>'border-red-200 dark:border-red-900'],
    'good'    => ['label'=>'Up to Date',    'bg'=>'bg-emerald-50 dark:bg-emerald-900/10', 'text'=>'text-emerald-600', 'border'=>'border-emerald-200 dark:border-emerald-900'],
    'warning' => ['label'=>'Due Soon',      'bg'=>'bg-amber-50 dark:bg-amber-900/10', 'text'=>'text-amber-600', 'border'=>'border-amber-200 dark:border-amber-900'],
    'overdue' => ['label'=>'Overdue',       'bg'=>'bg-red-50 dark:bg-red-900/10', 'text'=>'text-red-600', 'border'=>'border-red-200 dark:border-red-900'],
];
$hc = $healthConfig[$auditHealth];
@endphp
<div class="space-y-5" x-data="invStockAuditsPage()" x-init="init()">

    {{-- Header --}}
    <div class="flex items-center justify-between gap-4 flex-wrap">
        <div class="flex items-center gap-3 sm:gap-4">
            <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-2xl flex items-center justify-center shadow-sm flex-shrink-0" style="background:linear-gradient(135deg, var(--primary), color-mix(in srgb, var(--primary) 70%, white))">
                <svg class="w-5 h-5 sm:w-6 sm:h-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7l2 2 4-4"/></svg>
            </div>
            <div>
                <h1 class="text-xl sm:text-2xl font-extrabold text-gray-900 dark:text-white leading-tight">Stock Audits</h1>
                <p class="text-xs sm:text-sm text-gray-400 mt-0.5">Physical count vs system reconciliation</p>
            </div>
        </div>
        <button type="button" @click="openStart()" :disabled="{{ $hasActiveAudit ? 'true' : 'false' }}"
                class="inline-flex items-center gap-1.5 text-sm font-bold px-4 py-2 rounded-xl text-white shadow-sm disabled:opacity-50 disabled:cursor-not-allowed"
                style="background:linear-gradient(135deg, var(--primary), color-mix(in srgb, var(--primary) 80%, black))">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
            Start New Audit
        </button>
    </div>

    {{-- Active audit banner --}}
    @if($hasActiveAudit && $activeAudit)
    @php $activePct = $activeAudit->total_items_count > 0 ? 0 : 0; @endphp
    <div class="flex items-center justify-between gap-3 px-4 py-3.5 rounded-xl bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-900/40">
        <div class="flex items-center gap-2.5 min-w-0">
            <svg class="w-4 h-4 text-amber-500 flex-shrink-0 animate-pulse" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <p class="text-xs font-semibold text-amber-700 dark:text-amber-400">
                Audit in progress — {{ $activeAudit->scope_category ?? 'Full Inventory' }} · Started {{ $activeAudit->audit_date->format('d M Y') }}
            </p>
        </div>
        <a href="{{ route('admin.inventory.stock-audits.show', $activeAudit) }}"
           class="inline-flex items-center gap-1 text-[11px] font-bold px-3 py-1.5 rounded-lg text-white flex-shrink-0"
           style="background:var(--primary)">
            Continue →
        </a>
    </div>
    @endif

    {{-- Stats --}}
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm p-4">
            <p class="text-2xl font-extrabold text-gray-900 dark:text-white">{{ $stats['total'] }}</p>
            <p class="text-xs text-gray-400 mt-0.5">Total Audits</p>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-emerald-100 dark:border-emerald-900/30 shadow-sm p-4">
            <p class="text-2xl font-extrabold text-emerald-600">{{ $stats['completed'] }}</p>
            <p class="text-xs text-gray-400 mt-0.5">Completed</p>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-red-100 dark:border-red-900/30 shadow-sm p-4">
            <p class="text-2xl font-extrabold {{ $stats['total_missing_all'] > 0 ? 'text-red-500' : 'text-gray-400' }}">{{ number_format($stats['total_missing_all']) }}</p>
            <p class="text-xs text-gray-400 mt-0.5">Cumulative Missing</p>
        </div>
        {{-- Audit Health card --}}
        <div class="bg-white dark:bg-gray-800 rounded-2xl border {{ $hc['border'] }} shadow-sm p-4">
            <div class="flex items-center gap-1.5 mb-0.5">
                <span class="w-2 h-2 rounded-full {{ $auditHealth === 'good' ? 'bg-emerald-500' : ($auditHealth === 'warning' ? 'bg-amber-500' : 'bg-red-500') }}"></span>
                <p class="text-xs font-bold {{ $hc['text'] }}">{{ $hc['label'] }}</p>
            </div>
            @if($stats['days_since'] !== null)
            <p class="text-2xl font-extrabold text-gray-900 dark:text-white">{{ $stats['days_since'] }}d</p>
            <p class="text-xs text-gray-400">since last audit</p>
            @else
            <p class="text-sm font-semibold text-gray-500 mt-1">No completed audits yet</p>
            @endif
        </div>
    </div>

    {{-- Overdue warning --}}
    @if(in_array($auditHealth, ['overdue', 'never']))
    <div class="flex items-center gap-2.5 px-4 py-3 rounded-xl bg-red-50 dark:bg-red-900/10 border border-red-200 dark:border-red-900/40">
        <svg class="w-4 h-4 text-red-500 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
        <p class="text-xs font-semibold text-red-700 dark:text-red-400">
            @if($auditHealth === 'never') No stock audit has ever been completed — your physical stock has never been verified against the system.
            @else Stock audit is overdue ({{ $stats['days_since'] }} days since last) — discrepancies may have accumulated undetected.
            @endif
        </p>
    </div>
    @endif

    {{-- Audit history table --}}
    @if($audits->isEmpty() && !$hasActiveAudit)
    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm p-12 text-center">
        <svg class="w-12 h-12 text-gray-200 dark:text-gray-700 mx-auto mb-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7l2 2 4-4"/></svg>
        <p class="text-sm font-semibold text-gray-500">No audits yet</p>
        <p class="text-xs text-gray-400 mt-1">Start your first stock audit to verify physical stock against the system.</p>
    </div>
    @else
    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="school-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Scope</th>
                        <th>Conducted By</th>
                        <th>Status</th>
                        <th>Progress / Results</th>
                        <th>Trend</th>
                        <th>Notes</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($audits as $a)
                    @php $isCancelled = $a->status === 'cancelled'; @endphp
                    <tr class="{{ $isCancelled ? 'opacity-50' : '' }}">
                        <td>
                            <p class="text-sm font-medium {{ $isCancelled ? 'text-gray-400 dark:text-gray-600' : 'text-gray-800 dark:text-gray-200' }}">{{ $a->audit_date?->format('d M Y') }}</p>
                            <p class="text-[11px] text-gray-400">{{ $a->audit_date?->diffForHumans() }}</p>
                        </td>
                        <td>
                            @if($a->scope_category)
                            <span class="inline-flex text-[11px] font-bold px-2 py-0.5 rounded-full bg-amber-50 dark:bg-amber-900/20 text-amber-700 dark:text-amber-400">{{ $a->scope_category }}</span>
                            @else
                            <span class="inline-flex text-[11px] font-bold px-2 py-0.5 rounded-full" style="background:color-mix(in srgb, var(--primary) 12%, white);color:var(--primary)">Full Inventory</span>
                            @endif
                        </td>
                        <td class="text-sm text-gray-600 dark:text-gray-400">{{ $a->conductor?->name ?? '—' }}</td>
                        <td>
                            @if($a->status === 'completed')
                            <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400">Completed</span>
                            @elseif($a->status === 'cancelled')
                            <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-gray-100 text-gray-400 dark:bg-gray-700 dark:text-gray-500">Cancelled</span>
                            @else
                            <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400">In Progress</span>
                            @endif
                        </td>
                        <td style="min-width:220px">
                            @if($a->status === 'in_progress')
                                @php $pct = $a->total_items_count > 0 ? (int) round(($a->checked_items_count / $a->total_items_count) * 100) : 0; @endphp
                                <div class="space-y-1.5">
                                    <div class="flex items-center gap-2">
                                        <div class="flex-1 bg-gray-100 dark:bg-gray-700 rounded-full h-2">
                                            <div class="h-2 rounded-full transition-all" style="width:{{ $pct }}%;background:var(--primary)"></div>
                                        </div>
                                        <span class="text-[11px] font-bold text-gray-700 dark:text-gray-300 flex-shrink-0">{{ $pct }}%</span>
                                    </div>
                                    <p class="text-[11px] text-gray-400">{{ $a->checked_items_count }} of {{ $a->total_items_count }} items checked</p>
                                </div>
                            @elseif($a->status === 'completed')
                                <div class="space-y-1">
                                    <div class="flex items-center gap-2 text-xs">
                                        <span class="text-gray-500">Found <b class="text-gray-900 dark:text-white">{{ number_format($a->total_found) }}</b></span>
                                        @if($a->total_missing > 0)
                                        <span class="font-bold text-red-500">· {{ $a->total_missing }} missing</span>
                                        @endif
                                        @if($a->total_damaged > 0)
                                        <span class="font-bold text-amber-500">· {{ $a->total_damaged }} damaged</span>
                                        @endif
                                    </div>
                                    @if($a->adjustments_applied_at)
                                    <p class="text-[10px] text-emerald-600 dark:text-emerald-400">✓ Stock adjusted {{ $a->adjustments_applied_at->format('d M Y') }}</p>
                                    @endif
                                </div>
                            @else
                                <span class="text-xs text-gray-300 dark:text-gray-600">—</span>
                            @endif
                        </td>
                        <td>
                            @if($a->status === 'completed' && $a->missing_trend !== null)
                                @php $delta = $a->total_missing - $a->missing_trend; @endphp
                                @if($delta > 0)
                                <div class="inline-flex items-center gap-1 px-2 py-1 rounded-lg bg-red-50 dark:bg-red-900/20">
                                    <svg class="w-3 h-3 text-red-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 15l7-7 7 7"/></svg>
                                    <span class="text-[11px] font-bold text-red-500">+{{ $delta }}</span>
                                </div>
                                <p class="text-[10px] text-gray-400 mt-0.5">more missing</p>
                                @elseif($delta < 0)
                                <div class="inline-flex items-center gap-1 px-2 py-1 rounded-lg bg-emerald-50 dark:bg-emerald-900/20">
                                    <svg class="w-3 h-3 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                                    <span class="text-[11px] font-bold text-emerald-600">{{ $delta }}</span>
                                </div>
                                <p class="text-[10px] text-gray-400 mt-0.5">fewer missing</p>
                                @else
                                <span class="text-[11px] font-semibold text-gray-400">= same</span>
                                @endif
                            @else
                                <span class="text-gray-300 dark:text-gray-600 text-xs">—</span>
                            @endif
                        </td>
                        <td class="max-w-[140px]">
                            @if($a->notes)
                            <p class="text-xs text-gray-500 dark:text-gray-400 truncate" title="{{ $a->notes }}">{{ $a->notes }}</p>
                            @else
                            <span class="text-gray-300 dark:text-gray-600 text-xs">—</span>
                            @endif
                        </td>
                        <td class="text-right">
                            <div class="flex items-center justify-end gap-1.5">
                                @if($a->status === 'in_progress')
                                <a href="{{ route('admin.inventory.stock-audits.show', $a) }}"
                                   class="inline-flex items-center gap-1 text-[11px] font-bold px-2.5 py-1.5 rounded-lg text-white shadow-sm"
                                   style="background:linear-gradient(135deg, var(--primary), color-mix(in srgb, var(--primary) 80%, black))">
                                    <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z"/><path stroke-linecap="round" stroke-linejoin="round" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                    Continue
                                </a>
                                <button type="button" onclick="window.invStockAuditsPage.cancelAudit({{ $a->id }})"
                                        title="Cancel audit"
                                        class="w-7 h-7 rounded-lg flex items-center justify-center text-gray-400 hover:text-red-600 hover:bg-red-50 dark:hover:bg-red-900/20 transition-colors">
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                                </button>
                                @elseif($a->status === 'completed')
                                <a href="{{ route('admin.inventory.stock-audits.show', $a) }}"
                                   class="inline-flex items-center gap-1 text-[11px] font-bold px-2.5 py-1.5 rounded-lg bg-gray-50 dark:bg-white/5 text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-white/10 transition-colors">
                                    <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                    View
                                </a>
                                <a href="{{ route('admin.inventory.stock-audits.export', $a) }}"
                                   title="Export"
                                   class="w-7 h-7 rounded-lg flex items-center justify-center text-gray-400 hover:text-blue-600 hover:bg-blue-50 dark:hover:bg-blue-900/20 transition-colors">
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                </a>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="8" class="text-center py-10 text-gray-400 text-sm">No completed or cancelled audits yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($audits->hasPages())
        <div class="px-4 sm:px-6 py-4 border-t border-gray-100 dark:border-white/[0.06]">{{ $audits->links() }}</div>
        @endif
    </div>
    @endif

    {{-- Start Audit drawer --}}
    <div class="fixed inset-0 bg-black/50 backdrop-blur-sm z-50" x-show="startOpen" x-cloak x-transition.opacity @click="startOpen=false"></div>
    <div class="fixed inset-y-0 right-0 w-[90%] sm:w-[26rem] max-w-md bg-white dark:bg-gray-800 shadow-2xl flex flex-col z-50 rounded-l-2xl overflow-hidden"
         x-show="startOpen" x-cloak
         x-transition:enter="transition ease-out duration-300" x-transition:enter-start="translate-x-full" x-transition:enter-end="translate-x-0"
         x-transition:leave="transition ease-in duration-200" x-transition:leave-start="translate-x-0" x-transition:leave-end="translate-x-full">
        <div class="h-1 flex-shrink-0" style="background:linear-gradient(to right, var(--primary), color-mix(in srgb, var(--primary) 60%, white))"></div>
        <div class="flex items-start gap-3 p-5 border-b border-gray-100 dark:border-white/[0.06] flex-shrink-0">
            <div class="flex-1 min-w-0">
                <h3 class="text-sm font-bold text-gray-900 dark:text-white">Start New Audit</h3>
                <p class="text-[11px] text-gray-400 mt-0.5">Creates a physical count checklist to verify against the system.</p>
            </div>
            <button @click="startOpen=false" class="w-7 h-7 rounded-lg flex items-center justify-center text-gray-400 hover:text-gray-600 hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors flex-shrink-0">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
        <div class="flex-1 overflow-y-auto p-5 space-y-4">
            {{-- Scope --}}
            <div class="space-y-1.5">
                <label class="text-xs font-semibold text-gray-600 dark:text-gray-300">Scope</label>
                <select x-model="category" @change="updateLastAuditedInfo()" class="form-input w-full text-sm">
                    <option value="">Full inventory — all items</option>
                    @foreach($categories as $cat)<option value="{{ $cat }}">{{ $cat }} only</option>@endforeach
                </select>
                {{-- Last audited context --}}
                <div x-show="lastAuditedInfo" class="flex items-center gap-1.5 text-[11px] px-2 py-1.5 rounded-lg bg-gray-50 dark:bg-gray-700/50">
                    <svg class="w-3 h-3 text-gray-400 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span class="text-gray-500" x-text="lastAuditedInfo"></span>
                </div>
                <p class="text-[11px] text-gray-400">Narrow to one category for faster, focused sessions.</p>
            </div>
            {{-- Notes --}}
            <div class="space-y-1.5">
                <label class="text-xs font-semibold text-gray-600 dark:text-gray-300">Audit Notes <span class="text-gray-400 font-normal">(optional)</span></label>
                <textarea x-model="notes" rows="3" class="form-input w-full text-sm"
                          placeholder="Purpose, assigned team, storeroom location, special instructions…"></textarea>
            </div>
        </div>
        <div class="flex gap-3 justify-end p-4 border-t border-gray-100 dark:border-white/[0.06] flex-shrink-0">
            <button type="button" @click="startOpen=false" class="btn-secondary text-sm">Cancel</button>
            <button type="button" @click="confirmStart()" :disabled="starting" class="btn-primary text-sm disabled:opacity-60">
                <span x-show="!starting">Start Audit</span>
                <span x-show="starting">Starting…</span>
            </button>
        </div>
    </div>
</div>

<script>
function invStockAuditsPage() {
    const lastAuditedByCat = @json($lastAuditedByCatJs);
    const lastFullInventory = @json($stats['last_date'] ? \Carbon\Carbon::parse($stats['last_date'])->format('d M Y') : null);

    return {
        startOpen: false,
        starting: false,
        category: '',
        notes: '',
        lastAuditedInfo: null,

        init() { window.invStockAuditsPage = this; },

        openStart() {
            this.category = '';
            this.notes = '';
            this.lastAuditedInfo = null;
            this.startOpen = true;
            this.$nextTick(() => this.updateLastAuditedInfo());
        },

        updateLastAuditedInfo() {
            if (this.category) {
                const d = lastAuditedByCat[this.category];
                this.lastAuditedInfo = d ? 'Last audited: ' + d : 'Never audited — first time for this category';
            } else {
                this.lastAuditedInfo = lastFullInventory ? 'Full inventory last audited: ' + lastFullInventory : 'Full inventory never audited';
            }
        },

        confirmStart() {
            this.starting = true;
            fetch('{{ route('admin.inventory.stock-audits.start') }}', {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                body: JSON.stringify({ category: this.category, notes: this.notes, _token: '{{ csrf_token() }}' }),
            })
                .then(async r => ({ ok: r.ok, data: await r.json() }))
                .then(({ ok, data }) => {
                    this.starting = false;
                    if (ok && data.redirect) { window.location.href = data.redirect; }
                    else { window._toast(data.message || 'Could not start audit.', 'error'); }
                })
                .catch(() => { this.starting = false; window._toast('Could not start audit.', 'error'); });
        },

        cancelAudit(id) {
            window._showModal({
                title: 'Cancel Audit',
                text: 'Cancel this in-progress audit? Its checklist will be discarded.',
                confirmText: 'Yes, Cancel',
                danger: true,
            }).then(ok => {
                if (!ok) return;
                fetch(`{{ url('admin/inventory/stock-audits') }}/${id}/cancel`, {
                    method: 'POST',
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: `_token={{ csrf_token() }}`,
                })
                    .then(async r => ({ ok: r.ok, data: await r.json() }))
                    .then(({ ok, data }) => {
                        window._toast(data.message, ok ? 'success' : 'error');
                        if (ok) window.location.reload();
                    })
                    .catch(() => window._toast('Could not cancel audit.', 'error'));
            });
        },
    };
}
</script>
@endsection
