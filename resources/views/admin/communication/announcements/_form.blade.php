@php $ann = $ann ?? null; @endphp

{{-- Quill CDN --}}
@once
@push('styles')
<link href="https://cdn.jsdelivr.net/npm/quill@2/dist/quill.snow.css" rel="stylesheet">
@endpush
@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/quill@2/dist/quill.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    var quill = new Quill('#quillEditor', {
        theme: 'snow',
        placeholder: 'Write your announcement here…',
        modules: {
            toolbar: [
                ['bold','italic','underline'],
                [{ list:'ordered' },{ list:'bullet' }],
                ['link'],
                ['clean'],
            ]
        }
    });

    // Pre-fill with existing content
    var existing = document.getElementById('contentHidden').value;
    if (existing) quill.clipboard.dangerouslyPasteHTML(existing);

    // Sync to hidden input before submit
    document.getElementById('annForm').addEventListener('submit', function() {
        var html = quill.root.innerHTML;
        // Treat Quill's empty placeholder as empty
        document.getElementById('contentHidden').value = (html === '<p><br></p>') ? '' : html;
    });

    // Dark mode toolbar tint
    if (document.documentElement.classList.contains('dark')) {
        document.querySelector('.ql-toolbar')?.style && (document.querySelector('.ql-toolbar').style.cssText = 'border-color:rgba(255,255,255,.1);background:#1e293b');
        document.querySelector('.ql-container')?.style && (document.querySelector('.ql-container').style.cssText = 'border-color:rgba(255,255,255,.1);background:#0f172a;color:rgba(255,255,255,.85)');
    }
});
</script>
@endpush
@endonce

<div class="space-y-5">

    {{-- Title --}}
    <div>
        <label class="form-label">Title <span class="text-red-500">*</span></label>
        <input type="text" name="title" value="{{ old('title', $ann?->title) }}" required
               class="form-input w-full" placeholder="Announcement title">
    </div>

    {{-- Rich text content --}}
    <div>
        <label class="form-label">Content <span class="text-red-500">*</span></label>
        <div id="quillEditor" style="min-height:160px;font-size:14px"></div>
        <input type="hidden" name="content" id="contentHidden" value="{{ old('content', $ann?->content) }}">
        @error('content')<p class="text-xs text-red-500 mt-1">{{ $message }}</p>@enderror
    </div>

    {{-- Audience + Publish date --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
            <label class="form-label">Audience <span class="text-red-500">*</span></label>
            <select name="audience" required class="form-input w-full">
                @foreach(['all' => 'Everyone', 'students' => 'Students', 'staff' => 'Staff', 'parents' => 'Parents', 'alumni' => 'Alumni'] as $val => $label)
                <option value="{{ $val }}" {{ old('audience', $ann?->audience ?? 'all') === $val ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="form-label">Publish At</label>
            <input type="datetime-local" name="published_at"
                   value="{{ old('published_at', $ann?->published_at?->format('Y-m-d\TH:i')) }}"
                   class="form-input w-full">
            <p class="text-xs text-gray-400 mt-1">Leave blank to publish immediately</p>
        </div>
    </div>

    {{-- Expiry date --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
            <label class="form-label">Expires At</label>
            <input type="datetime-local" name="expires_at"
                   value="{{ old('expires_at', $ann?->expires_at?->format('Y-m-d\TH:i')) }}"
                   class="form-input w-full">
            <p class="text-xs text-gray-400 mt-1">Leave blank to never expire</p>
        </div>
    </div>

    {{-- Options --}}
    <div class="flex flex-wrap gap-6 pt-1">
        <label class="flex items-center gap-2 cursor-pointer select-none">
            <input type="checkbox" name="is_urgent" value="1"
                   {{ old('is_urgent', $ann?->is_urgent) ? 'checked' : '' }}
                   class="w-4 h-4 rounded accent-red-500">
            <span class="text-sm text-gray-700 dark:text-gray-300 font-medium">
                <span class="text-red-500">⚠</span> Mark as Urgent
            </span>
            <span class="text-xs text-gray-400">(pins to top with red indicator)</span>
        </label>

        <label class="flex items-center gap-2 cursor-pointer select-none">
            <input type="checkbox" name="send_sms" value="1"
                   {{ old('send_sms', $ann?->send_sms) ? 'checked' : '' }}
                   class="w-4 h-4 rounded accent-emerald-600">
            <span class="text-sm text-gray-700 dark:text-gray-300">Also send as SMS</span>
        </label>

        <label class="flex items-center gap-2 cursor-pointer select-none">
            <input type="checkbox" name="send_email" value="1"
                   {{ old('send_email', $ann?->send_email) ? 'checked' : '' }}
                   class="w-4 h-4 rounded accent-emerald-600">
            <span class="text-sm text-gray-700 dark:text-gray-300">Also send as Email</span>
        </label>
    </div>
</div>
