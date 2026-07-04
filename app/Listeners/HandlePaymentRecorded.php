<?php
namespace App\Listeners;

use App\Events\PaymentRecorded;
use App\Services\{AuditService, SmsService};
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\{Log, Mail};

class HandlePaymentRecorded implements ShouldQueue
{
    public string $queue = 'notifications';
    public int    $tries = 3;

    public function __construct(
        private SmsService   $sms,
        private AuditService $audit,
    ) {}

    public function handle(PaymentRecorded $event): void
    {
        $payment = $event->payment->loadMissing(['student.primaryGuardian', 'category', 'school']);
        $school  = $payment->school ?? $payment->student?->school;

        if (!$school) return;

        $currency = $school->currency() ?? 'GHS';
        $amount   = number_format((float) $payment->amount, 2);
        $receipt  = $payment->receipt_number;

        // Notify guardian via SMS if this is a student payment
        $guardian = $payment->student?->primaryGuardian;
        if ($guardian?->phone_number) {
            $studentName = $payment->student->full_name;
            $msg = "{$school->name}: Payment of {$currency} {$amount} received for {$studentName}. Receipt: {$receipt}. Thank you.";
            $this->sms->send($guardian->phone_number, $msg, $school);
        }

        // Email receipt to guardian if they have an email
        $guardianEmail = $guardian?->email
            ?? \App\Models\User::where('id', $guardian?->user_id ?? 0)->value('email');

        if ($guardianEmail && $payment->student) {
            try {
                Mail::send([], [], function ($m) use ($guardianEmail, $payment, $school, $currency, $amount, $receipt) {
                    $m->to($guardianEmail)
                      ->subject("Payment Receipt — {$receipt}")
                      ->html(
                          "<p>Dear Parent/Guardian,</p>" .
                          "<p>We confirm receipt of payment:</p>" .
                          "<table cellpadding='5'>" .
                          "<tr><td><strong>Student:</strong></td><td>{$payment->student->full_name}</td></tr>" .
                          "<tr><td><strong>Amount:</strong></td><td>{$currency} {$amount}</td></tr>" .
                          "<tr><td><strong>Receipt No:</strong></td><td>{$receipt}</td></tr>" .
                          "<tr><td><strong>Method:</strong></td><td>" . ucfirst($payment->payment_method) . "</td></tr>" .
                          "<tr><td><strong>Date:</strong></td><td>{$payment->payment_date}</td></tr>" .
                          "</table>" .
                          "<p>Please keep this receipt for your records.</p>" .
                          "<p>Regards,<br>{$school->name}</p>"
                      );
                });
            } catch (\Throwable $e) {
                Log::warning("HandlePaymentRecorded email failed for receipt {$receipt}: " . $e->getMessage());
            }
        }
    }

    public function failed(PaymentRecorded $event, \Throwable $e): void
    {
        Log::error("HandlePaymentRecorded permanently failed for payment {$event->payment->id}: " . $e->getMessage());
    }
}
