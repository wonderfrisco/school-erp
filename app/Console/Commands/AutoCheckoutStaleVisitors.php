<?php

namespace App\Console\Commands;

use App\Services\VisitorService;
use Illuminate\Console\Command;

class AutoCheckoutStaleVisitors extends Command
{
    protected $signature = 'visitors:auto-checkout';
    protected $description = 'Auto check-out any visitor still on site from a previous day.';

    public function handle(VisitorService $visitors): void
    {
        $count = $visitors->autoCheckoutStale();
        $this->info("Auto checked-out {$count} stale visitor(s).");
    }
}
