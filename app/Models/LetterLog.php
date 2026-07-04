<?php
namespace App\Models;
use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LetterLog extends Model {
    use HasSchoolTenant;
    protected $guarded = ['id'];
    protected $casts   = ['payload' => 'array'];

    public function letter(): BelongsTo { return $this->belongsTo(Letter::class); }
    public function user(): BelongsTo   { return $this->belongsTo(User::class); }

    public function getIconAttribute(): string {
        return match($this->event) {
            'created'           => 'envelope',
            'status_changed'    => 'arrow-path',
            'comment_added'     => 'chat-bubble-left',
            'attachment_added'  => 'paper-clip',
            'escalated'         => 'exclamation-triangle',
            'notified'          => 'bell',
            'assigned'          => 'user',
            'sla_breached'      => 'clock',
            'reply_generated'   => 'document-text',
            'watcher_added'     => 'eye',
            default             => 'information-circle',
        };
    }

    public function getColorAttribute(): string {
        return match($this->event) {
            'created'           => 'blue',
            'status_changed'    => 'indigo',
            'comment_added'     => 'emerald',
            'escalated'         => 'red',
            'sla_breached'      => 'red',
            'notified'          => 'teal',
            'reply_generated'   => 'purple',
            default             => 'gray',
        };
    }
}
