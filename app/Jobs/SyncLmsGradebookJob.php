<?php

namespace App\Jobs;

use App\Models\{LmsSubmission, Term, Grade};
use App\Models\AcademicYear;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\{InteractsWithQueue, SerializesModels};
use Illuminate\Support\Facades\DB;

class SyncLmsGradebookJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(private readonly LmsSubmission $submission) {}

    public function handle(): void
    {
        $assignment = $this->submission->assignment;
        $course     = $assignment->course;

        if (!$course->subject_id || !$course->class_id) return;

        $term = Term::where('is_active', true)->first();
        $year = AcademicYear::current();
        if (!$term || !$year) return;

        // Average all graded submissions for this student-course pair, not just the current one.
        $avgPct = LmsSubmission::where('student_id', $this->submission->student_id)
            ->whereHas('assignment', fn($q) => $q->where('course_id', $course->id))
            ->whereNotNull('score')
            ->selectRaw('AVG(score / NULLIF(lms_assignments.max_score, 0) * 100) as avg_pct')
            ->join('lms_assignments', 'lms_assignments.id', '=', 'lms_submissions.assignment_id')
            ->value('avg_pct') ?? 0;

        // Read school's configured CA weight (default 30%).
        $school   = $course->school ?? current_school();
        $caWeight = method_exists($school, 'caWeight') ? $school->caWeight() : 30;

        $classScore = round($avgPct / 100 * $caWeight, 2);

        DB::table('grades')->updateOrInsert(
            [
                'student_id'       => $this->submission->student_id,
                'subject_id'       => $course->subject_id,
                'class_id'         => $course->class_id,
                'term_id'          => $term->id,
                'academic_year_id' => $year->id,
            ],
            [
                'school_id'   => $course->school_id,
                'class_score' => $classScore,
                'updated_at'  => now(),
                'created_at'  => DB::raw('COALESCE(created_at, NOW())'),
            ]
        );
    }
}
