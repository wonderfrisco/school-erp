<?php

namespace App\Services;

use App\Models\Alumni;
use App\Models\School;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Online payments that belong to the alumni association (dues, donations).
 * They use the school's Paystack keys, but the whole amount is split into
 * the association's own subaccount, which also bears the Paystack fee.
 *
 * Works on any payment model with: reference, amount, status, transaction_id,
 * channel, gateway_data, receipt_number, paid_at, school_id.
 */
class AssociationPaymentService
{
    public function __construct(private PaymentGatewayService $gateways) {}

    public function subaccount(School $school): string
    {
        return trim((string) $school->getSetting('alumni_paystack_subaccount', ''));
    }

    public function onlineEnabled(School $school): bool
    {
        return $this->subaccount($school) !== '' && $this->gateways->paystackSecret($school) !== '';
    }

    /** Paystack requires an email; many alumni have none, so fall back to the school's. */
    public function payerEmail(School $school, ?Alumni $alumni): ?string
    {
        return $alumni?->email ?: ($school->email ?: $alumni?->user?->email) ?: null;
    }

    /**
     * Start a Paystack checkout for a pending payment record. On failure the
     * record is marked failed.
     *
     * @return array{url: ?string, error: ?string}
     */
    public function initialize(School $school, Model $payment, ?string $email, string $callbackUrl, array $metadata): array
    {
        if (! $email) {
            $payment->update(['status' => 'failed']);

            return ['url' => null, 'error' => 'Please add an email address to your profile before paying online.'];
        }

        try {
            $response = Http::timeout(15)
                ->withToken($this->gateways->paystackSecret($school))
                ->post('https://api.paystack.co/transaction/initialize', [
                    'email'              => $email,
                    'amount'             => (int) round((float) $payment->amount * 100),
                    'reference'          => $payment->reference,
                    'currency'           => 'GHS',
                    'callback_url'       => $callbackUrl,
                    'subaccount'         => $this->subaccount($school),
                    'transaction_charge' => 0,
                    'bearer'             => 'subaccount',
                    'metadata'           => $metadata + ['school_id' => $school->id],
                ]);
        } catch (\Throwable $e) {
            Log::error('Association Paystack error', ['error' => $e->getMessage(), 'reference' => $payment->reference]);
            $payment->update(['status' => 'failed']);

            return ['url' => null, 'error' => 'Could not reach the payment provider. Please try again.'];
        }

        if ($response->successful() && $response->json('status') && $response->json('data.authorization_url')) {
            return ['url' => $response->json('data.authorization_url'), 'error' => null];
        }

        Log::error('Association Paystack init failed', ['status' => $response->status(), 'response' => $response->json()]);
        $payment->update(['status' => 'failed']);

        return ['url' => null, 'error' => ($response->json('message') ?: 'Payment could not be started.').' Please try again.'];
    }

    /**
     * Ask Paystack about a returning payer. Returns 'paid', 'pending'
     * (no answer — nothing changed) or 'failed'.
     */
    public function settle(Model $payment, string $receiptPrefix): string
    {
        if ($payment->status === 'success') {
            return 'paid';
        }

        $school = $this->gateways->schoolOf($payment);
        $result = $this->gateways->verifyPaystack($school, (string) $payment->reference, (float) $payment->amount);

        if ($result->isError()) {
            return 'pending';
        }
        if ($result->isUnpaid()) {
            $payment->update(['status' => 'failed', 'gateway_data' => $result->data ?: null]);

            return 'failed';
        }

        $this->confirm($payment, $result->transactionId, $result->channel, $result->data, $receiptPrefix);

        return 'paid';
    }

    /** Mark an online payment paid exactly once. Returns false if already confirmed. */
    public function confirm(Model $payment, ?string $txId, ?string $channel, array $data, string $receiptPrefix): bool
    {
        return DB::transaction(function () use ($payment, $txId, $channel, $data, $receiptPrefix) {
            $locked = $payment::withoutGlobalScopes()->lockForUpdate()->find($payment->getKey());
            if (! $locked || $locked->status === 'success') {
                return false;
            }

            $locked->update([
                'status'         => 'success',
                'transaction_id' => $txId,
                'channel'        => $channel,
                'gateway_data'   => $data ?: null,
                'receipt_number' => $this->receiptNumber($locked, $receiptPrefix),
                'paid_at'        => now(),
            ]);

            $payment->setRawAttributes($locked->getAttributes(), true);

            return true;
        });
    }

    public function receiptNumber(Model $payment, string $prefix): string
    {
        return $prefix.'-'.now()->format('Y').'-'.str_pad((string) $payment->getKey(), 6, '0', STR_PAD_LEFT);
    }
}
