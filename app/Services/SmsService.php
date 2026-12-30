<?php

namespace App\Services;

use App\Jobs\SendDeferredSmsJob;
use App\Models\School;
use App\Models\SmsLog;
use App\Support\PhoneNumber;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SmsService
{
    /**
     * Send one SMS. During the school's quiet hours it is queued to go out when
     * they end (it used to be logged as failed and dropped).
     *
     * @param  bool  $bypassQuietHours  for time-critical messages such as one-time login codes
     * @return bool  true when sent, or queued for after quiet hours
     */
    public function send(string $phone, string $message, ?School $school = null, bool $bypassQuietHours = false): bool
    {
        $school ??= $this->currentSchool();
        if (! $school) {
            return false;
        }

        if (! $bypassQuietHours && ($until = $this->quietHoursEnd($school))) {
            SendDeferredSmsJob::dispatch($school->id, [$phone], $message, Auth::id())->delay($until);

            return true;
        }

        return (bool) ($this->sendMany([$phone], $message, $school)[$phone] ?? false);
    }

    /**
     * Send the same message to many numbers; returns how many were sent (or
     * queued for after quiet hours).
     */
    public function sendBulk(array $phones, string $message, ?School $school = null): int
    {
        $school ??= $this->currentSchool();
        $phones = array_values(array_unique(array_filter($phones)));
        if (! $school || ! $phones) {
            return 0;
        }

        if ($until = $this->quietHoursEnd($school)) {
            SendDeferredSmsJob::dispatch($school->id, $phones, $message, Auth::id())->delay($until);

            return count($phones);
        }

        return count(array_filter($this->sendMany($phones, $message, $school)));
    }

    /**
     * Send one message to many numbers now (no quiet-hours check: callers decide
     * when). Arkesel takes up to 100 numbers per request; other providers are
     * sent one by one. Every number is logged.
     *
     * @return array<string, bool>  original phone => sent
     */
    public function sendMany(array $phones, string $message, School $school, ?int $campaignId = null, ?int $senderId = null): array
    {
        $provider = $this->provider($school);
        $results = [];

        if ($provider === 'arkesel') {
            $valid = [];
            foreach ($phones as $phone) {
                $n = PhoneNumber::normalizeGhana((string) $phone);
                $n ? $valid[$phone] = $n : $results[$phone] = false;
            }
            foreach (array_chunk($valid, 100, true) as $chunk) {
                $ok = $this->sendArkesel(array_values(array_unique($chunk)), $message, $school);
                foreach (array_keys($chunk) as $phone) {
                    $results[$phone] = $ok;
                }
            }
        } else {
            foreach ($phones as $phone) {
                $results[$phone] = match ($provider) {
                    'hubtel'  => $this->sendHubtel($phone, $message, $school),
                    'mnotify' => $this->sendMnotify($phone, $message, $school),
                    default   => false,
                };
            }
        }

        foreach ($phones as $phone) {
            $this->logSms($school->id, $phone, $message, $provider, $results[$phone] ?? false, $campaignId, $senderId);
        }

        return $results;
    }

    /** When the school's quiet hours end, if it is inside them now; otherwise null. */
    public function quietHoursEnd(School $school): ?Carbon
    {
        if ($school->getSetting('sms_quiet_hours_enabled', 'false') !== 'true') {
            return null;
        }
        $start = $school->getSetting('sms_quiet_start', '21:00');
        $end = $school->getSetting('sms_quiet_end', '06:00');
        $now = now()->format('H:i');
        $inQuiet = $start > $end ? ($now >= $start || $now < $end) : ($now >= $start && $now < $end);
        if (! $inQuiet) {
            return null;
        }

        $until = now()->setTimeFromTimeString($end);

        return $until->lessThanOrEqualTo(now()) ? $until->addDay() : $until;
    }

    private function provider(School $school): string
    {
        return $school->sms_gateway ?? $school->sms_provider ?? config('sms.default_provider', 'arkesel');
    }

    private function currentSchool(): ?School
    {
        $schoolId = app()->bound('current_school_id') ? current_school_id() : null;

        return $schoolId ? School::find($schoolId) : null;
    }

    /** @param  list<string>  $numbers  normalised +233… numbers */
    private function sendArkesel(array $numbers, string $message, School $school): bool
    {
        try {
            $response = Http::timeout(30)
                ->withHeaders(['api-key' => $school->sms_api_key ?? config('sms.arkesel_key')])
                ->post('https://sms.arkesel.com/api/v2/sms/send', [
                    'sender' => $school->sms_sender_id ?? $school->short_name ?? config('sms.sender_id'),
                    'message' => $message,
                    'recipients' => $numbers,
                ]);

            return $response->successful() && ($response->json('status') === 'success');
        } catch (\Throwable $e) {
            Log::warning('Arkesel SMS failed: '.$e->getMessage());

            return false;
        }
    }

    private function sendHubtel(string $phone, string $message, School $school): bool
    {
        try {
            $apiId = $school->sms_api_id ?? config('sms.hubtel_api_id');
            $apiKey = $school->sms_api_key ?? config('sms.hubtel_api_key');
            $response = Http::withBasicAuth($apiId, $apiKey)
                ->post('https://smsc.hubtel.com/v1/messages/send', [
                    'From' => $school->sms_sender_id ?? $school->short_name ?? config('sms.sender_id'),
                    'To' => $phone,
                    'Content' => $message,
                ]);

            return $response->successful();
        } catch (\Throwable $e) {
            Log::warning('Hubtel SMS failed: '.$e->getMessage());

            return false;
        }
    }

    private function sendMnotify(string $phone, string $message, School $school): bool
    {
        try {
            $response = Http::post('https://apps.mnotify.net/smsapi', [
                'key' => $school->sms_api_key ?? config('sms.mnotify_key'),
                'to' => $phone,
                'msg' => $message,
                'sender_id' => $school->sms_sender_id ?? $school->short_name ?? config('sms.sender_id'),
            ]);

            return $response->successful();
        } catch (\Throwable $e) {
            Log::warning('mNotify SMS failed: '.$e->getMessage());

            return false;
        }
    }

    private function logSms(int $schoolId, string $phone, string $message, string $provider, bool $success, ?int $campaignId = null, ?int $senderId = null): void
    {
        try {
            SmsLog::create([
                'school_id' => $schoolId,
                'sms_campaign_id' => $campaignId,
                'recipient_phone' => $phone,
                'message' => $message,
                'gateway' => in_array($provider, ['arkesel', 'hubtel', 'mnotify']) ? $provider : 'arkesel',
                'status' => $success ? 'sent' : 'failed',
                'sender_id' => $senderId ?? Auth::id(),
                'sent_at' => now(),
            ]);
        } catch (\Throwable) {
        }
    }
}
