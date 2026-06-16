<?php
namespace App\Console\Commands;

use App\Models\{Student, Term};
use App\Notifications\LowAttendanceNotification;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SendAttendanceAlerts extends Command
{
    protected $signature   = 'attendance:alerts {--threshold=75 : Attendance % below which an alert is sent} {--dry-run : Preview without sending}';
    protected $description = 'Send low-attendance notifications to guardians of at-risk students.';

    public function handle(): int
    {
        $threshold = (int) $this->option('threshold');
        $dry       = $this->option('dry-run');

        $term = Term::where('is_active', true)->first();
        if (!$term) {
            $this->warn('No active term found.');
            return Command::SUCCESS;
        }

        $totalDays = (int) (DB::table('attendances')
            ->where('term_id', $term->id)->where('attendee_type', 'student')
            ->selectRaw('COUNT(DISTINCT date) as days')->value('days') ?? 0);

        if ($totalDays === 0) {
            $this->info('No attendance data for active term.');
            return Command::SUCCESS;
        }

        $atRisk = DB::table('attendances')
            ->where('term_id', $term->id)
            ->where('attendee_type', 'student')
            ->selectRaw('student_id, SUM(status = "present") as present_count')
            ->groupBy('student_id')
            ->havingRaw('(SUM(status = "present") / ?) * 100 < ?', [$totalDays, $threshold])
            ->get()
            ->keyBy('student_id');

        if ($atRisk->isEmpty()) {
            $this->info("No students below {$threshold}% attendance. No alerts sent.");
            return Command::SUCCESS;
        }

        $this->info("Found {$atRisk->count()} at-risk students in {$term->name}.");

        Student::whereIn('id', $atRisk->keys())
            ->with('guardians.user')
            ->chunkById(50, function ($students) use ($atRisk, $totalDays, $term, $dry) {
                foreach ($students as $student) {
                    $presentDays = (int) $atRisk[$student->id]->present_count;
                    $pct         = (int) round(($presentDays / $totalDays) * 100);

                    $this->line("  {$student->full_name}: {$pct}% ({$presentDays}/{$totalDays})");

                    if ($dry) continue;

                    $notification = new LowAttendanceNotification(
                        student:     $student,
                        pct:         $pct,
                        totalDays:   $totalDays,
                        presentDays: $presentDays,
                        termName:    $term->name,
                    );

                    foreach ($student->guardians as $guardian) {
                        if ($guardian->user) {
                            $guardian->user->notify(clone $notification);
                        }
                    }
                }
            });

        if ($dry) $this->warn('[dry-run] No notifications sent.');
        else $this->info('Alerts dispatched successfully.');

        return Command::SUCCESS;
    }
}
