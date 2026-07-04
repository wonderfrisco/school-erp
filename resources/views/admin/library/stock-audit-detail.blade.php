@extends('layouts.app')
@section('page_title', 'Stock Audit')
@section('breadcrumb')
    <a href="{{ route('admin.library.index') }}" class="hover:text-primary-600">Library</a>
    <span class="mx-2">/</span>
    <a href="{{ route('admin.library.stock-audits') }}" class="hover:text-primary-600">Stock Audits</a>
    <span class="mx-2">/</span><span>{{ $audit->audit_date?->format('d M Y') }}</span>
@endsection

@section('content')
<div class="space-y-5" x-data="stockAuditDetailPage()" x-init="init()">

    <div class="flex items-center justify-between gap-4 flex-wrap">
        <div>
            <h1 class="text-xl sm:text-2xl font-extrabold text-gray-900 dark:text-white leading-tight">Stock Audit — {{ $audit->audit_date?->format('d M Y') }}</h1>
            <p class="text-xs sm:text-sm text-gray-400 mt-0.5">
                {{ $audit->scope_category ?? 'Full catalogue' }} · {{ $items->count() }} book(s) to check · Conducted by {{ $audit->conductor?->name ?? '—' }}
            </p>
        </div>
        <div class="flex items-center gap-2">
            @if($audit->status === 'completed')
            <a href="{{ route('admin.library.stock-audits.export', $audit) }}" class="btn-secondary text-sm">Export</a>
            @if(!$audit->adjustments_applied_at && $audit->items()->where('condition', 'missing')->exists())
            <button type="button" onclick="window.stockAuditDetailPage.applyAdjustments()" class="inline-flex items-center gap-1.5 text-sm font-bold px-3.5 py-2 rounded-xl text-white shadow-sm bg-amber-500 hover:bg-amber-600 transition-colors">
                Apply to Catalogue
            </button>
            @endif
            <span class="text-[11px] font-bold px-3 py-2 rounded-xl bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400">Completed</span>
            @else
            <button type="button" onclick="window.stockAuditDetailPage.markRemainingGood()" class="btn-secondary text-sm">Mark Rest as Good</button>
            <button type="button" onclick="window.stockAuditDetailPage.completeAudit()" class="inline-flex items-center gap-1.5 text-sm font-bold px-4 py-2 rounded-xl text-white shadow-sm" style="background:linear-gradient(135deg, var(--primary), color-mix(in srgb, var(--primary) 80%, black))">
                Complete Audit
            </button>
            @endif
        </div>
    </div>

    {{-- Audit notes (editable inline) --}}
    @if($audit->notes || $audit->status === 'in_progress')
    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm p-4"
         x-data="{ editNotes: false, notes: {{ Illuminate\Support\Js::from($audit->notes ?? '') }}, saving: false }">
        <div class="flex items-start justify-between gap-3">
            <div class="flex-1 min-w-0">
                <p class="text-xs font-semibold text-gray-500 dark:text-gray-400 mb-1.5">Audit Notes</p>
                <p x-show="!editNotes" class="text-sm" :class="notes ? 'text-gray-700 dark:text-gray-300' : 'text-gray-400 italic'" x-text="notes || 'No notes — click Edit to add context for this audit run.'"></p>
                <textarea x-show="editNotes" x-cloak x-model="notes" rows="2" @keydown.escape="editNotes=false" class="form-input w-full text-sm"></textarea>
            </div>
            @if($audit->status === 'in_progress')
            <div class="flex gap-2 flex-shrink-0 pt-5">
                <button x-show="!editNotes" @click="editNotes=true" class="text-xs text-gray-400 hover:text-gray-600 dark:hover:text-gray-200">Edit</button>
                <button x-show="editNotes" x-cloak @click="
                    saving=true;
                    fetch('{{ url('admin/library/stock-audits/'.$audit->id.'/notes') }}',{method:'PUT',headers:{'Accept':'application/json','Content-Type':'application/json','X-Requested-With':'XMLHttpRequest'},body:JSON.stringify({notes:notes,_token:'{{ csrf_token() }}'})})
                        .then(async r=>({ok:r.ok,data:await r.json()}))
                        .then(({ok,data})=>{saving=false;if(ok){editNotes=false;window._toast('Notes saved.','success');}else{window._toast('Could not save.','error');}})
                        .catch(()=>{saving=false;});" :disabled="saving"
                    class="text-xs font-bold transition-colors" style="color:var(--primary)">Save</button>
                <button x-show="editNotes" x-cloak @click="editNotes=false" class="text-xs text-gray-400 hover:text-gray-600">Cancel</button>
            </div>
            @endif
        </div>
    </div>
    @endif

    {{-- Filters --}}
    @if($audit->status === 'in_progress')
    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm p-4 flex flex-col sm:flex-row gap-3">
        <div class="relative flex-1">
            <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-3.5 h-3.5 text-gray-400 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
            <input type="text" x-model="search" @input.debounce.350ms="applyFilters()" placeholder="Search by book title…" class="form-input w-full text-sm" style="padding-left:2.25rem">
        </div>
        <div class="sm:w-48">
            <select x-model="filter" @change="applyFilters()" class="form-input w-full text-sm">
                <option value="">All books</option>
                <option value="unchecked">Unchecked only</option>
            </select>
        </div>
    </div>
    @endif

    <div id="stockAuditItemsWrap">
        @include('admin.library._stock-audit-items', ['audit' => $audit, 'items' => $items])
    </div>
</div>

<script>
function stockAuditDetailPage() {
    return {
        search: '',
        filter: '',
        init() {
            window.stockAuditDetailPage = this;
            window._auditRefresh = () => this.applyFilters();
        },
        applyFilters() {
            const u = new URL('{{ route('admin.library.stock-audits.show', $audit) }}', window.location.origin);
            if (this.search) u.searchParams.set('search', this.search);
            if (this.filter) u.searchParams.set('filter', this.filter);
            fetch(u.toString(), { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
                .then(r => r.json())
                .then(data => {
                    const wrap = document.getElementById('stockAuditItemsWrap');
                    wrap.innerHTML = data.html;
                    if (window.Alpine) Alpine.initTree(wrap);
                })
                .catch(() => window._toast('Could not load items.', 'error'));
        },
        toggleEdit(itemId) {
            const row = document.querySelector(`[data-item-row="${itemId}"]`);
            if (!row) return;
            row.querySelectorAll('[data-display]').forEach(el => el.style.display = 'none');
            row.querySelectorAll('[data-edit]').forEach(el => el.style.display = '');
            row.querySelector('[data-edit-btn]').style.display = 'none';
            row.querySelector('[data-save-btn]').style.display = '';
        },
        saveItem(itemId) {
            const row = document.querySelector(`[data-item-row="${itemId}"]`);
            if (!row) return;
            const edits = row.querySelectorAll('[data-edit]');
            const found_quantity = edits[0].value;
            const condition = edits[1].value;
            const notes = edits[2].value;
            fetch(`{{ url('admin/library/stock-audit-items') }}/${itemId}`, {
                method: 'PUT',
                headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                body: JSON.stringify({ found_quantity, condition, notes, _token: '{{ csrf_token() }}' }),
            })
                .then(async r => ({ ok: r.ok, data: await r.json() }))
                .then(({ ok, data }) => {
                    if (ok) { this.applyFilters(); } else { window._toast(data.message || 'Could not save.', 'error'); }
                })
                .catch(() => window._toast('Could not save.', 'error'));
        },
        markRemainingGood() {
            window._showModal({
                title: 'Mark Rest as Good',
                text: 'Mark every still-unchecked book as found, in good condition, at its expected quantity? Use this once you\'ve manually verified the rest.',
                confirmText: 'Mark as Good',
            }).then(ok => {
                if (!ok) return;
                fetch('{{ route('admin.library.stock-audits.mark-remaining-good', $audit) }}', {
                    method: 'POST',
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: `_token={{ csrf_token() }}`,
                })
                    .then(async r => ({ ok: r.ok, data: await r.json() }))
                    .then(({ ok, data }) => {
                        window._toast(data.message, ok ? 'success' : 'error');
                        if (ok) this.applyFilters();
                    })
                    .catch(() => window._toast('Could not update remaining items.', 'error'));
            });
        },
        completeAudit() {
            window._showModal({
                title: 'Complete Audit',
                text: 'Mark this audit as complete? You won\'t be able to edit items afterward.',
                confirmText: 'Complete Audit',
            }).then(ok => {
                if (!ok) return;
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = '{{ route('admin.library.stock-audits.complete', $audit) }}';
                form.innerHTML = '@csrf';
                document.body.appendChild(form);
                form.submit();
            });
        },
        applyAdjustments() {
            window._showModal({
                title: 'Apply to Catalogue',
                text: 'Reduce catalogue quantities by 1 for every book flagged missing in this audit? This cannot be undone.',
                confirmText: 'Apply Adjustments',
                danger: true,
            }).then(ok => {
                if (!ok) return;
                fetch('{{ route('admin.library.stock-audits.apply-adjustments', $audit) }}', {
                    method: 'POST',
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: `_token={{ csrf_token() }}`,
                })
                    .then(async r => ({ ok: r.ok, data: await r.json() }))
                    .then(({ ok, data }) => {
                        window._toast(data.message, ok ? 'success' : 'error');
                        if (ok) window.location.reload();
                    })
                    .catch(() => window._toast('Could not apply adjustments.', 'error'));
            });
        },
    };
}
</script>
@endsection
