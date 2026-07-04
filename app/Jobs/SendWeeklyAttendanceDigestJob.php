<?php

namespace App\Jobs;
use Illuminate\Support\Facades\Log;

use App\Services\AttendanceAlertService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SendWeeklyAttendanceDigestJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries   = 2;
    public int $timeout = 300;

    public function handle(AttendanceAlertService $alertService): void
    {
        $alertService->sendWeeklyDigests();
    }

    public function failed(\Throwable $e): void
    {
        Log::error('SendWeeklyAttendanceDigestJob permanently failed: ' . $e->getMessage());
    }
}