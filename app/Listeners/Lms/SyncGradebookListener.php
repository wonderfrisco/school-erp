<?php

namespace App\Listeners\Lms;

use App\Events\Lms\SubmissionGraded;
use App\Jobs\SyncLmsGradebookJob;
use Illuminate\Contracts\Queue\ShouldQueue;

class SyncGradebookListener implements ShouldQueue
{
    public string $queue = 'reports';

    public function handle(SubmissionGraded $event): void
    {
        SyncLmsGradebookJob::dispatch($event->submission)->onQueue($this->queue);
    }
}
