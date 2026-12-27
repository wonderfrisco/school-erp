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

    /** The 6-digit code in the most recent message. */
    public function lastCode(): ?string
    {
        $last = end($this->sent);

        return $last && preg_match('/\b(\d{6})\b/', $last['message'], $m) ? $m[1] : null;
    }
}
