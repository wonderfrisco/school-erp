<?php

namespace App\Services;

use App\Jobs\SendDeferredSmsJob;
use App\Models\School;
use App\Models\SmsLog;
use App\Support\PhoneNumber;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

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
     * when). Every number is logged.
     *
     * @return array<string, bool>  original phone => sent
     */
    public function sendMany(array $phones, string $message, School $school, ?int $campaignId = null, ?int $senderId = null): array
    {
        return $this->sendManyWithIds($phones, $message, $school, $campaignId, $senderId)['ok'];
    }

    /**
     * sendMany, plus the provider's message id per number (Arkesel only), used to
     * match delivery reports. Arkesel takes up to 100 numbers per request; other
     * providers are sent one by one.
     *
     * @return array{ok: array<string, bool>, ids: array<string, string>}
     */
    public function sendManyWithIds(array $phones, string $message, School $school, ?int $campaignId = null, ?int $senderId = null): array
    {
        $provider = $this->provider($school);
        $results = [];
        $ids = [];

        if ($provider === 'arkesel') {
            $valid = [];
            foreach ($phones as $phone) {
                $n = PhoneNumber::firstGhana((string) $phone); // records may hold "024…/020…" etc.
                $n ? $valid[$phone] = $n : $results[$phone] = false;
            }
            foreach (array_chunk($valid, 100, true) as $chunk) {
                $sent = $this->sendArkesel(array_values(array_unique($chunk)), $message, $school);
                foreach ($chunk as $phone => $normalised) {
                    $results[$phone] = $sent['ok'];
                    if ($id = $sent['ids'][self::key($normalised)] ?? null) {
                        $ids[$phone] = $id;
                    }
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

        return ['ok' => $results, 'ids' => $ids];
    }

    /**
     * The school's SMS credit balance at the provider, cached for five minutes.
     * Null when the provider has no balance API we know (Hubtel, mNotify) or the
     * check failed, in which case sends are not blocked.
     *
     * @return array{credits: int, main: ?string}|null
     */
    public function balance(School $school, bool $fresh = false): ?array
    {
        if ($this->provider($school) !== 'arkesel' || ! $this->arkeselKey($school)) {
            return null;
        }
        $key = "sms_balance:{$school->id}";
        if ($fresh) {
            Cache::forget($key);
        }

        $cached = Cache::get($key);
        if ($cached !== null) {
            return $cached ?: null;
        }

        try {
            $response = Http::timeout(10)->withHeaders(['api-key' => $this->arkeselKey($school)])
                ->get('https://sms.arkesel.com/api/v2/clients/balance-details');
            $credits = $response->json('data.sms_balance');
            $balance = $response->successful() && is_numeric($credits)
                ? ['credits' => (int) $credits, 'main' => $response->json('data.main_balance')]
                : null;
        } catch (\Throwable $e) {
            Log::info('Arkesel balance check failed: '.$e->getMessage());
            $balance = null;
        }

        // A failed check is remembered for a minute so the page doesn't hammer the API.
        Cache::put($key, $balance ?? false, $balance ? 300 : 60);

        return $balance;
    }

    /** Forget the cached balance (after a send uses credits). */
    public function forgetBalance(School $school): void
    {
        Cache::forget("sms_balance:{$school->id}");
    }

    /**
     * Ask Arkesel for the delivery status of sent messages.
     *
     * @param  list<string>  $messageIds
     * @return array<string, string>  message id => status word, e.g. DELIVERED
     */
    public function deliveryReports(School $school, array $messageIds): array
    {
        if ($this->provider($school) !== 'arkesel' || ! $messageIds) {
            return [];
        }

        $statuses = [];
        foreach (array_chunk(array_values($messageIds), 100) as $chunk) {
            try {
                $response = Http::timeout(30)->withHeaders(['api-key' => $this->arkeselKey($school)])
                    ->post('https://sms.arkesel.com/api/v2/sms/message-reports', ['msg_ids' => $chunk]);
                foreach ((array) $response->json('data', []) as $id => $report) {
                    // Arkesel reports the status as message_status (older replies used status)
                    $status = strtoupper((string) (is_array($report) ? ($report['message_status'] ?? $report['status'] ?? '') : $report));
                    if ($status !== '' && $status !== 'ERROR') {
                        $statuses[(string) $id] = $status;
                    }
                }
            } catch (\Throwable $e) {
                Log::info('Arkesel delivery report check failed: '.$e->getMessage());
            }
        }

        return $statuses;
    }

    /** The secret in this school's delivery-report webhook URL (made on first use). */
    public function webhookToken(School $school): string
    {
        $token = (string) $school->getSetting('sms_webhook_token', '');
        if ($token === '') {
            $token = Str::random(40);
            $school->setSetting('sms_webhook_token', $token);
        }

        return $token;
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

    /** Match key for a phone however the provider writes it: its last nine digits. */
    public static function key(string $phone): string
    {
        return substr(preg_replace('/\D/', '', $phone), -9);
    }

    private function arkeselKey(School $school): ?string
    {
        return $school->sms_api_key ?? config('sms.arkesel_key');
    }

    /**
     * @param  list<string>  $numbers  normalised +233… numbers
     * @return array{ok: bool, ids: array<string, string>}  ids keyed by self::key()
     */
    private function sendArkesel(array $numbers, string $message, School $school): array
    {
        $payload = [
            'sender' => $school->sms_sender_id ?? $school->short_name ?? config('sms.sender_id'),
            'message' => $message,
            'recipients' => $numbers,
        ];
        // Arkesel calls this back with each message's delivery status.
        if (Route::has('webhooks.sms.arkesel') && str_starts_with((string) config('app.url'), 'https://')) {
            $payload['callback_url'] = route('webhooks.sms.arkesel', $this->webhookToken($school));
        }

        try {
            $response = Http::timeout(30)->withHeaders(['api-key' => $this->arkeselKey($school)])
                ->post('https://sms.arkesel.com/api/v2/sms/send', $payload);

            $ids = [];
            foreach ((array) $response->json('data', []) as $row) {
                if (is_array($row) && isset($row['recipient'], $row['id'])) {
                    $ids[self::key((string) $row['recipient'])] = (string) $row['id'];
                }
            }

            return ['ok' => $response->successful() && ($response->json('status') === 'success'), 'ids' => $ids];
        } catch (\Throwable $e) {
            Log::warning('Arkesel SMS failed: '.$e->getMessage());

            return ['ok' => false, 'ids' => []];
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
