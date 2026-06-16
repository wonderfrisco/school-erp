<?php

namespace App\Services;

use App\Models\ClassSubject;
use App\Models\Student;
use App\Models\StudentEnrolment;
use Illuminate\Support\Facades\DB;

class EnrolmentService
{
    /**
     * Create or update the enrolment record for a single student in a given year.
     * Safe to call on every student save — idempotent via updateOrCreate.
     */
    public function sync(Student $student, ?int $classId, ?int $streamId, ?int $academicYearId): void
    {
        if (!$classId || !$academicYearId) return;

        StudentEnrolment::updateOrCreate(
            ['student_id' => $student->id, 'academic_year_id' => $academicYearId],
            [
                'school_id'   => $student->school_id,
                'class_id'    => $classId,
                'stream_id'   => $streamId,
                'status'      => 'enrolled',
                'enrolled_at' => now(),
                'left_at'     => null,
            ]
        );
    }

    /**
     * Upsert enrolment rows for a batch of students assigned to the same class.
     * Used by bulk class assignment.
     */
    public function syncBulk(array $studentIds, int $classId, int $schoolId, int $academicYearId): void
    {
        if (empty($studentIds)) return;

        $now  = now();
        $rows = array_map(fn($id) => [
            'school_id'        => $schoolId,
            'student_id'       => $id,
            'class_id'         => $classId,
            'stream_id'        => null,
            'academic_year_id' => $academicYearId,
            'status'           => 'enrolled',
            'enrolled_at'      => $now,
            'left_at'          => null,
            'created_at'       => $now,
            'updated_at'       => $now,
        ], $studentIds);

        DB::table('student_enrolments')->upsert(
            $rows,
            ['student_id', 'academic_year_id'],
            ['class_id', 'stream_id', 'status', 'enrolled_at', 'left_at', 'updated_at']
        );
    }

    /**
     * Close open enrolments for promoted students then open new ones.
     * Called inside the promotion transaction.
     */
    public function promoteAll(array $studentIds, int $toClassId, int $schoolId, int $newAcademicYearId): void
    {
        if (empty($studentIds)) return;

        $now = now();

        // Mark old open enrolments as completed
        StudentEnrolment::whereIn('student_id', $studentIds)
            ->whereNull('left_at')
            ->update(['left_at' => $now, 'status' => 'completed', 'updated_at' => $now]);

        // Open new enrolments for the target class and year
        $rows = array_map(fn($id) => [
            'school_id'        => $schoolId,
            'student_id'       => $id,
            'class_id'         => $toClassId,
            'stream_id'        => null,
            'academic_year_id' => $newAcademicYearId,
            'status'           => 'enrolled',
            'enrolled_at'      => $now,
            'left_at'          => null,
            'created_at'       => $now,
            'updated_at'       => $now,
        ], $studentIds);

        DB::table('student_enrolments')->insertOrIgnore($rows);
    }

    /**
     * Close open enrolments for a batch of graduating students.
     * Sets status = 'completed' and left_at = now().
     */
    public function graduateAll(array $studentIds): void
    {
        if (empty($studentIds)) return;

        StudentEnrolment::whereIn('student_id', $studentIds)
            ->whereNull('left_at')
            ->update(['left_at' => now(), 'status' => 'completed', 'updated_at' => now()]);
    }

    /**
     * Reconcile student_subjects when a batch of students is promoted to a new class.
     *
     * Rules applied per student:
     *   1. Remove subjects no longer in the new class curriculum (subject removed from class).
     *   2. Update class_id to the new class on all remaining rows.
     *   3. Auto-add core and elective_mandatory subjects the student doesn't have yet.
     *   4. Individual elective_group choices are preserved unchanged.
     *   5. New elective_group subjects in the new class are NOT auto-added — the
     *      student (or admin) selects from them separately.
     *
     * Idempotent: safe to call more than once for the same promotion.
     * Uses insertOrIgnore — the UNIQUE(student_id, subject_id) constraint prevents duplicates.
     */
    public function reconcileSubjectsOnPromotion(array $studentIds, int $toClassId): void
    {
        if (empty($studentIds)) return;

        // Load the destination class's full subject list
        $newClassSubjects = ClassSubject::where('class_id', $toClassId)->get();

        // ── Step 2 always runs — keeps class_id current even if the new class
        //    has no subjects configured yet. Without this, students' existing
        //    student_subjects rows keep the old class_id and the grade entry
        //    whereHas filter finds nobody.
        DB::table('student_subjects')
            ->whereIn('student_id', $studentIds)
            ->update(['class_id' => $toClassId, 'updated_at' => now()]);

        // Steps 1 and 3 require knowledge of the new class curriculum.
        // If it is not set up yet, stop here — existing subject assignments
        // are preserved (just with the updated class_id above).
        if ($newClassSubjects->isEmpty()) return;

        $newSubjectIds = $newClassSubjects->pluck('subject_id')->all();

        // Subjects that every student in the class must have
        $autoAssign = $newClassSubjects
            ->whereIn('subject_type', ['core', 'elective_mandatory'])
            ->values();

        // ── Step 1: Remove subjects that no longer exist in the new class curriculum ──
        DB::table('student_subjects')
            ->whereIn('student_id', $studentIds)
            ->whereNotIn('subject_id', $newSubjectIds)
            ->delete();

        // ── Step 3: Auto-add missing core / mandatory subjects ──────────────────────
        if ($autoAssign->isEmpty()) return;

        $autoSubjectIds = $autoAssign->pluck('subject_id')->all();

        // Fetch all (student_id → [subject_ids]) pairs that already exist for the
        // auto-assign set, so we only insert genuinely missing rows.
        $existing = DB::table('student_subjects')
            ->whereIn('student_id', $studentIds)
            ->whereIn('subject_id', $autoSubjectIds)
            ->get(['student_id', 'subject_id'])
            ->groupBy('student_id')
            ->map(fn($rows) => $rows->pluck('subject_id')->all());

        $now      = now();
        $toInsert = [];

        foreach ($autoAssign as $cs) {
            foreach ($studentIds as $sid) {
                if (!in_array($cs->subject_id, $existing->get($sid, []), true)) {
                    $toInsert[] = [
                        'student_id'    => $sid,
                        'subject_id'    => $cs->subject_id,
                        'class_id'      => $toClassId,
                        'subject_type'  => $cs->subject_type,
                        'elective_group'=> $cs->elective_group,
                        'created_at'    => $now,
                        'updated_at'    => $now,
                    ];
                }
            }
        }

        // Chunk inserts to avoid oversized queries on large cohorts
        foreach (array_chunk($toInsert, 500) as $chunk) {
            DB::table('student_subjects')->insertOrIgnore($chunk);
        }
    }

    /**
     * Mark a student's open enrolment as closed with a given reason.
     */
    public function close(int $studentId, string $status = 'withdrawn'): void
    {
        StudentEnrolment::where('student_id', $studentId)
            ->whereNull('left_at')
            ->update(['left_at' => now(), 'status' => $status]);
    }
}
