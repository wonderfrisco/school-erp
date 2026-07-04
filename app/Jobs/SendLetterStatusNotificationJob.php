<?php
namespace App\Jobs;

use App\Models\Letter;
use App\Services\LetterActivityService;
use App\Services\SmsService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\{InteractsWithQueue, SerializesModels};
use Illuminate\Support\Facades\Mail;

class SendLetterStatusNotificationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;
    public int $tries = 3;

    public function __construct(private int $letterId) {}

    public function handle(SmsService $sms, LetterActivityService $activity): void
    {
        $letter = Letter::find($this->letterId);
        if (!$letter) return;

        // Guard: already notified after the most recent status change
        if ($letter->notified_at && $letter->responded_at
            && $letter->notified_at->isAfter($letter->responded_at)) {
            return;
        }

        $school = $letter->school;
        if (!$school) return;

        $status = ucwords(str_replace('_', ' ', $letter->status));
        $msg    = "Letter Update from {$school->name}: Your letter '{$letter->subject}' "
                . "(Ref: {$letter->reference_number}) has been {$status}.";
        if ($letter->response_note) {
            $msg .= " Note: {$letter->response_note}";
        }

        $method   = $letter->notification_method;
        $smsSent  = false;
        $mailSent = false;

        if (in_array($method, ['sms', 'both']) && $letter->sender_phone) {
            $smsSent = $sms->send($letter->sender_phone, $msg, $school);
        }

        if (in_array($method, ['email', 'both']) && $letter->sender_email) {
            try {
                Mail::send('emails.letter-status', compact('letter', 'school'), function ($m) use ($letter) {
                    $m->to($letter->sender_email)
                      ->subject("Letter Status Update: {$letter->reference_number}");
                });
                $mailSent = true;
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning(
                    "Letter email notification failed [{$letter->reference_number}]: " . $e->getMessage()
                );
            }
        }

        if ($smsSent || $mailSent) {
            $letter->update(['notified_at' => now()]);
            $activity->logNotification($letter, $method);
        }
    }
}
