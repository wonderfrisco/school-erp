<?php

namespace App\Services;

use App\Models\{TimetablePeriod, TimetableSlot, TimetableRoom, TimetableSubjectRequirement, SchoolClass};
use Illuminate\Support\Facades\DB;

class TimetableValidationService
{
    /**
     * Detect live clashes in the persisted timetable for a school.
     * Returns array of clash descriptors sorted critical-first.
     */
    public function detectClashes(int $schoolId): array
    {
        $clashes = [];

        // 1. Teacher double-bookings
        $teacherClashes = DB::table('timetable_slots as a')
            ->join('timetable_slots as b', function ($j) {
                $j->on('a.period_id', '=', 'b.period_id')
                  ->on('a.day', '=', 'b.day')
                  ->on('a.teacher_id', '=', 'b.teacher_id')
                  ->whereColumn('a.id', '<', 'b.id');
            })
            ->join('users', 'users.id', '=', 'a.teacher_id')
            ->join('classes as ca', 'ca.id', '=', 'a.class_id')
            ->join('classes as cb', 'cb.id', '=', 'b.class_id')
            ->join('timetable_periods', 'timetable_periods.id', '=', 'a.period_id')
            ->where('a.school_id', $schoolId)
            ->whereNotNull('a.teacher_id')
            ->select(
                'users.name as teacher',
                'ca.name as class_a', 'cb.name as class_b',
                'a.day', 'timetable_periods.name as period',
                'timetable_periods.start_time'
            )
            ->get();

        foreach ($teacherClashes as $c) {
            $clashes[] = [
                'type'     => 'teacher_double_booked',
                'severity' => 'critical',
                'message'  => "{$c->teacher} is double-booked: {$c->class_a} and {$c->class_b} on " . ucfirst($c->day) . " {$c->period}",
                'day'      => $c->day,
                'period'   => $c->period,
            ];
        }

        // 2. Room double-bookings
        $roomClashes = DB::table('timetable_slots as a')
            ->join('timetable_slots as b', function ($j) {
                $j->on('a.period_id', '=', 'b.period_id')
                  ->on('a.day', '=', 'b.day')
                  ->on('a.room_id', '=', 'b.room_id')
                  ->whereColumn('a.id', '<', 'b.id');
            })
            ->join('timetable_rooms', 'timetable_rooms.id', '=', 'a.room_id')
            ->join('classes as ca', 'ca.id', '=', 'a.class_id')
            ->join('classes as cb', 'cb.id', '=', 'b.class_id')
            ->join('timetable_periods', 'timetable_periods.id', '=', 'a.period_id')
            ->where('a.school_id', $schoolId)
            ->whereNotNull('a.room_id')
            ->select(
                'timetable_rooms.name as room',
                'ca.name as class_a', 'cb.name as class_b',
                'a.day', 'timetable_periods.name as period'
            )
            ->get();

        foreach ($roomClashes as $c) {
            $clashes[] = [
                'type'     => 'room_double_booked',
                'severity' => 'critical',
                'message'  => "Room {$c->room} double-booked: {$c->class_a} and {$c->class_b} on " . ucfirst($c->day) . " {$c->period}",
                'day'      => $c->day,
                'period'   => $c->period,
            ];
        }

        // 3. Class double-bookings (same class, two subjects at the same period)
        $classClashes = DB::table('timetable_slots as a')
            ->join('timetable_slots as b', function ($j) {
                $j->on('a.period_id', '=', 'b.period_id')
                  ->on('a.day', '=', 'b.day')
                  ->on('a.class_id', '=', 'b.class_id')
                  ->whereColumn('a.id', '<', 'b.id');
            })
            ->join('classes', 'classes.id', '=', 'a.class_id')
            ->join('subjects as sa', 'sa.id', '=', 'a.subject_id')
            ->join('subjects as sb', 'sb.id', '=', 'b.subject_id')
            ->join('timetable_periods', 'timetable_periods.id', '=', 'a.period_id')
            ->where('a.school_id', $schoolId)
            ->select(
                'classes.name as class',
                'sa.name as subject_a', 'sb.name as subject_b',
                'a.day', 'timetable_periods.name as period'
            )
            ->get();

        foreach ($classClashes as $c) {
            $clashes[] = [
                'type'     => 'class_double_booked',
                'severity' => 'critical',
                'message'  => "{$c->class} has two subjects at the same time: {$c->subject_a} and {$c->subject_b} on " . ucfirst($c->day) . " {$c->period}",
                'day'      => $c->day,
                'period'   => $c->period,
            ];
        }

        // 4. Slots placed on reserved / break periods
        $reservedPeriodIds = TimetablePeriod::where('school_id', $schoolId)
            ->where('reserved_type', '!=', 'none')
            ->pluck('id');

        if ($reservedPeriodIds->isNotEmpty()) {
            $badSlots = TimetableSlot::where('school_id', $schoolId)
                ->whereIn('period_id', $reservedPeriodIds)
                ->with(['class_', 'period', 'subject'])
                ->get();

            foreach ($badSlots as $s) {
                $clashes[] = [
                    'type'     => 'slot_on_reserved',
                    'severity' => 'critical',
                    'message'  => "{$s->class_?->name}: {$s->subject?->name} placed on reserved period \"{$s->period?->name}\" ({$s->period?->displayLabel()}) on " . ucfirst($s->day),
                    'day'      => $s->day,
                ];
            }
        }

        // 5. Teacher exceeding max consecutive periods
        $maxConsec = (int) (current_school()?->getSetting('max_consecutive_periods')
            ?? config('school-erp.timetable.max_consecutive_periods', 4));

        // Load only teachable periods for consecutive counting
        // sort_order diff === 1 means truly adjacent (no break between them)
        $teachablePeriodOrders = TimetablePeriod::where('school_id', $schoolId)
            ->teachable()
            ->ordered()
            ->pluck('sort_order', 'id')
            ->toArray();

        $days = TimetableSlot::activeDays();

        $teacherSlots = TimetableSlot::where('school_id', $schoolId)
            ->whereNotNull('teacher_id')
            ->whereIn('period_id', array_keys($teachablePeriodOrders))
            ->with(['teacher'])
            ->get()
            ->groupBy('teacher_id');

        foreach ($teacherSlots as $_teacherId => $slots) {
            foreach ($days as $day) {
                $dayOrders = $slots->where('day', $day)
                    ->map(fn($s) => $teachablePeriodOrders[$s->period_id] ?? null)
                    ->filter()
                    ->sort()
                    ->values();

                if ($dayOrders->count() < 2) continue;

                $consecutive = 1;
                $maxRun      = 1;
                for ($i = 1; $i < $dayOrders->count(); $i++) {
                    if (($dayOrders[$i] - $dayOrders[$i - 1]) === 1) {
                        $consecutive++;
                        $maxRun = max($maxRun, $consecutive);
                    } else {
                        $consecutive = 1;
                    }
                }

                if ($maxRun > $maxConsec) {
                    $teacher = $slots->first()?->teacher;
                    $clashes[] = [
                        'type'     => 'max_consecutive_exceeded',
                        'severity' => 'warning',
                        'message'  => ($teacher?->name ?? 'Teacher') . " has {$maxRun} consecutive periods on " . ucfirst($day) . " (max: {$maxConsec})",
                        'day'      => $day,
                    ];
                }
            }
        }

        // 6. Teacher overloaded (exceeds max weekly periods)
        $teacherLoads = DB::table('timetable_slots')
            ->join('users', 'users.id', '=', 'timetable_slots.teacher_id')
            ->where('timetable_slots.school_id', $schoolId)
            ->whereNotNull('teacher_id')
            ->selectRaw('users.id, users.name, users.max_weekly_periods, COUNT(*) as total')
            ->groupBy('users.id', 'users.name', 'users.max_weekly_periods')
            ->get();

        $defaultMaxWeekly = (int) config('school-erp.timetable.max_weekly_periods', 30);
        foreach ($teacherLoads as $t) {
            $max = $t->max_weekly_periods ?? $defaultMaxWeekly;
            if ($t->total > $max) {
                $clashes[] = [
                    'type'     => 'teacher_overloaded',
                    'severity' => 'warning',
                    'message'  => "{$t->name} has {$t->total} periods assigned (max: {$max})",
                ];
            }
        }

        usort($clashes, fn($a, $b) =>
            ['critical' => 0, 'warning' => 1, 'info' => 2][$a['severity']]
            <=> ['critical' => 0, 'warning' => 1, 'info' => 2][$b['severity']]
        );

        return $clashes;
    }

    /**
     * Pre-flight checks before generation: detect structural impossibilities
     * and near-impossible overcommitments.
     */
    public function validateConstraints(int $schoolId): array
    {
        $warnings         = [];
        $days             = TimetableSlot::activeDays();
        $teachablePeriods = TimetablePeriod::where('school_id', $schoolId)->teachable()->count();
        $capacity         = $teachablePeriods * count($days);

        $classes = SchoolClass::where('school_id', $schoolId)->where('is_active', true)->get();

        // 1. Classes with more requirements than the weekly slot capacity
        foreach ($classes as $class) {
            $totalReq = TimetableSubjectRequirement::where('class_id', $class->id)->sum('periods_per_week');
            if ($totalReq > $capacity) {
                $warnings[] = [
                    'type'     => 'capacity_exceeded',
                    'severity' => 'critical',
                    'message'  => "{$class->name} requires {$totalReq} periods/week but only {$capacity} teachable slots available",
                    'class'    => $class->name,
                ];
            }
        }

        // 2. Teachers assigned more periods than their weekly maximum
        $defaultMaxWeekly = (int) config('school-erp.timetable.max_weekly_periods', 30);

        $teacherAssignments = DB::table('timetable_subject_requirements')
            ->join('users', 'users.id', '=', 'timetable_subject_requirements.teacher_id')
            ->where('timetable_subject_requirements.school_id', $schoolId)
            ->whereNotNull('teacher_id')
            ->selectRaw('users.id, users.name, users.max_weekly_periods, SUM(timetable_subject_requirements.periods_per_week) as total')
            ->groupBy('users.id', 'users.name', 'users.max_weekly_periods')
            ->get();

        foreach ($teacherAssignments as $t) {
            $max = $t->max_weekly_periods ?? $defaultMaxWeekly;
            if ($t->total > $max) {
                $warnings[] = [
                    'type'     => 'teacher_overcommitted',
                    'severity' => 'critical',
                    'message'  => "{$t->name} assigned {$t->total} periods but weekly max is {$max}",
                ];
            } elseif ($t->total > $max * 0.9) {
                $warnings[] = [
                    'type'     => 'teacher_near_capacity',
                    'severity' => 'warning',
                    'message'  => "{$t->name} at {$t->total}/{$max} periods (>90% capacity)",
                ];
            }
        }

        // 3. Subjects without a teacher assigned
        $noTeacher = TimetableSubjectRequirement::where('school_id', $schoolId)
            ->whereNull('teacher_id')
            ->with(['class_', 'subject'])
            ->get();

        foreach ($noTeacher as $r) {
            $warnings[] = [
                'type'     => 'no_teacher',
                'severity' => 'warning',
                'message'  => "{$r->class_?->name}: {$r->subject?->name} has no teacher assigned",
                'class'    => $r->class_?->name,
            ];
        }

        // 4. Active classes with no requirements configured at all
        $classesWithReqs = TimetableSubjectRequirement::where('school_id', $schoolId)->distinct()->pluck('class_id');
        foreach ($classes as $class) {
            if (!$classesWithReqs->contains($class->id)) {
                $warnings[] = [
                    'type'     => 'no_requirements',
                    'severity' => 'info',
                    'message'  => "{$class->name} has no subject requirements configured",
                    'class'    => $class->name,
                ];
            }
        }

        // 5. Double-period subjects that cannot fit when max-per-day < 2
        $maxPerDay = (int) (current_school()?->getSetting('max_teacher_periods_per_class_per_day')
            ?? config('school-erp.timetable.max_periods_per_class_per_day', 2));

        if ($maxPerDay < 2) {
            $doubles = TimetableSubjectRequirement::where('school_id', $schoolId)
                ->where('needs_double_period', true)
                ->with(['class_', 'subject'])
                ->get();

            foreach ($doubles as $d) {
                $warnings[] = [
                    'type'     => 'double_period_impossible',
                    'severity' => 'critical',
                    'message'  => "{$d->class_?->name}: {$d->subject?->name} needs a double period but max periods/day is {$maxPerDay}",
                ];
            }
        }

        // 6. Room capacity smaller than class size
        $overCapacitySlots = DB::table('timetable_slots')
            ->join('timetable_rooms', 'timetable_rooms.id', '=', 'timetable_slots.room_id')
            ->join('classes', 'classes.id', '=', 'timetable_slots.class_id')
            ->join('subjects', 'subjects.id', '=', 'timetable_slots.subject_id')
            ->where('timetable_slots.school_id', $schoolId)
            ->whereNotNull('timetable_slots.room_id')
            ->whereNotNull('timetable_rooms.capacity')
            ->whereRaw('classes.capacity > timetable_rooms.capacity')
            ->select(
                'classes.name as class',
                'subjects.name as subject',
                'timetable_rooms.name as room',
                'classes.capacity as class_cap',
                'timetable_rooms.capacity as room_cap'
            )
            ->distinct()
            ->get();

        foreach ($overCapacitySlots as $r) {
            $warnings[] = [
                'type'     => 'room_too_small',
                'severity' => 'warning',
                'message'  => "Room \"{$r->room}\" (cap {$r->room_cap}) is too small for {$r->class} ({$r->class_cap} students) during {$r->subject}",
            ];
        }

        usort($warnings, fn($a, $b) =>
            ['critical' => 0, 'warning' => 1, 'info' => 2][$a['severity']]
            <=> ['critical' => 0, 'warning' => 1, 'info' => 2][$b['severity']]
        );

        return $warnings;
    }

    /**
     * Validate a single slot before save (used by the controller on manual edits).
     * Returns array of clashes; empty means clean.
     */
    public function validateSlot(int $periodId, string $day, ?int $teacherId, ?int $roomId, ?int $classId, ?int $excludeSlotId = null): array
    {
        $period = TimetablePeriod::find($periodId);
        if ($period && !$period->isTeachable()) {
            return [[
                'type'     => 'slot_on_reserved',
                'severity' => 'critical',
                'message'  => "Period \"{$period->name}\" is reserved ({$period->displayLabel()}) and cannot hold a lesson",
            ]];
        }

        return TimetableSlot::detectConflicts($periodId, $day, $teacherId, $roomId, $excludeSlotId);
    }

    /**
     * Summarise clashes by severity counts.
     */
    public function summary(array $clashes): array
    {
        $counts = ['critical' => 0, 'warning' => 0, 'info' => 0];
        foreach ($clashes as $c) {
            $counts[$c['severity'] ?? 'info']++;
        }
        return $counts;
    }
}
