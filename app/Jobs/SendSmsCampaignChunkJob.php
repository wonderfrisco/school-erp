<?php

namespace App\Jobs;

use App\Models\School;
use App\Models\SmsCampaign;
use App\Models\SmsCampaignRecipient;
use App\Services\SmsService;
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
 * marked as soon as their text goes, so nobody is texted twice.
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

    public function handle(SmsService $sms): void
    {
        $campaign = SmsCampaign::withoutGlobalScopes()->find($this->campaignId);
        $school = $campaign ? School::find($campaign->school_id) : null;
        if (! $campaign || ! $school) {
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

        // Identical texts go out together (Arkesel takes 100 numbers per request).
        foreach ($pending->groupBy('message') as $message => $group) {
            foreach ($group->chunk(100) as $batch) {
                if (microtime(true) - $startedAt > self::TIME_BUDGET) {
                    break 2;
                }
                $results = $sms->sendMany($batch->pluck('phone')->all(), $message, $school, $campaign->id, $campaign->created_by);

                $sentIds = $batch->filter(fn ($r) => $results[$r->phone] ?? false)->pluck('id');
                $failedIds = $batch->pluck('id')->diff($sentIds);
                SmsCampaignRecipient::whereIn('id', $sentIds)->update(['status' => 'sent', 'sent_at' => now()]);
                SmsCampaignRecipient::whereIn('id', $failedIds)->update(['status' => 'failed', 'sent_at' => now()]);
                if ($sentIds->isNotEmpty()) {
                    SmsCampaign::withoutGlobalScopes()->whereKey($campaign->id)->increment('sent_count', $sentIds->count());
                }
                if ($failedIds->isNotEmpty()) {
                    SmsCampaign::withoutGlobalScopes()->whereKey($campaign->id)->increment('failed_count', $failedIds->count());
                }
            }
        }

        $left = SmsCampaignRecipient::whereIn('id', $this->recipientIds)->where('status', 'pending')->pluck('id');
        if ($left->isNotEmpty()) {
            self::dispatch($campaign->id, $left->all());

            return;
        }

        self::completeIfDone($campaign->id);
    }

    public static function completeIfDone(int $campaignId): void
    {
        $stillPending = SmsCampaignRecipient::where('sms_campaign_id', $campaignId)->where('status', 'pending')->exists();
        if (! $stillPending) {
            SmsCampaign::withoutGlobalScopes()->whereKey($campaignId)->where('status', '!=', 'completed')
                ->update(['status' => 'completed', 'completed_at' => now()]);
        }
    }
}
