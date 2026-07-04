@extends('parent.layout')
@section('page_title','Attendance')

@section('content')
<div class="space-y-5 max-w-4xl">

    <div class="flex items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Attendance</h1>
            <p class="text-sm text-slate-400 mt-0.5">{{ $student->full_name }}</p>
        </div>
        <form method="GET">
            <select name="term_id" onchange="this.form.submit()"
                    class="px-3 py-2 border border-slate-200 rounded-xl text-sm bg-white focus:outline-none focus:ring-2 focus:ring-emerald-400">
                @foreach($terms as $t)
                <option value="{{ $t->id }}" {{ $selectedTerm?->id === $t->id ? 'selected' : '' }}>
                    {{ $t->name }} — {{ $t->academicYear?->name }}
                </option>
                @endforeach
            </select>
        </form>
    </div>

    {{-- Summary --}}
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
        @php $present=$summary->get('present',0);$absent=$summary->get('absent',0);$late=$summary->get('late',0); @endphp
        @foreach([
            ['Attendance Rate', $pct.'%',   'bg-emerald-50 dark:bg-emerald-900/20 text-emerald-700'],
            ['Present',         $present,   'bg-blue-50 dark:bg-blue-900/20 text-blue-700'],
            ['Absent',          $absent,    'bg-red-50 dark:bg-red-900/20 text-red-700'],
            ['Late',            $late,      'bg-amber-50 dark:bg-amber-900/20 text-amber-700'],
        ] as [$l,$v,$c])
        <div class="{{ $c }} rounded-2xl p-4 text-center">
            <p class="text-2xl font-extrabold">{{ $v }}</p>
            <p class="text-xs font-semibold uppercase tracking-wide opacity-70 mt-0.5">{{ $l }}</p>
        </div>
        @endforeach
    </div>

    {{-- Progress bar --}}
    <div class="bg-white dark:bg-slate-800/60 rounded-2xl border border-slate-100 p-4 shadow-sm">
        <div class="flex items-center justify-between mb-2">
            <p class="text-xs font-semibold text-slate-500">Attendance Rate</p>
            <p class="text-sm font-bold {{ $pct>=90?'text-emerald-600':($pct>=75?'text-amber-600':'text-red-600') }}">{{ $pct }}%</p>
        </div>
        <div class="w-full h-3 bg-slate-100 rounded-full overflow-hidden">
            <div class="h-full rounded-full transition-all {{ $pct>=90?'bg-emerald-500':($pct>=75?'bg-amber-400':'bg-red-500') }}"
                 style="width:{{ $pct }}%"></div>
        </div>
        <p class="text-xs text-slate-400 mt-1.5">{{ $present }} present out of {{ $total }} school days</p>
    </div>

    {{-- Records --}}
    @if($records->count())
    @php
        $parentLog = $records->map(fn($r) => [
            'date'   => \Carbon\Carbon::parse($r->date)->format('d M Y'),
            'day'    => \Carbon\Carbon::parse($r->date)->format('D'),
            'status' => $r->status,
            'notes'  => $r->notes ?? '',
        ])->values()->all();
    @endphp
    <div class="bg-white dark:bg-slate-800/60 rounded-2xl border border-slate-100 shadow-sm overflow-hidden"
         x-data="{ filter: '', records: @js($parentLog),
             get filtered() { return this.records.filter(r => !this.filter || r.status === this.filter); }
         }">
        <div class="px-5 py-4 border-b border-slate-50 flex items-center justify-between gap-3">
            <h3 class="text-xs font-bold text-slate-400 uppercase tracking-widest">Daily Records</h3>
            <div class="flex gap-1.5">
                @foreach([''=>'All','present'=>'Present','absent'=>'Absent','late'=>'Late','excused'=>'Excused'] as $val => $lbl)
                <button @click="filter = '{{ $val }}'"
                        :class="filter === '{{ $val }}' ? 'bg-slate-800 text-white' : 'bg-slate-50 text-slate-500'"
                        class="text-[10px] px-2 py-0.5 rounded-full font-semibold transition-colors">{{ $lbl }}</button>
                @endforeach
            </div>
        </div>
        <div class="divide-y divide-slate-50 max-h-96 overflow-y-auto">
            <template x-if="filtered.length === 0">
                <div class="px-5 py-6 text-center text-sm text-slate-400">No records match the filter.</div>
            </template>
            <template x-for="rec in filtered" :key="rec.date + rec.day">
                <div class="flex items-center gap-4 px-5 py-3">
                    <span class="text-xs font-mono text-slate-500 w-24 flex-shrink-0" x-text="rec.date"></span>
                    <span class="text-xs font-mono text-slate-400 flex-shrink-0" x-text="rec.day"></span>
                    <div class="flex-1"></div>
                    <span class="text-xs text-slate-400 italic" x-show="rec.notes" x-text="rec.notes"></span>
                    <span class="text-[10px] font-bold px-2 py-0.5 rounded-full capitalize"
                          :class="{
                              'bg-emerald-100 text-emerald-700': rec.status==='present',
                              'bg-red-100 text-red-700':         rec.status==='absent',
                              'bg-amber-100 text-amber-700':     rec.status==='late',
                              'bg-gray-100 dark:bg-slate-700/50 text-gray-500 dark:text-slate-400':       rec.status==='excused',
                          }"
                          x-text="rec.status"></span>
                </div>
            </template>
        </div>
        <div class="px-5 py-2 border-t border-slate-50 text-[10px] text-slate-400" x-text="`${filtered.length} of ${records.length} records`"></div>
    </div>
    @else
    <div class="bg-white dark:bg-slate-800/60 rounded-2xl border border-slate-100 px-6 py-14 text-center shadow-sm">
        <p class="text-sm font-semibold text-slate-400">No attendance records for this term</p>
    </div>
    @endif

    {{-- Excuse submission --}}
    <div class="bg-white dark:bg-slate-800/60 rounded-2xl border border-slate-100 shadow-sm overflow-hidden"
         x-data="{ open: false }">
        <button @click="open=!open" type="button"
                class="w-full px-5 py-4 flex items-center justify-between gap-3 text-left">
            <div class="flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-xl flex items-center justify-center bg-violet-50">
                    <svg class="w-4 h-4 text-violet-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                </div>
                <div>
                    <p class="text-sm font-bold text-slate-700">Submit an Absence Excuse</p>
                    <p class="text-xs text-slate-400 mt-0.5">Request official excuse for a missed day</p>
                </div>
            </div>
            <svg class="w-4 h-4 text-slate-400 transition-transform flex-shrink-0" :class="open?'rotate-180':''" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
            </svg>
        </button>

        <div x-show="open" x-collapse class="border-t border-slate-50">
            @if(session('excuse_sent'))
            <div class="px-5 py-3 bg-emerald-50 dark:bg-emerald-900/20 text-emerald-700 text-sm font-medium flex items-center gap-2">
                <svg class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                {{ session('excuse_sent') }}
            </div>
            @endif

            <form method="POST"
                  action="{{ route('parent.attendance.excuse.store') }}"
                  enctype="multipart/form-data"
                  class="p-5 space-y-4">
                @csrf
                <input type="hidden" name="student_id" value="{{ $student->id }}">
                <input type="hidden" name="term_id" value="{{ $selectedTerm?->id }}">

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="text-xs font-semibold text-slate-500 block mb-1">Absence Date <span class="text-red-500">*</span></label>
                        <input type="date" name="date" required
                               max="{{ today()->toDateString() }}"
                               class="w-full px-3 py-2 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-violet-400 @error('date') border-red-400 @enderror"
                               value="{{ old('date') }}">
                        @error('date')<p class="text-xs text-red-500 mt-1">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="text-xs font-semibold text-slate-500 block mb-1">Your Name <span class="text-red-500">*</span></label>
                        <input type="text" name="submitted_by_name" required placeholder="Parent / Guardian name"
                               class="w-full px-3 py-2 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-violet-400 @error('submitted_by_name') border-red-400 @enderror"
                               value="{{ old('submitted_by_name', auth('parent_portal')->user()?->name) }}">
                        @error('submitted_by_name')<p class="text-xs text-red-500 mt-1">{{ $message }}</p>@enderror
                    </div>
                </div>

                <div>
                    <label class="text-xs font-semibold text-slate-500 block mb-1">Reason for Absence <span class="text-red-500">*</span></label>
                    <textarea name="reason" rows="3" required placeholder="Describe the reason…"
                              class="w-full px-3 py-2 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-violet-400 resize-none @error('reason') border-red-400 @enderror">{{ old('reason') }}</textarea>
                    @error('reason')<p class="text-xs text-red-500 mt-1">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label class="text-xs font-semibold text-slate-500 block mb-1">Supporting Document (optional)</label>
                    <input type="file" name="document" accept=".pdf,.jpg,.jpeg,.png"
                           class="w-full text-sm text-slate-500 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-violet-50 file:text-violet-700 hover:file:bg-violet-100">
                    <p class="text-[10px] text-slate-400 mt-1">PDF, JPG or PNG — max 5 MB</p>
                    @error('document')<p class="text-xs text-red-500 mt-1">{{ $message }}</p>@enderror
                </div>

                <button type="submit"
                        class="w-full py-2.5 rounded-xl bg-violet-600 text-white text-sm font-bold hover:bg-violet-700 transition-colors">
                    Submit Excuse
                </button>
            </form>

            {{-- Past excuses --}}
            @if(!empty($excuses) && $excuses->isNotEmpty())
            <div class="border-t border-slate-50 px-5 pb-4">
                <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest pt-3 pb-2">My Submitted Excuses</p>
                <div class="space-y-2">
                    @foreach($excuses as $exc)
                    @php
                        $badgeClass = match($exc->status) {
                            'approved' => 'bg-emerald-100 text-emerald-700',
                            'rejected' => 'bg-red-100 text-red-700',
                            default    => 'bg-amber-100 text-amber-700',
                        };
                    @endphp
                    <div class="flex items-center gap-3 py-2">
                        <span class="text-xs text-slate-500 w-24 flex-shrink-0">{{ \Carbon\Carbon::parse($exc->date)->format('d M Y') }}</span>
                        <span class="flex-1 text-xs text-slate-600 truncate">{{ $exc->reason }}</span>
                        <span class="text-[10px] font-bold px-2 py-0.5 rounded-full {{ $badgeClass }}">
                            {{ ucfirst($exc->status) }}
                        </span>
                    </div>
                    @endforeach
                </div>
            </div>
            @endif
        </div>
    </div>

</div>
@endsection
