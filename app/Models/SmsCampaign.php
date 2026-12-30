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
        'school_id', 'created_by', 'audience_label', 'audience', 'message', 'personalised',
        'status', 'recipients_count', 'skipped_count', 'sent_count', 'failed_count', 'credits',
        'send_after', 'started_at', 'completed_at',
    ];

    protected $casts = [
        'audience'     => 'array',
        'personalised' => 'boolean',
        'send_after'   => 'datetime',
        'started_at'   => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function creator(): BelongsTo     { return $this->belongsTo(User::class, 'created_by'); }
    public function recipients(): HasMany    { return $this->hasMany(SmsCampaignRecipient::class); }

    public function pendingCount(): int
    {
        return max(0, $this->recipients_count - $this->sent_count - $this->failed_count);
    }

    public function progressPercent(): int
    {
        return $this->recipients_count ? (int) floor(($this->sent_count + $this->failed_count) / $this->recipients_count * 100) : 100;
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'waiting'   => 'Waiting for quiet hours to end',
            'sending'   => 'Sending',
            'completed' => 'Completed',
            default     => 'Queued',
        };
    }
}
