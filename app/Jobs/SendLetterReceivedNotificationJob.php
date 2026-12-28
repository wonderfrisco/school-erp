<?php

namespace App\Jobs;

use App\Models\Letter;
use App\Services\LetterActivityService;
use App\Services\SmsService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/** Tells the sender of an incoming letter that the school has received it. */
class SendLetterReceivedNotificationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public function __construct(private int $letterId) {}

    public function handle(SmsService $sms, LetterActivityService $activity): void
    {
        $letter = Letter::withoutGlobalScopes()->find($this->letterId);
        if (! $letter || $letter->letter_type !== 'incoming' || $letter->notification_method === 'none') {
            return;
        }

        $school = $letter->school;
        if (! $school) {
            return;
        }

        $method = $letter->notification_method;
        $sent   = false;

        if (in_array($method, ['sms', 'both'], true) && $letter->sender_phone) {
            $msg = "{$school->name}: We have received your letter '".\Illuminate\Support\Str::limit($letter->subject, 60)."' "
                 ."(Ref: {$letter->reference_number}). We will notify you when there is an update.";
            $sent = $sms->send($letter->sender_phone, $msg, $school) || $sent;
        }

        if (in_array($method, ['email', 'both'], true) && $letter->sender_email) {
            try {
                Mail::send('emails.letter-received', compact('letter', 'school'), function ($m) use ($letter, $school) {
                    $m->to($letter->sender_email)
                      ->subject("Letter received: {$letter->reference_number} — {$school->name}");
                });
                $sent = true;
            } catch (\Throwable $e) {
                Log::warning("Letter received email failed [{$letter->reference_number}]: ".$e->getMessage());
            }
        }

        if ($sent) {
            $activity->log($letter, 'notified', ['method' => $method, 'kind' => 'received'], $letter->received_by);
        }
    }
}
