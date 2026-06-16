@extends('layouts.app')
@section('page_title', 'Programmes')

@section('content')
    <div class="space-y-6" x-data="{ editId: null, editData: {} }">

        {{-- Header --}}
        <div class="flex items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-gray-900 dark:text-white">Programmes</h1>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">Manage academic programmes offered by the school
                </p>
            </div>
            <button onclick="document.getElementById('addModal').classList.remove('hidden')"
                class="btn-primary flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
                Add Programme
            </button>
        </div>

        {{-- Alerts --}}
        @if (session('success'))
            <div
                class="bg-green-50 dark:bg-green-500/10 border border-green-200 dark:border-green-500/20 text-green-700 dark:text-green-400 px-4 py-3 rounded-xl text-sm flex items-center gap-2">
                <svg class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                {{ session('success') }}
            </div>
        @endif
        @if ($errors->any())
            <div
                class="bg-red-50 dark:bg-red-500/10 border border-red-200 dark:border-red-500/20 text-red-700 dark:text-red-400 px-4 py-3 rounded-xl text-sm">
                @foreach ($errors->all() as $e)
                    <p>{{ $e }}</p>
                @endforeach
            </div>
        @endif

        {{-- Table --}}
        <div class="card overflow-hidden">
            <table class="w-full">
                <thead>
                    <tr class="border-b border-gray-100 dark:border-white/5">
                        <th
                            class="text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider px-5 py-3">
                            Programme</th>
                        <th
                            class="text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider px-5 py-3">
                            Code</th>
                        <th
                            class="text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider px-5 py-3">
                            Level</th>
                        <th
                            class="text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider px-5 py-3">
                            Students</th>
                        <th
                            class="text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider px-5 py-3">
                            Status</th>
                        <th
                            class="text-right text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider px-5 py-3">
                            Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50 dark:divide-white/3">
                    @forelse($programs as $prog)
                        <tr class="hover:bg-gray-50/50 dark:hover:bg-white/2 transition-colors">
                            <td class="px-5 py-3.5">
                                <div class="flex items-center gap-3">
                                    @php
                                        $colors = [
                                            ['bg'=>'bg-blue-100 dark:bg-blue-500/15',   'text'=>'text-blue-600 dark:text-blue-400'],
                                            ['bg'=>'bg-emerald-100 dark:bg-emerald-500/15', 'text'=>'text-emerald-600 dark:text-emerald-400'],
                                            ['bg'=>'bg-violet-100 dark:bg-violet-500/15',  'text'=>'text-violet-600 dark:text-violet-400'],
                                            ['bg'=>'bg-amber-100 dark:bg-amber-500/15',    'text'=>'text-amber-600 dark:text-amber-400'],
                                            ['bg'=>'bg-rose-100 dark:bg-rose-500/15',      'text'=>'text-rose-600 dark:text-rose-400'],
                                            ['bg'=>'bg-cyan-100 dark:bg-cyan-500/15',      'text'=>'text-cyan-600 dark:text-cyan-400'],
                                            ['bg'=>'bg-orange-100 dark:bg-orange-500/15',  'text'=>'text-orange-600 dark:text-orange-400'],
                                            ['bg'=>'bg-indigo-100 dark:bg-indigo-500/15',  'text'=>'text-indigo-600 dark:text-indigo-400'],
                                        ];
                                        $c = $colors[$loop->index % count($colors)];
                                    @endphp
                                    <div class="w-9 h-9 rounded-xl flex items-center justify-center flex-shrink-0 {{ $c['bg'] }}">
                                        <svg class="w-4.5 h-4.5 {{ $c['text'] }}" style="width:18px;height:18px" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                  d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                                        </svg>
                                    </div>
                                    <div class="min-w-0">
                                        <p class="text-sm font-semibold text-gray-900 dark:text-white">{{ $prog->name }}</p>
                                        @if ($prog->description)
                                            <p class="text-xs text-gray-400 mt-0.5 truncate max-w-xs">{{ $prog->description }}</p>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-3.5">
                                <span
                                    class="text-xs font-mono font-semibold text-gray-600 dark:text-gray-400 bg-gray-100 dark:bg-white/5 px-2 py-0.5 rounded">
                                    {{ $prog->code ?? '—' }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5">
                                <span class="text-sm text-gray-600 dark:text-gray-400 capitalize">{{ $prog->level }}</span>
                            </td>
                            <td class="px-5 py-3.5">
                                <span
                                    class="text-sm font-semibold {{ $prog->students_count > 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-gray-400' }}">
                                    {{ number_format($prog->students_count) }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5">
                                <form method="POST" action="{{ route('admin.programs.toggle', $prog) }}">
                                    @csrf @method('PATCH')
                                    <button type="submit"
                                        class="text-xs font-semibold px-2.5 py-1 rounded-full transition-colors
                                {{ $prog->is_active
                                    ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-400 hover:bg-emerald-200'
                                    : 'bg-gray-100 text-gray-500 dark:bg-white/5 dark:text-gray-500 hover:bg-gray-200' }}">
                                        {{ $prog->is_active ? 'Active' : 'Inactive' }}
                                    </button>
                                </form>
                            </td>
                            <td class="px-5 py-3.5">
                                <div class="flex items-center justify-end gap-1.5">
                                    {{-- Edit --}}
                                    <button
                                        @click="editId = {{ $prog->id }}; editData = {
                                            name: '{{ addslashes($prog->name) }}',
                                            code: '{{ addslashes($prog->code ?? '') }}',
                                            description: '{{ addslashes($prog->description ?? '') }}',
                                            level: '{{ $prog->level }}',
                                            sort_order: {{ $prog->sort_order ?? 0 }},
                                            is_active: {{ $prog->is_active ? 'true' : 'false' }}
                                        }"
                                        title="Edit {{ $prog->name }}"
                                        class="w-8 h-8 inline-flex items-center justify-center rounded-lg
                                               text-emerald-600 hover:text-emerald-700 hover:bg-emerald-50
                                               dark:text-emerald-400 dark:hover:bg-emerald-500/15 transition-colors">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                  d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                        </svg>
                                    </button>

                                    {{-- Delete --}}
                                    @if ($prog->students_count === 0)
                                        <form method="POST" action="{{ route('admin.programs.destroy', $prog) }}">
                                            @csrf @method('DELETE')
                                            <button type="button"
                                                    title="Delete {{ $prog->name }}"
                                                    onclick="swalSubmit(this, 'Delete Programme', 'Delete {{ addslashes($prog->name) }}? This cannot be undone.', 'Delete')"
                                                    class="w-8 h-8 inline-flex items-center justify-center rounded-lg
                                                           text-red-400 hover:text-red-600 hover:bg-red-50
                                                           dark:text-red-400 dark:hover:bg-red-500/15 transition-colors">
                                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                          d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                                </svg>
                                            </button>
                                        </form>
                                    @else
                                        <span title="{{ number_format($prog->students_count) }} students enrolled — cannot delete"
                                              class="w-8 h-8 inline-flex items-center justify-center rounded-lg
                                                     text-gray-200 dark:text-gray-700 cursor-not-allowed">
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                      d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                            </svg>
                                        </span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-12 text-center text-sm text-gray-400">
                                No programmes added yet. Click "Add Programme" to get started.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- ── EDIT MODAL ── --}}
        <div x-show="editId !== null" x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-sm">
            <div class="bg-white dark:bg-slate-900 rounded-2xl shadow-2xl w-full max-w-md overflow-hidden" @click.stop>
                <div class="px-5 py-4 border-b border-gray-100 dark:border-white/8 flex items-center justify-between">
                    <h3 class="text-sm font-bold text-gray-900 dark:text-white">Edit Programme</h3>
                    <button @click="editId = null"
                        class="w-7 h-7 flex items-center justify-center rounded-full hover:bg-gray-100 dark:hover:bg-white/5 text-gray-400">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
                <template x-if="editId">
                    <form :action="`/admin/programs/${editId}`" method="POST" class="p-5 space-y-4">
                        @csrf @method('PUT')
                        <div class="grid grid-cols-2 gap-4">
                            <div class="col-span-2">
                                <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Programme
                                    Name <span class="text-red-500">*</span></label>
                                <input type="text" name="name" :value="editData.name" required
                                    class="w-full px-3 py-2.5 border border-gray-200 dark:border-white/10 rounded-xl text-sm bg-white dark:bg-slate-800 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-emerald-400">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Short
                                    Code</label>
                                <input type="text" name="code" :value="editData.code" maxlength="20"
                                    class="w-full px-3 py-2.5 border border-gray-200 dark:border-white/10 rounded-xl text-sm bg-white dark:bg-slate-800 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-emerald-400 font-mono uppercase">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Level
                                    <span class="text-red-500">*</span></label>
                                <select name="level" required
                                    class="w-full px-3 py-2.5 border border-gray-200 dark:border-white/10 rounded-xl text-sm bg-white dark:bg-slate-800 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-emerald-400">
                                    <option value="shs" :selected="editData.level === 'shs'">SHS</option>
                                    <option value="jhs" :selected="editData.level === 'jhs'">JHS</option>
                                    <option value="primary" :selected="editData.level === 'primary'">Primary</option>
                                    <option value="all" :selected="editData.level === 'all'">All levels</option>
                                </select>
                            </div>
                            <div class="col-span-2">
                                <label
                                    class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Description</label>
                                <input type="text" name="description" :value="editData.description"
                                    class="w-full px-3 py-2.5 border border-gray-200 dark:border-white/10 rounded-xl text-sm bg-white dark:bg-slate-800 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-emerald-400">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Sort
                                    Order</label>
                                <input type="number" name="sort_order" :value="editData.sort_order" min="0"
                                    class="w-full px-3 py-2.5 border border-gray-200 dark:border-white/10 rounded-xl text-sm bg-white dark:bg-slate-800 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-emerald-400">
                            </div>
                        </div>
                        <div class="flex gap-3 pt-2">
                            <button type="button" @click="editId = null" class="btn-secondary flex-1">Cancel</button>
                            <button type="submit" class="btn-primary flex-1">Save Changes</button>
                        </div>
                    </form>
                </template>
            </div>
        </div>

    </div>

    {{-- ── ADD MODAL ── --}}
    <div id="addModal"
        class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-sm">
        <div class="bg-white dark:bg-slate-900 rounded-2xl shadow-2xl w-full max-w-md overflow-hidden">
            <div class="px-5 py-4 border-b border-gray-100 dark:border-white/8 flex items-center justify-between">
                <h3 class="text-sm font-bold text-gray-900 dark:text-white">Add New Programme</h3>
                <button onclick="document.getElementById('addModal').classList.add('hidden')"
                    class="w-7 h-7 flex items-center justify-center rounded-full hover:bg-gray-100 dark:hover:bg-white/5 text-gray-400">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
            <form method="POST" action="{{ route('admin.programs.store') }}" class="p-5 space-y-4">
                @csrf
                <div class="grid grid-cols-2 gap-4">
                    <div class="col-span-2">
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Programme Name
                            <span class="text-red-500">*</span></label>
                        <input type="text" name="name" value="{{ old('name') }}" required
                            class="w-full px-3 py-2.5 border border-gray-200 dark:border-white/10 rounded-xl text-sm bg-white dark:bg-slate-800 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-emerald-400"
                            placeholder="e.g. General Science">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Short
                            Code</label>
                        <input type="text" name="code" value="{{ old('code') }}" maxlength="20"
                            class="w-full px-3 py-2.5 border border-gray-200 dark:border-white/10 rounded-xl text-sm bg-white dark:bg-slate-800 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-emerald-400 font-mono uppercase"
                            placeholder="e.g. SCI">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Level <span
                                class="text-red-500">*</span></label>
                        <select name="level" required
                            class="w-full px-3 py-2.5 border border-gray-200 dark:border-white/10 rounded-xl text-sm bg-white dark:bg-slate-800 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-emerald-400">
                            <option value="shs" selected>SHS</option>
                            <option value="jhs">JHS</option>
                            <option value="primary">Primary</option>
                            <option value="all">All levels</option>
                        </select>
                    </div>
                    <div class="col-span-2">
                        <label
                            class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Description</label>
                        <input type="text" name="description" value="{{ old('description') }}"
                            class="w-full px-3 py-2.5 border border-gray-200 dark:border-white/10 rounded-xl text-sm bg-white dark:bg-slate-800 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-emerald-400"
                            placeholder="Optional description">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Sort
                            Order</label>
                        <input type="number" name="sort_order" value="{{ old('sort_order', 0) }}" min="0"
                            class="w-full px-3 py-2.5 border border-gray-200 dark:border-white/10 rounded-xl text-sm bg-white dark:bg-slate-800 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-emerald-400">
                    </div>
                </div>
                <div class="flex gap-3 pt-2">
                    <button type="button" onclick="document.getElementById('addModal').classList.add('hidden')"
                        class="btn-secondary flex-1">Cancel</button>
                    <button type="submit" class="btn-primary flex-1">Add Programme</button>
                </div>
            </form>
        </div>
    </div>
@endsection
