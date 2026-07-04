@extends('layouts.app')
@section('page_title', 'Inventory Settings')
@section('breadcrumb')
    <a href="{{ route('admin.inventory.index') }}" class="hover:text-primary-600">Inventory</a>
    <span class="mx-2">/</span><span>Settings</span>
@endsection

@section('content')
<div class="space-y-5" x-data="invSettingsPage()" x-init="init()">

    {{-- Header + unsaved indicator --}}
    <div class="flex items-center justify-between gap-4 flex-wrap">
        <div class="flex items-center gap-3 sm:gap-4">
            <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-2xl flex items-center justify-center shadow-sm flex-shrink-0" style="background:linear-gradient(135deg, var(--primary), color-mix(in srgb, var(--primary) 70%, white))">
                <svg class="w-5 h-5 sm:w-6 sm:h-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
            </div>
            <div>
                <h1 class="text-xl sm:text-2xl font-extrabold text-gray-900 dark:text-white leading-tight">Inventory Settings</h1>
                <p class="text-xs sm:text-sm text-gray-400 mt-0.5">
                    Expiry alerts, reorder defaults, and approval thresholds
                    @if($lastChangedBy)
                    &middot; <span class="text-gray-400">Last updated {{ $lastChangedAt }} by {{ $lastChangedBy }}</span>
                    @endif
                </p>
            </div>
        </div>
        <div x-show="isDirty" x-cloak class="flex items-center gap-2 px-3 py-1.5 rounded-lg bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-900/40">
            <span class="w-2 h-2 rounded-full bg-amber-500 animate-pulse"></span>
            <span class="text-[11px] font-semibold text-amber-700 dark:text-amber-400">Unsaved changes</span>
        </div>
    </div>

    {{-- No approval gate warning --}}
    <div x-show="form.inventory_issuance_approval_threshold <= 0" x-cloak
         class="flex items-center gap-2.5 px-4 py-3 rounded-xl bg-amber-50 dark:bg-amber-900/10 border border-amber-200 dark:border-amber-900/40">
        <svg class="w-4 h-4 text-amber-500 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
        <p class="text-xs font-semibold text-amber-700 dark:text-amber-400">
            Approval gate is <b>OFF</b> — all issuances deduct stock immediately with no manager sign-off, regardless of value.
            Set a threshold above 0 to enable it.
        </p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
    <div class="lg:col-span-2 space-y-4">

        {{-- Section 1: Expiry Management --}}
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm overflow-hidden">
            <div class="flex items-center gap-3 px-5 py-3.5 border-b border-gray-100 dark:border-white/[0.06] bg-gray-50 dark:bg-gray-700/30">
                <div class="w-7 h-7 rounded-lg flex items-center justify-center bg-orange-100 dark:bg-orange-900/30 flex-shrink-0">
                    <svg class="w-4 h-4 text-orange-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
                <div>
                    <h3 class="text-sm font-bold text-gray-900 dark:text-white">Expiry Management</h3>
                    <p class="text-[11px] text-gray-400">Controls when perishable batches get flagged</p>
                </div>
                <div class="ml-auto">
                    <span class="text-[11px] font-bold px-2 py-0.5 rounded-full bg-orange-50 dark:bg-orange-900/20 text-orange-600 dark:text-orange-400">
                        {{ $realImpact['batches_expiring'] }} batch{{ $realImpact['batches_expiring'] !== 1 ? 'es' : '' }} currently flagged
                    </span>
                </div>
            </div>
            <div class="p-5 space-y-4">
                <div class="space-y-3">
                    <div class="flex items-center justify-between">
                        <label class="text-xs font-semibold text-gray-600 dark:text-gray-300">Alert Lead Time</label>
                        <span class="text-sm font-bold text-gray-900 dark:text-white" x-text="form.inventory_expiry_alert_days + ' days'"></span>
                    </div>
                    <input type="range" x-model.number="form.inventory_expiry_alert_days" min="1" max="180" step="1"
                           @input="debouncedPreview()"
                           class="w-full h-2 rounded-lg appearance-none cursor-pointer" style="accent-color:var(--primary)">
                    <div class="flex justify-between text-[10px] text-gray-400">
                        <span>1 day</span><span>30</span><span>60</span><span>90</span><span>180 days</span>
                    </div>
                    <input type="number" x-model.number="form.inventory_expiry_alert_days" min="1" max="180" @input="debouncedPreview()"
                           class="form-input w-full text-sm" :class="errors.inventory_expiry_alert_days ? 'border-red-400' : ''" placeholder="30">
                    <p x-show="errors.inventory_expiry_alert_days" x-text="errors.inventory_expiry_alert_days" class="text-[11px] text-red-500"></p>
                </div>
                <div class="flex items-center gap-2 px-3 py-2 rounded-lg bg-orange-50 dark:bg-orange-900/10 text-xs text-orange-700 dark:text-orange-400">
                    <svg class="w-3.5 h-3.5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>If you change to <b x-text="form.inventory_expiry_alert_days"></b> days: <b x-text="impact.batches_flagged + ' batch(es) would be flagged'"></b>. <a href="{{ route('admin.inventory.expiry') }}" class="underline font-bold">View Expiry Report →</a></span>
                </div>
            </div>
        </div>

        {{-- Section 2: Issuance Approval --}}
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm overflow-hidden">
            <div class="flex items-center gap-3 px-5 py-3.5 border-b border-gray-100 dark:border-white/[0.06] bg-gray-50 dark:bg-gray-700/30">
                <div class="w-7 h-7 rounded-lg flex items-center justify-center bg-blue-100 dark:bg-blue-900/30 flex-shrink-0">
                    <svg class="w-4 h-4 text-blue-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                </div>
                <div>
                    <h3 class="text-sm font-bold text-gray-900 dark:text-white">Issuance Approval Gate</h3>
                    <p class="text-[11px] text-gray-400">Hold high-value issuances for manager sign-off</p>
                </div>
                <div class="ml-auto">
                    <span class="text-[11px] font-bold px-2 py-0.5 rounded-full"
                          :class="form.inventory_issuance_approval_threshold > 0 ? 'bg-blue-50 dark:bg-blue-900/20 text-blue-600 dark:text-blue-400' : 'bg-gray-100 dark:bg-gray-700 text-gray-500'">
                        <span x-text="form.inventory_issuance_approval_threshold > 0 ? 'Gate active' : 'Gate OFF'"></span>
                    </span>
                </div>
            </div>
            <div class="p-5 space-y-4">
                <div class="space-y-3">
                    <div class="flex items-center justify-between">
                        <label class="text-xs font-semibold text-gray-600 dark:text-gray-300">Approval Threshold ({{ $currency }})</label>
                        <span class="text-sm font-bold text-gray-900 dark:text-white" x-text="form.inventory_issuance_approval_threshold <= 0 ? 'Off' : '{{ $currency }} ' + parseFloat(form.inventory_issuance_approval_threshold).toFixed(2)"></span>
                    </div>
                    <input type="range" x-model.number="form.inventory_issuance_approval_threshold" min="0" max="5000" step="50"
                           @input="debouncedPreview()"
                           class="w-full h-2 rounded-lg appearance-none cursor-pointer" style="accent-color:var(--primary)">
                    <div class="flex justify-between text-[10px] text-gray-400">
                        <span>Off (0)</span><span>{{ $currency }} 500</span><span>{{ $currency }} 1k</span><span>{{ $currency }} 2.5k</span><span>{{ $currency }} 5k</span>
                    </div>
                    <input type="number" x-model.number="form.inventory_issuance_approval_threshold" min="0" step="0.01"
                           @input="debouncedPreview()"
                           class="form-input w-full text-sm" :class="errors.inventory_issuance_approval_threshold ? 'border-red-400' : ''" placeholder="0">
                    <p x-show="errors.inventory_issuance_approval_threshold" x-text="errors.inventory_issuance_approval_threshold" class="text-[11px] text-red-500"></p>
                </div>
                <div class="flex items-center gap-2 px-3 py-2 rounded-lg text-xs"
                     :class="form.inventory_issuance_approval_threshold > 0 ? 'bg-blue-50 dark:bg-blue-900/10 text-blue-700 dark:text-blue-400' : 'bg-amber-50 dark:bg-amber-900/10 text-amber-700 dark:text-amber-400'">
                    <svg class="w-3.5 h-3.5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>
                        <template x-if="form.inventory_issuance_approval_threshold > 0">
                            <span>Issuances valued at <b x-text="'{{ $currency }} ' + parseFloat(form.inventory_issuance_approval_threshold).toFixed(2)"></b>+ require approval. Currently <b x-text="{{ $realImpact['pending_approvals'] }} + ' pending'"></b>. <a href="{{ route('admin.inventory.approvals') }}" class="underline font-bold">View Approvals →</a></span>
                        </template>
                        <template x-if="form.inventory_issuance_approval_threshold <= 0">
                            <span>No approval gate — ALL issuances auto-approved immediately. Set a threshold to add oversight.</span>
                        </template>
                    </span>
                </div>
            </div>
        </div>

        {{-- Section 3: Reorder Intelligence --}}
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm overflow-hidden">
            <div class="flex items-center gap-3 px-5 py-3.5 border-b border-gray-100 dark:border-white/[0.06] bg-gray-50 dark:bg-gray-700/30">
                <div class="w-7 h-7 rounded-lg flex items-center justify-center flex-shrink-0" style="background:color-mix(in srgb, var(--primary) 15%, white)">
                    <svg class="w-4 h-4" style="color:var(--primary)" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/></svg>
                </div>
                <div>
                    <h3 class="text-sm font-bold text-gray-900 dark:text-white">Reorder Intelligence</h3>
                    <p class="text-[11px] text-gray-400">Controls smart reorder quantity suggestions</p>
                </div>
                <div class="ml-auto">
                    <span class="text-[11px] font-bold px-2 py-0.5 rounded-full bg-emerald-50 dark:bg-emerald-900/20 text-emerald-600 dark:text-emerald-400">
                        {{ $realImpact['low_stock_items'] }} item{{ $realImpact['low_stock_items'] !== 1 ? 's' : '' }} need reorder
                    </span>
                </div>
            </div>
            <div class="p-5 space-y-4">
                <div class="space-y-3">
                    <div class="flex items-center justify-between">
                        <label class="text-xs font-semibold text-gray-600 dark:text-gray-300">Default Multiplier</label>
                        <span class="text-sm font-bold text-gray-900 dark:text-white" x-text="form.inventory_default_reorder_multiplier + '×'"></span>
                    </div>
                    <input type="range" x-model.number="form.inventory_default_reorder_multiplier" min="1" max="10" step="0.5"
                           class="w-full h-2 rounded-lg appearance-none cursor-pointer" style="accent-color:var(--primary)">
                    <div class="flex justify-between text-[10px] text-gray-400">
                        <span>1×</span><span>2×</span><span>3×</span><span>5×</span><span>10×</span>
                    </div>
                    <input type="number" x-model.number="form.inventory_default_reorder_multiplier" min="1" max="10" step="0.5"
                           class="form-input w-full text-sm" :class="errors.inventory_default_reorder_multiplier ? 'border-red-400' : ''">
                    <p x-show="errors.inventory_default_reorder_multiplier" x-text="errors.inventory_default_reorder_multiplier" class="text-[11px] text-red-500"></p>
                </div>
                <div class="flex items-center gap-2 px-3 py-2 rounded-lg text-xs" style="background:color-mix(in srgb, var(--primary) 8%, white);color:var(--primary)">
                    <svg class="w-3.5 h-3.5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>An item with reorder level 10 → suggestion: <b x-text="Math.round(10 * form.inventory_default_reorder_multiplier) + ' units'"></b>. <a href="{{ route('admin.inventory.reorder-requests') }}" class="underline font-bold">View Reorder Requests →</a></span>
                </div>
            </div>
        </div>

        {{-- Save button --}}
        <button type="button" @click="submit()" :disabled="saving"
                class="w-full inline-flex items-center justify-center gap-2 text-sm font-bold py-3.5 rounded-xl text-white shadow-sm transition-all disabled:opacity-60"
                style="background:linear-gradient(135deg, var(--primary), color-mix(in srgb, var(--primary) 80%, black))">
            <svg x-show="!saving" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
            <svg x-show="saving" class="animate-spin w-4 h-4" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/></svg>
            <span x-show="!saving">Save Settings</span>
            <span x-show="saving">Saving…</span>
        </button>
    </div>

    {{-- Sidebar --}}
    <div class="space-y-4">

        {{-- Current state --}}
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm p-5 space-y-4">
            <h3 class="text-sm font-bold text-gray-900 dark:text-white">Current State</h3>
            <div class="space-y-3">
                <div class="flex items-center justify-between">
                    <span class="text-xs text-gray-500">Batches expiring soon</span>
                    <span class="text-xs font-bold {{ $realImpact['batches_expiring'] > 0 ? 'text-orange-600' : 'text-emerald-600' }}">{{ $realImpact['batches_expiring'] }}</span>
                </div>
                <div class="flex items-center justify-between">
                    <span class="text-xs text-gray-500">Pending approvals</span>
                    <a href="{{ route('admin.inventory.approvals') }}" class="text-xs font-bold {{ $realImpact['pending_approvals'] > 0 ? 'text-amber-600' : 'text-gray-400' }} hover:underline">{{ $realImpact['pending_approvals'] }}</a>
                </div>
                <div class="flex items-center justify-between">
                    <span class="text-xs text-gray-500">Low stock items</span>
                    <a href="{{ route('admin.inventory.low-stock') }}" class="text-xs font-bold {{ $realImpact['low_stock_items'] > 0 ? 'text-red-500' : 'text-gray-400' }} hover:underline">{{ $realImpact['low_stock_items'] }}</a>
                </div>
            </div>
        </div>

        {{-- How it works --}}
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm p-5 space-y-3">
            <h3 class="text-sm font-bold text-gray-900 dark:text-white">How It Works</h3>
            <ul class="space-y-2.5 text-xs text-gray-500 dark:text-gray-400">
                <li class="flex gap-2"><span class="flex-shrink-0 w-4 h-4 rounded-full bg-orange-100 dark:bg-orange-900/30 text-orange-500 font-bold flex items-center justify-center text-[9px]">1</span>Expiry check runs daily at 7:30am — perishable batches within the window are flagged.</li>
                <li class="flex gap-2"><span class="flex-shrink-0 w-4 h-4 rounded-full bg-blue-100 dark:bg-blue-900/30 text-blue-500 font-bold flex items-center justify-center text-[9px]">2</span>Approval gate uses estimated value (qty × last batch unit cost). If 0, no gate exists.</li>
                <li class="flex gap-2"><span class="flex-shrink-0 w-4 h-4 rounded-full flex-shrink-0 font-bold flex items-center justify-center text-[9px] text-white" style="background:var(--primary)">3</span>Reorder suggestions use: (reorder_level × multiplier) − current_stock.</li>
            </ul>
        </div>

        {{-- Quick links --}}
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm p-5 space-y-2">
            <h3 class="text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Affected Pages</h3>
            <a href="{{ route('admin.inventory.expiry') }}" class="flex items-center gap-2 text-xs font-medium text-gray-700 dark:text-gray-300 hover:text-orange-600 dark:hover:text-orange-400 py-1.5 transition-colors">
                <svg class="w-3.5 h-3.5 text-orange-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                Expiry Report
            </a>
            <a href="{{ route('admin.inventory.approvals') }}" class="flex items-center gap-2 text-xs font-medium text-gray-700 dark:text-gray-300 hover:text-blue-600 dark:hover:text-blue-400 py-1.5 transition-colors">
                <svg class="w-3.5 h-3.5 text-blue-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                Approvals
            </a>
            <a href="{{ route('admin.inventory.reorder-requests') }}" class="flex items-center gap-2 text-xs font-medium text-gray-700 dark:text-gray-300 py-1.5 transition-colors" style="hover:color:var(--primary)">
                <svg class="w-3.5 h-3.5" style="color:var(--primary)" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                Reorder Requests
            </a>
            <a href="{{ route('admin.inventory.low-stock') }}" class="flex items-center gap-2 text-xs font-medium text-gray-700 dark:text-gray-300 hover:text-red-500 dark:hover:text-red-400 py-1.5 transition-colors">
                <svg class="w-3.5 h-3.5 text-red-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                Low Stock
            </a>
        </div>
    </div>
    </div>
</div>

<script>
function invSettingsPage() {
    const saved = @json($settings);
    let previewTimer = null;
    return {
        currency: @json($currency),
        form: { ...saved },
        saved: { ...saved },
        errors: {},
        saving: false,
        impact: {
            batches_flagged: {{ $realImpact['batches_expiring'] }},
            issuances_held: {{ $realImpact['pending_approvals'] }},
        },

        get isDirty() {
            return JSON.stringify(this.form) !== JSON.stringify(this.saved);
        },

        init() {
            this.form.inventory_expiry_alert_days           = parseInt(this.form.inventory_expiry_alert_days) || 30;
            this.form.inventory_issuance_approval_threshold = parseFloat(this.form.inventory_issuance_approval_threshold) || 0;
            this.form.inventory_default_reorder_multiplier  = parseFloat(this.form.inventory_default_reorder_multiplier) || 2;
            this.saved = { ...this.form };

            // Warn on unload if unsaved
            window.addEventListener('beforeunload', (e) => {
                if (this.isDirty) { e.preventDefault(); e.returnValue = ''; }
            });
        },

        debouncedPreview() {
            clearTimeout(previewTimer);
            previewTimer = setTimeout(() => this.fetchPreview(), 600);
        },

        fetchPreview() {
            const params = new URLSearchParams({
                days: this.form.inventory_expiry_alert_days,
                threshold: this.form.inventory_issuance_approval_threshold,
            });
            fetch('{{ route('admin.inventory.settings.preview-impact') }}?' + params, {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            })
                .then(r => r.json())
                .then(data => { this.impact.batches_flagged = data.batches_flagged; this.impact.issuances_held = data.issuances_held; })
                .catch(() => {});
        },

        submit() {
            this.saving = true;
            this.errors = {};
            fetch('{{ route('admin.inventory.settings.update') }}', {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                body: JSON.stringify({ ...this.form, _token: '{{ csrf_token() }}' }),
            })
                .then(async r => ({ ok: r.ok, data: await r.json() }))
                .then(({ ok, data }) => {
                    this.saving = false;
                    if (ok) {
                        this.saved = { ...this.form };
                        window._toast(data.message, 'success');
                    } else {
                        if (data.errors) {
                            this.errors = Object.fromEntries(Object.entries(data.errors).map(([k, v]) => [k, v[0]]));
                        }
                        window._toast(data.message || 'Please fix the highlighted fields.', 'error');
                    }
                })
                .catch(() => { this.saving = false; window._toast('Could not save settings.', 'error'); });
        },
    };
}
</script>
@endsection
