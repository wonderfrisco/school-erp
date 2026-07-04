@extends('layouts.app')
@section('page_title', $screening->name)
@section('breadcrumb')
<a href="{{ route('admin.health.index') }}" class="hover:text-emerald-600">Health</a>
<span class="mx-2">/</span><a href="{{ route('admin.health.screenings') }}" class="hover:text-emerald-600">Screenings</a>
<span class="mx-2">/</span><span>{{ Str::limit($screening->name, 30) }}</span>
@endsection

@section('content')
@php
    $statusColors = ['planned' => 'blue', 'in_progress' => 'amber', 'completed' => 'emerald'];
    $stc = $statusColors[$screening->status] ?? 'gray';
    $total = $results->count();
    $passed = $results->where('result', 'pass')->count();
    $failed = $results->where('result', 'fail')->count();
    $referred = $results->where('result', 'referral')->count();
    $absent = $results->where('result', 'absent')->count();
@endphp
<div class="space-y-5">

    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-extrabold text-gray-900 dark:text-white">{{ $screening->name }}</h1>
            <p class="text-sm text-gray-400 mt-0.5">
                {{ \App\Models\HealthScreening::TYPES[$screening->screening_type] ?? $screening->screening_type }}
                · {{ $screening->screening_date->format('d M Y') }}
                · {{ $screening->class_?->name ?? 'All Classes' }}
                <span class="ml-2 text-[10px] font-bold px-2 py-0.5 rounded-full bg-{{ $stc }}-50 text-{{ $stc }}-700">{{ \App\Models\HealthScreening::STATUSES[$screening->status] ?? $screening->status }}</span>
            </p>
        </div>
        <a href="{{ route('admin.health.screenings') }}" class="text-xs font-semibold text-gray-400 hover:text-gray-600">← All Screenings</a>
    </div>

    {{-- Summary stats --}}
    <div class="grid grid-cols-2 md:grid-cols-5 gap-3">
        <div class="card p-3 text-center"><p class="text-lg font-extrabold text-gray-900 dark:text-white">{{ $total }}</p><p class="text-[10px] text-gray-400">Total</p></div>
        <div class="card p-3 text-center"><p class="text-lg font-extrabold text-emerald-600">{{ $passed }}</p><p class="text-[10px] text-gray-400">Passed</p></div>
        <div class="card p-3 text-center"><p class="text-lg font-extrabold text-red-500">{{ $failed }}</p><p class="text-[10px] text-gray-400">Failed</p></div>
        <div class="card p-3 text-center"><p class="text-lg font-extrabold text-amber-500">{{ $referred }}</p><p class="text-[10px] text-gray-400">Referral</p></div>
        <div class="card p-3 text-center"><p class="text-lg font-extrabold text-gray-400">{{ $absent }}</p><p class="text-[10px] text-gray-400">Absent</p></div>
    </div>

    {{-- Results entry form --}}
    @can('manage_health')
    <form method="POST" action="{{ route('admin.health.screening.results', $screening) }}">
        @csrf
        <div class="card p-0">
            <div class="px-5 py-3 border-b border-gray-100 dark:border-gray-700 flex items-center justify-between">
                <h3 class="text-sm font-bold text-gray-900 dark:text-white">Student Results</h3>
                <button type="submit" class="btn-primary text-xs px-4 py-1.5">Save All Results</button>
            </div>
            <table class="school-table">
                <thead><tr>
                    <th class="w-8">#</th>
                    <th>Student</th>
                    <th class="w-32">Result</th>
                    <th class="hidden sm:table-cell">Notes</th>
                    <th class="w-20 text-center">Follow-up</th>
                </tr></thead>
                <tbody>
                    @foreach($results as $i => $r)
                    <input type="hidden" name="results[{{ $i }}][student_id]" value="{{ $r->student_id }}">
                    <tr>
                        <td class="text-xs text-gray-400">{{ $i + 1 }}</td>
                        <td>
                            <p class="text-sm font-semibold text-gray-900 dark:text-white">{{ $r->student?->full_name }}</p>
                            <p class="text-[10px] text-gray-400">{{ $r->student?->index_number }}</p>
                        </td>
                        <td>
                            <select name="results[{{ $i }}][result]" class="form-input w-full text-xs py-1">
                                @foreach(['pass'=>'Pass','fail'=>'Fail','referral'=>'Referral','absent'=>'Absent'] as $rk => $rl)
                                <option value="{{ $rk }}" {{ $r->result === $rk ? 'selected' : '' }}>{{ $rl }}</option>
                                @endforeach
                            </select>
                        </td>
                        <td class="hidden sm:table-cell">
                            <input type="text" name="results[{{ $i }}][notes]" value="{{ $r->notes }}" class="form-input w-full text-xs py-1" placeholder="Notes...">
                        </td>
                        <td class="text-center">
                            <input type="checkbox" name="results[{{ $i }}][follow_up_needed]" value="1" {{ $r->follow_up_needed ? 'checked' : '' }} class="rounded">
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </form>
    @else
    <div class="card p-0">
        <table class="school-table">
            <thead><tr><th>#</th><th>Student</th><th>Result</th><th>Notes</th></tr></thead>
            <tbody>
                @foreach($results as $i => $r)
                @php $rc = $r->resultColor(); @endphp
                <tr>
                    <td class="text-xs text-gray-400">{{ $i + 1 }}</td>
                    <td class="text-sm font-semibold text-gray-900 dark:text-white">{{ $r->student?->full_name }}</td>
                    <td><span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-{{ $rc }}-50 text-{{ $rc }}-700">{{ $r->resultLabel() }}</span></td>
                    <td class="text-xs text-gray-500">{{ $r->notes ?? '—' }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @endcan
</div>
@endsection
