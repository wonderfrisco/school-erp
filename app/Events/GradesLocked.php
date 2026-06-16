<?php
namespace App\Events;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class GradesLocked {
    use Dispatchable, SerializesModels;
    public function __construct(
        public readonly int $classId,
        public readonly int $termId,
        public readonly int $academicYearId
    ) {}
}
