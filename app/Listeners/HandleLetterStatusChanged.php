<?php
namespace App\Listeners;
use App\Events\LetterStatusChanged;
use App\Jobs\SendLetterStatusNotificationJob;
use App\Services\AuditService;
use Illuminate\Contracts\Queue\ShouldQueue;

class HandleLetterStatusChanged implements ShouldQueue {
    public string $queue = 'notifications';
    public int $tries = 3;

    public function __construct(private AuditService $audit) {}

    public function handle(LetterStatusChanged $event): void {
        $letter = $event->letter;

        if (in_array($letter->status, ['approved', 'rejected', 'responded'])
            && $letter->notification_method !== 'none') {
            SendLetterStatusNotificationJob::dispatch($letter->id)->onQueue('notifications');
        }

        $this->audit->log('letter.status_changed', $letter,
            ['status' => $event->oldStatus],
            ['status' => $letter->status]
        );
    }

    public function failed(LetterStatusChanged $event, \Throwable $e): void
    {
        \Illuminate\Support\Facades\Log::error("HandleLetterStatusChanged failed for letter {$event->letter->id}: " . $e->getMessage());
    }
}
