<?php

namespace App\Services;

use App\Jobs\ProcessAttendanceAlertsJob;
use App\Jobs\SendAbsenceSMSJob;
use App\Models\{Attendance, AttendanceEditLog, AttendanceExcuse, SchoolClass, Student, Term};
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class AttendanceService
{
    /**
     * Save a full class register for a given date/period.
     * Handles create-vs-update, audit logging, and backdated flagging.
     *
     * @param array $entries  [ student_id => ['status'=>'present','notes'=>''] ]
     * @return int number of records upserted
     */
    public function saveRegister(
        SchoolClass $class,
        Carbon $date,
        Term $term,
        int $academicYearId,
        int $markedById,
        array $entries,
        int $period = 0,
        ?int $subjectId = null,
    ): int {
        $isBackdated = $date->lt(today());
        $count       = 0;

        DB::transaction(function () use (
            $class, $date, $term, $academicYearId, $markedById,
            $entries, $period, $subjectId, $isBackdated, &$count
        ) {
            foreach ($entries as $studentId => $entry) {
                $studentId = (int) $studentId;
                $newStatus = $entry['status'];
                $notes     = $entry['notes'] ?? null;

                $existing = Attendance::where('student_id', $studentId)
                    ->whereDate('date', $date)
                    ->where('period', $period)
                    ->first();

                if ($existing) {
                    // Log the edit if status actually changed
                    if ($existing->status !== $newStatus) {
                        AttendanceEditLog::create([
                            'attendance_id' => $existing->id,
                            'changed_by'    => $markedById,
                            'old_status'    => $existing->status,
                            'new_status'    => $newStatus,
                            'reason'        => $entry['edit_reason'] ?? null,
                        ]);
                        $existing->update([
                            'status'    => $newStatus,
                            'notes'     => $notes,
                            'edited_at' => now(),
                            'edited_by' => $markedById,
                        ]);
                    }
                } else {
                    $att = Attendance::create([
                        'school_id'        => $class->school_id,
                        'class_id'         => $class->id,
                        'term_id'          => $term->id,
                        'academic_year_id' => $academicYearId,
                        'student_id'       => $studentId,
                        'attendee_type'    => 'student',
                        'date'             => $date,
                        'status'           => $newStatus,
                        'notes'            => $notes,
                        'period'           => $period,
                        'subject_id'       => $subjectId,
                        'marked_by'        => $markedById,
                        'marked_at'        => now(),
                        'is_backdated'     => $isBackdated,
                    ]);

                    if ($newStatus === 'absent') {
                        SendAbsenceSMSJob::dispatch($att)
                            ->onQueue(config('school-erp.queues.notifications', 'notifications'));
                    }
                }

                $count++;
            }
        });

        // Asynchronously check alert thresholds
        if ($period === 0) {
            ProcessAttendanceAlertsJob::dispatch($class->id, $term->id)
                ->onQueue(config('school-erp.queues.notifications', 'notifications'))
                ->delay(now()->addSeconds(10));
        }

        return $count;
    }

    /**
     * Mark every active student in a class as present for a given date.
     */
    public function markAllPresent(
        SchoolClass $class,
        Carbon $date,
        Term $term,
        int $academicYearId,
        int $markedById,
        int $period = 0,
    ): int {
        $students = Student::where('is_active', true)
            ->where(fn($q) => $q
                ->whereHas('enrolments', fn($e) => $e
                    ->where('class_id', $class->id)
                    ->where('academic_year_id', $term->academic_year_id ?? $academicYearId)
                )
                ->orWhere(fn($q2) => $q2
                    ->where('class_id', $class->id)
                    ->where('academic_year_id', $academicYearId)
                )
            )
            ->pluck('id');

        $entries = $students->mapWithKeys(fn($id) => [$id => ['status' => 'present']])->all();

        return $this->saveRegister($class, $date, $term, $academicYearId, $markedById, $entries, $period);
    }

    /**
     * Copy the most recent previous register for a class into $date.
     * Only copies dates where no record yet exists for $date.
     *
     * @return int number of records copied (0 if previous day not found)
     */
    public function copyPreviousRegister(
        SchoolClass $class,
        Carbon $date,
        Term $term,
        int $academicYearId,
        int $markedById,
        int $period = 0,
    ): int {
        // Find the most recent date with attendance for this class before $date
        $prevDate = Attendance::where('class_id', $class->id)
            ->where('term_id', $term->id)
            ->where('period', $period)
            ->whereDate('date', '<', $date)
            ->orderByDesc('date')
            ->value('date');

        if (!$prevDate) {
            return 0;
        }

        $previous = Attendance::where('class_id', $class->id)
            ->whereDate('date', $prevDate)
            ->where('period', $period)
            ->where('attendee_type', 'student')
            ->get();

        $entries = $previous->mapWithKeys(fn($a) => [
            $a->student_id => ['status' => $a->status, 'notes' => $a->notes],
        ])->all();

        return $this->saveRegister($class, $date, $term, $academicYearId, $markedById, $entries, $period);
    }

    /**
     * Mark all classes absent for a given date (school holiday / event).
     */
    public function bulkMarkHoliday(
        iterable $classes,
        Carbon $date,
        Term $term,
        int $academicYearId,
        int $markedById,
        string $notes = 'School Holiday',
    ): int {
        $total = 0;
        foreach ($classes as $class) {
            $students = Student::where('is_active', true)
                ->where(fn($q) => $q
                    ->whereHas('enrolments', fn($e) => $e
                        ->where('class_id', $class->id)
                        ->where('academic_year_id', $term->academic_year_id ?? $academicYearId)
                    )
                    ->orWhere(fn($q2) => $q2
                        ->where('class_id', $class->id)
                        ->where('academic_year_id', $academicYearId)
                    )
                )
                ->pluck('id');

            $entries = $students->mapWithKeys(
                fn($id) => [$id => ['status' => 'excused', 'notes' => $notes]]
            )->all();

            $total += $this->saveRegister($class, $date, $term, $academicYearId, $markedById, $entries);
        }
        return $total;
    }

    /**
     * Apply an approved excuse: update the attendance record status to 'excused'
     * and link the excuse.
     */
    public function applyExcuse(AttendanceExcuse $excuse, int $reviewerId): void
    {
        $att = Attendance::where('student_id', $excuse->student_id)
            ->whereDate('date', $excuse->date)
            ->where('period', 0)
            ->first();

        if ($att && $att->status === 'absent') {
            AttendanceEditLog::create([
                'attendance_id' => $att->id,
                'changed_by'    => $reviewerId,
                'old_status'    => $att->status,
                'new_status'    => 'excused',
                'reason'        => 'Excuse approved: ' . $excuse->reason,
            ]);

            $att->update([
                'status'    => 'excused',
                'excuse_id' => $excuse->id,
                'edited_at' => now(),
                'edited_by' => $reviewerId,
            ]);
        }
    }
}
