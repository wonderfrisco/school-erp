<?php

namespace App\Services;

use App\Models\{TimetableSlot, TimetablePeriod, TimetableRoom, TimetableSubjectRequirement, TimetableVersion, SchoolClass, Term, User};
use App\ValueObjects\TeacherAvailability;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class TimetableService
{
    /**
     * Smart auto-generate: scored placement + backtracking + day balancing + double periods.
     *
     * Fixes applied:
     * - Guards against NULL term_id (aborts with error if no active term)
     * - Double-period check verifies adjacent sort_order (no break between pair)
     * - TeacherAvailability value object replaces scattered JSON parsing
     * - Backtracking scores candidates and picks the one with most alt-slot options
     * - reserved_type used instead of dropped is_break / teacher_reserved booleans
     * - otherSlots pre-loaded once, passed in (batch job can supply it to avoid N+1)
     */
    public function autoGenerate(int $classId, int $schoolId, ?Collection $preloadedOtherSlots = null): array
    {
        $requirements = TimetableSubjectRequirement::where('class_id', $classId)
            ->where('school_id', $schoolId)
            ->with(['subject', 'teacher'])
            ->get();

        if ($requirements->isEmpty()) {
            return ['success' => false, 'assigned' => 0, 'failed' => [], 'message' => 'No subject requirements configured for this class.'];
        }

        // Require an active term — NULL term_id would merge slots across terms
        $termId = Term::where('school_id', $schoolId)->where('is_active', true)->value('id');
        if (!$termId) {
            return ['success' => false, 'assigned' => 0, 'failed' => [], 'message' => 'No active term found. Please set an active term before generating the timetable.'];
        }

        // Only teachable periods (reserved_type = 'none'), ordered by sort_order
        $periods      = TimetablePeriod::where('school_id', $schoolId)
            ->teachable()
            ->ordered()
            ->get();

        $days          = TimetableSlot::activeDays();
        $totalCapacity = $periods->count() * count($days);
        $periodIds     = $periods->pluck('id')->toArray();

        // sort_order indexed by period_id — used for consecutive counting
        // Also stores adjacent-period map: periodId => nextPeriodId (null if at end or next is non-adjacent)
        $periodOrders  = $periods->pluck('sort_order', 'id')->toArray();
        $adjacentNext  = $this->buildAdjacentNextMap($periods);

        $school             = function_exists('current_school') ? current_school() : null;
        $maxPerClassPerDay  = (int) ($school?->getSetting('max_teacher_periods_per_class_per_day')
            ?? config('school-erp.timetable.max_teacher_periods_per_class_per_day', 2));
        $maxConsecutive     = (int) ($school?->getSetting('max_consecutive_periods')
            ?? config('school-erp.timetable.max_consecutive_periods', 4));

        // Load teacher availability via value object — single decode per teacher
        $teacherAvailMap = [];
        $teacherIds = $requirements->pluck('teacher_id')->filter()->unique();
        foreach (User::whereIn('id', $teacherIds)->get(['id', 'teacher_availability']) as $u) {
            $teacherAvailMap[$u->id] = TeacherAvailability::fromUser($u);
        }

        // Pre-load teacher slots for other classes (conflict checking)
        // Accept pre-loaded collection from batch job to avoid N+1 in batch mode
        $otherSlots = $preloadedOtherSlots ?? TimetableSlot::where('school_id', $schoolId)
            ->where('class_id', '!=', $classId)
            ->get(['teacher_id', 'room_id', 'period_id', 'day'])
            ->groupBy(fn($s) => $s->period_id . '-' . $s->day);

        return DB::transaction(function () use (
            $classId, $schoolId, $termId, $requirements, $days,
            $totalCapacity, $periodIds, $periodOrders, $adjacentNext,
            $teacherAvailMap, $otherSlots, $maxPerClassPerDay, $maxConsecutive
        ) {
            TimetableSlot::where('class_id', $classId)
                ->where('school_id', $schoolId)
                ->where('term_id', $termId)
                ->delete();

            // Priority ordering: double periods first, then by constraint difficulty
            $sorted = $requirements->sortByDesc(function ($req) use ($teacherAvailMap) {
                $score = 0;
                if ($req->needs_double_period) $score += 100;
                $score += $req->periods_per_week * 10;
                if ($req->teacher_id && isset($teacherAvailMap[$req->teacher_id])) {
                    $score += $teacherAvailMap[$req->teacher_id]->countBlockedSlots() * 5;
                }
                return $score;
            });

            $queue = [];
            foreach ($sorted as $req) {
                if ($req->needs_double_period && $req->periods_per_week >= 2) {
                    $doubles = intdiv($req->periods_per_week, 2);
                    $singles = $req->periods_per_week % 2;
                    for ($i = 0; $i < $doubles; $i++) $queue[] = ['req' => $req, 'double' => true];
                    for ($i = 0; $i < $singles; $i++) $queue[] = ['req' => $req, 'double' => false];
                } else {
                    for ($i = 0; $i < $req->periods_per_week; $i++) $queue[] = ['req' => $req, 'double' => false];
                }
            }

            // In-memory grid: grid[periodId][day] = {subject_id, teacher_id, room_id}
            $grid        = [];
            $teacherGrid = []; // teacherGrid[teacherId][periodId-day] = true

            $assigned = 0;
            $failed   = [];

            foreach ($queue as $item) {
                $req       = $item['req'];
                $isDouble  = $item['double'];
                $placed   = false;
                $bestSlot = null;
                $bestScore = -PHP_INT_MAX;

                $avail = $req->teacher_id ? ($teacherAvailMap[$req->teacher_id] ?? TeacherAvailability::empty()) : TeacherAvailability::empty();

                foreach ($days as $day) {
                    $subjectCountOnDay = 0;
                    foreach ($grid as $daySlots) {
                        if (isset($daySlots[$day]) && $daySlots[$day]['subject_id'] === $req->subject_id) {
                            $subjectCountOnDay++;
                        }
                    }

                    foreach ($periodIds as $idx => $periodId) {
                        if (isset($grid[$periodId][$day])) continue;

                        // Double-period: check next period exists AND is sort_order adjacent (no break between)
                        $nextPeriodId = null;
                        if ($isDouble) {
                            $nextPeriodId = $adjacentNext[$periodId] ?? null;
                            if (!$nextPeriodId || isset($grid[$nextPeriodId][$day])) continue;
                        }

                        // Teacher availability
                        if ($req->teacher_id) {
                            if ($avail->isUnavailable($day, $periodId)) {
                                continue;
                            }
                            if ($isDouble && $nextPeriodId && $avail->isUnavailable($day, $nextPeriodId)) continue;
                        }

                        // Teacher conflict (other classes this school)
                        $key = $periodId . '-' . $day;
                        if ($req->teacher_id) {
                            $slotOccupants = $otherSlots->get($key, collect());
                            if ($slotOccupants->contains('teacher_id', $req->teacher_id)) {
                                continue;
                            }
                            if (isset($teacherGrid[$req->teacher_id][$key])) continue;
                        }

                        // Room conflict
                        if ($req->preferred_room_id) {
                            $slotOccupants = $otherSlots->get($key, collect());
                            if ($slotOccupants->contains('room_id', $req->preferred_room_id)) continue;
                        }

                        // Double-period second slot conflicts
                        if ($isDouble && $nextPeriodId) {
                            $nextKey = $nextPeriodId . '-' . $day;
                            if ($req->teacher_id) {
                                $nextOccupants = $otherSlots->get($nextKey, collect());
                                if ($nextOccupants->contains('teacher_id', $req->teacher_id)) continue;
                                if (isset($teacherGrid[$req->teacher_id][$nextKey])) continue;
                            }
                        }

                        // Max consecutive check
                        if ($req->teacher_id) {
                            $consec = $this->countConsecutive($teacherGrid, $req->teacher_id, $periodOrders, $periodId, $day, $isDouble ? 2 : 1);
                            if ($consec > $maxConsecutive) continue;
                        }

                        // Max periods per class per day
                        $teacherInClassToday = 0;
                        foreach ($grid as $daySlots) {
                            if (isset($daySlots[$day]) && $daySlots[$day]['teacher_id'] === $req->teacher_id) {
                                $teacherInClassToday++;
                            }
                        }
                        $adding = $isDouble ? 2 : 1;
                        if (($teacherInClassToday + $adding) > $maxPerClassPerDay) continue;

                        // ── Scoring ──────────────────────────────────────────
                        $score = 0;
                        $score -= $subjectCountOnDay * 30;             // spread subject across days
                        $score -= $idx * 0.5;                          // prefer earlier slots
                        if ($req->preferred_room_id) $score += 5;      // room preference met
                        if ($isDouble) $score += 15;                   // double period value

                        // Balance teacher load across days
                        if ($req->teacher_id) {
                            $teacherDayCount   = count(array_filter(
                                array_keys($teacherGrid[$req->teacher_id] ?? []),
                                fn($k) => str_ends_with($k, '-' . $day)
                            ));
                            $totalTeacherSlots = count($teacherGrid[$req->teacher_id] ?? []);
                            $idealPerDay       = $totalTeacherSlots > 0 ? $totalTeacherSlots / count($days) : 0;
                            $score -= abs($teacherDayCount - $idealPerDay) * 10;
                        }

                        // Penalize placing same subject in adjacent periods (unless double)
                        if (!$isDouble && $idx > 0 && isset($grid[$periodIds[$idx - 1]][$day])
                            && $grid[$periodIds[$idx - 1]][$day]['subject_id'] === $req->subject_id) {
                            $score -= 20;
                        }

                        if ($score > $bestScore) {
                            $bestScore = $score;
                            $bestSlot  = ['period_id' => $periodId, 'day' => $day, 'next_period_id' => $nextPeriodId];
                        }
                    }
                }

                // Place the best-scored slot
                if ($bestSlot) {
                    $this->placeInGrid($grid, $teacherGrid, $bestSlot['period_id'], $bestSlot['day'], $req);
                    $assigned++;

                    if ($isDouble && $bestSlot['next_period_id']) {
                        $this->placeInGrid($grid, $teacherGrid, $bestSlot['next_period_id'], $bestSlot['day'], $req, blockPair: true);
                        $assigned++;
                    }
                    $placed = true;
                }

                // Backtracking: try displacing the least-constrained existing slot
                if (!$placed) {
                    $rescued = $this->tryBacktrack($grid, $teacherGrid, $req, $days, $periodIds, $teacherAvailMap, $otherSlots);
                    if ($rescued) {
                        $grid        = $rescued['grid'];
                        $teacherGrid = $rescued['teacherGrid'];
                        $assigned++;
                        $placed = true;
                    }
                }

                if (!$placed) {
                    $subName = $req->subject?->name ?? 'Unknown';
                    $failed[$subName] = ($failed[$subName] ?? 0) + 1;
                }
            }

            // Write grid to database
            $blockPairMap = []; // period_id-day => slot_id (for block start slots)

            foreach ($grid as $periodId => $daySlots) {
                foreach ($daySlots as $day => $data) {
                    $slot = TimetableSlot::create([
                        'school_id'     => $schoolId,
                        'period_id'     => $periodId,
                        'class_id'      => $classId,
                        'day'           => $day,
                        'subject_id'    => $data['subject_id'],
                        'teacher_id'    => $data['teacher_id'],
                        'room_id'       => $data['room_id'],
                        'term_id'       => $termId,
                        'is_block_start' => !empty($data['is_block_start']),
                    ]);

                    if (!empty($data['is_block_start'])) {
                        $blockPairMap[$periodId . '-' . $day] = $slot->id;
                    }
                }
            }

            // Link block pair IDs now that all slots have IDs
            foreach ($grid as $periodId => $daySlots) {
                foreach ($daySlots as $day => $data) {
                    if (empty($data['block_pair'])) continue;
                    $startKey = null;
                    // Find the start slot for this block (same subject, same day, is_block_start)
                    foreach ($blockPairMap as $key => $startId) {
                        if (str_ends_with($key, '-' . $day)) {
                            $startPeriodId = (int) explode('-', $key)[0];
                            if (isset($grid[$startPeriodId][$day]) && $grid[$startPeriodId][$day]['subject_id'] === $data['subject_id']) {
                                $startKey = $startId;
                                break;
                            }
                        }
                    }
                    if ($startKey) {
                        TimetableSlot::where('school_id', $schoolId)
                            ->where('class_id', $classId)
                            ->where('period_id', $periodId)
                            ->where('day', $day)
                            ->where('subject_id', $data['subject_id'])
                            ->update(['block_pair_id' => $startKey]);
                    }
                }
            }

            $failMsg = '';
            if (!empty($failed)) {
                $failMsg = ' Could not place: ' . collect($failed)
                    ->map(fn($count, $subj) => $count > 1 ? "{$subj} (×{$count})" : $subj)
                    ->implode(', ');
            }

            return [
                'success'  => true,
                'assigned' => $assigned,
                'total'    => $totalCapacity,
                'failed'   => $failed,
                'message'  => "{$assigned}/{$totalCapacity} slots assigned.{$failMsg}",
            ];
        });
    }

    /**
     * Build a map of period_id => next_period_id where "next" means
     * sort_order diff == 1 (truly adjacent, no break in between).
     */
    private function buildAdjacentNextMap(Collection $periods): array
    {
        // Use explicit typed iteration to avoid static-analysis 'id' property warnings
        $ordered = $periods->sortBy('sort_order')->values()->all();
        $map     = [];
        $count   = count($ordered);

        for ($i = 0; $i < $count - 1; $i++) {
            /** @var \App\Models\TimetablePeriod $curr */
            $curr = $ordered[$i];
            /** @var \App\Models\TimetablePeriod $next */
            $next = $ordered[$i + 1];

            if ((int) $next->sort_order - (int) $curr->sort_order === 1) {
                $map[(int) $curr->id] = (int) $next->id;
            }
        }

        return $map;
    }

    private function placeInGrid(array &$grid, array &$teacherGrid, int $periodId, string $day, $req, bool $blockPair = false): void
    {
        $grid[$periodId][$day] = [
            'subject_id'     => $req->subject_id,
            'teacher_id'     => $req->teacher_id,
            'room_id'        => $req->preferred_room_id,
            'is_block_start' => !$blockPair, // first slot of a pair is the block start
            'block_pair'     => $blockPair,
        ];
        if ($req->teacher_id) {
            $teacherGrid[$req->teacher_id][$periodId . '-' . $day] = true;
        }
    }

    private function countConsecutive(array $teacherGrid, int $teacherId, array $periodOrders, int $periodId, string $day, int $adding): int
    {
        $order       = $periodOrders[$periodId] ?? 0;
        $consecutive = $adding;

        // Count backwards (sort by order descending)
        $prevOrders = collect($periodOrders)
            ->filter(fn($o) => $o < $order)
            ->sortByDesc(fn($o) => $o);

        foreach ($prevOrders as $pid => $_p) {
            if (isset($teacherGrid[$teacherId][$pid . '-' . $day])) $consecutive++;
            else break;
        }

        // Count forwards
        $fwdOrders = collect($periodOrders)
            ->filter(fn($o) => $o > $order + $adding - 1)
            ->sortBy(fn($o) => $o);

        foreach ($fwdOrders as $pid => $_p) {
            if (isset($teacherGrid[$teacherId][$pid . '-' . $day])) $consecutive++;
            else break;
        }

        return $consecutive;
    }

    /**
     * Backtracking: find an occupied slot we can displace to make room for $req.
     * Improvement: scores all candidates and picks the one with the MOST alternative
     * placement options for the displaced slot (maximises solution space).
     */
    private function tryBacktrack(array &$grid, array &$teacherGrid, $req, array $days, array $periodIds, array $teacherAvailMap, $otherSlots): ?array
    {
        $candidates = [];
        $avail      = $req->teacher_id
            ? ($teacherAvailMap[$req->teacher_id] ?? TeacherAvailability::empty())
            : TeacherAvailability::empty();

        foreach ($days as $day) {
            foreach ($periodIds as $periodId) {
                if (!isset($grid[$periodId][$day])) continue;
                $existing = $grid[$periodId][$day];
                if (!empty($existing['block_pair'])) continue;

                // Can the new req fit here?
                if ($req->teacher_id && $avail->isUnavailable($day, $periodId)) continue;
                $key           = $periodId . '-' . $day;
                $slotOccupants = $otherSlots->get($key, collect());
                if ($req->teacher_id && $slotOccupants->contains('teacher_id', $req->teacher_id)) continue;

                // Find ALL alt positions for the displaced slot — count them for scoring
                $dispAvail = $existing['teacher_id']
                    ? ($teacherAvailMap[$existing['teacher_id']] ?? TeacherAvailability::empty())
                    : TeacherAvailability::empty();

                $altOptions = 0;
                $firstAlt   = null;
                foreach ($days as $altDay) {
                    foreach ($periodIds as $altPeriod) {
                        if ($altPeriod === $periodId && $altDay === $day) continue;
                        if (isset($grid[$altPeriod][$altDay])) continue;
                        if ($existing['teacher_id'] && $dispAvail->isUnavailable($altDay, $altPeriod)) continue;
                        $altKey      = $altPeriod . '-' . $altDay;
                        $altOccupants = $otherSlots->get($altKey, collect());
                        if ($existing['teacher_id'] && $altOccupants->contains('teacher_id', $existing['teacher_id'])) continue;
                        if ($existing['teacher_id'] && isset($teacherGrid[$existing['teacher_id']][$altKey])) continue;
                        $altOptions++;
                        if (!$firstAlt) $firstAlt = ['period_id' => $altPeriod, 'day' => $altDay];
                    }
                }

                if ($firstAlt) {
                    $candidates[] = [
                        'period_id'   => $periodId,
                        'day'         => $day,
                        'existing'    => $existing,
                        'alt'         => $firstAlt,
                        'alt_options' => $altOptions, // score: more alt options = better candidate
                    ];
                }
            }
        }

        if (empty($candidates)) return null;

        // Pick candidate where displaced slot has MOST alternative placements
        usort($candidates, fn($a, $b) => $b['alt_options'] <=> $a['alt_options']);
        $pick = $candidates[0];

        $old = $pick['existing'];
        if ($old['teacher_id'] && isset($teacherGrid[$old['teacher_id']])) {
            unset($teacherGrid[$old['teacher_id']][$pick['period_id'] . '-' . $pick['day']]);
        }
        unset($grid[$pick['period_id']][$pick['day']]);

        // Place displaced slot in its alt position
        $grid[$pick['alt']['period_id']][$pick['alt']['day']] = $old;
        if ($old['teacher_id']) {
            $teacherGrid[$old['teacher_id']][$pick['alt']['period_id'] . '-' . $pick['alt']['day']] = true;
        }

        // Place new req in the freed position
        $grid[$pick['period_id']][$pick['day']] = [
            'subject_id'     => $req->subject_id,
            'teacher_id'     => $req->teacher_id,
            'room_id'        => $req->preferred_room_id,
            'is_block_start' => false,
            'block_pair'     => false,
        ];
        if ($req->teacher_id) {
            $teacherGrid[$req->teacher_id][$pick['period_id'] . '-' . $pick['day']] = true;
        }

        return ['grid' => $grid, 'teacherGrid' => $teacherGrid];
    }

    // ── Copy ──────────────────────────────────────────────────────────────

    public function copyTimetable(int $fromClassId, int $toClassId, int $schoolId, ?int $termId = null): int
    {
        $query = TimetableSlot::where('class_id', $fromClassId)->where('school_id', $schoolId);
        if ($termId) $query->where('term_id', $termId);
        $slots = $query->get();

        TimetableSlot::where('class_id', $toClassId)->where('school_id', $schoolId)
            ->when($termId, fn($q) => $q->where('term_id', $termId))
            ->delete();

        $count = 0;
        foreach ($slots as $slot) {
            TimetableSlot::create([
                'school_id'  => $schoolId,
                'period_id'  => $slot->period_id,
                'class_id'   => $toClassId,
                'day'        => $slot->day,
                'subject_id' => $slot->subject_id,
                'teacher_id' => $slot->teacher_id,
                'room_id'    => $slot->room_id,
                'term_id'    => $slot->term_id,
            ]);
            $count++;
        }

        return $count;
    }

    // ── Versioning ────────────────────────────────────────────────────────

    public function saveVersion(int $schoolId, string $name, ?int $termId = null): TimetableVersion
    {
        $query = TimetableSlot::where('school_id', $schoolId)
            ->with(['period', 'class_', 'subject', 'teacher']);
        if ($termId) $query->where('term_id', $termId);

        $slots = $query->get()->map(fn($s) => [
            'period_id'  => $s->period_id,
            'class_id'   => $s->class_id,
            'subject_id' => $s->subject_id,
            'teacher_id' => $s->teacher_id,
            'room_id'    => $s->room_id,
            'day'        => $s->day,
            'term_id'    => $s->term_id,
        ])->toArray();

        return TimetableVersion::create([
            'school_id'  => $schoolId,
            'term_id'    => $termId,
            'name'       => $name,
            'snapshot'   => $slots,
            'created_by' => auth()->user()?->id,
        ]);
    }

    /**
     * Restore a version snapshot — scoped to the version's term_id.
     * Only slots for the version's term are deleted and replaced,
     * leaving all other terms untouched.
     */
    public function restoreVersion(TimetableVersion $version): int
    {
        return DB::transaction(function () use ($version) {
            // Delete only slots for this specific term (or all if no term)
            $deleteQuery = TimetableSlot::where('school_id', $version->school_id);
            if ($version->term_id) {
                $deleteQuery->where('term_id', $version->term_id);
            } else {
                $deleteQuery->whereNull('term_id');
            }
            $deleteQuery->delete();

            $count = 0;
            foreach ($version->snapshot as $slot) {
                TimetableSlot::create(array_merge($slot, ['school_id' => $version->school_id]));
                $count++;
            }

            return $count;
        });
    }

    // ── Analytics ─────────────────────────────────────────────────────────

    public function analytics(int $schoolId): array
    {
        $periodsCount  = TimetablePeriod::where('school_id', $schoolId)->teachable()->count();
        $daysCount     = count(TimetableSlot::activeDays());
        $totalCapacity = $periodsCount * $daysCount;

        $teacherUtil = DB::table('timetable_slots')
            ->join('users', 'users.id', '=', 'timetable_slots.teacher_id')
            ->where('timetable_slots.school_id', $schoolId)
            ->whereNotNull('timetable_slots.teacher_id')
            ->selectRaw('users.name as teacher, COUNT(*) as periods')
            ->groupBy('timetable_slots.teacher_id', 'users.name')
            ->orderByDesc('periods')
            ->get()
            ->map(fn($r) => [
                'teacher'     => $r->teacher,
                'periods'     => $r->periods,
                'utilization' => $totalCapacity > 0 ? round(($r->periods / $totalCapacity) * 100) : 0,
            ]);

        $subjectDist = DB::table('timetable_slots')
            ->join('subjects', 'subjects.id', '=', 'timetable_slots.subject_id')
            ->where('timetable_slots.school_id', $schoolId)
            ->whereNotNull('timetable_slots.subject_id')
            ->selectRaw('subjects.name as subject, COUNT(*) as count')
            ->groupBy('timetable_slots.subject_id', 'subjects.name')
            ->orderByDesc('count')
            ->get();

        $peakLoad = DB::table('timetable_slots')
            ->join('timetable_periods', 'timetable_periods.id', '=', 'timetable_slots.period_id')
            ->where('timetable_slots.school_id', $schoolId)
            ->selectRaw('timetable_periods.name as period, timetable_periods.start_time, timetable_periods.end_time, timetable_slots.period_id, COUNT(*) as total, COUNT(DISTINCT timetable_slots.day) as day_count')
            ->groupBy('timetable_slots.period_id', 'timetable_periods.name', 'timetable_periods.start_time', 'timetable_periods.end_time')
            ->orderBy('timetable_periods.start_time')
            ->get()
            ->map(fn($r) => [
                'period' => $r->period,
                'time'   => substr($r->start_time, 0, 5) . ' – ' . substr($r->end_time, 0, 5),
                'count'  => $r->total,
                'avg'    => round($r->total / max(1, $r->day_count), 1),
            ]);

        $rooms   = TimetableRoom::where('school_id', $schoolId)->where('is_active', true)->get();
        $roomUtil = $rooms->map(fn($r) => [
            'room'        => $r->name,
            'type'        => TimetableRoom::TYPES[$r->type] ?? $r->type,
            'utilization' => $r->utilizationRate(),
        ]);

        $classFills = DB::table('timetable_slots')
            ->where('school_id', $schoolId)
            ->selectRaw('class_id, COUNT(*) as filled')
            ->groupBy('class_id')
            ->pluck('filled', 'class_id');
        $classes = SchoolClass::where('is_active', true)->where('school_id', $schoolId)->get();
        $classCoverage = $classes->map(fn($c) => [
            'class'      => $c->name,
            'filled'     => (int) ($classFills[$c->id] ?? 0),
            'total'      => $totalCapacity,
            'percentage' => $totalCapacity > 0 ? round((($classFills[$c->id] ?? 0) / $totalCapacity) * 100) : 0,
        ]);

        return compact('teacherUtil', 'subjectDist', 'peakLoad', 'roomUtil', 'classCoverage', 'totalCapacity');
    }

    // ── Available teachers for substitution ───────────────────────────────

    public function availableTeachers(int $periodId, string $day): Collection
    {
        $busyTeacherIds = TimetableSlot::where('period_id', $periodId)
            ->where('day', $day)
            ->whereNotNull('teacher_id')
            ->pluck('teacher_id');

        $all = User::where('is_active', true)
            ->whereNotIn('id', $busyTeacherIds)
            ->orderBy('name')
            ->get(['id', 'name', 'teacher_availability']);

        return $all->filter(function ($t) use ($periodId, $day) {
            return !TeacherAvailability::fromUser($t)->isUnavailable($day, $periodId);
        })->values();
    }
}
