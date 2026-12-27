<?php

namespace App\Services;

use App\Jobs\SendAlumniBulkSmsJob;
use App\Models\Alumni;
use App\Models\AlumniCampaign;
use App\Models\AlumniSmsOptOut;
use App\Models\School;
use App\Models\User;
use App\Support\PhoneNumber;

/** Alumni SMS campaigns: opt-outs, size/cost estimate, history. */
class AlumniCampaignService
{
    // ── Opt-outs ─────────────────────────────────────────────────

    /** Remove opted-out numbers from an already-normalised list. */
    public function withoutOptOuts(array $phones): array
    {
        if ($phones === []) {
            return [];
        }

        $blocked = AlumniSmsOptOut::whereIn('phone', $phones)->pluck('phone')->flip();

        return array_values(array_filter($phones, fn ($p) => ! isset($blocked[$p])));
    }

    public function isOptedOut(Alumni $alumni): bool
    {
        $phone = $alumni->phone_number ? PhoneNumber::normalizeGhana((string) $alumni->phone_number) : null;

        return $phone !== null && AlumniSmsOptOut::where('phone', $phone)->exists();
    }

    /** Returns false if the number is not a valid Ghana number. */
    public function optOut(int $schoolId, string $phone, string $source, ?Alumni $alumni = null): bool
    {
        $normalised = PhoneNumber::normalizeGhana($phone);
        if (! $normalised) {
            return false;
        }

        AlumniSmsOptOut::firstOrCreate(
            ['school_id' => $schoolId, 'phone' => $normalised],
            ['source' => $source, 'alumni_id' => $alumni?->id]
        );

        return true;
    }

    public function optIn(string $phone): void
    {
        $normalised = PhoneNumber::normalizeGhana($phone);
        if ($normalised) {
            AlumniSmsOptOut::where('phone', $normalised)->delete();
        }
    }

    // ── Size and cost ────────────────────────────────────────────

    /** SMS parts: 160/153 characters for plain (GSM-7) text, 70/67 if it has emoji or other symbols. */
    public static function segments(string $message): int
    {
        $gsm = preg_match('/^[\x{0040}\x{00A3}\x{0024}\x{00A5}\x{00E8}\x{00E9}\x{00F9}\x{00EC}\x{00F2}\x{00C7}\n\x{00D8}\x{00F8}\r\x{00C5}\x{00E5}'
            .'\x{0394}_\x{03A6}\x{0393}\x{039B}\x{03A9}\x{03A0}\x{03A8}\x{03A3}\x{0398}\x{039E}\x{00C6}\x{00E6}\x{00DF}\x{00C9} !"#\x{00A4}%&\'()*+,\-.\/0-9:;<=>?'
            .'\x{00A1}A-Z\x{00C4}\x{00D6}\x{00D1}\x{00DC}\x{00A7}\x{00BF}a-z\x{00E4}\x{00F6}\x{00F1}\x{00FC}\x{00E0}^{}\\\\\[~\]|\x{20AC}]*$/u', $message) === 1;

        $length = mb_strlen($message);
        if ($gsm) {
            return $length <= 160 ? 1 : (int) ceil($length / 153);
        }

        return $length <= 70 ? 1 : (int) ceil($length / 67);
    }

    public function pricePerSms(School $school): float
    {
        return (float) ($school->getSetting('alumni_sms_price', '') ?: config('school-erp.alumni.sms_price', 0.03));
    }

    public function estimate(School $school, int $recipients, string $message): float
    {
        return round($recipients * self::segments($message) * $this->pricePerSms($school), 2);
    }

    // ── Send ─────────────────────────────────────────────────────

    /** Queue a send and record it. $phones must already be normalised, de-duplicated and opt-out filtered. */
    public function send(School $school, array $phones, string $message, string $audience, User $by): AlumniCampaign
    {
        $campaign = AlumniCampaign::create([
            'school_id'      => $school->id,
            'audience'       => $audience,
            'message'        => $message,
            'recipients'     => count($phones),
            'segments'       => self::segments($message),
            'estimated_cost' => $this->estimate($school, count($phones), $message),
            'status'         => 'queued',
            'sent_by'        => $by->id,
        ]);

        SendAlumniBulkSmsJob::dispatch($school->id, $phones, $message, $campaign->id);

        return $campaign;
    }
}
