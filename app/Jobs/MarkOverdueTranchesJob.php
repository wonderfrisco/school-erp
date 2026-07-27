<?php

namespace App\Jobs;

use App\Services\FeePaymentPlanService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class MarkOverdueTranchesJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public function handle(FeePaymentPlanService $service): void
    {
        $marked = $service->markOverdueTranches();
        Log::info("MarkOverdueTranchesJob: {$marked} tranches marked overdue and SMS sent.");
    }
}
