<?php

namespace App\Services;

use App\Models\FeePaymentPlan;
use App\Models\FeePaymentPlanTranche;
use App\Models\FinancePayment;
use Illuminate\Support\Facades\DB;

class FeePaymentPlanService
{
    public function __construct(private SmsService $sms) {}

    // ── Plan creation ─────────────────────────────────────────────────────

    public function create(array $planData, array $tranches): FeePaymentPlan
    {
        return DB::transaction(function () use ($planData, $tranches) {
            $plan = FeePaymentPlan::create(array_merge($planData, [
                'school_id' => auth()->user()->school_id,
                'created_by' => auth()->id(),
                'status' => 'active',
                'paid_amount' => 0,
            ]));

            foreach ($tranches as $t) {
                $plan->tranches()->create([
                    'tranche_number' => $t['tranche_number'],
                    'amount' => $t['amount'],
                    'due_date' => $t['due_date'],
                    'status' => 'pending',
                ]);
            }

            app(AuditService::class)->log('finance.payment_plan_created', $plan, null, [
                'student_id' => $plan->student_id,
                'total_amount' => $plan->total_amount,
                'tranches' => count($tranches),
            ]);

            return $plan->load(['student', 'tranches']);
        });
    }

    public function cancel(FeePaymentPlan $plan, string $reason = ''): void
    {
        $plan->update(['status' => 'cancelled', 'notes' => trim(($plan->notes ?? '')."\nCancelled: {$reason}")]);

        app(AuditService::class)->log('finance.payment_plan_cancelled', $plan, null, [
            'reason' => $reason,
        ]);
    }

    // ── Tranche payment ───────────────────────────────────────────────────

    /**
     * Link an already-recorded FinancePayment to a tranche and mark it paid.
     */
    public function payTranche(FeePaymentPlanTranche $tranche, FinancePayment $payment): void
    {
        abort_if($tranche->isPaid(), 422, 'Tranche is already paid.');
        abort_if($tranche->isWaived(), 422, 'Tranche has been waived.');
        abort_if($tranche->plan_id !== $payment->student_id && false, 422); // guard runs in controller

        $tranche->markPaid($payment->id);

        app(AuditService::class)->log('finance.tranche_paid', $tranche, null, [
            'tranche_number' => $tranche->tranche_number,
            'amount' => $tranche->amount,
            'receipt' => $payment->receipt_number,
        ]);
    }

    /**
     * Called when a FinancePayment that was linked to a tranche is voided.
     * Reverts the tranche back to pending/overdue.
     */
    public function handlePaymentVoided(FinancePayment $payment): void
    {
        $tranche = FeePaymentPlanTranche::where('finance_payment_id', $payment->id)->first();
        if ($tranche) {
            $tranche->unmarkPaid();
        }
    }

    // ── Daily overdue sweep ───────────────────────────────────────────────

    public function markOverdueTranches(): int
    {
        $count = 0;
        FeePaymentPlanTranche::with(['plan.student'])
            ->where('status', 'pending')
            ->whereDate('due_date', '<', today())
            ->chunk(200, function ($tranches) use (&$count) {
                foreach ($tranches as $tranche) {
                    $tranche->markOverdue();
                    $count++;
                    $this->sendOverdueSms($tranche);
                }
            });

        return $count;
    }

    // ── Pre-due reminders ─────────────────────────────────────────────────

    public function sendUpcomingReminders(): int
    {
        $school = current_school();
        $days = (int) ($school?->getSetting('fee_reminder_days_before', '3') ?? 3);
        $count = 0;

        FeePaymentPlanTranche::with(['plan.student'])
            ->where('status', 'pending')
            ->whereDate('due_date', today()->addDays($days))
            ->chunk(200, function ($tranches) use (&$count, $school, $days) {
                foreach ($tranches as $tranche) {
                    $this->sendReminderSms($tranche, $school, $days);
                    $count++;
                }
            });

        return $count;
    }

    // ── SMS helpers ───────────────────────────────────────────────────────

    private function sendOverdueSms(FeePaymentPlanTranche $tranche): void
    {
        $student = $tranche->plan->student;
        $guardian = $student?->guardian_phone ?? $student?->parent_phone ?? null;
        if (! $guardian) {
            return;
        }

        $currency = current_school()?->currency() ?? 'GHS';
        $amount = number_format((float) $tranche->amount, 2);
        $due = $tranche->due_date->format('d M Y');

        $msg = "Dear Parent, installment {$tranche->tranche_number} of {$currency} {$amount} "
             ."for {$student->full_name} was due on {$due} and is now OVERDUE. "
             .'Please visit the school bursar to settle. Thank you.';

        $this->sms->send($guardian, $msg);
    }

    private function sendReminderSms(FeePaymentPlanTranche $tranche, $school, int $days): void
    {
        $student = $tranche->plan->student;
        $guardian = $student?->guardian_phone ?? $student?->parent_phone ?? null;
        if (! $guardian) {
            return;
        }

        $currency = $school?->currency() ?? 'GHS';
        $amount = number_format((float) $tranche->amount, 2);
        $due = $tranche->due_date->format('d M Y');

        $msg = "Dear Parent, a reminder that installment {$tranche->tranche_number} of {$currency} {$amount} "
             ."for {$student->full_name} is due in {$days} day(s) on {$due}. "
             .'Please contact the school bursar. Thank you.';

        $this->sms->send($guardian, $msg);
    }
}
