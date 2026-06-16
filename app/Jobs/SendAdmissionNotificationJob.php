<?php
namespace App\Jobs;

use App\Models\Student;
use App\Services\{AdmissionNotificationService, SmsService};
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\{InteractsWithQueue, SerializesModels};
use Illuminate\Support\Facades\Log;

class SendAdmissionNotificationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries   = 3;
    public int $timeout = 60;

    public function __construct(
        public Student $student,
        public string  $type,
        public array   $payload = []
    ) {
        $this->onQueue(config('queue.notification_queue', 'default'));
    }

    public function handle(): void
    {
        $this->student->load(['guardians','school']);
        $notifier = new AdmissionNotificationService(new SmsService());

        match ($this->type) {
            'submitted' => $notifier->notifyFormSubmitted($this->student),
            'approved'  => $notifier->notifyDocsApproved($this->student),
            'rejected'  => $notifier->notifyDocRejected($this->student, $this->payload['rejectedDocs'] ?? []),
            default     => Log::warning("Unknown notification type: {$this->type}"),
        };
    }

    public function failed(\Throwable $exception): void
    {
        Log::error("SendAdmissionNotificationJob failed [{$this->type}] student={$this->student->id}: " . $exception->getMessage());
    }
}
