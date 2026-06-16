<?php

namespace App\Console\Commands;

use App\Models\{School, Student};
use App\Services\EnrolmentService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * One-time (and safe-to-rerun) command that reconciles every active student's
 * student_subjects rows with the class they are currently in.
 *
 * Run this once after deploying the reconcileSubjectsOnPromotion() fix to
 * repair any student whose subject data was not updated during a past promotion.
 *
 * Usage:
 *   php artisan subjects:reconcile-all
 *   php artisan subjects:reconcile-all --school=5          # single school
 *   php artisan subjects:reconcile-all --dry-run           # preview only
 */
class ReconcileStudentSubjects extends Command
{
    protected $signature = 'subjects:reconcile-all
                            {--school= : Restrict to a single school ID}
                            {--dry-run : Show what would be changed without writing}';

    protected $description = 'Reconcile student_subjects rows with each student\'s current class curriculum.';

    public function __construct(private EnrolmentService $enrolment)
    {
        parent::__construct();
    }

    public function handle(): int
    {
        $isDry     = $this->option('dry-run');
        $schoolId  = $this->option('school');

        $this->info($isDry ? '[DRY RUN] No changes will be written.' : 'Running reconciliation…');

        $schools = $schoolId
            ? School::where('id', $schoolId)->get()
            : School::all();

        $totalStudents  = 0;
        $totalReconciled = 0;

        foreach ($schools as $school) {
            $this->line("School: {$school->name} (#{$school->id})");

            // Process in chunks to avoid loading all students into memory
            Student::withoutGlobalScope('school')
                ->where('school_id', $school->id)
                ->where('is_active', true)
                ->whereNotNull('class_id')
                ->chunkById(200, function ($students) use ($isDry, &$totalStudents, &$totalReconciled) {
                    foreach ($students as $student) {
                        $totalStudents++;

                        if ($isDry) {
                            $totalReconciled++;
                            continue;
                        }

                        DB::transaction(function () use ($student) {
                            $this->enrolment->reconcileSubjectsOnPromotion(
                                [$student->id],
                                $student->class_id
                            );
                        });

                        $totalReconciled++;
                    }

                    $this->output->write('.');
                });

            $this->newLine();
        }

        $verb = $isDry ? 'Would reconcile' : 'Reconciled';
        $this->info("{$verb} {$totalReconciled} / {$totalStudents} students.");

        if ($isDry) {
            $this->comment('Run without --dry-run to apply changes.');
        }

        return self::SUCCESS;
    }
}
