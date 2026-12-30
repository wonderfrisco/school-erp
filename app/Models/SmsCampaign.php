<?php

namespace App\Models;

use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** One bulk SMS broadcast, sent in the background (see SendSmsCampaignChunkJob). */
class SmsCampaign extends Model
{
    use HasSchoolTenant;

    protected $fillable = [
        'school_id', 'created_by', 'parent_campaign_id', 'audience_label', 'audience', 'message', 'personalised',
        'channel', 'status', 'recipients_count', 'skipped_count', 'sent_count', 'failed_count', 'credits',
        'delivered_count', 'undelivered_count', 'whatsapp_count',
        'send_after', 'scheduled_for', 'approved_by', 'approved_at', 'cancelled_by', 'cancelled_at', 'review_note',
        'started_at', 'completed_at',
    ];

    /** Nothing has gone out yet and nothing will until someone acts. */
    public const HELD = ['pending_approval', 'scheduled'];

    /** No more texts will go out. */
    public const FINISHED = ['completed', 'cancelled', 'rejected'];

    protected $casts = [
        'audience'     => 'array',
        'personalised' => 'boolean',
        'send_after'   => 'datetime',
        'scheduled_for' => 'datetime',
        'approved_at'  => 'datetime',
        'cancelled_at' => 'datetime',
        'started_at'   => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function creator(): BelongsTo     { return $this->belongsTo(User::class, 'created_by'); }
    public function recipients(): HasMany    { return $this->hasMany(SmsCampaignRecipient::class); }
    public function approver(): BelongsTo    { return $this->belongsTo(User::class, 'approved_by'); }
    public function canceller(): BelongsTo   { return $this->belongsTo(User::class, 'cancelled_by'); }
    public function parent(): BelongsTo      { return $this->belongsTo(self::class, 'parent_campaign_id'); }

    public function isFinished(): bool       { return in_array($this->status, self::FINISHED, true); }

    /** Can still be stopped: not started, or part-way through. */
    public function isCancellable(): bool
    {
        return in_array($this->status, ['pending_approval', 'scheduled', 'queued', 'waiting', 'sending'], true);
    }

    /** Recount delivery reports from the recipients (safe to call repeatedly). */
    public function refreshDeliveryCounts(): void
    {
        $base = SmsCampaignRecipient::where('sms_campaign_id', $this->id)->where('status', 'sent');
        $this->forceFill([
            'delivered_count'   => (clone $base)->where('channel', 'sms')->whereIn('delivery_status', SmsCampaignRecipient::DELIVERED)->count(),
            'undelivered_count' => (clone $base)->where('channel', 'sms')->whereIn('delivery_status', SmsCampaignRecipient::UNDELIVERED)->count(),
        ])->saveQuietly();
    }

    /** Delivered as a share of the SMS that have a final report. */
    public function deliveredPercent(): ?int
    {
        $known = $this->delivered_count + $this->undelivered_count;

        return $known ? (int) round($this->delivered_count / $known * 100) : null;
    }

    /** SMS sent but with no delivery report yet. */
    public function awaitingReportCount(): int
    {
        return max(0, $this->sent_count - $this->whatsapp_count - $this->delivered_count - $this->undelivered_count);
    }

    public function pendingCount(): int
    {
        if (in_array($this->status, ['cancelled', 'rejected'], true)) {
            return 0;
        }

        return max(0, $this->recipients_count - $this->sent_count - $this->failed_count);
    }

    public function progressPercent(): int
    {
        if ($this->status === 'cancelled' || $this->status === 'rejected') {
            return 100;
        }

        return $this->recipients_count ? (int) floor(($this->sent_count + $this->failed_count) / $this->recipients_count * 100) : 100;
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'pending_approval' => 'Waiting for approval',
            'scheduled' => 'Scheduled',
            'rejected'  => 'Not approved',
            'cancelled' => 'Cancelled',
            'waiting'   => 'Waiting for quiet hours to end',
            'sending'   => 'Sending',
            'completed' => 'Completed',
            default     => 'Queued',
        };
    }
}
