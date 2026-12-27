<?php

namespace App\Services;

use App\Models\LoginCode;
use App\Models\School;
use Illuminate\Support\Facades\Hash;

/**
 * Issues and checks one-time SMS codes.
 *
 * Codes are 6 digits, stored hashed, valid for 10 minutes, and burn after 5
 * wrong guesses. Requests are limited per identifier (one per minute, five
 * per hour) so the page cannot be used to run up the school's SMS bill.
 */
class LoginCodeService
{
    public const TTL_MINUTES      = 10;
    public const MAX_ATTEMPTS     = 5;
    public const COOLDOWN_SECONDS = 60;
    public const MAX_PER_HOUR     = 5;

    public const SENT     = 'sent';
    public const COOLDOWN = 'cooldown';
    public const LIMITED  = 'limited';
    public const FAILED   = 'failed';

    public function __construct(private SmsService $sms) {}

    /**
     * Send a new code. Returns one of the class constants.
     *
     * @param  string  $template  message with a {code} placeholder
     */
    public function issue(string $identifier, string $purpose, string $phone, School $school, string $template): string
    {
        $recent = LoginCode::where('identifier', $identifier)
            ->where('purpose', $purpose)
            ->where('created_at', '>=', now()->subHour())
            ->orderByDesc('id')
            ->get(['id', 'created_at']);

        if ($recent->isNotEmpty() && $recent->first()->created_at->gt(now()->subSeconds(self::COOLDOWN_SECONDS))) {
            return self::COOLDOWN;
        }
        if ($recent->count() >= self::MAX_PER_HOUR) {
            return self::LIMITED;
        }

        // Only the newest code is ever valid.
        LoginCode::where('identifier', $identifier)->where('purpose', $purpose)
            ->whereNull('consumed_at')->update(['consumed_at' => now()]);

        $code = (string) random_int(100000, 999999);

        LoginCode::create([
            'school_id'  => $school->id,
            'identifier' => $identifier,
            'purpose'    => $purpose,
            'phone'      => $phone,
            'code_hash'  => Hash::make($code),
            'expires_at' => now()->addMinutes(self::TTL_MINUTES),
            'ip'         => request()?->ip(),
        ]);

        $sent = $this->sms->send($phone, str_replace('{code}', $code, $template), $school, bypassQuietHours: true);

        return $sent ? self::SENT : self::FAILED;
    }

    /** Check a code; consumes it on success. Wrong guesses count against the code. */
    public function verify(string $identifier, string $purpose, string $code): bool
    {
        $record = LoginCode::where('identifier', $identifier)
            ->where('purpose', $purpose)
            ->whereNull('consumed_at')
            ->where('expires_at', '>', now())
            ->orderByDesc('id')
            ->first();

        if (! $record || $record->attempts >= self::MAX_ATTEMPTS) {
            return false;
        }

        if (! Hash::check(trim($code), $record->code_hash)) {
            $record->increment('attempts');

            return false;
        }

        $record->update(['consumed_at' => now()]);

        return true;
    }
}
