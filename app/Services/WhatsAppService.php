<?php

namespace App\Services;

use App\Models\School;
use App\Models\WhatsAppLog;
use App\Support\PhoneNumber;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WhatsAppService
{
    private const API_BASE = 'https://graph.facebook.com/v19.0';

    /** Meta's id for the last message sent, to match its later status webhook. */
    public ?string $lastMessageId = null;

    /**
     * Send a pre-approved template message (business-initiated).
     *
     * $components is the Meta API "components" array:
     *   [['type' => 'body', 'parameters' => [['type' => 'text', 'text' => 'value'], ...]]]
     */
    public function sendTemplate(
        string $phone,
        string $templateName,
        array $components = [],
        string $languageCode = 'en',
        ?School $school = null,
        string $context = 'manual'
    ): bool {
        $ctx = $this->prepareDispatch($phone, $school);
        if (! $ctx) {
            return false;
        }

        $payload = [
            'messaging_product' => 'whatsapp',
            'recipient_type' => 'individual',
            'to' => $ctx['normalized'],
            'type' => 'template',
            'template' => [
                'name' => $templateName,
                'language' => ['code' => $languageCode],
                'components' => $components,
            ],
        ];

        return $this->dispatch($ctx['school'], $ctx['phoneId'], $ctx['token'], $ctx['normalized'], $payload, $templateName, null, $context);
    }

    /**
     * Send a free-text message (only valid within 24-hour customer-initiated window).
     */
    public function sendText(
        string $phone,
        string $message,
        ?School $school = null,
        string $context = 'manual'
    ): bool {
        $ctx = $this->prepareDispatch($phone, $school);
        if (! $ctx) {
            return false;
        }

        $payload = [
            'messaging_product' => 'whatsapp',
            'recipient_type' => 'individual',
            'to' => $ctx['normalized'],
            'type' => 'text',
            'text' => ['preview_url' => false, 'body' => $message],
        ];

        return $this->dispatch($ctx['school'], $ctx['phoneId'], $ctx['token'], $ctx['normalized'], $payload, null, $message, $context);
    }

    public function isEnabled(?School $school): bool
    {
        if (! $school) {
            return false;
        }

        return $school->getSetting('whatsapp_enabled', 'false') === 'true'
            && $school->getSetting('whatsapp_phone_number_id')
            && $school->getSetting('whatsapp_access_token');
    }

    /** Build a body-parameters component array from a flat list of text values. */
    public static function bodyParams(array $textValues): array
    {
        $params = array_map(fn ($v) => ['type' => 'text', 'text' => (string) $v], $textValues);

        return [['type' => 'body', 'parameters' => $params]];
    }

    // ── private ───────────────────────────────────────────────────────────

    private function prepareDispatch(string $phone, ?School $school): ?array
    {
        $school = $school ?? $this->resolveSchool();
        if (! $school || ! $this->isEnabled($school)) {
            return null;
        }

        $phoneId = $school->getSetting('whatsapp_phone_number_id');
        $token = $school->getSetting('whatsapp_access_token');
        $normalized = PhoneNumber::normalizeE164($phone);

        if (! $phoneId || ! $token || ! $normalized) {
            return null;
        }

        return compact('school', 'phoneId', 'token', 'normalized');
    }

    private function dispatch(
        School $school,
        string $phoneId,
        string $token,
        string $phone,
        array $payload,
        ?string $templateName,
        ?string $message,
        string $context
    ): bool {
        $waMessageId = null;
        $this->lastMessageId = null;
        $success = false;
        $rawResponse = null;

        try {
            $response = Http::withToken($token)
                ->post(self::API_BASE."/{$phoneId}/messages", $payload);
            $rawResponse = $response->body();
            $json = $response->json();
            $success = $response->successful() && isset($json['messages'][0]['id']);
            $waMessageId = $json['messages'][0]['id'] ?? null;
            $this->lastMessageId = $success ? $waMessageId : null;

            if (! $success) {
                Log::warning('WhatsApp send failed', ['phone' => $phone, 'response' => $rawResponse]);
            }
        } catch (\Throwable $e) {
            Log::error('WhatsApp API error: '.$e->getMessage());
            $rawResponse = $e->getMessage();
        }

        try {
            WhatsAppLog::create([
                'school_id' => $school->id,
                'recipient_phone' => $phone,
                'type' => $templateName ? 'template' : 'text',
                'template_name' => $templateName,
                'message' => $message,
                'sender_id' => auth()->id(),
                'context' => $context,
                'status' => $success ? 'sent' : 'failed',
                'wa_message_id' => $waMessageId,
                'api_response' => $rawResponse,
                'sent_at' => now(),
            ]);
        } catch (\Throwable) {
        }

        return $success;
    }

    private function resolveSchool(): ?School
    {
        try {
            return current_school();
        } catch (\Throwable) {
            return null;
        }
    }
}
