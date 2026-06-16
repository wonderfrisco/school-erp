<?php

namespace App\Services;

use App\Models\{Attendance, AttendanceAlert, School, Staff, Student, Term, User};
use App\Notifications\{ConsecutiveAbsenceNotification, LowAttendanceNotification};
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

class AttendanceAlertService
{
    // Alert thresholds (can be overridden via school settings later)
    public const LOW_ATTENDANCE_PCT   = 75;
    public const CONSECUTIVE_DAYS     = 3;
    public const ESCALATION_HOURS     = 48;  // escalate if unacknowledged after N hours

    /**
     * Run all alert checks for a single class/term after attendance is marked.
     * Designed to be called from ProcessAttendanceAlertsJob.
     */
    public function processClass(int $classId, int $termId): void
    {
        $term = Term::with('academicYear')->find($termId);
        if (!$term) return;

        $totalDays = $this->getTermDays($termId);
        if ($totalDays === 0) return;

        // Students in this class who have attendance data for the term
        $stats = DB::table('attendances')
            ->where('class_id', $classId)
            ->where('term_id', $termId)
            ->where('attendee_type', 'student')
            ->where('period', 0)
            ->selectRaw('student_id,
                SUM(status = "present") as present_days,
                COUNT(*) as marked_days')
            ->groupBy('student_id')
            ->get()
            ->keyBy('student_id');

        $studentIds = $stats->keys();
        Student::whereIn('id', $studentIds)
            ->with(['guardians.user', 'class'])
            ->chunkById(50, function ($students) use ($stats, $totalDays, $term) {
                foreach ($students as $student) {
                    $s           = $stats[$student->id];
                    $presentDays = (int) $s->present_days;
                    $pct         = (int) round(($presentDays / $totalDays) * 100);

                    if ($pct < self::LOW_ATTENDANCE_PCT) {
                        $this->upsertAlert($student, $term, 'low_attendance', $pct, $totalDays, $presentDays);
                    }

                    $this->checkConsecutiveAbsences($student, $term);
                }
            });
    }

    /**
     * Check for N+ consecutive absences up to today for the student in the given term.
     */
    public function checkConsecutiveAbsences(Student $student, Term $term): void
    {
        $recent = Attendance::where('student_id', $student->id)
            ->where('term_id', $term->id)
            ->where('attendee_type', 'student')
            ->where('period', 0)
            ->orderByDesc('date')
            ->limit(self::CONSECUTIVE_DAYS)
            ->pluck('status');

        if ($recent->count() < self::CONSECUTIVE_DAYS) return;

        $allAbsent = $recent->every(fn($s) => in_array($s, ['absent']));
        if (!$allAbsent) return;

        $totalDays = $this->getTermDays($term->id);
        $present   = Attendance::where('student_id', $student->id)
            ->where('term_id', $term->id)
            ->where('status', 'present')
            ->where('period', 0)
            ->count();

        $this->upsertAlert(
            $student, $term,
            'consecutive_absence',
            self::CONSECUTIVE_DAYS,
            $totalDays,
            $present,
            $recent->count()
        );
    }

    /**
     * Create or refresh an alert, then send notifications if this is a new alert.
     */
    private function upsertAlert(
        Student $student,
        Term $term,
        string $type,
        int $currentValue,
        int $totalDays,
        int $presentDays,
        ?int $consecutiveDays = null,
    ): AttendanceAlert {
        $isNew = false;

        $alert = AttendanceAlert::withoutGlobalScopes()->updateOrCreate(
            [
                'student_id' => $student->id,
                'term_id'    => $term->id,
                'type'       => $type,
            ],
            [
                'school_id'     => $student->school_id,
                'threshold'     => $type === 'consecutive_absence'
                    ? self::CONSECUTIVE_DAYS
                    : self::LOW_ATTENDANCE_PCT,
                'current_value' => $currentValue,
                'total_days'    => $totalDays,
                'present_days'  => $presentDays,
                // Preserve existing acknowledgement if value improved
                'acknowledged_at'   => null,
                'acknowledged_by'   => null,
            ],
        );

        // Notify guardians on first creation
        if ($alert->wasRecentlyCreated) {
            $this->notifyGuardians($student, $alert, $term);
        }

        return $alert;
    }

    /**
     * Send notifications to all guardians with linked user accounts.
     */
    private function notifyGuardians(Student $student, AttendanceAlert $alert, Term $term): void
    {
        $student->loadMissing('guardians.user');

        foreach ($student->guardians as $guardian) {
            if (!$guardian->user) continue;

            $notification = match ($alert->type) {
                'consecutive_absence' => new ConsecutiveAbsenceNotification(
                    student:        $student,
                    consecutiveDays: $alert->current_value,
                    termName:       $term->name,
                ),
                default => new LowAttendanceNotification(
                    student:     $student,
                    pct:         $alert->current_value,
                    totalDays:   $alert->total_days,
                    presentDays: $alert->present_days,
                    termName:    $term->name,
                ),
            };

            $guardian->user->notify($notification);
        }

        // Also notify admin/headmaster via database notification
        $adminUsers = User::whereHas('school', fn($q) => $q->where('id', $student->school_id))
            ->whereHas('roles', fn($q) => $q->whereIn('name', ['super_admin','admin','headmaster']))
            ->get();

        foreach ($adminUsers as $admin) {
            $admin->notify(match ($alert->type) {
                'consecutive_absence' => new ConsecutiveAbsenceNotification(
                    student:         $student,
                    consecutiveDays: $alert->current_value,
                    termName:        $term->name,
                ),
                default => new LowAttendanceNotification(
                    student:     $student,
                    pct:         $alert->current_value,
                    totalDays:   $alert->total_days,
                    presentDays: $alert->present_days,
                    termName:    $term->name,
                ),
            });
        }
    }

    /**
     * Escalate all unacknowledged alerts older than ESCALATION_HOURS.
     */
    public function escalateStale(): int
    {
        $cutoff = now()->subHours(self::ESCALATION_HOURS);
        $count  = 0;

        AttendanceAlert::whereNull('acknowledged_at')
            ->where(fn($q) => $q
                ->where('last_escalated_at', '<', $cutoff)
                ->orWhereNull('last_escalated_at')
            )
            ->where('escalation_level', '<', 3)
            ->with('student.school')
            ->chunkById(50, function ($alerts) use (&$count) {
                foreach ($alerts as $alert) {
                    $alert->increment('escalation_level');
                    $alert->update(['last_escalated_at' => now()]);
                    $count++;
                }
            });

        return $count;
    }

    /**
     * Send weekly digest to each guardian summarising their child's attendance.
     */
    public function sendWeeklyDigests(): int
    {
        $term = Term::where('is_active', true)->first();
        if (!$term) return 0;

        $totalDays = $this->getTermDays($term->id);
        if ($totalDays === 0) return 0;

        $count = 0;

        DB::table('attendances')
            ->where('term_id', $term->id)
            ->where('attendee_type', 'student')
            ->where('period', 0)
            ->selectRaw('student_id, SUM(status="present") as present_days')
            ->groupBy('student_id')
            ->orderBy('student_id')
            ->chunk(100, function ($rows) use ($totalDays, $term, &$count) {
                $studentIds = $rows->pluck('student_id');
                $students   = Student::whereIn('id', $studentIds)
                    ->with('guardians.user')
                    ->get()
                    ->keyBy('id');

                foreach ($rows as $row) {
                    $student = $students[$row->student_id] ?? null;
                    if (!$student) continue;

                    $pct = (int) round(($row->present_days / $totalDays) * 100);

                    foreach ($student->guardians as $guardian) {
                        if (!$guardian->user) continue;

                        $guardian->user->notify(new LowAttendanceNotification(
                            student:     $student,
                            pct:         $pct,
                            totalDays:   $totalDays,
                            presentDays: (int) $row->present_days,
                            termName:    $term->name,
                        ));
                        $count++;
                    }
                }
            });

        return $count;
    }

    // ── Helpers ──────────────────────────────────────────────────────────────

    private function getTermDays(int $termId): int
    {
        return (int) (DB::table('attendances')
            ->where('term_id', $termId)
            ->where('attendee_type', 'student')
            ->where('period', 0)
            ->selectRaw('COUNT(DISTINCT date) as days')
            ->value('days') ?? 0);
    }
}
