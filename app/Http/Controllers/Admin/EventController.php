<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\SchoolEvent;
use App\Services\AuditService;
use Illuminate\Http\Request;

class EventController extends Controller {
    public function __construct(private AuditService $audit) {}

    public function index(\Illuminate\Http\Request $request) {
        $this->authorize('view_events');

        $now      = now();
        $calYear  = (int) $request->get('year',  $now->year);
        $calMonth = (int) $request->get('month', $now->month);

        $upcoming = SchoolEvent::where('event_date','>=',today())->orderBy('event_date')->get();
        $past     = SchoolEvent::where('event_date','<',today())->orderByDesc('event_date')->take(20)->get();

        $calEvents = SchoolEvent::whereYear('event_date', $calYear)
            ->whereMonth('event_date', $calMonth)
            ->orderBy('event_date')
            ->get()
            ->groupBy(fn($e) => $e->event_date->day);

        $firstDay    = \Carbon\Carbon::create($calYear, $calMonth, 1);
        $daysInMonth = $firstDay->daysInMonth;
        $startWeekday = $firstDay->dayOfWeek;
        $prevMonth   = $firstDay->copy()->subMonth();
        $nextMonth   = $firstDay->copy()->addMonth();

        return view('admin.events.index', compact(
            'upcoming','past','calEvents',
            'calYear','calMonth','firstDay','daysInMonth','startWeekday',
            'prevMonth','nextMonth'
        ));
    }
    public function create() { $this->authorize('manage_events'); return view('admin.events.create'); }
    public function store(Request $request) {
        $this->authorize('manage_events');
        $data = $request->validate([
            'title'       => 'required|string|max:255',
            'description' => 'nullable|string',
            'event_date'  => 'required|date',
            'event_time'  => 'nullable|date_format:H:i',
            'event_type'  => 'required|in:academic,sports,cultural,public_holiday,other',
            'audience'    => 'required|in:all,students,staff,parents,alumni',
            'venue'       => 'nullable|string|max:255',
        ]);
        $event = SchoolEvent::create(array_merge($data, ['created_by'=>auth()->id()]));
        $this->audit->log('event.created', $event);
        return redirect()->route('admin.events.index')->with('success','Event created.');
    }
    public function edit(SchoolEvent $event) { $this->authorize('manage_events'); return view('admin.events.edit', compact('event')); }
    public function update(Request $request, SchoolEvent $event) {
        $this->authorize('manage_events');
        $data = $request->validate(['title'=>'required|string|max:255','description'=>'nullable|string','event_date'=>'required|date','event_time'=>'nullable','event_type'=>'required','audience'=>'required','venue'=>'nullable|string|max:255']);
        $event->update($data);
        return redirect()->route('admin.events.index')->with('success','Event updated.');
    }
    public function destroy(SchoolEvent $event) {
        $this->authorize('manage_events');
        $event->delete();
        return redirect()->route('admin.events.index')->with('success','Event deleted.');
    }
    public function exportIcal(SchoolEvent $event) {
        $this->authorize('view_events');
        $ical = "BEGIN:VCALENDAR\r\nVERSION:2.0\r\nBEGIN:VEVENT\r\nSUMMARY:{$event->title}\r\nDTSTART;VALUE=DATE:" . \Carbon\Carbon::parse($event->event_date)->format('Ymd') . "\r\nDESCRIPTION:" . str_replace("\n",'\n',$event->description??'') . "\r\nEND:VEVENT\r\nEND:VCALENDAR";
        return response($ical)->header('Content-Type','text/calendar')->header('Content-Disposition','attachment;filename="event.ics"');
    }
}
