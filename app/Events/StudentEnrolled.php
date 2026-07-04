<?php
namespace App\Events;
use App\Models\Student;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class StudentEnrolled
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly Student $student,
        public readonly string  $source = 'manual', // 'manual' | 'import'
    ) {}
}
