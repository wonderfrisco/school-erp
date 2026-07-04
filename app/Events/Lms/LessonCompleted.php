<?php

namespace App\Events\Lms;

use App\Models\{LmsLesson, Student};
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class LessonCompleted
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly Student   $student,
        public readonly LmsLesson $lesson,
    ) {}
}
