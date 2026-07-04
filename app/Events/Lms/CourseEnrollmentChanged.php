<?php

namespace App\Events\Lms;

use App\Models\{LmsEnrollment, LmsCourse};
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class CourseEnrollmentChanged
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly LmsCourse    $course,
        public readonly LmsEnrollment $enrollment,
        public readonly string        $action, // 'enrolled' | 'dropped' | 'completed'
    ) {}
}
