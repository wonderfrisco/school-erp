<?php

namespace App\Services;

use App\Models\House;
use App\Models\HousePoint;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class HouseService
{
    public function __construct(private AuditService $audit) {}

    /**
     * Auto-assign a house to a student (day or boarding).
     * Supports four algorithms stored in school settings:
     *   round_robin       – cycles through houses in order of house_number / name
     *   gender_balanced   – least-occupied gender-matched house (default behaviour)
     *   capacity_based    – house with most remaining capacity
     *   manual            – skip auto-assignment entirely
     *
     * Day students never take a boarding bed, so they always land in the
     * least-occupied gender-matched house regardless of capacity/closed status
     * — houses double as the whole-school "house system" used for points and
     * competitions, not just boarding accommodation.
     *
     * Boarding students go through the normal open/non-full houses first. If
     * every eligible house is full or closed, they are still placed (so they
     * belong to a house for records/points) but flagged `is_full = true` —
     * "pending" a bed becoming available — rather than left unassigned.
     *
     * The day-student and overflow/"pending" behaviour above only applies to
     * students going through the admission form / admit-student flow. Bulk
     * data migrations (Full Migration import) pass $allowOverflow = false to
     * get the original, simpler behaviour: boarding students only, no house
     * when every eligible house is full/closed, day students never touched.
     */
    public function autoAssign(Student $student, ?int $activeYearId = null, bool $allowOverflow = true): ?House
    {
        $isBoarding = $student->status === 'Boarding';
        if (! $allowOverflow && ! $isBoarding) {
            return null;
        }

        $school = $student->school;
        $algorithm = $school?->getSetting('house_assignment_algorithm', 'gender_balanced');

        if ($algorithm === 'manual') {
            return null;
        }

        $mode = $school?->getSetting('housing_mode', $school?->housing_mode ?? 'mixed');
        $studentGender = strtolower($student->gender ?? '');

        $liveCount = fn ($q) => $q->where('is_active', true)
            ->when($activeYearId, fn ($q) => $q->where('academic_year_id', $activeYearId));

        $schoolHouses = fn () => House::where('school_id', $student->school_id);

        $applyGender = function ($query) use ($mode, $studentGender) {
            return $mode === 'gender'
                ? $query->where('gender', $studentGender)
                : $query->where(fn ($q) => $q->where('gender', $studentGender)->orWhere('gender', 'mixed'));
        };

        $overflow = false;

        if ($isBoarding) {
            // Preferred path: an open house with a free bed, per the school's algorithm
            $base = (clone $schoolHouses())->where('is_closed', false)->available($activeYearId);
            $genderQuery = $applyGender(clone $base);

            $house = match ($algorithm) {
                'round_robin' => (clone $genderQuery)
                    ->withCount(['students as live_count' => $liveCount])
                    ->orderBy('house_number')->orderBy('name')->first(),

                'capacity_based' => (clone $genderQuery)
                    ->withCount(['students as live_count' => $liveCount])
                    ->orderByRaw('(capacity - live_count) DESC')->first(),

                default => (clone $genderQuery) // gender_balanced
                    ->withCount(['students as live_count' => $liveCount])
                    ->orderBy('live_count')->first(),
            };

            // Fallback: any open, non-full house if gender-scoped query finds nothing
            if (! $house) {
                $house = (clone $base)
                    ->withCount(['students as live_count' => $liveCount])
                    ->orderBy('live_count')->first();
            }

            // Every eligible house is full or closed — place anyway, pending a bed.
            // (Skipped for imports: $allowOverflow = false keeps the legacy
            // behaviour of leaving the student unassigned in this situation.)
            if (! $house && $allowOverflow) {
                $genderAny = $applyGender(clone $schoolHouses());
                $house = $genderAny->withCount(['students as live_count' => $liveCount])
                    ->orderBy('live_count')->first();
                $overflow = (bool) $house;
            }
        } else {
            // Day student: capacity/closed don't apply — least-occupied gender match.
            // (Only reached when $allowOverflow is true — see early return above.)
            $genderQuery = $applyGender($schoolHouses());
            $house = $genderQuery->withCount(['students as live_count' => $liveCount])
                ->orderBy('live_count')->first();
        }

        // Last resort: no house matches the student's gender at all. Only for
        // the new (non-import) flow — legacy behaviour has no such fallback.
        if (! $house && $allowOverflow) {
            $house = $schoolHouses()->withCount(['students as live_count' => $liveCount])
                ->orderBy('live_count')->first();
            $overflow = $overflow || ($isBoarding && (bool) $house);
        }

        if ($house) {
            $student->update([
                'house_id' => $house->id,
                'is_full' => $overflow,
            ]);
            $house->increment('current_count');
            $this->audit->log($overflow ? 'house.overflow_assigned' : 'house.auto_assigned', $student, null, [
                'house_id' => $house->id, 'house_name' => $house->name, 'overflow' => $overflow,
            ]);
        }

        return $house;
    }

    /**
     * Manually move a student to a different house.
     * Adjusts current_count on both old and new house atomically.
     * Clears the `is_full` "pending a bed" flag — a staff-confirmed placement
     * is the official notification that the student can report to boarding.
     */
    public function manualReassign(Student $student, House $newHouse, User $reassignedBy): void
    {
        $actorId = $reassignedBy->id;
        DB::transaction(function () use ($student, $newHouse, $actorId) {
            $oldHouseId = $student->house_id;

            if ($oldHouseId && $oldHouseId !== $newHouse->id) {
                House::where('id', $oldHouseId)->decrement('current_count');
            }

            $student->update(['house_id' => $newHouse->id, 'is_full' => false]);

            if (! $oldHouseId || $oldHouseId !== $newHouse->id) {
                $newHouse->increment('current_count');
            }

            $this->audit->log('house.student_reassigned', $student,
                ['house_id' => $oldHouseId],
                ['house_id' => $newHouse->id, 'house_name' => $newHouse->name,
                    'reassigned_by' => $actorId]
            );
        });
    }

    /**
     * Remove a student from their current house without assigning a new one.
     */
    public function unassign(Student $student, User $removedBy): void
    {
        $oldHouseId = $student->house_id;
        if (! $oldHouseId) {
            return;
        }

        $actorId = $removedBy->id;
        DB::transaction(function () use ($student, $oldHouseId, $actorId) {
            $student->update(['house_id' => null, 'is_full' => false]);
            House::where('id', $oldHouseId)->decrement('current_count');
            $this->audit->log('house.student_unassigned', $student,
                ['house_id' => $oldHouseId],
                ['house_id' => null, 'removed_by' => $actorId]
            );
        });
    }

    /**
     * Move multiple students to a target house in one transaction.
     * Returns the count of students actually moved.
     */
    public function bulkTransfer(array $studentIds, House $targetHouse, User $movedBy): int
    {
        $actorId = $movedBy->id;

        return DB::transaction(function () use ($studentIds, $targetHouse, $actorId) {
            $students = Student::whereIn('id', $studentIds)
                ->where('school_id', $targetHouse->school_id)
                ->get();

            $moved = 0;
            foreach ($students as $student) {
                $oldHouseId = $student->house_id;
                if ($oldHouseId === $targetHouse->id) {
                    continue;
                }

                if ($oldHouseId) {
                    House::where('id', $oldHouseId)->decrement('current_count');
                }
                $student->update(['house_id' => $targetHouse->id, 'is_full' => false]);
                $targetHouse->increment('current_count');
                $moved++;
            }

            if ($moved > 0) {
                $this->audit->log('house.bulk_transfer', $targetHouse, null, [
                    'student_ids' => $studentIds, 'count' => $moved, 'moved_by' => $actorId,
                ]);
            }

            return $moved;
        });
    }

    /**
     * Award or deduct points for a house.
     */
    public function awardPoints(House $house, int $points, string $category, ?string $description, User $awardedBy): HousePoint
    {
        $actorId = $awardedBy->id;
        $point = HousePoint::create([
            'school_id' => $house->school_id,
            'house_id' => $house->id,
            'awarded_by' => $actorId,
            'points' => $points,
            'category' => $category,
            'description' => $description,
            'awarded_at' => now()->toDateString(),
        ]);

        $this->audit->log('house.points_awarded', $house, null, [
            'points' => $points, 'category' => $category, 'awarded_by' => $actorId,
        ]);

        return $point;
    }

    /**
     * Recalculate and persist current_count for one house from live student records.
     */
    public function syncCount(House $house, ?int $activeYearId = null): void
    {
        $count = $house->students()
            ->where('is_active', true)
            ->when($activeYearId, fn ($q) => $q->where('academic_year_id', $activeYearId))
            ->count();

        $house->update(['current_count' => $count]);
    }

    /**
     * Recalculate current_count for every house in a school.
     * Returns the number of houses updated.
     */
    public function syncAllCounts(int $schoolId, ?int $activeYearId = null): int
    {
        $houses = House::where('school_id', $schoolId)->get();
        foreach ($houses as $house) {
            $this->syncCount($house, $activeYearId);
        }

        return $houses->count();
    }
}
