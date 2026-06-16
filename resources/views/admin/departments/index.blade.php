@extends('layouts.app')
@section('page_title','Departments')
@section('content')

<div class="space-y-6">

    {{-- Header --}}
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Departments</h1>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">Group subjects by academic department and assign Heads of Department.</p>
        </div>
        <button @click="$dispatch('open-create')" class="btn-primary inline-flex items-center gap-2">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            New Department
        </button>
    </div>

    @if(session('success'))
    <div class="rounded-xl bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-800 px-4 py-3 text-sm text-green-700 dark:text-green-400">
        {{ session('success') }}
    </div>
    @endif
    @if($errors->has('delete'))
    <div class="rounded-xl bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 px-4 py-3 text-sm text-red-700 dark:text-red-400">
        {{ $errors->first('delete') }}
    </div>
    @endif

    {{-- Departments list --}}
    <div class="card p-0 overflow-hidden">
        <table class="school-table">
            <thead>
                <tr>
                    <th>Department</th>
                    <th>Head of Department</th>
                    <th class="text-center">Subjects</th>
                    <th class="text-center">Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($departments as $dept)
                <tr x-data="{ expanded: false }" class="align-top">
                    <td>
                        <div class="flex items-start gap-2">
                            <button @click="expanded = !expanded" type="button"
                                    class="mt-0.5 flex-shrink-0 w-5 h-5 flex items-center justify-center rounded text-gray-400 hover:text-gray-600 dark:hover:text-gray-300 transition-colors">
                                <svg :class="expanded ? 'rotate-90' : ''" class="w-3.5 h-3.5 transition-transform duration-150"
                                     fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                                </svg>
                            </button>
                            <div>
                                <p class="font-medium text-gray-900 dark:text-white">{{ $dept->name }}</p>
                                @if($dept->description)
                                <p class="text-xs text-gray-400 mt-0.5">{{ $dept->description }}</p>
                                @endif
                                {{-- Subject chips (collapsed by default) --}}
                                <div x-show="expanded" x-collapse x-cloak class="mt-2 flex flex-wrap gap-1.5">
                                    @forelse($dept->subjects->sortBy('name') as $subj)
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg text-[11px] font-medium
                                                 {{ $subj->is_active ? 'bg-primary-50 dark:bg-primary-500/10 text-primary-700 dark:text-primary-400' : 'bg-gray-100 dark:bg-white/10 text-gray-400 line-through' }}">
                                        {{ $subj->name }}
                                        @if($subj->code)<span class="opacity-60 font-mono">{{ $subj->code }}</span>@endif
                                    </span>
                                    @empty
                                    <span class="text-xs text-gray-400 italic">No subjects assigned yet.</span>
                                    @endforelse
                                </div>
                            </div>
                        </div>
                    </td>
                    <td>
                        @if($dept->hod)
                        <div class="flex items-center gap-2">
                            <div class="w-7 h-7 rounded-full bg-primary-100 dark:bg-primary-500/20 flex items-center justify-center text-xs font-bold text-primary-600 dark:text-primary-400 flex-shrink-0">
                                {{ strtoupper(substr($dept->hod->name, 0, 1)) }}
                            </div>
                            <span class="text-sm text-gray-700 dark:text-gray-300">{{ $dept->hod->name }}</span>
                        </div>
                        @else
                        <span class="text-xs text-gray-400 italic">Not assigned</span>
                        @endif
                    </td>
                    <td class="text-center">
                        <span class="font-semibold text-gray-800 dark:text-gray-200">{{ $dept->subjects_count }}</span>
                    </td>
                    <td class="text-center">
                        @if($dept->is_active)
                        <span class="inline-flex items-center gap-1 text-xs px-2 py-1 rounded-full bg-green-100 dark:bg-green-500/20 text-green-700 dark:text-green-400">
                            <span class="w-1.5 h-1.5 rounded-full bg-green-500 inline-block"></span> Active
                        </span>
                        @else
                        <span class="inline-flex items-center gap-1 text-xs px-2 py-1 rounded-full bg-gray-100 dark:bg-white/10 text-gray-500">
                            <span class="w-1.5 h-1.5 rounded-full bg-gray-400 inline-block"></span> Inactive
                        </span>
                        @endif
                    </td>
                    <td>
                        <div class="flex items-center gap-1.5">
                            {{-- Edit --}}
                            <button @click="$dispatch('open-edit', {{ json_encode(['id'=>$dept->id,'name'=>$dept->name,'description'=>$dept->description??'','hod_id'=>$dept->hod_id??'','is_active'=>$dept->is_active]) }})"
                                    title="Edit"
                                    class="w-8 h-8 inline-flex items-center justify-center rounded-lg
                                           text-amber-600 bg-amber-50 border border-amber-200 hover:bg-amber-100
                                           dark:text-amber-400 dark:bg-amber-500/10 dark:border-amber-500/20 dark:hover:bg-amber-500/20 transition-colors">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                            </button>
                            {{-- Delete --}}
                            <form method="POST" action="{{ route('admin.departments.destroy', $dept) }}" class="inline">
                                @csrf @method('DELETE')
                                <button type="button" title="Delete"
                                        onclick="swalSubmit(this, 'Delete Department', 'Remove &quot;{{ addslashes($dept->name) }}&quot;? This cannot be undone.', 'Delete')"
                                        class="w-8 h-8 inline-flex items-center justify-center rounded-lg
                                               text-red-500 bg-red-50 border border-red-200 hover:bg-red-100
                                               dark:text-red-400 dark:bg-red-500/10 dark:border-red-500/20 dark:hover:bg-red-500/20 transition-colors">
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="5" class="text-center py-10">
                        <svg class="w-10 h-10 text-gray-300 dark:text-gray-600 mx-auto mb-2" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/></svg>
                        <p class="text-gray-400 text-sm">No departments yet.</p>
                        <button @click="$dispatch('open-create')" class="text-xs text-primary-600 dark:text-primary-400 hover:underline mt-1">Create the first one</button>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

</div>

{{-- Create Modal --}}
<div x-data="{ open: false }" @open-create.window="open = true" x-show="open" x-cloak
     class="fixed inset-0 z-50 flex items-center justify-center p-4">
    <div class="fixed inset-0 bg-black/50" @click="open = false"></div>
    <div class="relative bg-white dark:bg-gray-800 rounded-xl shadow-xl max-w-md w-full p-6 z-10">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white">New Department</h3>
            <button @click="open = false" class="text-gray-400 hover:text-gray-600"><svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg></button>
        </div>
        <form method="POST" action="{{ route('admin.departments.store') }}" class="space-y-4">
            @csrf
            <div>
                <label class="form-label">Name <span class="text-red-500">*</span></label>
                <input type="text" name="name" required class="form-input w-full" placeholder="e.g. Science Department">
            </div>
            <div>
                <label class="form-label">Description</label>
                <textarea name="description" rows="2" class="form-input w-full resize-none" placeholder="Optional description…"></textarea>
            </div>
            <div>
                <label class="form-label">Head of Department (HOD)</label>
                <select name="hod_id" class="form-input w-full">
                    <option value="">— Not assigned —</option>
                    @foreach($staff as $s)
                    <option value="{{ $s->user_id }}">{{ $s->full_name }} ({{ $s->staff_number }})</option>
                    @endforeach
                </select>
            </div>
            <div class="flex gap-3 justify-end pt-1">
                <button type="button" @click="open = false" class="btn-secondary">Cancel</button>
                <button type="submit" class="btn-primary">Create</button>
            </div>
        </form>
    </div>
</div>

{{-- Edit Modal --}}
<div x-data="{ open: false, dept: {} }" @open-edit.window="open = true; dept = $event.detail" x-show="open" x-cloak
     class="fixed inset-0 z-50 flex items-center justify-center p-4">
    <div class="fixed inset-0 bg-black/50" @click="open = false"></div>
    <div class="relative bg-white dark:bg-gray-800 rounded-xl shadow-xl max-w-md w-full p-6 z-10">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Edit Department</h3>
            <button @click="open = false" class="text-gray-400 hover:text-gray-600"><svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg></button>
        </div>
        <form method="POST" :action="'/admin/departments/' + dept.id" class="space-y-4">
            @csrf @method('PUT')
            <div>
                <label class="form-label">Name <span class="text-red-500">*</span></label>
                <input type="text" name="name" :value="dept.name" required class="form-input w-full">
            </div>
            <div>
                <label class="form-label">Description</label>
                <textarea name="description" rows="2" class="form-input w-full resize-none" x-text="dept.description"></textarea>
            </div>
            <div>
                <label class="form-label">Head of Department (HOD)</label>
                <select name="hod_id" class="form-input w-full">
                    <option value="">— Not assigned —</option>
                    @foreach($staff as $s)
                    <option value="{{ $s->user_id }}" :selected="dept.hod_id == '{{ $s->user_id }}'">{{ $s->full_name }} ({{ $s->staff_number }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="flex items-center gap-2 cursor-pointer text-sm text-gray-700 dark:text-gray-300">
                    <input type="checkbox" name="is_active" value="1" :checked="dept.is_active" class="rounded border-gray-300">
                    Active
                </label>
            </div>
            <div class="flex gap-3 justify-end pt-1">
                <button type="button" @click="open = false" class="btn-secondary">Cancel</button>
                <button type="submit" class="btn-primary">Save Changes</button>
            </div>
        </form>
    </div>
</div>
@endsection
