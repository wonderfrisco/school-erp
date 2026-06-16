@extends('layouts.app')
@section('page_title', 'Finance Categories')
@section('breadcrumb')
    <a href="{{ route('admin.finance.index') }}" class="hover:text-primary-600">Finance</a>
    <span class="mx-2">/</span><span>Categories</span>
@endsection

@section('content')
@php
    $incomeCategories  = $categories->where('type', 'income');
    $expenseCategories = $categories->where('type', 'expense');
    $incomeCount       = $incomeCategories->count();
    $expenseCount      = $expenseCategories->count();
    $activeCount       = $categories->where('is_active', true)->count();
@endphp
<div class="space-y-6">

{{-- ── Header ── --}}
<div class="flex flex-wrap items-start justify-between gap-4">
    <div class="flex items-center gap-4">
        <div class="w-12 h-12 rounded-2xl flex items-center justify-center shadow-sm flex-shrink-0"
             style="background:linear-gradient(135deg,#059669,#10b981)">
            <svg class="w-6 h-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A2 2 0 013 12V7a2 2 0 012-2z"/>
            </svg>
        </div>
        <div>
            <h1 class="text-2xl font-extrabold text-gray-900 dark:text-white leading-tight">Finance Categories</h1>
            <div class="flex items-center flex-wrap gap-2 mt-1.5">
                <span class="inline-flex items-center gap-1.5 text-[11px] font-semibold px-2.5 py-0.5 rounded-full"
                      style="background:rgba(5,150,105,0.1);color:#059669">
                    <span class="w-1.5 h-1.5 rounded-full" style="background:#059669"></span>
                    {{ $incomeCount }} Income
                </span>
                <span class="inline-flex items-center gap-1.5 text-[11px] font-semibold px-2.5 py-0.5 rounded-full"
                      style="background:rgba(239,68,68,0.1);color:#ef4444">
                    <span class="w-1.5 h-1.5 rounded-full" style="background:#ef4444"></span>
                    {{ $expenseCount }} Expense
                </span>
                <span class="inline-flex items-center gap-1.5 text-[11px] font-medium px-2.5 py-0.5 rounded-full bg-gray-100 dark:bg-gray-700 text-gray-500 dark:text-gray-400">
                    {{ $activeCount }} Active
                </span>
            </div>
        </div>
    </div>
    <a href="{{ route('admin.finance.index') }}"
       class="inline-flex items-center gap-1.5 text-xs font-semibold px-3.5 py-2 rounded-xl
              bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700
              text-gray-500 dark:text-gray-400 hover:border-gray-300 dark:hover:border-gray-600
              transition-colors shadow-sm">
        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
        </svg>
        Finance
    </a>
</div>

{{-- ── Flash messages ── --}}
@if(session('success'))
<div class="flex items-center gap-3 px-4 py-3 rounded-xl
            bg-emerald-50 dark:bg-emerald-900/20 border border-emerald-200 dark:border-emerald-800
            text-emerald-700 dark:text-emerald-400 text-sm font-medium">
    <div class="w-5 h-5 rounded-full flex items-center justify-center flex-shrink-0"
         style="background:rgba(5,150,105,0.2)">
        <svg class="w-3 h-3" style="color:#059669" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
        </svg>
    </div>
    {{ session('success') }}
</div>
@endif
@if($errors->any())
<div class="flex items-center gap-3 px-4 py-3 rounded-xl bg-red-50 dark:bg-red-900/20
            border border-red-200 dark:border-red-800 text-sm text-red-700 dark:text-red-400">
    <svg class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
              d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
    </svg>
    {{ $errors->first() }}
</div>
@endif

{{-- ── Two-column grid ── --}}
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

    {{-- ════════════ INCOME COLUMN ════════════ --}}
    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm overflow-hidden flex flex-col">
        <div class="h-1 flex-shrink-0" style="background:linear-gradient(to right,#059669,#10b981)"></div>

        {{-- Column header --}}
        <div class="px-5 py-4 border-b border-gray-100 dark:border-white/[0.06] flex items-center gap-3 flex-shrink-0">
            <div class="w-9 h-9 rounded-xl flex items-center justify-center flex-shrink-0"
                 style="background:rgba(5,150,105,0.1)">
                <svg class="w-4.5 h-4.5 w-[18px] h-[18px]" style="color:#059669" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M7 11l5-5m0 0l5 5m-5-5v12"/>
                </svg>
            </div>
            <div class="flex-1 min-w-0">
                <h2 class="text-sm font-bold text-gray-900 dark:text-white">Income Categories</h2>
                <p class="text-[11px] text-gray-400 mt-0.5">Categories for recording payments received</p>
            </div>
            <span class="flex-shrink-0 text-xs font-bold px-2.5 py-1 rounded-full"
                  style="background:rgba(5,150,105,0.1);color:#059669">{{ $incomeCount }}</span>
        </div>

        {{-- Category list --}}
        <div class="divide-y divide-gray-100 dark:divide-white/[0.04] flex-1">
            @forelse($incomeCategories as $cat)
            <div class="group flex items-center gap-3 px-5 py-3.5 transition-colors
                        hover:bg-emerald-50/40 dark:hover:bg-emerald-900/10
                        {{ !$cat->is_active ? 'opacity-50' : '' }}"
                 x-data="{ editing: false }">

                {{-- Icon --}}
                <div class="w-8 h-8 rounded-lg flex items-center justify-center flex-shrink-0"
                     style="background:rgba(5,150,105,0.08)">
                    <svg class="w-3.5 h-3.5" style="color:#059669" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A2 2 0 013 12V7a2 2 0 012-2z"/>
                    </svg>
                </div>

                {{-- Name + description --}}
                <div class="flex-1 min-w-0">
                    <p class="text-sm font-semibold text-gray-900 dark:text-white truncate">{{ $cat->name }}</p>
                    @if($cat->description)
                    <p class="text-[11px] text-gray-400 truncate mt-0.5">{{ $cat->description }}</p>
                    @endif
                </div>

                {{-- Status badge --}}
                @if($cat->is_active)
                <span class="flex-shrink-0 inline-flex items-center gap-1 text-[10px] font-semibold px-2 py-0.5 rounded-full"
                      style="background:rgba(5,150,105,0.1);color:#059669">
                    <span class="w-1.5 h-1.5 rounded-full" style="background:#059669"></span>Active
                </span>
                @else
                <span class="flex-shrink-0 inline-flex items-center gap-1 text-[10px] font-semibold px-2 py-0.5 rounded-full bg-gray-100 dark:bg-gray-700 text-gray-400">
                    <span class="w-1.5 h-1.5 rounded-full bg-gray-400"></span>Inactive
                </span>
                @endif

                {{-- Action icon buttons (reveal on hover) --}}
                @can('manage_finance')
                <div class="flex items-center gap-0.5 flex-shrink-0 opacity-0 group-hover:opacity-100 transition-opacity duration-150">
                    <button @click="editing=true" title="Edit"
                            class="w-7 h-7 rounded-lg flex items-center justify-center text-gray-400
                                   hover:text-blue-600 hover:bg-blue-50 dark:hover:bg-blue-900/20 transition-colors">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/>
                        </svg>
                    </button>
                    <form method="POST" action="{{ route('admin.finance.categories.toggle', $cat) }}" class="contents">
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
                    @if(!$cat->payments()->exists() && !$cat->expenses()->exists())
                    <form method="POST" action="{{ route('admin.finance.categories.destroy', $cat) }}" class="contents">
                        @csrf @method('DELETE')
                        <button type="button" title="Delete"
                                onclick="swalSubmit(this,'Delete Category','Delete &quot;{{ addslashes($cat->name) }}&quot;? This cannot be undone.','Yes, Delete',true)"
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
                @endcan

                {{-- Edit modal --}}
                @can('manage_finance')
                <div x-show="editing" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
                    <div class="fixed inset-0 bg-black/50 backdrop-blur-sm" @click="editing=false"></div>
                    <div class="relative bg-white dark:bg-gray-800 rounded-2xl shadow-2xl max-w-sm w-full z-10 overflow-hidden">
                        <div class="h-1" style="background:linear-gradient(to right,#059669,#10b981)"></div>
                        <div class="p-6">
                            <div class="flex items-start gap-3 mb-5">
                                <div class="w-9 h-9 rounded-xl flex items-center justify-center flex-shrink-0"
                                     style="background:rgba(5,150,105,0.1)">
                                    <svg class="w-4 h-4" style="color:#059669" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                              d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/>
                                    </svg>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <h3 class="text-sm font-bold text-gray-900 dark:text-white">Edit Income Category</h3>
                                    <p class="text-[11px] text-gray-400 mt-0.5">Update name or description</p>
                                </div>
                                <button @click="editing=false"
                                        class="w-7 h-7 rounded-lg flex items-center justify-center text-gray-400
                                               hover:text-gray-600 hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                                    </svg>
                                </button>
                            </div>
                            <form method="POST" action="{{ route('admin.finance.categories.update', $cat) }}" class="space-y-4">
                                @csrf @method('PUT')
                                <div class="space-y-1">
                                    <label class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">
                                        Name <span class="text-red-500">*</span>
                                    </label>
                                    <input type="text" name="name" value="{{ $cat->name }}" required class="form-input w-full">
                                </div>
                                <div class="space-y-1">
                                    <label class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Description</label>
                                    <input type="text" name="description" value="{{ $cat->description }}"
                                           placeholder="Optional note" class="form-input w-full">
                                </div>
                                <div class="flex gap-3 justify-end pt-1">
                                    <button type="button" @click="editing=false" class="btn-secondary text-sm">Cancel</button>
                                    <button type="submit" class="btn-primary text-sm">Save Changes</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
                @endcan
            </div>
            @empty
            <div class="flex flex-col items-center justify-center py-14 text-center px-6">
                <div class="w-14 h-14 rounded-2xl flex items-center justify-center mb-4"
                     style="background:rgba(5,150,105,0.06)">
                    <svg class="w-7 h-7" style="color:#059669;opacity:0.35" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A2 2 0 013 12V7a2 2 0 012-2z"/>
                    </svg>
                </div>
                <p class="text-sm font-semibold text-gray-500 dark:text-gray-400">No income categories yet</p>
                <p class="text-xs text-gray-400 mt-1">Add one using the form below</p>
            </div>
            @endforelse
        </div>

        {{-- Quick-add income --}}
        @can('manage_finance')
        <div class="border-t border-gray-100 dark:border-white/[0.06] flex-shrink-0"
             x-data="{ open: false }">
            <button @click="open=!open"
                    class="w-full flex items-center gap-2 px-5 py-3 text-xs font-semibold transition-colors"
                    style="color:#059669"
                    :class="open ? 'bg-emerald-50/60 dark:bg-emerald-900/10' : 'hover:bg-gray-50 dark:hover:bg-white/[0.02]'">
                <svg class="w-3.5 h-3.5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                </svg>
                Add Income Category
                <svg class="w-3.5 h-3.5 ml-auto transition-transform duration-200 flex-shrink-0"
                     :class="open ? 'rotate-180' : ''"
                     fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                </svg>
            </button>
            <div x-show="open" x-cloak class="px-5 pb-5 pt-1 bg-emerald-50/40 dark:bg-emerald-900/10">
                <form method="POST" action="{{ route('admin.finance.categories.store') }}"
                      class="grid grid-cols-2 gap-3">
                    @csrf
                    <input type="hidden" name="type" value="income">
                    <div class="space-y-1">
                        <label class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Name *</label>
                        <input type="text" name="name" required placeholder="e.g. School Fees"
                               class="form-input w-full text-sm">
                    </div>
                    <div class="space-y-1">
                        <label class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Description</label>
                        <input type="text" name="description" placeholder="Optional"
                               class="form-input w-full text-sm">
                    </div>
                    <div class="col-span-2 flex justify-end">
                        <button type="submit"
                                class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-bold text-white shadow-sm"
                                style="background:linear-gradient(135deg,#059669,#10b981)">
                            <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                            </svg>
                            Add Category
                        </button>
                    </div>
                </form>
            </div>
        </div>
        @endcan
    </div>

    {{-- ════════════ EXPENSE COLUMN ════════════ --}}
    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm overflow-hidden flex flex-col">
        <div class="h-1 flex-shrink-0" style="background:linear-gradient(to right,#ef4444,#f97316)"></div>

        {{-- Column header --}}
        <div class="px-5 py-4 border-b border-gray-100 dark:border-white/[0.06] flex items-center gap-3 flex-shrink-0">
            <div class="w-9 h-9 rounded-xl flex items-center justify-center flex-shrink-0"
                 style="background:rgba(239,68,68,0.1)">
                <svg class="w-[18px] h-[18px] text-red-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 13l-5 5m0 0l-5-5m5 5V6"/>
                </svg>
            </div>
            <div class="flex-1 min-w-0">
                <h2 class="text-sm font-bold text-gray-900 dark:text-white">Expense Categories</h2>
                <p class="text-[11px] text-gray-400 mt-0.5">Categories for recording expenses paid out</p>
            </div>
            <span class="flex-shrink-0 text-xs font-bold px-2.5 py-1 rounded-full"
                  style="background:rgba(239,68,68,0.1);color:#ef4444">{{ $expenseCount }}</span>
        </div>

        {{-- Category list --}}
        <div class="divide-y divide-gray-100 dark:divide-white/[0.04] flex-1">
            @forelse($expenseCategories as $cat)
            <div class="group flex items-center gap-3 px-5 py-3.5 transition-colors
                        hover:bg-red-50/40 dark:hover:bg-red-900/10
                        {{ !$cat->is_active ? 'opacity-50' : '' }}"
                 x-data="{ editing: false }">

                {{-- Icon --}}
                <div class="w-8 h-8 rounded-lg flex items-center justify-center flex-shrink-0"
                     style="background:rgba(239,68,68,0.08)">
                    <svg class="w-3.5 h-3.5 text-red-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A2 2 0 013 12V7a2 2 0 012-2z"/>
                    </svg>
                </div>

                {{-- Name + description --}}
                <div class="flex-1 min-w-0">
                    <p class="text-sm font-semibold text-gray-900 dark:text-white truncate">{{ $cat->name }}</p>
                    @if($cat->description)
                    <p class="text-[11px] text-gray-400 truncate mt-0.5">{{ $cat->description }}</p>
                    @endif
                </div>

                {{-- Status badge --}}
                @if($cat->is_active)
                <span class="flex-shrink-0 inline-flex items-center gap-1 text-[10px] font-semibold px-2 py-0.5 rounded-full"
                      style="background:rgba(5,150,105,0.1);color:#059669">
                    <span class="w-1.5 h-1.5 rounded-full" style="background:#059669"></span>Active
                </span>
                @else
                <span class="flex-shrink-0 inline-flex items-center gap-1 text-[10px] font-semibold px-2 py-0.5 rounded-full bg-gray-100 dark:bg-gray-700 text-gray-400">
                    <span class="w-1.5 h-1.5 rounded-full bg-gray-400"></span>Inactive
                </span>
                @endif

                {{-- Action icon buttons (reveal on hover) --}}
                @can('manage_finance')
                <div class="flex items-center gap-0.5 flex-shrink-0 opacity-0 group-hover:opacity-100 transition-opacity duration-150">
                    <button @click="editing=true" title="Edit"
                            class="w-7 h-7 rounded-lg flex items-center justify-center text-gray-400
                                   hover:text-blue-600 hover:bg-blue-50 dark:hover:bg-blue-900/20 transition-colors">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/>
                        </svg>
                    </button>
                    <form method="POST" action="{{ route('admin.finance.categories.toggle', $cat) }}" class="contents">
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
                    @if(!$cat->payments()->exists() && !$cat->expenses()->exists())
                    <form method="POST" action="{{ route('admin.finance.categories.destroy', $cat) }}" class="contents">
                        @csrf @method('DELETE')
                        <button type="button" title="Delete"
                                onclick="swalSubmit(this,'Delete Category','Delete &quot;{{ addslashes($cat->name) }}&quot;? This cannot be undone.','Yes, Delete',true)"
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
                @endcan

                {{-- Edit modal --}}
                @can('manage_finance')
                <div x-show="editing" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
                    <div class="fixed inset-0 bg-black/50 backdrop-blur-sm" @click="editing=false"></div>
                    <div class="relative bg-white dark:bg-gray-800 rounded-2xl shadow-2xl max-w-sm w-full z-10 overflow-hidden">
                        <div class="h-1" style="background:linear-gradient(to right,#ef4444,#f97316)"></div>
                        <div class="p-6">
                            <div class="flex items-start gap-3 mb-5">
                                <div class="w-9 h-9 rounded-xl flex items-center justify-center flex-shrink-0"
                                     style="background:rgba(239,68,68,0.1)">
                                    <svg class="w-4 h-4 text-red-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                              d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/>
                                    </svg>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <h3 class="text-sm font-bold text-gray-900 dark:text-white">Edit Expense Category</h3>
                                    <p class="text-[11px] text-gray-400 mt-0.5">Update name or description</p>
                                </div>
                                <button @click="editing=false"
                                        class="w-7 h-7 rounded-lg flex items-center justify-center text-gray-400
                                               hover:text-gray-600 hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                                    </svg>
                                </button>
                            </div>
                            <form method="POST" action="{{ route('admin.finance.categories.update', $cat) }}" class="space-y-4">
                                @csrf @method('PUT')
                                <div class="space-y-1">
                                    <label class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">
                                        Name <span class="text-red-500">*</span>
                                    </label>
                                    <input type="text" name="name" value="{{ $cat->name }}" required class="form-input w-full">
                                </div>
                                <div class="space-y-1">
                                    <label class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Description</label>
                                    <input type="text" name="description" value="{{ $cat->description }}"
                                           placeholder="Optional note" class="form-input w-full">
                                </div>
                                <div class="flex gap-3 justify-end pt-1">
                                    <button type="button" @click="editing=false" class="btn-secondary text-sm">Cancel</button>
                                    <button type="submit" class="btn-primary text-sm">Save Changes</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
                @endcan
            </div>
            @empty
            <div class="flex flex-col items-center justify-center py-14 text-center px-6">
                <div class="w-14 h-14 rounded-2xl flex items-center justify-center mb-4"
                     style="background:rgba(239,68,68,0.06)">
                    <svg class="w-7 h-7 text-red-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A2 2 0 013 12V7a2 2 0 012-2z"/>
                    </svg>
                </div>
                <p class="text-sm font-semibold text-gray-500 dark:text-gray-400">No expense categories yet</p>
                <p class="text-xs text-gray-400 mt-1">Add one using the form below</p>
            </div>
            @endforelse
        </div>

        {{-- Quick-add expense --}}
        @can('manage_finance')
        <div class="border-t border-gray-100 dark:border-white/[0.06] flex-shrink-0"
             x-data="{ open: false }">
            <button @click="open=!open"
                    class="w-full flex items-center gap-2 px-5 py-3 text-xs font-semibold transition-colors text-red-500"
                    :class="open ? 'bg-red-50/60 dark:bg-red-900/10' : 'hover:bg-gray-50 dark:hover:bg-white/[0.02]'">
                <svg class="w-3.5 h-3.5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                </svg>
                Add Expense Category
                <svg class="w-3.5 h-3.5 ml-auto transition-transform duration-200 flex-shrink-0"
                     :class="open ? 'rotate-180' : ''"
                     fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                </svg>
            </button>
            <div x-show="open" x-cloak class="px-5 pb-5 pt-1 bg-red-50/40 dark:bg-red-900/10">
                <form method="POST" action="{{ route('admin.finance.categories.store') }}"
                      class="grid grid-cols-2 gap-3">
                    @csrf
                    <input type="hidden" name="type" value="expense">
                    <div class="space-y-1">
                        <label class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Name *</label>
                        <input type="text" name="name" required placeholder="e.g. Utilities"
                               class="form-input w-full text-sm">
                    </div>
                    <div class="space-y-1">
                        <label class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Description</label>
                        <input type="text" name="description" placeholder="Optional"
                               class="form-input w-full text-sm">
                    </div>
                    <div class="col-span-2 flex justify-end">
                        <button type="submit"
                                class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-bold text-white shadow-sm"
                                style="background:linear-gradient(135deg,#ef4444,#f97316)">
                            <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                            </svg>
                            Add Category
                        </button>
                    </div>
                </form>
            </div>
        </div>
        @endcan
    </div>

</div>{{-- end grid --}}
</div>{{-- end space-y-6 --}}
@endsection
