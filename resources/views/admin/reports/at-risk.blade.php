@extends('layouts.app')
@section('page_title', 'Students at Risk')

@section('breadcrumb')
    <a href="{{ route('admin.reports.index') }}" class="hover:underline" style="color:var(--primary)">Report Cards</a>
    <span class="mx-2">/</span><span class="text-gray-700 dark:text-gray-300">At risk</span>
@endsection

@section('content')
@php
    $keep = array_filter(['term_id' => $term?->id, 'class_id' => $classId, 'fail' => $fail, 'drop' => $drop]);
@endphp
<div class="space-y-5" x-data="{ picked: [], showLetters: false }" @keydown.escape.window="showLetters = false">

    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold text-gray-900 dark:text-white">Students at risk</h1>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5 max-w-2xl">
                Students failing {{ $fail }} or more subjects (below {{ $passMark }}), or whose average fell by {{ rtrim(rtrim(number_format($drop, 1), '0'), '.') }} points or more since
                {{ $previous ? $previous->name : 'last term' }}. Print letters to send home. Nothing here sends a text message.
            </p>
        </div>
        <button type="button" @click="showLetters = true" :disabled="!!({{ $rows->isEmpty() ? 'true' : 'false' }})"
                class="btn-primary disabled:opacity-50">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
            <span x-text="picked.length ? 'Print ' + picked.length + ' letters' : 'Print letters'">Print letters</span>
        </button>
    </div>

    <form method="GET" class="card flex flex-wrap items-end gap-3">
        <div>
            <label class="form-label text-xs">Term</label>
            <select name="term_id" class="form-input text-sm">
                @foreach($terms as $t)
                <option value="{{ $t->id }}" @selected($term && $term->id === $t->id)>{{ $t->name }} · {{ $t->academicYear?->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="form-label text-xs">Class</label>
            <select name="class_id" class="form-input text-sm">
                @if($classes->count() > 1)<option value="">All classes</option>@endif
                @foreach($classes as $c)
                <option value="{{ $c->id }}" @selected($classId === $c->id)>{{ $c->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="form-label text-xs">Failing at least</label>
            <input type="number" name="fail" value="{{ $fail }}" min="1" max="20" class="form-input text-sm w-24 text-center">
        </div>
        <div>
            <label class="form-label text-xs">Or dropped by (points)</label>
            <input type="number" name="drop" value="{{ $drop }}" min="1" max="100" step="0.5" class="form-input text-sm w-28 text-center">
        </div>
        <button type="submit" class="btn-secondary text-sm">Show</button>
    </form>

    @if(!$term)
    <div class="card text-sm text-gray-500">Set the current term (Academic › Terms) first.</div>
    @elseif($rows->isEmpty())
    <div class="card text-center py-10">
        <p class="text-sm font-semibold text-gray-700 dark:text-gray-200">No students match</p>
        <p class="text-xs text-gray-500 mt-1">Either no scores are entered yet for {{ $term->name }}, or nobody is failing {{ $fail }}+ subjects or has dropped {{ rtrim(rtrim(number_format($drop, 1), '0'), '.') }}+ points.</p>
    </div>
    @else
    <div class="card p-0 overflow-hidden">
        <div class="px-5 py-3 border-b border-gray-100 dark:border-gray-700 text-sm text-gray-600 dark:text-gray-300">
            <strong>{{ $rows->count() }}</strong> {{ Str::plural('student', $rows->count()) }}
            · {{ $rows->filter(fn ($r) => in_array('fail', $r->reasons))->count() }} failing {{ $fail }}+ subjects
            · {{ $rows->filter(fn ($r) => in_array('drop', $r->reasons))->count() }} dropped sharply
        </div>
        <div class="overflow-x-auto">
        <table class="school-table text-sm">
            <thead><tr>
                <th class="w-8"><input type="checkbox" class="accent-emerald-600"
                    @change="picked = $event.target.checked ? @js($rows->map(fn ($r) => $r->student->id)->values()) : []" aria-label="Select all"></th>
                <th>Student</th><th>Class</th>
                <th class="text-center">Average</th><th class="text-center">Last term</th>
                <th>Failed subjects</th><th>Parent</th>
            </tr></thead>
            <tbody>
            @foreach($rows as $r)
            @php $g = $r->student->primaryGuardian ?? $r->student->guardians->first(); @endphp
            <tr>
                <td><input type="checkbox" class="accent-emerald-600" value="{{ $r->student->id }}" x-model.number="picked" aria-label="Select {{ $r->student->full_name }}"></td>
                <td>
                    <a href="{{ route('admin.admission.show', $r->student) }}" class="font-medium text-gray-900 dark:text-white hover:underline">{{ $r->student->full_name }}</a>
                    <div class="text-xs text-gray-400 font-mono">{{ $r->student->index_number }}</div>
                </td>
                <td class="text-gray-600 dark:text-gray-300">{{ $r->student->class?->name }}</td>
                <td class="text-center font-semibold tabular-nums {{ $r->average < $passMark ? 'text-red-600' : 'text-gray-800 dark:text-gray-200' }}">{{ number_format($r->average, 1) }}</td>
                <td class="text-center tabular-nums">
                    @if($r->previous !== null)
                    {{ number_format($r->previous, 1) }}
                    @if($r->drop !== null && $r->drop > 0)<span class="block text-xs {{ in_array('drop', $r->reasons) ? 'text-red-600 font-semibold' : 'text-gray-400' }}">−{{ number_format($r->drop, 1) }}</span>@endif
                    @else<span class="text-gray-300">—</span>@endif
                </td>
                <td>
                    @if($r->failed->isNotEmpty())
                    <span class="{{ in_array('fail', $r->reasons) ? 'text-red-600 font-semibold' : 'text-gray-600' }}">{{ $r->failed->count() }} of {{ $r->subjects }}</span>
                    <div class="text-xs text-gray-500">{{ $r->failed->take(4)->map(fn ($f) => ($f->subject?->name ?? '?').' ('.number_format((float) $f->total_score, 0).')')->implode(', ') }}{{ $r->failed->count() > 4 ? ' …' : '' }}</div>
                    @else<span class="text-gray-400 text-xs">None</span>@endif
                </td>
                <td class="text-xs text-gray-600 dark:text-gray-300">{{ $g?->name ?? '—' }}</td>
            </tr>
            @endforeach
            </tbody>
        </table>
        </div>
    </div>
    @endif

    {{-- Letters dialog --}}
    <div x-show="showLetters" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-label="Print letters">
        <div class="absolute inset-0 bg-black/50" @click="showLetters = false"></div>
        <form method="POST" action="{{ route('admin.reports.at-risk.letters') }}" target="_blank" @submit="showLetters = false"
              class="relative bg-white dark:bg-gray-900 rounded-2xl shadow-xl w-full max-w-lg p-6 space-y-4">
            @csrf
            @foreach($keep as $k => $v)<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endforeach
            <template x-for="id in picked" :key="id"><input type="hidden" name="ids[]" :value="id"></template>
            <h3 class="text-base font-bold text-gray-900 dark:text-white" x-text="picked.length ? 'Letters for ' + picked.length + ' selected students' : 'Letters for all {{ $rows->count() }} students'"></h3>
            <p class="text-xs text-gray-500">One letter per student, addressed to the parent, listing the subjects that need work. Print and send them home.</p>
            <div>
                <label class="form-label text-xs">Invite parents to meet (optional)</label>
                <input type="text" name="meet" maxlength="200" class="form-input w-full text-sm" placeholder="e.g. Friday 14 March at 2pm, with the class teacher">
            </div>
            <div>
                <label class="form-label text-xs">Extra note (optional)</label>
                <textarea name="note" rows="3" maxlength="1000" class="form-input w-full text-sm resize-none"></textarea>
            </div>
            <div>
                <label class="form-label text-xs">Signed by</label>
                <input type="text" name="signed" maxlength="80" class="form-input w-full text-sm" value="Headmaster">
            </div>
            <div class="flex justify-end gap-2">
                <button type="button" class="btn-secondary text-sm" @click="showLetters = false">Cancel</button>
                <button type="submit" class="btn-primary text-sm">Open letters</button>
            </div>
        </form>
    </div>
</div>
@endsection
