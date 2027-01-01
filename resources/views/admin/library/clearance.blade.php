@extends('layouts.app')
@section('page_title', 'Library Clearance')
@section('breadcrumb')
    <a href="{{ route('admin.library.index') }}" class="hover:text-primary-600">Library</a>
    <span class="mx-2">/</span><span>Clearance</span>
@endsection
@section('content')
@php $printBase = ['class_id' => $class?->id]; @endphp
<div class="space-y-5">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="text-xl sm:text-2xl font-extrabold text-gray-900 dark:text-white leading-tight">Library clearance</h1>
            <p class="text-xs sm:text-sm text-gray-400 mt-0.5">Students with books still out or fines unpaid. Use it before exams end, before holidays, and before students leave.</p>
        </div>
        <a href="{{ route('admin.library.index') }}" class="btn-secondary text-sm">← Library</a>
    </div>

    <div class="rounded-2xl border px-4 py-3 text-sm {{ $required ? 'border-indigo-200 bg-indigo-50 text-indigo-900 dark:border-indigo-500/30 dark:bg-indigo-500/10 dark:text-indigo-200' : 'border-gray-200 bg-white text-gray-600 dark:border-white/10 dark:bg-gray-800 dark:text-gray-300' }}">
        @if($required)
            <b>Clearance is required.</b> A student who owes the library cannot be graduated, withdrawn or transferred until they are cleared.
        @else
            Clearance is <b>not</b> enforced: students who owe can still leave, with a warning. Turn it on in
            <a href="{{ route('admin.library.settings') }}" class="underline font-semibold">Library settings</a>.
        @endif
    </div>

    <form method="GET" class="flex flex-wrap items-end gap-3 bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm p-4">
        <div class="space-y-1">
            <label class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Class</label>
            <select name="class_id" class="form-input text-sm min-w-[12rem]" onchange="this.form.submit()">
                <option value="">Whole school (only students who owe)</option>
                @foreach($classes as $c)<option value="{{ $c->id }}" @selected($class?->id === $c->id)>{{ $c->name }}</option>@endforeach
            </select>
        </div>
        @if($class)
        <div class="space-y-1">
            <label class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Show</label>
            <select name="show" class="form-input text-sm" onchange="this.form.submit()">
                <option value="owing" @selected($show === 'owing')>Owing</option>
                <option value="cleared" @selected($show === 'cleared')>Cleared</option>
                <option value="all" @selected($show === 'all')>Everyone</option>
            </select>
        </div>
        @endif
        <div class="flex-1"></div>
        <a href="{{ route('admin.library.clearance.print', $printBase + ['type' => 'owing']) }}" target="_blank" class="btn-secondary text-sm" @if(!$owingCount) aria-disabled="true" style="opacity:.5;pointer-events:none" @endif>Print recall list</a>
        @if($class)
        <a href="{{ route('admin.library.clearance.print', $printBase + ['type' => 'slips']) }}" target="_blank" class="btn-secondary text-sm">Print clearance slips (cleared)</a>
        @endif
    </form>

    <div class="grid grid-cols-3 gap-3">
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] p-4 text-center">
            <p class="text-2xl font-black text-gray-900 dark:text-white">{{ $class ? $total : '—' }}</p>
            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest mt-1">Students{{ $class ? ' in '.$class->name : '' }}</p>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] p-4 text-center">
            <p class="text-2xl font-black text-red-500">{{ $owingCount }}</p>
            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest mt-1">Owe the library</p>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] p-4 text-center">
            <p class="text-2xl font-black text-gray-700 dark:text-gray-200">{{ $schoolOwing }}</p>
            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest mt-1">Owing, whole school</p>
        </div>
    </div>

    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-white/[0.06] shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="school-table">
                <thead><tr><th>Student</th><th>Class</th><th>Books not returned</th><th class="text-right">Unpaid fines</th><th>Status</th><th></th></tr></thead>
                <tbody>
                @forelse($list as $s)
                    @php $o = $owed->get($s->id); @endphp
                    <tr>
                        <td><p class="text-sm font-semibold text-gray-900 dark:text-white">{{ $s->full_name }}</p><p class="text-[11px] text-gray-400">{{ $s->index_number }}</p></td>
                        <td class="text-sm text-gray-500">{{ $s->class?->name }}</td>
                        <td class="text-xs text-gray-600 dark:text-gray-300">
                            @if($o && $o['loans']->count())
                                @foreach($o['loans'] as $l)
                                    <div>{{ $l->book?->title }}@if($l->copy) <span class="text-gray-400">({{ $l->copy->accession_number }})</span>@endif <span class="{{ $l->is_overdue ? 'text-red-600 font-semibold' : 'text-gray-400' }}">· due {{ $l->due_date?->format('d M') }}</span></div>
                                @endforeach
                            @else — @endif
                        </td>
                        <td class="text-right text-sm font-bold {{ $o && $o['fines'] > 0 ? 'text-red-500' : 'text-gray-400' }}">{{ $o && $o['fines'] > 0 ? $currency.' '.number_format($o['fines'], 2) : '—' }}</td>
                        <td>
                            @if($o)<span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-red-100 text-red-700">Owes</span>
                            @else<span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-700">Cleared</span>@endif
                        </td>
                        <td class="text-right whitespace-nowrap">
                            <a href="{{ route('admin.library.student-history', $s) }}" class="text-[11px] font-bold text-indigo-600 hover:underline">Record</a>
                            @if(!$o)<a href="{{ route('admin.library.clearance.print', $printBase + ['type' => 'slips', 'student_ids' => [$s->id]]) }}" target="_blank" class="ml-2 text-[11px] font-bold text-emerald-600 hover:underline">Slip</a>@endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center py-10 text-sm text-gray-400">
                        @if($class) {{ $show === 'owing' ? 'Everyone in '.$class->name.' is cleared.' : 'No students to show.' }}
                        @else No student owes the library. @endif
                    </td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
