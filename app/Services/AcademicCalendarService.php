<?php

namespace App\Services;

use App\Models\Event;
use App\Models\SchoolHoliday;
use App\Models\Term;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * One academic calendar for the school.
 *
 * A school day is a weekday (the timetable days) that falls inside a term
 * and is not closed by:
 *   - a school holiday (Attendance › Holidays), or
 *   - a calendar event of type "public_holiday" or "break" (with its date range).
 *
 * If the school has no terms at all, term dates are ignored (every weekday
 * that isn't closed counts), so nothing breaks before terms are set up.
 *
 * Report cards (school days, reopening date), attendance and library fines /
 * due dates read from here. Bound as a singleton, so it loads once a request.
 */
class AcademicCalendarService
{
    public const CLOSURE_EVENT_TYPES = ['public_holiday', 'break'];

    private ?Collection $terms = null;
    /** @var array<string,string>|null date => reason */
    private ?array $closed = null;
    /** @var array<int,bool>|null ISO weekday numbers that are school days */
    private ?array $weekdays = null;

    /** School the calendar is for; defaults to the current school of the request. */
    private ?\App\Models\School $school = null;

    /**
     * Use this school's calendar. Needed in queued jobs and commands, where
     * there is no request and the tenant scope is off.
     */
    public function forSchool(?\App\Models\School $school): static
    {
        if ($school?->id !== $this->school()?->id) {
            $this->flush();
        }
        $this->school = $school;
        return $this;
    }

    private function school(): ?\App\Models\School
    {
        return $this->school ?? current_school();
    }

    /** Limit a query to this calendar's school (the tenant scope is off outside web requests). */
    private function own($query)
    {
        $id = $this->school()?->id;
        return $id ? $query->where('school_id', $id) : $query;
    }

    /** Forget cached data (after holidays / terms change, or between schools in CLI). */
    public function flush(): void
    {
        $this->terms = $this->closed = $this->weekdays = null;
    }

    public function terms(): Collection
    {
        return $this->terms ??= $this->own(Term::query())->orderBy('start_date')->get(['id', 'academic_year_id', 'name', 'start_date', 'end_date', 'reopening_date', 'is_active']);
    }

    /** date (Y-m-d) => reason, for every closure day. */
    public function closedDays(): array
    {
        if ($this->closed !== null) return $this->closed;

        $closed = [];
        foreach ($this->own(SchoolHoliday::query())->get(['date', 'name']) as $h) {
            if ($h->date) $closed[$h->date->toDateString()] = $h->name ?: 'Holiday';
        }
        $events = $this->own(Event::query())->whereIn('event_type', self::CLOSURE_EVENT_TYPES)->get(['title', 'event_date', 'end_date', 'event_type']);
        foreach ($events as $e) {
            if (!$e->event_date) continue;
            $from = $e->event_date->copy();
            $to   = $e->end_date ? Carbon::parse($e->end_date) : $from->copy();
            if ($to->lt($from)) $to = $from->copy();
            // Guard against a mistyped year making a giant range.
            if ($from->diffInDays($to) > 200) $to = $from->copy()->addDays(200);
            for ($d = $from->copy(); $d->lte($to); $d->addDay()) {
                $closed[$d->toDateString()] ??= $e->title ?: ($e->event_type === 'break' ? 'Break' : 'Public holiday');
            }
        }

        return $this->closed = $closed;
    }

    private function weekdays(): array
    {
        if ($this->weekdays !== null) return $this->weekdays;
        $map  = ['monday' => 1, 'tuesday' => 2, 'wednesday' => 3, 'thursday' => 4, 'friday' => 5, 'saturday' => 6, 'sunday' => 7];
        $days = $this->school()?->getSetting('timetable_days');
        if (is_string($days)) $days = json_decode($days, true);
        if (!is_array($days) || !$days) {
            $days = config('school-erp.timetable.days', ['monday', 'tuesday', 'wednesday', 'thursday', 'friday']);
        }
        $out  = [];
        foreach ($days as $d) {
            if (isset($map[strtolower($d)])) $out[$map[strtolower($d)]] = true;
        }
        return $this->weekdays = $out ?: [1 => true, 2 => true, 3 => true, 4 => true, 5 => true];
    }

    public function termFor(CarbonInterface $date): ?Term
    {
        $d = $date->toDateString();
        return $this->terms()->first(fn ($t) => $t->start_date && $t->end_date
            && $t->start_date->toDateString() <= $d && $t->end_date->toDateString() >= $d);
    }

    /** Why the school is closed that day, or null if it is a school day. */
    public function closureReason(CarbonInterface $date): ?string
    {
        if (!isset($this->weekdays()[$date->dayOfWeekIso])) return 'Weekend';
        $key = $date->toDateString();
        if (isset($this->closedDays()[$key])) return $this->closedDays()[$key];
        if ($this->terms()->isNotEmpty() && !$this->termFor($date)) return 'Vacation';
        return null;
    }

    public function isSchoolDay(CarbonInterface $date): bool
    {
        return $this->closureReason($date) === null;
    }

    /** School days from $from to $to, both included. */
    public function schoolDaysBetween(CarbonInterface $from, CarbonInterface $to): int
    {
        $from = Carbon::parse($from->toDateString());
        $to   = Carbon::parse($to->toDateString());
        if ($to->lt($from)) return 0;
        if ($from->diffInDays($to) > 800) $to = $from->copy()->addDays(800);

        $n = 0;
        for ($d = $from->copy(); $d->lte($to); $d->addDay()) {
            if ($this->isSchoolDay($d)) $n++;
        }
        return $n;
    }

    /** $date itself if it is a school day, else the next one (or $date if none within ~4 months). */
    public function nextSchoolDay(CarbonInterface $date): Carbon
    {
        $d = Carbon::parse($date->toDateString());
        for ($i = 0; $i < 130; $i++) {
            if ($this->isSchoolDay($d)) return $d;
            $d->addDay();
        }
        return Carbon::parse($date->toDateString());
    }

    /** School days in a term; $upTo stops the count early (e.g. today for a term in progress). */
    public function termSchoolDays(Term $term, ?CarbonInterface $upTo = null): int
    {
        if (!$term->start_date || !$term->end_date) return 0;
        $end = $term->end_date->copy();
        if ($upTo && $upTo->lt($end)) $end = Carbon::parse($upTo->toDateString());
        return $this->schoolDaysBetween($term->start_date, $end);
    }

    /** The date school reopens after this term: the term's own reopening date, else the next term's start. */
    public function reopeningDate(Term $term): ?Carbon
    {
        if ($term->reopening_date) return Carbon::parse($term->reopening_date);
        if (!$term->end_date) return null;
        $next = $this->terms()->first(fn ($t) => $t->id !== $term->id && $t->start_date && $t->start_date->gt($term->end_date));
        return $next?->start_date ? Carbon::parse($next->start_date) : null;
    }

    /**
     * Closures inside a term grouped into runs, for display:
     * [['from' => Carbon, 'to' => Carbon, 'name' => string, 'days' => int]].
     */
    public function closuresInTerm(Term $term): array
    {
        if (!$term->start_date || !$term->end_date) return [];
        $runs = [];
        $cur  = null;
        $from = $term->start_date->toDateString();
        $to   = $term->end_date->toDateString();
        $days = collect($this->closedDays())->filter(fn ($name, $d) => $d >= $from && $d <= $to)->sortKeys();
        foreach ($days as $d => $name) {
            $date = Carbon::parse($d);
            if ($cur && $cur['name'] === $name && $cur['to']->copy()->addDay()->isSameDay($date)) {
                $cur['to'] = $date;
                $cur['days']++;
                continue;
            }
            if ($cur) $runs[] = $cur;
            $cur = ['from' => $date, 'to' => $date->copy(), 'name' => $name, 'days' => 1];
        }
        if ($cur) $runs[] = $cur;

        // Long weekend-spanning breaks show as one run even if a weekend splits the listed days.
        return $runs;
    }

    /** Whether library fines / due dates should follow school days (setting, on by default). */
    public static function libraryUsesSchoolDays(?\App\Models\School $school = null): bool
    {
        $v = ($school ?? current_school())?->getSetting('library_fines_school_days_only', null);
        return $v === null ? (bool) config('school-erp.library.fines_school_days_only', true) : filter_var($v, FILTER_VALIDATE_BOOLEAN);
    }
}
