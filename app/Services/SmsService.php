<?php
namespace App\Services;
use App\Models\School;
use App\Models\SmsLog;
use Illuminate\Support\Facades\Http;

class SmsService {
    public function send(string $phone, string $message, ?School $school = null): bool {
        if (!$school) {
            $schoolId = app()->bound('current_school_id') ? current_school_id() : null;
            $school = $schoolId ? School::find($schoolId) : null;
        }
        if (!$school) return false;

        // Check quiet hours
        if ($school->getSetting('sms_quiet_hours_enabled', 'false') === 'true') {
            $now   = now()->format('H:i');
            $start = $school->getSetting('sms_quiet_start', '21:00');
            $end   = $school->getSetting('sms_quiet_end', '06:00');
            $inQuiet = $start > $end
                ? ($now >= $start || $now < $end)
                : ($now >= $start && $now < $end);
            if ($inQuiet) {
                try {
                    SmsLog::create([
                        'school_id'      => $school->id,
                        'recipient_phone' => $phone,
                        'message'        => $message,
                        'gateway'        => 'arkesel',
                        'status'         => 'failed',
                        'sent_at'        => now(),
                        'gateway_response' => 'Deferred — quiet hours',
                    ]);
                } catch (\Throwable) {}
                return false;
            }
        }

        $provider = $school->sms_gateway ?? $school->sms_provider ?? config('sms.default_provider', 'arkesel');
        $success = match ($provider) {
            'arkesel' => $this->sendArkesel($phone, $message, $school),
            'hubtel'  => $this->sendHubtel($phone, $message, $school),
            'mnotify' => $this->sendMnotify($phone, $message, $school),
            default   => false,
        };

        $this->logSms($school->id, $phone, $message, $provider, $success);
        return $success;
    }

    public function sendBulk(array $phones, string $message, ?School $school = null): int {
        $sent = 0;
        foreach ($phones as $phone) {
            if ($this->send($phone, $message, $school)) $sent++;
        }
        return $sent;
    }

    private function normalizeGhanaPhone(string $phone): ?string
    {
        // Strip all non-digit/plus chars
        $cleaned = preg_replace('/[^\d+]/', '', $phone);
        if (str_starts_with($cleaned, '0') && strlen($cleaned) === 10) {
            return '+233' . substr($cleaned, 1);
        }
        if (str_starts_with($cleaned, '233') && strlen($cleaned) === 12) {
            return '+' . $cleaned;
        }
        if (str_starts_with($cleaned, '+233')) {
            return $cleaned;
        }
        return null; // non-Ghana number — skip
    }

    private function sendArkesel(string $phone, string $message, School $school): bool {
        try {
            $normalized = $this->normalizeGhanaPhone($phone);
            if (!$normalized) {
                \Illuminate\Support\Facades\Log::info("Arkesel: skipped non-Ghana number [{$phone}]");
                return false;
            }
            $response = Http::withHeaders(['api-key' => $school->sms_api_key ?? config('sms.arkesel_key')])
                ->post('https://sms.arkesel.com/api/v2/sms/send', [
                    'sender'     => $school->sms_sender_id ?? $school->short_name ?? config('sms.sender_id'),
                    'message'    => $message,
                    'recipients' => [$normalized],
                ]);
            return $response->successful() && ($response->json('status') === 'success');
        } catch (\Throwable $e) { \Illuminate\Support\Facades\Log::warning('Arkesel SMS failed: '.$e->getMessage()); return false; }
    }

    private function sendHubtel(string $phone, string $message, School $school): bool {
        try {
            $apiId    = $school->sms_api_id ?? config('sms.hubtel_api_id');
            $apiKey   = $school->sms_api_key ?? config('sms.hubtel_api_key');
            $response = Http::withBasicAuth($apiId, $apiKey)
                ->post('https://smsc.hubtel.com/v1/messages/send', [
                    'From'    => $school->sms_sender_id ?? $school->short_name ?? config('sms.sender_id'),
                    'To'      => $phone,
                    'Content' => $message,
                ]);
            return $response->successful();
        } catch (\Throwable $e) { \Illuminate\Support\Facades\Log::warning('Hubtel SMS failed: '.$e->getMessage()); return false; }
    }

    private function sendMnotify(string $phone, string $message, School $school): bool {
        try {
            $response = Http::post('https://apps.mnotify.net/smsapi', [
                'key'   => $school->sms_api_key ?? config('sms.mnotify_key'),
                'to'    => $phone,
                'msg'   => $message,
                'sender_id' => $school->sms_sender_id ?? $school->short_name ?? config('sms.sender_id'),
            ]);
            return $response->successful();
        } catch (\Throwable $e) { \Illuminate\Support\Facades\Log::warning('mNotify SMS failed: '.$e->getMessage()); return false; }
    }

    private function logSms(int $schoolId, string $phone, string $message, string $provider, bool $success): void {
        try {
            SmsLog::create([
                'school_id'       => $schoolId,
                'recipient_phone' => $phone,
                'message'         => $message,
                'gateway'         => in_array($provider, ['arkesel', 'hubtel', 'mnotify']) ? $provider : 'arkesel',
                'status'          => $success ? 'sent' : 'failed',
                'sender_id'       => \Illuminate\Support\Facades\Auth::id(),
                'sent_at'         => now(),
            ]);
        } catch (\Throwable) {}
    }
}
