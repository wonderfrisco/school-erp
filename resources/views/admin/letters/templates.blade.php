@extends('layouts.app')
@section('page_title', 'Letter Templates')

@section('breadcrumb')
    <a href="{{ route('admin.letters.index') }}" class="hover:text-primary-600">Letters</a>
    <span class="mx-2">/</span><span>Templates</span>
@endsection

@section('content')
<div class="space-y-5" x-data="{ modal: null, form: {} }">

    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Response Templates</h1>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">Reusable reply templates with smart placeholders.</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('admin.letters.index') }}" class="btn-secondary text-sm">← Letters</a>
            @can('manage_letters')
            <button @click="modal='create'; form={}" class="btn-primary text-sm">+ New Template</button>
            @endcan
        </div>
    </div>

    {{-- Placeholder cheatsheet --}}
    @php
        // Split {{ }} so Blade's echo-tag regex doesn't compile them
        $o = '{' . '{';
        $c = '}' . '}';
        $placeholders = ['sender_name','reference','subject','date','school_name','school_address','school_phone','today'];
    @endphp
    <div class="card p-3 bg-indigo-50 dark:bg-indigo-900/20 border border-indigo-100 dark:border-indigo-800">
        <p class="text-xs font-semibold text-indigo-700 dark:text-indigo-300 mb-2">Available Placeholders</p>
        <div class="flex flex-wrap gap-2">
            @foreach($placeholders as $ph)
            @php $token = $o . $ph . $c; @endphp
            <code class="text-xs bg-white dark:bg-gray-800 border border-indigo-200 dark:border-indigo-700 rounded px-2 py-0.5 text-indigo-600 dark:text-indigo-400 cursor-pointer"
                  onclick="navigator.clipboard.writeText(this.textContent.trim())">{{ $token }}</code>
            @endforeach
        </div>
    </div>

    {{-- Templates table --}}
    <div class="card p-0 overflow-hidden">
        <table class="school-table">
            <thead>
                <tr>
                    <th>Template Name</th>
                    <th>Category</th>
                    <th>Type</th>
                    <th>Body Preview</th>
                    <th>Created By</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($templates as $tpl)
                <tr>
                    <td class="font-medium text-gray-800 dark:text-gray-200">{{ $tpl->name }}</td>
                    <td>
                        @if($tpl->letter_category)
                        <span class="badge-gray text-xs capitalize">{{ \App\Models\Letter::categories()[$tpl->letter_category] ?? $tpl->letter_category }}</span>
                        @else
                        <span class="text-xs text-gray-400">All</span>
                        @endif
                    </td>
                    <td>
                        <span class="text-xs text-gray-500 capitalize">{{ $tpl->letter_type ?? 'All' }}</span>
                    </td>
                    <td class="max-w-xs text-sm text-gray-500 truncate">{{ Str::limit($tpl->body, 60) }}</td>
                    <td class="text-sm text-gray-500">{{ $tpl->createdBy?->name ?? '—' }}</td>
                    <td>
                        @if($tpl->is_active)
                        <span class="badge-green text-xs">Active</span>
                        @else
                        <span class="badge-gray text-xs">Inactive</span>
                        @endif
                    </td>
                    <td>
                        @can('manage_letters')
                        <div class="flex gap-2">
                            <button @click="modal='edit'; form={{ json_encode(['id'=>$tpl->id,'name'=>$tpl->name,'letter_category'=>$tpl->letter_category,'letter_type'=>$tpl->letter_type,'body'=>$tpl->body,'is_active'=>$tpl->is_active]) }}"
                                    class="text-xs text-primary-600 hover:underline">Edit</button>
                            <form method="POST" action="{{ route('admin.letters.templates.destroy',$tpl) }}">
                                @csrf @method('DELETE')
                                <button type="submit" class="text-xs text-red-500 hover:underline" onclick="return confirm('Delete this template?')">Delete</button>
                            </form>
                        </div>
                        @endcan
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" class="text-center py-12 text-sm text-gray-400 italic">No templates yet. Create one to speed up responses.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
        @if($templates->hasPages())
        <div class="px-6 py-4 border-t border-gray-200 dark:border-gray-700">{{ $templates->links() }}</div>
        @endif
    </div>

    {{-- CREATE / EDIT MODAL --}}
    <div x-show="modal" x-transition.opacity
         class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-sm p-4">
        <div @click.away="modal=null" x-show="modal" x-transition
             class="bg-white dark:bg-gray-800 rounded-2xl shadow-2xl w-full max-w-2xl max-h-screen overflow-y-auto">

            <div class="flex items-center justify-between p-5 border-b border-gray-200 dark:border-gray-700">
                <h2 class="text-lg font-semibold text-gray-900 dark:text-white"
                    x-text="modal==='create' ? 'New Template' : 'Edit Template'"></h2>
                <button @click="modal=null" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-300 text-2xl leading-none">&times;</button>
            </div>

            <form method="POST"
                  :action="modal==='create' ? '{{ route('admin.letters.templates.store') }}' : `{{ url('admin/letters/templates') }}/${form.id}`"
                  class="p-5 space-y-4">
                @csrf
                <span x-show="modal==='edit'"><input type="hidden" name="_method" value="PUT"></span>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="md:col-span-2">
                        <label class="form-label">Template Name *</label>
                        <input type="text" name="name" :value="form.name" required class="form-input w-full">
                    </div>
                    <div>
                        <label class="form-label">Category (blank = all)</label>
                        <select name="letter_category" class="form-input w-full">
                            <option value="">All Categories</option>
                            @foreach(\App\Models\Letter::categories() as $v=>$l)
                            <option :selected="form.letter_category==='{{ $v }}'" value="{{ $v }}">{{ $l }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="form-label">Letter Type (blank = all)</label>
                        <select name="letter_type" class="form-input w-full">
                            <option value="">All Types</option>
                            <option :selected="form.letter_type==='incoming'" value="incoming">Incoming</option>
                            <option :selected="form.letter_type==='outgoing'" value="outgoing">Outgoing</option>
                            <option :selected="form.letter_type==='internal'" value="internal">Internal</option>
                        </select>
                    </div>
                    <div class="md:col-span-2">
                        <label class="form-label">Body *</label>
                        <textarea name="body" rows="8" :value="form.body" required class="form-input w-full text-sm font-mono"
                                  placeholder="Dear @{{ sender_name }},&#10;&#10;We write with reference to your letter (Ref: @{{ reference }}) dated @{{ date }} regarding @{{ subject }}.&#10;&#10;...&#10;&#10;Yours faithfully,&#10;@{{ school_name }}"></textarea>
                        <p class="text-xs text-gray-400 mt-1">Use the placeholders above. They are replaced automatically when rendering.</p>
                    </div>
                    <div class="flex items-center gap-2">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" name="is_active" value="1" :checked="form.is_active !== false" id="tpl-active" class="rounded">
                        <label for="tpl-active" class="text-sm text-gray-700 dark:text-gray-300">Active</label>
                    </div>
                </div>

                <div class="flex justify-end gap-3 pt-2 border-t border-gray-100 dark:border-gray-700">
                    <button type="button" @click="modal=null" class="btn-secondary">Cancel</button>
                    <button type="submit" class="btn-primary">Save Template</button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection
