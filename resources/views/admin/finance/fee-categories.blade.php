@extends('layouts.app')
@section('page_title', 'Fee Categories')
@section('breadcrumb')
    <a href="{{ route('admin.finance.index') }}" class="hover:text-primary-600">Finance</a>
    <span class="mx-2">/</span>
    <a href="{{ route('admin.finance.fee-schedules') }}" class="hover:text-primary-600">Fee Schedules</a>
    <span class="mx-2">/</span><span>Fee Types</span>
@endsection

@section('content')
<div class="space-y-6">

{{-- ── Gradient header ── --}}
<div class="flex flex-wrap items-start justify-between gap-4">
    <div class="flex items-center gap-4">
        <div class="w-12 h-12 rounded-2xl flex items-center justify-center shadow-sm flex-shrink-0"
             style="background:linear-gradient(135deg,#6366f1,#818cf8)">
            <svg class="w-6 h-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
            </svg>
        </div>
        <div>
            <h1 class="text-2xl font-extrabold text-gray-900 dark:text-white leading-tight">Fee Categories</h1>
            <p class="text-sm text-gray-400 mt-0.5">Define fee types used in schedules (e.g. Tuition, PTA Levy, Boarding).</p>
        </div>
    </div>
    <a href="{{ route('admin.finance.fee-schedules') }}"
       class="inline-flex items-center gap-1.5 text-xs font-semibold px-3.5 py-2 rounded-xl
              bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700
              text-gray-500 dark:text-gray-400 hover:border-gray-300 transition-colors shadow-sm">
        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
        </svg>
        Fee Schedules
    </a>
</div>

{{-- Flash messages --}}
@if(session('success'))
<div class="flex items-center gap-2 px-4 py-3 rounded-xl
            bg-emerald-50 dark:bg-emerald-900/20 border border-emerald-200 dark:border-emerald-800
            text-emerald-700 dark:text-emerald-400 text-sm font-medium">
    <svg class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
    </svg>
    {{ session('success') }}
</div>
@endif
@if($errors->any())
<div class="px-4 py-3 rounded-xl bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 text-sm text-red-700 dark:text-red-400">
    {{ $errors->first() }}
</div>
@endif

{{-- ── Add fee category form ── --}}
@can('manage_finance')
<div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm overflow-hidden">
    <div class="h-1" style="background:linear-gradient(to right,#6366f1,#818cf8)"></div>
    <div class="p-5" x-data="{ open: false }">
        <button @click="open = !open"
                class="flex items-center gap-2 text-sm font-bold w-full"
                style="color:#6366f1">
            <div class="w-6 h-6 rounded-lg flex items-center justify-center flex-shrink-0"
                 style="background:rgba(99,102,241,0.1)">
                <svg class="w-3.5 h-3.5" style="color:#6366f1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
                </svg>
            </div>
            Add Fee Category
            <svg class="w-4 h-4 ml-auto transition-transform" :class="open ? 'rotate-180' : ''"
                 style="color:#6366f1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
            </svg>
        </button>
        <div x-show="open" x-cloak class="mt-4 pt-4" style="border-top:1px solid rgba(99,102,241,0.12)">
            <form method="POST" action="{{ route('admin.finance.fee-categories.store') }}"
                  class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 items-end">
                @csrf
                <div class="space-y-1">
                    <label class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">
                        Name <span class="text-red-500">*</span>
                    </label>
                    <input type="text" name="name" required placeholder="e.g. School Fees"
                           class="form-input w-full text-sm">
                </div>
                <div class="space-y-1">
                    <label class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Code</label>
                    <input type="text" name="code" placeholder="e.g. SCH" class="form-input w-full text-sm" maxlength="20">
                </div>
                <div class="space-y-1">
                    <label class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Description</label>
                    <input type="text" name="description" placeholder="Optional note" class="form-input w-full text-sm">
                </div>
                <div class="flex items-center gap-3">
                    <label class="flex items-center gap-2 text-sm cursor-pointer whitespace-nowrap text-gray-600 dark:text-gray-300">
                        <input type="checkbox" name="is_compulsory" value="1" checked
                               class="rounded border-gray-300 text-indigo-500 focus:ring-indigo-400">
                        Compulsory
                    </label>
                    <button type="submit"
                            class="inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-xl
                                   text-sm font-bold text-white shadow-sm whitespace-nowrap"
                            style="background:linear-gradient(135deg,#6366f1,#818cf8)">
                        Add
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endcan

{{-- ── Fee categories list ── --}}
<div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm overflow-hidden">
    <div class="h-1" style="background:linear-gradient(to right,#6366f1,#818cf8)"></div>
    <div class="px-5 py-3.5 border-b border-gray-100 dark:border-white/[0.06] flex items-center justify-between">
        <h2 class="text-sm font-bold text-gray-900 dark:text-white">All Fee Types</h2>
        <span class="text-xs font-semibold px-2 py-0.5 rounded-full"
              style="background:rgba(99,102,241,0.1);color:#6366f1">
            {{ $categories->count() }} {{ Str::plural('type', $categories->count()) }}
        </span>
    </div>
    <div class="overflow-x-auto">
        <table class="school-table">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Code</th>
                    <th class="hidden md:table-cell">Description</th>
                    <th class="text-center">Type</th>
                    <th class="text-center">Status</th>
                    @can('manage_finance')<th class="text-right">Actions</th>@endcan
                </tr>
            </thead>
            <tbody>
                @forelse($categories as $cat)
                <tr class="group {{ !$cat->is_active ? 'opacity-50' : '' }} hover:bg-gray-50/60 dark:hover:bg-white/[0.02] transition-colors"
                    x-data="{ editing: false }">
                    <td>
                        <p class="font-semibold text-gray-900 dark:text-white text-sm">{{ $cat->name }}</p>
                    </td>
                    <td class="font-mono text-xs text-gray-500">{{ $cat->code ?? '—' }}</td>
                    <td class="text-gray-500 text-xs hidden md:table-cell">{{ $cat->description ?? '—' }}</td>
                    <td class="text-center">
                        @if($cat->is_compulsory)
                        <span class="inline-flex items-center gap-1 text-[10px] font-bold px-2 py-0.5 rounded-full"
                              style="background:rgba(5,150,105,0.1);color:#059669">
                            <svg class="w-2.5 h-2.5" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                            </svg>
                            Compulsory
                        </span>
                        @else
                        <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-gray-100 dark:bg-gray-700 text-gray-400">
                            Optional
                        </span>
                        @endif
                    </td>
                    <td class="text-center">
                        @if($cat->is_active)
                        <span class="badge-green text-xs">Active</span>
                        @else
                        <span class="badge-gray text-xs">Inactive</span>
                        @endif
                    </td>
                    @can('manage_finance')
                    <td class="text-right">
                        <div class="flex items-center justify-end gap-0.5 opacity-0 group-hover:opacity-100 transition-opacity duration-150">
                            {{-- Edit --}}
                            <button @click="editing=true" title="Edit"
                                    class="w-7 h-7 rounded-lg flex items-center justify-center text-gray-400
                                           hover:text-blue-600 hover:bg-blue-50 dark:hover:bg-blue-900/20 transition-colors">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                          d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/>
                                </svg>
                            </button>
                            {{-- Toggle active --}}
                            <form method="POST" action="{{ route('admin.finance.fee-categories.toggle', $cat) }}" class="contents">
                                @csrf @method('PATCH')
                                <button type="submit" title="{{ $cat->is_active ? 'Deactivate' : 'Activate' }}"
                                        class="w-7 h-7 rounded-lg flex items-center justify-center transition-colors
                                               {{ $cat->is_active
                                                  ? 'text-gray-400 hover:text-amber-600 hover:bg-amber-50 dark:hover:bg-amber-900/20'
                                                  : 'text-gray-400 hover:text-emerald-600 hover:bg-emerald-50 dark:hover:bg-emerald-900/20' }}">
                                    @if($cat->is_active)
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M10 9v6m4-6v6m7-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                    </svg>
                                    @else
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                              d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664zM21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                    </svg>
                                    @endif
                                </button>
                            </form>
                            {{-- Delete (only if unused) --}}
                            @if(!$cat->schedules()->exists())
                            <form method="POST" action="{{ route('admin.finance.fee-categories.destroy', $cat) }}" class="contents">
                                @csrf @method('DELETE')
                                <button type="button" title="Delete"
                                        onclick="swalSubmit(this,'Delete Fee Category','Delete {{ addslashes($cat->name) }}? This cannot be undone.','Yes, Delete',true)"
                                        class="w-7 h-7 rounded-lg flex items-center justify-center text-gray-400
                                               hover:text-red-600 hover:bg-red-50 dark:hover:bg-red-900/20 transition-colors">
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                              d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                    </svg>
                                </button>
                            </form>
                            @endif
                        </div>

                        {{-- Edit modal --}}
                        <div x-show="editing" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
                            <div class="fixed inset-0 bg-black/50 backdrop-blur-sm" @click="editing=false"></div>
                            <div class="relative bg-white dark:bg-gray-800 rounded-2xl shadow-2xl max-w-md w-full z-10 overflow-hidden">
                                <div class="h-1" style="background:linear-gradient(to right,#6366f1,#818cf8)"></div>
                                <div class="p-6">
                                    <div class="flex items-start gap-3 mb-5">
                                        <div class="w-9 h-9 rounded-xl flex items-center justify-center flex-shrink-0"
                                             style="background:rgba(99,102,241,0.1)">
                                            <svg class="w-4 h-4" style="color:#6366f1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                      d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/>
                                            </svg>
                                        </div>
                                        <div class="flex-1 min-w-0">
                                            <h3 class="text-sm font-bold text-gray-900 dark:text-white">Edit Fee Category</h3>
                                            <p class="text-[11px] text-gray-400 mt-0.5">Update name, code, or settings</p>
                                        </div>
                                        <button @click="editing=false"
                                                class="w-7 h-7 rounded-lg flex items-center justify-center text-gray-400
                                                       hover:text-gray-600 hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors">
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                                            </svg>
                                        </button>
                                    </div>
                                    <form method="POST" action="{{ route('admin.finance.fee-categories.update', $cat) }}" class="space-y-4">
                                        @csrf @method('PUT')
                                        <div class="space-y-1">
                                            <label class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">
                                                Name <span class="text-red-500">*</span>
                                            </label>
                                            <input type="text" name="name" value="{{ $cat->name }}" required class="form-input w-full">
                                        </div>
                                        <div class="space-y-1">
                                            <label class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Code</label>
                                            <input type="text" name="code" value="{{ $cat->code }}" maxlength="20"
                                                   placeholder="e.g. SCH" class="form-input w-full">
                                        </div>
                                        <div class="space-y-1">
                                            <label class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Description</label>
                                            <input type="text" name="description" value="{{ $cat->description }}"
                                                   placeholder="Optional note" class="form-input w-full">
                                        </div>
                                        <label class="flex items-center gap-2.5 text-sm cursor-pointer text-gray-600 dark:text-gray-300">
                                            <input type="checkbox" name="is_compulsory" value="1"
                                                   {{ $cat->is_compulsory ? 'checked' : '' }}
                                                   class="rounded border-gray-300 text-indigo-500 focus:ring-indigo-400">
                                            Compulsory fee
                                        </label>
                                        <div class="flex gap-3 justify-end pt-1">
                                            <button type="button" @click="editing=false" class="btn-secondary text-sm">Cancel</button>
                                            <button type="submit" class="btn-primary text-sm">Save Changes</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </td>
                    @endcan
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="text-center py-14">
                        <div class="flex flex-col items-center gap-2 text-gray-400">
                            <div class="w-12 h-12 rounded-2xl flex items-center justify-center"
                                 style="background:rgba(99,102,241,0.07)">
                                <svg class="w-6 h-6" style="color:#6366f1;opacity:0.4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                          d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                                </svg>
                            </div>
                            <p class="text-sm font-medium">No fee categories yet.</p>
                            <p class="text-xs">Add one above to start setting up fee schedules.</p>
                        </div>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

</div>
@endsection
