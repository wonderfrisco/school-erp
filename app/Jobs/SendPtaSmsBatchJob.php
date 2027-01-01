<?php

namespace App\Jobs;

use App\Models\School;
use App\Services\SmsService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Sends one batch of PTA SMS messages in the background, so a reminder to
 * thousands of parents cannot time out the admin's request.
 *
 * Each item is [phone, message|null, markId|null]. A null message uses the
 * batch's shared message. When $markTable is set, the row with markId gets
 * reminder_sent = true after its SMS is accepted.
 */
class SendPtaSmsBatchJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /** Only these tables may be marked, so a job payload can't touch anything else. */
    private const MARKABLE = ['pta_meeting_attendance', 'pta_dues'];

    public int $tries = 1;      // never retry: a retry would re-send to everyone in the batch
    public int $timeout = 900;

    /**
     * @param  array<int, array{0: string, 1: ?string, 2: int|list<int>|null}>  $items
     */
    public function __construct(
        public int $schoolId,
        public array $items,
        public ?string $message = null,
        public ?string $markTable = null,
    ) {
        $this->onQueue(config('school-erp.queues.notifications', 'notifications'));
    }

    public function handle(SmsService $sms): void
    {
        $school = School::find($this->schoolId);
        if (! $school) {
            return;
        }

        $markTable = in_array($this->markTable, self::MARKABLE, true) ? $this->markTable : null;
        $sent = 0;
        $marked = [];

        foreach ($this->items as [$phone, $message, $markId]) {
            // "14:00 – 16:00", curly quotes and the like would make it a Unicode SMS:
            // fewer letters per part, so more units per parent (and some routes drop it)
            $text = \App\Support\SmsText::toGsm((string) ($message ?? $this->message));
            if (! $phone || $text === '') {
                continue;
            }
            if ($sms->send($phone, $text, $school)) {
                $sent++;
                if ($markTable && $markId) {
                    // one id, or several (a parent's reminder covers all the bills they owe)
                    array_push($marked, ...(array) $markId);
                }
            }
        }

        if ($marked) {
            foreach (array_chunk($marked, 500) as $ids) {
                DB::table($markTable)->whereIn('id', $ids)->update(['reminder_sent' => true]);
            }
        }

        Log::info('PTA SMS batch finished', [
            'school_id' => $this->schoolId,
            'recipients' => count($this->items),
            'sent' => $sent,
        ]);
    }

    public function failed(\Throwable $e): void
    {
        Log::error('SendPtaSmsBatchJob failed: '.$e->getMessage(), ['school_id' => $this->schoolId]);
    }
}
