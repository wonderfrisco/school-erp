<?php

namespace App\Jobs;

use App\Models\School;
use App\Services\SmsService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/** A text held back during the school's quiet hours, sent when they end. */
class SendDeferredSmsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 80;

    /** @param  list<string>  $phones */
    public function __construct(public int $schoolId, public array $phones, public string $message, public ?int $senderId = null)
    {
        $this->onQueue(config('school-erp.queues.notifications', 'notifications'));
    }

    public function retryUntil(): \DateTimeInterface
    {
        return now()->addDays(2);
    }

    public function handle(SmsService $sms): void
    {
        $school = School::find($this->schoolId);
        if (! $school) {
            return;
        }
        if ($until = $sms->quietHoursEnd($school)) {
            $this->release(max(60, (int) now()->diffInSeconds($until)));

            return;
        }

        // Large lists are split so no single job runs near the 90-second limit.
        foreach (array_chunk($this->phones, 300) as $i => $phones) {
            $i === 0
                ? $sms->sendMany($phones, $this->message, $school, null, $this->senderId)
                : self::dispatch($this->schoolId, $phones, $this->message, $this->senderId);
        }
    }
}
