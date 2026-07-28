<?php

namespace App\Jobs;

use App\Models\Visitor;
use App\Services\{NotificationService, SmsService};
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\{InteractsWithQueue, SerializesModels};
use Illuminate\Support\Facades\Log;

class NotifyHostVisitorArrivedJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $timeout = 60;

    public function __construct(public Visitor $visitor)
    {
        $this->onQueue(config('school-erp.queues.notifications', 'notifications'));
    }

    public function handle(SmsService $sms): void
    {
        $this->visitor->load('host.user');
        $host = $this->visitor->host;

        if (!$host) {
            return;
        }

        if ($host->user) {
            NotificationService::send(
                $host->user,
                'visitor_arrived',
                'Visitor Has Arrived',
                "{$this->visitor->visitor_name} is at reception to see you. Purpose: {$this->visitor->purpose}",
                ['priority' => 'info', 'module' => 'visitors', 'icon' => 'user']
            );
        }

        if ($host->phone_number) {
            try {
                $sms->send(
                    $host->phone_number,
                    "You have a visitor at reception: {$this->visitor->visitor_name} ({$this->visitor->purpose}).",
                    $this->visitor->school
                );
            } catch (\Throwable $e) {
                Log::warning("Visitor host SMS failed: {$e->getMessage()}");
            }
        }
    }

    public function failed(\Throwable $exception): void
    {
        Log::error("NotifyHostVisitorArrivedJob failed for visitor={$this->visitor->id}: {$exception->getMessage()}");
    }
}
