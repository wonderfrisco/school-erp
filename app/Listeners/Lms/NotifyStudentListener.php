<?php

namespace App\Listeners\Lms;

use App\Events\Lms\SubmissionGraded;
use App\Models\LmsNotification;
use Illuminate\Contracts\Queue\ShouldQueue;

class NotifyStudentListener implements ShouldQueue
{
    public string $queue = 'notifications';

    public function handle(SubmissionGraded $event): void
    {
        $submission = $event->submission;
        $assignment = $submission->assignment;

        LmsNotification::notify(
            $assignment->course_id,
            $submission->student_id,
            'assignment_graded',
            "Assignment graded: {$assignment->title}",
            "Score: {$submission->score}/{$assignment->max_score}",
            route('student.lms.assignment', $assignment),
        );
    }
}
