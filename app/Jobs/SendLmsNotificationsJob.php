<?php

namespace App\Jobs;

use App\Models\{LmsEnrollment, LmsNotification};
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\{InteractsWithQueue, SerializesModels};

class SendLmsNotificationsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        private readonly int $courseId,
        private readonly string $type,
        private readonly string $title,
        private readonly ?string $message,
        private readonly ?string $link,
    ) {}

    public function handle(): void
    {
        $studentIds = LmsEnrollment::where('course_id', $this->courseId)
            ->where('status', 'active')
            ->pluck('student_id');

        foreach ($studentIds as $sid) {
            LmsNotification::create([
                'course_id'  => $this->courseId,
                'student_id' => $sid,
                'type'       => $this->type,
                'title'      => $this->title,
                'message'    => $this->message,
                'link'       => $this->link,
            ]);
        }
    }
}
