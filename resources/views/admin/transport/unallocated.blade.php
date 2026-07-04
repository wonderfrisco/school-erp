@extends('layouts.app')
@section('page_title','Unallocated Students')
@section('breadcrumb')
    <a href="{{ route('admin.transport.index') }}" class="hover:text-primary-600">Transport</a>
    <span class="mx-2">/</span><span>Unallocated</span>
@endsection
@section('content')
<div class="space-y-6">
    <h1 class="text-xl font-bold">Day Students Without Transport Route</h1>
    <div class="card p-0 overflow-hidden">
        <table class="school-table">
            <thead><tr><th>Student</th><th>Class</th><th>Assign Route</th></tr></thead>
            <tbody>
                @forelse($students as $student)
                <tr>
                    <td><p class="font-medium">{{ $student->full_name }}</p><p class="text-xs text-gray-400 dark:text-slate-500">{{ $student->index_number }}</p></td>
                    <td>{{ $student->class?->name }}</td>
                    <td>
                        <form method="POST" action="{{ route('admin.transport.allocate') }}" class="flex gap-2">
                            @csrf
                            <input type="hidden" name="student_id" value="{{ $student->id }}">
                            <input type="hidden" name="academic_year_id" value="{{ $activeYear?->id }}">
                            <select name="transport_route_id" class="form-input text-sm py-1" required>
                                <option value="">Select route…</option>
                                @foreach($routes as $r)<option value="{{ $r->id }}">{{ $r->route_name }}</option>@endforeach
                            </select>
                            <button type="submit" class="btn-primary text-xs py-1">Assign</button>
                        </form>
                    </td>
                </tr>
                @empty
                <tr><td colspan="3" class="text-center py-8 text-gray-400 dark:text-slate-500">All day students are allocated.</td></tr>
                @endforelse
            </tbody>
        </table>
        @if($students->hasPages())<div class="px-6 py-4 border-t">{{ $students->links() }}</div>@endif
    </div>
</div>
@endsection
