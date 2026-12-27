<?php

namespace App\Jobs;

use App\Models\Alumni;
use App\Services\SmsService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/** Texts a new alumnus the link to the alumni portal (after graduation or sign-up approval). */
class SendAlumniWelcomeSmsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;

    public function __construct(public int $alumniId, public bool $approved = false)
    {
        $this->onQueue(config('school-erp.queues.notifications', 'notifications'));
    }

    public function handle(SmsService $sms): void
    {
        // Queue workers run without a tenant, so look the record up unscoped.
        $alumni = Alumni::withoutSchoolScope()->with('school')->find($this->alumniId);
        $phone  = $alumni?->smsPhone();
        if (! $alumni || ! $phone || ! $alumni->school) {
            return;
        }

        $school = $alumni->school;
        $url    = route('alumni.login', $school->slug);
        $first  = strtok($alumni->full_name, ' ');

        $message = $this->approved
            ? "Hello {$first}, your {$school->name} alumni sign-up has been approved. Log in with your index number at {$url}"
            : "Congratulations {$first}! You are now an alumnus of {$school->name}. Stay connected on the alumni portal: {$url} (log in with your index number).";

        $sms->send($phone, $message, $school);
    }

    public function failed(\Throwable $e): void
    {
        Log::error('SendAlumniWelcomeSmsJob failed: '.$e->getMessage(), ['alumni_id' => $this->alumniId]);
    }
}
