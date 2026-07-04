<?php
namespace App\Events;
use App\Models\SchoolClass;
use App\Models\Term;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class AttendanceRecorded
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly SchoolClass $class,
        public readonly Term        $term,
        public readonly string      $date,
        public readonly int         $markedById,
        /** @var array<int, string> studentId => status */
        public readonly array       $entries,
    ) {}
}
