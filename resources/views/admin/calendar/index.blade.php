@extends('layouts.app')
@section('page_title', 'Academic Calendar')
@section('breadcrumb')<span>Academic Calendar</span>@endsection

@section('content')
<div class="space-y-5" x-data="calendarApp({{ $month }}, {{ $year }})">

<div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px">
    <div>
        <h1 style="font-size:20px;font-weight:800;color:#111827">Academic Calendar</h1>
        <p style="font-size:12px;color:#9ca3af">Events, holidays, exams and important dates</p>
    </div>
    <button @click="showAdd = true" class="btn-primary" style="font-size:12px;padding:8px 16px;gap:6px">
        <svg style="width:14px;height:14px" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
        Add Event
    </button>
</div>

<div style="display:grid;grid-template-columns:1fr 320px;gap:20px;align-items:start">

{{-- Calendar Grid --}}
<div class="card" style="padding:0;overflow:hidden">
    {{-- Month Nav --}}
    <div style="display:flex;align-items:center;justify-content:space-between;padding:14px 20px;background:#f9fafb;border-bottom:1px solid rgba(0,0,0,.06)">
        <a :href="prevUrl()" style="width:32px;height:32px;border-radius:8px;display:flex;align-items:center;justify-content:center;background:#fff;border:1px solid #e5e7eb;color:#6b7280;text-decoration:none;cursor:pointer">
            <svg style="width:14px;height:14px" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
        </a>
        <h2 style="font-size:16px;font-weight:800;color:#111827" x-text="monthName + ' ' + yr"></h2>
        <a :href="nextUrl()" style="width:32px;height:32px;border-radius:8px;display:flex;align-items:center;justify-content:center;background:#fff;border:1px solid #e5e7eb;color:#6b7280;text-decoration:none;cursor:pointer">
            <svg style="width:14px;height:14px" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
        </a>
    </div>

    {{-- Day headers --}}
    <div style="display:grid;grid-template-columns:repeat(7,1fr);border-bottom:1px solid rgba(0,0,0,.06)">
        @foreach(['Mon','Tue','Wed','Thu','Fri','Sat','Sun'] as $d)
        <div style="padding:8px;text-align:center;font-size:10px;font-weight:700;color:#9ca3af;text-transform:uppercase">{{ $d }}</div>
        @endforeach
    </div>

    {{-- Calendar days --}}
    @php
        $firstDay = \Carbon\Carbon::create($year, $month, 1);
        $startDow = ($firstDay->dayOfWeekIso - 1);
        $daysInMonth = $firstDay->daysInMonth;
        $today = now()->toDateString();

        $eventMap = $events->groupBy(fn($e) => $e->event_date->format('Y-m-d'));
        $holidayMap = $holidays->groupBy(fn($h) => $h->date->format('Y-m-d'));
    @endphp

    <div style="display:grid;grid-template-columns:repeat(7,1fr)">
        @for($i = 0; $i < $startDow; $i++)
        <div style="min-height:80px;border-bottom:1px solid #f3f4f6;border-right:1px solid #f3f4f6"></div>
        @endfor

        @for($day = 1; $day <= $daysInMonth; $day++)
        @php
            $dateStr = \Carbon\Carbon::create($year, $month, $day)->toDateString();
            $isToday = $dateStr === $today;
            $dayEvents = $eventMap->get($dateStr, collect());
            $dayHolidays = $holidayMap->get($dateStr, collect());
            $isWeekend = \Carbon\Carbon::create($year, $month, $day)->isWeekend();
        @endphp
        <div style="min-height:80px;padding:4px 6px;border-bottom:1px solid #f3f4f6;border-right:1px solid #f3f4f6;{{ $isWeekend ? 'background:#fafafa;' : '' }}{{ $isToday ? 'background:#eff6ff;' : '' }}">
            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:2px">
                <span style="font-size:11px;font-weight:{{ $isToday ? '900' : '600' }};color:{{ $isToday ? 'var(--primary)' : ($isWeekend ? '#9ca3af' : '#374151') }};{{ $isToday ? 'width:22px;height:22px;border-radius:50%;background:var(--primary);color:#fff;display:flex;align-items:center;justify-content:center;' : '' }}">{{ $day }}</span>
            </div>
            @foreach($dayHolidays as $h)
            <div style="font-size:8px;font-weight:600;padding:1px 4px;border-radius:4px;background:#fef2f2;color:#ef4444;margin-bottom:2px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap" title="{{ $h->name }}">{{ $h->name }}</div>
            @endforeach
            @foreach($dayEvents->take(2) as $e)
            @php
                $colorMap = ['blue'=>'#3b82f6','green'=>'#22c55e','purple'=>'#8b5cf6','red'=>'#ef4444','orange'=>'#f97316','teal'=>'#14b8a6','gray'=>'#6b7280','emerald'=>'#059669'];
                $ec = $colorMap[$e->color] ?? '#6b7280';
            @endphp
            <div style="font-size:8px;font-weight:600;padding:1px 4px;border-radius:4px;background:{{ $ec }}15;color:{{ $ec }};margin-bottom:2px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;border-left:2px solid {{ $ec }}" title="{{ $e->title }}">{{ $e->title }}</div>
            @endforeach
            @if($dayEvents->count() > 2)
            <div style="font-size:8px;color:#9ca3af">+{{ $dayEvents->count() - 2 }} more</div>
            @endif
        </div>
        @endfor

        @php $totalCells = $startDow + $daysInMonth; $remaining = (7 - $totalCells % 7) % 7; @endphp
        @for($i = 0; $i < $remaining; $i++)
        <div style="min-height:80px;border-bottom:1px solid #f3f4f6;border-right:1px solid #f3f4f6;background:#fafafa"></div>
        @endfor
    </div>
</div>

{{-- Sidebar --}}
<div style="display:flex;flex-direction:column;gap:16px">

    {{-- Legend --}}
    <div class="card" style="padding:16px">
        <h3 style="font-size:12px;font-weight:700;color:#111827;margin-bottom:10px">Event Types</h3>
        <div style="display:flex;flex-direction:column;gap:6px">
            @foreach(['academic' => ['Academic','#3b82f6'], 'sports' => ['Sports','#22c55e'], 'cultural' => ['Cultural','#8b5cf6'], 'exam' => ['Exams','#f97316'], 'meeting' => ['Meeting','#14b8a6'], 'public_holiday' => ['Holiday (school closed)','#ef4444'], 'break' => ['Break / vacation (school closed)','#ef4444']] as $type => [$label, $color])
            <div style="display:flex;align-items:center;gap:6px">
                <span style="width:10px;height:10px;border-radius:3px;background:{{ $color }};flex-shrink:0"></span>
                <span style="font-size:11px;color:#6b7280">{{ $label }}</span>
            </div>
            @endforeach
        </div>
    </div>

    {{-- Upcoming --}}
    <div class="card" style="padding:16px">
        <h3 style="font-size:12px;font-weight:700;color:#111827;margin-bottom:10px">Upcoming Events</h3>
        <div style="display:flex;flex-direction:column;gap:8px">
            @forelse($upcomingEvents as $ue)
            @php $ec2 = ['blue'=>'#3b82f6','green'=>'#22c55e','purple'=>'#8b5cf6','red'=>'#ef4444','orange'=>'#f97316','teal'=>'#14b8a6'][$ue->color] ?? '#6b7280'; @endphp
            <div style="display:flex;align-items:start;gap:8px;padding:8px 10px;background:#f9fafb;border-radius:8px;border-left:3px solid {{ $ec2 }}">
                <div style="text-align:center;flex-shrink:0;min-width:36px">
                    <p style="font-size:16px;font-weight:900;color:#111827;line-height:1">{{ $ue->event_date->format('d') }}</p>
                    <p style="font-size:8px;font-weight:600;color:#9ca3af;text-transform:uppercase">{{ $ue->event_date->format('M') }}</p>
                </div>
                <div style="flex:1;min-width:0">
                    <p style="font-size:11px;font-weight:600;color:#111827;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">{{ $ue->title }}</p>
                    <p style="font-size:9px;color:#9ca3af">{{ $ue->event_time ? \Carbon\Carbon::createFromFormat('H:i:s', $ue->event_time)->format('h:i A') . ' · ' : '' }}{{ ucfirst($ue->event_type) }}</p>
                </div>
            </div>
            @empty
            <p style="font-size:11px;color:#9ca3af;text-align:center;padding:8px">No upcoming events</p>
            @endforelse
        </div>
    </div>

    {{-- Term dates --}}
    @if($terms->isNotEmpty())
    <div class="card" style="padding:16px">
        <h3 style="font-size:12px;font-weight:700;color:#111827;margin-bottom:4px">Term Dates</h3>
        <p style="font-size:10px;color:#9ca3af;margin-bottom:10px">School days leave out weekends, holidays and breaks. Report cards, attendance and library fines use these dates.</p>
        <div style="display:flex;flex-direction:column;gap:6px">
            @foreach($terms->take(4) as $t)
            <div style="padding:8px 10px;background:#f9fafb;border-radius:8px;font-size:10px">
                <span style="font-weight:600;color:#374151">{{ $t->name }}</span>
                <span style="color:#9ca3af"> · {{ $t->academicYear?->name }}</span>
                <br><span style="color:#9ca3af">{{ $t->start_date?->format('d M') }} — {{ $t->end_date?->format('d M Y') }}</span>
                @php $tf = $termFacts[$t->id] ?? null; @endphp
                @if($tf)
                <br><span style="color:#374151">{{ $tf['school_days'] }} school days</span>
                @if($tf['reopening'])<span style="color:#9ca3af"> · reopens {{ $tf['reopening']->format('d M Y') }}</span>@endif
                @foreach($tf['closures'] as $c)
                <br><span style="color:#b91c1c">Closed {{ $c['from']->format('d M') }}{{ $c['days'] > 1 ? ' – '.$c['to']->format('d M') : '' }}: {{ $c['name'] }}</span>
                @endforeach
                @endif
            </div>
            @endforeach
        </div>
    </div>
    @endif
</div>

</div>

{{-- Add Event Modal --}}
<div x-show="showAdd" x-cloak style="position:fixed;inset:0;z-index:50;display:flex;align-items:center;justify-content:center;padding:16px">
    <div style="position:fixed;inset:0;background:rgba(0,0,0,.5);backdrop-filter:blur(4px)" @click="showAdd = false"></div>
    <div style="position:relative;background:#fff;border-radius:16px;box-shadow:0 25px 50px -12px rgba(0,0,0,.25);max-width:520px;width:100%;z-index:10;overflow:hidden;max-height:90vh;overflow-y:auto" @click.stop>
        <div style="padding:16px 24px;background:linear-gradient(90deg, var(--primary), #1d4ed8)"><h3 style="font-size:14px;font-weight:700;color:#fff">Add Calendar Event</h3></div>
        <form method="POST" action="{{ route('admin.calendar.events.store') }}" style="padding:24px;display:flex;flex-direction:column;gap:14px">
            @csrf
            <div>
                <label style="font-size:10px;font-weight:600;color:#6b7280;text-transform:uppercase">Title <span style="color:#ef4444">*</span></label>
                <input type="text" name="title" required class="form-input" style="width:100%;margin-top:4px" placeholder="Event title...">
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px">
                <div>
                    <label style="font-size:10px;font-weight:600;color:#6b7280;text-transform:uppercase">Start Date <span style="color:#ef4444">*</span></label>
                    <input type="date" name="event_date" required class="form-input" style="width:100%;margin-top:4px">
                </div>
                <div>
                    <label style="font-size:10px;font-weight:600;color:#6b7280;text-transform:uppercase">End Date</label>
                    <input type="date" name="end_date" class="form-input" style="width:100%;margin-top:4px">
                </div>
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px">
                <div>
                    <label style="font-size:10px;font-weight:600;color:#6b7280;text-transform:uppercase">Time</label>
                    <input type="time" name="event_time" class="form-input" style="width:100%;margin-top:4px">
                </div>
                <div>
                    <label style="font-size:10px;font-weight:600;color:#6b7280;text-transform:uppercase">Venue</label>
                    <input type="text" name="venue" class="form-input" style="width:100%;margin-top:4px" placeholder="Location...">
                </div>
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px">
                <div>
                    <label style="font-size:10px;font-weight:600;color:#6b7280;text-transform:uppercase">Type <span style="color:#ef4444">*</span></label>
                    <select name="event_type" required class="form-input" style="width:100%;margin-top:4px">
                        <option value="academic">Academic</option>
                        <option value="exam">Exam</option>
                        <option value="sports">Sports</option>
                        <option value="cultural">Cultural</option>
                        <option value="meeting">Meeting</option>
                        <option value="public_holiday">Public Holiday (school closed)</option>
                        <option value="break">Mid-term break / vacation (school closed)</option>
                        <option value="other">Other</option>
                    </select>
                </div>
                <div>
                    <label style="font-size:10px;font-weight:600;color:#6b7280;text-transform:uppercase">Audience</label>
                    <select name="audience" class="form-input" style="width:100%;margin-top:4px">
                        <option value="all">Everyone</option>
                        <option value="students">Students Only</option>
                        <option value="staff">Staff Only</option>
                        <option value="parents">Parents Only</option>
                    </select>
                </div>
            </div>
            <div>
                <label style="font-size:10px;font-weight:600;color:#6b7280;text-transform:uppercase">Description</label>
                <textarea name="description" rows="2" class="form-input" style="width:100%;margin-top:4px" placeholder="Details..."></textarea>
            </div>
            <div>
                <label style="font-size:10px;font-weight:600;color:#6b7280;text-transform:uppercase">Color</label>
                <div style="display:flex;gap:6px;margin-top:6px">
                    @foreach(['blue'=>'#3b82f6','green'=>'#22c55e','purple'=>'#8b5cf6','orange'=>'#f97316','teal'=>'#14b8a6','red'=>'#ef4444'] as $cName => $cHex)
                    <label style="cursor:pointer">
                        <input type="radio" name="color" value="{{ $cName }}" {{ $cName === 'blue' ? 'checked' : '' }} style="display:none" x-ref="color_{{ $cName }}">
                        <span style="width:24px;height:24px;border-radius:6px;background:{{ $cHex }};display:block;border:2px solid transparent;transition:border .2s" onclick="this.style.borderColor='#111827';document.querySelectorAll('[name=color]+span').forEach(s=>{if(s!==this)s.style.borderColor='transparent'})"></span>
                    </label>
                    @endforeach
                </div>
            </div>
            <div style="display:flex;gap:8px;padding-top:4px">
                <button type="submit" class="btn-primary" style="flex:1;justify-content:center">Add Event</button>
                <button type="button" @click="showAdd = false" style="padding:8px 16px;font-size:13px;color:#6b7280;background:#f3f4f6;border-radius:8px;border:none;cursor:pointer">Cancel</button>
            </div>
        </form>
    </div>
</div>

</div>

<script>
function calendarApp(m, y) {
    const months = ['','January','February','March','April','May','June','July','August','September','October','November','December'];
    return {
        mo: m, yr: y, showAdd: false,
        get monthName() { return months[this.mo]; },
        prevUrl() {
            let pm = this.mo - 1, py = this.yr;
            if (pm < 1) { pm = 12; py--; }
            return '{{ route("admin.calendar.index") }}?month=' + pm + '&year=' + py;
        },
        nextUrl() {
            let nm = this.mo + 1, ny = this.yr;
            if (nm > 12) { nm = 1; ny++; }
            return '{{ route("admin.calendar.index") }}?month=' + nm + '&year=' + ny;
        }
    };
}
</script>
@endsection
