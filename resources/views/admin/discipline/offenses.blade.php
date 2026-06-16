@extends('layouts.app')
@section('page_title', 'Offense Types')
@section('breadcrumb')
<a href="{{ route('admin.discipline.index') }}" class="hover:text-red-600 transition-colors">Discipline</a>
<span class="mx-2 text-gray-300">/</span><span>Offense Types</span>
@endsection

@section('content')
@php
    $sevCfg = [
        'minor'            => ['label'=>'Minor',           'color'=>'#6b7280','bg'=>'rgba(107,114,128,0.1)'],
        'moderate'         => ['label'=>'Moderate',        'color'=>'#f59e0b','bg'=>'rgba(245,158,11,0.1)'],
        'serious'          => ['label'=>'Serious',         'color'=>'#f97316','bg'=>'rgba(249,115,22,0.1)'],
        'gross_misconduct' => ['label'=>'Gross Misconduct','color'=>'#ef4444','bg'=>'rgba(239,68,68,0.1)'],
    ];
@endphp

<div class="space-y-5">

{{-- Header --}}
<div class="flex flex-wrap items-start justify-between gap-4">
    <div class="flex items-center gap-4">
        <div class="w-12 h-12 rounded-2xl flex items-center justify-center shadow-sm flex-shrink-0"
             style="background:linear-gradient(135deg,#ef4444,#f97316)">
            <svg class="w-6 h-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"/>
            </svg>
        </div>
        <div>
            <h1 class="text-2xl font-extrabold text-gray-900 dark:text-white leading-tight">Offense Types</h1>
            <p class="text-sm text-gray-400 mt-0.5">Manage the catalog of discipline offense types</p>
        </div>
    </div>
    <button x-data @click="$dispatch('open-add-offense')"
            class="inline-flex items-center gap-1.5 text-sm font-semibold px-4 py-2 rounded-xl text-white shadow-sm hover:opacity-90 transition-all"
            style="background:linear-gradient(135deg,#ef4444,#f97316)">
        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
        Add Offense Type
    </button>
</div>

{{-- Nav tabs --}}
<div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm">
    <nav class="flex items-center gap-1 px-4 pt-3 pb-0 border-b border-gray-100 dark:border-gray-700">
        @php
            $tabs = [
                ['route'=>'admin.discipline.index',    'label'=>'Records',       'path'=>'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2'],
                ['route'=>'admin.discipline.analytics','label'=>'Analytics',     'path'=>'M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z'],
                ['route'=>'admin.discipline.offenses', 'label'=>'Offense Types', 'path'=>'M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4'],
            ];
        @endphp
        @foreach($tabs as $tab)
        @php $active = request()->routeIs($tab['route']); @endphp
        <a href="{{ route($tab['route']) }}"
           class="flex items-center gap-1.5 px-3 py-2.5 text-sm font-semibold rounded-t-lg border-b-2 -mb-px transition-colors
                  {{ $active ? 'border-red-500 text-red-600 dark:text-red-400' : 'border-transparent text-gray-500 hover:text-gray-700 dark:hover:text-gray-300' }}">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="{{ $tab['path'] }}"/>
            </svg>
            {{ $tab['label'] }}
        </a>
        @endforeach
    </nav>

    {{-- Severity stat chips --}}
    <div class="flex flex-wrap gap-2 p-4">
        @php
            $chips = [
                ['label'=>'Total',           'value'=>$counts['total'],    'color'=>'#6366f1','bg'=>'rgba(99,102,241,0.08)'],
                ['label'=>'Active',          'value'=>$counts['active'],   'color'=>'#059669','bg'=>'rgba(5,150,105,0.08)'],
                ['label'=>'Minor',           'value'=>$counts['minor'],    'color'=>'#6b7280','bg'=>'rgba(107,114,128,0.08)'],
                ['label'=>'Moderate',        'value'=>$counts['moderate'], 'color'=>'#f59e0b','bg'=>'rgba(245,158,11,0.08)'],
                ['label'=>'Serious',         'value'=>$counts['serious'],  'color'=>'#f97316','bg'=>'rgba(249,115,22,0.08)'],
                ['label'=>'Gross Misconduct','value'=>$counts['gross'],    'color'=>'#ef4444','bg'=>'rgba(239,68,68,0.08)'],
            ];
        @endphp
        @foreach($chips as $ch)
        <div class="flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-bold"
             style="background:{{ $ch['bg'] }};color:{{ $ch['color'] }}">
            {{ $ch['label'] }}
            <span class="font-extrabold">{{ $ch['value'] }}</span>
        </div>
        @endforeach
    </div>
</div>

{{-- Flash messages --}}
@if(session('success'))
<div class="px-5 py-3 text-sm font-medium text-emerald-700 bg-emerald-50 dark:bg-emerald-900/20 rounded-2xl border border-emerald-100 dark:border-emerald-800">
    {{ session('success') }}
</div>
@endif
@if(session('error'))
<div class="px-5 py-3 text-sm font-medium text-red-700 bg-red-50 dark:bg-red-900/20 rounded-2xl border border-red-100 dark:border-red-800">
    {{ session('error') }}
</div>
@endif

{{-- Bulk action bar --}}
<div id="off-bulk-bar" style="display:none"
     class="bg-orange-50 dark:bg-orange-900/20 border border-orange-200 dark:border-orange-800 rounded-2xl px-4 py-3 flex items-center gap-3 flex-wrap">
    <span class="text-sm font-semibold text-orange-700 dark:text-orange-300 flex items-center gap-1.5">
        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        <span id="off-bulk-count">0 selected</span>
    </span>
    <form method="POST" action="{{ route('admin.discipline.offenses.bulk') }}" id="off-bulk-form" onsubmit="return offBulkConfirm(this)" class="flex items-center gap-2">
        @csrf
        <div id="off-bulk-ids"></div>
        <select name="action" class="text-sm border border-orange-300 dark:border-orange-700 rounded-lg px-2 py-1.5 bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-200 focus:ring-2 focus:ring-orange-400 focus:outline-none">
            <option value="">Choose action…</option>
            <option value="activate">Activate selected</option>
            <option value="deactivate">Deactivate selected</option>
            <option value="delete">Delete selected</option>
        </select>
        <button type="submit"
                class="text-sm font-semibold px-3 py-1.5 rounded-lg text-white"
                style="background:linear-gradient(135deg,#ef4444,#f97316)">
            Apply
        </button>
    </form>
    <button onclick="offClearAll()" class="text-xs font-semibold text-orange-600 dark:text-orange-400 hover:underline ml-auto">
        Deselect all
    </button>
</div>

{{-- Offenses table --}}
<div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="border-b border-gray-100 dark:border-gray-700 bg-gray-50 dark:bg-gray-800/50">
                    <th class="pl-4 pr-2 py-3 w-8">
                        <input type="checkbox" id="off-select-all" onchange="offToggleAll(this.checked)"
                               class="w-4 h-4 rounded border-gray-300 text-orange-500 focus:ring-orange-400 cursor-pointer">
                    </th>
                    <th class="text-left text-[10px] font-bold text-gray-400 uppercase tracking-widest px-5 py-3">Offense</th>
                    <th class="text-left text-[10px] font-bold text-gray-400 uppercase tracking-widest px-4 py-3">Severity</th>
                    <th class="text-left text-[10px] font-bold text-gray-400 uppercase tracking-widest px-4 py-3">Records</th>
                    <th class="text-left text-[10px] font-bold text-gray-400 uppercase tracking-widest px-4 py-3">Status</th>
                    <th class="px-4 py-3 w-10"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50 dark:divide-gray-700/50">
                @forelse($offenses as $o)
                @php $sev = $sevCfg[$o->severity] ?? $sevCfg['minor']; @endphp
                <tr class="off-row group hover:bg-gray-50/70 dark:hover:bg-gray-700/20 transition-colors" data-id="{{ $o->id }}">
                    <td class="pl-4 pr-2 py-3.5">
                        <input type="checkbox" value="{{ $o->id }}" onchange="offCbChange(this)"
                               class="off-cb w-4 h-4 rounded border-gray-300 text-orange-500 focus:ring-orange-400 cursor-pointer">
                    </td>
                    <td class="px-5 py-3.5">
                        <p class="font-semibold text-gray-900 dark:text-white">{{ $o->name }}</p>
                        @if($o->description)
                        <p class="text-[11px] text-gray-400 mt-0.5 line-clamp-1">{{ $o->description }}</p>
                        @endif
                    </td>
                    <td class="px-4 py-3.5">
                        <span class="inline-flex text-[11px] font-bold px-2.5 py-0.5 rounded-full"
                              style="background:{{ $sev['bg'] }};color:{{ $sev['color'] }}">
                            {{ $sev['label'] }}
                        </span>
                    </td>
                    <td class="px-4 py-3.5">
                        <span class="text-sm font-bold text-gray-700 dark:text-gray-300">{{ $o->records_count }}</span>
                    </td>
                    <td class="px-4 py-3.5">
                        @if($o->is_active)
                        <span class="inline-flex items-center gap-1 text-[11px] font-bold text-emerald-600 dark:text-emerald-400">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>Active
                        </span>
                        @else
                        <span class="inline-flex items-center gap-1 text-[11px] font-bold text-gray-400">
                            <span class="w-1.5 h-1.5 rounded-full bg-gray-300"></span>Inactive
                        </span>
                        @endif
                    </td>
                    <td class="px-4 py-3.5">
                        <div class="flex items-center gap-0.5 opacity-0 group-hover:opacity-100 transition-opacity">
                            @php $op = json_encode(['id'=>$o->id,'name'=>$o->name,'description'=>$o->description,'severity'=>$o->severity]); @endphp
                            <button type="button" title="Edit"
                                    data-offense="{{ $op }}"
                                    x-data @click="$dispatch('edit-offense', JSON.parse($el.dataset.offense))"
                                    class="w-7 h-7 rounded-lg flex items-center justify-center text-gray-400 hover:text-blue-600 hover:bg-blue-50 dark:hover:bg-blue-900/30 transition-colors">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
                            </button>
                            <form method="POST" action="{{ route('admin.discipline.offenses.toggle', $o) }}" class="inline">
                                @csrf @method('PATCH')
                                <button type="submit" title="{{ $o->is_active ? 'Deactivate' : 'Activate' }}"
                                        class="w-7 h-7 rounded-lg flex items-center justify-center text-gray-400 {{ $o->is_active ? 'hover:text-amber-600 hover:bg-amber-50' : 'hover:text-emerald-600 hover:bg-emerald-50' }} transition-colors">
                                    @if($o->is_active)
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/></svg>
                                    @else
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                    @endif
                                </button>
                            </form>
                            @if($o->records_count === 0)
                            <form method="POST" action="{{ route('admin.discipline.offenses.destroy', $o) }}"
                                  onsubmit="return offSingleDelete(this)" class="inline">
                                @csrf @method('DELETE')
                                <button type="submit" title="Delete"
                                        class="w-7 h-7 rounded-lg flex items-center justify-center text-gray-400 hover:text-red-600 hover:bg-red-50 dark:hover:bg-red-900/30 transition-colors">
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                </button>
                            </form>
                            @endif
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="px-5 py-16 text-center text-gray-400">
                        <svg class="w-10 h-10 mx-auto mb-3 opacity-30" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"/></svg>
                        <p class="text-sm font-medium">No offense types defined yet</p>
                        <p class="text-xs mt-1">Add your first offense type to get started</p>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- Confirm modal --}}
<div id="off-confirm-modal" style="display:none" class="fixed inset-0 z-[60] flex items-center justify-center p-4">
    <div class="absolute inset-0 bg-black/50 backdrop-blur-sm" onclick="offConfirmCancel()"></div>
    <div class="relative bg-white dark:bg-gray-800 rounded-2xl shadow-2xl w-full max-w-sm">
        <div class="p-6">
            <div class="flex items-start gap-4 mb-5">
                <div id="off-confirm-icon" class="w-10 h-10 rounded-full flex items-center justify-center flex-shrink-0"></div>
                <div class="flex-1 min-w-0">
                    <h3 id="off-confirm-title" class="text-base font-bold text-gray-900 dark:text-white"></h3>
                    <p id="off-confirm-msg" class="text-sm text-gray-500 dark:text-gray-400 mt-1"></p>
                </div>
            </div>
            <div class="flex items-center justify-end gap-3">
                <button onclick="offConfirmCancel()"
                        class="px-4 py-2 text-sm font-semibold text-gray-600 dark:text-gray-300 bg-gray-100 dark:bg-gray-700 rounded-xl hover:bg-gray-200 dark:hover:bg-gray-600 transition-colors">
                    Cancel
                </button>
                <button id="off-confirm-ok" onclick="offConfirmOk()"
                        class="px-4 py-2 text-sm font-semibold text-white rounded-xl transition-colors">
                    Confirm
                </button>
            </div>
        </div>
    </div>
</div>

</div>

{{-- ════════════════ ADD OFFENSE MODAL ════════════════ --}}
<div x-data="{ open: false }"
     @open-add-offense.window="open=true"
     @keydown.escape.window="open=false">
    <div x-show="open" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div class="absolute inset-0 bg-black/50 backdrop-blur-sm" @click="open=false"></div>
        <div class="relative bg-white dark:bg-gray-800 rounded-2xl shadow-2xl max-w-md w-full z-10 overflow-hidden">
            <div class="h-1" style="background:linear-gradient(to right,#ef4444,#f97316)"></div>
            <div class="flex items-center justify-between px-6 py-4 border-b border-gray-100 dark:border-gray-700">
                <h3 class="text-base font-bold text-gray-900 dark:text-white">Add Offense Type</h3>
                <button @click="open=false" class="w-8 h-8 rounded-full flex items-center justify-center text-gray-400 hover:bg-gray-100 transition-colors">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <form method="POST" action="{{ route('admin.discipline.offenses.store') }}" class="px-6 py-5 space-y-4">
                @csrf
                <div>
                    <label class="text-xs font-semibold text-gray-600 dark:text-gray-400 block mb-1">Name *</label>
                    <input type="text" name="name" class="form-input w-full text-sm" required placeholder="e.g. Truancy, Fighting, Cheating…">
                </div>
                <div>
                    <label class="text-xs font-semibold text-gray-600 dark:text-gray-400 block mb-1">Default Severity *</label>
                    <select name="severity" class="form-input w-full text-sm" required>
                        @foreach(['minor'=>'Minor','moderate'=>'Moderate','serious'=>'Serious','gross_misconduct'=>'Gross Misconduct'] as $v=>$l)
                        <option value="{{ $v }}">{{ $l }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-xs font-semibold text-gray-600 dark:text-gray-400 block mb-1">Description</label>
                    <textarea name="description" rows="2" class="form-input w-full text-sm" placeholder="Optional description of this offense…"></textarea>
                </div>
                <div class="flex gap-3 pt-1">
                    <button type="button" @click="open=false"
                            class="flex-1 py-2.5 rounded-xl text-sm font-semibold bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300 hover:bg-gray-200 transition-colors">
                        Cancel
                    </button>
                    <button type="submit"
                            class="flex-1 py-2.5 rounded-xl text-sm font-semibold text-white"
                            style="background:linear-gradient(135deg,#ef4444,#f97316)">
                        Add Offense
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- ════════════════ EDIT OFFENSE MODAL ════════════════ --}}
<div x-data="{
        open: false,
        o: {},
        init() {
            window.addEventListener('edit-offense', e => {
                this.o = e.detail;
                this.open = true;
            });
        }
     }"
     @keydown.escape.window="open=false">
    <div x-show="open" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div class="absolute inset-0 bg-black/50 backdrop-blur-sm" @click="open=false"></div>
        <div class="relative bg-white dark:bg-gray-800 rounded-2xl shadow-2xl max-w-md w-full z-10 overflow-hidden">
            <div class="h-1" style="background:linear-gradient(to right,#3b82f6,#6366f1)"></div>
            <div class="flex items-center justify-between px-6 py-4 border-b border-gray-100 dark:border-gray-700">
                <h3 class="text-base font-bold text-gray-900 dark:text-white">Edit Offense Type</h3>
                <button @click="open=false" class="w-8 h-8 rounded-full flex items-center justify-center text-gray-400 hover:bg-gray-100 transition-colors">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <form method="POST" :action="`{{ url('admin/discipline/offenses') }}/${o.id}`" class="px-6 py-5 space-y-4">
                @csrf @method('PUT')
                <div>
                    <label class="text-xs font-semibold text-gray-600 dark:text-gray-400 block mb-1">Name *</label>
                    <input type="text" name="name" class="form-input w-full text-sm" required :value="o.name||''">
                </div>
                <div>
                    <label class="text-xs font-semibold text-gray-600 dark:text-gray-400 block mb-1">Default Severity *</label>
                    <select name="severity" class="form-input w-full text-sm" required>
                        @foreach(['minor'=>'Minor','moderate'=>'Moderate','serious'=>'Serious','gross_misconduct'=>'Gross Misconduct'] as $v=>$l)
                        <option value="{{ $v }}" :selected="o.severity === '{{ $v }}'">{{ $l }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-xs font-semibold text-gray-600 dark:text-gray-400 block mb-1">Description</label>
                    <textarea name="description" rows="2" class="form-input w-full text-sm" x-text="o.description||''"></textarea>
                </div>
                <div class="flex gap-3 pt-1">
                    <button type="button" @click="open=false"
                            class="flex-1 py-2.5 rounded-xl text-sm font-semibold bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300 hover:bg-gray-200 transition-colors">
                        Cancel
                    </button>
                    <button type="submit"
                            class="flex-1 py-2.5 rounded-xl text-sm font-semibold text-white"
                            style="background:linear-gradient(135deg,#3b82f6,#6366f1)">
                        Save Changes
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
let _offPendingForm = null;

function _offSyncBar() {
    const cbs  = document.querySelectorAll('.off-cb:checked');
    const all  = document.querySelectorAll('.off-cb');
    const bar  = document.getElementById('off-bulk-bar');
    const cnt  = document.getElementById('off-bulk-count');
    const ids  = document.getElementById('off-bulk-ids');
    const sa   = document.getElementById('off-select-all');
    const n    = cbs.length;
    bar.style.display = n > 0 ? 'flex' : 'none';
    cnt.textContent   = n + ' selected';
    ids.innerHTML     = '';
    cbs.forEach(cb => {
        const inp = document.createElement('input');
        inp.type = 'hidden'; inp.name = 'ids[]'; inp.value = cb.value;
        ids.appendChild(inp);
    });
    if (sa) {
        sa.checked       = n > 0 && n === all.length;
        sa.indeterminate = n > 0 && n < all.length;
    }
}

window.offCbChange = function(cb) {
    cb.closest('tr').classList.toggle('bg-orange-50', cb.checked);
    cb.closest('tr').classList.toggle('dark:bg-orange-900/10', cb.checked);
    _offSyncBar();
};

window.offToggleAll = function(checked) {
    document.querySelectorAll('.off-cb').forEach(cb => {
        cb.checked = checked;
        cb.closest('tr').classList.toggle('bg-orange-50', checked);
        cb.closest('tr').classList.toggle('dark:bg-orange-900/10', checked);
    });
    _offSyncBar();
};

window.offClearAll = function() {
    document.querySelectorAll('.off-cb').forEach(cb => {
        cb.checked = false;
        cb.closest('tr').classList.remove('bg-orange-50','dark:bg-orange-900/10');
    });
    const sa = document.getElementById('off-select-all');
    if (sa) { sa.checked = false; sa.indeterminate = false; }
    document.getElementById('off-bulk-bar').style.display = 'none';
    document.getElementById('off-bulk-ids').innerHTML = '';
};

window.offBulkConfirm = function(form) {
    const action = form.querySelector('[name="action"]').value;
    if (!action) {
        const sel = form.querySelector('[name="action"]');
        sel.classList.add('ring-2','ring-red-400');
        setTimeout(() => sel.classList.remove('ring-2','ring-red-400'), 1500);
        return false;
    }
    if (action === 'activate' || action === 'deactivate') return true;
    const n = document.querySelectorAll('.off-cb:checked').length;
    const modal = document.getElementById('off-confirm-modal');
    const icon  = document.getElementById('off-confirm-icon');
    const title = document.getElementById('off-confirm-title');
    const msg   = document.getElementById('off-confirm-msg');
    const ok    = document.getElementById('off-confirm-ok');
    icon.innerHTML = '<svg class="w-5 h-5 text-red-600" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>';
    icon.style.background = 'rgba(239,68,68,0.1)';
    title.textContent = 'Delete ' + n + ' offense type' + (n !== 1 ? 's' : '') + '?';
    msg.textContent   = 'Only types with no attached records will be deleted. This cannot be undone.';
    ok.textContent    = 'Delete';
    ok.style.background = '#ef4444';
    _offPendingForm = form;
    modal.style.display = 'flex';
    return false;
};

window.offSingleDelete = function(form) {
    const modal = document.getElementById('off-confirm-modal');
    const icon  = document.getElementById('off-confirm-icon');
    const title = document.getElementById('off-confirm-title');
    const msg   = document.getElementById('off-confirm-msg');
    const ok    = document.getElementById('off-confirm-ok');
    icon.innerHTML = '<svg class="w-5 h-5 text-red-600" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>';
    icon.style.background = 'rgba(239,68,68,0.1)';
    title.textContent = 'Delete this offense type?';
    msg.textContent   = 'This action cannot be undone.';
    ok.textContent    = 'Delete';
    ok.style.background = '#ef4444';
    _offPendingForm = form;
    modal.style.display = 'flex';
    return false;
};

window.offConfirmOk = function() {
    document.getElementById('off-confirm-modal').style.display = 'none';
    if (_offPendingForm) { _offPendingForm.submit(); _offPendingForm = null; }
};

window.offConfirmCancel = function() {
    document.getElementById('off-confirm-modal').style.display = 'none';
    _offPendingForm = null;
};
</script>
@endpush

@endsection
