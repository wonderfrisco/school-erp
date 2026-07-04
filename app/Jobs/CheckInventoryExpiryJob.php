<?php
namespace App\Jobs;
use Illuminate\Support\Facades\Log;
use App\Services\InventoryService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\{InteractsWithQueue,SerializesModels};

class CheckInventoryExpiryJob implements ShouldQueue {
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;
    public int $tries = 2;

    public function handle(InventoryService $service): void {
        $service->checkExpiringBatches();
    }

    public function failed(\Throwable $e): void
    {
        Log::error('CheckInventoryExpiryJob permanently failed: ' . $e->getMessage());
    }
}