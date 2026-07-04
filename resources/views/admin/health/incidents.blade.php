@extends('layouts.app')
@section('page_title', 'Incident Reports')
@section('breadcrumb')
<a href="{{ route('admin.health.index') }}" class="hover:text-emerald-600">Health</a>
<span class="mx-2">/</span><span>Incidents</span>
@endsection

@section('content')
<div class="space-y-5">

<div class="flex flex-wrap items-center justify-between gap-4">
    <div class="flex items-center gap-4">
        <div class="w-12 h-12 rounded-2xl flex items-center justify-center shadow-sm flex-shrink-0" style="background:linear-gradient(135deg,#f97316,#ea580c)">
            <svg class="w-6 h-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
        </div>
        <div>
            <h1 class="text-2xl font-extrabold text-gray-900 dark:text-white">Incident Reports</h1>
            <p class="text-sm text-gray-400 mt-0.5">{{ $openCount }} open · Track accidents, injuries and incidents</p>
        </div>
    </div>
    @can('manage_health')
    <button type="button" onclick="document.getElementById('incident-modal').classList.remove('hidden')"
            class="inline-flex items-center gap-2 text-sm font-semibold px-5 py-2.5 rounded-xl text-white shadow-sm" style="background:linear-gradient(135deg,#f97316,#ea580c)">
        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
        Report Incident
    </button>
    @endcan
</div>

<div class="card p-0">

    {{-- Filters --}}
    <form method="GET" class="flex items-center gap-2 p-3 border-b border-gray-100 dark:border-gray-700 flex-wrap">
        <div class="relative flex-1 min-w-[180px]">
            <svg class="w-3.5 h-3.5 text-gray-300 absolute left-3 top-1/2 -translate-y-1/2" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Search..." class="w-full h-9 pl-9 pr-3 text-xs border border-gray-200 dark:border-gray-600 rounded-lg bg-gray-50 dark:bg-gray-900/50" onchange="this.form.submit()">
        </div>
        <select name="status" class="h-9 text-xs border border-gray-200 dark:border-gray-600 rounded-lg px-2.5 bg-gray-50 dark:bg-gray-900/50" onchange="this.form.submit()">
            <option value="">All Status</option>
            @foreach(\App\Models\HealthIncident::STATUSES as $k => $v)<option value="{{ $k }}" {{ request('status') === $k ? 'selected' : '' }}>{{ $v }}</option>@endforeach
        </select>
        <select name="severity" class="h-9 text-xs border border-gray-200 dark:border-gray-600 rounded-lg px-2.5 bg-gray-50 dark:bg-gray-900/50" onchange="this.form.submit()">
            <option value="">All Severity</option>
            @foreach(\App\Models\HealthIncident::SEVERITIES as $k => $v)<option value="{{ $k }}" {{ request('severity') === $k ? 'selected' : '' }}>{{ $v }}</option>@endforeach
        </select>
    </form>

    {{-- Table --}}
    <table class="school-table">
        <thead><tr>
            <th>Student</th>
            <th class="hidden md:table-cell">Type</th>
            <th>Severity</th>
            <th class="hidden sm:table-cell">Date</th>
            <th>Status</th>
            <th class="text-right">Actions</th>
        </tr></thead>
        <tbody>
            @forelse($incidents as $inc)
            @php $sc = $inc->severityColor(); $stc = $inc->statusColor(); @endphp
            <tr>
                <td>
                    <p class="font-semibold text-gray-900 dark:text-white text-sm">{{ $inc->student?->full_name }}</p>
                    <p class="text-[10px] text-gray-400">{{ $inc->location }}</p>
                </td>
                <td class="hidden md:table-cell text-xs text-gray-500">{{ $inc->incidentTypeLabel() }}</td>
                <td><span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-{{ $sc }}-50 text-{{ $sc }}-700 dark:bg-{{ $sc }}-900/20 dark:text-{{ $sc }}-400">{{ $inc->severityLabel() }}</span></td>
                <td class="hidden sm:table-cell text-xs text-gray-500">{{ $inc->incident_datetime->format('d M Y, H:i') }}</td>
                <td><span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-{{ $stc }}-50 text-{{ $stc }}-700 dark:bg-{{ $stc }}-900/20 dark:text-{{ $stc }}-400">{{ $inc->statusLabel() }}</span></td>
                <td class="text-right">
                    <a href="{{ route('admin.health.incidents.show', $inc) }}" class="text-xs font-semibold text-emerald-600 hover:underline">View →</a>
                </td>
            </tr>
            @empty
            <tr><td colspan="6" class="text-center py-10 text-gray-400 text-sm">No incidents reported.</td></tr>
            @endforelse
        </tbody>
    </table>

    @if($incidents->hasPages())
    <div class="p-3 border-t border-gray-100 dark:border-gray-700">{{ $incidents->links() }}</div>
    @endif
</div>

{{-- Report Incident Modal --}}
<div id="incident-modal" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4">
    <div class="fixed inset-0 bg-black/50 backdrop-blur-sm" onclick="this.parentElement.classList.add('hidden')"></div>
    <div class="relative bg-white dark:bg-gray-800 rounded-2xl shadow-2xl max-w-2xl w-full z-10 overflow-hidden max-h-[90vh] overflow-y-auto">
        <div class="px-6 py-4 sticky top-0 z-10" style="background:linear-gradient(90deg,#f97316,#ea580c)">
            <h3 class="text-sm font-bold text-white">Report Incident / Accident</h3>
        </div>
        <form method="POST" action="{{ route('admin.health.incidents.store') }}" enctype="multipart/form-data" class="p-6 space-y-4">
            @csrf
            <div class="grid grid-cols-2 gap-3">
                <div class="col-span-2" x-data="{ search: '', students: {{ $studentsJson }}, filtered: [], selected: null, selectedName: '' }" @click.outside="filtered=[]">
                    <label class="form-label">Student <span class="text-red-500">*</span></label>
                    <input type="hidden" name="student_id" :value="selected">
                    <input type="text" x-model="search" @input="filtered = search.length >= 2 ? students.filter(s => s.name.toLowerCase().includes(search.toLowerCase())).slice(0,8) : []"
                           :value="selectedName || search" @focus="if(selectedName) { search=''; selectedName=''; selected=null }"
                           class="form-input w-full text-sm" placeholder="Search student..." required>
                    <div x-show="filtered.length > 0" class="absolute z-50 mt-1 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-600 rounded-lg shadow-lg max-h-48 overflow-y-auto w-full">
                        <template x-for="s in filtered" :key="s.id">
                            <button type="button" @click="selected=s.id; selectedName=s.name; search=s.name; filtered=[]" class="w-full text-left px-3 py-2 text-xs hover:bg-gray-50 dark:hover:bg-gray-700" x-text="s.name + ' (' + s.index + ')'"></button>
                        </template>
                    </div>
                </div>
                <div><label class="form-label">Date & Time <span class="text-red-500">*</span></label><input type="datetime-local" name="incident_datetime" required class="form-input w-full text-sm" value="{{ now()->format('Y-m-d\TH:i') }}"></div>
                <div><label class="form-label">Location <span class="text-red-500">*</span></label><input type="text" name="location" required class="form-input w-full text-sm" placeholder="e.g. Football field, Lab 2..."></div>
                <div><label class="form-label">Type <span class="text-red-500">*</span></label><select name="incident_type" required class="form-input w-full text-sm">@foreach(\App\Models\HealthIncident::INCIDENT_TYPES as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select></div>
                <div><label class="form-label">Severity <span class="text-red-500">*</span></label><select name="severity" required class="form-input w-full text-sm">@foreach(\App\Models\HealthIncident::SEVERITIES as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select></div>
                <div class="col-span-2"><label class="form-label">Description <span class="text-red-500">*</span></label><textarea name="description" rows="3" required class="form-input w-full text-sm" placeholder="What happened?"></textarea></div>
                <div><label class="form-label">Witnesses</label><textarea name="witnesses" rows="2" class="form-input w-full text-sm" placeholder="Names of witnesses..."></textarea></div>
                <div><label class="form-label">First Aid Given</label><textarea name="first_aid_given" rows="2" class="form-input w-full text-sm" placeholder="What first aid was administered?"></textarea></div>
                <div class="col-span-2"><label class="form-label">Action Taken</label><textarea name="action_taken" rows="2" class="form-input w-full text-sm"></textarea></div>
                <div class="flex items-center gap-4 col-span-2 text-xs">
                    <label class="flex items-center gap-1.5"><input type="checkbox" name="parent_notified" value="1" class="rounded"> Parent Notified</label>
                    <label class="flex items-center gap-1.5"><input type="checkbox" name="headmaster_notified" value="1" class="rounded"> Headmaster Notified</label>
                    <label class="flex items-center gap-1.5"><input type="checkbox" name="referred_to_hospital" value="1" class="rounded"> Referred to Hospital</label>
                </div>
                <div class="col-span-2"><label class="form-label">Photos (optional)</label><input type="file" name="photos[]" multiple accept="image/*" class="form-input w-full text-sm"></div>
            </div>
            <button type="submit" class="btn-primary w-full">Submit Incident Report</button>
        </form>
    </div>
</div>

</div>
@endsection
