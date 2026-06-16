<?php
namespace App\Jobs;
use App\Models\Letter;
use App\Services\SmsService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\{InteractsWithQueue,SerializesModels};
use Illuminate\Support\Facades\Mail;

class SendLetterStatusNotificationJob implements ShouldQueue {
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;
    public int $tries = 3;

    public function __construct(private int $letterId) {}

    public function handle(SmsService $sms): void {
        $letter = Letter::find($this->letterId);
        if (!$letter) return;

        $school  = $letter->school;
        $status  = ucfirst($letter->status);
        $msg     = "Letter Update from {$school->name}: Your letter '{$letter->subject}' (Ref: {$letter->reference_number}) has been {$status}.";
        if ($letter->response_note) $msg .= " Note: {$letter->response_note}";

        $method = $letter->notification_method;

        if (in_array($method, ['sms','both']) && $letter->sender_phone) {
            $sms->send($letter->sender_phone, $msg, $school);
        }

        if (in_array($method, ['email','both']) && $letter->sender_email) {
            Mail::send('emails.letter-status', compact('letter','school'), function($m) use ($letter) {
                $m->to($letter->sender_email)->subject("Letter Status Update: {$letter->reference_number}");
            });
        }
    }
}
