<?php

namespace App\Services;

use App\Models\{House, Student, User};
use Illuminate\Support\Facades\DB;

class HouseService
{
    /**
     * Auto-assign a house to a boarding student.
     * Only runs for Boarding students; Day students are skipped.
     * Uses a live subquery count — never relies on the cached current_count.
     */
    public function autoAssign(Student $student, ?int $activeYearId = null): ?House
    {
        if ($student->status !== 'Boarding') return null;

        $school        = $student->school;
        $mode          = $school?->getSetting('housing_mode', $school?->housing_mode ?? 'mixed');
        $studentGender = strtolower($student->gender ?? '');

        $base = House::where('school_id', $student->school_id)
            ->where('is_closed', false)
            ->available($activeYearId);

        // Gender-aware query
        $query = $mode === 'gender'
            ? (clone $base)->where('gender', $studentGender)
            : (clone $base)->where(fn($q) => $q->where('gender', $studentGender)->orWhere('gender', 'mixed'));

        $liveCount = fn($q) => $q->where('is_active', true)
            ->when($activeYearId, fn($q) => $q->where('academic_year_id', $activeYearId));

        // Least-occupied gender-matched house
        $house = $query->withCount(['students as live_count' => $liveCount])->orderBy('live_count')->first();

        // Fallback: any non-full open house
        if (!$house) {
            $house = (clone $base)->withCount(['students as live_count' => $liveCount])->orderBy('live_count')->first();
        }

        if ($house) {
            $student->update(['house_id' => $house->id]);
            $house->increment('current_count');
            app(AuditService::class)->log('house.auto_assigned', $student, null, [
                'house_id' => $house->id, 'house_name' => $house->name,
            ]);
        }

        return $house;
    }

    /**
     * Manually move a student to a different house.
     * Adjusts current_count on both old and new house atomically.
     */
    public function manualReassign(Student $student, House $newHouse, User $reassignedBy): void
    {
        DB::transaction(function () use ($student, $newHouse) {
            $oldHouseId = $student->house_id;

            if ($oldHouseId && $oldHouseId !== $newHouse->id) {
                House::where('id', $oldHouseId)->decrement('current_count');
            }

            $student->update(['house_id' => $newHouse->id]);

            if (!$oldHouseId || $oldHouseId !== $newHouse->id) {
                $newHouse->increment('current_count');
            }

            app(AuditService::class)->log('house.student_reassigned', $student,
                ['house_id' => $oldHouseId],
                ['house_id' => $newHouse->id, 'house_name' => $newHouse->name]
            );
        });
    }

    /**
     * Recalculate and persist current_count for one house from live student records.
     */
    public function syncCount(House $house, ?int $activeYearId = null): void
    {
        $count = $house->students()
            ->where('is_active', true)
            ->when($activeYearId, fn($q) => $q->where('academic_year_id', $activeYearId))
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
