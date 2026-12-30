<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SmsCampaignRecipient extends Model
{
    public $timestamps = false;

    /** Provider delivery words that are final: the phone got it, or never will. */
    public const DELIVERED = ['DELIVERED'];
    public const UNDELIVERED = ['NOT_DELIVERED', 'EXPIRED', 'PROHIBITED', 'REJECTED', 'FAILED', 'UNDELIVERED'];

    protected $fillable = [
        'sms_campaign_id', 'phone', 'name', 'message', 'segments', 'status', 'channel',
        'provider_id', 'delivery_status', 'sent_at', 'delivered_at',
    ];

    protected $casts = ['sent_at' => 'datetime', 'delivered_at' => 'datetime'];

    public function campaign(): BelongsTo { return $this->belongsTo(SmsCampaign::class, 'sms_campaign_id'); }

    /** What to show in the recipients table: the delivery report wins over "sent". */
    public function displayStatus(): string
    {
        return match (true) {
            $this->status === 'sent' && $this->channel === 'whatsapp'          => 'whatsapp',
            $this->status === 'sent' && in_array($this->delivery_status, self::DELIVERED, true)   => 'delivered',
            $this->status === 'sent' && in_array($this->delivery_status, self::UNDELIVERED, true) => 'undelivered',
            default => $this->status,
        };
    }

    /** Failed to send, or sent but the network reports it never arrived. */
    public function scopeNeedsResend($query)
    {
        return $query->where(fn ($q) => $q->where('status', 'failed')
            ->orWhere(fn ($q) => $q->where('status', 'sent')->whereIn('delivery_status', self::UNDELIVERED)));
    }
}
