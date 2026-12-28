<?php
namespace App\Jobs;

use App\Models\Letter;
use App\Services\LetterActivityService;
use App\Services\LetterSlaService;
use App\Services\SmsService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\{InteractsWithQueue, SerializesModels};
use Illuminate\Support\Facades\Mail;

class CheckLetterSlaJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function handle(LetterSlaService $sla, LetterActivityService $activity, SmsService $sms): void
    {
        // 1. Flag newly breached letters
        $sla->flagBreaches();

        // 2. Escalate letters that need it
        foreach ($sla->getLettersForEscalation() as $letter) {
            $letter->increment('escalation_count');
            $letter->update(['escalated_at' => now()]);
            $activity->logEscalation($letter);

            // Notify assignee and school admin via SMS if phone available
            $school = $letter->school;
            if ($school && \App\Services\LetterSettings::for($school)->escalateSms()) {
                $msg = "SLA BREACH — Letter {$letter->reference_number} ({$letter->priority} priority) is overdue. "
                     . "Subject: {$letter->subject}. Assigned to: " . ($letter->assignedTo?->name ?? 'Unassigned');

                // Notify headmaster / school admin
                $admins = \App\Models\User::withoutSchoolScope()
                    ->where('school_id', $school->id)
                    ->where('is_active', true)
                    ->whereHas('roles', fn($q) => $q->whereIn('name', ['school_admin', 'headmaster']))
                    ->whereNotNull('phone')
                    ->pluck('phone');

                foreach ($admins as $phone) {
                    $sms->send($phone, $msg, $school);
                }
            }
        }
    }

    public function failed(\Throwable $e): void
    {
        Log::error('CheckLetterSlaJob permanently failed: ' . $e->getMessage());
    }
}