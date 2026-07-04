@extends('layouts.app')
@section('page_title', 'Log Letter')

@section('breadcrumb')
    <a href="{{ route('admin.letters.index') }}" class="hover:text-primary-600">Letters</a>
    <span class="mx-2">/</span><span>Log Letter</span>
@endsection

@section('content')
<div class="max-w-4xl pb-24" x-data="letterCreate()">

    {{-- ── PAGE HEADER ──────────────────────────────────────────────────────── --}}
    <div class="flex items-center justify-between mb-6">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-2xl flex items-center justify-center shadow-sm flex-shrink-0"
                 style="background:linear-gradient(135deg, var(--primary), color-mix(in srgb, var(--primary) 70%, white))">
                <svg class="w-5 h-5 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                </svg>
            </div>
            <div>
                <h1 class="text-xl font-extrabold text-gray-900 dark:text-white leading-tight">Log New Letter</h1>
                <p class="text-xs text-gray-400 mt-0.5">Fill in the details below to register new correspondence.</p>
            </div>
        </div>
        <a href="{{ route('admin.letters.index') }}"
           class="inline-flex items-center gap-1.5 px-3 py-2 text-xs font-medium rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-600 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors shadow-sm">
            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
            Back
        </a>
    </div>

    {{-- ── SMART BANNERS ────────────────────────────────────────────────────── --}}
    <div x-show="hint.category || hint.priority" x-transition x-cloak
         class="mb-4 flex items-center gap-3 p-3.5 bg-indigo-50 dark:bg-indigo-900/20 border border-indigo-200 dark:border-indigo-800 rounded-2xl">
        <div class="w-8 h-8 rounded-xl bg-indigo-100 dark:bg-indigo-900/40 flex items-center justify-center flex-shrink-0">
            <svg class="w-4 h-4 text-indigo-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z"/></svg>
        </div>
        <div class="flex-1 text-sm">
            <span class="font-bold text-indigo-700 dark:text-indigo-300">Smart suggestion —</span>
            <span class="text-indigo-600 dark:text-indigo-400 ml-1">
                Category: <strong x-text="hint.category"></strong>
                · Priority: <strong x-text="hint.priority"></strong>
                <span x-show="hint.confidence > 0" class="text-xs text-indigo-400 ml-1">(<span x-text="hint.confidence"></span>% confidence)</span>
            </span>
        </div>
        <button type="button" @click="applyHint()"
                class="text-xs font-bold bg-indigo-600 text-white px-3 py-1.5 rounded-lg hover:bg-indigo-700 transition-colors">Apply</button>
        <button type="button" @click="hint={}" class="text-indigo-300 hover:text-indigo-500 text-xl leading-none ml-1">&times;</button>
    </div>

    <div x-show="duplicate.ref" x-transition x-cloak
         class="mb-4 flex items-center gap-3 p-3.5 bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800 rounded-2xl">
        <div class="w-8 h-8 rounded-xl bg-amber-100 dark:bg-amber-900/40 flex items-center justify-center flex-shrink-0">
            <svg class="w-4 h-4 text-amber-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
        </div>
        <div class="flex-1 text-sm text-amber-800 dark:text-amber-300">
            A recent letter from this sender may already exist: <strong x-text="duplicate.ref"></strong>. Check before logging.
        </div>
        <input type="hidden" name="duplicate_of_id" :value="duplicate.id">
    </div>

    <div x-show="senderMatch.name" x-transition x-cloak
         class="mb-4 flex items-center gap-3 p-3.5 bg-teal-50 dark:bg-teal-900/20 border border-teal-200 dark:border-teal-800 rounded-2xl">
        <div class="w-8 h-8 rounded-xl bg-teal-100 dark:bg-teal-900/40 flex items-center justify-center flex-shrink-0">
            <svg class="w-4 h-4 text-teal-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
        </div>
        <div class="flex-1 text-sm text-teal-800 dark:text-teal-300">
            Possible match in <strong x-text="senderMatch.type"></strong> records: <strong x-text="senderMatch.name"></strong>
        </div>
        <button type="button" @click="linkSender()"
                class="text-xs font-bold bg-teal-600 text-white px-3 py-1.5 rounded-lg hover:bg-teal-700 transition-colors">Link</button>
        <button type="button" @click="senderMatch={}" class="text-teal-300 hover:text-teal-500 text-xl leading-none ml-1">&times;</button>
    </div>

    <form id="letter-form" method="POST" action="{{ route('admin.letters.store') }}"
          enctype="multipart/form-data" class="space-y-4">
        @csrf

        {{-- ── SECTION 1 · LETTER DETAILS ──────────────────────────────────── --}}
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm overflow-hidden">
            <div class="border-l-[3px] border-blue-400 px-5 py-5 space-y-5">
                <div class="flex items-center gap-2.5">
                    <div class="w-7 h-7 rounded-xl flex items-center justify-center text-xs font-black text-white flex-shrink-0"
                         style="background:#3b82f6">1</div>
                    <h2 class="text-sm font-bold text-gray-800 dark:text-gray-200">Letter Details</h2>
                </div>

                {{-- Letter Type — visual toggle --}}
                <div>
                    <label class="form-label mb-2 block">Letter Type <span class="text-red-500">*</span></label>
                    <input type="hidden" name="letter_type" :value="form.letter_type">
                    <div class="flex gap-2 flex-wrap">
                        @foreach([
                            ['value'=>'incoming','label'=>'Incoming','color'=>'#3b82f6','bg'=>'rgba(59,130,246,0.1)','icon'=>'M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z'],
                            ['value'=>'outgoing','label'=>'Outgoing','color'=>'#6366f1','bg'=>'rgba(99,102,241,0.1)','icon'=>'M12 19l9 2-9-18-9 18 9-2zm0 0v-8'],
                            ['value'=>'internal','label'=>'Internal','color'=>'#0d9488','bg'=>'rgba(13,148,136,0.1)','icon'=>'M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z'],
                        ] as $lt)
                        <button type="button"
                                @click="form.letter_type = '{{ $lt['value'] }}'"
                                :style="form.letter_type === '{{ $lt['value'] }}'
                                    ? 'background:{{ $lt['bg'] }};border-color:{{ $lt['color'] }};color:{{ $lt['color'] }}'
                                    : ''"
                                :class="form.letter_type === '{{ $lt['value'] }}'
                                    ? 'border-2 font-bold shadow-sm'
                                    : 'border border-gray-200 dark:border-gray-700 text-gray-500 dark:text-gray-400 bg-white dark:bg-gray-800 hover:border-gray-300 dark:hover:border-gray-600'"
                                class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-sm transition-all">
                            <svg class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="{{ $lt['icon'] }}"/>
                            </svg>
                            {{ $lt['label'] }}
                        </button>
                        @endforeach
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="form-label">Date Received <span class="text-red-500">*</span></label>
                        <input type="date" name="received_date" required value="{{ today()->toDateString() }}" class="form-input w-full">
                    </div>
                    <div>
                        <label class="form-label">Notification Method</label>
                        <select name="notification_method" class="form-input w-full">
                            @foreach(['none'=>'None','sms'=>'SMS','email'=>'Email','both'=>'SMS + Email'] as $v=>$l)
                            <option value="{{ $v }}" {{ old('notification_method','none')===$v?'selected':'' }}>{{ $l }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="md:col-span-2">
                        <label class="form-label">Subject <span class="text-red-500">*</span></label>
                        <input type="text" name="subject" required x-model="form.subject"
                               @input.debounce.600ms="classifyLetter()"
                               value="{{ old('subject') }}" class="form-input w-full"
                               placeholder="Brief subject of the letter">
                    </div>
                    <div class="md:col-span-2">
                        <label class="form-label">Description / Notes</label>
                        <textarea name="description" rows="3" x-model="form.description"
                                  @input.debounce.800ms="classifyLetter()"
                                  class="form-input w-full" placeholder="Summary or additional notes…">{{ old('description') }}</textarea>
                    </div>
                    <div>
                        <label class="form-label">Category</label>
                        <select name="letter_category" x-model="form.letter_category" class="form-input w-full">
                            <option value="">Auto-detect</option>
                            @foreach(\App\Models\Letter::categories() as $v=>$l)
                            <option value="{{ $v }}" {{ old('letter_category')===$v?'selected':'' }}>{{ $l }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="form-label">Assigned To</label>
                        <select name="assigned_to" class="form-input w-full">
                            <option value="">Unassigned (auto-routing may assign)</option>
                            @foreach($users as $u)
                            <option value="{{ $u->id }}" {{ old('assigned_to')==$u->id?'selected':'' }}>{{ $u->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                {{-- Priority — visual toggle --}}
                <div>
                    <label class="form-label mb-2 block">Priority <span class="text-red-500">*</span></label>
                    <input type="hidden" name="priority" :value="form.priority">
                    <div class="flex gap-2 flex-wrap">
                        @foreach([
                            ['value'=>'low',    'label'=>'Low',    'color'=>'#6b7280','bg'=>'rgba(107,114,128,0.1)','dot'=>false],
                            ['value'=>'normal', 'label'=>'Normal', 'color'=>'#3b82f6','bg'=>'rgba(59,130,246,0.1)', 'dot'=>false],
                            ['value'=>'high',   'label'=>'High',   'color'=>'#f59e0b','bg'=>'rgba(245,158,11,0.1)', 'dot'=>false],
                            ['value'=>'urgent', 'label'=>'Urgent', 'color'=>'#ef4444','bg'=>'rgba(239,68,68,0.1)',  'dot'=>true],
                        ] as $prio)
                        <button type="button"
                                @click="form.priority = '{{ $prio['value'] }}'"
                                :style="form.priority === '{{ $prio['value'] }}'
                                    ? 'background:{{ $prio['bg'] }};border-color:{{ $prio['color'] }};color:{{ $prio['color'] }}'
                                    : ''"
                                :class="form.priority === '{{ $prio['value'] }}'
                                    ? 'border-2 font-bold shadow-sm'
                                    : 'border border-gray-200 dark:border-gray-700 text-gray-500 dark:text-gray-400 bg-white dark:bg-gray-800 hover:border-gray-300 dark:hover:border-gray-600'"
                                class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-sm transition-all">
                            @if($prio['dot'])
                            <span class="w-1.5 h-1.5 rounded-full bg-red-500 animate-pulse flex-shrink-0"></span>
                            @else
                            <span class="w-1.5 h-1.5 rounded-full flex-shrink-0" style="background:{{ $prio['color'] }}"></span>
                            @endif
                            {{ $prio['label'] }}
                        </button>
                        @endforeach
                    </div>
                </div>

                <div>
                    <label class="flex items-center gap-2.5 cursor-pointer select-none w-fit">
                        <input type="hidden" name="confidential" value="0">
                        <input type="checkbox" name="confidential" value="1"
                               class="w-4 h-4 rounded border-gray-300 text-red-600 focus:ring-red-500">
                        <span class="text-sm font-medium text-gray-700 dark:text-gray-300">🔒 Mark as Confidential</span>
                    </label>
                </div>
            </div>
        </div>

        {{-- ── SECTION 2 · SENDER INFORMATION ─────────────────────────────── --}}
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm overflow-hidden">
            <div class="border-l-[3px] border-purple-400 px-5 py-5 space-y-4">
                <div class="flex items-center gap-2.5">
                    <div class="w-7 h-7 rounded-xl flex items-center justify-center text-xs font-black text-white flex-shrink-0"
                         style="background:#8b5cf6">2</div>
                    <h2 class="text-sm font-bold text-gray-800 dark:text-gray-200">Sender Information</h2>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="form-label">Sender Name <span class="text-red-500">*</span></label>
                        <input type="text" name="sender_name" required x-model="form.sender_name"
                               @input.debounce.700ms="matchSender(); checkDuplicate()"
                               value="{{ old('sender_name') }}" class="form-input w-full" placeholder="Full name">
                    </div>
                    <div>
                        <label class="form-label">Sender Type <span class="text-red-500">*</span></label>
                        <select name="sender_type" required class="form-input w-full">
                            @foreach(\App\Models\Letter::senderTypes() as $v=>$l)
                            <option value="{{ $v }}" {{ old('sender_type')===$v?'selected':'' }}>{{ $l }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="form-label">Phone</label>
                        <input type="tel" name="sender_phone" x-model="form.sender_phone"
                               @input.debounce.800ms="checkDuplicate()"
                               value="{{ old('sender_phone') }}" class="form-input w-full" placeholder="0244…">
                    </div>
                    <div>
                        <label class="form-label">Email</label>
                        <input type="email" name="sender_email" x-model="form.sender_email"
                               @input.debounce.800ms="checkDuplicate()"
                               value="{{ old('sender_email') }}" class="form-input w-full" placeholder="sender@example.com">
                    </div>
                    <div class="md:col-span-2">
                        <label class="form-label">Address</label>
                        <input type="text" name="sender_address" value="{{ old('sender_address') }}"
                               class="form-input w-full" placeholder="Physical address (optional)">
                    </div>
                </div>
            </div>
        </div>

        {{-- ── SECTION 3 · RELATED PARTIES ─────────────────────────────────── --}}
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm overflow-hidden">
            <div class="border-l-[3px] border-teal-400 px-5 py-5 space-y-4">
                <div class="flex items-center gap-2.5">
                    <div class="w-7 h-7 rounded-xl flex items-center justify-center text-xs font-black text-white flex-shrink-0"
                         style="background:#0d9488">3</div>
                    <div>
                        <h2 class="text-sm font-bold text-gray-800 dark:text-gray-200">Related Parties</h2>
                        <p class="text-[10px] text-gray-400 mt-0.5">Optional — links this letter to a student or staff record</p>
                    </div>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="form-label">Related Student</label>
                        <select name="related_student_id" x-ref="studentSelect" class="form-input w-full">
                            <option value="">None</option>
                            @foreach($students as $s)
                            <option value="{{ $s->id }}" {{ old('related_student_id')==$s->id?'selected':'' }}>{{ $s->full_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="form-label">Related Staff</label>
                        <select name="related_staff_id" x-ref="staffSelect" class="form-input w-full">
                            <option value="">None</option>
                            @foreach($staff as $s)
                            <option value="{{ $s->id }}" {{ old('related_staff_id')==$s->id?'selected':'' }}>{{ $s->full_name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>
        </div>

        {{-- ── SECTION 4 · ATTACHMENTS ─────────────────────────────────────── --}}
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm overflow-hidden">
            <div class="border-l-[3px] border-amber-400 px-5 py-5 space-y-4">
                <div class="flex items-center gap-2.5">
                    <div class="w-7 h-7 rounded-xl flex items-center justify-center text-xs font-black text-white flex-shrink-0"
                         style="background:#f59e0b">4</div>
                    <div>
                        <h2 class="text-sm font-bold text-gray-800 dark:text-gray-200">Attachments</h2>
                        <p class="text-[10px] text-gray-400 mt-0.5">Up to 5 files · PDF, JPG, PNG · 5 MB each</p>
                    </div>
                </div>

                {{-- Drop zone --}}
                <div @dragover.prevent="dragging = true"
                     @dragleave.prevent="dragging = false"
                     @drop.prevent="onDrop($event)"
                     @click="$refs.fileInput.click()"
                     :class="dragging
                         ? 'border-primary-400 bg-primary-50/60 dark:bg-primary-900/20'
                         : 'border-gray-200 dark:border-gray-700 bg-gray-50/40 dark:bg-gray-700/20 hover:border-gray-300 dark:hover:border-gray-600'"
                     class="border-2 border-dashed rounded-2xl p-8 text-center transition-all cursor-pointer">
                    <input type="file" name="attachments[]" multiple accept=".pdf,.jpg,.jpeg,.png"
                           x-ref="fileInput" @change="onFileChange($event)" class="hidden">
                    <div class="flex flex-col items-center gap-2.5 pointer-events-none">
                        <div class="w-12 h-12 rounded-2xl flex items-center justify-center transition-colors"
                             :style="dragging ? 'background:rgba(var(--primary-rgb,16,185,129),0.15)' : 'background:rgba(245,158,11,0.08)'">
                            <svg class="w-5 h-5 transition-colors"
                                 :style="dragging ? 'color:var(--primary)' : 'color:#f59e0b'"
                                 fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"/>
                            </svg>
                        </div>
                        <div>
                            <p class="text-sm font-semibold text-gray-600 dark:text-gray-300">
                                Drop files here or <span style="color:var(--primary)">browse</span>
                            </p>
                            <p class="text-xs text-gray-400 mt-0.5">PDF, JPG, PNG · max 5 MB each</p>
                        </div>
                    </div>
                </div>

                {{-- File list preview --}}
                <template x-if="files.length > 0">
                    <ul class="space-y-2">
                        <template x-for="(f, i) in files" :key="i">
                            <li class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl bg-gray-50 dark:bg-gray-700/40 border border-gray-100 dark:border-white/[0.05]">
                                <div class="w-8 h-8 rounded-xl flex items-center justify-center flex-shrink-0"
                                     style="background:rgba(245,158,11,0.1)">
                                    <svg class="w-4 h-4" style="color:#f59e0b" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                                    </svg>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <p class="text-xs font-semibold text-gray-700 dark:text-gray-300 truncate" x-text="f.name"></p>
                                    <p class="text-[10px] text-gray-400 mt-0.5" x-text="formatSize(f.size)"></p>
                                </div>
                                <button type="button" @click.stop="removeFile(i)"
                                        class="w-7 h-7 rounded-lg flex items-center justify-center text-gray-300 hover:text-red-400 hover:bg-red-50 dark:hover:bg-red-900/20 transition-colors flex-shrink-0">
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                </button>
                            </li>
                        </template>
                    </ul>
                </template>
            </div>
        </div>

    </form>

    {{-- ── STICKY SUBMIT BAR ────────────────────────────────────────────────── --}}
    <div class="fixed bottom-0 left-16 right-0 z-40 bg-white/95 dark:bg-gray-900/95 backdrop-blur border-t border-gray-200 dark:border-white/[0.06] shadow-lg">
        <div class="max-w-5xl mx-auto px-6 py-3 flex items-center justify-between gap-4">
            {{-- Mini summary --}}
            <div class="flex items-center gap-2 text-xs min-w-0">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full font-semibold bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300 capitalize">
                    <svg class="w-3 h-3 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                    </svg>
                    <span x-text="form.letter_type || 'incoming'"></span>
                </span>
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full font-bold capitalize"
                      :style="{
                          low:    'background:rgba(107,114,128,0.1);color:#6b7280',
                          normal: 'background:rgba(59,130,246,0.1);color:#3b82f6',
                          high:   'background:rgba(245,158,11,0.1);color:#f59e0b',
                          urgent: 'background:rgba(239,68,68,0.1);color:#ef4444',
                      }[form.priority] || 'background:rgba(59,130,246,0.1);color:#3b82f6'">
                    <span x-show="form.priority === 'urgent'" class="w-1.5 h-1.5 rounded-full bg-red-500 animate-pulse"></span>
                    <span x-text="(form.priority || 'normal') + ' priority'"></span>
                </span>
                <template x-if="files.length > 0">
                    <span class="text-gray-400 dark:text-gray-500 font-medium" x-text="files.length + ' file' + (files.length > 1 ? 's' : '')"></span>
                </template>
                <template x-if="form.subject">
                    <span class="text-gray-400 dark:text-gray-500 truncate max-w-xs" x-text="'· ' + form.subject"></span>
                </template>
            </div>
            {{-- Buttons --}}
            <div class="flex items-center gap-2 flex-shrink-0">
                <a href="{{ route('admin.letters.index') }}"
                   class="inline-flex items-center gap-1.5 px-4 py-2 text-sm font-medium rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-600 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                    Cancel
                </a>
                <button type="submit" form="letter-form"
                        class="inline-flex items-center gap-2 px-5 py-2 text-sm font-bold rounded-xl text-white shadow-sm transition-all hover:opacity-90 active:scale-95"
                        style="background:linear-gradient(135deg, var(--primary), color-mix(in srgb, var(--primary) 80%, black))">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                    </svg>
                    Log Letter
                </button>
            </div>
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script>
function letterCreate() {
    return {
        form: {
            subject: '', description: '', letter_type: 'incoming',
            letter_category: '', priority: 'normal',
            sender_name: '', sender_phone: '', sender_email: '',
        },
        hint: {},
        duplicate: {},
        senderMatch: {},
        dragging: false,
        files: [],

        onFileChange(event) {
            const incoming = Array.from(event.target.files);
            this.mergeFiles(incoming);
        },

        onDrop(event) {
            this.dragging = false;
            const allowed = ['application/pdf', 'image/jpeg', 'image/png'];
            const incoming = Array.from(event.dataTransfer.files)
                .filter(f => allowed.includes(f.type));
            this.mergeFiles(incoming);
        },

        mergeFiles(incoming) {
            const combined = [...this.files, ...incoming];
            const seen = new Set();
            this.files = combined.filter(f => {
                const key = f.name + f.size;
                if (seen.has(key)) return false;
                seen.add(key);
                return true;
            }).slice(0, 5);
            this.syncFileInput();
        },

        removeFile(index) {
            this.files.splice(index, 1);
            this.syncFileInput();
        },

        syncFileInput() {
            const dt = new DataTransfer();
            this.files.forEach(f => dt.items.add(f));
            this.$refs.fileInput.files = dt.files;
        },

        formatSize(bytes) {
            if (bytes < 1024) return bytes + ' B';
            if (bytes < 1048576) return (bytes / 1024).toFixed(1) + ' KB';
            return (bytes / 1048576).toFixed(1) + ' MB';
        },

        async classifyLetter() {
            if (this.form.subject.length < 5) return;
            try {
                const res = await fetch('{{ route('admin.letters.classify') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content,
                    },
                    body: JSON.stringify({ subject: this.form.subject, description: this.form.description }),
                });
                if (res.ok) this.hint = await res.json();
            } catch {}
        },

        async matchSender() {
            if (this.form.sender_name.length < 3) return;
            try {
                const res = await fetch('{{ route('admin.letters.match-sender') }}?' + new URLSearchParams({ name: this.form.sender_name }), {
                    headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content },
                });
                if (res.ok) {
                    const data = await res.json();
                    if (data.name) this.senderMatch = data;
                }
            } catch {}
        },

        async checkDuplicate() {
            const { sender_phone: phone, sender_email: email } = this.form;
            if (!phone && !email) return;
            try {
                const params = new URLSearchParams({ name: this.form.sender_name });
                if (email) params.append('email', email);
                if (phone) params.append('phone', phone);
                const res = await fetch('{{ route('admin.letters.check-duplicate') }}?' + params, {
                    headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content },
                });
                if (res.ok) {
                    const d = await res.json();
                    if (d.reference_number) this.duplicate = { ref: d.reference_number, id: d.id };
                }
            } catch {}
        },

        applyHint() {
            if (this.hint.category) this.form.letter_category = this.hint.category;
            if (this.hint.priority) this.form.priority = this.hint.priority;
            this.hint = {};
        },

        linkSender() {
            const ref = this.senderMatch.type === 'student' ? this.$refs.studentSelect : this.$refs.staffSelect;
            if (ref) {
                for (const opt of ref.options) {
                    if (opt.value == this.senderMatch.id) { opt.selected = true; break; }
                }
            }
            this.senderMatch = {};
        },
    };
}
</script>
@endpush
