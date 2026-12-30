<?php

namespace Tests\Support;

use App\Models\School;
use App\Services\SmsService;

/** Records SMS instead of calling a gateway. Bind with $this->app->instance(SmsService::class, ...). */
class FakeSmsService extends SmsService
{
    public array $sent = [];

    public function send(string $phone, string $message, ?School $school = null, bool $bypassQuietHours = false): bool
    {
        $this->sent[] = compact('phone', 'message', 'bypassQuietHours');

        return true;
    }

    /** Bulk sends (sendBulk, campaigns) all go through here. */
    public function sendMany(array $phones, string $message, School $school, ?int $campaignId = null, ?int $senderId = null): array
    {
        return $this->sendManyWithIds($phones, $message, $school, $campaignId, $senderId)['ok'];
    }

    public function sendManyWithIds(array $phones, string $message, School $school, ?int $campaignId = null, ?int $senderId = null): array
    {
        $results = [];
        foreach ($phones as $phone) {
            $this->sent[] = ['phone' => $phone, 'message' => $message, 'bypassQuietHours' => false];
            $results[$phone] = true;
        }

        return ['ok' => $results, 'ids' => []];
    }

    public function balance(School $school, bool $fresh = false): ?array
    {
        return null;
    }

    /** The 6-digit code in the most recent message. */
    public function lastCode(): ?string
    {
        $last = end($this->sent);

        return $last && preg_match('/\b(\d{6})\b/', $last['message'], $m) ? $m[1] : null;
    }
}
