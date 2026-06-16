@extends('layouts.app')
@section('page_title', 'ID Cards')

@section('breadcrumb')
    <span class="text-gray-700 dark:text-gray-300">ID Cards</span>
@endsection

@php
$schoolLogoUrl  = $school->logo ? Storage::disk('public')->url($school->logo) : null;
$schoolInitials = strtoupper(substr($school->name, 0, 2));
$activeYearLabel = $academicYears->first(fn($ay) => $ay->is_active)?->name
    ?? $academicYears->first(fn($ay) => $ay->is_active)?->end_date?->format('M Y')
    ?? null;
// Circular emblem parts — mirrors IdCardService logic
$_np             = explode(' ', $school->name);
$previewEmblemTop = strtoupper($_np[0] ?? '');
$_rem             = array_slice($_np, 1);
$previewEmblemBot = count($_rem) === 1
    ? strtoupper(substr($_rem[0], 0, 4))
    : strtoupper(implode('', array_map(fn($w) => $w[0], $_rem)));
@endphp

@section('content')
{{-- JSON data island — keeps server values out of HTML attributes --}}
<script id="idcard-data" type="application/json">
{
    "allClasses":   @json($classes->map(fn($c) => ['id' => $c->id, 'name' => $c->name, 'program_id' => $c->program_id])),
    "activeYearId": @json($academicYears->first(fn($ay) => $ay->is_active)?->id),
    "urls": {
        "searchStudents": @json(route('admin.idcards.search.students')),
        "searchStaff":    @json(route('admin.idcards.search.staff')),
        "generateBase":   @json(url('admin/id-cards/generate')),
        "bulkStatus":     @json(route('admin.idcards.bulk.status')),
        "bulkCancel":     @json(route('admin.idcards.bulk.cancel')),
        "count":          @json(route('admin.idcards.count')),
        "bulkGenerate":   @json(route('admin.idcards.bulk'))
    }
}
</script>

<div class="space-y-6" x-data="idCardPage()">

    {{-- PAGE HEADER --}}
    <div>
        <h1 class="text-2xl font-bold text-gray-900 dark:text-white">ID Card Generation</h1>
        <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Generate professional CR80 photo ID cards — preview both sides and choose a colour theme before downloading.</p>
    </div>

    {{-- STATS --}}
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
        <div class="card p-4 flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-blue-100 dark:bg-blue-900/40 flex items-center justify-center flex-shrink-0">
                <svg class="w-5 h-5 text-blue-600 dark:text-blue-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
            </div>
            <div><div class="text-xl font-bold text-gray-900 dark:text-white">{{ number_format($totalStudents) }}</div><div class="text-xs text-gray-500 dark:text-gray-400">Active Students</div></div>
        </div>
        <div class="card p-4 flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-green-100 dark:bg-green-900/40 flex items-center justify-center flex-shrink-0">
                <svg class="w-5 h-5 text-green-600 dark:text-green-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
            </div>
            <div><div class="text-xl font-bold text-gray-900 dark:text-white">{{ number_format($studentsWithPhoto) }}</div><div class="text-xs text-gray-500 dark:text-gray-400">With Photo @if($totalStudents > 0)<span class="text-green-600">({{ round($studentsWithPhoto/$totalStudents*100) }}%)</span>@endif</div></div>
        </div>
        <div class="card p-4 flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-purple-100 dark:bg-purple-900/40 flex items-center justify-center flex-shrink-0">
                <svg class="w-5 h-5 text-purple-600 dark:text-purple-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
            </div>
            <div><div class="text-xl font-bold text-gray-900 dark:text-white">{{ number_format($totalStaff) }}</div><div class="text-xs text-gray-500 dark:text-gray-400">Active Staff</div></div>
        </div>
        <div class="card p-4 flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-amber-100 dark:bg-amber-900/40 flex items-center justify-center flex-shrink-0">
                <svg class="w-5 h-5 text-amber-600 dark:text-amber-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
            </div>
            <div><div class="text-xl font-bold text-gray-900 dark:text-white">{{ number_format($staffWithPhoto) }}</div><div class="text-xs text-gray-500 dark:text-gray-400">Staff With Photo @if($totalStaff > 0)<span class="text-amber-600">({{ round($staffWithPhoto/$totalStaff*100) }}%)</span>@endif</div></div>
        </div>
    </div>

    @if(session('success'))<div class="rounded-lg bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-700 p-3 flex items-center gap-2"><svg class="w-4 h-4 text-green-600 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg><p class="text-sm text-green-700 dark:text-green-300">{{ session('success') }}</p></div>@endif
    @if($errors->any())<div class="rounded-lg bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-700 p-3"><p class="text-sm text-red-700 dark:text-red-300">{{ $errors->first() }}</p></div>@endif

    {{-- TABS --}}
    <div class="card p-0 overflow-visible">
        <div class="border-b border-gray-200 dark:border-gray-700 flex">
            <button @click="tab='student'" :class="tab==='student'?'border-b-2 border-primary-600 text-primary-600 dark:text-primary-400':'text-gray-500 dark:text-gray-400'" class="px-6 py-3 text-sm font-medium transition-colors flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                Student ID Cards
            </button>
            <button @click="tab='staff'" :class="tab==='staff'?'border-b-2 border-primary-600 text-primary-600 dark:text-primary-400':'text-gray-500 dark:text-gray-400'" class="px-6 py-3 text-sm font-medium transition-colors flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                Staff ID Cards
            </button>
        </div>

        {{-- ════════════ STUDENT TAB ════════════ --}}
        <div x-show="tab==='student'" class="p-6 space-y-6">

            {{-- Search --}}
            <div>
                <h3 class="text-sm font-semibold text-gray-800 dark:text-gray-200 mb-1">Find Student</h3>
                <p class="text-xs text-gray-400 mb-3">Type a name or index number to search, then select from the dropdown to load their card preview.</p>
                <div class="relative max-w-lg">
                    <div class="relative">
                        <input type="text" x-model="studentQuery" @input.debounce.300ms="searchStudents()"
                            @focus="if(studentResults.length) studentDropdownOpen=true" @click.away="studentDropdownOpen=false"
                            placeholder="Search by name or index number…" class="form-input w-full pr-10">
                        <div class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none">
                            <svg x-show="!studentLoading" class="w-4 h-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                            <svg x-show="studentLoading" class="w-4 h-4 text-primary-500 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/></svg>
                        </div>
                    </div>
                    <div x-show="studentDropdownOpen" x-cloak class="absolute z-50 w-full mt-1 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-600 rounded-lg shadow-xl max-h-64 overflow-y-auto">
                        <template x-for="s in studentResults" :key="s.id">
                            <button type="button" @click="selectStudent(s)" class="w-full text-left px-4 py-2.5 hover:bg-gray-50 dark:hover:bg-gray-700 flex items-center gap-3 border-b border-gray-100 dark:border-gray-700 last:border-0">
                                <div class="w-8 h-8 rounded-full bg-primary-100 dark:bg-primary-900/40 flex items-center justify-center flex-shrink-0"><span class="text-xs font-bold text-primary-600" x-text="s.full_name.charAt(0)"></span></div>
                                <div class="flex-1 min-w-0">
                                    <div class="text-sm font-medium text-gray-900 dark:text-white truncate" x-text="s.full_name"></div>
                                    <div class="text-xs text-gray-500"><span x-text="s.index_number"></span><span x-show="s.class"> &bull; <span x-text="s.class"></span></span><span x-show="s.program"> &bull; <span x-text="s.program"></span></span></div>
                                </div>
                                <span x-show="!s.has_photo" class="text-xs bg-amber-100 text-amber-700 px-1.5 py-0.5 rounded flex-shrink-0">No photo</span>
                                <span x-show="s.has_photo" class="text-xs bg-green-100 text-green-700 px-1.5 py-0.5 rounded flex-shrink-0">Has photo</span>
                            </button>
                        </template>
                        <div x-show="studentResults.length===0 && studentQuery.length>=2 && !studentLoading" class="px-4 py-3 text-sm text-gray-400 text-center">No students found.</div>
                    </div>
                </div>
                <div x-show="studentSelected && !studentSelected.has_photo" x-cloak class="flex items-start gap-2 p-3 rounded-lg bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-700 mt-3 max-w-lg">
                    <svg class="w-4 h-4 text-amber-600 mt-0.5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                    <p class="text-xs text-amber-700 dark:text-amber-300">No passport photo on file — the card will show a placeholder. Upload a photo first for best results.</p>
                </div>
            </div>

            {{-- ─────────────────────────────────────────────────────── --}}
            {{-- CARD PREVIEW --}}
            {{-- ─────────────────────────────────────────────────────── --}}
            <div class="rounded-2xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800/50 p-5">
                {{-- Header row: title + theme picker --}}
                <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
                    <div>
                        <h3 class="text-sm font-semibold text-gray-800 dark:text-gray-200">Card Preview</h3>
                        <p class="text-xs text-gray-400 mt-0.5">Front &amp; back shown below. Choose a colour theme, then generate.</p>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="text-xs text-gray-500 dark:text-gray-400">Theme:</span>
                        <div class="flex gap-1.5 flex-wrap">
                            <template x-for="(theme, idx) in themes" :key="idx">
                                <button type="button" @click="studentTheme = idx" :title="theme.name"
                                    class="w-7 h-7 rounded-lg border-2 transition-all flex items-center justify-center"
                                    :class="studentTheme===idx ? 'border-gray-800 dark:border-white scale-110 shadow-md' : 'border-transparent hover:scale-105'"
                                    :style="{ background: theme.bg }">
                                    <span class="w-2 h-2 rounded-sm" :style="{ background: theme.accent }"></span>
                                </button>
                            </template>
                        </div>
                    </div>
                </div>

                {{-- Two cards side by side --}}
                <div class="overflow-x-auto">
                    <div class="flex gap-6 w-fit mx-auto pb-2">

                        {{-- ══ STUDENT FRONT CARD ══ --}}
                        <div class="flex flex-col items-center gap-2">
                            <span class="text-xs font-semibold uppercase tracking-widest text-gray-400">Front</span>
                            <div class="relative rounded-xl shadow-xl overflow-hidden"
                                 style="width:220px; height:139px;"
                                 :style="{ background: themes[studentTheme].bg }">

                                {{-- Top / bottom accent bars --}}
                                <div class="absolute top-0 left-0 right-0" style="height:2.5px;"
                                     :style="{ background: themes[studentTheme].accent }"></div>
                                <div class="absolute bottom-0 left-0 right-0" style="height:2.5px;"
                                     :style="{ background: themes[studentTheme].accent }"></div>

                                {{-- Right panel overlay --}}
                                <div class="absolute top-0 bottom-0" style="left:152px;right:0;background:rgba(0,0,0,0.18);"></div>
                                {{-- Vertical separator --}}
                                <div class="absolute top-0 bottom-0" style="left:152px;width:1.5px;"
                                     :style="{ background: themes[studentTheme].accent }"></div>

                                {{-- School logo circle --}}
                                <div class="absolute" style="top:10px;left:12px;width:22px;height:22px;border-radius:50%;overflow:hidden;background:rgba(255,255,255,0.10);text-align:center;"
                                     :style="{ border: '1.5px solid ' + themes[studentTheme].accent }">
                                    @if($schoolLogoUrl)
                                        <img src="{{ $schoolLogoUrl }}" style="width:100%;height:100%;object-fit:contain;">
                                    @else
                                        <span style="font-size:8px;font-weight:bold;line-height:22px;"
                                              :style="{ color: themes[studentTheme].accent }">{{ $schoolInitials }}</span>
                                    @endif
                                </div>

                                {{-- School name --}}
                                <div class="absolute" style="top:11px;left:43px;right:72px;font-size:4.5px;font-weight:bold;color:white;text-transform:uppercase;letter-spacing:0.3px;line-height:1.3;overflow:hidden;">{{ $school->name }}</div>
                                {{-- Tagline --}}
                                @if($school->address)
                                <div class="absolute" style="top:30px;left:43px;right:72px;font-size:2.5px;color:rgba(255,255,255,0.5);line-height:1.3;overflow:hidden;">{{ Str::limit($school->address, 42) }}</div>
                                @endif

                                {{-- Top divider --}}
                                <div class="absolute" style="top:38px;left:12px;right:72px;height:0.5px;background:rgba(255,255,255,0.15);"></div>

                                {{-- Content flow wrapper: fields stack naturally below the name --}}
                                <div class="absolute" style="top:42px;left:12px;right:72px;overflow:hidden;height:92px;">

                                    {{-- "Student Identification Card" label --}}
                                    <div style="font-size:3px;font-weight:bold;text-transform:uppercase;letter-spacing:0.8px;margin-bottom:2px;"
                                         :style="{ color: themes[studentTheme].accent }">Student Identification Card</div>

                                    {{-- Full name — no fixed height; wraps for long names --}}
                                    <div style="font-size:6.5px;font-weight:bold;color:white;line-height:1.2;margin-bottom:3px;"
                                         x-text="studentSelected ? studentSelected.full_name : 'Student Name'"></div>

                                    {{-- Student ID --}}
                                    <div style="margin-bottom:3px;">
                                        <div style="font-size:2.5px;color:rgba(255,255,255,0.42);text-transform:uppercase;letter-spacing:0.6px;">Student ID</div>
                                        <div style="font-size:5px;font-weight:bold;color:white;font-family:monospace;"
                                             x-text="studentSelected ? (studentSelected.student_id_number || '—') : '—'"></div>
                                    </div>

                                    {{-- Programme --}}
                                    <div style="margin-bottom:3px;">
                                        <div style="font-size:2.5px;color:rgba(255,255,255,0.42);text-transform:uppercase;letter-spacing:0.6px;">Programme</div>
                                        <div style="font-size:4.5px;font-weight:bold;color:white;overflow:hidden;"
                                             x-text="studentSelected ? (studentSelected.program || '—') : '—'"></div>
                                    </div>

                                    {{-- House --}}
                                    <div style="margin-bottom:3px;">
                                        <div style="font-size:2.5px;color:rgba(255,255,255,0.42);text-transform:uppercase;letter-spacing:0.6px;">House</div>
                                        <div style="font-size:4.5px;font-weight:bold;color:white;"
                                             x-text="studentSelected ? (studentSelected.house || '—') : '—'"></div>
                                    </div>

                                    {{-- Academic Year + Validity --}}
                                    <div style="margin-bottom:3px;">
                                        <div style="font-size:2.5px;color:rgba(255,255,255,0.42);text-transform:uppercase;letter-spacing:0.6px;">Academic Year</div>
                                        <div style="font-size:4.5px;font-weight:bold;color:white;">{{ $activeYearLabel ?? '—' }}</div>
                                        <div style="font-size:3px;color:rgba(255,255,255,0.55);margin-top:0.5px;">Valid until <span x-text="studentSelected ? (studentSelected.expiry_date || '—') : '—'"></span></div>
                                    </div>

                                    {{-- Status --}}
                                    <div>
                                        <div style="font-size:2.5px;color:rgba(255,255,255,0.42);text-transform:uppercase;letter-spacing:0.6px;">Status</div>
                                        <div style="font-size:4.5px;font-weight:bold;color:white;"
                                             x-text="studentSelected ? (studentSelected.status || 'Active') : '—'"></div>
                                    </div>

                                </div>{{-- /content-wrap --}}

                                {{-- Right panel: circular passport photo --}}
                                <div class="absolute" style="top:38px;right:11px;width:46px;height:46px;border-radius:50%;overflow:hidden;background:rgba(255,255,255,0.10);"
                                     :style="{ border: '2.5px solid ' + themes[studentTheme].accent }">
                                    <img x-show="studentSelected && studentSelected.photo_url"
                                         :src="studentSelected ? studentSelected.photo_url : ''"
                                         style="width:100%;height:100%;object-fit:cover;object-position:center 15%;border-radius:50%;">
                                    <span x-show="!studentSelected || !studentSelected.photo_url"
                                          style="display:block;font-size:18px;color:rgba(255,255,255,0.25);line-height:46px;text-align:center;">&#128100;</span>
                                </div>
                            </div>
                        </div>

                        {{-- ══ STUDENT BACK CARD ══ --}}
                        <div class="flex flex-col items-center gap-2">
                            <span class="text-xs font-semibold uppercase tracking-widest text-gray-400">Back</span>
                            <div class="relative rounded-xl shadow-xl overflow-hidden" style="width:220px;height:139px;background:#f8fafc;">

                                {{-- Top bar --}}
                                <div class="absolute top-0 left-0 right-0" style="height:25px;"
                                     :style="{ background: themes[studentTheme].bg }"></div>
                                {{-- Bottom accent --}}
                                <div class="absolute bottom-0 left-0 right-0" style="height:3px;"
                                     :style="{ background: themes[studentTheme].accent }"></div>

                                {{-- Logo + school name --}}
                                <div class="absolute" style="top:4px;left:7px;width:17px;height:17px;border-radius:50%;overflow:hidden;background:rgba(255,255,255,0.18);"
                                     :style="{ border: '1.5px solid ' + themes[studentTheme].accent }">
                                    @if($schoolLogoUrl)<img src="{{ $schoolLogoUrl }}" style="width:100%;height:100%;object-fit:contain;">@endif
                                </div>
                                <div class="absolute" style="top:6px;left:32px;right:44px;font-size:4px;font-weight:bold;color:rgba(255,255,255,0.95);text-transform:uppercase;letter-spacing:0.3px;line-height:1.25;overflow:hidden;">{{ $school->name }}</div>

                                {{-- Student ID badge --}}
                                <div class="absolute" style="top:7px;right:6px;font-size:3.5px;font-weight:bold;padding:1px 4px;border-radius:2px;text-transform:uppercase;"
                                     :style="{ background: themes[studentTheme].accent, color: themes[studentTheme].bg }">Student ID</div>

                                {{-- QR code (enlarged) --}}
                                <div class="absolute" style="top:30px;right:7px;width:58px;height:58px;background:white;border:0.5px solid #e5e7eb;border-radius:2px;padding:3px;">
                                    <svg viewBox="0 0 10 10" style="width:100%;height:100%;">
                                        <rect x="0.5" y="0.5" width="3.5" height="3.5" rx="0.4" fill="#1f2937"/><rect x="1" y="1" width="2.5" height="2.5" rx="0.2" fill="white"/><rect x="1.4" y="1.4" width="1.5" height="1.5" fill="#1f2937"/>
                                        <rect x="6" y="0.5" width="3.5" height="3.5" rx="0.4" fill="#1f2937"/><rect x="6.5" y="1" width="2.5" height="2.5" rx="0.2" fill="white"/><rect x="6.9" y="1.4" width="1.5" height="1.5" fill="#1f2937"/>
                                        <rect x="0.5" y="6" width="3.5" height="3.5" rx="0.4" fill="#1f2937"/><rect x="1" y="6.5" width="2.5" height="2.5" rx="0.2" fill="white"/><rect x="1.4" y="6.9" width="1.5" height="1.5" fill="#1f2937"/>
                                        <rect x="5" y="5" width="1.2" height="1.2" fill="#1f2937"/><rect x="7" y="5" width="1.2" height="1.2" fill="#1f2937"/><rect x="5" y="7" width="1.2" height="1.2" fill="#1f2937"/>
                                        <rect x="8.3" y="5" width="1.2" height="1.2" fill="#1f2937"/><rect x="7" y="8.3" width="1.2" height="1.2" fill="#1f2937"/><rect x="8.3" y="7" width="1.2" height="1.2" fill="#1f2937"/><rect x="8.3" y="8.3" width="1.2" height="1.2" fill="#1f2937"/>
                                    </svg>
                                </div>
                                <div class="absolute" style="top:90px;right:7px;width:58px;font-size:3px;color:#9ca3af;text-align:center;">Scan to verify</div>

                                {{-- Info block --}}
                                <div class="absolute" style="top:29px;left:7px;right:72px;">
                                    <div style="background:#fff7ed;border-radius:2px;padding:2px 4px;margin-bottom:3px;"
                                         :style="{ borderLeft: '2px solid ' + themes[studentTheme].accent }">
                                        <div style="font-size:3px;font-weight:bold;color:#92400e;text-transform:uppercase;letter-spacing:0.3px;margin-bottom:1px;">If Found, Return To:</div>
                                        <div style="font-size:3.5px;color:#78350f;line-height:1.4;">{{ $school->name }}@if($school->address)<br>{{ Str::limit($school->address, 30) }}@endif</div>
                                    </div>
                                    @if($school->phone)
                                    <div style="font-size:3.5px;color:#374151;margin-bottom:1px;"><span style="font-weight:bold;" :style="{ color: themes[studentTheme].bg }">Tel: </span>{{ $school->phone }}</div>
                                    @endif
                                    @if($school->email)
                                    <div style="font-size:3.5px;color:#374151;"><span style="font-weight:bold;" :style="{ color: themes[studentTheme].bg }">Email: </span>{{ Str::limit($school->email, 20) }}</div>
                                    @endif
                                </div>

                                {{-- Signature block --}}
                                <div class="absolute" style="bottom:17px;left:7px;width:82px;">
                                    @if($school->signaturePath && file_exists($school->signaturePath))
                                    <img src="{{ asset('storage/' . ($school->head_signature ?? $school->headmaster_signature)) }}"
                                         style="display:block;max-width:70px;max-height:18px;margin-bottom:1px;object-fit:contain;">
                                    @endif
                                    <div style="width:70px;height:0.5px;background:#374151;margin-bottom:1.5px;"></div>
                                    <div style="font-size:3px;color:#6b7280;text-transform:uppercase;letter-spacing:0.5px;">Head of School</div>
                                    @if($school->headmaster_name)
                                    <div style="font-size:3.5px;font-weight:bold;color:#374151;margin-top:0.5px;">{{ $school->headmaster_name }}</div>
                                    @endif
                                </div>

                                {{-- Footer --}}
                                <div class="absolute" style="bottom:9px;left:7px;right:72px;border-top:0.5px solid #e5e7eb;padding-top:2px;">
                                    <span style="font-size:3px;color:#9ca3af;font-family:monospace;">S/N: ...</span>
                                    @if($activeYearLabel)<span style="float:right;font-size:3px;color:#6b7280;">{{ $activeYearLabel }}</span>@endif
                                </div>
                            </div>
                        </div>

                    </div>{{-- end flex cards --}}
                </div>{{-- end overflow-x-auto --}}

                {{-- Generate button --}}
                <div class="mt-5 flex items-center gap-3 flex-wrap">
                    <button type="button" @click="generateStudent()"
                        :disabled="!studentSelected"
                        :class="studentSelected ? 'btn-primary' : 'btn-primary opacity-40 cursor-not-allowed'"
                        class="flex items-center gap-2">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                        Generate &amp; Download PDF
                    </button>
                    <span x-show="!studentSelected" class="text-xs text-gray-400">← Select a student above</span>
                    <span x-show="studentSelected" x-cloak class="text-xs text-gray-500 dark:text-gray-400">
                        Using <strong x-text="themes[studentTheme].name"></strong> theme
                    </span>
                </div>
            </div>

            {{-- ══ BULK GENERATION ══ --}}
            <div class="border-t border-gray-200 dark:border-gray-700 pt-6">

                {{-- Section header --}}
                <div class="flex items-start gap-4 mb-6">
                    <div class="w-11 h-11 rounded-xl bg-gradient-to-br from-violet-500 to-indigo-600 flex items-center justify-center flex-shrink-0 shadow-lg shadow-indigo-200 dark:shadow-indigo-900/40">
                        <svg class="w-5 h-5 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
                    </div>
                    <div>
                        <h3 class="text-base font-semibold text-gray-900 dark:text-white">Batch ID Card Generation</h3>
                        <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">Generate ID cards for multiple students at once. Apply filters, queue the job in the background, then download the ZIP when ready.</p>
                    </div>
                </div>

                <form @submit.prevent="submitBulk('student')" class="space-y-5">

                    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">

                        {{-- ── Filter Panel ── --}}
                        {{-- ── Filter Panel ── --}}
                        <div class="lg:col-span-2 rounded-2xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 divide-y divide-gray-100 dark:divide-gray-800">
                            <div class="px-5 py-4">
                                <p class="text-xs font-semibold uppercase tracking-wider text-gray-400 dark:text-gray-500 mb-4">Filters <span class="normal-case font-normal text-gray-400">(leave blank to include all)</span></p>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-xs font-medium text-gray-600 dark:text-gray-400 mb-1.5">Programme</label>
                                        <select name="program_id" class="form-input w-full"
                                                x-model="bulkStudentProgramId"
                                                @change="onProgramChange()">
                                            <option value="">All Programmes</option>
                                            @foreach($programs as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block text-xs font-medium text-gray-600 dark:text-gray-400 mb-1.5">Academic Year</label>
                                        <select name="academic_year_id" class="form-input w-full"
                                                x-model="bulkStudentAcademicYearId"
                                                @change="scheduleCountFetch()">
                                            <option value="">All Years</option>
                                            @foreach($academicYears as $ay)<option value="{{ $ay->id }}" @if($ay->is_active) selected @endif>{{ $ay->name }}</option>@endforeach
                                        </select>
                                    </div>
                                </div>
                            </div>
                            <div class="px-5 py-4">
                                <div class="flex items-center justify-between mb-3">
                                    <div class="flex items-center gap-2">
                                        <label class="text-xs font-medium text-gray-600 dark:text-gray-400">Classes</label>
                                        <span x-show="bulkStudentProgramId" x-cloak
                                              class="inline-flex items-center gap-1 text-xs text-indigo-600 dark:text-indigo-400 bg-indigo-50 dark:bg-indigo-900/30 px-2 py-0.5 rounded-full font-medium">
                                            <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2a1 1 0 01-.293.707L13 13.414V19a1 1 0 01-.553.894l-4 2A1 1 0 017 21v-7.586L3.293 6.707A1 1 0 013 6V4z"/></svg>
                                            Filtered by programme
                                        </span>
                                    </div>
                                    <div class="flex items-center gap-3">
                                        <span x-show="bulkStudentClassIds.length > 0" x-cloak
                                              class="text-xs text-indigo-600 dark:text-indigo-400 font-medium cursor-pointer hover:underline"
                                              @click="bulkStudentClassIds = []; scheduleCountFetch()">Clear</span>
                                        <span x-show="bulkStudentClassIds.length === 0" class="text-xs text-gray-400">All included</span>
                                    </div>
                                </div>

                                {{-- Class chips — rendered via Alpine from allClasses so filtering is reactive --}}
                                <div class="flex flex-wrap gap-2">
                                    <template x-for="cls in filteredClasses()" :key="cls.id">
                                        <button type="button" @click="toggleClass(cls.id)"
                                            :class="bulkStudentClassIds.includes(cls.id)
                                                ? 'bg-indigo-600 text-white border-indigo-600 shadow-sm shadow-indigo-200 dark:shadow-indigo-900/30'
                                                : 'bg-white dark:bg-gray-800 text-gray-600 dark:text-gray-300 border-gray-200 dark:border-gray-600 hover:border-indigo-400 dark:hover:border-indigo-500'"
                                            class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-medium border rounded-lg transition-all duration-150">
                                            <span x-show="bulkStudentClassIds.includes(cls.id)" class="w-1.5 h-1.5 rounded-full bg-white/80"></span>
                                            <span x-text="cls.name"></span>
                                        </button>
                                    </template>
                                    <span x-show="filteredClasses().length === 0" class="text-xs text-gray-400 italic py-1">No classes found for the selected programme.</span>
                                </div>

                                <div x-show="bulkStudentClassIds.length > 0" x-cloak class="mt-3 flex items-center gap-1.5">
                                    <svg class="w-3.5 h-3.5 text-indigo-500" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                                    <span class="text-xs text-indigo-600 dark:text-indigo-400 font-medium">
                                        <span x-text="bulkStudentClassIds.length"></span> class<span x-show="bulkStudentClassIds.length !== 1">es</span> selected
                                    </span>
                                </div>
                            </div>
                        </div>

                        {{-- ── Action Panel ── --}}
                        <div class="flex flex-col gap-4">
                            {{-- Bulk theme picker --}}
                            <div class="rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 px-4 py-3">
                                <p class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide mb-2">Card Theme</p>
                                <div class="flex gap-1.5 flex-wrap">
                                    <template x-for="(theme, idx) in themes" :key="idx">
                                        <button type="button" @click="bulkStudentTheme = idx" :title="theme.name"
                                            class="w-6 h-6 rounded-md border-2 transition-all flex items-center justify-center"
                                            :class="bulkStudentTheme===idx ? 'border-gray-800 dark:border-white scale-110 shadow' : 'border-transparent hover:scale-105'"
                                            :style="{ background: theme.bg }">
                                            <span class="w-1.5 h-1.5 rounded-sm" :style="{ background: theme.accent }"></span>
                                        </button>
                                    </template>
                                </div>
                                <p class="text-xs text-gray-400 dark:text-gray-500 mt-1.5" x-text="themes[bulkStudentTheme].name"></p>
                            </div>

                            {{-- Bulk mini card preview — updates reactively as theme changes --}}
                            <div>
                                <p class="text-xs font-medium text-gray-400 dark:text-gray-500 text-center mb-1.5">Card Preview</p>
                                <div class="rounded-xl overflow-hidden shadow-lg mx-auto" style="width:143px;height:90px;">
                                    <div class="relative overflow-hidden" style="width:220px;height:139px;transform:scale(0.65);transform-origin:top left;"
                                         :style="{ background: themes[bulkStudentTheme].bg }">
                                        <div class="absolute top-0 left-0 right-0" style="height:2.5px;" :style="{ background: themes[bulkStudentTheme].accent }"></div>
                                        <div class="absolute bottom-0 left-0 right-0" style="height:2.5px;" :style="{ background: themes[bulkStudentTheme].accent }"></div>
                                        <div class="absolute top-0 bottom-0" style="left:152px;right:0;background:rgba(0,0,0,0.18);"></div>
                                        <div class="absolute top-0 bottom-0" style="left:152px;width:1.5px;" :style="{ background: themes[bulkStudentTheme].accent }"></div>
                                        <div class="absolute" style="top:10px;left:12px;width:22px;height:22px;border-radius:50%;overflow:hidden;background:rgba(255,255,255,0.10);text-align:center;"
                                             :style="{ border: '1.5px solid ' + themes[bulkStudentTheme].accent }">
                                            @if($schoolLogoUrl)<img src="{{ $schoolLogoUrl }}" style="width:100%;height:100%;object-fit:contain;">@else<span style="font-size:8px;font-weight:bold;line-height:22px;" :style="{ color: themes[bulkStudentTheme].accent }">{{ $schoolInitials }}</span>@endif
                                        </div>
                                        <div class="absolute" style="top:11px;left:43px;right:72px;font-size:4.5px;font-weight:bold;color:white;text-transform:uppercase;letter-spacing:0.3px;line-height:1.3;overflow:hidden;">{{ $school->name }}</div>
                                        <div class="absolute" style="top:38px;left:12px;right:72px;height:0.5px;background:rgba(255,255,255,0.15);"></div>
                                        <div class="absolute" style="top:42px;left:12px;right:72px;overflow:hidden;height:90px;">
                                            <div style="font-size:3px;font-weight:bold;text-transform:uppercase;letter-spacing:0.8px;margin-bottom:2px;" :style="{ color: themes[bulkStudentTheme].accent }">Student Identification Card</div>
                                            <div style="font-size:6.5px;font-weight:bold;color:white;line-height:1.2;margin-bottom:3px;">Student Name</div>
                                            <div style="margin-bottom:3px;">
                                                <div style="font-size:2.5px;color:rgba(255,255,255,0.42);text-transform:uppercase;letter-spacing:0.6px;">Student ID</div>
                                                <div style="font-size:5px;font-weight:bold;color:white;font-family:monospace;">XXXXXXXXXX</div>
                                            </div>
                                            <div>
                                                <div style="font-size:2.5px;color:rgba(255,255,255,0.42);text-transform:uppercase;letter-spacing:0.6px;">Programme</div>
                                                <div style="font-size:4.5px;font-weight:bold;color:white;overflow:hidden;">{{ $programs->first()?->name ?? 'Programme' }}</div>
                                            </div>
                                        </div>
                                        <div class="absolute" style="top:38px;right:11px;width:46px;height:46px;border-radius:50%;overflow:hidden;background:rgba(255,255,255,0.10);" :style="{ border: '2.5px solid ' + themes[bulkStudentTheme].accent }">
                                            <span style="display:block;font-size:18px;color:rgba(255,255,255,0.25);line-height:46px;text-align:center;">&#128100;</span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            {{-- Live count card --}}
                            <div class="rounded-2xl border border-dashed border-gray-300 dark:border-gray-600 bg-gradient-to-br from-gray-50 to-white dark:from-gray-800/60 dark:to-gray-800/30 p-5 text-center flex-1 flex flex-col items-center justify-center">
                                <div class="w-10 h-10 rounded-full bg-indigo-100 dark:bg-indigo-900/40 flex items-center justify-center mb-3">
                                    <svg x-show="!bulkStudentCountLoading" class="w-5 h-5 text-indigo-600 dark:text-indigo-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                    <svg x-show="bulkStudentCountLoading" x-cloak class="w-5 h-5 text-indigo-500 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/></svg>
                                </div>
                                {{-- Count number --}}
                                <div x-show="!bulkStudentCountLoading" class="text-3xl font-extrabold text-gray-900 dark:text-white tabular-nums"
                                     x-text="bulkStudentCount !== null ? bulkStudentCount.toLocaleString() : '—'"></div>
                                <div x-show="bulkStudentCountLoading" x-cloak class="h-9 w-16 bg-gray-200 dark:bg-gray-700 rounded-lg animate-pulse mx-auto"></div>
                                {{-- Label changes based on whether filters are active --}}
                                <div class="text-xs text-gray-500 dark:text-gray-400 mt-1.5">
                                    <span x-show="!bulkStudentProgramId && !bulkStudentClassIds.length">admitted students (all)</span>
                                    <span x-show="bulkStudentProgramId || bulkStudentClassIds.length" x-cloak class="text-indigo-600 dark:text-indigo-400 font-medium">students match filters</span>
                                </div>
                                {{-- Zero-count warning --}}
                                <div x-show="bulkStudentCount === 0 && !bulkStudentCountLoading" x-cloak class="mt-2 text-xs text-amber-600 dark:text-amber-400 font-medium">
                                    No students match — adjust filters
                                </div>
                            </div>

                            <button type="submit"
                                :disabled="bulkStudentCount === 0"
                                :class="bulkStudentCount === 0 ? 'opacity-40 cursor-not-allowed' : 'hover:from-violet-700 hover:to-indigo-700 active:scale-[.98]'"
                                class="w-full flex items-center justify-center gap-2 px-5 py-3.5 rounded-xl font-semibold text-sm text-white bg-gradient-to-r from-violet-600 to-indigo-600 shadow-lg shadow-indigo-200 dark:shadow-indigo-900/40 transition-all duration-150">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                                Queue Batch Generation
                            </button>
                            <p class="text-xs text-gray-400 dark:text-gray-500 text-center leading-relaxed">Jobs run in the background. Return to this page to check progress and download the ZIP.</p>
                        </div>

                    </div>
                </form>

                {{-- ── Live Status Panel ── --}}
                <div class="mt-6 rounded-2xl border border-gray-200 dark:border-gray-700 overflow-hidden">

                    {{-- Panel header --}}
                    <div class="flex items-center justify-between px-5 py-3.5 bg-gray-50 dark:bg-gray-800/80 border-b border-gray-200 dark:border-gray-700">
                        <div class="flex items-center gap-2.5">
                            <svg class="w-4 h-4 text-gray-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                            <span class="text-sm font-semibold text-gray-800 dark:text-gray-200">Generation Status</span>
                            {{-- Status badge --}}
                            <span x-show="studentStatus.state==='running'" x-cloak
                                  class="inline-flex items-center gap-1 text-xs font-semibold text-blue-700 dark:text-blue-300 bg-blue-100 dark:bg-blue-900/40 px-2 py-0.5 rounded-full">
                                <span class="w-1.5 h-1.5 rounded-full bg-blue-500 animate-pulse"></span> Running
                            </span>
                            <span x-show="studentStatus.state==='done'" x-cloak
                                  class="inline-flex items-center gap-1 text-xs font-semibold text-green-700 dark:text-green-300 bg-green-100 dark:bg-green-900/40 px-2 py-0.5 rounded-full">
                                <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg> Complete
                            </span>
                            <span x-show="studentStatus.state==='none'"
                                  class="inline-flex items-center gap-1 text-xs font-medium text-gray-500 bg-gray-200 dark:bg-gray-700 dark:text-gray-400 px-2 py-0.5 rounded-full">
                                Idle
                            </span>
                        </div>
                        <div class="flex items-center gap-3">
                            <button @click="pollStatus('student')" type="button"
                                    class="inline-flex items-center gap-1.5 text-xs text-gray-500 dark:text-gray-400 hover:text-gray-800 dark:hover:text-gray-100 transition-colors font-medium">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                                Refresh
                            </button>
                            <button x-show="studentStatus.state==='running'" x-cloak
                                    @click="cancelBulk('student')" type="button"
                                    :disabled="cancellingStudent"
                                    class="inline-flex items-center gap-1.5 text-xs font-medium text-red-500 dark:text-red-400 hover:text-red-700 dark:hover:text-red-300 transition-colors disabled:opacity-50">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                                <span x-text="cancellingStudent ? 'Cancelling…' : 'Cancel'"></span>
                            </button>
                        </div>
                    </div>

                    <div class="p-5">

                        {{-- Idle --}}
                        <div x-show="studentStatus.state==='none'" class="flex flex-col items-center justify-center py-10 text-center">
                            <div class="w-14 h-14 rounded-2xl bg-gray-100 dark:bg-gray-800 flex items-center justify-center mb-4">
                                <svg class="w-7 h-7 text-gray-300 dark:text-gray-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            </div>
                            <p class="text-sm font-medium text-gray-600 dark:text-gray-400">No batch job queued yet</p>
                            <p class="text-xs text-gray-400 dark:text-gray-500 mt-1 max-w-xs">Apply filters above and click <strong class="font-semibold">Queue Batch Generation</strong> to start a job.</p>
                        </div>

                        {{-- Running --}}
                        <div x-show="studentStatus.state==='running'" x-cloak class="space-y-5">
                            <div class="flex items-center justify-between gap-4">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-xl bg-blue-100 dark:bg-blue-900/30 flex items-center justify-center flex-shrink-0">
                                        <svg class="w-5 h-5 text-blue-600 dark:text-blue-400 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/></svg>
                                    </div>
                                    <div>
                                        <p class="text-sm font-semibold text-gray-900 dark:text-white">Generating ID cards…</p>
                                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                                            <span class="font-medium text-blue-600 dark:text-blue-400" x-text="studentStatus.count"></span>
                                            of <span x-text="studentStatus.total ?? '?'"></span> cards complete
                                        </p>
                                    </div>
                                </div>
                                <div class="text-right flex-shrink-0">
                                    <div class="text-2xl font-extrabold text-blue-600 dark:text-blue-400 tabular-nums leading-none"
                                         x-text="(studentStatus.total > 0 ? Math.round(studentStatus.count / studentStatus.total * 100) : 0) + '%'"></div>
                                    <div class="text-xs text-gray-400 mt-0.5">complete</div>
                                </div>
                            </div>
                            <div>
                                <div class="w-full bg-gray-200 dark:bg-gray-700 rounded-full h-2.5 overflow-hidden">
                                    <div class="h-2.5 rounded-full bg-gradient-to-r from-blue-500 to-indigo-500 transition-all duration-500"
                                         :style="{ width: (studentStatus.total > 0 ? Math.round(studentStatus.count / studentStatus.total * 100) : 5) + '%' }"></div>
                                </div>
                                <div class="flex justify-between mt-1.5">
                                    <span class="text-xs text-gray-400">0</span>
                                    <span class="text-xs text-gray-400" x-text="studentStatus.total ?? '?'"></span>
                                </div>
                            </div>
                            <div class="rounded-lg bg-blue-50 dark:bg-blue-900/20 border border-blue-100 dark:border-blue-800/50 px-4 py-2.5 flex items-center gap-2">
                                <svg class="w-3.5 h-3.5 text-blue-500 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"/></svg>
                                <p class="text-xs text-blue-700 dark:text-blue-300">This page auto-refreshes every 2 seconds. You can safely navigate away and return to check progress.</p>
                            </div>
                            {{-- Queue-worker warning: shown when job is running but no progress after 25 s --}}
                            <div x-show="isStuck(studentStatus)" x-cloak
                                 class="rounded-lg bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-700 p-4">
                                <div class="flex items-start gap-3">
                                    <svg class="w-5 h-5 text-amber-500 flex-shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                                    <div class="flex-1">
                                        <p class="text-sm font-semibold text-amber-800 dark:text-amber-200">Queue worker not running</p>
                                        <p class="text-xs text-amber-700 dark:text-amber-300 mt-1">The job is queued but no worker is processing it. Open a terminal in your project root and run:</p>
                                        <code class="mt-2 block text-xs bg-amber-100 dark:bg-amber-900/40 text-amber-900 dark:text-amber-100 px-3 py-2 rounded font-mono select-all">php artisan queue:work --queue=reports,default</code>
                                        <button @click="cancelBulk('student')" type="button" :disabled="cancellingStudent"
                                                class="mt-3 inline-flex items-center gap-1.5 text-xs font-semibold text-red-600 dark:text-red-400 bg-red-50 dark:bg-red-900/30 border border-red-200 dark:border-red-700 px-3 py-1.5 rounded-lg hover:bg-red-100 dark:hover:bg-red-900/50 transition-colors disabled:opacity-50">
                                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                                            <span x-text="cancellingStudent ? 'Cancelling…' : 'Cancel & Reset Job'"></span>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Done --}}
                        <div x-show="studentStatus.state==='done'" x-cloak>
                            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-5">
                                <div class="flex items-center gap-4">
                                    <div class="w-12 h-12 rounded-2xl bg-green-100 dark:bg-green-900/30 flex items-center justify-center flex-shrink-0">
                                        <svg class="w-6 h-6 text-green-600 dark:text-green-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z"/></svg>
                                    </div>
                                    <div>
                                        <p class="text-base font-bold text-gray-900 dark:text-white">Batch Complete!</p>
                                        <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">
                                            <span class="font-semibold text-green-600 dark:text-green-400" x-text="studentStatus.count"></span> student ID cards generated successfully.
                                        </p>
                                    </div>
                                </div>
                                <div x-show="studentStatus.zip_ready" x-cloak class="flex-shrink-0">
                                    <a href="{{ route('admin.idcards.download') }}?type=student"
                                       class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl font-semibold text-sm text-white bg-gradient-to-r from-green-500 to-emerald-600 hover:from-green-600 hover:to-emerald-700 shadow-lg shadow-green-200 dark:shadow-green-900/40 transition-all duration-150 active:scale-[.98]">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                        Download ZIP
                                    </a>
                                </div>
                                <div x-show="!studentStatus.zip_ready" x-cloak class="text-xs text-amber-600 dark:text-amber-400 flex items-center gap-1.5">
                                    <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                                    ZIP file not ready yet
                                </div>
                            </div>
                            <div class="mt-4 w-full bg-green-100 dark:bg-green-900/20 rounded-full h-1.5">
                                <div class="h-1.5 rounded-full bg-green-500" style="width:100%"></div>
                            </div>
                        </div>

                    </div>
                </div>
            </div>{{-- /bulk --}}

        </div>{{-- /student tab --}}

        {{-- ════════════ STAFF TAB ════════════ --}}
        <div x-show="tab==='staff'" x-cloak class="p-6 space-y-6">

            {{-- Search --}}
            <div>
                <h3 class="text-sm font-semibold text-gray-800 dark:text-gray-200 mb-1">Find Staff Member</h3>
                <p class="text-xs text-gray-400 mb-3">Type a name or staff number to search, then select to load the card preview.</p>
                <div class="relative max-w-lg">
                    <div class="relative">
                        <input type="text" x-model="staffQuery" @input.debounce.300ms="searchStaff()"
                            @focus="if(staffResults.length) staffDropdownOpen=true" @click.away="staffDropdownOpen=false"
                            placeholder="Search by name or staff number…" class="form-input w-full pr-10">
                        <div class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none">
                            <svg x-show="!staffLoading" class="w-4 h-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                            <svg x-show="staffLoading" class="w-4 h-4 text-primary-500 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/></svg>
                        </div>
                    </div>
                    <div x-show="staffDropdownOpen" x-cloak class="absolute z-50 w-full mt-1 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-600 rounded-lg shadow-xl max-h-64 overflow-y-auto">
                        <template x-for="s in staffResults" :key="s.id">
                            <button type="button" @click="selectStaff(s)" class="w-full text-left px-4 py-2.5 hover:bg-gray-50 dark:hover:bg-gray-700 flex items-center gap-3 border-b border-gray-100 dark:border-gray-700 last:border-0">
                                <div class="w-8 h-8 rounded-full bg-green-100 dark:bg-green-900/40 flex items-center justify-center flex-shrink-0"><span class="text-xs font-bold text-green-600" x-text="s.full_name.charAt(0)"></span></div>
                                <div class="flex-1 min-w-0">
                                    <div class="text-sm font-medium text-gray-900 dark:text-white truncate" x-text="s.full_name"></div>
                                    <div class="text-xs text-gray-500"><span x-text="s.staff_number"></span><span x-show="s.department"> &bull; <span x-text="s.department"></span></span><span x-show="s.type"> &bull; <span x-text="s.type"></span></span></div>
                                </div>
                                <span x-show="!s.has_photo" class="text-xs bg-amber-100 text-amber-700 px-1.5 py-0.5 rounded flex-shrink-0">No photo</span>
                                <span x-show="s.has_photo" class="text-xs bg-green-100 text-green-700 px-1.5 py-0.5 rounded flex-shrink-0">Has photo</span>
                            </button>
                        </template>
                        <div x-show="staffResults.length===0 && staffQuery.length>=2 && !staffLoading" class="px-4 py-3 text-sm text-gray-400 text-center">No staff found.</div>
                    </div>
                </div>
                <div x-show="staffSelected && !staffSelected.has_photo" x-cloak class="flex items-start gap-2 p-3 rounded-lg bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-700 mt-3 max-w-lg">
                    <svg class="w-4 h-4 text-amber-600 mt-0.5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                    <p class="text-xs text-amber-700 dark:text-amber-300">No photo on file — card will use a placeholder.</p>
                </div>
            </div>

            {{-- STAFF CARD PREVIEW --}}
            <div class="rounded-2xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800/50 p-5">
                <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
                    <div>
                        <h3 class="text-sm font-semibold text-gray-800 dark:text-gray-200">Card Preview</h3>
                        <p class="text-xs text-gray-400 mt-0.5">Front &amp; back shown below. Choose a colour theme, then generate.</p>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="text-xs text-gray-500 dark:text-gray-400">Theme:</span>
                        <div class="flex gap-1.5 flex-wrap">
                            <template x-for="(theme, idx) in themes" :key="idx">
                                <button type="button" @click="staffTheme = idx" :title="theme.name"
                                    class="w-7 h-7 rounded-lg border-2 transition-all flex items-center justify-center"
                                    :class="staffTheme===idx ? 'border-gray-800 dark:border-white scale-110 shadow-md' : 'border-transparent hover:scale-105'"
                                    :style="{ background: theme.bg }">
                                    <span class="w-2 h-2 rounded-sm" :style="{ background: theme.accent }"></span>
                                </button>
                            </template>
                        </div>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <div class="flex gap-6 w-fit mx-auto pb-2">

                        {{-- ══ STAFF FRONT CARD ══ --}}
                        <div class="flex flex-col items-center gap-2">
                            <span class="text-xs font-semibold uppercase tracking-widest text-gray-400">Front</span>
                            <div class="relative rounded-xl shadow-xl overflow-hidden"
                                 style="width:220px; height:139px;"
                                 :style="{ background: themes[staffTheme].bg }">

                                {{-- Top / bottom accent bars --}}
                                <div class="absolute top-0 left-0 right-0" style="height:2.5px;"
                                     :style="{ background: themes[staffTheme].accent }"></div>
                                <div class="absolute bottom-0 left-0 right-0" style="height:2.5px;"
                                     :style="{ background: themes[staffTheme].accent }"></div>

                                {{-- Right panel overlay --}}
                                <div class="absolute top-0 bottom-0" style="left:152px;right:0;background:rgba(0,0,0,0.18);"></div>
                                {{-- Vertical separator --}}
                                <div class="absolute top-0 bottom-0" style="left:152px;width:1.5px;"
                                     :style="{ background: themes[staffTheme].accent }"></div>

                                {{-- School logo circle --}}
                                <div class="absolute" style="top:10px;left:12px;width:22px;height:22px;border-radius:50%;overflow:hidden;background:rgba(255,255,255,0.10);text-align:center;"
                                     :style="{ border: '1.5px solid ' + themes[staffTheme].accent }">
                                    @if($schoolLogoUrl)
                                        <img src="{{ $schoolLogoUrl }}" style="width:100%;height:100%;object-fit:contain;">
                                    @else
                                        <span style="font-size:8px;font-weight:bold;line-height:22px;"
                                              :style="{ color: themes[staffTheme].accent }">{{ $schoolInitials }}</span>
                                    @endif
                                </div>

                                {{-- School name --}}
                                <div class="absolute" style="top:11px;left:43px;right:72px;font-size:4.5px;font-weight:bold;color:white;text-transform:uppercase;letter-spacing:0.3px;line-height:1.3;overflow:hidden;">{{ $school->name }}</div>
                                @if($school->address)
                                <div class="absolute" style="top:30px;left:43px;right:72px;font-size:2.5px;color:rgba(255,255,255,0.5);line-height:1.3;overflow:hidden;">{{ Str::limit($school->address, 42) }}</div>
                                @endif

                                {{-- Top divider --}}
                                <div class="absolute" style="top:38px;left:12px;right:72px;height:0.5px;background:rgba(255,255,255,0.15);"></div>

                                {{-- Flow content wrapper — mirrors PDF layout --}}
                                <div class="absolute" style="top:41px;left:12px;right:72px;overflow:hidden;height:92px;">

                                    {{-- "STAFF IDENTIFICATION CARD" label --}}
                                    <div style="font-size:3px;font-weight:bold;text-transform:uppercase;letter-spacing:0.8px;margin-bottom:2px;"
                                         :style="{ color: themes[staffTheme].accent }">Staff Identification Card</div>

                                    {{-- Name --}}
                                    <div style="font-size:6.5px;font-weight:bold;color:white;line-height:1.2;margin-bottom:3px;"
                                         x-text="staffSelected ? staffSelected.full_name : 'Staff Name'"></div>

                                    {{-- Staff ID --}}
                                    <div style="margin-bottom:3px;">
                                        <div style="font-size:2.5px;color:rgba(255,255,255,0.42);text-transform:uppercase;letter-spacing:0.6px;">Staff ID</div>
                                        <div style="font-size:5px;font-weight:bold;color:white;font-family:monospace;"
                                             x-text="staffSelected ? (staffSelected.staff_number || '—') : '—'"></div>
                                    </div>

                                    {{-- Designation --}}
                                    <div style="margin-bottom:3px;">
                                        <div style="font-size:2.5px;color:rgba(255,255,255,0.42);text-transform:uppercase;letter-spacing:0.6px;">Designation</div>
                                        <div style="font-size:4.5px;font-weight:bold;color:white;overflow:hidden;"
                                             x-text="staffSelected ? (staffSelected.designation || '—') : '—'"></div>
                                    </div>

                                    {{-- Department --}}
                                    <div style="margin-bottom:3px;">
                                        <div style="font-size:2.5px;color:rgba(255,255,255,0.42);text-transform:uppercase;letter-spacing:0.6px;">Department</div>
                                        <div style="font-size:4.5px;font-weight:bold;color:white;overflow:hidden;"
                                             x-text="staffSelected ? (staffSelected.department || '—') : '—'"></div>
                                    </div>

                                    {{-- Subject --}}
                                    <div>
                                        <div style="font-size:2.5px;color:rgba(255,255,255,0.42);text-transform:uppercase;letter-spacing:0.6px;">Subject</div>
                                        <div style="font-size:4.5px;font-weight:bold;color:white;overflow:hidden;"
                                             x-text="staffSelected ? (staffSelected.subjects_list || '—') : '—'"></div>
                                        @if($activeYearLabel)
                                        <div style="font-size:3px;color:rgba(255,255,255,0.55);margin-top:0.5px;">Valid until {{ $activeYearLabel }}</div>
                                        @endif
                                    </div>

                                </div>{{-- /flow content wrapper --}}

                                {{-- Right panel: circular passport photo --}}
                                <div class="absolute" style="top:38px;right:11px;width:46px;height:46px;border-radius:50%;overflow:hidden;background:rgba(255,255,255,0.10);"
                                     :style="{ border: '2.5px solid ' + themes[staffTheme].accent }">
                                    <img x-show="staffSelected && staffSelected.photo_url"
                                         :src="staffSelected ? staffSelected.photo_url : ''"
                                         style="width:100%;height:100%;object-fit:cover;object-position:center 15%;border-radius:50%;">
                                    <span x-show="!staffSelected || !staffSelected.photo_url"
                                          style="display:block;font-size:18px;color:rgba(255,255,255,0.25);line-height:46px;text-align:center;">&#128100;</span>
                                </div>
                            </div>
                        </div>

                        {{-- ══ STAFF BACK CARD ══ --}}
                        <div class="flex flex-col items-center gap-2">
                            <span class="text-xs font-semibold uppercase tracking-widest text-gray-400">Back</span>
                            <div class="relative rounded-xl shadow-xl overflow-hidden" style="width:220px;height:139px;background:#f8fafc;">

                                {{-- Top bar --}}
                                <div class="absolute top-0 left-0 right-0" style="height:25px;"
                                     :style="{ background: themes[staffTheme].bg }"></div>
                                {{-- Bottom accent --}}
                                <div class="absolute bottom-0 left-0 right-0" style="height:3px;"
                                     :style="{ background: themes[staffTheme].accent }"></div>

                                {{-- Logo + school name --}}
                                <div class="absolute" style="top:4px;left:7px;width:17px;height:17px;border-radius:50%;overflow:hidden;background:rgba(255,255,255,0.18);"
                                     :style="{ border: '1.5px solid ' + themes[staffTheme].accent }">
                                    @if($schoolLogoUrl)<img src="{{ $schoolLogoUrl }}" style="width:100%;height:100%;object-fit:contain;">@endif
                                </div>
                                <div class="absolute" style="top:6px;left:32px;right:44px;font-size:4px;font-weight:bold;color:rgba(255,255,255,0.95);text-transform:uppercase;letter-spacing:0.3px;line-height:1.25;overflow:hidden;">{{ $school->name }}</div>
                                <div class="absolute" style="top:7px;right:6px;font-size:3.5px;font-weight:bold;padding:1px 4px;border-radius:2px;text-transform:uppercase;"
                                     :style="{ background: themes[staffTheme].accent, color: themes[staffTheme].bg }">Staff ID</div>

                                {{-- QR code (enlarged) --}}
                                <div class="absolute" style="top:30px;right:7px;width:58px;height:58px;background:white;border:0.5px solid #e5e7eb;border-radius:2px;padding:3px;">
                                    <svg viewBox="0 0 10 10" style="width:100%;height:100%;">
                                        <rect x="0.5" y="0.5" width="3.5" height="3.5" rx="0.4" fill="#1f2937"/><rect x="1" y="1" width="2.5" height="2.5" rx="0.2" fill="white"/><rect x="1.4" y="1.4" width="1.5" height="1.5" fill="#1f2937"/>
                                        <rect x="6" y="0.5" width="3.5" height="3.5" rx="0.4" fill="#1f2937"/><rect x="6.5" y="1" width="2.5" height="2.5" rx="0.2" fill="white"/><rect x="6.9" y="1.4" width="1.5" height="1.5" fill="#1f2937"/>
                                        <rect x="0.5" y="6" width="3.5" height="3.5" rx="0.4" fill="#1f2937"/><rect x="1" y="6.5" width="2.5" height="2.5" rx="0.2" fill="white"/><rect x="1.4" y="6.9" width="1.5" height="1.5" fill="#1f2937"/>
                                        <rect x="5" y="5" width="1.2" height="1.2" fill="#1f2937"/><rect x="7" y="5" width="1.2" height="1.2" fill="#1f2937"/><rect x="5" y="7" width="1.2" height="1.2" fill="#1f2937"/>
                                        <rect x="8.3" y="5" width="1.2" height="1.2" fill="#1f2937"/><rect x="7" y="8.3" width="1.2" height="1.2" fill="#1f2937"/><rect x="8.3" y="7" width="1.2" height="1.2" fill="#1f2937"/><rect x="8.3" y="8.3" width="1.2" height="1.2" fill="#1f2937"/>
                                    </svg>
                                </div>
                                <div class="absolute" style="top:90px;right:7px;width:58px;font-size:3px;color:#9ca3af;text-align:center;">Scan to verify</div>

                                {{-- Info block --}}
                                <div class="absolute" style="top:29px;left:7px;right:72px;">
                                    <div style="background:#fff7ed;border-radius:2px;padding:2px 4px;margin-bottom:3px;"
                                         :style="{ borderLeft: '2px solid ' + themes[staffTheme].accent }">
                                        <div style="font-size:3px;font-weight:bold;color:#92400e;text-transform:uppercase;letter-spacing:0.3px;margin-bottom:1px;">If Found, Return To:</div>
                                        <div style="font-size:3.5px;color:#78350f;line-height:1.4;">{{ $school->name }}@if($school->address)<br>{{ Str::limit($school->address, 30) }}@endif</div>
                                    </div>
                                    @if($school->phone)
                                    <div style="font-size:3.5px;color:#374151;margin-bottom:1px;"><span style="font-weight:bold;" :style="{ color: themes[staffTheme].bg }">Tel: </span>{{ $school->phone }}</div>
                                    @endif
                                    @if($school->email)
                                    <div style="font-size:3.5px;color:#374151;"><span style="font-weight:bold;" :style="{ color: themes[staffTheme].bg }">Email: </span>{{ Str::limit($school->email, 20) }}</div>
                                    @endif
                                </div>

                                {{-- Signature block --}}
                                <div class="absolute" style="bottom:17px;left:7px;width:82px;">
                                    @if($school->signaturePath && file_exists($school->signaturePath))
                                    <img src="{{ asset('storage/' . ($school->head_signature ?? $school->headmaster_signature)) }}"
                                         style="display:block;max-width:70px;max-height:18px;margin-bottom:1px;object-fit:contain;">
                                    @endif
                                    <div style="width:70px;height:0.5px;background:#374151;margin-bottom:1.5px;"></div>
                                    <div style="font-size:3px;color:#6b7280;text-transform:uppercase;letter-spacing:0.5px;">Head of School</div>
                                    @if($school->headmaster_name)
                                    <div style="font-size:3.5px;font-weight:bold;color:#374151;margin-top:0.5px;">{{ $school->headmaster_name }}</div>
                                    @endif
                                </div>

                                {{-- Footer --}}
                                <div class="absolute" style="bottom:9px;left:7px;right:72px;border-top:0.5px solid #e5e7eb;padding-top:2px;">
                                    <span style="font-size:3px;color:#9ca3af;font-family:monospace;">S/N: ...</span>
                                    @if($activeYearLabel)<span style="float:right;font-size:3px;color:#6b7280;">{{ $activeYearLabel }}</span>@endif
                                </div>
                            </div>
                        </div>

                    </div>
                </div>

                <div class="mt-5 flex items-center gap-3 flex-wrap">
                    <button type="button" @click="generateStaff()"
                        :disabled="!staffSelected"
                        :class="staffSelected ? 'btn-primary' : 'btn-primary opacity-40 cursor-not-allowed'"
                        class="flex items-center gap-2">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                        Generate &amp; Download PDF
                    </button>
                    <span x-show="!staffSelected" class="text-xs text-gray-400">← Select a staff member above</span>
                    <span x-show="staffSelected" x-cloak class="text-xs text-gray-500 dark:text-gray-400">Using <strong x-text="themes[staffTheme].name"></strong> theme</span>
                </div>
            </div>

            {{-- ══ BULK GENERATION ══ --}}
            <div class="border-t border-gray-200 dark:border-gray-700 pt-6">

                {{-- Section header --}}
                <div class="flex items-start gap-4 mb-6">
                    <div class="w-11 h-11 rounded-xl bg-gradient-to-br from-violet-500 to-indigo-600 flex items-center justify-center flex-shrink-0 shadow-lg shadow-indigo-200 dark:shadow-indigo-900/40">
                        <svg class="w-5 h-5 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
                    </div>
                    <div>
                        <h3 class="text-base font-semibold text-gray-900 dark:text-white">Batch ID Card Generation</h3>
                        <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">Generate ID cards for all staff members at once. Optionally filter by department, queue the job in the background, then download the ZIP when ready.</p>
                    </div>
                </div>

                <form @submit.prevent="submitBulk('staff')" class="space-y-5">

                    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">

                        {{-- ── Filter Panel ── --}}
                        <div class="lg:col-span-2 rounded-2xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 p-5">
                            <p class="text-xs font-semibold uppercase tracking-wider text-gray-400 dark:text-gray-500 mb-4">Filter <span class="normal-case font-normal text-gray-400">(leave blank to include all staff)</span></p>
                            <div class="max-w-sm">
                                <label class="block text-xs font-medium text-gray-600 dark:text-gray-400 mb-1.5">Department</label>
                                <select name="department_id" class="form-input w-full" x-model="bulkStaffDepartmentId">
                                    <option value="">All Departments</option>
                                    @foreach($departments as $d)<option value="{{ $d->id }}">{{ $d->name }}</option>@endforeach
                                </select>
                            </div>
                        </div>

                        {{-- ── Action Panel ── --}}
                        <div class="flex flex-col gap-4">
                            {{-- Bulk theme picker --}}
                            <div class="rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 px-4 py-3">
                                <p class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide mb-2">Card Theme</p>
                                <div class="flex gap-1.5 flex-wrap">
                                    <template x-for="(theme, idx) in themes" :key="idx">
                                        <button type="button" @click="bulkStaffTheme = idx" :title="theme.name"
                                            class="w-6 h-6 rounded-md border-2 transition-all flex items-center justify-center"
                                            :class="bulkStaffTheme===idx ? 'border-gray-800 dark:border-white scale-110 shadow' : 'border-transparent hover:scale-105'"
                                            :style="{ background: theme.bg }">
                                            <span class="w-1.5 h-1.5 rounded-sm" :style="{ background: theme.accent }"></span>
                                        </button>
                                    </template>
                                </div>
                                <p class="text-xs text-gray-400 dark:text-gray-500 mt-1.5" x-text="themes[bulkStaffTheme].name"></p>
                            </div>

                            {{-- Bulk mini card preview — updates reactively as theme changes --}}
                            <div>
                                <p class="text-xs font-medium text-gray-400 dark:text-gray-500 text-center mb-1.5">Card Preview</p>
                                <div class="rounded-xl overflow-hidden shadow-lg mx-auto" style="width:143px;height:90px;">
                                    <div class="relative overflow-hidden" style="width:220px;height:139px;transform:scale(0.65);transform-origin:top left;"
                                         :style="{ background: themes[bulkStaffTheme].bg }">
                                        <div class="absolute top-0 left-0 right-0" style="height:2.5px;" :style="{ background: themes[bulkStaffTheme].accent }"></div>
                                        <div class="absolute bottom-0 left-0 right-0" style="height:2.5px;" :style="{ background: themes[bulkStaffTheme].accent }"></div>
                                        <div class="absolute top-0 bottom-0" style="left:152px;right:0;background:rgba(0,0,0,0.18);"></div>
                                        <div class="absolute top-0 bottom-0" style="left:152px;width:1.5px;" :style="{ background: themes[bulkStaffTheme].accent }"></div>
                                        <div class="absolute" style="top:10px;left:12px;width:22px;height:22px;border-radius:50%;overflow:hidden;background:rgba(255,255,255,0.10);text-align:center;"
                                             :style="{ border: '1.5px solid ' + themes[bulkStaffTheme].accent }">
                                            @if($schoolLogoUrl)<img src="{{ $schoolLogoUrl }}" style="width:100%;height:100%;object-fit:contain;">@else<span style="font-size:8px;font-weight:bold;line-height:22px;" :style="{ color: themes[bulkStaffTheme].accent }">{{ $schoolInitials }}</span>@endif
                                        </div>
                                        <div class="absolute" style="top:11px;left:43px;right:72px;font-size:4.5px;font-weight:bold;color:white;text-transform:uppercase;letter-spacing:0.3px;line-height:1.3;overflow:hidden;">{{ $school->name }}</div>
                                        <div class="absolute" style="top:38px;left:12px;right:72px;height:0.5px;background:rgba(255,255,255,0.15);"></div>
                                        {{-- Flow content wrapper --}}
                                        <div class="absolute" style="top:41px;left:12px;right:72px;overflow:hidden;height:92px;">
                                            <div style="font-size:3px;font-weight:bold;text-transform:uppercase;letter-spacing:0.8px;margin-bottom:2px;" :style="{ color: themes[bulkStaffTheme].accent }">Staff Identification Card</div>
                                            <div style="font-size:6.5px;font-weight:bold;color:white;line-height:1.2;margin-bottom:3px;">Staff Name</div>
                                            <div style="margin-bottom:3px;">
                                                <div style="font-size:2.5px;color:rgba(255,255,255,0.42);text-transform:uppercase;letter-spacing:0.6px;">Staff ID</div>
                                                <div style="font-size:5px;font-weight:bold;color:white;font-family:monospace;">STAFF-XXXX</div>
                                            </div>
                                            <div style="margin-bottom:3px;">
                                                <div style="font-size:2.5px;color:rgba(255,255,255,0.42);text-transform:uppercase;letter-spacing:0.6px;">Designation</div>
                                                <div style="font-size:4.5px;font-weight:bold;color:white;">Teaching Staff</div>
                                            </div>
                                            <div style="margin-bottom:3px;">
                                                <div style="font-size:2.5px;color:rgba(255,255,255,0.42);text-transform:uppercase;letter-spacing:0.6px;">Department</div>
                                                <div style="font-size:4.5px;font-weight:bold;color:white;">Department Name</div>
                                            </div>
                                            <div>
                                                <div style="font-size:2.5px;color:rgba(255,255,255,0.42);text-transform:uppercase;letter-spacing:0.6px;">Subject</div>
                                                <div style="font-size:4.5px;font-weight:bold;color:white;">Subject Name</div>
                                            </div>
                                        </div>
                                        <div class="absolute" style="top:38px;right:11px;width:46px;height:46px;border-radius:50%;overflow:hidden;background:rgba(255,255,255,0.10);" :style="{ border: '2.5px solid ' + themes[bulkStaffTheme].accent }">
                                            <span style="display:block;font-size:18px;color:rgba(255,255,255,0.25);line-height:46px;text-align:center;">&#128100;</span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="rounded-2xl border border-dashed border-gray-300 dark:border-gray-600 bg-gradient-to-br from-gray-50 to-white dark:from-gray-800/60 dark:to-gray-800/30 p-5 text-center flex-1 flex flex-col items-center justify-center">
                                <div class="w-10 h-10 rounded-full bg-indigo-100 dark:bg-indigo-900/40 flex items-center justify-center mb-3">
                                    <svg class="w-5 h-5 text-indigo-600 dark:text-indigo-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                </div>
                                <div class="text-3xl font-extrabold text-gray-900 dark:text-white tabular-nums">{{ number_format($totalStaff) }}</div>
                                <div class="text-xs text-gray-500 dark:text-gray-400 mt-1">active staff total</div>
                            </div>
                            <button type="submit"
                                class="w-full flex items-center justify-center gap-2 px-5 py-3.5 rounded-xl font-semibold text-sm text-white bg-gradient-to-r from-violet-600 to-indigo-600 hover:from-violet-700 hover:to-indigo-700 shadow-lg shadow-indigo-200 dark:shadow-indigo-900/40 transition-all duration-150 active:scale-[.98]">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                                Queue Batch Generation
                            </button>
                            <p class="text-xs text-gray-400 dark:text-gray-500 text-center leading-relaxed">Jobs run in the background. Return to this page to check progress and download the ZIP.</p>
                        </div>

                    </div>
                </form>

                {{-- ── Live Status Panel ── --}}
                <div class="mt-6 rounded-2xl border border-gray-200 dark:border-gray-700 overflow-hidden">

                    <div class="flex items-center justify-between px-5 py-3.5 bg-gray-50 dark:bg-gray-800/80 border-b border-gray-200 dark:border-gray-700">
                        <div class="flex items-center gap-2.5">
                            <svg class="w-4 h-4 text-gray-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                            <span class="text-sm font-semibold text-gray-800 dark:text-gray-200">Generation Status</span>
                            <span x-show="staffStatus.state==='running'" x-cloak
                                  class="inline-flex items-center gap-1 text-xs font-semibold text-blue-700 dark:text-blue-300 bg-blue-100 dark:bg-blue-900/40 px-2 py-0.5 rounded-full">
                                <span class="w-1.5 h-1.5 rounded-full bg-blue-500 animate-pulse"></span> Running
                            </span>
                            <span x-show="staffStatus.state==='done'" x-cloak
                                  class="inline-flex items-center gap-1 text-xs font-semibold text-green-700 dark:text-green-300 bg-green-100 dark:bg-green-900/40 px-2 py-0.5 rounded-full">
                                <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg> Complete
                            </span>
                            <span x-show="staffStatus.state==='none'"
                                  class="inline-flex items-center gap-1 text-xs font-medium text-gray-500 bg-gray-200 dark:bg-gray-700 dark:text-gray-400 px-2 py-0.5 rounded-full">
                                Idle
                            </span>
                        </div>
                        <div class="flex items-center gap-3">
                            <button @click="pollStatus('staff')" type="button"
                                    class="inline-flex items-center gap-1.5 text-xs text-gray-500 dark:text-gray-400 hover:text-gray-800 dark:hover:text-gray-100 transition-colors font-medium">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                                Refresh
                            </button>
                            <button x-show="staffStatus.state==='running'" x-cloak
                                    @click="cancelBulk('staff')" type="button"
                                    :disabled="cancellingStaff"
                                    class="inline-flex items-center gap-1.5 text-xs font-medium text-red-500 dark:text-red-400 hover:text-red-700 dark:hover:text-red-300 transition-colors disabled:opacity-50">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                                <span x-text="cancellingStaff ? 'Cancelling…' : 'Cancel'"></span>
                            </button>
                        </div>
                    </div>

                    <div class="p-5">

                        {{-- Idle --}}
                        <div x-show="staffStatus.state==='none'" class="flex flex-col items-center justify-center py-10 text-center">
                            <div class="w-14 h-14 rounded-2xl bg-gray-100 dark:bg-gray-800 flex items-center justify-center mb-4">
                                <svg class="w-7 h-7 text-gray-300 dark:text-gray-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            </div>
                            <p class="text-sm font-medium text-gray-600 dark:text-gray-400">No batch job queued yet</p>
                            <p class="text-xs text-gray-400 dark:text-gray-500 mt-1 max-w-xs">Apply filters above and click <strong class="font-semibold">Queue Batch Generation</strong> to start a job.</p>
                        </div>

                        {{-- Running --}}
                        <div x-show="staffStatus.state==='running'" x-cloak class="space-y-5">
                            <div class="flex items-center justify-between gap-4">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-xl bg-blue-100 dark:bg-blue-900/30 flex items-center justify-center flex-shrink-0">
                                        <svg class="w-5 h-5 text-blue-600 dark:text-blue-400 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/></svg>
                                    </div>
                                    <div>
                                        <p class="text-sm font-semibold text-gray-900 dark:text-white">Generating ID cards…</p>
                                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                                            <span class="font-medium text-blue-600 dark:text-blue-400" x-text="staffStatus.count"></span>
                                            of <span x-text="staffStatus.total ?? '?'"></span> cards complete
                                        </p>
                                    </div>
                                </div>
                                <div class="text-right flex-shrink-0">
                                    <div class="text-2xl font-extrabold text-blue-600 dark:text-blue-400 tabular-nums leading-none"
                                         x-text="(staffStatus.total > 0 ? Math.round(staffStatus.count / staffStatus.total * 100) : 0) + '%'"></div>
                                    <div class="text-xs text-gray-400 mt-0.5">complete</div>
                                </div>
                            </div>
                            <div>
                                <div class="w-full bg-gray-200 dark:bg-gray-700 rounded-full h-2.5 overflow-hidden">
                                    <div class="h-2.5 rounded-full bg-gradient-to-r from-blue-500 to-indigo-500 transition-all duration-500"
                                         :style="{ width: (staffStatus.total > 0 ? Math.round(staffStatus.count / staffStatus.total * 100) : 5) + '%' }"></div>
                                </div>
                                <div class="flex justify-between mt-1.5">
                                    <span class="text-xs text-gray-400">0</span>
                                    <span class="text-xs text-gray-400" x-text="staffStatus.total ?? '?'"></span>
                                </div>
                            </div>
                            <div class="rounded-lg bg-blue-50 dark:bg-blue-900/20 border border-blue-100 dark:border-blue-800/50 px-4 py-2.5 flex items-center gap-2">
                                <svg class="w-3.5 h-3.5 text-blue-500 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"/></svg>
                                <p class="text-xs text-blue-700 dark:text-blue-300">This page auto-refreshes every 2 seconds. You can safely navigate away and return to check progress.</p>
                            </div>
                            {{-- Queue-worker warning: shown when job is running but no progress after 25 s --}}
                            <div x-show="isStuck(staffStatus)" x-cloak
                                 class="rounded-lg bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-700 p-4">
                                <div class="flex items-start gap-3">
                                    <svg class="w-5 h-5 text-amber-500 flex-shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                                    <div class="flex-1">
                                        <p class="text-sm font-semibold text-amber-800 dark:text-amber-200">Queue worker not running</p>
                                        <p class="text-xs text-amber-700 dark:text-amber-300 mt-1">The job is queued but no worker is processing it. Open a terminal in your project root and run:</p>
                                        <code class="mt-2 block text-xs bg-amber-100 dark:bg-amber-900/40 text-amber-900 dark:text-amber-100 px-3 py-2 rounded font-mono select-all">php artisan queue:work --queue=reports,default</code>
                                        <button @click="cancelBulk('staff')" type="button" :disabled="cancellingStaff"
                                                class="mt-3 inline-flex items-center gap-1.5 text-xs font-semibold text-red-600 dark:text-red-400 bg-red-50 dark:bg-red-900/30 border border-red-200 dark:border-red-700 px-3 py-1.5 rounded-lg hover:bg-red-100 dark:hover:bg-red-900/50 transition-colors disabled:opacity-50">
                                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                                            <span x-text="cancellingStaff ? 'Cancelling…' : 'Cancel & Reset Job'"></span>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Done --}}
                        <div x-show="staffStatus.state==='done'" x-cloak>
                            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-5">
                                <div class="flex items-center gap-4">
                                    <div class="w-12 h-12 rounded-2xl bg-green-100 dark:bg-green-900/30 flex items-center justify-center flex-shrink-0">
                                        <svg class="w-6 h-6 text-green-600 dark:text-green-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z"/></svg>
                                    </div>
                                    <div>
                                        <p class="text-base font-bold text-gray-900 dark:text-white">Batch Complete!</p>
                                        <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">
                                            <span class="font-semibold text-green-600 dark:text-green-400" x-text="staffStatus.count"></span> staff ID cards generated successfully.
                                        </p>
                                    </div>
                                </div>
                                <div x-show="staffStatus.zip_ready" x-cloak class="flex-shrink-0">
                                    <a href="{{ route('admin.idcards.download') }}?type=staff"
                                       class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl font-semibold text-sm text-white bg-gradient-to-r from-green-500 to-emerald-600 hover:from-green-600 hover:to-emerald-700 shadow-lg shadow-green-200 dark:shadow-green-900/40 transition-all duration-150 active:scale-[.98]">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                        Download ZIP
                                    </a>
                                </div>
                                <div x-show="!staffStatus.zip_ready" x-cloak class="text-xs text-amber-600 dark:text-amber-400 flex items-center gap-1.5">
                                    <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                                    ZIP file not ready yet
                                </div>
                            </div>
                            <div class="mt-4 w-full bg-green-100 dark:bg-green-900/20 rounded-full h-1.5">
                                <div class="h-1.5 rounded-full bg-green-500" style="width:100%"></div>
                            </div>
                        </div>

                    </div>
                </div>
            </div>{{-- /bulk --}}

        </div>{{-- /staff tab --}}
    </div>{{-- /card --}}
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('alpine:init', () => {
    const _d = JSON.parse(document.getElementById('idcard-data').textContent);

    Alpine.data('idCardPage', () => ({
        tab: 'student',

        /* ── colour palette (mirrors IdCardService) ── */
        themes: [
            { bg: '#1e3a8a', accent: '#f59e0b', label: '#ffffff', name: 'Navy · Gold' },
            { bg: '#065f46', accent: '#34d399', label: '#ffffff', name: 'Forest · Mint' },
            { bg: '#7c1d6f', accent: '#f0abfc', label: '#ffffff', name: 'Plum · Pink' },
            { bg: '#92400e', accent: '#fcd34d', label: '#ffffff', name: 'Amber · Sun' },
            { bg: '#1e40af', accent: '#60a5fa', label: '#ffffff', name: 'Blue · Sky' },
            { bg: '#991b1b', accent: '#fca5a5', label: '#ffffff', name: 'Red · Rose' },
            { bg: '#0f766e', accent: '#2dd4bf', label: '#ffffff', name: 'Teal · Cyan' },
            { bg: '#374151', accent: '#d1d5db', label: '#ffffff', name: 'Slate · Silver' },
            { bg: '#312e81', accent: '#a5f3fc', label: '#ffffff', name: 'Indigo · Aqua' },
            { bg: '#14532d', accent: '#86efac', label: '#ffffff', name: 'Emerald · Mint' },
            { bg: '#4a1942', accent: '#f9a8d4', label: '#ffffff', name: 'Maroon · Blush' },
            { bg: '#1c1917', accent: '#fb923c', label: '#ffffff', name: 'Charcoal · Flame' },
            { bg: '#0c4a6e', accent: '#fde68a', label: '#ffffff', name: 'Ocean · Gold' },
            { bg: '#701a75', accent: '#86efac', label: '#ffffff', name: 'Purple · Mint' },
            { bg: '#7f1d1d', accent: '#fcd34d', label: '#ffffff', name: 'Crimson · Gold' },
            { bg: '#134e4a', accent: '#fda4af', label: '#ffffff', name: 'Jade · Rose' },
        ],

        /* ── STUDENT ── */
        studentQuery: '', studentResults: [], studentLoading: false,
        studentSelected: null, studentDropdownOpen: false, studentTheme: 0,

        searchStudents() {
            if (this.studentQuery.length < 2) { this.studentResults = []; this.studentDropdownOpen = false; return; }
            this.studentLoading = true;
            fetch(_d.urls.searchStudents + '?q=' + encodeURIComponent(this.studentQuery), { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                .then(r => r.json())
                .then(data => { this.studentResults = data; this.studentDropdownOpen = data.length > 0; this.studentLoading = false; })
                .catch(() => { this.studentLoading = false; });
        },
        selectStudent(s) {
            this.studentSelected = s;
            this.studentQuery = s.full_name + ' (' + s.index_number + ')';
            this.studentDropdownOpen = false;
            this.studentTheme = s.program_id ? (s.program_id - 1) % 16 : 0;
        },
        generateStudent() {
            if (!this.studentSelected) { alert('Select a student first.'); return; }
            window.open(_d.urls.generateBase + '/student/' + this.studentSelected.id + '?theme=' + this.studentTheme, '_blank');
        },

        /* ── STAFF ── */
        staffQuery: '', staffResults: [], staffLoading: false,
        staffSelected: null, staffDropdownOpen: false, staffTheme: 1,

        searchStaff() {
            if (this.staffQuery.length < 2) { this.staffResults = []; this.staffDropdownOpen = false; return; }
            this.staffLoading = true;
            fetch(_d.urls.searchStaff + '?q=' + encodeURIComponent(this.staffQuery), { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                .then(r => r.json())
                .then(data => { this.staffResults = data; this.staffDropdownOpen = data.length > 0; this.staffLoading = false; })
                .catch(() => { this.staffLoading = false; });
        },
        selectStaff(s) {
            this.staffSelected = s;
            this.staffQuery = s.full_name + ' (' + s.staff_number + ')';
            this.staffDropdownOpen = false;
        },
        generateStaff() {
            if (!this.staffSelected) { alert('Select a staff member first.'); return; }
            window.open(_d.urls.generateBase + '/staff/' + this.staffSelected.id + '?theme=' + this.staffTheme, '_blank');
        },

        /* ── BULK ── */
        allClasses: _d.allClasses,
        bulkStudentClassIds: [],
        bulkStudentProgramId: '',
        bulkStudentAcademicYearId: _d.activeYearId ? String(_d.activeYearId) : '',
        bulkStudentCount: null,
        bulkStudentCountLoading: false,
        bulkStudentTheme: 0,
        bulkStaffTheme: 1,
        bulkStaffDepartmentId: '',
        _countTimer: null,

        filteredClasses() {
            if (!this.bulkStudentProgramId) return this.allClasses;
            return this.allClasses.filter(c => String(c.program_id) === String(this.bulkStudentProgramId));
        },

        toggleClass(id) {
            const i = this.bulkStudentClassIds.indexOf(id);
            if (i >= 0) this.bulkStudentClassIds.splice(i, 1); else this.bulkStudentClassIds.push(id);
            this.scheduleCountFetch();
        },

        onProgramChange() {
            const visible = this.filteredClasses().map(c => c.id);
            this.bulkStudentClassIds = this.bulkStudentClassIds.filter(id => visible.includes(id));
            this.scheduleCountFetch();
        },

        scheduleCountFetch() {
            clearTimeout(this._countTimer);
            this._countTimer = setTimeout(() => this.fetchStudentCount(), 350);
        },

        fetchStudentCount() {
            this.bulkStudentCountLoading = true;
            const params = new URLSearchParams();
            if (this.bulkStudentProgramId)      params.set('program_id',       this.bulkStudentProgramId);
            if (this.bulkStudentAcademicYearId) params.set('academic_year_id', this.bulkStudentAcademicYearId);
            this.bulkStudentClassIds.forEach(id => params.append('class_ids[]', id));
            fetch(_d.urls.count + '?' + params.toString(), { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                .then(r => r.json())
                .then(data => { this.bulkStudentCount = data.count; this.bulkStudentCountLoading = false; })
                .catch(() => { this.bulkStudentCountLoading = false; });
        },

        /* ── STATUS POLLING ── */
        studentStatus: { state: 'none', count: 0, total: 0, zip_ready: false, started_at: null, queued_at: null },
        staffStatus:   { state: 'none', count: 0, total: 0, zip_ready: false, started_at: null, queued_at: null },
        pollingStudent: null, pollingStaff: null,
        cancellingStudent: false, cancellingStaff: false,

        /* Returns true if a running job hasn't made any progress for >25 seconds —
           uses queued_at (set at dispatch) as a fallback when started_at is null
           (i.e. when the worker hasn't picked up the job yet). */
        isStuck(status) {
            if (status.state !== 'running') return false;
            if (status.count > 0) return false;
            const ref = status.started_at ?? status.queued_at;
            if (!ref) return false;
            return (Math.floor(Date.now() / 1000) - ref) > 25;
        },

        cancelBulk(type) {
            const cancelling = type === 'student' ? 'cancellingStudent' : 'cancellingStaff';
            this[cancelling] = true;
            const meta = document.querySelector('meta[name="csrf-token"]');
            const token = meta ? meta.getAttribute('content') : '';
            fetch(_d.urls.bulkCancel, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': token },
                body: JSON.stringify({ type })
            })
            .then(() => {
                if (type === 'student') {
                    clearInterval(this.pollingStudent); this.pollingStudent = null;
                    this.studentStatus = { state: 'none', count: 0, total: 0, zip_ready: false, started_at: null, queued_at: null };
                } else {
                    clearInterval(this.pollingStaff); this.pollingStaff = null;
                    this.staffStatus = { state: 'none', count: 0, total: 0, zip_ready: false, started_at: null, queued_at: null };
                }
            })
            .finally(() => { this[cancelling] = false; });
        },

        pollStatus(type) {
            fetch(_d.urls.bulkStatus + '?type=' + type, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                .then(r => r.json())
                .then(data => {
                    if (type === 'student') {
                        this.studentStatus = data;
                        if (data.state === 'running') {
                            // Auto-resume polling (handles page reload mid-job)
                            if (!this.pollingStudent) this.pollingStudent = setInterval(() => this.pollStatus('student'), 2000);
                        } else {
                            clearInterval(this.pollingStudent); this.pollingStudent = null;
                        }
                    } else {
                        this.staffStatus = data;
                        if (data.state === 'running') {
                            if (!this.pollingStaff) this.pollingStaff = setInterval(() => this.pollStatus('staff'), 2000);
                        } else {
                            clearInterval(this.pollingStaff); this.pollingStaff = null;
                        }
                    }
                });
        },
        startPolling(type) {
            // Called after submitBulk — seed the interval immediately
            if (type === 'student') { if (!this.pollingStudent) this.pollingStudent = setInterval(() => this.pollStatus('student'), 2000); }
            else                    { if (!this.pollingStaff)   this.pollingStaff   = setInterval(() => this.pollStatus('staff'),   2000); }
            this.pollStatus(type);
        },
        submitBulk(type) {
            const meta  = document.querySelector('meta[name="csrf-token"]');
            const token = meta ? meta.getAttribute('content') : '';
            const fd    = new FormData();
            fd.append('type', type);
            if (type === 'student') {
                if (this.bulkStudentProgramId)      fd.append('program_id',       this.bulkStudentProgramId);
                if (this.bulkStudentAcademicYearId) fd.append('academic_year_id', this.bulkStudentAcademicYearId);
                this.bulkStudentClassIds.forEach(id => fd.append('class_ids[]', id));
                fd.append('theme_index', this.bulkStudentTheme);
            } else {
                if (this.bulkStaffDepartmentId) fd.append('department_id', this.bulkStaffDepartmentId);
                fd.append('theme_index', this.bulkStaffTheme);
            }
            fetch(_d.urls.bulkGenerate, {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': token },
                body: fd,
            })
            .then(r => r.json().then(d => ({ ok: r.ok, d })))
            .then(({ ok, d }) => {
                if (ok && d.ok) {
                    // Update local status to running immediately so UI responds
                    const total = d.total || 0;
                    if (type === 'student') this.studentStatus = { state: 'running', count: 0, total, zip_ready: false, started_at: null, queued_at: Math.floor(Date.now()/1000) };
                    else                    this.staffStatus   = { state: 'running', count: 0, total, zip_ready: false, started_at: null, queued_at: Math.floor(Date.now()/1000) };
                    this.startPolling(type);
                } else {
                    alert(d.error || d.message || 'Failed to queue batch job.');
                }
            })
            .catch(() => alert('Network error — could not queue the batch job.'));
        },

        init() {
            this.pollStatus('student');
            this.pollStatus('staff');
            this.fetchStudentCount();
        },
    }));
});
</script>
@endpush
