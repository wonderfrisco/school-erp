@extends('student.layout')
@section('page_title', 'My Documents')

@section('content')
<div class="space-y-5" x-data="docUpload()">

    <div>
        <h1 class="text-xl font-bold text-gray-900 dark:text-white">My Documents</h1>
        <p class="text-sm text-gray-500 dark:text-slate-400 mt-0.5">Upload required admission documents for review. PDF files only.</p>
    </div>

    {{-- Flash / validation messages --}}
    @if(session('success'))
    <div class="flex items-center gap-3 bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-500/30 rounded-xl px-4 py-3">
        <svg class="w-5 h-5 text-green-500 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        <p class="text-sm font-medium text-green-800 dark:text-green-300">{{ session('success') }}</p>
    </div>
    @endif

    @if($errors->any())
    <div class="flex items-start gap-3 bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-500/30 rounded-xl px-4 py-3">
        <svg class="w-5 h-5 text-red-500 flex-shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.732-.833-2.5 0L4.268 16.5c-.77.833.192 2.5 1.732 2.5z"/></svg>
        <div class="space-y-0.5">
            @foreach($errors->all() as $err)
            <p class="text-sm text-red-700">{{ $err }}</p>
            @endforeach
        </div>
    </div>
    @endif

    {{-- Progress bar --}}
    @php
        $totalTypes = $docTypes->count();
        $doneCount  = $documents->pluck('document_type_id')->unique()->filter()->count();
        $approved   = $documents->where('status','approved')->count();
    @endphp
    @if($totalTypes > 0)
    <div class="bg-white dark:bg-slate-800/60 rounded-2xl border border-gray-200 dark:border-slate-700/60 p-4">
        <div class="flex items-center justify-between mb-2">
            <span class="text-sm font-semibold text-gray-700 dark:text-slate-300">Upload Progress</span>
            <span class="text-sm font-bold" style="color: {{ $doneCount === $totalTypes ? '#059669' : '#374151' }}">
                {{ $doneCount }}/{{ $totalTypes }} uploaded
            </span>
        </div>
        <div class="h-2.5 bg-gray-100 dark:bg-slate-700/50 rounded-full overflow-hidden">
            <div class="h-full rounded-full transition-all"
                 style="width:{{ $totalTypes ? round($doneCount/$totalTypes*100) : 0 }}%;background:#059669"></div>
        </div>
        <p class="text-xs text-gray-400 dark:text-slate-500 mt-1.5">{{ $approved }} approved · {{ $doneCount - $approved }} pending review · {{ $totalTypes - $doneCount }} not uploaded</p>
    </div>
    @endif

    {{-- Document list --}}
    @forelse($docTypes as $type)
    @php $doc = $documents->firstWhere('document_type_id', $type->id); @endphp
    <div class="bg-white dark:bg-slate-800/60 rounded-2xl border border-gray-200 dark:border-slate-700/60 overflow-hidden">
        <div class="flex items-center justify-between px-5 py-4 gap-4">

            {{-- Status icon --}}
            <div class="flex-shrink-0">
                @if($doc?->status === 'approved')
                    <div class="w-10 h-10 rounded-full bg-green-100 flex items-center justify-center">
                        <svg class="w-5 h-5 text-green-600" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                    </div>
                @elseif($doc?->status === 'pending')
                    <div class="w-10 h-10 rounded-full bg-amber-100 flex items-center justify-center">
                        <svg class="w-5 h-5 text-amber-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </div>
                @elseif($doc?->status === 'rejected')
                    <div class="w-10 h-10 rounded-full bg-red-100 flex items-center justify-center">
                        <svg class="w-5 h-5 text-red-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </div>
                @else
                    <div class="w-10 h-10 rounded-full bg-gray-100 dark:bg-slate-700/50 flex items-center justify-center">
                        <svg class="w-5 h-5 text-gray-400 dark:text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 13h6m-3-3v6m5 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    </div>
                @endif
            </div>

            {{-- Info --}}
            <div class="flex-1 min-w-0">
                <div class="flex items-center gap-2">
                    <p class="text-sm font-semibold text-gray-900 dark:text-white">{{ $type->name }}</p>
                    @if($type->is_mandatory )
                        <span class="text-xs text-red-500 font-medium">Required</span>
                    @endif
                </div>
                @if($type->description)
                    <p class="text-xs text-gray-400 dark:text-slate-500 mt-0.5">{{ $type->description }}</p>
                @endif
                @if($doc)
                    <p class="text-xs text-gray-500 dark:text-slate-400 mt-0.5">
                        {{ $doc->original_filename ?? 'File uploaded' }}
                        · {{ $doc->created_at?->format('d M Y, H:i') }}
                    </p>
                    @if($doc->status === 'rejected' && $doc->rejection_note)
                        <p class="text-xs text-red-600 font-medium mt-1">⚠ {{ $doc->rejection_note }}</p>
                    @endif
                @endif
            </div>

            {{-- Status badge + Upload button --}}
            <div class="flex items-center gap-3 flex-shrink-0">
                @if($doc)
                <span class="px-2.5 py-1 rounded-full text-xs font-semibold capitalize
                    {{ $doc->status === 'approved' ? 'bg-green-100 text-green-800 dark:text-green-300' :
                       ($doc->status === 'rejected' ? 'bg-red-100 text-red-800' : 'bg-amber-100 text-amber-800 dark:text-amber-300') }}">
                    {{ $doc->status }}
                </span>
                @endif

                @if($doc)
                <a href="{{ route('student.documents.view', $doc) }}" target="_blank"
                   class="text-sm font-medium px-3 py-1.5 rounded-lg border border-emerald-200 text-emerald-600 hover:bg-emerald-50 transition-colors flex items-center gap-1">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                    View
                </a>
                @endif
                @if(!$doc || in_array($doc->status, ['rejected']))
                <button type="button"
                        @click="openModal({{ $type->id }}, '{{ addslashes($type->name) }}')"
                        class="text-sm font-medium px-3 py-1.5 rounded-lg border transition-colors
                               {{ $doc ? 'border-red-200 dark:border-red-500/30 text-red-600 hover:bg-red-50' : 'border-gray-200 dark:border-slate-700/60 text-gray-600 dark:text-slate-400 hover:bg-gray-50 dark:hover:bg-slate-700/50' }}">
                    {{ $doc ? '↑ Re-upload' : '↑ Upload' }}
                </button>
                @endif
            </div>
        </div>
    </div>
    @empty
    <div class="bg-white dark:bg-slate-800/60 rounded-2xl border border-gray-200 dark:border-slate-700/60 p-10 text-center">
        <p class="text-gray-500 dark:text-slate-400 text-sm">No document types have been configured by the school yet.</p>
    </div>
    @endforelse

    {{-- ═══ UPLOAD MODAL ═══ --}}
    <div x-show="open" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4"
         @keydown.escape.window="open = false">

        {{-- Backdrop --}}
        <div class="fixed inset-0 bg-black/50 backdrop-blur-sm" @click="open = false"></div>

        {{-- Modal --}}
        <div class="relative bg-white dark:bg-slate-800/60 rounded-2xl shadow-2xl w-full max-w-md z-10 overflow-hidden"
             @click.stop>

            {{-- Header --}}
            <div class="flex items-center justify-between px-6 py-4 border-b border-gray-100 dark:border-slate-700/60">
                <div>
                    <h3 class="text-base font-bold text-gray-900 dark:text-white">Upload Document</h3>
                    <p class="text-sm text-gray-500 dark:text-slate-400 mt-0.5" x-text="typeName"></p>
                </div>
                <button @click="open = false" class="w-8 h-8 flex items-center justify-center rounded-full hover:bg-gray-100 dark:hover:bg-slate-700/60 dark:bg-slate-700/50 text-gray-400 dark:text-slate-500 transition-colors">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            {{-- Form --}}
            <form method="POST"
                  action="{{ route('student.documents.upload') }}"
                  enctype="multipart/form-data"
                  class="p-6 space-y-4"
                  @submit="submitting = true">
                @csrf
                <input type="hidden" name="document_type_id" :value="typeId">

                {{-- Drop zone --}}
                <div class="border-2 border-dashed border-gray-200 dark:border-slate-700/60 rounded-xl p-6 text-center cursor-pointer transition-colors hover:border-indigo-300 hover:bg-indigo-50/40"
                     :class="fileName ? 'border-green-300 bg-green-50/40' : ''"
                     @click="$refs.fileInput.click()"
                     @dragover.prevent
                     @drop.prevent="handleDrop($event)">

                    <input type="file" name="file" x-ref="fileInput"
                           accept=".pdf,application/pdf"
                           class="hidden"
                           @change="handleChange($event)" required>

                    <template x-if="!fileName">
                        <div>
                            <svg class="w-10 h-10 text-gray-300 mx-auto mb-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 13h6m-3-3v6m5 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                            <p class="text-sm font-medium text-gray-700 dark:text-slate-300">Click to browse or drag PDF here</p>
                            <p class="text-xs text-gray-400 dark:text-slate-500 mt-1">PDF only · Max 10 MB</p>
                        </div>
                    </template>

                    <template x-if="fileName">
                        <div class="flex items-center justify-center gap-3">
                            <div class="w-10 h-10 bg-red-100 rounded-xl flex items-center justify-center flex-shrink-0">
                                <svg class="w-5 h-5 text-red-600" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M4 4a2 2 0 012-2h4.586A2 2 0 0112 2.586L15.414 6A2 2 0 0116 7.414V16a2 2 0 01-2 2H6a2 2 0 01-2-2V4z"/></svg>
                            </div>
                            <div class="text-left">
                                <p class="text-sm font-semibold text-gray-900 dark:text-white" x-text="fileName"></p>
                                <p class="text-xs text-gray-400 dark:text-slate-500" x-text="fileSize"></p>
                            </div>
                            <button type="button" @click.stop="clearFile()"
                                    class="ml-2 text-gray-300 hover:text-red-500 transition-colors">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>
                        </div>
                    </template>
                </div>

                {{-- Error --}}
                <p x-show="fileError" x-text="fileError" class="text-sm text-red-600 font-medium"></p>

                {{-- Actions --}}
                <div class="flex gap-3">
                    <button type="button" @click="open = false"
                            class="flex-1 py-2.5 text-sm font-medium border border-gray-200 dark:border-slate-700/60 rounded-xl hover:bg-gray-50 dark:hover:bg-slate-700/50 dark:bg-slate-800/30 transition-colors">
                        Cancel
                    </button>
                    <button type="submit"
                            :disabled="!fileName || submitting"
                            :class="(!fileName || submitting) ? 'opacity-50 cursor-not-allowed' : ''"
                            class="flex-1 py-2.5 text-sm font-semibold bg-indigo-600 text-white rounded-xl hover:bg-indigo-700 transition-colors">
                        <span x-show="!submitting">Upload PDF</span>
                        <span x-show="submitting" x-cloak>Uploading…</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function docUpload() {
    return {
        open: false,
        typeId: null,
        typeName: '',
        fileName: '',
        fileSize: '',
        fileError: '',
        submitting: false,

        openModal(id, name) {
            this.typeId   = id;
            this.typeName = name;
            this.fileName = '';
            this.fileSize = '';
            this.fileError = '';
            this.submitting = false;
            this.open = true;
        },

        handleChange(e) {
            const file = e.target.files[0];
            this.validateFile(file);
        },

        handleDrop(e) {
            const file = e.dataTransfer.files[0];
            if (file) {
                this.$refs.fileInput.files = e.dataTransfer.files;
                this.validateFile(file);
            }
        },

        validateFile(file) {
            this.fileError = '';
            if (!file) return;

            if (file.type !== 'application/pdf' && !file.name.toLowerCase().endsWith('.pdf')) {
                this.fileError = 'Only PDF files are accepted.';
                this.$refs.fileInput.value = '';
                this.fileName = '';
                return;
            }
            if (file.size > 10 * 1024 * 1024) {
                this.fileError = 'File is too large. Maximum size is 10 MB.';
                this.$refs.fileInput.value = '';
                this.fileName = '';
                return;
            }

            this.fileName = file.name;
            this.fileSize = (file.size / 1024).toFixed(0) + ' KB';
        },

        clearFile() {
            this.$refs.fileInput.value = '';
            this.fileName = '';
            this.fileSize = '';
            this.fileError = '';
        }
    };
}
</script>
@endsection
