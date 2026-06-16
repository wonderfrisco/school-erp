@extends('layouts.app')
@section('page_title', 'Attendance Excuses')

@section('breadcrumb')
    <a href="{{ route('admin.attendance.index') }}" class="hover:text-primary-600">Attendance</a>
    <span class="mx-2">/</span>
    <span>Excuses</span>
@endsection

@section('content')
@php $statusParam = request('status', ''); @endphp

<div class="space-y-6" x-data="{
    yearId: '{{ $yearId }}',
    termId: '{{ $termId }}',
    allTerms: {{ $termsJson }},
    get filteredTerms() {
        if (!this.yearId) return this.allTerms;
        return this.allTerms.filter(t => String(t.year_id) === String(this.yearId));
    },
    onYearChange() {
        const match = this.filteredTerms.find(t => t.active) ?? this.filteredTerms[0];
        this.termId = match ? String(match.id) : '';
        this.$nextTick(() => this.$refs.filterForm.submit());
    }
}">

{{-- ── Page header ── --}}
<div class="flex flex-wrap items-start justify-between gap-4">
    <div class="flex items-center gap-4">
        <div class="w-12 h-12 rounded-2xl flex items-center justify-center shadow-sm flex-shrink-0"
             style="background:linear-gradient(135deg,#7c3aed,#a855f7)">
            <svg class="w-6 h-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
            </svg>
        </div>
        <div>
            <h1 class="text-2xl font-extrabold text-gray-900 dark:text-white leading-tight">Absence Excuses</h1>
            <p class="text-sm text-gray-400 mt-0.5">
                Review and action excuse submissions from parents
                @if($term) &mdash; <span class="font-medium text-gray-600 dark:text-gray-300">{{ $term->name }}, {{ $term->academicYear?->name }}</span>@endif
            </p>
        </div>
    </div>
    <a href="{{ route('admin.attendance.index') }}"
       class="inline-flex items-center gap-1.5 text-xs font-semibold px-3.5 py-2 rounded-xl
              bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700
              text-gray-500 dark:text-gray-400 hover:border-gray-300 transition-colors shadow-sm">
        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
        </svg>
        Back to Attendance
    </a>
</div>

{{-- ── Filters ── --}}
<div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm overflow-hidden">
    <div class="h-1" style="background:linear-gradient(to right,#7c3aed,#a855f7)"></div>
    <form method="GET" x-ref="filterForm" class="p-5">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">

            {{-- Academic Year --}}
            <div class="space-y-1">
                <label class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Academic Year</label>
                <select name="year_id" class="form-input w-full text-sm"
                        x-model="yearId" @change="onYearChange()">
                    <option value="">All Years</option>
                    @foreach($academicYears as $y)
                    <option value="{{ $y->id }}" {{ $yearId == $y->id ? 'selected' : '' }}>{{ $y->name }}</option>
                    @endforeach
                </select>
            </div>

            {{-- Term --}}
            <div class="space-y-1">
                <label class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Term</label>
                <select name="term_id" class="form-input w-full text-sm"
                        x-model="termId" @change="$refs.filterForm.submit()">
                    <option value="">All Terms</option>
                    <template x-for="t in filteredTerms" :key="t.id">
                        <option :value="t.id" x-text="t.name" :selected="String(t.id) === String(termId)"></option>
                    </template>
                </select>
            </div>

            {{-- Status --}}
            <div class="space-y-1">
                <label class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Status</label>
                <select name="status" class="form-input w-full text-sm" onchange="this.form.submit()">
                    <option value="">All Status</option>
                    <option value="pending"  {{ $statusParam === 'pending'  ? 'selected' : '' }}>Pending</option>
                    <option value="approved" {{ $statusParam === 'approved' ? 'selected' : '' }}>Approved</option>
                    <option value="rejected" {{ $statusParam === 'rejected' ? 'selected' : '' }}>Rejected</option>
                </select>
            </div>

            {{-- Search — icon outside input, no overlap --}}
            <div class="space-y-1">
                <label class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Search Student</label>
                <div class="flex items-center border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 focus-within:ring-2 focus-within:ring-violet-400 focus-within:border-violet-400 transition-shadow overflow-hidden">
                    <span class="pl-3 flex-shrink-0 text-gray-400">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                    </span>
                    <input type="text" name="search" value="{{ request('search') }}"
                           placeholder="Name or index…"
                           class="flex-1 min-w-0 px-2 py-2 text-sm bg-transparent border-0 outline-none focus:ring-0
                                  text-gray-800 dark:text-gray-200 placeholder-gray-400">
                </div>
            </div>

            {{-- Actions --}}
            <div class="flex items-end gap-2">
                <button type="submit"
                        class="flex-1 inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-xl
                               text-sm font-semibold text-white shadow-sm transition-opacity"
                        style="background:linear-gradient(135deg,#7c3aed,#a855f7)"
                        onmouseover="this.style.opacity='.9'" onmouseout="this.style.opacity='1'">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2a1 1 0 01-.293.707L13 13.414V19a1 1 0 01-.553.894l-4 2A1 1 0 017 21v-7.586L3.293 6.707A1 1 0 013 6V4z"/>
                    </svg>
                    Filter
                </button>
                <a href="{{ route('admin.attendance.excuses.index') }}"
                   class="inline-flex items-center justify-center w-10 h-10 rounded-xl
                          bg-gray-100 dark:bg-white/10 text-gray-500 dark:text-gray-400
                          hover:bg-gray-200 dark:hover:bg-white/15 transition-colors flex-shrink-0"
                   title="Clear filters">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </a>
            </div>
        </div>
    </form>
</div>

{{-- ── Summary stat cards ── --}}
<div class="grid grid-cols-3 gap-4">
    @php
        $statCards = [
            ['label'=>'Pending Review', 'value'=>$counts['pending'],  'color'=>'#f59e0b', 'bg'=>'rgba(245,158,11,.1)',  'status'=>'pending',
             'icon'=>'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z'],
            ['label'=>'Approved',       'value'=>$counts['approved'], 'color'=>'#10b981', 'bg'=>'rgba(16,185,129,.1)', 'status'=>'approved',
             'icon'=>'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z'],
            ['label'=>'Rejected',       'value'=>$counts['rejected'], 'color'=>'#ef4444', 'bg'=>'rgba(239,68,68,.1)',  'status'=>'rejected',
             'icon'=>'M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z'],
        ];
    @endphp
    @foreach($statCards as $card)
    @php
        $href = route('admin.attendance.excuses.index', array_filter([
            'term_id' => $termId,
            'year_id' => $yearId,
            'status'  => $card['status'],
        ]));
        $isActive = $statusParam === $card['status'];
    @endphp
    <a href="{{ $href }}"
       class="group bg-white dark:bg-gray-800 rounded-2xl border shadow-sm p-4 flex items-center gap-3
              transition-all hover:shadow-md hover:-translate-y-0.5
              {{ $isActive ? 'ring-2' : 'border-gray-200 dark:border-gray-700' }}"
       style="{{ $isActive ? "border-color:{$card['color']}" : '' }}">
        <div class="w-11 h-11 rounded-xl flex items-center justify-center flex-shrink-0 transition-transform group-hover:scale-110"
             style="background:{{ $card['bg'] }}">
            <svg class="w-5 h-5" style="color:{{ $card['color'] }}" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $card['icon'] }}"/>
            </svg>
        </div>
        <div>
            <p class="text-2xl font-extrabold leading-tight"
               style="{{ $card['value'] > 0 || $isActive ? "color:{$card['color']}" : 'color:#1f2937' }}">
                {{ $card['value'] }}
            </p>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">{{ $card['label'] }}</p>
        </div>
        @if($isActive)
        <div class="ml-auto">
            <svg class="w-4 h-4" style="color:{{ $card['color'] }}" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
            </svg>
        </div>
        @endif
    </a>
    @endforeach
</div>

@if(session('success'))
<div class="flex items-center gap-3 px-4 py-3 rounded-xl bg-emerald-50 dark:bg-emerald-900/20 border border-emerald-200 dark:border-emerald-800 text-emerald-700 dark:text-emerald-400 text-sm font-medium">
    <svg class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
    </svg>
    {{ session('success') }}
</div>
@endif

{{-- ── Excuses list ── --}}
<div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm overflow-hidden">
    <div class="h-1" style="background:linear-gradient(to right,#7c3aed,#a855f7)"></div>

    <div class="px-5 py-4 border-b border-gray-100 dark:border-white/[0.06] flex items-center justify-between gap-3">
        <div class="flex items-center gap-2">
            <h2 class="text-sm font-bold text-gray-800 dark:text-white">Excuse Submissions</h2>
            <span class="text-xs px-2 py-0.5 rounded-full bg-gray-100 dark:bg-white/10 text-gray-500 dark:text-gray-400 font-medium">
                {{ $excuses->total() }} total
            </span>
            @if($counts['pending'] > 0)
            <span class="text-xs px-2 py-0.5 rounded-full font-bold"
                  style="background:rgba(245,158,11,.1);color:#f59e0b">
                {{ $counts['pending'] }} pending review
            </span>
            @endif
        </div>
        @if($statusParam || request('search'))
        <a href="{{ route('admin.attendance.excuses.index', array_filter(['term_id'=>$termId,'year_id'=>$yearId])) }}"
           class="text-xs text-gray-400 hover:text-gray-600 dark:hover:text-gray-300 flex items-center gap-1 transition-colors">
            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
            </svg>
            Clear filter
        </a>
        @endif
    </div>

    <div class="divide-y divide-gray-50 dark:divide-white/[0.04]">
        @forelse($excuses as $excuse)
        @php
            $badgeMap = [
                'approved' => ['bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400', '#10b981'],
                'rejected' => ['bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-400', '#ef4444'],
                'pending'  => ['bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400', '#f59e0b'],
            ];
            [$badge, $color] = $badgeMap[$excuse->status] ?? $badgeMap['pending'];
            $initial = strtoupper(substr($excuse->student?->full_name ?? '?', 0, 1));
        @endphp
        <div x-data="{ open: {{ $excuse->status === 'pending' ? 'true' : 'false' }} }"
             class="transition-colors hover:bg-gray-50 dark:hover:bg-white/[0.02]">

            {{-- Row header --}}
            <div class="px-5 py-4 flex flex-wrap items-center gap-4 cursor-pointer" @click="open=!open">

                {{-- Avatar --}}
                <div class="w-10 h-10 rounded-full flex items-center justify-center text-sm font-bold text-white flex-shrink-0"
                     style="background:{{ $color }}">
                    {{ $initial }}
                </div>

                {{-- Student info --}}
                <div class="flex-1 min-w-48">
                    <div class="font-semibold text-sm text-gray-900 dark:text-white">
                        {{ $excuse->student?->full_name ?? '—' }}
                        <span class="ml-1.5 text-xs font-normal text-gray-400">{{ $excuse->student?->index_number }}</span>
                    </div>
                    <div class="text-xs text-gray-400 mt-0.5 flex flex-wrap items-center gap-2">
                        @if($excuse->student?->class)
                        <span>{{ $excuse->student->class->name }}</span>
                        <span class="w-1 h-1 rounded-full bg-gray-300 dark:bg-gray-600 flex-shrink-0"></span>
                        @endif
                        <span>Absent: <strong class="text-gray-600 dark:text-gray-300">{{ \Carbon\Carbon::parse($excuse->date)->format('d M Y') }}</strong></span>
                        <span class="w-1 h-1 rounded-full bg-gray-300 dark:bg-gray-600 flex-shrink-0"></span>
                        <span>By: {{ $excuse->submitted_by_name }}</span>
                    </div>
                </div>

                {{-- Date filed --}}
                <div class="hidden sm:block text-xs text-gray-400 flex-shrink-0">
                    Filed {{ $excuse->created_at->diffForHumans() }}
                </div>

                {{-- Status badge + chevron --}}
                <div class="flex items-center gap-2 flex-shrink-0">
                    <span class="px-2.5 py-1 text-xs font-semibold rounded-full {{ $badge }}">
                        {{ ucfirst($excuse->status) }}
                    </span>
                    @if($excuse->document_path)
                    <span class="px-2 py-1 text-xs font-medium rounded-lg bg-blue-50 dark:bg-blue-900/20 text-blue-600 dark:text-blue-400">
                        <svg class="w-3 h-3 inline -mt-0.5 mr-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"/>
                        </svg>
                        Doc
                    </span>
                    @endif
                    <svg class="w-4 h-4 text-gray-400 transition-transform flex-shrink-0"
                         :class="open ? 'rotate-180' : ''"
                         fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                    </svg>
                </div>
            </div>

            {{-- Expandable detail --}}
            <div x-show="open" x-collapse class="border-t border-gray-50 dark:border-white/[0.04]">
                <div class="px-5 py-4 space-y-4 bg-gray-50 dark:bg-white/[0.02]">

                    {{-- Reason --}}
                    <div>
                        <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-1.5">Reason for Absence</p>
                        <p class="text-sm text-gray-700 dark:text-gray-300 leading-relaxed">{{ $excuse->reason }}</p>
                    </div>

                    {{-- Document --}}
                    @if($excuse->document_path)
                    <div>
                        <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-1.5">Supporting Document</p>
                        <a href="{{ $excuse->document_url }}" target="_blank"
                           class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg
                                  bg-blue-50 dark:bg-blue-900/20 text-blue-600 dark:text-blue-400
                                  hover:bg-blue-100 dark:hover:bg-blue-900/30 transition-colors text-xs font-medium">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                      d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
                            </svg>
                            View Document
                        </a>
                    </div>
                    @endif

                    {{-- Reviewed info --}}
                    @if($excuse->status !== 'pending')
                    <div class="flex items-start gap-2 p-3 rounded-xl
                                {{ $excuse->status === 'approved' ? 'bg-emerald-50 dark:bg-emerald-900/10 border border-emerald-100 dark:border-emerald-800/30' : 'bg-red-50 dark:bg-red-900/10 border border-red-100 dark:border-red-800/30' }}">
                        <svg class="w-4 h-4 flex-shrink-0 mt-0.5 {{ $excuse->status === 'approved' ? 'text-emerald-500' : 'text-red-400' }}"
                             fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="{{ $excuse->status === 'approved' ? 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z' : 'M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z' }}"/>
                        </svg>
                        <div class="text-xs {{ $excuse->status === 'approved' ? 'text-emerald-700 dark:text-emerald-400' : 'text-red-600 dark:text-red-400' }}">
                            <span class="font-semibold">{{ ucfirst($excuse->status) }}</span>
                            by {{ $excuse->reviewedBy?->name ?? '—' }}
                            @if($excuse->reviewed_at) on {{ $excuse->reviewed_at->format('d M Y') }}@endif
                            @if($excuse->admin_notes)
                            <p class="mt-1 font-normal text-gray-600 dark:text-gray-400">{{ $excuse->admin_notes }}</p>
                            @endif
                        </div>
                    </div>
                    @endif

                    {{-- Actions --}}
                    @if($excuse->status === 'pending')
                    <form method="POST" action="{{ route('admin.attendance.excuses.review', $excuse) }}"
                          class="flex flex-wrap items-end gap-3 pt-2 border-t border-gray-100 dark:border-white/[0.06]">
                        @csrf @method('PATCH')
                        <div class="flex-1 min-w-52">
                            <label class="text-[10px] font-bold text-gray-400 uppercase tracking-widest block mb-1">Admin Note (optional)</label>
                            <input type="text" name="admin_notes"
                                   placeholder="Reason for decision…"
                                   class="form-input text-sm w-full">
                        </div>
                        <div class="flex gap-2">
                            <button type="submit" name="action" value="approved"
                                    class="inline-flex items-center gap-1.5 px-4 py-2 text-sm font-bold rounded-xl
                                           bg-emerald-600 text-white hover:bg-emerald-700 transition-colors shadow-sm">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                                </svg>
                                Approve
                            </button>
                            <button type="submit" name="action" value="rejected"
                                    class="inline-flex items-center gap-1.5 px-4 py-2 text-sm font-bold rounded-xl
                                           bg-red-600 text-white hover:bg-red-700 transition-colors shadow-sm">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/>
                                </svg>
                                Reject
                            </button>
                        </div>
                        <div class="ml-auto">
                            <form method="POST" action="{{ route('admin.attendance.excuses.destroy', $excuse) }}"
                                  onsubmit="return confirm('Delete this excuse permanently?')">
                                @csrf @method('DELETE')
                                <button type="submit"
                                        class="inline-flex items-center gap-1.5 px-3 py-2 text-xs font-medium rounded-xl
                                               border border-gray-200 dark:border-gray-700 text-gray-400 hover:text-red-500
                                               hover:border-red-300 dark:hover:border-red-700 transition-colors">
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                              d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                    </svg>
                                    Delete
                                </button>
                            </form>
                        </div>
                    </form>
                    @else
                    <div class="flex justify-end pt-2 border-t border-gray-100 dark:border-white/[0.06]">
                        <form method="POST" action="{{ route('admin.attendance.excuses.destroy', $excuse) }}"
                              onsubmit="return confirm('Delete this excuse record?')">
                            @csrf @method('DELETE')
                            <button type="submit"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-medium rounded-xl
                                           border border-gray-200 dark:border-gray-700 text-gray-400 hover:text-red-500
                                           hover:border-red-300 dark:hover:border-red-700 transition-colors">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                          d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                </svg>
                                Delete
                            </button>
                        </form>
                    </div>
                    @endif
                </div>
            </div>

        </div>
        @empty
        <div class="flex flex-col items-center justify-center py-16">
            <div class="w-16 h-16 rounded-2xl flex items-center justify-center mb-4"
                 style="background:rgba(124,58,237,.08)">
                <svg class="w-8 h-8" style="color:#7c3aed" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                          d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
            </div>
            <p class="text-sm font-semibold text-gray-600 dark:text-gray-400">
                @if($termId) No excuse submissions for this term @else Select a term to view excuses @endif
            </p>
            <p class="text-xs text-gray-400 mt-1">
                @if($statusParam) Try clearing the status filter @elseif($termId) No parents have submitted excuses yet @else Use the filters above to select a year and term @endif
            </p>
        </div>
        @endforelse
    </div>
</div>

{{-- Pagination --}}
{{ $excuses->links() }}

</div>
@endsection
