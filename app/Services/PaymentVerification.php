<?php

namespace App\Services;

/** Result of asking a payment gateway about a transaction. */
final class PaymentVerification
{
    public const PAID   = 'paid';
    public const UNPAID = 'unpaid';   // gateway answered: not paid (or not for this amount/reference)
    public const ERROR  = 'error';    // could not get an answer — try again later, change nothing

    private function __construct(
        public readonly string $state,
        public readonly ?string $transactionId = null,
        public readonly ?string $channel = null,
        public readonly array $data = [],
    ) {}

    public static function paid(?string $transactionId, ?string $channel, array $data = []): self
    {
        return new self(self::PAID, $transactionId ?: null, $channel, $data);
    }

    public static function unpaid(array $data = []): self
    {
        return new self(self::UNPAID, data: $data);
    }

    public static function error(): self
    {
        return new self(self::ERROR);
    }

    public function isPaid(): bool    { return $this->state === self::PAID; }
    public function isUnpaid(): bool  { return $this->state === self::UNPAID; }
    public function isError(): bool   { return $this->state === self::ERROR; }
}
