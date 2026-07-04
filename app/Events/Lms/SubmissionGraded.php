<?php

namespace App\Events\Lms;

use App\Models\LmsSubmission;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class SubmissionGraded
{
    use Dispatchable, SerializesModels;

    public function __construct(public readonly LmsSubmission $submission) {}
}
