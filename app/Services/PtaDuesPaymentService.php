<?php

namespace App\Services;

use App\Models\PtaDue;
use App\Models\PtaDuePayment;
use App\Models\PtaMember;
use App\Models\School;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Parents paying PTA dues online (Paystack). A payment covers everything the
 * member owes; once Paystack confirms it, the amount goes onto their dues,
 * oldest first. The money goes to the PTA's Paystack subaccount when one is
 * set in PTA settings, otherwise to the school's account.
 */
class PtaDuesPaymentService
{
    public const REFERENCE_PREFIX = 'PTA-';

    public const RECEIPT_PREFIX = 'PTAR';

    public function __construct(private AssociationPaymentService $payments, private PaymentGatewayService $gateways) {}

    public function subaccount(School $school): string
    {
        return trim((string) $school->getSetting('pta_paystack_subaccount', ''));
    }

    /** The random code in the school's pay-by-QR link; made on first use, replaced by newPayToken(). */
    public function payToken(School $school): string
    {
        $token = (string) $school->getSetting('pta_pay_token', '');
        if ($token === '') {
            $token = $this->newPayToken($school);
        }

        return $token;
    }

    public function newPayToken(School $school): string
    {
        $token = \Illuminate\Support\Str::random(20);
        $school->setSetting('pta_pay_token', $token);

        return $token;
    }

    public function schoolForPayToken(string $token): ?School
    {
        $schoolId = \Illuminate\Support\Facades\DB::table('school_settings')->where('key', 'pta_pay_token')->where('value', $token)->value('school_id');

        return $schoolId ? School::find($schoolId) : null;
    }

    /** The one active member of the school with this number on record (typed loosely or not). */
    public function memberByPhone(School $school, string $phone): ?PtaMember
    {
        $matches = PtaMember::withoutGlobalScopes()->where('pta_members.school_id', $school->id)->where('pta_members.status', 'active')
            ->join('users', 'users.id', '=', 'pta_members.user_id')
            ->where('users.phone', 'like', '%'.substr($phone, -3).'%')
            ->limit(300)->get(['pta_members.*', 'users.phone as user_phone'])
            ->filter(fn ($m) => in_array($phone, \App\Support\PhoneNumber::ghanaAll($m->user_phone), true));

        return $matches->count() === 1 ? PtaMember::withoutGlobalScopes()->find($matches->first()->id) : null;
    }

    /** Online payment is switched on in PTA settings and the school has Paystack keys. */
    public function onlineEnabled(School $school): bool
    {
        return $school->ptaOption('online_dues') && $this->gateways->paystackSecret($school) !== '';
    }

    /**
     * Start a checkout for everything the member owes.
     *
     * @return array{url: ?string, error: ?string}
     */
    public function start(PtaMember $member, School $school, User $payer, string $callbackUrl): array
    {
        if (! $this->onlineEnabled($school)) {
            return ['url' => null, 'error' => 'Online payment of PTA dues is not available. Please pay at the school office.'];
        }
        $owed = round((float) $member->owedDues()->sum(fn (PtaDue $d) => $d->balance()), 2);
        if ($owed <= 0) {
            return ['url' => null, 'error' => 'You have no PTA dues to pay. Thank you!'];
        }

        $payment = PtaDuePayment::create([
            'school_id' => $school->id,
            'member_id' => $member->id,
            'user_id'   => $payer->id,
            'reference' => self::REFERENCE_PREFIX.$member->id.'-'.strtoupper(Str::random(10)),
            'amount'    => $owed,
            'gateway'   => 'paystack',
            'status'    => 'pending',
        ]);

        // Paystack needs an email; most parents have only a placeholder one.
        $email = $payer->email && ! str_ends_with($payer->email, '.invalid') ? $payer->email : ($school->email ?: null);

        return $this->payments->initialize($school, $payment, $email, $callbackUrl, [
            'type'      => 'pta_dues',
            'member_id' => $member->id,
            'name'      => $payer->name,
        ], $this->subaccount($school));
    }

    /** The parent came back from Paystack: ask Paystack whether it was paid. */
    public function settle(PtaDuePayment $payment): string
    {
        return $this->payments->settle($payment, self::RECEIPT_PREFIX, fn ($p, $tx, $channel, $data) => $this->confirm($p, $tx, $channel, $data));
    }

    /**
     * Mark the payment paid and put it on the member's dues, oldest first, exactly
     * once (the browser return and the webhook can arrive together).
     */
    public function confirm(PtaDuePayment $payment, ?string $txId, ?string $channel, array $data = []): bool
    {
        return DB::transaction(function () use ($payment, $txId, $channel, $data) {
            if (! $this->payments->confirm($payment, $txId, $channel, $data, self::RECEIPT_PREFIX)) {
                return false;
            }

            $left = (float) $payment->amount;
            $dues = PtaDue::withoutGlobalScopes()->where('member_id', $payment->member_id)
                ->owing()->orderBy('id')->lockForUpdate()->get();
            foreach ($dues as $due) {
                $put = round(min($left, $due->balance()), 2);
                if ($put <= 0) {
                    continue;
                }
                $due->paid_amount = round((float) $due->paid_amount + $put, 2);
                $due->status = $due->paid_amount >= $due->amount ? 'paid' : 'partial';
                $due->payment_date = now();
                $due->payment_method = 'online';
                $due->payment_reference = $payment->receipt_number;
                $due->save();
                $left = round($left - $put, 2);
            }

            $payment->update(['applied_amount' => round((float) $payment->amount - $left, 2)]);
            // the SMS receipt goes out once this transaction commits
            app(PtaBillingService::class)->sendReceipt($payment->member_id, (float) $payment->amount, $payment->receipt_number);
            if ($left > 0) {
                // the dues changed between checkout and payment (e.g. paid at the office meanwhile)
                Log::warning('PTA online payment larger than dues owed', ['reference' => $payment->reference, 'unapplied' => $left]);
            }

            return true;
        });
    }
}
