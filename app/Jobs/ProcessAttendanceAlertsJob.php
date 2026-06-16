<?php

namespace App\Jobs;

use App\Services\AttendanceAlertService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class ProcessAttendanceAlertsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries   = 3;
    public int $timeout = 120;

    public function __construct(
        private readonly int $classId,
        private readonly int $termId,
    ) {}

    public function handle(AttendanceAlertService $alertService): void
    {
        $alertService->processClass($this->classId, $this->termId);
    }
}
