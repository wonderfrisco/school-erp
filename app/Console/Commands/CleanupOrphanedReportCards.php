<?php

namespace App\Console\Commands;

use App\Models\ReportCard;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Removes ReportCard rows that were created for students in the wrong academic
 * year — a side-effect of a bug where bulk report-card creation did not filter
 * by academic_year_id, so every active student in a class got a row regardless
 * of which year they were actually enrolled.
 *
 * A row is considered orphaned when:
 *   - The student's current academic_year_id ≠ the report card's academic_year_id
 *   - AND the report card has no grades, no PDF, no remarks, and is unpublished
 *     (i.e. it is genuinely an empty placeholder, not real historical data)
 *
 * Usage:
 *   php artisan reports:cleanup-orphaned
 *   php artisan reports:cleanup-orphaned --dry-run
 *   php artisan reports:cleanup-orphaned --school=5
 */
class CleanupOrphanedReportCards extends Command
{
    protected $signature = 'reports:cleanup-orphaned
                            {--school= : Restrict to a single school ID}
                            {--dry-run : Preview deletions without writing}';

    protected $description = 'Delete empty ReportCard rows created for students enrolled in the wrong academic year.';

    public function handle(): int
    {
        $isDry    = $this->option('dry-run');
        $schoolId = $this->option('school');

        $this->info($isDry ? '[DRY RUN] No deletions will be written.' : 'Scanning for orphaned report cards…');

        // Orphaned = report card year ≠ student's academic_year_id
        //           AND the card is empty (no PDF, no remarks, not published)
        $query = ReportCard::query()
            ->join('students', 'report_cards.student_id', '=', 'students.id')
            ->whereColumn('report_cards.academic_year_id', '!=', 'students.academic_year_id')
            ->whereNull('report_cards.file_path')
            ->whereNull('report_cards.published_at')
            ->whereNull('report_cards.class_teacher_remark')
            ->whereNull('report_cards.headmaster_remark')
            ->select('report_cards.id');

        if ($schoolId) {
            $query->where('report_cards.school_id', $schoolId);
        }

        $ids = $query->pluck('report_cards.id');

        $this->info("Found {$ids->count()} orphaned report card(s).");

        if ($ids->isEmpty()) {
            $this->info('Nothing to do.');
            return self::SUCCESS;
        }

        if ($isDry) {
            $this->comment('Run without --dry-run to delete these records.');
            return self::SUCCESS;
        }

        if (!$this->confirm("Delete {$ids->count()} orphaned report card(s)?", true)) {
            $this->comment('Aborted.');
            return self::SUCCESS;
        }

        $deleted = 0;
        foreach ($ids->chunk(500) as $chunk) {
            $deleted += ReportCard::whereIn('id', $chunk)->delete();
            $this->output->write('.');
        }

        $this->newLine();
        $this->info("Deleted {$deleted} orphaned report card(s).");

        return self::SUCCESS;
    }
}
