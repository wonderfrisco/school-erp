<?php

namespace App\Jobs;

use App\Models\AlumniCampaign;
use App\Models\School;
use App\Services\SmsService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * Sends one alumni SMS campaign in the background, so a large send cannot
 * time out the admin's request half-way through.
 */
class SendAlumniBulkSmsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;      // never retry: a retry would re-send to everyone
    public int $timeout = 1800;

    /**
     * @param  array<int, string>  $phones  already normalised and de-duplicated
     */
    public function __construct(
        public int $schoolId,
        public array $phones,
        public string $message,
        public ?int $campaignId = null,
    ) {
        $this->onQueue(config('school-erp.queues.notifications', 'notifications'));
    }

    public function handle(SmsService $sms): void
    {
        $school = School::find($this->schoolId);
        if (! $school) {
            return;
        }

        $sent = $sms->sendBulk($this->phones, $this->message, $school);

        if ($this->campaignId) {
            AlumniCampaign::withoutGlobalScopes()->whereKey($this->campaignId)->update([
                'sent_count'  => $sent,
                'status'      => $sent > 0 || $this->phones === [] ? 'sent' : 'failed',
                'finished_at' => now(),
            ]);
        }

        Log::info('Alumni bulk SMS finished', [
            'school_id' => $this->schoolId,
            'recipients' => count($this->phones),
            'sent' => $sent,
        ]);
    }

    public function failed(\Throwable $e): void
    {
        Log::error('SendAlumniBulkSmsJob failed: '.$e->getMessage(), ['school_id' => $this->schoolId]);

        if ($this->campaignId) {
            AlumniCampaign::withoutGlobalScopes()->whereKey($this->campaignId)->update(['status' => 'failed', 'finished_at' => now()]);
        }
    }
}
