<?php

namespace App\Jobs;

use App\Models\School;
use App\Models\SmsCampaign;
use App\Models\SmsCampaignRecipient;
use App\Services\SmsService;
use App\Services\WhatsAppService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Sends a slice of a bulk SMS campaign.
 *
 * Live runs a fresh queue worker every minute and re-hands any job still
 * running after 90 seconds (retry_after), so this job works for at most
 * ~45 seconds, then queues a follow-up for whoever is left. Each recipient is
 * marked as soon as their text goes, so nobody is texted twice. A cancelled
 * campaign stops at the next batch.
 */
class SendSmsCampaignChunkJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public const TIME_BUDGET = 45;

    public int $timeout = 80;

    /** @param  list<int>  $recipientIds */
    public function __construct(public int $campaignId, public array $recipientIds)
    {
        $this->onQueue(config('school-erp.queues.notifications', 'notifications'));
    }

    /** Keep retrying (e.g. waiting out quiet hours) for up to three days. */
    public function retryUntil(): \DateTimeInterface
    {
        return now()->addDays(3);
    }

    public function handle(SmsService $sms, WhatsAppService $whatsApp): void
    {
        $campaign = SmsCampaign::withoutGlobalScopes()->find($this->campaignId);
        $school = $campaign ? School::find($campaign->school_id) : null;
        // Cancelled, rejected or still waiting for approval: send nothing. (A
        // completed campaign can still get a job: SMS fallback for WhatsApp failures.)
        if (! $campaign || ! $school || in_array($campaign->status, ['cancelled', 'rejected', 'pending_approval'], true)) {
            return;
        }

        if ($until = $sms->quietHoursEnd($school)) {
            $campaign->update(['status' => 'waiting', 'send_after' => $until]);
            $this->release(max(60, (int) now()->diffInSeconds($until)));

            return;
        }

        if ($campaign->status !== 'sending') {
            $campaign->update(['status' => 'sending', 'started_at' => $campaign->started_at ?? now()]);
        }

        $startedAt = microtime(true);
        $pending = SmsCampaignRecipient::where('sms_campaign_id', $campaign->id)
            ->whereIn('id', $this->recipientIds)->where('status', 'pending')->orderBy('id')->get();

        // WhatsApp first: whoever it reaches is done; the rest fall back to SMS.
        if ($campaign->channel === 'whatsapp_sms' && ($template = $this->whatsAppTemplate($school, $whatsApp))) {
            $reached = collect();
            // Only recipients WhatsApp hasn't already failed for (those come back as SMS).
            foreach ($pending->where('channel', '!=', 'fallback') as $r) {
                if (microtime(true) - $startedAt > self::TIME_BUDGET) {
                    break;
                }
                if ($whatsApp->sendTemplate($r->phone, $template, WhatsAppService::bodyParams([$r->message]),
                    $school->getSetting('whatsapp_broadcast_language', 'en') ?: 'en', $school, 'sms_campaign')) {
                    $r->forceFill(['status' => 'sent', 'channel' => 'whatsapp', 'provider_id' => $whatsApp->lastMessageId, 'sent_at' => now()])->save();
                    $reached->push($r->id);
                }
            }
            if ($reached->isNotEmpty()) {
                SmsCampaign::withoutGlobalScopes()->whereKey($campaign->id)->incrementEach(['sent_count' => $reached->count(), 'whatsapp_count' => $reached->count()]);
                $pending = $pending->reject(fn ($r) => $reached->contains($r->id));
            }
        }

        // Identical texts go out together (Arkesel takes 100 numbers per request).
        foreach ($pending->groupBy('message') as $message => $group) {
            foreach ($group->chunk(100) as $batch) {
                if (microtime(true) - $startedAt > self::TIME_BUDGET || $this->cancelled($campaign->id)) {
                    break 2;
                }
                $sent = $sms->sendManyWithIds($batch->pluck('phone')->all(), $message, $school, $campaign->id, $campaign->created_by);
                $results = $sent['ok'];

                $sentIds = $batch->filter(fn ($r) => $results[$r->phone] ?? false)->pluck('id');
                $failedIds = $batch->pluck('id')->diff($sentIds);
                foreach ($batch as $r) {
                    if (($results[$r->phone] ?? false) && isset($sent['ids'][$r->phone])) {
                        SmsCampaignRecipient::whereKey($r->id)->update(['status' => 'sent', 'channel' => 'sms', 'provider_id' => $sent['ids'][$r->phone], 'sent_at' => now()]);
                    }
                }
                SmsCampaignRecipient::whereIn('id', $sentIds)->where('status', 'pending')->update(['status' => 'sent', 'channel' => 'sms', 'sent_at' => now()]);
                SmsCampaignRecipient::whereIn('id', $failedIds)->update(['status' => 'failed', 'channel' => 'sms', 'sent_at' => now()]);
                if ($sentIds->isNotEmpty()) {
                    SmsCampaign::withoutGlobalScopes()->whereKey($campaign->id)->increment('sent_count', $sentIds->count());
                }
                if ($failedIds->isNotEmpty()) {
                    SmsCampaign::withoutGlobalScopes()->whereKey($campaign->id)->increment('failed_count', $failedIds->count());
                }
            }
        }

        $sms->forgetBalance($school);

        $left = SmsCampaignRecipient::whereIn('id', $this->recipientIds)->where('status', 'pending')->pluck('id');
        if ($left->isNotEmpty() && ! $this->cancelled($campaign->id)) {
            self::dispatch($campaign->id, $left->all());

            return;
        }

        self::completeIfDone($campaign->id);
    }

    private function cancelled(int $campaignId): bool
    {
        return SmsCampaign::withoutGlobalScopes()->whereKey($campaignId)->value('status') === 'cancelled';
    }

    /** The approved WhatsApp template bulk messages go out in, if WhatsApp is set up for broadcasts. */
    private function whatsAppTemplate(School $school, WhatsAppService $whatsApp): ?string
    {
        $template = trim((string) $school->getSetting('whatsapp_broadcast_template', ''));

        return $template !== '' && $whatsApp->isEnabled($school) ? $template : null;
    }

    public static function completeIfDone(int $campaignId): void
    {
        $stillPending = SmsCampaignRecipient::where('sms_campaign_id', $campaignId)->where('status', 'pending')->exists();
        if (! $stillPending) {
            SmsCampaign::withoutGlobalScopes()->whereKey($campaignId)->whereNotIn('status', SmsCampaign::FINISHED)
                ->update(['status' => 'completed', 'completed_at' => now()]);
        }
    }
}
