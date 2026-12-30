<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WhatsAppLog extends Model
{
    // Laravel would guess "whats_app_logs" from the class name.
    protected $table = 'whatsapp_logs';

    protected $fillable = [
        'school_id', 'recipient_phone', 'type', 'template_name',
        'message', 'sender_id', 'context', 'status',
        'wa_message_id', 'api_response', 'sent_at',
    ];

    protected $casts = ['sent_at' => 'datetime'];

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }
}
