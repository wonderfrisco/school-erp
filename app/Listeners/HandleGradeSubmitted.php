<?php
namespace App\Listeners;

use App\Events\GradeSubmitted;
use App\Services\AuditService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Log;

class HandleGradeSubmitted implements ShouldQueue
{
    public string $queue = 'default';
    public int    $tries = 3;

    public function __construct(private AuditService $audit) {}

    public function handle(GradeSubmitted $event): void
    {
        $this->audit->log('grades.submitted', null, null, [
            'subject_id'       => $event->subjectId,
            'class_id'         => $event->classId,
            'term_id'          => $event->termId,
            'academic_year_id' => $event->academicYearId,
            'submitted_by'     => $event->submittedBy,
            'count'            => $event->count,
        ]);
    }

    public function failed(GradeSubmitted $event, \Throwable $e): void
    {
        Log::error("HandleGradeSubmitted failed for subject {$event->subjectId} class {$event->classId}: " . $e->getMessage());
    }
}
