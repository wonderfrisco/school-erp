<?php
namespace App\Events;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class GradeSubmitted
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly int $subjectId,
        public readonly int $classId,
        public readonly int $termId,
        public readonly int $academicYearId,
        public readonly int $submittedBy,
        public readonly int $count,
    ) {}
}
