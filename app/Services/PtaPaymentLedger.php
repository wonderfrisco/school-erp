<?php

namespace App\Services;

use App\Models\PtaDue;
use App\Models\PtaDuePayment;
use App\Models\PtaMember;
use App\Models\PtaMoneyLog;
use App\Models\PtaPaymentAllocation;
use App\Models\School;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Every PTA payment, office or online, as one record with a receipt number:
 * what it paid (allocations to bills, oldest first), who took it, the SMS
 * receipt, and reversing one taken by mistake. Each step goes in the money log.
 */
class PtaPaymentLedger
{
    /** Ways of paying at the office (online payments come through Paystack). */
    public const OFFICE_METHODS = ['cash' => 'Cash', 'momo' => 'Mobile money', 'bank' => 'Bank deposit', 'cheque' => 'Cheque'];

    public function __construct(private AssociationPaymentService $payments, private PtaSmsQueue $sms) {}

    /**
     * A payment taken at the office. It goes on $first (the bill clicked) and
     * then on the parent's other bills, oldest first. More than the parent
     * owes in total is refused, so no money is left unaccounted for.
     */
    public function takeOffice(PtaMember $member, float $amount, string $method, ?string $note = null, ?PtaDue $first = null, ?int $by = null): PtaDuePayment
    {
        $amount = round($amount, 2);
        $by ??= auth()->guard('web')->id();

        $payment = DB::transaction(function () use ($member, $amount, $method, $note, $first, $by) {
            $owed = round((float) PtaDue::withoutGlobalScopes()->where('member_id', $member->id)->owing()->lockForUpdate()->get()->sum(fn ($d) => $d->balance()), 2);
            if ($amount > $owed) {
                throw ValidationException::withMessages(['amount' => 'This is more than the parent owes in total ('.school_currency().' '.number_format($owed, 2).').']);
            }
            $payment = PtaDuePayment::create([
                'school_id' => $member->school_id, 'member_id' => $member->id, 'recorded_by' => $by,
                'reference' => 'OFFICE-'.$member->id.'-'.strtoupper(Str::random(10)),
                'amount' => $amount, 'gateway' => 'office', 'method' => isset(self::OFFICE_METHODS[$method]) ? $method : 'cash',
                'status' => 'success', 'note' => $note !== null && trim($note) !== '' ? mb_substr(trim($note), 0, 150) : null, 'paid_at' => now(),
            ]);
            $payment->update(['receipt_number' => $this->payments->receiptNumber($payment, PtaDuesPaymentService::RECEIPT_PREFIX)]);
            $this->allocate($payment, $first);
            PtaMoneyLog::record($member->school_id, 'payment', $this->memberName($member).' paid '.$payment->methodLabel().', receipt '.$payment->receipt_number,
                $amount, $member->id, ['payment_id' => $payment->id], $by);

            return $payment;
        });
        $this->sendReceipt($payment);

        return $payment;
    }

    /**
     * Put a confirmed payment on the member's bills: $first, then oldest first.
     * Returns what could not be placed (more than was owed).
     */
    public function allocate(PtaDuePayment $payment, ?PtaDue $first = null): float
    {
        $left = (float) $payment->amount;
        $dues = PtaDue::withoutGlobalScopes()->where('member_id', $payment->member_id)->owing()
            ->orderByRaw('CASE WHEN id = ? THEN 0 ELSE 1 END', [(int) $first?->id])->orderBy('id')->lockForUpdate()->get();
        foreach ($dues as $due) {
            $put = round(min($left, $due->balance()), 2);
            if ($put <= 0) {
                continue;
            }
            $due->paid_amount = round((float) $due->paid_amount + $put, 2);
            $due->status = $due->paid_amount >= $due->amount ? 'paid' : 'partial';
            $due->payment_date = now();
            $due->payment_method = $payment->isOnline() ? 'online' : $payment->method;
            $due->payment_reference = $payment->receipt_number;
            $due->save();
            PtaPaymentAllocation::create(['payment_id' => $payment->id, 'due_id' => $due->id, 'amount' => $put]);
            $left = round($left - $put, 2);
            if ($left <= 0) {
                break;
            }
        }
        $payment->update(['applied_amount' => round((float) $payment->amount - $left, 2)]);

        return $left;
    }

    /** Managers can reverse any payment; a treasurer only one they took today at the office. */
    public function canReverse(User $user, PtaDuePayment $payment): bool
    {
        if ($payment->status !== 'success') {
            return false;
        }
        if ($user->can('manage_pta')) {
            return true;
        }

        return $user->can('collect_pta_dues') && ! $payment->isOnline()
            && (int) $payment->recorded_by === (int) $user->id && $payment->paid_at?->isToday();
    }

    /**
     * Undo a payment recorded by mistake: the money comes off the bills it
     * paid and the receipt is marked reversed (kept, not deleted). Refused when
     * one of those bills has since been waived. An online payment's money
     * stays with Paystack: a refund is made there.
     */
    public function reverse(PtaDuePayment $payment, string $reason, ?int $by = null): void
    {
        $by ??= auth()->guard('web')->id();
        DB::transaction(function () use ($payment, $reason, $by) {
            $payment = PtaDuePayment::withoutGlobalScopes()->lockForUpdate()->findOrFail($payment->id);
            if ($payment->status !== 'success') {
                throw ValidationException::withMessages(['reason' => 'This payment was already reversed.']);
            }
            $allocations = $payment->allocations()->with('due')->get();
            if ($allocations->contains(fn ($a) => $a->due?->isWaived())) {
                throw ValidationException::withMessages(['reason' => 'A bill this payment paid was waived afterwards, so it can’t be reversed here.']);
            }
            foreach ($allocations as $a) {
                $due = $a->due;
                if (! $due) {
                    continue;
                }
                $due->paid_amount = max(0, round((float) $due->paid_amount - (float) $a->amount, 2));
                $due->status = $due->paid_amount <= 0 ? 'unpaid' : ($due->paid_amount >= $due->amount ? 'paid' : 'partial');
                // the bill now shows the payment before this one, if any
                $last = PtaDuePayment::withoutGlobalScopes()->where('status', 'success')->where('id', '!=', $payment->id)
                    ->whereHas('allocations', fn ($q) => $q->where('due_id', $due->id))->latest('paid_at')->latest('id')->first();
                $due->payment_date = $last?->paid_at;
                $due->payment_method = $last ? ($last->isOnline() ? 'online' : $last->method) : null;
                $due->payment_reference = $last?->receipt_number;
                $due->save();
            }
            $reason = mb_substr(trim($reason) ?: 'Recorded by mistake', 0, 150);
            $payment->update(['status' => 'reversed', 'reversed_at' => now(), 'reversed_by' => $by, 'reverse_reason' => $reason]);
            PtaMoneyLog::record($payment->school_id, 'payment_reversed', 'Receipt '.$payment->receipt_number.' reversed: '.$reason
                .($payment->isOnline() ? ' (refund through Paystack)' : ''), (float) $payment->amount, $payment->member_id, ['payment_id' => $payment->id], $by);
        });
    }

    /**
     * "Labone SHS PTA: GHS 300.00 received from Ama Mensah, receipt PTAR-2027-000012. Balance GHS 0.00. Thank you."
     * Sent in the background after the payment is saved. Returns whether a text was queued.
     */
    public function sendReceipt(PtaDuePayment $payment): bool
    {
        $member = PtaMember::withoutGlobalScopes()->with('user:id,name,phone')->find($payment->member_id);
        $school = $member ? School::find($member->school_id) : null;
        $phone = $member?->user?->phone;
        if (! $school || ! $phone || ! $school->ptaOption('text_receipts')) {
            return false;
        }
        $cur = $school->currency();
        $balance = (float) PtaDue::withoutGlobalScopes()->where('member_id', $member->id)->owing()->sum(DB::raw('amount - paid_amount'));
        $this->sms->one($school->id, $phone, Str::limit($school->name, 40, '').' PTA: '.$cur.' '.number_format((float) $payment->amount, 2).' received'
            .($member->user->name ? ' from '.Str::limit($member->user->name, 30, '') : '').($payment->receipt_number ? ', receipt '.$payment->receipt_number : '')
            .'. Balance '.$cur.' '.number_format($balance, 2).'. Thank you.');

        return true;
    }

    /** A member's payments, newest first, with what each paid. */
    public function history(PtaMember $member, bool $withReversed = true)
    {
        return PtaDuePayment::withoutGlobalScopes()->where('member_id', $member->id)
            ->whereIn('status', $withReversed ? ['success', 'reversed'] : ['success'])
            ->with(['allocations.due:id,term_id,label,fine,meeting_id', 'allocations.due.term:id,name', 'recorder:id,name'])
            ->orderByDesc('paid_at')->orderByDesc('id')->get();
    }

    private function memberName(PtaMember $member): string
    {
        return $member->user?->name ?? $member->loadMissing('user:id,name')->user?->name ?? 'A parent';
    }
}
