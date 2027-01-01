<?php

namespace App\Services;

use App\Models\AdmissionPayment;
use App\Models\AlumniDonation;
use App\Models\AlumniDuePayment;
use App\Models\FeePayment;
use App\Models\PtaDuePayment;
use App\Models\School;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * The one place that talks to Paystack and Hubtel about whether money arrived.
 *
 * Rule: a payment is only ever marked paid after the gateway itself confirms
 * it, server to server, for the right reference and at least the right amount.
 * Nothing the browser sends (query strings on return URLs, webhook bodies
 * without a valid signature) is trusted on its own.
 */
class PaymentGatewayService
{
    public const PAYSTACK_VERIFY_URL = 'https://api.paystack.co/transaction/verify/';
    public const HUBTEL_STATUS_URL   = 'https://api-txnstatus.hubtel.com/transactions/%s/status';

    // ── Credentials ──────────────────────────────────────────────

    public function gatewayFor(School $school): string
    {
        return $school->getSetting('default_payment_gateway', 'paystack');
    }

    public function paystackSecret(?School $school): string
    {
        $key = $school?->getSetting('paystack_secret_key', '');

        return $key ?: (string) config('services.paystack.secret_key', '');
    }

    public function paystackPublic(School $school): string
    {
        $key = $school->getSetting('paystack_public_key', '');

        return $key ?: (string) config('services.paystack.public_key', '');
    }

    /**
     * Hubtel API username/password, plus the Merchant Account Number (POS Sales ID).
     * Older setups only stored the client id and used it as the merchant number too,
     * so that remains the fallback.
     *
     * @return array{id: string, secret: string, merchant: string}
     */
    public function hubtelCredentials(School $school): array
    {
        $id = (string) $school->getSetting('hubtel_client_id', '');

        return [
            'id'       => $id,
            'secret'   => (string) $school->getSetting('hubtel_client_secret', ''),
            'merchant' => (string) ($school->getSetting('hubtel_merchant_account', '') ?: $id),
        ];
    }

    // ── Which record does a reference belong to? ─────────────────

    /** ADM-… → admission payment; FEE-… / PFEE-… → school fee payment; ALM-… → alumni dues; ALD-… → alumni donation; PTA-… → PTA dues. */
    public function findPayment(string $reference): AdmissionPayment|FeePayment|AlumniDuePayment|AlumniDonation|PtaDuePayment|null
    {
        if (str_starts_with($reference, PtaDuesPaymentService::REFERENCE_PREFIX)) {
            return PtaDuePayment::withoutGlobalScopes()->where('reference', $reference)->first();
        }
        if (str_starts_with($reference, AlumniDonationService::REFERENCE_PREFIX)) {
            return AlumniDonation::where('reference', $reference)->first();
        }
        if (str_starts_with($reference, AlumniDuesService::REFERENCE_PREFIX)) {
            return AlumniDuePayment::where('reference', $reference)->first();
        }
        if (str_starts_with($reference, 'FEE-') || str_starts_with($reference, 'PFEE-')) {
            return FeePayment::where('reference', $reference)->first();
        }
        if (str_starts_with($reference, 'ADM-')) {
            return AdmissionPayment::where('reference', $reference)->first();
        }

        return null;
    }

    public function schoolOf(Model $payment): ?School
    {
        return $payment->school_id ? School::find($payment->school_id) : $payment->student?->school;
    }

    // ── Verification ─────────────────────────────────────────────

    public function verify(School $school, string $gateway, string $reference, float $expectedAmount): PaymentVerification
    {
        return $gateway === 'hubtel'
            ? $this->verifyHubtel($school, $reference, $expectedAmount)
            : $this->verifyPaystack($school, $reference, $expectedAmount);
    }

    public function verifyPaystack(?School $school, string $reference, float $expectedAmount): PaymentVerification
    {
        try {
            $response = Http::timeout(15)
                ->withToken($this->paystackSecret($school))
                ->get(self::PAYSTACK_VERIFY_URL.rawurlencode($reference));
        } catch (\Throwable $e) {
            Log::error('Paystack verify connection error', ['reference' => $reference, 'error' => $e->getMessage()]);

            return PaymentVerification::error();
        }

        if (! $response->successful()) {
            Log::warning('Paystack verify failed', ['reference' => $reference, 'status' => $response->status()]);

            return $response->status() >= 500 ? PaymentVerification::error() : PaymentVerification::unpaid();
        }

        $data = (array) ($response->json('data') ?? []);

        return $this->checkPaystackData($data, $reference, $expectedAmount);
    }

    /** Also used for signed webhooks, whose body carries the same transaction data. */
    public function checkPaystackData(array $data, string $reference, float $expectedAmount): PaymentVerification
    {
        $paidPesewas     = (int) ($data['amount'] ?? 0);
        $expectedPesewas = (int) round($expectedAmount * 100);

        $ok = ($data['status'] ?? null) === 'success'
            && ($data['reference'] ?? null) === $reference
            && $paidPesewas >= $expectedPesewas
            && strtoupper((string) ($data['currency'] ?? 'GHS')) === 'GHS';

        if (($data['status'] ?? null) === 'success' && ! $ok) {
            Log::warning('Paystack payment does not match the expected record', [
                'reference' => $reference, 'expected_pesewas' => $expectedPesewas, 'paid_pesewas' => $paidPesewas,
                'currency' => $data['currency'] ?? null,
            ]);
        }

        return $ok
            ? PaymentVerification::paid((string) ($data['id'] ?? ''), $data['channel'] ?? null, $data)
            : PaymentVerification::unpaid($data);
    }

    /**
     * Hubtel Transaction Status Check. Note: Hubtel only answers this API from
     * server IP addresses whitelisted on the merchant account.
     */
    public function verifyHubtel(School $school, string $reference, float $expectedAmount): PaymentVerification
    {
        $creds = $this->hubtelCredentials($school);
        if ($creds['id'] === '' || $creds['secret'] === '' || $creds['merchant'] === '') {
            Log::error('Hubtel verify: credentials missing', ['school_id' => $school->id]);

            return PaymentVerification::error();
        }

        try {
            $response = Http::timeout(15)
                ->withBasicAuth($creds['id'], $creds['secret'])
                ->get(sprintf(self::HUBTEL_STATUS_URL, rawurlencode($creds['merchant'])), ['clientReference' => $reference]);
        } catch (\Throwable $e) {
            Log::error('Hubtel verify connection error', ['reference' => $reference, 'error' => $e->getMessage()]);

            return PaymentVerification::error();
        }

        if (! $response->successful()) {
            Log::warning('Hubtel verify failed', ['reference' => $reference, 'status' => $response->status(), 'body' => $response->body()]);

            return PaymentVerification::error();
        }

        $data   = (array) ($response->json('data') ?? []);
        $amount = (float) ($data['amount'] ?? 0);
        $ref    = $data['clientReference'] ?? $reference;

        $ok = (string) $response->json('responseCode') === '0000'
            && strtolower((string) ($data['status'] ?? '')) === 'paid'
            && $ref === $reference
            && $amount + 0.005 >= $expectedAmount;

        if (strtolower((string) ($data['status'] ?? '')) === 'paid' && ! $ok) {
            Log::warning('Hubtel payment does not match the expected record', [
                'reference' => $reference, 'expected' => $expectedAmount, 'paid' => $amount, 'client_reference' => $ref,
            ]);
        }

        return $ok
            ? PaymentVerification::paid((string) ($data['transactionId'] ?? ''), 'hubtel', $data)
            : PaymentVerification::unpaid($data);
    }
}
