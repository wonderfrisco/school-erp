<?php

namespace App\Services;

use App\Jobs\SendSmsCampaignChunkJob;
use App\Models\School;
use App\Models\SmsCampaign;
use App\Models\SmsCampaignRecipient;

/**
 * Delivery reports for bulk SMS: what the phone network says happened after
 * the provider accepted a message. Fed by Arkesel's callback, with a scheduled
 * check (sms:sync-delivery) for any report the callback missed.
 */
class SmsDeliveryService
{
    /** How long after sending we keep asking about a message. */
    private const LOOKBACK_HOURS = 72;

    public function __construct(private SmsService $sms) {}

    /**
     * Save delivery statuses for one school's messages and recount their campaigns.
     *
     * @param  array<string, string>  $statuses  provider message id => status word
     */
    public function record(int $schoolId, array $statuses): int
    {
        $updated = 0;
        $campaignIds = [];
        foreach ($statuses as $id => $status) {
            $status = strtoupper(substr(trim($status), 0, 20));
            $rows = SmsCampaignRecipient::where('provider_id', (string) $id)
                ->whereHas('campaign', fn ($q) => $q->withoutGlobalScopes()->where('school_id', $schoolId))
                ->get(['id', 'sms_campaign_id', 'delivery_status']);
            foreach ($rows as $r) {
                if ($r->delivery_status === $status) {
                    continue;
                }
                $r->forceFill([
                    'delivery_status' => $status,
                    'delivered_at'    => in_array($status, SmsCampaignRecipient::DELIVERED, true) ? now() : null,
                ])->save();
                $campaignIds[$r->sms_campaign_id] = true;
                $updated++;
            }
        }

        foreach (array_keys($campaignIds) as $campaignId) {
            SmsCampaign::withoutGlobalScopes()->find($campaignId)?->refreshDeliveryCounts();
        }

        return $updated;
    }

    /**
     * WhatsApp couldn't deliver these broadcast messages: put the recipients
     * back in the queue to get the same text by SMS.
     *
     * @param  list<string>  $waMessageIds
     */
    public function whatsAppFailed(int $schoolId, array $waMessageIds): int
    {
        $rows = SmsCampaignRecipient::whereIn('provider_id', $waMessageIds)->where('channel', 'whatsapp')->where('status', 'sent')
            ->whereHas('campaign', fn ($q) => $q->withoutGlobalScopes()->where('school_id', $schoolId)
                ->whereNotIn('status', ['cancelled', 'rejected']))
            ->get(['id', 'sms_campaign_id']);

        foreach ($rows->groupBy('sms_campaign_id') as $campaignId => $group) {
            SmsCampaignRecipient::whereIn('id', $group->pluck('id'))
                ->update(['status' => 'pending', 'channel' => 'fallback', 'provider_id' => null, 'sent_at' => null]);
            SmsCampaign::withoutGlobalScopes()->whereKey($campaignId)
                ->decrementEach(['sent_count' => $group->count(), 'whatsapp_count' => $group->count()]);
            SendSmsCampaignChunkJob::dispatch((int) $campaignId, $group->pluck('id')->all());
        }

        return $rows->count();
    }

    /** Ask the provider about recent messages that have no final report yet. */
    public function sync(int $limitPerSchool = 2000): int
    {
        $final = [...SmsCampaignRecipient::DELIVERED, ...SmsCampaignRecipient::UNDELIVERED];
        $updated = 0;

        $schoolIds = SmsCampaign::withoutGlobalScopes()->where('created_at', '>=', now()->subHours(self::LOOKBACK_HOURS + 24))
            ->distinct()->pluck('school_id');

        foreach ($schoolIds as $schoolId) {
            $school = School::find($schoolId);
            if (! $school) {
                continue;
            }
            $ids = SmsCampaignRecipient::query()
                ->whereHas('campaign', fn ($q) => $q->withoutGlobalScopes()->where('school_id', $schoolId))
                ->where('status', 'sent')->where('channel', 'sms')->whereNotNull('provider_id')
                ->where('sent_at', '>=', now()->subHours(self::LOOKBACK_HOURS))
                ->where('sent_at', '<=', now()->subMinutes(2))
                ->where(fn ($q) => $q->whereNull('delivery_status')->orWhereNotIn('delivery_status', $final))
                ->orderBy('sent_at')->limit($limitPerSchool)->pluck('provider_id')->unique()->values()->all();

            if ($ids) {
                $updated += $this->record($schoolId, $this->sms->deliveryReports($school, $ids));
            }
        }

        return $updated;
    }
}
