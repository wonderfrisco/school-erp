<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{Event, SchoolHoliday, Term};
use Illuminate\Http\Request;
use Illuminate\View\View;

class CalendarController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('manage_calendar');
        $month = (int) ($request->month ?? now()->month);
        $year = (int) ($request->year ?? now()->year);

        $terms = Term::with('academicYear')->orderByDesc('start_date')->limit(10)->get();

        $events = Event::whereYear('event_date', $year)
            ->whereMonth('event_date', $month)
            ->orderBy('event_date')->orderBy('event_time')
            ->get();

        $holidays = SchoolHoliday::whereYear('date', $year)
            ->whereMonth('date', $month)
            ->orderBy('date')->get();

        $upcomingEvents = Event::where('event_date', '>=', now())
            ->orderBy('event_date')->limit(8)->get();

        // One academic calendar: school days, closures and reopening per term.
        $calendar  = app(\App\Services\AcademicCalendarService::class);
        $termFacts = $terms->take(4)->mapWithKeys(fn ($t) => [$t->id => [
            'school_days' => $calendar->termSchoolDays($t),
            'reopening'   => $calendar->reopeningDate($t),
            'closures'    => $calendar->closuresInTerm($t),
        ]]);

        return view('admin.calendar.index', compact('events', 'holidays', 'upcomingEvents', 'terms', 'month', 'year', 'termFacts'));
    }

    public function storeEvent(Request $request)
    {
        $this->authorize('manage_calendar');
        $data = $request->validate([
            'title' => 'required|string|max:200',
            'description' => 'nullable|string|max:1000',
            'event_date' => 'required|date',
            'end_date' => 'nullable|date|after_or_equal:event_date',
            'event_time' => 'nullable|date_format:H:i',
            'venue' => 'nullable|string|max:200',
            'event_type' => 'required|in:academic,sports,cultural,public_holiday,exam,meeting,break,other',
            'audience' => 'required|in:all,students,staff,parents,alumni',
            'color' => 'nullable|string|max:20',
        ]);

        $data['school_id'] = auth()->user()->school_id;
        $data['created_by'] = auth()->id();
        $data['color'] = $data['color'] ?? $this->defaultColor($data['event_type']);

        Event::create($data);
        return back()->with('success', 'Event added to calendar.');
    }

    public function updateEvent(Request $request, Event $event)
    {
        $this->authorize('manage_calendar');
        $data = $request->validate([
            'title' => 'required|string|max:200',
            'description' => 'nullable|string|max:1000',
            'event_date' => 'required|date',
            'end_date' => 'nullable|date|after_or_equal:event_date',
            'event_time' => 'nullable|date_format:H:i',
            'venue' => 'nullable|string|max:200',
            'event_type' => 'required|in:academic,sports,cultural,public_holiday,exam,meeting,break,other',
            'audience' => 'required|in:all,students,staff,parents,alumni',
            'color' => 'nullable|string|max:20',
        ]);

        $data['color'] = $data['color'] ?? $this->defaultColor($data['event_type']);
        $event->update($data);
        return back()->with('success', 'Event updated.');
    }

    public function destroyEvent(Event $event)
    {
        $this->authorize('manage_calendar');
        $event->delete();
        return back()->with('success', 'Event removed.');
    }

    public function apiEvents(Request $request)
    {
        $start = $request->input('start', now()->startOfMonth()->toDateString());
        $end = $request->input('end', now()->endOfMonth()->toDateString());

        $events = Event::whereBetween('event_date', [$start, $end])->get()->map(fn($e) => [
            'id' => $e->id, 'title' => $e->title, 'start' => $e->event_date->toDateString(),
            'end' => $e->end_date?->toDateString(), 'type' => $e->event_type, 'color' => $e->color,
            'time' => $e->event_time, 'venue' => $e->venue, 'audience' => $e->audience,
            'description' => $e->description,
        ]);

        $holidays = SchoolHoliday::whereBetween('date', [$start, $end])->get()->map(fn($h) => [
            'id' => 'h-' . $h->id, 'title' => $h->name, 'start' => $h->date->toDateString(),
            'type' => 'holiday', 'color' => 'red',
        ]);

        return response()->json($events->concat($holidays)->sortBy('start')->values());
    }

    private function defaultColor(string $type): string
    {
        return match ($type) {
            'academic' => 'blue', 'sports' => 'green', 'cultural' => 'purple',
            'public_holiday' => 'red', 'exam' => 'orange', 'meeting' => 'teal',
            'break' => 'red',
            default => 'gray',
        };
    }
}
