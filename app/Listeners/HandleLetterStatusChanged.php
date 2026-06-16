<?php
namespace App\Listeners;
use App\Events\LetterStatusChanged;
use App\Jobs\SendLetterStatusNotificationJob;
use App\Services\AuditService;
use Illuminate\Contracts\Queue\ShouldQueue;

class HandleLetterStatusChanged implements ShouldQueue {
    public string $queue = 'default';
    public int $tries = 3;

    public function __construct(private AuditService $audit) {}

    public function handle(LetterStatusChanged $event): void {
        $letter = $event->letter;

        if (in_array($letter->status, ['approved','rejected','responded'])
            && $letter->notification_method !== 'none') {
            SendLetterStatusNotificationJob::dispatch($letter->id)->onQueue(config('school-erp.queues.notifications', 'notifications'));
        }

        $this->audit->log('letter.status_changed', $letter,
            ['status' => $event->oldStatus],
            ['status' => $letter->status]
        );
    }
}
