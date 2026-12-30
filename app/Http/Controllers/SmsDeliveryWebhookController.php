<?php

namespace App\Http\Controllers;

use App\Models\SchoolSetting;
use App\Services\SmsDeliveryService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Arkesel calls this once per message with its delivery status
 * (?sms_id=…&status=DELIVERED). Arkesel doesn't sign callbacks, so the URL
 * carries a per-school secret.
 */
class SmsDeliveryWebhookController extends Controller
{
    public function arkesel(Request $request, string $token, SmsDeliveryService $delivery): Response
    {
        $schoolId = $this->schoolFor($token);
        if (! $schoolId) {
            return response('Unknown', 404);
        }

        $id = (string) ($request->input('sms_id') ?? $request->input('id') ?? '');
        $status = (string) ($request->input('status') ?? '');
        if ($id !== '' && $status !== '') {
            $delivery->record((int) $schoolId, [$id => $status]);
        }

        return response('OK');
    }

    /**
     * Meta's WhatsApp status webhook. GET is Meta's one-time check (the verify
     * token is the same secret); POST carries message statuses. A broadcast
     * message WhatsApp couldn't deliver (e.g. the number isn't on WhatsApp) is
     * sent again by SMS.
     */
    public function whatsapp(Request $request, string $token, SmsDeliveryService $delivery): Response
    {
        $schoolId = $this->schoolFor($token);
        if (! $schoolId) {
            return response('Unknown', 404);
        }

        if ($request->isMethod('get')) {
            return $request->query('hub_mode') === 'subscribe' && hash_equals($token, (string) $request->query('hub_verify_token'))
                ? response((string) $request->query('hub_challenge'))
                : response('Forbidden', 403);
        }

        $failed = [];
        foreach ((array) $request->input('entry', []) as $entry) {
            foreach ((array) ($entry['changes'] ?? []) as $change) {
                foreach ((array) ($change['value']['statuses'] ?? []) as $status) {
                    if (($status['status'] ?? '') === 'failed' && ! empty($status['id'])) {
                        $failed[] = (string) $status['id'];
                    }
                }
            }
        }
        if ($failed) {
            $delivery->whatsAppFailed((int) $schoolId, $failed);
        }

        return response('OK');
    }

    private function schoolFor(string $token): ?int
    {
        if (strlen($token) < 32) {
            return null;
        }
        $id = SchoolSetting::withoutGlobalScopes()->where('key', 'sms_webhook_token')->where('value', $token)->value('school_id');

        return $id ? (int) $id : null;
    }
}
